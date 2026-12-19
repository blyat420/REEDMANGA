<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalog schema: genres, manga, the genre pivot, chapters and chapter pages.
 * Image binaries live on the "public" disk; only their relative paths are stored here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 80)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('manga', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->json('alternative_titles')->nullable();
            $table->text('synopsis')->nullable();
            $table->string('author', 160)->nullable();
            $table->string('artist', 160)->nullable();
            $table->string('format', 60)->nullable();           // e.g. "Japanese manga", "Korean webtoon"
            $table->string('cover_image')->nullable();
            $table->string('banner_image')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->string('status', 20)->default('draft')->index();                 // draft | published (visibility on REED)
            $table->string('publication_status', 20)->default('unknown')->index();   // ongoing | completed | hiatus | cancelled | unknown
            $table->string('metadata_source', 500)->nullable();                      // official / source URL
            $table->string('metadata_verification_status', 20)->default('unverified'); // verified | partial | unverified
            $table->text('metadata_notes')->nullable();                              // admin-only provenance notes
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('genre_manga', function (Blueprint $table) {
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->foreignId('manga_id')->constrained('manga')->cascadeOnDelete();
            $table->primary(['genre_id', 'manga_id']);
            $table->index('manga_id');
        });

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manga_id')->constrained('manga')->cascadeOnDelete();
            $table->decimal('number', 8, 2);
            $table->string('title', 200)->nullable();
            $table->string('slug', 40);
            $table->text('synopsis')->nullable();
            $table->date('release_date')->nullable();
            $table->string('status', 20)->default('draft')->index(); // draft | published
            $table->unsignedSmallInteger('page_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['manga_id', 'number']);
            $table->unique(['manga_id', 'slug']);
        });

        Schema::create('chapter_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->unsignedSmallInteger('page_number');
            $table->string('original_filename', 255)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->timestamps();
            $table->index(['chapter_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_pages');
        Schema::dropIfExists('chapters');
        Schema::dropIfExists('genre_manga');
        Schema::dropIfExists('manga');
        Schema::dropIfExists('genres');
    }
};
