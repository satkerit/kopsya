<div align="center">

# Kopsya

**Core Banking & Accounting System untuk Koperasi Syariah Multi-Cabang**

Satu pembukuan per cabang, konsolidasi di kantor pusat, dan kepatuhan syariah yang ditegakkan di level database.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4-4E56A6?logo=livewire&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16%2B-4169E1?logo=postgresql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-7%2B-DC382D?logo=redis&logoColor=white)
![Pest](https://img.shields.io/badge/Pest-4-944058?logo=pest&logoColor=white)
![Pint](https://img.shields.io/badge/Pint-PSR--12-4B5563)
![PHPStan](https://img.shields.io/badge/PHPStan-level%206-2F6F9F)

[Ringkasan](#ringkasan) · [Status](#papan-status) · [Arsitektur](#arsitektur) · [Instalasi](#instalasi-cepat) · [Aturan Inti](#aturan-inti-non-negotiable) · [Dokumentasi](#dokumentasi)

</div>

---

## Ringkasan

Kopsya adalah **Domain-Driven Modular Monolith** untuk koperasi syariah dengan banyak cabang. Setiap cabang memegang buku besar mandiri (*self-balancing ledger*), sementara kantor pusat melakukan konsolidasi dengan eliminasi akun antar-cabang (RAK).

Acuan kepatuhan: **SAK Syariah (PSAK 401–412 & PSAK 459/CKPN)**, **Permenkop UKM**, dan **Fatwa DSN-MUI**.

<table>
<tr>
<td width="33%" valign="top">

**Akuntansi syariah**
COA 7 digit, jurnal berpasangan, partisi tahunan, dan trigger keseimbangan di PostgreSQL.

</td>
<td width="33%" valign="top">

**Lintas cabang (RAK)**
Satu transaksi membentuk 2 header / 4 kaki jurnal melalui `1-80-01-00` dan `2-80-01-00`.

</td>
<td width="33%" valign="top">

**Kepatuhan DSN-MUI**
Wadiah, mudharabah, murabahah, musyarakah/MMQ, ijarah/IMBT, qardh, rahn, ta'zir.

</td>
</tr>
<tr>
<td width="33%" valign="top">

**Parameter terpusat**
Nol hardcode: nisbah, pajak, denda, dan proporsi SHU dibaca dari `ParameterService`.

</td>
<td width="33%" valign="top">

**Maker-Checker**
Perubahan parameter dan transaksi kritikal wajib disetujui pengguna lain.

</td>
<td width="33%" valign="top">

**Closing & bagi hasil**
EOD/EOM/EOY dengan period lock, ADB, dan *cash basis revenue*.

</td>
</tr>
</table>

---

## Papan Status

```text
Phase 0  Fondasi & tooling           ▰▰▰▰▰▰▰▰▰▰  tersedia
Phase 1  Skema PostgreSQL & trigger  ▰▰▰▰▰▰▰▰▰▰  tersedia
Phase 2  RBAC, parameter, audit log  ▰▰▰▰▰▰▰▰▰▰  tersedia
Phase 3  Journal engine & buku besar ▰▰▰▰▰▰▰▰▰▰  tersedia
Phase 4  Keanggotaan & simpanan      ▰▰▰▰▰▰▰▰▰▰  tersedia
Phase 5  Pembiayaan syariah          ▰▰▰▰▰▰▰▰▰▰  tersedia
Phase 6  Closing, bagi hasil, SHU    ▰▰▰▰▰▰▰▰▰▰  tersedia
Phase 7  Compliance & load testing   ▰▰▰▰▰▰▰▱▱▱  suite hijau, benchmark pending
```

<details>
<summary><b>Yang sudah benar-benar ada di repositori</b> (klik untuk membuka)</summary>

<br>

| Lapisan | Artefak |
| :--- | :--- |
| Skema | Migrasi cabang, periode akuntansi, RBAC, parameter, COA, saldo cabang, jurnal terpartisi, saldo harian simpanan |
| Integritas | Trigger `trg_check_journal_balance`, `trg_immutable_journal_details`, `trg_restrict_journal_header_update` |
| Partisi | Fungsi `fn_ensure_yearly_partitions()`, partisi 2026 & 2027 dibuat saat migrasi |
| Jurnal | `JournalRepository` sebagai satu-satunya gerbang baca/tulis tabel jurnal |
| Parameter | `ParameterService` (override cabang → nilai sistem → default, cache Redis bertag) |
| Maker-Checker | `ParameterApprovalService` (validasi total SHU `100.00`, row lock, audit log) |
| Keamanan | `ScopeAwareRbacService` + middleware `branch.selected`, `branch.permission`, `session.idle` |
| Moneter | Helper `Money` berbasis `bcmath`, pembulatan `HALF_UP` skala 2 |
| Simpanan | `SavingTransactionService` (row lock, idempotency) + `InterBranchSavingService` (RAK 4 kaki) |
| Pembiayaan | `ShariaRuleEngine` per akad, angsuran/*muqassah*/*ta'zir*, policy maker-checker + limit |
| Closing | `ClosingPipelineService`, `ProfitDistributionService`, `CkpnProvisionService`, `ShuDistributionService` |
| Laporan | 8 generator PSAK 401 (neraca per cabang & konsolidasi, laba rugi, arus kas, dana zakat/kebajikan) |
| Data awal | 46 akun COA, 7 grup / 42 parameter, 6 role, 2 cabang |
| UI | Livewire: parameter, teller, jurnal/reversal, pembiayaan, laporan, dashboard |
| Test | Suite Pest: skema, immutability, parameter, RBAC, simpanan, pembiayaan, closing, laporan, concurrency |

</details>

---

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| Backend | PHP 8.3+, Laravel 13, `declare(strict_types=1)` di seluruh file |
| Frontend | Blade, Livewire 4, Alpine.js, Tailwind CSS 4, Vite 8 |
| Database | PostgreSQL 16+ — partitioning, deferred constraint trigger, advisory lock |
| Cache / Queue / Session | Redis 7+ via `predis` (tanpa `ext-redis`) |
| Testing | Pest 4 / PHPUnit 12 |
| Kualitas kode | Laravel Pint, Larastan/PHPStan level 6 |

---

## Arsitektur

```mermaid
flowchart LR
    UI["Livewire 4 / Blade<br/>thin components"] --> SVC["Domain Service<br/>app/Domain/*"]
    SVC --> REPO["Repository / Eloquent"]
    REPO --> DB[("PostgreSQL 16<br/>jurnal terpartisi")]
    SVC --> CACHE[("Redis<br/>parameter & RBAC")]
    DB -.trigger.-> DB
```

Aliran data tidak pernah melompati lapisan:

```text
Livewire / Controller  →  Domain Service  →  Repository / Eloquent  →  PostgreSQL
```

- Tidak ada query database di Blade.
- Tidak ada aturan bisnis di komponen Livewire.
- Dependensi disuntikkan melalui container.

```text
app/
├── Domain/
│   ├── Accounting/      # COA, JournalRepository, DTO jurnal, journal engine (menyusul)
│   ├── Closing/         # Periode akuntansi & status closing
│   ├── Financing/       # Akad pembiayaan syariah (rencana)
│   ├── Member/          # CIF & keanggotaan (rencana)
│   ├── Parameter/       # ParameterService, maker-checker, audit log
│   ├── Saving/          # Simpanan wadiah & mudharabah (rencana)
│   └── Security/        # Scope-aware RBAC, cabang, role, permission
├── Http/Middleware/     # branch.selected, branch.permission, session.idle
├── Livewire/            # Komponen UI reaktif per modul
├── Policies/            # Otorisasi per modul
├── Providers/           # AppServiceProvider, DomainServiceProvider
└── Support/             # Money (bcmath)
```

---

## Aturan Inti (non-negotiable)

> Aturan berikut tidak boleh dilanggar oleh fitur apa pun, termasuk yang dibuat oleh AI coding agent.

1. **Jurnal append-only** — `journal_headers` dan `journal_details` dilarang di-`UPDATE`/`DELETE`. Koreksi hanya lewat jurnal pembalik yang disetujui approver.
2. **Moneter presisi** — `NUMERIC(18,2)` di PostgreSQL, `string`/`bcmath` di PHP. Dilarang `float`, `double`, atau `round()` untuk nominal.
3. **Jurnal seimbang** — setiap jurnal wajib `SUM(debit) = SUM(credit)`; lintas cabang membentuk 2 header / 4 kaki melalui RAK.
4. **Concurrency** — mutasi saldo wajib `lockForUpdate()` di dalam `DB::transaction()`; closing memakai `pg_try_advisory_xact_lock()`.
5. **Tanpa hardcode** — nisbah, pajak, denda, limit, dan proporsi SHU dibaca dari `ParameterService::get('param.key', $branchId)`.
6. **Maker ≠ Checker** — `approved_by !== created_by`; posting ditolak pada `business_date` berstatus `CLOSED`.

---

## Instalasi Cepat

**Prasyarat:** PHP 8.3+ (`bcmath`, `intl`, `mbstring`, `pdo_pgsql`, `zip`), Composer 2, PostgreSQL 16+, Redis 7+, Node.js 20+.

```bash
git clone https://github.com/satkerit/kopsya.git
cd kopsya

composer install
npm install

copy .env.example .env        # Windows
# cp .env.example .env        # Linux / macOS
php artisan key:generate
```

Buat database lalu isi skema dan data awal:

```sql
CREATE DATABASE kopsya;
CREATE DATABASE kopsya_test;
```

```bash
php artisan migrate --seed
npm run build
```

<details>
<summary><b>Konfigurasi <code>.env</code> default</b></summary>

<br>

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kopsya
DB_USERNAME=postgres
DB_PASSWORD=

CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

</details>

<details>
<summary><b>Jalankan mode pengembangan</b></summary>

<br>

```bash
composer dev      # server + queue listener + Vite sekaligus
```

Atau terpisah:

```bash
php artisan serve
npm run dev
```

Aplikasi tersedia di `http://localhost:8000`.

> Halaman awal dan autentikasi masih placeholder; modul parameter diuji lewat komponen Livewire.

</details>

---

## Data Awal (Seeder)

`php artisan migrate --seed` mengisi:

| Data | Jumlah / Keterangan |
| :--- | :--- |
| Cabang | `000` Kantor Pusat, `001` Kantor Cabang Utama |
| Chart of Accounts | 46 akun 7 digit, termasuk akun RAK dan akun kontra |
| Grup parameter | 7 grup: General, Security, Sharia Rule, Saving, Financing, Accounting, SHU |
| Parameter sistem | 42 `param_key` |
| Role | `SUPER_ADMIN`, `BRANCH_MANAGER`, `TELLER`, `FINANCING_OFFICER`, `ACCOUNTING_STAFF`, `DPS_AUDITOR` |

Seeder idempoten dan tidak menimpa nilai parameter yang sudah disetujui lewat aplikasi. Belum ada user default karena modul autentikasi masih dikembangkan.

---

## Testing & Kualitas Kode

Test berjalan terhadap **PostgreSQL nyata** karena membutuhkan partisi tabel dan trigger database.

```bash
php artisan test                                              # seluruh suite
php artisan test --filter=MoneyTest                           # test tertentu
php artisan test tests/Feature/Accounting/JournalImmutabilityTest.php

./vendor/bin/pint            # rapikan format
./vendor/bin/pint --test     # cek format tanpa mengubah file
./vendor/bin/phpstan analyse # Larastan level 6
composer audit               # audit dependensi
```

<details>
<summary><b>Konfigurasi database test</b></summary>

<br>

`phpunit.xml` memakai `kopsya_test` di `127.0.0.1:5432`, user `postgres`, password kosong. Sesuaikan bila environment lokal berbeda.

</details>

---

## Struktur Database

| Tabel | Fungsi |
| :--- | :--- |
| `branches` | Hierarki cabang: `HEAD_OFFICE`, `BRANCH`, `SUB_BRANCH` |
| `accounting_periods` | Status periode buku per cabang per tanggal (`OPEN`, `CLOSING_IN_PROGRESS`, `CLOSED`) |
| `permissions`, `roles`, `role_permissions`, `user_branch_roles` | RBAC berbasis cabang dengan masa berlaku penugasan |
| `parameter_groups`, `system_parameters`, `branch_parameter_overrides` | Parameter global dan override per cabang |
| `parameter_change_requests`, `parameter_audit_logs` | Antrean maker-checker dan jejak audit perubahan |
| `coa_accounts`, `branch_coa_balances` | Chart of Accounts dan saldo akun per cabang per tanggal |
| `journal_headers`, `journal_details` | Jurnal terpartisi per tahun; append-only, dijaga trigger |
| `saving_daily_balances` | Snapshot saldo harian simpanan untuk perhitungan ADB |

<details>
<summary><b>Catatan teknis jurnal & partisi</b></summary>

<br>

- `journal_headers` / `journal_details` memakai PK komposit `(id, transaction_date)` karena terpartisi. Mutasi wajib lewat query builder di repository, bukan Eloquent.
- Partisi 2026 dan 2027 dibuat saat migrasi. Tahun berikutnya: `SELECT fn_ensure_yearly_partitions(2028);`.
- Trigger `trg_check_journal_balance`, `trg_immutable_journal_details`, dan `trg_restrict_journal_header_update` adalah lapisan pertahanan terakhir integritas akuntansi.

</details>

---

## Dokumentasi

| Berkas | Isi |
| :--- | :--- |
| `AGENTS.md` | Kontrak operasional wajib: aturan akuntansi, kepatuhan syariah, RBAC, konvensi kode |
| `CLAUDE.md` | Ringkasan panduan kerja untuk coding agent |
| `docs/` | Blueprint internal (arsitektur, COA & skema jurnal, desain database, parameter/RBAC, implementasi service, roadmap) — tersedia lokal, sengaja di-ignore dari Git |

---

## Kontribusi

Sebelum mengirim perubahan:

- [ ] Baca dan patuhi `AGENTS.md`
- [ ] Gunakan `declare(strict_types=1)`, rapikan dengan `./vendor/bin/pint`
- [ ] Tempatkan logika bisnis di `app/Domain`, bukan di Livewire atau Blade
- [ ] Gunakan helper `Money` untuk seluruh aritmetika moneter
- [ ] Tambahkan test Pest untuk setiap perubahan perilaku
- [ ] Jangan pernah mengubah atau menghapus baris jurnal yang sudah diposting
- [ ] Pastikan `php artisan test`, `./vendor/bin/pint --test`, dan `./vendor/bin/phpstan analyse` lulus

---

<div align="center">
<sub>Kopsya — dibangun untuk koperasi syariah yang tumbuh lintas cabang.</sub>
</div>
