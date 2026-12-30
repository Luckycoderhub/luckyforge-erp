<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('irn', 64)->nullable()->unique()->after('status');
            $table->string('ack_no', 32)->nullable()->after('irn');
            $table->timestamp('ack_date')->nullable()->after('ack_no');
            $table->longText('signed_invoice')->nullable()->after('ack_date');
            $table->longText('signed_qr_code')->nullable()->after('signed_invoice');
            $table->string('eway_bill_no', 16)->nullable()->after('signed_qr_code');
            $table->timestamp('eway_bill_valid_until')->nullable()->after('eway_bill_no');
            $table->enum('einvoice_status', ['pending', 'generated', 'failed', 'cancelled'])->default('pending')->after('eway_bill_valid_until');
            $table->text('einvoice_error')->nullable()->after('einvoice_status');
        });

        Schema::table('delivery_notes', function (Blueprint $table) {
            $table->string('eway_bill_no', 16)->nullable()->after('tracking_number');
            $table->timestamp('eway_bill_valid_until')->nullable()->after('eway_bill_no');
            $table->string('transporter_id', 15)->nullable()->after('shipping_carrier'); // Transporter GSTIN
            $table->string('transporter_name', 128)->nullable()->after('transporter_id');
            $table->string('vehicle_number', 20)->nullable()->after('transporter_name');
            $table->unsignedInteger('distance_km')->default(50)->after('vehicle_number');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'irn', 'ack_no', 'ack_date', 'signed_invoice',
                'signed_qr_code', 'eway_bill_no', 'eway_bill_valid_until',
                'einvoice_status', 'einvoice_error',
            ]);
        });

        Schema::table('delivery_notes', function (Blueprint $table) {
            $table->dropColumn([
                'eway_bill_no', 'eway_bill_valid_until', 'transporter_id',
                'transporter_name', 'vehicle_number', 'distance_km',
            ]);
        });
    }
};
