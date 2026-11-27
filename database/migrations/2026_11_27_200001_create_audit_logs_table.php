<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 32);
            $table->char('ip_hash', 64)->nullable(); // HMAC of the IP, never the raw address
            $table->timestamp('created_at')->useCurrent()->index(); // retention purge by age
            $table->index(['user_id', 'created_at']); // a user's security history, newest first
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
