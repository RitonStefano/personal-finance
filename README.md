# Fintrack | Personal Finance & Expense Tracker

Aplikasi Personal Finance & Expense Tracker dengan Laravel 13, Blade, MySQL, dan frontend responsif berbahasa Indonesia.

## Fitur

- Registrasi, login, dan logout.
- Ledger transaksi: inflow, biaya operasional, dan personal expense.
- Actual Cash Balance, Spending Wallet, Protected Funds, rollover, serta defisit.
- Persentase spending per pengguna, nilai awal 20%, yang berlaku untuk inflow baru.
- Penyesuaian manual Actual Cash Balance yang tidak mengubah ledger transaksi atau saldo virtual.
- CRUD transaksi dan kategori, riwayat dengan pencarian/filter, analytics, dan ekspor CSV.
- Rekonsiliasi ulang seluruh riwayat setelah transaksi dibuat, diedit, atau dihapus.

## Menjalankan secara lokal

Atur koneksi database pada `.env`, lalu jalankan:

```sh
composer install
npm install
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Buka URL lokal Laravel dan buat akun melalui halaman pendaftaran. Setiap akun memperoleh kategori awal untuk ketiga jenis transaksi.

## Rilis dan pemeliharaan

Lihat [checklist hosting, mobile, dan pemeliharaan](docs/hosting-mobile-maintenance-checklist.md) untuk persiapan server, uji penerimaan, dan panduan perubahan berikutnya. Untuk target Vercel, ikuti juga [panduan deployment Vercel](docs/vercel-deployment.md).

## Kebijakan rekonsiliasi operasional

Rancangan meminta biaya operasional dicocokkan dengan inflow secara kronologis, tetapi menyerahkan mekanisme pencocokannya pada desain teknis. Implementasi ini mengelompokkan inflow dan biaya operasional per bulan kalender. Biaya dan defisit operasional sebelumnya dikurangkan dari inflow periode tersebut sebelum alokasi spending dihitung; kekurangan dibawa ke periode berikutnya. Persentase yang tersimpan pada inflow historis tidak berubah ketika pengaturan diperbarui. Seluruh saldo virtual dihitung langsung dari ledger setiap kali dibaca.
