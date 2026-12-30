<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_tickets', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->change();
            $table->boolean('is_walkin_customer')->default(false)->after('customer_id');
            $table->string('walkin_customer_name', 128)->nullable()->after('is_walkin_customer');
            $table->string('walkin_customer_phone', 32)->nullable()->after('walkin_customer_name');
            $table->string('walkin_customer_email', 128)->nullable()->after('walkin_customer_phone');
            $table->string('walkin_customer_gstin', 16)->nullable()->after('walkin_customer_email');
            $table->text('walkin_billing_address')->nullable()->after('walkin_customer_gstin');
        });
    }

    public function down(): void
    {
        Schema::table('service_tickets', function (Blueprint $table) {
            $table->dropColumn([
                'is_walkin_customer',
                'walkin_customer_name',
                'walkin_customer_phone',
                'walkin_customer_email',
                'walkin_customer_gstin',
                'walkin_billing_address'
            ]);
        });
    }
};
