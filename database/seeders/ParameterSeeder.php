<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Parameter\Models\ParameterGroup;
use App\Domain\Parameter\Models\SystemParameter;
use Illuminate\Database\Seeder;

/**
 * Seeds the seven parameter groups and every default param_key from docs/04.
 * Monetary defaults are stored as precise 2-decimal strings so downstream
 * bcmath reads never touch a float. `current_value` is only initialised on first
 * seed; later runs must not clobber a value that has been approved in the app.
 */
class ParameterSeeder extends Seeder
{
    public function run(): void
    {
        $groups = $this->groups();

        foreach ($groups as $group) {
            ParameterGroup::query()->updateOrCreate(['code' => $group['code']], $group);
        }

        $groupIds = ParameterGroup::query()->pluck('id', 'code');

        foreach ($this->parameters() as $row) {
            $parameter = SystemParameter::query()->firstOrCreate(
                ['param_key' => $row['key']],
                [
                    'group_id' => $groupIds[$row['group']],
                    'label' => $row['label'],
                    'description' => $row['description'],
                    'data_type' => $row['type'],
                    'default_value' => $row['default'],
                    'current_value' => $row['default'],
                    'validation_rule' => null,
                    'is_branch_overridable' => false,
                    'requires_maker_checker' => true,
                ],
            );

            if (! $parameter->wasRecentlyCreated) {
                $parameter->fill([
                    'group_id' => $groupIds[$row['group']],
                    'label' => $row['label'],
                    'description' => $row['description'],
                    'data_type' => $row['type'],
                    'default_value' => $row['default'],
                ]);

                if ($parameter->isDirty()) {
                    $parameter->save();
                }
            }
        }
    }

    /**
     * @return list<array{code: string, name: string, sort_order: int}>
     */
    private function groups(): array
    {
        return [
            ['code' => 'GENERAL', 'name' => 'Pengaturan Umum', 'sort_order' => 1],
            ['code' => 'SECURITY', 'name' => 'Keamanan & Akses', 'sort_order' => 2],
            ['code' => 'SHARIA_RULE', 'name' => 'Kepatuhan Syariah', 'sort_order' => 3],
            ['code' => 'SAVING', 'name' => 'Modul Simpanan', 'sort_order' => 4],
            ['code' => 'FINANCING', 'name' => 'Modul Pembiayaan & CKPN', 'sort_order' => 5],
            ['code' => 'ACCOUNTING', 'name' => 'Akuntansi & Closing', 'sort_order' => 6],
            ['code' => 'SHU', 'name' => 'Distribusi SHU RAT', 'sort_order' => 7],
        ];
    }

    /**
     * @return list<array{group: string, key: string, label: string, type: string, default: string, description: string}>
     */
    private function parameters(): array
    {
        return [
            // A. GENERAL
            ['group' => 'GENERAL', 'key' => 'general.coop_name', 'label' => 'Nama Koperasi', 'type' => 'STRING', 'default' => 'Koperasi Syariah Utama', 'description' => 'Nama badan hukum pada kop laporan resmi & bukti transaksi.'],
            ['group' => 'GENERAL', 'key' => 'general.legal_number', 'label' => 'Nomor Badan Hukum', 'type' => 'STRING', 'default' => '-', 'description' => 'Nomor Badan Hukum Kemenkop UKM pada catatan laporan keuangan.'],
            ['group' => 'GENERAL', 'key' => 'general.head_office_branch_id', 'label' => 'ID Cabang Kantor Pusat', 'type' => 'INTEGER', 'default' => '1', 'description' => 'ID cabang Kantor Pusat sebagai konsolidator neraca.'],
            ['group' => 'GENERAL', 'key' => 'general.fiscal_year_start_month', 'label' => 'Bulan Awal Tahun Buku', 'type' => 'INTEGER', 'default' => '1', 'description' => 'Bulan awal tahun buku (1 = Januari).'],
            ['group' => 'GENERAL', 'key' => 'general.working_days', 'label' => 'Hari Kerja', 'type' => 'JSON', 'default' => '[1,2,3,4,5]', 'description' => 'Daftar hari kerja aktif untuk penjadwalan kalender EOD.'],

            // B. SECURITY
            ['group' => 'SECURITY', 'key' => 'security.password_min_length', 'label' => 'Panjang Minimal Kata Sandi', 'type' => 'INTEGER', 'default' => '10', 'description' => 'Panjang minimal kata sandi pengguna.'],
            ['group' => 'SECURITY', 'key' => 'security.password_expiry_days', 'label' => 'Masa Berlaku Kata Sandi (hari)', 'type' => 'INTEGER', 'default' => '90', 'description' => 'Masa berlaku kata sandi sebelum wajib diperbarui.'],
            ['group' => 'SECURITY', 'key' => 'security.max_login_attempts', 'label' => 'Batas Gagal Login', 'type' => 'INTEGER', 'default' => '3', 'description' => 'Batas gagal login sebelum akun terkunci otomatis.'],
            ['group' => 'SECURITY', 'key' => 'security.session_timeout_minutes', 'label' => 'Batas Idle Sesi (menit)', 'type' => 'INTEGER', 'default' => '15', 'description' => 'Batas waktu idle sesi teller/staf sebelum auto-logout.'],
            ['group' => 'SECURITY', 'key' => 'security.enforce_2fa_approver', 'label' => 'Wajib 2FA Approver', 'type' => 'BOOLEAN', 'default' => 'true', 'description' => 'Mewajibkan OTP/2FA bagi pengguna dengan peran Approver.'],
            ['group' => 'SECURITY', 'key' => 'security.maker_checker_strict', 'label' => 'Maker-Checker Ketat', 'type' => 'BOOLEAN', 'default' => 'true', 'description' => 'Melarang pembuat transaksi menyetujui transaksinya sendiri.'],
            ['group' => 'SECURITY', 'key' => 'security.ip_whitelist_enabled', 'label' => 'Aktifkan IP Whitelist', 'type' => 'BOOLEAN', 'default' => 'false', 'description' => 'Membatasi akses operasional cabang hanya dari IP jaringan kantor.'],

            // C. SHARIA_RULE
            ['group' => 'SHARIA_RULE', 'key' => 'sharia.profit_dist_method', 'label' => 'Metode Bagi Hasil', 'type' => 'STRING', 'default' => 'REVENUE_SHARING', 'description' => 'Metode bagi hasil (REVENUE_SHARING atau PROFIT_SHARING).'],
            ['group' => 'SHARIA_RULE', 'key' => 'sharia.tazir_calculation_type', 'label' => 'Metode Denda Ta\'zir', 'type' => 'STRING', 'default' => 'FIXED_PER_DAY', 'description' => 'Metode denda keterlambatan anggota mampu (FIXED_PER_DAY / NONE).'],
            ['group' => 'SHARIA_RULE', 'key' => 'sharia.tazir_max_cap', 'label' => 'Batas Maksimal Denda Ta\'zir', 'type' => 'DECIMAL', 'default' => '500000.00', 'description' => 'Batas maksimal akumulasi denda ta\'zir per kontrak pembiayaan.'],
            ['group' => 'SHARIA_RULE', 'key' => 'sharia.tazir_target_coa_id', 'label' => 'Akun Tujuan Denda Ta\'zir', 'type' => 'COA_ID', 'default' => '9-10-01-00', 'description' => 'Akun tujuan otomatis denda ta\'zir (kelompok Dana Kebajikan).'],
            ['group' => 'SHARIA_RULE', 'key' => 'sharia.allow_early_settlement_muqassah', 'label' => 'Izinkan Muqassah', 'type' => 'BOOLEAN', 'default' => 'true', 'description' => 'Mengizinkan potongan pelunasan dipercepat tanpa perjanjian awal.'],
            ['group' => 'SHARIA_RULE', 'key' => 'sharia.pph_saving_threshold', 'label' => 'Ambang Bebas PPh Simpanan', 'type' => 'DECIMAL', 'default' => '240000.00', 'description' => 'Batas bagi hasil simpanan bulanan bebas PPh Final (PP 15/2009).'],
            ['group' => 'SHARIA_RULE', 'key' => 'sharia.pph_saving_rate', 'label' => 'Tarif PPh Simpanan (%)', 'type' => 'DECIMAL', 'default' => '10.00', 'description' => 'Tarif PPh Pasal 4(2) dalam persen jika melewati ambang batas.'],

            // D. SAVING
            ['group' => 'SAVING', 'key' => 'saving.min_opening_wadiah', 'label' => 'Setoran Awal Wadiah', 'type' => 'DECIMAL', 'default' => '50000.00', 'description' => 'Setoran awal minimal pembukaan rekening Wadiah.'],
            ['group' => 'SAVING', 'key' => 'saving.min_balance_wadiah', 'label' => 'Saldo Mengendap Wadiah', 'type' => 'DECIMAL', 'default' => '25000.00', 'description' => 'Saldo mengendap minimal yang tidak dapat ditarik.'],
            ['group' => 'SAVING', 'key' => 'saving.dormant_inactive_days', 'label' => 'Hari Menuju Dormant', 'type' => 'INTEGER', 'default' => '180', 'description' => 'Jumlah hari tanpa mutasi sebelum status menjadi Dormant.'],
            ['group' => 'SAVING', 'key' => 'saving.auto_rollover_aro_enabled', 'label' => 'Aktifkan ARO Deposito', 'type' => 'BOOLEAN', 'default' => 'true', 'description' => 'Mengaktifkan perpanjangan otomatis deposito Mudharabah saat jatuh tempo.'],
            ['group' => 'SAVING', 'key' => 'saving.interbranch_max_withdrawal', 'label' => 'Limit Penarikan Lintas Cabang', 'type' => 'DECIMAL', 'default' => '10000000.00', 'description' => 'Limit maksimal penarikan tunai lintas cabang per hari tanpa otorisasi pusat.'],

            // E. FINANCING
            ['group' => 'FINANCING', 'key' => 'financing.dpd_kol_1_max', 'label' => 'Batas DPD Kol 1', 'type' => 'INTEGER', 'default' => '0', 'description' => 'Batas hari tunggakan kolektibilitas Lancar (Kol 1).'],
            ['group' => 'FINANCING', 'key' => 'financing.dpd_kol_2_max', 'label' => 'Batas DPD Kol 2', 'type' => 'INTEGER', 'default' => '90', 'description' => 'Batas hari tunggakan kolektibilitas Kurang Lancar (Kol 2).'],
            ['group' => 'FINANCING', 'key' => 'financing.dpd_kol_3_max', 'label' => 'Batas DPD Kol 3', 'type' => 'INTEGER', 'default' => '180', 'description' => 'Batas hari tunggakan kolektibilitas Diragukan (Kol 3).'],
            ['group' => 'FINANCING', 'key' => 'financing.ckpn_rate_kol_1', 'label' => 'CKPN Kol 1 (%)', 'type' => 'DECIMAL', 'default' => '1.00', 'description' => 'Persentase cadangan kerugian penurunan nilai Kol 1.'],
            ['group' => 'FINANCING', 'key' => 'financing.ckpn_rate_kol_2', 'label' => 'CKPN Kol 2 (%)', 'type' => 'DECIMAL', 'default' => '5.00', 'description' => 'Persentase cadangan kerugian penurunan nilai Kol 2.'],
            ['group' => 'FINANCING', 'key' => 'financing.ckpn_rate_kol_3', 'label' => 'CKPN Kol 3 (%)', 'type' => 'DECIMAL', 'default' => '15.00', 'description' => 'Persentase cadangan kerugian penurunan nilai Kol 3.'],
            ['group' => 'FINANCING', 'key' => 'financing.ckpn_rate_kol_4', 'label' => 'CKPN Kol 4 (%)', 'type' => 'DECIMAL', 'default' => '50.00', 'description' => 'Persentase cadangan kerugian penurunan nilai Kol 4.'],
            ['group' => 'FINANCING', 'key' => 'financing.require_collateral_above', 'label' => 'Plafond Wajib Agunan', 'type' => 'DECIMAL', 'default' => '10000000.00', 'description' => 'Nominal plafond pembiayaan yang wajib menyertakan agunan.'],

            // F. ACCOUNTING
            ['group' => 'ACCOUNTING', 'key' => 'accounting.rak_asset_coa_id', 'label' => 'Akun RAK Aktiva', 'type' => 'COA_ID', 'default' => '1-80-01-00', 'description' => 'Pemetaan otomatis akun RAK - Aktiva lintas cabang.'],
            ['group' => 'ACCOUNTING', 'key' => 'accounting.rak_liability_coa_id', 'label' => 'Akun RAK Pasiva', 'type' => 'COA_ID', 'default' => '2-80-01-00', 'description' => 'Pemetaan otomatis akun RAK - Pasiva lintas cabang.'],
            ['group' => 'ACCOUNTING', 'key' => 'accounting.shu_current_year_coa_id', 'label' => 'Akun SHU Tahun Berjalan', 'type' => 'COA_ID', 'default' => '4-30-01-00', 'description' => 'Akun penampung laba/rugi saat EOY Closing.'],
            ['group' => 'ACCOUNTING', 'key' => 'accounting.allow_backdate_days', 'label' => 'Batas Hari Backdate', 'type' => 'INTEGER', 'default' => '0', 'description' => 'Batas hari mundur yang diizinkan untuk jurnal penyesuaian pada periode terbuka.'],
            ['group' => 'ACCOUNTING', 'key' => 'accounting.eod_cutoff_time', 'label' => 'Jam Cut-off EOD', 'type' => 'STRING', 'default' => '17:00', 'description' => 'Jam batas transaksi teller harian sebelum proses EOD.'],

            // G. SHU
            ['group' => 'SHU', 'key' => 'shu.pct_reserve_fund', 'label' => 'SHU Cadangan Umum (%)', 'type' => 'DECIMAL', 'default' => '25.00', 'description' => 'Alokasi SHU untuk Cadangan Umum Koperasi.'],
            ['group' => 'SHU', 'key' => 'shu.pct_member_capital', 'label' => 'SHU Jasa Modal (%)', 'type' => 'DECIMAL', 'default' => '40.00', 'description' => 'Alokasi SHU untuk Jasa Modal (Simpanan Pokok & Wajib).'],
            ['group' => 'SHU', 'key' => 'shu.pct_member_business', 'label' => 'SHU Jasa Usaha (%)', 'type' => 'DECIMAL', 'default' => '32.50', 'description' => 'Alokasi SHU untuk Jasa Usaha (Partisipasi Transaksi Anggota).'],
            ['group' => 'SHU', 'key' => 'shu.pct_entity_zakat', 'label' => 'SHU Zakat Entitas (%)', 'type' => 'DECIMAL', 'default' => '2.50', 'description' => 'Alokasi Zakat Entitas Koperasi dari SHU.'],
            ['group' => 'SHU', 'key' => 'shu.pct_board_bonus', 'label' => 'SHU Bonus Pengurus (%)', 'type' => 'DECIMAL', 'default' => '0.00', 'description' => 'Alokasi Dana Pengurus/Pengawas/Karyawan sesuai AD/ART.'],
        ];
    }
}
