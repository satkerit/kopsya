# AGENTS.md — Core Koperasi Syariah Multi-Cabang (Laravel 13 + Livewire 4 + PostgreSQL 16+)

Dokumen ini adalah kontrak operasional wajib bagi seluruh AI Coding Agent yang bekerja pada repositori ini. Baca dan patuhi seluruh aturan sebelum membuat, mengubah, atau menghapus kode.

---

## 1. Identitas & Konteks Sistem
- **Domain:** Core Banking & Accounting System untuk Koperasi Syariah Multi-Cabang.
- **Standar Akuntansi:** SAK Syariah (PSAK 401–412 & PSAK 459/CKPN) & Permenkop UKM.
- **Kepatuhan Syariah:** Fatwa DSN-MUI (Wadiah, Mudharabah, Murabahah, Musyarakah/MMQ, Ijarah/IMBT, Qardh, Rahn, Ta'zir).
- **Tech Stack:**
  - PHP 8.3+ / Laravel 13 (Domain-Driven Modular Monolith)
  - Frontend: Laravel Blade + Livewire 4 + Alpine.js + Tailwind CSS
  - Database: PostgreSQL 16+ (Strict 3NF/BCNF, Partitioned Ledger, Deferred Constraint Triggers, Advisory Locks)
  - Cache & Queue: Redis (Cache Tagging untuk Parameter & RBAC), klien `predis` (ekstensi `ext-redis` tidak tersedia)
  - Testing: Pest PHP (`php artisan test`)

---

## 2. Dokumen Acuan Wajib (Source of Truth)
Sebelum mengeksekusi tugas apa pun, rujuk dokumen cetak biru di direktori `/docs`:
1. `docs/01_arsitektur_sistem_kepatuhan_dsn_mui.md` — Batasan syariah (*Sharia Rule Engine*) & struktur cabang.
2. `docs/02_chart_of_accounts_coa_skema_jurnal_psak.md` — Struktur COA 7 digit & pemetaan jurnal otomatis (*event-driven*).
3. `docs/03_desain_database_postgresql_3nf_partitioning_rbac.md` — Skema DDL PostgreSQL, partisi, dan *trigger* integritas.
4. `docs/04_spesifikasi_modul_parameter_rbac.md` — Daftar *param_key*, RBAC berbasis cabang, dan *Maker-Checker*.
5. `docs/05_implementasi_service_laravel_profit_distribution_rak_closing.md` — Pola implementasi *Service*, RAK 4 kaki jurnal, dan *Closing Pipeline*.
6. `docs/06_panduan_implementasi_task_backlog_agent_roadmap.md` — Urutan pengerjaan (`TASK-001` s.d. `TASK-703`) dan *Definition of Done*.

---

## 3. Prinsip Arsitektur & Aturan Keras (Non-Negotiable Rules)

### A. Integritas Akuntansi & Database (Zero-Tolerance)
1. **Immutability Jurnal:** Tabel `journal_headers` dan `journal_details` bersifat **append-only**. DILARANG keras membuat fitur, query, atau Eloquent method yang melakukan `UPDATE` atau `DELETE` pada jurnal yang sudah diposting. Satu-satunya pengecualian adalah `UPDATE` pada kolom penanda *reversal* di `journal_headers` (`is_reversed`, `reversed_by_journal_id`). Koreksi kesalahan wajib melalui jurnal pembalik (*Reversal Journal*) dengan persetujuan *Approver*.
2. **Tipe Data Moneter:** Seluruh nominal uang wajib menggunakan `NUMERIC(18,2)` di PostgreSQL dan `string` / `bcmath` (`bcadd`, `bcsub`, `bcmul`, `bcdiv`) pada kalkulasi sensitif di PHP. DILARANG menggunakan tipe `FLOAT` atau `DOUBLE`.
3. **Keseimbangan Jurnal:** Setiap transaksi keuangan wajib membentuk jurnal seimbang (`SUM(debit) === SUM(credit)`). Transaksi lintas cabang wajib membentuk **2 Header Jurnal (4 Kaki)** menggunakan akun perantara **RAK Aktiva (`1-80-01-00`)** dan **RAK Pasiva (`2-80-01-00`)** dengan `sub_ledger_id` berisi ID cabang lawan.
4. **Concurreny Control:** Mutasi saldo rekening (`saving_accounts`, `financing_accounts`) wajib menggunakan `->lockForUpdate()` di dalam `DB::transaction()`. Proses *Closing* (EOD/EOM/EOY) wajib menggunakan `pg_try_advisory_xact_lock()`.

### B. Kepatuhan Fatwa DSN-MUI dalam Kode
1. **No Hardcoded Business Rules:** DILARANG menanam angka persentase nisbah, tarif pajak, limit denda, masa tenggang, atau proporsi SHU di dalam kode. Seluruhnya wajib dipanggil melalui `ParameterService::get('param.key', $branchId)`.
2. **Wadiah Yad Dhamanah:** Sistem tidak boleh menjanjikan atau menghitung imbalan tetap berbasis persentase saldo. Bonus hanya diproses manual/terjadwal melalui modul *Discretionary Bonus*.
3. **Murabahah:** Harga jual (Pokok + Margin) dikunci saat akad aktif. Dilarang menambah margin akibat keterlambatan angsuran. Pelunasan dipercepat hanya boleh memberikan potongan sukarela (*Muqassah*) tanpa diperjanjikan di awal.
4. **Denda Keterlambatan (*Ta'zir*):** 100% denda keterlambatan wajib masuk ke akun **Dana Kebajikan (Kepala Akun `9`)**, terpisah dari Laporan Perhitungan Hasil Usaha (Laba Rugi Koperasi).
5. **Profit Distribution:** Perhitungan bagi hasil simpanan Mudharabah wajib berbasis pendapatan **Cash Basis** yang benar-benar telah diterima dan dihitung menggunakan **Average Daily Balance (ADB)**.

### C. Keamanan & RBAC Multi-Cabang
1. **Scope-Aware RBAC:** Setiap aksi user wajib diverifikasi terhadap kombinasi `(user_id, active_branch_id, permission_code)`.
2. **Strict Maker-Checker:** User yang membuat transaksi/perubahan parameter (`created_by`) DILARANG menyetujui transaksinya sendiri (`approved_by !== created_by`).
3. **Period Lock:** Tolak seluruh posting transaksi pada tanggal buku (`business_date`) yang berstatus `CLOSED` di tabel `accounting_periods`.

---

## 4. Struktur Direktori Standar
Gunakan arsitektur berbasis Domain di bawah `app/Domain/`:
```text
app/
├── Domain/
│   ├── Accounting/     # JournalEngineService, CoaRepository, ConsolidatedReportService
│   ├── Closing/        # ClosingPipelineService, ProfitDistributionService, CkpnProvisionService
│   ├── Financing/      # MurabahahService, MudharabahService, QardhService, CkpnProvisionService
│   ├── Member/         # CifService, MembershipService
│   ├── Parameter/      # ParameterService, ParameterApprovalService
│   ├── Saving/         # SavingTransactionService, InterBranchSavingService, WadiahService, MudharabahSavingService
│   └── Security/       # ScopeAwareRbacService, AuditLogger, SessionSecurity
├── Livewire/           # Komponen UI reaktif per modul (thin components, delegasikan logika ke Domain Services)
└── Http/Middleware/    # EnsureActiveBranchSelected, CheckBranchPermission, EnforceSessionIdleTimeout
```

> **Catatan ruang lingkup:** Dokumen `docs/03_*.md` hanya memuat DDL inti (cabang, RBAC, parameter, COA, jurnal, saldo harian) untuk **Phase 1**. Tabel modul bisnis (`members`, `saving_products`, `saving_accounts`, `saving_transactions`, `financing_*`, `parameter_change_requests`) didefinisikan pada migrasi **Phase 4 & 5** sesuai `docs/06_*.md`.