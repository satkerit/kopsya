<?php

declare(strict_types=1);

namespace App\Domain\Closing\Dto;

/**
 * Encapsulates the result of SHU (Sisa Hasil Usaha) distribution following RAT decision.
 *
 * SHU is distributed based on configurable percentages that must total 100.00%:
 * - Reserve fund (cadangan umum)
 * - Member capital contribution (jasa modal - based on simpanan pokok + wajib)
 * - Member business participation (jasa usaha - based on transaction volume)
 * - Entity zakat (2.5% typically)
 * - Board/management bonus (optional)
 */
final readonly class ShuDistributionResult
{
    /**
     * @param  string  $totalShu  Total SHU amount distributed (from 4-30-01-00)
     * @param  string  $reserveFund  Amount allocated to cadangan umum (4-20-01-00)
     * @param  string  $memberCapital  Amount allocated to member capital (jasa modal)
     * @param  string  $memberBusiness  Amount allocated to member business participation (jasa usaha)
     * @param  string  $entityZakat  Amount allocated to entity zakat (8-10-01-00)
     * @param  string  $boardBonus  Amount allocated to board/management bonus
     * @param  int  $memberCount  Number of members who received distribution
     * @param  bool  $skipped  Whether distribution was skipped (already executed or no SHU)
     */
    public function __construct(
        public string $totalShu,
        public string $reserveFund,
        public string $memberCapital,
        public string $memberBusiness,
        public string $entityZakat,
        public string $boardBonus,
        public int $memberCount = 0,
        public bool $skipped = false,
    ) {}
}
