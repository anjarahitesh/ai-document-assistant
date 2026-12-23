<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();

        // No vector index: a search never leaves one document, so PostgreSQL compares a few hundred
        // passages exactly, which is fast and misses nothing.
        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->unsignedInteger('page_number');
            $table->text('heading');
            $table->text('text');
            $table->json('boxes');
            $table->vector('embedding', dimensions: config()->integer('assistant.embedding_dimensions'));

            $table->unique(['document_id', 'position']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE passages ADD COLUMN words tsvector
            GENERATED ALWAYS AS (to_tsvector('english', heading || ' ' || text)) STORED
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('passages');
    }
};
