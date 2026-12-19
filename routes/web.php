<?php

use App\Http\Controllers\AttemptAudioController;
use App\Http\Controllers\ExerciseAttemptController;
use App\Http\Controllers\ExerciseAudioController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LessonProgressController;
use App\Http\Controllers\PassageAudioController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\SelfAssessmentController;
use App\Models\Exercise;
use App\Models\Lesson;
use Illuminate\Support\Facades\Route;

// A lesson is addressed by its stable content key, and only while it is part
// of the course: archived lessons, and lessons of an archived unit or level,
// are 404.
Route::bind('lesson', fn (string $key): Lesson => Lesson::query()
    ->active()
    ->where('lessons.key', $key)
    ->whereHas('unit', fn ($units) => $units->active()->whereHas('level', fn ($levels) => $levels->active()))
    ->firstOrFail());

// An exercise is addressed by its content key too, and only while it, its
// lesson, unit and level are all active.
Route::bind('exercise', fn (string $key): Exercise => Exercise::query()
    ->active()
    ->where('exercises.key', $key)
    ->whereHas('lesson', fn ($lessons) => $lessons->active()
        ->whereHas('unit', fn ($units) => $units->active()->whereHas('level', fn ($levels) => $levels->active())))
    ->firstOrFail());

// Guests see the landing page; the guest middleware sends signed-in learners
// to Home.
Route::inertia('/', 'welcome')->middleware('guest')->name('welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('home', HomeController::class)->name('home');

    Route::get('lessons', [LessonController::class, 'index'])->name('lessons.index');
    Route::get('lessons/{lesson:key}', [LessonController::class, 'show'])->name('lessons.show');
    Route::post('lessons/{lesson:key}/complete', [LessonProgressController::class, 'store'])->name('lessons.complete');
    Route::delete('lessons/{lesson:key}/complete', [LessonProgressController::class, 'destroy'])->name('lessons.uncomplete');
    Route::get('lessons/{lesson:key}/practice', [PracticeController::class, 'show'])->name('lessons.practice');
    Route::get('practice', [PracticeController::class, 'index'])->name('practice.index');
    Route::get('passages/{passage:key}/audio', PassageAudioController::class)->name('passages.audio');

    Route::post('exercises/{exercise:key}/attempts', [ExerciseAttemptController::class, 'store'])
        ->middleware('throttle:exercise-attempts')
        ->name('exercises.attempts.store');
    Route::post('exercise-attempts/{attempt}/self-assessment', [SelfAssessmentController::class, 'store'])
        ->whereNumber('attempt')
        ->middleware('throttle:exercise-attempts')
        ->name('exercise-attempts.self-assessment.store');
    Route::get('exercise-attempts/{attempt}/self-assessment', [SelfAssessmentController::class, 'show'])
        ->whereNumber('attempt')
        ->middleware('throttle:exercise-attempts')
        ->name('exercise-attempts.self-assessment.show');
    Route::get('exercise-attempts/{attempt}/audio', AttemptAudioController::class)
        ->whereNumber('attempt')
        ->name('exercise-attempts.audio');
    Route::get('exercises/{exercise:key}/audio', ExerciseAudioController::class)->name('exercises.audio');
});

require __DIR__.'/settings.php';
