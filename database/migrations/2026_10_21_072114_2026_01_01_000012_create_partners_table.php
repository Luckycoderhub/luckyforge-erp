<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partners')) {
            Schema::create('partners', function (Blueprint $table) {
                $table->id();
                $table->string('partner_number', 32)->unique();
                $table->string('name', 255);
                $table->string('type', 20)->index();
                $table->string('tax_id', 64)->nullable();
                $table->string('email', 128)->nullable();
                $table->string('phone', 32)->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('partners') && ! $this->hasForeignKeyReferences()) {
            Schema::dropIfExists('partners');
        }
    }

    private function hasForeignKeyReferences(): bool
    {
        foreach (Schema::getTables() as $table) {
            if ($table['name'] === 'partners') {
                continue;
            }

            foreach (Schema::getForeignKeys($table['name']) as $foreignKey) {
                if (($foreignKey['foreign_table'] ?? null) === 'partners') {
                    return true;
                }
            }
        }

        return false;
    }
};
