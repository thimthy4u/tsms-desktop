<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $t) {
            $t->string('code', 2)->primary();
            $t->string('name_km')->nullable();
            $t->string('name_en')->nullable();
        });

        Schema::create('districts', function (Blueprint $t) {
            $t->string('code', 4)->primary();
            $t->string('province_code', 2)->index();
            $t->string('name_km')->nullable();
            $t->string('name_en')->nullable();
            $t->foreign('province_code')->references('code')->on('provinces')->cascadeOnDelete();
        });

        Schema::create('communes', function (Blueprint $t) {
            $t->string('code', 6)->primary();
            $t->string('district_code', 4)->index();
            $t->string('name_km')->nullable();
            $t->string('name_en')->nullable();
            $t->foreign('district_code')->references('code')->on('districts')->cascadeOnDelete();
        });

        Schema::create('villages', function (Blueprint $t) {
            $t->string('code', 8)->primary();
            $t->string('commune_code', 6)->index();
            $t->string('name_km')->nullable();
            $t->string('name_en')->nullable();
            $t->foreign('commune_code')->references('code')->on('communes')->cascadeOnDelete();
        });

        // Student address: four codes + the existing free-text `address` (house / street).
        Schema::table('students', function (Blueprint $t) {
            $t->string('province_code', 2)->nullable()->index();
            $t->string('district_code', 4)->nullable()->index();
            $t->string('commune_code', 6)->nullable()->index();
            $t->string('village_code', 8)->nullable()->index();
            $t->foreign('province_code')->references('code')->on('provinces')->nullOnDelete();
            $t->foreign('district_code')->references('code')->on('districts')->nullOnDelete();
            $t->foreign('commune_code')->references('code')->on('communes')->nullOnDelete();
            $t->foreign('village_code')->references('code')->on('villages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $t) {
            $t->dropForeign(['province_code']);
            $t->dropForeign(['district_code']);
            $t->dropForeign(['commune_code']);
            $t->dropForeign(['village_code']);
            $t->dropColumn(['province_code', 'district_code', 'commune_code', 'village_code']);
        });
        foreach (['villages', 'communes', 'districts', 'provinces'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
