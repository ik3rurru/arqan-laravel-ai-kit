<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();

        Schema::create('ai_kit_embeddings', function (Blueprint $table) {
            $table->id();
            // Follows the key type of the app: Schema::morphUsingUuids() or morphUsingUlids().
            $table->morphs('embeddable');
            $table->string('model');
            $table->char('hash', 64);
            $table->vector('embedding', config()->integer('ai-kit.dimensions'));
            $table->timestamps();

            $table->unique(['embeddable_type', 'embeddable_id']);
            $table->vectorIndex('embedding');
        });
    }

    // The extension stays: other tables may depend on it.
    public function down(): void
    {
        Schema::dropIfExists('ai_kit_embeddings');
    }
};
