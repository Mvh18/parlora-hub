<?php

namespace App\Console\Commands;

use App\Access\LevelAccess;
use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The only way to open a level by hand: no HTTP route or panel action writes
 * unlocks. Revoking removes `manual` unlocks only; earned and initial ones
 * stay.
 */
#[Signature('hub:unlock-level {email : Email of an existing account} {level : CEFR code (A2) or level key, case-insensitive} {--revoke : Remove a manual unlock instead of granting one}')]
#[Description('Unlock a level for a learner by hand, or revoke a manual unlock')]
class UnlockLevelCommand extends Command
{
    public function handle(LevelAccess $access): int
    {
        $email = (string) $this->argument('email');
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $this->components->error("No account uses the email {$email}.");

            return self::FAILURE;
        }

        $name = (string) $this->argument('level');
        $level = $this->findLevel($name);

        if ($level === null) {
            $this->components->error("No level has the code or key {$name}.");

            return self::FAILURE;
        }

        $code = $level->code->value;
        $source = $access->sourceOf($user, $level);

        if ($this->option('revoke')) {
            return $this->revoke($access, $user, $level, $source);
        }

        if ($source !== null) {
            $this->components->info("{$code} is already unlocked for {$email} ({$source->value}).");

            return self::SUCCESS;
        }

        $access->grant($user, $level, UnlockSource::Manual);
        $this->components->info("{$code} is now unlocked for {$email}.");

        return self::SUCCESS;
    }

    private function revoke(LevelAccess $access, User $user, Level $level, ?UnlockSource $source): int
    {
        $email = $user->email;
        $code = $level->code->value;

        if ($source === null) {
            $this->components->info("{$code} is not unlocked for {$email}.");

            return self::SUCCESS;
        }

        if ($source !== UnlockSource::Manual) {
            $this->components->error("{$code} was unlocked by {$source->value} for {$email}; only manual unlocks can be revoked.");

            return self::FAILURE;
        }

        $access->revokeManual($user, $level);
        $this->components->info("{$code} is no longer unlocked for {$email}.");

        return self::SUCCESS;
    }

    private function findLevel(string $name): ?Level
    {
        $name = strtolower(trim($name));

        return Level::query()
            ->whereRaw('lower(code) = ?', [$name])
            ->orWhereRaw('lower(key) = ?', [$name])
            ->orderBy('position')
            ->first();
    }
}
