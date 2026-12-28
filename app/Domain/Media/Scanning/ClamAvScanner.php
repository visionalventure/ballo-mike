<?php

namespace App\Domain\Media\Scanning;

/** Streams the bytes to clamd (INSTREAM), so the two need not share a filesystem. */
class ClamAvScanner implements Scanner
{
    public function isClean(string $bytes): bool
    {
        $socket = @fsockopen((string) config('media.clamav.host'), (int) config('media.clamav.port'), $code, $message, 5);

        if ($socket === false) {
            throw new ScannerUnavailable('The malware scanner cannot be reached.');
        }

        stream_set_timeout($socket, 30);

        try {
            fwrite($socket, "zINSTREAM\0");

            foreach (str_split($bytes, 65536) as $chunk) {
                fwrite($socket, pack('N', strlen($chunk)).$chunk);
            }

            fwrite($socket, pack('N', 0));
            $reply = trim((string) stream_get_contents($socket), "\0\n ");
        } finally {
            fclose($socket);
        }

        return match (true) {
            str_ends_with($reply, 'OK') => true,
            str_ends_with($reply, 'FOUND') => false,
            default => throw new ScannerUnavailable('The malware scanner gave no verdict.'),
        };
    }
}
