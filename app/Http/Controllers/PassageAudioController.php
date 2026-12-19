<?php

namespace App\Http\Controllers;

use App\Access\LevelAccess;
use App\Models\Passage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Streams a passage's listening audio from the private `content-audio` disk.
 *
 * A passage is shared, so it follows the levels that use it: it is served
 * only when an active exercise using it sits in an active lesson, unit and
 * level the learner has unlocked. A passage used only by exam questions is
 * 403 here; exam audio has its own attempt-bound route.
 *
 * The path comes from the passage row, never from the request, and only
 * `.mp3` files are served. The disk is local, so the file goes out as a
 * BinaryFileResponse, which answers range requests (206) for seeking;
 * Storage::response() always sends the whole file.
 */
class PassageAudioController extends Controller
{
    public function __invoke(#[CurrentUser] User $user, Passage $passage, LevelAccess $access): BinaryFileResponse
    {
        abort_if($passage->isArchived(), 404);

        if (! $this->usedInUnlockedLevel($passage, $access->unlockedLevelIds($user))) {
            throw new AuthorizationException(trans('levels.locked'));
        }

        $path = $passage->audio_path;
        $disk = Storage::disk('content-audio');

        abort_if(
            $path === null
                || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp3'
                || ! $disk->exists($path),
            404,
        );

        return response()->file($disk->path($path), ['Content-Type' => 'audio/mpeg']);
    }

    /**
     * One `exists` query: an active exercise using the passage, in an active
     * lesson, unit and level among the given ones.
     *
     * @param  list<int>  $levelIds
     */
    private function usedInUnlockedLevel(Passage $passage, array $levelIds): bool
    {
        return $levelIds !== [] && $passage->exercises()
            ->active()
            ->whereHas('lesson', fn ($lessons) => $lessons->active()
                ->whereHas('unit', fn ($units) => $units->active()
                    ->whereHas('level', fn ($levels) => $levels->active()->whereIn('levels.id', $levelIds))))
            ->exists();
    }
}
