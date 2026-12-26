<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('code_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('entity', 20)->unique();          // student | teacher
            $t->string('pattern', 40);                   // e.g. KH-{YYYY}-{SEQ}
            $t->unsignedTinyInteger('padding')->default(4);
            $t->unsignedBigInteger('start_number')->default(1);
            $t->string('reset_period', 10)->default('never'); // never | yearly | monthly
            $t->string('current_period', 10)->nullable();
            $t->unsignedBigInteger('last_number')->default(0);
            $t->timestamps();
        });

        DB::table('code_sequences')->insert([
            ['entity' => 'student', 'pattern' => 'KH-{YYYY}-{SEQ}', 'padding' => 4, 'start_number' => 1, 'reset_period' => 'yearly', 'created_at' => now(), 'updated_at' => now()],
            ['entity' => 'teacher', 'pattern' => 'T-{SEQ}', 'padding' => 3, 'start_number' => 1, 'reset_period' => 'never', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('code_sequences');
    }
};
