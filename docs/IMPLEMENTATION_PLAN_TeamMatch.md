# Implementation Plan — TeamMatch (Laravel 13 Full-Stack Blade)

| Atribut | Detail |
| :--- | :--- |
| **Nama Sistem** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Versi Dokumen** | 1.2 (Tersinkronisasi penuh dengan `PRD` v2.3, `SRS` v1.2, `ARCHITECTURE` v1.2, `ROUTES_CONTRACT` v1.1, `DESIGN` v1.1 & Keputusan `DEC-01`–`DEC-20`) |
| **Acuan Dokumen** | [PRD](./PRD_TeamMatch.md) • [SRS](./SRS_TeamMatch.md) • [ARCHITECTURE](./ARCHITECTURE_TeamMatch.md) • [ROUTES_CONTRACT](./ROUTES_CONTRACT_TeamMatch.md) • [DESIGN](./DESIGN_TeamMatch.md) • [TASK](../TASK.md) |
| **Pendekatan** | Bertahap kecil (*micro-steps*, 60 task terukur), dimulai dari **Lingkungan & Landing Page (Fase 0)** hingga **Deployment, Hardening & Aksesibilitas (Fase 11)** |

---

> **Strategi Data Dummy → Database Asli:** Pada **Fase 0**, `LandingController` memakai data dummy dengan struktur field yang **100% identik** dengan schema PostgreSQL (`id`, `name`, `organizer`, `competition_type`, `registration_end`, `is_verified`, `status`, `open_teams_count`). Saat **Fase 1** selesai (migrations + seeder siap), sumber data di `LandingController` cukup ditukar ke query Eloquent tanpa mengubah satu baris pun di Blade view.

## Keputusan Arsitektur & Bisnis Resmi (`DEC-01` – `DEC-20`)

Seluruh keputusan berikut sudah disinkronkan langsung ke dokumen `PRD`, `SRS`, `ARCHITECTURE`, `ROUTES_CONTRACT`, dan `DESIGN` sebagai *single source of truth*:

| ID | Topik | Keputusan Final |
| :---: | :--- | :--- |
| **DEC-01** | Status Baca Group Chat | Gunakan `conversation_members.last_read_at TIMESTAMPTZ NULL` untuk pelacakan unread per peserta; hapus `messages.read_at`. |
| **DEC-02** | Tim `COMPLETED` & Arsip Anggota | Izinkan `COMPLETED` hanya saat kompetisi `CLOSED`, pertahankan `team_members.status = ACTIVE` sebagai arsip riwayat, filter beban aktif via `teams.status != 'COMPLETED'`, dan batalkan seluruh pending requests pada tim tersebut. |
| **DEC-03** | Database Testing | Gunakan PostgreSQL testing terpisah (`teammatch_test`) di `phpunit.xml` menggantikan SQLite. |
| **DEC-04** | Penyimpanan & Akses Avatar | Simpan foto profil di `local` private disk (`storage/app/private/avatars/<uuid>.<ext>`) dan sajikan lewat `GET /avatars/{user}` (`auth`, `active`, `Cache-Control: private, max-age=3600`). |
| **DEC-05** | Verifikasi Email Akun Buatan Admin | Isi `email_verified_at = now()` otomatis saat Admin membuat akun `lecturer`/`admin`. |
| **DEC-06** | Signature `RecommendationEngineInterface` | Gunakan Eloquent Model Binding (`Competition $competition`, `Team $team`). |
| **DEC-07** | Status Pending Saat Auto-Close | `join_requests` → `CANCELLED` (`cancel_reason = 'Kompetisi telah ditutup'`); `invitations` & `advisor_requests` → `EXPIRED`. |
| **DEC-08** | Direktori Dosen Pembimbing | Terintegrasi di Tab 5 (`Dosen Pembimbing`) pada `teams/show.blade.php` dengan pencarian & filter prodi/keahlian. |
| **DEC-09** | Proteksi Hapus Data Master | Tolak penghapusan `Skill` / `Interest` yang masih dipakai user atau tim (redirect + flash `error`). |
| **DEC-10** | Intervensi Admin pada Dosen | Cukup aksi Lepas Dosen (`DELETE /admin/teams/{team}/advisor` + wajib `reason`). |
| **DEC-11** | Normalisasi URL Panduan | Trim, lowercase host, hapus skema `http(s)://` & `www.`, hapus trailing slash, buang query tracking (`utm_*`, `fbclid`, `gclid`), urutkan sisa query. |
| **DEC-12** | Driver Cache/Queue/Session | Dev lokal memakai driver `database` dengan *versioned cache key* driver-agnostic; produksi wajib Redis 7+. |
| **DEC-13** | Kuota Posisi & *"Anggota Umum"* (`BR-13`) | Validasi `SUM(team_requirements.quota) <= max_members - 1`. Opsi *"Anggota Umum"* (`team_requirement_id = NULL`) diizinkan bila tim belum punya posisi spesifik **atau** semua posisi spesifik sudah penuh sementara masih ada sisa slot umum (`active < max` & `SUM(quota) < max - 1`). |
| **DEC-14** | Posisi Saat Alih Ketua (`BR-15`) | Jabatan ketua ditentukan eksklusif oleh `teams.leader_id`. Saat alih ketua ke anggota $B$, `team_requirement_id` milik $B$ tetap dipertahankan (kuota tidak bocor), dan mantan ketua yang sebelumnya `role_name = 'Leader'` (`team_requirement_id = NULL`) berubah menjadi `'Anggota Umum'`. |
| **DEC-15** | Edit `min_members` & `max_members` | Boleh diubah oleh Ketua saat kompetisi `OPEN` & tim belum `COMPLETED`, dengan syarat `max >= active`, `max - 1 >= SUM(quota)`, dan `min <= active` bila sudah ada dosen/pengajuan `PENDING`. Jika `max == active`, status otomatis `FULL`; jika dinaikkan dari `FULL`, status tetap `FULL` sampai ketua buka manual (`BR-10`). |
| **DEC-16** | Extend Deadline, `REMOVED`, & Profil Ketua | Perpanjangan deadline Admin (`CLOSED → OPEN`) tidak membuka ulang tim `COMPLETED` maupun pending requests lama. Anggota `REMOVED`/`LEFT` secara teknis boleh melamar ulang (keputusan di ketua). Ketua yang sudah memimpin tim tetap dapat mengelola tim/mengundang/mengajukan dosen tanpa terblokir guard `profile.completed`. |
| **DEC-17** | Detail Mesin Rekomendasi MVP | `SkillLevel` ditampilkan di UI tanpa memengaruhi rumus $S_{\text{skill}}$ di MVP; mahasiswa `NOT_AVAILABLE` dikeluarkan keras dari Mode B & tidak dapat diundang (`BR-07`), namun boleh membuka Mode A; validasi anti-overlap hari sama berlaku untuk `team_availabilities`; $S_{\text{avail}} = 0.0$ deterministik jika jadwal tim ada tetapi jadwal mahasiswa kosong. |
| **DEC-18** | Standardisasi `prodi` & `competition_type` | Sediakan daftar pilihan baku di `config/teammatch.php` (`prodi_options`, `competition_types`) dengan dukungan input kustom ter-normalisasi trim/spasi tunggal agar $S_{\text{prodi}}$ & filter konsisten. |
| **DEC-19** | Tanpa Hard-Delete User, Akses Silang Tim & `verified` Dosen | Admin tidak melakukan hard-delete user (hanya `toggle-active`, edit via modal/inline) dan FK `competitions.created_by`, `teams.leader_id`, `messages.sender_id` memakai `ON DELETE RESTRICT`. Non-anggota yang membuka `/teams/{team}` diarahkan ke `/teams/{team}/public` (dan sebaliknya untuk anggota aktif). Rute mutasi Dosen menyertakan middleware `verified`. |
| **DEC-20** | Kontrak `notifications.data` & Bersih Dokumen | `notifications.data` (`JSONB`) menyimpan `{ url, entity_type, entity_id }` untuk link & Reverb `NotificationCreated`; hapus `messages.read_at` dan orphan `RecommendationController`. |

---

## Ringkasan Urutan Fase

```mermaid
flowchart LR
    F0[Fase 0<br/>Env, UI Kit &<br/>Landing Dummy] --> F1[Fase 1<br/>24 Migrations, Models,<br/>Factories & Live Landing]
    F1 --> F2[Fase 2<br/>Auth, Verify,<br/>Reset & App Shell]
    F2 --> F3[Fase 3<br/>Profil Mahasiswa<br/>& Guard 70%]
    F3 --> F4[Fase 4<br/>Kompetisi, Live Anti-<br/>Duplikat & Detail+Tim]
    F4 --> F5[Fase 5<br/>Tim Saya, Posisi FE/BE<br/>& Detail Publik]
    F5 --> F6[Fase 6<br/>Rekrutmen &<br/>Notifikasi]
    F6 --> F7[Fase 7<br/>Mesin Rekomendasi<br/>5 Parameter]
    F7 --> F8[Fase 8<br/>Dosen Pembimbing<br/>& Portal Dosen]
    F8 --> F9[Fase 9<br/>Chat Reverb &<br/>Scheduler Auto-Close]
    F9 --> F10[Fase 10<br/>Panel Admin, Audit<br/>Log & QA Final]
    F10 --> F11[Fase 11<br/>Docker, Hardening<br/>& WCAG AA]
```

---

## Fase 0 — Lingkungan Kerja, UI Kit Dasar & Landing Page (`TASK-001` – `TASK-005`)

**Tujuan:** Memastikan prasyarat runtime & pengujian PostgreSQL siap, menetapkan konvensi timezone (`UTC` di DB, `Asia/Jakarta`/WIB di UI & input), dan menghasilkan Landing Page publik yang bersih, profesional, responsif HP, serta sesuai palet hijau TeamMatch (`#16A34A`, `#059669`, `#14532D`, `#DCFCE7`) menggunakan data dummy terstruktur.

### Step 0.1 — Prasyarat Lingkungan, Konfigurasi PostgreSQL Testing & Helper Timezone (`TASK-001`)
- Verifikasi ekstensi PHP (`pdo_pgsql`, `pgsql`, `fileinfo`, `mbstring`, `openssl`) dan kesiapan driver lokal (`DEC-12`).
- **[MODIFY]** `phpunit.xml` — arahkan database testing ke PostgreSQL (`teammatch_test`) menggantikan SQLite (`DEC-03`).
- **[MODIFY]** `.env.example`, `config/app.php`, `config/teammatch.php` — tetapkan `APP_TIMEZONE=UTC` dan `TEAMMATCH_DISPLAY_TIMEZONE=Asia/Jakarta`.
- **[NEW]** `app/Support/DateTimeHelper.php` + `tests/Unit/Support/DateTimeHelperTest.php` — konversi WIB ↔ UTC, format tanggal/jam Indonesia, dan deteksi deadline mendesak (`≤ 3 hari`).

### Step 0.2 — Aset Brand & Pustaka Komponen Blade Dasar (`TASK-002`)
- **[NEW]** Aset brand di `public/images/`: `logo-teammatch.svg`, `favicon.svg`, dan `logo-teammatch.png` sesuai `DESIGN_TeamMatch.md` §1.2.
- **[NEW]** 8 komponen Blade reusable (`DESIGN_TeamMatch.md` §3 — komponen ke-8 `competition-duplicate-box` dibangun saat endpoint tersedia di Fase 4):
  - `resources/views/components/brand-logo.blade.php` — logomark + wordmark TeamMatch (varian `default` & `light`).
  - `resources/views/components/button.blade.php` — varian `primary`, `outline`, `secondary`, `danger`, dukungan prop `pill` & `:focus-visible`.
  - `resources/views/components/badge.blade.php` — badge status semantik (`success`, `warning`, `error`, `info`, `neutral`).
  - `resources/views/components/competition-card.blade.php` — kartu lomba publik (nama, lencana `✓ Terverifikasi`, penyelenggara, batas akhir pendaftaran dengan highlight amber bila `≤ 3 hari`, jumlah tim terbuka, tombol `Lihat Detail Lomba →`).
  - `resources/views/components/team-card.blade.php` — kartu tim & rekomendasi (sisa slot, posisi, chip skill, opsional pill skor kecocokan & daftar alasan `✓`).
  - `resources/views/components/empty-state.blade.php` — empty state berpusat berlatar ikon `#DCFCE7`.
  - `resources/views/components/confirm-modal.blade.php` — modal konfirmasi Alpine.js untuk aksi berisiko.
  - `resources/views/components/toast.blade.php` — notifikasi flash Alpine.js (`success`/`error`/`warning`/`info`, auto-dismiss 4 detik).

### Step 0.3 — Layout Publik Sticky Navbar & Footer (`TASK-003`)
- **[MODIFY]** `resources/views/layouts/guest.blade.php` — Navbar sticky (`Beranda`, `Fitur Utama`, `Cara Kerja`, `Lomba` dengan indikator aktif `#16A34A`, `Masuk` / `Daftar` atau `Buka Dashboard →`, menu mobile Alpine.js), `<x-toast />`, dan Footer Dark Green (`#14532D`).

### Step 0.4 — Halaman Landing Page (`GET /`) & Placeholder Routes (`TASK-004` – `TASK-005`)
- **[NEW]** `app/Http/Controllers/LandingController.php` — menyediakan statistik agregat & daftar lomba `OPEN` dummy terstruktur (GEMASTIK 2026, PKM-KC 2026, LIDM 2026, National AI Challenge, dll.) tanpa PII (`SR-03`).
- **[NEW]** `resources/views/landing/index.blade.php`:
  1. **`#beranda` (Hero 2 Kolom):** Status pill dinamis, judul utama dengan highlight `#16A34A`, sub-judul maks. 2 baris, tombol pill `Mulai Sekarang →` & `Lihat Lomba`, kartu pratinjau skor kecocokan (*Tim Garuda AI • 87% Match*), dan 1 baris statistik ringkas.
  2. **`#fitur` (Fitur Utama):** 4 kartu keunggulan inti TeamMatch.
  3. **`#cara-kerja` (Cara Kerja):** 4 langkah visual bernomor (`01`–`04`).
  4. **`#lomba` (Daftar Lomba Aktif):** Pencarian cepat client-side Alpine.js + filter kategori + grid `<x-competition-card />` untuk lomba `OPEN` + `<x-empty-state />`.
  5. **Banner CTA Penutup.**
- **[MODIFY]** `routes/web.php` — arahkan `GET /` ke `LandingController@index` (`name('landing')`) + placeholder route `login`, `register`, dan `competitions.show` sementara agar tidak 404.
- **[DELETE]** `resources/views/welcome.blade.php` (boilerplate default Laravel).

**Verifikasi Fase 0:** `npm run build`, `php artisan test`, cek tampilan desktop & mobile (`360px`–`1280px`), smooth-scroll, pencarian lomba client-side, dan audit nol PII.

---

## Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page (`TASK-006` – `TASK-011`)

> **Prasyarat:** Pastikan `DB_PASSWORD` di `.env` sudah terisi dan database PostgreSQL `teammatch` serta `teammatch_test` sudah dibuat.

### Step 1.1 — Migrations Modul Auth, User & Profil (8 Tabel — `TASK-006`)
- Update `users` (`role`, `is_active`, `password_changed_at` untuk revokasi sesi aman saat reset password) + buat migrations: `student_profiles`, `lecturer_profiles`, `skills`, `user_skills`, `interests`, `user_interests`, `availabilities` (dengan `CHECK(end_time > start_time)`, FK `ON DELETE CASCADE`, & index).

### Step 1.2 — Migrations Kompetisi, Tim, Rekrutmen, Dosen, Rekomendasi, Chat & Audit (16 Tabel — `TASK-007`, `TASK-008`)
- Aktifkan `CREATE EXTENSION IF NOT EXISTS pg_trgm;`.
- Buat migrations dengan aturan `ON DELETE` lengkap (`ON DELETE RESTRICT` pada `competitions.created_by`, `teams.leader_id`, dan `messages.sender_id` — `DEC-19`):
  - `competitions`: GIN `pg_trgm` pada `normalized_name` + **2 Partial Unique Index**: `UNIQUE(normalized_name) WHERE status = 'OPEN'` dan `UNIQUE(normalized_guide_url) WHERE status = 'OPEN' AND normalized_guide_url IS NOT NULL` (`BR-22`).
  - `teams`, `team_members` (Partial Unique `(user_id, competition_id) WHERE status = 'ACTIVE'` untuk `BR-01`), `team_requirements`, `team_requirement_skills`, `team_interests`, `team_availabilities`.
  - `join_requests` (Partial Unique `PENDING`), `invitations` (Partial Unique `PENDING`), `advisor_requests` (Partial Unique `team_id WHERE status = 'PENDING'` untuk `BR-18`), `recommendations` (`JSONB`), `notifications` (tabel kustom dengan `data JSONB` standar `{url, entity_type, entity_id}` — `DEC-20`), `conversations`, `conversation_members` (termasuk `last_read_at TIMESTAMPTZ NULL` — `DEC-01`), `messages` (tanpa kolom `read_at` — `DEC-20`), `activity_logs` (`JSONB`, `user_id ON DELETE SET NULL`).

### Step 1.3 — Enum `DayOfWeek`, 24 Models, Factories, Seeders & Live Landing (`TASK-009` – `TASK-011`)
- Buat `app/Enums/DayOfWeek.php` dan 24 Model Eloquent (`$fillable` eksplisit, `$hidden` PII, casting Enum, `appNotifications()` agar tidak konflik dengan trait `Notifiable`, dan proteksi immutable `ActivityLog` untuk `NFR-06`).
- Buat Model Factories untuk seluruh entitas inti + Seeders (`MasterDataSeeder`, `DemoUserSeeder`, `DemoCompetitionTeamSeeder`).
- **[MODIFY]** `LandingController` — ganti data dummy dengan query nyata PostgreSQL + cache ringan + `tests/Feature/LandingPageTest.php`.

**Verifikasi Fase 1:** `php artisan migrate:fresh --seed` berhasil tanpa error, `php artisan test --filter=LandingPageTest` lulus, dan Landing Page menampilkan data asli dari PostgreSQL.

---

## Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell (`TASK-012` – `TASK-017`)

### Step 2.1 — Middleware, Rate Limiters, Auth & *Smart Redirect* (`BR-27`, `TASK-012` – `TASK-015`)
- Middleware di `app/Http/Middleware/` (didaftarkan di `bootstrap/app.php`): `EnsureAccountActive` (cek `is_active` & `password_changed_at`), `EnsureRole`, `EnsureProfileCompleted`.
- Named Rate Limiters di `AppServiceProvider`: `throttle:auth` (5/mnt) & `throttle:suggest` (60/mnt) (`SR-09`).
- FormRequests, Controllers & Blade Views (`auth/`): Register (NIM & email unik + buat `student_profiles` atomik), Login (`session()->regenerate()` + `redirect()->intended()` mempertahankan `url.intended` saat berpindah ke Register), Logout, Verifikasi Email, Lupa/Reset Password (rotasi token + `password_changed_at = now()` + hapus sesi lama).

### Step 2.2 — App Layout Dinamis & Dashboard Awal per Peran (`TASK-016` – `TASK-017`)
- `DashboardRedirectController` (`GET /dashboard`) + `layouts/app.blade.php` (Sidebar kiri dinamis 7 menu Mahasiswa / 6 menu Dosen / 6 menu Admin, item aktif pill hijau `#16A34A`, Topbar Notifikasi & Avatar, Bottom Nav Mobile).
- Halaman Dashboard awal untuk Mahasiswa, Dosen, dan Admin.

**Verifikasi Fase 2:** Feature test `tests/Feature/Auth/*` (register, login, email belum terverifikasi ditolak mutasi, blokir akun `is_active = false`, revokasi sesi saat reset password, dan *Smart Redirect* `BR-27`).

---

## Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%` (`TASK-018` – `TASK-022`)

### Step 3.1 — `ProfileCompletionService`, Halaman `Profil Saya` & Avatar Privat (`DEC-04`)
- Implementasi rumus persentase `0–100%` (`SRS` §4.1) & auto-recalculate di setiap update.
- FormRequests + `Student\ProfileController` & `ProfileAttributeController`: update data diri (`portfolio_url` `url:http,https`), upload/hapus foto aman (`SR-08` MIME aktual, maks. 2 MB, UUID di `local` private disk + disajikan melalui `GET /avatars/{user}` dengan `auth`, `active`, `Cache-Control: private, max-age=3600`), bulk sync Skills (+ level), Interests, dan Jadwal Ketersediaan (validasi anti-overlap hari sama).
- Blade `student/profile.blade.php` + meteran kelengkapan di sidebar & halaman profil.

**Verifikasi Fase 3:** Unit test rumus `profile_completion` + Feature test upload foto `SR-08`, anti-overlap jadwal, dan guard `< 70%`.

---

## Fase 4 — Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim (`TASK-023` – `TASK-026`)

### Step 4.1 — Katalog 2 Tab & Unggah Lomba Anti-Duplikat (`TASK-023` – `TASK-025`)
- `CompetitionDuplicateService`: normalisasi nama & URL (`DEC-11`), query `pg_trgm` (`GET /competitions/check-duplicate?q=`), blokir duplikat persis pada lomba `OPEN` (`BR-22`/`BR-23`), batas 3 lomba/hari mahasiswa (`SR-09`), lencana `is_verified` otomatis untuk Admin/Dosen, konversi `registration_end` WIB ↔ UTC via `DateTimeHelper`.
- Blade `competitions/index.blade.php` (Tab `Lomba Aktif OPEN` & `Arsip CLOSED`), `competitions/create.blade.php` + `competitions/edit.blade.php`, dan komponen Alpine `resources/views/components/competition-duplicate-box.blade.php`.

### Step 4.2 — Detail Lomba + Daftar Tim & Otorisasi Pengunggah (`TASK-024` – `TASK-026`)
- `CompetitionPolicy` (`BR-24`: pengunggah hanya edit/hapus bila `teams_count == 0`, Admin kapan saja).
- Blade `competitions/show.blade.php`: info lengkap lomba + daftar tim tersedia (filter posisi, skill, minat, slot kosong, tanpa PII) + tombol `+ Buat Tim di Lomba Ini` & `Rekomendasi Tim Saya` (`BR-25`).

**Verifikasi Fase 4:** Unit & Feature test normalisasi, saran live `"gem"`, blokir duplikat persis, batas 3/hari, dan proteksi hapus saat sudah ada tim.

---

## Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE, Detail Publik & Siklus Hidup Tim (`TASK-027` – `TASK-031`)

### Step 5.1 — `Tim Saya`, Form Buat Tim 2 Langkah & Detail Publik Non-Anggota (`TASK-027`, `TASK-029`, `TASK-030`)
- `TeamPolicy` (`SR-02`, `SR-05`, `BR-11`), FormRequests & `TeamController`.
- Blade `student/my-teams.blade.php` (Tab Aktif, Riwayat Selesai, & *Empty State*) + `teams/create.blade.php` (Alpine.js 2 langkah: Info Tim & Status Awal `OPEN`/`CLOSED` → Tambah baris dinamis posisi FE/BE + kuota + skill).
- Transaksi buat tim: otomatis tambah ketua ke `team_members` (`BR-02`) & buat `conversations` tim.
- Halaman Detail Tim Publik Non-Anggota (`GET /teams/{team}/public`, `Student\ExploreTeamController@show`, `teams/public-show.blade.php`) tanpa PII (`SR-03`), dengan redirect otomatis lintas akses antara `teams.show` dan `teams.public.show` (`DEC-19`).

### Step 5.2 — Detail Tim Internal (5 Tab Ketua / 1 Tab Anggota) & Aksi Keanggotaan (`TASK-028`, `TASK-029`, `TASK-031`)
- `TeamRequirementController` (CRUD posisi + validasi `SUM(quota) <= max_members - 1` `DEC-13` & proteksi penurunan kuota di bawah jumlah pengisi aktif) & `TeamMemberController`: edit `min/max_members` (`DEC-15`) & anti-overlap `team_availabilities` (`DEC-17`), saklar `OPEN` ↔ `CLOSED` (`BR-10`), keluarkan anggota, *Self-Leave* (`BR-14`), Alihkan Jabatan Ketua (`DEC-14`) & Bubarkan Tim (`BR-15`), dan Tandai Selesai `COMPLETED` (hanya saat kompetisi `CLOSED`, pertahankan `team_members.status = ACTIVE` sebagai arsip & otomatis batalkan seluruh pending requests — `DEC-02`).
- Blade `teams/show.blade.php` (5 tab Ketua / 1 tab Anggota + `<x-confirm-modal>`).

**Verifikasi Fase 5:** Feature & IDOR test `BR-01`, `BR-02`, `BR-10`, `BR-11`, `BR-14`, `BR-15`, privasi `/teams/{team}/public`, serta IDOR lintas ketua tim.

---

## Fase 6 — Rekrutmen Anggota & Notifikasi (`TASK-032` – `TASK-036`)

### Step 6.1 — `NotificationService`, `RecruitmentService` (Anti Race Condition) & Policies (`TASK-032` – `TASK-034`)
- `NotificationService`, `NotificationPolicy`, `SendNotificationJob`, `NotificationController` (daftar, tandai 1 dibaca, tandai semua dibaca).
- `RecruitmentService`, `JoinRequestPolicy`, `InvitationPolicy`, `JoinRequestController` & `InvitationController` dengan `DB::transaction()` + `Team::lockForUpdate()`, wajib posisi target (`BR-13`), *Auto-Cancel* lamaran/undangan `PENDING` lain di lomba sama (`BR-16`), *Auto-Full* (`BR-09`), dan validasi 4 komponen `SR-04`.

### Step 6.2 — UI Rekrutmen & Tab Lamaran/Undangan Ketua (`TASK-035` – `TASK-036`)
- `Student\RecruitmentPageController` + Blade `student/recruitment.blade.php` (Tab *Undangan Masuk* & *Lamaran Saya*), integrasi Tab 4 (`Lamaran & Undangan`) di `teams/show.blade.php`, dan dropdown Notifikasi di Topbar.

**Verifikasi Fase 6:** Feature, Concurrency & Anti-IDOR test seluruh siklus `JoinRequest`, `Invitation`, *Auto-Cancel* lintas tim vs lintas lomba, batas kuota, dan `Notification`.

---

## Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter) (`TASK-037` – `TASK-041`)

### Step 7.1 — `RuleBasedRecommendationService`, Versioned Cache & Async History (`TASK-037` – `TASK-038`)
- Selaraskan signature `RecommendationEngineInterface` ke Eloquent Model Binding (`Competition $competition`, `Team $team` — `DEC-06`) & ikat di `AppServiceProvider`.
- Implementasi 5 parameter (`40/25/20/10/5`) dari `config('teammatch.recommendation.*')` + skor netral `50` saat data kosong + *eager loading* konstan anti-N+1 (`NFR-02`) + *versioned cache key* TTL 5 menit driver-agnostic (`DEC-12`) + `PersistRecommendationHistoryJob`.

### Step 7.2 — UI `Cari Tim` (Mode A), Tab `Cari Kandidat` (Mode B) & Widget Dashboard (`TASK-039` – `TASK-041`)
- `Student\ExploreTeamController@index` + Blade `student/explore-teams.blade.php` (Tab *Rekomendasi Untukmu* Mode A + Tab *Semua Tim* dengan filter lengkap `SRS-FR-06` & pagination).
- Integrasi Tab 3 (`Cari Kandidat`) di `teams/show.blade.php` dengan filter posisi FE/BE + tombol `Undang ke Tim` (tanpa PII `SR-03`).
- Integrasi widget Rekomendasi Teratas & Kompetisi Segera Tutup di Dashboard Mahasiswa.

**Verifikasi Fase 7:** Unit test perhitungan 5 parameter (termasuk overlap menit jadwal & skor netral `50`), Feature test *Candidate Filtering*, Anti-N+1 query count test, dan cache invalidation test.

---

## Fase 8 — Direktori & Pengajuan Dosen Pembimbing + Portal Dosen (`TASK-042` – `TASK-045`)

### Step 8.1 — `AdvisorService`, Policy & Tab `Dosen Pembimbing` Ketua Tim (`TASK-042` – `TASK-043`)
- `AdvisorService`, `AdvisorRequestPolicy`, FormRequests & `AdvisorRequestController`: pengajuan dosen (`min_members` guard `BR-17`, maks. 1 aktif & 1 `PENDING` `BR-18`), batal pengajuan, lepas pembimbing (`BR-21`), dan auto-join `conversation_members` saat diterima (`BR-20`).
- Integrasi Direktori Dosen (filter prodi/keahlian — `DEC-08`) & status pengajuan pada Tab 5 (`Dosen Pembimbing`) di `teams/show.blade.php`.

### Step 8.2 — Portal Dosen Pembimbing (6 Menu — `TASK-044` – `TASK-045`)
- `Lecturer\DashboardController`, `ProfileController`, `AdvisorController` + Blade `lecturer/*` (Dashboard + saklar `Bersedia Membimbing / Penuh`, Pengajuan Bimbingan dengan modal alasan tolak, Tim Bimbingan multi-tim `BR-19` + mundur darurat wajib alasan saat `CLOSED`, dan Profil Dosen).

**Verifikasi Fase 8:** Feature test multi-tim dosen (`BR-19`), penolakan pengajuan sebelum `min_members`, auto-join chat (`BR-20`), dan pelepasan/mundur saat `CLOSED`/`COMPLETED`.

---

## Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis (`TASK-046` – `TASK-050`)

### Step 9.1 — Chat Tim & Notifikasi Real-Time (`TASK-046` – `TASK-048`)
- Install & konfigurasi `laravel/reverb` + `laravel-echo` + `pusher-js`.
- `ConversationPolicy`, `ChatController` (unread per peserta via `conversation_members.last_read_at` — `DEC-01`), channel authorization di `routes/channels.php` (cek `is_active` & keanggotaan), event `MessageSent` & `NotificationCreated`.
- Blade `chat/index.blade.php` (split 2 kolom, badge `Dosen`, render aman via `x-text` anti-XSS, tetap aktif saat lomba `CLOSED`, mode *read-only* saat tim `COMPLETED`) + update real-time badge notifikasi Topbar.

### Step 9.2 — Scheduled Jobs (`routes/console.php` — `TASK-049` – `TASK-050`)
- `AutoCloseCompetitionsCommand` (`BR-26` setiap 5 menit: `OPEN` → `CLOSED`, `join_requests` `PENDING` → `CANCELLED`, `invitations` & `advisor_requests` `PENDING` → `EXPIRED` — `DEC-07`).
- `AutoExpireRequestsCommand` (setiap 15 menit: `invitations` & `advisor_requests` lewat `expires_at` → `EXPIRED`).

**Verifikasi Fase 9:** Feature test akses chat non-anggota (`403`), chat aktif saat lomba `CLOSED`, *read-only* saat `COMPLETED`, unread per peserta, dan uji kedua perintah artisan scheduler.

---

## Fase 10 — Panel Admin, Audit Log & QA Final (`TASK-051` – `TASK-057`)

### Step 10.1 — `AuditLogService`, `AuditActivityObserver` & 6 Menu Admin (`TASK-051` – `TASK-056`)
- `AuditLogService` (merekam aksi custom + `reason`, strip field sensitif `SR-07`) + `AuditActivityObserver` ke `activity_logs` immutable (`NFR-06`).
- `Admin\DashboardController` (laporan statistik per kompetisi), `Admin\CompetitionController` (Verifikasi, Extend Deadline `CLOSED → OPEN`, Close), `Admin\TeamController` (Pengawasan & Intervensi Darurat — keluarkan anggota, lepas dosen `DEC-10`, bubarkan tim + wajib alasan), `Admin\UserController` (+ Tambah Akun Dosen/Admin auto-verified `DEC-05` & Blokir Akun + revokasi sesi), `Admin\MasterDataController`, `SkillController` & `InterestController` (proteksi hapus master terpakai `DEC-09`), `Admin\ActivityLogController` (filter + diff `old_values`/`new_values`).

### Step 10.2 — Audit Keamanan & Checklist Rilis (`TASK-057`)
- `tests/Feature/SecurityAuditTest.php`: PII Leak Audit (`SR-03`), IDOR Matrix (`SR-02`, `SR-04`, `SR-05`), CSRF/XSS (`SR-01`), Rate Limiting (`SR-09`).
- Jalankan seluruh `php artisan test`, `vendor/bin/pint --test`, dan `npm run build`, serta tinjau checklist `BR-01`–`BR-27` dan `SR-01`–`SR-09`.

---

## Fase 11 — Deployment, Hardening Produksi & Aksesibilitas (`TASK-058` – `TASK-060`)

### Step 11.1 — Kontainerisasi Docker Compose 7 Layanan & Nginx WebSocket (`TASK-058`)
- `Dockerfile` (multi-stage Node Vite + PHP 8.3/8.4-FPM), `docker-compose.yml` (`nginx`, `app`, `reverb`, `worker`, `scheduler`, `postgres` 16 + `pg_trgm`, `redis` 7), `docker/nginx/default.conf` (proxy HTTP + WebSocket `/app` & `/apps` ke Reverb), `docker/php/php.ini`.

### Step 11.2 — Security Headers Middleware & Konfigurasi Produksi (`TASK-059`)
- `app/Http/Middleware/SecurityHeadersMiddleware.php` (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Strict-Transport-Security`) + `.env.production.example` (Redis 7+, Reverb, cookie `secure`/`http_only`/`same_site`).

### Step 11.3 — Audit WCAG AA, Responsivitas Mobile & Runbook Operasional (`TASK-060`)
- Audit kontras warna, `:focus-visible`, label form, dan bebas horizontal overflow di viewport `360px` (`NFR-07`, `DESIGN` §6).
- **[NEW]** `docs/DEPLOYMENT_RUNBOOK.md` (prosedur deploy, migrasi aman, restart queue/reverb, monitoring `/up`, dan backup/restore `pg_dump`).
