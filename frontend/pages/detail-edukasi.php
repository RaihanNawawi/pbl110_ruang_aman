<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <script
    type="module"
    src="frontend/js/layout.js"
  ></script>
</head>

<body>
  <!-- Navbar reusable -->
  <div id="app-navbar"></div>

  <!-- Main Content -->
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-10 col-xl-8">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb small">

            <li class="breadcrumb-item">
              <a href="?page=beranda">Beranda</a>
            </li>

            <li class="breadcrumb-item">
              <a href="?page=edukasi">Blog Edukasi</a>
            </li>

            <li class="breadcrumb-item active" aria-current="page">
              Mengenal Bentuk Kekerasan
            </li>

          </ol>
        </nav>

        <!-- Article -->
        <article class="card border-0 shadow-sm">

          <div class="card-body p-3 p-md-5">

            <!-- Category -->
            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">
              Bentuk Kekerasan
            </span>

            <!-- Title -->
            <h1 class="h3 fw-bold mt-3">

              Mengenal Bentuk Kekerasan di Kampus

            </h1>

            <!-- Metadata -->
            <div class="small text-body-secondary mb-4">

              <i class="fa-regular fa-calendar me-1"></i>
              28 September 2026

              <span class="mx-2">•</span>

              <i class="fa-regular fa-clock me-1"></i>
              5 menit membaca

            </div>

            <!-- Cover -->
            <div class="d-flex align-items-center justify-content-center rounded-3 py-5 mb-4 bg-primary-subtle text-primary">

              <i class="fa-solid fa-book-open-reader display-3"></i>

            </div>

            <!-- Content -->
            <div>

              <p>
                Lingkungan kampus seharusnya menjadi tempat
                yang aman untuk belajar, bekerja, berinteraksi,
                dan mengembangkan diri. Namun, kekerasan dapat
                terjadi dalam berbagai bentuk dan situasi.
              </p>

              <p>
                Memahami bentuk kekerasan merupakan langkah awal
                untuk mengenali perilaku yang tidak pantas,
                mencari bantuan, dan mendukung terciptanya
                lingkungan kampus yang lebih aman.
              </p>

              <h2 class="h4 fw-bold mt-4">1. Kekerasan Fisik</h2>

              <p>
                Kekerasan fisik merupakan tindakan yang
                menyebabkan atau berpotensi menyebabkan rasa
                sakit maupun cedera pada seseorang.
              </p>

              <p>
                Contohnya dapat berupa pemukulan, penendangan,
                atau tindakan fisik lain yang membahayakan
                keselamatan seseorang.
              </p>

              <h2 class="h4 fw-bold mt-4">2. Kekerasan Verbal</h2>

              <p>
                Kekerasan verbal melibatkan penggunaan kata-kata
                untuk merendahkan, menghina, mengancam, atau
                menyakiti orang lain.
              </p>

              <p>
                Perilaku tersebut dapat berdampak pada rasa aman,
                kepercayaan diri, dan kondisi emosional seseorang.
              </p>

              <h2 class="h4 fw-bold mt-4">3. Kekerasan Seksual</h2>

              <p>
                Kekerasan seksual mencakup tindakan yang bersifat
                seksual dan tidak dikehendaki, termasuk tindakan
                yang melanggar batas tubuh, persetujuan, atau
                martabat seseorang.
              </p>

              <p>
                Jika mengalami atau mengetahui dugaan kekerasan
                seksual, pengguna dapat mencari bantuan melalui
                layanan resmi kampus atau pihak berwenang.
              </p>

              <h2 class="h4 fw-bold mt-4">4. Kekerasan Nonverbal dan Cyberbullying</h2>

              <p>
                Perilaku mengintimidasi, mengancam, mempermalukan,
                atau menyebarkan konten yang merugikan seseorang
                melalui media digital juga dapat menimbulkan
                dampak serius.
              </p>

              <p>
                Simpan informasi yang relevan jika aman dilakukan
                dan mintalah bantuan kepada pihak yang tepat.
              </p>

              <h2 class="h4 fw-bold mt-4">Apa yang Dapat Dilakukan?</h2>

              <ol>

                <li>
                  Utamakan keselamatan diri dan cari tempat aman
                  jika menghadapi ancaman langsung.
                </li>

                <li>
                  Ceritakan situasi kepada orang yang dipercaya
                  atau pihak layanan yang berwenang.
                </li>

                <li>
                  Simpan informasi pendukung yang relevan jika
                  aman dan memungkinkan.
                </li>

                <li>
                  Gunakan layanan RuangAman untuk mempelajari
                  prosedur pelaporan dan mencari bantuan.
                </li>

              </ol>

              <div class="alert alert-info d-flex gap-3 mt-4 mb-0">

                <i class="fa-solid fa-circle-info fs-4"></i>

                <div>

                  <strong>Anda berhak mendapatkan bantuan.</strong>

                  <p class="mb-0">
                    Jika membutuhkan bantuan, kunjungi halaman
                    Kontak Darurat atau gunakan fitur pelaporan
                    RuangAman sesuai kebutuhan.
                  </p>

                </div>

              </div>

            </div>

            <!-- Article Actions -->
            <hr class="my-4">

            <div class="d-flex flex-column flex-sm-row
                        justify-content-between gap-3">

              <a href="?page=edukasi"
                 class="btn btn-outline-secondary">

                <i class="fa-solid fa-arrow-left me-2"></i>
                Kembali ke Blog

              </a>

              <a href="?page=kontak-darurat"
                 class="btn btn-primary">

                Kontak Darurat
                <i class="fa-solid fa-arrow-right ms-2"></i>

              </a>

            </div>

          </div>

        </article>

      </div>
    </div>
  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>