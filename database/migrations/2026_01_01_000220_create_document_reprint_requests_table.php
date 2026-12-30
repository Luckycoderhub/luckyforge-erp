<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_reprint_requests', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 32); // 'delivery_note', 'invoice'
            $table->unsignedBigInteger('document_id');
            $table->string('document_number', 64);
            $table->foreignId('requested_by_id')->constrained('users')->cascadeOnDelete();
            $table->text('reason'); // e.g. "Original paper lost by carrier at gate"
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->unsignedInteger('reprint_count')->default(0);
            $table->timestamps();

            $table->index(['document_type', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_reprint_requests');
    }
};
