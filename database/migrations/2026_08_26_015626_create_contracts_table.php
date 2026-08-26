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
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_number')->unique();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('rental_type')->default('MONTHLY')->index();
            $table->date('start_date');
            $table->date('expected_end_date')->nullable();
            $table->date('actual_end_date')->nullable();
            $table->decimal('monthly_rate', 12, 2)->nullable();
            $table->decimal('daily_rate', 12, 2)->nullable();
            $table->decimal('deposit_required', 12, 2)->default(0);
            $table->decimal('electricity_rate', 12, 2)->default(0);
            $table->decimal('water_rate', 12, 2)->default(0);
            $table->unsignedTinyInteger('due_day')->default(1);
            $table->unsignedTinyInteger('grace_period_days')->default(0);
            $table->string('prorate_method')->default('FIXED_30');
            $table->string('status')->default('DRAFT')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['room_id', 'status']);
            $table->index(['tenant_id', 'status']);
            $table->index(['start_date', 'expected_end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
