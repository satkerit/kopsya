# Kopsya — Core System Koperasi Syariah

**Core banking & accounting system untuk Koperasi Syariah multi-cabang**, dibangun dengan Laravel 13, Livewire 4, Tailwind CSS, dan PostgreSQL 16+.

Sistem ini mengacu pada **SAK Syariah (PSAK 401–412 & PSAK 459/CKPN)**, **Permenkop UKM**, dan **Fatwa DSN-MUI** untuk produk simpanan, pembiayaan, dan distribusi hasil usaha.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4-4E56A6)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16%2B-4169E1?logo=postgresql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-7%2B-DC382D?logo=redis&logoColor=white)
![Pest](https://img.shields.io/badge/Pest-4-944058)

> **Status:** pengembangan aktif. Fondasi proyek, skema database, integritas jurnal, RBAC multi-cabang, dan modul parameter sudah tersedia. Antarmuka aplikasi serta modul bisnis (simpanan, pembiayaan, closing, laporan) masih dalam tahap berikutnya.

---

## Daftar Isi

- [Tentang Proyek](#tentang-proyek)
- [Status Implementasi](#status-implementasi)
- [Tech Stack](#tech-stack)
- [Arsitektur](#arsitektur)
- [Aturan Inti](#aturan-inti)
- [Kebutuhan Sistem](#kebutuhan-sistem)
- [Instalasi](#instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Data Awal (Seeder)](#data-awal-seeder)
- [Testing & Kualitas Kode](#testing--kualitas-kode)
- [Struktur Database](#struktur-database)
- [Dokumentasi](#dokumentasi)
- [Kontribusi](#kontribusi)

---

## Tentang Proyek

Kopsya dirancang sebagai **Domain-Driven Modular Monolith** untuk menjaga konsistensi transaksi keuangan tanpa mengorbankan kecepatan pengembangan. Setiap cabang memiliki pembukuan mandiri (*self-balancing ledger*), sementara Kantor Pusat dapat melakukan konsolidasi lintas cabang.

### Kapabilitas yang dirancang

- **Akuntansi syariah multi-cabang** — COA 7 digit, jurnal berpasangan, dan eliminasi RAK saat konsolidasi.
- **Transaksi lintas cabang (RAK)** — satu transaksi membentuk 2 header jurnal / 4 kaki jurnal seimbang melalui akun `1-80-01-00` dan `2-80-01-00`.
- **Kepatuhan DSN-MUI** — aturan akad wadiah, mudharabah, murabahah, musyarakah/MMQ, ijarah/IMBT, qardh, rahn, dan ta'zir.
- **Parameter terpusat** — seluruh angka bisnis dibaca dari `ParameterService`, bukan ditanam di kode.
- **Maker-Checker** — perubahan parameter dan transaksi kritikal harus disetujui pengguna lain.
- **Closing otomatis** — EOD/EOM/EOY dengan period lock dan PostgreSQL advisory lock.
- **Bagi hasil & SHU** — perhitungan berbasis pendapatan riil (*cash basis*) dan *Average Daily Balance* (ADB).
- **Pelaporan PSAK 401** — 8 laporan keuangan utama per cabang dan konsolidasi.

---

## Status Implementasi

| Fase | Cakupan | Status |
| :--- | :--- | :--- |
| Phase 0 | Setup proyek, environment, helper `Money`, Pint, PHPStan, Pest | Tersedia |
| Phase 1 | Skema PostgreSQL 3NF, partisi jurnal, trigger integritas, master seeder | Tersedia |
| Phase 2 | Scope-aware RBAC, parameter service, maker-checker, audit log | Backend tersedia; UI dalam pengerjaan |
| Phase 3 | Journal engine, reversal, RAK 4 kaki, UI buku besar | Sebagian (repository jurnal tersedia) |
| Phase 4 | Keanggotaan, simpanan wadiah & mudharabah, teller | Belum dimulai |
| Phase 5 | Pembiayaan syariah, angsuran, muqassah, ta'zir | Belum dimulai |
| Phase 6 | Closing EOD/EOM/EOY, bagi hasil, CKPN, SHU, laporan | Belum dimulai |
| Phase 7 | Compliance test, concurrency test, load testing | Belum dimulai |

### Yang sudah tersedia di repositori

- Migrasi PostgreSQL untuk cabang, periode akuntansi, RBAC, parameter, COA, saldo cabang, jurnal terpartisi, dan saldo harian simpanan.
- Trigger database untuk menjamin jurnal seimbang saat `COMMIT`, melarang perubahan/penghapusan baris jurnal, dan membatasi update header hanya pada kolom reversal.
- Fungsi `fn_ensure_yearly_partitions()` untuk membuat partisi tahunan jurnal dan saldo harian simpanan.
- `JournalRepository` sebagai satu-satunya gerbang baca/tulis tabel jurnal berbasis query builder.
- `ParameterService` dengan resolusi *branch override* → nilai sistem → default, serta cache Redis bertag.
- `ParameterApprovalService` dengan alur maker-checker, validasi total SHU `100.00`, row lock, dan audit log.
- `ScopeAwareRbacService` beserta middleware `branch.selected`, `branch.permission`, dan `session.idle`.
- Helper `Money` berbasis `bcmath` dengan pembulatan `HALF_UP` skala 2.
- Seeder: 46 akun COA, 7 grup / 42 parameter, 6 role, dan 2 cabang awal.
- Komponen Livewire untuk parameter dan pemilih cabang (sebagian view masih dalam pengerjaan).
- Suite Pest untuk skema, immutability jurnal, parameter, RBAC, seeder, dan presisi moneter.

---

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| Backend | PHP 8.3+, Laravel 13 |
| Frontend | Blade, Livewire 4, Alpine.js, Tailwind CSS 4, Vite 8 |
| Database | PostgreSQL 16+ (partitioning, deferred constraint trigger, advisory lock) |
| Cache / Queue / Session | Redis 7+ melalui `predis` (tidak memerlukan `ext-redis`) |
| Testing | Pest 4 / PHPUnit 12 |
| Code quality | Laravel Pint, Larastan/PHPStan level 6 |

---

## Arsitektur

Aplikasi menggunakan **Domain-Driven Modular Monolith**: logika bisnis berada di `app/Domain`, sedangkan komponen Livewire dan controller tetap tipis dan mendelegasikan pekerjaan ke domain service.

```text
app/
├── Domain/
│   ├── Accounting/      # COA, repository jurnal, journal engine (menyusul)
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

Prinsip aliran data:

```text
Livewire / Controller → Domain Service → Repository / Eloquent → PostgreSQL
```

- Tidak ada query database di Blade.
- Tidak ada aturan bisnis di komponen Livewire.
- Dependensi disuntikkan melalui container, bukan `app()` / `resolve()` di kode aplikasi.

---

## Aturan Inti

Aturan berikut bersifat **non-negotiable** dan wajib dipatuhi saat mengembangkan sistem:

1. **Jurnal append-only** — `journal_headers` dan `journal_details` tidak boleh di-`UPDATE`/`DELETE`. Koreksi hanya melalui jurnal pembalik (*reversal*) yang disetujui approver.
2. **Moneter presisi** — gunakan `NUMERIC(18,2)` di PostgreSQL dan `string`/`bcmath` di PHP. Dilarang `float`, `double`, atau `round()` untuk nominal.
3. **Jurnal seimbang** — setiap jurnal wajib `SUM(debit) = SUM(credit)`. Transaksi lintas cabang membentuk 2 header / 4 kaki melalui RAK.
4. **Concurrency** — mutasi saldo wajib `lockForUpdate()` di dalam `DB::transaction()`; closing memakai `pg_try_advisory_xact_lock()`.
5. **Tanpa hardcode** — persentase nisbah, pajak, denda, limit, dan proporsi SHU dibaca dari `ParameterService::get('param.key', $branchId)`.
6. **Maker ≠ Checker** — `approved_by` tidak boleh sama dengan `created_by`; posting ditolak pada `business_date` yang berstatus `CLOSED`.

---

## Kebutuhan Sistem

- **PHP 8.3+** dengan ekstensi `bcmath`, `intl`, `mbstring`, `pdo_pgsql`, dan `zip`
- **Composer 2**
- **PostgreSQL 16+**
- **Redis 7+** (untuk cache, session, dan queue)
- **Node.js 20+** dan npm

> Klien Redis menggunakan `predis`, sehingga ekstensi `ext-redis` tidak diperlukan.

---

## Instalasi

### 1. Clone dan instal dependensi

```bash
git clone <url-repositori> kopsya
cd kopsya

composer install
npm install
```

### 2. Siapkan environment

```bash
# Windows
copy .env.example .env

# Linux / macOS
cp .env.example .env

php artisan key:generate
```

Konfigurasi default `.env.example` sudah menggunakan PostgreSQL dan Redis:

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

Pastikan service **PostgreSQL** dan **Redis** sudah berjalan, lalu buat database:

```sql
CREATE DATABASE kopsya;
CREATE DATABASE kopsya_test;
```

### 3. Migrasi dan seed data awal

```bash
php artisan migrate --seed
```

Untuk membangun ulang database dari nol:

```bash
php artisan migrate:fresh --seed
```

### 4. Build aset frontend

```bash
npm run build
```

---

## Menjalankan Aplikasi

Mode pengembangan (server, queue listener, dan Vite sekaligus):

```bash
composer dev
```

Atau jalankan secara terpisah:

```bash
php artisan serve
npm run dev
```

Aplikasi dapat diakses di `http://localhost:8000`.

> Halaman awal dan antarmuka autentikasi masih berupa placeholder. Modul parameter dapat diuji melalui komponen Livewire setelah route dan view terkait selesai diimplementasikan.

---

## Data Awal (Seeder)

`php artisan migrate --seed` akan mengisi data master berikut:

| Data | Jumlah / Keterangan |
| :--- | :--- |
| Cabang | `000` Kantor Pusat, `001` Kantor Cabang Utama |
| Chart of Accounts | 46 akun 7 digit (termasuk akun RAK dan akun kontra) |
| Grup parameter | 7 grup: General, Security, Sharia Rule, Saving, Financing, Accounting, SHU |
| Parameter sistem | 42 `param_key` |
| Role | `SUPER_ADMIN`, `BRANCH_MANAGER`, `TELLER`, `FINANCING_OFFICER`, `ACCOUNTING_STAFF`, `DPS_AUDITOR` |

Seeder bersifat idempoten dan tidak menimpa nilai parameter yang sudah disetujui melalui aplikasi.

> Belum ada user default yang di-seed karena modul autentikasi masih dalam pengembangan.

---

## Testing & Kualitas Kode

Test suite menggunakan **Pest PHP** dan berjalan terhadap database PostgreSQL nyata karena membutuhkan partisi tabel dan trigger database.

```bash
# Seluruh test
php artisan test

# Test tertentu
php artisan test --filter=MoneyTest
php artisan test tests/Feature/Accounting/JournalImmutabilityTest.php

# Format kode (Laravel Pint)
./vendor/bin/pint

# Cek format tanpa mengubah file
./vendor/bin/pint --test

# Analisis statis (Larastan level 6)
./vendor/bin/phpstan analyse

# Audit dependensi
composer audit
```

> `phpunit.xml` menggunakan database `kopsya_test` pada `127.0.0.1:5432` dengan user `postgres` dan password kosong. Sesuaikan konfigurasi tersebut bila environment lokal Anda berbeda.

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
| `journal_headers`, `journal_details` | Jurnal terpartisi per tahun; append-only dan dijaga trigger |
| `saving_daily_balances` | Snapshot saldo harian simpanan untuk perhitungan ADB |

Catatan penting:

- `journal_headers` dan `journal_details` menggunakan PK komposit `(id, transaction_date)` karena terpartisi. Mutasi wajib melalui query builder di dalam repository, bukan Eloquent.
- Partisi tahun `2026` dan `2027` dibuat saat migrasi. Tahun berikutnya dapat dibuat dengan `SELECT fn_ensure_yearly_partitions(2028);`.
- Trigger `trg_check_journal_balance`, `trg_immutable_journal_details`, dan `trg_restrict_journal_header_update` adalah lapisan pertahanan terakhir integritas akuntansi.

---

## Dokumentasi

- **`AGENTS.md`** — kontrak operasional wajib bagi developer dan AI coding agent: aturan akuntansi, kepatuhan syariah, RBAC, dan konvensi kode.
- **`CLAUDE.md`** — ringkasan panduan kerja untuk coding agent.
- **`docs/`** — blueprint internal (arsitektur, COA & skema jurnal, desain database, parameter/RBAC, implementasi service, dan roadmap task). Folder ini tersedia pada working copy lokal dan **sengaja di-ignore dari Git**.

---

## Kontribusi

Sebelum mengirim perubahan:

1. Baca dan patuhi `AGENTS.md`.
2. Gunakan `declare(strict_types=1)` dan format dengan `./vendor/bin/pint`.
3. Tempatkan logika bisnis di `app/Domain`, bukan di Livewire atau Blade.
4. Gunakan helper `Money` untuk seluruh aritmetika moneter.
5. Tambahkan test Pest untuk setiap perubahan perilaku.
6. Jangan pernah mengubah atau menghapus baris jurnal yang sudah diposting.
7. Pastikan `php artisan test`, `./vendor/bin/pint --test`, dan `./vendor/bin/phpstan analyse` lulus sebelum menutup pekerjaan.
