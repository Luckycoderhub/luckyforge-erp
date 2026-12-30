<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EInvoiceSetting extends Model
{
    protected $table = 'einvoice_settings';

    protected $fillable = [
        'provider',
        'environment',
        'mock_mode',
        'sandbox_base_url',
        'production_base_url',
        'client_id',
        'client_secret',
        'username',
        'password',
        'gstin',
        'auth_token',
        'token_expires_at',
        'auto_generate_on_delivery',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'mock_mode' => 'boolean',
            'token_expires_at' => 'datetime',
            'auto_generate_on_delivery' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Safely decrypt stored portal password.
     */
    public function getDecryptedPassword(): ?string
    {
        if (empty($this->password)) {
            return null;
        }

        try {
            return decrypt($this->password);
        } catch (\Throwable) {
            return $this->password;
        }
    }
}
