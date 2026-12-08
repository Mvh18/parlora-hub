<?php

use App\Models\Passage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/*
 * /passages/{key}/audio: listening audio streamed from the private
 * content-audio disk to signed-in learners, with range requests for seeking.
 */

beforeEach(function () {
    Storage::fake('content-audio');
});

function passageWithAudio(string $path = 'a1/u02/listening.mp3', int $bytes = 1000): Passage
{
    Storage::disk('content-audio')->put($path, str_repeat('a', $bytes));

    return Passage::factory()->listening()->create(['key' => 'a1.u02.listening', 'audio_path' => $path]);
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
    Passage::factory()->listening()->create(['key' => 'a1.u02.listening', 'audio_path' => 'a1/u02/listening.mp3']);

    $this->actingAs(User::factory()->create())
        ->get(route('passages.audio', 'a1.u02.listening'))
        ->assertNotFound();
});

test('a passage without an audio path is 404', function () {
    Passage::factory()->reading()->create(['key' => 'a1.u01.reading']);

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

test('guests are redirected to the login page', function () {
    passageWithAudio();

    $this->get(route('passages.audio', 'a1.u02.listening'))->assertRedirect(route('login'));
});
