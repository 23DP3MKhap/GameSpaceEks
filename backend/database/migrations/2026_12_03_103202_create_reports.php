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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->onDelete('cascade');
            $table->enum('target_type', ['review', 'discussion', 'discussion_message', 'user', 'list']);
            $table->unsignedBigInteger('target_id');
            $table->enum('reason', ['spam', 'offensive', 'inappropriate_image', 'spoiler', 'other']);
            $table->string('comment', 250)->nullable();
            $table->enum('status', ['new', 'approved', 'rejected'])->default('new');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['reporter_id', 'target_type', 'target_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
