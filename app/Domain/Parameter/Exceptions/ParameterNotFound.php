<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Exceptions;

use RuntimeException;

final class ParameterNotFound extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self("Parameter [{$key}] tidak ditemukan dan tidak ada nilai default.");
    }

    public static function forId(int $parameterId): self
    {
        return new self("Parameter #{$parameterId} tidak ditemukan.");
    }

    public static function forRequest(int $requestId): self
    {
        return new self("Pengajuan perubahan parameter #{$requestId} tidak ditemukan.");
    }
}
