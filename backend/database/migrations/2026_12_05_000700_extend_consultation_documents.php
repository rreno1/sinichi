<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultation_documents', function (Blueprint $table) {
            $table->uuid('document_reference')->nullable()->unique();
            $table->foreignId('supersedes_id')->nullable()->unique()->constrained('consultation_documents')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('format', 20)->default('legacy_text');
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('consultation_document_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('consultation_documents')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 24);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_document_access');
        Schema::table('consultation_documents', function (Blueprint $table) {
            $table->dropForeign(['supersedes_id']);
            $table->dropUnique(['supersedes_id']);
            $table->dropUnique(['document_reference']);
            $table->dropColumn(['document_reference', 'supersedes_id', 'version', 'format', 'reviewed_at']);
        });
    }
};
