<?php

declare(strict_types=1);

namespace App\Livewire\Member;

use App\Domain\Member\CifService;
use App\Domain\Member\Enums\Gender;
use App\Domain\Member\Enums\IdentityType;
use App\Domain\Member\Enums\IncomeRange;
use App\Domain\Member\Enums\LegalEntityType;
use App\Domain\Member\Enums\MaritalStatus;
use App\Domain\Member\Enums\MemberApprovalStatus;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Enums\MemberType;
use App\Domain\Member\Enums\PepRelation;
use App\Domain\Member\Enums\PurposeOfRelationship;
use App\Domain\Member\Enums\Religion;
use App\Domain\Member\Enums\SourceOfFund;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Support\DbConstraint;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

final class MemberForm extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    public ?int $memberId = null;

    public int $step = 1;

    public string $memberType = 'INDIVIDUAL';

    // Common / identity
    public string $name = '';

    public string $identityType = 'E_KTP';

    public string $nik = '';

    public string $identityNumber = '';

    public string $identityExpiryDate = '';

    public bool $identityLifetime = true;

    public string $nationality = 'IDN';

    public string $religion = 'ISLAM';

    // Individual
    public string $birthPlace = '';

    public string $birthDate = '';

    public string $gender = 'MALE';

    public string $motherMaidenName = '';

    public string $maritalStatus = 'SINGLE';

    public string $spouseName = '';

    public string $occupation = '';

    public string $employerName = '';

    public string $businessName = '';

    // Legal entity
    public string $legalEntityName = '';

    public string $legalEntityType = 'PT';

    public string $establishmentDate = '';

    public string $establishmentDeedNumber = '';

    public string $legalApprovalNumber = '';

    public string $nib = '';

    public string $businessSector = '';

    public string $businessActivity = '';

    public string $authorizedPersonName = '';

    public string $authorizedPersonNik = '';

    public string $authorizedPersonPosition = '';

    public string $authorizedPersonPhone = '';

    public string $beneficialOwnerName = '';

    public string $beneficialOwnerId = '';

    public string $beneficialOwnerRelation = '';

    // Contact / address
    public string $email = '';

    public string $phonePrimary = '';

    public string $addressLegal = '';

    public string $city = '';

    public string $province = '';

    public string $postalCode = '';

    public bool $copyLegalAddress = false;

    public string $addressDomicile = '';

    public string $domicileCity = '';

    public string $domicileProvince = '';

    public string $domicilePostalCode = '';

    // Compliance / profile
    public string $npwp = '';

    public bool $isPep = false;

    public string $pepRelation = '';

    public string $pepPosition = '';

    public string $sourceOfFund = 'GAJI';

    public string $purposeOfRelationship = 'SIMPANAN';

    public string $incomeRange = 'R2M_5M';

    public string $joinDate = '';

    public bool $declarationAccepted = false;

    /** @var mixed */
    public $docKtp = null;

    /** @var mixed */
    public $docNpwp = null;

    /** @var mixed */
    public $docSelfie = null;

    /** @var mixed */
    public $docAkta = null;

    /** @var mixed */
    public $docNibDoc = null;

    /** @var mixed */
    public $docPengurusId = null;

    /** @var mixed */
    public $docUbo = null;

    #[On('open-member-form')]
    public function openForm(?int $memberId = null): void
    {
        $this->resetValidation();
        $this->resetForm();
        $this->memberId = $memberId;
        $this->joinDate = now()->toDateString();

        $activeBranchId = $this->activeBranchId();

        if ($memberId !== null) {
            $member = Member::query()
                ->with(['individualProfile', 'legalEntityProfile'])
                ->where('branch_id', $activeBranchId)
                ->findOrFail($memberId);
            $this->authorize('update', $member);
            $this->fillFromMember($member);
        } else {
            $this->authorize('create', Member::class);
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetValidation();
    }

    public function nextStep(): void
    {
        $this->validate($this->rulesForStep($this->step), [], $this->attributes());
        $this->step = min(4, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function updatedCopyLegalAddress(bool $value): void
    {
        if ($value) {
            $this->addressDomicile = $this->addressLegal;
            $this->domicileCity = $this->city;
            $this->domicileProvince = $this->province;
            $this->domicilePostalCode = $this->postalCode;
        }
    }

    public function updatedMemberType(): void
    {
        $this->resetValidation();
    }

    public function updatedIdentityLifetime(bool $value): void
    {
        if ($value) {
            $this->identityExpiryDate = '';
        }
    }

    #[Computed]
    public function activeBranch(): ?Branch
    {
        $branchId = $this->activeBranchId();

        return $branchId > 0
            ? Branch::query()->find($branchId, ['id', 'code', 'branch_numeric_code', 'name'])
            : null;
    }

    public function save(): void
    {
        $rules = [];
        foreach ([1, 2, 3, 4] as $step) {
            $rules = array_merge($rules, $this->rulesForStep($step));
        }
        $this->validate($rules, [], $this->attributes());

        $activeBranchId = $this->activeBranchId();
        $actorId = (int) auth()->id();

        if ($this->memberId !== null) {
            $this->updateMember($activeBranchId, $actorId);

            return;
        }

        $this->createMember($activeBranchId, $actorId);
    }

    private function createMember(int $activeBranchId, int $actorId): void
    {
        $this->authorize('create', Member::class);

        $branch = Branch::query()->findOrFail($activeBranchId, ['id', 'branch_numeric_code']);
        $branchCode = (string) ($branch->branch_numeric_code ?? '');
        if ($branchCode === '') {
            $this->addError('branchId', 'Kode kantor numerik cabang belum diatur. Hubungi admin untuk mengisi branch numeric code.');

            return;
        }

        $identityNumber = CifService::normalizeDigits($this->identityNumber);
        $isKtp = in_array($this->identityType, ['E_KTP', 'KTP'], true);
        $nik = $isKtp ? $identityNumber : '';
        $nikHash = $nik !== '' ? CifService::nikHash($nik) : null;
        $identityHash = CifService::hashSensitive($identityNumber);
        $npwpHash = CifService::hashSensitive(CifService::normalizeDigits($this->npwp));

        if (! $this->assertUniqueHashes($nikHash, $identityHash, $npwpHash)) {
            return;
        }

        try {
            $cif = DB::transaction(function () use ($activeBranchId, $actorId, $branchCode, $nik, $nikHash, $identityNumber, $identityHash, $npwpHash): string {
                $cif = app(CifService::class)->generate($branchCode);

                $member = Member::query()->create($this->memberPayload(
                    activeBranchId: $activeBranchId,
                    actorId: $actorId,
                    cif: $cif,
                    nik: $nik !== '' ? $nik : null,
                    nikHash: $nikHash,
                    identityNumber: $identityNumber,
                    identityHash: $identityHash,
                    npwpHash: $npwpHash,
                    approvalStatus: MemberApprovalStatus::PENDING_APPROVAL,
                ));

                $this->upsertProfile($member);
                $this->storeDocuments($member, $actorId);

                return $cif;
            });
        } catch (QueryException $e) {
            if (DbConstraint::isUniqueViolation($e)) {
                $this->addError('nik', 'Data identitas/NIK/NPWP atau CIF sudah terdaftar. Silakan periksa kembali.');
            } else {
                report($e);
                $this->addError('nik', 'Gagal menyimpan anggota. Silakan coba lagi.');
            }

            return;
        }

        session()->flash('member-status', "Pengajuan anggota {$this->displayName()} (CIF: {$cif}) berhasil dikirim dan menunggu persetujuan.");
        $this->isOpen = false;
        $this->dispatch('member-saved');
    }

    private function updateMember(int $activeBranchId, int $actorId): void
    {
        $member = Member::query()
            ->with(['individualProfile', 'legalEntityProfile'])
            ->where('branch_id', $activeBranchId)
            ->findOrFail($this->memberId);
        $this->authorize('update', $member);

        $identityNumber = CifService::normalizeDigits($this->identityNumber);
        $isKtp = in_array($this->identityType, ['E_KTP', 'KTP'], true);
        $nik = $isKtp ? $identityNumber : '';
        $nikHash = $nik !== '' ? CifService::nikHash($nik) : null;
        $identityHash = CifService::hashSensitive($identityNumber);
        $npwpHash = CifService::hashSensitive(CifService::normalizeDigits($this->npwp));

        if (! $this->assertUniqueHashes($nikHash, $identityHash, $npwpHash, $member->id)) {
            return;
        }

        try {
            DB::transaction(function () use ($member, $activeBranchId, $actorId, $nik, $nikHash, $identityNumber, $identityHash, $npwpHash): void {
                $payload = $this->memberPayload(
                    activeBranchId: $activeBranchId,
                    actorId: $actorId,
                    cif: $member->cif,
                    nik: $nik !== '' ? $nik : $member->nik,
                    nikHash: $nikHash ?: $member->nik_hash,
                    identityNumber: $identityNumber !== '' ? $identityNumber : $member->identity_number,
                    identityHash: $identityHash ?: $member->identity_number_hash,
                    npwpHash: $npwpHash,
                    approvalStatus: MemberApprovalStatus::PENDING_APPROVAL,
                );
                $payload['created_by'] = $member->created_by;
                $payload['submitted_by'] = $actorId;
                $payload['approved_by'] = null;
                $payload['approved_at'] = null;
                $payload['rejection_reason'] = null;
                $payload['updated_by'] = $actorId;

                $member->update($payload);
                $this->upsertProfile($member);
                $this->storeDocuments($member, $actorId);
            });
        } catch (QueryException $e) {
            if (DbConstraint::isUniqueViolation($e)) {
                $this->addError('nik', 'Data identitas/NIK/NPWP sudah terdaftar. Silakan periksa kembali.');
            } else {
                report($e);
                $this->addError('nik', 'Gagal memperbarui anggota. Silakan coba lagi.');
            }

            return;
        }

        session()->flash('member-status', "Perubahan data anggota {$member->name} dikirim dan menunggu persetujuan.");
        $this->isOpen = false;
        $this->dispatch('member-saved');
    }

    /**
     * @return array<string, mixed>
     */
    private function memberPayload(int $activeBranchId, int $actorId, string $cif, ?string $nik, ?string $nikHash, string $identityNumber, ?string $identityHash, ?string $npwpHash, MemberApprovalStatus $approvalStatus): array
    {
        return [
            'branch_id' => $activeBranchId,
            'member_type' => $this->memberType,
            'cif' => $cif,
            'nik' => $nik,
            'nik_hash' => $nikHash,
            'identity_number' => $identityNumber !== '' ? $identityNumber : null,
            'identity_number_hash' => $identityHash,
            'identity_type' => $this->identityType,
            'identity_expiry_date' => $this->identityLifetime ? null : ($this->identityExpiryDate ?: null),
            'identity_lifetime' => $this->identityLifetime,
            'nationality' => $this->nationality,
            'name' => $this->displayName(),
            'email' => $this->email !== '' ? $this->email : null,
            'email_hash' => CifService::hashSensitive($this->email),
            'phone_primary' => $this->phonePrimary,
            'phone_primary_hash' => CifService::hashSensitive(CifService::normalizeDigits($this->phonePrimary)),
            'address_legal' => $this->addressLegal,
            'city' => $this->city,
            'province' => $this->province,
            'postal_code' => $this->postalCode ?: null,
            'address_domicile' => $this->addressDomicile,
            'domicile_city' => $this->domicileCity,
            'domicile_province' => $this->domicileProvince,
            'domicile_postal_code' => $this->domicilePostalCode ?: null,
            'npwp' => CifService::normalizeDigits($this->npwp),
            'npwp_hash' => $npwpHash,
            'religion' => $this->memberType === MemberType::INDIVIDUAL->value ? $this->religion : null,
            'is_pep' => $this->isPep,
            'pep_relation' => $this->isPep ? $this->pepRelation : null,
            'pep_position' => $this->isPep ? $this->pepPosition : null,
            'source_of_fund' => $this->sourceOfFund,
            'purpose_of_relationship' => $this->purposeOfRelationship,
            'income_range' => $this->incomeRange,
            'join_date' => $this->joinDate ?: now()->toDateString(),
            'status' => MemberStatus::CALON_ANGGOTA,
            'approval_status' => $approvalStatus,
            'created_by' => $actorId,
            'submitted_by' => $actorId,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ];
    }

    private function upsertProfile(Member $member): void
    {
        if ($this->memberType === MemberType::LEGAL_ENTITY->value) {
            $member->legalEntityProfile()->updateOrCreate(['member_id' => $member->id], [
                'legal_entity_name' => $this->legalEntityName,
                'legal_entity_type' => $this->legalEntityType,
                'establishment_date' => $this->establishmentDate ?: null,
                'establishment_deed_number' => $this->establishmentDeedNumber,
                'legal_approval_number' => $this->legalApprovalNumber ?: null,
                'nib' => $this->nib ?: null,
                'business_sector' => $this->businessSector,
                'business_activity' => $this->businessActivity,
                'authorized_person_name' => $this->authorizedPersonName,
                'authorized_person_nik' => CifService::normalizeDigits($this->authorizedPersonNik),
                'authorized_person_nik_hash' => CifService::nikHash(CifService::normalizeDigits($this->authorizedPersonNik)),
                'authorized_person_position' => $this->authorizedPersonPosition,
                'authorized_person_phone' => $this->authorizedPersonPhone,
                'beneficial_owner_name' => $this->beneficialOwnerName,
                'beneficial_owner_id' => $this->beneficialOwnerId,
                'beneficial_owner_id_hash' => CifService::hashSensitive($this->beneficialOwnerId),
                'beneficial_owner_relation' => $this->beneficialOwnerRelation,
            ]);
            $member->individualProfile()->delete();

            return;
        }

        $member->individualProfile()->updateOrCreate(['member_id' => $member->id], [
            'birth_place' => $this->birthPlace,
            'birth_date' => $this->birthDate ?: null,
            'gender' => $this->gender,
            'mother_maiden_name' => $this->motherMaidenName,
            'marital_status' => $this->maritalStatus,
            'spouse_name' => $this->maritalStatus === MaritalStatus::MARRIED->value ? $this->spouseName : null,
            'occupation' => $this->occupation,
            'employer_name' => $this->employerName ?: null,
            'business_name' => $this->businessName ?: null,
        ]);
        $member->legalEntityProfile()->delete();
    }

    private function fillFromMember(Member $member): void
    {
        $this->memberType = $member->member_type->value;
        $this->name = $member->name;
        $this->identityType = $member->identity_type?->value ?? 'E_KTP';
        $this->identityExpiryDate = $member->identity_expiry_date?->toDateString() ?? '';
        $this->identityLifetime = (bool) $member->identity_lifetime;
        $this->nationality = $member->nationality ?? 'IDN';
        $this->religion = $member->religion?->value ?? 'ISLAM';
        $this->email = (string) ($member->email ?? '');
        $this->phonePrimary = (string) ($member->phone_primary ?? '');
        $this->addressLegal = (string) ($member->address_legal ?? '');
        $this->city = (string) ($member->city ?? '');
        $this->province = (string) ($member->province ?? '');
        $this->postalCode = (string) ($member->postal_code ?? '');
        $this->addressDomicile = (string) ($member->address_domicile ?? '');
        $this->domicileCity = (string) ($member->domicile_city ?? '');
        $this->domicileProvince = (string) ($member->domicile_province ?? '');
        $this->domicilePostalCode = (string) ($member->domicile_postal_code ?? '');
        $this->npwp = (string) ($member->npwp ?? '');
        $this->isPep = (bool) $member->is_pep;
        $this->pepRelation = (string) ($member->pep_relation ?? '');
        $this->pepPosition = (string) ($member->pep_position ?? '');
        $this->sourceOfFund = (string) ($member->source_of_fund ?? 'GAJI');
        $this->purposeOfRelationship = (string) ($member->purpose_of_relationship ?? 'SIMPANAN');
        $this->incomeRange = (string) ($member->income_range ?? 'R2M_5M');
        $this->joinDate = $member->join_date?->toDateString() ?? now()->toDateString();
        $this->declarationAccepted = true;

        if ($member->member_type === MemberType::INDIVIDUAL) {
            $profile = $member->individualProfile;
            $this->nik = ''; // encrypted value not prefilled for PDP safety
            $this->identityNumber = '';
            $this->birthPlace = (string) ($profile?->birth_place ?? '');
            $this->birthDate = $profile?->birth_date?->toDateString() ?? '';
            $this->gender = $profile?->gender?->value ?? 'MALE';
            $this->motherMaidenName = ''; // sensitive
            $this->maritalStatus = $profile?->marital_status?->value ?? 'SINGLE';
            $this->spouseName = (string) ($profile?->spouse_name ?? '');
            $this->occupation = (string) ($profile?->occupation ?? '');
            $this->employerName = (string) ($profile?->employer_name ?? '');
            $this->businessName = (string) ($profile?->business_name ?? '');
        } else {
            $profile = $member->legalEntityProfile;
            $this->legalEntityName = (string) ($profile?->legal_entity_name ?? $member->name);
            $this->legalEntityType = $profile?->legal_entity_type?->value ?? 'PT';
            $this->establishmentDate = $profile?->establishment_date?->toDateString() ?? '';
            $this->establishmentDeedNumber = (string) ($profile?->establishment_deed_number ?? '');
            $this->legalApprovalNumber = (string) ($profile?->legal_approval_number ?? '');
            $this->nib = (string) ($profile?->nib ?? '');
            $this->businessSector = (string) ($profile?->business_sector ?? '');
            $this->businessActivity = (string) ($profile?->business_activity ?? '');
            $this->authorizedPersonName = (string) ($profile?->authorized_person_name ?? '');
            $this->authorizedPersonNik = '';
            $this->authorizedPersonPosition = (string) ($profile?->authorized_person_position ?? '');
            $this->authorizedPersonPhone = (string) ($profile?->authorized_person_phone ?? '');
            $this->beneficialOwnerName = (string) ($profile?->beneficial_owner_name ?? '');
            $this->beneficialOwnerId = '';
            $this->beneficialOwnerRelation = (string) ($profile?->beneficial_owner_relation ?? '');
        }
    }

    private function resetForm(): void
    {
        $this->step = 1;
        $this->memberType = MemberType::INDIVIDUAL->value;
        $this->name = '';
        $this->identityType = IdentityType::E_KTP->value;
        $this->nik = '';
        $this->identityNumber = '';
        $this->identityExpiryDate = '';
        $this->identityLifetime = true;
        $this->nationality = 'IDN';
        $this->religion = Religion::ISLAM->value;
        $this->birthPlace = '';
        $this->birthDate = '';
        $this->gender = Gender::MALE->value;
        $this->motherMaidenName = '';
        $this->maritalStatus = MaritalStatus::SINGLE->value;
        $this->spouseName = '';
        $this->occupation = '';
        $this->employerName = '';
        $this->businessName = '';
        $this->legalEntityName = '';
        $this->legalEntityType = LegalEntityType::PT->value;
        $this->establishmentDate = '';
        $this->establishmentDeedNumber = '';
        $this->legalApprovalNumber = '';
        $this->nib = '';
        $this->businessSector = '';
        $this->businessActivity = '';
        $this->authorizedPersonName = '';
        $this->authorizedPersonNik = '';
        $this->authorizedPersonPosition = '';
        $this->authorizedPersonPhone = '';
        $this->beneficialOwnerName = '';
        $this->beneficialOwnerId = '';
        $this->beneficialOwnerRelation = '';
        $this->email = '';
        $this->phonePrimary = '';
        $this->addressLegal = '';
        $this->city = '';
        $this->province = '';
        $this->postalCode = '';
        $this->copyLegalAddress = false;
        $this->addressDomicile = '';
        $this->domicileCity = '';
        $this->domicileProvince = '';
        $this->domicilePostalCode = '';
        $this->npwp = '';
        $this->isPep = false;
        $this->pepRelation = '';
        $this->pepPosition = '';
        $this->sourceOfFund = SourceOfFund::GAJI->value;
        $this->purposeOfRelationship = PurposeOfRelationship::SIMPANAN->value;
        $this->incomeRange = IncomeRange::R2M_5M->value;
        $this->joinDate = now()->toDateString();
        $this->declarationAccepted = false;
        $this->docKtp = null;
        $this->docNpwp = null;
        $this->docSelfie = null;
        $this->docAkta = null;
        $this->docNibDoc = null;
        $this->docPengurusId = null;
        $this->docUbo = null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rulesForStep(int $step): array
    {
        $isIndividual = $this->memberType === MemberType::INDIVIDUAL->value;
        $isLegalEntity = $this->memberType === MemberType::LEGAL_ENTITY->value;

        return match ($step) {
            1 => array_filter([
                'memberType' => ['required', Rule::in(array_column(MemberType::cases(), 'value'))],
                'name' => $isIndividual ? ['required', 'string', 'min:3', 'max:150'] : ['nullable', 'string', 'max:150'],
                'identityType' => $isIndividual ? ['required', Rule::in(array_column(IdentityType::cases(), 'value'))] : ['nullable'],
                'identityNumber' => $isIndividual
                    ? (in_array($this->identityType, ['E_KTP', 'KTP'], true)
                        ? ['required', 'digits:16']
                        : ['required', 'string', 'max:50'])
                    : ['nullable', 'string', 'max:50'],
                'identityLifetime' => ['boolean'],
                'identityExpiryDate' => $isIndividual && ! $this->identityLifetime ? ['required', 'date', 'after_or_equal:today'] : ['nullable', 'date'],
                'nationality' => ['required', 'string', 'size:3'],
                'birthPlace' => $isIndividual ? ['required', 'string', 'max:100'] : ['nullable'],
                'birthDate' => $isIndividual ? ['required', 'date', 'before:today'] : ['nullable', 'date'],
                'gender' => $isIndividual ? ['required', Rule::in(array_column(Gender::cases(), 'value'))] : ['nullable'],
                'motherMaidenName' => $isIndividual ? ['required', 'string', 'min:2', 'max:150'] : ['nullable'],
                'maritalStatus' => $isIndividual ? ['required', Rule::in(array_column(MaritalStatus::cases(), 'value'))] : ['nullable'],
                'spouseName' => $isIndividual && $this->maritalStatus === MaritalStatus::MARRIED->value ? ['required', 'string', 'max:150'] : ['nullable', 'string', 'max:150'],
                'religion' => $isIndividual ? ['required', Rule::in(array_column(Religion::cases(), 'value'))] : ['nullable', Rule::in(array_column(Religion::cases(), 'value'))],
                'legalEntityName' => $isLegalEntity ? ['required', 'string', 'min:3', 'max:150'] : ['nullable'],
                'legalEntityType' => $isLegalEntity ? ['required', Rule::in(array_column(LegalEntityType::cases(), 'value'))] : ['nullable'],
                'establishmentDate' => $isLegalEntity ? ['required', 'date', 'before_or_equal:today'] : ['nullable', 'date'],
                'establishmentDeedNumber' => $isLegalEntity ? ['required', 'string', 'max:100'] : ['nullable'],
                'legalApprovalNumber' => ['nullable', 'string', 'max:100'],
                'nib' => $isLegalEntity ? ['required', 'string', 'max:50'] : ['nullable'],
                'businessSector' => $isLegalEntity ? ['required', 'string', 'max:100'] : ['nullable'],
                'businessActivity' => $isLegalEntity ? ['required', 'string', 'max:150'] : ['nullable'],
                'authorizedPersonName' => $isLegalEntity ? ['required', 'string', 'max:150'] : ['nullable'],
                'authorizedPersonNik' => $isLegalEntity ? ['required', 'digits:16'] : ['nullable'],
                'authorizedPersonPosition' => $isLegalEntity ? ['required', 'string', 'max:100'] : ['nullable'],
                'authorizedPersonPhone' => $isLegalEntity ? ['required', 'string', 'max:30'] : ['nullable'],
                'beneficialOwnerName' => $isLegalEntity ? ['required', 'string', 'max:150'] : ['nullable'],
                'beneficialOwnerId' => $isLegalEntity ? ['required', 'string', 'max:50'] : ['nullable'],
                'beneficialOwnerRelation' => $isLegalEntity ? ['required', 'string', 'max:100'] : ['nullable'],
            ]),
            2 => [
                'email' => ['required', 'email', 'max:150'],
                'phonePrimary' => ['required', 'string', 'min:8', 'max:30'],
                'addressLegal' => ['required', 'string', 'min:10'],
                'city' => ['required', 'string', 'max:100'],
                'province' => ['required', 'string', 'max:100'],
                'postalCode' => ['nullable', 'digits:5'],
                'addressDomicile' => ['required', 'string', 'min:10'],
                'domicileCity' => ['required', 'string', 'max:100'],
                'domicileProvince' => ['required', 'string', 'max:100'],
                'domicilePostalCode' => ['nullable', 'digits:5'],
            ],
            3 => array_filter([
                'occupation' => $isIndividual ? ['required', 'string', 'max:100'] : ['nullable'],
                'employerName' => ['nullable', 'string', 'max:150'],
                'businessName' => ['nullable', 'string', 'max:150'],
                'incomeRange' => ['required', Rule::in(array_column(IncomeRange::cases(), 'value'))],
                'sourceOfFund' => ['required', Rule::in(array_column(SourceOfFund::cases(), 'value'))],
                'purposeOfRelationship' => ['required', Rule::in(array_column(PurposeOfRelationship::cases(), 'value'))],
            ]),
            4 => array_filter([
                'npwp' => ['required', 'string', 'min:15', 'max:16'],
                'isPep' => ['boolean'],
                'pepRelation' => $this->isPep ? ['required', Rule::in(array_column(PepRelation::cases(), 'value'))] : ['nullable'],
                'pepPosition' => $this->isPep ? ['required', 'string', 'max:150'] : ['nullable'],
                'joinDate' => ['required', 'date'],
                'declarationAccepted' => ['accepted'],
                'docKtp' => $isIndividual && $this->memberId === null ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'] : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'docNpwp' => $this->memberId === null ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'] : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'docSelfie' => $isIndividual && $this->memberId === null ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'] : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'docAkta' => $isLegalEntity && $this->memberId === null ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'] : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'docNibDoc' => $isLegalEntity && $this->memberId === null ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'] : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'docPengurusId' => $isLegalEntity && $this->memberId === null ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'] : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'docUbo' => $isLegalEntity && $this->memberId === null ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'] : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            ]),
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'memberType' => 'tipe anggota',
            'name' => 'nama lengkap',
            'nik' => 'NIK',
            'identityType' => 'jenis identitas',
            'identityNumber' => 'nomor identitas',
            'identityExpiryDate' => 'tanggal berlaku identitas',
            'birthPlace' => 'tempat lahir',
            'birthDate' => 'tanggal lahir',
            'gender' => 'jenis kelamin',
            'motherMaidenName' => 'nama ibu kandung',
            'maritalStatus' => 'status perkawinan',
            'spouseName' => 'nama pasangan',
            'religion' => 'agama',
            'email' => 'email',
            'phonePrimary' => 'nomor HP',
            'addressLegal' => 'alamat sesuai identitas',
            'city' => 'kota/kabupaten',
            'province' => 'provinsi',
            'addressDomicile' => 'alamat domisili',
            'domicileCity' => 'kota domisili',
            'domicileProvince' => 'provinsi domisili',
            'npwp' => 'NPWP',
            'isPep' => 'status PEP',
            'pepRelation' => 'hubungan PEP',
            'pepPosition' => 'jabatan/fungsi PEP',
            'sourceOfFund' => 'sumber dana',
            'purposeOfRelationship' => 'tujuan hubungan',
            'incomeRange' => 'rentang penghasilan',
            'joinDate' => 'tanggal bergabung',
            'declarationAccepted' => 'pernyataan kebenaran data',
            'docKtp' => 'dokumen identitas/KTP',
            'docNpwp' => 'dokumen NPWP',
            'docSelfie' => 'dokumen swafoto/selfie',
            'docAkta' => 'dokumen akta pendirian/pengesahan',
            'docNibDoc' => 'dokumen NIB/legalitas usaha',
            'docPengurusId' => 'dokumen identitas pengurus/kuasa',
            'docUbo' => 'dokumen beneficial owner',
            'legalEntityName' => 'nama badan hukum',
            'legalEntityType' => 'bentuk badan hukum',
            'establishmentDate' => 'tanggal pendirian',
            'establishmentDeedNumber' => 'nomor akta pendirian',
            'nib' => 'NIB',
            'businessSector' => 'bidang usaha',
            'businessActivity' => 'kegiatan usaha',
            'authorizedPersonName' => 'nama pengurus/kuasa',
            'authorizedPersonNik' => 'NIK pengurus/kuasa',
            'authorizedPersonPosition' => 'jabatan pengurus/kuasa',
            'authorizedPersonPhone' => 'nomor HP pengurus/kuasa',
            'beneficialOwnerName' => 'nama beneficial owner',
            'beneficialOwnerId' => 'identitas beneficial owner',
            'beneficialOwnerRelation' => 'hubungan beneficial owner',
        ];
    }

    private function nikInput(): string
    {
        return $this->memberType === MemberType::INDIVIDUAL->value ? $this->nik : '';
    }

    private function resolvedIdentityNumber(): string
    {
        if ($this->memberType !== MemberType::INDIVIDUAL->value) {
            return CifService::normalizeDigits($this->npwp);
        }

        return CifService::normalizeDigits($this->identityNumber !== '' ? $this->identityNumber : $this->nik);
    }

    private function displayName(): string
    {
        return $this->memberType === MemberType::LEGAL_ENTITY->value
            ? $this->legalEntityName
            : $this->name;
    }

    private function assertUniqueHashes(?string $nikHash, ?string $identityHash, ?string $npwpHash, ?int $ignoreId = null): bool
    {
        $query = Member::query()->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId));
        $ok = true;

        if ($nikHash !== null && (clone $query)->where('nik_hash', $nikHash)->exists()) {
            $this->addError('nik', 'NIK sudah terdaftar pada sistem.');
            $ok = false;
        }

        if ($identityHash !== null && (clone $query)->where('identity_number_hash', $identityHash)->exists()) {
            $this->addError('identityNumber', 'Nomor identitas sudah terdaftar pada sistem.');
            $ok = false;
        }

        if ($npwpHash !== null && (clone $query)->where('npwp_hash', $npwpHash)->exists()) {
            $this->addError('npwp', 'NPWP sudah terdaftar pada sistem.');
            $ok = false;
        }

        return $ok;
    }

    private function activeBranchId(): int
    {
        return (int) session(EnsureActiveBranchSelected::SESSION_KEY);
    }

    private function storeDocuments(Member $member, int $actorId): void
    {
        $map = $this->memberType === MemberType::LEGAL_ENTITY->value
            ? [
                'docNpwp' => 'NPWP_BADAN',
                'docAkta' => 'AKTA_PENDIRIAN',
                'docNibDoc' => 'NIB_LEGALITAS',
                'docPengurusId' => 'IDENTITAS_PENGURUS',
                'docUbo' => 'BENEFICIAL_OWNER',
            ]
            : [
                'docKtp' => 'IDENTITAS',
                'docNpwp' => 'NPWP',
                'docSelfie' => 'SELFIE',
            ];

        foreach ($map as $property => $type) {
            $file = $this->{$property};
            if (! $file) {
                continue;
            }

            $path = $file->store('member-documents/'.$member->id, 'local');

            $member->documents()->create([
                'document_type' => $type,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => (string) $file->getClientMimeType(),
                'file_size' => (int) $file->getSize(),
                'uploaded_by' => $actorId,
                'status' => 'UPLOADED',
            ]);
        }
    }

    public function render(): View
    {
        return view('livewire.member.member-form', [
            'memberTypes' => MemberType::cases(),
            'identityTypes' => IdentityType::cases(),
            'genders' => Gender::cases(),
            'maritalStatuses' => MaritalStatus::cases(),
            'religions' => Religion::cases(),
            'legalEntityTypes' => LegalEntityType::cases(),
            'incomeRanges' => IncomeRange::cases(),
            'sourceOfFunds' => SourceOfFund::cases(),
            'purposeOfRelationships' => PurposeOfRelationship::cases(),
            'pepRelations' => PepRelation::cases(),
        ]);
    }
}
