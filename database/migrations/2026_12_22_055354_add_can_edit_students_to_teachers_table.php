<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->boolean('can_edit_students')
                ->default(false)
                ->after('can_export_students');
        });

        DB::table('teachers')
            ->where('can_manage_students', true)
            ->update(['can_edit_students' => true]);
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn('can_edit_students');
        });
    }
};
