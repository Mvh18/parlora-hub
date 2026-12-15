<?php

namespace App\Study;

use App\Models\Lesson;
use App\Models\Passage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The passages a lesson's exercises use, shaped for a page: the lesson page
 * and the practice page show the same list.
 */
final class LessonPassages
{
    /**
     * The distinct active passages of the lesson's active exercises, in the
     * order of their first exercise. Exam-only passages never qualify. The
     * fields are explicit: the transcript is part of the listening answer
     * and is never selected.
     *
     * @return array<int, array{key: string, title: string, kind: string, body: string|null, audioUrl: string|null}>
     */
    public static function of(Lesson $lesson): array
    {
        /** @var Collection<int, int> $order */
        $order = $lesson->exercises()
            ->active()
            ->whereNotNull('passage_id')
            ->orderBy('position')
            ->pluck('passage_id')
            ->unique()
            ->values();

        if ($order->isEmpty()) {
            return [];
        }

        $passages = Passage::query()
            ->active()
            ->whereIn('id', $order)
            ->get(['id', 'key', 'title', 'body', 'audio_path'])
            ->keyBy('id');

        return $order
            ->map(fn (int $id): ?Passage => $passages->get($id))
            ->filter()
            ->map(fn (Passage $passage): array => [
                'key' => $passage->key,
                'title' => $passage->title,
                // Reading passages carry a body; listening ones only audio.
                'kind' => $passage->body !== null ? 'reading' : 'listening',
                'body' => $passage->body,
                'audioUrl' => self::audioUrl($passage),
            ])
            ->values()
            ->all();
    }

    /** The audio route while the passage's MP3 exists, otherwise null. */
    private static function audioUrl(Passage $passage): ?string
    {
        $path = $passage->audio_path;

        if ($path === null
            || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp3'
            || ! Storage::disk('content-audio')->exists($path)) {
            return null;
        }

        return route('passages.audio', $passage->key, false);
    }
}
