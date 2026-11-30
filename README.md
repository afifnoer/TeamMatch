<p align="center">
  <img src="public/images/logo-teammatch.svg" width="240" alt="TeamMatch Logo">
</p>

<p align="center">
  <strong>Platform Pencarian &amp; Rekomendasi Tim Kompetisi Mahasiswa</strong><br>
  <em>Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi</em>
</p>

---

## Ringkasan Proyek

**TeamMatch** adalah aplikasi web full-stack berbasis **Laravel 13**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, dan **PostgreSQL** yang membantu mahasiswa menemukan rekan tim kompetisi (GEMASTIK, PKM, LIDM, Hackathon, dll.) secara terukur berdasarkan keahlian, bidang minat, jadwal diskusi, pengalaman, dan program studi—lengkap dengan sistem rekrutmen berbasis posisi, pengajuan **Dosen Pembimbing**, serta ruang **Chat Tim real-time**.

## Fitur Utama

- **Landing Page Publik Bebas PII (`SR-03`)** — Katalog lomba aktif (`OPEN`), pencarian cepat client-side, pratinjau skor kecocokan, dan alur *Smart Redirect* (`BR-27`).
- **Profil Mahasiswa & Guard Kelengkapan `>= 70%`** — Pengelolaan data diri, foto profil aman di private disk (`SR-08`), keahlian beserta tingkat kemahiran, minat, dan jadwal waktu luang anti-overlap.
- **Katalog Kompetisi Anti-Duplikat (`pg_trgm`)** — Saran otomatis live saat mengetik nama lomba, pemblokiran duplikat persis pada lomba `OPEN`, batas unggah harian mahasiswa, dan penutupan otomatis lewat scheduler.
- **Manajemen Tim & Rekrutmen Dua Jalur** — Kebutuhan posisi spesifik (Frontend, Backend, UI/UX, Riset), kuota tim aman dari *race condition* (`lockForUpdate()`), *Join Request*, *Invitation*, *Auto-Cancel*, dan *Auto-Full*.
- **Mesin Rekomendasi Dua Arah (5 Parameter)** — Perhitungan skor deterministik berbobot (`40%` Skill, `25%` Minat, `20%` Jadwal, `10%` Pengalaman, `5%` Prodi) dengan penjelasan alasan (`✓`) yang transparan.
- **Portal Dosen Pembimbing & Ruang Chat Tim** — Pengajuan bimbingan multi-tim (`BR-19`), auto-join ruang percakapan real-time (Laravel Reverb), serta **Panel Admin & Audit Log immutable** (`NFR-06`).

## Teknologi Utama

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP `^8.3`, Laravel `^13.0` |
| **Frontend** | Laravel Blade, Tailwind CSS `v4`, Alpine.js `^3.17`, Vite `v7` |
| **Database** | PostgreSQL `16+` (dengan ekstensi `pg_trgm`, `GIN`, Partial Unique Indexes, `JSONB`) |
| **Cache, Queue & Real-Time** | Driver `database` (dev lokal) / Redis `7+` & Laravel Reverb (produksi) |
| **Pengujian & Kualitas Kode** | PHPUnit `^12.5`, Laravel Pint `^1.27` |

## Dokumentasi Proyek

Seluruh spesifikasi produk, arsitektur, kontrak rute, sistem desain, dan pelacakan implementasi tersedia pada dokumen berikut:

- [PRD_TeamMatch.md](docs/PRD_TeamMatch.md) — Product Requirements Document (`v2.2`)
- [SRS_TeamMatch.md](docs/SRS_TeamMatch.md) — Software Requirements Specification & rumus rekomendasi (`v1.1`)
- [ARCHITECTURE_TeamMatch.md](docs/ARCHITECTURE_TeamMatch.md) — Arsitektur sistem, ERD 24 tabel & topologi deployment (`v1.1`)
- [ROUTES_CONTRACT_TeamMatch.md](docs/ROUTES_CONTRACT_TeamMatch.md) — Kontrak Web Routes, Form Validation & 3 Route JSON Internal (`v1.0`)
- [DESIGN_TeamMatch.md](docs/DESIGN_TeamMatch.md) — UI/UX & Design System Brand TeamMatch (`v1.0`)
- [IMPLEMENTATION_PLAN_TeamMatch.md](docs/IMPLEMENTATION_PLAN_TeamMatch.md) — Rencana Implementasi Bertahap Fase 0–11 (`v1.1`)
- [IMPLEMENTATION_AUDIT.md](IMPLEMENTATION_AUDIT.md) — Audit Teknis & 12 Keputusan Arsitektur Terkonfirmasi (`DEC-01`–`DEC-12`)
- [TASK.md](TASK.md) — Breakdown 60 Task Implementasi & Status Progres

## Panduan Setup Lokal

### Prasyarat
- PHP `>= 8.3` dengan ekstensi `pdo_pgsql`, `pgsql`, `fileinfo`, `mbstring`, `openssl`, `intl`
- Composer `>= 2.7`
- Node.js `>= 20` & NPM
- PostgreSQL `>= 16` dengan ekstensi `pg_trgm`

### Langkah Instalasi

```bash
# 1. Install dependensi PHP & JavaScript
composer install
npm install

# 2. Salin konfigurasi environment & buat APP_KEY
cp .env.example .env
php artisan key:generate
```

Perbarui kredensial PostgreSQL pada `.env` (`DB_DATABASE=teammatch`, `DB_USERNAME`, `DB_PASSWORD`), lalu buat database pengembangan dan pengujian di PostgreSQL:

```sql
CREATE DATABASE teammatch;
CREATE DATABASE teammatch_test;
```

Selanjutnya bangun aset frontend dan jalankan server lokal:

```bash
# 3. Build aset produksi (atau npm run dev saat pengembangan)
npm run build

# 4. Jalankan server lokal
php artisan serve
```

> **Catatan Fase 0:** Landing Page publik (`GET /`) sudah dapat dijalankan langsung tanpa migrasi database karena menggunakan struktur data dummy yang identik dengan skema PostgreSQL. Migrasi 24 tabel dan seeder akan dijalankan mulai **Fase 1**.

## Pengujian & Standar Kode

```bash
# Jalankan suite PHPUnit (menggunakan database PostgreSQL teammatch_test)
php artisan test

# Periksa gaya penulisan kode PHP (Laravel Pint)
vendor/bin/pint --test

# Build aset frontend Vite
npm run build
```

## Konvensi Timezone & Keamanan

- **Penyimpanan Waktu:** Seluruh timestamp disimpan dalam **UTC** (`APP_TIMEZONE=UTC`) dan ditampilkan ke pengguna dalam **WIB (`Asia/Jakarta`)** melalui `App\Support\DateTimeHelper`.
- **Privasi (`SR-03`):** Halaman publik tidak mengekspos `nim`, `email`, atau kontak pribadi mahasiswa.
- **Kualitas & Audit:** Seluruh fitur dikembangkan bertahap mengikuti `TASK-001` sampai `TASK-060` dengan pengujian otomatis per fase.

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
