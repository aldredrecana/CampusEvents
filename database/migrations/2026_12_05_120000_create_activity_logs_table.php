<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Who did what, and when: undo check-ins, manual check-ins, role changes, excuse decisions, and so on.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();          // who did it
            $table->string('action', 50)->index();                                             // e.g. checkin.removed
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();         // which event (if any)
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete(); // which student/user (if any)
            $table->string('description');                                                     // readable sentence
            $table->json('details')->nullable();                                               // extra facts (reason, old/new role)
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
