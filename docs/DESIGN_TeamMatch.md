# UI/UX & Design System Specification — TeamMatch

| Atribut | Detail |
| :--- | :--- |
| **Nama Sistem** | TeamMatch — Platform Pencarian & Rekomendasi Tim Kompetisi Mahasiswa |
| **Versi Dokumen** | 1.1 — Laravel 13 Blade + Tailwind CSS v4 + Alpine.js |
| **Selaras Dengan** | `PRD_TeamMatch.md` (v2.3) • `SRS_TeamMatch.md` (v1.2) • `ARCHITECTURE_TeamMatch.md` (v1.2) • `ROUTES_CONTRACT_TeamMatch.md` (v1.1) |
| **Aset Referensi** | [Logo](./brand/TeamMatch%20Green%20Collaboration%20Logo.png) • [Color Palette Board](./brand/TeamMatch%20Green%20Brand%20Palette%20Board.png) • [Brand Showcase Board](./brand/TeamMatch%20Brand%20Showcase%20Board.png) |

---

## Daftar Isi

1. [Identitas Brand & Aset Visual](#1-identitas-brand--aset-visual)
2. [Design System: Warna, Tipografi, Spacing & Tailwind Config](#2-design-system-warna-tipografi-spacing--tailwind-config)
3. [Pustaka Komponen Blade (`resources/views/components/`)](#3-pustaka-komponen-blade-resourcesviewscomponents)
4. [Layout Global & Responsivitas Mobile](#4-layout-global--responsivitas-mobile)
5. [Spesifikasi Tampilan per Halaman & Peran](#5-spesifikasi-tampilan-per-halaman--peran)
6. [Standar UX States, Aksesibilitas & Panduan Kualitas Visual](#6-standar-ux-states-aksesibilitas--panduan-kualitas-visual)

---

## 1. Identitas Brand & Aset Visual

### 1.1 Kepribadian Brand
- **Karakter:** *Modern • Professional • Collaborative* — segar, bersih, akademis, dan fokus pada kejelasan informasi.
- **Tagline Resmi:** *"Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi"* / *"Find Your Perfect Team, Achieve More Together"*.

### 1.2 Penggunaan Logo & Ikon
- **Logomark:** Dua figur manusia yang saling terhubung dengan potongan puzzle di tengah (kiri: **Green `#16A34A`**, kanan: **Dark Green `#14532D`**).
- **Wordmark:** `TeamMatch` — kata **`Team`** berwarna Dark Green (`#14532D`) dan **`Match`** berwarna Green (`#16A34A`).
- **Penempatan File Aset:** Simpan versi SVG/PNG transparan di `public/images/logo-teammatch.svg` (horizontal untuk Navbar & Sidebar) dan `public/images/favicon.svg` (khusus logomark puzzle untuk Favicon & App Icon).
- **Ruang Aman (*Clear Space*):** Minimal selebar setengah tinggi logomark di sekeliling logo. Jangan meregangkan rasio atau menempatkan logo berwarna langsung di atas latar hijau tanpa kontainer putih.

> **Catatan Penyelarasan Referensi:** *Brand Showcase Board* digunakan sebagai acuan gaya visual (nuansa hijau segar, tombol pill/rounded, kartu putih bersih, welcome banner lembut, dan sidebar aktif hijau). Adapun **susunan menu, status lomba (`OPEN`/`CLOSED`), dan fitur** mengikuti 100% [PRD_TeamMatch.md](./PRD_TeamMatch.md) v2.3.

---

## 2. Design System: Warna, Tipografi, Spacing & Tailwind Config

### 2.1 Palet Warna Resmi Brand

| Token | Nama | Hex | Penggunaan Utama |
| :--- | :--- | :---: | :--- |
| `brand-primary` | **Green** | `#16A34A` | Tombol aksi utama (*Primary CTA*), item menu sidebar aktif, kata sorotan (*highlight*) pada judul Hero, ikon aksi utama |
| `brand-secondary` | **Emerald** | `#059669` | State *hover* tombol utama, tautan interaktif, aksen sekunder |
| `brand-dark` | **Dark Green** | `#14532D` | Wordmark *"Team"*, teks aksen gelap di atas Mint Light, latar Footer Landing Page |
| `surface-white` | **White** | `#FFFFFF` | Latar kartu (*cards*), Navbar, Sidebar, Modal |
| `surface-canvas` | **Off-White Slate** | `#F8FAFC` | Latar halaman dashboard agar kartu putih (`#FFFFFF`) terpisah rapi |
| `brand-mint` | **Mint Light** | `#DCFCE7` | Background *Welcome Banner*, badge sukses/terverifikasi, sorotan section lembut |
| `brand-green-light` | **Green Light** | `#BBF7D0` | Border lembut elemen aktif, aksen gelombang dekoratif, hover halus |
| `text-primary` | **Dark Slate** | `#0F172A` | Judul utama, teks isi ber-kontras tinggi |
| `text-secondary` | **Gray** | `#64748B` | Subjudul, metadata, label form, ikon tidak aktif |
| `border-default` | **Slate Border** | `#E2E8F0` | Garis tepi kartu, input form, dan pembatas tabel |
| **Brand Gradient** *(opsional)* | Linear `135deg` | `#16A34A → #059669` | Banner fitur unggulan, kartu rekomendasi teratas, dekorasi gelombang lembut |

### 2.2 Warna Status Semantik (Konsisten di Seluruh Aplikasi)

| Status / Kondisi | Teks & Ikon | Latar Badge | Pemakaian di TeamMatch |
| :--- | :---: | :---: | :--- |
| **Success / Active** | `#14532D` / `#16A34A` | `#DCFCE7` | Lomba `OPEN`, Tim `OPEN`, `✓ Terverifikasi`, `ACCEPTED`, Dosen *Bersedia Membimbing*, Match Score `≥ 75%` |
| **Warning / Waiting** | `#B45309` / `#F59E0B` | `#FEF3C7` | Status `PENDING`, Tim `FULL`, kelengkapan profil `< 70%`, batas daftar `< 3 hari`, Match Score `50–74%` |
| **Error / Danger** | `#DC2626` / `#EF4444` | `#FEE2E2` | Validasi gagal, `REJECTED`, `REMOVED`, tombol aksi destruktif (*Hapus/Keluar/Keluarkan*) |
| **Info / Role** | `#1D4ED8` / `#3B82F6` | `#DBEAFE` | Pesan *Smart Redirect*, notifikasi informasi, badge peran `Ketua Tim` (atau gunakan `#14532D` pada `#DCFCE7`) |
| **Neutral / Archived** | `#475569` | `#F1F5F9` | Lomba `CLOSED` (Arsip), Tim `CLOSED` / `COMPLETED`, `EXPIRED`, `CANCELLED`, Dosen *Penuh* |

### 2.3 Tipografi & Skala Ukuran
- **Font Utama:** **`Plus Jakarta Sans`** *(heading & brand feel modern)* dengan fallback **`Inter`** *(body & angka tabel dengan `tabular-nums`)* — dimuat cepat via `fonts.bunny.net` (atau self-hosted melalui Vite untuk lingkungan tanpa akses eksternal).
- **Skala Tipografi:**
  - **Hero Heading (Landing):** `text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight text-[#0F172A]` (40–48px)
  - **Page Title (Dashboard):** `text-xl lg:text-2xl font-bold tracking-tight text-[#0F172A]` (20–24px)
  - **Section / Card Title:** `text-base font-bold text-[#0F172A]` (16px)
  - **Body Text:** `text-sm leading-relaxed text-[#0F172A]` (14px)
  - **Caption / Metadata / Label:** `text-xs text-[#64748B]` (12px — ukuran teks minimum)

### 2.4 Konfigurasi Token Tailwind CSS (`resources/css/app.css`)
```css
@import "tailwindcss";

@theme {
  --color-brand-primary: #16A34A;
  --color-brand-secondary: #059669;
  --color-brand-dark: #14532D;
  --color-brand-mint: #DCFCE7;
  --color-brand-light: #BBF7D0;

  --color-surface-canvas: #F8FAFC;
  --color-surface-card: #FFFFFF;
  --color-border-subtle: #E2E8F0;

  --color-ink-primary: #0F172A;
  --color-ink-secondary: #64748B;

  --font-sans: "Plus Jakarta Sans", "Inter", ui-sans-serif, system-ui, sans-serif;
}
```

### 2.5 Radius, Spacing & Bayangan
- **Card & Panel:** `rounded-2xl` (`16px`), padding `p-5` atau `p-6`, border `1px solid #E2E8F0`, bayangan halus `shadow-xs` (`hover:shadow-sm hover:border-[#16A34A]/40 transition`).
- **Tombol:**
  - Landing Page Hero CTA: `rounded-full` (pill) mengikuti *Color Palette Board* (`Mulai Sekarang →`, `Pelajari Lebih Lanjut`).
  - Tombol Aksi di dalam Dashboard / Form: `rounded-xl` (`12px`) atau `rounded-lg` (`8px`).
- **Ikon:** Menggunakan set ikon garis konsisten (**Heroicons Outline** atau **Lucide**), ketebalan garis `1.75px`, ukuran standar `w-5 h-5` (sidebar/navbar) dan `w-4 h-4` (tombol/metadata).

---

## 3. Pustaka Komponen Blade (`resources/views/components/`)

Seluruh elemen antarmuka dibangun sebagai Blade Components yang dapat dipakai ulang:

| Komponen | Lokasi File | Spesifikasi Visual & Perilaku |
| :--- | :--- | :--- |
| **Brand Logo** | `components/brand-logo.blade.php` | Logomark puzzle + wordmark `TeamMatch` (`Team` `#14532D`, `Match` `#16A34A`), mendukung varian `default` (latar terang) dan `light` (latar Dark Green `#14532D`). |
| **Button** | `components/button.blade.php` | Varian: `primary` (bg `#16A34A`, hover `#059669`, teks putih), `outline` (border `#16A34A`, teks `#14532D`, hover `#DCFCE7`), `secondary` (border `#E2E8F0`, teks `#0F172A`), `danger` (border `#FCA5A5`, teks `#DC2626`). Mendukung prop `pill="true"`. |
| **Status Badge** | `components/badge.blade.php` | Pill kecil `rounded-full px-2.5 py-0.5 text-xs font-semibold` sesuai tabel warna semantik (§2.2). |
| **Competition Card** | `components/competition-card.blade.php` | Kartu putih `rounded-2xl` berisi nama lomba, lencana `✓ Terverifikasi`, penyelenggara, batas akhir pendaftaran (dengan highlight amber bila ≤ 3 hari), jumlah tim `OPEN` (mis. *"5 Tim Terbuka"*), dan tombol `Lihat Detail →`. |
| **Team & Match Card** | `components/team-card.blade.php` | Menampilkan nama tim, lomba, sisa slot (`2/4 Anggota`), tag posisi yang dicari (FE/BE), chip keahlian, dan bila berasal dari rekomendasi: **pill persentase skor (`Kecocokan 83%`) + daftar alasan `✓` yang ringkas**. |
| **Empty State** | `components/empty-state.blade.php` | Kontainer berpusat (`max-w-xl mx-auto py-12`) dengan ikon lembut berlatar `#DCFCE7`, judul tegas, 2 baris penjelasan, dan 1–2 tombol aksi utama. |
| **Live Duplicate Box** | `components/competition-duplicate-box.blade.php` | Komponen Alpine.js yang muncul otomatis di bawah input Nama Lomba saat `q >= 3` karakter, menampilkan daftar lomba serupa (`OPEN` di atas) + tombol `Buka Halaman Lomba →` dan opsi `+ Lomba saya berbeda, lanjutkan buat baru`. |
| **Confirm Modal** | `components/confirm-modal.blade.php` | Modal Alpine.js untuk aksi berisiko (*Keluar Tim, Keluarkan Anggota, Alihkan Ketua, Lepas Dosen, Bubarkan Tim, Tandai Selesai*). |
| **Flash Toast** | `components/toast.blade.php` | Notifikasi melayang di pojok kanan atas/bawah yang otomatis membaca `session('success'|'error'|'warning'|'info')` dan hilang otomatis setelah 4 detik. |

---

## 4. Layout Global & Responsivitas Mobile

### 4.1 Layout Publik (`layouts/guest.blade.php`)
- **Navbar Sticky (`h-16 bg-white/95 backdrop-blur border-b border-[#E2E8F0]`):**
  - Kiri: Logo horizontal `TeamMatch`.
  - Tengah (Desktop): Menu **`Beranda`**, **`Fitur Utama`**, **`Cara Kerja`**, **`Lomba`** *(link aktif memiliki garis bawah `#16A34A`)*.
  - Kanan: Tautan teks **`Masuk`** + tombol pill **`Daftar`** (`bg-[#16A34A] text-white rounded-full`). Bila sesi sudah aktif, keduanya diganti menjadi tombol **`Buka Dashboard →`**.
  - Mobile (`< 768px`): Hamburger menu dropdown dengan daftar link & tombol yang sama.
- **Footer (`bg-[#14532D] text-white`):** Mengikuti *Brand Showcase Board* — logo versi terang, tagline *"Kolaborasi Lebih Mudah, Prestasi Lebih Tinggi"*, tautan cepat, dan kontak pengelola.

### 4.2 Layout Aplikasi Internal (`layouts/app.blade.php`)
- **Sidebar Kiri (Desktop `w-64 bg-white border-r border-[#E2E8F0]`):**
  - Atas: Logo `TeamMatch` + label peran kecil (*Portal Mahasiswa* / *Portal Dosen* / *Panel Admin*).
  - Menu sesuai Peta Menu PRD §6.12:
    - Item **aktif**: pill latar penuh **`bg-[#16A34A] text-white font-semibold rounded-xl`** *(mengikuti Showcase Board)*.
    - Item **non-aktif**: teks `#64748B`, hover `bg-[#F8FAFC] text-[#0F172A]`.
    - Badge angka hanya pada `Rekrutmen`, `Pengajuan Bimbingan`, dan `Chat Tim`.
  - Bawah Sidebar (khusus Mahasiswa): Kartu mini **Progress Kelengkapan Profil (`0–100%`)** berwarna hijau `#16A34A` jika `>= 70%` atau amber `#F59E0B` jika `< 70%`.
- **Topbar Atas (`h-16 bg-white border-b border-[#E2E8F0]`):**
  - Kiri: Breadcrumb halaman (mis. `Tim Saya / Tim Garuda AI`).
  - Kanan: Ikon **Notifikasi** (dengan titik merah `#EF4444` & dropdown ringkas real-time via Reverb) + **Avatar & Nama User** (dropdown: *Profil Saya*, *Kembali ke Landing Page*, *Keluar*).
- **Responsivitas Mobile (`< 768px`):**
  - Sidebar desktop disembunyikan dan diganti **Bottom Navigation Bar** menempel di bawah (`bg-white border-t border-[#E2E8F0]`):
    - **Mahasiswa:** `Dashboard`, `Kompetisi`, `Cari Tim`, `Tim Saya`, `Chat` *(Rekrutmen & Profil di menu Topbar/Lainnya)*.
    - **Dosen:** `Dashboard`, `Pengajuan`, `Bimbingan`, `Chat`, `Profil`.
    - **Admin:** Drawer menu di Topbar agar tabel manajemen tetap leluasa.

---

## 5. Spesifikasi Tampilan per Halaman & Peran

### 5.1 Landing Page (`landing/index.blade.php`)
Dirancang sangat bersih dengan banyak ruang kosong (*whitespace*) dan mengikuti urutan navigasi PRD:
1. **`#beranda` (Hero Section — 2 Kolom):**
   - **Kiri:** Badge status dinamis berlatar `#DCFCE7` (*"● 12 lomba sedang buka pendaftaran"*), judul utama maks. 8 kata dengan frasa kunci berwarna **`#16A34A`** (*"Temukan Rekan Tim Lomba yang **Benar-Benar Cocok**."*), sub-judul maks. 2 baris (`#64748B`), 1 tombol pill utama **`Mulai Sekarang →`** (`#16A34A`) + 1 tombol/tautan sekunder **`Lihat Lomba`**.
   - **Kanan:** Pratinjau visual **Kartu Skor Kecocokan** nyata produk (*Tim Garuda AI • 87% Match • ✓ Skill • ✓ Minat • ✓ Jadwal*) di atas latar aksen gelombang lembut `#DCFCE7 → #BBF7D0`.
   - **Bawah Hero:** 1 baris statistik ringkas (`12 Lomba Aktif · 48 Tim Terbentuk · 320 Mahasiswa · 18 Dosen`).
2. **`#fitur` (Fitur Utama):** Grid 4 kartu putih rapi (Rekomendasi Dua Arah Transparan, Rekrutmen Berbasis Posisi, Pengajuan Dosen Pembimbing, Chat Tim & Privasi Terjaga) dengan ikon berlatar `#DCFCE7`.
3. **`#cara-kerja` (Cara Kerja):** 4 langkah bernomor horizontal (`01` s.d. `04`) terhubung garis halus (Lengkapi Profil → Pilih Lomba / Buat Tim → Rekomendasi & Rekrutmen → Dosen & Chat Tim).
4. **`#lomba` (Daftar Lomba Aktif `OPEN`):** Kotak pencarian singkat + grid 3 kolom `competition-card` (hanya lomba `OPEN`, tanpa PII). Klik `Lihat Detail Lomba →` memicu alur *Smart Redirect* ke Login bila belum masuk.
5. **CTA Banner & Footer:** Banner gradasi lembut `#DCFCE7` dengan tombol **`Daftar Gratis`**, diikuti Footer Dark Green `#14532D`.

### 5.2 Halaman Autentikasi (`auth/*`)
- Layout kartu tunggal terpusat (`max-w-md mx-auto bg-white rounded-2xl border p-8 shadow-sm`) di atas latar `#F8FAFC` dengan aksen gelombang hijau halus di bagian bawah.
- Menampilkan logo `TeamMatch` di atas, pesan *Smart Redirect* berlatar biru lembut (`#DBEAFE`) jika diarahkan dari klik detail lomba, form dengan label jelas, toggle lihat password, dan tautan *Lupa Kata Sandi* / *Daftar di sini*.

### 5.3 Halaman Mahasiswa & Ketua Tim
- **Dashboard (`student/dashboard.blade.php`):**
  - *Welcome Banner* lembut (`bg-gradient-to-r from-[#DCFCE7] to-white border-[#BBF7D0]`) menyapa nama mahasiswa (mengikuti Showcase Board).
  - Banner peringatan amber jika `profile_completion < 70%` + tombol `Lengkapi Profil`.
  - Grid 2 kolom: kiri **Rekomendasi Tim Teratas** (maks. 3 kartu dengan badge `% Match`), kanan **Kompetisi Segera Tutup** (maks. 3 lomba `OPEN` terdekat) & ringkasan status tim/rekrutmen.
- **Kompetisi (`competitions/index`, `create`, `show`):**
  - `index`: 2 tab (**Lomba Aktif `OPEN`** & **Arsip `CLOSED`**) + tombol `+ Unggah Lomba`.
  - `create`: Form ringkas (cukup isi **Batas Akhir Pendaftaran**) + komponen **`competition-duplicate-box`** aktif saat mengetik nama lomba.
  - `show`: Header info lomba (`✓ Terverifikasi`, deadline, panduan resmi, tombol `+ Buat Tim di Lomba Ini` & `Rekomendasi Tim Saya`) + di bawahnya **Daftar Tim Tersedia** lengkap dengan filter posisi, keahlian, minat, dan slot kosong.
- **Cari Tim (`student/explore-teams.blade.php`):** 2 Tab — **Rekomendasi Untukmu** (pilih lomba `OPEN` → daftar kartu skor & alasan) dan **Semua Tim** (pencarian & filter lengkap).
- **Tim Saya (`student/my-teams.blade.php` & `teams/show.blade.php`):**
  - Struktur interaktif konsisten dengan palet hijau `#16A34A`:
    - Daftar tim (Tab `Tim Aktif` & `Riwayat Selesai`, badge `Ketua Tim` vs `Anggota`, atau `empty-state` jika belum punya tim).
    - Form **Buat Tim (2 Langkah Alpine.js):** Langkah 1 Info, Minat, Jadwal & Pilihan Status Awal (`OPEN`/`CLOSED`); Langkah 2 Tambah baris dinamis Posisi (*FE, BE, UI/UX*) + Kuota + Skill.
    - Detail Tim: **Anggota Biasa** melihat 1 tab (`Ringkasan & Anggota` + tombol `Chat Tim` & `Keluar Tim`); **Ketua Tim** melihat **5 Tab** (`Ringkasan & Anggota`, `Posisi & Pengaturan` + saklar `OPEN`/`CLOSED`, `Cari Kandidat` + filter FE/BE, `Lamaran & Undangan`, dan `Dosen Pembimbing`).
- **Rekrutmen (`student/recruitment.blade.php`):** 2 Tab — `Undangan Masuk` (tampil sisa waktu + tombol `Terima`/`Tolak`) & `Lamaran Saya` (status + tombol `Batalkan`).
- **Chat Tim (`chat/index.blade.php`):** Layout split 2 kolom (kiri daftar tim, kanan ruang pesan real-time). Balon pesan sendiri berwarna `#16A34A` teks putih; pesan anggota lain `#F1F5F9` teks `#0F172A`; pesan Dosen Pembimbing memiliki badge kecil **`Dosen`** berlatar `#DCFCE7`. Jika tim `COMPLETED`, kotak input diganti banner *"Tim telah selesai — ruang chat dalam mode hanya baca"*.
- **Profil Saya (`student/profile.blade.php`):** Meteran kelengkapan profil di bagian atas (menunjukkan poin komponen yang belum terisi), diikuti bagian Data Diri & Foto, Keahlian (+ pilihan level), Minat (chip toggle multi-pilih), Status & Jadwal Ketersediaan (grid hari & jam), serta Pengalaman & Portofolio.

### 5.4 Halaman Dosen Pembimbing (`lecturer/*`)
- **Dashboard:** Welcome Banner + **Saklar Cepat Status Ketersediaan** (`Bersedia Membimbing` hijau ↔ `Penuh` abu-abu) + kartu metrik (*Pengajuan Masuk*, *Tim Aktif Dibimbing*).
- **Pengajuan Bimbingan:** Daftar kartu pengajuan menampilkan nama tim, lomba, deskripsi ide, daftar anggota, pesan ketua, sisa waktu, tombol **`Terima`** (`#16A34A`) dan **`Tolak`** (membuka modal alasan singkat opsional).
- **Tim Bimbingan:** 2 tab (`Sedang Dibimbing` & `Riwayat Selesai`). Detail tim bersifat *read-only* dengan pintasan **`Buka Chat Tim`** dan tombol **`Mundur dari Pembimbingan`**.
- **Profil Dosen:** Form ringkas Prodi, Bidang Keahlian/Minat Riset, Bio, dan Status Ketersediaan.

### 5.5 Halaman Admin (`admin/*`)
- **Dashboard & Laporan:** 4 kartu KPI ringkas + tabel laporan per kompetisi (total tim, tim `OPEN`/`FULL`/`COMPLETED`, jumlah tim ber-dosen).
- **Manajemen Kompetisi:** Tabel bersih dengan filter `OPEN`/`CLOSED`/Verifikasi, tombol cepat **`Verifikasi ✓`**, **`Perpanjang Deadline`** (modal tanggal), **`Tutup`**, dan **`Hapus`**.
- **Pengawasan Tim:** Tabel seluruh tim lintas lomba + detail pengawasan dengan tombol aksi darurat (wajib isi alasan untuk audit log).
- **Manajemen Pengguna:** Tab filter `Mahasiswa` / `Dosen` / `Admin`, tombol **`+ Tambah Akun`** (menampilkan field profil dosen otomatis saat memilih role `Dosen`), dan saklar **`Aktif / Blokir`**.
- **Data Master:** 2 tab (`Keahlian / Skills` & `Minat / Interests`) dengan form tambah/edit inline yang cepat.
- **Riwayat Aktivitas (Audit Log):** Tabel *read-only* dengan filter user, jenis aksi, dan rentang tanggal, serta modal perbandingan `old_values` → `new_values`.

---

## 6. Standar UX States, Aksesibilitas & Panduan Kualitas Visual

1. **4 State Wajib di Setiap Halaman Data:**
   - **Loaded:** Data rapi dengan pagination (10–15 item/halaman).
   - **Empty:** Menggunakan `empty-state.blade.php` dengan tombol aksi yang relevan (tidak pernah layar putih kosong).
   - **Loading (Interaksi Alpine/AJAX):** Spinner ringan atau *disabled button state* (*"Menyimpan..."* / *"Mencari..."*) untuk mencegah klik ganda.
   - **Error:** Pesan validasi spesifik langsung di bawah field (`text-xs text-[#DC2626]`) dan *Flash Toast* untuk error bisnis.
2. **Aksesibilitas (WCAG AA):**
   - Kontras teks utama `#0F172A` di atas `#FFFFFF` (> 15:1) dan teks putih di atas `#16A34A` (gunakan `font-semibold` untuk tombol agar kontras tajam dan mudah dibaca; untuk teks kecil hijau di atas putih/mint, prioritaskan `#14532D` atau `#15803D`).
   - Seluruh elemen interaktif wajib memiliki state `:focus-visible` (`ring-2 ring-[#16A34A] ring-offset-2`).
3. **Larangan Desain (*Don'ts*):**
   - ❌ Jangan menggunakan lebih dari 1 warna aksen utama di luar palet hijau brand (warna biru/kuning/merah hanya untuk status semantik).
   - ❌ Jangan menampilkan NIM, email, atau nomor kontak mahasiswa lain di kartu publik, pencarian tim, maupun detail tim (`SR-03`).
   - ❌ Jangan menumpuk lebih dari 7 item menu pada sidebar.
