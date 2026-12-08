<?php

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSection;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Passage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/*
 * The passages on a lesson page: what is selected, how each kind is shaped,
 * and that no transcript or solution reaches the browser.
 */

beforeEach(function () {
    Storage::fake('content-audio');
});

function exerciseWith(Lesson $lesson, ?Passage $passage, int $position): Exercise
{
    return Exercise::factory()->for($lesson)->create([
        'passage_id' => $passage?->id,
        'position' => $position,
    ]);
}

test('a reading lesson shows its passage title and body', function () {
    $lesson = studyLesson('A1', 1, 3);
    $passage = Passage::factory()->reading()->create([
        'key' => 'a1.u01.reading',
        'title' => 'My new neighbours',
        'body' => "Hi, I'm **Ana**.",
    ]);
    exerciseWith($lesson, $passage, 1);
    exerciseWith($lesson, $passage, 2);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('lesson.passages', 1)
            ->where('lesson.passages.0', [
                'key' => 'a1.u01.reading',
                'title' => 'My new neighbours',
                'kind' => 'reading',
                'body' => "Hi, I'm **Ana**.",
                'audioUrl' => null,
            ]));
});

test('a listening passage without a file reports no audio', function () {
    $lesson = studyLesson('A1', 2, 3);
    exerciseWith($lesson, Passage::factory()->listening()->create(['key' => 'a1.u02.listening']), 1);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lesson.passages.0.key', 'a1.u02.listening')
            ->where('lesson.passages.0.kind', 'listening')
            ->where('lesson.passages.0.body', null)
            ->where('lesson.passages.0.audioUrl', null));
});

test('a listening passage with its mp3 links to the audio route', function () {
    $lesson = studyLesson('A1', 2, 3);
    Storage::disk('content-audio')->put('a1/u02/listening.mp3', 'mp3');
    exerciseWith($lesson, Passage::factory()->listening()->create([
        'key' => 'a1.u02.listening',
        'audio_path' => 'a1/u02/listening.mp3',
    ]), 1);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lesson.passages.0.audioUrl', route('passages.audio', 'a1.u02.listening', false)));
});

test('a listening passage with a file that is not an mp3 reports no audio', function () {
    $lesson = studyLesson('A1', 2, 3);
    Storage::disk('content-audio')->put('a1/u02/listening.ogg', 'ogg');
    exerciseWith($lesson, Passage::factory()->listening()->create([
        'key' => 'a1.u02.listening',
        'audio_path' => 'a1/u02/listening.ogg',
    ]), 1);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('lesson.passages.0.audioUrl', null));
});

test('passages are distinct and ordered by first use', function () {
    $lesson = studyLesson();
    $first = Passage::factory()->reading()->create(['key' => 'p.first']);
    $second = Passage::factory()->listening()->create(['key' => 'p.second']);
    exerciseWith($lesson, $second, 5);
    exerciseWith($lesson, $first, 2);
    exerciseWith($lesson, $second, 1);
    exerciseWith($lesson, null, 3);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('lesson.passages', 2)
            ->where('lesson.passages.0.key', 'p.second')
            ->where('lesson.passages.1.key', 'p.first'));
});

test('archived passages and passages of archived exercises are left out', function () {
    $lesson = studyLesson();
    $archivedPassage = Passage::factory()->reading()->create(['key' => 'p.archived']);
    $archivedPassage->archive();
    exerciseWith($lesson, $archivedPassage, 1);
    exerciseWith($lesson, Passage::factory()->reading()->create(['key' => 'p.dropped']), 2)->archive();
    exerciseWith($lesson, Passage::factory()->reading()->create(['key' => 'p.kept']), 3);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('lesson.passages', 1)
            ->where('lesson.passages.0.key', 'p.kept'));
});

test('exam passages and passages of other lessons never appear', function () {
    $lesson = studyLesson();
    // The exam hangs off the lesson's level: a factory level of its own
    // would pick a random CEFR code and could clash with A1.
    $section = ExamSection::factory()->for(Exam::factory()->for($lesson->unit->level))->create();
    ExamQuestion::factory()->for($section, 'section')->create(['passage_id' => Passage::factory()->reading()->create()->id]);
    exerciseWith(studyLesson('A1', 1, 2), Passage::factory()->reading()->create(), 1);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('lesson.passages', []));
});

test('the props of a listening lesson carry no transcript and no solution', function () {
    $lesson = studyLesson('A1', 2, 3);
    $passage = Passage::factory()->listening()->create([
        'key' => 'a1.u02.listening',
        'transcript' => 'Daniel: That is my dad, Robert. He is a doctor.',
    ]);
    exerciseWith($lesson, $passage, 1);
    exerciseWith($lesson, $passage, 2);

    $response = $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertOk();

    $json = (string) json_encode($response->viewData('page')['props']);

    expect($json)->toContain('a1.u02.listening')
        ->not->toContain('That is my dad, Robert')
        ->not->toContain('"transcript"')
        ->not->toContain('"solution"');
});
