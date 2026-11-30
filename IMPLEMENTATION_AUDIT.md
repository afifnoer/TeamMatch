# Implementation Plan Audit — TeamMatch

| Atribut | Detail |
| :--- | :--- |
| **Project** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Dokumen Utama Diaudit** | [IMPLEMENTATION_PLAN_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/IMPLEMENTATION_PLAN_TeamMatch.md) (v1.0) |
| **Dokumen Pembanding** | [PRD_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/PRD_TeamMatch.md) (v2.2) • [SRS_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/SRS_TeamMatch.md) (v1.1) • [ARCHITECTURE_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/ARCHITECTURE_TeamMatch.md) (v1.1) • [ROUTES_CONTRACT_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/ROUTES_CONTRACT_TeamMatch.md) (v1.0) • [DESIGN_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/DESIGN_TeamMatch.md) (v1.0) |
| **Baseline Repository** | Skeleton Laravel 13 (`PHP ^8.3`, `laravel/framework ^13.0`, `Tailwind CSS v4`, `Alpine.js ^3.17`, `PHPUnit ^12.5`). Belum ada fitur, migrasi domain, controller, API/routes bisnis, maupun business logic yang diimplementasikan. *(Terdapat scaffold awal berupa 8 Enum, 1 Contract interface, `config/teammatch.php`, CSS token dasar, dan kerangka kosong `layouts/guest.blade.php` & `layouts/app.blade.php`.)* |
| **Status Kesiapan** | **APPROVED TO EXECUTE (DEC-01 s.d. DEC-12 Terkonfirmasi)** — Seluruh 12 keputusan arsitektur telah disetujui; siap eksekusi bertahap mulai dari Fase 0. |

---

## 1. Ringkasan Hasil Audit

Secara keseluruhan, ekosistem dokumentasi TeamMatch (`PRD`, `SRS`, `ARCHITECTURE`, `ROUTES_CONTRACT`, `DESIGN`, dan `IMPLEMENTATION_PLAN_TeamMatch.md`) sudah sangat terstruktur, konsisten dalam visi **Laravel 13 Full-Stack Monolith (Blade + Tailwind + Alpine.js + PostgreSQL + Redis + Reverb)**, dan memiliki matriks ketertelusuran bisnis (`BR-01`–`BR-27`, `SR-01`–`SR-09`, `NFR-01`–`NFR-07`) yang baik.

Namun, audit teknis mendalam terhadap [IMPLEMENTATION_PLAN_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/IMPLEMENTATION_PLAN_TeamMatch.md) dibandingkan dengan spesifikasi pendamping dan kondisi aktual repository menemukan **24 temuan** (4 `CRITICAL`, 9 `HIGH`, 8 `MEDIUM`, 3 `LOW`).

### Matriks Kesiapan per Aspek

| Aspek Audit | Penilaian | Ringkasan Kondisi |
| :--- | :---: | :--- |
| **1. Kelengkapan Requirement** | ⚠️ Perlu Penyesuaian | Cakupan besar sudah sesuai PRD/SRS, tetapi beberapa halaman/komponen (mis. `/teams/{team}/public`, 4 komponen Blade tambahan, 5 Policy tambahan, direktori dosen, validasi hapus master data) terlewat dari rincian plan. |
| **2. Arsitektur & Pembagian Modul** | ⚠️ Perlu Penyesuaian | Terdapat ketidaksesuaian nama controller antar dokumen, perbedaan signature `RecommendationEngineInterface`, dan strategi invalidasi cache rekomendasi yang belum aman lintas driver. |
| **3. Database & Relasi** | 🔴 Ada Isu Kritis | Kolom `messages.read_at` tunggal tidak cocok untuk group chat multi-peserta; aturan `ON DELETE` pada beberapa FK belum lengkap; status `team_members` saat tim `COMPLETED` ambigu; Partial Unique kedua pada `competitions` terlewat disebut di plan. |
| **4. Backend, Routes & Bisnis** | ⚠️ Perlu Penyesuaian | Inkonsistensi respons error antara SRS (kode HTTP REST `409`/`410`) dan Routes Contract (Blade PRG redirect + flash); konversi timezone input `registration_end` (WIB ↔ UTC) belum didefinisikan; status akhir `PENDING` saat auto-close belum dibakukan. |
| **5. Authentication & Authorization** | 🔴 Ada Isu Kritis | Mekanisme revokasi sesi lama saat Reset Password tidak bisa memakai `Auth::logoutOtherDevices()` (aktor masih `guest`); status `email_verified_at` untuk akun Dosen/Admin buatan Admin belum jelas; `bootstrap/app.php` belum mendaftarkan middleware. |
| **6. Security & Privasi** | ⚠️ Perlu Penyesuaian | Lokasi penyimpanan foto profil (`private` disk vs `public` disk) belum memiliki kontrak penyajian gambar; perlindungan XSS Alpine (`x-text`) & validasi skema URL `http,https` belum tertulis di plan; security headers produksi belum tercakup. |
| **7. Testing & QA** | 🔴 Ada Isu Kritis | `phpunit.xml` masih memakai `sqlite :memory:` yang **pasti gagal** menjalankan migrasi PostgreSQL (`pg_trgm`, `GIN`, Partial Unique Index, `JSONB`, `lockForUpdate()`); Model Factories & strategi concurrency/anti-N+1 test belum tercantum di plan. |
| **8. Deployment & Operasional** | 🔴 Belum Tercakup | Plan berhenti di QA lokal (`npm run build`) dan sama sekali belum mencakup setup 7 container Docker Compose (`ARCHITECTURE` §7.3), konfigurasi Nginx WebSocket proxy `/app`, environment produksi, dan runbook operasional. |

---

## 2. Temuan dan Kekurangan

### 2.1 Kelengkapan Requirement & Inkonsistensi Dokumen

- **[AUD-01] `LOW` — Lokasi & Nama File Plan Tidak Sesuai Konvensi Root**
  - Referensi prompt menyebut `IMPLEMENTATION_PLAN.md`, sedangkan file aktual berada di `docs/IMPLEMENTATION_PLAN_TeamMatch.md`. Perlu konsistensi acuan agar anggota tim/skrip otomasi merujuk satu sumber kebenaran (*single source of truth*).

- **[AUD-02] `MEDIUM` — Komponen Blade & Aset Brand di Fase 0 Tidak Lengkap**
  - `IMPLEMENTATION_PLAN_TeamMatch.md` Step 0.1 hanya mencantumkan 4 komponen (`button`, `badge`, `competition-card`, `toast`), padahal [DESIGN_TeamMatch.md](file:///d:/Development/Laravel/TeamMatch/docs/DESIGN_TeamMatch.md) §3 mendefinisikan **8 komponen reusable** (kurang: `team-card.blade.php`, `empty-state.blade.php`, `competition-duplicate-box.blade.php`, `confirm-modal.blade.php`).
  - `DESIGN_TeamMatch.md` §1.2 mengacu pada `public/images/logo-teammatch.svg` & `public/images/favicon.svg`, sedangkan [layouts/guest.blade.php](file:///d:/Development/Laravel/TeamMatch/resources/views/layouts/guest.blade.php) & [layouts/app.blade.php](file:///d:/Development/Laravel/TeamMatch/resources/views/layouts/app.blade.php) memakai `public/images/logo-teammatch.png` (file SVG belum tersedia).

- **[AUD-03] `MEDIUM` — Halaman/Rute & Fitur SRS/Routes Contract yang Terlewat di Plan**
  - **Detail Tim Publik untuk Non-Anggota (`GET /teams/{team}/public`)** (`ROUTES_CONTRACT` §2.6, `SRS-FR-06`) tidak tercantum di Fase 5 maupun Fase 7 pada Plan.
  - **Filter lengkap & pagination (10–15 item)** pada `Cari Tim` (`SRS-FR-06`: `q`, `competition_id`, `role_name`, `skill_id`, `interest_id`, `prodi`, `status`, `has_slot`) tidak dirinci di Plan.
  - **5 Policy tambahan** dari `ARCHITECTURE` §3 (`JoinRequestPolicy`, `InvitationPolicy`, `AdvisorRequestPolicy`, `ConversationPolicy`, `NotificationPolicy`) serta lapisan **FormRequest (`SR-06`)** dan `SendNotificationJob` tidak disebutkan secara eksplisit di Plan.
  - **Direktori Dosen Pembimbing (`SRS-FR-09`)** tidak memiliki route mandiri di `ROUTES_CONTRACT` dan mekanisme pencariannya (apakah terintegrasi penuh di Tab 5 `teams/show.blade.php` dengan filter `prodi`/`expertise`/`q`) belum dijelaskan di Step 8.1 (**NEEDS CLARIFICATION**).
  - **Validasi Hapus Data Master (`SRS-FR-13`)** ("tidak boleh menghapus master yang sedang dipakai tanpa validasi/konfirmasi") belum dirinci perilakunya di Step 10.1 (**NEEDS CLARIFICATION**).
  - **Intervensi Admin "Ganti Dosen" vs "Lepas Dosen":** `SRS-FR-13` menyebut "lepas/ganti dosen", sedangkan `ROUTES_CONTRACT` §2.11 hanya menyediakan `DELETE /admin/teams/{team}/advisor` (lepas dosen) (**NEEDS CLARIFICATION**).
  - **Admin Edit/Hapus Kompetisi:** `SRS-FR-04` dan `SRS-FR-13` memberi hak Admin mengedit/menghapus semua kompetisi, tetapi `ROUTES_CONTRACT` §2.11 hanya mencantumkan `verify`, `extend`, `close` (perlu penegasan bahwa Admin menggunakan rute `competitions.edit/update/destroy` bersama melalui `CompetitionPolicy`).

- **[AUD-04] `HIGH` — Ambiguitas Status Keanggotaan & Pending Requests Saat Tim Ditandai `COMPLETED`**
  - `PRD` §6.5 & `BR-14` menyatakan saat ketua menandai tim `COMPLETED`, "seluruh anggota otomatis lepas dari status tim aktif". Namun enum [TeamMemberStatus.php](file:///d:/Development/Laravel/TeamMatch/app/Enums/TeamMemberStatus.php) hanya memiliki nilai `ACTIVE | LEFT | REMOVED`.
  - Jika `team_members.status` tetap `ACTIVE`, lalu ketua menandai tim `COMPLETED` saat kompetisi masih `OPEN`, Partial Unique Index `UNIQUE(user_id, competition_id) WHERE status = 'ACTIVE'` akan tetap memblokir anggota tersebut mengikuti tim lain (atau perlu diputuskan apakah `COMPLETED` hanya boleh dilakukan saat kompetisi `CLOSED`, atau apakah `team_members` memerlukan status `COMPLETED`).
  - Plan juga belum mendefinisikan bahwa menandai tim `COMPLETED` harus otomatis membatalkan seluruh `join_requests`, `invitations`, dan `advisor_requests` yang masih `PENDING` pada tim tersebut (**NEEDS CLARIFICATION**).

### 2.2 Arsitektur & Pembagian Modul

- **[AUD-05] `MEDIUM` — Inkonsistensi Nama Controller Antar Dokumen**
  - `ARCHITECTURE_TeamMatch.md` §3 mencantumkan `RecommendationController`, sedangkan `ROUTES_CONTRACT_TeamMatch.md` tidak menggunakannya — Mode A ditempatkan pada `Student\ExploreTeamController@index` dan Mode B pada Tab 3 `TeamController@show`.
  - `ROUTES_CONTRACT_TeamMatch.md` mencantumkan `Student\RecruitmentPageController@index` dan `Admin\MasterDataController@index`, yang tidak muncul di `IMPLEMENTATION_PLAN_TeamMatch.md`.

- **[AUD-06] `HIGH` — Ketidaksesuaian Signature `RecommendationEngineInterface`**
  - File scaffold [RecommendationEngineInterface.php](file:///d:/Development/Laravel/TeamMatch/app/Contracts/RecommendationEngineInterface.php) saat ini menggunakan parameter skalar (`int $competitionId`, `int $teamId`), sedangkan `ARCHITECTURE_TeamMatch.md` §5.1 menggunakan model Eloquent (`Competition $competition`, `Team $team`). Harus diseragamkan sebelum Fase 7.

- **[AUD-07] `HIGH` — Strategi Invalidasi Cache Rekomendasi Berisiko Gagal Lintas Driver**
  - `ARCHITECTURE` §5.1 menentukan key cache `rec:teams:u:{userId}:c:{compId}` dan `rec:students:t:{teamId}:r:{reqId}` yang di-invalidasi otomatis saat profil user atau kebutuhan tim berubah.
  - Pada perubahan profil user, invalidasi banyak key per kompetisi tidak dapat dilakukan dengan `Cache::forget()` tunggal tanpa *versioned cache key* atau `Cache::tags()`. Sementara itu, `.env.example` memakai `CACHE_STORE=database` dan `phpunit.xml` memakai `array` — pemanggilan `Cache::tags()` pada driver `database`/`file` akan memicu error `BadMethodCallException`.

- **[AUD-08] `MEDIUM` — Ketiadaan Enum Hari (`DayOfWeek`) & Penempatan `AuditActivityObserver` Terlalu Akhir**
  - `availabilities.day` dan `team_availabilities.day` memakai nilai `MONDAY..SUNDAY` (`SRS-FR-03`), tetapi belum ada Enum `DayOfWeek` di `app/Enums/`.
  - `AuditActivityObserver` baru dijadwalkan di Fase 10, padahal beberapa aksi bisnis non-CRUD (mis. `transferLeader`, `resignByLecturer` dengan alasan, intervensi darurat Admin dengan `reason`) membutuhkan `AuditLogService` terstruktur karena Eloquent Observer saja tidak menangkap konteks `reason` dan nama aksi bisnis.

### 2.3 Database & Relasi

- **[AUD-09] `CRITICAL` — Desain `messages.read_at` Tunggal Tidak Mendukung Group Chat Multi-Peserta**
  - `ARCHITECTURE_TeamMatch.md` §4.5 hanya mendefinisikan satu kolom `read_at TIMESTAMPTZ NULL` pada tabel `messages`.
  - Karena ruang chat tim bersifat **group chat** (Ketua + beberapa Anggota + Dosen Pembimbing), satu kolom `read_at` akan tertimpa begitu satu orang saja membaca pesan, sehingga penghitungan *unread count* bagi anggota lain dan Dosen menjadi tidak akurat (**NEEDS CLARIFICATION** — rekomendasi: tambah kolom `last_read_at TIMESTAMPTZ NULL` pada `conversation_members`).

- **[AUD-10] `HIGH` — Partial Unique Index Kedua pada `competitions` & Aturan Normalisasi URL Belum Tegas**
  - `IMPLEMENTATION_PLAN_TeamMatch.md` Step 1.2 hanya menyebut "Partial Unique `WHERE status = 'OPEN'`", padahal `ARCHITECTURE` §4.3 & `BR-22` mewajibkan **dua** Partial Unique Index:
    1. `UNIQUE(normalized_name) WHERE status = 'OPEN'`
    2. `UNIQUE(normalized_guide_url) WHERE status = 'OPEN' AND normalized_guide_url IS NOT NULL`
  - Aturan normalisasi `normalized_guide_url` (hapus skema `http/https`, `www.`, trailing slash, lowercase host, hapus parameter query pelacakan?) belum dirinci secara deterministik (**NEEDS CLARIFICATION**).

- **[AUD-11] `HIGH` — Ketiadaan Spesifikasi `ON DELETE` pada Beberapa Foreign Key & Risiko Perubahan Kuota Posisi**
  - Tabel `recommendations`, `teams`, `team_members`, `join_requests`, `invitations`, `advisor_requests`, dan `messages` belum mencantumkan perilaku `ON DELETE` secara lengkap pada `ARCHITECTURE` §4.3–4.5. Penghapusan kompetisi oleh pengunggah/Admin atau pembubaran tim dapat menyebabkan *foreign key constraint violation* jika relasi turunan (`recommendations`, `join_requests`, dll.) tidak diatur `ON DELETE CASCADE` atau `SET NULL`.
  - Pada `team_requirements`, jika ketua menurunkan `quota` di bawah jumlah anggota aktif yang sudah menempati posisi tersebut atau menghapus posisi yang sudah terisi (`ON DELETE SET NULL`), data penugasan posisi bisa menjadi tidak konsisten. Perlu aturan validasi eksplisit di service/controller.

- **[AUD-12] `MEDIUM` — Integritas Denormalisasi `team_members.competition_id` & Bentrok Nama Relasi `notifications`**
  - `team_members.competition_id` didenormalisasi agar Partial Unique Index `UNIQUE(user_id, competition_id) WHERE status = 'ACTIVE'` dapat ditegakkan di PostgreSQL. Tanpa validasi ketat (atau composite FK `(team_id, competition_id) -> teams(id, competition_id)`), berisiko terjadi ketidakcocokan `competition_id` antara `team_members` dan `teams`.
  - Tabel `notifications` memakai skema kustom (`BIGSERIAL id`, `user_id`, `title`, `message`), bukan tabel UUID polimorfik Laravel bawaan (`Notifiable`). Harus dipastikan model `User` tidak memicu konflik antara relasi kustom dan metode `$user->notifications()` dari trait `Notifiable` (sementara `Notifiable` tetap dibutuhkan untuk email verifikasi dan reset password).

### 2.4 Backend, Routes & Logika Bisnis

- **[AUD-13] `MEDIUM` — Inkonsistensi Respons Error antara SRS (REST Status) vs Routes Contract (Blade PRG)**
  - `SRS_TeamMatch.md` menyebut status HTTP `409`, `410`, `422`, `200`, `201` pada aksi bisnis, sedangkan `ROUTES_CONTRACT_TeamMatch.md` §1.2 & §5 menggunakan pola **Blade Post/Redirect/Get** (`302 Redirect` + flash `session('error'|'warning'|'info')`), kecuali untuk 3 rute JSON internal (`check-duplicate`, `chat.messages.store`, `chat.read`) serta `403`/`404`/`429`. Perlu penegasan bahwa `ROUTES_CONTRACT` menjadi acuan implementasi HTTP/Blade agar Feature Test konsisten.

- **[AUD-14] `HIGH` — Penanganan Timezone (UTC di DB vs WIB di UI/Input Form) Belum Didefinisikan**
  - `SRS` §2.2 mensyaratkan penyimpanan UTC dan tampilan WIB (`Asia/Jakarta`). Namun `.env.example` belum menetapkan `APP_TIMEZONE` dan Plan belum merinci konversi input `datetime-local` (mis. `registration_end` yang diinput pengguna dalam WIB harus dikonversi ke UTC sebelum disimpan & divalidasi `after:now`). Kesalahan di sini akan menyebabkan lomba tutup 7 jam lebih cepat/lambat!

- **[AUD-15] `MEDIUM` — Status Akhir Pending Requests Saat `AutoCloseCompetitionsCommand` & Edge Case Rekomendasi**
  - `SRS` §5.1 menulis status akhir saat auto-close sebagai "`EXPIRED`/`CANCELLED`" (ambigu). Perlu dibakukan: `join_requests` menjadi `CANCELLED` (dengan `cancel_reason`), sedangkan `invitations` & `advisor_requests` menjadi `EXPIRED` (atau semua `CANCELLED` dengan alasan sistem) (**NEEDS CLARIFICATION**).
  - `SRS` §4.2 poin 3 menyebut penyesuaian ringan untuk mahasiswa tanpa jadwal detail yang berstatus `AVAILABLE` "sesuai config", namun key tersebut belum ada di [config/teammatch.php](file:///d:/Development/Laravel/TeamMatch/config/teammatch.php) (default SRS `0.0`).
  - `user_skills.level` (`BEGINNER`/`INTERMEDIATE`/`ADVANCED`) tidak masuk sebagai faktor bobot dalam rumus `SRS` §4.2 — perlu konfirmasi bahwa `level` memang hanya untuk informasi UI di MVP (**NEEDS CLARIFICATION**).
  - `config/teammatch.php` hanya mendefinisikan `default_invitation_expiry_days` & `max_invitation_expiry_days`; perlu konfirmasi apakah nilai ini juga dipakai bersama untuk `advisor_requests`.

### 2.5 Authentication & Authorization

- **[AUD-16] `CRITICAL` — Revokasi Sesi Lama Saat Reset Password Tidak Dapat Menggunakan `Auth::logoutOtherDevices()`**
  - `ARCHITECTURE` §7.2 menyarankan `Auth::logoutOtherDevices()`, padahal alur Reset Password (`POST /reset-password`) dijalankan pada middleware `guest` (belum login). `Auth::logoutOtherDevices()` memerlukan pengguna dalam keadaan login.
  - Untuk memenuhi `SRS-FR-02` ("membatalkan seluruh sesi lama saat reset password"), sistem memerlukan mekanisme invalidasi sesi yang valid — misalnya menyimpan timestamp `password_changed_at` (atau `session_version`) di tabel `users` dan memvalidasinya di middleware, serta menghapus baris/key sesi lama user pada driver session (`database`/`redis`).

- **[AUD-17] `HIGH` — Status Verifikasi Email Akun Dosen & Admin yang Dibuat oleh Admin Belum Jelas**
  - `ROUTES_CONTRACT` §2.5 mewajibkan middleware `verified` pada `competitions.create/store/edit/update/destroy`. Jika Admin membuat akun Dosen atau Admin melalui `POST /admin/users` tanpa langsung mengisi `email_verified_at = now()`, akun Dosen tersebut tidak akan bisa mengunggah kompetisi sampai memverifikasi email (**NEEDS CLARIFICATION**).

- **[AUD-18] `MEDIUM` — Registrasi Middleware Laravel 13 & Proteksi Jalur Detail Tim Internal vs Publik**
  - [bootstrap/app.php](file:///d:/Development/Laravel/TeamMatch/bootstrap/app.php) masih kosong pada `withMiddleware()` dan `AppServiceProvider` belum mendaftarkan rate limiter `auth` & `suggest`.
  - Rute `GET /teams/{team}` (Detail Tim Saya — 1/5 tab) hanya boleh diakses oleh anggota aktif tim tersebut (non-anggota wajib ditolak `403` atau diarahkan ke `GET /teams/{team}/public`) agar tab manajemen tim & data internal tidak bocor.
  - Alur *Smart Redirect* (`BR-27`) saat Guest klik detail lomba lalu memilih **Register** (bukan Login) belum didefinisikan apakah tetap mempertahankan `url.intended` hingga selesai verifikasi/login (**NEEDS CLARIFICATION**).

### 2.6 Security & Privasi

- **[AUD-19] `HIGH` — Kontrak Penyimpanan & Penyajian Foto Profil (`SR-08`) Belum Tuntas**
  - `ARCHITECTURE` §1 dan `SRS-FR-03` menyebut penyimpanan foto profil di "Local Private Disk / penyimpanan terisolasi". Namun `ROUTES_CONTRACT` tidak menyediakan endpoint untuk melayani gambar dari private disk (mis. signed route / controller stream). Sebaliknya, jika memakai `public` disk (`storage/app/public`), perlu dipastikan keamanan MIME aktual, ekstensi hasil validasi, UUID filename, dan non-eksekusi script di server web (**NEEDS CLARIFICATION**).

- **[AUD-20] `MEDIUM` — Pencegahan DOM-XSS pada Alpine.js/Chat, Validasi Skema URL & Security Headers**
  - Pesan chat yang diterima real-time lewat Laravel Echo dan dirender Alpine.js wajib menggunakan `x-text` (dilarang `x-html`) untuk mencegah XSS.
  - Field `portfolio_url` dan `guide_url` wajib divalidasi dengan `url:http,https` (bukan sekadar `url`) guna mencegah injeksi skema `javascript:` atau `data:`.
  - Pencegahan kebocoran PII (`SR-03`) wajib juga mencakup larangan melempar object `User` mentah ke `@js()` / `json_encode()` pada halaman publik atau detail tim.
  - Security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `CSP` dasar, serta flag cookie `secure`/`http_only`/`same_site`) belum tercantum di Plan.

### 2.7 Testing & QA

- **[AUD-21] `CRITICAL` — Konflik `phpunit.xml` (`sqlite :memory:`) vs Fitur Spesifik PostgreSQL**
  - [phpunit.xml](file:///d:/Development/Laravel/TeamMatch/phpunit.xml) saat ini mengonfigurasi `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`.
  - Seluruh migrasi Fase 1 dan fitur Fase 4–8 bergantung pada fitur PostgreSQL (`CREATE EXTENSION pg_trgm`, indeks `GIN`, Partial Unique Index, `JSONB`, operator `%`, `ILIKE`, dan `lockForUpdate()`).
  - Menjalankan `php artisan test` dengan konfigurasi saat ini akan langsung gagal. Wajib menyiapkan database testing PostgreSQL terpisah (mis. `teammatch_test`) dan memperbarui `phpunit.xml` / `.env.testing` sebelum Fase 1.

- **[AUD-22] `HIGH` — Ketiadaan Model Factories, Strategi Concurrency Test & Anti-N+1 Test di Plan**
  - Plan tidak mencantumkan pembuatan **Model Factories** (hanya Seeders), padahal Feature & Unit Test yang terisolasi di 10 fase membutuhkan Factories untuk entitas utama.
  - `SRS` §7 mewajibkan *Concurrency Test / Parallel Accept Test* (`BR-01`, `BR-05`, `BR-09`), `NFR-02` mewajibkan query rekomendasi konstan (4–6 query / anti-N+1), dan `NFR-03` mewajibkan live search `<= 50 ms`, tetapi ketiganya belum masuk ke rincian verifikasi Plan.

### 2.8 Deployment & Operasional

- **[AUD-23] `CRITICAL` — Aspek Deployment, Dockerization & Infrastruktur Real-Time Tidak Ada di Plan**
  - `ARCHITECTURE_TeamMatch.md` §7.3 merancang 7 layanan Docker Compose (`nginx`, `app` PHP-FPM, `reverb`, `worker`, `scheduler`, `postgres`, `redis`), namun `IMPLEMENTATION_PLAN_TeamMatch.md` berhenti di QA lokal dan tidak memiliki satu pun task untuk containerization, konfigurasi reverse proxy Nginx (termasuk proxy WebSocket `/app` untuk Reverb), manajemen worker/scheduler, template `.env.production.example`, maupun runbook deployment & backup database.

- **[AUD-24] `MEDIUM` — Kesenjangan Konfigurasi Driver Lokal (`.env.example`) vs Arsitektur Target (Redis)**
  - [.env.example](file:///d:/Development/Laravel/TeamMatch/.env.example) memakai `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `REDIS_CLIENT=phpredis`, sedangkan `ARCHITECTURE` §1 mengandalkan **Redis 7+** untuk Session, Cache, dan Queue.
  - Pada lingkungan pengembangan Windows, ekstensi `phpredis` sering kali tidak tersedia secara default (perlu verifikasi `phpredis` atau fallback `predis/predis` / driver `database` untuk dev lokal).

---

## 3. Risiko Implementasi

| ID | Risiko | Dampak | Probabilitas | Mitigasi Teknis |
| :---: | :--- | :---: | :---: | :--- |
| **RSK-01** | Suite pengujian gagal total karena `phpunit.xml` masih memakai SQLite sementara migrasi memakai fitur PostgreSQL (`pg_trgm`, `GIN`, Partial Unique). | Tinggi | Pasti (100%) | Konfigurasi database testing PostgreSQL (`teammatch_test`) & update `phpunit.xml` di Fase 0 sebelum migrasi pertama dibuat. |
| **RSK-02** | Bug *unread count* chat tim karena `messages.read_at` tunggal dipakai pada group chat multi-peserta. | Tinggi | Tinggi | Tambahkan `last_read_at` pada `conversation_members` agar status baca terlacak per peserta secara akurat. |
| **RSK-03** | Sesi lama pengguna tidak tercabut saat Reset Password atau blokir akun (`is_active = false`), termasuk sesi WebSocket Reverb aktif. | Tinggi | Tinggi | Implementasikan `password_changed_at` / validasi sesi di middleware `EnsureAccountActive`, hapus sesi user di store, dan cek `is_active` pada `routes/channels.php`. |
| **RSK-04** | Pergeseran batas akhir pendaftaran lomba (selisih 7 jam) akibat pencampuran input WIB dan penyimpanan UTC. | Tinggi | Tinggi | Tetapkan `APP_TIMEZONE=UTC`, konversi eksplisit input form dari `Asia/Jakarta` → `UTC` saat simpan, dan format `UTC` → `Asia/Jakarta` di tampilan via helper tunggal. |
| **RSK-05** | Crash runtime `BadMethodCallException` jika kode invalidasi cache rekomendasi memakai `Cache::tags()` pada driver non-Redis (lokal/testing). | Sedang | Tinggi | Gunakan pola *versioned cache key* (`rec:v:{userVersion}:...` / `rec:v:{teamVersion}:...`) yang bekerja seragam di Redis, Database, dan Array cache. |
| **RSK-06** | Race condition menembus `max_members` atau `BR-01` (1 mahasiswa 2 tim di 1 lomba) saat 2 accept terjadi bersamaan. | Tinggi | Sedang | Kombinasikan `DB::transaction()` + `Team::lockForUpdate()` di `RecruitmentService` dengan pengaman mutlak PostgreSQL Partial Unique Index di DB + uji skenario concurrency. |
| **RSK-07** | Kebocoran PII (`nim`, `email`) melalui template Blade publik, JSON internal, atau properti `@js()` Alpine.js. | Tinggi | Sedang | Gunakan proyeksi kolom eksplisit (`select(...)` / DTO / Resource array), set `$hidden` di Model, dan buat automated PII Leak Test pada seluruh rute publik & detail tim. |
| **RSK-08** | Gagal deploy fitur real-time Reverb di produksi akibat konfigurasi proxy WebSocket Nginx, TLS (`wss://`), worker, dan scheduler belum disiapkan sejak awal. | Tinggi | Tinggi | Tambahkan Fase 11 khusus Docker Compose, konfigurasi Nginx `/app` WebSocket proxy, `.env.production.example`, dan runbook operasional. |

---

## 4. Rekomendasi Perbaikan

### A. Prioritas Segera (Sebelum Memulai Fase 1)
1. **Siapkan PostgreSQL Dev & Test (`teammatch` + `teammatch_test`)** serta verifikasi ekstensi PHP (`pdo_pgsql`, `fileinfo`, Redis client) dan perbarui `phpunit.xml` agar mengarah ke PostgreSQL test DB.
2. **Perbaiki Desain Skema Sebelum Migrasi:**
   - Tambahkan kolom `last_read_at TIMESTAMPTZ NULL` pada `conversation_members` (atau konfirmasi strategi baca pesan group chat).
   - Lengkapi seluruh klausa `ON DELETE` pada FK di 24 tabel dan tambahkan kedua Partial Unique Index pada `competitions`.
   - Tambahkan kolom `password_changed_at TIMESTAMPTZ NULL` (atau mekanisme revokasi sesi) pada `users` agar Reset Password dapat membatalkan seluruh sesi lama.
   - Tentukan konvensi timezone (`UTC` di DB, konversi eksplisit `Asia/Jakarta` untuk input/tampilan).
3. **Seragamkan Kontrak Kode Awal:**
   - Pastikan signature `RecommendationEngineInterface` seragam antara file kode dan arsitektur.
   - Buat Enum `DayOfWeek` (`MONDAY..SUNDAY`) dan lengkapi 8 komponen Blade di Fase 0 sesuai `DESIGN_TeamMatch.md`.

### B. Saat Implementasi Fase 2–10
4. **Gunakan `ROUTES_CONTRACT_TeamMatch.md` sebagai Acuan Tunggal Route & Respons Blade PRG** (dan jadikan 3 rute JSON internal terpisah secara tegas).
5. **Gunakan Versioned Cache Key** untuk cache rekomendasi agar invalidasi instan & kompatibel di semua cache driver (Redis/Database/Array).
6. **Bangun Model Factories Bersamaan dengan Models (Fase 1)** agar setiap fase berikutnya memiliki Unit & Feature Test yang bersih, cepat, dan deterministik.
7. **Sediakan `AuditLogService` Terpusat** bersama `AuditActivityObserver` untuk mencatat aksi bisnis custom + alasan (`reason`) secara immutable.
8. **Terapkan Validasi Keamanan Ketat di Setiap FormRequest:** `url:http,https` untuk URL eksternal, `mimetypes:image/jpeg,image/png,image/webp` untuk foto, dan aturan `x-text` (tanpa `x-html`) pada tampilan chat Alpine.js.

### C. Sebelum Rilis Produksi
9. **Tambahkan Fase 11 (Deployment & Hardening):** Docker Compose 7 container (`nginx`, `app`, `reverb`, `worker`, `scheduler`, `postgres`, `redis`), konfigurasi Nginx untuk HTTP + WSS (`/app`), security headers, `.env.production.example`, dan checklist verifikasi `NFR-01`–`NFR-07`.

---

## 5. Keputusan Arsitektur Terkonfirmasi (`APPROVED`)

Seluruh 12 keputusan berikut telah disetujui dan menjadi acuan resmi implementasi:

| ID | Topik | Keputusan Final (`APPROVED`) |
| :---: | :--- | :--- |
| **DEC-01** | **Status Baca Group Chat (`AUD-09`)** | Tambahkan `last_read_at TIMESTAMPTZ NULL` pada tabel `conversation_members` untuk pelacakan status baca per peserta. |
| **DEC-02** | **Status `team_members` Saat Tim `COMPLETED` (`AUD-04`)** | Izinkan `COMPLETED` hanya saat kompetisi `CLOSED`, pertahankan `team_members.status = ACTIVE` sebagai arsip riwayat, filter tim aktif & beban dosen lewat `teams.status != 'COMPLETED'`, dan otomatis batalkan seluruh pending requests pada tim tersebut. |
| **DEC-03** | **Database Testing (`AUD-21`)** | Gunakan database PostgreSQL khusus testing (`teammatch_test`) pada `phpunit.xml` / `.env.testing` menggantikan SQLite. |
| **DEC-04** | **Penyimpanan & Akses Foto Profil (`AUD-19`)** | Simpan foto di `local` private disk (`storage/app/private/avatars/<uuid>.<ext>`) dan sajikan via route terautentikasi `GET /avatars/{user}` (`auth`, `active`, `Cache-Control: private, max-age=3600`). |
| **DEC-05** | **Verifikasi Email Akun Buatan Admin (`AUD-17`)** | Isi `email_verified_at = now()` secara otomatis saat Admin membuat akun (`lecturer`/`admin`) melalui `/admin/users`. |
| **DEC-06** | **Signature `RecommendationEngineInterface` (`AUD-06`)** | Gunakan Eloquent Model Binding (`Competition $competition`, `Team $team`) sesuai `ARCHITECTURE_TeamMatch.md` §5.1. |
| **DEC-07** | **Status Akhir Pending Requests Saat Auto-Close (`AUD-15`)** | `join_requests` → `CANCELLED` (`cancel_reason = 'Kompetisi telah ditutup'`), sedangkan `invitations` & `advisor_requests` → `EXPIRED`. |
| **DEC-08** | **Direktori Dosen Pembimbing (`AUD-03`)** | Terintegrasi di Tab 5 (`Dosen Pembimbing`) pada `teams/show.blade.php` dengan pencarian & filter prodi/keahlian. |
| **DEC-09** | **Hapus Data Master Terpakai (`AUD-03`)** | Tolak penghapusan `Skill` atau `Interest` yang masih berelasi dengan user/tim (redirect + flash `error` informatif). |
| **DEC-10** | **Intervensi Admin: Lepas vs Ganti Dosen (`AUD-03`)** | Cukup aksi Lepas Dosen (`DELETE /admin/teams/{team}/advisor` + wajib `reason`) sesuai `ROUTES_CONTRACT` §2.11. |
| **DEC-11** | **Aturan Normalisasi URL Panduan (`AUD-10`)** | Trim, lowercase host, hapus skema `http(s)://`, hapus prefix `www.`, hapus trailing slash `/`, buang parameter tracking (`utm_*`, `fbclid`, `gclid`), dan urutkan sisa query. |
| **DEC-12** | **Driver Cache/Queue/Session di Dev Lokal (`AUD-24`)** | Dev lokal Windows memakai driver `database` (atau Redis jika tersedia) dengan pola *versioned cache key* yang driver-agnostic; produksi wajib **Redis 7+**. |
