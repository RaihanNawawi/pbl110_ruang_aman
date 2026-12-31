const modeSelect = document.querySelector("[data-hours-mode]");
const rangeFields = document.querySelector("[data-hours-range]");
const customFields = document.querySelector("[data-hours-custom]");

if (modeSelect && rangeFields && customFields) {
  const rangeInputs = [...rangeFields.querySelectorAll("input")];
  const customInput = customFields.querySelector("input");

  function updateHoursFields() {
    const useRange = modeSelect.value === "range";
    const useCustom = modeSelect.value === "custom";

    rangeFields.hidden = !useRange;
    rangeInputs.forEach((input) => {
      input.disabled = !useRange;
      input.required = useRange;
    });

    customFields.hidden = !useCustom;
    if (customInput) {
      customInput.disabled = !useCustom;
    }
  }

  modeSelect.addEventListener("change", updateHoursFields);
  updateHoursFields();
}
