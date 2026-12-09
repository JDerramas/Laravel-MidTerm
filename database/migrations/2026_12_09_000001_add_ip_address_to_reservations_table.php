<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('reservations', 'ip_address')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->string('ip_address', 45)->nullable()->after('student_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reservations', 'ip_address')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropIndex(['ip_address']);
                $table->dropColumn('ip_address');
            });
        }
    }
};
