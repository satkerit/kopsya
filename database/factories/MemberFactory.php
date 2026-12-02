<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Member\Enums\IdentityType;
use App\Domain\Member\Enums\MemberApprovalStatus;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Enums\MemberType;
use App\Domain\Member\Enums\Religion;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nik = $this->faker->unique()->numerify('3201########000#');

        return [
            'branch_id' => Branch::factory(),
            'member_type' => MemberType::INDIVIDUAL,
            'cif' => '001'.str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'nik' => $nik,
            'nik_hash' => hash('sha256', $nik),
            'identity_number' => $nik,
            'identity_number_hash' => hash('sha256', $nik),
            'identity_type' => IdentityType::E_KTP,
            'identity_lifetime' => true,
            'nationality' => 'IDN',
            'name' => $this->faker->name(),
            'email' => $this->faker->safeEmail(),
            'email_hash' => hash('sha256', mb_strtolower($this->faker->unique()->safeEmail())),
            'phone_primary' => $this->faker->numerify('08##########'),
            'phone_primary_hash' => hash('sha256', $this->faker->numerify('08##########')),
            'address_legal' => $this->faker->address(),
            'city' => $this->faker->city(),
            'province' => $this->faker->state(),
            'postal_code' => $this->faker->numerify('#####'),
            'address_domicile' => $this->faker->address(),
            'domicile_city' => $this->faker->city(),
            'domicile_province' => $this->faker->state(),
            'domicile_postal_code' => $this->faker->numerify('#####'),
            'npwp' => $this->faker->numerify('###############'),
            'npwp_hash' => hash('sha256', $this->faker->unique()->numerify('###############')),
            'religion' => Religion::ISLAM,
            'is_pep' => false,
            'source_of_fund' => 'GAJI',
            'purpose_of_relationship' => 'SIMPANAN',
            'income_range' => 'R2M_5M',
            'join_date' => now()->toDateString(),
            'status' => MemberStatus::CALON_ANGGOTA,
            'approval_status' => MemberApprovalStatus::APPROVED,
            'created_by' => User::factory(),
            'submitted_by' => fn (array $attributes) => $attributes['created_by'],
            'approved_by' => null,
            'approved_at' => now(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MemberStatus::ANGGOTA_PENUH,
            'approval_status' => MemberApprovalStatus::APPROVED,
        ]);
    }

    public function pendingApproval(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MemberStatus::CALON_ANGGOTA,
            'approval_status' => MemberApprovalStatus::PENDING_APPROVAL,
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }
}
