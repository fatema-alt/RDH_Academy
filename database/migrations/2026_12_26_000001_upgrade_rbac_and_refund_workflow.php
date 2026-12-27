<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('is_staff')->default(false)->after('description');
            $table->boolean('is_system')->default(false)->after('is_staff');
        });

        // Preserve existing staff roles safely
        DB::table('roles')
            ->where('slug', '!=', 'student')
            ->update(['is_staff' => true, 'is_system' => true]);

        DB::table('roles')
            ->where('slug', 'student')
            ->update(['is_staff' => false, 'is_system' => true]);

        Schema::table('refunds', function (Blueprint $table) {
            $table->foreignId('initiated_by')->nullable()->after('processed_by')->constrained('users')->nullOnDelete();
            $table->timestamp('initiated_at')->nullable()->after('initiated_by');
            $table->foreignId('approved_by')->nullable()->after('initiated_at')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('initiated_by');
            $table->dropColumn(['initiated_at', 'approved_at']);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['is_staff', 'is_system']);
        });
    }
};
