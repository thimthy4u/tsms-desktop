<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('lesson_plans', function (Blueprint $t) {
            $t->string('chapter_title')->nullable();
            $t->text('content_outline')->nullable();
            $t->text('objective_knowledge')->nullable();
            $t->text('objective_skills')->nullable();
            $t->text('objective_attitude')->nullable();
            $t->text('teaching_methods')->nullable();
            $t->unsignedSmallInteger('presentation_minutes')->default(0);
            $t->unsignedSmallInteger('practice_minutes')->default(0);
            $t->json('steps')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lesson_plans', fn (Blueprint $t) => $t->dropColumn([
            'chapter_title', 'content_outline', 'objective_knowledge', 'objective_skills',
            'objective_attitude', 'teaching_methods', 'presentation_minutes', 'practice_minutes', 'steps',
        ]));
    }
};
