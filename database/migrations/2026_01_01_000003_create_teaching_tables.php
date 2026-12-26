<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('attendance', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('status', 10);
            $t->string('note')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['class_id', 'student_id', 'date']);
            $t->index(['class_id', 'date']);
        });

        Schema::create('lesson_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->string('school_name');
            $t->string('title');
            $t->date('lesson_date')->index();
            $t->unsignedSmallInteger('duration_minutes')->default(45);
            $t->text('objectives')->nullable();
            $t->text('materials')->nullable();
            $t->text('teaching_activities')->nullable();
            $t->text('student_activities')->nullable();
            $t->text('assessment_methods')->nullable();
            $t->text('homework')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('type', 20)->default('quiz');
            $t->date('assessment_date')->index();
            $t->decimal('max_score', 6, 2)->default(100);
            $t->timestamps();
        });

        Schema::create('grades', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->decimal('score', 6, 2)->nullable();
            $t->text('feedback')->nullable();
            $t->timestamps();
            $t->unique(['assessment_id', 'student_id']);
        });

        Schema::create('import_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('filename');
            $t->unsignedInteger('total_rows')->default(0);
            $t->unsignedInteger('imported_rows')->default(0);
            $t->unsignedInteger('failed_rows')->default(0);
            $t->json('errors')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['import_histories', 'grades', 'assessments', 'lesson_plans', 'attendance'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
