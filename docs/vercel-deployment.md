# Deploy Fintrack ke Vercel

Fintrack memakai Laravel 13. Jalur yang disiapkan di repositori ini adalah container FrankenPHP di Vercel Container Runtime. Container Runtime masih beta. Deploy preview dan production hanya setelah konfigurasi environment dan database eksternal siap.

## File deployment

- `Dockerfile` memasang dependensi PHP production, ekstensi MySQL, membangun aset Vite, dan mengompilasi Blade sebelum container berjalan.
- `Caddyfile` melayani hanya folder `public/`, mengarahkan request dinamis ke Laravel, dan mendengarkan port Vercel.
- `vercel.json` memilih Container Runtime dan meneruskan request ke aplikasi Laravel.
- `.dockerignore` mencegah file `.env`, database SQLite lokal, dependensi lokal, dan data storage masuk ke image.

## Persiapan akun Vercel dan database

1. Pasang Docker Desktop dan Vercel CLI; pastikan Docker daemon aktif.
2. Buat layanan MySQL production yang dapat diakses dari Vercel. Database MySQL Laragon di `127.0.0.1` tidak dapat digunakan oleh deployment cloud.
3. Buat database baru, backup database lokal, lalu impor data hanya setelah backup dapat dipulihkan. Jangan jalankan migration terhadap database produksi yang berisi data tanpa backup.
4. Hubungkan repository ke project Vercel. Atur variabel berikut untuk Preview dan Production secara terpisah:

   ```text
   APP_NAME=Fintrack
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda
   APP_KEY=<buat sekali, lalu simpan sebagai secret Vercel>
   DB_CONNECTION=mysql
   DB_HOST=<host database>
   DB_PORT=3306
   DB_DATABASE=<nama database>
   DB_USERNAME=<pengguna database>
   DB_PASSWORD=<password database>
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=sync
   LOG_CHANNEL=stderr
   MAIL_MAILER=smtp
   MAIL_HOST=<host SMTP>
   MAIL_PORT=<port SMTP>
   MAIL_USERNAME=<pengguna SMTP>
   MAIL_PASSWORD=<password aplikasi SMTP>
   MAIL_FROM_ADDRESS=<alamat pengirim terverifikasi>
   MAIL_FROM_NAME=Fintrack
   ```

   Tambahkan `MAIL_SCHEME` mengikuti persyaratan penyedia SMTP. Jika penyedia database memerlukan sertifikat atau konfigurasi TLS, ikuti dokumentasi mereka. Jangan masukkan nilai rahasia ke Git atau ke file Docker.

5. Pertahankan `APP_KEY` yang sama untuk deployment Production. Gunakan key berbeda untuk Preview jika database Preview terpisah.

## Build dan pemeriksaan lokal

Setelah Docker Desktop dan Vercel CLI tersedia, uji dari PowerShell pada direktori proyek:

```powershell
docker build -t fintrack-vercel .
vercel login
vercel link
vercel env pull .env.local
vercel dev -L --listen 8080
```

File `.env.local` dapat berisi kredensial. Jangan commit, bagikan, atau salin nilainya ke log. Pastikan pengaturan untuk pengembangan lokal terhubung ke database non-production sebelum menjalankan aplikasi.

Periksa `/up`, halaman masuk/daftar, reset kata sandi dan penerimaan SMTP, serta alur transaksi pada URL lokal dan Preview. Jangan menguji transaksi dengan akun production.

## Migration dan deploy

Jalankan migration sebagai langkah terpisah setelah backup, bukan saat container start. Perintah migration harus berjalan di CI/CD atau lingkungan rilis yang sudah menerima variabel production yang sama dengan Vercel dan dapat menjangkau database. Jangan mengandalkan `vercel env pull .env.production.local` lalu menjalankan Artisan begitu saja: Laravel secara default membaca `.env`, bukan file `.env.production.local`.

```powershell
php artisan migrate:status
php artisan migrate --force
```

Sebelum perintah tersebut, atur environment production di runner rilis secara aman (misalnya GitHub Actions secrets atau layanan CI yang Anda gunakan). Pastikan target database benar, tinjau status migration, dan siapkan backup yang dapat dipulihkan. Jangan simpan file environment berisi kredensial di Git.

Buat Preview terlebih dahulu:

```powershell
vercel deploy
```

Setelah semua pemeriksaan Preview lulus dan backup production sudah siap, deploy production:

```powershell
vercel deploy --prod
```

## Batas operasional

- Container dapat berhenti dan berjalan ulang. Jangan simpan data permanen di filesystem container.
- Log dikirim ke `stderr`, lalu diperiksa melalui Vercel Runtime Logs.
- Saat ini belum ditemukan pemakaian upload berkas. Jika fitur tersebut ditambahkan, gunakan object storage seperti Vercel Blob atau S3, bukan disk lokal.
- `QUEUE_CONNECTION=sync` cocok selama aplikasi tidak memerlukan job asinkron. Jika menambahkan queue worker, siapkan layanan worker terpisah.
- Jalankan `php artisan migrate --force` hanya sekali per release/lingkungan; jangan menjalankannya dalam entrypoint container.
- Jangan membuat config cache ketika image dibangun. Vercel menyuntikkan `APP_KEY` dan kredensial database saat runtime.
- Container Runtime masih beta dan menggunakan model biaya Active CPU. Pantau cold start, batas Function, dan biaya setelah deployment.
