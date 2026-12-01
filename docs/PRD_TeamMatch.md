# Product Requirements Document (PRD) — TeamMatch

| Atribut | Detail |
| :--- | :--- |
| **Nama Produk** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Versi Dokumen** | 2.3 — Final Terverifikasi (Product & Functional Overview — Non-Teknis) |
| **Status** | Final — Tersinkronisasi dengan SRS v1.2, Arsitektur v1.2, Routes Contract v1.1 & Design v1.1 |
| **Fokus Dokumen** | Gambaran sistem, peran pengguna, alur kerja, fitur, peta menu, dan aturan bisnis |
| **Target Pembaca** | Product Owner, Stakeholder, UI/UX Designer, dan Tim Pengembang |

---

## Daftar Isi

1. [Ringkasan Produk & Tujuan](#1-ringkasan-produk--tujuan)
2. [Ruang Lingkup & Target Keberhasilan](#2-ruang-lingkup--target-keberhasilan)
3. [Aktor, Peran & Hak Akses](#3-aktor-peran--hak-akses)
4. [Cara Kerja Sistem (Alur Utama)](#4-cara-kerja-sistem-alur-utama)
5. [Siklus Status dalam Sistem](#5-siklus-status-dalam-sistem)
6. [Daftar Fitur & Kebutuhan Fungsional](#6-daftar-fitur--kebutuhan-fungsional)
7. [Cara Kerja Sistem Rekomendasi](#7-cara-kerja-sistem-rekomendasi)
8. [Aturan Bisnis (Business Rules)](#8-aturan-bisnis-business-rules)
9. [Kebutuhan Privasi, Keamanan & Keandalan](#9-kebutuhan-privasi-keamanan--keandalan)
10. [Tahapan Rilis Produk](#10-tahapan-rilis-produk)

---

## 1. Ringkasan Produk & Tujuan

### 1.1 Latar Belakang Masalah
Mahasiswa yang ingin mengikuti kompetisi sering mengalami kendala dalam menemukan rekan tim yang memiliki keahlian (*skill*), minat (*interest*), dan jadwal ketersediaan (*availability*) yang selaras. Di sisi lain, ketua tim yang sudah memiliki ide kompetisi kesulitan menyaring kandidat anggota yang benar-benar sesuai dengan posisi yang dibutuhkan.

### 1.2 Solusi yang Ditawarkan
**TeamMatch** adalah platform yang mempertemukan mahasiswa pencari tim dengan tim yang membutuhkan anggota secara terstruktur. Pencocokan dilakukan dari **dua arah**:
- **Mahasiswa → Tim:** Membantu mahasiswa menemukan tim yang paling cocok dengan profilnya.
- **Tim → Mahasiswa:** Membantu ketua tim menemukan kandidat anggota yang paling sesuai dengan kebutuhan posisi timnya.

### 1.3 Prinsip Utama Produk
1. **Rekomendasi Bersifat Transparan:** Sistem selalu menampilkan **skor kecocokan beserta alasannya** (misalnya: keahlian cocok, minat sama, jadwal sesuai), bukan sekadar daftar tanpa penjelasan.
2. **Keputusan Tetap di Tangan Pengguna:** Sistem dan kecerdasan buatan (AI) hanya membantu memberikan rekomendasi dan penjelasan, **bukan** memutuskan diterima atau ditolaknya seseorang secara mutlak.
3. **Privasi Terjaga:** Informasi pribadi mahasiswa tidak ditampilkan secara bebas ke publik; hanya data yang relevan untuk pencocokan tim yang diperlihatkan.

---

## 2. Ruang Lingkup & Target Keberhasilan

### 2.1 Ruang Lingkup Produk

| Termasuk dalam Produk (MVP / Rilis Awal) | Ditunda / Tidak Termasuk di Rilis Awal |
| :--- | :--- |
| Halaman utama publik (*Landing Page*) berisi Beranda, Fitur Utama, Cara Kerja, dan daftar lomba aktif | **Lapisan Kecerdasan Buatan (AI)** — *ditunda ke tahap pengembangan lanjutan; rilis awal menggunakan sistem rekomendasi berbasis aturan & bobot (rule-based)* |
| Pendaftaran akun & pengelolaan profil lengkap mahasiswa | Pendaftaran resmi ke website panitia lomba eksternal |
| Pengelolaan katalog kompetisi & data referensi oleh Admin | Sistem penilaian akademik atau pemberian nilai oleh dosen |
| Pembuatan tim, penentuan kebutuhan posisi, kuota, minat, dan jadwal tim | Pembayaran biaya pendaftaran lomba |
| Pencarian tim manual & sistem rekomendasi dua arah (berbasis bobot/aturan) | Pengelolaan tugas proyek (seperti papan Kanban/jadwal proyek) |
| Proses rekrutmen lewat Permintaan Gabung (*Join Request*) & Undangan (*Invitation*) | Panggilan suara/video bawaan |
| Direktori dosen, pengajuan/undangan Dosen Pembimbing (terima/tolak), notifikasi sistem, dan ruang percakapan tim | — |
| Laporan tim dan pencatatan riwayat aktivitas untuk Admin | — |

### 2.2 Target Keberhasilan Produk (KPI)
- **Kelengkapan Profil:** Minimal 80% mahasiswa terdaftar melengkapi profilnya hingga memenuhi syarat untuk mencari atau membuat tim.
- **Keberhasilan Pencocokan:** Minimal 35% permintaan gabung atau undangan yang berasal dari rekomendasi berakhir diterima.
- **Kepatuhan Aturan:** Tidak ada mahasiswa yang tergabung di lebih dari satu tim aktif pada kompetisi yang sama dan tidak ada tim yang melebihi batas kuota anggotanya.

---

## 3. Aktor, Peran & Hak Akses

Terdapat **4 peran utama** yang berinteraksi di dalam sistem:

| Peran | Penjelasan Peran | Hak Akses Utama |
| :--- | :--- | :--- |
| **Mahasiswa** | Pengguna utama yang mencari tim atau mengikuti kompetisi. | Mendaftar & masuk, melengkapi profil (keahlian, minat, jadwal, pengalaman, portofolio), mengunggah info kompetisi baru (dengan deteksi anti-duplikat), melihat detail kompetisi & daftar tim di dalamnya, mencari tim, melihat rekomendasi tim, mengirim/membatalkan permintaan gabung, menerima/menolak undangan, serta berdiskusi di ruang chat timnya. |
| **Ketua Tim** | Mahasiswa yang membuat dan memimpin sebuah tim. *(Catatan: Satu mahasiswa bisa menjadi ketua di satu tim dan anggota biasa di tim lain pada kompetisi berbeda.)* | Memiliki seluruh hak Mahasiswa, ditambah: membuat tim, mengatur kebutuhan posisi & kuota, mengatur minat & jadwal tim, melihat rekomendasi kandidat, menerima/menolak permintaan gabung, mengirim/membatalkan undangan anggota, mengajukan/membatalkan/melepas Dosen Pembimbing, mengeluarkan anggota, mengalihkan jabatan ketua, mengubah status tim, serta mengelola peserta chat tim. |
| **Dosen Pembimbing** | Pembimbing & penghubung komunikasi bagi satu atau beberapa tim. | Mengelola profil ringkas & status ketersediaan membimbing, mengunggah info kompetisi baru, meninjau dan **menerima/menolak pengajuan pembimbing**, melihat detail tim bimbingannya, mengundurkan diri dari pembimbingan jika diperlukan, serta berdiskusi di ruang chat tim bimbingannya. Tidak memiliki hak persetujuan anggota, pendaftaran lomba, maupun penilaian anggota. |
| **Admin** | Pengelola operasional platform. | Mengelola akun pengguna, mengelola daftar kompetisi, mengelola data master (keahlian dan minat), melihat laporan tim, serta memantau riwayat aktivitas sistem. |

### Ringkasan Matriks Hak Akses

| Aktivitas | Mahasiswa | Ketua Tim | Dosen Pembimbing | Admin |
| :--- | :---: | :---: | :---: | :---: |
| Kelola Profil, Skill, Minat & Jadwal | ✅ | ✅ | ❌ | ❌ |
| Lihat Daftar Kompetisi, Detail Kompetisi & Daftar Timnya | ✅ | ✅ | ✅ | ✅ |
| Unggah Kompetisi Baru (dengan Deteksi Anti-Duplikat) | ✅ | ✅ | ✅ | ✅ |
| Edit / Hapus Kompetisi Milik Sendiri | ✅ *(jika belum ada tim)* | ✅ *(jika belum ada tim)* | ✅ *(jika belum ada tim)* | ✅ *(semua)* |
| Buat Tim Baru | ✅ | ✅ | ❌ | ❌ |
| Kelola Tim, Kebutuhan Posisi & Anggota | ❌ | ✅ *(tim sendiri)* | ❌ | ❌ |
| Keluar dari Tim (Mengundurkan Diri) | ✅ *(anggota aktif)* | ❌ *(wajib alihkan ketua / bubarkan tim)* | ❌ | ❌ |
| Alihkan Jabatan Ketua Tim | ❌ | ✅ *(tim sendiri)* | ❌ | ❌ |
| Lihat Rekomendasi Tim | ✅ | ✅ | ❌ | ❌ |
| Lihat Rekomendasi Kandidat | ❌ | ✅ *(tim sendiri)* | ❌ | ❌ |
| Kirim / Batalkan Permintaan Gabung | ✅ | ❌ *(tim sendiri)* | ❌ | ❌ |
| Terima / Tolak Permintaan Gabung | ❌ | ✅ *(tim sendiri)* | ❌ | ❌ |
| Kirim / Batalkan Undangan | ❌ | ✅ *(tim sendiri)* | ❌ | ❌ |
| Terima / Tolak Undangan | ✅ *(undangan masuk)* | ❌ | ❌ | ❌ |
| Ikut Percakapan (Chat) Tim | ✅ *(anggota)* | ✅ *(anggota)* | ✅ *(pembimbing tim)* | ❌ |
| Kelola Profil Ringkas & Status Ketersediaan Dosen | ❌ | ❌ | ✅ | ❌ |
| Ajukan / Batalkan / Lepas Dosen Pembimbing | ❌ | ✅ *(tim sendiri)* | ❌ | ❌ |
| Terima / Tolak Pengajuan & Mundur dari Pembimbingan | ❌ | ❌ | ✅ *(pengajuan masuk / tim bimbingan)* | ❌ |
| Kelola Pengguna, Kompetisi, Data Master & Laporan | ❌ | ❌ | ❌ | ✅ |

---

## 4. Cara Kerja Sistem (Alur Utama)

```mermaid
flowchart TD
    A["Admin Menyiapkan Data Master; Admin/Dosen/Mahasiswa Mengunggah Kompetisi (OPEN)"] --> B[Mahasiswa Mendaftar & Masuk ke Sistem]
    B --> C[Mahasiswa Melengkapi Profil, Keahlian, Minat & Jadwal]
    C --> D{Profil Sudah Cukup Lengkap?}
    D -- Belum --> C
    D -- Sudah --> E{Tujuan Mahasiswa}

    E -- Mencari Tim --> F[Cari Tim Manual atau Lihat Rekomendasi Tim]
    F --> G[Kirim Permintaan Gabung + Pesan]
    G --> H[Ketua Tim Menerima Notifikasi & Meninjau]

    E -- Membuat Tim --> I[Buat Tim untuk Kompetisi -> Ketua Otomatis Jadi Anggota]
    I --> J[Tentukan Posisi, Kuota, Keahlian, Minat & Jadwal Tim]
    J --> K[Lihat Rekomendasi Kandidat Mahasiswa]
    K --> L[Kirim Undangan + Pesan & Batas Waktu]
    L --> M[Mahasiswa Menerima Notifikasi & Meninjau]

    H -- Diterima --> N[Mahasiswa Resmi Menjadi Anggota Aktif Tim]
    M -- Diterima --> N

    N --> O{Kuota Tim Sudah Penuh?}
    O -- Ya --> P[Status Tim Otomatis Menjadi Penuh]
    O -- Belum --> Q[Tim Tetap Terbuka untuk Anggota Lain]

    P --> R[Kolaborasi lewat Chat Tim]
    Q --> R
    R --> S{Anggota Aktif >= Minimal Tim?}
    S -- Ya --> T[Ketua Mengajukan Undangan ke Dosen Pembimbing]
    T --> U{Keputusan Dosen}
    U -- Terima --> V[Resmi Jadi Dosen Pembimbing & Otomatis Masuk Chat Tim]
    U -- Tolak / Kedaluwarsa --> W[Tim Dapat Mengajukan ke Dosen Lain]
```

### Penjelasan Singkat Alur
1. **Persiapan oleh Admin:** Admin menyiapkan daftar pilihan keahlian, minat, serta katalog kompetisi yang sedang dibuka.
2. **Onboarding Mahasiswa:** Mahasiswa mendaftar, masuk, dan melengkapi profil. Sistem memantau persentase kelengkapan profil sebagai syarat sebelum mahasiswa dapat membuat tim atau melamar ke tim.
3. **Pembentukan Tim atau Pencarian:**
   - Mahasiswa yang ingin memimpin dapat **membuat tim** lalu mengisi detail kebutuhan posisi, kuota, keahlian, minat, dan jadwal tim.
   - Mahasiswa yang mencari tim dapat **mencari secara manual** atau menggunakan **rekomendasi otomatis**.
4. **Proses Rekrutmen Dua Jalur:**
   - **Jalur Permintaan Gabung:** Mahasiswa mengajukan diri ke tim → Ketua menerima atau menolak.
   - **Jalur Undangan:** Ketua mengundang kandidat → Mahasiswa menerima atau menolak (sebelum masa berlaku undangan habis).
5. **Terbentuknya Tim, Penunjukan Dosen Pembimbing & Komunikasi:** Saat permintaan/undangan diterima, mahasiswa otomatis bergabung sebagai anggota aktif. Begitu jumlah anggota memenuhi batas minimal tim (`min_members`), ketua dapat memilih dan mengajukan undangan ke **Dosen Pembimbing**. Jika dosen menerima, dosen otomatis tercatat sebagai pembimbing resmi dan terhubung ke ruang chat tim (satu dosen dapat membimbing beberapa tim). Jika dosen menolak, tim dapat mengajukan ke dosen lain.

---

## 5. Siklus Status dalam Sistem

| Bagian | Status yang Tersedia | Arti & Perpindahan Status |
| :--- | :--- | :--- |
| **Kompetisi** | `OPEN` → `CLOSED` *(Arsip)* | Hanya memiliki 2 status: `OPEN` (masih menerima pendaftaran/pembentukan tim) dan `CLOSED` (otomatis ditutup & masuk tab Arsip ketika melewati batas akhir pendaftaran). |
| **Tim** | `OPEN` ↔ `FULL` → `CLOSED` / `COMPLETED` | Tim baru berstatus `OPEN`. Jika jumlah anggota mencapai batas maksimal, otomatis menjadi `FULL`. Jika ada anggota keluar dan ketua membuka kembali, bisa kembali `OPEN`. |
| **Keanggotaan Tim** | `ACTIVE`, `LEFT`, `REMOVED` | Anggota yang bergabung berstatus `ACTIVE`; berubah menjadi `LEFT` jika keluar sendiri atau `REMOVED` jika dikeluarkan ketua. |
| **Permintaan Gabung** | `PENDING` → `ACCEPTED` / `REJECTED` / `CANCELLED` | Menunggu keputusan ketua (`PENDING`), lalu diterima, ditolak, atau dibatalkan sendiri oleh pemohon. |
| **Undangan Anggota** | `PENDING` → `ACCEPTED` / `REJECTED` / `EXPIRED` / `CANCELLED` | Menunggu respons mahasiswa (`PENDING`), lalu diterima, ditolak, dibatalkan ketua, atau kedaluwarsa otomatis jika melewati batas waktu. |
| **Pengajuan Dosen Pembimbing** | `PENDING` → `ACCEPTED` / `REJECTED` / `EXPIRED` / `CANCELLED` | Menunggu respons dosen (`PENDING`), lalu diterima (resmi jadi pembimbing), ditolak (opsional dengan alasan), dibatalkan ketua, atau kedaluwarsa otomatis jika melewati batas waktu. |

---

## 6. Daftar Fitur & Kebutuhan Fungsional

### 6.0 Halaman Utama Publik (Landing Page)
Saat situs web dibuka, pengunjung diarahkan terlebih dahulu ke **Landing Page** publik yang dirancang bersih, fokus, dan profesional dengan struktur berikut:
- **Navigasi Atas (Navbar):** Menempel di atas saat digulir, berisi Logo TeamMatch, menu **`Beranda`**, **`Fitur Utama`**, **`Cara Kerja`**, **`Lomba`**, serta **`Masuk`** (tautan teks) dan **`Daftar`** (tombol utama). Jika pengguna sudah masuk sebelumnya, tombol Masuk/Daftar otomatis berubah menjadi **`Buka Dashboard`**.
- **Beranda (*Hero Section* — Tata Letak 2 Kolom):**
  - **Kolom Kiri:** Label status dinamis (*"● X lomba sedang buka pendaftaran"*), judul utama singkat & tegas (maks. 8 kata), sub-judul ringkas (maks. 2 baris), 1 tombol utama (**`Mulai Sekarang →`**) dan 1 tautan sekunder (**`Lihat Lomba`**).
  - **Kolom Kanan:** Pratinjau visual **kartu skor kecocokan** asli produk (nama tim, persentase kecocokan, dan daftar alasan ✓). *(Di layar HP, kedua kolom bertumpuk vertikal: teks terlebih dahulu lalu pratinjau kartu.)*
  - **Baris Statistik Ringkas (di bawah Hero):** Satu baris teks ringkas berisi jumlah *Lomba Aktif · Tim Terbentuk · Mahasiswa · Dosen* secara dinamis.
- **Fitur Utama:** 4 kartu ringkas yang menyoroti keunggulan inti (Rekomendasi Dua Arah & Transparan, Rekrutmen Berbasis Posisi, Pengajuan Dosen Pembimbing, serta Ruang Chat Tim & Privasi Terjaga).
- **Cara Kerja:** Penjelasan visual **4 langkah bernomor** (Daftar & Lengkapi Profil → Pilih Lomba & Cari/Buat Tim → Rekomendasi & Rekrutmen → Ajukan Dosen & Kolaborasi).
- **Lomba (Daftar Lomba Aktif `OPEN`):** Menampilkan pratinjau daftar lomba yang sedang buka pendaftaran lengkap dengan pencarian cepat. Setiap kartu hanya menampilkan informasi publik yang aman (nama lomba, lencana *"✓ Terverifikasi"*, penyelenggara, batas akhir pendaftaran, jumlah tim yang masih terbuka, dan tombol **`Lihat Detail Lomba →`** — tanpa menampilkan data pribadi anggota).
- **Alur Wajib Login & *Smart Redirect*:** Ketika pengunjung yang belum login mengklik **Detail Lomba**, sistem mengarahkannya ke halaman **Masuk / Daftar** dengan keterangan singkat. Setelah berhasil masuk, sistem **otomatis langsung membuka halaman detail lomba yang tadi diklik** beserta daftar tim yang tersedia.
- **Penutup & Footer:** Banner ajakan mendaftar dan footer berisi info singkat TeamMatch, tautan navigasi, serta kontak pengelola/kampus.

### 6.1 Akun & Autentikasi
- **Pendaftaran & Verifikasi Email:** Mahasiswa mendaftar menggunakan nama, email, kata sandi, NIM, dan program studi (email dan NIM wajib unik). Akun baru wajib melalui **verifikasi email** untuk mencegah akun palsu atau spam.
- **Masuk, Keluar & Lupa Kata Sandi:** Pengguna masuk menggunakan email dan kata sandi, serta tersedia fitur **Lupa Kata Sandi (*Reset Password*)** melalui tautan ke email terdaftar.

### 6.2 Profil Mahasiswa & Kelengkapan Profil
- Setiap mahasiswa memiliki satu profil yang memuat: NIM, program studi, semester, bio, foto profil, status ketersediaan (`Tersedia`, `Terbatas`, `Tidak Tersedia`), keterangan ketersediaan, pengalaman, dan tautan portofolio.
- Sistem menghitung **persentase kelengkapan profil** secara otomatis dengan **batas minimum 70%** sebelum mahasiswa dapat membuat tim atau mengirim permintaan gabung. Komponen wajib pembentuk kelengkapan meliputi: data diri dasar (NIM, prodi, semester), minimal 1 keahlian, minimal 1 minat, dan status ketersediaan.

### 6.3 Keahlian (Skill), Minat (Interest) & Jadwal Ketersediaan
- **Keahlian:** Mahasiswa dapat memilih beberapa keahlian dari daftar yang tersedia (mis. Pemrograman, Desain UI/UX, Riset, Public Speaking) beserta tingkat kemahirannya (*Pemula*, *Menengah*, *Mahir*).
- **Minat:** Mahasiswa dapat memilih beberapa bidang minat (mis. Web Development, AI, Cyber Security, IoT, Bisnis, Desain, Data Science).
- **Jadwal Ketersediaan:** Selain status umum, mahasiswa dapat mengisi jadwal waktu luang per hari dan jam (mis. Senin 18.00–22.00, Sabtu 08.00–17.00).

### 6.4 Katalog, Unggah & Detail Kompetisi
- **Katalog Kompetisi (2 Tab):** Menampilkan daftar kompetisi lengkap dengan nama lomba, penyelenggara, deskripsi, jenis kompetisi, **batas akhir pendaftaran**, lokasi, tautan panduan, status (`OPEN` / `CLOSED`), serta lencana *"Terverifikasi"* (jika diunggah/diverifikasi Admin atau Dosen). Katalog dipisah menjadi tab **Lomba Aktif (`OPEN`)** dan tab **Arsip / Lomba Ditutup (`CLOSED`)**.
- **Unggah Kompetisi Bebas & Deteksi Anti-Duplikat:**
  - **Admin, Dosen, maupun Mahasiswa** dapat mengunggah informasi kompetisi baru secara langsung dengan cukup mengisi **Batas Akhir Pendaftaran** sebagai acuan waktu (status otomatis `OPEN`).
  - **Saran Otomatis Saat Mengetik:** Saat pengguna mengetik nama lomba (minimal 3 huruf, mis. *"gemastik"*), sistem langsung menampilkan pilihan kompetisi serupa yang sudah ada (memprioritaskan yang berstatus `OPEN`) lengkap dengan tombol **"Buka Halaman Lomba"** agar pengguna tidak membuat duplikat. Jika memang berbeda, pengguna dapat memilih lanjut membuat baru.
  - **Blokir Duplikat Persis:** Jika pengguna tetap mencoba menyimpan kompetisi dengan nama + tahun yang sama persis atau tautan panduan resmi yang sama persis pada lomba yang masih aktif (`OPEN`), sistem menolak dan langsung mengarahkan ke halaman kompetisi yang sudah ada.
  - Lomba tahun sebelumnya yang sudah ditutup/diarsipkan (`CLOSED`) tidak menghalangi pembuatan kompetisi untuk tahun baru.
  - **Batas Edit/Hapus Pengunggah & Anti-Spam:** Mahasiswa dibatasi mengunggah **maksimal 3 kompetisi per hari** untuk mencegah spam. Mahasiswa atau Dosen pengunggah hanya boleh mengedit atau menghapus kompetisi yang dibuatnya **selama belum ada tim yang terdaftar**. Setelah ada tim, perubahan atau penghapusan hanya dapat dilakukan oleh Admin (Admin juga berwenang menutup/menghapus lomba spam atau tidak valid kapan saja).
- **Penutupan & Pengarsipan Otomatis:**
  - Ketika waktu saat ini melewati **Batas Akhir Pendaftaran**, status kompetisi otomatis berubah dari **`OPEN` → `CLOSED`** dan berpindah ke tab **Arsip / Lomba Ditutup**.
  - Pada kompetisi `CLOSED`, pengguna tidak bisa lagi membuat tim baru, mengirim/menerima permintaan gabung, mengirim/menerima undangan, atau menghasilkan rekomendasi baru. Seluruh lamaran, undangan anggota, dan pengajuan dosen yang masih `PENDING` otomatis ditutup/kedaluwarsa.
  - Data kompetisi, daftar tim, dan ruang chat tim yang sudah terbentuk tetap tersimpan (tim tetap dapat melihat riwayat dan berkomunikasi dengan pembimbing).
  - Jika panitia lomba memperpanjang pendaftaran, **Admin** dapat memperbarui tanggal batas akhir pendaftaran sehingga status kompetisi kembali menjadi `OPEN`.
- **Halaman Detail Kompetisi & Daftar Tim Tersedia:**
  - Ketika pengguna mengklik sebuah kompetisi (mis. *GEMASTIK 2026*), halaman detail menampilkan informasi lengkap lomba **sekaligus daftar tim yang tersedia pada lomba tersebut** (secara default menampilkan tim `OPEN` yang masih memiliki slot kosong).
  - Dilengkapi filter cepat berdasarkan posisi yang dicari, keahlian, minat, dan sisa slot, serta tombol pintasan **"Buat Tim di Lomba Ini"** dan **"Rekomendasi Tim untuk Saya"** khusus untuk kompetisi tersebut.

### 6.5 Manajemen Tim & Kebutuhan Anggota
- Mahasiswa dapat membuat tim untuk kompetisi yang sedang dibuka dengan menentukan nama tim, deskripsi, jumlah anggota minimal dan maksimal, serta memilih status perekrutan awal: **`OPEN`** (langsung tampil di pencarian & rekomendasi) atau **`CLOSED`** (disimpan terlebih dahulu jika ketua belum ingin mencari kandidat).
- Ketua tim dapat menambahkan:
  - **Kebutuhan Posisi (Role) & Kuota:** Misalnya *Frontend Developer (1)*, *Backend Developer (1)*, *UI/UX Designer (1)*, beserta daftar keahlian yang dibutuhkan untuk tiap posisi *(opsional saat awal jika perekrutan masih `CLOSED`)*.
  - **Minat Tim & Jadwal Tim:** Menentukan topik minat dan jadwal diskusi/kerja rutin tim.
- Ketua tim dapat melihat daftar anggota, mengeluarkan anggota jika diperlukan, dan kapan saja membuka atau menutup perekrutan (`OPEN` ↔ `CLOSED`).
- **Keluar Tim (*Self-Leave*) & Penyelesaian Tim:**
  - Selama kompetisi masih terbuka (`OPEN`), anggota biasa dapat mengundurkan diri sendiri (`LEFT`), ketua menerima notifikasi, dan slot tim bertambah 1 (status tim `FULL` tetap menunggu ketua membuka kembali perekrutan sesuai `BR-10`).
  - Saat kompetisi sudah ditutup (`CLOSED` / masa pengerjaan lomba), anggota biasa tidak dapat keluar sepihak; pelepasan hanya dilakukan oleh Ketua Tim (atau Admin jika darurat).
  - Ketika lomba sudah ditutup (`CLOSED`) dan pengerjaan benar-benar selesai, **Ketua Tim menandai tim sebagai `COMPLETED` (Selesai)** sehingga keanggotaan tim berpindah ke tab **Riwayat Selesai** sebagai arsip portofolio (tidak lagi dihitung dalam tim aktif/beban bimbingan dosen) dan seluruh lamaran/undangan/pengajuan dosen yang masih menunggu otomatis dibatalkan.
- **Pengalihan Ketua & Pembubaran Tim:** Ketua tim tidak dapat langsung keluar jika masih ada anggota aktif lain; ketua wajib **mengalihkan jabatan ketua** ke salah satu anggota aktif terlebih dahulu (posisi/kuota yang sebelumnya diisi ketua baru tetap dipertahankan, sementara mantan ketua menjadi *"Anggota Umum"* bila sebelumnya tidak menempati posisi spesifik). Jika ketua adalah satu-satunya anggota, ketua dapat langsung membubarkan/menghapus tim dan seluruh lamaran/undangan yang masih menunggu otomatis dibatalkan.

### 6.6 Pencarian Tim & Detail Tim
- Mahasiswa dapat mencari tim berdasarkan kata kunci nama tim, kompetisi, program studi, keahlian yang dicari, minat, status tim, dan ketersediaan slot kosong.
- Halaman detail tim menampilkan gambaran lengkap tim (kompetisi, deskripsi, ketua, daftar anggota, jumlah slot tersisa, posisi & keahlian yang dicari, minat, dan jadwal tim) tanpa membocorkan informasi pribadi sensitif anggota.

### 6.7 Rekrutmen: Permintaan Gabung & Undangan
- **Permintaan Gabung (*Join Request*):** Mahasiswa memilih tim → klik "Gabung Tim" → **memilih posisi target** yang masih tersedia (atau *"Anggota Umum"* jika tim belum menentukan posisi spesifik) → tulis pesan singkat → kirim → ketua menerima notifikasi → ketua menerima atau menolak. Mahasiswa dapat membatalkan permintaan selama belum diproses.
- **Undangan (*Invitation*):** Ketua memilih kandidat → klik "Undang" → **memilih posisi yang ditawarkan** (atau *"Anggota Umum"*) → tulis pesan → kirim dengan batas waktu berlaku → kandidat menerima notifikasi → kandidat menerima atau menolak. Ketua dapat membatalkan undangan selama belum direspons.
- **Pengisian Kuota Posisi & Pembatalan Otomatis:** Saat lamaran atau undangan diterima, mahasiswa otomatis mengisi posisi target dan sisa kuota posisi tersebut berkurang 1. Pada saat yang sama, seluruh permintaan gabung dan undangan lain milik mahasiswa tersebut yang masih `PENDING` pada **kompetisi yang sama** otomatis dibatalkan agar ketua tim lain tidak memproses kandidat yang sudah bergabung di tim lain.

### 6.8 Notifikasi
- Pengguna menerima pemberitahuan untuk setiap peristiwa penting: permintaan gabung masuk, permintaan diterima/ditolak, undangan masuk, undangan diterima/ditolak/dibatalkan otomatis, anggota mengundurkan diri atau dikeluarkan, pengalihan jabatan ketua tim, serta seluruh status pengajuan/pelepasan Dosen Pembimbing.
- Pengguna dapat menandai notifikasi satu per satu atau seluruhnya sebagai sudah dibaca.

### 6.9 Pengajuan & Penunjukan Dosen Pembimbing
- **Direktori & Profil Ringkas Dosen:** Menampilkan daftar dosen beserta nama, program studi, bidang keahlian/minat riset, status ketersediaan (*Bersedia Membimbing* / *Penuh*), serta jumlah tim yang sedang dibimbing saat ini.
- **Pengajuan oleh Ketua Tim:** Setelah tim memenuhi jumlah anggota minimal (`min_members`), ketua tim dapat memilih dosen yang berstatus *Bersedia Membimbing*, menulis pesan/ringkasan ide tim, lalu mengirim pengajuan dengan batas waktu respons (`PENDING`). Ketua dapat membatalkan pengajuan (`CANCELLED`) selama belum direspons.
- **Tinjauan & Keputusan Dosen:** Dosen menerima notifikasi, meninjau ringkasan tim (kompetisi, deskripsi, anggota, pesan), lalu memilih:
  - **Terima (`ACCEPTED`):** Dosen resmi menjadi **Dosen Pembimbing Tim**, ditampilkan di halaman detail tim, dan **otomatis terhubung ke ruang chat tim**. Satu dosen dapat membimbing beberapa tim sekaligus (pada kompetisi yang sama maupun berbeda).
  - **Tolak (`REJECTED`):** Dosen tidak menjadi pembimbing (dapat menyertakan alasan singkat opsional) dan ketua dapat langsung mengajukan ke dosen lain.
- **Pelepasan, Pengunduran Diri & Penyelesaian Bimbingan:**
  - Selama kompetisi masih terbuka (`OPEN`), dosen dapat mengundurkan diri dari pembimbingan atau ketua dapat melepas dosen pembimbing (dengan notifikasi ke pihak terkait) agar tim dapat mengajukan pembimbing pengganti.
  - Saat kompetisi sudah `CLOSED`, bimbingan selesai secara normal ketika **Ketua Tim menandai tim sebagai `COMPLETED` (Selesai)** — beban bimbingan aktif dosen otomatis berkurang. Dalam kondisi darurat (mis. dosen berhalangan), dosen tetap dapat mengundurkan diri dengan alasan singkat (ketua menerima notifikasi) atau dibantu Admin.

### 6.10 Ruang Percakapan (Chat) Tim
- Setiap tim memiliki ruang percakapan untuk berdiskusi antaranggota tim.
- Dosen Pembimbing yang telah menerima pengajuan otomatis bergabung ke ruang chat tim khusus untuk keperluan komunikasi dan konsultasi, tanpa hak manajemen tim.

### 6.11 Panel Admin & Pencatatan Aktivitas
- Admin dapat mengelola data pengguna, kompetisi (termasuk verifikasi lencana, perpanjangan deadline, dan penutupan/penghapusan lomba spam), serta daftar master keahlian dan minat.
- Admin dapat mengawasi seluruh tim, melakukan penanganan darurat (pelepasan anggota/dosen atau pembubaran tim bermasalah), melihat laporan ringkasan tim, dan meninjau riwayat aktivitas penting sistem.

### 6.12 Peta Menu Sistem (*Sitemap* per Peran di Luar Landing Page)
Setelah masuk ke sistem, setiap peran melihat struktur menu navigasi yang fokus sesuai hak aksesnya (dengan elemen global di bagian atas berupa **Notifikasi** dan **Menu Akun/Keluar**):

| Peran | Daftar Menu Utama | Catatan Struktur |
| :--- | :--- | :--- |
| **Mahasiswa** *(menyatu dengan Ketua Tim)* | 1. **Dashboard**<br>2. **Kompetisi**<br>3. **Cari Tim**<br>4. **Tim Saya**<br>5. **Rekrutmen**<br>6. **Chat Tim**<br>7. **Profil Saya** | • Jika belum punya tim, **`Tim Saya`** menampilkan panduan (*Empty State*) ke *Cari Tim* & *Buat Tim*.<br>• Seluruh alat kelola **Ketua Tim** (*Posisi & Pengaturan*, *Cari Kandidat*, *Lamaran & Undangan*, *Dosen Pembimbing*) muncul otomatis di dalam halaman detail tim yang dipimpin pada menu **`Tim Saya`**. |
| **Dosen Pembimbing** | 1. **Dashboard**<br>2. **Pengajuan Bimbingan**<br>3. **Tim Bimbingan**<br>4. **Chat Tim**<br>5. **Kompetisi**<br>6. **Profil Dosen** | Fokus pada pengaturan status ketersediaan (*Bersedia Membimbing* / *Penuh*), meninjau pengajuan masuk, membimbing tim aktif, dan berdiskusi di chat tim. |
| **Admin** | 1. **Dashboard & Laporan**<br>2. **Manajemen Kompetisi**<br>3. **Pengawasan Tim**<br>4. **Manajemen Pengguna**<br>5. **Data Master**<br>6. **Riwayat Aktivitas** | Fokus pada kurasi data master (keahlian & minat), manajemen akun (termasuk pembuatan akun dosen), moderasi lomba, pengawasan tim, dan audit log. |

> *Catatan:* Rincian tata letak visual, komponen antarmuka, panduan warna/tipografi, dan tampilan responsif diatur lebih lanjut pada dokumen **`DESIGN.md`**.

---

## 7. Cara Kerja Sistem Rekomendasi

### 7.1 Penyaringan Awal (Sebelum Penilaian)
Sebelum sistem menghitung kecocokan, kandidat atau tim yang tidak relevan akan disaring terlebih dahulu:
- Kompetisi yang sudah ditutup (`CLOSED`) tidak menghasilkan rekomendasi baru.
- Tim yang sudah penuh (`FULL`) tidak direkomendasikan kepada mahasiswa.
- Mahasiswa yang sudah menjadi anggota aktif di tim lain pada kompetisi yang sama tidak direkomendasikan lagi.
- Mahasiswa berstatus *Tidak Tersedia* (`NOT_AVAILABLE`) **dikeluarkan dari daftar rekomendasi kandidat (Mode B)** dan tidak dapat diundang oleh ketua tim, namun tetap dapat menjelajahi rekomendasi tim (Mode A) secara mandiri sebelum memperbarui status ketersediaannya.

### 7.2 Parameter & Bobot Penilaian
Kecocokan dihitung dari **5 parameter** berikut (bobot dapat disesuaikan oleh pengelola sistem di kemudian hari):

| Parameter | Prioritas & Bobot | Cara Penilaian Secara Sederhana |
| :--- | :---: | :--- |
| **Keahlian (Skill)** | Utama — **40%** | Seberapa banyak keahlian mahasiswa yang cocok dengan keahlian yang dibutuhkan tim. |
| **Minat (Interest)** | Utama — **25%** | Seberapa banyak kesamaan bidang minat antara mahasiswa dan tim. |
| **Ketersediaan Waktu (Availability)** | Utama — **20%** | Seberapa besar irisan (overlap) jam luang mahasiswa dengan jadwal kerja tim di hari yang sama. |
| **Pengalaman & Portofolio** | Tambahan — **10%** | Kelengkapan catatan pengalaman dan tautan portofolio yang dimiliki mahasiswa. |
| **Program Studi** | Tambahan — **5%** | Kesamaan program studi dengan mayoritas tim *(bersifat preferensi opsional; tim lintas prodi tetap valid dan didukung)*. |

> **Aturan Nilai Default Saat Data Kosong:** Apabila tim belum mengisi suatu parameter tertentu (misalnya belum mengisi jadwal kerja tim, minat tim, atau keahlian spesifik), sistem memberikan **skor netral (50 dari 100)** untuk parameter kosong tersebut agar penilaian tetap adil dan tidak menjatuhkan skor kecocokan secara tidak wajar.

### 7.3 Rencana Kecerdasan Buatan (AI) — Tahap Lanjutan (Pasca-MVP)
Pada **rilis awal (MVP)**, sistem rekomendasi berjalan sepenuhnya menggunakan **perhitungan bobot berbasis aturan (*rule-based*)** dengan alasan rekomendasi otomatis yang terstruktur (mis. daftar keahlian yang cocok, minat yang sama, dan kecocokan jadwal). **AI belum dibangun di tahap awal.**

Pada **tahap pengembangan lanjutan** setelah produk utama stabil, AI dapat ditambahkan secara opsional untuk:
- Memahami kemiripan makna pada deskripsi keahlian dan minat.
- Membantu penyempurnaan urutan rekomendasi dan menyusun narasi alasan yang lebih natural.
- **Batasan mutlak AI:** Tidak pernah digunakan untuk menentukan kelayakan secara mutlak, memberi nilai akademik, atau menilai hal personal di luar kebutuhan tim.

---

## 8. Aturan Bisnis (Business Rules)

| Kode | Aturan Bisnis |
| :--- | :--- |
| **BR-01** | Satu mahasiswa hanya boleh menjadi anggota aktif maksimal **satu tim** pada kompetisi yang sama. |
| **BR-02** | Mahasiswa yang membuat tim otomatis tercatat sebagai ketua sekaligus anggota aktif pertama. |
| **BR-03** | Ketua tim tidak boleh mengirim permintaan gabung ke timnya sendiri. |
| **BR-04** | Mahasiswa tidak dapat mengirim permintaan gabung dua kali ke tim yang sama selama permintaan sebelumnya masih berstatus menunggu (`PENDING`). |
| **BR-05** | Ketua tim hanya dapat menerima permintaan gabung jika kuota anggota masih tersedia. |
| **BR-06** | Ketua tim tidak dapat mengundang dirinya sendiri. |
| **BR-07** | Undangan hanya dapat dikirim kepada mahasiswa yang memenuhi syarat dasar. |
| **BR-08** | Mahasiswa yang sudah menjadi anggota aktif di suatu tim tidak dapat menerima undangan baru untuk kompetisi yang sama. |
| **BR-09** | Status tim otomatis berubah menjadi penuh (`FULL`) ketika jumlah anggota aktif mencapai batas maksimal. |
| **BR-10** | Tim dapat kembali berstatus terbuka (`OPEN`) jika tersedia slot kosong dan ketua membuka kembali penerimaan anggota. |
| **BR-11** | Hanya ketua tim yang berwenang menerima/menolak permintaan, mengirim undangan, mengatur kebutuhan tim, menutup perekrutan, mengeluarkan anggota, dan mengalihkan jabatan ketua. |
| **BR-12** | Seluruh pengecekan hak akses wajib ditegakkan oleh sistem secara menyeluruh, bukan hanya menyembunyikan tombol di tampilan. |
| **BR-13** | Total kuota seluruh kebutuhan posisi tim tidak boleh melebihi `max_members - 1` (di luar slot Ketua). Setiap permintaan gabung dan undangan wajib menyertakan posisi target yang masih memiliki sisa kuota; opsi *"Anggota Umum"* hanya tersedia apabila tim belum mendefinisikan posisi spesifik atau masih memiliki sisa slot umum di luar kuota posisi yang sudah penuh. |
| **BR-14** | Anggota biasa dapat keluar sendiri dari tim selama kompetisi masih `OPEN` (keluarnya anggota tidak otomatis mengubah tim `FULL` menjadi `OPEN`). Saat kompetisi `CLOSED`, pelepasan anggota hanya melalui Ketua Tim/Admin; dan ketika Ketua menandai tim `COMPLETED` (hanya diizinkan saat kompetisi `CLOSED`), tim beserta arsip anggotanya berpindah ke riwayat selesai dan tidak lagi terhitung sebagai beban aktif. |
| **BR-15** | Ketua tim tidak dapat keluar dari tim selama masih ada anggota aktif lain tanpa mengalihkan jabatan ketua terlebih dahulu; jika sendirian, ketua dapat membubarkan tim dan seluruh permintaan/undangan `PENDING` otomatis dibatalkan. |
| **BR-16** | Saat mahasiswa resmi diterima menjadi anggota aktif di suatu tim, seluruh permintaan gabung dan undangan lain miliknya yang masih `PENDING` pada kompetisi yang sama otomatis dibatalkan. |
| **BR-17** | Pengajuan Dosen Pembimbing hanya dapat dikirim oleh ketua tim apabila jumlah anggota aktif tim sudah mencapai batas minimal (`min_members`) dan kompetisi masih aktif (`OPEN`). |
| **BR-18** | Setiap tim maksimal memiliki **1 Dosen Pembimbing aktif** dan maksimal **1 pengajuan dosen berstatus `PENDING`** dalam satu waktu. |
| **BR-19** | Satu Dosen Pembimbing diperbolehkan membimbing **beberapa tim sekaligus** (baik pada kompetisi yang sama maupun berbeda) sesuai status ketersediaannya (*Bersedia Membimbing* / *Penuh*). |
| **BR-20** | Setelah menerima pengajuan, Dosen Pembimbing otomatis tercantum pada tim dan bergabung di ruang chat tim, namun tetap tidak memiliki hak pengelolaan anggota, persetujuan rekrutmen, maupun penilaian. |
| **BR-21** | Selama kompetisi masih `OPEN`, dosen dapat mengundurkan diri atau ketua dapat melepas pembimbing agar tim dapat mencari pengganti. Saat kompetisi `CLOSED`, bimbingan selesai otomatis ketika Ketua menandai tim `COMPLETED` (beban bimbingan aktif dosen berkurang), atau dosen dapat mundur darurat dengan alasan singkat. |
| **BR-22** | Admin, Dosen, dan Mahasiswa bebas mengunggah kompetisi baru (mahasiswa maks. 3 kompetisi/hari); sistem wajib menampilkan saran otomatis saat mengetik jika kompetisi serupa sudah ada dan memblokir duplikat persis (nama+tahun atau tautan panduan) pada kompetisi yang masih aktif (`OPEN`). |
| **BR-23** | Kompetisi tahun sebelumnya yang sudah berstatus `CLOSED` (Arsip) tidak menghalangi pembuatan kompetisi untuk tahun baru. |
| **BR-24** | Pengunggah kompetisi (Mahasiswa/Dosen) hanya dapat mengedit atau menghapus kompetisi tersebut selama belum ada tim yang terdaftar; setelah ada tim, pengelolaan lanjutan hanya dilakukan oleh Admin. |
| **BR-25** | Setiap halaman detail kompetisi wajib menampilkan daftar tim yang tersedia pada kompetisi tersebut (dengan filter posisi, keahlian, dan slot kosong) serta pintasan untuk membuat tim dan melihat rekomendasi tim khusus kompetisi tersebut. |
| **BR-26** | Kompetisi hanya memiliki status `OPEN` dan `CLOSED` (Arsip). Ketika melewati batas akhir pendaftaran, kompetisi otomatis berubah menjadi `CLOSED`, berpindah ke tab Arsip, tidak menerima tim/rekrutmen/rekomendasi baru, dan seluruh lamaran/undangan/pengajuan `PENDING` otomatis ditutup. |
| **BR-27** | Landing Page publik hanya menampilkan kompetisi berstatus `OPEN` dan statistik ringkas (tanpa data pribadi pengguna). Mengklik detail lomba saat belum login wajib mengarahkan ke halaman Masuk/Daftar dan otomatis membuka detail lomba tersebut setelah login berhasil (*smart redirect*). |

---

## 9. Kebutuhan Privasi, Keamanan & Keandalan

1. **Akses Terlindungi:** Seluruh fitur privat hanya dapat diakses oleh pengguna yang sudah masuk ke akunnya.
2. **Kepemilikan Terverifikasi:** Setiap perubahan pada data tim, undangan, permintaan gabung, maupun notifikasi hanya boleh dilakukan oleh pihak yang berwenang atas data tersebut.
3. **Perlindungan Data Pribadi:** Data sensitif seperti NIM, email, dan kontak pribadi tidak ditampilkan secara bebas ke publik; hanya informasi yang relevan dengan pencocokan tim yang diperlihatkan.
4. **Validasi Undangan:** Sebelum undangan diproses, sistem memastikan pengirim benar-benar ketua tim tersebut, penerima adalah pengguna yang sah, dan kompetisi masih aktif.
5. **Keamanan Unggah Berkas:** Foto profil atau berkas yang diunggah wajib diperiksa jenis dan ukurannya agar aman digunakan di sistem.
6. **Jejak Audit:** Setiap aktivitas penting di dalam sistem dicatat riwayatnya agar mudah ditelusuri apabila terjadi kesalahan atau penyalahgunaan.

---

## 10. Tahapan Rilis Produk

Agar pengembangan terarah dan mudah diuji, pembangunan produk dibagi ke dalam tahapan berikut:

| Tahap | Fokus Fitur | Hasil yang Dapat Digunakan |
| :--- | :--- | :--- |
| **Tahap 1 — Fondasi, Landing Page & Akun** | Landing Page publik (Beranda, Fitur Utama, Cara Kerja, Lomba + Masuk/Daftar & *smart redirect*), pendaftaran & verifikasi email, masuk/keluar, lupa kata sandi, data master (keahlian & minat), katalog kompetisi | Pengunjung dapat menjelajah Landing Page, membuat akun, dan melihat kompetisi aktif |
| **Tahap 2 — Profil Mahasiswa** | Profil lengkap, foto, keahlian, minat, jadwal ketersediaan, indikator kelengkapan profil | Mahasiswa memiliki profil siap tanding yang terukur kelengkapannya |
| **Tahap 3 — Tim & Pencarian** | Pembuatan tim, kebutuhan posisi & kuota, minat & jadwal tim, pencarian dan detail tim | Ketua dapat membuka tim dan mahasiswa dapat mencari tim secara manual |
| **Tahap 4 — Rekrutmen & Notifikasi** | Alur permintaan gabung, alur undangan (termasuk batas waktu), pembaruan kuota otomatis, notifikasi | Pembentukan tim dari awal hingga kuota penuh berjalan lengkap |
| **Tahap 5 — Rekomendasi Berbasis Aturan (Rule-Based)** | Rekomendasi dua arah (Mahasiswa ↔ Tim) menggunakan 5 parameter bobot lengkap dengan skor, rincian kecocokan, dan alasan terstruktur *(tanpa AI)* | Pencocokan otomatis dua arah aktif, cepat, dan transparan |
| **Tahap 6 — Pembimbing, Kolaborasi & Pengawasan** | Direktori & pengajuan Dosen Pembimbing (terima/tolak), ruang chat tim, panel Admin, laporan & riwayat aktivitas | Ekosistem pembimbingan, kolaborasi tim, dan pengawasan Admin siap digunakan penuh |
| **Tahap 7 — Pengembangan Lanjutan (Opsional: AI)** | Penambahan lapisan AI untuk pemahaman kemiripan makna, penyempurnaan urutan, dan narasi alasan rekomendasi | Peningkatan kualitas rekomendasi setelah sistem inti stabil |
