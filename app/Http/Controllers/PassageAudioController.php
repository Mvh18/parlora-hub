<?php

namespace App\Http\Controllers;

use App\Models\Passage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Streams a passage's listening audio from the private `content-audio` disk.
 *
 * The path comes from the passage row, never from the request, and only
 * `.mp3` files are served. The disk is local, so the file goes out as a
 * BinaryFileResponse, which answers range requests (206) for seeking;
 * Storage::response() always sends the whole file.
 */
class PassageAudioController extends Controller
{
    public function __invoke(Passage $passage): BinaryFileResponse
    {
        $path = $passage->audio_path;
        $disk = Storage::disk('content-audio');

        abort_if(
            $passage->isArchived()
                || $path === null
                || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp3'
                || ! $disk->exists($path),
            404,
        );

        return response()->file($disk->path($path), ['Content-Type' => 'audio/mpeg']);
    }
}
