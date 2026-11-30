# Implementation Task Breakdown — TeamMatch

| Atribut | Detail |
| :--- | :--- |
| **Project** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa (Laravel 13 Full-Stack Blade) |
| **Acuan Dokumen** | [IMPLEMENTATION_PLAN_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/IMPLEMENTATION_PLAN_TeamMatch.md) • [IMPLEMENTATION_AUDIT.md](file:///d:/Development/Laravel/TeamMatch/IMPLEMENTATION_AUDIT.md) • [PRD](file:///d:/Development/Laravel/TeamMatch/docs/PRD_TeamMatch.md) • [SRS](file:///d:/Development/Laravel/TeamMatch/docs/SRS_TeamMatch.md) • [ARCHITECTURE](file:///d:/Development/Laravel/TeamMatch/docs/ARCHITECTURE_TeamMatch.md) • [ROUTES_CONTRACT](file:///d:/Development/Laravel/TeamMatch/docs/ROUTES_CONTRACT_TeamMatch.md) • [DESIGN](file:///d:/Development/Laravel/TeamMatch/docs/DESIGN_TeamMatch.md) |
| **Total Task** | **60 Task** (12 Fase: Fase 0 – Fase 11) |
| **Status Progres** | **4 `DONE`**, **1 `IN PROGRESS`**, **55 `NOT STARTED`** (Fase 0 selesai secara UI & test; prasyarat DB PostgreSQL lokal menunggu `DB_PASSWORD` di `.env`) |

> **Catatan Keputusan Arsitektur:** Seluruh 12 keputusan (`DEC-01`–`DEC-12`) di [IMPLEMENTATION_AUDIT.md](file:///d:/Development/Laravel/TeamMatch/IMPLEMENTATION_AUDIT.md) telah **disetujui (`APPROVED`)** dan menjadi acuan baku dalam setiap task di bawah ini.

---

## Ringkasan Jumlah Task

### Berdasarkan Fase

| Fase | Nama Fase | Jumlah Task | Rentang ID |
| :--- | :--- | :---: | :--- |
| **Fase 0** | Lingkungan Kerja, UI Kit Dasar & Landing Page (Data Dummy) | 5 | `TASK-001` – `TASK-005` |
| **Fase 1** | Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page | 6 | `TASK-006` – `TASK-011` |
| **Fase 2** | Autentikasi, Verifikasi Email, Reset Password & App Shell | 6 | `TASK-012` – `TASK-017` |
| **Fase 3** | Profil Mahasiswa & Guard Kelengkapan `>= 70%` | 5 | `TASK-018` – `TASK-022` |
| **Fase 4** | Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim | 4 | `TASK-023` – `TASK-026` |
| **Fase 5** | Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim | 5 | `TASK-027` – `TASK-031` |
| **Fase 6** | Rekrutmen Anggota (`Join Request` & `Invitation`) & Notifikasi | 5 | `TASK-032` – `TASK-036` |
| **Fase 7** | Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter) | 5 | `TASK-037` – `TASK-041` |
| **Fase 8** | Direktori & Pengajuan Dosen Pembimbing + Portal Dosen | 4 | `TASK-042` – `TASK-045` |
| **Fase 9** | Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis | 5 | `TASK-046` – `TASK-050` |
| **Fase 10** | Panel Admin, Audit Log & QA Final | 7 | `TASK-051` – `TASK-057` |
| **Fase 11** | Deployment, Hardening Produksi & Aksesibilitas | 3 | `TASK-058` – `TASK-060` |
| **Total** | | **60** | `TASK-001` – `TASK-060` |

### Berdasarkan Prioritas

| Prioritas | Deskripsi | Jumlah Task |
| :---: | :--- | :---: |
| **P0** | Kritis / Blocker MVP (fondasi, skema DB, keamanan, core logic, rute inti, QA gate) | 40 |
| **P1** | Tinggi (komponen/halaman utama lanjutan, factories/seeders, automated tests, optimasi) | 16 |
| **P2** | Menengah (widget sekunder, Docker Compose deployment, security headers produksi) | 3 |
| **P3** | Rendah (audit aksesibilitas WCAG AA & runbook operasional/backup) | 1 |
| **Total** | | **60** |

---

## Fase 0 — Lingkungan Kerja, UI Kit Dasar & Landing Page (Data Dummy)

#### TASK-001 — Verifikasi Prasyarat Lingkungan, Konfigurasi Database Testing PostgreSQL & Helper Timezone
- Status: IN PROGRESS
- Priority: P0
- Phase: Fase 0 — Lingkungan Kerja, UI Kit Dasar & Landing Page (Data Dummy)
- Dependencies: None

**Description:** Memastikan prasyarat runtime (PHP 8.3+, PostgreSQL 16+ beserta ekstensi `pg_trgm`, driver cache/queue lokal), mengonfigurasi database testing PostgreSQL terpisah agar `php artisan test` kompatibel dengan fitur PostgreSQL, serta menetapkan konvensi timezone (`UTC` di penyimpanan, `Asia/Jakarta`/WIB di tampilan dan parsing input form).

**Scope:**
- Verifikasi ekstensi PHP (`pdo_pgsql`, `fileinfo`, `mbstring`, `openssl`) dan kesiapan driver `database` lokal (`DEC-12 APPROVED`).
- Konfigurasi database testing PostgreSQL (`teammatch_test`) pada `phpunit.xml` / `.env.testing` menggantikan `sqlite :memory:` (`DEC-03 APPROVED`).
- Tetapkan `APP_TIMEZONE=UTC` pada `.env.example` dan buat helper/konvensi konversi tanggal WIB (`Asia/Jakarta`) ↔ `UTC` (`app/Support/DateTimeHelper.php` atau macro Carbon).
- File diubah/dibuat: `phpunit.xml`, `.env.example`, `config/app.php`, `config/teammatch.php`, `app/Support/DateTimeHelper.php`, `tests/Unit/Support/DateTimeHelperTest.php`.

**Acceptance Criteria:**
- [ ] `php artisan test` berjalan terhadap PostgreSQL testing database tanpa error koneksi *(terkonfigurasi di `phpunit.xml`, menunggu `DB_PASSWORD` di `.env` & pembuatan DB `teammatch`/`teammatch_test`)*.
- [ ] Ekstensi PostgreSQL `pg_trgm` terverifikasi dapat diaktifkan di DB dev dan test *(service `postgresql-x64-18` aktif; menunggu kredensial DB lokal)*.
- [x] Konversi tanggal WIB → UTC (untuk input) dan UTC → WIB (untuk tampilan) terdokumentasi dan teruji (`DateTimeHelperTest` 3/3 lulus; ekstensi PHP `pdo_pgsql`, `pgsql`, `fileinfo`, `mbstring`, `openssl` terverifikasi).

**Verification:** Jalankan `php -m`, tes koneksi `php artisan db:show`, dan jalankan `php artisan test` pada test default.

---

#### TASK-002 — Aset Brand & Pustaka Komponen Blade Dasar
- Status: DONE
- Priority: P0
- Phase: Fase 0 — Lingkungan Kerja, UI Kit Dasar & Landing Page (Data Dummy)
- Dependencies: TASK-001

**Description:** Membangun pustaka komponen Blade reusable sesuai palet hijau TeamMatch (`#16A34A`, `#059669`, `#14532D`, `#DCFCE7`) dan spesifikasi `DESIGN_TeamMatch.md` §3, termasuk penyelarasan aset logo & favicon.

**Scope:**
- Siapkan aset logo & favicon di `public/images/` (`logo-teammatch.svg`, `favicon.svg`, `logo-teammatch.png` sesuai `DESIGN_TeamMatch.md` §1.2).
- Buat komponen Blade:
  - `resources/views/components/brand-logo.blade.php` (logomark puzzle + wordmark `TeamMatch`, varian `default` & `light`).
  - `resources/views/components/button.blade.php` (varian `primary`, `outline`, `secondary`, `danger`, prop `pill`).
  - `resources/views/components/badge.blade.php` (varian semantik `success`, `warning`, `error`, `info`, `neutral`).
  - `resources/views/components/competition-card.blade.php` (nama, lencana `✓ Terverifikasi`, penyelenggara, batas akhir dengan highlight amber bila ≤ 3 hari, jumlah tim terbuka, tombol `Lihat Detail Lomba →`).
  - `resources/views/components/team-card.blade.php` (nama tim, lomba, sisa slot, tag posisi, chip skill, opsional pill skor kecocokan & daftar alasan `✓`).
  - `resources/views/components/empty-state.blade.php` (ikon `#DCFCE7`, judul, deskripsi, tombol CTA).
  - `resources/views/components/confirm-modal.blade.php` (modal konfirmasi Alpine.js untuk aksi berisiko).
  - `resources/views/components/toast.blade.php` (notifikasi flash Alpine.js membaca `session('success'|'error'|'warning'|'info')`, auto-dismiss 4 detik).

**Acceptance Criteria:**
- [x] Ketujuh komponen Blade + `brand-logo` tersedia dan merender kelas Tailwind sesuai palet warna & radius `DESIGN_TeamMatch.md` §2–§3.
- [x] `toast.blade.php` mendukung 4 jenis flash message dan dapat ditutup manual maupun otomatis.
- [x] Seluruh tombol/elemen interaktif memiliki state `:focus-visible`.

**Verification:** Render komponen pada halaman uji/Landing Page dan jalankan `npm run build` tanpa warning/error CSS atau Alpine.js.

---

#### TASK-003 — Layout Publik Sticky Navbar & Footer (`layouts/guest.blade.php`)
- Status: DONE
- Priority: P0
- Phase: Fase 0 — Lingkungan Kerja, UI Kit Dasar & Landing Page (Data Dummy)
- Dependencies: TASK-002

**Description:** Melengkapi layout publik `layouts/guest.blade.php` dengan Navbar sticky responsif (desktop + hamburger menu mobile) dan Footer Dark Green (`#14532D`) serta komponen Toast global.

**Scope:**
- Modifikasi `resources/views/layouts/guest.blade.php`:
  - Navbar sticky (`h-16 bg-white/95 backdrop-blur border-b border-border-subtle`) berisi logo `TeamMatch`, link `Beranda`, `Fitur Utama`, `Cara Kerja`, `Lomba` (dengan indikator garis bawah aktif `#16A34A`), serta tombol `Masuk` + pill `Daftar` (otomatis berubah menjadi `Buka Dashboard →` bila `@auth`).
  - Hamburger menu Alpine.js untuk viewport mobile (`< 768px`).
  - Footer `bg-brand-dark text-white` berisi logo versi terang, tagline resmi, tautan navigasi cepat, dan kontak pengelola.
  - Pasang `<x-toast />` di layout.

**Acceptance Criteria:**
- [x] Navbar tetap menempel saat scroll dan responsif di desktop maupun mobile (≥ 360px).
- [x] Tombol `Masuk`/`Daftar` otomatis berubah menjadi `Buka Dashboard →` saat pengguna terautentikasi.
- [x] Footer mengikuti spesifikasi Dark Green `#14532D` dari `DESIGN_TeamMatch.md` §4.1.

**Verification:** Inspeksi visual di browser desktop dan mobile viewport (360px, 768px, 1280px) serta cek navigasi smooth-scroll.

---

#### TASK-004 — Controller & Halaman Landing Page Publik dengan Data Dummy Terstruktur (`GET /`)
- Status: DONE
- Priority: P0
- Phase: Fase 0 — Lingkungan Kerja, UI Kit Dasar & Landing Page (Data Dummy)
- Dependencies: TASK-003

**Description:** Membangun `LandingController` dengan data dummy berstruktur 100% identik dengan skema PostgreSQL serta halaman `landing/index.blade.php` lengkap (5 bagian utama tanpa PII).

**Scope:**
- Buat `app/Http/Controllers/LandingController.php`: menyediakan statistik agregat (`open_competitions_count`, `teams_count`, `students_count`, `lecturers_count`) dan daftar lomba `OPEN` dummy (`id`, `name`, `organizer`, `competition_type`, `registration_end`, `is_verified`, `status`, `open_teams_count`) tanpa PII (`SR-03`).
- Buat `resources/views/landing/index.blade.php`:
  1. `#beranda` (Hero 2 kolom: status pill dinamis, judul utama dengan highlight `#16A34A`, sub-judul maks. 2 baris, tombol pill `Mulai Sekarang →`, tautan `Lihat Lomba`, kartu pratinjau skor kecocokan *Tim Garuda AI • 87% Match*, dan 1 baris statistik ringkas).
  2. `#fitur` (Grid 4 kartu keunggulan inti).
  3. `#cara-kerja` (4 langkah visual bernomor `01`–`04`).
  4. `#lomba` (Pencarian cepat client-side Alpine.js + filter kategori + grid `competition-card` hanya untuk lomba `OPEN`).
  5. Banner CTA penutup (`Daftar Gratis`).

**Acceptance Criteria:**
- [x] Landing Page merender seluruh 5 section sesuai `PRD` §6.0 dan `DESIGN` §5.1.
- [x] Pencarian cepat Alpine.js memfilter daftar lomba di `#lomba` secara langsung tanpa reload halaman dan menampilkan empty state jika tidak ada hasil.
- [x] Tidak ada field PII (`nim`, `email`, kontak) pada HTML maupun objek data Alpine.js.

**Verification:** Buka `GET /` melalui `php artisan serve`, uji pencarian lomba, dan periksa source HTML bahwa tidak ada data PII.

---

#### TASK-005 — Placeholder Route Sementara & Verifikasi Build Aset Fase 0
- Status: DONE
- Priority: P1
- Phase: Fase 0 — Lingkungan Kerja, UI Kit Dasar & Landing Page (Data Dummy)
- Dependencies: TASK-004

**Description:** Mengarahkan rute root `GET /` ke `LandingController@index` serta menyiapkan placeholder route sementara (`login`, `register`, `competitions.show`) agar seluruh tombol di Landing Page tidak 404 sebelum Fase 2 dan Fase 4 diimplementasikan.

**Scope:**
- Modifikasi `routes/web.php`: daftarkan `GET /` → `LandingController@index` (`name('landing')`) dan placeholder sementara untuk `login`, `register`, `competitions.show` (akan diganti penuh di Fase 2 & Fase 4).
- Hapus boilerplate default `resources/views/welcome.blade.php` yang tidak terpakai.
- Jalankan build Vite produksi untuk verifikasi Tailwind v4 + Alpine.js.

**Acceptance Criteria:**
- [x] `GET /` mengembalikan HTTP `200` dengan halaman Landing Page TeamMatch.
- [x] Seluruh tautan utama (`Masuk`, `Daftar`, `Lihat Detail Lomba`) tidak menghasilkan error `RouteNotFoundException` atau `404`.
- [x] `npm run build` berhasil tanpa error.

**Verification:** Jalankan `npm run build`, cek `php artisan route:list`, dan uji klik seluruh tombol di Landing Page.

---

## Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page

#### TASK-006 — Migrations Modul Auth, Pengguna & Profil (8 Tabel)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page
- Dependencies: TASK-001

**Description:** Membuat migrasi PostgreSQL untuk 8 tabel inti modul Auth, Pengguna, dan Profil beserta seluruh constraint, unique index, foreign key, dan check constraint sesuai `ARCHITECTURE_TeamMatch.md` §4.2.

**Scope:**
- Update skema tabel `users`: tambah `role VARCHAR(20) DEFAULT 'student'`, `is_active BOOLEAN DEFAULT TRUE`, `password_changed_at TIMESTAMPTZ NULL` (untuk revokasi sesi aman saat reset password — `AUD-16`), dan `INDEX(role, is_active)`.
- Buat migrations:
  - `student_profiles` (`UNIQUE(user_id)`, `UNIQUE(nim)`, `INDEX(availability_status, profile_completion)`, `INDEX(prodi)`, FK `ON DELETE CASCADE`).
  - `lecturer_profiles` (`UNIQUE(user_id)`, `INDEX(advising_status)`, FK `ON DELETE CASCADE`).
  - `skills` (`UNIQUE(name)`, `INDEX(category)`).
  - `user_skills` (`UNIQUE(user_id, skill_id)`, FK `ON DELETE CASCADE`).
  - `interests` (`UNIQUE(name)`).
  - `user_interests` (`UNIQUE(user_id, interest_id)`, FK `ON DELETE CASCADE`).
  - `availabilities` (`INDEX(user_id, day)`, `CHECK(end_time > start_time)`, FK `ON DELETE CASCADE`).
- File dibuat/diubah: `database/migrations/*_update_users_table.php` (atau modifikasi migration `users`), dan 7 file migration baru.

**Acceptance Criteria:**
- [ ] Seluruh 8 tabel tercipta di PostgreSQL dengan tipe kolom, panjang, default, index, dan FK sesuai `ARCHITECTURE` §4.2.
- [ ] Constraint `CHECK(end_time > start_time)` pada `availabilities` menolak insert jam tidak valid di level DB.
- [ ] `php artisan migrate:fresh` dan `migrate:rollback` berjalan bersih tanpa error.

**Verification:** Jalankan `php artisan migrate:fresh` dan inspeksi struktur tabel serta constraint lewat `psql` / `php artisan db:table`.

---

#### TASK-007 — Migration Ekstensi `pg_trgm` & Modul Kompetisi dan Tim (7 Tabel)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page
- Dependencies: TASK-006

**Description:** Mengaktifkan ekstensi PostgreSQL `pg_trgm` dan membuat migrasi 7 tabel modul Kompetisi & Tim lengkap dengan GIN trigram index, Partial Unique Indexes (`BR-01`, `BR-08`, `BR-22`, `BR-23`), CHECK constraints, dan aturan `ON DELETE` yang aman.

**Scope:**
- Jalankan `CREATE EXTENSION IF NOT EXISTS pg_trgm;`.
- Buat migrations:
  - `competitions`: kolom lengkap termasuk `normalized_name`, `normalized_guide_url`, `is_verified`, `status`; `INDEX(status, registration_end)`, `INDEX(created_by, created_at)`, **GIN Index `pg_trgm`** pada `normalized_name`, dan **2 Partial Unique Index**: `UNIQUE(normalized_name) WHERE status = 'OPEN'` dan `UNIQUE(normalized_guide_url) WHERE status = 'OPEN' AND normalized_guide_url IS NOT NULL` (`AUD-10`).
  - `teams`: FK ke `competitions` (`ON DELETE CASCADE`), `users(leader_id)`, `users(advisor_id) ON DELETE SET NULL`, `INDEX(competition_id, status)`, `INDEX(advisor_id, status)`, `CHECK(min_members >= 2 AND max_members >= min_members)`.
  - `team_members`: FK ke `teams` (`ON DELETE CASCADE`), `competitions` (`ON DELETE CASCADE`), `users` (`ON DELETE CASCADE`), `team_requirements` (`ON DELETE SET NULL`), `INDEX(team_id, status)`, **Partial Unique Index** `UNIQUE(user_id, competition_id) WHERE status = 'ACTIVE'`.
  - `team_requirements`: FK ke `teams` (`ON DELETE CASCADE`), `INDEX(team_id)`, `CHECK(quota >= 1)`.
  - `team_requirement_skills`: `UNIQUE(team_requirement_id, skill_id)`, FK `ON DELETE CASCADE`.
  - `team_interests`: `UNIQUE(team_id, interest_id)`, FK `ON DELETE CASCADE`.
  - `team_availabilities`: FK `ON DELETE CASCADE`, `INDEX(team_id, day)`, `CHECK(end_time > start_time)`.
- File dibuat: 7–8 file migration di `database/migrations/`.

**Acceptance Criteria:**
- [ ] Ekstensi `pg_trgm` aktif dan GIN index `idx_competitions_normalized_name_trgm` terdaftar di PostgreSQL.
- [ ] Kedua Partial Unique Index pada `competitions` memblokir duplikat `OPEN` namun mengizinkan nama/URL sama jika record sebelumnya `CLOSED`.
- [ ] Partial Unique Index `team_members(user_id, competition_id) WHERE status = 'ACTIVE'` menolak insert anggota aktif ganda di lomba yang sama di level DB.

**Verification:** Jalankan `php artisan migrate:fresh` dan verifikasi index/constraint di PostgreSQL (`\d competitions`, `\d team_members`).

---

#### TASK-008 — Migrations Modul Rekrutmen, Pengajuan Dosen, Rekomendasi, Chat, Notifikasi & Audit (9 Tabel)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page
- Dependencies: TASK-007

**Description:** Membuat migrasi 9 tabel sisanya untuk Rekrutmen, Pengajuan Dosen Pembimbing, Rekomendasi, Notifikasi, Ruang Chat Tim, dan Audit Log lengkap dengan Partial Unique Indexes, kolom `JSONB`, dan perilaku `ON DELETE` yang konsisten.

**Scope:**
- Buat migrations:
  - `join_requests`: FK (`teams` CASCADE, `users` CASCADE, `team_requirements` SET NULL), `INDEX(team_id, status)`, `INDEX(user_id, status)`, Partial Unique `UNIQUE(team_id, user_id) WHERE status = 'PENDING'` (`BR-04`).
  - `invitations`: FK (`teams` CASCADE, `users(sender_id/receiver_id)` CASCADE, `team_requirements` SET NULL), `INDEX(receiver_id, status)`, Partial Index `INDEX(expires_at) WHERE status = 'PENDING'`, Partial Unique `UNIQUE(team_id, receiver_id) WHERE status = 'PENDING'`.
  - `advisor_requests`: FK (`teams` CASCADE, `users(sender_id/lecturer_id)` CASCADE), `INDEX(lecturer_id, status)`, Partial Index `INDEX(expires_at) WHERE status = 'PENDING'`, Partial Unique `UNIQUE(team_id) WHERE status = 'PENDING'` (`BR-18`).
  - `recommendations`: FK (`users`, `teams`, `competitions` dengan `ON DELETE CASCADE`), `score NUMERIC(5,2)`, `breakdown JSONB`, `explanation JSONB`, index komposit sesuai `ARCHITECTURE` §4.5.
  - `notifications`: tabel kustom (`BIGSERIAL id`, `user_id` FK CASCADE, `type`, `title`, `message`, `data JSONB NULL`, `read_at TIMESTAMPTZ NULL`, `created_at TIMESTAMPTZ`), `INDEX(user_id, read_at, created_at DESC)`.
  - `conversations`: `UNIQUE(team_id)`, FK `competitions` & `teams` CASCADE.
  - `conversation_members`: `UNIQUE(conversation_id, user_id)`, `joined_at TIMESTAMPTZ`, `last_read_at TIMESTAMPTZ NULL` (`DEC-01 APPROVED`), FK CASCADE.
  - `messages`: FK `conversations` CASCADE, `users(sender_id)` CASCADE, `message TEXT`, `read_at TIMESTAMPTZ NULL`, `INDEX(conversation_id, created_at DESC)`.
  - `activity_logs`: `user_id BIGINT NULL` (`ON DELETE SET NULL`), `action`, `model_type`, `model_id`, `old_values JSONB NULL`, `new_values JSONB NULL`, `ip_address`, `created_at`, serta 3 index audit.
- File dibuat: 9 file migration di `database/migrations/`.

**Acceptance Criteria:**
- [ ] Total 24 tabel domain + tabel bawaan Laravel (`password_reset_tokens`, `jobs`, `failed_jobs`, `sessions`, `cache`) termigrasi bersih.
- [ ] Partial Unique Index pada `join_requests`, `invitations`, dan `advisor_requests` aktif dan menegakkan aturan bisnis di level DB.
- [ ] `migrate:fresh` dan `migrate:rollback` berjalan 100% tanpa error FK.

**Verification:** Jalankan `php artisan migrate:fresh && php artisan migrate:rollback && php artisan migrate` pada DB dev dan test.

---

#### TASK-009 — Enum `DayOfWeek` & 24 Eloquent Models dengan Relasi, Mass-Assignment Guard & Enum Casts
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page
- Dependencies: TASK-008

**Description:** Membangun Enum `DayOfWeek` (`MONDAY`–`SUNDAY`) dan seluruh 24 Eloquent Models lengkap dengan relasi dua arah, `$fillable` eksplisit, `$hidden` untuk proteksi PII, casting Enum/JSONB/datetime, dan perlindungan immutability pada `ActivityLog`.

**Scope:**
- Buat `app/Enums/DayOfWeek.php` (`MONDAY`..`SUNDAY` + label Bahasa Indonesia).
- Update `app/Models/User.php` (relasi `studentProfile`, `lecturerProfile`, `skills`, `interests`, `availabilities`, `ledTeams`, `advisedTeams`, `teamMemberships`, `appNotifications` agar tidak bentrok dengan trait `Notifiable::notifications()` — `AUD-12`, casting `UserRole`, `is_active`, `password_changed_at`, serta `MustVerifyEmail`).
- Buat 23 Model baru di `app/Models/`: `StudentProfile`, `LecturerProfile`, `Skill`, `UserSkill`, `Interest`, `UserInterest`, `Availability`, `Competition`, `Team`, `TeamMember`, `TeamRequirement`, `TeamRequirementSkill`, `TeamInterest`, `TeamAvailability`, `JoinRequest`, `Invitation`, `AdvisorRequest`, `Recommendation`, `Notification`, `Conversation`, `ConversationMember`, `Message`, `ActivityLog` (blokir `updating`/`deleting` di `booted()` untuk `NFR-06`).

**Acceptance Criteria:**
- [ ] Seluruh 24 Model memiliki `$fillable` eksplisit (tanpa `$guarded = []`) dan casting Enum/JSONB/boolean/datetime yang tepat.
- [ ] Relasi antar seluruh 24 entitas sesuai ERD `ARCHITECTURE` §4.1.
- [ ] `ActivityLog` menolak operasi `update()` dan `delete()` pada level model (`NFR-06`).
- [ ] `User` menerapkan `MustVerifyEmail` dan tidak konflik dengan relasi notifikasi kustom.

**Verification:** Jalankan test unit dasar/tinker untuk instantiating seluruh 24 Model dan verifikasi relasi serta immutability `ActivityLog`.

---

#### TASK-010 — Model Factories & Database Seeders (`MasterDataSeeder`, `DemoUserSeeder`, `DemoCompetitionTeamSeeder`)
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page
- Dependencies: TASK-009

**Description:** Membuat Model Factories untuk kebutuhan seluruh automated test serta Seeders data master & demo realistis agar pengembangan dan demonstrasi memiliki data awal yang konsisten.

**Scope:**
- Buat Model Factories di `database/factories/` untuk entitas inti: `UserFactory` (states `student()`, `lecturer()`, `admin()`, `inactive()`, `unverified()`), `StudentProfileFactory`, `LecturerProfileFactory`, `SkillFactory`, `InterestFactory`, `AvailabilityFactory`, `CompetitionFactory` (`open()`, `closed()`, `verified()`), `TeamFactory`, `TeamMemberFactory`, `TeamRequirementFactory`, `JoinRequestFactory`, `InvitationFactory`, `AdvisorRequestFactory`, `NotificationFactory`, `ConversationFactory`, `MessageFactory`.
- Buat Seeders di `database/seeders/`:
  - `MasterDataSeeder.php` (daftar Skills terkategori & Interests realistis mahasiswa).
  - `DemoUserSeeder.php` (1 Admin, 3 Dosen Pembimbing dengan `lecturer_profiles`, 5 Mahasiswa dengan `student_profiles`, skills, interests, availabilities).
  - `DemoCompetitionTeamSeeder.php` (beberapa kompetisi `OPEN` & `CLOSED` seperti GEMASTIK 2026, PKM-KC 2026, LIDM 2026, lengkap dengan tim `OPEN`, `team_members` ketua, `team_requirements`, dan `conversations`).
- Daftarkan seluruh seeder di `database/seeders/DatabaseSeeder.php`.

**Acceptance Criteria:**
- [ ] `php artisan migrate:fresh --seed` berhasil mengeksekusi seluruh seeder tanpa error dan idempoten.
- [ ] Data demo menghasilkan akun Admin, 3 Dosen, 5 Mahasiswa, master Skills/Interests, serta kompetisi `OPEN`/`CLOSED` dan tim beserta ruang chat-nya.
- [ ] Seluruh Model Factory valid dan dapat digunakan pada `RefreshDatabase` test.

**Verification:** Jalankan `php artisan migrate:fresh --seed` dan cek jumlah record setiap tabel.

---

#### TASK-011 — Sambungkan `LandingController` ke Query PostgreSQL + Cache Ringan & Feature Test Fase 1
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 1 — Database PostgreSQL (24 Tabel), Models, Factories, Seeders & Live Landing Page
- Dependencies: TASK-004, TASK-010

**Description:** Mengganti data dummy pada `LandingController` dengan query nyata PostgreSQL + cache ringan (TTL singkat) tanpa mengubah struktur Blade view `landing/index.blade.php`, disertai Feature Test Fase 1.

**Scope:**
- Modifikasi `app/Http/Controllers/LandingController.php`:
  - Query statistik agregat (`open_competitions_count`, `teams_count`, `students_count`, `lecturers_count`) dengan cache ringan.
  - Query daftar kompetisi berstatus `OPEN` saja (`withCount(['teams as open_teams_count' => fn($q) => $q->where('status', TeamStatus::OPEN)])`), hanya memilih kolom publik (tanpa PII `SR-03`).
- Buat `tests/Feature/LandingPageTest.php`: uji `AC-01.1` (lomba `CLOSED` tidak muncul), `AC-01.2` (tidak ada kebocoran `email`/`nim` di response), dan statistik agregat akurat.

**Acceptance Criteria:**
- [ ] Landing Page menampilkan data asli dari PostgreSQL tanpa perubahan di `resources/views/landing/index.blade.php`.
- [ ] Kompetisi `CLOSED` tidak muncul pada daftar lomba Landing Page.
- [ ] Response HTML tidak mengandung `email` atau `nim` pengguna mana pun (`SR-03`).

**Verification:** Jalankan `php artisan test --filter=LandingPageTest` dan verifikasi visual halaman `GET /`.

---

## Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell

#### TASK-012 — Middleware Keamanan (`EnsureAccountActive`, `EnsureRole`, `EnsureProfileCompleted`) & Rate Limiters
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell
- Dependencies: TASK-009

**Description:** Membangun 3 middleware otorisasi/keamanan inti serta mendaftarkannya di `bootstrap/app.php` bersama named rate limiters (`throttle:auth` dan `throttle:suggest`) di `AppServiceProvider`.

**Scope:**
- Buat middleware di `app/Http/Middleware/`:
  - `EnsureAccountActive.php`: menolak & logout paksa user dengan `is_active === false` (redirect `login` + flash `error`), sekaligus memeriksa validitas `password_changed_at` terhadap timestamp sesi login (`AUD-16`).
  - `EnsureRole.php`: mendukung multi-role (`role:student,lecturer`) dan mengembalikan HTTP `403` jika peran tidak sesuai.
  - `EnsureProfileCompleted.php`: memeriksa `profile_completion >= config('teammatch.profile_completion_min')` (70%), redirect ke `student.profile.edit` + flash `warning` jika belum memenuhi.
- Modifikasi `bootstrap/app.php`: daftarkan alias middleware `active`, `role`, `profile.completed`.
- Modifikasi `app/Providers/AppServiceProvider.php`: definisikan `RateLimiter::for('auth', ...)` (5/menit per email+IP) dan `RateLimiter::for('suggest', ...)` (60/menit per user/IP) (`SR-09`).

**Acceptance Criteria:**
- [ ] Alias middleware `active`, `role`, dan `profile.completed` terdaftar aktif di Laravel 13.
- [ ] User nonaktif (`is_active = false`) langsung di-logout dan dialihkan ke halaman login dengan flash `error`.
- [ ] Rate limiter `auth` mengembalikan `429` pada percobaan ke-6 dalam 1 menit; `suggest` membatasi 60/menit.

**Verification:** Verifikasi lewat `php artisan route:list` dan unit/feature test pada `TASK-017`.

---

#### TASK-013 — Registrasi Mahasiswa & Alur Verifikasi Email
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell
- Dependencies: TASK-012

**Description:** Mengimplementasikan pendaftaran akun mahasiswa (`POST /register`) secara atomik (membuat `users` + `student_profiles` kosong + kirim email verifikasi) serta halaman & handler verifikasi email (`verification.notice`, `verification.verify`, `verification.send`).

**Scope:**
- Buat FormRequest `app/Http/Requests/Auth/RegisterRequest.php` (`name`, `email` unik, `password` `confirmed|min:8|letters|numbers`, `nim` unik di `student_profiles`, `prodi`).
- Buat `app/Http/Controllers/Auth/RegisterController.php` (`create`, `store` dalam `DB::transaction()` + trigger `Registered` event untuk kirim email verifikasi + login sesi awal + simpan timestamp sesi).
- Buat `app/Http/Controllers/Auth/EmailVerificationController.php` (`notice`, `verify` dengan middleware `signed`, `resend` dengan `throttle:auth`).
- Buat Blade views: `resources/views/auth/register.blade.php`, `resources/views/auth/verify-email.blade.php`.
- Daftarkan route registrasi & verifikasi email di `routes/web.php` sesuai `ROUTES_CONTRACT` §2.2.

**Acceptance Criteria:**
- [ ] Registrasi membuat record `users` (`role = student`, password ter-hash) dan `student_profiles` (`nim`, `prodi`, `profile_completion = 0`) dalam 1 transaksi atomik.
- [ ] Email/NIM duplikat ditolak dengan pesan validasi yang jelas.
- [ ] Tautan verifikasi email bertanda tangan (`signed`) memverifikasi akun; akun belum terverifikasi diblokir pada rute ber-middleware `verified`.

**Verification:** Uji form `/register`, cek log email verifikasi (`MAIL_MAILER=log`), dan klik URL verifikasi.

---

#### TASK-014 — Login, Logout & Smart Redirect (`BR-27`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell
- Dependencies: TASK-012, TASK-013

**Description:** Mengimplementasikan halaman dan proses Login (`GET/POST /login`), Logout (`POST /logout`), *session regeneration*, penolakan akun nonaktif, dan alur *Smart Redirect* (`BR-27`) dari klik detail lomba di Landing Page.

**Scope:**
- Buat FormRequest `app/Http/Requests/Auth/LoginRequest.php`.
- Buat `app/Http/Controllers/Auth/LoginController.php`:
  - `create`: tampilkan form login + banner biru info bila diarahkan dari URL terproteksi (`session('url.intended')`).
  - `store`: validasi kredensial, cek `is_active === true`, `session()->regenerate()`, simpan timestamp login di sesi (untuk cek revokasi `password_changed_at`), dan kembalikan `redirect()->intended(route('dashboard'))`.
  - `destroy`: `Auth::logout()`, invalidate session & regenerate CSRF token, redirect ke `/`.
- Konfigurasikan redirect guest pada middleware `auth` di `bootstrap/app.php` agar menyisipkan flash `info` kontekstual saat tamu mengklik halaman privat/detail lomba (`ROUTES_CONTRACT` §1.3).
- Buat Blade view `resources/views/auth/login.blade.php` (desain kartu terpusat sesuai `DESIGN` §5.2, toggle tampil password).
- Daftarkan route di `routes/web.php` dengan `throttle:auth`.
- Pertahankan `session('url.intended')` jika tamu berpindah dari `/login` ke `/register`, sehingga setelah registrasi & verifikasi tetap diarahkan dengan mulus (`AUD-18`).

**Acceptance Criteria:**
- [ ] Login berhasil melakukan `session()->regenerate()` dan mengarahkan ke `url.intended` atau `/dashboard`.
- [ ] Tamu yang mengklik `/competitions/{id}` diarahkan ke `/login` dengan pesan kontekstual, lalu langsung masuk ke `/competitions/{id}` setelah login (`BR-27`).
- [ ] Akun dengan `is_active = false` ditolak masuk dengan pesan error jelas.
- [ ] Logout menghapus sesi secara penuh dan mengarahkan ke `/`.

**Verification:** Uji alur login, logout, akun diblokir, dan klik detail lomba dari Landing Page sebagai Guest.

---

#### TASK-015 — Lupa Kata Sandi, Reset Password & Pembatalan Sesi Lama
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell
- Dependencies: TASK-012, TASK-014

**Description:** Mengimplementasikan fitur Lupa Kata Sandi dan Reset Password (`password.request`, `password.email`, `password.reset`, `password.update`) lengkap dengan pembatalan seluruh sesi lama pengguna secara aman.

**Scope:**
- Buat FormRequests: `app/Http/Requests/Auth/ForgotPasswordRequest.php`, `app/Http/Requests/Auth/ResetPasswordRequest.php` (`token`, `email`, `password` `confirmed|min:8|letters|numbers`).
- Buat `app/Http/Controllers/Auth/PasswordResetController.php` (`request`, `sendLink`, `resetForm`, `update`).
- Pada `update`: perbarui hash password, rotasi `remember_token`, set `password_changed_at = now()` (sehingga `EnsureAccountActive` langsung membatalkan semua sesi lama di perangkat lain — `AUD-16`), dan hapus sesi lama di tabel `sessions` bila memakai driver `database`.
- Buat Blade views: `resources/views/auth/forgot-password.blade.php`, `resources/views/auth/reset-password.blade.php`.
- Daftarkan 4 route di `routes/web.php` dengan `guest` & `throttle:auth`.

**Acceptance Criteria:**
- [ ] Tautan reset password dikirim ke email terdaftar dan token hanya dapat dipakai satu kali.
- [ ] Setelah reset password, login dengan password lama gagal dan seluruh sesi aktif perangkat lain langsung dibatalkan.
- [ ] Password tidak pernah muncul di log maupun response (`SR-07`).

**Verification:** Uji alur forgot/reset password melalui `MAIL_MAILER=log` dan pastikan sesi lama ter-logout pada request berikutnya.

---

#### TASK-016 — App Layout Dinamis per Peran (`layouts/app.blade.php`), `DashboardRedirectController` & Dashboard Awal 3 Peran
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell
- Dependencies: TASK-012, TASK-014

**Description:** Membangun kerangka aplikasi internal `layouts/app.blade.php` (Sidebar kiri dinamis 7 menu Mahasiswa / 6 menu Dosen / 6 menu Admin, Topbar Notifikasi & Avatar, Bottom Nav Mobile) serta `DashboardRedirectController` dan tampilan Dashboard awal untuk masing-masing peran.

**Scope:**
- Modifikasi `resources/views/layouts/app.blade.php`:
  - Sidebar desktop `w-64` sesuai Peta Menu `PRD` §6.12 & `DESIGN` §4.2 (item aktif pill `#16A34A`, kartu mini progress kelengkapan profil khusus Mahasiswa).
  - Topbar `h-16` berisi breadcrumb, dropdown Notifikasi (placeholder data awal hingga Fase 6/9), dan dropdown Avatar (`Profil Saya`, `Kembali ke Landing Page`, `Keluar`).
  - Bottom Navigation Bar mobile untuk Mahasiswa & Dosen, serta drawer Topbar untuk Admin.
  - Komponen `<x-toast />`.
- Buat `app/Http/Controllers/DashboardRedirectController.php` (`GET /dashboard` → redirect ke `student.dashboard`, `lecturer.dashboard`, atau `admin.dashboard`).
- Buat kerangka awal controller & views dashboard:
  - `app/Http/Controllers/Student/DashboardController.php` + `resources/views/student/dashboard.blade.php` (Welcome Banner, peringatan amber jika profil `< 70%`, ringkasan status).
  - `app/Http/Controllers/Lecturer/DashboardController.php` + `resources/views/lecturer/dashboard.blade.php` (kerangka awal Portal Dosen).
  - `app/Http/Controllers/Admin/DashboardController.php` + `resources/views/admin/dashboard.blade.php` (kerangka awal Panel Admin).
- Daftarkan route `dashboard`, `student.dashboard`, `lecturer.dashboard`, `admin.dashboard` di `routes/web.php`.

**Acceptance Criteria:**
- [ ] `GET /dashboard` otomatis mengarahkan setiap peran ke dashboard masing-masing.
- [ ] Sidebar menampilkan tepat 7 menu Mahasiswa, 6 menu Dosen, atau 6 menu Admin sesuai `PRD` §6.12.
- [ ] Non-pemilik peran menerima `403 Forbidden` saat mengakses dashboard peran lain.
- [ ] Responsif di desktop dan mobile (`>= 360px`).

**Verification:** Login sebagai akun demo Mahasiswa, Dosen, dan Admin, lalu cek navigasi sidebar, topbar, dan pembatasan akses lintas peran.

---

#### TASK-017 — Feature Test Modul Autentikasi, Verifikasi Email, Akun Nonaktif & Smart Redirect
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 2 — Autentikasi, Verifikasi Email, Reset Password & App Shell
- Dependencies: TASK-013, TASK-014, TASK-015, TASK-016

**Description:** Menulis suite Feature Test komprehensif untuk seluruh alur autentikasi, verifikasi email, reset password, rate limit, blokir akun, dan Smart Redirect (`BR-27`).

**Scope:**
- Buat test files di `tests/Feature/Auth/`:
  - `RegisterAndVerificationTest.php` (register valid, duplikat email/NIM, verifikasi signed link, penolakan mutasi sebelum verifikasi `AC-02.2`).
  - `LoginAndSmartRedirectTest.php` (login valid, kredensial salah, rate limit `429`, blokir `is_active = false`, `BR-27` intended redirect ke `/competitions/{id}`, logout).
  - `PasswordResetTest.php` (kirim link, reset password, invalidasi sesi lama).
  - `RoleDashboardAccessTest.php` (redirect `/dashboard` per role + penolakan `403` lintas role).

**Acceptance Criteria:**
- [ ] Seluruh skenario `SRS-FR-02`, `AC-01.3`, `AC-02.1`, `AC-02.2`, dan `BR-27` memiliki test otomatis.
- [ ] 100% test di `tests/Feature/Auth/` lulus pada PostgreSQL test database.

**Verification:** Jalankan `php artisan test tests/Feature/Auth`.

---

## Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%`

#### TASK-018 — Implementasi `ProfileCompletionService` (Rumus SRS §4.1) & Unit Test
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%`
- Dependencies: TASK-009

**Description:** Mengimplementasikan layanan perhitungan persentase kelengkapan profil mahasiswa `0–100%` persis sesuai bobot `SRS` §4.1 (`20 + 25 + 20 + 10 + 10 + 5 + 5 + 5`) dan pembaruan otomatis kolom `student_profiles.profile_completion`.

**Scope:**
- Buat `app/Services/ProfileCompletionService.php`:
  - Metode `calculate(User $user): array` mengembalikan `percentage` (`0–100`), rincian komponen terpenuhi/belum terpenuhi (untuk ditampilkan di meteran UI), dan boolean `is_completed` (`>= config('teammatch.profile_completion_min')`).
  - Metode `recalculateAndSave(User $user): int` untuk memperbarui `student_profiles.profile_completion`.
  - Pastikan perhitungan Bio & Foto (`+2.5%` masing-masing, dibulatkan rapi sehingga total maksimal tepat `100%`).
- Buat `tests/Unit/Services/ProfileCompletionServiceTest.php` menguji seluruh kombinasi bobot (0%, 20%, 65%, 70%, 75%, bio saja, foto saja, 100%).

**Acceptance Criteria:**
- [ ] Mahasiswa dengan `nim`, `prodi`, `semester`, ≥ 1 skill, ≥ 1 minat, dan `availability_status` terisi memperoleh tepat `75%` (lulus ambang `70%`).
- [ ] Seluruh 8 komponen sesuai tabel `SRS` §4.1 dan menghasilkan skor di rentang `0–100` integer.
- [ ] Semua Unit Test lulus 100%.

**Verification:** Jalankan `php artisan test tests/Unit/Services/ProfileCompletionServiceTest.php`.

---

#### TASK-019 — Update Data Diri Profil & Upload/Hapus Foto Aman (`SR-08`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%`
- Dependencies: TASK-018, TASK-016

**Description:** Mengimplementasikan `Student\ProfileController` untuk menampilkan halaman profil, memperbarui data diri mahasiswa, serta mengunggah/menghapus foto profil aman (`SR-08`: validasi MIME aktual, maks. 2 MB, nama file UUID, hapus foto lama).

**Scope:**
- Buat FormRequests:
  - `app/Http/Requests/Student/UpdateProfileRequest.php` (`prodi`, `semester` 1–14, `bio` maks. 1000, `availability_status` enum, `availability_description` maks. 500, `experience` maks. 2000, `portfolio_url` `nullable|url:http,https|max:255` — `AUD-20`).
  - `app/Http/Requests/Student/UploadProfilePhotoRequest.php` (`photo`: `required|file|mimetypes:image/jpeg,image/png,image/webp|max:2048`).
- Buat `app/Http/Controllers/Student/ProfileController.php` (`edit`, `update`, `uploadPhoto`, `deletePhoto`).
  - Panggil `ProfileCompletionService::recalculateAndSave()` pada setiap mutasi.
  - Simpan foto di `local` private disk (`storage/app/private/avatars/<uuid>.<ext>`), hapus file lama dari storage, dan sajikan lewat route controller terautentikasi `GET /avatars/{user}` (`auth`, `active`, `Cache-Control: private, max-age=3600`) (`DEC-04 APPROVED`).
- Daftarkan route `student.profile.edit`, `update`, `photo.store`, `photo.destroy`, dan `avatars.show` (`GET /avatars/{user}`) di `routes/web.php` (`ROUTES_CONTRACT` §2.4 + `DEC-04`).

**Acceptance Criteria:**
- [ ] Validasi menolak file non-gambar, MIME palsu (mis. PHP/HTML diubah jadi `.jpg`), dan ukuran `> 2 MB`.
- [ ] Foto tersimpan menggunakan nama acak UUID dan foto lama terhapus saat diganti/dihapus.
- [ ] `portfolio_url` menolak skema non-HTTP(S) seperti `javascript:`.
- [ ] `profile_completion` otomatis dihitung ulang setiap kali profil atau foto diperbarui.

**Verification:** Uji upload, ganti, hapus foto, dan update profil lewat browser serta Feature Test di `TASK-022`.

---

#### TASK-020 — Bulk Sync Keahlian, Minat & Jadwal Ketersediaan Anti-Overlap
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%`
- Dependencies: TASK-018, TASK-016

**Description:** Mengimplementasikan `Student\ProfileAttributeController` untuk sinkronisasi massal Skills (+ level), Interests, dan Jadwal Ketersediaan per hari dengan validasi ketat anti-overlap pada hari yang sama serta auto-recalculate `profile_completion`.

**Scope:**
- Buat FormRequests:
  - `app/Http/Requests/Student/SyncSkillsRequest.php` (`skills.*.skill_id` `exists:skills,id`, `skills.*.level` `Rule::enum(SkillLevel::class)`).
  - `app/Http/Requests/Student/SyncInterestsRequest.php` (`interest_ids.*` `exists:interests,id`).
  - `app/Http/Requests/Student/SyncAvailabilitiesRequest.php` (`day` `Rule::enum(DayOfWeek::class)`, `start_time` `date_format:H:i`, `end_time` `date_format:H:i|after:start_time`, ditambah custom validation rule melarang overlap dua slot pada hari yang sama).
- Buat `app/Http/Controllers/Student/ProfileAttributeController.php` (`syncSkills`, `syncInterests`, `syncAvailabilities`) dalam `DB::transaction()` + panggil `ProfileCompletionService::recalculateAndSave()`.
- Daftarkan route `student.profile.skills.sync`, `interests.sync`, `availabilities.sync` di `routes/web.php`.

**Acceptance Criteria:**
- [ ] Bulk sync skill menyimpan level (`BEGINNER`/`INTERMEDIATE`/`ADVANCED`) dan menghapus skill yang tidak dipilih.
- [ ] Bulk sync jadwal menolak slot dengan `end_time <= start_time` maupun dua slot bertumpuk di hari yang sama (mis. `18:00–20:00` dan `19:30–21:00`).
- [ ] Setiap sinkronisasi otomatis memperbarui `profile_completion` dan (nantinya di Fase 7) meng-invalidasi cache rekomendasi user.

**Verification:** Uji sync skills, interests, dan skenario jadwal valid/overlap lewat Feature Test di `TASK-022`.

---

#### TASK-021 — UI Halaman `Profil Saya` & Meteran Kelengkapan Profil di Sidebar
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%`
- Dependencies: TASK-019, TASK-020

**Description:** Membangun tampilan halaman `student/profile.blade.php` lengkap dengan meteran kelengkapan profil (menampilkan daftar komponen yang belum terisi), form data diri & foto, pemilih skill + level, chip toggle minat, dan grid jadwal dinamis Alpine.js, serta memperbarui meteran mini di sidebar `layouts/app.blade.php`.

**Scope:**
- Buat `resources/views/student/profile.blade.php` mengikuti `DESIGN_TeamMatch.md` §5.3:
  - Progress bar kelengkapan profil `0–100%` (hijau `>= 70%`, amber `< 70%`) + checklist poin yang belum terpenuhi.
  - Seksi Data Diri, Upload/Hapus Foto (pratinjau), Status & Keterangan Ketersediaan, Pengalaman & Portofolio.
  - Seksi Keahlian (multi-pilih + dropdown level).
  - Seksi Minat (chip toggle multi-pilih).
  - Seksi Jadwal Ketersediaan (tambah/hapus baris hari + `start_time` + `end_time` dengan Alpine.js).
- Update komponen progress bar mini di `resources/views/layouts/app.blade.php` agar menampilkan persentase nyata dari profil Mahasiswa yang login.

**Acceptance Criteria:**
- [ ] Seluruh 4 form (Profil, Foto, Skills, Interests, Availabilities) menampilkan error validasi per field dan mempertahankan `old()` input.
- [ ] Meteran kelengkapan profil di halaman profil dan sidebar langsung mencerminkan persentase terbaru setelah simpan.
- [ ] Tampilan rapi dan responsif di desktop maupun mobile.

**Verification:** Uji interaksi seluruh bagian halaman `/student/profile` dan cek pembaruan progress bar di sidebar.

---

#### TASK-022 — Feature Test Profil Mahasiswa, Upload Foto `SR-08`, Validasi Anti-Overlap & Guard `< 70%`
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 3 — Profil Mahasiswa & Guard Kelengkapan `>= 70%`
- Dependencies: TASK-019, TASK-020, TASK-021

**Description:** Menulis suite Feature Test untuk seluruh fitur Profil Mahasiswa, keamanan upload foto (`SR-08`), validasi jadwal anti-overlap, serta penegakan guard middleware `profile.completed` (`< 70%`).

**Scope:**
- Buat `tests/Feature/Student/ProfileTest.php`:
  - Update data diri, validasi `portfolio_url` non-HTTP(S) ditolak.
  - Upload foto valid (`Storage::fake()`), hapus foto lama saat diganti, tolak file palsu / `> 2 MB`.
  - Bulk sync skills, interests, dan availabilities (valid, `end_time <= start_time`, overlap di hari sama ditolak `422`).
  - Uji `AC-03.1` & `AC-03.2`: user dengan `profile_completion = 65%` dialihkan dari rute ber-middleware `profile.completed` ke `student.profile.edit` dengan flash `warning`; setelah melengkapi menjadi `>= 70%`, akses diizinkan.

**Acceptance Criteria:**
- [ ] Seluruh skenario `SRS-FR-03`, `AC-03.1`, `AC-03.2`, dan `SR-08` terverifikasi otomatis.
- [ ] Semua test di `tests/Feature/Student/ProfileTest.php` lulus 100%.

**Verification:** Jalankan `php artisan test tests/Feature/Student/ProfileTest.php`.

---

## Fase 4 — Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim

#### TASK-023 — Implementasi `CompetitionDuplicateService` (Normalisasi, `pg_trgm`, Blokir Duplikat `BR-22` & Limit 3/Hari `SR-09`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 4 — Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim
- Dependencies: TASK-009

**Description:** Membangun layanan inti deteksi duplikat kompetisi menggunakan normalisasi teks & URL, pencarian trigram PostgreSQL `pg_trgm` (maks. 5 hasil, `OPEN` di atas), pengecekan duplikat persis pada lomba `OPEN`, serta pengecekan batas unggah harian mahasiswa (`3/24 jam`).

**Scope:**
- Buat `app/Services/CompetitionDuplicateService.php`:
  - `normalizeName(string $name): string` (lowercase, hapus tanda baca, ringkas spasi ganda).
  - `normalizeGuideUrl(?string $url): ?string` (trim, lowercase host, hapus `http(s)://`, `www.`, trailing `/`, buang parameter `utm_*`/`fbclid`/`gclid`, dan urutkan sisa query — `DEC-11 APPROVED`).
  - `suggestSimilar(string $query, int $limit = 5): Collection` (query PostgreSQL `pg_trgm`: `normalized_name % :q OR normalized_name ILIKE :prefix`, urut `status = 'OPEN'` dulu lalu `similarity DESC`, sertakan `open_teams_count`).
  - `findExactOpenDuplicate(string $name, ?string $guideUrl, ?int $ignoreCompetitionId = null): ?Competition` (`BR-22`, `BR-23` — abaikan kompetisi `CLOSED`).
  - `hasReachedDailyLimit(User $user): bool` (khusus `UserRole::STUDENT`: cek jumlah unggahan dalam 24 jam terakhir `>= config('teammatch.student_daily_competition_limit')`).

**Acceptance Criteria:**
- [ ] Mengetik `"gem"` mengembalikan `"GEMASTIK 2026"` dengan urutan lomba `OPEN` di atas `CLOSED` (maks. 5 hasil).
- [ ] Input `"  gemastik 2026 "` atau URL panduan sama mendeteksi duplikat persis pada lomba `OPEN` dan mengembalikan ID kompetisi eksisting.
- [ ] Lomba berstatus `CLOSED` tidak dianggap duplikat pemblokir (`BR-23`).
- [ ] Mahasiswa dengan 3 unggahan dalam 24 jam terakhir terdeteksi mencapai batas (`SR-09`), sedangkan Dosen & Admin tidak dibatasi.

**Verification:** Uji metode service lewat Unit & Feature Test di `TASK-026`.

---

#### TASK-024 — `CompetitionPolicy` (`BR-24`), FormRequests & `CompetitionController`
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 4 — Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim
- Dependencies: TASK-012, TASK-023

**Description:** Mengimplementasikan otorisasi kompetisi (`CompetitionPolicy`), validasi input, dan `CompetitionController` untuk katalog 2 tab, saran live JSON internal, CRUD kompetisi (dengan auto-verifikasi Dosen/Admin & redirect duplikat), serta halaman detail kompetisi + filter daftar tim (`BR-25`).

**Scope:**
- Buat `app/Policies/CompetitionPolicy.php` (`BR-24`: `update`/`delete` diizinkan untuk Admin kapan saja, atau `created_by === $user->id` HANYA jika `teams()->count() === 0`).
- Buat FormRequests: `app/Http/Requests/Competition/StoreCompetitionRequest.php` dan `UpdateCompetitionRequest.php` (`name`, `organizer`, `competition_type`, `description`, `registration_end` wajib setelah `now()` setelah konversi WIB → UTC, `location`, `guide_url` `nullable|url:http,https|max:255`).
- Buat `app/Http/Controllers/CompetitionController.php`:
  - `index`: 2 tab `OPEN` & `CLOSED` + pencarian + pagination.
  - `checkDuplicate` (`GET /competitions/check-duplicate?q=`): JSON internal sesuai `ROUTES_CONTRACT` §4.1 (minimum `q >= 3` huruf).
  - `create`, `store`: cek limit 3/hari mahasiswa, cek exact duplicate `OPEN` (redirect ke `competitions.show` + flash `info`), simpan `normalized_name` & `normalized_guide_url`, set `is_verified = true` otomatis untuk Admin/Dosen, tangani race condition `UniqueConstraintViolationException` dengan redirect ke lomba eksisting.
  - `show`: detail lomba + daftar tim terdaftar (default `OPEN`, filter `role_name`, `skill_id`, `interest_id`, `has_slot`, tanpa PII `SR-03`) (`BR-25`).
  - `edit`, `update`, `destroy`: lindungi dengan `CompetitionPolicy`.
- Daftarkan 8 route kompetisi pada `routes/web.php` sesuai `ROUTES_CONTRACT` §2.5 (hapus placeholder dari Fase 0).

**Acceptance Criteria:**
- [ ] Mahasiswa/Dosen hanya dapat edit/hapus kompetisi miliknya bila `teams_count == 0` (`BR-24`); Admin dapat edit/hapus semua kompetisi.
- [ ] Unggahan Dosen/Admin otomatis `is_verified = true`; unggahan Mahasiswa `is_verified = false`.
- [ ] Duplikat persis lomba `OPEN` mengalihkan user ke halaman kompetisi eksisting dengan flash `info` (`ROUTES_CONTRACT` §5).
- [ ] `GET /competitions/check-duplicate` mengembalikan struktur JSON persis sesuai `ROUTES_CONTRACT` §4.1.

**Verification:** Uji seluruh rute lewat browser dan Feature Test di `TASK-026`.

---

#### TASK-025 — UI Katalog 2 Tab, Form Unggah + Komponen `competition-duplicate-box`, & Detail Kompetisi + Daftar Tim (`BR-25`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 4 — Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim
- Dependencies: TASK-002, TASK-016, TASK-024

**Description:** Membangun komponen Alpine.js `competition-duplicate-box` serta 3 halaman Blade untuk katalog kompetisi 2 tab, form unggah/edit kompetisi, dan detail kompetisi + daftar tim tersedia.

**Scope:**
- Buat `resources/views/components/competition-duplicate-box.blade.php` (Alpine.js debounce `300 ms`, `fetch('/competitions/check-duplicate?q=...')` saat `q.length >= 3`, menampilkan daftar lomba mirip dengan lencana status + tombol `Buka Halaman Lomba →` + opsi lanjut buat baru).
- Buat `resources/views/competitions/index.blade.php` (Tab `Lomba Aktif OPEN` & Tab `Arsip CLOSED`, pencarian, tombol `+ Unggah Lomba`, pagination, empty state).
- Buat `resources/views/competitions/create.blade.php` & `resources/views/competitions/edit.blade.php` (form ringkas cukup isi Batas Akhir Pendaftaran dalam WIB, integrasi `competition-duplicate-box`).
- Buat `resources/views/competitions/show.blade.php` (header info lengkap lomba, lencana `✓ Terverifikasi`, deadline WIB, link panduan, tombol edit/hapus kondisional sesuai Policy, tombol pintasan `+ Buat Tim di Lomba Ini` & `Rekomendasi Tim Saya`, serta daftar tim tersedia + panel filter posisi/skill/minat/slot kosong).

**Acceptance Criteria:**
- [ ] Mengetik ≥ 3 huruf di input Nama Lomba menampilkan dropdown saran live tanpa reload halaman.
- [ ] Katalog memisahkan lomba `OPEN` dan arsip `CLOSED` dengan jelas.
- [ ] Detail lomba menampilkan daftar tim dan filter fungsional tanpa kebocoran PII (`SR-03`).

**Verification:** Uji interaktif di browser (desktop & mobile), termasuk mengetik `"gem"` pada form unggah lomba.

---

#### TASK-026 — Unit & Feature Test Modul Kompetisi (Live Suggest, Duplikat, Rate Limit 3/Hari & Otorisasi Pengunggah)
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 4 — Kompetisi, Saran Live Anti-Duplikat & Detail Lomba + Daftar Tim
- Dependencies: TASK-024, TASK-025

**Description:** Menulis suite Unit & Feature Test untuk memverifikasi normalisasi, pencarian trigram live, pemblokiran duplikat persis, batas 3 lomba/hari mahasiswa, verifikasi otomatis Dosen/Admin, dan kebijakan edit/hapus `BR-24`.

**Scope:**
- Buat `tests/Unit/Services/CompetitionDuplicateServiceTest.php` (normalisasi nama & URL).
- Buat `tests/Feature/CompetitionTest.php`:
  - `AC-04.1`: `GET /competitions/check-duplicate?q=gem` mengembalikan GEMASTIK 2026 (`OPEN` di atas `CLOSED`).
  - `AC-04.2`: simpan `"  gemastik 2026 "` atau `guide_url` sama saat `OPEN` ditolak/diarahkan ke lomba eksisting; saat `CLOSED` diizinkan (`BR-23`).
  - `AC-04.3`: pengunggah ditolak `403` saat edit/hapus begitu ada 1 tim terdaftar; Admin tetap diizinkan.
  - `AC-04.4`: mahasiswa ditolak saat unggah lomba ke-4 dalam 24 jam.
  - Uji auto-verified untuk Dosen/Admin vs unverified untuk Mahasiswa, dan filter daftar tim pada `competitions.show`.

**Acceptance Criteria:**
- [ ] Seluruh `AC-04.1`–`AC-04.4`, `BR-22`–`BR-25`, dan `SR-09` (limit harian) lulus 100%.

**Verification:** Jalankan `php artisan test tests/Unit/Services/CompetitionDuplicateServiceTest.php tests/Feature/CompetitionTest.php`.

---

## Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim

#### TASK-027 — `TeamPolicy`, FormRequests & `TeamController` (CRUD Tim, Transaksi Buat Tim, Status & Bubarkan Tim)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim
- Dependencies: TASK-012, TASK-024

**Description:** Mengimplementasikan `TeamPolicy` (`SR-02`, `SR-05`, `BR-11`), validasi ketat, dan `TeamController` untuk halaman `Tim Saya`, pembuatan tim 2 langkah secara transaksional (`BR-01`, `BR-02`), detail tim internal, pembaruan info/minat/jadwal tim, pengubahan status (`OPEN`/`CLOSED`/`COMPLETED`), dan pembubaran tim solo (`BR-15`).

**Scope:**
- Buat `app/Policies/TeamPolicy.php` (verifikasi `leader_id === $user->id` untuk kelola/ubah/bubarkan tim, dan keanggotaan aktif untuk `view` pada `/teams/{team}` — `AUD-18`).
- Buat FormRequests: `StoreTeamRequest`, `UpdateTeamRequest`, `UpdateTeamStatusRequest` di `app/Http/Requests/Team/`.
- Buat `app/Http/Controllers/TeamController.php`:
  - `myTeams`: daftar tim aktif & riwayat `COMPLETED` milik mahasiswa.
  - `create`, `store`: validasi kompetisi `OPEN`, cek `BR-01` (belum aktif di tim lain pada lomba sama), dalam `DB::transaction()` buat `teams` (`initial_status` `OPEN`/`CLOSED`), buat `team_members` (`ACTIVE`, `role_name = 'Leader'` — `BR-02`), simpan `team_interests`, `team_availabilities`, `team_requirements` + `team_requirement_skills`, dan buat `conversations` + masukkan ketua ke `conversation_members`.
  - `show`: detail tim untuk anggota/ketua (support `?tab=`).
  - `update`: update info tim, minat, dan jadwal tim (anti-overlap).
  - `updateStatus`: saklar `OPEN` ↔ `CLOSED` (`BR-10`: hanya boleh `OPEN` jika `active_members < max_members` dan lomba `OPEN`), atau tandai `COMPLETED` (hanya saat kompetisi `CLOSED`, pertahankan `team_members.status = ACTIVE` sebagai arsip, kunci rekrutmen, dan otomatis batalkan seluruh pending requests pada tim tersebut — `DEC-02 APPROVED`).
  - `destroy`: bubarkan tim hanya jika anggota aktif == 1 (ketua sendirian, `BR-15`), otomatis batalkan seluruh `join_requests`, `invitations`, dan `advisor_requests` `PENDING`.
- Daftarkan 7 route `TeamController` di `routes/web.php` (`ROUTES_CONTRACT` §2.7).

**Acceptance Criteria:**
- [ ] Membuat tim otomatis mendaftarkan ketua sebagai anggota aktif pertama (`BR-02`) dan membuat ruang chat tim + peserta ketua.
- [ ] Mahasiswa yang sudah aktif di tim lain pada lomba sama ditolak membuat tim baru (`BR-01`).
- [ ] Tim dengan `initial_status = CLOSED` tersimpan dan tidak muncul pada pencarian/rekomendasi `OPEN`.
- [ ] Ketua tidak dapat membubarkan tim jika masih ada anggota aktif lain (`BR-15`).

**Verification:** Uji seluruh aksi `TeamController` lewat Feature Test di `TASK-031`.

---

#### TASK-028 — Manajemen Posisi/Skill (`TeamRequirementController`) & Aksi Keanggotaan (`TeamMemberController`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim
- Dependencies: TASK-027

**Description:** Mengimplementasikan CRUD posisi kebutuhan tim (mis. Frontend/Backend + kuota + skill) serta aksi keanggotaan (keluarkan anggota, *Self-Leave* `BR-14`, dan alihkan jabatan ketua `BR-15`).

**Scope:**
- Buat FormRequests: `StoreTeamRequirementRequest`, `UpdateTeamRequirementRequest`, `TransferLeaderRequest`.
- Buat `app/Http/Controllers/TeamRequirementController.php` (`store`, `update`, `destroy` dengan `TeamPolicy` Ketua):
  - Validasi saat `update`/`destroy`: cegah menurunkan `quota` di bawah jumlah anggota aktif yang saat ini mengisi posisi tersebut (`AUD-11`), dan tangani posisi yang sedang dipakai dengan aman.
- Buat `app/Http/Controllers/TeamMemberController.php`:
  - `remove` (`DELETE /teams/{team}/members/{user}`): hanya Ketua, tidak boleh keluarkan diri sendiri, ubah status ke `REMOVED` (`left_at = now()`), keluarkan dari `conversation_members`, status `FULL` tidak otomatis jadi `OPEN` (`BR-10`), kirim notifikasi (disambungkan penuh di Fase 6).
  - `leave` (`POST /teams/{team}/leave`): hanya anggota biasa (bukan ketua, `BR-15`) dan hanya saat kompetisi `OPEN` (`BR-14`), ubah status ke `LEFT`, keluarkan dari `conversation_members`, status `FULL` tetap `FULL`.
  - `transferLeader` (`POST /teams/{team}/transfer-leader`): hanya Ketua, pindahkan `teams.leader_id` ke anggota aktif lain dalam `DB::transaction()`, perbarui `role_name` bila perlu, dan kirim notifikasi.
- Daftarkan 6 route di `routes/web.php` (`ROUTES_CONTRACT` §2.7).

**Acceptance Criteria:**
- [ ] Hanya Ketua Tim yang dapat menambah/mengedit/menghapus posisi, mengeluarkan anggota, dan mengalihkan jabatan ketua (`BR-11`, `SR-05`).
- [ ] Anggota biasa dapat keluar sendiri saat lomba `OPEN`, namun ditolak saat lomba `CLOSED` (`BR-14`).
- [ ] Mengeluarkan anggota atau self-leave dari tim `FULL` tetap menjaga status `FULL` (`AC-05.3`).
- [ ] Ketua tidak dapat `leave` selama masih ada anggota aktif lain tanpa `transferLeader` dulu (`AC-05.2`).

**Verification:** Jalankan Feature Test siklus hidup keanggotaan pada `TASK-031`.

---

#### TASK-029 — UI `Tim Saya`, Form Buat Tim 2 Langkah Alpine.js & Detail Tim (5 Tab Ketua / 1 Tab Anggota)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim
- Dependencies: TASK-002, TASK-016, TASK-027, TASK-028

**Description:** Membangun seluruh halaman antarmuka `Tim Saya`, wizard Buat Tim 2 langkah menggunakan Alpine.js, serta halaman Detail Tim adaptif (5 tab untuk Ketua Tim, 1 tab untuk Anggota Biasa) lengkap dengan modal konfirmasi aksi berisiko.

**Scope:**
- Buat `resources/views/student/my-teams.blade.php` (Tab `Tim Aktif`, Tab `Riwayat Selesai`, badge `Ketua Tim` vs `Anggota`, atau `empty-state` dengan tombol `Cari Tim` & `Buat Tim`).
- Buat `resources/views/teams/create.blade.php` (Alpine.js 2 langkah: Langkah 1 Info Tim, Kompetisi support `?competition_id=`, Minat, Jadwal, Pilihan `OPEN`/`CLOSED`; Langkah 2 Baris dinamis tambah/hapus Posisi FE/BE + Kuota + Multi-Skill).
- Buat `resources/views/teams/show.blade.php`:
  - Anggota Biasa: 1 tab `Ringkasan & Anggota` + tombol `Chat Tim` & `Keluar Tim` (pakai `confirm-modal`).
  - Ketua Tim: 5 tab (`Ringkasan & Anggota` dengan aksi Keluarkan/Alihkan Ketua/Tandai Selesai/Bubarkan, `Posisi & Pengaturan` + saklar `OPEN`/`CLOSED` + CRUD posisi/minat/jadwal, serta placeholder terstruktur untuk Tab 3 `Cari Kandidat`, Tab 4 `Lamaran & Undangan`, dan Tab 5 `Dosen Pembimbing` yang diisi di Fase 6–8).

**Acceptance Criteria:**
- [ ] Form Buat Tim 2 langkah mendukung tambah/hapus baris posisi secara dinamis dan mempertahankan input saat validasi gagal.
- [ ] Detail Tim menampilkan tepat 5 tab untuk Ketua Tim dan 1 tab untuk Anggota Biasa.
- [ ] Seluruh aksi destruktif/berisiko melewati `<x-confirm-modal>`.

**Verification:** Uji pembuatan tim, perubahan posisi, saklar status, keluar tim, alihkan ketua, dan bubarkan tim di browser.

---

#### TASK-030 — Halaman Detail Tim Publik Non-Anggota Tanpa PII (`GET /teams/{team}/public`)
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim
- Dependencies: TASK-027, TASK-029

**Description:** Membangun halaman detail tim bagi pengguna non-anggota (`GET /teams/{team}/public`) yang menampilkan informasi lengkap tim, sisa slot per posisi, keahlian, minat, jadwal, dan pembimbing tanpa membocorkan PII anggota (`SRS-FR-06`, `SR-03`), dilengkapi form/tombol `Gabung Tim`.

**Scope:**
- Buat `app/Http/Controllers/Student/ExploreTeamController.php` (metode `show(Team $team)` terlebih dahulu; metode `index` disempurnakan di Fase 7).
  - Pilih hanya kolom publik untuk ketua, anggota aktif, dan dosen pembimbing (dilarang memuat/mengirim `nim`, `email`, kontak).
  - Hitung sisa slot total dan sisa slot per `team_requirement`.
- Buat `resources/views/teams/public-show.blade.php` (tampilan publik rapi + tombol `Gabung Tim` dengan pemilih posisi target untuk Fase 6).
- Daftarkan route `teams.public.show` di `routes/web.php` (`ROUTES_CONTRACT` §2.6).

**Acceptance Criteria:**
- [ ] Non-anggota dapat melihat ringkasan tim, posisi terbuka, sisa slot, skill, minat, jadwal, dan info dosen pembimbing.
- [ ] Response HTML tidak mengandung `nim` atau `email` anggota mana pun (`AC-06.2`, `SR-03`).
- [ ] Non-anggota yang mengakses `/teams/{team}` (rute internal) ditolak `403` atau diarahkan aman sesuai `TeamPolicy`.

**Verification:** Uji akses `/teams/{team}/public` sebagai mahasiswa lain & cek tidak ada PII pada HTML response.

---

#### TASK-031 — Feature & IDOR Security Test Siklus Hidup Tim (`BR-01`, `BR-02`, `BR-10`, `BR-11`, `BR-14`, `BR-15`)
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 5 — Manajemen Tim (`Tim Saya`), Posisi FE/BE & Siklus Hidup Tim
- Dependencies: TASK-028, TASK-029, TASK-030

**Description:** Menulis suite Feature & Security/IDOR Test yang menguji seluruh aturan bisnis manajemen tim, siklus hidup status, hak akses ketua tim, dan privasi halaman publik tim.

**Scope:**
- Buat `tests/Feature/TeamManagementTest.php`:
  - Uji `BR-01` (tolak buat tim ke-2 di lomba sama), `BR-02` (ketua otomatis aktif + ruang chat terbentuk), `AC-05.1` (`initial_status = CLOSED`).
  - Uji `BR-10` (tolak `OPEN` saat penuh; `FULL` tetap `FULL` setelah anggota keluar `AC-05.3`).
  - Uji `BR-14` (self-leave berhasil saat `OPEN`, ditolak saat `CLOSED`; tandai `COMPLETED`).
  - Uji `BR-15` (ketua gagal keluar saat ada anggota lain `AC-05.2`, berhasil setelah `transferLeader`; solo leader berhasil bubarkan tim).
  - Uji IDOR (`BR-11`, `BR-12`, `SR-02`, `SR-05`): Ketua Tim B mencoba edit tim/posisi, ubah status, keluarkan anggota, atau bubarkan Tim A → semua `403`.
  - Uji `AC-06.2`: `/teams/{team}/public` tidak membocorkan `nim`/`email`.

**Acceptance Criteria:**
- [ ] 100% aturan `BR-01`, `BR-02`, `BR-10`–`BR-12`, `BR-14`, `BR-15`, dan `AC-05.1`–`AC-05.3` lulus otomatis.
- [ ] Seluruh percobaan IDOR lintas ketua tim mengembalikan `403 Forbidden`.

**Verification:** Jalankan `php artisan test tests/Feature/TeamManagementTest.php`.

---

## Fase 6 — Rekrutmen Anggota (`Join Request` & `Invitation`) & Notifikasi

#### TASK-032 — `NotificationService`, `NotificationPolicy`, `SendNotificationJob` & `NotificationController`
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 6 — Rekrutmen Anggota (`Join Request` & `Invitation`) & Notifikasi
- Dependencies: TASK-009, TASK-012

**Description:** Membangun infrastruktur notifikasi sistem pada tabel kustom `notifications` (simpan DB, dispatch async bila massal, kebijakan kepemilikan anti-IDOR, dan endpoint baca/tandai dibaca).

**Scope:**
- Buat `app/Services/NotificationService.php`: metode `send(User|int $user, string $type, string $title, string $message, array $data = []): Notification` dan `sendMany(...)` (terintegrasi broadcast `NotificationCreated` pada Fase 9).
- Buat `app/Jobs/SendNotificationJob.php` untuk pengiriman notifikasi background/massal via queue.
- Buat `app/Policies/NotificationPolicy.php` (`user_id === $user->id` — `AC-12.1`).
- Buat `app/Http/Controllers/NotificationController.php` (`index` terpaginasi + `unread_count`, `markRead` dukung redirect & JSON, `markAllRead`).
- Daftarkan 3 route notifikasi di `routes/web.php` (`ROUTES_CONTRACT` §2.10).

**Acceptance Criteria:**
- [ ] Notifikasi tersimpan ke tabel `notifications` dengan struktur `type`, `title`, `message`, `data JSONB`, `read_at`.
- [ ] User A menerima `403` saat mencoba membaca atau menandai dibaca notifikasi milik User B (`AC-12.1`).
- [ ] `markRead` dan `markAllRead` memperbarui `read_at` dan menurunkan `unread_count` secara akurat.

**Verification:** Uji pembuatan notifikasi, `markRead`, `markAllRead`, dan proteksi lintas user di `TASK-036`.

---

#### TASK-033 — `RecruitmentService` (Transaksi + `lockForUpdate()`, Auto-Cancel `BR-16`, Auto-Full `BR-09`, Validasi Posisi `BR-13`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 6 — Rekrutmen Anggota (`Join Request` & `Invitation`) & Notifikasi
- Dependencies: TASK-027, TASK-028, TASK-032

**Description:** Mengimplementasikan seluruh logika bisnis kritis rekrutmen (`JoinRequest` & `Invitation`) di dalam `RecruitmentService` dengan `DB::transaction()` + `Team::lockForUpdate()` guna mencegah *race condition* kuota (`BR-01`, `BR-05`, `BR-08`, `BR-09`, `BR-13`, `BR-16`).

**Scope:**
- Buat `app/Services/RecruitmentService.php`:
  - `createJoinRequest(User $student, Team $team, ?int $requirementId, ?string $message)`: validasi `profile_completion >= 70%`, lomba `OPEN`, tim `OPEN`, sisa slot `> 0`, bukan ketua (`BR-03`), belum `ACTIVE` di lomba sama (`BR-01`), tidak ada `PENDING` duplikat (`BR-04`), wajib `team_requirement_id` valid dengan slot kosong bila tim memiliki posisi (`BR-13`) atau default `'Anggota Umum'`, kirim notifikasi ke ketua.
  - `cancelJoinRequest`, `rejectJoinRequest` (kirim notifikasi).
  - `acceptJoinRequest(JoinRequest $request, User $leader)`: `DB::transaction()` + `Team::lockForUpdate()` → re-validasi `PENDING`, kuota tim (`BR-05`), kuota posisi, dan `BR-01` → insert `team_members` (`ACTIVE`) + `conversation_members` → **Auto-Cancel (`BR-16`)** seluruh `join_requests` & `invitations` `PENDING` lain milik pemohon di `competition_id` sama + notifikasi ketua tim terdampak → **Auto-Full (`BR-09`)** bila `active_members >= max_members` → notifikasi pemohon.
  - `createInvitation(User $leader, Team $team, User $receiver, ?int $requirementId, ?string $message, ?int $expiresInDays)`: verifikasi 4 komponen `SR-04`, `BR-06`, `BR-07` (`profile_completion >= 70%`, belum aktif di lomba sama), hitung `expires_at = min(now()->addDays($days), $competition->registration_end)`, notifikasi penerima.
  - `cancelInvitation`, `rejectInvitation`.
  - `acceptInvitation(Invitation $invitation, User $receiver)`: `DB::transaction()` + `Team::lockForUpdate()` → cek `expires_at` (jika lewat ubah `EXPIRED` & tolak `AC-08.2`), re-validasi kuota tim/posisi & `BR-08` → insert `team_members` & `conversation_members` → **Auto-Cancel (`BR-16`)** → **Auto-Full (`BR-09`)** → notifikasi ketua.
- Sambungkan notifikasi pada `TeamMemberController` (`remove`, `leave`, `transferLeader`) dari Fase 5 agar event `SRS-FR-12` lengkap.

**Acceptance Criteria:**
- [ ] Penerimaan `JoinRequest` & `Invitation` menggunakan `DB::transaction()` + `lockForUpdate()` pada baris `teams`.
- [ ] Saat diterima di Tim A, seluruh lamaran & undangan `PENDING` lain pada lomba yang sama otomatis `CANCELLED`, sedangkan yang di lomba berbeda tetap `PENDING` (`AC-07.3`).
- [ ] Status tim otomatis menjadi `FULL` tepat saat `active_members == max_members` (`BR-09`).
- [ ] Undangan yang lewat `expires_at` gagal diterima dan statusnya berubah menjadi `EXPIRED` (`AC-08.2`).

**Verification:** Jalankan test unit/feature & concurrency pada `TASK-036`.

---

#### TASK-034 — `JoinRequestPolicy`, `InvitationPolicy`, FormRequests, `JoinRequestController` & `InvitationController` (`SR-04`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 6 — Rekrutmen Anggota (`Join Request` & `Invitation`) & Notifikasi
- Dependencies: TASK-033

**Description:** Membangun Policy anti-IDOR, FormRequest validasi ketat, dan Controller untuk seluruh aksi `JoinRequest` dan `Invitation` sesuai `ROUTES_CONTRACT_TeamMatch.md` §2.8 & §5.

**Scope:**
- Buat `app/Policies/JoinRequestPolicy.php` (`cancel` hanya pemohon; `accept`/`reject` hanya Ketua Tim pemilik `team_id`).
- Buat `app/Policies/InvitationPolicy.php` (`create`/`cancel` hanya Ketua Tim `SR-04`; `accept`/`reject` hanya `receiver_id`).
- Buat FormRequests: `StoreJoinRequest`, `StoreInvitationRequest` (validasi `team_requirement_id` milik `team_id` yang sama, `message` maks. 500, `expires_in_days` 1–14).
- Buat `app/Http/Controllers/JoinRequestController.php` (`store`, `accept`, `reject`, `cancel`) dan `app/Http/Controllers/InvitationController.php` (`store`, `accept`, `reject`, `cancel`) menggunakan pola Blade PRG + pesan ramah standar `ROUTES_CONTRACT` §5.
- Daftarkan 8 route mutasi rekrutmen di `routes/web.php`.

**Acceptance Criteria:**
- [ ] Seluruh 8 rute rekrutmen dilindungi middleware (`auth`, `active`, `verified`, `role:student`, plus `profile.completed` pada `join-requests.store` dan `invitations.accept`) dan Policy eksplisit.
- [ ] Ketua Tim A ditolak `403` saat mencoba mengirim/membatalkan undangan atau menerima lamaran untuk Tim B (`AC-08.1`, `SR-04`).
- [ ] `team_requirement_id` lintas tim ditolak saat validasi.

**Verification:** Uji seluruh endpoint rekrutmen lewat Feature & IDOR test di `TASK-036`.

---

#### TASK-035 — `Student\RecruitmentPageController`, UI Halaman Rekrutmen, Integrasi Tab 4 Detail Tim & UI Notifikasi
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 6 — Rekrutmen Anggota (`Join Request` & `Invitation`) & Notifikasi
- Dependencies: TASK-029, TASK-030, TASK-032, TASK-034

**Description:** Membangun halaman `Rekrutmen` Mahasiswa (`Undangan Masuk` & `Lamaran Saya`), mengintegrasikan Tab 4 (`Lamaran & Undangan`) pada `teams/show.blade.php`, menambahkan tombol `Gabung Tim` + pemilih posisi pada detail tim publik, serta membangun dropdown & halaman daftar Notifikasi.

**Scope:**
- Buat `app/Http/Controllers/Student/RecruitmentPageController.php` (`index`: undangan masuk + sisa waktu & lamaran saya) dan daftarkan `GET /recruitment` (`recruitment.index`).
- Buat `resources/views/student/recruitment.blade.php` (Tab `Undangan Masuk` dengan sisa waktu + tombol `Terima`/`Tolak`; Tab `Lamaran Saya` dengan status + tombol `Batalkan`; empty state).
- Update `resources/views/teams/show.blade.php` Tab 4 (`Lamaran & Undangan`): tampilkan lamaran masuk (`Terima`/`Tolak`) & undangan terkirim (`Batalkan` + status/sisa waktu).
- Update `resources/views/teams/public-show.blade.php`: integrasikan modal/form `Gabung Tim` dengan pilihan posisi target yang masih memiliki slot kosong (atau *"Anggota Umum"*).
- Buat `resources/views/notifications/index.blade.php` dan aktifkan dropdown Notifikasi nyata + badge unread pada Topbar & Sidebar `layouts/app.blade.php`.

**Acceptance Criteria:**
- [ ] Mahasiswa dapat mengirim/membatalkan lamaran dan menerima/menolak undangan langsung dari antarmuka.
- [ ] Ketua Tim dapat meninjau lamaran masuk dan undangan terkirim pada Tab 4 Detail Tim.
- [ ] Dropdown Topbar & halaman `/notifications` menampilkan notifikasi milik sendiri + tombol `Tandai Dibaca` & `Tandai Semua Dibaca`.

**Verification:** Uji end-to-end alur rekrutmen dua arah di browser antara 2 akun mahasiswa demo.

---

#### TASK-036 — Feature, Concurrency & Anti-IDOR Test Modul Rekrutmen dan Notifikasi
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 6 — Rekrutmen Anggota (`Join Request` & `Invitation`) & Notifikasi
- Dependencies: TASK-034, TASK-035

**Description:** Menulis suite Feature, Concurrency, dan Anti-IDOR Test untuk seluruh siklus `JoinRequest`, `Invitation`, kuota tim/posisi, `Auto-Cancel`, `Auto-Full`, dan `Notification`.

**Scope:**
- Buat `tests/Feature/RecruitmentTest.php`:
  - Siklus lengkap `JoinRequest` (kirim, duplikat ditolak `AC-07.1`, batal, tolak, terima → auto-join chat, auto-full `BR-09`, auto-cancel lintas tim di lomba sama vs tidak cancel di lomba beda `AC-07.3`).
  - Siklus lengkap `Invitation` (kirim + `expires_at` terpotong `registration_end`, batal, tolak, terima, kedaluwarsa ditolak & jadi `EXPIRED` `AC-08.2`, cek `BR-06`/`BR-07`/`BR-08`).
  - Uji `BR-13` (posisi target wajib bila tim punya `team_requirements`, kuota posisi tidak boleh dilampaui).
  - Uji Concurrency/Quota Boundary (`AC-07.2`): simulasi 2 request accept untuk 1 slot terakhir (hanya 1 berhasil, yang kedua gagal karena kuota penuh).
  - Uji IDOR `SR-04` (`AC-08.1`): Ketua Tim A mengirim/menerima atas nama Tim B → `403`.
- Buat `tests/Feature/NotificationTest.php` (`AC-12.1`, list, markRead, markAllRead).

**Acceptance Criteria:**
- [ ] Seluruh `AC-07.1`–`AC-07.3`, `AC-08.1`–`AC-08.2`, `AC-12.1`, `BR-03`–`BR-09`, `BR-13`, `BR-16`, dan `SR-04` lulus 100%.

**Verification:** Jalankan `php artisan test tests/Feature/RecruitmentTest.php tests/Feature/NotificationTest.php`.

---

## Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter)

#### TASK-037 — Penyelarasan `RecommendationEngineInterface` & Implementasi `RuleBasedRecommendationService`
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter)
- Dependencies: TASK-009, TASK-027

**Description:** Menyeragamkan kontrak `RecommendationEngineInterface` (`DEC-06`), mengikatnya di `AppServiceProvider`, dan mengimplementasikan `RuleBasedRecommendationService` dengan rumus matematis 5 parameter (`SRS` §4.2: `40/25/20/10/5`, skor netral `50.0`, overlap menit jadwal, tie-breaker 4 tingkat, dan `reasons[]` deterministik).

**Scope:**
- Selaraskan signature `app/Contracts/RecommendationEngineInterface.php` ke Eloquent Model Binding (`Competition $competition`, `Team $team` — `DEC-06 APPROVED`) dan daftarkan binding ke `RuleBasedRecommendationService` di `app/Providers/AppServiceProvider.php`.
- Buat `app/Services/RuleBasedRecommendationService.php`:
  - Candidate Filtering SQL sesuai `PRD` §7.1 & `ARCHITECTURE` §5.1:
    - Mode A (`recommendTeamsForStudent`): kompetisi wajib `OPEN`, mahasiswa `profile_completion >= 70%`, hanya tim `OPEN` dengan `active_members < max_members` di kompetisi tersebut (jika mahasiswa belum aktif di lomba tersebut).
    - Mode B (`recommendStudentsForTeam`): kompetisi wajib `OPEN`, hanya mahasiswa `role = student`, `is_active = true`, `profile_completion >= 70%`, `availability_status != 'NOT_AVAILABLE'`, dan `NOT EXISTS` anggota `ACTIVE` di kompetisi sama.
  - Perhitungan 5 parameter dari `config('teammatch.recommendation.*')`:
    1. `S_skill` (gabungan `team_requirement_skills` pada posisi yang masih punya slot kosong, atau 1 `team_requirement_id` bila difilter pada Mode B; netral `50.0` jika `|R| = 0`; `user_skills.level` tampil di UI tanpa pengali skor sesuai rumus MVP `SRS` §4.2).
    2. `S_interest` (netral `50.0` jika `|I_T| = 0`).
    3. `S_avail` (overlap menit per slot hari sama / durasi slot tim, dirata-ratakan; netral `50.0` jika `D = 0`; `0.0` jika `D > 0` & mahasiswa belum isi jadwal).
    4. `S_exp` (`50` jika `experience` terisi + `50` jika `portfolio_url` terisi).
    5. `S_prodi` (`100.0` jika prodi sama dengan mayoritas anggota aktif tim — tie-breaker prodi ketua — selain itu `0.0`).
  - Sorting tie-breaker: `score DESC`, `skill_score DESC`, `availability_score DESC`, `updated_at DESC`.
  - Generate `breakdown` (5 angka) dan `reasons[]` deterministik yang tidak kosong (`AC-10.3`).

**Acceptance Criteria:**
- [ ] Seluruh bobot dan skor netral dibaca dari `config('teammatch.recommendation.*')` tanpa hardcode (`NFR-05`).
- [ ] Setiap item hasil selalu memiliki `score` (`0–100`, 2 desimal), `breakdown` (5 parameter), dan `reasons[]` tidak kosong (`AC-10.3`).
- [ ] Kompetisi `CLOSED` tidak menghasilkan rekomendasi baru; tim `FULL`/`CLOSED` tidak muncul di Mode A (`AC-10.2`); mahasiswa `NOT_AVAILABLE` atau sudah aktif di tim lain pada lomba sama tidak muncul di Mode B (`AC-10.1`).

**Verification:** Jalankan Unit Test perhitungan 5 parameter di `TASK-041`.

---

#### TASK-038 — Optimasi Anti-N+1, Caching Versioned/Redis (TTL 5 mnt) + Invalidation, & `PersistRecommendationHistoryJob`
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter)
- Dependencies: TASK-037

**Description:** Mengoptimalkan query rekomendasi dengan eager loading konstan (`4–6 query` — `NFR-02`), menerapkan caching ber-TTL 5 menit yang driver-agnostic (*versioned cache key* — `AUD-07`) beserta invalidasi otomatis saat profil/tim berubah, serta memindahkan penyimpanan histori `recommendations` ke background queue job.

**Scope:**
- Optimalkan query di `RuleBasedRecommendationService` menggunakan eager loading eksplisit (`with(['skills', 'interests', 'availabilities', 'studentProfile'])` & relasi tim) tanpa N+1.
- Implementasikan *versioned cache key* (`rec:teams:u:{userId}:v:{uVer}:c:{compId}:v:{cVer}` dan `rec:students:t:{teamId}:v:{tVer}:r:{reqId}`) dengan TTL `config('teammatch.recommendation.cache_ttl_seconds')` (300 detik) sehingga bekerja konsisten di Redis, Database, dan Array cache (`AUD-07`).
- Tambahkan helper invalidasi versi cache saat: profil/skill/minat/jadwal mahasiswa berubah (Fase 3), kebutuhan/minat/jadwal/status/anggota tim berubah (Fase 5 & 6).
- Buat `app/Jobs/PersistRecommendationHistoryJob.php` untuk bulk-insert hasil ke tabel `recommendations` secara async (`mode = 'rule_based'`, `algorithm_version` dari config).

**Acceptance Criteria:**
- [ ] Total SQL query per panggilan rekomendasi (saat cache miss) konstan `<= 6–8 query` meski jumlah tim/kandidat bertambah (bebas N+1).
- [ ] Cache hit mengembalikan hasil tanpa query ulang dan otomatis ter-invalidasi saat profil mahasiswa atau kebutuhan tim diubah.
- [ ] `PersistRecommendationHistoryJob` ter-dispatch dan menyimpan record lengkap (`score`, `breakdown`, `explanation`, `algorithm_version`) ke tabel `recommendations`.

**Verification:** Uji jumlah query (`DB::enableQueryLog()`), cache invalidation, dan `Queue::fake()` di `TASK-041`.

---

#### TASK-039 — UI & Controller `Cari Tim` (Mode A + Semua Tim Filter/Pagination) & Integrasi Tab 3 `Cari Kandidat` (Mode B)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter)
- Dependencies: TASK-030, TASK-035, TASK-037, TASK-038

**Description:** Melengkapi `Student\ExploreTeamController@index` (halaman `Cari Tim` dengan Tab *Rekomendasi Untukmu* Mode A & Tab *Semua Tim* berfilter lengkap) serta mengintegrasikan rekomendasi Mode B + tombol `Undang ke Tim` ke Tab 3 (`Cari Kandidat`) pada `TeamController@show` & `teams/show.blade.php`.

**Scope:**
- Lengkapi `app/Http/Controllers/Student/ExploreTeamController.php@index` (`GET /teams/explore`, `teams.explore`):
  - Tab **Rekomendasi Untukmu (Mode A):** pilih kompetisi `OPEN`, panggil `RecommendationEngineInterface::recommendTeamsForStudent()`, tampilkan kartu skor + breakdown + `reasons[]` (atau banner peringatan bila profil `< 70%`).
  - Tab **Semua Tim:** pencarian & filter `q`, `competition_id`, `role_name`, `skill_id`, `interest_id`, `prodi`, `status` (default `OPEN`), `has_slot`, pagination 12 item (`SRS-FR-06`).
- Buat `resources/views/student/explore-teams.blade.php` menggunakan komponen `team-card` & `empty-state`.
- Update `TeamController@show` & `resources/views/teams/show.blade.php` Tab 3 (`Cari Kandidat`): panggil `RecommendationEngineInterface::recommendStudentsForTeam()` dengan filter posisi (`team_requirement_id` FE/BE), tampilkan kartu kandidat (skor, alasan `✓`, skill + level, prodi — tanpa PII `nim`/`email` `SR-03`), dan modal/tombol `Undang ke Tim` yang langsung mengirim ke `POST /teams/{team}/invitations`.
- Daftarkan route `teams.explore` di `routes/web.php` (`ROUTES_CONTRACT` §2.6).

**Acceptance Criteria:**
- [ ] Mahasiswa dapat melihat rekomendasi tim (Mode A) per lomba `OPEN` lengkap dengan persentase kecocokan dan alasan `✓`.
- [ ] Tab `Semua Tim` mendukung seluruh parameter filter `SRS-FR-06` dan tidak menampilkan tim `CLOSED` secara default (`AC-06.1`).
- [ ] Ketua Tim pada Tab 3 (`Cari Kandidat`) dapat menyaring kandidat per posisi FE/BE dan langsung mengirim undangan (`Invitation`).
- [ ] Tidak ada `nim` atau `email` kandidat yang tampil pada daftar Mode B (`SR-03`).

**Verification:** Uji Mode A di `/teams/explore` dan Mode B + kirim undangan dari Tab 3 `/teams/{team}?tab=candidates`.

---

#### TASK-040 — Integrasi Widget Rekomendasi Teratas & Kompetisi Segera Tutup pada Dashboard Mahasiswa
- Status: NOT STARTED
- Priority: P2
- Phase: Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter)
- Dependencies: TASK-016, TASK-039

**Description:** Mengisi Dashboard Mahasiswa (`Student\DashboardController` & `student/dashboard.blade.php`) dengan data nyata berupa maks. 3 kartu Rekomendasi Tim Teratas, maks. 3 Kompetisi Segera Tutup, serta ringkasan status tim aktif dan rekrutmen sesuai `DESIGN_TeamMatch.md` §5.3.

**Scope:**
- Update `app/Http/Controllers/Student/DashboardController.php` & `resources/views/student/dashboard.blade.php`:
  - Grid kiri: maks. 3 Rekomendasi Tim Teratas (jika profil `>= 70%` dan ada kompetisi `OPEN`).
  - Grid kanan: maks. 3 Kompetisi `OPEN` dengan `registration_end` terdekat + ringkasan jumlah tim aktif, undangan masuk, dan lamaran pending.

**Acceptance Criteria:**
- [ ] Dashboard Mahasiswa menampilkan data nyata (bukan placeholder) dan memiliki empty state bersih bila belum ada lomba/rekomendasi.
- [ ] Banner peringatan amber tetap muncul jika `profile_completion < 70%`.

**Verification:** Login sebagai mahasiswa profil `< 70%` dan `>= 70%` lalu verifikasi isi `/student/dashboard`.

---

#### TASK-041 — Unit, Feature & Anti-N+1 Performance Test Mesin Rekomendasi Mode A & Mode B
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 7 — Mesin Rekomendasi Dua Arah (*Rule-Based* 5 Parameter)
- Dependencies: TASK-037, TASK-038, TASK-039

**Description:** Menulis suite Unit Test matematis (5 parameter, overlap menit jadwal, skor netral `50`, tie-breaker) serta Feature & Anti-N+1 Test untuk Mode A dan Mode B.

**Scope:**
- Buat `tests/Unit/Services/RuleBasedRecommendationServiceTest.php`:
  - Uji tepat setiap rumus: `S_skill`, `S_interest`, `S_avail` (overlap parsial menit antar beberapa slot di hari sama), `S_exp` (`0`/`50`/`100`), `S_prodi` (mayoritas & tie-breaker prodi ketua), skor netral `50.0` saat data tim kosong, total bobot `40/25/20/10/5`, dan 4 tingkat tie-breaker.
- Buat `tests/Feature/RecommendationTest.php`:
  - Uji `AC-10.1` (mahasiswa aktif di tim lain atau `NOT_AVAILABLE` atau profil `< 70%` tersaring keluar di Mode B).
  - Uji `AC-10.2` (tim `CLOSED`/`FULL` tersaring keluar di Mode A; kompetisi `CLOSED` ditolak).
  - Uji `AC-10.3` (`score`, `breakdown`, `reasons[]` tidak kosong) & `PersistRecommendationHistoryJob` ter-dispatch.
  - Uji Anti-N+1 (`DB::enableQueryLog()` konstan) dan cache invalidation saat profil/tim diupdate.

**Acceptance Criteria:**
- [ ] Seluruh kasus matematis 5 parameter & edge case lulus dengan presisi 2 desimal.
- [ ] Jumlah query rekomendasi terbukti konstan (bebas N+1) dan cache invalidation bekerja otomatis.

**Verification:** Jalankan `php artisan test tests/Unit/Services/RuleBasedRecommendationServiceTest.php tests/Feature/RecommendationTest.php`.

---

## Fase 8 — Direktori & Pengajuan Dosen Pembimbing + Portal Dosen

#### TASK-042 — Implementasi `AdvisorService` (`BR-17`–`BR-21`: Guard `min_members`, Lock Accept, Auto-Join Chat, Detach/Resign)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 8 — Direktori & Pengajuan Dosen Pembimbing + Portal Dosen
- Dependencies: TASK-027, TASK-032

**Description:** Membangun layanan bisnis `AdvisorService` untuk seluruh siklus pengajuan dan pembimbingan Dosen Pembimbing termasuk guard `min_members`, pembatasan 1 aktif & 1 `PENDING`, `lockForUpdate()` saat penerimaan, multi-tim dosen, auto-join ruang chat tim, serta pelepasan/mundur darurat.

**Scope:**
- Buat `app/Services/AdvisorService.php`:
  - `listAvailableLecturers(?string $search, ?string $prodi)`: direktori dosen (`role = lecturer`, `is_active = true`) lengkap dengan `prodi`, `expertise`, `advising_status`, dan `active_teams_count` (menghitung tim yang dibimbing dengan `status != COMPLETED`).
  - `createRequest(User $leader, Team $team, User $lecturer, string $message, ?int $expiresInDays)`: validasi kompetisi `OPEN`, `active_members_count >= team.min_members` (`BR-17`), `team.advisor_id === null`, belum ada `advisor_requests` `PENDING` (`BR-18`), dosen `advising_status === AVAILABLE`, hitung `expires_at = min(now()->addDays($days), $competition->registration_end)`, notifikasi dosen.
  - `cancelRequest(AdvisorRequest $request, User $leader)`: hanya saat `PENDING`, notifikasi dosen.
  - `acceptRequest(AdvisorRequest $request, User $lecturer)`: `DB::transaction()` + `Team::lockForUpdate()` → cek `PENDING`, belum `EXPIRED`, `team.advisor_id === null`, lomba `OPEN` → set `team.advisor_id = $lecturer->id`, tambah dosen ke `conversation_members` (`BR-20`), kirim notifikasi ke ketua + seluruh anggota aktif (dosen tetap boleh menerima multi-tim `BR-19`).
  - `rejectRequest(AdvisorRequest $request, User $lecturer, ?string $reason)`: simpan `rejection_reason` (maks. 300), kirim notifikasi ke ketua.
  - `detachByLeader(Team $team, User $leader)`: hanya saat kompetisi `OPEN` (`BR-21`), kosongkan `advisor_id`, keluarkan dosen dari `conversation_members`, notifikasi dosen.
  - `resignByLecturer(Team $team, User $lecturer, ?string $reason)`: saat `OPEN` alasan opsional; saat `CLOSED` **wajib** `reason` (mundur darurat `BR-21`); tolak jika tim sudah `COMPLETED`; kosongkan `advisor_id`, keluarkan dari `conversation_members`, notifikasi ketua & anggota.

**Acceptance Criteria:**
- [ ] Pengajuan ditolak jika `active_members < min_members` (`AC-09.1`), sudah ada pembimbing aktif, atau masih ada 1 pengajuan `PENDING` (`AC-09.2`).
- [ ] Saat diterima, dosen resmi tercatat di `teams.advisor_id` dan otomatis masuk `conversation_members` (`BR-20`).
- [ ] Satu dosen dapat menjadi pembimbing aktif di banyak tim sekaligus (`AC-09.3`, `BR-19`).
- [ ] Mundur dosen saat lomba `CLOSED` mewajibkan `reason` (`BR-21`).

**Verification:** Uji seluruh metode `AdvisorService` melalui Feature Test di `TASK-045`.

---

#### TASK-043 — `AdvisorRequestPolicy`, FormRequests, `AdvisorRequestController` & Integrasi Tab 5 `Dosen Pembimbing`
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 8 — Direktori & Pengajuan Dosen Pembimbing + Portal Dosen
- Dependencies: TASK-029, TASK-042

**Description:** Membangun Policy, FormRequests, dan `AdvisorRequestController` untuk aksi Ketua Tim & Dosen pada pengajuan pembimbing serta mengintegrasikan Direktori Dosen & status pengajuan pada Tab 5 (`Dosen Pembimbing`) di `teams/show.blade.php`.

**Scope:**
- Buat `app/Policies/AdvisorRequestPolicy.php` (`store`/`cancel`/`detach` hanya Ketua Tim; `accept`/`reject` hanya `lecturer_id`; `resign` hanya `team.advisor_id`).
- Buat FormRequests: `StoreAdvisorRequest` (`lecturer_id`, `message` min:10 max:1000, `expires_in_days` 1–14), `RejectAdvisorRequest` (`rejection_reason` nullable max:300), `ResignAdvisorRequest` (`reason` required saat kompetisi `CLOSED`).
- Buat `app/Http/Controllers/AdvisorRequestController.php` (`store`, `cancel`, `detachByLeader`, `accept`, `reject`, `resignByLecturer`).
- Update `TeamController@show` & `resources/views/teams/show.blade.php` Tab 5 (`Dosen Pembimbing`):
  - Tampilkan direktori dosen terintegrasi di Tab 5 dengan filter `q`/`prodi` (`DEC-08 APPROVED`), badge `Bersedia Membimbing` / `Penuh`, dan `active_teams_count`.
  - Tampilkan peringatan jika `active_members < min_members`, status pengajuan `PENDING` (+ tombol `Batalkan`), atau kartu Dosen Pembimbing aktif (+ tombol `Lepas Pembimbing` saat `OPEN` lewat `confirm-modal`).
- Daftarkan 6 route `AdvisorRequestController` di `routes/web.php` (`ROUTES_CONTRACT` §2.9).

**Acceptance Criteria:**
- [ ] Ketua Tim dapat mencari dosen, mengirim pengajuan, membatalkan pengajuan `PENDING`, dan melepas pembimbing saat lomba `OPEN`.
- [ ] Non-ketua atau dosen lain menerima `403` saat mencoba memanggil aksi lintas kepemilikan.

**Verification:** Uji Tab 5 di `/teams/{team}?tab=advisor` dan jalankan Feature Test di `TASK-045`.

---

#### TASK-044 — Portal Dosen Pembimbing (`Lecturer\*` Controllers & Blade Views 6 Menu)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 8 — Direktori & Pengajuan Dosen Pembimbing + Portal Dosen
- Dependencies: TASK-016, TASK-042, TASK-043

**Description:** Membangun seluruh halaman Portal Dosen Pembimbing (6 menu sesuai `PRD` §6.12 & `DESIGN` §5.4): Dashboard + saklar cepat ketersediaan, Pengajuan Bimbingan + modal alasan tolak, Tim Bimbingan (Aktif & Riwayat `COMPLETED`) + detail read-only & mundur, serta Profil Dosen.

**Scope:**
- Lengkapi `app/Http/Controllers/Lecturer/DashboardController.php` (metrik Pengajuan Masuk, Tim Aktif Dibimbing, saklar cepat `AVAILABLE` ↔ `FULL`).
- Buat `app/Http/Controllers/Lecturer/ProfileController.php` (`edit`, `update`: `prodi`, `expertise`, `advising_status`, `bio`) + `UpdateLecturerProfileRequest`.
- Buat `app/Http/Controllers/Lecturer/AdvisorController.php`:
  - `requests` (`GET /lecturer/advisor-requests`): daftar pengajuan masuk (`PENDING` + riwayat).
  - `teams` (`GET /lecturer/teams`): 2 tab `Sedang Dibimbing` & `Riwayat Selesai` (`COMPLETED`).
  - `showTeam` (`GET /lecturer/teams/{team}`): detail tim bimbingan *read-only* (verifikasi `team.advisor_id === auth()->id()`, tanpa tombol edit anggota/rekrutmen `BR-20`, tombol `Buka Chat Tim` & `Mundur dari Pembimbingan`).
- Buat Blade views di `resources/views/lecturer/`: `dashboard.blade.php`, `advisor-requests.blade.php` (modal alasan tolak opsional), `advised-teams.blade.php`, `team-show.blade.php` (modal mundur + wajib alasan saat `CLOSED`), `profile.blade.php`.
- Daftarkan 6 route portal dosen di `routes/web.php` (`ROUTES_CONTRACT` §2.9).

**Acceptance Criteria:**
- [ ] Dosen dapat mengubah status `Bersedia Membimbing` ↔ `Penuh` dari Dashboard maupun Profil Dosen.
- [ ] Dosen dapat menerima atau menolak pengajuan bimbingan (dengan alasan opsional) dan membimbing banyak tim sekaligus.
- [ ] Halaman detail tim bimbingan bersifat *read-only* (dosen tidak dapat mengedit posisi, anggota, atau rekrutmen — `BR-20`).

**Verification:** Login sebagai akun Dosen demo, uji terima/tolak pengajuan, lihat detail tim, ubah status, dan mundur bimbingan.

---

#### TASK-045 — Feature Test Pengajuan Dosen, Multi-Tim (`BR-19`), Auto-Join Chat (`BR-20`) & Pelepasan/Mundur (`BR-21`)
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 8 — Direktori & Pengajuan Dosen Pembimbing + Portal Dosen
- Dependencies: TASK-043, TASK-044

**Description:** Menulis suite Feature Test lengkap untuk alur Direktori Dosen, Pengajuan Bimbingan, Portal Dosen, dan seluruh aturan bisnis `BR-17`–`BR-21`.

**Scope:**
- Buat `tests/Feature/AdvisorTest.php`:
  - Uji `AC-09.1` (`min_members = 3`, anggota `2` → ditolak).
  - Uji `AC-09.2` (masih ada 1 `PENDING` → tolak pengajuan ke dosen kedua; tolak dosen berstatus `FULL`).
  - Uji `AC-09.3` (`BR-19`, `BR-20`): 1 dosen menerima 3 tim sekaligus, otomatis masuk 3 `conversation_members`, dan menerima `403` jika mencoba akses mutasi anggota/posisi tim.
  - Uji penolakan dengan `rejection_reason` → tim bisa langsung mengajukan ke dosen lain.
  - Uji `BR-21`: lepas oleh ketua (sukses saat `OPEN`, ditolak saat `CLOSED`), mundur oleh dosen (wajib `reason` saat `CLOSED`), dan beban `active_teams_count` berkurang saat tim ditandai `COMPLETED`.

**Acceptance Criteria:**
- [ ] Seluruh `AC-09.1`–`AC-09.3` dan `BR-17`–`BR-21` terverifikasi lulus 100%.

**Verification:** Jalankan `php artisan test tests/Feature/AdvisorTest.php`.

---

## Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis

#### TASK-046 — Instalasi & Konfigurasi Laravel Reverb, Laravel Echo, Pusher JS & `routes/channels.php`
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis
- Dependencies: TASK-012, TASK-027

**Description:** Menginstal dan mengonfigurasi server WebSocket `laravel/reverb` beserta client `laravel-echo` & `pusher-js`, serta menetapkan aturan otorisasi channel privat di `routes/channels.php`.

**Scope:**
- Install paket backend `laravel/reverb` (`composer require laravel/reverb` + `php artisan install:broadcasting` / konfigurasi `config/reverb.php`, `config/broadcasting.php`, update `bootstrap/app.php` `withBroadcasting()`).
- Install paket frontend `laravel-echo` dan `pusher-js` (`npm install laravel-echo pusher-js`).
- Buat `resources/js/echo.js` dan impor di `resources/js/app.js` (konfigurasi Reverb WebSocket dengan CSRF token sesi web).
- Buat `routes/channels.php`:
  - `conversation.{conversationId}`: izinkan hanya bila `$user->is_active === true` DAN user terdaftar di `conversation_members` untuk `conversationId` tersebut (`SR-02`).
  - `user.{userId}`: izinkan hanya bila `$user->is_active === true` DAN `(int) $user->id === (int) $userId`.
- Perbarui `.env.example` dengan variabel `REVERB_*` dan `VITE_REVERB_*`.

**Acceptance Criteria:**
- [ ] `php artisan reverb:start` dapat berjalan tanpa error konfigurasi dan `npm run build` mem-bundle `laravel-echo` + `pusher-js`.
- [ ] Otorisasi channel menolak pengguna non-anggota tim dan pengguna nonaktif (`is_active = false`).

**Verification:** Jalankan `npm run build`, uji startup `php artisan reverb:start`, dan verifikasi callback `routes/channels.php` di `TASK-050`.

---

#### TASK-047 — `ConversationPolicy`, Events (`MessageSent`, `NotificationCreated`) & `ChatController`
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis
- Dependencies: TASK-032, TASK-046

**Description:** Mengimplementasikan kebijakan akses percakapan, dua event broadcast WebSocket Reverb (`MessageSent` & `NotificationCreated`), serta `ChatController` lengkap dengan proteksi mode *read-only* pada tim `COMPLETED` dan aktif pada lomba `CLOSED`.

**Scope:**
- Buat `app/Policies/ConversationPolicy.php`:
  - `view`: hanya peserta di `conversation_members` (termasuk anggota aktif & dosen pembimbing; non-anggota & Admin ditolak `403` — `AC-11.1`).
  - `sendMessage`: `view` AND `team.status !== TeamStatus::COMPLETED` (tetap diizinkan saat `competition.status === CLOSED` — `AC-11.2`).
- Buat Events (implements `ShouldBroadcastNow` / `ShouldBroadcast`):
  - `app/Events/MessageSent.php` → channel `PrivateChannel("conversation.{$conversationId}")`, payload sesuai `ROUTES_CONTRACT` §4.3 (waktu WIB).
  - `app/Events/NotificationCreated.php` → channel `PrivateChannel("user.{$userId}")`, payload sesuai `ROUTES_CONTRACT` §4.3; integrasikan dispatch-nya ke `NotificationService`.
- Buat FormRequest `app/Http/Requests/Chat/StoreMessageRequest.php` (`message`: `required|string|min:1|max:2000`).
- Buat `app/Http/Controllers/ChatController.php`:
  - `index` (`GET /chat`): daftar percakapan yang diikuti user + unread count per percakapan (berdasarkan `conversation_members.last_read_at` — `DEC-01`).
  - `show` (`GET /chat/{conversation}`): muat riwayat pesan + tandai dibaca.
  - `storeMessage` (`POST /chat/{conversation}/messages`): **JSON Internal** (`201 Created` sesuai `ROUTES_CONTRACT` §4.2), simpan pesan & broadcast `MessageSent` (`toOthers()`).
  - `markRead` (`POST /chat/{conversation}/read`): **JSON Internal** perbarui `last_read_at` peserta (`DEC-01`).
- Daftarkan 4 route chat di `routes/web.php` (`ROUTES_CONTRACT` §2.10).

**Acceptance Criteria:**
- [ ] Non-anggota tim (termasuk Admin) menerima `403` pada seluruh rute chat (`AC-11.1`).
- [ ] Pengiriman pesan saat lomba `CLOSED` tetap berhasil (`201`) dan men-dispatch event `MessageSent` (`AC-11.2`).
- [ ] Pengiriman pesan saat tim `COMPLETED` ditolak `403`.
- [ ] `NotificationService` menyiarkan `NotificationCreated` ke channel privat user penerima.

**Verification:** Uji lewat Feature Test di `TASK-050`.

---

#### TASK-048 — UI Ruang Chat Tim Real-Time (`chat/index.blade.php`, Badge `Dosen`, Mode `COMPLETED`) & Real-Time Topbar Notifikasi
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis
- Dependencies: TASK-016, TASK-047

**Description:** Membangun antarmuka Ruang Chat Tim split 2 kolom real-time dengan Alpine.js + Laravel Echo (aman dari DOM-XSS dengan `x-text`), badge `Dosen`, mode *read-only* saat tim `COMPLETED`, serta pembaruan live badge notifikasi di Topbar `layouts/app.blade.php`.

**Scope:**
- Buat `resources/views/chat/index.blade.php` (serta partial `room` bila dipisah):
  - Split 2 kolom (kiri: daftar percakapan tim + badge unread; kanan: ruang pesan real-time; responsif HP).
  - Balon pesan sendiri `#16A34A` teks putih; anggota lain `#F1F5F9`; pesan dari `role = lecturer` menampilkan badge `Dosen` berlatar `#DCFCE7` (`DESIGN` §5.3).
  - Pengiriman pesan lewat `fetch()` dengan header `X-CSRF-TOKEN` tanpa reload; listener Echo `private-conversation.{id}` menambahkan pesan baru secara aman memakai **`x-text`** (dilarang `x-html` — `AUD-20`).
  - Jika tim `COMPLETED`, sembunyikan form kirim dan tampilkan banner *"Tim telah selesai — ruang chat dalam mode hanya baca"*.
- Update `resources/views/layouts/app.blade.php`: pasang listener Echo `private-user.{userId}` untuk memperbarui angka badge notifikasi Topbar & menambahkan item notifikasi baru ke dropdown secara real-time.

**Acceptance Criteria:**
- [ ] Pesan yang dikirim satu peserta muncul secara real-time di browser peserta lain tanpa refresh halaman.
- [ ] Payload `<script>alert(1)</script>` di pesan chat tampil sebagai teks biasa (aman XSS).
- [ ] Badge `Dosen` tampil pada pesan pembimbing dan kotak input terkunci menjadi banner *read-only* saat tim `COMPLETED`.
- [ ] Badge notifikasi Topbar bertambah secara real-time saat event `NotificationCreated` diterima.

**Verification:** Jalankan `php artisan reverb:start` dan uji chat 2 browser berbeda (Mahasiswa & Dosen) serta uji input XSS.

---

#### TASK-049 — Scheduled Commands (`AutoCloseCompetitionsCommand`, `AutoExpireRequestsCommand`) & `routes/console.php`
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis
- Dependencies: TASK-033, TASK-042

**Description:** Mengimplementasikan dua Artisan Scheduled Commands untuk penutupan kompetisi otomatis (`BR-26`) dan kedaluwarsa undangan/pengajuan dosen otomatis, lalu mendaftarkannya pada jadwal `routes/console.php`.

**Scope:**
- Buat `app/Console/Commands/AutoCloseCompetitionsCommand.php` (`competitions:auto-close`):
  - Cari kompetisi `OPEN` dengan `registration_end <= now()`.
  - Dalam transaksi per kompetisi: ubah `status = CLOSED`, ubah `join_requests` `PENDING` → `CANCELLED` (`cancel_reason = 'Kompetisi telah ditutup'`), serta `invitations` & `advisor_requests` `PENDING` → `EXPIRED` (`DEC-07 APPROVED`), lalu kirim notifikasi ringkas ke pihak terdampak.
  - Idempoten (aman dijalankan berulang kali).
- Buat `app/Console/Commands/AutoExpireRequestsCommand.php` (`requests:auto-expire`):
  - Cari `invitations` dan `advisor_requests` berstatus `PENDING` dengan `expires_at <= now()`.
  - Ubah status menjadi `EXPIRED` dan kirim notifikasi ke pengirim (`sender_id`).
- Daftarkan di `routes/console.php`:
  - `Schedule::command('competitions:auto-close')->everyFiveMinutes()->withoutOverlapping();`
  - `Schedule::command('requests:auto-expire')->everyFifteenMinutes()->withoutOverlapping();`

**Acceptance Criteria:**
- [ ] `php artisan competitions:auto-close` mengubah kompetisi melewati `registration_end` ke `CLOSED` dan menutup seluruh pending requests terkait + mengirim notifikasi.
- [ ] `php artisan requests:auto-expire` menandai undangan & pengajuan dosen melewati `expires_at` menjadi `EXPIRED` + mengirim notifikasi.
- [ ] `php artisan schedule:list` menampilkan kedua jadwal dengan interval 5 menit dan 15 menit.

**Verification:** Jalankan `php artisan schedule:list` dan uji kedua perintah lewat Feature Test di `TASK-050`.

---

#### TASK-050 — Feature Test Chat Real-Time, Akses Non-Anggota (`403`), Lomba `CLOSED`/Tim `COMPLETED`, & Artisan Scheduler
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 9 — Ruang Chat Tim Real-Time (Laravel Reverb) & Scheduler Otomatis
- Dependencies: TASK-047, TASK-048, TASK-049

**Description:** Menulis suite Feature Test untuk Ruang Chat Tim, otorisasi channel, event broadcast Reverb, mode `CLOSED`/`COMPLETED`, dan kedua Artisan Scheduled Commands.

**Scope:**
- Buat `tests/Feature/ChatTest.php`:
  - Uji `AC-11.1`: user non-anggota & Admin ditolak `403` saat membuka atau mengirim pesan ke chat tim.
  - Uji `AC-11.2`: saat lomba `CLOSED`, anggota & dosen pembimbing tetap bisa kirim pesan (`201`) dan `Event::assertDispatched(MessageSent::class)`.
  - Uji tim `COMPLETED`: pesan ditolak `403` (read-only).
  - Uji `markRead` & perhitungan unread per peserta (`conversation_members.last_read_at`).
  - Uji anggota yang `LEFT`/`REMOVED` atau dosen yang dilepas langsung kehilangan akses chat (`403`).
- Buat `tests/Feature/ScheduledCommandsTest.php`:
  - Uji `competitions:auto-close` (`BR-26`): kompetisi `OPEN` lewat deadline → `CLOSED`, pending requests tertutup, notifikasi terkirim, kompetisi yang belum lewat deadline tetap `OPEN`.
  - Uji `requests:auto-expire`: invitation & advisor request lewat `expires_at` → `EXPIRED` + notifikasi ke pengirim.

**Acceptance Criteria:**
- [ ] Seluruh `AC-11.1`, `AC-11.2`, `BR-26`, dan `SRS` §5.1 lulus 100%.

**Verification:** Jalankan `php artisan test tests/Feature/ChatTest.php tests/Feature/ScheduledCommandsTest.php`.

---

## Fase 10 — Panel Admin, Audit Log & QA Final

#### TASK-051 — Implementasi `AuditLogService` & `AuditActivityObserver` (Immutable `activity_logs` — `NFR-06`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 10 — Panel Admin, Audit Log & QA Final
- Dependencies: TASK-009, TASK-024, TASK-027

**Description:** Membangun layanan pencatatan audit terpusat (`AuditLogService`) bersama `AuditActivityObserver` yang merekam otomatis aksi mutasi penting (manajemen tim/anggota, moderasi kompetisi, manajemen user/master, intervensi darurat Admin + alasan) ke tabel `activity_logs` secara immutable (`NFR-06`).

**Scope:**
- Buat `app/Services/AuditLogService.php`: metode `record(string $action, Model|string $model, ?array $oldValues = null, ?array $newValues = null, ?User $actor = null)` yang otomatis menangkap `ip_address` dari request dan menyingkirkan field sensitif (`password`, `remember_token` — `SR-07`).
- Buat `app/Observers/AuditActivityObserver.php` dan daftarkan di `AppServiceProvider` pada model kritikal (`Competition`, `Team`, `TeamMember`, `User`, `Skill`, `Interest`).
- Pastikan aksi custom bisnis (`transferLeader`, `resignByLecturer` dengan alasan, moderasi kompetisi Admin, intervensi darurat tim Admin dengan `reason`, `toggleActive`) memanggil `AuditLogService::record()` secara eksplisit (`AUD-08`).

**Acceptance Criteria:**
- [ ] Setiap mutasi penting dan aksi intervensi darurat Admin terekam lengkap (`user_id`, `action`, `model_type`, `model_id`, `old_values`, `new_values`, `ip_address`, `created_at`).
- [ ] Field `password` atau token sensitif tidak pernah tertulis ke `activity_logs` (`SR-07`).
- [ ] Record `activity_logs` bersifat *immutable* (`NFR-06`).

**Verification:** Uji pencatatan otomatis dan proteksi immutability lewat Feature Test di `TASK-056`.

---

#### TASK-052 — `Admin\DashboardController` (Statistik & Laporan) & `Admin\ActivityLogController` (Filter & Diff)
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 10 — Panel Admin, Audit Log & QA Final
- Dependencies: TASK-016, TASK-051

**Description:** Melengkapi Dashboard & Laporan Admin (metrik total user per role, lomba aktif vs arsip, rincian tim per kompetisi menurut status, persentase tim ber-dosen) serta membangun `Admin\ActivityLogController` (*read-only* dengan filter user, aksi, dan rentang tanggal).

**Scope:**
- Lengkapi `app/Http/Controllers/Admin/DashboardController.php`: hitung 4 kartu KPI utama + tabel laporan tim per kompetisi (`OPEN`/`FULL`/`CLOSED`/`COMPLETED`, jumlah & persentase tim yang memiliki Dosen Pembimbing — `SRS-FR-13` poin 5).
- Buat `app/Http/Controllers/Admin/ActivityLogController.php` (`index` terpaginasi, filter `user_id`, `action`, `date_from`, `date_to`, *read-only* tanpa rute update/delete).
- Daftarkan `admin.activity-logs.index` di `routes/web.php` (`ROUTES_CONTRACT` §2.11).

**Acceptance Criteria:**
- [ ] Statistik dashboard dan laporan per kompetisi akurat berdasarkan data PostgreSQL.
- [ ] Audit log hanya bisa dibaca oleh Admin (`role:admin`) dan mendukung filter kombinasi user, jenis aksi, dan rentang tanggal.

**Verification:** Uji lewat Feature Test di `TASK-056`.

---

#### TASK-053 — `Admin\CompetitionController` (Moderasi) & `Admin\TeamController` (Pengawasan & Intervensi Darurat + Wajib Alasan)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 10 — Panel Admin, Audit Log & QA Final
- Dependencies: TASK-024, TASK-032, TASK-042, TASK-051

**Description:** Mengimplementasikan panel moderasi kompetisi Admin (daftar semua kompetisi, beri/cabut verifikasi, perpanjang deadline yang otomatis membuka kembali `CLOSED → OPEN`, tutup paksa) serta panel pengawasan & intervensi darurat tim Admin (keluarkan anggota, lepas dosen, bubarkan tim — seluruhnya wajib `reason`, tercatat di audit log & mengirim notifikasi).

**Scope:**
- Buat FormRequests: `ExtendCompetitionRequest` (`registration_end` WIB → UTC `after:now`), `AdminEmergencyActionRequest` (`reason`: `required|string|min:5|max:500`).
- Buat `app/Http/Controllers/Admin/CompetitionController.php`:
  - `index` (filter `status`, `is_verified`, `q`, pagination).
  - `verify` (`PATCH /admin/competitions/{competition}/verify`): toggle `is_verified`.
  - `extend` (`PATCH /admin/competitions/{competition}/extend`): perbarui `registration_end` & set `status = OPEN` bila sebelumnya `CLOSED` (`SRS-FR-04`).
  - `close` (`PATCH /admin/competitions/{competition}/close`): tutup paksa `CLOSED` + tutup pending requests pada lomba tersebut.
- Buat `app/Http/Controllers/Admin/TeamController.php`:
  - `index` & `show` (pengawasan lintas kompetisi).
  - `removeMember` (`DELETE /admin/teams/{team}/members/{user}`): wajib `reason`, keluarkan anggota dari tim & chat, catat `AuditLogService`, kirim notifikasi ke anggota & ketua.
  - `detachAdvisor` (`DELETE /admin/teams/{team}/advisor`): wajib `reason`, lepas dosen dari tim & chat, catat `AuditLogService`, kirim notifikasi ke dosen & ketua (`DEC-10 APPROVED` — cukup lepas dosen tanpa tunjuk paksa).
  - `destroy` (`DELETE /admin/teams/{team}`): wajib `reason`, batalkan seluruh pending requests, bubarkan tim, catat `AuditLogService`, kirim notifikasi ke seluruh anggota & dosen.
- Daftarkan 9 route di `routes/web.php` (`ROUTES_CONTRACT` §2.11).

**Acceptance Criteria:**
- [ ] Memperpanjang `registration_end > now()` pada lomba `CLOSED` otomatis mengembalikan status ke `OPEN`.
- [ ] Seluruh aksi intervensi darurat tim menolak request tanpa `reason`, mencatat ke `activity_logs`, dan mengirim notifikasi ke tim.

**Verification:** Uji seluruh aksi moderasi & intervensi darurat di `TASK-056`.

---

#### TASK-054 — `Admin\UserController` (CRUD + Tambah Dosen + Blokir/Revokasi Sesi) & Data Master (`MasterDataController`, `SkillController`, `InterestController`)
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 10 — Panel Admin, Audit Log & QA Final
- Dependencies: TASK-012, TASK-051

**Description:** Mengimplementasikan manajemen akun pengguna oleh Admin (termasuk pembuatan akun Dosen + `lecturer_profiles`, pembuatan akun Admin, edit akun, dan blokir/aktifkan akun dengan pemutusan sesi segera) serta CRUD Data Master `Skills` dan `Interests`.

**Scope:**
- Buat FormRequests: `StoreUserRequest`, `UpdateUserRequest`, `StoreSkillRequest`, `UpdateSkillRequest`, `StoreInterestRequest`, `UpdateInterestRequest`.
- Buat `app/Http/Controllers/Admin/UserController.php`:
  - `index` (tab filter `student`/`lecturer`/`admin`, pencarian, pagination).
  - `create`, `store`: buat akun baru dalam transaksi (jika `role = lecturer`, buat `lecturer_profiles`; jika `role = student`, buat `student_profiles`; set `email_verified_at = now()` otomatis untuk akun buatan Admin — `DEC-05 APPROVED`).
  - `update`: edit nama, email, role/profil terkait.
  - `toggleActive` (`PATCH /admin/users/{user}/toggle-active`): larang Admin memblokir dirinya sendiri; saat `is_active = false`, hapus sesi aktif user & catat audit log (`SRS-FR-13`).
- Buat `app/Http/Controllers/Admin/MasterDataController.php` (`index`: 2 tab Skills & Interests), `app/Http/Controllers/Admin/SkillController.php` (`store`, `update`, `destroy`), dan `app/Http/Controllers/Admin/InterestController.php` (`store`, `update`, `destroy`).
  - Tolak penghapusan `Skill` atau `Interest` jika masih berelasi dengan user/tim disertai pesan flash `error` informatif (`DEC-09 APPROVED`).
- Daftarkan seluruh route users & master data di `routes/web.php` (`ROUTES_CONTRACT` §2.11).

**Acceptance Criteria:**
- [ ] Admin dapat membuat akun Dosen beserta `lecturer_profiles` dalam satu alur form.
- [ ] Memblokir akun (`is_active = false`) langsung memutus akses user pada request berikutnya.
- [ ] CRUD Master `Skills` (`name` unik, `category`) & `Interests` (`name` unik) berjalan bersih dengan perlindungan integritas data terpakai.

**Verification:** Uji CRUD akun, blokir user, dan CRUD master data lewat Feature Test di `TASK-056`.

---

#### TASK-055 — UI Panel Admin 6 Menu (`resources/views/admin/*`)
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 10 — Panel Admin, Audit Log & QA Final
- Dependencies: TASK-052, TASK-053, TASK-054

**Description:** Membangun seluruh antarmuka Panel Admin 6 menu sesuai `DESIGN_TeamMatch.md` §5.5 (Dashboard & Laporan, Manajemen Kompetisi, Pengawasan Tim, Manajemen Pengguna, Data Master 2 Tab, dan Riwayat Aktivitas dengan modal perbandingan diff JSON).

**Scope:**
- Buat/lengkapi Blade views di `resources/views/admin/`:
  - `dashboard.blade.php` (4 kartu KPI + tabel laporan per kompetisi).
  - `competitions/index.blade.php` (filter status/verifikasi, tombol `Verifikasi ✓`, modal `Perpanjang Deadline`, `Tutup`, `Edit`/`Hapus`).
  - `teams/index.blade.php` & `teams/show.blade.php` (tabel lintas lomba + panel intervensi darurat dengan modal input `reason` wajib).
  - `users/index.blade.php` & `users/create.blade.php` (tab filter role, form dinamis Alpine.js menampilkan field `lecturer_profiles` saat memilih role `Dosen`, tombol `Aktif/Blokir`).
  - `master/index.blade.php` (2 tab `Keahlian / Skills` & `Minat / Interests`, form tambah/edit inline, modal konfirmasi hapus).
  - `activity-logs/index.blade.php` (tabel read-only, filter user/aksi/tanggal, modal Alpine.js menampilkan diff `old_values` → `new_values`).

**Acceptance Criteria:**
- [ ] Seluruh 6 menu Admin memiliki tampilan konsisten dengan Design System TeamMatch, pagination, empty state, dan modal konfirmasi untuk aksi destruktif.
- [ ] Modal diff di halaman Audit Log menampilkan `old_values` dan `new_values` secara terbaca.

**Verification:** Login sebagai Admin demo dan verifikasi seluruh 6 menu di browser desktop & tablet/mobile.

---

#### TASK-056 — Feature & Authorization Test Panel Admin serta Audit Log
- Status: NOT STARTED
- Priority: P1
- Phase: Fase 10 — Panel Admin, Audit Log & QA Final
- Dependencies: TASK-052, TASK-053, TASK-054, TASK-055

**Description:** Menulis suite Feature & Authorization Test untuk seluruh rute `/admin/*`, verifikasi pencatatan otomatis `activity_logs`, dan proteksi non-admin (`AC-13.1`, `AC-13.2`).

**Scope:**
- Buat `tests/Feature/AdminPanelTest.php`:
  - `AC-13.1`: Mahasiswa & Dosen yang mengakses seluruh rute `/admin/*` selalu menerima `403 Forbidden`.
  - Uji moderasi kompetisi (`verify`, `extend` membuka kembali `CLOSED → OPEN`, `close`).
  - Uji pengawasan & intervensi darurat tim (tolak tanpa `reason`, sukses dengan `reason` + notifikasi + tercatat di `activity_logs` `AC-13.2`).
  - Uji manajemen user (buat Dosen + `lecturer_profiles`, blokir akun → user langsung ter-logout pada request berikut).
  - Uji CRUD master `skills` & `interests` termasuk proteksi penghapusan master terpakai.
  - Uji halaman `activity-logs` filter & verifikasi model `ActivityLog` menolak update/delete.

**Acceptance Criteria:**
- [ ] Seluruh `AC-13.1`, `AC-13.2`, `SRS-FR-13`, dan `NFR-06` lulus 100%.

**Verification:** Jalankan `php artisan test tests/Feature/AdminPanelTest.php`.

---

#### TASK-057 — Suite Audit Keamanan (IDOR, PII Leak `SR-03`, XSS/CSRF, Rate Limit `SR-09`), Regresi `BR-01`–`BR-27` & Build Produksi
- Status: NOT STARTED
- Priority: P0
- Phase: Fase 10 — Panel Admin, Audit Log & QA Final
- Dependencies: TASK-017, TASK-022, TASK-026, TASK-031, TASK-036, TASK-041, TASK-045, TASK-050, TASK-056

**Description:** Menjalankan verifikasi QA final lintas modul berupa suite tes keamanan menyeluruh (`SR-01`–`SR-09`), audit kebocoran PII (`SR-03`), verifikasi checklist lengkap `BR-01`–`BR-27`, eksekusi seluruh test suite, serta build aset produksi Vite.

**Scope:**
- Buat `tests/Feature/SecurityAuditTest.php`:
  - **PII Leak Audit (`SR-03`):** pastikan `nim` dan `email` pengguna lain tidak pernah muncul di Landing Page (`/`), Katalog/Detail Kompetisi (`/competitions/{id}`), Cari Tim (`/teams/explore`), Detail Tim Publik (`/teams/{id}/public`), dan Tab Cari Kandidat (`/teams/{id}?tab=candidates`).
  - **IDOR Matrix (`SR-02`, `SR-04`, `SR-05`):** verifikasi `403` lintas kepemilikan pada Tim, Posisi, JoinRequest, Invitation, AdvisorRequest, Conversation, Notification, dan Admin routes.
  - **CSRF & XSS (`SR-01`):** verifikasi mutasi tanpa CSRF ditolak (`419`) dan input HTML/script di nama tim, deskripsi, dan pesan chat di-escape dengan aman.
  - **Rate Limiting (`SR-09`):** verifikasi `throttle:auth` (5/mnt), `throttle:suggest` (60/mnt), dan limit 3 lomba/hari mahasiswa.
- Jalankan keseluruhan `php artisan test`, `vendor/bin/pint --test` (lint/formatting PHP), dan `npm run build`.
- Tinjau kelulusan seluruh matriks ketertelusuran `BR-01`–`BR-27` dan `SR-01`–`SR-09`.

**Acceptance Criteria:**
- [ ] 100% Unit, Feature, dan Security Audit Test lulus tanpa error maupun skipped test yang tidak direncanakan.
- [ ] Nol kebocoran PII (`SR-03`) pada seluruh halaman publik dan non-pemilik.
- [ ] `npm run build` berhasil membangun manifest aset produksi tanpa error.

**Verification:** Jalankan `php artisan test && npm run build`.

---

## Fase 11 — Deployment, Hardening Produksi & Aksesibilitas

#### TASK-058 — Setup Docker Compose 7 Container & Konfigurasi Nginx Reverse Proxy + WebSocket `/app`
- Status: NOT STARTED
- Priority: P2
- Phase: Fase 11 — Deployment, Hardening Produksi & Aksesibilitas
- Dependencies: TASK-046, TASK-049, TASK-057

**Description:** Menyiapkan topologi deployment kontainerisasi sesuai `ARCHITECTURE_TeamMatch.md` §7.3 (`nginx`, `app` PHP 8.3/8.4-FPM, `reverb`, `worker`, `scheduler`, `postgres` 16 + `pg_trgm`, `redis` 7) dengan jaringan privat internal dan reverse proxy Nginx untuk HTTP + WebSocket Reverb `/app`.

**Scope:**
- Buat file infrastruktur deployment:
  - `Dockerfile` (multi-stage: build aset Vite Node + PHP 8.3/8.4-FPM dengan ekstensi `pdo_pgsql`, `redis`, `pcntl`, `opcache`, `intl`).
  - `docker-compose.yml` (7 layanan: `nginx`, `app`, `reverb`, `worker`, `scheduler`, `postgres`, `redis`; hanya `nginx` port 80/443 diekspos ke publik; healthchecks termasuk `/up`).
  - `docker/nginx/default.conf` (reverse proxy PHP-FPM + proxy WebSocket `location /app` & `/apps` ke container `reverb:8080` dengan header `Upgrade`/`Connection`).
  - `docker/php/php.ini` (pengaturan `upload_max_filesize`, `post_max_size`, `opcache`).

**Acceptance Criteria:**
- [ ] `docker compose config` valid tanpa error sintaks dan memisahkan port publik hanya pada `nginx`.
- [ ] Aplikasi Blade, koneksi PostgreSQL `pg_trgm`, Redis session/cache/queue, queue worker, scheduler, dan WebSocket Reverb `/app` beroperasi dalam satu stack terintegrasi.

**Verification:** Jalankan `docker compose config` dan uji boot stack pada environment Docker lokal/staging serta cek endpoint `/up` dan koneksi WebSocket.

---

#### TASK-059 — Security Headers Middleware & Template Konfigurasi Produksi (`.env.production.example`)
- Status: NOT STARTED
- Priority: P2
- Phase: Fase 11 — Deployment, Hardening Produksi & Aksesibilitas
- Dependencies: TASK-057, TASK-058

**Description:** Menerapkan hardening keamanan HTTP produksi (Security Headers & konfigurasi sesi/cookie ketat) serta menyediakan template konfigurasi environment produksi (`.env.production.example`).

**Scope:**
- Buat `app/Http/Middleware/SecurityHeadersMiddleware.php` dan daftarkan pada grup `web` di `bootstrap/app.php`:
  - `X-Frame-Options: SAMEORIGIN`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy` dasar dan `Strict-Transport-Security` (aktif saat HTTPS/production).
- Buat `.env.production.example` dengan setting aman (`APP_DEBUG=false`, `APP_TIMEZONE=UTC`, `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `BROADCAST_CONNECTION=reverb`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, serta seluruh variabel `TEAMMATCH_*` dan `REVERB_*`).
- Tambah test ringan memverifikasi keberadaan security headers pada response web.

**Acceptance Criteria:**
- [ ] Seluruh response halaman web menyertakan security headers standar.
- [ ] `.env.production.example` mendokumentasikan seluruh variabel wajib produksi tanpa nilai rahasia hardcoded.

**Verification:** Jalankan `php artisan test` untuk test headers dan tinjau `.env.production.example`.

---

#### TASK-060 — Audit Aksesibilitas WCAG AA, Responsivitas Mobile ≥ 360px (`NFR-07`) & Runbook Operasional/Backup
- Status: NOT STARTED
- Priority: P3
- Phase: Fase 11 — Deployment, Hardening Produksi & Aksesibilitas
- Dependencies: TASK-058, TASK-059

**Description:** Melakukan pemeriksaan akhir keterbacaan/aksesibilitas WCAG AA & responsivitas mobile (`>= 360px` — `NFR-07`) pada seluruh halaman utama serta menyusun runbook operasional singkat (deploy, migrasi aman, restart worker/reverb, dan backup/restore PostgreSQL).

**Scope:**
- Audit visual & aksesibilitas (`NFR-07`, `DESIGN` §6) pada Landing Page, Auth, Dashboard 3 peran, Profil, Kompetisi, Tim Saya, Rekrutmen, Chat, dan Panel Admin (kontras teks, `:focus-visible`, label form `for`/`id`, navigasi keyboard, dan tidak ada horizontal overflow di lebar `360px`).
- Buat `docs/DEPLOYMENT_RUNBOOK.md` berisi prosedur deploy rilis (`migrate --force`, `optimize`, `queue:restart`, `reverb:restart`), monitoring healthcheck `/up` & `failed_jobs`, serta prosedur backup/restore `pg_dump` PostgreSQL.

**Acceptance Criteria:**
- [ ] Seluruh halaman inti bebas horizontal overflow di viewport `360px` dan memenuhi standar kontras serta focus state `DESIGN` §6.
- [ ] `docs/DEPLOYMENT_RUNBOOK.md` tersedia dan mencakup langkah deploy, rollback, dan backup/restore PostgreSQL.

**Verification:** Uji responsivitas browser pada viewport `360px` / `768px` / `1280px` dan tinjau kelengkapan `docs/DEPLOYMENT_RUNBOOK.md`.
