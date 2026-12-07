<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Each student's private key for making their QR on the phone (offline QR)
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('qr_secret')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('qr_secret');
        });
    }
};
