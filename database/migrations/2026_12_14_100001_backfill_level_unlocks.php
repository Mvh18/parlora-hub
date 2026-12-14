<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Give accounts that existed before level unlocks the access they already
     * had: the first active level as `initial`, and every other level where
     * they have lesson progress or exercise attempts as `manual` (archived
     * content included). Plain SQL and spelled-out values, so the migration
     * does not depend on application code that may change later. Running it
     * again adds nothing.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            INSERT INTO level_unlocks (user_id, level_id, source, created_at)
            SELECT users.id, first_level.id, 'initial', now()
            FROM users
            CROSS JOIN (
                SELECT id FROM levels WHERE archived_at IS NULL ORDER BY position LIMIT 1
            ) AS first_level
            ON CONFLICT (user_id, level_id) DO NOTHING
            SQL);

        DB::statement(<<<'SQL'
            INSERT INTO level_unlocks (user_id, level_id, source, created_at)
            SELECT DISTINCT studied.user_id, studied.level_id, 'manual', now()
            FROM (
                SELECT lesson_progress.user_id, units.level_id
                FROM lesson_progress
                JOIN lessons ON lessons.id = lesson_progress.lesson_id
                JOIN units ON units.id = lessons.unit_id
                UNION
                SELECT exercise_attempts.user_id, units.level_id
                FROM exercise_attempts
                JOIN exercises ON exercises.id = exercise_attempts.exercise_id
                JOIN lessons ON lessons.id = exercises.lesson_id
                JOIN units ON units.id = lessons.unit_id
            ) AS studied
            ON CONFLICT (user_id, level_id) DO NOTHING
            SQL);
    }

    /**
     * Nothing to undo here: rolling back the previous migration drops the table.
     */
    public function down(): void
    {
        //
    }
};
