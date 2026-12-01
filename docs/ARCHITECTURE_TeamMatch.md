# System Architecture & Database Design — TeamMatch

| Atribut | Detail |
| :--- | :--- |
| **Nama Sistem** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Versi Dokumen** | 1.2 — Full-Stack Laravel 13 Blade (Selaras dengan `PRD` v2.3, `SRS` v1.2 & Keputusan `DEC-01`–`DEC-20`) |
| **Arsitektur** | **Laravel 13 Full-Stack Monolith** (Server-Rendered **Blade** + **Tailwind CSS** + **Alpine.js** + **Vite**) |
| **Runtime & Auth** | **PHP 8.3+ / 8.4** • **Session-Based Auth (`web` guard)** + `PreventRequestForgery` (CSRF) |
| **Database** | **PostgreSQL 16+** (dengan ekstensi `pg_trgm`) |
| **Cache, Queue & Real-Time** | **Driver `database` (Dev Lokal)** / **Redis 7+ (Produksi)** • **Laravel Reverb** + **Laravel Echo** (WebSocket Chat & Notifikasi) |
| **Tahap Lanjutan (Fase 7)** | Opsional AI Layer: **Laravel 13 AI SDK** atau **FastAPI (Python) + Gemini AI** |

---

## Daftar Isi

1. [Ringkasan Arsitektur & Pemilihan Tech Stack](#1-ringkasan-arsitektur--pemilihan-tech-stack)
2. [Diagram Arsitektur Sistem](#2-diagram-arsitektur-sistem)
3. [Arsitektur Aplikasi Full-Stack (Laravel 13 + Blade)](#3-arsitektur-aplikasi-full-stack-laravel-13--blade)
4. [Desain Database PostgreSQL (24 Tabel Inti)](#4-desain-database-postgresql-24-tabel-inti)
5. [Arsitektur Mesin Rekomendasi & Evolusi AI (Tahap 7)](#5-arsitektur-mesin-rekomendasi--evolusi-ai-tahap-7)
6. [Arsitektur Real-Time Chat, Interaktivitas Blade, Queue & Scheduler](#6-arsitektur-real-time-chat-interaktivitas-blade-queue--scheduler)
7. [Keamanan, Concurrency & Topologi Deployment](#7-keamanan-concurrency--topologi-deployment)

---

## 1. Ringkasan Arsitektur & Pemilihan Tech Stack

TeamMatch dibangun sebagai **Laravel 13 Full-Stack Modular Monolith menggunakan Blade** (tanpa REST API terpisah / tanpa frontend SPA terpisah). Pendekatan ini sangat efisien karena seluruh tampilan, autentikasi sesi, *smart redirect*, validasi, dan logika bisnis berada dalam **1 codebase yang seragam** dengan performa cepat dan nol kerumitan CORS/token.

| Lapisan | Teknologi | Alasan Teknis |
| :--- | :--- | :--- |
| **Backend & View Engine** | **PHP 8.3+ & Laravel 13 (Blade)** | Rendering HTML langsung di server (cepat, SEO-friendly untuk Landing Page), PHP Attributes modern, Policy/Gate matang, dan dukungan keamanan resmi hingga 2028. |
| **Styling & Interaktivitas UI** | **Tailwind CSS + Alpine.js + Vite** | Tailwind untuk tampilan bersih & konsisten; **Alpine.js** (ringan, langsung di Blade) untuk interaksi tanpa reload halaman seperti tab `Tim Saya`, form dinamis tambah posisi FE/BE, modal konfirmasi, saklar `OPEN`/`CLOSED`, dan **saran live anti-duplikat lomba** (`fetch` ke route web internal). |
| **Autentikasi & Keamanan Sesi** | **Laravel Session Auth (`web`) + `PreventRequestForgery`** | Autentikasi cookie/session bawaan Laravel dengan proteksi CSRF *origin-aware* (`Sec-Fetch-Site`), *Email Verification* bawaan (`verified`), Reset Password bawaan, serta **`redirect()->intended()`** untuk *Smart Redirect* Landing Page (`BR-27`). |
| **Database Utama** | **PostgreSQL 16+** | Mendukung `JSONB` (breakdown rekomendasi & audit log), **Partial Unique Index** (mengunci `BR-01`, `BR-04`, `BR-18`, `BR-22` di level DB), *Row-Level Locking* (`FOR UPDATE`), dan ekstensi **`pg_trgm`** untuk pencarian saran anti-duplikat lomba `<= 50 ms`. |
| **Real-Time WebSocket** | **Laravel Reverb + Laravel Echo** | Server WebSocket resmi Laravel (gratis, self-hosted) agar pesan Chat Tim dan badge Notifikasi langsung masuk secara *real-time* di halaman Blade tanpa refresh. |
| **Cache, Session & Queue** | **Redis 7+** | Menyimpan session aktif, cache hasil rekomendasi & statistik Landing Page, *rate limiting* (`SR-09`), serta antrean background untuk email verifikasi, reset password, dan penyimpanan histori rekomendasi. |
| **Penjadwalan Otomatis** | **Laravel Scheduler (Cron)** | Otomatis mengubah lomba melewati batas pendaftaran (`OPEN` → `CLOSED`) dan menandai undangan/pengajuan dosen yang kedaluwarsa (`EXPIRED`). |
| **Penyimpanan Berkas** | **Local Private Disk / S3-Compatible (MinIO / R2)** | Penyimpanan aman foto profil dengan validasi MIME aktual & nama file UUID (`SR-08`). |

---

## 2. Diagram Arsitektur Sistem

```mermaid
flowchart TB
    Browser[Browser Pengguna<br/>Blade HTML + Tailwind + Alpine.js + Echo]

    subgraph Edge [Gateway & Security Layer]
        Nginx[Reverse Proxy / Nginx + TLS]
        WebMW[Laravel Web Middleware<br/>Session • PreventRequestForgery • Rate Limit]
    end

    subgraph App [Laravel 13 Full-Stack Monolith]
        WebCtrl[Web Controllers & Blade Views<br/>+ Internal JSON untuk Live Search & Chat]
        Domain[Services & Actions Layer]
        RecEngine[RuleBasedRecommendationService<br/>via RecommendationEngineInterface]
        Reverb[Laravel Reverb WebSocket Server]
        Worker[Laravel Queue Worker]
        Scheduler[Laravel Scheduler / Cron]
    end

    subgraph Data [Data & Storage Layer]
        PG[(PostgreSQL 16+<br/>+ pg_trgm Extension)]
        Redis[(Redis 7+<br/>Session • Cache • Queue)]
        Storage[(Object Storage / Local Disk)]
        Mail[SMTP / Mail Provider]
    end

    subgraph Phase7 [Tahap 7 - Opsional Pasca-MVP]
        AI[Laravel 13 AI SDK / FastAPI + Gemini AI]
    end

    Browser -->|HTTPS HTML / Form / Fetch| Nginx --> WebMW --> WebCtrl
    Browser <-->|WSS Real-Time Echo| Reverb
    WebCtrl --> Domain
    Domain --> RecEngine
    Domain --> PG
    Domain --> Redis
    Domain --> Storage
    Domain -.->|Broadcast Event| Reverb
    Domain -.->|Dispatch Job| Redis --> Worker
    Worker --> PG
    Worker --> Mail
    Scheduler --> PG
    Scheduler -.->|Dispatch| Redis
    RecEngine -.->|Tahap 7 Swap| AI
```

---

## 3. Arsitektur Aplikasi Full-Stack (Laravel 13 + Blade)

Struktur folder memisahkan secara tegas antara **tampilan Blade (`resources/views`)**, **lapisan HTTP Web (`Controllers`, `Requests`, `Policies`)**, dan **logika bisnis (`Services`)** agar mudah dirawat dan diuji (*feature test*):

```text
app/
├── Console/Commands/
│   ├── AutoCloseCompetitionsCommand.php      # BR-26: OPEN -> CLOSED saat lewat registration_end
│   └── AutoExpireRequestsCommand.php         # Invitations & AdvisorRequests -> EXPIRED
├── Contracts/
│   └── RecommendationEngineInterface.php     # Abstraksi mesin rekomendasi (MVP -> Tahap 7 AI)
├── Enums/
│   ├── UserRole.php                          # student | lecturer | admin
│   ├── CompetitionStatus.php                 # OPEN | CLOSED
│   ├── TeamStatus.php                        # OPEN | FULL | CLOSED | COMPLETED
│   ├── TeamMemberStatus.php                  # ACTIVE | LEFT | REMOVED
│   ├── AvailabilityStatus.php                # AVAILABLE | LIMITED | NOT_AVAILABLE
│   ├── AdvisingStatus.php                    # AVAILABLE | FULL
│   ├── RequestStatus.php                     # PENDING | ACCEPTED | REJECTED | EXPIRED | CANCELLED
│   ├── SkillLevel.php                        # BEGINNER | INTERMEDIATE | ADVANCED
│   └── DayOfWeek.php                         # MONDAY .. SUNDAY
├── Http/
│   ├── Controllers/
│   │   ├── LandingController.php             # Landing Page publik (Beranda, Lomba OPEN, Statistik)
│   │   ├── DashboardRedirectController.php   # Redirect /dashboard otomatis sesuai role
│   │   ├── AvatarController.php              # Sajikan foto profil private disk (GET /avatars/{user} — DEC-04)
│   │   ├── Auth/                             # Register, Login, Logout, Verify Email, Reset Password
│   │   ├── Student/                          # Dashboard, Profile, ProfileAttribute, ExploreTeam (Mode A), RecruitmentPage
│   │   ├── Lecturer/                         # Dashboard, Profile, Advisor (pengajuan & tim bimbingan)
│   │   ├── CompetitionController.php         # Katalog, Detail + Tim, Unggah, Live Check Duplicate
│   │   ├── TeamController.php                # Tim Saya, CRUD Tim, Detail (5 tab Ketua termasuk Mode B & Direktori Dosen)
│   │   ├── TeamRequirementController.php     # CRUD Posisi (FE/BE) + kuota + skill
│   │   ├── TeamMemberController.php          # Keluarkan anggota, Self-Leave, Alihkan Ketua
│   │   ├── JoinRequestController.php         # Kirim, Batal, Terima, Tolak Join Request
│   │   ├── InvitationController.php          # Kirim, Batal, Terima, Tolak Invitation
│   │   ├── AdvisorRequestController.php      # Ajukan, Batal, Terima, Tolak, Lepas/Mundur Dosen
│   │   ├── ChatController.php                # Daftar percakapan, baca (last_read_at) & kirim pesan (Reverb)
│   │   ├── NotificationController.php        # Daftar & tandai notifikasi dibaca
│   │   └── Admin/                            # Dashboard/Reports, Users, MasterData/Skills/Interests, Competitions, Teams, ActivityLogs
│   ├── Middleware/
│   │   ├── EnsureProfileCompleted.php        # Guard profile_completion >= 70%
│   │   ├── EnsureAccountActive.php           # Logout & tolak user is_active = false / sesi pasca password_changed_at
│   │   ├── EnsureRole.php                    # Middleware role (student | lecturer | admin)
│   │   └── SecurityHeadersMiddleware.php     # Security headers produksi (Fase 11)
│   └── Requests/                             # FormRequest validasi ketat (SR-06)
├── Models/                                   # 24 Eloquent Models (PHP Attributes Laravel 13)
├── Observers/
│   └── AuditActivityObserver.php             # Pencatatan otomatis ke activity_logs (NFR-06)
├── Policies/
│   ├── CompetitionPolicy.php                 # BR-24 (pengunggah vs Admin)
│   ├── TeamPolicy.php                        # SR-02, SR-05, BR-11 (verifikasi leader_id)
│   ├── JoinRequestPolicy.php
│   ├── InvitationPolicy.php                  # SR-04 anti-IDOR
│   ├── AdvisorRequestPolicy.php
│   ├── ConversationPolicy.php                # Hanya conversation_members (SR-02)
│   └── NotificationPolicy.php
├── Services/
│   ├── ProfileCompletionService.php          # Rumus kelengkapan profil 0-100% (SRS §4.1)
│   ├── CompetitionDuplicateService.php       # Normalisasi nama/URL (DEC-11) & pg_trgm live suggestion (BR-22)
│   ├── RecruitmentService.php                # Transaction + lockForUpdate + Auto-Cancel + Auto-Full
│   ├── AdvisorService.php                    # Pengajuan, terima/tolak, auto-join chat, lepas/mundur
│   ├── RuleBasedRecommendationService.php    # Implementasi 5 parameter + neutral score 50 (SRS §4.2)
│   ├── NotificationService.php               # Simpan DB + broadcast Reverb
│   └── AuditLogService.php                   # Pencatatan aksi bisnis custom + reason (NFR-06)
└── Jobs/
    ├── PersistRecommendationHistoryJob.php   # Simpan log recommendations secara async
    └── SendNotificationJob.php

resources/
├── views/
│   ├── layouts/
│   │   ├── guest.blade.php                   # Layout Landing Page & halaman Auth
│   │   └── app.blade.php                     # Layout Sidebar (dinamis per role) + Topbar + Toast
│   ├── components/                           # Reusable Blade Components (badge, card, modal, empty-state, score-card)
│   ├── landing/                              # index.blade.php (Beranda, Fitur Utama, Cara Kerja, Lomba)
│   ├── auth/                                 # login, register, verify-email, forgot-password, reset-password
│   ├── student/                              # dashboard, profile, explore-teams, my-teams, recruitment
│   ├── competitions/                         # index (2 tab), create (anti-duplikat), show (detail + daftar tim)
│   ├── teams/                                # create (2 langkah), show (5 tab Ketua / 1 tab Anggota)
│   ├── lecturer/                             # dashboard, advisor-requests, advised-teams, profile
│   ├── chat/                                 # index & room (Alpine.js + Laravel Echo)
│   └── admin/                                # dashboard, competitions, teams, users, master, activity-logs
└── js/
    ├── app.js                                # Inisialisasi Alpine.js & Laravel Echo (Reverb)
    └── echo.js                               # Konfigurasi WebSocket Reverb
```

### Pemisahan Konfigurasi (`config/teammatch.php`)
Seluruh parameter bisnis yang dapat berubah disimpan di konfigurasi (`NFR-05`), bukan *hardcode*:
- `profile_completion_min`: `70`
- `student_daily_competition_limit`: `3`
- `default_invitation_expiry_days`: `3`
- `max_invitation_expiry_days`: `14`
- `prodi_options`: daftar pilihan baku program studi (`DEC-18`)
- `competition_types`: daftar pilihan baku jenis kompetisi (`DEC-18`)
- `recommendation.neutral_score`: `50.0`
- `recommendation.algorithm_version`: `'rule_v1.0'`
- `recommendation.weights`: `skill => 0.40`, `interest => 0.25`, `availability => 0.20`, `experience => 0.10`, `prodi => 0.05`
- `recommendation.cache_ttl_seconds`: `300`

---

## 4. Desain Database PostgreSQL (24 Tabel Inti)

> **Catatan Perubahan dari Desain Lama:**
> - Tabel `goals` dan `user_goals` **dihapus** (sesuai PRD v2.2).
> - Tabel `personal_access_tokens` (Sanctum) **tidak diperlukan** karena memakai autentikasi sesi bawaan Laravel (`sessions` disimpan di Redis).
> - Ditambahkan tabel **`lecturer_profiles`** (Direktori & status ketersediaan dosen) dan **`advisor_requests`** (alur pengajuan pembimbing).
> - Kolom **`teams.advisor_id`**, **`join_requests.team_requirement_id`**, **`invitations.team_requirement_id`**, **`team_members.competition_id`** (untuk penguncian `BR-01`), dan kolom normalisasi anti-duplikat di **`competitions`** ditambahkan.
> - Selain 24 tabel inti di bawah, digunakan tabel bawaan Laravel: `password_reset_tokens`, `jobs`, dan `failed_jobs`.

### 4.1 Diagram Relasi Entitas (ERD Ringkas)

```mermaid
erDiagram
    users ||--o| student_profiles : has
    users ||--o| lecturer_profiles : has
    users ||--o{ user_skills : has
    skills ||--o{ user_skills : master
    users ||--o{ user_interests : has
    interests ||--o{ user_interests : master
    users ||--o{ availabilities : has

    users ||--o{ competitions : creates
    competitions ||--o{ teams : contains
    users ||--o{ teams : leads
    users ||--o{ teams : advises

    teams ||--o{ team_members : has
    teams ||--o{ team_requirements : needs
    team_requirements ||--o{ team_requirement_skills : requires
    teams ||--o{ team_interests : has
    teams ||--o{ team_availabilities : has

    teams ||--o{ join_requests : receives
    teams ||--o{ invitations : sends
    teams ||--o{ advisor_requests : proposes

    teams ||--|| conversations : owns
    conversations ||--o{ conversation_members : includes
    conversations ||--o{ messages : contains

    users ||--o{ notifications : receives
    users ||--o{ activity_logs : triggers
    competitions ||--o{ recommendations : tracks
```

### 4.2 Modul Auth, Pengguna & Profil (8 Tabel)

| # | Tabel | Kolom & Tipe Data PostgreSQL | Constraint & Index Wajib |
| :---: | :--- | :--- | :--- |
| 1 | `users` | `id BIGSERIAL PK`, `name VARCHAR(120)`, `email VARCHAR(255)`, `password VARCHAR(255)`, `role VARCHAR(20)` (`student`\|`lecturer`\|`admin`), `is_active BOOLEAN DEFAULT TRUE`, `email_verified_at TIMESTAMPTZ NULL`, `password_changed_at TIMESTAMPTZ NULL`, `remember_token VARCHAR(100) NULL`, timestamps | `UNIQUE(email)`, `INDEX(role, is_active)` *(tanpa hard-delete user; pemblokiran lewat `is_active = false` — `DEC-19`)* |
| 2 | `student_profiles` | `id BIGSERIAL PK`, `user_id BIGINT`, `nim VARCHAR(50)`, `prodi VARCHAR(120)`, `semester SMALLINT NULL`, `bio TEXT NULL`, `photo VARCHAR(255) NULL`, `availability_status VARCHAR(20) DEFAULT 'AVAILABLE'`, `availability_description TEXT NULL`, `experience TEXT NULL`, `portfolio_url VARCHAR(255) NULL`, `profile_completion SMALLINT DEFAULT 0`, timestamps | `UNIQUE(user_id)` FK→`users(id) ON DELETE CASCADE`, `UNIQUE(nim)`, `INDEX(availability_status, profile_completion)`, `INDEX(prodi)` |
| 3 | `lecturer_profiles` | `id BIGSERIAL PK`, `user_id BIGINT`, `prodi VARCHAR(120)`, `expertise TEXT`, `advising_status VARCHAR(20) DEFAULT 'AVAILABLE'` (`AVAILABLE`\|`FULL`), `bio TEXT NULL`, timestamps | `UNIQUE(user_id)` FK→`users(id) ON DELETE CASCADE`, `INDEX(advising_status)` |
| 4 | `skills` | `id BIGSERIAL PK`, `name VARCHAR(120)`, `category VARCHAR(80)`, timestamps | `UNIQUE(name)`, `INDEX(category)` |
| 5 | `user_skills` | `id BIGSERIAL PK`, `user_id BIGINT`, `skill_id BIGINT`, `level VARCHAR(20)` (`BEGINNER`\|`INTERMEDIATE`\|`ADVANCED`), `created_at TIMESTAMPTZ` | `UNIQUE(user_id, skill_id)`, FK→`users` & `skills` ON DELETE CASCADE |
| 6 | `interests` | `id BIGSERIAL PK`, `name VARCHAR(120)`, timestamps | `UNIQUE(name)` |
| 7 | `user_interests` | `id BIGSERIAL PK`, `user_id BIGINT`, `interest_id BIGINT`, `created_at TIMESTAMPTZ` | `UNIQUE(user_id, interest_id)`, FK→`users` & `interests` ON DELETE CASCADE |
| 8 | `availabilities` | `id BIGSERIAL PK`, `user_id BIGINT`, `day VARCHAR(15)`, `start_time TIME`, `end_time TIME`, timestamps | FK→`users` ON DELETE CASCADE, `INDEX(user_id, day)`, `CHECK(end_time > start_time)` |

### 4.3 Modul Kompetisi & Tim (7 Tabel)

| # | Tabel | Kolom & Tipe Data PostgreSQL | Constraint & Index Wajib |
| :---: | :--- | :--- | :--- |
| 9 | `competitions` | `id BIGSERIAL PK`, `created_by BIGINT`, `name VARCHAR(255)`, `normalized_name VARCHAR(255)`, `organizer VARCHAR(255)`, `description TEXT`, `competition_type VARCHAR(80)`, `registration_end TIMESTAMPTZ`, `location VARCHAR(255) NULL`, `guide_url VARCHAR(255) NULL`, `normalized_guide_url VARCHAR(255) NULL`, `is_verified BOOLEAN DEFAULT FALSE`, `status VARCHAR(20) DEFAULT 'OPEN'` (`OPEN`\|`CLOSED`), timestamps | FK→`users(created_by) ON DELETE RESTRICT`, `INDEX(status, registration_end)`, `INDEX(created_by, created_at)` *(untuk cek limit 3/hari)*, **GIN Index `pg_trgm`** pada `normalized_name`, **Partial Unique:** `UNIQUE(normalized_name) WHERE status = 'OPEN'` dan `UNIQUE(normalized_guide_url) WHERE status = 'OPEN' AND normalized_guide_url IS NOT NULL` (`BR-22`, `BR-23`) |
| 10 | `teams` | `id BIGSERIAL PK`, `competition_id BIGINT`, `leader_id BIGINT`, `advisor_id BIGINT NULL`, `name VARCHAR(120)`, `description TEXT`, `min_members SMALLINT`, `max_members SMALLINT`, `status VARCHAR(20) DEFAULT 'OPEN'` (`OPEN`\|`FULL`\|`CLOSED`\|`COMPLETED`), timestamps | FK→`competitions ON DELETE CASCADE`, `users(leader_id) ON DELETE RESTRICT`, `users(advisor_id) ON DELETE SET NULL`, `INDEX(competition_id, status)`, `INDEX(advisor_id, status)`, `CHECK(min_members >= 2 AND max_members >= min_members)` |
| 11 | `team_members` | `id BIGSERIAL PK`, `team_id BIGINT`, `competition_id BIGINT`, `user_id BIGINT`, `team_requirement_id BIGINT NULL`, `role_name VARCHAR(100) DEFAULT 'Anggota Umum'`, `status VARCHAR(20) DEFAULT 'ACTIVE'` (`ACTIVE`\|`LEFT`\|`REMOVED`), `joined_at TIMESTAMPTZ`, `left_at TIMESTAMPTZ NULL`, timestamps | FK→`teams ON DELETE CASCADE`, `competitions ON DELETE CASCADE`, `users ON DELETE CASCADE`, `team_requirements ON DELETE SET NULL`, `INDEX(team_id, status)`, **Partial Unique:** `UNIQUE(user_id, competition_id) WHERE status = 'ACTIVE'` *(kunci mutlak `BR-01` & `BR-08` di level DB!)* |
| 12 | `team_requirements` | `id BIGSERIAL PK`, `team_id BIGINT`, `role_name VARCHAR(100)`, `description TEXT NULL`, `quota SMALLINT`, timestamps | FK→`teams` ON DELETE CASCADE, `INDEX(team_id)`, `CHECK(quota >= 1)` |
| 13 | `team_requirement_skills` | `id BIGSERIAL PK`, `team_requirement_id BIGINT`, `skill_id BIGINT`, `created_at TIMESTAMPTZ` | `UNIQUE(team_requirement_id, skill_id)`, FK→`team_requirements` & `skills` ON DELETE CASCADE |
| 14 | `team_interests` | `id BIGSERIAL PK`, `team_id BIGINT`, `interest_id BIGINT`, `created_at TIMESTAMPTZ` | `UNIQUE(team_id, interest_id)`, FK→`teams` & `interests` ON DELETE CASCADE |
| 15 | `team_availabilities` | `id BIGSERIAL PK`, `team_id BIGINT`, `day VARCHAR(15)`, `start_time TIME`, `end_time TIME`, timestamps | FK→`teams` ON DELETE CASCADE, `INDEX(team_id, day)`, `CHECK(end_time > start_time)` |

### 4.4 Modul Rekrutmen Anggota & Pengajuan Dosen Pembimbing (3 Tabel)

| # | Tabel | Kolom & Tipe Data PostgreSQL | Constraint & Index Wajib |
| :---: | :--- | :--- | :--- |
| 16 | `join_requests` | `id BIGSERIAL PK`, `team_id BIGINT`, `user_id BIGINT`, `team_requirement_id BIGINT NULL`, `role_name VARCHAR(100) DEFAULT 'Anggota Umum'`, `message TEXT NULL`, `status VARCHAR(20) DEFAULT 'PENDING'`, `cancel_reason VARCHAR(255) NULL`, timestamps | FK→`teams ON DELETE CASCADE`, `users ON DELETE CASCADE`, `team_requirements ON DELETE SET NULL`, `INDEX(team_id, status)`, `INDEX(user_id, status)`, **Partial Unique:** `UNIQUE(team_id, user_id) WHERE status = 'PENDING'` (`BR-04`) |
| 17 | `invitations` | `id BIGSERIAL PK`, `team_id BIGINT`, `sender_id BIGINT`, `receiver_id BIGINT`, `team_requirement_id BIGINT NULL`, `role_name VARCHAR(100) DEFAULT 'Anggota Umum'`, `message TEXT NULL`, `status VARCHAR(20) DEFAULT 'PENDING'`, `expires_at TIMESTAMPTZ`, timestamps | FK→`teams ON DELETE CASCADE`, `users(sender_id) ON DELETE CASCADE`, `users(receiver_id) ON DELETE CASCADE`, `team_requirements ON DELETE SET NULL`, `INDEX(receiver_id, status)`, `INDEX(expires_at) WHERE status = 'PENDING'`, **Partial Unique:** `UNIQUE(team_id, receiver_id) WHERE status = 'PENDING'` |
| 18 | `advisor_requests` | `id BIGSERIAL PK`, `team_id BIGINT`, `sender_id BIGINT`, `lecturer_id BIGINT`, `message TEXT`, `rejection_reason VARCHAR(300) NULL`, `status VARCHAR(20) DEFAULT 'PENDING'`, `expires_at TIMESTAMPTZ`, timestamps | FK→`teams ON DELETE CASCADE`, `users(sender_id) ON DELETE CASCADE`, `users(lecturer_id) ON DELETE CASCADE`, `INDEX(lecturer_id, status)`, `INDEX(expires_at) WHERE status = 'PENDING'`, **Partial Unique:** `UNIQUE(team_id) WHERE status = 'PENDING'` *(kunci mutlak `BR-18` di level DB!)* |

### 4.5 Modul Rekomendasi, Komunikasi, Notifikasi & Audit (6 Tabel)

| # | Tabel | Kolom & Tipe Data PostgreSQL | Constraint & Index Wajib |
| :---: | :--- | :--- | :--- |
| 19 | `recommendations` | `id BIGSERIAL PK`, `request_user_id BIGINT`, `team_id BIGINT`, `candidate_user_id BIGINT NULL`, `competition_id BIGINT`, `score NUMERIC(5,2)`, `mode VARCHAR(20) DEFAULT 'rule_based'` (`rule_based`\|`ai_enhanced`), `breakdown JSONB`, `explanation JSONB`, `algorithm_version VARCHAR(30)`, `created_at TIMESTAMPTZ` | FK→`users ON DELETE CASCADE`, `teams ON DELETE CASCADE`, `competitions ON DELETE CASCADE`, `INDEX(request_user_id, competition_id, created_at DESC)`, `INDEX(team_id, score DESC)` |
| 20 | `notifications` | `id BIGSERIAL PK`, `user_id BIGINT`, `type VARCHAR(80)`, `title VARCHAR(255)`, `message TEXT`, `data JSONB NULL` *(memuat `url`, `entity_type`, `entity_id` — `DEC-20`)*, `read_at TIMESTAMPTZ NULL`, `created_at TIMESTAMPTZ` | FK→`users ON DELETE CASCADE`, `INDEX(user_id, read_at, created_at DESC)` |
| 21 | `conversations` | `id BIGSERIAL PK`, `competition_id BIGINT`, `team_id BIGINT`, timestamps | `UNIQUE(team_id)`, FK→`competitions ON DELETE CASCADE`, `teams ON DELETE CASCADE` |
| 22 | `conversation_members` | `id BIGSERIAL PK`, `conversation_id BIGINT`, `user_id BIGINT`, `joined_at TIMESTAMPTZ`, `last_read_at TIMESTAMPTZ NULL` *(`DEC-01`)*, `created_at TIMESTAMPTZ` | `UNIQUE(conversation_id, user_id)`, FK→`conversations` & `users` ON DELETE CASCADE |
| 23 | `messages` | `id BIGSERIAL PK`, `conversation_id BIGINT`, `sender_id BIGINT`, `message TEXT`, timestamps *(status baca per peserta via `conversation_members.last_read_at` — `DEC-01`/`DEC-20`)* | FK→`conversations ON DELETE CASCADE`, `users(sender_id) ON DELETE RESTRICT`, `INDEX(conversation_id, created_at DESC)` |
| 24 | `activity_logs` | `id BIGSERIAL PK`, `user_id BIGINT NULL`, `action VARCHAR(100)`, `model_type VARCHAR(150)`, `model_id BIGINT NULL`, `old_values JSONB NULL`, `new_values JSONB NULL`, `ip_address VARCHAR(45) NULL`, `created_at TIMESTAMPTZ` | FK→`users(user_id) ON DELETE SET NULL`, `INDEX(user_id, created_at DESC)`, `INDEX(model_type, model_id)`, `INDEX(action, created_at DESC)` |

### 4.6 Indeks Khusus Anti-Duplikat Kompetisi (`pg_trgm`)
Pada migration awal PostgreSQL:
```sql
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE INDEX idx_competitions_normalized_name_trgm
    ON competitions USING GIN (normalized_name gin_trgm_ops);
```
Dengan indeks GIN trigram ini, pencarian saran otomatis saat mengetik minimal 3 huruf (`WHERE normalized_name % :q OR normalized_name ILIKE :prefix`) berjalan di bawah `20 ms` (`NFR-03`).

---

## 5. Arsitektur Mesin Rekomendasi & Evolusi AI (Tahap 7)

### 5.1 Pola Abstraksi (*Strategy Pattern*)
Controller hanya bergantung pada `RecommendationEngineInterface`:
```php
interface RecommendationEngineInterface
{
    public function recommendTeamsForStudent(User $student, Competition $competition, int $limit = 20): Collection;
    public function recommendStudentsForTeam(Team $team, ?int $teamRequirementId = null, int $limit = 20): Collection;
}
```
- **MVP (Tahap 5):** Terikat ke `RuleBasedRecommendationService` di dalam Laravel 13.
- **Performa Anti-N+1 (`NFR-02`):**
  1. Melakukan *Candidate Filtering* langsung di query SQL (filter `status = 'OPEN'`, `profile_completion >= 70`, `availability_status != 'NOT_AVAILABLE'`, dan `NOT EXISTS` anggota aktif di kompetisi sama).
  2. Memuat relasi sekaligus menggunakan *eager loading* (`with(['skills', 'interests', 'availabilities', 'studentProfile'])`) sehingga total query per permintaan rekomendasi konstan (`4–6 query`).
  3. **Versioned Cache Key (Driver-Agnostic — `DEC-12`):** Kunci cache menggunakan versi dinamis (mis. `rec:teams:u:{userId}:v:{uVer}:c:{compId}:v:{cVer}` dan `rec:students:t:{teamId}:v:{tVer}:r:{reqId}`, TTL 5 menit) agar invalidasi berlangsung instan dan kompatibel lintas driver (`database` di lokal maupun Redis di produksi).
  4. **Async History:** Penyimpanan ke tabel `recommendations` dikirim ke Queue (`PersistRecommendationHistoryJob`) agar halaman Blade langsung tampil instan.

### 5.2 Jalur Upgrade Tahap 7 (AI Layer)
Ketika AI diaktifkan pada Tahap 7, cukup mengganti *binding* pada `AppServiceProvider` tanpa mengubah Controller maupun Blade View:
1. **Opsi A — Laravel 13 AI SDK (Paling Praktis):** Memanggil Gemini API langsung dari Laravel untuk *semantic reranking* & narasi alasan, dengan *fallback* otomatis ke `RuleBasedRecommendationService` jika timeout/limit.
2. **Opsi B — FastAPI Microservice (Python + Gemini):** Jika di masa depan dibutuhkan pipeline ML/embedding kompleks di Python, Laravel mengirim payload lewat jaringan privat Docker dengan header `X-Internal-API-Key`.

---

## 6. Arsitektur Real-Time Chat, Interaktivitas Blade, Queue & Scheduler

### 6.1 Pola Interaktivitas di Blade (Tanpa SPA / Tanpa REST API Terpisah)
- **Navigasi & Form Standar (90% Fitur):** Menggunakan form HTML standar Laravel (`@csrf`, `@method('PUT'|'DELETE')`), *validation error* otomatis via `@error`, dan notifikasi toast via `session('success')` / `session('error')`.
- **Smart Redirect (`BR-27`):** Otomatis memanfaatkan middleware `auth` bawaan Laravel yang menyimpan URL tujuan di session, lalu setelah login memanggil `return redirect()->intended(route('dashboard'));`.
- **Interaksi Dinamis Ringan dengan Alpine.js (`fetch` ke Web Route Internal ber-sesi):**
  1. **Saran Live Anti-Duplikat Lomba:** Input judul lomba memicu `fetch('/competitions/check-duplicate?q=...')` dengan *debounce* `300 ms` untuk menampilkan dropdown lomba yang sudah ada tanpa reload halaman.
  2. **Tab, Modal & Form Dinamis:** Pergantian tab di halaman Detail Tim (`Tim Saya`), penambahan baris posisi FE/BE dinamis saat buat tim, dan modal konfirmasi hapus/keluar/alihkan ketua ditangani lokal oleh Alpine.js.
  3. **Chat Tim & Notifikasi Real-Time:** Pengiriman pesan di ruang chat menggunakan `fetch` (dengan header `X-CSRF-TOKEN`) agar tidak me-reload halaman, dan menerima pesan masuk secara instan melalui **Laravel Echo + Laravel Reverb**.

### 6.2 Real-Time Channels (Laravel Reverb)
- **Channel Privat Chat:** `private-conversation.{conversationId}` — diotorisasi di `routes/channels.php` berdasarkan keanggotaan di `conversation_members`. Saat tim `COMPLETED`, kirim pesan ditolak (`403`) dan chat berubah ke mode *read-only*.
- **Channel Privat Notifikasi:** `private-user.{userId}` — memperbarui angka badge notifikasi di Topbar secara langsung.

### 6.3 Queue Workers & Scheduler
- **Queue (Redis):** Memproses pengiriman email verifikasi, email reset password, penyimpanan histori `recommendations`, dan broadcast notifikasi massal.
- **Scheduler (`routes/console.php`):**
  - `competitions:auto-close` (setiap **5 menit**): ubah kompetisi `OPEN` dengan `registration_end <= now()` menjadi `CLOSED`, ubah `join_requests` `PENDING` → `CANCELLED` (`cancel_reason = 'Kompetisi telah ditutup'`) serta `invitations` & `advisor_requests` `PENDING` → `EXPIRED` (`DEC-07`), lalu kirim notifikasi.
  - `requests:auto-expire` (setiap **15 menit**): ubah `invitations` dan `advisor_requests` `PENDING` dengan `expires_at <= now()` menjadi `EXPIRED`.

---

## 7. Keamanan, Concurrency & Topologi Deployment

### 7.1 Pola Transaksi Anti Race Condition (`RecruitmentService` & `AdvisorService`)
Seluruh operasi penerimaan (`accept` Join Request, `accept` Invitation, `accept` Advisor Request) wajib mengikuti pola:
```php
DB::transaction(function () use ($request) {
    // 1. Kunci baris tim terlebih dahulu (mencegah 2 transaksi paralel menembus max_members)
    $team = Team::whereKey($request->team_id)->lockForUpdate()->firstOrFail();

    // 2. Validasi ulang kondisi bisnis di dalam lock (BR-01, BR-05, BR-08, status PENDING)
    // 3. Insert team_members (juga dijaga Partial Unique Index DB) + tambah ke conversation_members
    // 4. Auto-Cancel semua join_requests & invitations PENDING lain di competition_id yang sama (BR-16)
    // 5. Jika active_members >= max_members -> update $team->status = 'FULL' (BR-09)
});
```

### 7.2 Lapisan Keamanan (Laravel 13 Full-Stack)
- **Proteksi CSRF & XSS:** Middleware `PreventRequestForgery` (Laravel 13) pada seluruh form/request mutasi + auto-escaping `{{ }}` bawaan Blade untuk mencegah XSS (termasuk isi pesan chat & deskripsi tim).
- **Pencegahan Kebocoran PII (`SR-03`):** Controller hanya memilih dan mengirim kolom publik ke Blade view Landing Page & Detail Tim (tidak pernah mengirim `nim`, `email`, atau kontak anggota lain ke template publik).
- **Session & Account Revocation:** Ketika Admin menonaktifkan akun (`is_active = false`) atau pengguna melakukan reset/ubah password (`users.password_changed_at = now()`), sesi lama di perangkat lain langsung dibatalkan oleh middleware `EnsureAccountActive` (membandingkan timestamp login sesi terhadap `password_changed_at`) serta pembersihan tabel `sessions`.
- **Upload File Aman (`SR-08`, `DEC-04`):** Validasi `file|mimetypes:image/jpeg,image/png,image/webp|max:2048`, simpan dengan nama `Str::uuid() . '.' . $validatedExtension` di `local` private disk (`storage/app/private/avatars/`), dan sajikan hanya melalui route terautentikasi `GET /avatars/{user}` (`Cache-Control: private, max-age=3600`).
- **Rate Limiting (`SR-09`):** Throttle pada rute login/register/reset password (`5/menit`), saran anti-duplikat (`60/menit`), serta validasi DB maks. `3` kompetisi/24 jam untuk mahasiswa.

### 7.3 Topologi Deployment (Docker Compose)

| Container / Service | Fungsi | Ekspos ke Publik? |
| :--- | :--- | :---: |
| `nginx` | Reverse proxy HTTPS (Web Blade + WebSocket proxy `/app`) | ✅ (Port 80/443) |
| `app` (PHP 8.3/8.4-FPM + Laravel 13) | Aplikasi Full-Stack Blade + Asset hasil build Vite | ❌ (Internal via Nginx) |
| `reverb` | Laravel Reverb WebSocket Server | ❌ (Internal via Nginx `/app`) |
| `worker` | `php artisan queue:work redis` | ❌ |
| `scheduler` | `php artisan schedule:work` | ❌ |
| `postgres` | PostgreSQL 16 + `pg_trgm` | ❌ (Private Network Only) |
| `redis` | Redis 7 (Session, Cache & Queue) | ❌ (Private Network Only) |
| `ai-service` *(Tahap 7 — opsional)* | FastAPI + Gemini AI *(jika memilih opsi Python)* | ❌ (Private Network Only) |
