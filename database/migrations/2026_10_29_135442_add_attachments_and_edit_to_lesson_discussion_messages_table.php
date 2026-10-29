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
        Schema::table('lesson_discussion_messages', function (Blueprint $table) {
            $table->text('message')->nullable()->change();
            $table->string('attachment_type', 20)->nullable()->after('message'); // 'audio', 'image', 'file'
            $table->string('attachment_path', 1000)->nullable()->after('attachment_type');
            $table->string('attachment_name', 255)->nullable()->after('attachment_path');
            $table->unsignedBigInteger('attachment_size')->nullable()->after('attachment_name');
            $table->timestamp('edited_at')->nullable()->after('is_read');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lesson_discussion_messages', function (Blueprint $table) {
            $table->dropColumn([
                'attachment_type',
                'attachment_path',
                'attachment_name',
                'attachment_size',
                'edited_at',
            ]);
            $table->text('message')->nullable(false)->change();
        });
    }
};
