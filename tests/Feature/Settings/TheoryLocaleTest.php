<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->put(route('theory-locale.update'), ['theory_locale' => 'es'])->assertRedirect(route('login'));
});

test('a learner saves Spanish as the theory language', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('lessons.index'))
        ->put(route('theory-locale.update'), ['theory_locale' => 'es'])
        ->assertRedirect(route('lessons.index'));

    expect($user->fresh()->theory_locale)->toBe('es');
});

test('a locale outside the content locales is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('theory-locale.update'), ['theory_locale' => 'fr'])
        ->assertSessionHasErrors('theory_locale');

    expect($user->fresh()->theory_locale)->toBe('en');
});

test('the locale is required', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('theory-locale.update'), [])
        ->assertSessionHasErrors('theory_locale');
});
