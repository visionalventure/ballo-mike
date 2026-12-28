<?php

namespace App\Domain\Verification;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The only code that writes or reads ID images. */
class DocumentStore
{
    private const LONGEST_SIDE = 2400;

    /**
     * Redraws the image, which drops metadata such as location and anything hidden
     * after the picture data, then stores it encrypted under a random name.
     */
    public function put(UploadedFile $file): string
    {
        $image = @imagecreatefromstring((string) $file->getContent());

        if ($image === false) {
            throw ValidationException::withMessages(['id_front' => 'One of the files is not a readable picture.']);
        }

        if ($file->getMimeType() === 'image/jpeg') {
            $turn = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($file->getRealPath())['Orientation'] ?? 1] ?? 0;
            $image = $turn ? (imagerotate($image, $turn, 0) ?: $image) : $image;
        }

        if (max(imagesx($image), imagesy($image)) > self::LONGEST_SIDE) {
            $width = imagesx($image) >= imagesy($image) ? self::LONGEST_SIDE : (int) round(self::LONGEST_SIDE * imagesx($image) / imagesy($image));
            $image = imagescale($image, $width) ?: $image;
        }

        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();

        $path = 'identity/'.Str::uuid7().'.enc';
        Storage::disk($this->disk())->put($path, Crypt::encryptString($jpeg)) || throw new \RuntimeException('Could not store the document.');

        return $path;
    }

    public function get(string $path): ?string
    {
        $encrypted = $this->filesystem()->get($path);

        return $encrypted === null ? null : Crypt::decryptString($encrypted);
    }

    /** @param  array<array-key, string>  $paths */
    public function delete(array $paths): void
    {
        $this->filesystem()->delete(array_values($paths));
    }

    private function filesystem(): Filesystem
    {
        return Storage::disk($this->disk());
    }

    private function disk(): string
    {
        return (string) config('verification.disk');
    }
}
