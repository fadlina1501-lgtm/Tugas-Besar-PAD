# Catatan Revisi TUBES PAD

## 1. Master data ruangan Gedung B Cacuk

Migration `2026_12_15_000001_seed_ku2_room_locations.php` menambahkan 39 lokasi standar, yaitu 13 ruangan pada setiap lantai 1, 2, dan 3.

Pola kode mengikuti denah lantai 2:

- Lantai 1: `KU2.01.01` sampai `KU2.01.13`
- Lantai 2: `KU2.02.01` sampai `KU2.02.13`
- Lantai 3: `KU2.03.01` sampai `KU2.03.13`

Lokasi memakai `building = Gedung B Cacuk` dan nomor lantai disimpan sebagai angka 1-3. Migration menggunakan `insertOrIgnore`, sehingga aman dijalankan ulang dan tidak membuat duplikasi untuk lokasi yang sudah ada.

Lokasi lama tidak dihapus atau diganti otomatis. Hal ini untuk mencegah perubahan hubungan aset yang sudah terdaftar. Admin Sarpras dapat memindahkan aset lama ke kode ruangan standar melalui menu Data Aset.

## 2. Filter Dashboard dan formulir laporan kerusakan

### Filter Dashboard

Filter lokasi Dashboard dipisah menjadi dua dropdown bertingkat:

1. Pilih lantai (Semua lantai, Lantai 1, Lantai 2, atau Lantai 3).
2. Setelah lantai dipilih, dropdown ruangan hanya menampilkan 13 ruangan pada lantai tersebut.
3. Pengguna dapat memilih satu ruangan tertentu atau membiarkan pilihan Semua ruangan di lantai tersebut.

Dengan begitu, daftar 39 ruangan tidak ditampilkan sekaligus dalam satu dropdown.

### Formulir laporan kerusakan

Urutan formulir laporan sekarang menjadi:

1. Pilih jenis/kategori aset (misalnya AC, LCD Projector, atau Lighting), bukan kode inventaris satu per satu.
2. Pilih lantai tempat aset berada.
3. Pilih ruangan yang memiliki aset dari kategori tersebut pada lantai terpilih.
4. Jika pada ruangan itu hanya ada satu aset dengan kategori tersebut, sistem memilih unitnya secara otomatis. Jika ada lebih dari satu unit, pengguna diminta memilih unit aset yang benar.
5. Isi deskripsi kerusakan dan kirim laporan.

Dropdown ruangan disaring berdasarkan kategori dan lantai agar pengguna tidak perlu melihat ruangan yang tidak memiliki aset dari jenis yang dipilih. Kode inventaris tidak muncul pada pilihan awal; kode hanya ditampilkan sebagai konfirmasi unit yang akan dilaporkan. Backend memvalidasi ulang bahwa kategori, unit aset, lantai, dan ruangan saling sesuai sebelum laporan dibuat.

Form tambah dan edit aset juga diperbarui agar lokasi dipilih dari master data ruangan, bukan diketik bebas.

## 3. Filter Tiket Maintenance

Halaman Tiket Maintenance menyediakan tiga pilihan:

- **Semua**: menampilkan seluruh tiket.
- **Belum di-ACC**: laporan berstatus `Submitted`, `Revised`, atau `Need Revision`.
- **Sudah di-ACC**: laporan berstatus `Verified`.

Filter mengacu pada status verifikasi laporan kerusakan, bukan status pelaksanaan work order. Dengan demikian, tiket yang sudah disetujui tetap berada di kelompok Sudah di-ACC meskipun work order-nya masih berjalan atau telah selesai.

## 4. Rencana skenario QR Code (tahap berikutnya)

QR Code sebaiknya berisi URL unik untuk setiap ruangan, bukan seluruh QR mengarah ke URL login yang sama. Alur yang disarankan:

1. Pengguna memindai QR di ruangan.
2. Sistem menyimpan identitas ruangan sebagai konteks sementara lalu menampilkan halaman login.
3. Setelah login dengan role Pengguna Fasilitas, sistem membuka formulir laporan dengan konteks ruangan dari QR yang sudah terpilih.
4. Pengguna memilih aset terlebih dahulu, kemudian mengonfirmasi lantai dan ruangan, mengisi deskripsi, lalu mengirim laporan.

Dengan alur ini, identitas ruangan dari QR tidak hilang saat pengguna melewati login. QR Code belum dibuat pada paket revisi ini; pembuatan QR dan halaman cetaknya menjadi tahap implementasi selanjutnya setelah URL deployment/APP_URL ditetapkan.

## 5. Penerapan

Paket proyek tidak menyertakan `.env`, `vendor`, atau `node_modules`. Saat mengganti project lokal, salin `.env` dari project lama dan jangan menimpa konfigurasi database/APP_KEY yang sudah dipakai. Setelah dependensi tersedia, jalankan:

```bash
composer install
npm ci
npm run build
php artisan migrate --force
```

Migration akan menambahkan 39 lokasi standar tanpa menghapus lokasi lama. Untuk pengembangan lokal dengan database baru, gunakan `php artisan migrate`. Hindari `migrate:fresh` pada database yang berisi data penting karena perintah tersebut menghapus dan membuat ulang tabel.

## 6. Pemeriksaan

- Pemeriksaan sintaks PHP untuk controller dan migration yang diubah: berhasil.
- Pemeriksaan sintaks JavaScript form laporan: berhasil.
- Kode Dashboard sudah memakai dropdown Lantai lalu Ruangan; daftar ruangan disaring secara dinamis berdasarkan lantai.
- Form laporan menggunakan pemilihan kategori aset terlebih dahulu; unit inventaris ditentukan berdasarkan kategori + lantai + ruangan, dengan pemilihan unit tambahan jika ditemukan beberapa unit yang cocok.
- Pemeriksaan kecocokan kategori-aset-lantai-ruangan dilakukan di sisi browser dan divalidasi ulang di backend.
- Render/kompilasi Blade dan pengujian migrasi/database belum dapat diverifikasi pada lingkungan pemeriksaan ini: ekstensi PHP `DOM` dan driver PDO database tidak tersedia.
- Build Vite belum dapat diverifikasi karena `node_modules` dari arsip tidak menyertakan native binding Rolldown yang dibutuhkan. Instal ulang dependensi Node dari `package-lock.json` pada lingkungan pengembangan sebelum menjalankan build.

## Penyesuaian tampilan filter dashboard

- Tiga kolom filter (Kategori Aset, Lantai, dan Ruangan) menggunakan alignment bagian atas agar label dan dropdown sejajar pada satu garis.
- Jarak horizontal antar kolom diseragamkan dan setiap filter diberi helper text agar tinggi komponen terlihat konsisten.
- Pada layar tablet dan ponsel, grid tetap beradaptasi menjadi dua kolom dan satu kolom.

## Pembaruan filter Life-Cycle Cost

- Filter lokasi pada halaman Life-Cycle Cost diubah menjadi dua tahap: pilih Lantai terlebih dahulu, lalu pilih Ruangan.
- Dropdown Ruangan dinonaktifkan sebelum lantai dipilih dan hanya menampilkan 13 ruangan pada lantai yang dipilih.
- Pilihan `Semua ruangan di lantai X` memungkinkan analisis mencakup seluruh aset pada lantai tersebut tanpa memilih ruangan satu per satu.
- Filter kategori aset dan pencarian berdasarkan kode/nama aset tetap tersedia.
- Query ringkasan (jumlah aset, harga perolehan, biaya maintenance, downtime, dan total LCC) mengikuti filter lantai serta ruangan yang aktif.
- Backend memvalidasi bahwa ruangan yang dikirim benar-benar berada di lantai yang dipilih.
- Pada desktop, Kategori Aset, Lantai, dan Ruangan tersusun sejajar dalam tiga kolom. Kolom pencarian berada di baris berikutnya dan responsif pada ukuran tablet/ponsel.


## Pembaruan form tambah dan edit aset

- Pilihan lokasi pada form Data Aset dipisah menjadi dropdown **Lantai** dan **Ruangan**.
- Dropdown Ruangan dinonaktifkan sebelum lantai dipilih, kemudian hanya menampilkan 13 ruangan sesuai lantai aktif.
- Saat mengedit aset, lantai dan ruangan yang sudah tersimpan otomatis dipilih.
- Jika validasi form gagal, pilihan lantai dan ruangan sebelumnya dipertahankan.
- Backend memeriksa kembali bahwa `location_id` benar-benar berada di lantai yang dikirim. Nilai lantai hanya dipakai sebagai validasi dan tidak mengubah skema database.
- Pada desktop, kedua dropdown ditampilkan sejajar; pada layar kecil, keduanya tersusun satu kolom.
