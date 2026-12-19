# Checklist Hosting, Mobile, dan Pemeliharaan Fintrack

Gunakan daftar ini sebelum rilis dan setiap kali melakukan perubahan besar. Centang hanya setelah langkah tersebut benar-benar dilakukan pada server atau perangkat yang dituju.

## Kondisi proyek yang sudah diketahui

- [x] Aplikasi memakai Laravel 13 dan mensyaratkan PHP `^8.3`; konfigurasi lokal menunjuk ke MySQL.
- [x] Konfigurasi Composer valid (`composer validate --no-check-publish`).
- [x] Build frontend berhasil dengan `npm run build`; kompilasi Blade berhasil dengan `php artisan view:cache`.
- [x] PHP CLI lokal menyediakan ekstensi yang diperlukan, termasuk `pdo_mysql`.
- [x] Rute aplikasi terdaftar dan mencakup halaman reset kata sandi.
- [x] Tes fitur lulus: 13 tes, 125 assertion, memakai database SQLite sementara.
- [x] Halaman masuk dan reset kata sandi diperiksa pada emulasi 320, 360, 393, 430, dan 768 px; dashboard sebelumnya diperiksa pada 360 dan 393 px.
- [x] Status migrasi MySQL sudah dikonfirmasi dari output lokal: semua 5 migrasi berstatus `Ran` (batch 1–3), tidak ada migrasi tertunda.
- [ ] Uji pada perangkat fisik Android. Emulasi viewport belum membuktikan perilaku keyboard, browser, atau performa perangkat nyata.

## Catatan konfigurasi saat ini

File `.env` lokal sudah memakai `APP_ENV=production`, `APP_DEBUG=false`, dan MySQL, tetapi `APP_URL` masih `http://localhost:8000` dan `MAIL_MAILER` masih `log`. Ganti URL serta siapkan SMTP sebelum hosting; jangan menyalin kredensial lokal langsung ke server.

## Sebelum deploy

- [ ] Pastikan hosting menyediakan PHP 8.3 atau lebih baru yang cocok dengan `composer.json`, ekstensi PHP Laravel, Composer, MySQL, dan Node.js untuk proses build.
- [ ] Pastikan versi PHP CLI dan PHP web hosting sama, serta ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `tokenizer`, dan `curl` aktif.
- [ ] Arahkan document root domain ke folder `public` aplikasi; jangan jadikan root proyek sebagai document root.
- [ ] Siapkan database dan pengguna khusus aplikasi dengan hak minimum yang diperlukan.
- [ ] Cadangkan database sebelum migrasi produksi. Setelah backup diuji, jalankan `php artisan migrate --force`.
- [ ] Atur `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, koneksi MySQL, serta kredensial database. Jangan commit `.env` atau membagikan `APP_KEY` dan kredensial.
- [ ] Buat `APP_KEY` satu kali untuk instalasi baru. Pertahankan nilai yang sama saat deploy berikutnya; menggantinya dapat membatalkan sesi dan data terenkripsi.
- [ ] Siapkan SMTP yang benar untuk pengiriman email. Konfigurasi sekarang memakai mailer `log`; email reset kata sandi tidak akan masuk inbox sampai SMTP aktif.
- [ ] Pastikan `storage` dan `bootstrap/cache` dapat ditulis oleh proses web, tanpa memberi izin tulis ke seluruh proyek.
- [ ] Pasang dependensi dan build aset dari lockfile: `composer install --no-dev --prefer-dist --optimize-autoloader`, `npm ci`, lalu `npm run build`.
- [ ] Jika aplikasi menyimpan file publik, jalankan `php artisan storage:link` dan periksa akses file. Aset logo saat ini berada langsung di `public/images`.
- [ ] Aktifkan HTTPS, paksa redirect HTTP ke HTTPS, dan set `SESSION_SECURE_COOKIE=true` agar cookie sesi hanya dikirim melalui HTTPS.
- [ ] Jalankan `php artisan optimize` setelah konfigurasi produksi siap. Setelah mengubah `.env`, bersihkan cache konfigurasi dengan `php artisan optimize:clear`, kemudian optimalkan ulang.
- [x] `php artisan route:list` menampilkan 27 rute.
- [ ] Periksa halaman health `/up`, log Laravel, dan status migrasi MySQL sebelum membuka situs untuk pengguna.

## Uji penerimaan setelah deploy

- [ ] Buat akun baru, masuk, keluar, lalu masuk kembali.
- [ ] Minta reset kata sandi; pastikan email benar-benar tiba, URL mengarah ke domain HTTPS, token kedaluwarsa sesuai aturan, dan kata sandi baru dapat dipakai.
- [ ] Catat, ubah, dan hapus transaksi pada setiap jenis. Pastikan saldo kas, spending wallet, dan protected funds sesuai aturan ledger.
- [ ] Pastikan pengguna tidak dapat membaca atau mengubah transaksi dan kategori milik akun lain.
- [ ] Uji kategori, pengaturan saldo, laporan, ekspor CSV, filter bulan, dan validasi nilai yang tidak sah.
- [ ] Periksa backup database dapat dipulihkan. Jadwalkan backup berkala dan tentukan retensi.
- [ ] Pastikan halaman error tidak menampilkan stack trace, SQL, konfigurasi, atau kredensial.

## Uji responsif dan mobile

- [x] Halaman masuk dan reset diperiksa pada 320, 360, 393, 430, dan 768 px; dashboard pada 360 dan 393 px.
- [ ] Periksa lebar 1024 px, orientasi lanskap, dan halaman finansial lain pada perangkat mobile.
- [ ] Uji setidaknya pada Redmi Note 10S dan Infinix Note 50x dengan browser Android yang digunakan sehari-hari.
- [ ] Uji navigasi drawer: buka, pilih menu, tutup, lalu gunakan tombol kembali.
- [ ] Isi semua formulir dengan keyboard layar. Pastikan tombol submit terlihat, fokus tidak tertutup keyboard, dan label serta pesan validasi mudah dibaca.
- [ ] Pastikan halaman tidak bergeser horizontal. Tabel transaksi boleh digeser di dalam panel tabel saja.
- [ ] Periksa grafik, nilai rupiah panjang, tanggal, menu pilih, tombol sentuh, kontras, dan ukuran teks pada zoom 100% serta pembesaran browser.
- [ ] Uji koneksi lambat dan muat ulang halaman. Catat kegagalan, perangkat, browser, ukuran layar, serta langkah untuk mengulanginya.

## Aturan pemeliharaan fitur dan desain

- Tambahkan perubahan skema lewat migration baru; jangan mengubah database produksi secara manual. Backup sebelum migration yang mengubah atau menghapus data.
- Letakkan perhitungan ledger di `app/Services/FinanceReconciler.php`; controller mengatur HTTP, sedangkan aturan bisnis tetap teruji dan terpisah.
- Tambahkan atau perbarui tes fitur untuk setiap perubahan perilaku, khususnya registrasi, reset kata sandi, kepemilikan data, dan rekonsiliasi saldo.
- Gunakan `resources/views/partials` untuk elemen antarmuka bersama dan `resources/css/app.css` untuk token warna serta aturan komponen. Hindari menduplikasi markup logo atau menambahkan warna utama yang tidak mengikuti token.
- Saat CSS atau JavaScript berubah, jalankan `npm run build` dan periksa halaman pada ukuran desktop serta mobile sebelum deploy.
- Sebelum perubahan besar: buat backup, kerjakan satu perubahan per commit, jalankan tes, catat migration dan variabel `.env` baru, lalu lakukan deploy dengan rencana rollback.
- Siapkan CI sederhana yang menjalankan `php artisan test` dan `npm run build` pada setiap perubahan sebelum digabungkan.
- Jangan menyimpan data pengguna nyata, token reset, kata sandi, atau kredensial SMTP ke screenshot, log debug, fixture, dan dokumentasi.

## Perintah pemeriksaan rutin

```sh
php artisan test
php artisan migrate:status
php artisan route:list
npm run build
```

Pada PHP CLI yang diperiksa, ekstensi SQLite tidak aktif secara default. Tes berhasil dijalankan dengan mengaktifkan `php_pdo_sqlite.dll` dan `php_sqlite3.dll` hanya untuk proses tes, sehingga MySQL aplikasi tidak disentuh. Untuk menjalankan `php artisan test` biasa di komputer pengembangan, aktifkan ekstensi SQLite pada konfigurasi PHP CLI.

## Kecocokan khusus Vercel

**Kesimpulan: cocok dengan penyesuaian deployment.** Vercel saat ini menjalankan Laravel melalui Container Runtime beta memakai Docker dan FrankenPHP; Laravel bukan preset PHP tanpa konfigurasi. Lihat [panduan Laravel resmi Vercel](https://vercel.com/kb/guide/laravel-php-with-docker) dan [dokumentasi Container Runtime](https://vercel.com/docs/functions/runtimes/container).

- [x] Laravel 13 meminta PHP 8.3 atau lebih baru; proyek menetapkan `^8.3`, dan PHP CLI lokal 8.5.12 memenuhi syarat.
- [x] `composer check-platform-reqs --no-dev` lulus di PHP CLI lokal.
- [x] MySQL dan driver `pdo_mysql` sudah dipakai lokal; Vercel dapat menggunakan MySQL eksternal jika host database dapat dijangkau dari container.
- [x] Session dan cache lokal memakai tabel database, sehingga bukan penyimpanan file sementara.
- [x] Frontend sudah memiliki Vite build production.
- [x] Tambahkan konfigurasi Vercel: `Dockerfile` berbasis FrankenPHP, `Caddyfile` yang melayani hanya `public/` dan mengikuti `$PORT`, `vercel.json` untuk Container Runtime, serta `.dockerignore` yang mengecualikan `.env`, `node_modules`, dan data lokal.
- [x] Tambahkan [panduan deployment Vercel](vercel-deployment.md) yang menjelaskan environment, database, SMTP, migrasi terpisah, preview, dan batas filesystem container.
- [ ] Sediakan Docker Desktop dan Vercel CLI untuk build/test lokal; keduanya tidak ditemukan pada PATH sesi pemeriksaan ini.
- [ ] Siapkan MySQL eksternal untuk Vercel. `127.0.0.1` pada `.env` hanya menunjuk komputer lokal. Migrasikan database ke host baru setelah backup dan uji pemulihan.
- [ ] Tambahkan variabel rahasia di Vercel: `APP_KEY`, `APP_URL` domain HTTPS, kredensial MySQL, SMTP, `SESSION_SECURE_COOKIE=true`, dan konfigurasi environment terpisah untuk Preview/Production. `.env` tidak boleh masuk ke Docker image.
- [x] Atur default image `LOG_CHANNEL=stderr`. File `.env` lokal tetap untuk pengembangan; set juga environment Production Vercel sesuai panduan.
- [ ] Pertahankan session/cache berbasis database atau gunakan store bersama yang dikelola. Jangan mengandalkan filesystem lokal container untuk data antarpengguna atau antarreplika.
- [x] Atur default image `QUEUE_CONNECTION=sync` untuk alur aplikasi yang saat ini belum mengirim job. Jika menambahkan job asinkron, gunakan worker/queue terpisah.
- [ ] Migrasi database sebagai langkah rilis terpisah dengan `php artisan migrate --force`; jangan jalankan migration saat setiap container start.
- [x] Hindari config cache (`php artisan config:cache` atau `php artisan optimize`) ketika build image sebelum variabel runtime Vercel tersedia. View cache disiapkan saat build.

Konfigurasi tersebut belum berarti layanan cloud siap menerima pengguna. Variabel rahasia, MySQL production, SMTP, uji Docker, pengujian Preview, dan verifikasi domain tetap perlu diselesaikan sesuai [panduan deployment Vercel](vercel-deployment.md).
- [x] Kode yang diperiksa belum memakai upload berkas. Jika fitur upload ditambahkan, pindahkan penyimpanan dari `FILESYSTEM_DISK=local` ke object storage seperti Vercel Blob atau S3.
- [ ] Uji preview deployment: login/register, reset email, CRUD transaksi, koneksi database, migrasi, log error, lalu verifikasi ulang di domain production.

Container Runtime berjalan sebagai Function yang dapat scale-to-zero dan masih berstatus beta; Container image tidak menyediakan proses PHP permanen. Pertimbangkan biaya Active CPU, cold start, dan batas Function sebelum memilih Vercel untuk produksi.
