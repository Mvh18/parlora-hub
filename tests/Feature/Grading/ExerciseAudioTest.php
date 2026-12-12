<?php

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/*
 * /exercises/{key}/audio: a dictation's audio streamed from the private
 * content-audio disk to signed-in learners, with range requests for seeking.
 */

beforeEach(function () {
    Storage::fake('content-audio');
});

function dictationWithAudio(string $path = 'a1/u01/dictation.mp3', int $bytes = 1000): Exercise
{
    Storage::disk('content-audio')->put($path, str_repeat('a', $bytes));

    return Exercise::factory()->for(studyLesson())->dictation()->create(['key' => 'a1.u01.l01.d01', 'audio_path' => $path]);
}

test('a signed-in learner gets the mp3', function () {
    dictationWithAudio();

    $this->actingAs(User::factory()->create())
        ->get(route('exercises.audio', 'a1.u01.l01.d01'))
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg')
        ->assertHeader('Content-Length', '1000')
        ->assertHeader('Accept-Ranges', 'bytes');
});

test('a range request gets 206 with only those bytes', function () {
    dictationWithAudio();

    $this->actingAs(User::factory()->create())
        ->get(route('exercises.audio', 'a1.u01.l01.d01'), ['Range' => 'bytes=0-99'])
        ->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 0-99/1000');
});

test('an exercise that is not a dictation is 404', function () {
    Storage::disk('content-audio')->put('a1/u01/mc.mp3', 'a');
    Exercise::factory()->for(studyLesson())->create(['key' => 'a1.u01.l01.e01', 'audio_path' => 'a1/u01/mc.mp3']);

    $this->actingAs(User::factory()->create())->get(route('exercises.audio', 'a1.u01.l01.e01'))->assertNotFound();
});

test('a dictation without an audio path is 404', function () {
    Exercise::factory()->for(studyLesson())->dictation()->create(['key' => 'a1.u01.l01.d01']);

    $this->actingAs(User::factory()->create())->get(route('exercises.audio', 'a1.u01.l01.d01'))->assertNotFound();
});

test('a missing file is 404', function () {
    Exercise::factory()->for(studyLesson())->dictation()->create(['key' => 'a1.u01.l01.d01', 'audio_path' => 'a1/u01/dictation.mp3']);

    $this->actingAs(User::factory()->create())->get(route('exercises.audio', 'a1.u01.l01.d01'))->assertNotFound();
});

test('only mp3 files are served', function () {
    dictationWithAudio('a1/u01/dictation.ogg');

    $this->actingAs(User::factory()->create())->get(route('exercises.audio', 'a1.u01.l01.d01'))->assertNotFound();
});

test('an archived exercise is 404', function () {
    dictationWithAudio()->archive();

    $this->actingAs(User::factory()->create())->get(route('exercises.audio', 'a1.u01.l01.d01'))->assertNotFound();
});

test('an unknown key is 404', function () {
    $this->actingAs(User::factory()->create())->get(route('exercises.audio', 'a1.u09.l01.d01'))->assertNotFound();
});

test('guests are redirected to the login page', function () {
    dictationWithAudio();

    $this->get(route('exercises.audio', 'a1.u01.l01.d01'))->assertRedirect(route('login'));
});
