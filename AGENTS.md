# Workspace Agent Guidelines

**Stack:** Laravel 13 (PHP ^8.3), Blade + Vite, SQLite/MySQL.
**Domain:** Sistem Verifikasi Pengajuan, Anggaran RKAKL, Paket Pengadaan, Penyelesaian & Cetak Dokumen.

## Token & Context Efficiency Rules

1. **Map-First:** Before listing directories or grepping the whole repo, check `CODEBASE_MAP.md` to identify the exact file and function/method name.
2. **Search-First, Read-Targeted:** Always locate exact line numbers first (`rg -n "function <name>" <path>` or `Select-String`), then read only the relevant `StartLine`–`EndLine` block (aim for ≤ 150 lines). Never read entire large files.
3. **Never Read Heavy/Generated Paths:** Do not read `vendor/`, `node_modules/`, `composer.lock`, `package-lock.json`, `storage/logs/`, or `public/build/`.
4. **Batch & Avoid Re-Reads:** Run independent searches/reads in parallel. Do not re-read files or line ranges already seen in the current session unless modified.
5. **Minimal Output:** Keep explanations concise. Do not paste full files or long code blocks when a file link + line range suffices.

## Architecture & Conventions

- **Authorization / Roles:** Centralized in `app/Support/Peran.php`. Always check/reuse its helpers instead of hardcoding role strings.
- **Business Logic:** Lives in `app/Services/` (`AlurPengajuan`, `KelolaAnggaran`, `KelolaMaster`, `KelolaPaket`, `Services/Export/*`). Keep Controllers thin.
- **Models & Views:** `app/Models/` and `resources/views/` (see `CODEBASE_MAP.md` for exact mapping).

## Verification

- Run targeted tests after edits: `php artisan test --filter=<TestName>` (full suite: `php artisan test`).
- For full token-saving workflow and map maintenance, see `docs/TOKEN_STRATEGY.md`.
