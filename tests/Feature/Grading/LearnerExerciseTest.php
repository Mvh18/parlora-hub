<?php

use App\Enums\ExerciseType;
use App\Http\Presenters\LearnerExercise;
use App\Models\Exercise;
use App\Models\Passage;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/*
 * The learner view of an exercise: what may be shown before it is answered.
 */

test('the presenter shows the exercise and nothing that gives the answer away', function (ExerciseType $type) {
    $passage = Passage::factory()->listening()->create(['transcript' => 'The hidden transcript says purple.']);
    $exercise = Exercise::factory()->ofType($type)->create([
        'passage_id' => $passage->id,
        'explanation' => 'Because the subject is singular.',
    ])->load('passage');

    $view = LearnerExercise::of($exercise);

    expect($view)->toBe([
        'key' => $exercise->key,
        'type' => $type->value,
        'skill' => $exercise->skill->value,
        'prompt' => $exercise->prompt,
        'content' => $exercise->content->toArray(),
        'passage' => $passage->key,
        'has_audio' => false,
        'position' => $exercise->position,
    ])
        ->and($view)->toRevealNoSolutionOf($exercise)
        ->and(json_encode($view))->not->toContain('purple');
})->with(ExerciseType::cases());

test('has_audio tells whether the exercise has an audio file, without its path', function () {
    $exercise = Exercise::factory()->dictation()->withAudio()->create();

    $view = LearnerExercise::of($exercise);

    expect($view['has_audio'])->toBeTrue()
        ->and(json_encode($view))->not->toContain('.mp3');
});

test('the lesson page props reveal no solution of a lesson with every exercise type', function () {
    $lesson = studyLesson();
    $exercises = collect(ExerciseType::cases())->map(fn (ExerciseType $type, int $index) => Exercise::factory()
        ->for($lesson)
        ->ofType($type)
        ->create([
            'position' => $index + 1,
            'explanation' => "Explanation number {$index} for ".$type->value,
        ]));

    $response = $this->actingAs(User::factory()->create())->get(route('lessons.show', $lesson->key));

    $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('lessons/show'));

    expect($exercises)->toHaveCount(8)
        ->and($response)->toRevealNoSolutionOf(...$exercises->all());
});
