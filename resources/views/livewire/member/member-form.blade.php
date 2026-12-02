<div>
    @if ($isOpen)
        <x-ui.modal
            :title="$memberId ? 'Perbarui Data Anggota' : 'Pendaftaran Anggota / CIF'"
            wire:model="isOpen"
        >
            <form wire:submit="save" class="space-y-5">
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach ([1 => 'Identitas', 2 => 'Alamat & Kontak', 3 => 'Profil & Pekerjaan', 4 => 'Kepatuhan & Submit'] as $i => $label)
                        <span class="rounded-full px-3 py-1 {{ $step >= $i ? 'bg-accent/10 text-accent' : 'bg-slate-100 text-slate-500' }}">
                            {{ $i }}. {{ $label }}
                        </span>
                    @endforeach
                </div>

                @if ($step === 1)
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-ui.form-field label="Tipe Anggota" for="member-type" :error="$errors->first('memberType')" required>
                            <select id="member-type" wire:model.live="memberType" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($memberTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->value === 'INDIVIDUAL' ? 'Perorangan' : 'Badan Hukum' }}</option>
                                @endforeach
                            </select>
                        </x-ui.form-field>
                    </div>

                    @if ($memberType === 'INDIVIDUAL')
                        <div class="grid gap-4 md:grid-cols-2">
                            <x-ui.form-field label="Nama Lengkap" for="member-name" :error="$errors->first('name')" required>
                                <input id="member-name" type="text" wire:model="name" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Nama Ibu Kandung" for="member-mother" :error="$errors->first('motherMaidenName')" required>
                                <input id="member-mother" type="text" wire:model="motherMaidenName" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Jenis Identitas" for="member-id-type" :error="$errors->first('identityType')" required>
                                <select id="member-id-type" wire:model.live="identityType" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    @foreach ($identityTypes as $type)
                                        <option value="{{ $type->value }}">{{ $type->value }}</option>
                                    @endforeach
                                </select>
                            </x-ui.form-field>
                            <x-ui.form-field
                                :label="in_array($identityType, ['E_KTP', 'KTP'], true) ? 'Nomor Identitas (NIK 16 Digit)' : 'Nomor Identitas'"
                                for="member-id-number"
                                :error="$errors->first('identityNumber') ?? $errors->first('nik')"
                                required
                            >
                                <input
                                    id="member-id-number"
                                    type="text"
                                    wire:model="identityNumber"
                                    @if (in_array($identityType, ['E_KTP', 'KTP'], true)) maxlength="16" inputmode="numeric" @endif
                                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm {{ in_array($identityType, ['E_KTP', 'KTP'], true) ? 'font-mono' : '' }}"
                                />
                            </x-ui.form-field>
                            <div class="space-y-2">
                                <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" wire:model.live="identityLifetime"> Identitas seumur hidup</label>
                                @if (! $identityLifetime)
                                    <x-ui.form-field label="Tanggal Berlaku Identitas" for="member-id-expiry" :error="$errors->first('identityExpiryDate')" required>
                                        <input id="member-id-expiry" type="date" wire:model="identityExpiryDate" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                                    </x-ui.form-field>
                                @endif
                            </div>
                            <x-ui.form-field label="Tempat Lahir" for="member-birth-place" :error="$errors->first('birthPlace')" required>
                                <input id="member-birth-place" type="text" wire:model="birthPlace" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Tanggal Lahir" for="member-birth-date" :error="$errors->first('birthDate')" required>
                                <input id="member-birth-date" type="date" wire:model="birthDate" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Jenis Kelamin" for="member-gender" :error="$errors->first('gender')" required>
                                <select id="member-gender" wire:model="gender" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    @foreach ($genders as $genderOption)
                                        <option value="{{ $genderOption->value }}">{{ $genderOption->value }}</option>
                                    @endforeach
                                </select>
                            </x-ui.form-field>
                            <x-ui.form-field label="Status Perkawinan" for="member-marital" :error="$errors->first('maritalStatus')" required>
                                <select id="member-marital" wire:model.live="maritalStatus" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    @foreach ($maritalStatuses as $status)
                                        <option value="{{ $status->value }}">{{ $status->value }}</option>
                                    @endforeach
                                </select>
                            </x-ui.form-field>
                            @if ($maritalStatus === 'MARRIED')
                                <x-ui.form-field label="Nama Pasangan" for="member-spouse" :error="$errors->first('spouseName')" required>
                                    <input id="member-spouse" type="text" wire:model="spouseName" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                                </x-ui.form-field>
                            @endif
                            <x-ui.form-field label="Kewarganegaraan (ISO 3)" for="member-nationality" :error="$errors->first('nationality')" required>
                                <input id="member-nationality" type="text" maxlength="3" wire:model="nationality" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm uppercase" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Agama" for="member-religion" :error="$errors->first('religion')" required>
                                <select id="member-religion" wire:model="religion" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    @foreach ($religions as $religionOption)
                                        <option value="{{ $religionOption->value }}">{{ $religionOption->value }}</option>
                                    @endforeach
                                </select>
                            </x-ui.form-field>
                        </div>
                    @else
                        <div class="grid gap-4 md:grid-cols-2">
                            <x-ui.form-field label="Nama Badan Hukum" for="le-name" :error="$errors->first('legalEntityName')" required>
                                <input id="le-name" type="text" wire:model="legalEntityName" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Bentuk Badan Hukum" for="le-type" :error="$errors->first('legalEntityType')" required>
                                <select id="le-type" wire:model="legalEntityType" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    @foreach ($legalEntityTypes as $type)
                                        <option value="{{ $type->value }}">{{ $type->value }}</option>
                                    @endforeach
                                </select>
                            </x-ui.form-field>
                            <x-ui.form-field label="Tanggal Pendirian" for="le-est-date" :error="$errors->first('establishmentDate')" required>
                                <input id="le-est-date" type="date" wire:model="establishmentDate" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Nomor Akta Pendirian" for="le-deed" :error="$errors->first('establishmentDeedNumber')" required>
                                <input id="le-deed" type="text" wire:model="establishmentDeedNumber" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Nomor Pengesahan/AHU" for="le-ahu" :error="$errors->first('legalApprovalNumber')">
                                <input id="le-ahu" type="text" wire:model="legalApprovalNumber" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="NIB" for="le-nib" :error="$errors->first('nib')" required>
                                <input id="le-nib" type="text" wire:model="nib" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Bidang Usaha" for="le-sector" :error="$errors->first('businessSector')" required>
                                <input id="le-sector" type="text" wire:model="businessSector" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Kegiatan Usaha" for="le-activity" :error="$errors->first('businessActivity')" required>
                                <input id="le-activity" type="text" wire:model="businessActivity" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Nama Pengurus/Kuasa" for="le-auth-name" :error="$errors->first('authorizedPersonName')" required>
                                <input id="le-auth-name" type="text" wire:model="authorizedPersonName" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="NIK Pengurus/Kuasa" for="le-auth-nik" :error="$errors->first('authorizedPersonNik')" required>
                                <input id="le-auth-nik" type="text" maxlength="16" inputmode="numeric" wire:model="authorizedPersonNik" class="w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Jabatan Pengurus/Kuasa" for="le-auth-pos" :error="$errors->first('authorizedPersonPosition')" required>
                                <input id="le-auth-pos" type="text" wire:model="authorizedPersonPosition" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="HP Pengurus/Kuasa" for="le-auth-phone" :error="$errors->first('authorizedPersonPhone')" required>
                                <input id="le-auth-phone" type="text" wire:model="authorizedPersonPhone" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Nama Beneficial Owner" for="le-bo-name" :error="$errors->first('beneficialOwnerName')" required>
                                <input id="le-bo-name" type="text" wire:model="beneficialOwnerName" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Identitas Beneficial Owner" for="le-bo-id" :error="$errors->first('beneficialOwnerId')" required>
                                <input id="le-bo-id" type="text" wire:model="beneficialOwnerId" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Hubungan Beneficial Owner" for="le-bo-rel" :error="$errors->first('beneficialOwnerRelation')" required>
                                <input id="le-bo-rel" type="text" wire:model="beneficialOwnerRelation" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                        </div>
                    @endif
                @endif

                @if ($step === 2)
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-ui.form-field label="Email" for="member-email" :error="$errors->first('email')" required>
                            <input id="member-email" type="email" wire:model="email" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <x-ui.form-field label="Nomor HP" for="member-phone" :error="$errors->first('phonePrimary')" required>
                            <input id="member-phone" type="text" wire:model="phonePrimary" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <div class="md:col-span-2">
                            <x-ui.form-field label="Alamat Sesuai Identitas" for="member-address" :error="$errors->first('addressLegal')" required>
                                <textarea id="member-address" wire:model="addressLegal" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                            </x-ui.form-field>
                        </div>
                        <x-ui.form-field label="Kota/Kabupaten" for="member-city" :error="$errors->first('city')" required>
                            <input id="member-city" type="text" wire:model="city" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <x-ui.form-field label="Provinsi" for="member-province" :error="$errors->first('province')" required>
                            <input id="member-province" type="text" wire:model="province" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <x-ui.form-field label="Kode Pos" for="member-postal" :error="$errors->first('postalCode')">
                            <input id="member-postal" type="text" maxlength="5" wire:model="postalCode" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <label class="flex items-center gap-2 text-sm text-ink md:col-span-2">
                            <input type="checkbox" wire:model.live="copyLegalAddress"> Salin alamat identitas ke domisili
                        </label>
                        <div class="md:col-span-2">
                            <x-ui.form-field label="Alamat Domisili" for="member-domicile" :error="$errors->first('addressDomicile')" required>
                                <textarea id="member-domicile" wire:model="addressDomicile" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                            </x-ui.form-field>
                        </div>
                        <x-ui.form-field label="Kota Domisili" for="member-dom-city" :error="$errors->first('domicileCity')" required>
                            <input id="member-dom-city" type="text" wire:model="domicileCity" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <x-ui.form-field label="Provinsi Domisili" for="member-dom-province" :error="$errors->first('domicileProvince')" required>
                            <input id="member-dom-province" type="text" wire:model="domicileProvince" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                    </div>
                @endif

                @if ($step === 3)
                    <div class="grid gap-4 md:grid-cols-2">
                        @if ($memberType === 'INDIVIDUAL')
                            <x-ui.form-field label="Pekerjaan" for="member-occupation" :error="$errors->first('occupation')" required>
                                <input id="member-occupation" type="text" wire:model="occupation" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Nama Perusahaan/Instansi" for="member-employer" :error="$errors->first('employerName')">
                                <input id="member-employer" type="text" wire:model="employerName" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                            <x-ui.form-field label="Nama Usaha (jika wiraswasta)" for="member-business" :error="$errors->first('businessName')">
                                <input id="member-business" type="text" wire:model="businessName" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                        @endif
                        <x-ui.form-field label="Rentang Penghasilan/Pendapatan" for="member-income" :error="$errors->first('incomeRange')" required>
                            <select id="member-income" wire:model="incomeRange" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($incomeRanges as $range)
                                    <option value="{{ $range->value }}">{{ $range->value }}</option>
                                @endforeach
                            </select>
                        </x-ui.form-field>
                        <x-ui.form-field label="Sumber Dana" for="member-sof" :error="$errors->first('sourceOfFund')" required>
                            <select id="member-sof" wire:model="sourceOfFund" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($sourceOfFunds as $sof)
                                    <option value="{{ $sof->value }}">{{ $sof->value }}</option>
                                @endforeach
                            </select>
                        </x-ui.form-field>
                        <x-ui.form-field label="Tujuan Hubungan" for="member-purpose" :error="$errors->first('purposeOfRelationship')" required>
                            <select id="member-purpose" wire:model="purposeOfRelationship" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($purposeOfRelationships as $purpose)
                                    <option value="{{ $purpose->value }}">{{ $purpose->value }}</option>
                                @endforeach
                            </select>
                        </x-ui.form-field>
                    </div>
                @endif

                @if ($step === 4)
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-ui.form-field label="NPWP" for="member-npwp" :error="$errors->first('npwp')" required>
                            <input id="member-npwp" type="text" wire:model="npwp" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <x-ui.form-field label="Tanggal Bergabung" for="member-join-date" :error="$errors->first('joinDate')" required>
                            <input id="member-join-date" type="date" wire:model="joinDate" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <label class="flex items-center gap-2 text-sm text-ink md:col-span-2">
                            <input type="checkbox" wire:model.live="isPep"> Anggota/terkait adalah Politically Exposed Person (PEP)
                        </label>
                        @if ($isPep)
                            <x-ui.form-field label="Hubungan PEP" for="member-pep-rel" :error="$errors->first('pepRelation')" required>
                                <select id="member-pep-rel" wire:model="pepRelation" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Pilih...</option>
                                    @foreach ($pepRelations as $rel)
                                        <option value="{{ $rel->value }}">{{ $rel->value }}</option>
                                    @endforeach
                                </select>
                            </x-ui.form-field>
                            <x-ui.form-field label="Jabatan/Fungsi PEP" for="member-pep-pos" :error="$errors->first('pepPosition')" required>
                                <input id="member-pep-pos" type="text" wire:model="pepPosition" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                            </x-ui.form-field>
                        @endif
                        <div class="md:col-span-2 rounded-md border border-slate-200 p-3">
                            <p class="text-sm font-medium text-ink">Dokumen Pendukung (KYC/PDP)</p>
                            <p class="mt-1 text-xs text-slate-500">Upload JPG/PNG/PDF, maks 2MB. Dokumen disimpan privat dan hanya dapat diakses sesuai izin.</p>
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                @if ($memberType === 'INDIVIDUAL')
                                    <x-ui.form-field label="KTP/Identitas" for="doc-ktp" :error="$errors->first('docKtp')" :required="$memberId === null"><input id="doc-ktp" type="file" wire:model="docKtp" class="w-full text-sm" /></x-ui.form-field>
                                    <x-ui.form-field label="NPWP" for="doc-npwp" :error="$errors->first('docNpwp')" :required="$memberId === null"><input id="doc-npwp" type="file" wire:model="docNpwp" class="w-full text-sm" /></x-ui.form-field>
                                    <x-ui.form-field label="Swafoto/Selfie" for="doc-selfie" :error="$errors->first('docSelfie')" :required="$memberId === null"><input id="doc-selfie" type="file" wire:model="docSelfie" class="w-full text-sm" /></x-ui.form-field>
                                @else
                                    <x-ui.form-field label="Akta Pendirian/Pengesahan" for="doc-akta" :error="$errors->first('docAkta')" :required="$memberId === null"><input id="doc-akta" type="file" wire:model="docAkta" class="w-full text-sm" /></x-ui.form-field>
                                    <x-ui.form-field label="NIB/Legalitas Usaha" for="doc-nib" :error="$errors->first('docNibDoc')" :required="$memberId === null"><input id="doc-nib" type="file" wire:model="docNibDoc" class="w-full text-sm" /></x-ui.form-field>
                                    <x-ui.form-field label="NPWP Badan" for="doc-npwp" :error="$errors->first('docNpwp')" :required="$memberId === null"><input id="doc-npwp" type="file" wire:model="docNpwp" class="w-full text-sm" /></x-ui.form-field>
                                    <x-ui.form-field label="Identitas Pengurus/Kuasa" for="doc-pengurus" :error="$errors->first('docPengurusId')" :required="$memberId === null"><input id="doc-pengurus" type="file" wire:model="docPengurusId" class="w-full text-sm" /></x-ui.form-field>
                                    <x-ui.form-field label="Dokumen Beneficial Owner" for="doc-ubo" :error="$errors->first('docUbo')" :required="$memberId === null"><input id="doc-ubo" type="file" wire:model="docUbo" class="w-full text-sm" /></x-ui.form-field>
                                @endif
                            </div>
                        </div>

                        <div class="md:col-span-2 rounded-md border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
                            <p class="font-medium text-ink">Pernyataan & Kepatuhan</p>
                            <p class="mt-1 text-xs text-slate-600">Data diisi benar, dapat digunakan untuk proses KYC/APU-PPT sesuai POJK BPRS, dan diproses sesuai kebijakan perlindungan data pribadi (PDP). Penambahan/perubahan data membutuhkan persetujuan (maker-checker).</p>
                            <label class="mt-2 flex items-center gap-2 text-sm">
                                <input type="checkbox" wire:model="declarationAccepted"> Saya menyatakan data benar dan menyetujui pemrosesan data.
                            </label>
                            @error('declarationAccepted') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif

                <div class="flex justify-between gap-2 border-t border-slate-200 pt-4">
                    <div>
                        @if ($step > 1)
                            <button type="button" wire:click="previousStep" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</button>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <button type="button" wire:click="close" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                        @if ($step < 4)
                            <button type="button" wire:click="nextStep" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover">Lanjut</button>
                        @else
                            <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover disabled:opacity-50">
                                <span wire:loading.remove wire:target="save">Kirim untuk Persetujuan</span>
                                <span wire:loading wire:target="save">Menyimpan...</span>
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>