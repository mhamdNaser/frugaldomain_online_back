<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 254);
            $table->string('subject', 150);
            $table->text('message');
            $table->char('locale', 2)->default('en');
            $table->char('ip_hash', 64)->nullable(); // HMAC, never the raw IP
            $table->timestamp('created_at')->useCurrent()->index(); // 12-month retention purge
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
