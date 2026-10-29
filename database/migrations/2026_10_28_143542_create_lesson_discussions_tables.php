<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lesson_discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->foreignId('lesson_id')->constrained('lessons')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('instructor_id')->constrained('users')->onDelete('cascade');
            $table->string('status', 20)->default('pending'); // pending, answered, closed
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamps();

            // Indexes for fast querying
            $table->index(['course_id', 'lesson_id', 'student_id']);
            $table->index(['instructor_id', 'status']);
        });

        Schema::create('lesson_discussion_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_discussion_id')->constrained('lesson_discussions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['lesson_discussion_id', 'is_read']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_discussion_messages');
        Schema::dropIfExists('lesson_discussions');
    }
};
