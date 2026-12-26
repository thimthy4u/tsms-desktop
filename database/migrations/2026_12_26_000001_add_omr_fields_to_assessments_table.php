<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->boolean('omr_enabled')->default(false);
            $table->unsignedTinyInteger('option_count')->default(4);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('instructions')->nullable();
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->text('question_text')->nullable();
            $table->json('choices')->nullable();
            $table->string('correct_option', 1)->nullable();
            $table->decimal('points', 5, 2)->default(1);
            $table->timestamps();

            $table->unique(['assessment_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_questions');

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn(['omr_enabled', 'option_count', 'duration_minutes', 'instructions']);
        });
    }
};
