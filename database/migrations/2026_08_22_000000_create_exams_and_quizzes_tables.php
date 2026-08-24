<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create exams table
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('duration_minutes');
            $table->unsignedTinyInteger('pass_percentage')->default(50);
            $table->decimal('total_marks', 8, 2);
            $table->unsignedInteger('max_attempts')->default(1);
            $table->boolean('is_published')->default(false);
            $table->enum('show_answers_mode', ['immediately', 'after_exam_ends', 'specific_date', 'manual', 'never'])->default('immediately');
            $table->timestamp('answers_visible_at')->nullable();
            $table->boolean('is_answers_visible')->default(false);
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->timestamps();
        });

        // 2. Create questions table
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->onDelete('cascade');
            $table->text('question_text');
            $table->string('image_path')->nullable();
            $table->enum('question_type', ['mcq', 'true_false', 'essay']);
            $table->enum('essay_submission_type', ['text_only', 'file_only', 'both'])->nullable();
            $table->decimal('marks', 5, 2);
            $table->text('explanation')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 3. Create question_options table
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->onDelete('cascade');
            $table->text('option_text')->nullable();
            $table->string('option_image')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
        });

        // 4. Create exam_attempts table
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->enum('status', ['in_progress', 'completed', 'timed_out'])->default('in_progress');
            $table->enum('grading_status', ['auto_graded', 'pending_teacher_grade', 'fully_graded'])->default('auto_graded');
            $table->decimal('score', 5, 2)->default(0.00);
            $table->decimal('percentage', 5, 2)->default(0.00);
            $table->integer('violation_count')->default(0);
            $table->timestamps();
        });

        // 5. Create student_answers table
        Schema::create('student_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('exam_attempts')->onDelete('cascade');
            $table->foreignId('question_id')->constrained('questions')->onDelete('cascade');
            $table->foreignId('selected_option_id')->nullable()->constrained('question_options')->onDelete('set null');
            $table->longText('student_text')->nullable();
            $table->string('student_file_path')->nullable();
            $table->boolean('is_graded')->default(false);
            $table->decimal('score_obtained', 5, 2)->default(0.00);
            $table->text('teacher_feedback')->nullable();
            $table->timestamps();
        });

        // 6. Update lessons table
        Schema::table('lessons', function (Blueprint $table) {
            $table->foreignId('exam_id')->nullable()->constrained('exams')->onDelete('set null');
            $table->foreignId('prerequisite_exam_id')->nullable()->constrained('exams')->onDelete('set null');
            $table->unsignedTinyInteger('required_pass_percentage')->default(50);
            $table->boolean('is_prerequisite_mandatory')->default(true);
        });

        // 7. Create lesson_student_exceptions table
        Schema::create('lesson_student_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('granted_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['lesson_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_student_exceptions');

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropForeign(['lessons_exam_id_foreign']);
            $table->dropForeign(['lessons_prerequisite_exam_id_foreign']);
            $table->dropColumn(['exam_id', 'prerequisite_exam_id', 'required_pass_percentage', 'is_prerequisite_mandatory']);
        });

        Schema::dropIfExists('student_answers');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exams');
    }
};
