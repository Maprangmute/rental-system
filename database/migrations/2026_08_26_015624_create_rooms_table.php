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
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('building_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('floor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('room_number');
            $table->string('room_type')->default('STANDARD');
            $table->text('description')->nullable();
            $table->decimal('default_monthly_rate', 12, 2)->default(0);
            $table->decimal('default_daily_rate', 12, 2)->default(0);
            $table->decimal('default_deposit', 12, 2)->default(0);
            $table->decimal('default_electricity_rate', 12, 2)->default(0);
            $table->decimal('default_water_rate', 12, 2)->default(0);
            $table->string('status')->default('VACANT')->index();
            $table->boolean('active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['property_id', 'room_number']);
            $table->index(['room_number', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
