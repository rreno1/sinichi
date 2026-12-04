<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_video_rooms', function (Blueprint $table) {
            $table->foreignId('consultation_id')->primary()->constrained()->cascadeOnDelete();
            $table->uuid('generation');
            $table->char('patient_client', 64)->nullable();
            $table->char('doctor_client', 64)->nullable();
            $table->timestamp('patient_seen_at')->nullable();
            $table->timestamp('doctor_seen_at')->nullable();
            $table->mediumText('offer')->nullable();
            $table->mediumText('answer')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_video_rooms');
    }
};
