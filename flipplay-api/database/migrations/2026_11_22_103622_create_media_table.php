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
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->string('type', 20);
            $table->string('genre')->nullable();
            $table->decimal('rating', 3, 1)->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->unsignedInteger('total_episodes')->nullable();
            $table->string('studio')->nullable();
            $table->unsignedInteger('total_chapters')->nullable();
            $table->string('author')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
