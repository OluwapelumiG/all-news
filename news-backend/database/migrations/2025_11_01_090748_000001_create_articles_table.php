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
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('content')->nullable();
            $table->string('url')->unique();
            $table->string('image_url')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained()->nullOnDelete();
            $table->string('api_source')->nullable();
            $table->string('api_id')->nullable();
            $table->json('metadata')->nullable(); // Store additional API-specific data
            $table->timestamps();
            
            $table->index('published_at');
            $table->index(['source_id', 'published_at']);
            $table->index(['category_id', 'published_at']);
            
            // Fulltext index for MySQL/MariaDB, regular indexes for SQLite
            $connection = config('database.default');
            if (in_array($connection, ['mysql', 'mariadb'])) {
                $table->fullText(['title', 'description']);
            } else {
                // For SQLite, use regular indexes for search
                $table->index('title');
                $table->index('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
