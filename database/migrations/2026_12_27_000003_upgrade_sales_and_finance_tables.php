<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->json('course_ids')->nullable()->after('min_order_amount');
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->string('gateway_refund_reference', 120)->nullable()->after('status');
            $table->string('refund_method', 30)->default('manual')->after('gateway_refund_reference');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->boolean('is_offline')->default(false)->after('gateway');
            $table->string('reconciliation_status', 30)->default('unreconciled')->after('status'); // unreconciled, matched, exception, resolved
            $table->timestamp('reconciled_at')->nullable()->after('reconciliation_status');
            $table->foreignId('reconciled_by')->nullable()->after('reconciled_at')->constrained('users')->nullOnDelete();
            $table->string('reconciliation_notes')->nullable()->after('reconciled_by');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reconciled_by');
            $table->dropColumn(['is_offline', 'reconciliation_status', 'reconciled_at', 'reconciliation_notes']);
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->dropColumn(['gateway_refund_reference', 'refund_method']);
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('course_ids');
        });
    }
};
