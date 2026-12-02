<?php

declare(strict_types=1);

namespace App\Domain\Financing;

use App\Domain\Financing\Akad\IjarahAkad;
use App\Domain\Financing\Akad\MurabahahAkad;
use App\Domain\Financing\Akad\MusyarakahAkad;
use App\Domain\Financing\Akad\QardhRahnAkad;
use App\Domain\Financing\Contracts\FinancingAkad;
use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Models\FinancingAccount;

final class ShariaRuleEngine
{
    /** @var array<string, FinancingAkad> */
    private array $akads;

    public function __construct(
        MurabahahAkad $murabahah,
        QardhRahnAkad $qardhRahn,
        MusyarakahAkad $musyarakah,
        IjarahAkad $ijarah,
    ) {
        $this->akads = [
            FinancingAkadType::MURABAHAH->value => $murabahah,
            FinancingAkadType::QARDH->value => $qardhRahn,
            FinancingAkadType::RAHN->value => $qardhRahn,
            FinancingAkadType::MUSYARAKAH->value => $musyarakah,
            FinancingAkadType::MMQ->value => $musyarakah,
            FinancingAkadType::MUDHARABAH->value => $musyarakah,
            FinancingAkadType::IMBT->value => $ijarah,
        ];
    }

    public function for(FinancingAkadType|string $akad): FinancingAkad
    {
        $key = is_string($akad) ? $akad : $akad->value;

        return $this->akads[$key];
    }

    /** @param array<string, mixed> $data */
    public function validate(FinancingAkadType $akad, array $data): void
    {
        $this->for($akad)->validate($data);
    }

    /** @param array<string, mixed> $data */
    public function activate(FinancingAccount $account, array $data = []): void
    {
        $this->for($account->akad_type)->activate($account, $data);
    }
}
