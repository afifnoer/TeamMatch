# Web Routes, Form & Internal AJAX Contract — TeamMatch

| Atribut | Detail |
| :--- | :--- |
| **Nama Sistem** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Versi Dokumen** | 1.1 — Laravel 13 Full-Stack Blade (Selaras dengan `PRD` v2.3, `SRS` v1.2, `ARCHITECTURE` v1.2 & Keputusan `DEC-01`–`DEC-20`) |
| **Gaya Komunikasi** | Server-Rendered **Blade** (`routes/web.php`) + **3 Route JSON Internal** untuk Alpine.js & Laravel Echo/Reverb |
| **Autentikasi & CSRF** | Session Auth (`web` guard) + `PreventRequestForgery` (`@csrf` pada form, `X-CSRF-TOKEN` pada `fetch`) |

---

## Daftar Isi

1. [Konvensi Global Route, Middleware & Flash Message](#1-konvensi-global-route-middleware--flash-message)
2. [Daftar Lengkap Web Routes (`routes/web.php`)](#2-daftar-lengkap-web-routes-routeswebphp)
3. [Kontrak Input Form & Validasi Utama](#3-kontrak-input-form--validasi-utama)
4. [Kontrak Route JSON Internal & Event Real-Time (Reverb)](#4-kontrak-route-json-internal--event-real-time-reverb)
5. [Katalog Penanganan Error Bisnis & Pesan Standar](#5-katalog-penanganan-error-bisnis--pesan-standar)

---

## 1. Konvensi Global Route, Middleware & Flash Message

### 1.1 Alias Middleware
| Alias | Fungsi | Perilaku Saat Gagal |
| :--- | :--- | :--- |
| `guest` | Hanya untuk pengunjung belum login | Redirect ke `route('dashboard')` |
| `auth` | Wajib sudah login (menyimpan URL tujuan di session untuk *Smart Redirect* `BR-27`) | Redirect ke `route('login')` + flash `info` |
| `active` | Cek `auth()->user()->is_active === true` | Logout paksa + redirect ke `login` + flash `error` |
| `verified` | Cek `email_verified_at !== null` (Laravel bawaan) | Redirect ke `route('verification.notice')` |
| `role:<r>` | Cek peran (`student`, `lecturer`, `admin`, atau gabungan `student,lecturer,admin`) | HTTP `403 Forbidden` |
| `profile.completed` | Cek `profile_completion >= config('teammatch.profile_completion_min')` (70%) | Redirect ke `route('student.profile.edit')` + flash `warning` |
| `throttle:<name>` | Pembatasan frekuensi request (`auth`: 5/mnt, `suggest`: 60/mnt) | HTTP `429 Too Many Requests` |

### 1.2 Standar Respons Blade & Session Flash
- **Halaman (`GET`):** Mengembalikan `view('...', [...])` dengan data ter-filter aman (tanpa PII pada halaman publik/detail tim sesuai `SR-03`).
- **Aksi Mutasi (`POST`/`PUT`/`PATCH`/`DELETE`):** Mengembalikan `redirect()->route(...)->with('success', '...')` (pola **Post/Redirect/Get** agar aman saat browser di-refresh).
- **Kunci Flash Message Standar:** `session('success')`, `session('error')`, `session('warning')`, `session('info')`.
- **Error Validasi:** Otomatis kembali (`back()->withErrors(...)->withInput()`) dan ditampilkan di Blade melalui `@error('field')` + `old('field')`.

### 1.3 Alur *Smart Redirect* Landing Page (`BR-27`)
1. Pengunjung belum login mengklik `GET /competitions/{competition}` dari Landing Page.
2. Middleware `auth` menyimpan `/competitions/{competition}` ke `session('url.intended')` dan mengalihkan ke `GET /login` disertai flash `info`: *"Silakan masuk terlebih dahulu untuk melihat detail lomba dan daftar tim yang tersedia."*
3. Setelah `POST /login` berhasil, controller mengeksekusi `return redirect()->intended(route('dashboard'));` sehingga pengguna langsung mendarat di halaman detail lomba tersebut.

---

## 2. Daftar Lengkap Web Routes (`routes/web.php`)

### 2.1 Publik & Landing Page
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `landing` | `LandingController@index` | `web` | Landing Page (Beranda, Fitur Utama, Cara Kerja, Daftar Lomba `OPEN` + statistik agregat tanpa PII) |

### 2.2 Autentikasi, Verifikasi Email & Reset Password
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/register` | `register` | `Auth\RegisterController@create` | `guest` | Form pendaftaran mahasiswa |
| `POST` | `/register` | `register.store` | `Auth\RegisterController@store` | `guest`, `throttle:auth` | Buat akun + profil kosong + kirim email verifikasi |
| `GET` | `/login` | `login` | `Auth\LoginController@create` | `guest` | Form masuk |
| `POST` | `/login` | `login.store` | `Auth\LoginController@store` | `guest`, `throttle:auth` | Validasi kredensial + `redirect()->intended()` |
| `POST` | `/logout` | `logout` | `Auth\LoginController@destroy` | `auth` | Hapus sesi & redirect ke `/` |
| `GET` | `/email/verify` | `verification.notice` | `Auth\EmailVerificationController@notice` | `auth` | Halaman instruksi verifikasi email |
| `GET` | `/email/verify/{id}/{hash}` | `verification.verify` | `Auth\EmailVerificationController@verify` | `auth`, `signed` | Verifikasi tautan email |
| `POST` | `/email/verification-notification` | `verification.send` | `Auth\EmailVerificationController@resend` | `auth`, `throttle:auth` | Kirim ulang email verifikasi |
| `GET` | `/forgot-password` | `password.request` | `Auth\PasswordResetController@request` | `guest` | Form lupa kata sandi |
| `POST` | `/forgot-password` | `password.email` | `Auth\PasswordResetController@sendLink` | `guest`, `throttle:auth` | Kirim tautan reset password |
| `GET` | `/reset-password/{token}` | `password.reset` | `Auth\PasswordResetController@resetForm` | `guest` | Form kata sandi baru |
| `POST` | `/reset-password` | `password.update` | `Auth\PasswordResetController@update` | `guest`, `throttle:auth` | Simpan password baru & batalkan sesi lama |

### 2.3 Dashboard Redirector & Utilitas Terautentikasi
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/dashboard` | `dashboard` | `DashboardRedirectController` | `auth`, `active` | Redirect otomatis ke `student.dashboard`, `lecturer.dashboard`, atau `admin.dashboard` |
| `GET` | `/avatars/{user}` | `avatars.show` | `AvatarController@show` | `auth`, `active` | Sajikan foto profil dari `local` private disk (`Cache-Control: private, max-age=3600` — `DEC-04`) |

### 2.4 Profil Mahasiswa & Atribut (`role:student`)
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/student/dashboard` | `student.dashboard` | `Student\DashboardController@index` | `auth`, `active`, `role:student` | Dashboard Mahasiswa |
| `GET` | `/student/profile` | `student.profile.edit` | `Student\ProfileController@edit` | `auth`, `active`, `role:student` | Halaman Profil + meteran kelengkapan (`0–100%`) |
| `PUT` | `/student/profile` | `student.profile.update` | `Student\ProfileController@update` | `auth`, `active`, `role:student` | Update data diri, status ketersediaan, pengalaman, portofolio |
| `POST` | `/student/profile/photo` | `student.profile.photo.store` | `Student\ProfileController@uploadPhoto` | `auth`, `active`, `role:student` | Upload foto aman (UUID, MIME, maks. 2 MB) |
| `DELETE` | `/student/profile/photo` | `student.profile.photo.destroy` | `Student\ProfileController@deletePhoto` | `auth`, `active`, `role:student` | Hapus foto profil |
| `PUT` | `/student/profile/skills` | `student.profile.skills.sync` | `Student\ProfileAttributeController@syncSkills` | `auth`, `active`, `role:student` | Bulk sync keahlian + level |
| `PUT` | `/student/profile/interests` | `student.profile.interests.sync` | `Student\ProfileAttributeController@syncInterests` | `auth`, `active`, `role:student` | Bulk sync minat |
| `PUT` | `/student/profile/availabilities` | `student.profile.availabilities.sync` | `Student\ProfileAttributeController@syncAvailabilities` | `auth`, `active`, `role:student` | Bulk sync jadwal ketersediaan per hari |

### 2.5 Kompetisi (Semua Peran Terautentikasi)
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/competitions` | `competitions.index` | `CompetitionController@index` | `auth`, `active` | Katalog 2 tab: `OPEN` (Aktif) & `CLOSED` (Arsip) |
| `GET` | `/competitions/check-duplicate` | `competitions.check-duplicate` | `CompetitionController@checkDuplicate` | `auth`, `active`, `throttle:suggest` | **JSON Internal** — saran otomatis saat mengetik (`q >= 3` huruf) |
| `GET` | `/competitions/create` | `competitions.create` | `CompetitionController@create` | `auth`, `active`, `verified` | Form unggah lomba (hanya isi batas akhir pendaftaran) |
| `POST` | `/competitions` | `competitions.store` | `CompetitionController@store` | `auth`, `active`, `verified` | Simpan lomba (anti-duplikat persis & limit 3/hari mahasiswa) |
| `GET` | `/competitions/{competition}` | `competitions.show` | `CompetitionController@show` | `auth`, `active` | Detail lomba + daftar tim tersedia + filter posisi/skill/slot (`BR-25`) |
| `GET` | `/competitions/{competition}/edit` | `competitions.edit` | `CompetitionController@edit` | `auth`, `active`, `verified` | Form edit (Policy `BR-24`: pengunggah bila `teams_count == 0`, atau Admin) |
| `PUT` | `/competitions/{competition}` | `competitions.update` | `CompetitionController@update` | `auth`, `active`, `verified` | Simpan perubahan kompetisi |
| `DELETE` | `/competitions/{competition}` | `competitions.destroy` | `CompetitionController@destroy` | `auth`, `active`, `verified` | Hapus kompetisi (Policy `BR-24`) |

### 2.6 Eksplorasi Tim & Rekomendasi (Mahasiswa)
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/teams/explore` | `teams.explore` | `Student\ExploreTeamController@index` | `auth`, `active`, `role:student` | Menu **Cari Tim** — Tab *Rekomendasi Untukmu* (Mode A) & Tab *Semua Tim* |
| `GET` | `/teams/{team}/public` | `teams.public.show` | `Student\ExploreTeamController@show` | `auth`, `active` | Halaman Detail Tim untuk non-anggota (tanpa PII, tombol Gabung Tim; jika pengakses adalah anggota aktif tim, otomatis redirect ke `teams.show` — `DEC-19`) |

### 2.7 Tim Saya, Manajemen Tim & Posisi (Mahasiswa & Ketua Tim)
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/my-teams` | `teams.my` | `TeamController@myTeams` | `auth`, `active`, `role:student` | Menu **Tim Saya** (Tab Aktif, Tab Riwayat Selesai, atau *Empty State*) |
| `GET` | `/teams/create` | `teams.create` | `TeamController@create` | `auth`, `active`, `verified`, `role:student`, `profile.completed` | Form 2 langkah Buat Tim (support `?competition_id=`) |
| `POST` | `/teams` | `teams.store` | `TeamController@store` | `auth`, `active`, `verified`, `role:student`, `profile.completed` | Simpan tim (`OPEN`/`CLOSED`) + ketua otomatis `ACTIVE` + buat chat tim |
| `GET` | `/teams/{team}` | `teams.show` | `TeamController@show` | `auth`, `active`, `role:student` | Detail Tim Saya (1 tab Anggota / 5 tab Ketua termasuk Cari Kandidat Mode B & Direktori Dosen; support `?tab=...`; jika mahasiswa non-anggota mengakses, otomatis redirect ke `teams.public.show` — `DEC-19`) |
| `PUT` | `/teams/{team}` | `teams.update` | `TeamController@update` | `auth`, `active`, `verified`, `role:student` | Update info, `min_members`/`max_members` (`DEC-15`), minat & jadwal anti-overlap tim (Policy: Ketua) |
| `PATCH` | `/teams/{team}/status` | `teams.status.update` | `TeamController@updateStatus` | `auth`, `active`, `verified`, `role:student` | Saklar `OPEN` ↔ `CLOSED` atau tandai `COMPLETED` (Policy: Ketua) |
| `DELETE` | `/teams/{team}` | `teams.destroy` | `TeamController@destroy` | `auth`, `active`, `verified`, `role:student` | Bubarkan/hapus tim bila ketua sendirian (`BR-15`) |
| `POST` | `/teams/{team}/requirements` | `teams.requirements.store` | `TeamRequirementController@store` | `auth`, `active`, `verified`, `role:student` | Tambah posisi (FE/BE) + kuota + skill (Policy: Ketua) |
| `PUT` | `/teams/{team}/requirements/{requirement}` | `teams.requirements.update` | `TeamRequirementController@update` | `auth`, `active`, `verified`, `role:student` | Edit posisi & skill (Policy: Ketua) |
| `DELETE` | `/teams/{team}/requirements/{requirement}` | `teams.requirements.destroy` | `TeamRequirementController@destroy` | `auth`, `active`, `verified`, `role:student` | Hapus posisi (Policy: Ketua) |
| `DELETE` | `/teams/{team}/members/{user}` | `teams.members.remove` | `TeamMemberController@remove` | `auth`, `active`, `verified`, `role:student` | Ketua mengeluarkan anggota (Policy: Ketua) |
| `POST` | `/teams/{team}/leave` | `teams.leave` | `TeamMemberController@leave` | `auth`, `active`, `verified`, `role:student` | Anggota biasa keluar sendiri saat lomba `OPEN` (`BR-14`) |
| `POST` | `/teams/{team}/transfer-leader` | `teams.transfer-leader` | `TeamMemberController@transferLeader` | `auth`, `active`, `verified`, `role:student` | Alihkan jabatan ketua ke anggota aktif lain (`BR-15`) |

### 2.8 Rekrutmen: Join Request & Invitation
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/recruitment` | `recruitment.index` | `Student\RecruitmentPageController@index` | `auth`, `active`, `role:student` | Menu **Rekrutmen** (Tab *Undangan Masuk* & Tab *Lamaran Saya*) |
| `POST` | `/teams/{team}/join-requests` | `join-requests.store` | `JoinRequestController@store` | `auth`, `active`, `verified`, `role:student`, `profile.completed` | Kirim lamaran dengan posisi target (`BR-13`) |
| `POST` | `/join-requests/{joinRequest}/accept` | `join-requests.accept` | `JoinRequestController@accept` | `auth`, `active`, `verified`, `role:student` | Ketua terima lamaran (`lockForUpdate`, Auto-Cancel, Auto-Full) |
| `POST` | `/join-requests/{joinRequest}/reject` | `join-requests.reject` | `JoinRequestController@reject` | `auth`, `active`, `verified`, `role:student` | Ketua tolak lamaran |
| `POST` | `/join-requests/{joinRequest}/cancel` | `join-requests.cancel` | `JoinRequestController@cancel` | `auth`, `active`, `verified`, `role:student` | Pemohon batalkan lamaran `PENDING` |
| `POST` | `/teams/{team}/invitations` | `invitations.store` | `InvitationController@store` | `auth`, `active`, `verified`, `role:student` | Ketua kirim undangan kandidat + posisi target + batas waktu (`SR-04`) |
| `POST` | `/invitations/{invitation}/accept` | `invitations.accept` | `InvitationController@accept` | `auth`, `active`, `verified`, `role:student`, `profile.completed` | Mahasiswa terima undangan (`lockForUpdate`, Auto-Cancel, Auto-Full) |
| `POST` | `/invitations/{invitation}/reject` | `invitations.reject` | `InvitationController@reject` | `auth`, `active`, `verified`, `role:student` | Mahasiswa tolak undangan |
| `POST` | `/invitations/{invitation}/cancel` | `invitations.cancel` | `InvitationController@cancel` | `auth`, `active`, `verified`, `role:student` | Ketua batalkan undangan `PENDING` |

### 2.9 Pengajuan & Pembimbingan Dosen Pembimbing
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `POST` | `/teams/{team}/advisor-requests` | `advisor-requests.store` | `AdvisorRequestController@store` | `auth`, `active`, `verified`, `role:student` | Ketua ajukan dosen pembimbing (`min_members` terpenuhi, maks. 1 `PENDING`) |
| `POST` | `/advisor-requests/{advisorRequest}/cancel` | `advisor-requests.cancel` | `AdvisorRequestController@cancel` | `auth`, `active`, `verified`, `role:student` | Ketua batalkan pengajuan `PENDING` |
| `DELETE` | `/teams/{team}/advisor` | `teams.advisor.detach` | `AdvisorRequestController@detachByLeader` | `auth`, `active`, `verified`, `role:student` | Ketua lepas dosen pembimbing saat lomba `OPEN` |
| `GET` | `/lecturer/dashboard` | `lecturer.dashboard` | `Lecturer\DashboardController@index` | `auth`, `active`, `role:lecturer` | Dashboard Dosen + saklar cepat status ketersediaan |
| `GET` | `/lecturer/profile` | `lecturer.profile.edit` | `Lecturer\ProfileController@edit` | `auth`, `active`, `role:lecturer` | Halaman Profil Dosen |
| `PUT` | `/lecturer/profile` | `lecturer.profile.update` | `Lecturer\ProfileController@update` | `auth`, `active`, `verified`, `role:lecturer` | Update prodi, bidang keahlian, & status (`AVAILABLE`/`FULL`) |
| `GET` | `/lecturer/advisor-requests` | `lecturer.requests.index` | `Lecturer\AdvisorController@requests` | `auth`, `active`, `role:lecturer` | Menu **Pengajuan Bimbingan** masuk |
| `POST` | `/advisor-requests/{advisorRequest}/accept` | `advisor-requests.accept` | `AdvisorRequestController@accept` | `auth`, `active`, `verified`, `role:lecturer` | Dosen terima → resmi jadi pembimbing & otomatis masuk Chat Tim |
| `POST` | `/advisor-requests/{advisorRequest}/reject` | `advisor-requests.reject` | `AdvisorRequestController@reject` | `auth`, `active`, `verified`, `role:lecturer` | Dosen tolak (+ alasan opsional) |
| `GET` | `/lecturer/teams` | `lecturer.teams.index` | `Lecturer\AdvisorController@teams` | `auth`, `active`, `role:lecturer` | Menu **Tim Bimbingan** (Tab Aktif & Tab Riwayat `COMPLETED`) |
| `GET` | `/lecturer/teams/{team}` | `lecturer.teams.show` | `Lecturer\AdvisorController@showTeam` | `auth`, `active`, `role:lecturer` | Detail tim bimbingan (read-only + tombol Chat & Mundur) |
| `POST` | `/lecturer/teams/{team}/resign` | `lecturer.teams.resign` | `AdvisorRequestController@resignByLecturer` | `auth`, `active`, `verified`, `role:lecturer` | Dosen mundur dari bimbingan (`reason` wajib jika lomba sudah `CLOSED`) |

### 2.10 Ruang Chat Tim & Notifikasi
| Method | URI | Route Name | Controller@Method | Middleware | Keterangan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/chat` | `chat.index` | `ChatController@index` | `auth`, `active`, `role:student,lecturer` | Daftar percakapan tim |
| `GET` | `/chat/{conversation}` | `chat.show` | `ChatController@show` | `auth`, `active`, `role:student,lecturer` | Ruang chat tim (Policy: hanya `conversation_members`) |
| `POST` | `/chat/{conversation}/messages` | `chat.messages.store` | `ChatController@storeMessage` | `auth`, `active`, `role:student,lecturer` | **JSON Internal** — kirim pesan + broadcast Reverb (tolak jika tim `COMPLETED`) |
| `POST` | `/chat/{conversation}/read` | `chat.read` | `ChatController@markRead` | `auth`, `active`, `role:student,lecturer` | **JSON Internal** — tandai pesan di ruang chat sudah dibaca |
| `GET` | `/notifications` | `notifications.index` | `NotificationController@index` | `auth`, `active` | Halaman daftar notifikasi |
| `POST` | `/notifications/{notification}/read` | `notifications.read` | `NotificationController@markRead` | `auth`, `active` | Tandai 1 notifikasi dibaca (support redirect atau JSON) |
| `POST` | `/notifications/read-all` | `notifications.read-all` | `NotificationController@markAllRead` | `auth`, `active` | Tandai semua notifikasi dibaca |

### 2.11 Panel Admin (`/admin/*`, Middleware: `auth`, `active`, `role:admin`)
| Method | URI | Route Name | Controller@Method | Keterangan |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/admin/dashboard` | `admin.dashboard` | `Admin\DashboardController@index` | Dashboard statistik & laporan tim per kompetisi |
| `GET` | `/admin/competitions` | `admin.competitions.index` | `Admin\CompetitionController@index` | Manajemen seluruh kompetisi (`OPEN`/`CLOSED`) |
| `PATCH` | `/admin/competitions/{competition}/verify` | `admin.competitions.verify` | `Admin\CompetitionController@verify` | Beri/cabut lencana **✓ Terverifikasi** |
| `PATCH` | `/admin/competitions/{competition}/extend` | `admin.competitions.extend` | `Admin\CompetitionController@extend` | Perpanjang `registration_end` (otomatis buka lagi ke `OPEN`) |
| `PATCH` | `/admin/competitions/{competition}/close` | `admin.competitions.close` | `Admin\CompetitionController@close` | Tutup paksa kompetisi spam/dibatalkan (`CLOSED`) |
| `GET` | `/admin/teams` | `admin.teams.index` | `Admin\TeamController@index` | Pengawasan seluruh tim lintas kompetisi |
| `GET` | `/admin/teams/{team}` | `admin.teams.show` | `Admin\TeamController@show` | Detail pengawasan tim + panel intervensi darurat |
| `DELETE` | `/admin/teams/{team}/members/{user}` | `admin.teams.members.remove` | `Admin\TeamController@removeMember` | Intervensi darurat: keluarkan anggota (+ wajib `reason` ke audit log) |
| `DELETE` | `/admin/teams/{team}/advisor` | `admin.teams.advisor.detach` | `Admin\TeamController@detachAdvisor` | Intervensi darurat: lepas dosen pembimbing (+ wajib `reason`) |
| `DELETE` | `/admin/teams/{team}` | `admin.teams.destroy` | `Admin\TeamController@destroy` | Bubarkan tim bermasalah/spam (+ wajib `reason`) |
| `GET` | `/admin/users` | `admin.users.index` | `Admin\UserController@index` | Daftar akun (filter Mahasiswa / Dosen / Admin) |
| `GET` | `/admin/users/create` | `admin.users.create` | `Admin\UserController@create` | Form tambah akun baru (terutama akun **Dosen** & **Admin**) |
| `POST` | `/admin/users` | `admin.users.store` | `Admin\UserController@store` | Simpan akun baru (auto-verified `email_verified_at = now()` — `DEC-05`, + `lecturer_profiles` jika role `lecturer`) |
| `PUT` | `/admin/users/{user}` | `admin.users.update` | `Admin\UserController@update` | Edit data akun via modal/inline di `/admin/users` *(tanpa hard-delete user — `DEC-19`)* |
| `PATCH` | `/admin/users/{user}/toggle-active` | `admin.users.toggle-active` | `Admin\UserController@toggleActive` | Aktifkan / blokir akun spam (otomatis hentikan sesi) |
| `GET` | `/admin/master` | `admin.master.index` | `Admin\MasterDataController@index` | Halaman 2 tab: Master Keahlian (*Skills*) & Minat (*Interests*) |
| `POST/PUT/DELETE` | `/admin/master/skills[/{skill}]` | `admin.master.skills.*` | `Admin\SkillController` | CRUD Master Skills |
| `POST/PUT/DELETE` | `/admin/master/interests[/{interest}]` | `admin.master.interests.*` | `Admin\InterestController` | CRUD Master Interests |
| `GET` | `/admin/activity-logs` | `admin.activity-logs.index` | `Admin\ActivityLogController@index` | Halaman Audit Log (filter user, aksi, tanggal — *read-only*) |

---

## 3. Kontrak Input Form & Validasi Utama

| Form / Aksi | Field `name="..."` & Aturan Validasi Laravel |
| :--- | :--- |
| **Register Mahasiswa** (`POST /register`) | `name` (`required\|string\|min:2\|max:120`), `email` (`required\|email\|unique:users,email`), `password` (`required\|confirmed\|min:8\|letters\|numbers`), `nim` (`required\|string\|max:50\|unique:student_profiles,nim`), `prodi` (`required\|string\|max:120`, pilih dari daftar baku `config('teammatch.prodi_options')` + trim spasi tunggal — `DEC-18`) |
| **Unggah Kompetisi** (`POST /competitions`) | `name` (`required\|string\|min:3\|max:255`), `organizer` (`required\|string\|min:2\|max:255`), `competition_type` (`required\|string\|max:80`, daftar baku `config('teammatch.competition_types')` — `DEC-18`), `description` (`required\|string`), `registration_end` (`required\|date\|after:now`, di-parse WIB → UTC), `location` (`nullable\|string\|max:255`), `guide_url` (`nullable\|url:http,https\|max:255`) |
| **Buat Tim (2 Langkah)** (`POST /teams`) | `competition_id` (`required\|exists:competitions,id`), `name` (`required\|string\|min:3\|max:120`), `description` (`required\|string`), `min_members` (`required\|integer\|min:2`), `max_members` (`required\|integer\|gte:min_members`), `initial_status` (`required\|in:OPEN,CLOSED`), `interest_ids` (`nullable\|array`), `availabilities` (`nullable\|array`, validasi `end_time > start_time` & anti-overlap hari sama — `DEC-17`), `requirements` (`nullable\|array`, validasi total `SUM(quota) <= max_members - 1` — `DEC-13`), `requirements.*.role_name` (`required\|string\|max:100`), `requirements.*.quota` (`required\|integer\|min:1`), `requirements.*.skill_ids` (`nullable\|array`) |
| **Edit Tim** (`PUT /teams/{team}`) | `name`, `description`, `min_members` (`>= 2`; jika sudah ada dosen/pengajuan `PENDING`, tidak boleh `> active_members_count`), `max_members` (`>= min_members`, `>= active_members_count`, dan `max_members - 1 >= SUM(requirements.quota)` — `DEC-15`), `interest_ids`, `availabilities` (anti-overlap hari sama) |
| **Kirim Join Request** (`POST /teams/{team}/join-requests`) | `team_requirement_id` (`nullable\|exists:team_requirements,id` — wajib pilih posisi yang masih punya sisa kuota; boleh `null` *"Anggota Umum"* hanya bila tim belum punya posisi atau semua posisi penuh sementara slot umum masih tersedia — `DEC-13`), `message` (`nullable\|string\|max:500`) |
| **Kirim Invitation** (`POST /teams/{team}/invitations`) | `receiver_id` (`required\|exists:users,id`), `team_requirement_id` (`nullable\|exists:team_requirements,id`), `message` (`nullable\|string\|max:500`), `expires_in_days` (`nullable\|integer\|min:1\|max:14`) |
| **Ajukan Dosen Pembimbing** (`POST /teams/{team}/advisor-requests`) | `lecturer_id` (`required\|exists:users,id`), `message` (`required\|string\|min:10\|max:1000`), `expires_in_days` (`nullable\|integer\|min:1\|max:14`) |
| **Tolak Pengajuan Dosen** (`POST /advisor-requests/{id}/reject`) | `rejection_reason` (`nullable\|string\|max:300`) |
| **Admin Perpanjang Deadline** (`PATCH /admin/competitions/{id}/extend`) | `registration_end` (`required\|date\|after:now`) |

---

## 4. Kontrak Route JSON Internal & Event Real-Time (Reverb)

Hanya **3 interaksi dinamis** yang memakai JSON internal (`fetch` dengan header `X-CSRF-TOKEN` dan cookie sesi `web` yang sama):

### 4.1 Live Duplicate Suggestion (`GET /competitions/check-duplicate?q=gemastik`)
```json
{
  "query": "gemastik",
  "matches": [
    {
      "id": 12,
      "name": "GEMASTIK 2026",
      "organizer": "Kemdikbudristek",
      "status": "OPEN",
      "is_verified": true,
      "open_teams_count": 5,
      "url": "/competitions/12"
    }
  ]
}
```

### 4.2 Kirim Pesan Chat (`POST /chat/{conversation}/messages`)
Request: `{ "message": "Halo Pak, progres backend sudah 70%." }`
Response (`201 Created`):
```json
{
  "id": 405,
  "conversation_id": 12,
  "sender": { "id": 15, "name": "Andi Pratama", "role": "student" },
  "message": "Halo Pak, progres backend sudah 70%.",
  "created_at": "2026-11-30T14:05:00Z",
  "created_at_human": "21:05 WIB"
}
```

### 4.3 Tandai Chat Dibaca (`POST /chat/{conversation}/read`)
Memperbarui `conversation_members.last_read_at = now()` milik pengguna yang sedang login (`DEC-01`).
Response (`200 OK`):
```json
{
  "conversation_id": 12,
  "last_read_at": "2026-11-30T14:06:00Z"
}
```

### 4.4 Kontrak `notifications.data` & Event WebSocket Laravel Reverb
Kolom `notifications.data` (`JSONB`) wajib menyimpan struktur standar `{ "url": "/...", "entity_type": "team|join_request|invitation|advisor_request|competition", "entity_id": 123 }` sehingga tautan notifikasi dan payload Reverb konsisten (`DEC-20`).

| Event Name | Channel | Payload Ringkas |
| :--- | :--- | :--- |
| `MessageSent` | `private-conversation.{conversationId}` | `{ id, conversation_id, sender: { id, name, role }, message, created_at_human }` |
| `NotificationCreated` | `private-user.{userId}` | `{ id, type, title, message, url, unread_count, created_at_human }` *(field `url` diambil dari `notifications.data['url']`)* |

---

## 5. Katalog Penanganan Error Bisnis & Pesan Standar

| Kondisi Error Bisnis | Aturan | Perilaku di Blade / HTTP | Pesan Ramah untuk Pengguna |
| :--- | :---: | :--- | :--- |
| Profil belum lengkap `< 70%` | `SRS-FR-03` | Redirect ke `student.profile.edit` + flash `warning` | *"Lengkapi profilmu hingga minimal 70% terlebih dahulu untuk melanjutkan."* |
| Duplikat lomba persis (`OPEN`) | `BR-22` | Redirect ke `competitions.show` (lomba yang ada) + flash `info` | *"Kompetisi ini sudah terdaftar! Kamu langsung diarahkan ke halaman lombanya."* |
| Melebihi batas 3 lomba/hari | `SR-09` | Back + flash `error` (`429`) | *"Batas unggah maksimal 3 kompetisi per hari telah tercapai."* |
| Sudah aktif di tim lain pada lomba sama | `BR-01`, `BR-08` | Back + flash `error` | *"Kamu sudah tergabung aktif di tim lain pada kompetisi ini."* |
| Kuota tim sudah penuh saat `accept` | `BR-05`, `BR-09` | Back + flash `error` | *"Kuota tim sudah penuh dan tidak dapat menerima anggota baru."* |
| Ketua coba keluar tanpa alihkan ketua | `BR-15` | Back + flash `warning` | *"Alihkan jabatan Ketua Tim ke anggota lain terlebih dahulu sebelum keluar."* |
| Anggota `< min_members` saat ajukan dosen | `BR-17` | Back + flash `warning` | *"Jumlah anggota aktif belum mencapai batas minimal tim untuk mengajukan Dosen Pembimbing."* |
| Tim masih punya pengajuan dosen `PENDING` | `BR-18` | Back + flash `warning` | *"Batalkan pengajuan dosen yang sedang menunggu sebelum mengajukan ke dosen lain."* |
| Kompetisi sudah `CLOSED` | `BR-26` | Back + flash `error` | *"Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia."* |
| Akses lintas kepemilikan / role salah | `SR-02`, `SR-04` | Halaman `403 Forbidden` | *"Anda tidak memiliki izin untuk mengakses atau mengubah data ini."* |
