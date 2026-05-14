<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'reference_code')) {
                $table->string('reference_code')->nullable()->unique()->after('id');
            }

            if (Schema::hasColumn('bookings', 'admin_notes')) {
                $table->dropColumn('admin_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('special_requests');
            }

            if (Schema::hasColumn('bookings', 'reference_code')) {
                $table->dropColumn('reference_code');
            }
        });
    }
};
