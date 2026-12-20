<?php

use App\Enums\CefrLevel;
use App\Enums\LessonStatus;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Level;
use App\Models\Passage;
use App\Models\User;
use App\Study\StudyProgress;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/*
 * /lessons/{key}/practice: the exercise player's page. Exercises arrive as
 * LearnerExercise shapes with the learner's last result (status and score
 * only); solutions, explanations and past answers never reach the page.
 */

// A1 exists before any learner registers, so every learner gets it as their
// `initial` level (spec level-access).
beforeEach(fn () => Level::factory()->code(CefrLevel::A1)->create());

/**
 * @return array<string, mixed>
 */
function lessonPracticeProps(User $user, string $key = 'a1.u01.l01'): array
{
    $page = test()->actingAs($user)->get(route('lessons.practice', $key))->assertOk()->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

test('guests are redirected to the login page', function () {
    studyLesson();

    $this->get(route('lessons.practice', 'a1.u01.l01'))->assertRedirect(route('login'));
});

test('unverified learners are sent to verify their email', function () {
    studyLesson();

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('lessons.practice', 'a1.u01.l01'))
        ->assertRedirect(route('verification.notice'));
});

test('unknown and archived lessons, units and levels return 404', function () {
    $user = User::factory()->create();
    studyLesson('A1', 1, 2)->archive();
    studyLesson('A1', 2, 1)->unit->archive();
    studyLesson('A2', 1, 1)->unit->level->archive();

    foreach (['a1.u09.l09', 'a1.u01.l02', 'a1.u02.l01', 'a2.u01.l01'] as $key) {
        $this->actingAs($user)->get(route('lessons.practice', $key))->assertNotFound();
    }
});

test('it renders the lesson identity, the settings and no results for a new learner', function () {
    $lesson = studyLesson();
    $lesson->update(['title' => 'To be']);
    Exercise::factory()->for($lesson)->create(['position' => 1]);
    config(['hub.learner_audio_max_kb' => 4096]);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.practice', 'a1.u01.l01'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('practice/show')
            ->has('lesson', fn (AssertableInertia $props) => $props
                ->where('key', 'a1.u01.l01')
                ->where('title', 'To be')
                ->where('type', 'grammar')
                ->where('status', 'not_started')
                ->where('level.code', 'A1')
                ->where('unit.position', 1)
                ->has('unit.title'))
            ->has('exercises', 1)
            ->where('results', [])
            ->where('passages', [])
            ->where('audio', [])
            ->where('levelAccuracy', ['percentage' => 0, 'answered' => 0, 'total' => 1])
            ->where('learnerAudioMaxKb', 4096));
});

test('opening the practice page does not change the lesson progress', function () {
    $user = User::factory()->create();
    studyLesson();

    lessonPracticeProps($user);

    expect((new StudyProgress($user))->statusOf(studyLesson('A1', 1, 1)->refresh()))->toBeNull();
});

test('the lesson status is the learner\'s', function () {
    $user = User::factory()->create();
    (new StudyProgress($user))->complete(studyLesson());

    expect(lessonPracticeProps($user)['lesson']['status'])->toBe(LessonStatus::Completed->value);
});

test('exercises come in position order as learner shapes, archived ones left out', function () {
    $lesson = studyLesson();
    $third = Exercise::factory()->for($lesson)->fillGap()->create(['position' => 3]);
    $first = Exercise::factory()->for($lesson)->multipleChoice()->create(['position' => 1]);
    Exercise::factory()->for($lesson)->create(['position' => 2])->archive();

    $exercises = lessonPracticeProps(User::factory()->create())['exercises'];

    expect(array_column($exercises, 'key'))->toBe([$first->key, $third->key])
        ->and(array_keys($exercises[0]))->toBe(['key', 'type', 'skill', 'prompt', 'content', 'passage', 'has_audio', 'position'])
        ->and($exercises[0]['type'])->toBe('multiple_choice');
});

test('results carry the last attempt\'s status and score only', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    [$graded, $pending, $untouched] = [
        Exercise::factory()->for($lesson)->create(['position' => 1]),
        Exercise::factory()->for($lesson)->writing()->create(['position' => 2]),
        Exercise::factory()->for($lesson)->create(['position' => 3]),
    ];

    ExerciseAttempt::factory()->for($user)->for($graded)->create(['created_at' => now()->subMinute()]);
    ExerciseAttempt::factory()->for($user)->for($graded)->wrong()->create(['score' => 67]);
    $attempt = ExerciseAttempt::factory()->for($user)->for($pending)->awaitingSelfAssessment()->create();
    ExerciseAttempt::factory()->for(User::factory()->create())->for($untouched)->create();

    $results = lessonPracticeProps($user)['results'];

    expect($results)->toBe([
        $graded->key => ['status' => 'graded', 'score' => 67, 'isCorrect' => false],
        $pending->key => ['status' => 'awaiting_self_assessment', 'score' => null, 'isCorrect' => null, 'attemptId' => $attempt->id],
    ]);
});

test('passages come keyed by their key, without transcripts', function () {
    Storage::fake('content-audio');
    Storage::disk('content-audio')->put('a1/listening-01.mp3', 'x');
    $lesson = studyLesson();
    $reading = Passage::factory()->reading()->create(['body' => 'Anna lives in Lima.']);
    $listening = Passage::factory()->listening()->create(['audio_path' => 'a1/listening-01.mp3']);
    Exercise::factory()->for($lesson)->create(['position' => 1, 'passage_id' => $reading->id]);
    Exercise::factory()->for($lesson)->create(['position' => 2, 'passage_id' => $listening->id]);

    $passages = lessonPracticeProps(User::factory()->create())['passages'];

    expect($passages)->toBe([
        $reading->key => ['title' => $reading->title, 'kind' => 'reading', 'body' => 'Anna lives in Lima.', 'audioUrl' => null],
        $listening->key => [
            'title' => $listening->title,
            'kind' => 'listening',
            'body' => null,
            'audioUrl' => route('passages.audio', $listening->key, false),
        ],
    ]);
});

test('dictation audio is listed only for dictations whose file exists', function () {
    Storage::fake('content-audio');
    $lesson = studyLesson();
    $withFile = Exercise::factory()->for($lesson)->dictation()->withAudio()->create(['position' => 1]);
    Storage::disk('content-audio')->put((string) $withFile->audio_path, 'x');
    Exercise::factory()->for($lesson)->dictation()->withAudio()->create(['position' => 2]);
    Exercise::factory()->for($lesson)->dictation()->create(['position' => 3]);

    expect(lessonPracticeProps(User::factory()->create())['audio'])
        ->toBe([$withFile->key => route('exercises.audio', $withFile->key, false)]);
});

test('the level accuracy covers the whole level', function () {
    $user = User::factory()->create();
    $lesson = studyLesson('A1', 1, 1);
    $other = studyLesson('A1', 1, 2);
    $here = Exercise::factory()->for($lesson)->create(['position' => 1]);
    Exercise::factory()->for($other)->count(3)->create();
    ExerciseAttempt::factory()->for($user)->for($here)->create();

    expect(lessonPracticeProps($user)['levelAccuracy'])->toBe(['percentage' => 25, 'answered' => 1, 'total' => 4]);
});

test('the page never reveals a solution, with attempts on some exercises', function () {
    Storage::fake('content-audio');
    $user = User::factory()->create();
    $lesson = studyLesson();
    $listening = Passage::factory()->listening()->create(['transcript' => 'Hello, my name is Anna.']);
    $exercises = collect([
        Exercise::factory()->for($lesson)->multipleChoice()->create(['position' => 1, 'explanation' => 'Because of the subject.']),
        Exercise::factory()->for($lesson)->fillGap()->create(['position' => 2]),
        Exercise::factory()->for($lesson)->reorder()->create(['position' => 3]),
        Exercise::factory()->for($lesson)->matching()->create(['position' => 4]),
        Exercise::factory()->for($lesson)->transformation()->create(['position' => 5]),
        Exercise::factory()->for($lesson)->dictation()->withAudio()->create(['position' => 6]),
        Exercise::factory()->for($lesson)->writing()->create(['position' => 7]),
        Exercise::factory()->for($lesson)->speaking()->create(['position' => 8]),
        Exercise::factory()->for($lesson)->multipleChoice()->create(['position' => 9, 'passage_id' => $listening->id]),
    ]);
    Storage::disk('content-audio')->put((string) $exercises[5]->audio_path, 'x');

    ExerciseAttempt::factory()->for($user)->for($exercises[0])->create();
    ExerciseAttempt::factory()->for($user)->for($exercises[1])->wrong()->create();
    ExerciseAttempt::factory()->for($user)->for($exercises[6])->awaitingSelfAssessment()->create();
    ExerciseAttempt::factory()->for($user)->for($exercises[7])->selfAssessed()->create();

    $response = $this->actingAs($user)->get(route('lessons.practice', 'a1.u01.l01'))->assertOk();

    expect($response)->toRevealNoSolutionOf(...$exercises->all())
        ->and($response->getContent())->not->toContain('Hello, my name is Anna.');
});

test('answering every exercise does not complete or start the lesson', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    $exercises = collect([1, 2])->map(fn (int $position) => Exercise::factory()->for($lesson)->multipleChoice()->create([
        'key' => "a1.u01.l01.e0{$position}",
        'position' => $position,
    ]));

    foreach ($exercises as $exercise) {
        $this->actingAs($user)
            ->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['b']])
            ->assertCreated();
    }

    $props = lessonPracticeProps($user);

    expect($props['results'])->toHaveCount(2)
        ->and($props['lesson']['status'])->toBe('not_started')
        ->and((new StudyProgress($user))->statusOf($lesson->refresh()))->toBeNull();
});
