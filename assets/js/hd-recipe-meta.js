document.addEventListener("DOMContentLoaded", function () {
  const prepTime = document.getElementById("hd_prep_time");
  const cookTime = document.getElementById("hd_cook_time");
  const totalTime = document.getElementById("hd_total_time");

  // Stop when the Recipe Details panel is not present.
  if (!prepTime || !cookTime || !totalTime) {
    return;
  }

  /**
   * Calculate recipe total time.
   */
  function calculateTotalTime() {
    const prepValue = prepTime.value.trim();
    const cookValue = cookTime.value.trim();

    // Keep the total field empty when both inputs are empty.
    if (prepValue === "" && cookValue === "") {
      totalTime.value = "";
      return;
    }

    const prep = prepValue === "" ? 0 : Number(prepValue);
    const cook = cookValue === "" ? 0 : Number(cookValue);

    // Ignore invalid or negative values.
    if (
      !Number.isInteger(prep) ||
      !Number.isInteger(cook) ||
      prep < 0 ||
      cook < 0
    ) {
      totalTime.value = "";
      return;
    }

    totalTime.value = prep + cook;
  }

  // Recalculate whenever either time field changes.
  prepTime.addEventListener("input", calculateTotalTime);
  cookTime.addEventListener("input", calculateTotalTime);

  // Calculate the initial value when the editor opens.
  calculateTotalTime();
});
