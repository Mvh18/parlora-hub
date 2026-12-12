<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

/**
 * Synthetic audio containers for upload tests. Only the header bytes the
 * server's MIME sniffer reads are real; the rest is padding, so no recording
 * is ever committed.
 */
final class AudioFiles
{
    /** The extension and server-detected type of each container the endpoint accepts. */
    public const CONTAINERS = [
        'webm' => 'webm',
        'ogg' => 'ogg',
        'mp4' => 'mp4',
        'wav' => 'wav',
    ];

    /** EBML header with the `webm` doc type. */
    public static function webm(int $padding = 64): string
    {
        return "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm\x42\x87\x81\x04\x42\x85\x81\x02"
            .str_repeat("\x00", $padding);
    }

    /** An Ogg page announcing an Opus stream. */
    public static function ogg(int $padding = 64): string
    {
        return "OggS\x00\x02".str_repeat("\x00", 20)."\x01\x13OpusHead\x01\x01\x38\x01\x80\xBB\x00\x00\x00\x00\x00"
            .str_repeat("\x00", $padding);
    }

    /** An MP4 `ftyp` box for an AAC audio file (M4A). */
    public static function mp4(int $padding = 64): string
    {
        return "\x00\x00\x00\x20ftypM4A \x00\x00\x00\x00M4A mp42isom\x00\x00\x00\x00"
            .str_repeat("\x00", $padding);
    }

    /** A RIFF/WAVE header with a PCM `fmt ` chunk. */
    public static function wav(int $padding = 64): string
    {
        return 'RIFF'.pack('V', 36 + $padding).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16)
            .'data'.pack('V', $padding).str_repeat("\x00", $padding);
    }

    /** Plain text, whatever name it carries. */
    public static function text(): string
    {
        return "This is not audio, only text pretending to be a recording.\n";
    }

    public static function bytes(string $container, int $padding = 64): string
    {
        return match ($container) {
            'webm' => self::webm($padding),
            'ogg' => self::ogg($padding),
            'mp4' => self::mp4($padding),
            'wav' => self::wav($padding),
        };
    }

    /**
     * An upload of the given container under any client-chosen name.
     *
     * It is a real temporary file, not `UploadedFile::fake()`: the fake
     * reports its MIME type from the file name, and the endpoint must be
     * tested against the type detected from the content.
     */
    public static function upload(string $container, ?string $name = null, int $padding = 64): UploadedFile
    {
        return self::file($name ?? "recording.{$container}", self::bytes($container, $padding));
    }

    /** A text file disguised as a WebM recording. */
    public static function disguised(): UploadedFile
    {
        return self::file('recording.webm', self::text());
    }

    private static function file(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'audio');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }
}
