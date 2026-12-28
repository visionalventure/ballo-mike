<?php

namespace App\Domain\Verification;

use App\Domain\Media\Picture;
use App\Domain\Media\Scanning\Scanner;
use App\Domain\Media\Scanning\ScannerUnavailable;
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

    public function __construct(private Scanner $scanner) {}

    /**
     * Redraws the image, which drops metadata such as location and anything hidden
     * after the picture data, then stores it encrypted under a random name.
     */
    public function put(UploadedFile $file): string
    {
        $bytes = (string) $file->getContent();

        try {
            $clean = $this->scanner->isClean($bytes);
        } catch (ScannerUnavailable) {
            throw ValidationException::withMessages(['id_front' => 'Files cannot be checked right now. Please try again shortly.']);
        }

        $image = $clean ? Picture::load($bytes) : null;

        if ($image === null) {
            throw ValidationException::withMessages(['id_front' => 'One of the files is not a readable picture.']);
        }

        $jpeg = Picture::encode(Picture::fit($image, self::LONGEST_SIDE), 'jpeg');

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
