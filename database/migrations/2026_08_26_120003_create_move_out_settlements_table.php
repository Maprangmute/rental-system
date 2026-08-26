<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('move_out_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('move_out_date')->index();
            $table->decimal('final_electricity_previous', 12, 2)->default(0);
            $table->decimal('final_electricity_current', 12, 2)->default(0);
            $table->decimal('final_electricity_amount', 12, 2)->default(0);
            $table->decimal('final_water_previous', 12, 2)->default(0);
            $table->decimal('final_water_current', 12, 2)->default(0);
            $table->decimal('final_water_amount', 12, 2)->default(0);
            $table->decimal('damage_amount', 12, 2)->default(0);
            $table->decimal('outstanding_amount', 12, 2)->default(0);
            $table->decimal('deposit_remaining_before', 12, 2)->default(0);
            $table->decimal('total_deduction', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->decimal('tenant_pay_amount', 12, 2)->default(0);
            $table->string('status')->default('DRAFT')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('move_out_settlements');
    }
};
