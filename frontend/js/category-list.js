document.querySelectorAll("[data-category-list]").forEach((categoryList) => {
  const searchInput = categoryList.querySelector("[data-category-search]");
  const categories = [...categoryList.querySelectorAll("[data-category-row]")];
  const emptyMessage = categoryList.querySelector("[data-category-empty]");
  const noMatchMessage = categoryList.querySelector("[data-category-no-match]");
  const deleteForms = [...categoryList.querySelectorAll("[data-category-delete]")];

  if (!searchInput || !emptyMessage || (categories.length > 0 && !noMatchMessage)) {
    console.error("Elemen pencarian daftar kategori tidak lengkap.");
    return;
  }

  function filterCategories() {
    const query = searchInput.value.trim().toLowerCase();
    let visibleCategories = 0;

    categories.forEach((category) => {
      const matches = (category.dataset.categorySearch || "").toLowerCase().includes(query);
      category.classList.toggle("d-none", !matches);
      visibleCategories += Number(matches);
    });

    emptyMessage.classList.toggle("d-none", categories.length > 0);
    if (noMatchMessage) {
      noMatchMessage.classList.toggle("d-none", visibleCategories > 0 || categories.length === 0);
    }
  }

  searchInput.addEventListener("input", filterCategories);
  deleteForms.forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!window.confirm("Yakin ingin menghapus kategori ini?")) {
        event.preventDefault();
      }
    });
  });
  filterCategories();
});
