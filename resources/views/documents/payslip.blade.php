@extends('documents.layouts.pdf', ['documentTitle' => 'Payslip ' . $payroll->payroll_code . ' (' . $payroll->month_label . ')'])

@section('document-header-meta')
    <h2 class="document-title" style="color: #4338ca;">STATUTORY PAYSLIP</h2>
    <div class="doc-meta">
        <strong>Pay Period:</strong> <span class="font-bold">{{ $payroll->month_label }}</span><br>
        <strong>Slip Reference #:</strong> <span class="font-mono font-bold">{{ $payroll->payroll_code }}</span><br>
        <strong>Disbursement Status:</strong> <span class="font-bold" style="color: {{ $payroll->status === 'paid' ? '#059669' : '#d97706' }};">{{ strtoupper($payroll->status) }}</span><br>
        <strong>Generated On:</strong> {{ $payroll->created_at->format('d-M-Y H:i') }}
    </div>
@endsection

@section('content')
    {{-- Employee Particulars & Statutory Identifiers --}}
    <table class="w-full address-box collapse">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 15px;">
                <div class="address-title">Employee Details:</div>
                <div class="party-name">{{ $payroll->employee->full_name }}</div>
                <div class="party-details">
                    <strong>Employee ID:</strong> <span class="font-mono font-bold">{{ $payroll->employee->employee_code }}</span><br>
                    <strong>Department:</strong> {{ $payroll->employee->department->name ?? 'General Workforce' }}<br>
                    <strong>Designation:</strong> {{ $payroll->employee->designation->name ?? 'Staff Specialist' }}<br>
                    <strong>Joining Date:</strong> {{ $payroll->employee->date_of_joining ? $payroll->employee->date_of_joining->format('d-M-Y') : '—' }}<br>
                    <strong>Employment Type:</strong> {{ ucfirst(str_replace('_', ' ', $payroll->employee->employment_type->value ?? 'Full Time')) }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; padding-left: 15px; border-left: 1px solid #e2e8f0;">
                <div class="address-title">Bank & Statutory Accounts:</div>
                <div class="party-details" style="margin-top: 4px;">
                    <strong>Bank Name:</strong> {{ $payroll->employee->bank_name ?? 'Corporate Salary Account' }}<br>
                    <strong>Account Number:</strong> <span class="font-mono font-bold">{{ $payroll->employee->bank_account_number ?? 'Direct Electronic Deposit' }}</span><br>
                    <strong>IFSC Code:</strong> <span class="font-mono">{{ $payroll->employee->bank_ifsc_code ?? '—' }}</span><br>
                    <strong>Income Tax PAN:</strong> <span class="font-mono font-bold">{{ $payroll->employee->pan_number ?? 'NOT RECORDED' }}</span><br>
                    <strong>Aadhaar / UAN:</strong> <span class="font-mono">{{ $payroll->employee->aadhaar_number ?? '—' }}</span>
                </div>
            </td>
        </tr>
    </table>

    {{-- Attendance Summary Strip --}}
    <table class="w-full collapse" style="margin-bottom: 15px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px;">
        <tr>
            <td style="padding: 8px 12px; width: 25%; border-right: 1px solid #e2e8f0;">
                <div style="font-size: 8.5px; color: #64748b; font-weight: bold; text-transform: uppercase;">Days Present</div>
                <div style="font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px;">{{ $payroll->attendance_days }} Days</div>
            </td>
            <td style="padding: 8px 12px; width: 25%; border-right: 1px solid #e2e8f0;">
                <div style="font-size: 8.5px; color: #64748b; font-weight: bold; text-transform: uppercase;">Logged Hours</div>
                <div style="font-size: 13px; font-weight: bold; color: #4338ca; margin-top: 2px;">{{ number_format($payroll->total_hours_worked, 2) }} hrs</div>
            </td>
            <td style="padding: 8px 12px; width: 25%; border-right: 1px solid #e2e8f0;">
                <div style="font-size: 8.5px; color: #64748b; font-weight: bold; text-transform: uppercase;">Disbursement Mode</div>
                <div style="font-size: 12px; font-weight: bold; color: #0f172a; margin-top: 2px; text-transform: uppercase;">{{ str_replace('_', ' ', $payroll->payment_method) }}</div>
            </td>
            <td style="padding: 8px 12px; width: 25%;">
                <div style="font-size: 8.5px; color: #64748b; font-weight: bold; text-transform: uppercase;">Payment Date</div>
                <div style="font-size: 12px; font-weight: bold; color: #059669; margin-top: 2px;">
                    {{ $payroll->payment_date ? $payroll->payment_date->format('d-M-Y') : 'Pending Release' }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Earnings and Deductions Two-Column Ledger Table --}}
    <table class="w-full collapse items-table" style="margin-top: 5px;">
        <thead>
            <tr>
                <th class="text-left" style="width: 32%; background-color: #f1f5f9; color: #1e293b;">Earnings Component</th>
                <th class="text-right" style="width: 18%; background-color: #f1f5f9; color: #1e293b; border-right: 2px solid #cbd5e1;">Amount (INR)</th>
                <th class="text-left" style="width: 32%; background-color: #f1f5f9; color: #1e293b;">Statutory Deductions</th>
                <th class="text-right" style="width: 18%; background-color: #f1f5f9; color: #1e293b;">Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Basic Salary</td>
                <td class="text-right font-mono" style="border-right: 2px solid #cbd5e1;">{{ number_format($payroll->basic_salary, 2) }}</td>
                <td>Provident Fund (PF - 12%)</td>
                <td class="text-right font-mono" style="color: #dc2626;">{{ number_format($payroll->provident_fund, 2) }}</td>
            </tr>
            <tr style="background: #f8fafc;">
                <td>House Rent Allowance (HRA)</td>
                <td class="text-right font-mono" style="border-right: 2px solid #cbd5e1;">{{ number_format($payroll->hra, 2) }}</td>
                <td>ESIC Contribution</td>
                <td class="text-right font-mono" style="color: #dc2626;">{{ number_format($payroll->esic, 2) }}</td>
            </tr>
            <tr>
                <td>Conveyance Allowance</td>
                <td class="text-right font-mono" style="border-right: 2px solid #cbd5e1;">{{ number_format($payroll->conveyance_allowance, 2) }}</td>
                <td>Professional Tax (PT)</td>
                <td class="text-right font-mono" style="color: #dc2626;">{{ number_format($payroll->professional_tax, 2) }}</td>
            </tr>
            <tr style="background: #f8fafc;">
                <td>Special Performance Allowance</td>
                <td class="text-right font-mono" style="border-right: 2px solid #cbd5e1;">{{ number_format($payroll->special_allowance, 2) }}</td>
                <td>Income Tax TDS / Withholding</td>
                <td class="text-right font-mono" style="color: #dc2626;">{{ number_format($payroll->income_tax_tds, 2) }}</td>
            </tr>
            @if($payroll->reimbursements > 0)
            <tr style="background: #ecfdf5;">
                <td style="color: #065f46; font-weight: bold;">Non-Taxable Expense Reimbursements</td>
                <td class="text-right font-mono font-bold" style="color: #059669; border-right: 2px solid #cbd5e1;">{{ number_format($payroll->reimbursements, 2) }}</td>
                <td style="color: #64748b; font-style: italic;">Disbursed via Corporate Payroll</td>
                <td class="text-right font-mono" style="color: #64748b;">—</td>
            </tr>
            @endif
            @if($payroll->loss_of_pay_amount > 0)
            <tr>
                <td style="color: #64748b; font-style: italic;">Absence / Loss of Pay ({{ $payroll->loss_of_pay_days }}d)</td>
                <td class="text-right font-mono" style="border-right: 2px solid #cbd5e1; color: #64748b;">—</td>
                <td>Loss of Pay Deduction ({{ $payroll->loss_of_pay_days }} Days LOP)</td>
                <td class="text-right font-mono" style="color: #dc2626; font-weight: bold;">{{ number_format($payroll->loss_of_pay_amount, 2) }}</td>
            </tr>
            @endif
            @if($payroll->fines_deduction > 0)
            <tr style="background: #f8fafc;">
                <td style="color: #64748b; font-style: italic;">Disciplinary Infractions</td>
                <td class="text-right font-mono" style="border-right: 2px solid #cbd5e1; color: #64748b;">—</td>
                <td>Disciplinary Penalties / Fines</td>
                <td class="text-right font-mono" style="color: #dc2626; font-weight: bold;">{{ number_format($payroll->fines_deduction, 2) }}</td>
            </tr>
            @endif
            <tr style="border-top: 2px solid #cbd5e1; font-weight: bold; background: #e2e8f0;">
                <td style="color: #0f172a; padding: 8px;">
                    TOTAL GROSS EARNINGS
                    @if($payroll->reimbursements > 0)
                        <span style="font-size: 8px; font-weight: normal; color: #059669;">(+₹{{ number_format($payroll->reimbursements, 2) }} Reimb.)</span>
                    @endif
                </td>
                <td class="text-right font-mono font-bold" style="color: #0f172a; padding: 8px; border-right: 2px solid #cbd5e1;">
                    ₹{{ number_format($payroll->gross_earnings, 2) }}
                </td>
                <td style="color: #0f172a; padding: 8px;">TOTAL DEDUCTIONS</td>
                <td class="text-right font-mono font-bold" style="color: #dc2626; padding: 8px;">
                    ₹{{ number_format($payroll->total_deductions, 2) }}
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Net Salary Highlight Callout Box --}}
    <table class="w-full collapse" style="margin-top: 20px; border: 2px solid #4338ca; border-radius: 6px; background: #eef2ff;">
        <tr>
            <td style="padding: 14px 18px;">
                <div style="font-size: 9.5px; font-weight: bold; text-transform: uppercase; color: #4338ca; letter-spacing: 0.5px;">
                    Net Disbursed Take-Home Pay ({{ $payroll->reimbursements > 0 ? 'Gross + Non-Taxable Reimbursements - Total Deductions' : 'Gross - Total Deductions' }})
                </div>
                <div style="font-size: 22px; font-weight: 900; color: #1e1b4b; font-family: 'DejaVu Sans Mono', monospace; margin-top: 4px;">
                    ₹{{ number_format($payroll->net_salary, 2) }}
                </div>
                <div style="font-size: 10px; color: #4338ca; font-weight: bold; margin-top: 2px;">
                    Amount in Words: {{ $payroll->netSalaryWords() }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Sign-off and Verification Footer --}}
    <table class="w-full collapse" style="margin-top: 45px;">
        <tr>
            <td style="width: 50%; vertical-align: bottom;">
                <div style="font-size: 9px; color: #64748b; line-height: 1.4;">
                    <strong>Note:</strong> This is an authentic, system-generated electronic payroll record produced by the Enterprise Workforce Management System. Retention of this payslip is advised for personal statutory and tax filing purposes.
                </div>
            </td>
            <td style="width: 50%; text-align: right; vertical-align: bottom;">
                <div style="display: inline-block; text-align: center;">
                    <div style="font-size: 11px; font-weight: bold; color: #0f172a; border-bottom: 1px solid #475569; width: 180px; padding-bottom: 4px;">
                        {{ $payroll->generatedBy->name ?? 'HR & Payroll Controller' }}
                    </div>
                    <div style="font-size: 9px; color: #64748b; text-transform: uppercase; margin-top: 3px;">
                        Authorized Corporate Signatory
                    </div>
                </div>
            </td>
        </tr>
    </table>
@endsection
