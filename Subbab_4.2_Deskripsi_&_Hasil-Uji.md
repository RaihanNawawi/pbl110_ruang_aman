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


### KU-002 — Pengujian penolakan login internal dengan password salah, peran tidak sesuai, atau akun berstatus nonaktif

| Identifikasi | KU-002 |
|---|---|
| Nama Kasus Uji | Pengujian penolakan login internal dengan password salah, peran tidak sesuai, atau akun berstatus nonaktif |
| Deskripsi | Memastikan login ditolak jika password salah atau akun tidak aktif, serta memastikan akses tidak dapat diperoleh dengan peran yang tidak sesuai. |
| Kondisi Awal | Database tersedia; terdapat akun Admin aktif dan akun uji sementara yang dapat dinonaktifkan. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Masukkan email akun Admin aktif dengan password yang salah, lalu tekan tombol Masuk.
2. Coba login dengan akun uji sementara yang statusnya telah diubah menjadi nonaktif.
3. Periksa apakah pengguna tetap berada di halaman login dan tidak mendapatkan akses dashboard.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Login dengan password salah atau akun nonaktif ditolak dan sistem tidak memberikan akses dashboard. | Kedua percobaan menampilkan pesan umum “Email atau password tidak valid, atau akun tidak aktif.” dan tetap berada di halaman Masuk. Form login tidak menyediakan pilihan peran; akses ke halaman dengan peran yang tidak sesuai diuji terpisah pada KU-003. | Sesuai untuk password salah dan akun nonaktif. Variasi pemilihan peran tidak tersedia pada form login. |

### KU-003 — Pengujian pembatasan akses halaman berbasis peran (RBAC redirect login / HTTP 403 Forbidden) serta akses portal publik tanpa login

| Identifikasi | KU-003 |
|---|---|
| Nama Kasus Uji | Pengujian pembatasan akses halaman berbasis peran (RBAC redirect login / HTTP 403 Forbidden) serta akses portal publik tanpa login |
| Deskripsi | Memastikan halaman terlindungi mengarahkan pengguna anonim ke login, menolak peran yang tidak berhak, dan halaman publik dapat dibuka tanpa login. |
| Kondisi Awal | Tersedia sesi browser tanpa login dan akun Satgas uji aktif. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Tanpa login, buka route `dashboard-admin`.
2. Login sebagai Satgas, lalu buka route `dashboard-admin`.
3. Tanpa login, buka halaman publik `beranda`.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Pengguna anonim diarahkan ke login; pengguna dengan peran yang tidak sesuai menerima HTTP 403; portal publik dapat diakses tanpa login. | Akses anonim ke `dashboard-admin` diarahkan ke `?page=login`. Sesi Satgas yang membuka route tersebut menerima HTTP 403 Forbidden. Halaman publik `beranda` dapat dibuka tanpa login. | Hasil pengamatan sesuai pada route yang diuji. |

### KU-004 — Pengujian autentikasi opsional Pelapor Teridentifikasi menggunakan tautan akses email untuk melihat riwayat laporan

| Identifikasi | KU-004 |
|---|---|
| Nama Kasus Uji | Pengujian autentikasi opsional Pelapor Teridentifikasi menggunakan tautan akses email untuk melihat riwayat laporan |
| Deskripsi | Memastikan Pelapor Teridentifikasi dapat menggunakan tautan akses yang dikirim melalui email untuk melihat riwayat laporan. |
| Kondisi Awal | Server lokal dan database tersedia; halaman login Pelapor dapat diakses. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka route login Pelapor `?page=login-pelapor`.
2. Periksa apakah tersedia alur tautan akses email untuk melihat riwayat laporan.
3. Buka route `?page=magic-link` yang direncanakan untuk autentikasi melalui tautan.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Pelapor dapat menggunakan tautan akses email untuk membuka riwayat laporan tanpa alur login password biasa. | Route login Pelapor menampilkan formulir email dan password biasa, tanpa alur tautan akses email. Route `?page=magic-link` tidak tersedia dan merespons HTTP 404 Not Found. Tidak ada email atau tautan autentikasi yang dikirim. | Tidak sesuai dengan rencana; fitur magic-link belum tersedia pada aplikasi saat diuji. |

### KU-005 — Pengujian pengelolaan akun pengguna internal (tambah akun, ubah peran RBAC, dan ubah status aktif/nonaktif) oleh Administrator

| Identifikasi | KU-005 |
|---|---|
| Nama Kasus Uji | Pengujian pengelolaan akun pengguna internal (tambah akun, ubah peran RBAC, dan ubah status aktif/nonaktif) oleh Administrator |
| Deskripsi | Memastikan Administrator dapat menambah akun pengguna, mengubah peran, dan mengubah status akun. |
| Kondisi Awal | Administrator telah login; halaman Manajemen Pengguna dan database tersedia. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Tambahkan akun uji sementara dengan peran Pelapor dan status Aktif.
2. Buka kembali akun tersebut, ubah peran menjadi Satgas dan status menjadi Nonaktif, lalu simpan.
3. Periksa detail akun yang tersimpan dan coba login menggunakan akun nonaktif tersebut.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Akun baru tersimpan dan perubahan peran serta status terlihat pada data akun. Akun nonaktif tidak dapat login. | Akun uji berhasil dibuat sebagai Pelapor aktif. Form Edit Pengguna berhasil mengubahnya menjadi Satgas nonaktif. Perubahan tercatat di database; percobaan login akun nonaktif ditolak (lihat KU-002). | Hasil pengamatan sesuai. Akun sementara telah dihapus setelah pengujian. |

### KU-006 — Pengujian pengiriman formulir pengaduan kekerasan empat tahap pada Mode Anonim dengan data lengkap dan valid

| Identifikasi | KU-006 |
|---|---|
| Nama Kasus Uji | Pengujian pengiriman formulir pengaduan kekerasan empat tahap pada Mode Anonim dengan data lengkap dan valid |
| Deskripsi | Memastikan laporan anonim dengan data lengkap dapat dikirim melalui seluruh tahap formulir tanpa mencantumkan identitas pelapor. |
| Kondisi Awal | Halaman formulir laporan dan koneksi database tersedia; data uji sintetis disiapkan. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Pilih Mode Anonim dan lanjutkan melalui empat tahap formulir.
2. Isi kategori, tanggal kejadian yang tidak melewati hari ini, lokasi, kronologi, kategori pelaku, deskripsi, dan tingkat urgensi dengan data uji.
3. Kirim laporan dan periksa halaman hasil serta data laporan yang tersimpan.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Laporan berhasil dikirim tanpa identitas akun, sistem menampilkan kode tiket dan kode akses anonim, serta laporan disimpan sebagai anonim. | Formulir berhasil dikirim dan menampilkan halaman “Laporan Berhasil Dikirim!” beserta kode tiket dan kode akses. Pemeriksaan database menunjukkan `report_mode` bernilai `anonymous`, `id_user` kosong, dan kode akses tersimpan sebagai hash, bukan plaintext. | Hasil pengamatan sesuai. Data uji dan notifikasi terkait telah dibersihkan setelah pengujian. |

### KU-007 — Pengujian pengiriman formulir pengaduan kekerasan empat tahap pada Mode Teridentifikasi beserta pencatatan NIM/NIP dan email

| Identifikasi | KU-007 |
|---|---|
| Nama Kasus Uji | Pengujian pengiriman formulir pengaduan kekerasan empat tahap pada Mode Teridentifikasi beserta pencatatan NIM/NIP dan email |
| Deskripsi | Memastikan laporan teridentifikasi mencatat nama, NIM/NIP, dan email pelapor serta menghubungkan laporan ke akun Pelapor. |
| Kondisi Awal | Halaman formulir laporan dan koneksi database tersedia; email uji belum digunakan oleh akun lain. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Pilih Mode Teridentifikasi dan isi nama, NIM/NIP, serta email sintetis.
2. Lengkapi tahap detail kejadian, pelaku, dan konfirmasi dengan data uji valid.
3. Kirim laporan dan periksa data laporan beserta akun Pelapor yang dibuat.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Laporan berhasil dikirim dalam Mode Teridentifikasi dan data identitas pelapor tersimpan serta terhubung ke laporan. | Formulir menampilkan konfirmasi dan berhasil dikirim. Database menunjukkan laporan berstatus `identified` terhubung dengan akun berperan Pelapor; email dan NIM/NIP uji tercatat pada akun. | Hasil pengamatan sesuai. Akun, laporan, dan notifikasi sintetis telah dibersihkan setelah pengujian. |

### KU-008 — Pengujian validasi formulir pengaduan saat data wajib kosong, tanggal kejadian di masa depan, atau token CSRF tidak valid

| Identifikasi | KU-008 |
|---|---|
| Nama Kasus Uji | Pengujian validasi formulir pengaduan saat data wajib kosong, tanggal kejadian di masa depan, atau token CSRF tidak valid |
| Deskripsi | Memastikan formulir menolak input wajib yang kosong, tanggal kejadian di masa depan, dan token CSRF yang tidak valid. |
| Kondisi Awal | Halaman formulir laporan dan koneksi database tersedia. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Pada tahap pertama, coba lanjut tanpa memilih jenis pelaporan.
2. Lengkapi formulir dengan tanggal kejadian satu hari setelah tanggal pengujian dan kirim.
3. Lengkapi formulir dengan data valid, ubah token CSRF menjadi nilai tidak valid, lalu kirim.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Input wajib yang kosong dicegah; tanggal masa depan ditolak dengan pesan validasi; request dengan token CSRF tidak valid ditolak dengan HTTP 403 dan tidak menyimpan laporan. | Tombol lanjut tidak berpindah dari tahap pertama saat jenis pelaporan wajib belum dipilih. Tanggal `2027-01-03` ditolak server dengan pesan “Tanggal kejadian tidak boleh melebihi hari ini.” Token CSRF yang diubah ditolak dengan HTTP 403 Forbidden. Tidak ada laporan yang dibuat dari ketiga percobaan ini. | Hasil pengamatan sesuai. |

### KU-009 — Pengujian pengunggahan berkas bukti pendukung dengan format dan ukuran sesuai ketentuan (JPG/JPEG/PNG/PDF, maks. 10 MB, maks. 5 berkas)

| Identifikasi | KU-009 |
|---|---|
| Nama Kasus Uji | Pengujian pengunggahan berkas bukti pendukung dengan format dan ukuran sesuai ketentuan (JPG/JPEG/PNG/PDF, maks. 10 MB, maks. 5 berkas) |
| Deskripsi | Memastikan file dengan format yang diizinkan, ukuran sampai dengan 10 MB, dan jumlah sampai dengan 5 file dapat diterima. |
| Kondisi Awal | Halaman formulir dan penyimpanan bukti tersedia; file sintetis uji JPG, JPEG, PNG, dan PDF telah disiapkan. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Isi formulir laporan dengan data uji yang valid.
2. Unggah lima file uji yang mencakup ekstensi JPG, JPEG, PNG, dan PDF; salah satu file berukuran tepat 10 MiB (10.485.760 byte).
3. Kirim laporan dan periksa jumlah serta metadata file bukti yang tersimpan.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Lima file valid dengan format yang diizinkan, termasuk file tepat 10 MB, diterima dan metadata masing-masing file terhubung ke laporan. | Pengiriman berhasil. Database mencatat lima file bukti untuk satu laporan; ekstensi yang diuji mencakup `.jpg`, `.jpeg`, `.png`, dan `.pdf`. Ukuran maksimum yang tersimpan tepat 10.485.760 byte. | Hasil pengamatan sesuai. File uji tersimpan di luar direktori publik dan telah dihapus setelah pengujian. |

### KU-010 — Pengujian penolakan unggah berkas bukti pendukung dengan format tidak diizinkan atau ukuran melebihi batas maksimal 10 MB

| Identifikasi | KU-010 |
|---|---|
| Nama Kasus Uji | Pengujian penolakan unggah berkas bukti pendukung dengan format tidak diizinkan atau ukuran melebihi batas maksimal 10 MB |
| Deskripsi | Memastikan file berformat tidak diizinkan dan file yang ukurannya melampaui 10 MB ditolak. |
| Kondisi Awal | Halaman formulir dan koneksi database tersedia; file uji `.txt` dan PNG berukuran 10 MiB + 1 byte disiapkan. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Lengkapi formulir dengan data valid dan lampirkan file teks `.txt`.
2. Ulangi dengan formulir valid dan file PNG berukuran 10.485.761 byte.
3. Periksa pesan validasi dan pastikan laporan tidak tersimpan.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Kedua file ditolak; format file menghasilkan pesan validasi format dan file di atas 10 MB menghasilkan pesan batas ukuran. Tidak ada laporan atau bukti yang tersimpan. | File `.txt` ditolak dengan pesan “Format file hanya boleh JPG, JPEG, PNG, atau PDF.” File 10.485.761 byte ditolak dengan pesan “Ukuran setiap file maksimal 10 MB.” Tidak ditemukan laporan dari kedua percobaan. | Hasil pengamatan sesuai. |

### KU-011 — Pengujian pemuatan pilihan dan pengelompokan laporan berdasarkan kategori jenis kekerasan (Verbal, Nonverbal, Cyberbullying) serta lokasi kejadian

| Identifikasi | KU-011 |
|---|---|
| Nama Kasus Uji | Pengujian pemuatan pilihan dan pengelompokan laporan berdasarkan kategori jenis kekerasan (Verbal, Nonverbal, Cyberbullying) serta lokasi kejadian |
| Deskripsi | Memastikan pilihan kategori dan lokasi tersedia pada formulir serta laporan tercatat dan dikelompokkan dengan nilai yang dipilih. |
| Kondisi Awal | Halaman formulir laporan, dashboard Admin, dan koneksi database tersedia. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka formulir laporan dan periksa pilihan kategori serta lokasi.
2. Kirim laporan uji dengan kategori Nonverbal dan lokasi Laboratorium.
3. Periksa nilai laporan dan distribusi kategori pada dashboard.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Formulir menampilkan tiga kategori dan pilihan lokasi; laporan tersimpan dengan kategori/lokasi yang dipilih dan masuk ke rekap kategori yang sesuai. | Formulir menampilkan Verbal, Nonverbal, Cyberbullying, dan delapan pilihan lokasi. Laporan uji tersimpan dan muncul pada dashboard sebagai Nonverbal, lokasi Laboratorium; distribusi kategori dashboard juga menampilkan Nonverbal. | Hasil pengamatan sesuai. |

### KU-012 — Pengujian penerbitan Kode Tiket unik (`ticket_code`), token QR Code (`qr_token`), serta Kode Akses terenkripsi khusus Mode Anonim

| Identifikasi | KU-012 |
|---|---|
| Nama Kasus Uji | Pengujian penerbitan Kode Tiket unik (`ticket_code`), token QR Code (`qr_token`), serta Kode Akses terenkripsi khusus Mode Anonim |
| Deskripsi | Memastikan laporan anonim menerima kode tiket unik dan kode akses yang tersimpan secara aman, serta token QR tersedia sesuai rencana. |
| Kondisi Awal | Formulir laporan dan database tersedia; laporan uji anonim disiapkan. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Kirim satu laporan anonim dengan data uji yang valid.
2. Periksa kode tiket dan kode akses pada konfirmasi pengiriman.
3. Periksa nilai yang tersimpan di database serta ketersediaan token/QR Code.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Sistem menghasilkan kode tiket unik, menyimpan kode akses dalam bentuk hash, dan menyediakan token QR untuk pelacakan. | Laporan menghasilkan satu kode tiket unik; kode akses ditampilkan saat pengiriman dan tersimpan sebagai hash. Skema database tidak memiliki kolom `qr_token` dan formulir/konfirmasi tidak menyediakan QR Code. | Sebagian sesuai: tiket dan penyimpanan hash kode akses berfungsi, tetapi fitur QR Code/token tidak tersedia. |

### KU-013 — Pengujian pelacakan status laporan mandiri melalui QR Code, kombinasi Kode Tiket + Kode Akses (Anonim), dan Kode Tiket + Email (Teridentifikasi)

| Identifikasi | KU-013 |
|---|---|
| Nama Kasus Uji | Pengujian pelacakan status laporan mandiri melalui QR Code, kombinasi Kode Tiket + Kode Akses (Anonim), dan Kode Tiket + Email (Teridentifikasi) |
| Deskripsi | Memastikan pelapor dapat melihat status laporan dengan metode pelacakan yang direncanakan tanpa membuka data pihak lain. |
| Kondisi Awal | Tersedia laporan anonim uji dengan kode tiket dan kode akses yang valid. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka halaman Lacak Laporan dan masukkan kode tiket serta kode akses anonim yang valid.
2. Periksa detail, kategori, lokasi, dan status laporan yang ditampilkan.
3. Periksa ketersediaan pelacakan QR serta alur Kode Tiket + Email untuk laporan teridentifikasi.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Setiap metode yang direncanakan membuka laporan yang cocok dan menampilkan status terkini tanpa membuka identitas anonim. | Kombinasi tiket dan kode akses anonim membuka detail laporan; halaman menampilkan status Diterima, kategori Nonverbal, lokasi Laboratorium, dan urgensi 3/5. QR tidak dapat diuji karena token/fiturnya tidak tersedia. Tab Teridentifikasi hanya mengarahkan pengguna untuk login dan tidak menyediakan pelacakan tiket + email. | Sebagian sesuai: pelacakan anonim berfungsi; pelacakan QR dan tiket + email tidak tersedia. |

### KU-014 — Pengujian penolakan pelacakan status laporan apabila Kode Tiket, Kode Akses, Email, atau token QR Code tidak cocok/tidak terdaftar

| Identifikasi | KU-014 |
|---|---|
| Nama Kasus Uji | Pengujian penolakan pelacakan status laporan apabila Kode Tiket, Kode Akses, Email, atau token QR Code tidak cocok/tidak terdaftar |
| Deskripsi | Memastikan kredensial pelacakan yang salah atau tidak terdaftar tidak membuka detail laporan. |
| Kondisi Awal | Tersedia halaman pelacakan anonim dan satu laporan anonim uji. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Masukkan kode tiket valid dengan kode akses yang salah.
2. Masukkan kode tiket yang tidak terdaftar dengan kode akses.
3. Periksa pesan kesalahan dan pastikan detail laporan tidak dibuka.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Kedua percobaan ditolak, tidak menampilkan data laporan, dan memberikan respons kesalahan yang tidak membocorkan keberadaan tiket. | Kode akses salah maupun tiket tidak terdaftar tetap berada di halaman pelacakan dan menampilkan pesan umum “Kode tiket atau kode akses tidak valid. Pastikan Anda menggunakan data dari laporan anonim.” Fitur verifikasi email dan token QR tidak tersedia untuk diuji. | Hasil pengamatan sesuai untuk kredensial anonim yang diuji; variasi email dan QR tidak tersedia. |

### KU-015 — Pengujian pencatatan dan penampilan indikator notifikasi *in-app* (ikon lonceng dan *badge* belum dibaca) pada Dashboard Admin dan Satgas PPKS

| Identifikasi | KU-015 |
|---|---|
| Nama Kasus Uji | Pengujian pencatatan dan penampilan indikator notifikasi *in-app* (ikon lonceng dan *badge* belum dibaca) pada Dashboard Admin dan Satgas PPKS |
| Deskripsi | Memastikan laporan baru dan disposisi menghasilkan notifikasi in-app serta indikator jumlah notifikasi belum dibaca untuk Admin dan Satgas. |
| Kondisi Awal | Admin dan Satgas aktif tersedia; laporan anonim uji dapat dikirim dan ditugaskan. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Kirim laporan uji dan periksa indikator notifikasi pada Dashboard Admin.
2. Tugaskan laporan kepada Satgas dan periksa indikator notifikasi pada Dashboard Satgas.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Notifikasi tercatat dan ikon lonceng menampilkan *badge* belum dibaca pada dashboard Admin dan Satgas yang menerima notifikasi. | Pengiriman laporan menghasilkan notifikasi belum dibaca untuk Admin; dashboard/detail Admin menampilkan ikon lonceng dengan badge “1”. Setelah laporan ditugaskan, Dashboard Satgas juga menampilkan badge “1” dan laporan muncul pada daftar tugasnya. | Hasil pengamatan sesuai. |

### KU-016 — Pengujian pemeriksaan administratif awal (identitas pelapor tersamar), penetapan prioritas, dan disposisi penugasan Satgas oleh Administrator

| Identifikasi | KU-016 |
|---|---|
| Nama Kasus Uji | Pengujian pemeriksaan administratif awal (identitas pelapor tersamar), penetapan prioritas, dan disposisi penugasan Satgas oleh Administrator |
| Deskripsi | Memastikan Admin dapat memeriksa laporan tanpa membuka identitas anonim, menetapkan prioritas, dan mendisposisikan laporan kepada Satgas. |
| Kondisi Awal | Admin telah login dan tersedia laporan anonim uji yang belum ditugaskan. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka detail laporan anonim dan periksa informasi identitas pelapor.
2. Tugaskan laporan kepada Satgas Beta, perbarui status, isi checklist administratif, dan catatan penanganan.
3. Periksa penugasan, riwayat, dan notifikasi Satgas.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Identitas pelapor anonim tidak ditampilkan; Admin dapat menetapkan prioritas dan Satgas penanggung jawab serta menyimpan disposisi. | Detail Admin menandai laporan sebagai Anonim dan tidak menampilkan nama, nomor identitas, atau email. Penugasan kepada Satgas Beta, status Diverifikasi, tiga checklist, dan catatan berhasil disimpan serta muncul dalam riwayat; notifikasi Satgas muncul. Form Admin tidak menyediakan kontrol untuk mengubah tingkat urgensi/prioritas, hanya menampilkan nilai yang ada. | Sebagian sesuai: kerahasiaan dan disposisi berfungsi, tetapi prioritas tidak dapat diubah dari form Admin. |

### KU-017 — Pengujian pengisian Checklist Verifikasi Substantif 3 Aspek serta pembaruan status penanganan kasus dan catatan riwayat oleh Satgas PPKS

| Identifikasi | KU-017 |
|---|---|
| Nama Kasus Uji | Pengujian pengisian Checklist Verifikasi Substantif 3 Aspek serta pembaruan status penanganan kasus dan catatan riwayat oleh Satgas PPKS |
| Deskripsi | Memastikan Satgas dapat melengkapi checklist tiga aspek, memperbarui status, dan menyimpan catatan pemeriksaan ke riwayat kasus. |
| Kondisi Awal | Satgas telah login dan laporan uji telah ditugaskan kepadanya. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka laporan yang ditugaskan dan periksa fungsi checklist serta kontrol status.
2. Perbarui status dan urgensi, lalu simpan catatan pemeriksaan.
3. Periksa status, urgensi, dan riwayat perubahan.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Satgas dapat menandai tiga aspek checklist, memperbarui status kasus, dan menyimpan catatan yang tercatat di riwayat. | Satgas dapat mengubah status dari Diverifikasi menjadi Diproses, menaikkan urgensi dari 3/5 menjadi 4/5, dan menyimpan catatan. Status/urgensi berubah dan catatan tercatat pada Riwayat. Tiga aspek checklist tersedia dan berhasil dicentang pada form Admin, tetapi tidak tersedia pada form Satgas. | Sebagian sesuai: pembaruan status, urgensi, dan riwayat berfungsi; checklist Satgas belum tersedia. |

### KU-018 — Pengujian komunikasi tindak lanjut dua arah (chat) beserta pengiriman lampiran berkas antara Satgas PPKS dan Pelapor tanpa membuka identitas anonim

| Identifikasi | KU-018 |
|---|---|
| Nama Kasus Uji | Pengujian komunikasi tindak lanjut dua arah (chat) beserta pengiriman lampiran berkas antara Satgas PPKS dan Pelapor tanpa membuka identitas anonim |
| Deskripsi | Memastikan Satgas dan pelapor anonim dapat bertukar pesan serta melampirkan berkas tanpa mengungkap identitas pelapor. |
| Kondisi Awal | Laporan anonim uji sudah ditugaskan kepada Satgas dan dapat diakses dengan tiket serta kode akses. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Kirim pesan teks dari Satgas melalui tab Percakapan.
2. Buka laporan sebagai pelapor anonim dan kirim balasan.
3. Periksa pesan dari kedua pihak, label identitas, serta ketersediaan unggah lampiran.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Pesan dua arah dan lampiran dapat dikirim; percakapan tidak mengungkap identitas pelapor anonim. | Pesan teks Satgas dan balasan pelapor anonim berhasil tampil pada percakapan yang sama. Antarmuka menampilkan pelapor sebagai “Pelapor anonim” dan tidak meminta atau menampilkan identitas. Form percakapan hanya menyediakan kolom teks dan tombol kirim, tanpa kontrol unggah lampiran. | Sebagian sesuai: chat teks dua arah menjaga anonimitas; pengiriman lampiran belum tersedia. |

### KU-019 — Pengujian penyaringan (*filter*) periode/kategori pada halaman rekapitulasi statistik kasus serta pengunduhan laporan PDF

| Identifikasi | KU-019 |
|---|---|
| Nama Kasus Uji | Pengujian penyaringan (*filter*) periode/kategori pada halaman rekapitulasi statistik kasus serta pengunduhan laporan PDF |
| Deskripsi | Memastikan rekapitulasi dapat dihitung menurut periode dan kategori serta diunduh sebagai PDF dengan filter yang sama. |
| Kondisi Awal | Admin telah login; halaman Dashboard Admin dan generator PDF tersedia. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka Dashboard Admin dengan parameter periode `bulan-ini` dan kategori `Nonverbal`.
2. Periksa rekap serta parameter pada tautan Unduh Rekap PDF.
3. Unduh PDF dan periksa respons server.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Rekap difilter sesuai periode/kategori dan PDF berhasil diunduh dengan filter yang sama. | Dashboard menerima parameter `periode=bulan-ini&kategori=Nonverbal`; distribusi Nonverbal menampilkan satu laporan uji dan tautan PDF meneruskan kedua parameter. Endpoint PDF merespons HTTP 200 dan browser mengunduh file PDF. Tidak ditemukan kontrol filter periode/kategori yang dapat dipilih langsung pada bagian rekap; pengujian filter dilakukan melalui parameter URL. | Sebagian sesuai: filter melalui parameter URL dan unduh PDF berfungsi, tetapi kontrol filter langsung pada halaman rekap tidak tersedia. |

### KU-020 — Pengujian penampilan dan penyaringan artikel materi edukasi berdasarkan kategori topik serta direktori layanan kontak darurat kampus

| Identifikasi | KU-020 |
|---|---|
| Nama Kasus Uji | Pengujian penampilan dan penyaringan artikel materi edukasi berdasarkan kategori topik serta direktori layanan kontak darurat kampus |
| Deskripsi | Memastikan artikel edukasi dapat disaring menurut kategori dan direktori menampilkan layanan kontak darurat yang aktif. |
| Kondisi Awal | Halaman Edukasi dan Kontak Darurat dapat diakses tanpa login; tersedia artikel dan kontak aktif. |
| Tanggal Pengujian | 2 Januari 2027 |
| Penguji | - |

### Skenario

1. Buka halaman Edukasi dan periksa artikel yang tersedia.
2. Pilih kategori Prosedur Pelaporan dan periksa hasil penyaringan.
3. Buka halaman Kontak Darurat dan periksa daftar layanan aktif.

### Hasil Pengujian

| Hasil yang Diharapkan | Hasil Pengamatan | Kesimpulan |
|---|---|---|
| Artikel edukasi dapat difilter menurut kategori yang dipilih dan kontak darurat kampus ditampilkan secara publik. | Halaman edukasi menampilkan empat artikel. Filter kategori `Prosedur Pelaporan` menampilkan artikel dengan kategori tersebut. Halaman Kontak Darurat menampilkan tiga layanan aktif: Batam Siaga 112, Polri 110, dan kontak umum Polibatam. | Hasil pengamatan sesuai. |
