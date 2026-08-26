<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel')->index();
            $table->string('event')->index();
            $table->nullableMorphs('notifiable');
            $table->string('recipient')->nullable()->index();
            $table->text('message');
            $table->string('status')->default('PENDING')->index();
            $table->string('dedupe_key')->nullable()->unique();
            $table->json('response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
