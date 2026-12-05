<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultation_payments', function (Blueprint $table) {
            $table->char('saved_token_digest', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('consultation_payments', function (Blueprint $table) {
            $table->dropColumn('saved_token_digest');
        });
    }
};
