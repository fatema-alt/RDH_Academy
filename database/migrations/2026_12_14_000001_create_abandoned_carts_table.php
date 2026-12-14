<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('abandoned_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id')->index();
            $table->string('student_name')->nullable();
            $table->string('student_email')->nullable()->index();
            $table->string('student_phone')->nullable()->index();
            $table->text('billing_address')->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('sender_number', 30)->nullable();
            $table->string('transaction_reference', 120)->nullable();
            $table->json('cart_items')->nullable();
            $table->decimal('cart_total', 12, 2)->default(0);
            $table->string('coupon_code', 50)->nullable();
            $table->string('status', 30)->default('abandoned')->index();
            $table->foreignId('recovered_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abandoned_carts');
    }
};
