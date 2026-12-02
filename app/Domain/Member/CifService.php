<?php

declare(strict_types=1);

namespace App\Domain\Member;

use App\Domain\Member\Models\Member;
use RuntimeException;

final class CifService
{
    public function generate(string $branchNumericCode): string
    {
        $prefix = $this->normalizeBranchCode($branchNumericCode);

        for ($i = 0; $i < 30; $i++) {
            $sequence = str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            $cif = $prefix.$sequence;

            if (! Member::query()->where('cif', $cif)->exists()) {
                return $cif;
            }
        }

        throw new RuntimeException('Gagal menghasilkan CIF unik.');
    }

    public static function nikHash(string $nik): string
    {
        return hash('sha256', self::normalizeDigits($nik));
    }

    public static function normalizeDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    public static function hashSensitive(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim($value);

        return $normalized === '' ? null : hash('sha256', mb_strtolower($normalized));
    }

    private function normalizeBranchCode(string $branchNumericCode): string
    {
        $digits = self::normalizeDigits($branchNumericCode);

        if ($digits === '') {
            throw new RuntimeException('Kode kantor numerik wajib diisi untuk generate CIF.');
        }

        return str_pad(substr($digits, -3), 3, '0', STR_PAD_LEFT);
    }
}
