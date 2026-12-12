<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->json('attributes')->nullable()->after('faqs');
        });

        Schema::table('course_variants', function (Blueprint $table) {
            $table->json('attribute_values')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('attributes');
        });

        Schema::table('course_variants', function (Blueprint $table) {
            $table->dropColumn('attribute_values');
        });
    }
};
