<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_materials', function (Blueprint $table): void {
            $table->string('material_type')->default('materi')->after('title');
            $table->longText('assignment_instructions')->nullable()->after('body');
            $table->timestamp('assignment_due_at')->nullable()->after('assignment_instructions');
            $table->unsignedSmallInteger('assignment_max_score')->nullable()->after('assignment_due_at');
        });

        Schema::create('material_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->timestamp('submitted_at');
            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['learning_material_id', 'user_id']);
            $table->index(['learning_material_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_submissions');
        Schema::table('learning_materials', function (Blueprint $table): void {
            $table->dropColumn(['material_type', 'assignment_instructions', 'assignment_due_at', 'assignment_max_score']);
        });
    }
};
