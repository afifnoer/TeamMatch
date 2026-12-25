# Panduan Deployment TeamMatch ke VPS dengan Dokploy & Cloudflare Tunnel

Panduan ini menjelaskan langkah-langkah deployment produksi aplikasi **TeamMatch** (Laravel 13, PHP 8.3, PostgreSQL 16, Redis 7, Laravel Reverb WebSocket, Queue Worker, dan Scheduler) menggunakan **Dokploy Compose** pada VPS yang terhubung dengan **Cloudflare Tunnel**.

---

## 1. Arsitektur Layanan

Stack `docker-compose.yml` menjalankan 6 container terisolasi:

| Service | Image / Build | Peran | Jaringan | Port Host |
| :--- | :--- | :--- | :--- | :--- |
| `app` | Multi-stage `Dockerfile` (Nginx + PHP 8.3 FPM + OPcache) | Melayani HTTP & mem-proxy WebSocket `/app` ke `reverb:8080` | `teammatch-internal`, `dokploy-network` | `127.0.0.1:${APP_HOST_PORT:-8086}:80` |
| `worker` | Image yang sama | Menjalankan `php artisan queue:work redis` (job notifikasi & histori rekomendasi) | `teammatch-internal` | Tidak diekspos |
| `scheduler` | Image yang sama | Menjalankan `php artisan schedule:work` (`competitions:auto-close` & `requests:auto-expire`) | `teammatch-internal` | Tidak diekspos |
| `reverb` | Image yang sama | Server WebSocket real-time (`php artisan reverb:start`) di internal `:8080` | `teammatch-internal` | Tidak diekspos |
| `postgres` | `postgres:16-alpine` | Database utama (mendukung ekstensi `pg_trgm`, GIN index, partial unique index) | `teammatch-internal` | `${DB_BIND_ADDRESS:-127.0.0.1}:${DB_HOST_PORT:-15434}:5432` *(privat)* |
| `redis` | `redis:7-alpine` | Backend `cache`, `session`, dan `queue` (AOF + password + batas 128 MB) | `teammatch-internal` | Tidak diekspos |

### Persistent Volumes
- `app_storage` → `/var/www/html/storage/app` (menyimpan foto profil privat di `storage/app/private` agar tidak hilang saat redeploy).
- `postgres_data` → `/var/lib/postgresql/data` (data PostgreSQL persisten).
- `redis_data` → `/data` (persistence AOF Redis).

---

## 2. Pemeriksaan Port VPS Sebelum Deploy

Sebelum men-deploy, verifikasi port aktif di VPS melalui SSH:

```bash
docker ps --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
ss -tulpn | grep -E "8085|8086|8080|5432|6379"
```

Berdasarkan audit VPS terakhir:
- Port **`80`, `443`** dipakai `dokploy-traefik`, **`3000`** oleh `dokploy`.
- Port **`3307`, `8000`, `8080`, `8081`** dipakai proyek `sijadwal`.
- Port **`8085`** dipakai container lama `teammatch-teammatch-pnzk1b-web-1` (`teammatch-web:latest`).
- Port **`15432`, `15433`** dipakai tunnel PostgreSQL `pastara`.

Oleh karena itu:
1. Default `APP_HOST_PORT` diatur ke **`8086`** dan **hanya mengikat `127.0.0.1`** (`127.0.0.1:8086->80/tcp`) sehingga:
   - Tidak bentrok dengan port mana pun di VPS.
   - Tidak dapat diakses langsung dari internet lewat `http://<IP-VPS>:8086` (wajib melewati Cloudflare Tunnel / Traefik).
2. Jika container lama `teammatch-teammatch-pnzk1b-web-1` di port `8085` sudah tidak dibutuhkan, Anda dapat menghentikan/menghapus proyek lamanya di dashboard Dokploy setelah deployment baru terverifikasi.

---

## 3. Generate Secret Production

Jalankan perintah berikut di mesin lokal atau VPS untuk menghasilkan secret yang kuat dan unik:

```bash
# APP_KEY
echo "base64:$(openssl rand -base64 32)"

# DB_PASSWORD
openssl rand -hex 24

# REDIS_PASSWORD
openssl rand -hex 24

# REVERB_APP_ID (angka 7 digit)
shuf -i 1000000-9999999 -n 1

# REVERB_APP_KEY
openssl rand -hex 16

# REVERB_APP_SECRET
openssl rand -hex 32
```

---

## 4. Setup Compose Service di Dokploy

1. Buka dashboard **Dokploy** (`http://<vps>:3000` atau domain Dokploy Anda).
2. Pilih atau buat **Project** (misalnya `TeamMatch`), lalu klik **Create Service → Compose**.
3. Konfigurasi sumber kode:
   - **Provider:** GitHub
   - **Repository:** `afifnoer/TeamMatch`
   - **Branch:** `develop` (atau `main` setelah Anda merge)
   - **Compose Type:** `Docker Compose`
   - **Compose Path:** `./docker-compose.yml`
4. Buka tab **Environment**, salin seluruh isi file `.env.production.example`, lalu lengkapi semua nilai `<CHANGE_ME_...>` serta domain Anda:
   - `APP_URL=https://teammatch.domainanda.com`
   - `REVERB_PUBLIC_HOST=teammatch.domainanda.com`
   - `REVERB_PUBLIC_PORT=443`
   - `REVERB_PUBLIC_SCHEME=https`
   - `REVERB_ALLOWED_ORIGINS=https://teammatch.domainanda.com`
   - `APP_HOST_PORT=8086`
   - `RUN_MIGRATIONS=true`
   - `RUN_MASTER_SEEDER=true` *(boleh diubah ke `false` setelah deploy pertama selesai)*
5. Pastikan network `dokploy-network` sudah ada di VPS (standar bawaan Dokploy; cek dengan `docker network ls | grep dokploy-network`).
6. Klik **Deploy** dan pantau tab **Logs** hingga seluruh 6 container (`app`, `worker`, `scheduler`, `reverb`, `postgres`, `redis`) berstatus **Healthy**.

---

## 5. Konfigurasi Domain & Cloudflare Tunnel

Anda dapat memilih salah satu dari dua jalur routing berikut (Opsi A paling ringkas untuk Cloudflare Tunnel):

### Opsi A — Cloudflare Tunnel langsung ke Loopback `127.0.0.1:8086` (Direkomendasikan)
1. Buka **Cloudflare Zero Trust Dashboard → Networks → Tunnels → pilih Tunnel VPS Anda → Public Hostname → Add a public hostname**.
2. Isi konfigurasi:
   - **Subdomain / Domain:** misal `teammatch` + `domainanda.com`
   - **Service Type:** `HTTP`
   - **URL:** `127.0.0.1:8086` *(atau `localhost:8086` jika `cloudflared` berjalan di host VPS; jika `cloudflared` berjalan di dalam Docker, gunakan Opsi B)*
3. Di menu **Cloudflare Dashboard → Network**, pastikan **WebSockets** dalam status **ON** (default sudah aktif).
4. Di menu **SSL/TLS → Overview**, gunakan mode **Full** atau **Full (strict)**.

### Opsi B — Via Dokploy Traefik (`dokploy-network`)
Cocok jika `cloudflared` berjalan sebagai container Docker atau Anda ingin memanfaatkan routing Traefik Dokploy:
1. Di Dokploy Compose service TeamMatch, buka tab **Domains → Add Domain**:
   - **Service Name:** `app`
   - **Host:** `teammatch.domainanda.com`
   - **Container Port:** `80`
   - **HTTPS:** aktifkan sesuai kebutuhan SSL Traefik / Cloudflare.
2. Di Cloudflare Tunnel, arahkan Public Hostname ke `dokploy-traefik` (`http://localhost:80` dengan *HTTP Host Header* = `teammatch.domainanda.com`).

> **Catatan WebSocket (Reverb):** Karena Nginx di container `app` mem-proxy `/app` ke `http://reverb:8080`, koneksi real-time `wss://teammatch.domainanda.com/app/<key>` berjalan otomatis melalui domain yang sama pada port `443` tanpa perlu tunnel/subdomain tambahan.

---

## 6. Langkah Pasca-Deploy Pertama & Verifikasi

### 6.1 Cek Healthcheck & Log Container
1. Buka `https://teammatch.domainanda.com/up` di browser — pastikan merespons **HTTP 200 OK**.
2. Di Dokploy, cek log untuk memastikan:
   - `app`: migrasi & `php artisan optimize` sukses tanpa error.
   - `worker`: menjalankan `queue:work redis` tanpa error koneksi.
   - `scheduler`: menjalankan `schedule:work`.
   - `reverb`: listening di `0.0.0.0:8080`.

### 6.2 Membuat Akun Admin Pertama
Buka terminal container `app` di Dokploy (atau via SSH `docker exec -it <nama-container-app> bash`), lalu buat akun Admin awal:

```bash
su-exec www-data php artisan tinker --execute="
\App\Models\User::firstOrCreate(
    ['email' => 'admin@domainanda.com'],
    [
        'name' => 'Administrator TeamMatch',
        'password' => \Illuminate\Support\Facades\Hash::make('GantiPasswordKuatIni!'),
        'role' => \App\Enums\UserRole::ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]
);
"
```

### 6.3 Checklist Verifikasi Fungsional
- [ ] Login & register berhasil tanpa error CSRF/cookie (`SESSION_SECURE_COOKIE=true` aktif pada HTTPS).
- [ ] Upload foto profil mahasiswa tersimpan, tampil via `/avatars/{user}`, dan **tetap ada** setelah klik **Redeploy** di Dokploy.
- [ ] Buka halaman chat tim di 2 tab/akun berbeda → di DevTools tab **Network → WS**, koneksi `wss://teammatch.domainanda.com/app/...` berstatus **101 Switching Protocols** dan pesan muncul real-time tanpa reload.
- [ ] Notifikasi real-time muncul di topbar saat ada aksi rekrutmen/undangan.
- [ ] Setelah verifikasi awal selesai, set `RUN_MASTER_SEEDER=false` di Dokploy Environment agar startup container berikutnya lebih cepat.

---

## 7. Akses Database via DBeaver, Backup & Maintenance

### Akses PostgreSQL dari DBeaver (Tailscale / SSH Tunnel)
Service `postgres` mengikat port host secara privat melalui `${DB_BIND_ADDRESS:-127.0.0.1}:${DB_HOST_PORT:-15434}:5432` (tidak terbuka ke internet publik dan tidak bentrok dengan port `15432`/`15433`).

- **Mode A — Langsung lewat Tailscale (tanpa SSH Tunnel):**
  1. Cek IP Tailscale VPS dengan `tailscale ip -4` (mis. `100.x.x.x`).
  2. Di Dokploy Environment, set `DB_BIND_ADDRESS=<IP-Tailscale-VPS>` dan `DB_HOST_PORT=15434`, lalu **Redeploy**.
  3. Di DBeaver (**PostgreSQL** → Tab **Main**):
     - **Host:** `<IP-Tailscale-VPS>`
     - **Port:** `15434`
     - **Database / Username / Password:** sesuai `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` di Dokploy Environment.
- **Mode B — Via SSH Tunnel (default paling ketat):**
  1. Biarkan `DB_BIND_ADDRESS=127.0.0.1` dan `DB_HOST_PORT=15434` di Dokploy Environment.
  2. Di DBeaver, aktifkan **Tab SSH → Use SSH Tunnel** ke IP Tailscale/publik VPS, lalu pada **Tab Main** isi **Host:** `127.0.0.1`, **Port:** `15434`.

Verifikasi di VPS bahwa port hanya terikat ke IP privat (bukan `0.0.0.0`):
```bash
ss -tulpn | grep 15434
```

### Backup PostgreSQL
```bash
docker exec <nama-container-postgres> pg_dump -U teammatch -Fc teammatch > "teammatch_$(date +%Y%m%d_%H%M%S).dump"
```

### Restore PostgreSQL
```bash
cat teammatch_backup.dump | docker exec -i <nama-container-postgres> pg_restore -U teammatch -d teammatch --clean --if-exists
```

### Backup Persistent Storage (Foto Profil Privat)
```bash
docker run --rm \
  -v <nama-volume-app-storage>:/source:ro \
  -v "$(pwd)":/backup \
  alpine tar czf "/backup/teammatch_storage_$(date +%Y%m%d_%H%M%S).tar.gz" -C /source .
```

---

## 8. Troubleshooting Singkat

| Gejala | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| **419 Page Expired** saat login | `APP_URL` masih `http://` atau `SESSION_SECURE_COOKIE=true` diakses via HTTP | Pastikan `APP_URL=https://...`, `TRUSTED_PROXIES=*`, dan akses via HTTPS domain Cloudflare |
| **Chat / Notifikasi tidak real-time** | `REVERB_PUBLIC_HOST` / `REVERB_ALLOWED_ORIGINS` tidak cocok domain atau WebSockets Cloudflare mati | Samakan `REVERB_PUBLIC_HOST` dengan domain, `REVERB_ALLOWED_ORIGINS=https://<domain>`, cek log container `reverb` |
| **502 Bad Gateway di Cloudflare Tunnel** | Container `app` belum healthy atau salah port | Cek `docker ps` & log `app`; pastikan tunnel mengarah ke `127.0.0.1:8086` |
| **Error `pg_trgm` saat migrate** | User DB tidak memiliki izin membuat extension | Gunakan service `postgres:16-alpine` bawaan `docker-compose.yml` di mana user DB adalah pemilik database |
| **Job tidak diproses / Lomba tidak auto-close** | Container `worker` atau `scheduler` berhenti | Cek status & log `worker` dan `scheduler`, pastikan `REDIS_PASSWORD` sama di semua container |
