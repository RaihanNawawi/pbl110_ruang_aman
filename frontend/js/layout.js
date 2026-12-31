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

  "report-form": {
    title: "Formulir Pelaporan | RuangAman",
    description:
      "Isi formulir pelaporan kekerasan secara bertahap."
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

  "manajemen-konten": {
    title: "Manajemen Konten | RuangAman",
    description: "Kelola kategori, status kasus, dan konten RuangAman."
  },

  "form-kategori-kasus": {
    title: "Form Kategori Kasus | RuangAman",
    description: "Tambah atau edit kategori kasus RuangAman."
  },

  "form-status-kasus": {
    title: "Form Status Kasus | RuangAman",
    description: "Tambah atau edit status kasus RuangAman."
  },

  "form-kontak-darurat": {
    title: "Form Kontak Darurat | RuangAman",
    description: "Tambah atau edit kontak layanan RuangAman."
  },

  "form-kategori-edukasi": {
    title: "Form Kategori Edukasi | RuangAman",
    description: "Tambah atau edit kategori artikel edukasi RuangAman."
  },

  "form-edukasi-artikel": {
    title: "Form Artikel Edukasi | RuangAman",
    description: "Tambah atau edit artikel edukasi RuangAman."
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
  const response = await fetch(url, { cache: "no-store" });

  if (!response.ok) {
    throw new Error(`Gagal memuat komponen: ${path}`);
  }

  target.innerHTML = await response.text();
}

function setActiveNavigation() {
  const currentPage = getCurrentPage();
  const currentHash = window.location.hash;
  const navbarRole = document.querySelector(
    "#app-navbar [data-navbar-role]"
  )?.dataset.navbarRole;
  const pageAliases = {
    "detail-edukasi": "edukasi",
    "detail-kontak": "kontak-darurat",
    "berhasil": "report-form",
    "berhasil-identitas": "report-form",
    "detail-pengguna": "manajemen-pengguna",
    "form-pengguna": "manajemen-pengguna"
  };
  const activePage = pageAliases[currentPage] || currentPage;

  document.querySelectorAll("#app-navbar .navbar-animated-link").forEach((link) => {
    const linkPage = new URL(link.href, window.location.href).searchParams.get("page");
    const pelaporNav = link.dataset.pelaporNav;
    const satgasNav = link.dataset.satgasNav;
    const adminNav = link.dataset.adminNav;
    let isActive = linkPage === activePage;

    if (adminNav === "dashboard") {
      isActive =
        navbarRole === "admin" &&
        [
          "dashboard",
          "dashboard-admin",
          "detail-laporan",
          "detail-laporan-admin"
        ].includes(currentPage);
    } else if (adminNav === "users") {
      isActive =
        navbarRole === "admin" &&
        ["manajemen-pengguna", "detail-pengguna", "form-pengguna"].includes(currentPage);
    } else if (adminNav === "content") {
      isActive =
        navbarRole === "admin" &&
        [
          "manajemen-konten",
          "form-kategori-kasus",
          "form-status-kasus",
          "form-kontak-darurat",
          "form-kategori-edukasi",
          "form-edukasi-artikel"
        ].includes(currentPage);
    } else if (adminNav === "profile") {
      isActive =
        navbarRole === "admin" &&
        currentPage === "dashboard-admin" &&
        currentHash === "#profil-pengguna";
    } else if (pelaporNav === "reports") {
      isActive =
        currentPage === "detail-laporan" ||
        (currentPage === "dashboard-pelapor" &&
          (currentHash === "" || currentHash === "#daftar-laporan"));
    } else if (pelaporNav === "profile") {
      isActive =
        currentPage === "dashboard-pelapor" &&
        currentHash === "#profil-pelapor";
    } else if (satgasNav === "cases") {
      isActive =
        navbarRole === "satgas" &&
        [
          "dashboard-satgas",
          "detail-laporan",
          "detail-laporan-satgas",
          "verifikasi-laporan-satgas",
          "hasil-verifikasi-laporan-satgas"
        ].includes(currentPage);
    } else if (satgasNav === "profile") {
      isActive =
        navbarRole === "satgas" &&
        currentPage === "dashboard-satgas" &&
        currentHash === "#profil-pengguna";
    }

    link.classList.toggle("active", isActive);

    if (isActive) {
      link.setAttribute("aria-current", "page");
    } else {
      link.removeAttribute("aria-current");
    }
  });
}

function initializeNavbarInteractions() {
  const showAllNotificationsButton = document.getElementById(
    "lihatSemuaNotifikasi"
  );
  const additionalNotifications = document.getElementById(
    "notifikasiTambahan"
  );

  if (showAllNotificationsButton && additionalNotifications) {
    showAllNotificationsButton.addEventListener("click", () => {
      const isExpanded =
        showAllNotificationsButton.getAttribute("aria-expanded") === "true";
      additionalNotifications.hidden = isExpanded;
      showAllNotificationsButton.setAttribute(
        "aria-expanded",
        String(!isExpanded)
      );
      showAllNotificationsButton.querySelector("span").textContent =
        isExpanded ? "Lihat Semua Notifikasi" : "Tampilkan lebih sedikit";
      showAllNotificationsButton
        .querySelector("i")
        .classList.toggle("fa-chevron-down", isExpanded);
      showAllNotificationsButton
        .querySelector("i")
        .classList.toggle("fa-chevron-up", !isExpanded);

      if (!isExpanded) {
        additionalNotifications.scrollIntoView({ block: "nearest" });
      }
    });
  }

  const userSidebar = document.getElementById("menuPengguna");
  if (userSidebar) {
    userSidebar.addEventListener("click", (event) => {
      if (!(event.target instanceof Element)) {
        return;
      }

      const link = event.target.closest('a[href*="#"]');
      if (link) {
        window.bootstrap.Offcanvas.getOrCreateInstance(userSidebar).hide();
      }
    });
  }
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
    const components = [
      loadComponent("#app-navbar", "frontend/pages/navbar.php")
    ];

    if (document.querySelector("#app-footer")) {
      components.push(loadComponent("#app-footer", "frontend/pages/footer.php"));
    }

    await Promise.all(components);

    setBrandLogos();
    setActiveNavigation();

    await loadBootstrapJS();
    initializeNavbarInteractions();
  } catch (error) {
    console.error("Layout gagal dimuat:", error);
  }
}

initLayout();
