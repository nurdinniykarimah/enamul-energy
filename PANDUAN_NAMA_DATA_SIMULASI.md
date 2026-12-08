# Pembaruan nama placeholder pada data Enamul Energy

Patch ini mengganti nama teknis yang sebelumnya dibuat untuk melengkapi data demonstrasi, tanpa mengganti nama karyawan yang sudah memiliki nama.

## Nama tambahan Supervisor

- Fauzi Harahap
- Rizal Firmansyah
- Dedi Syahputra
- Irwan Nasution

## Nama tambahan Leader

- Fikri Ramadhan
- Naufal Akbar
- Rangga Pratama
- Aditya Saputra
- Ilham Maulana
- Fauzan Alfarizi
- Reza Fahlevi
- Yoga Pratama
- Rafi Hidayat
- Ardiansyah Putra

Pada data saat ini, daftar dipakai sesuai jumlah Leader/Supervisor yang masih kurang. Nama karyawan yang telah ada seperti Agus Setiawan, Dewi Anggraini, Rudi Hartono, Siti Nurhaliza Putri, Hendra Gunawan, dan Maya Lestari tetap dipertahankan.

## Pendaftar akun simulasi

- Farhan Akbar
- Nabila Azzahra

## Nama lokasi tambahan

- Gedung Pelayanan Tebing Tinggi
- Pusat Distribusi Lubuk Pakam
- Kantor Operasional Pematangsiantar
- Gudang Logistik Binjai
- Pos Layanan Stabat
- Gedung Pendukung Kabanjahe

**Penting:** Nama baru di atas adalah nama simulasi yang dibuat agar tampilan demonstrasi tidak berisi placeholder teknis. Nama-nama ini bukan verifikasi identitas karyawan atau pendaftar sebenarnya. Sebelum sistem dipakai untuk operasional resmi, admin harus mengonfirmasi identitas orang dan nama fasilitas kepada perusahaan.

## Pemasangan

1. Backup database.
2. Ekstrak ZIP ke root proyek Laravel.
3. Jalankan:

```powershell
php artisan optimize:clear
php artisan migrate --force
```

Migration baru akan memperbarui nama pada tabel `employees`, `users`, dan `work_locations`, tanpa mengubah password, status persetujuan, relasi penempatan, jadwal, absensi, maupun data penggajian. Jika file kredensial privat tersedia, kolom nama pada `storage/app/private/akun-tambahan-lokasi.csv` ikut diperbarui.
