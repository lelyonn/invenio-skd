<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_lockouts', function (Blueprint $table) {
            $table->id();
            $table->string('identifier')->index(); // Menyimpan email atau NIM
            $table->string('ip_address', 45)->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable(); // Waktu boleh mencoba lagi (delay / lockout)
            $table->timestamp('locked_until')->nullable(); // Penanda status lockout penuh
            $table->timestamps();

            $table->unique(['identifier', 'ip_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_lockouts');
    }
};