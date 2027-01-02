# IV. Perencanaan, Deskripsi dan Hasil Uji Perangkat Lunak

## 4.2 Deskripsi dan Hasil Pengujian

### KU-001 — Pengujian fungsi login internal (Admin/Satgas) dengan data normal

| Identifikasi | KU-001 |
|---|---|
| Nama Kasus Uji | Pengujian fungsi login internal (Admin/Satgas) dengan data normal |
| Deskripsi | Memastikan pengguna internal dengan status akun aktif dapat masuk ke dashboard sesuai perannya. |
| Kondisi Awal | Akun uji Administrator dan Satgas tersedia dengan status aktif di tabel `users`, dan koneksi database lokal tersedia saat pengujian ulang. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka halaman Masuk ke RuangAman.
2. Masukkan email terdaftar dan password yang benar untuk akun Administrator atau Satgas, lalu tekan tombol Masuk. Form login yang tersedia tidak menampilkan pilihan peran; aplikasi menentukan dashboard berdasarkan peran akun.
3. Periksa halaman dashboard dan indikator notifikasi in-app.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Sistem mengarahkan pengguna ke halaman Dashboard sesuai perannya beserta indikator notifikasi in-app. | Setelah koneksi database lokal tersedia, login Administrator berhasil mengarah ke halaman Dashboard Admin dan login Satgas berhasil mengarah ke Dashboard Satgas. Ikon notifikasi in-app tampil pada kedua dashboard. Tidak ada badge jumlah notifikasi belum dibaca karena kedua akun uji memiliki 0 notifikasi belum dibaca. | Hasil pengamatan sesuai. KU-001 berhasil untuk akun Administrator dan Satgas. |
