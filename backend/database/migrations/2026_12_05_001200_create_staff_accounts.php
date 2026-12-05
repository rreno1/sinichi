<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_accounts', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            $table->string('state', 24)->default('pending');
            $table->boolean('verification')->default(false);
            $table->boolean('billing')->default(false);
            $table->char('setup_digest', 64)->nullable();
            $table->timestamp('setup_expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('staff_access_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 32);
            $table->string('state', 24);
            $table->boolean('verification');
            $table->boolean('billing');
            $table->timestamp('created_at');
            $table->index(['staff_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_access_events');
        Schema::dropIfExists('staff_accounts');
    }
};
