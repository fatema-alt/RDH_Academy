<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('drive_link_title', 190)->nullable()->after('meta_description');
            $table->string('drive_link', 1000)->nullable()->after('drive_link_title');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['drive_link_title', 'drive_link']);
        });
    }
};
