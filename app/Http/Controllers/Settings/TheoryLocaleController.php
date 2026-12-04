<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The language lesson theory is shown in. It is set only here, validated
 * against the content locales, and never through mass assignment.
 */
class TheoryLocaleController extends Controller
{
    public function update(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $validated = $request->validate([
            'theory_locale' => ['required', 'string', Rule::in(config('hub.content_locales'))],
        ]);

        $user->forceFill(['theory_locale' => $validated['theory_locale']])->save();

        return back();
    }
}
