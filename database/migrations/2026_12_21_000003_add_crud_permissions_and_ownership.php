<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->boolean('can_manage_students')->default(false)->after('can_export_students');
            $table->boolean('can_manage_classes')->default(false)->after('can_manage_students');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('created_by')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('created_by')
                ->nullable()
                ->after('room')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn([
                'can_manage_students',
                'can_manage_classes',
            ]);
        });
    }
};
