<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\ExpenseClaim;
use App\Models\ExpenseItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExpenseService
{
    /**
     * Lodge a new employee expense claim with line items and optional receipts.
     */
    public function lodgeClaim(array $claimData, array $items, User $creator, ?Employee $employee = null): ExpenseClaim
    {
        $isCompanyDirect = (bool) ($claimData['is_company_direct'] ?? false);
        $employeeId = $claimData['employee_id'] ?? null;

        if (!$isCompanyDirect) {
            $employeeId = $employeeId ?? ($employee?->id ?? Employee::where('user_id', $creator->id)->value('id'));
            if (!$employeeId) {
                $employeeId = Employee::first()?->id;
            }
            if (!$employeeId) {
                throw new InvalidArgumentException("A valid employee must be assigned to lodge an employee reimbursement claim.");
            }
        }

        return DB::transaction(function () use ($claimData, $items, $creator, $employeeId, $isCompanyDirect) {
            $claimNumber = $claimData['claim_number'] ?? ExpenseClaim::generateClaimNumber();
            $status = $claimData['status'] ?? 'submitted';

            $claim = ExpenseClaim::create([
                'claim_number' => $claimNumber,
                'employee_id' => $isCompanyDirect ? null : $employeeId,
                'is_company_direct' => $isCompanyDirect,
                'payee_vendor_name' => $isCompanyDirect ? ($claimData['payee_vendor_name'] ?? null) : null,
                'payment_method' => $claimData['payment_method'] ?? 'bank_transfer',
                'title' => $claimData['title'],
                'description' => $claimData['description'] ?? null,
                'claim_date' => $claimData['claim_date'] ?? now()->toDateString(),
                'status' => $status,
                'disbursement_mode' => $claimData['disbursement_mode'] ?? 'direct_bank',
                'total_amount' => 0.00,
                'approved_amount' => 0.00,
                'service_ticket_id' => $claimData['service_ticket_id'] ?? null,
                'created_by_id' => $creator->id,
            ]);

            $total = 0.00;
            foreach ($items as $row) {
                $category = ExpenseCategory::find($row['expense_category_id'] ?? null);
                $amount = (float) ($row['amount'] ?? 0.0);
                $receiptPath = $row['receipt_path'] ?? null;

                if (isset($row['receipt']) && $row['receipt'] instanceof UploadedFile) {
                    $receiptPath = $row['receipt']->store('expense_receipts', 'public');
                }

                $taxAmount = (float) ($row['tax_amount'] ?? 0.0);

                ExpenseItem::create([
                    'expense_claim_id' => $claim->id,
                    'expense_category_id' => $row['expense_category_id'],
                    'expense_date' => $row['expense_date'] ?? now()->toDateString(),
                    'description' => $row['description'],
                    'merchant_name' => $row['merchant_name'] ?? null,
                    'amount' => $amount,
                    'tax_amount' => $taxAmount,
                    'receipt_path' => $receiptPath,
                    'is_approved' => true,
                    'notes' => $row['notes'] ?? null,
                ]);

                $total += $amount;
            }

            $claim->update([
                'total_amount' => round($total, 2),
                'approved_amount' => round($total, 2),
            ]);

            return $claim->fresh(['employee', 'items.category']);
        });
    }

    /**
     * Approve submitted expense claim with audited amount.
     */
    public function approveClaim(ExpenseClaim $claim, User $approver, ?float $approvedAmount = null): ExpenseClaim
    {
        $amount = $approvedAmount !== null ? $approvedAmount : (float) $claim->total_amount;

        $claim->update([
            'status' => 'approved',
            'approved_amount' => round($amount, 2),
            'approved_by_id' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        return $claim->fresh();
    }

    /**
     * Reject expense claim with reason.
     */
    public function rejectClaim(ExpenseClaim $claim, User $approver, string $reason): ExpenseClaim
    {
        $claim->update([
            'status' => 'rejected',
            'approved_by_id' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        return $claim->fresh();
    }

    /**
     * Mark approved expense claim as disbursed / reimbursed.
     */
    public function disburseReimbursement(ExpenseClaim $claim, string $paymentReference): ExpenseClaim
    {
        $claim->update([
            'status' => 'reimbursed',
            'payment_reference' => $paymentReference,
            'reimbursed_at' => now(),
        ]);

        return $claim->fresh();
    }

    /**
     * Update an existing expense claim and sync items.
     */
    public function updateClaim(ExpenseClaim $claim, array $claimData, array $items): ExpenseClaim
    {
        $isCompanyDirect = (bool) ($claimData['is_company_direct'] ?? false);
        $employeeId = $claimData['employee_id'] ?? null;

        if (!$isCompanyDirect && !$employeeId) {
            $employeeId = $claim->employee_id ?? Employee::first()?->id;
        }

        return DB::transaction(function () use ($claim, $claimData, $items, $employeeId, $isCompanyDirect) {
            $claim->update([
                'employee_id' => $isCompanyDirect ? null : $employeeId,
                'is_company_direct' => $isCompanyDirect,
                'payee_vendor_name' => $isCompanyDirect ? ($claimData['payee_vendor_name'] ?? null) : null,
                'payment_method' => $claimData['payment_method'] ?? $claim->payment_method,
                'title' => $claimData['title'] ?? $claim->title,
                'description' => $claimData['description'] ?? $claim->description,
                'claim_date' => $claimData['claim_date'] ?? $claim->claim_date,
                'disbursement_mode' => $claimData['disbursement_mode'] ?? $claim->disbursement_mode,
                'service_ticket_id' => $claimData['service_ticket_id'] ?? null,
            ]);

            $existingItemIds = [];
            $total = 0.00;

            foreach ($items as $row) {
                $amount = (float) ($row['amount'] ?? 0.0);
                $taxAmount = (float) ($row['tax_amount'] ?? 0.0);
                $receiptPath = $row['receipt_path'] ?? null;

                $file = $row['receipt'] ?? ($row['receipt_file'] ?? null);
                if ($file instanceof UploadedFile) {
                    $receiptPath = $file->store('expense_receipts', 'public');
                }

                if (!empty($row['id'])) {
                    $item = ExpenseItem::where('expense_claim_id', $claim->id)->find($row['id']);
                    if ($item) {
                        $updateData = [
                            'expense_category_id' => $row['expense_category_id'],
                            'expense_date' => $row['expense_date'] ?? now()->toDateString(),
                            'description' => $row['description'],
                            'merchant_name' => $row['merchant_name'] ?? null,
                            'amount' => $amount,
                            'tax_amount' => $taxAmount,
                            'notes' => $row['notes'] ?? null,
                        ];
                        if ($receiptPath) {
                            $updateData['receipt_path'] = $receiptPath;
                        }
                        $item->update($updateData);
                        $existingItemIds[] = $item->id;
                        $total += $amount;
                        continue;
                    }
                }

                $newItem = ExpenseItem::create([
                    'expense_claim_id' => $claim->id,
                    'expense_category_id' => $row['expense_category_id'],
                    'expense_date' => $row['expense_date'] ?? now()->toDateString(),
                    'description' => $row['description'],
                    'merchant_name' => $row['merchant_name'] ?? null,
                    'amount' => $amount,
                    'tax_amount' => $taxAmount,
                    'receipt_path' => $receiptPath,
                    'is_approved' => true,
                    'notes' => $row['notes'] ?? null,
                ]);
                $existingItemIds[] = $newItem->id;
                $total += $amount;
            }

            ExpenseItem::where('expense_claim_id', $claim->id)
                ->whereNotIn('id', $existingItemIds)
                ->delete();

            $claim->update([
                'total_amount' => round($total, 2),
                'approved_amount' => round($total, 2),
            ]);

            return $claim->fresh(['employee', 'items.category']);
        });
    }

    /**
     * Delete an expense claim and all its items.
     */
    public function deleteClaim(ExpenseClaim $claim): bool
    {
        return DB::transaction(function () use ($claim) {
            foreach ($claim->items as $item) {
                if ($item->receipt_path) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($item->receipt_path);
                }
                $item->delete();
            }

            return (bool) $claim->delete();
        });
    }
}
