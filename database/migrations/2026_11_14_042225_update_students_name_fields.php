<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('first_name_en')->nullable()->after('student_id');
            $table->string('last_name_en')->nullable()->after('first_name_en');

            $table->string('first_name_km')->nullable()->after('last_name_en');
            $table->string('last_name_km')->nullable()->after('first_name_km');
        });
    }

    public function down(): void
    {
        $columns = [
            'first_name_en',
            'last_name_en',
            'first_name_km',
            'last_name_km',
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('students', $column)) {
                Schema::table('students', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
