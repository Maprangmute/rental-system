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
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('prefix')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('nickname')->nullable();
            $table->string('citizen_id')->nullable()->index();
            $table->string('passport')->nullable()->index();
            $table->string('phone')->index();
            $table->string('email')->nullable()->index();
            $table->string('line_user_id')->nullable()->index();
            $table->text('address')->nullable();
            $table->text('emergency_contact')->nullable();
            $table->string('tenant_photo_path')->nullable();
            $table->string('id_document_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
