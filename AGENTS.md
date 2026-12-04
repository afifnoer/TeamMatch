# AGENT.md — Aturan Wajib Git & GitHub untuk AI Coding Agent

Dokumen ini merupakan panduan **wajib** yang harus dibaca dan dipatuhi oleh setiap AI Coding Agent **sebelum memulai pekerjaan apa pun** di repository ini.

---

## 1. Pemeriksaan Awal Sebelum Bekerja

Sebelum membuat perubahan pada file atau kode:

1. Baca dan patuhi seluruh aturan dalam `AGENT.md`.
2. Periksa status Git dan branch aktif terlebih dahulu:
    ```bash
    git status
    git branch
    ```
3. Pastikan tidak menimpa atau menghapus perubahan milik pengguna yang belum di-commit.

---

## 2. Aturan Branching

1. **Wajib menggunakan branch baru** untuk setiap pekerjaan.
2. **Dilarang keras mengerjakan perubahan langsung di branch `main`**.
3. Penamaan branch harus deskriptif, menggunakan huruf kecil dengan pemisah tanda hubung (`kebab-case`), dan sesuai dengan jenis pekerjaan menggunakan format berikut:

| Jenis Pekerjaan               | Format Nama Branch       | Contoh                        |
| :---------------------------- | :----------------------- | :---------------------------- |
| Fitur baru                    | `feature/nama-fitur`     | `feature/team-recommendation` |
| Perbaikan bug                 | `fix/nama-bug`           | `fix/login-redirect-loop`     |
| Refactor kode                 | `refactor/nama-refactor` | `refactor/matching-service`   |
| Dokumentasi                   | `docs/nama-dokumentasi`  | `docs/agent-git-rules`        |
| Pekerjaan rutin / konfigurasi | `chore/nama-pekerjaan`   | `chore/update-dependencies`   |

Contoh pembuatan branch baru:

```bash
git checkout -b feature/nama-fitur
```

---

## 3. Aturan Commit (Conventional Commits)

1. Setiap pesan commit **wajib** mengikuti standar **Conventional Commits**:
    ```text
    <type>: <deskripsi singkat dan jelas>
    ```
2. Tipe commit yang digunakan antara lain:
    - `feat:` — penambahan fitur baru
    - `fix:` — perbaikan bug
    - `refactor:` — perubahan struktur kode tanpa mengubah fungsionalitas
    - `docs:` — penambahan atau pembaruan dokumentasi
    - `chore:` — pemeliharaan, konfigurasi, atau tugas rutin lainnya
    - `test:` — penambahan atau pembaruan pengujian
    - `style:` — perubahan format/tampilan kode tanpa mengubah logika

Contoh pesan commit:

- `feat: add competition recommendation filter`
- `fix: prevent duplicate join requests on full teams`
- `refactor: extract score calculation into dedicated service`
- `docs: add AGENT.md with Git and GitHub workflow rules`

---

## 4. Keamanan Repository & Perlindungan Perubahan Pengguna

1. **Jangan pernah menghapus atau menimpa perubahan pengguna** tanpa izin eksplisit. Hindari perintah destruktif seperti `git reset --hard`, `git checkout -- .`, `git clean -fd`, atau `git push --force` terhadap perubahan pengguna.
2. **Jangan pernah memasukkan file sensitif ke repository**, seperti:
    - `.env`, `.env.*` (kecuali `.env.example`)
    - Kunci API, token akses, kredensial database, sertifikat privat, atau secret lainnya.
3. Periksa daftar file yang akan di-stage (`git status` / `git diff --staged`) sebelum melakukan commit untuk memastikan tidak ada file sensitif atau file yang tidak relevan ikut masuk.

---

## 5. Aturan Push, Merge, dan Persetujuan Pengguna

1. **Setiap pekerjaan yang selesai wajib di-commit dan di-push ke GitHub secara otomatis** tanpa menunggu instruksi tambahan dari pengguna.
2. Untuk branch baru, wajib menggunakan perintah:
    ```bash
    git push -u origin <nama-branch>
    ```
3. **Jangan pernah push langsung ke branch `main`**.
4. **Jangan pernah melakukan merge** (termasuk merge ke `main` atau branch lain) **tanpa persetujuan eksplisit dari pengguna**.
5. Jika proses `push` gagal atau terjadi konflik (`merge conflict` / `non-fast-forward` / kendala autentikasi), **hentikan tindakan paksa** dan jelaskan penyebab masalah beserta opsi penyelesaiannya secara jelas kepada pengguna.

---

## 6. Verifikasi & Pelaporan Setelah Selesai

Setelah seluruh perubahan selesai dikerjakan:

1. **Verifikasi testing** — jalankan pengujian yang relevan (misalnya `php artisan test` untuk perubahan kode/aplikasi) dan pastikan hasil pengujian valid.
2. **Verifikasi commit** — pastikan semua perubahan yang dimaksud sudah ter-commit dengan bersih (`git status` dan `git log -1`).
3. **Verifikasi keberhasilan push** — pastikan branch telah berhasil di-push dan tersinkronisasi dengan remote GitHub (`origin`).
4. **Berikan laporan ringkas kepada pengguna** yang wajib memuat:
    - Ringkasan pekerjaan yang dilakukan
    - Nama branch yang digunakan
    - Detail commit (hash dan pesan commit)
    - Status push ke GitHub (berhasil/gagal beserta penjelasannya jika gagal)
