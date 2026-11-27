# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview
This is a **Multi-Branch Sharia Cooperative Core System (Sistem Core Koperasi Syariah)** built with **Laravel 13**, **Livewire 4**, **Tailwind CSS**, and **PostgreSQL 16+**. It implements Indonesian Islamic Financial Accounting Standards (**PSAK 401–412 & PSAK 459/CKPN**) and **DSN-MUI Fatwas**.

Always read `AGENTS.md` and the `/docs/01_*.md` through `/docs/06_*.md` blueprints before implementing features.

## Common Commands

```bash
# Run full test suite (Pest)
php artisan test

# Run specific domain or task test
php artisan test --filter=InterBranchRakTest
php artisan test tests/Feature/Closing/EodEomPipelineTest.php

# Database migrations & seeders (PostgreSQL)
php artisan migrate
php artisan migrate:fresh --seed

# Clear application & parameter/RBAC Redis caches
php artisan optimize:clear
php artisan cache:clear

# Code formatting (Laravel Pint)
./vendor/bin/pint
```

## Non-Negotiable Rules (ringkasan `AGENTS.md` §3)
1. **Immutability jurnal:** `journal_headers` / `journal_details` bersifat *append-only*. Koreksi hanya via *reversal journal*.
2. **Moneter:** `NUMERIC(18,2)` di PostgreSQL; `string` / `bcmath` (`bcadd`, `bcsub`, `bcmul`, `bcdiv`) di PHP. **Dilarang `float`/`double`.**
3. **Keseimbangan:** setiap jurnal wajib `SUM(debit) == SUM(credit)`; lintas cabang = 2 header / 4 kaki via RAK `1-80-01-00` & `2-80-01-00`.
4. **Concurrency:** mutasi saldo wajib `lockForUpdate()` di dalam `DB::transaction()`; Closing memakai `pg_try_advisory_xact_lock()`.
5. **Parameter:** nol hardcode aturan bisnis; semua via `ParameterService::get('param.key', $branchId)`.
6. **Maker ≠ Checker:** `approved_by !== created_by`. Tolak posting pada `business_date` berstatus `CLOSED`.
