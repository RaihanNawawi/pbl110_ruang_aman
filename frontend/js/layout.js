const ROOT_URL = new URL("../../", import.meta.url);


const PAGE_CONFIG = {
  "beranda": {
    title: "RuangAman - Beranda",
    description:
      "Portal informasi dan pengaduan kekerasan di lingkungan kampus."
  },

  "login-pelapor": {
    title: "Masuk sebagai Pelapor | RuangAman",
    description:
      "Masuk menggunakan email untuk mengakses laporan Anda."
  },

  "magic-link": {
    title: "Periksa Email Anda | RuangAman",
    description:
      "Instruksi akses tautan masuk ke dashboard pelapor RuangAman."
  },

  "edukasi": {
    title: "Blog Edukasi | RuangAman",
    description:
      "Informasi edukasi mengenai bentuk kekerasan, pencegahan, dan hak pelapor."
  },

  "detail-edukasi": {
    title: "Detail Edukasi | RuangAman",
    description:
      "Artikel edukasi mengenai bentuk kekerasan dan langkah mencari bantuan."
  },

  "kontak-darurat": {
    title: "Kontak Darurat | RuangAman",
    description:
      "Daftar layanan bantuan dan kontak darurat yang dapat dihubungi."
  },

  "detail-kontak": {
    title: "Informasi Layanan Kontak | RuangAman",
    description:
      "Informasi layanan pengaduan dan pendampingan di lingkungan kampus."
  },

  "data-diri": {
    title: "Data Diri Pelapor | RuangAman",
    description:
      "Formulir data diri untuk proses pengaduan."
  },

  "detail-kejadian": {
    title: "Detail Kejadian | RuangAman",
    description:
      "Formulir detail kejadian yang dilaporkan."
  },

  "pelaku-bukti": {
    title: "Pelaku dan Bukti | RuangAman",
    description:
      "Formulir informasi pelaku dan bukti pengaduan."
  },

  "konfirmasi": {
    title: "Konfirmasi Pengaduan | RuangAman",
    description:
      "Konfirmasi informasi pengaduan sebelum dikirim."
  },

  "berhasil": {
    title: "Laporan Berhasil | RuangAman",
    description:
      "Informasi tentang laporan yang berhasil dikirim."
  },

  "berhasil-identitas": {
    title: "Laporan Berhasil | RuangAman",
    description:
      "Informasi tentang laporan teridentifikasi yang berhasil dikirim."
  },

  "lacak-laporan": {
    title: "Lacak Laporan | RuangAman",
    description:
      "Informasi pelacakan status laporan RuangAman."
  },

  "detail-laporan": {
    title: "Detail Laporan | RuangAman",
    description:
      "Pantau perkembangan laporan dan komunikasi dengan Satgas."
  },

  "detail-laporan-satgas": {
    title: "Detail Laporan Satgas | RuangAman",
    description:
      "Tinjau informasi, bukti, dan tindak lanjut laporan."
  },

  "verifikasi-laporan-satgas": {
    title: "Verifikasi Laporan Satgas | RuangAman",
    description:
      "Periksa kelengkapan informasi dan dokumentasikan hasil verifikasi laporan."
  },

  "detail-laporan-admin": {
    title: "Detail Laporan Admin | RuangAman",
    description:
      "Kelola laporan, penugasan Satgas, dan perkembangan penanganan."
  },

  "dashboard-pelapor": {
    title: "Dashboard Pelapor | RuangAman",
    description:
      "Pantau status laporan teridentifikasi yang Anda kirim melalui RuangAman."
  }
};


function getCurrentPage() {
  const params = new URLSearchParams(window.location.search);
  return params.get("page") || "login";
}

function setMetadata() {
  const currentPage = getCurrentPage();
  const page = PAGE_CONFIG[currentPage];

  document.title = page?.title || document.title || "RuangAman";

  let description = document.querySelector(
    'meta[name="description"]'
  );

  if (!description) {
    description = document.createElement("meta");
    description.name = "description";
    document.head.appendChild(description);
  }

  description.content =
    page?.description || "Platform pelaporan dan edukasi RuangAman.";
}

function loadStylesheet(href, integrity = "") {
  const link = document.createElement("link");

  link.rel = "stylesheet";
  link.href = href;

  if (integrity) {
    link.integrity = integrity;
    link.crossOrigin = "anonymous";
  }

  document.head.appendChild(link);
}

function loadGlobalStyles() {
  loadStylesheet(
    "https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css",
    "sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
  );

  loadStylesheet(
    "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
  );

  loadStylesheet(new URL("frontend/css/style.css", ROOT_URL).href);
}

async function loadComponent(selector, path) {
  const target = document.querySelector(selector);

  if (!target) {
    throw new Error(`Elemen ${selector} tidak ditemukan.`);
  }

  const url = new URL(path, ROOT_URL);
  const response = await fetch(url);

  if (!response.ok) {
    throw new Error(`Gagal memuat komponen: ${path}`);
  }

  target.innerHTML = await response.text();
}

function setActiveNavigation() {
  const currentPage = getCurrentPage();

  document.querySelectorAll("#app-navbar .navbar-nav .nav-link").forEach((link) => {
    const linkPage = new URL(link.href, window.location.href).searchParams.get("page");

    const isActive = linkPage === currentPage;

    link.classList.toggle("active", isActive);

    if (isActive) {
      link.setAttribute("aria-current", "page");
    } else {
      link.removeAttribute("aria-current");
    }
  });
}

function setBrandLogos() {
  const logoUrl = new URL("frontend/images/ruang_aman_logo.jpeg", ROOT_URL).href;

  document.querySelectorAll("[data-brand-logo]").forEach((logo) => {
    logo.src = logoUrl;
  });
}

function loadBootstrapJS() {
  return new Promise((resolve, reject) => {
    const script = document.createElement("script");

    script.src =
      "https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js";

    script.integrity =
      "sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI";

    script.crossOrigin = "anonymous";
    script.onload = resolve;
    script.onerror = () => reject(
      new Error("Gagal memuat Bootstrap JavaScript.")
    );

    document.body.appendChild(script);
  });
}

async function initLayout() {
  setMetadata();
  loadGlobalStyles();

  try {
    await Promise.all([
      loadComponent("#app-navbar", "frontend/pages/navbar.php"),
      loadComponent("#app-footer", "frontend/pages/footer.php")
    ]);

    setBrandLogos();
    setActiveNavigation();

    await loadBootstrapJS();
  } catch (error) {
    console.error("Layout gagal dimuat:", error);
  }
}

initLayout();
