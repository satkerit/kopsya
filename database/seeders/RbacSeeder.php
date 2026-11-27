<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use Illuminate\Database\Seeder;

/**
 * The six baseline roles from docs/04 §2 plus the granular permission catalogue.
 * Role approval limits are left at 0.00 — they are a per-branch authorization
 * concern configured by administrators, not a business constant invented here.
 */
class RbacSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->permissions() as $permission) {
            Permission::query()->updateOrCreate(['code' => $permission['code']], $permission);
        }

        foreach ($this->roles() as $code => $definition) {
            $role = Role::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $definition['name'],
                    'max_approval_limit' => '0.00',
                    'is_system_locked' => $definition['locked'],
                ],
            );

            $role->permissions()->sync(
                Permission::query()->whereIn('code', $definition['permissions'])->pluck('id'),
            );
        }
    }

    /**
     * @return list<array{module: string, code: string, name: string, is_critical: bool}>
     */
    private function permissions(): array
    {
        return [
            ['module' => 'SECURITY', 'code' => 'security.user.manage', 'name' => 'Kelola Pengguna', 'is_critical' => true],
            ['module' => 'SECURITY', 'code' => 'security.role.manage', 'name' => 'Kelola Peran & Izin', 'is_critical' => true],
            ['module' => 'SECURITY', 'code' => 'security.branch.manage', 'name' => 'Kelola Struktur Cabang', 'is_critical' => true],

            ['module' => 'PARAMETER', 'code' => 'parameter.view', 'name' => 'Lihat Parameter Sistem', 'is_critical' => false],
            ['module' => 'PARAMETER', 'code' => 'parameter.request', 'name' => 'Ajukan Perubahan Parameter', 'is_critical' => false],
            ['module' => 'PARAMETER', 'code' => 'parameter.approve', 'name' => 'Setujui Perubahan Parameter', 'is_critical' => true],

            ['module' => 'MEMBER', 'code' => 'member.cif.create', 'name' => 'Input CIF Anggota', 'is_critical' => false],
            ['module' => 'MEMBER', 'code' => 'member.cif.update', 'name' => 'Perbarui CIF Anggota', 'is_critical' => false],

            ['module' => 'SAVING', 'code' => 'saving.account.open', 'name' => 'Buka Rekening Simpanan', 'is_critical' => false],
            ['module' => 'SAVING', 'code' => 'saving.deposit.create', 'name' => 'Setoran Simpanan', 'is_critical' => false],
            ['module' => 'SAVING', 'code' => 'saving.withdrawal.create', 'name' => 'Penarikan Simpanan', 'is_critical' => false],
            ['module' => 'SAVING', 'code' => 'saving.interbranch.withdrawal', 'name' => 'Penarikan Lintas Cabang', 'is_critical' => false],

            ['module' => 'FINANCING', 'code' => 'financing.application.create', 'name' => 'Ajukan Pembiayaan', 'is_critical' => false],
            ['module' => 'FINANCING', 'code' => 'financing.application.approve', 'name' => 'Setujui Pengajuan Pembiayaan', 'is_critical' => true],
            ['module' => 'FINANCING', 'code' => 'financing.murabahah.approve', 'name' => 'Setujui Akad Murabahah', 'is_critical' => true],
            ['module' => 'FINANCING', 'code' => 'financing.disbursement.create', 'name' => 'Cairkan Pembiayaan', 'is_critical' => false],
            ['module' => 'FINANCING', 'code' => 'financing.installment.create', 'name' => 'Terima Angsuran', 'is_critical' => false],
            ['module' => 'FINANCING', 'code' => 'financing.collateral.manage', 'name' => 'Kelola Agunan', 'is_critical' => false],

            ['module' => 'ACCOUNTING', 'code' => 'accounting.journal.create', 'name' => 'Input Jurnal Memorial', 'is_critical' => false],
            ['module' => 'ACCOUNTING', 'code' => 'accounting.journal.reverse.approve', 'name' => 'Setujui Jurnal Pembalik', 'is_critical' => true],
            ['module' => 'ACCOUNTING', 'code' => 'accounting.report.view', 'name' => 'Lihat Laporan Keuangan', 'is_critical' => false],

            ['module' => 'CLOSING', 'code' => 'closing.eod.execute', 'name' => 'Jalankan EOD Cabang', 'is_critical' => false],
            ['module' => 'CLOSING', 'code' => 'closing.eom.execute', 'name' => 'Jalankan EOM Cabang', 'is_critical' => false],
            ['module' => 'CLOSING', 'code' => 'closing.eoy.execute', 'name' => 'Jalankan EOY / Tutup Buku', 'is_critical' => true],

            ['module' => 'AUDIT', 'code' => 'audit.log.view', 'name' => 'Lihat Log Audit', 'is_critical' => false],
        ];
    }

    /**
     * @return array<string, array{name: string, locked: bool, permissions: list<string>}>
     */
    private function roles(): array
    {
        return [
            'SUPER_ADMIN' => [
                'name' => 'Super Administrator',
                'locked' => true,
                'permissions' => [
                    'security.user.manage',
                    'security.role.manage',
                    'security.branch.manage',
                    'parameter.view',
                    'parameter.request',
                    'audit.log.view',
                ],
            ],
            'BRANCH_MANAGER' => [
                'name' => 'Kepala Cabang',
                'locked' => false,
                'permissions' => [
                    'parameter.view',
                    'financing.application.approve',
                    'financing.murabahah.approve',
                    'accounting.journal.reverse.approve',
                    'accounting.report.view',
                    'closing.eod.execute',
                    'closing.eom.execute',
                ],
            ],
            'TELLER' => [
                'name' => 'Teller',
                'locked' => false,
                'permissions' => [
                    'saving.account.open',
                    'saving.deposit.create',
                    'saving.withdrawal.create',
                    'saving.interbranch.withdrawal',
                    'financing.installment.create',
                ],
            ],
            'FINANCING_OFFICER' => [
                'name' => 'Petugas Pembiayaan',
                'locked' => false,
                'permissions' => [
                    'member.cif.create',
                    'member.cif.update',
                    'financing.application.create',
                    'financing.collateral.manage',
                ],
            ],
            'ACCOUNTING_STAFF' => [
                'name' => 'Staf Akuntansi',
                'locked' => false,
                'permissions' => [
                    'accounting.journal.create',
                    'accounting.report.view',
                ],
            ],
            'DPS_AUDITOR' => [
                'name' => 'Pengawas Syariah (DPS)',
                'locked' => false,
                'permissions' => [
                    'audit.log.view',
                    'parameter.view',
                    'accounting.report.view',
                ],
            ],
        ];
    }
}
