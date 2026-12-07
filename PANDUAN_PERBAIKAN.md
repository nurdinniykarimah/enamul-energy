# Panduan Menerapkan Perbaikan Enamul Energy

ZIP `perbaikan.zip` berisi file patch untuk ditimpa ke folder proyek Laravel, bukan salinan penuh proyek. File `.env`, database, `vendor`, `node_modules`, dan riwayat Git tidak disertakan.

## Perintah PowerShell

Sebelum menerapkan migration, buat cadangan database MariaDB terlebih dahulu dan pastikan `.env` menunjuk ke database proyek Enamul Energy yang benar. Migration ini memperbarui email akun dan membuat akun baru berdasarkan tabel karyawan.

Jalankan di PowerShell:

```powershell
Set-Location "$env:USERPROFILE\Herd\enamul-energy"
Expand-Archive "$env:USERPROFILE\Downloads\perbaikan.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate --force
php artisan test
```

Perintah `php artisan migrate --force` perlu ditambahkan karena pembaruan akun dan sinkronisasi data karyawan dijalankan oleh migration baru. Jalankan pada database proyek yang benar setelah memastikan layanan MariaDB aktif.

## Perubahan akun

Migration akan membaca tabel `employees` pada database yang sedang digunakan, bukan menebak dari daftar akun contoh. Semua akun yang ada akan diarahkan ke domain `@enamulenergyutama.com`. Setiap karyawan yang belum mempunyai akun akan dibuatkan akun dan ditautkan dengan data karyawannya. Nama asli pada master data karyawan tidak diubah; penyesuaian nama yang kamu minta hanya diterapkan pada nama akun login. Untuk data pada arsip proyek yang kamu kirim, terdapat 33 karyawan; 27 di antaranya belum mempunyai akun tertaut.

Pemetaan nama dan peran:

| Jabatan | Nama akun |
|---|---|
| Komisaris | Fadhillah |
| Direktur | M. Syaiful Saleh |
| Administrasi | Sintia |
| Keuangan | Syahfurah Syaiful |
| Supervisor Lapangan | Mengikuti nama karyawan pada data karyawan |
| Leader Lapangan | Mengikuti nama karyawan pada data karyawan |
| Jabatan karyawan lainnya | Mengikuti nama karyawan pada data karyawan |

Akun Komisaris dibuat terpisah apabila belum ada akun dengan peran Komisaris. Semua akun karyawan yang dibuat mengambil nama dari data karyawan kecuali empat nama jabatan yang ditentukan di atas.

Peran supervisor dan leader diberikan kepada seluruh karyawan dengan jabatan terkait. Akun baru dibuat aktif hanya apabila status karyawannya aktif. Akun baru wajib mengganti password pada login pertama.

**Kredensial akun baru:** setelah migration berhasil, periksa file privat:

`storage/app/private/akun-awal-karyawan.csv`

File tersebut berisi email dan password sementara yang dibuat acak. Bagikan kredensial hanya kepada pemilik akun, lalu hapus file CSV setelah distribusi. File tidak disimpan di folder `public` dan tidak masuk ke ZIP patch.

Password lama yang tersimpan sebagai teks biasa akan di-hash ke bcrypt dan diwajibkan untuk diganti setelah login. Password yang sudah memakai bcrypt tetap dipertahankan.

## Perbaikan teknis

- **Penggajian:** agregasi jumlah karyawan dan total gaji dipindahkan ke subquery sehingga halaman tidak melanggar `ONLY_FULL_GROUP_BY` pada MariaDB/MySQL.
- **Riwayat aktivitas:** nama tabel dan aksi ditampilkan dengan label yang mudah dipahami. Perubahan data ditampilkan sebagai nilai sebelum → sesudah, dengan pencarian berdasarkan pengguna, aksi, data, atau alasan.
- **Logo:** file logo yang diberikan dipasang pada login, pendaftaran, sidebar, footer, dan favicon.
- **Potongan gaji:** validasi catatan potongan manual diperjelas; catatan diwajibkan ketika nominal potongan lebih dari nol.

## Pemeriksaan

Jalankan `php artisan test` di komputer proyek setelah migration. Jalankan `npm run build` bila ingin membangun ulang aset Vite setelah perubahan tampilan. Jangan menghapus file `.env` atau database proyek saat mengekstrak patch.
