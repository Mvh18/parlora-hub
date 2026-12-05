<?php

use App\Http\Controllers\LessonController;
use Illuminate\Support\Facades\Route;

// Guests see the landing page; the guest middleware sends signed-in learners
// to Home.
Route::inertia('/', 'welcome')->middleware('guest')->name('welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('home', 'home')->name('home');

    Route::get('lessons', [LessonController::class, 'index'])->name('lessons.index');
});

require __DIR__.'/settings.php';
