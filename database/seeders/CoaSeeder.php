<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Accounting\Models\CoaAccount;
use Illuminate\Database\Seeder;

/**
 * The standard 7-digit chart of accounts from docs/02. Header rows (``X-00-00-00``)
 * group postable detail accounts; contra accounts keep a normal balance opposite
 * to their category and must be presented as deductions.
 */
class CoaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->accounts() as $account) {
            CoaAccount::query()->updateOrCreate(['code' => $account['code']], $account);
        }
    }

    /**
     * @return list<array{code: string, name: string, category: string, normal_balance: string, is_header: bool, is_rak: bool}>
     */
    private function accounts(): array
    {
        return [
            // 1 — ASET
            $this->head('1-00-00-00', 'ASET', 'ASSET', 'DEBIT'),
            $this->detail('1-10-01-00', 'Kas Teller & Brankas Cabang', 'ASSET', 'DEBIT'),
            $this->detail('1-11-01-00', 'Giro / Tabungan pada Bank Syariah', 'ASSET', 'DEBIT'),
            $this->detail('1-20-01-00', 'Piutang Murabahah', 'ASSET', 'DEBIT'),
            $this->detail('1-20-01-99', 'Margin Murabahah Tangguhan', 'ASSET', 'CREDIT'),
            $this->detail('1-20-02-00', 'Piutang Qardh / Rahn', 'ASSET', 'DEBIT'),
            $this->detail('1-20-03-00', 'Piutang Sewa Ijarah', 'ASSET', 'DEBIT'),
            $this->detail('1-30-01-00', 'Pembiayaan Mudharabah', 'ASSET', 'DEBIT'),
            $this->detail('1-30-02-00', 'Pembiayaan Musyarakah / MMQ', 'ASSET', 'DEBIT'),
            $this->detail('1-39-01-00', 'Cadangan Kerugian Penurunan Nilai (CKPN)', 'ASSET', 'CREDIT'),
            $this->detail('1-40-01-00', 'Persediaan Aset Murabahah', 'ASSET', 'DEBIT'),
            $this->detail('1-40-02-00', 'Aset Ijarah (Objek Sewa)', 'ASSET', 'DEBIT'),
            $this->detail('1-40-02-99', 'Akumulasi Penyusutan Aset Ijarah', 'ASSET', 'CREDIT'),
            $this->detail('1-80-01-00', 'Rekening Antar Kantor (RAK) - Aktiva', 'ASSET', 'DEBIT', isRak: true),

            // 2 — LIABILITAS
            $this->head('2-00-00-00', 'LIABILITAS', 'LIABILITY', 'CREDIT'),
            $this->detail('2-10-01-00', 'Simpanan Sukarela (Wadiah Yad Dhamanah)', 'LIABILITY', 'CREDIT'),
            $this->detail('2-20-01-00', 'Bagi Hasil Belum Dibagikan (Profit Equalization)', 'LIABILITY', 'CREDIT'),
            $this->detail('2-30-01-00', 'Titipan Kas Dana Zakat & Kebajikan', 'LIABILITY', 'CREDIT'),
            $this->detail('2-30-02-00', 'Utang PPh Pasal 4 Ayat (2) Simpanan', 'LIABILITY', 'CREDIT'),
            $this->detail('2-80-01-00', 'Rekening Antar Kantor (RAK) - Pasiva', 'LIABILITY', 'CREDIT', isRak: true),

            // 3 — DANA SYIRKAH TEMPORER
            $this->head('3-00-00-00', 'DANA SYIRKAH TEMPORER (DST)', 'TEMPORARY_SYIRKAH', 'CREDIT'),
            $this->detail('3-10-01-00', 'Simpanan Mudharabah Berjangka (Deposito)', 'TEMPORARY_SYIRKAH', 'CREDIT'),
            $this->detail('3-10-02-00', 'Simpanan Berencana Mudharabah', 'TEMPORARY_SYIRKAH', 'CREDIT'),

            // 4 — EKUITAS
            $this->head('4-00-00-00', 'EKUITAS KOPERASI', 'EQUITY', 'CREDIT'),
            $this->detail('4-10-01-00', 'Simpanan Pokok Anggota', 'EQUITY', 'CREDIT'),
            $this->detail('4-10-02-00', 'Simpanan Wajib Anggota', 'EQUITY', 'CREDIT'),
            $this->detail('4-20-01-00', 'Cadangan Umum Koperasi', 'EQUITY', 'CREDIT'),
            $this->detail('4-30-01-00', 'Sisa Hasil Usaha (SHU) Tahun Berjalan', 'EQUITY', 'CREDIT'),

            // 5 — PENDAPATAN OPERASIONAL
            $this->head('5-00-00-00', 'PENDAPATAN OPERASIONAL', 'REVENUE', 'CREDIT'),
            $this->detail('5-10-01-00', 'Pendapatan Margin Murabahah', 'REVENUE', 'CREDIT'),
            $this->detail('5-10-02-00', 'Pendapatan Bagi Hasil Mudharabah', 'REVENUE', 'CREDIT'),
            $this->detail('5-10-03-00', 'Pendapatan Bagi Hasil Musyarakah / MMQ', 'REVENUE', 'CREDIT'),
            $this->detail('5-10-04-00', 'Pendapatan Sewa Ijarah (Neto)', 'REVENUE', 'CREDIT'),
            $this->detail('5-20-01-00', 'Hak Pihak Ketiga Atas Bagi Hasil DST', 'REVENUE', 'DEBIT'),
            $this->detail('5-30-01-00', 'Pendapatan Administrasi & Ujrah Rahn', 'REVENUE', 'CREDIT'),

            // 6 — BEBAN OPERASIONAL
            $this->head('6-00-00-00', 'BEBAN OPERASIONAL', 'EXPENSE', 'DEBIT'),
            $this->detail('6-10-01-00', 'Beban Bonus Simpanan Wadiah', 'EXPENSE', 'DEBIT'),
            $this->detail('6-20-01-00', 'Beban Gaji, Tunjangan & Operasional Cabang', 'EXPENSE', 'DEBIT'),
            $this->detail('6-30-01-00', 'Beban Pembentukan CKPN Pembiayaan', 'EXPENSE', 'DEBIT'),

            // 8 — DANA ZAKAT (off-balance sheet)
            $this->head('8-00-00-00', 'LAPORAN DANA ZAKAT', 'ZAKAT_FUND', 'CREDIT'),
            $this->detail('8-10-01-00', 'Penerimaan Dana Zakat (Entitas & Anggota)', 'ZAKAT_FUND', 'CREDIT'),
            $this->detail('8-20-01-00', 'Penyaluran Dana Zakat (8 Asnaf)', 'ZAKAT_FUND', 'DEBIT'),

            // 9 — DANA KEBAJIKAN (off-balance sheet)
            $this->head('9-00-00-00', 'LAPORAN DANA KEBAJIKAN', 'BENEVOLENT_FUND', 'CREDIT'),
            $this->detail('9-10-01-00', "Penerimaan Denda Keterlambatan (Ta'zir)", 'BENEVOLENT_FUND', 'CREDIT'),
            $this->detail('9-10-02-00', 'Penerimaan Pendapatan Non-Halal', 'BENEVOLENT_FUND', 'CREDIT'),
            $this->detail('9-20-01-00', 'Penyaluran Dana Kebajikan / Sosial', 'BENEVOLENT_FUND', 'DEBIT'),
        ];
    }

    /**
     * @return array{code: string, name: string, category: string, normal_balance: string, is_header: bool, is_rak: bool}
     */
    private function head(string $code, string $name, string $category, string $normalBalance): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'category' => $category,
            'normal_balance' => $normalBalance,
            'is_header' => true,
            'is_rak' => false,
        ];
    }

    /**
     * @return array{code: string, name: string, category: string, normal_balance: string, is_header: bool, is_rak: bool}
     */
    private function detail(string $code, string $name, string $category, string $normalBalance, bool $isRak = false): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'category' => $category,
            'normal_balance' => $normalBalance,
            'is_header' => false,
            'is_rak' => $isRak,
        ];
    }
}
