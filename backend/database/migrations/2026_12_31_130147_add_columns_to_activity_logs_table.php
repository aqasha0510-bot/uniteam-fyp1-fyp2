<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->unsignedBigInteger('project_id')->nullable()->after('user_id');
            $table->unsignedBigInteger('task_id')->nullable()->after('project_id');
            $table->string('action_type')->after('task_id');
            $table->text('description')->nullable()->after('action_type');
            $table->json('metadata')->nullable()->after('description');

            $table->index(['project_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'created_at']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['project_id', 'task_id', 'action_type', 'description', 'metadata']);
        });
    }
};
