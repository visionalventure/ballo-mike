<?php

namespace App\Domain\Media;

use GdImage;

/** Decoding and resizing of untrusted pictures. Redrawing drops all metadata. */
class Picture
{
    /** @return GdImage|null null when the bytes are not an acceptable picture */
    public static function load(string $bytes): ?GdImage
    {
        $info = @getimagesizefromstring($bytes);
        $limit = (int) config('media.max_dimension');

        // Read the header first: decoding an enormous picture would exhaust memory.
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] > $limit || $info[1] > $limit) {
            return null;
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            return null;
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $turn = [3 => 180, 6 => -90, 8 => 90][@exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes))['Orientation'] ?? 1] ?? 0;
            $image = $turn ? (imagerotate($image, $turn, 0) ?: $image) : $image;
        }

        imagepalettetotruecolor($image);

        return $image;
    }

    public static function fit(GdImage $image, int $longest): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];

        if (max($width, $height) <= $longest) {
            return $image;
        }

        return imagescale($image, $width >= $height ? $longest : (int) round($longest * $width / $height)) ?: $image;
    }

    public static function encode(GdImage $image, string $format): string
    {
        ob_start();
        $format === 'jpeg' ? imagejpeg($image, null, 85) : imagewebp($image, null, 82);

        return (string) ob_get_clean();
    }

    /** A 64-bit difference hash: similar pictures differ in few bits. */
    public static function differenceHash(GdImage $image): int
    {
        $small = imagecreatetruecolor(9, 8);
        imagecopyresampled($small, $image, 0, 0, 0, 0, 9, 8, imagesx($image), imagesy($image));
        $hash = 0;

        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $grey = fn (int $at) => array_sum(array_slice(imagecolorsforindex($small, (int) imagecolorat($small, $at, $y)), 0, 3));
                $hash = ($hash << 1) | (int) ($grey($x) > $grey($x + 1));
            }
        }

        return $hash;
    }
}
