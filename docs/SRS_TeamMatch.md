# Software Requirements Specification (SRS) — TeamMatch

| Atribut | Detail |
| :--- | :--- |
| **Nama Sistem** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Versi Dokumen** | 1.1 (Selaras dengan `PRD_TeamMatch.md` v2.2 & Arsitektur Full-Stack Laravel 13 Blade) |
| **Standar Acuan** | Adaptasi ISO/IEC/IEEE 29148 (Fokus Developer & QA-Ready) |
| **Cakupan Rilis** | Rilis Awal / MVP (Mesin Rekomendasi *Rule-Based* 5 Parameter; AI ditunda ke Tahap 7) |
| **Dokumen Terkait** | `PRD_TeamMatch.md` (Final) • `ARCHITECTURE_TeamMatch.md` • Berikutnya: `ROUTES_CONTRACT_TeamMatch.md`, `DESIGN_TeamMatch.md` |

---

## Daftar Isi

1. [Pendahuluan](#1-pendahuluan)
2. [Deskripsi Umum Sistem](#2-deskripsi-umum-sistem)
3. [Spesifikasi Kebutuhan Fungsional (`SRS-FR`)](#3-spesifikasi-kebutuhan-fungsional-srs-fr)
4. [Spesifikasi Matematis: Kelengkapan Profil & Mesin Rekomendasi](#4-spesifikasi-matematis-kelengkapan-profil--mesin-rekomendasi)
5. [Otomatisasi Terjadwal & Penanganan Concurrency](#5-otomatisasi-terjadwal--penanganan-concurrency)
6. [Kebutuhan Non-Fungsional (`SRS-NFR`) & Keamanan (`SRS-SR`)](#6-kebutuhan-non-fungsional-srs-nfr--keamanan-srs-sr)
7. [Matriks Ketertelusuran (*Traceability Matrix*)](#7-matriks-ketertelusuran-traceability-matrix)

---

## 1. Pendahuluan

### 1.1 Tujuan Dokumen
Dokumen ini menerjemahkan seluruh kebutuhan produk dari [PRD_TeamMatch.md](./PRD_TeamMatch.md) menjadi **spesifikasi fungsional dan non-fungsional yang tegas, terukur, dan dapat diuji (*testable*)**. Dokumen ini menjadi acuan langsung untuk penyusunan Arsitektur & Database (`ARCHITECTURE`), Kontrak Route & Form (`ROUTES_CONTRACT`), Desain UI (`DESIGN`), implementasi kode, dan pengujian QA.

### 1.2 Ruang Lingkup Perangkat Lunak
TeamMatch adalah aplikasi web *full-stack* (berbasis Laravel 13 + Blade) yang mencakup:
- **Area Publik:** Landing Page, statistik agregat, daftar lomba aktif (`OPEN`), dan mekanisme *smart redirect* ke halaman login.
- **Area Mahasiswa & Ketua Tim:** Autentikasi + verifikasi email + reset password, profil terukur (`>= 70%`), unggah lomba anti-duplikat, manajemen tim (`OPEN`/`CLOSED`/`FULL`/`COMPLETED`), pencarian & rekomendasi dua arah berbasis bobot (5 parameter), rekrutmen berbasis posisi (*Join Request* & *Invitation*), pengajuan Dosen Pembimbing, notifikasi, dan ruang chat tim.
- **Area Dosen Pembimbing:** Direktori & profil dosen, pengaturan status ketersediaan, persetujuan/penolakan pengajuan bimbingan (dapat membimbing beberapa tim), dan ruang chat tim.
- **Area Admin:** Manajemen akun (termasuk pembuatan akun dosen), data master (*Skills* & *Interests*), moderasi & verifikasi kompetisi, pengawasan & intervensi darurat tim, laporan, serta jejak audit (*Activity Logs*).

### 1.3 Definisi & Akronim
| Istilah | Definisi |
| :--- | :--- |
| **MVP** | *Minimum Viable Product* — rilis fungsional penuh tanpa lapisan AI (Tahap 1–6). |
| **Smart Redirect** | Pengalihan otomatis pengguna ke halaman tujuan awal (mis. detail lomba) tepat setelah berhasil login. |
| **PII** | *Personally Identifiable Information* — data pribadi sensitif seperti NIM, email, dan kontak. |
| **IDOR** | *Insecure Direct Object Reference* — celah keamanan ketika pengguna memanipulasi ID objek milik orang lain. |
| **Race Condition** | Kondisi balapan ketika dua permintaan paralel mengubah data terbatas yang sama (mis. sisa 1 slot kuota tim). |

---

## 2. Deskripsi Umum Sistem

### 2.1 Kelas Pengguna & Batasan Peran
| Peran Sistem | Identifikasi Teknis | Cakupan Akses Utama |
| :--- | :--- | :--- |
| **Guest (Publik)** | Belum terautentikasi | Landing Page, statistik agregat, daftar lomba `OPEN` (tanpa PII), Register, Login, Reset Password. |
| **Mahasiswa** | `role = student` | Profil, unggah lomba (maks. 3/hari), cari tim, rekomendasi Mode A, buat tim, kirim/batal join request, terima/tolak invitation, keluar tim, chat tim. |
| **Ketua Tim** | `role = student` **AND** `team.leader_id == user.id` | Seluruh hak Mahasiswa + kelola tim/posisi/status, rekomendasi Mode B, terima/tolak join request, kirim/batal invitation, keluarkan anggota, alihkan ketua, tandai `COMPLETED`, ajukan/batal/lepas dosen. |
| **Dosen Pembimbing** | `role = lecturer` | Kelola profil dosen & status ketersediaan, unggah lomba (otomatis terverifikasi), terima/tolak pengajuan bimbingan, mundur dari bimbingan, lihat detail & chat tim bimbingan. |
| **Admin** | `role = admin` | CRUD User, CRUD Master (Skills/Interests), moderasi/verifikasi/perpanjang deadline semua kompetisi, pengawasan & intervensi darurat tim, laporan, audit log. |

### 2.2 Asumsi & Batasan
1. **Tanpa Parameter Tujuan (*Goal*):** Sesuai keputusan PRD v2.2, entitas *Goal* tidak ada di sistem, profil, maupun rekomendasi.
2. **Status Kompetisi Hanya 2 Nilai:** `OPEN` dan `CLOSED` (Arsip), dikendalikan oleh `registration_end` (dan override Admin).
3. **Lapisan AI Ditunda:** Seluruh proses rekomendasi di MVP berjalan deterministik (*rule-based*) di dalam backend utama; antarmuka layanan rekomendasi tetap dibuat modular agar dapat disambungkan ke FastAPI + AI pada Tahap 7.
4. **Timezone Standar:** Seluruh perbandingan batas waktu (`registration_end`, `expires_at`) menggunakan zona waktu standar server (UTC di penyimpanan, dikonversi ke WIB/`Asia/Jakarta` di tampilan).

---

## 3. Spesifikasi Kebutuhan Fungsional (`SRS-FR`)

### `SRS-FR-01` — Halaman Utama Publik (Landing Page) & Smart Redirect
- **Aktor:** Guest, Pengguna Terautentikasi.
- **Input:** Kata kunci pencarian lomba (opsional), klik kartu detail lomba (`competition_id`).
- **Proses & Output:**
  1. Menampilkan navigasi (`Beranda`, `Fitur Utama`, `Cara Kerja`, `Lomba`, `Masuk`/`Daftar`, atau `Buka Dashboard` bila sesi aktif).
  2. Mengambil statistik agregat publik: total lomba `OPEN`, total tim terbentuk, total mahasiswa aktif, dan total dosen.
  3. Mengambil daftar lomba berstatus `OPEN` saja beserta `open_teams_count` (jumlah tim `OPEN` di lomba tersebut). **Dilarang** mengembalikan data PII (NIM, email, nama anggota tim).
  4. Saat Guest mengklik detail lomba `/competitions/{id}`: sistem menyimpan URL tujuan (*intended URL*) lalu mengarahkan ke halaman Login dengan pesan kontekstual. Setelah login berhasil, sistem otomatis mengarahkan ke `/competitions/{id}`.
- **Skenario Gagal:** Jika lomba yang dituju sudah dihapus saat *redirect*, arahkan ke daftar kompetisi dengan pesan informatif (`404`).
- **Acceptance Criteria:**
  - `AC-01.1`: Lomba berstatus `CLOSED` tidak muncul di daftar lomba Landing Page.
  - `AC-01.2`: Response publik tidak memuat field `email`, `nim`, atau daftar identitas anggota tim.
  - `AC-01.3`: Login setelah klik detail GEMASTIK 2026 langsung membuka halaman detail GEMASTIK 2026 (`BR-27`).

---

### `SRS-FR-02` — Autentikasi, Verifikasi Email & Reset Password
- **Aktor:** Guest, Semua Pengguna Terautentikasi.
- **Input & Validasi:**
  - **Register:** `name` (wajib, string 2–120), `email` (wajib, format email valid, unik), `password` (wajib, min. 8 karakter, kombinasi huruf & angka, terkonfirmasi), `nim` (wajib, string/numerik, unik), `prodi` (wajib, string 2–120).
  - **Login:** `email`, `password`.
  - **Reset Password:** `email` (meminta tautan reset), lalu `token`, `email`, `password` baru.
- **Proses & Output:**
  1. Register membuat akun `role = student` + profil mahasiswa kosong dalam satu transaksi atomik, menyimpan password dalam bentuk *hash*, dan mengirim tautan **verifikasi email** (kedaluwarsa mis. 60 menit).
  2. Pengguna yang belum memverifikasi email dibatasi akses mutasinya (tidak dapat mengunggah lomba, membuat tim, atau mengirim lamaran) hingga email terverifikasi.
  3. Login memvalidasi kredensial dan membuat sesi autentikasi aman (*session regeneration*). Logout menghapus sesi aktif.
  4. Reset Password memvalidasi token satu kali pakai, memperbarui hash password, dan membatalkan seluruh sesi lama.
- **Skenario Gagal:** Email/NIM duplikat → `422`; kredensial salah → `401`; percobaan login gagal berulang (>5x/menit) → `429 Too Many Requests`; token reset kedaluwarsa/tidak valid → `400`/`422`.
- **Acceptance Criteria:**
  - `AC-02.1`: Password tidak pernah tersimpan atau tampil dalam bentuk plaintext (`SR-07`).
  - `AC-02.2`: Akun dengan email belum terverifikasi ditolak (`403`) saat mencoba membuat tim atau mengunggah lomba.

---

### `SRS-FR-03` — Profil Mahasiswa, Atribut & Guard Kelengkapan (`>= 70%`)
- **Aktor:** Mahasiswa.
- **Input & Validasi:**
  - **Profil:** `prodi`, `semester` (integer 1–14), `bio` (maks. 1000 karakter), `availability_status` (`AVAILABLE`|`LIMITED`|`NOT_AVAILABLE`), `availability_description` (opsional, maks. 500), `experience` (opsional, maks. 2000), `portfolio_url` (opsional, format URL `http/https` valid).
  - **Foto Profil:** File gambar MIME aktual `image/jpeg`, `image/png`, `image/webp`; ukuran maks. `2 MB`.
  - **Skills (Bulk Sync):** Array `{ skill_id, level }`, dengan `skill_id` valid di master `skills` dan `level ∈ {BEGINNER, INTERMEDIATE, ADVANCED}`.
  - **Interests (Bulk Sync):** Array `interest_id` valid di master `interests`.
  - **Availabilities:** Array `{ day ∈ {MONDAY..SUNDAY}, start_time (HH:MM), end_time (HH:MM) }` dengan `end_time > start_time` dan tidak boleh ada slot tumpang tindih pada hari yang sama untuk user yang sama.
- **Proses & Output:**
  1. Setiap pembaruan profil, skill, minat, atau availability otomatis menghitung ulang `profile_completion` (rumus pada §4.1).
  2. Upload foto menghasilkan nama file acak (UUID), menghapus foto lama jika ada, dan menyimpan di penyimpanan terisolasi (`SR-08`).
- **Skenario Gagal:** MIME palsu / ukuran > 2 MB → `422`; slot jadwal tumpang tindih atau `end_time <= start_time` → `422`; `profile_completion < 70%` saat mencoba buat tim/melamar → `403` (`PROFILE_INCOMPLETE`).
- **Acceptance Criteria:**
  - `AC-03.1`: Mahasiswa dengan `profile_completion = 65%` tidak dapat membuat tim maupun mengirim join request.
  - `AC-03.2`: Mengubah skill/minat langsung memperbarui persentase `profile_completion` secara akurat.

---

### `SRS-FR-04` — Katalog, Unggah Anti-Duplikat & Detail Kompetisi
- **Aktor:** Admin, Dosen, Mahasiswa.
- **Input & Validasi:**
  - **Saran Live Anti-Duplikat:** Query string `q` (minimal 3 karakter).
  - **Unggah Kompetisi:** `name` (wajib, 3–255), `organizer` (wajib, 2–255), `description` (wajib), `competition_type` (wajib), `registration_end` (wajib, tanggal/waktu **di masa depan**), `location` (opsional), `guide_url` (opsional, URL valid).
- **Proses & Output:**
  1. **Live Duplicate Suggestion:** Saat mengetik `q` (≥ 3 karakter), sistem mengembalikan maks. 5 kompetisi yang mirip secara teks/trigram, diurutkan dengan status `OPEN` di paling atas, lengkap dengan `id`, `name`, `organizer`, `status`, dan `open_teams_count`.
  2. **Deteksi Duplikat Persis saat Simpan:** Sistem melakukan normalisasi teks (`lowercase`, hapus spasi ganda & tanda baca) untuk mengecek apakah sudah ada kompetisi berstatus `OPEN` dengan: (a) nama + tahun yang sama persis, **atau** (b) `guide_url` (dinormalisasi) yang sama persis. Jika ya → tolak (`409 CONFLICT`) dan sertakan `existing_competition_id` agar UI langsung mengarahkan ke lomba tersebut (`BR-22`). Kompetisi `CLOSED` tidak memblokir unggahan baru (`BR-23`).
  3. **Anti-Spam:** Untuk `role = student`, hitung jumlah kompetisi yang diunggah dalam 24 jam terakhir; jika sudah `>= 3` → tolak (`429`).
  4. **Status & Verifikasi Otomatis:** Kompetisi baru berstatus `OPEN`. Jika diunggah oleh `admin` atau `lecturer`, flag `is_verified = true` otomatis aktif; jika oleh `student`, `is_verified = false` (dapat diverifikasi Admin).
  5. **Edit/Hapus Pengunggah:** Mahasiswa/Dosen hanya boleh mengedit/menghapus kompetisi miliknya jika `teams_count == 0` (`BR-24`). Admin boleh mengedit/menghapus/memverifikasi/menutup/memperpanjang `registration_end` semua kompetisi. Jika Admin memperpanjang `registration_end > now()` pada lomba `CLOSED`, status otomatis kembali `OPEN`.
  6. **Halaman Detail Kompetisi:** Menampilkan detail lomba **sekaligus daftar tim terdaftar** (default filter `status = OPEN`, dapat difilter berdasarkan `role`, `skill`, `interest`, dan `has_slot`) (`BR-25`).
- **Acceptance Criteria:**
  - `AC-04.1`: Mengetik `"gem"` memunculkan *"GEMASTIK 2026"* jika sudah ada.
  - `AC-04.2`: Menyimpan `"  gemastik 2026 "` ketika `"GEMASTIK 2026"` masih `OPEN` ditolak (`409`) dengan ID lomba yang ada.
  - `AC-04.3`: Mahasiswa pengunggah tidak dapat menghapus lombanya (`403`) begitu ada minimal 1 tim yang terdaftar.
  - `AC-04.4`: Mahasiswa ditolak (`429`) saat mencoba mengunggah kompetisi ke-4 dalam sehari.

---

### `SRS-FR-05` — Manajemen Tim, Kebutuhan Posisi & Siklus Hidup Tim
- **Aktor:** Mahasiswa, Ketua Tim.
- **Prasyarat:** Email terverifikasi, `profile_completion >= 70%`, kompetisi berstatus `OPEN`.
- **Input & Validasi:**
  - **Buat Tim:** `competition_id` (wajib, status `OPEN`), `name` (wajib, 3–120), `description` (wajib), `min_members` (integer `>= 2`), `max_members` (integer `>= min_members`), `initial_status` (`OPEN` | `CLOSED`, default `OPEN`), `interests[]` (opsional), `availabilities[]` (opsional), `requirements[]` (opsional saat awal jika `CLOSED`; tiap item berisi `role_name`, `quota >= 1`, `description`, `skill_ids[]`).
  - **Ubah Status:** `OPEN` ↔ `CLOSED` (hanya boleh `OPEN` jika `active_members < max_members`, `BR-10`), atau tandai `COMPLETED`.
- **Proses & Output:**
  1. Cek `BR-01`: Jika pembuat tim sudah menjadi anggota `ACTIVE` di tim lain pada `competition_id` yang sama → tolak (`409`).
  2. Dalam satu transaksi: buat `team` (`leader_id = auth.id`), otomatis buat record `team_members` (`ACTIVE`, `role_name = 'Leader'`, `BR-02`), dan buat ruang percakapan (`conversation`) tim dengan ketua sebagai peserta pertama.
  3. **Kelola Posisi & Pengaturan:** Hanya Ketua Tim (`SR-02`, `BR-11`) yang dapat CRUD `team_requirements`, `team_interests`, `team_availabilities`, dan mengubah status tim.
  4. **Keluarkan Anggota:** Hanya Ketua Tim; tidak boleh mengeluarkan diri sendiri. Status anggota berubah menjadi `REMOVED`, dikeluarkan dari peserta chat tim, dan anggota menerima notifikasi.
  5. **Keluar Tim (*Self-Leave*):** Anggota biasa dapat keluar sendiri **hanya saat kompetisi `OPEN`** (`BR-14`). Status berubah menjadi `LEFT`, ketua menerima notifikasi, anggota dikeluarkan dari chat tim, dan tim `FULL` **tidak otomatis** berubah ke `OPEN`. Saat kompetisi `CLOSED`, permintaan self-leave ditolak (`403`).
  6. **Alihkan Jabatan Ketua:** Ketua dapat memindahkan `leader_id` ke salah satu anggota `ACTIVE` lain (`BR-15`). Anggota terpilih menerima notifikasi dan langsung memperoleh hak akses Ketua Tim.
  7. **Bubarkan / Hapus Tim:** Hanya Ketua Tim **jika jumlah anggota `ACTIVE` == 1** (ketua sendirian, `BR-15`). Seluruh join request, invitation, dan pengajuan dosen yang `PENDING` otomatis dibatalkan.
  8. **Tandai Tim Selesai (`COMPLETED`):** Hanya Ketua Tim. Mengubah status tim ke `COMPLETED`, mengunci perubahan anggota/rekrutmen, dan menandai pembimbingan dosen (jika ada) selesai sehingga beban bimbingan aktif dosen berkurang (`BR-14`, `BR-21`).
- **Acceptance Criteria:**
  - `AC-05.1`: Pembuat tim otomatis tercatat sebagai anggota aktif dan tim dengan `initial_status = CLOSED` tidak muncul di pencarian/rekomendasi.
  - `AC-05.2`: Ketua tim ditolak (`422`) jika mencoba keluar saat masih ada anggota aktif lain sebelum mengalihkan jabatan ketua.
  - `AC-05.3`: Mengeluarkan anggota atau *self-leave* dari tim `FULL` tetap menjaga status tim `FULL` sampai ketua membukanya lagi.

---

### `SRS-FR-06` — Pencarian Tim & Detail Tim
- **Aktor:** Semua Pengguna Terautentikasi.
- **Input:** Filter opsional: `q` (nama tim), `competition_id`, `role_name`, `skill_id`, `interest_id`, `prodi`, `status` (default `OPEN`), `has_slot` (boolean), `page`, `per_page`.
- **Proses & Output:**
  1. Mengembalikan daftar tim terpaginasi yang cocok beserta sisa slot (`max_members - active_members_count`), daftar posisi terbuka, dan keahlian yang dibutuhkan.
  2. Detail tim menampilkan info tim, kompetisi, ketua, anggota aktif, sisa slot per posisi, minat, jadwal tim, dan info Dosen Pembimbing (jika ada) — **tanpa menampilkan `nim`, `email`, atau kontak pribadi** (`SR-03`).
- **Acceptance Criteria:**
  - `AC-06.1`: Tim berstatus `CLOSED` tidak muncul pada pencarian default (`status = OPEN`).
  - `AC-06.2`: Response detail tim tidak mengandung field `nim` atau `email` anggota mana pun.

---

### `SRS-FR-07` — Rekrutmen: Permintaan Gabung (*Join Request*)
- **Aktor:** Mahasiswa (Pemohon), Ketua Tim (Peninjau).
- **Input & Validasi:** `team_id`, `team_requirement_id` (wajib dipilih dari posisi tim yang masih punya slot kosong; **atau** null/default *"Anggota Umum"* **hanya jika** tim belum mendefinisikan `team_requirements` sama sekali, `BR-13`), `message` (opsional, maks. 500 karakter).
- **Proses & Output:**
  1. **Kirim Permintaan:** Validasi `profile_completion >= 70%`, kompetisi `OPEN`, tim `OPEN`, sisa slot `> 0`, pemohon bukan ketua tim (`BR-03`), pemohon belum `ACTIVE` di kompetisi sama (`BR-01`), dan tidak ada request `PENDING` duplikat ke tim sama (`BR-04`). Buat status `PENDING` + kirim notifikasi ke ketua.
  2. **Batalkan (`CANCELLED`):** Hanya pemohon, selama status masih `PENDING`.
  3. **Tolak (`REJECTED`):** Hanya ketua tim, selama status masih `PENDING` + kirim notifikasi ke pemohon.
  4. **Terima (`ACCEPTED`):** Dijalankan dalam **transaksi DB + *row lock* pada tim**:
     - Verifikasi ulang status `PENDING`, kuota tim (`BR-05`), kuota posisi (jika ada), dan pemohon belum `ACTIVE` di tim lain pada kompetisi sama (`BR-01`).
     - Ubah status ke `ACCEPTED`, masukkan pemohon ke `team_members` (`ACTIVE`) pada posisi target, dan tambahkan ke `conversation_members` tim.
     - **Auto-Cancel (`BR-16`):** Batalkan otomatis seluruh `join_requests` dan `invitations` lain milik pemohon yang berstatus `PENDING` pada **kompetisi yang sama** + kirim notifikasi ke ketua tim lain yang terdampak.
     - **Auto-Full (`BR-09`):** Jika `active_members_count == max_members`, ubah `team.status = 'FULL'`.
     - Kirim notifikasi penerimaan ke pemohon.
- **Acceptance Criteria:**
  - `AC-07.1`: Mengirim 2 join request ke tim sama saat masih `PENDING` ditolak (`409`).
  - `AC-07.2`: Ketika 2 request diterima bersamaan untuk 1 slot terakhir, hanya 1 yang berhasil (`200`) dan yang kedua ditolak (`409 TEAM_QUOTA_FULL`).
  - `AC-07.3`: Diterima di Tim A otomatis membatalkan join request `PENDING` di Tim B pada lomba yang sama, namun **tidak** membatalkan lamaran di lomba berbeda.

---

### `SRS-FR-08` — Rekrutmen: Undangan Anggota (*Invitation*)
- **Aktor:** Ketua Tim (Pengirim), Mahasiswa (Penerima).
- **Input & Validasi:** `team_id`, `receiver_id`, `team_requirement_id` (atau *"Anggota Umum"*, `BR-13`), `message` (opsional, maks. 500), `expires_in_days` (default dari config mis. 3 hari, rentang 1–14 hari; otomatis dipotong agar tidak melewati `competition.registration_end`).
- **Proses & Output:**
  1. **Kirim Undangan:** Verifikasi 4 syarat anti-IDOR `SR-04` (`sender` adalah ketua tim, `team` milik `sender`, `receiver` adalah mahasiswa valid & bukan diri sendiri `BR-06`, kompetisi `OPEN`), tim `OPEN` & punya slot, `receiver` memenuhi syarat dasar (`profile_completion >= 70%`, belum `ACTIVE` di kompetisi sama, `BR-07`), dan tidak ada invitation `PENDING` duplikat untuk `(team_id, receiver_id)`. Buat status `PENDING` + notifikasi ke penerima.
  2. **Batalkan (`CANCELLED`):** Hanya ketua tim, selama `PENDING`.
  3. **Tolak (`REJECTED`):** Hanya penerima, selama `PENDING` + notifikasi ke ketua.
  4. **Terima (`ACCEPTED`):** Hanya penerima, dalam **transaksi DB + *row lock***:
     - Verifikasi belum melewati `expires_at` (jika lewat → ubah `EXPIRED` & tolak `410`/`422`), kuota tim tersedia (`BR-05`), penerima belum `ACTIVE` di kompetisi sama (`BR-08`).
     - Masukkan ke `team_members` (`ACTIVE`) & `conversation_members`, jalankan **Auto-Cancel (`BR-16`)**, cek **Auto-Full (`BR-09`)**, dan kirim notifikasi ke ketua.
- **Acceptance Criteria:**
  - `AC-08.1`: Ketua tim A tidak dapat mengirim undangan mengatasnamakan tim B (`403`).
  - `AC-08.2`: Undangan yang melewati `expires_at` tidak dapat diterima dan otomatis berstatus `EXPIRED`.

---

### `SRS-FR-09` — Direktori & Pengajuan Dosen Pembimbing
- **Aktor:** Ketua Tim, Dosen Pembimbing (`lecturer`).
- **Input & Validasi:**
  - **Profil Dosen:** `prodi`, `expertise` (bidang keahlian/minat riset), `advising_status` (`AVAILABLE` | `FULL`).
  - **Pengajuan Pembimbing:** `team_id`, `lecturer_id`, `message` (wajib, ringkasan ide tim maks. 1000 karakter), `expires_in_days` (default 3 hari, tidak melebihi `registration_end`).
  - **Keputusan Dosen:** `action` (`ACCEPT` | `REJECT`), `rejection_reason` (opsional, maks. 300 karakter).
- **Proses & Output:**
  1. **Direktori Dosen:** Menampilkan semua user `role = lecturer` lengkap dengan `prodi`, `expertise`, `advising_status`, dan `active_teams_count` (jumlah tim aktif yang sedang dibimbing, tidak termasuk tim `COMPLETED`).
  2. **Kirim Pengajuan:** Validasi pengirim = Ketua Tim, kompetisi `OPEN`, `active_members_count >= team.min_members` (`BR-17`), tim belum memiliki dosen pembimbing aktif, tim belum memiliki pengajuan dosen berstatus `PENDING` (`BR-18`), dan dosen target berstatus `AVAILABLE`. Buat status `PENDING` + notifikasi ke dosen.
  3. **Batalkan Pengajuan (`CANCELLED`):** Hanya Ketua Tim selama status `PENDING`.
  4. **Terima (`ACCEPTED`):** Hanya dosen penerima selama `PENDING` dan belum `EXPIRED`. Dosen resmi tercatat sebagai `advisor_id` pada tim, **otomatis ditambahkan ke `conversation_members` tim** (`BR-20`), dan ketua + anggota menerima notifikasi. **Satu dosen diperbolehkan menerima pengajuan dari banyak tim** (`BR-19`).
  5. **Tolak (`REJECTED`):** Hanya dosen penerima; simpan `rejection_reason` (jika diisi) + notifikasi ke ketua. Tim dapat langsung mengajukan ke dosen lain.
  6. **Lepas / Mundur Pembimbingan (`BR-21`):**
     - Saat kompetisi `OPEN`: Ketua dapat melepas dosen **atau** dosen dapat mengundurkan diri → `advisor_id` dikosongkan, dosen dikeluarkan dari `conversation_members` tim, notifikasi dikirim ke pihak lawan.
     - Saat kompetisi `CLOSED`: Dosen hanya dapat mengundurkan diri dalam kondisi darurat (wajib menyertakan `reason`), atau pelepasan dilakukan oleh Admin.
- **Acceptance Criteria:**
  - `AC-09.1`: Tim dengan `min_members = 3` dan anggota aktif `2` ditolak (`422`) saat mencoba mengajukan dosen pembimbing.
  - `AC-09.2`: Tim yang masih memiliki 1 pengajuan `PENDING` ditolak (`409`) jika mengajukan ke dosen kedua sebelum yang pertama dibatalkan/ditolak.
  - `AC-09.3`: Satu dosen dapat berstatus pembimbing aktif di 3 tim sekaligus (pada lomba sama maupun berbeda) dan otomatis masuk ke 3 ruang chat tim tersebut tanpa memperoleh hak edit anggota/rekrutmen.

---

### `SRS-FR-10` — Sistem Rekomendasi Dua Arah (Rule-Based MVP)
- **Aktor:** Mahasiswa (Mode A), Ketua Tim (Mode B).
- **Input:**
  - **Mode A (Mahasiswa → Tim):** `competition_id` (wajib, status `OPEN`), filter opsional `limit` (default 20).
  - **Mode B (Tim → Mahasiswa):** `team_id` (pengakses wajib Ketua Tim), filter opsional `team_requirement_id` (untuk menyaring kecocokan spesifik ke posisi FE/BE tertentu), `limit` (default 20).
- **Proses & Output:** Menjalankan penyaringan awal + perhitungan 5 parameter + penyusunan `breakdown` & `reasons[]` sesuai spesifikasi matematis pada **§4.2**, mengurutkan descending, menyimpan riwayat ke `recommendations` secara *asynchronous/bulk*, dan mengembalikan daftar hasil.
- **Skenario Gagal:** Kompetisi `CLOSED` → `422` (`COMPETITION_CLOSED`); mahasiswa `profile_completion < 70%` → `403`.
- **Acceptance Criteria:**
  - `AC-10.1`: Mahasiswa yang sudah aktif di tim lain pada lomba sama tidak muncul di Mode B.
  - `AC-10.2`: Tim `FULL` atau `CLOSED` tidak muncul di Mode A.
  - `AC-10.3`: Setiap item hasil selalu memuat `score` (0–100), `breakdown` (5 parameter), dan `reasons[]` yang tidak kosong.

---

### `SRS-FR-11` — Ruang Percakapan (Chat Tim)
- **Aktor:** Anggota Tim Aktif, Ketua Tim, Dosen Pembimbing Tim.
- **Input:** `conversation_id`, `message` (wajib, 1–2000 karakter).
- **Proses & Output:**
  1. Setiap tim memiliki tepat 1 ruang chat utama. Peserta chat dikelola otomatis oleh sistem (masuk saat membuat tim / diterima sebagai anggota / menerima sebagai dosen pembimbing; keluar saat `LEFT`, `REMOVED`, atau lepas pembimbingan).
  2. Pengguna hanya dapat membaca dan mengirim pesan pada percakapan di mana ia terdaftar di `conversation_members` (`SR-02`).
  3. Pesan terkirim dikirimkan secara *real-time* (WebSocket/Reverb) ke peserta lain yang online dan mendukung penandaan `read_at`.
  4. Ruang chat **tetap terbuka dan aktif** meskipun kompetisi sudah berubah menjadi `CLOSED` (selama tim belum dihapus). Untuk tim `COMPLETED`, chat menjadi mode *read-only* (hanya baca).
- **Acceptance Criteria:**
  - `AC-11.1`: Pengguna di luar tim (termasuk Admin) mendapat `403` saat mencoba mengakses atau mengirim pesan ke chat tim.
  - `AC-11.2`: Pada tanggal setelah `registration_end` (`CLOSED`), anggota & dosen pembimbing tetap berhasil mengirim pesan (`201`).

---

### `SRS-FR-12` — Notifikasi Sistem
- **Aktor:** Semua Pengguna Terautentikasi.
- **Event Pemicu Wajib:** Join request masuk/diterima/ditolak, invitation masuk/diterima/ditolak/dibatalkan otomatis/expired, anggota keluar/dikeluarkan, pengalihan jabatan ketua, pengajuan dosen masuk/diterima/ditolak/dibatalkan/expired, pelepasan/pengunduran diri dosen.
- **Proses & Output:** Menampilkan daftar notifikasi milik sendiri terurut terbaru (`unread_count` tersedia), menandai satu notifikasi sudah dibaca, atau menandai semua sudah dibaca.
- **Acceptance Criteria:**
  - `AC-12.1`: User A tidak dapat membaca atau menandai notifikasi milik User B (`403`).

---

### `SRS-FR-13` — Panel Admin: Pengguna, Master Data, Moderasi, Laporan & Audit
- **Aktor:** Admin (`role = admin`).
- **Proses & Output:**
  1. **User Management:** CRUD user (termasuk membuat akun `lecturer` dan `admin`), nonaktifkan/blokir akun (`is_active = false`, langsung menghentikan sesi aktif).
  2. **Master Data:** CRUD `skills` (`name` unik, `category`) dan `interests` (`name` unik). Tidak boleh menghapus master yang sedang dipakai tanpa validasi/konfirmasi.
  3. **Moderasi Kompetisi:** Verifikasi (`is_verified = true`), edit/hapus lomba mana saja, tutup paksa (`CLOSED`), dan perpanjang `registration_end` (otomatis kembali `OPEN`).
  4. **Pengawasan & Intervensi Darurat Tim:** Lihat seluruh tim lintas kompetisi; aksi darurat keluarkan anggota, lepas/ganti dosen, atau bubarkan tim bermasalah (wajib mencatat alasan ke audit log & mengirim notifikasi ke tim).
  5. **Laporan:** Ringkasan metrik total user per role, lomba aktif vs arsip, tim per kompetisi berdasarkan status (`OPEN`/`FULL`/`CLOSED`/`COMPLETED`), dan persentase tim yang memiliki Dosen Pembimbing.
  6. **Audit Log (`activity_logs`):** Mencatat otomatis setiap aksi mutasi penting (`user_id`, `action`, `model_type`, `model_id`, `old_values`, `new_values`, `ip_address`, `created_at`) yang dapat difilter Admin dan bersifat *immutable* (tidak dapat diubah/dihapus via API).
- **Acceptance Criteria:**
  - `AC-13.1`: Non-admin yang mengakses rute `/admin/*` selalu menerima `403 Forbidden`.
  - `AC-13.2`: Setiap aksi intervensi darurat Admin dan perubahan kompetisi tercatat lengkap di `activity_logs`.

---

## 4. Spesifikasi Matematis: Kelengkapan Profil & Mesin Rekomendasi

### 4.1 Rumus Kelengkapan Profil (`profile_completion`)
Total maksimum **100%** (ambang batas *guard* = **70%**, disimpan di konfigurasi):

| Komponen Profil | Bobot | Syarat Terpenuhi |
| :--- | :---: | :--- |
| Data diri dasar (`nim`, `prodi`, `semester`) | **20%** | Ketiganya terisi valid |
| Keahlian (`user_skills`) | **25%** | Minimal 1 skill dipilih |
| Minat (`user_interests`) | **20%** | Minimal 1 minat dipilih |
| Status ketersediaan (`availability_status`) | **10%** | Terisi (`AVAILABLE`/`LIMITED`/`NOT_AVAILABLE`) |
| Jadwal detail (`availabilities`) | **10%** | Minimal 1 slot hari & jam |
| Bio & Foto Profil | **5%** | Minimal salah satu terisi (+2.5% masing-masing, dibulatkan) |
| Pengalaman (`experience`) | **5%** | Tidak kosong |
| Portofolio (`portfolio_url`) | **5%** | URL valid terisi |
| **Total** | **100%** | **Minimum aktif cari/buat tim = 70%** |

> *Catatan:* Mahasiswa yang sudah mengisi 4 komponen wajib pertama (`20 + 25 + 20 + 10 = 75%`) otomatis melewati ambang `70%` dan dapat langsung mencari/membuat tim, sementara mengisi jadwal, bio/foto, pengalaman, dan portofolio menaikkan kelengkapan hingga `100%` sekaligus meningkatkan skor rekomendasi.

---

### 4.2 Rumus Mesin Rekomendasi 5 Parameter (MVP *Rule-Based*)

Bobot default disimpan dalam konfigurasi (`sum(weights) == 1.00`):
$$w_{\text{skill}} = 0.40, \quad w_{\text{interest}} = 0.25, \quad w_{\text{avail}} = 0.20, \quad w_{\text{exp}} = 0.10, \quad w_{\text{prodi}} = 0.05$$

Konstanta **Skor Netral Data Kosong**: $S_{\text{neutral}} = 50.0$.

1. **Skill Score ($S_{\text{skill}}$):**
   - Himpunan skill yang dibutuhkan tim ($R$) diambil dari gabungan `team_requirement_skills` pada posisi yang masih memiliki slot kosong (atau spesifik 1 `team_requirement_id` jika difilter pada Mode B).
   - Jika $|R| = 0$: $S_{\text{skill}} = 50.0$.
   - Jika $|R| > 0$:
     $$S_{\text{skill}} = \frac{|U_{\text{skills}} \cap R|}{|R|} \times 100$$

2. **Interest Score ($S_{\text{interest}}$):**
   - Himpunan minat tim ($I_T$) dan minat mahasiswa ($I_U$).
   - Jika $|I_T| = 0$: $S_{\text{interest}} = 50.0$.
   - Jika $|I_T| > 0$:
     $$S_{\text{interest}} = \frac{|I_U \cap I_T|}{|I_T|} \times 100$$

3. **Availability Score ($S_{\text{avail}}$):**
   - Misalkan tim memiliki $D$ slot jadwal ($T_1, \dots, T_D$).
   - Jika $D = 0$: $S_{\text{avail}} = 50.0$.
   - Jika $D > 0$ dan mahasiswa belum mengisi jadwal detail: $S_{\text{avail}} = 0.0$ (atau penyesuaian ringan jika `AVAILABLE` sesuai config, default `0.0` agar mendorong pengisian jadwal).
   - Untuk setiap slot tim $T_i$ pada hari $d_i$ dengan durasi $L_i = \text{end}(T_i) - \text{start}(T_i) > 0$:
     $$\text{overlap}_i = \sum_{S_j \in \text{Student}(d_i)} \max\Big(0,\; \min(\text{end}(T_i), \text{end}(S_j)) - \max(\text{start}(T_i), \text{start}(S_j))\Big)$$
     $$\text{ratio}_i = \min\left(1.0,\; \frac{\text{overlap}_i}{L_i}\right)$$
     $$S_{\text{avail}} = \left(\frac{1}{D}\sum_{i=1}^{D} \text{ratio}_i\right) \times 100$$

4. **Experience & Portfolio Score ($S_{\text{exp}}$):**
   $$S_{\text{exp}} = \big(50 \text{ jika } \text{experience tidak kosong}\big) + \big(50 \text{ jika } \text{portfolio\_url tidak kosong}\big)$$

5. **Program Study Score ($S_{\text{prodi}}$):**
   - $P_T$ = program studi mayoritas anggota aktif tim (jika seri, gunakan prodi ketua tim).
   - $S_{\text{prodi}} = 100.0$ jika $\text{prodi}(U) = P_T$ (case-insensitive), selain itu $0.0$.

6. **Total Match Score & Tie-Breaker:**
   $$\text{Score} = \text{round}\big(0.40 S_{\text{skill}} + 0.25 S_{\text{interest}} + 0.20 S_{\text{avail}} + 0.10 S_{\text{exp}} + 0.05 S_{\text{prodi}},\; 2\big)$$
   - **Urutan Sorting:** (1) `score DESC`, (2) `skill_score DESC`, (3) `availability_score DESC`, (4) `updated_at DESC`.
   - **Alasan Terstruktur (`reasons[]`):** Dihasilkan deterministik dari hasil breakdown (mis. *"Skill cocok: Python, Laravel (2/3)"*, *"Minat cocok: AI, Web Development"*, *"Jadwal cocok: overlap 83%"*, *"Pengalaman & portofolio lengkap"*).

---

## 5. Otomatisasi Terjadwal & Penanganan Concurrency

### 5.1 Tugas Terjadwal (*Scheduled Jobs*)
| Tugas | Frekuensi | Aksi Sistem |
| :--- | :---: | :--- |
| **Auto-Close Kompetisi (`BR-26`)** | Setiap 5–15 menit | Cari kompetisi `OPEN` dengan `registration_end <= now()` → ubah status menjadi `CLOSED` → otomatis ubah semua `join_requests`, `invitations`, dan `advisor_requests` berstatus `PENDING` pada kompetisi tersebut menjadi `EXPIRED`/`CANCELLED` → kirim notifikasi ringkas. |
| **Auto-Expire Undangan & Pengajuan Dosen** | Setiap 15 menit | Cari `invitations` dan `advisor_requests` berstatus `PENDING` dengan `expires_at <= now()` → ubah status menjadi `EXPIRED` → kirim notifikasi ke pengirim. |

### 5.2 Penanganan Concurrency (Anti Race Condition)
Wajib menggunakan **Database Transaction + Row-Level Locking** pada 3 operasi kritis berikut:
1. **Accept Join Request & Accept Invitation:** Mengunci baris `teams` sebelum mengecek `active_members_count < max_members`, kuota posisi, dan `BR-01` agar tidak terjadi kelebihan kuota saat 2 request paralel masuk.
2. **Accept Advisor Request:** Mengunci baris `teams` sebelum menetapkan `advisor_id` untuk menjamin `BR-18` (maks. 1 dosen aktif per tim).
3. **Create Team / Join Team:** Validasi atomik agar 1 mahasiswa tidak bisa masuk ke 2 tim sekaligus pada kompetisi yang sama (`BR-01`).

---

## 6. Kebutuhan Non-Fungsional (`SRS-NFR`) & Keamanan (`SRS-SR`)

### 6.1 Kebutuhan Non-Fungsional (`SRS-NFR`)
| Kode | Kategori | Target Terukur |
| :--- | :--- | :--- |
| **NFR-01** | **Performa CRUD** | P95 waktu respons endpoint CRUD standar `<= 200 ms` pada beban normal. |
| **NFR-02** | **Performa Rekomendasi** | P95 waktu respons rekomendasi Mode A (≤ 200 tim) `<= 100 ms`; Mode B (≤ 5.000 mahasiswa) `<= 250 ms`; respons dari cache `<= 20 ms`. |
| **NFR-03** | **Performa Live Anti-Duplikat** | Pencarian saran duplikat lomba saat mengetik (`q >= 3` huruf) P95 `<= 50 ms`. |
| **NFR-04** | **Skalabilitas & Modularitas** | Mesin rekomendasi diisolasi di belakang *interface* khusus sehingga dapat dihubungkan ke FastAPI + Gemini AI (Tahap 7) tanpa mengubah kontrak API atau frontend. |
| **NFR-05** | **Konfigurabilitas** | Bobot 5 parameter rekomendasi, batas `profile_completion` (70%), batas unggah lomba harian (3/hari), dan masa berlaku undangan (3 hari) wajib berasal dari file konfigurasi/environment, bukan hardcode. |
| **NFR-06** | **Auditability** | 100% aksi sensitif (manajemen tim/anggota, moderasi kompetisi, intervensi darurat Admin) terekam pada `activity_logs` secara *immutable*. |
| **NFR-07** | **Responsivitas & Aksesibilitas** | Antarmuka mendukung desktop dan mobile (viewport ≥ 360px) dengan rasio kontras teks memenuhi standar keterbacaan (WCAG AA). |

### 6.2 Kebutuhan Keamanan (`SRS-SR`)
| Kode | Ketentuan Keamanan |
| :--- | :--- |
| **SR-01** | Seluruh halaman dan rute privat wajib dilindungi lapisan autentikasi sesi yang valid serta proteksi CSRF (`PreventRequestForgery`). |
| **SR-02** | Setiap operasi baca/ubah/hapus wajib memverifikasi **role DAN ownership** di sisi server (kebijakan otorisasi eksplisit). |
| **SR-03** | Field sensitif (`nim`, `email`, kontak) tidak pernah diekspos di Landing Page maupun endpoint profil publik / detail tim; hanya tampil pada profil milik sendiri atau panel Admin. |
| **SR-04** | Pengiriman undangan anggota dan pengajuan dosen wajib memverifikasi kepemilikan tim oleh pengirim, keabsahan penerima, dan status kompetisi `OPEN` di server untuk mencegah IDOR. |
| **SR-05** | Seluruh otorisasi Ketua Tim diverifikasi lewat `teams.leader_id === auth.user.id` di server, tidak pernah mempercayai flag dari client. |
| **SR-06** | Seluruh payload request wajib melalui validasi ketat di server (tipe data, panjang, enum, format URL, relasi ID). |
| **SR-07** | Kata sandi wajib disimpan menggunakan algoritma hashing kuat satu arah dan tidak pernah ditulis ke log maupun response. |
| **SR-08** | Upload foto wajib memvalidasi MIME aktual (bukan hanya ekstensi), batas ukuran maks. 2 MB, mengganti nama file secara acak (UUID), dan menyimpan di lokasi terisolasi. |
| **SR-09** | Rate limiting wajib diterapkan pada endpoint autentikasi (login/register/reset password), pencarian live anti-duplikat, dan unggah kompetisi (maks. 3/hari untuk mahasiswa). |

---

## 7. Matriks Ketertelusuran (*Traceability Matrix*)

| Aturan Bisnis PRD | Spesifikasi SRS | Metode Verifikasi / Pengujian |
| :--- | :--- | :--- |
| `BR-01`, `BR-08` (Maks. 1 tim aktif/lomba) | `SRS-FR-05`, `SRS-FR-07`, `SRS-FR-08`, §5.2 | Feature Test + Concurrency Test |
| `BR-02` (Ketua otomatis anggota aktif) | `SRS-FR-05` | Feature Test (`POST /teams`) |
| `BR-03`, `BR-04`, `BR-05` (Join request & kuota) | `SRS-FR-07`, §5.2 | Feature Test + Parallel Accept Test |
| `BR-06`, `BR-07` (Validasi undangan) | `SRS-FR-08`, `SR-04` | Feature Test + IDOR Security Test |
| `BR-09`, `BR-10` (Auto-FULL & manual OPEN) | `SRS-FR-05`, `SRS-FR-07`, `SRS-FR-08` | Feature Test transisi status tim |
| `BR-11`, `BR-12` (Otorisasi ketua di server) | `SRS-FR-05`, `SR-02`, `SR-05` | Authorization & IDOR Test |
| `BR-13` (Wajib posisi target / Anggota Umum) | `SRS-FR-07`, `SRS-FR-08` | Validation & Feature Test |
| `BR-14`, `BR-15` (Self-leave, ganti ketua, selesai) | `SRS-FR-05` | Feature Test semua skenario keluar tim |
| `BR-16` (Auto-cancel lamaran/undangan lain) | `SRS-FR-07`, `SRS-FR-08` | Integration Test lintas tim & lintas lomba |
| `BR-17`–`BR-21` (Pengajuan & pembimbingan dosen) | `SRS-FR-09`, `SRS-FR-11` | End-to-End Test (multi-tim & chat otomatis) |
| `BR-22`–`BR-25` (Unggah anti-duplikat & detail lomba) | `SRS-FR-04`, `NFR-03`, `SR-09` | Unit Test normalisasi + Feature & Rate-Limit Test |
| `BR-26` (Auto-close `OPEN` → `CLOSED` Arsip) | `SRS-FR-04`, `SRS-FR-11`, §5.1 | Scheduler Test + Chat-after-Closed Test |
| `BR-27` (Landing Page publik & Smart Redirect) | `SRS-FR-01`, `SR-03` | Guest Access Test + PII Leak Audit |
