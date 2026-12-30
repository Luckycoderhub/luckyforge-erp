<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $table = 'company_settings';

    protected $fillable = [
        'company_name',
        'company_tagline',
        'logo_path',
        'tax_id',
        'email',
        'phone',
        'address',
        'currency_symbol',
        'default_tax_rate',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'bank_swift_bic',
        'invoice_terms',
        'delivery_terms',
        'po_terms',
        'default_routing_operations',
        'demo_gate_enabled',
    ];

    protected function casts(): array
    {
        return [
            'default_tax_rate' => 'decimal:2',
            'default_routing_operations' => 'array',
            'demo_gate_enabled' => 'boolean',
        ];
    }

    public function getTaxIdentifierAttribute(): ?string
    {
        return $this->tax_id;
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo_path) {
            return null;
        }

        if (str_starts_with($this->logo_path, 'data:') || str_starts_with($this->logo_path, 'http')) {
            return $this->logo_path;
        }

        return asset('storage/' . $this->logo_path);
    }

    public function getLogoBase64Attribute(): ?string
    {
        if (!$this->logo_path) {
            return null;
        }

        if (str_starts_with($this->logo_path, 'data:')) {
            return $this->logo_path;
        }

        $candidates = [
            storage_path('app/public/' . $this->logo_path),
            public_path('storage/' . $this->logo_path),
            public_path($this->logo_path),
        ];

        foreach ($candidates as $filePath) {
            if (file_exists($filePath)) {
                $mime = mime_content_type($filePath) ?: 'image/png';
                $data = base64_encode(file_get_contents($filePath));
                return 'data:' . $mime . ';base64,' . $data;
            }
        }

        return null;
    }

    /**
     * Retrieve the singleton company settings instance, initializing with defaults if empty.
     */
    public static function getSettings(): self
    {
        return static::firstOrCreate([], [
            'company_name' => 'LuckyForge ERP',
            'company_tagline' => 'Advanced Industrial & Fabrication Solutions',
            'tax_id' => 'GSTIN23AAACS1234F1Z5',
            'email' => 'billing@enterprisepro.local',
            'phone' => '+1 (800) 555-0199',
            'address' => 'Plot 44, Tech Industrial Park, Sector 8, Industrial Zone',
            'currency_symbol' => '$',
            'default_tax_rate' => 0.00,
            'bank_name' => 'Enterprise Standard Commercial Bank',
            'bank_account_name' => 'LuckyForge ERP',
            'bank_account_number' => 'DEMO-000000',
            'bank_swift_bic' => 'ENTRUS33XXX',
            'invoice_terms' => 'Payment is due according to agreed credit terms. Outstanding balances after the due date are subject to a 1.5% statutory monthly service charge. Thank you for your business.',
            'delivery_terms' => 'Verify the container seal and count all packages upon receipt. Any discrepancies or visible transport damage must be endorsed on this delivery note and reported to the dispatching warehouse within 48 hours.',
            'po_terms' => 'Please cite this PO number on all shipping manifests, packages, and vendor invoices. Delivery must comply with dimensional specifications and quality standards.',
            'default_routing_operations' => [
                'Cutting',
                'Bending',
                'Welding',
                'Painting',
                'Assembly',
                'Quality Inspection',
            ],
        ]);
    }
}
