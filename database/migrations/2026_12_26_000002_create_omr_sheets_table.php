<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('omr_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sheet_code', 5)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('image_path')->nullable();
            $table->json('answers')->nullable();
            $table->json('raw')->nullable();
            $table->decimal('score', 6, 2)->nullable();
            $table->float('confidence')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'student_id']);
            $table->unique(['assessment_id', 'sheet_code']);
        });

        Schema::table('grades', function (Blueprint $table) {
            $table->foreignId('omr_sheet_id')->nullable()->after('student_id')->constrained('omr_sheets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn('omr_sheet_id');
        });

        Schema::dropIfExists('omr_sheets');
    }
};
