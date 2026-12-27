<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\User;
use App\Study\StudyProgress;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * The learner decides when a lesson is done, and can take it back. Both
 * actions act on the signed-in learner's own row only, and only in a level
 * they have unlocked.
 */
class LessonProgressController extends Controller
{
    public function store(#[CurrentUser] User $user, Lesson $lesson): RedirectResponse
    {
        $this->authorize('study', $lesson->unit->level);

        (new StudyProgress($user))->complete($lesson);

        return back();
    }

    public function destroy(#[CurrentUser] User $user, Lesson $lesson): RedirectResponse
    {
        $this->authorize('study', $lesson->unit->level);

        (new StudyProgress($user))->undo($lesson);

        return back();
    }
}
