<?php

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSection;
use App\Models\Exercise;
use App\Models\Passage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/*
 * /passages/{key}/audio: listening audio streamed from the private
 * content-audio disk to signed-in learners, with range requests for seeking.
 * A passage follows the levels of the exercises that use it (spec
 * level-access); the helper's passage is used by an A1 exercise, and A1 is
 * every new learner's first level.
 */

beforeEach(function () {
    Storage::fake('content-audio');
});

function passageWithAudio(string $path = 'a1/u02/listening.mp3', int $bytes = 1000): Passage
{
    Storage::disk('content-audio')->put($path, str_repeat('a', $bytes));

    return usedBy(Passage::factory()->listening()->create(['key' => 'a1.u02.listening', 'audio_path' => $path]));
}

/** The passage, used by one exercise of the given level's first lesson. */
function usedBy(Passage $passage, string $level = 'A1'): Passage
{
    Exercise::factory()->for(studyLesson($level))->create(['passage_id' => $passage->id]);

    return $passage;
}

test('a signed-in learner gets the mp3', function () {
    passageWithAudio();

    $response = $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg')
        ->assertHeader('Content-Length', '1000')
        ->assertHeader('Accept-Ranges', 'bytes');
});

test('a range request gets 206 with only those bytes', function () {
    passageWithAudio();

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'), ['Range' => 'bytes=0-99'])
        ->assertStatus(206)
        ->assertHeader('Content-Length', '100')
        ->assertHeader('Content-Range', 'bytes 0-99/1000');
});

test('a missing file is 404', function () {
    usedBy(Passage::factory()->listening()->create(['key' => 'a1.u02.listening', 'audio_path' => 'a1/u02/listening.mp3']));

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'))
        ->assertNotFound();
});

test('a passage without an audio path is 404', function () {
    usedBy(Passage::factory()->reading()->create(['key' => 'a1.u01.reading']));

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u01.reading'))
        ->assertNotFound();
});

test('an archived passage is 404', function () {
    passageWithAudio()->archive();

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'))
        ->assertNotFound();
});

test('only mp3 files are served', function () {
    passageWithAudio('a1/u02/listening.ogg');

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'))
        ->assertNotFound();
});

test('an unknown key is 404', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u09.listening'))
        ->assertNotFound();
});

test('a passage used only by a locked level is 403', function () {
    studyLesson('A1');
    Storage::disk('content-audio')->put('a2/u01/listening.mp3', 'a');
    usedBy(Passage::factory()->listening()->create(['key' => 'a2.u01.listening', 'audio_path' => 'a2/u01/listening.mp3']), 'A2');

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a2.u01.listening'))
        ->assertForbidden();
});

test('a passage used only by an exam is 403', function () {
    // On the lesson's own level: a level of its own gets a random code and may clash with A1.
    $exam = Exam::factory()->forLevel(studyLesson('A1')->unit->level)->create();
    Storage::disk('content-audio')->put('a1/exam/listening.mp3', 'a');
    $passage = Passage::factory()->listening()->create(['key' => 'a1.exam.listening', 'audio_path' => 'a1/exam/listening.mp3']);
    ExamQuestion::factory()->create([
        'exam_section_id' => ExamSection::factory()->state(['exam_id' => $exam->id]),
        'passage_id' => $passage->id,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.exam.listening'))
        ->assertForbidden();
});

test('a passage shared by A1 and A2 exercises is served with only A1 unlocked', function () {
    usedBy(passageWithAudio(), 'A2');

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'))
        ->assertOk();
});

test('a passage whose only exercise is archived is 403', function () {
    passageWithAudio()->exercises()->sole()->archive();

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'))
        ->assertForbidden();
});

test('guests are redirected to the login page', function () {
    passageWithAudio();

    $this->get(route('passages.audio', 'a1.u02.listening'))->assertRedirect(route('login'));
});
