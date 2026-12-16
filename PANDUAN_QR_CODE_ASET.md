# Panduan QR Code Aset – TUBES PAD

## Konsep

QR Code dibuat untuk setiap **unit aset**, bukan untuk ruangan. QR mengandung URL pemindaian unik `/scan-asset/{asset}`. Gambar QR dibuat secara dinamis dari ID aset sehingga tidak memerlukan kolom database baru atau proses pembuatan manual.

## Alur Sarpras

1. Login sebagai Sarpras atau Manajemen.
2. Buka **Data Aset** → **Tambah aset**.
3. Isi kode, nama, kategori, lokasi, kondisi, dan harga pembelian.
4. Simpan aset.
5. Sistem langsung membuka halaman QR Code unit aset baru. Cetak dan tempelkan QR pada aset fisik yang tepat.

## Cetak QR oleh semua role

Semua role yang sudah login dapat membuka menu **QR Code Aset**. Halaman tersebut menampilkan daftar aset beserta QR masing-masing, menyediakan pencarian, filter kategori, dan tombol cetak semua. Setiap kartu juga memiliki tautan **Cetak QR ini** untuk mencetak satu unit aset.

## Alur Pengguna Fasilitas

1. Pengguna memindai QR pada unit aset.
2. Jika belum login, sistem mengarahkan ke halaman login.
3. Setelah login sebagai Pengguna Fasilitas, sistem melanjutkan ke formulir laporan untuk aset yang dipindai.
4. Kategori, kode aset, lantai, dan ruangan sudah terisi otomatis.
5. Pengguna mengisi deskripsi kerusakan dan mengirim laporan.

Role selain Pengguna Fasilitas yang membuka URL scan diarahkan kembali ke Dashboard. Role tersebut tetap dapat melihat dan mencetak QR.

## Deployment

Tidak ada migration baru. Setelah melakukan commit dan push, deploy latest commit seperti biasa. QR image berasal dari `api.qrserver.com`, sehingga browser harus memiliki akses internet saat membuka halaman QR atau mencetaknya. Pastikan domain production sudah final sebelum QR dicetak massal.
