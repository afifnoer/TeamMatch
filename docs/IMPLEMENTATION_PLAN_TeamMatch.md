# Implementation Plan — TeamMatch (Laravel 13 Full-Stack Blade)

| Atribut | Detail |
| :--- | :--- |
| **Nama Sistem** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Versi Dokumen** | 1.0 (Selaras dengan seluruh dokumen di `docs/`) |
| **Acuan Dokumen** | [PRD](./PRD_TeamMatch.md) • [SRS](./SRS_TeamMatch.md) • [ARCHITECTURE](./ARCHITECTURE_TeamMatch.md) • [ROUTES_CONTRACT](./ROUTES_CONTRACT_TeamMatch.md) • [DESIGN](./DESIGN_TeamMatch.md) |
| **Pendekatan** | Bertahap kecil (*micro-steps*), dimulai dari **Landing Page (Fase 0)** lalu bertahap hingga QA Final (Fase 10) |

---

> **Strategi Data Dummy → Database Asli:** Pada **Fase 0**, `LandingController` memakai data dummy dengan struktur field yang **100% identik** dengan schema PostgreSQL (`id`, `name`, `organizer`, `competition_type`, `registration_end`, `is_verified`, `status`, `open_teams_count`). Saat **Fase 1** selesai (migrations + seeder siap), sumber data di `LandingController` cukup ditukar ke query Eloquent tanpa mengubah satu baris pun di Blade view.

---

## Ringkasan Urutan Fase

```mermaid
flowchart LR
    F0[Fase 0<br/>UI Kit & Landing Page<br/>Data Dummy] --> F1[Fase 1<br/>24 Migrations, Models,<br/>Seeders & Live Landing]
    F1 --> F2[Fase 2<br/>Auth, Email Verify,<br/>Reset & Smart Redirect]
    F2 --> F3[Fase 3<br/>Profil Mahasiswa<br/>& Guard 70%]
    F3 --> F4[Fase 4<br/>Kompetisi, Live Anti-<br/>Duplikat & Detail+Tim]
    F4 --> F5[Fase 5<br/>Tim Saya, Posisi FE/BE<br/>& Siklus Hidup Tim]
    F5 --> F6[Fase 6<br/>Rekrutmen &<br/>Notifikasi]
    F6 --> F7[Fase 7<br/>Mesin Rekomendasi<br/>5 Parameter]
    F7 --> F8[Fase 8<br/>Dosen Pembimbing<br/>& Portal Dosen]
    F8 --> F9[Fase 9<br/>Chat Reverb &<br/>Scheduler Auto-Close]
    F9 --> F10[Fase 10<br/>Panel Admin, Audit<br/>Log & QA Final]
```

---

## Fase 0 — Komponen UI Dasar & Landing Page (Tahap Awal)

**Tujuan:** Menghasilkan tampilan Landing Page publik yang bersih, profesional, responsif HP, dan sesuai palet hijau TeamMatch (`#16A34A`, `#059669`, `#14532D`, `#DCFCE7`) menggunakan data dummy terstruktur.

### Step 0.1 — Pustaka Komponen Blade Dasar & Layout Publik
- **[NEW]** `resources/views/components/button.blade.php` — varian `primary`, `outline`, `secondary`, `danger`, dukungan prop `pill`.
- **[NEW]** `resources/views/components/badge.blade.php` — badge status semantik (`success`, `warning`, `error`, `info`, `neutral`).
- **[NEW]** `resources/views/components/competition-card.blade.php` — kartu lomba publik (nama, lencana `✓ Terverifikasi`, penyelenggara, batas akhir pendaftaran, jumlah tim terbuka, tombol `Lihat Detail Lomba →`).
- **[NEW]** `resources/views/components/toast.blade.php` — notifikasi flash Alpine.js (`success`/`error`/`warning`/`info`).
- **[MODIFY]** `resources/views/layouts/guest.blade.php` — tambahkan Navbar sticky (`Beranda`, `Fitur Utama`, `Cara Kerja`, `Lomba`, `Masuk` / `Daftar` atau `Buka Dashboard` + menu mobile) dan Footer Dark Green (`#14532D`).

### Step 0.2 — Halaman Landing Page (`GET /`)
- **[NEW]** `app/Http/Controllers/LandingController.php` — menyediakan data statistik agregat & daftar lomba `OPEN` dummy terstruktur (GEMASTIK 2026, PKM-KC 2026, LIDM 2026, National AI Challenge, dll.) tanpa PII.
- **[NEW]** `resources/views/landing/index.blade.php`:
  1. **`#beranda` (Hero 2 Kolom):** Status pill dinamis, judul utama dengan highlight `#16A34A`, sub-judul maks. 2 baris, tombol pill `Mulai Sekarang →` & tautan `Lihat Lomba`, kartu pratinjau skor kecocokan (*Tim Garuda AI • 87% Match*), dan 1 baris statistik ringkas.
  2. **`#fitur` (Fitur Utama):** 4 kartu keunggulan inti TeamMatch.
  3. **`#cara-kerja` (Cara Kerja):** 4 langkah visual bernomor (`01`–`04`).
  4. **`#lomba` (Daftar Lomba Aktif):** Pencarian cepat client-side Alpine.js + grid kartu lomba `OPEN` (klik detail diarahkan ke rute lomba/login).
  5. **Banner CTA Penutup.**
- **[MODIFY]** `routes/web.php` — arahkan `GET /` ke `LandingController@index` (`name('landing')`) + placeholder route `login`, `register`, dan `competitions/{id}` sementara agar tombol tidak 404.

**Verifikasi Fase 0:** `npm run build`, jalankan `php artisan serve`, cek tampilan desktop & mobile, navigasi smooth-scroll, dan pencarian lomba di Landing Page.

---

## Fase 1 — Database PostgreSQL (24 Tabel), Models, Seeders & Live Landing Page

> **Prasyarat:** Sebelum Fase 1 dieksekusi, pastikan `DB_PASSWORD` di `.env` sudah diisi dan database PostgreSQL `teammatch` sudah dibuat.

### Step 1.1 — Migrations Modul Auth, User & Profil (8 Tabel)
- Update `users` (`role`, `is_active`) + buat migrations: `student_profiles`, `lecturer_profiles`, `skills`, `user_skills`, `interests`, `user_interests`, `availabilities` (dengan `CHECK(end_time > start_time)` & index).

### Step 1.2 — Migrations Kompetisi, Tim, Rekrutmen, Dosen, Rekomendasi, Chat & Audit (16 Tabel)
- Aktifkan `CREATE EXTENSION IF NOT EXISTS pg_trgm;`.
- Buat migrations: `competitions` (GIN `pg_trgm` pada `normalized_name` + Partial Unique `WHERE status = 'OPEN'`), `teams`, `team_members` (Partial Unique `(user_id, competition_id) WHERE status = 'ACTIVE'` untuk `BR-01`), `team_requirements`, `team_requirement_skills`, `team_interests`, `team_availabilities`, `join_requests` (Partial Unique `PENDING`), `invitations` (Partial Unique `PENDING`), `advisor_requests` (Partial Unique `team_id WHERE status = 'PENDING'` untuk `BR-18`), `recommendations`, `notifications`, `conversations`, `conversation_members`, `messages`, `activity_logs`.

### Step 1.3 — Eloquent Models, Seeders & Sambungkan Landing Page ke Database Asli
- Buat 24 Model Eloquent + relasi & casting Enum.
- Buat `MasterDataSeeder` (Skills & Interests realistis), `DemoUserSeeder` (1 Admin, 3 Dosen, 5 Mahasiswa), & `DemoCompetitionTeamSeeder`.
- **[MODIFY]** `LandingController` — ganti data dummy dengan query nyata PostgreSQL + cache ringan (Landing Page langsung live).

**Verifikasi Fase 1:** `php artisan migrate:fresh --seed` berhasil tanpa error, Landing Page menampilkan data asli dari PostgreSQL.

---

## Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell

### Step 2.1 — Auth & *Smart Redirect* (`BR-27`)
- Middleware: `EnsureAccountActive`, `EnsureRole`, `EnsureProfileCompleted`.
- Controllers & Blade Views (`auth/`): Register (NIM & email unik + buat `student_profiles`), Login (dengan `redirect()->intended()`), Logout, Verifikasi Email, Lupa/Reset Password + rate limiter `throttle:auth`.

### Step 2.2 — App Layout & Dashboard Awal per Peran
- `DashboardRedirectController` (`GET /dashboard`) + `layouts/app.blade.php` (Sidebar kiri dinamis 7 menu Mahasiswa / 6 menu Dosen / 6 menu Admin, item aktif pill hijau `#16A34A`, Topbar Notifikasi & Avatar, Bottom Nav Mobile).
- Halaman Dashboard awal untuk Mahasiswa, Dosen, dan Admin.

**Verifikasi Fase 2:** Feature test register, login, email belum terverifikasi ditolak mutasi, blokir akun `is_active = false`, dan *Smart Redirect* dari klik detail lomba di Landing Page.

---

## Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%`

### Step 3.1 — `ProfileCompletionService` & Halaman `Profil Saya`
- Implementasi rumus persentase `0–100%` (SRS §4.1) & auto-recalculate di setiap update.
- `Student\ProfileController` & `ProfileAttributeController`: update data diri, upload/hapus foto aman (`SR-08` MIME aktual, maks. 2 MB, UUID), bulk sync Skills (+ level), Interests, dan Jadwal Ketersediaan (validasi anti-overlap hari sama).
- Blade `student/profile.blade.php` + meteran kelengkapan di sidebar & halaman profil.

**Verifikasi Fase 3:** Unit test rumus `profile_completion` + Feature test upload foto & guard `< 70%`.

---

## Fase 4 — Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim

### Step 4.1 — Katalog 2 Tab & Unggah Lomba Anti-Duplikat
- `CompetitionDuplicateService`: normalisasi nama & URL, query `pg_trgm` (`GET /competitions/check-duplicate?q=`), blokir duplikat persis (`BR-22`), batas 3 lomba/hari mahasiswa (`SR-09`), lencana `is_verified` otomatis untuk Admin/Dosen.
- Blade `competitions/index.blade.php` (Tab `Lomba Aktif OPEN` & `Arsip CLOSED`) + `competitions/create.blade.php` (komponen Alpine `competition-duplicate-box`).

### Step 4.2 — Detail Lomba + Daftar Tim & Otorisasi Pengunggah
- `CompetitionPolicy` (`BR-24`: pengunggah hanya edit/hapus bila `teams_count == 0`).
- Blade `competitions/show.blade.php`: info lengkap lomba + daftar tim tersedia (filter posisi, skill, minat, slot kosong) + tombol `+ Buat Tim di Lomba Ini` & `Rekomendasi Tim Saya` (`BR-25`).

**Verifikasi Fase 4:** Feature test saran live `"gem"`, blokir duplikat persis, batas 3/hari, dan proteksi hapus saat sudah ada tim.

---

## Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim

### Step 5.1 — Halaman `Tim Saya` & Form Buat Tim 2 Langkah
- `TeamController` & `TeamPolicy` (`SR-02`, `SR-05`, `BR-11`).
- Blade `student/my-teams.blade.php` (Tab Aktif, Riwayat Selesai, & *Empty State*) + `teams/create.blade.php` (Alpine.js 2 langkah: Info Tim & Status Awal `OPEN`/`CLOSED` → Tambah baris dinamis posisi FE/BE + kuota + skill).
- Transaksi buat tim: otomatis tambah ketua ke `team_members` (`BR-02`) & buat `conversations` tim.

### Step 5.2 — Detail Tim (5 Tab Ketua / 1 Tab Anggota) & Aksi Keanggotaan
- `TeamRequirementController` & `TeamMemberController`: CRUD posisi, saklar `OPEN` ↔ `CLOSED` (`BR-10`), keluarkan anggota, *Self-Leave* (`BR-14`), Alihkan Jabatan Ketua & Bubarkan Tim (`BR-15`), dan Tandai Selesai `COMPLETED`.
- Blade `teams/show.blade.php` mengikuti struktur interaktif 5 tab Ketua / 1 tab Anggota.

**Verifikasi Fase 5:** Feature test `BR-01`, `BR-02`, `BR-10`, `BR-11`, `BR-14`, `BR-15`, serta IDOR test lintas ketua tim.

---

## Fase 6 — Rekrutmen Anggota & Notifikasi

### Step 6.1 — `RecruitmentService` (Anti Race Condition) & `NotificationService`
- `JoinRequestController` & `InvitationController` dengan `DB::transaction()` + `lockForUpdate()`, wajib posisi target (`BR-13`), *Auto-Cancel* lamaran/undangan `PENDING` lain di lomba sama (`BR-16`), *Auto-Full* (`BR-09`), dan validasi 4 komponen `SR-04`.
- `NotificationController` (daftar, tandai 1 dibaca, tandai semua dibaca).

### Step 6.2 — UI Rekrutmen & Tab Lamaran/Undangan Ketua
- Blade `student/recruitment.blade.php` (Tab *Undangan Masuk* & *Lamaran Saya*), integrasi Tab 4 (`Lamaran & Undangan`) di `teams/show.blade.php`, dan dropdown Notifikasi di Topbar.

**Verifikasi Fase 6:** Feature test seluruh siklus `JoinRequest` & `Invitation`, test *Auto-Cancel* lintas tim vs lintas lomba, dan test batas kuota.

---

## Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter)

### Step 7.1 — `RuleBasedRecommendationService` & Async History
- Implementasi `RecommendationEngineInterface` dengan 5 parameter (`40/25/20/10/5`) + skor netral `50` saat data kosong + *eager loading* + Redis cache (TTL 5 mnt) + `PersistRecommendationHistoryJob`.

### Step 7.2 — UI `Cari Tim` (Mode A) & Tab `Cari Kandidat` (Mode B)
- Blade `student/explore-teams.blade.php` (Tab *Rekomendasi Untukmu* + Tab *Semua Tim*).
- Integrasi Tab 3 (`Cari Kandidat`) di `teams/show.blade.php` dengan filter posisi FE/BE + tombol `Undang ke Tim`.

**Verifikasi Fase 7:** Unit test perhitungan 5 parameter (termasuk overlap menit jadwal & skor netral `50`) + Feature test *Candidate Filtering* (`CLOSED`, `FULL`, `NOT_AVAILABLE`, sudah di tim lain).

---

## Fase 8 — Direktori & Pengajuan Dosen Pembimbing + Portal Dosen

### Step 8.1 — `AdvisorService` & Tab `Dosen Pembimbing` Ketua Tim
- Pengajuan dosen (`min_members` guard `BR-17`, maks. 1 aktif & 1 `PENDING` `BR-18`), batal pengajuan, lepas pembimbing (`BR-21`), dan auto-join `conversation_members` saat diterima (`BR-20`).
- Integrasi Tab 5 (`Dosen Pembimbing`) di `teams/show.blade.php`.

### Step 8.2 — Portal Dosen Pembimbing (6 Menu)
- `Lecturer\DashboardController`, `ProfileController`, `AdvisorController` + Blade `lecturer/*` (Dashboard + saklar `Bersedia Membimbing / Penuh`, Pengajuan Bimbingan dengan modal alasan tolak, Tim Bimbingan multi-tim `BR-19` + mundur darurat saat `CLOSED`, dan Profil Dosen).

**Verifikasi Fase 8:** Feature test multi-tim dosen (`BR-19`), penolakan pengajuan sebelum `min_members`, auto-join chat, dan pelepasan saat `COMPLETED`.

---

## Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis

### Step 9.1 — Chat Tim & Notifikasi Real-Time
- Install & konfigurasi `laravel/reverb` + `laravel-echo` + `pusher-js`.
- `ChatController` + channel authorization di `routes/channels.php` + event `MessageSent` & `NotificationCreated`.
- Blade `chat/index.blade.php` (split 2 kolom, badge `Dosen`, tetap aktif saat lomba `CLOSED`, mode *read-only* saat tim `COMPLETED`).

### Step 9.2 — Scheduled Jobs (`routes/console.php`)
- `AutoCloseCompetitionsCommand` (`BR-26` setiap 5 menit: `OPEN` → `CLOSED` & tutup semua pengajuan `PENDING`).
- `AutoExpireRequestsCommand` (setiap 15 menit: `invitations` & `advisor_requests` lewat `expires_at` → `EXPIRED`).

**Verifikasi Fase 9:** Feature test akses chat non-anggota (`403`), chat aktif saat lomba `CLOSED`, *read-only* saat `COMPLETED`, dan uji perintah artisan scheduler.

---

## Fase 10 — Panel Admin, Audit Log & QA Final

### Step 10.1 — 6 Menu Admin & `AuditActivityObserver`
- `Admin\DashboardController` (laporan statistik), `CompetitionController` (Verifikasi, Extend Deadline, Close), `TeamController` (Intervensi Darurat + wajib alasan), `UserController` (+ Tambah Akun Dosen & Blokir Akun), `SkillController` & `InterestController`, `ActivityLogController`.
- `AuditActivityObserver` merekam aksi mutasi penting secara otomatis ke `activity_logs`.

### Step 10.2 — Verifikasi Akhir & Checklist Rilis
- Jalankan seluruh `php artisan test` (Unit + Feature + Security/IDOR + PII Leak Audit `SR-03`).
- Build aset produksi (`npm run build`) dan tinjau checklist `BR-01`–`BR-27` serta `SR-01`–`SR-09`.
