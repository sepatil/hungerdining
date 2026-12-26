/**
 * Hungerdining Admin JavaScript.
 *
 * @package Hungerdining
 */

(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    // Add a class for admin-specific enhancements.
    document.body.classList.add("hd-admin-ready");

    /**
     * Dashboard recent-recipe search.
     */
    const searchInput = document.getElementById("hd-recipe-dashboard-search");

    const recipeTable = document.querySelector(".hd-recent-table");

    if (!searchInput || !recipeTable) {
      return;
    }

    const recipeRows = recipeTable.querySelectorAll("tbody tr");

    searchInput.addEventListener("input", function () {
      const searchTerm = this.value.trim().toLowerCase();

      recipeRows.forEach(function (row) {
        const rowText = row.textContent.toLowerCase();

        const matches = rowText.includes(searchTerm);

        row.hidden = !matches;
      });
    });
  });
})();
