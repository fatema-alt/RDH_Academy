<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->foreignId('instructor_id')->nullable()->after('course_id')->constrained()->nullOnDelete();
        });

        Schema::table('instructors', function (Blueprint $table) {
            $table->string('email')->nullable()->after('slug');
            $table->string('phone', 30)->nullable()->after('email');
            $table->text('qualifications')->nullable()->after('title');
            $table->json('specializations')->nullable()->after('qualifications');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('job_title', 120)->nullable()->after('bio');
            $table->text('admin_notes')->nullable()->after('job_title');
            $table->timestamp('last_login_at')->nullable()->after('max_concurrent_sessions');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('issued_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable()->after('issued_by');
            $table->string('revoked_reason')->nullable()->after('revoked_at');
        });

        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->date('session_date');
            $table->string('start_time', 20)->nullable();
            $table->string('end_time', 20)->nullable();
            $table->string('delivery_mode', 20)->default('physical'); // physical, online, hybrid
            $table->string('location')->nullable();
            $table->string('meeting_link')->nullable();
            $table->string('status', 30)->default('scheduled'); // scheduled, completed, cancelled, rescheduled
            $table->dateTime('rescheduled_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('attendance', function (Blueprint $table) {
            $table->foreignId('class_session_id')->nullable()->after('batch_id')->constrained('class_sessions')->nullOnDelete();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->unsignedInteger('max_marks')->default(100);
            $table->string('status', 30)->default('published'); // draft, published, closed
            $table->timestamps();
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('submission_text')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('marks', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->string('status', 30)->default('submitted'); // submitted, graded, resubmit_requested
            $table->timestamps();
            $table->unique(['assignment_id', 'user_id']);
        });

        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_minutes')->default(30);
            $table->decimal('pass_marks', 6, 2)->default(50);
            $table->decimal('total_marks', 6, 2)->default(100);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('mcq'); // mcq, written
            $table->text('question');
            $table->json('options')->nullable();
            $table->text('correct_answer')->nullable();
            $table->decimal('marks', 6, 2)->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('answers')->nullable();
            $table->decimal('score', 6, 2)->nullable();
            $table->boolean('passed')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->text('feedback')->nullable();
            $table->string('status', 30)->default('submitted'); // in_progress, submitted, graded
            $table->timestamps();
        });

        Schema::create('practical_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->json('criteria_scores')->nullable();
            $table->decimal('total_marks', 6, 2)->default(0);
            $table->decimal('max_marks', 6, 2)->default(100);
            $table->string('completion_status', 30)->default('pending'); // pending, competent, needs_improvement
            $table->text('trainer_feedback')->nullable();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('training_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedInteger('capacity')->default(20);
            $table->string('location')->nullable();
            $table->string('status', 30)->default('available'); // available, occupied, maintenance
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('training_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->nullable()->unique();
            $table->string('category', 60)->default('kit'); // kit, equipment, consumable
            $table->unsignedInteger('quantity_total')->default(0);
            $table->unsignedInteger('quantity_available')->default(0);
            $table->string('unit', 30)->default('pcs');
            $table->foreignId('training_room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('in_stock'); // in_stock, low_stock, out_of_stock
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('training_kit_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamp('issued_at');
            $table->timestamp('returned_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_kit_distributions');
        Schema::dropIfExists('training_materials');
        Schema::dropIfExists('training_rooms');
        Schema::dropIfExists('practical_assessments');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('examinations');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');

        Schema::table('attendance', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_session_id');
        });

        Schema::dropIfExists('class_sessions');

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('issued_by');
            $table->dropColumn(['revoked_at', 'revoked_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['job_title', 'admin_notes', 'last_login_at']);
        });

        Schema::table('instructors', function (Blueprint $table) {
            $table->dropColumn(['email', 'phone', 'qualifications', 'specializations']);
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instructor_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
