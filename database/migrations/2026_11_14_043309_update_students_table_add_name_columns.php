<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'first_name_en')) {
                $table->string('first_name_en')->nullable()->after('student_id');
            }

            if (!Schema::hasColumn('students', 'last_name_en')) {
                $table->string('last_name_en')->nullable()->after('first_name_en');
            }

            if (!Schema::hasColumn('students', 'first_name_km')) {
                $table->string('first_name_km')->nullable()->after('last_name_en');
            }

            if (!Schema::hasColumn('students', 'last_name_km')) {
                $table->string('last_name_km')->nullable()->after('first_name_km');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('students', 'first_name_en')) {
                $columns[] = 'first_name_en';
            }

            if (Schema::hasColumn('students', 'last_name_en')) {
                $columns[] = 'last_name_en';
            }

            if (Schema::hasColumn('students', 'first_name_km')) {
                $columns[] = 'first_name_km';
            }

            if (Schema::hasColumn('students', 'last_name_km')) {
                $columns[] = 'last_name_km';
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
