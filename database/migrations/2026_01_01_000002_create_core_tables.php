<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('name_km')->nullable();
            $t->timestamps();
        });

        Schema::create('teachers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('staff_id', 30)->unique();
            $t->string('phone', 30)->nullable();
            $t->timestamps();
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->string('student_id', 30)->unique();
            $t->string('full_name')->index();
            $t->string('gender', 10);
            $t->date('date_of_birth')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('address')->nullable();
            $t->string('guardian_name')->nullable();
            $t->string('guardian_phone', 30)->nullable();
            $t->date('enrollment_date')->nullable();
            $t->string('status', 20)->default('active')->index();
            $t->timestamps();
        });

        Schema::create('classes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('grade_level', 20)->index();
            $t->string('academic_year', 9)->index(); // e.g. 2025-2026
            $t->string('room')->nullable();
            $t->timestamps();
            $t->unique(['name', 'academic_year']);
        });

        Schema::create('class_students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['class_id', 'student_id']);
        });

        Schema::create('teacher_classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['teacher_id', 'class_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['teacher_classes', 'class_students', 'classes', 'students', 'teachers', 'subjects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
