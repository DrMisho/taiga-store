<?php

namespace Database\Factories;

use Illuminate\Http\UploadedFile;

/**
 * Builds real PNG files without the GD extension (which this project does not
 * require). Used by the demo seeder and by upload tests.
 */
final class PlaceholderImage
{
    /**
     * A PNG with a vertical gradient from the given colour to a darker shade.
     *
     * @param  array{int, int, int}  $rgb
     */
    public static function png(int $width = 600, int $height = 600, array $rgb = [15, 118, 110]): string
    {
        $pixels = '';

        for ($y = 0; $y < $height; $y++) {
            $shade = 1 - 0.45 * ($y / max(1, $height - 1));
            $pixel = pack('C3', ...array_map(fn (int $channel): int => (int) round($channel * $shade), $rgb));

            // Each scanline starts with filter type 0 (none).
            $pixels .= "\0".str_repeat($pixel, $width);
        }

        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', (string) gzcompress($pixels, 9))
            .$chunk('IEND', '');
    }

    /**
     * An uploaded image for feature tests (UploadedFile::fake()->image() needs GD).
     *
     * @param  array{int, int, int}  $rgb
     */
    public static function upload(string $name = 'image.png', int $width = 600, int $height = 600, array $rgb = [15, 118, 110]): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, self::png($width, $height, $rgb));
    }
}
