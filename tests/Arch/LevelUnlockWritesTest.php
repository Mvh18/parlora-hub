<?php

use App\Access\LevelAccess;
use Symfony\Component\Finder\Finder;

/*
 * `level_unlocks` is the single source of truth for level access, and only
 * `LevelAccess` writes it (design D10): no controller, route or panel action
 * can grant a level.
 */

arch('only LevelAccess and the User relation use the LevelUnlock model')
    ->expect('App\Models\LevelUnlock')
    ->toOnlyBeUsedIn([LevelAccess::class, 'App\Models\User', 'Database\Factories\LevelUnlockFactory']);

arch('no controller references the LevelUnlock model')
    ->expect('App\Http')
    ->not->toUse('App\Models\LevelUnlock');

test('nothing outside LevelAccess touches level_unlocks or the levelUnlocks relation', function () {
    $root = dirname(__DIR__, 2);
    $files = Finder::create()
        ->files()
        ->name('*.php')
        ->in(["{$root}/app", "{$root}/routes"])
        ->notPath(['Access/LevelAccess.php', 'Models/LevelUnlock.php', 'Models/User.php']);

    $offenders = [];

    foreach ($files as $file) {
        // Comments may name the table; code may not.
        $code = implode('', array_map(
            fn (mixed $token): string => is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) ? '' : (is_array($token) ? $token[1] : $token),
            token_get_all($file->getContents()),
        ));

        if (preg_match('/level_unlocks|levelUnlocks|LevelUnlock\b/', $code) === 1) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBeEmpty();
});
