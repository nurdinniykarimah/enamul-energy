# Perbaikan migration nama placeholder

Patch ini memperbaiki migration `2026_12_08_200000_replace_placeholder_names.php` yang sebelumnya gagal karena daftar nama statis supervisor/leader sudah habis atau semua kandidatnya telah digunakan.

## Perubahan

- Mengganti daftar nama pendek dengan generator deterministik dari kombinasi nama depan dan nama keluarga Indonesia (4.500+ kombinasi).
- Memastikan nama baru belum dipakai di tabel `employees` maupun `users`.
- Jika akun placeholder sudah terhubung ke karyawan dengan nama asli, nama akun mengikuti nama master karyawan; sistem tidak membuat nama baru yang berbeda.
- Jika nama karyawan dan akun sama-sama placeholder, keduanya diperbarui menjadi nama simulasi yang sama.
- Nama pendaftar demo juga memakai nama pilihan yang diperiksa keunikannya; jika sudah dipakai, generator mengambil kombinasi lain.
- Tidak mengubah email, password, role, status persetujuan, kode karyawan, relasi, jadwal, absensi, maupun penggajian.
- Nama tempat generik tetap mengikuti pemetaan lokasi yang sudah ada di migration sebelumnya.

## Cara memasang

1. Backup database terlebih dahulu.
2. Ekstrak ZIP ke root proyek agar file di `database/migrations/` menimpa file dengan nama yang sama.
3. Karena migration sebelumnya gagal, Laravel biasanya belum mencatat migration tersebut sebagai berhasil. Jalankan kembali:

```powershell
php artisan optimize:clear
php artisan migrate --force
```

Tidak perlu menjalankan seeder ulang dan jangan menjalankan `migrate:fresh`.

Jika migration masih gagal, kirimkan error lengkap berikutnya. Jangan menghapus baris migration secara manual sebelum penyebabnya diketahui.
