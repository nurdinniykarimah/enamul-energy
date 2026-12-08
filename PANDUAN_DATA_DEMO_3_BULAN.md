# Panduan Dataset Demo Operasional Enamul Energy

## Tujuan dan batas penggunaan

Dataset ini menampilkan contoh alur aplikasi seolah operasional berjalan selama tiga bulan, dari **8 September 2026 sampai 8 Desember 2026**. Seeder hanya boleh dijalankan pada `APP_ENV=local` atau `APP_ENV=testing`; jangan jalankan pada database produksi.

**Semua data yang dibuat/diubah oleh seeder adalah data simulasi.** Nama klien, nama lokasi, nama karyawan, PIC, dan nomor kontak yang sudah ada dipertahankan. Alamat karyawan, klien, dan lokasi diubah menjadi wilayah Sumatera Utara untuk kebutuhan demo. Sepuluh koordinat lokasi adalah titik perkiraan kawasan, bukan titik gedung/gerbang yang telah diverifikasi. Atur pin melalui peta lokasi sebelum geofence dan absensi digunakan secara nyata.

Nominal gaji dan tarif transport adalah nilai contoh dan diberi catatan `NILAI SIMULASI DEMO`. Jangan gunakan hasil payroll ini untuk transfer atau pembayaran nyata.

## Cakupan data yang disiapkan

- **Master data:** seluruh alamat klien/karyawan/lokasi diarahkan ke Sumatera Utara; 10 lokasi LK-001 s.d. LK-010 tersebar di Medan, Belawan, Tebing Tinggi, Deli Serdang, Pematangsiantar, Binjai, Langkat, dan Karo.
- **Tim lapangan:** satu Leader untuk setiap lokasi dan empat Supervisor dengan pembagian 3 + 3 + 3 + 1 lokasi.
- **Penempatan dan jadwal:** penempatan aktif selama periode demo, riwayat penempatan sebelumnya, jadwal shift Pagi/Reguler/Siang, dan jadwal beberapa hari mendatang.
- **Absensi:** hadir, terlambat, absen, izin/sakit, check-in tanpa check-out, verifikasi tertunda, pengecualian GPS, dan data GPS simulasi.
- **Persetujuan:** pendaftaran akun, izin, koreksi absensi, lembur, penggantian karyawan, dan transport back-up memiliki contoh status disetujui, ditolak, menunggu Leader, menunggu Supervisor, atau menunggu verifikasi sesuai alur modul.
- **Penggajian:** September 2026 berstatus `paid` dengan referensi demo; Oktober `approved` tetapi belum dibayar; November `review` menunggu keputusan Direktur; Desember `draft` dan belum dihitung. Delapan lokasi memiliki tarif transport demo dan dua lokasi belum memiliki tarif. Jajaran kantor yang tidak memiliki jadwal lapangan tetap tampil sebagai profil gaji yang perlu dilengkapi.
- **Pendukung:** template shift, pengaturan radius/absensi, notifikasi, dan riwayat aktivitas simulasi.

## Bagian yang sengaja tidak dipalsukan

Tabel `work_photos` tidak diisi dengan foto buatan. Foto bukti pengerjaan harus diunggah dari kamera/perangkat oleh pengguna yang sedang menguji alur kerja. Dataset menyediakan jadwal dan absensi hari berjalan agar fitur tersebut dapat diuji dengan foto yang benar-benar diambil.

## Cara memasang patch

1. Buat backup database lokal terlebih dahulu. Dataset ini mengubah alamat, assignment, jadwal, sebagian status operasional, tarif, profil gaji, dan periode payroll pada database yang dipakai.
2. Ekstrak ZIP patch ke direktori utama proyek Laravel.
3. Jalankan:

```powershell
Set-Location "$env:USERPROFILE\Herd\enamul-energy"
Expand-Archive "$env:USERPROFILE\Downloads\patch-data-demo-3-bulan-sumatera-utara.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate --force
php artisan demo:siapkan-3-bulan
php artisan test
```

Tambahkan `--yes` jika ingin melewati konfirmasi interaktif:

```powershell
php artisan demo:siapkan-3-bulan --yes
```

Perintah akan berhenti jika environment bukan `local`/`testing`, tabel belum tersedia, atau jumlah lokasi/tim belum sesuai. Seluruh perubahan seeder dijalankan dalam satu transaksi.

## Kredensial akun baru

Jika migration sebelumnya membuat akun Leader/Supervisor tambahan, kredensial sementaranya disimpan di `storage/app/private/akun-tambahan-lokasi.csv` atau `storage/app/private/akun-awal-karyawan.csv` (tergantung migration pembuat akun). File tersebut privat dan tidak boleh dipindah ke `public/` atau dibagikan terbuka.

## Menjalankan ulang / keluar dari mode demo

Seeder memakai penanda `demo_operasional_3_bulan_v1` agar tidak menggandakan aktivitas, notifikasi, atau audit log. Jangan hapus penanda untuk mengulang seeder pada database yang sama. Untuk kembali ke kondisi awal, pulihkan backup sebelum seeding.

Banner `MODE DEMO` sengaja ditampilkan selama `settings.demo_dataset_active = 1`. Setelah seluruh alamat, titik GPS, nominal gaji, tarif, histori, dan status simulasi diganti serta diverifikasi menjadi data resmi, banner dapat dinonaktifkan dengan SQL berikut:

```sql
UPDATE settings SET value = '0' WHERE `key` = 'demo_dataset_active';
```

## Validasi setelah pemasangan

- Buka menu Klien & Lokasi Penempatan dan periksa 10 lokasi serta titik peta.
- Buka Penempatan, Jadwal Kerja, Pemantauan Absensi, Izin & Ketidakhadiran, Koreksi Absensi, Pengganti Karyawan, Lembur, dan Transport Back-up.
- Buka Profil Gaji dan Komponen & Aturan Gaji: sebagian nilai adalah demo dan dua lokasi sengaja belum memiliki tarif transport.
- Buka Penggajian: pastikan status September `paid`, Oktober `approved`, November `review`, Desember `draft`.
- Uji unggah Bukti Pengerjaan dengan foto asli dari akun karyawan.
- Jalankan `php artisan test` pada PHP Herd lokal.


### Penamaan data simulasi

Akun Leader/Supervisor tambahan dan pendaftar demo menggunakan nama orang yang wajar agar tidak muncul label teknis seperti “Leader Lapangan 05” atau “Calon Karyawan Demo 01”. Nama tersebut adalah identitas simulasi untuk demonstrasi aplikasi, bukan konfirmasi identitas karyawan sebenarnya. Nama master karyawan yang sudah tersedia tidak diubah.
