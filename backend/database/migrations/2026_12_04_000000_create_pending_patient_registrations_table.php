<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_patient_registrations', function (Blueprint $table) {
            $table->char('id', 64)->primary();
            $table->string('email');
            $table->string('name', 120);
            $table->string('password_hash');
            $table->char('code_digest', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('sent_at');
            $table->timestamp('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_patient_registrations');
    }
};
