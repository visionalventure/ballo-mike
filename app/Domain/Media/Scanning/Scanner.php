<?php

namespace App\Domain\Media\Scanning;

interface Scanner
{
    /**
     * @return bool false when malware was found
     *
     * @throws ScannerUnavailable when no verdict could be had; never treat that as clean
     */
    public function isClean(string $bytes): bool;
}
