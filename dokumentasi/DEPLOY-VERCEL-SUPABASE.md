# Deploy ke Vercel + Supabase (tanpa kartu kredit)

Panduan memasang **Lapor Pak** di Vercel (runtime PHP komunitas `vercel-php`)
dengan basis data dan penyimpanan foto di Supabase. Keduanya gratis dan
**tidak memerlukan kartu kredit**.

> Catatan: paket gratis Vercel Hobby hanya untuk **personal / non-komersial**.
> Jangan menjalankan situs komersial di Hobby.

## Mengapa perlu Supabase

Vercel bersifat *serverless*: sistem berkasnya tidak permanen. Setiap
redeploy/restart menghapus berkas lokal. Karena itu:

- **Basis data** dipindah ke PostgreSQL Supabase (bukan SQLite).
- **Foto** disimpan di Supabase Storage (kompatibel S3), bukan disk lokal.
- **Sesi, cache, dan tampilan terkompilasi** memakai database atau `/tmp`.

## Berkas deploy di repositori

| Berkas | Fungsi |
| --- | --- |
| `api/index.php` | Titik masuk serverless; meneruskan ke `public/index.php`. |
| `vercel.json` | Runtime, rute, dan variabel non-rahasia. `outputDirectory: "public"` membuat hanya isi `public/` yang disajikan statis, sehingga kode sumber di `app/`, `config/`, dll. tidak dapat diunduh. |
| `.vercelignore` | Hanya berkas yang diperlukan runtime yang diunggah. |

## Langkah 1 — Siapkan Supabase

1. Buat proyek baru di <https://supabase.com> (gratis, tanpa kartu).
2. **Database.** Catat dari *Project Settings → Database*:
   - Host pooler: `aws-0-<region>.pooler.supabase.com`
   - Port pooler: `6543`
   - User: `postgres.<project-ref>`
   - Password basis data, dan nama database (`postgres`)
3. **Storage.** Buat bucket bernama `laporan` (set **private**).
   Lalu di *Storage → Configuration → S3*, aktifkan protokol S3 dan buat
   access key + secret. Catat:
   - Access key ID dan Secret access key
   - Region proyek
   - Endpoint: `https://<project-ref>.supabase.co/storage/v1/s3`

## Langkah 2 — Impor proyek ke Vercel

1. Masuk ke <https://vercel.com> (gratis, tanpa kartu).
2. **Add New → Project**, lalu impor repositori GitHub `lapor-pak`.
3. Vercel mengenali `vercel.json`. Biarkan pengaturan default.
4. Jangan deploy dulu sebelum mengisi variabel lingkungan (langkah 3).

## Langkah 3 — Isi Environment Variables

Di *Project Settings → Environment Variables*, isi nilai untuk
**Production** (dan Preview bila perlu):

```env
APP_KEY=base64:...            # buat dengan: php artisan key:generate --show
APP_URL=https://<proyek>.vercel.app
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=pgsql
DB_HOST=aws-0-<region>.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=<password-database>
DB_SSLMODE=require

SESSION_SECURE_COOKIE=true

AWS_ACCESS_KEY_ID=<access-key-supabase>
AWS_SECRET_ACCESS_KEY=<secret-key-supabase>
AWS_DEFAULT_REGION=<region-proyek>
AWS_BUCKET=laporan
AWS_ENDPOINT=https://<project-ref>.supabase.co/storage/v1/s3
AWS_USE_PATH_STYLE_ENDPOINT=true

RT_NAMA="RT 04 / RW 07"
RT_KELURAHAN="Kelurahan Sukamaju"
RT_WHATSAPP=6281234567890
RT_JAM_TINJAU=24

ADMIN_EMAIL=admin@laporpak.id
ADMIN_PASSWORD=<sandi-kuat-min-12-karakter>

LAPOR_DEMO_AKTIF=false
```

Variabel berikut sudah diatur di `vercel.json` dan tidak perlu diisi ulang:
`APP_ENV`, `APP_DEBUG`, `LOG_CHANNEL`, `SESSION_DRIVER`, `CACHE_STORE`,
`QUEUE_CONNECTION`, `FILESYSTEM_DISK`, `LAPOR_FOTO_DISK`, dan path cache `/tmp`.

## Langkah 4 — Migrasi basis data

Vercel tidak menyediakan shell. Jalankan migrasi dari komputer Anda dengan
mengarah ke database Supabase, lewat berkas `.env` sementara:

```bash
# buat .env produksi lokal (jangan di-commit)
cp .env.production.example .env.production
# isi DB_* dan ADMIN_* di .env.production

php artisan migrate --force --env=production
php artisan db:seed --class=AdminSeeder --env=production
```

`DemoSeeder` **tidak** dijalankan di produksi (hanya aktif saat `APP_ENV=local`).

## Langkah 5 — Deploy

Kembali ke Vercel dan tekan **Deploy**, atau lewat CLI:

```bash
npm install -g vercel
vercel login
vercel --prod
```

Setelah berhasil, aplikasi dapat diakses pada `APP_URL` yang diatur.

## Setiap kali mengubah skema database

Jalankan lagi `php artisan migrate --force --env=production` dari lokal
(mengarah ke Supabase), lalu redeploy bila perlu.

## Hal yang perlu diperhatikan

- **Batas ukuran unggahan.** Fungsi serverless Vercel membatasi badan
  permintaan ±4,5 MB. Batas foto aplikasi (2 MB) masih aman.
- **Kredensial.** Semua nilai sensitif hanya ada di Environment Variables
  Vercel, bukan di `vercel.json` (berkas ini ikut ter-commit).
- **Cold start.** Fungsi serverless bisa lambat pada permintaan pertama.
- **Runtime versi.** `vercel-php@0.9.0` memakai PHP 8.5. Bila ada kendala,
  turunkan ke `vercel-php@0.8.0` (PHP 8.4) di `vercel.json`.
- **Paket advisori.** Jalankan `composer audit --no-dev` dan
  `composer update` sebelum rilis untuk mengambil patch keamanan terbaru.

## Alternatif

Jika ingin lebih sederhana tanpa kendala *serverless*, pertimbangkan
**Render** (Web Service gratis, Docker) dengan database Supabase yang sama,
atau **Alwaysdata** (PHP + disk persisten, SQLite + foto lokal tetap jalan).
