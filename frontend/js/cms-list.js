const listConfigs = [
  {
    listSelector: "[data-category-list]",
    searchSelector: "[data-category-search]",
    rowSelector: "[data-category-row]",
    emptySelector: "[data-category-empty]",
    noMatchSelector: "[data-category-no-match]",
    searchValue: (row) => row.dataset.categorySearch || "",
    deleteSelector: "[data-category-delete]",
    confirmation: "Yakin ingin menghapus kategori ini?"
  },
  {
    listSelector: "[data-status-list]",
    searchSelector: "[data-status-search]",
    rowSelector: "[data-status-row]",
    emptySelector: "[data-status-empty]",
    noMatchSelector: "[data-status-no-match]",
    searchValue: (row) => row.dataset.statusSearch || "",
    deleteSelector: "[data-status-delete]",
    confirmation: "Yakin ingin menghapus status ini?"
  },
  {
    listSelector: "[data-contact-list]",
    searchSelector: "[data-contact-search]",
    rowSelector: "[data-contact-row]",
    emptySelector: "[data-contact-empty]",
    noMatchSelector: "[data-contact-no-match]",
    searchValue: (row) => row.dataset.contactSearch || "",
    deleteSelector: "[data-contact-delete]",
    confirmation: "Yakin ingin menghapus kontak ini?"
  },
  {
    listSelector: "[data-education-category-list]",
    searchSelector: "[data-education-category-search]",
    rowSelector: "[data-education-category-row]",
    emptySelector: "[data-education-category-empty]",
    noMatchSelector: "[data-education-category-no-match]",
    searchValue: (row) => row.dataset.educationCategorySearch || "",
    deleteSelector: "[data-education-category-delete]",
    confirmation: "Yakin ingin menghapus kategori edukasi ini?"
  },
  {
    listSelector: "[data-education-content-list]",
    searchSelector: "[data-education-content-search]",
    rowSelector: "[data-education-content-row]",
    emptySelector: "[data-education-content-empty]",
    noMatchSelector: "[data-education-content-no-match]",
    searchValue: (row) => row.dataset.educationContentSearch || "",
    deleteSelector: "[data-education-content-delete]",
    confirmation: "Yakin ingin menghapus artikel edukasi ini?"
  }
];

document.querySelectorAll("[data-cms-tab]").forEach((tab) => {
  tab.addEventListener("click", () => {
    const url = new URL(window.location.href);
    url.searchParams.set("tab", tab.dataset.cmsTab);
    window.history.replaceState(null, "", url);
  });
});

listConfigs.forEach((config) => {
  document.querySelectorAll(config.listSelector).forEach((list) => {
    const searchInput = list.querySelector(config.searchSelector);
    const rows = [...list.querySelectorAll(config.rowSelector)];
    const emptyMessage = list.querySelector(config.emptySelector);
    const noMatchMessage = list.querySelector(config.noMatchSelector);
    const deleteForms = [...list.querySelectorAll(config.deleteSelector)];

    if (!searchInput || !emptyMessage || (rows.length > 0 && !noMatchMessage)) {
      console.error("Elemen pencarian daftar CMS tidak lengkap.");
      return;
    }

    function filterRows() {
      const query = searchInput.value.trim().toLowerCase();
      let visibleRows = 0;

      rows.forEach((row) => {
        const matches = config.searchValue(row).toLowerCase().includes(query);
        row.classList.toggle("d-none", !matches);
        visibleRows += Number(matches);
      });

      emptyMessage.classList.toggle("d-none", rows.length > 0);
      if (noMatchMessage) {
        noMatchMessage.classList.toggle("d-none", visibleRows > 0 || rows.length === 0);
      }
    }

    searchInput.addEventListener("input", filterRows);
    deleteForms.forEach((form) => {
      form.addEventListener("submit", (event) => {
        if (!window.confirm(config.confirmation)) {
          event.preventDefault();
        }
      });
    });
    filterRows();
  });
});
