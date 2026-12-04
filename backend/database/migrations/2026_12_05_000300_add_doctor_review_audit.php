<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_invitations', function (Blueprint $table) {
            $table->foreignId('issued_by')->nullable()->constrained('users')->restrictOnDelete();
        });

        Schema::create('doctor_review_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('credential_id')->nullable()->constrained('doctor_credentials')->restrictOnDelete();
            $table->string('action', 24);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_review_access');
        Schema::table('doctor_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('issued_by');
        });
    }
};
