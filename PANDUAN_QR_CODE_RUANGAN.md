# Panduan QR Code Ruangan – TUBES PAD

## Alur pengguna

1. QR Code ditempel di masing-masing ruangan.
2. Pengguna memindai QR menggunakan kamera ponsel.
3. Jika belum login, pengguna diarahkan ke halaman login.
4. Setelah login dengan role **Pengguna Fasilitas**, aplikasi mengembalikan pengguna ke tujuan QR yang dipindai.
5. Halaman Laporan Kerusakan terbuka dengan lantai dan ruangan terisi serta terkunci sesuai QR.
6. Pengguna memilih kategori aset yang terdaftar di ruangan tersebut, memilih unit jika ada beberapa unit sejenis, mengisi deskripsi, dan mengirim laporan.

## Cara Sarpras/Manajemen membuat dan mencetak QR

1. Deploy source code ini ke Laravel Cloud.
2. Pastikan domain production sudah aktif dan merupakan domain tetap yang akan dipakai pengguna.
3. Login dengan akun role `sarpras` atau `manajemen`.
4. Buka menu **QR Code Ruangan**.
5. Pilih `Semua lantai` atau lantai tertentu.
6. Klik **Cetak semua QR Code** atau **Cetak lantai terpilih**.
7. Pada dialog print browser, pilih ukuran kertas A4 dan cetak.
8. Potong dan tempel QR di ruangan yang sesuai. Pastikan label kode ruang pada kartu tidak tertukar.

## Jumlah QR

- Lantai 1: `KU2.01.01` sampai `KU2.01.13`.
- Lantai 2: `KU2.02.01` sampai `KU2.02.13`.
- Lantai 3: `KU2.03.01` sampai `KU2.03.13`.
- Total: 39 QR Code.

## Catatan teknis

- Halaman pengelolaan QR dibatasi untuk role Sarpras dan Manajemen.
- Endpoint QR hanya dapat dilanjutkan oleh role Pengguna Fasilitas.
- URL QR tidak berisi identitas pengguna atau informasi aset. URL hanya menunjuk kode lokasi.
- Gambar QR dibuat dalam format SVG melalui `api.qrserver.com`; koneksi internet diperlukan saat halaman QR dibuka dan dicetak. API mendukung URL-encoded data, format SVG, dan quiet zone untuk membantu pemindaian. Dokumentasi: https://goqr.me/api/doc/create-qr-code/.
- QR menggunakan domain aplikasi yang sedang dipakai saat halaman cetak dibuka. Jika domain production berubah sesudah QR dicetak, buka ulang halaman QR pada domain baru dan cetak ulang semua QR.
- Tidak ada migration baru untuk fitur ini. Pastikan migration lokasi 39 ruangan sudah diterapkan dan ruangan yang ingin dipakai sudah memiliki aset terdaftar.
- Untuk ruangan yang belum memiliki aset, pengguna akan melihat peringatan dan perlu menghubungi Sarpras agar aset didaftarkan terlebih dahulu.
