# IV. Perencanaan, Deskripsi dan Hasil Uji Perangkat Lunak

## 4.1 Rencana Pengujian

Rencana pengujian disusun untuk memverifikasi kesesuaian perangkat lunak Aplikasi RuangAman terhadap seluruh spesifikasi kebutuhan fungsional (F001 hingga F011) dan skenario *use case* (UC-001 hingga UC-010) yang telah ditetapkan pada Bab I. Metode pengujian yang digunakan adalah *Black Box Testing* (pengujian fungsionalitas), yaitu menguji setiap fungsi masukan, pemrosesan, validasi batasan data, otorisasi hak akses, serta keluaran sistem pada skenario normal (positif) maupun skenario tidak valid (negatif). Daftar rencana kasus uji disajikan secara terstruktur pada Tabel 4.1.

**Tabel 4.1 Rencana Pengujian Fungsionalitas Berdasarkan Kebutuhan Fungsional (F001–F011)**

| Nomor Kasus Uji | Nama Kasus Uji | Kebutuhan Fungsionalitas | Jenis Pengujian | Tanggal Pengujian | Nama Penguji |
| :--- | :--- | :--- | :--- | :--- | :--- |
| KU-001 | Pengujian fungsi login internal (Admin/Satgas) dengan data normal | F001 (UC-007) | Black Box | | |
| KU-002 | Pengujian penolakan login internal dengan password salah, peran tidak sesuai, atau akun berstatus nonaktif | F001 (UC-007) | Black Box | | |
| KU-003 | Pengujian pembatasan akses halaman berbasis peran (RBAC redirect login / HTTP 403 Forbidden) serta akses portal publik tanpa login | F001 (UC-006, UC-007) | Black Box | | |
| KU-004 | Pengujian autentikasi opsional Pelapor Teridentifikasi menggunakan tautan akses email untuk melihat riwayat laporan | F001 (UC-002) | Black Box | | |
| KU-005 | Pengujian pengelolaan akun pengguna internal (tambah akun, ubah peran RBAC, dan ubah status aktif/nonaktif) oleh Administrator | F001 (UC-006) | Black Box | | |
| KU-006 | Pengujian pengiriman formulir pengaduan kekerasan empat tahap pada Mode Anonim dengan data lengkap dan valid | F002 (UC-001) | Black Box | | |
| KU-007 | Pengujian pengiriman formulir pengaduan kekerasan empat tahap pada Mode Teridentifikasi beserta pencatatan NIM/NIP dan email | F002 (UC-001) | Black Box | | |
| KU-008 | Pengujian validasi formulir pengaduan saat data wajib kosong, tanggal kejadian di masa depan, atau token CSRF tidak valid | F002 (UC-001) | Black Box | | |
| KU-009 | Pengujian pengunggahan berkas bukti pendukung dengan format dan ukuran sesuai ketentuan (JPG/JPEG/PNG/PDF, maks. 10 MB, maks. 5 berkas) | F003 (UC-001) | Black Box | | |
| KU-010 | Pengujian penolakan unggah berkas bukti pendukung dengan format tidak diizinkan atau ukuran melebihi batas maksimal 10 MB | F003 (UC-001) | Black Box | | |
| KU-011 | Pengujian pemuatan pilihan dan pengelompokan laporan berdasarkan kategori jenis kekerasan (Verbal, Nonverbal, Cyberbullying) serta lokasi kejadian | F004 (UC-001) | Black Box | | |
| KU-012 | Pengujian penerbitan Kode Tiket unik (`ticket_code`), token QR Code (`qr_token`), serta Kode Akses terenkripsi khusus Mode Anonim | F005 (UC-001) | Black Box | | |
| KU-013 | Pengujian pelacakan status laporan mandiri melalui QR Code, kombinasi Kode Tiket + Kode Akses (Anonim), dan Kode Tiket + Email (Teridentifikasi) | F006 (UC-002) | Black Box | | |
| KU-014 | Pengujian penolakan pelacakan status laporan apabila Kode Tiket, Kode Akses, Email, atau token QR Code tidak cocok/tidak terdaftar | F006 (UC-002) | Black Box | | |
| KU-015 | Pengujian pencatatan dan penampilan indikator notifikasi *in-app* (ikon lonceng dan *badge* belum dibaca) pada Dashboard Admin dan Satgas PPKS | F007 (UC-005, UC-007) | Black Box | | |
| KU-016 | Pengujian pemeriksaan administratif awal (identitas pelapor tersamar), penetapan prioritas, dan disposisi penugasan Satgas oleh Administrator | F008 (UC-005) | Black Box | | |
| KU-017 | Pengujian pengisian Checklist Verifikasi Substantif 3 Aspek serta pembaruan status penanganan kasus dan catatan riwayat oleh Satgas PPKS | F008 (UC-008, UC-009) | Black Box | | |
| KU-018 | Pengujian komunikasi tindak lanjut dua arah (chat) beserta pengiriman lampiran berkas antara Satgas PPKS dan Pelapor tanpa membuka identitas anonim | F009 (UC-004) | Black Box | | |
| KU-019 | Pengujian penyaringan (*filter*) periode/kategori pada halaman rekapitulasi statistik kasus serta pengunduhan laporan PDF | F010 (UC-010) | Black Box | | |
| KU-020 | Pengujian penampilan dan penyaringan artikel materi edukasi berdasarkan kategori topik serta direktori layanan kontak darurat kampus | F011 (UC-003) | Black Box | | |

Seluruh kasus uji pada Tabel 4.1 (KU-001 hingga KU-020) telah memetakan secara menyeluruh kesebelas kebutuhan fungsional perangkat lunak (F001 hingga F011) beserta skenario positif dan validasi negatif utamanya.
