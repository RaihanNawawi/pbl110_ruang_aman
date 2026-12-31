document.querySelectorAll("[data-user-list]").forEach((userList) => {
  const searchInput = userList.querySelector("[data-user-search]");
  const users = [...userList.querySelectorAll("[data-user-row]")];
  const emptyMessage = userList.querySelector("[data-user-empty]");

  if (!searchInput || !emptyMessage) {
    console.error("Elemen pencarian daftar pengguna tidak lengkap.");
    return;
  }

  function filterUsers() {
    const query = searchInput.value.trim().toLowerCase();
    let visibleUsers = 0;

    users.forEach((user) => {
      const matches = (user.dataset.userSearch || "").toLowerCase().includes(query);
      user.classList.toggle("d-none", !matches);
      visibleUsers += Number(matches);
    });

    emptyMessage.classList.toggle("d-none", visibleUsers > 0);
  }

  searchInput.addEventListener("input", filterUsers);
  filterUsers();
});
