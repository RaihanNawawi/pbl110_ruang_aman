const downloadButton = document.querySelector("[data-success-download]");
const trackButton = document.querySelector("[data-success-track]");

if (downloadButton && trackButton) {
  downloadButton.addEventListener("click", () => {
    trackButton.disabled = false;
  });

  trackButton.addEventListener("click", () => {
    if (!trackButton.disabled) {
      window.location.assign("?page=detail-laporan");
    }
  });
}
