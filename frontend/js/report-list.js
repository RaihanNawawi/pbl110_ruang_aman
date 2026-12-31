document.querySelectorAll("[data-report-list]").forEach((reportList) => {
  const searchInput = reportList.querySelector("[data-report-search]");
  const statusFilter = reportList.querySelector("[data-report-status]");
  const categoryFilter = reportList.querySelector("[data-report-category]");
  const urgencyFilter = reportList.querySelector("[data-report-urgency]");
  const reports = [...reportList.querySelectorAll("[data-report-card]")];
  const emptyMessage = reportList.querySelector("[data-report-empty]");
  const applyButton = reportList.querySelector("[data-report-apply]");
  const resetButton = reportList.querySelector("[data-report-reset]");
  const deleteForms = [...reportList.querySelectorAll("[data-report-delete]")];

  deleteForms.forEach((form) => {
    form.addEventListener("submit", (event) => {
      const ticket = form.dataset.reportTicket || "ini";
      const confirmation = `Yakin ingin menghapus laporan ${ticket}? Laporan, bukti, pesan, penugasan, dan riwayat verifikasi akan dihapus permanen.`;
      if (!window.confirm(confirmation)) {
        event.preventDefault();
      }
    });
  });

  if (!searchInput || !statusFilter || !categoryFilter || !urgencyFilter || !emptyMessage || !applyButton || !resetButton) {
    console.error("Elemen pencarian dan filter daftar laporan tidak lengkap.");
    return;
  }

  function filterReports() {
    const query = searchInput.value.trim().toLowerCase();
    const status = statusFilter.value;
    const category = categoryFilter.value;
    const urgency = urgencyFilter.value;
    let visibleReports = 0;

    reports.forEach((report) => {
      const matches = (!query || report.dataset.ticket.toLowerCase().includes(query))
        && (!status || report.dataset.status === status)
        && (!category || report.dataset.category === category)
        && (!urgency || report.dataset.urgency === urgency);

      report.classList.toggle("d-none", !matches);
      visibleReports += Number(matches);
    });

    emptyMessage.classList.toggle("d-none", visibleReports > 0);
  }

  applyButton.addEventListener("click", filterReports);
  resetButton.addEventListener("click", () => {
    statusFilter.value = "";
    categoryFilter.value = "";
    urgencyFilter.value = "";
    filterReports();
  });
  searchInput.addEventListener("input", filterReports);
});
