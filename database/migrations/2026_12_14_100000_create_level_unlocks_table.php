<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Values are spelled out rather than read from the enum so this migration
     * keeps meaning the same thing if the enum grows later.
     */
    public function up(): void
    {
        Schema::create('level_unlocks', function (Blueprint $table) {
            $table->id();
            // Unlocks leave with the account; levels are archived, never deleted.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_id')->constrained()->restrictOnDelete();
            $table->enum('source', ['initial', 'exam', 'placement', 'manual']);
            // A row never changes, so there is no updated_at.
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'level_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('level_unlocks');
    }
};
