const form = document.getElementById("report-form");

if (form) {
  const steps = [...form.querySelectorAll("[data-form-step]")];
  const indicators = [...document.querySelectorAll("[data-step-indicator]")];
  const stepStatus = document.getElementById("current-step-status");
  const identityFields = document.getElementById("identity-fields");
  const anonymousMessage = document.getElementById("anonymous-message");
  const reporterName = document.getElementById("reporter-name");
  const identityNumber = document.getElementById("identity-number");
  const reporterEmail = document.getElementById("reporter-email");
  const identityPdfNotice = document.querySelector("[data-identified-pdf-notice]");
  const otherCategoryWrapper = document.getElementById("other-category-wrapper");
  const otherCategory = document.getElementById("other-category");
  const concernLevel = document.getElementById("concern-level");
  const concernLevelDescription = document.getElementById("concern-level-description");
  const fileInput = document.getElementById("evidence-files");
  const fileList = document.getElementById("evidence-file-list");
  const stepNames = ["Data Diri", "Detail Kejadian", "Pelaku & Bukti", "Konfirmasi"];
  let currentStep = 0;

  function selectedValue(name) {
    return form.querySelector(`[name="${name}"]:checked`)?.value || "";
  }

  function updateIdentityFields() {
    const identified = selectedValue("report_mode") === "identified";

    identityFields.hidden = !identified;
    anonymousMessage.hidden = identified || !selectedValue("report_mode");
    reporterName.disabled = !identified;
    reporterName.required = identified;
    identityNumber.disabled = !identified;
    reporterEmail.disabled = !identified;
    identityPdfNotice.hidden = !identified;
  }

  function updateOtherCategory() {
    const isOther = selectedValue("perpetrator_category") === "Lainnya";

    otherCategoryWrapper.hidden = !isOther;
    otherCategory.disabled = !isOther;
    otherCategory.required = isOther;
  }

  function updateConcernLevelDescription() {
    const option = concernLevel.selectedOptions[0];
    concernLevelDescription.textContent = option?.dataset.description
      || "Pilih tingkat yang menggambarkan urgensi dan kebutuhan pertolongan Anda.";
  }

  function valueForSummary(name) {
    const control = form.elements.namedItem(name);

    if (control instanceof RadioNodeList) {
      return control.value;
    }

    if (control instanceof HTMLSelectElement) {
      return control.selectedOptions[0]?.textContent.trim() || "";
    }

    return control?.value?.trim() || "";
  }

  function updateSummary() {
    const identified = selectedValue("report_mode") === "identified";
    document.querySelectorAll("[data-identity-summary-label], [data-identity-summary-value]")
      .forEach((element) => {
        element.hidden = !identified;
      });
    document.querySelectorAll("[data-anonymous-summary-label], [data-anonymous-summary-value]")
      .forEach((element) => {
        element.hidden = identified;
      });

    const summaryValues = {
      report_mode: identified ? "Teridentifikasi" : selectedValue("report_mode") ? "Anonim" : "",
      reporter_name: identified ? valueForSummary("reporter_name") : "",
      identity_number: identified ? valueForSummary("identity_number") : "",
      email: identified ? valueForSummary("email") : "",
      category: selectedValue("category"),
      incident_date: valueForSummary("incident_date"),
      location: valueForSummary("location"),
      chronology: valueForSummary("chronology"),
      perpetrator_category: selectedValue("perpetrator_category"),
      perpetrator_description: valueForSummary("perpetrator_description"),
      concern_level: valueForSummary("concern_level"),
      evidences: [...fileInput.files].map((file) => file.name).join(", "),
    };

    if (summaryValues.perpetrator_category === "Lainnya" && otherCategory.value.trim()) {
      summaryValues.perpetrator_category += `: ${otherCategory.value.trim()}`;
    }

    if (summaryValues.incident_date) {
      summaryValues.incident_date = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "long",
        timeZone: "UTC",
      }).format(new Date(`${summaryValues.incident_date}T00:00:00Z`));
    }

    if (summaryValues.concern_level) {
      const urgency = form.elements.namedItem("concern_level");
      summaryValues.concern_level = urgency.selectedOptions[0].textContent;
    }

    if (!summaryValues.evidences) {
      summaryValues.evidences = "Belum ada bukti pendukung.";
    }

    Object.entries(summaryValues).forEach(([name, value]) => {
      const output = form.querySelector(`[data-summary="${name}"]`);
      output.textContent = value || "-";
    });

    fileList.textContent = fileInput.files.length
      ? [...fileInput.files].map((file) => file.name).join(", ")
      : "Belum ada file dipilih.";
  }

  function renderStep() {
    steps.forEach((step, index) => {
      step.hidden = index !== currentStep;
    });

    indicators.forEach((indicator, index) => {
      const number = indicator.querySelector("[data-step-number]");
      const isCurrent = index === currentStep;
      const isComplete = index < currentStep;

      indicator.classList.toggle("active", isCurrent);
      indicator.classList.toggle("bg-success-subtle", isComplete);
      indicator.classList.toggle("text-success-emphasis", isComplete);
      indicator.classList.toggle("bg-body-tertiary", !isCurrent && !isComplete);
      indicator.classList.toggle("text-body", !isCurrent && !isComplete);

      if (isCurrent) {
        indicator.setAttribute("aria-current", "step");
      } else {
        indicator.removeAttribute("aria-current");
      }

      number.className = isCurrent
        ? "badge rounded-pill bg-white text-primary"
        : isComplete
          ? "badge rounded-pill text-bg-success"
          : "badge rounded-pill text-bg-light";
      number.textContent = isComplete ? "✓" : String(index + 1);
    });

    stepStatus.textContent = `Tahap ${currentStep + 1} dari ${steps.length}: ${stepNames[currentStep]}`;
    updateSummary();
  }

  function validateStep(stepIndex) {
    const requiredFields = [...steps[stepIndex].querySelectorAll("input, select, textarea")]
      .filter((field) => field.required && !field.disabled);

    for (const field of requiredFields) {
      if (!field.reportValidity()) {
        return false;
      }
    }

    return true;
  }

  function validateCurrentStep() {
    return validateStep(currentStep);
  }

  form.addEventListener("change", (event) => {
    if (event.target.name === "report_mode") {
      updateIdentityFields();
    }
    if (event.target.name === "perpetrator_category") {
      updateOtherCategory();
    }
    if (event.target.name === "concern_level") {
      updateConcernLevelDescription();
    }
    updateSummary();
  });

  form.addEventListener("input", updateSummary);

  form.addEventListener("click", (event) => {
    const nextButton = event.target.closest("[data-next-step]");
    const previousButton = event.target.closest("[data-previous-step]");

    if (nextButton && validateCurrentStep()) {
      currentStep = Math.min(currentStep + 1, steps.length - 1);
      renderStep();
    } else if (previousButton) {
      currentStep = Math.max(currentStep - 1, 0);
      renderStep();
    }
  });

  form.addEventListener("submit", (event) => {
    if (currentStep < steps.length - 1) {
      event.preventDefault();
      if (validateCurrentStep()) {
        currentStep += 1;
        renderStep();
      }
      return;
    }

    for (let index = 0; index < steps.length; index += 1) {
      const fields = [...steps[index].querySelectorAll("input, select, textarea")]
        .filter((field) => field.required && !field.disabled);

      if (fields.some((field) => !field.checkValidity())) {
        event.preventDefault();
        currentStep = index;
        renderStep();
        validateStep(index);
        return;
      }
    }
  });

  updateIdentityFields();
  updateOtherCategory();
  updateConcernLevelDescription();
  renderStep();
}
