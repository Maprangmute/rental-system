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
        Schema::table('meters', function (Blueprint $table) {
            $table->date('installed_at')->nullable()->after('active');
            $table->date('removed_at')->nullable()->after('installed_at');
        });

        Schema::table('meter_readings', function (Blueprint $table) {
            $table->foreignId('billing_cycle_id')->nullable()->after('contract_id')->constrained()->nullOnDelete();
            $table->decimal('calculated_amount', 12, 2)->default(0)->after('amount');
            $table->string('anomaly_status')->nullable()->after('is_initial')->index();
            $table->text('anomaly_message')->nullable()->after('anomaly_status');
            $table->text('reset_reason')->nullable()->after('meter_reset');
            $table->string('old_meter_photo_path')->nullable()->after('reset_reason');
            $table->string('new_meter_serial')->nullable()->after('old_meter_photo_path');

            $table->unique(['room_id', 'meter_type', 'billing_cycle_id']);
            $table->index(['billing_cycle_id', 'meter_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            $table->dropUnique(['room_id', 'meter_type', 'billing_cycle_id']);
            $table->dropIndex(['billing_cycle_id', 'meter_type']);
            $table->dropColumn([
                'billing_cycle_id',
                'calculated_amount',
                'anomaly_status',
                'anomaly_message',
                'reset_reason',
                'old_meter_photo_path',
                'new_meter_serial',
            ]);
        });

        Schema::table('meters', function (Blueprint $table) {
            $table->dropColumn(['installed_at', 'removed_at']);
        });
    }
};
