<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Exceptions;

use RuntimeException;

final class ParameterApprovalDenied extends RuntimeException
{
    public static function selfApproval(): self
    {
        return new self('Pembuat pengajuan tidak boleh menyetujui pengajuannya sendiri.');
    }

    public static function alreadyProcessed(string $status): self
    {
        return new self("Pengajuan sudah berstatus {$status} dan tidak dapat diproses ulang.");
    }

    public static function invalidValue(string $key, string $reason): self
    {
        return new self("Nilai parameter [{$key}] tidak valid: {$reason}.");
    }

    public static function branchOverrideDenied(string $key): self
    {
        return new self("Parameter [{$key}] tidak dapat di-override per cabang.");
    }

    public static function unknownBranch(int $branchId): self
    {
        return new self("Cabang #{$branchId} tidak ditemukan.");
    }

    public static function shuTotal(string $total): self
    {
        return new self("Total alokasi shu.pct_* wajib 100.00, nilai saat ini {$total}.");
    }

    public static function missingReason(): self
    {
        return new self('Alasan perubahan parameter wajib diisi.');
    }
}
