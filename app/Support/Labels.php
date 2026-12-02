<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Central map for presenting raw database values to operators.
 *
 * Values sent to the server never change — only the human-readable label does.
 */
final class Labels
{
    /** @var array<string, string> */
    private const LABELS = [
        'ACTIVE' => 'Aktif',
        'INACTIVE' => 'Nonaktif',
        'ANGGOTA_PENUH' => 'Anggota Penuh',
        'CALON_ANGGOTA' => 'Calon Anggota',
        'APPROVED' => 'Disetujui',
        'CLOSED' => 'Tutup',
        'CLOSING_IN_PROGRESS' => 'Closing Berjalan',
        'DEPOSIT' => 'Setoran',
        'OPEN' => 'Buka',
        'PENDING' => 'Menunggu',
        'POSTED' => 'Terposting',
        'WITHDRAWAL' => 'Penarikan',
        'REJECTED' => 'Ditolak',
        'REVERSED' => 'Dibalik',
        'SUBMITTED' => 'Diajukan',
        'MURABAHAH' => 'Murabahah',
        'MUDHARABAH' => 'Mudharabah',
        'MUSYARAKAH' => 'Musyarakah',
        'MMQ' => 'Musyarakah Mutanaqisah (MMQ)',
        'QARDH' => 'Qardhul Hasan',
        'RAHN' => 'Rahn',
        'IMBT' => 'Ijarah Muntahiya Bittamlik (IMBT)',
    ];

    /** @var array<string, string> */
    private const TONES = [
        'ACTIVE' => 'success',
        'ANGGOTA_PENUH' => 'success',
        'APPROVED' => 'success',
        'OPEN' => 'success',
        'POSTED' => 'success',
        'DEPOSIT' => 'success',
        'WITHDRAWAL' => 'warning',
        'CALON_ANGGOTA' => 'warning',
        'CLOSING_IN_PROGRESS' => 'warning',
        'PENDING' => 'warning',
        'SUBMITTED' => 'warning',
        'REJECTED' => 'danger',
        'CLOSED' => 'neutral',
        'INACTIVE' => 'neutral',
        'REVERSED' => 'neutral',
    ];

    /** Human label for an enum/status value; falls back to a headline of the raw code. */
    public static function status(?string $value): string
    {
        $key = strtoupper((string) $value);

        return self::LABELS[$key] ?? ($key === '' ? '—' : Str::headline($key));
    }

    /** Badge tone (ui/status-badge variant) for a status value. */
    public static function tone(?string $value): string
    {
        return self::TONES[strtoupper((string) $value)] ?? 'neutral';
    }
}
