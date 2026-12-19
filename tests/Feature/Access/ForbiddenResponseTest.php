<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Exercise;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/*
 * Spec level-access, "Forbidden responses": a page or Inertia visit to a
 * locked level renders errors/forbidden with status 403 and the shared props;
 * a JSON request gets the generic message; other errors keep Laravel's
 * rendering.
 */

beforeEach(function () {
    studyLesson('A1');
    studyLesson('A2');
    $this->learner = User::factory()->create();
});

test('a page visit to a locked lesson renders the forbidden page', function () {
    $this->actingAs($this->learner)
        ->get(route('lessons.show', 'a2.u01.l01'))
        ->assertForbidden()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('errors/forbidden')
            ->where('auth.user.id', $this->learner->id)
            ->has('translations.levels.forbidden.title'));
});

test('an Inertia visit gets the forbidden page as an Inertia response', function () {
    $this->actingAs($this->learner)
        ->get(route('lessons.show', 'a2.u01.l01'), [
            // What the Inertia client sends on a visit.
            'X-Inertia' => 'true',
            'X-Requested-With' => 'XMLHttpRequest',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
            'Accept' => 'text/html, application/xhtml+xml',
        ])
        ->assertForbidden()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'errors/forbidden');
});

test('a JSON request gets the locked message', function () {
    Exercise::factory()->for(studyLesson('A2'))->writing()->create(['key' => 'a2.u01.l01.w01']);

    $this->actingAs($this->learner)
        ->postJson(route('exercises.attempts.store', 'a2.u01.l01.w01'), ['text' => 'Hello.'])
        ->assertForbidden()
        ->assertJsonPath('message', __('levels.locked'));
});

test('an unknown lesson keeps the 404 page', function () {
    $response = $this->actingAs($this->learner)
        ->get(route('lessons.show', 'a1.u09.l09'))
        ->assertNotFound();

    expect($response->headers->get('X-Inertia'))->toBeNull()
        ->and($response->getContent())->not->toContain('errors/forbidden');
});

test('a 403 that is not a page visit is left alone', function () {
    $this->actingAs($this->learner)
        ->getJson(route('lessons.show', 'a2.u01.l01'))
        ->assertForbidden()
        ->assertJsonPath('message', __('levels.locked'));
});
