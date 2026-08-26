<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->decimal('submitted_amount', 12, 2)->nullable();
            $table->string('slip_path');
            $table->string('file_hash', 64)->index();
            $table->text('qr_payload')->nullable();
            $table->string('transaction_reference')->nullable()->index();
            $table->decimal('detected_amount', 12, 2)->nullable();
            $table->string('verification_provider')->default('MANUAL');
            $table->string('verification_status')->default('PENDING')->index();
            $table->text('verification_message')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['file_hash', 'verification_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_submissions');
    }
};
