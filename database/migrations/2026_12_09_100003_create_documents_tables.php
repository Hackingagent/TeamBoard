<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 100);
            $table->string('status', 20)->default('published')->index();
            $table->text('description')->nullable();
            $table->foreignId('uploader_id')->constrained('users')->cascadeOnDelete();
            $table->string('share_scope', 20)->default('all');
            $table->json('target_department_ids')->nullable();
            $table->json('target_roles')->nullable();
            $table->json('target_staff_ids')->nullable();
            $table->timestamps();
        });

        Schema::create('document_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('file_type', 20);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_files');
        Schema::dropIfExists('documents');
    }
};

