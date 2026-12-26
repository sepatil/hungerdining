(function () {
  "use strict";

  function initIngredientsEditor() {
    const editor = document.getElementById("hd-ingredients-editor");

    if (!editor) {
      return;
    }

    const groupsContainer = editor.querySelector("[data-groups]");

    const groupTemplate = document.getElementById(
      "hd-ingredient-group-template",
    );

    const ingredientTemplate = document.getElementById(
      "hd-ingredient-row-template",
    );

    if (!groupsContainer || !groupTemplate || !ingredientTemplate) {
      return;
    }

    const MAX_GROUPS = 20;
    const MAX_INGREDIENTS = 50;

    /**
     * Get all ingredient groups.
     */
    function getGroups() {
      return Array.from(groupsContainer.children).filter(function (item) {
        return item.classList.contains("hd-ingredient-group");
      });
    }

    /**
     * Get ingredient rows belonging to a group.
     */
    function getIngredientRows(group) {
      const container = group.querySelector("[data-ingredient-rows]");

      if (!container) {
        return [];
      }

      return Array.from(container.children).filter(function (item) {
        return item.classList.contains("hd-ingredient-row");
      });
    }

    /**
     * Add a new ingredient row to a group.
     */
    function addIngredientRow(group) {
      if (getIngredientRows(group).length >= MAX_INGREDIENTS) {
        return;
      }

      const container = group.querySelector("[data-ingredient-rows]");

      if (!container) {
        return;
      }

      const row = ingredientTemplate.content.firstElementChild.cloneNode(true);

      container.appendChild(row);

      updateEditor();

      const nameInput = row.querySelector('[data-field="name"]');

      if (nameInput) {
        nameInput.focus();
      }
    }

    /**
     * Add a new ingredient group.
     */
    function addIngredientGroup() {
      const group = groupTemplate.content.firstElementChild.cloneNode(true);

      groupsContainer.appendChild(group);

      addIngredientRow(group);

      updateEditor();

      const groupName = group.querySelector('[data-field="group_name"]');

      if (groupName) {
        groupName.focus();
      }
    }

    /**
     * Update all input names after adding, removing or reordering.
     */
    function updateInputNames() {
      const groups = getGroups();

      groups.forEach(function (group, groupIndex) {
        const groupName = group.querySelector('[data-field="group_name"]');

        if (groupName) {
          groupName.name =
            "hd_ingredient_groups[" + groupIndex + "][group_name]";
        }

        const rows = getIngredientRows(group);

        rows.forEach(function (row, ingredientIndex) {
          const fields = ["name", "quantity", "unit", "notes"];

          fields.forEach(function (field) {
            const input = row.querySelector('[data-field="' + field + '"]');

            if (!input) {
              return;
            }

            input.name =
              "hd_ingredient_groups[" +
              groupIndex +
              "][ingredients][" +
              ingredientIndex +
              "][" +
              field +
              "]";
          });
        });
      });
    }

    /**
     * Enable or disable move buttons according to current positions.
     */
    function updateMoveButtons() {
      const groups = getGroups();

      const addGroupButton = editor.querySelector('[data-action="add-group"]');

      if (addGroupButton) {
        addGroupButton.disabled = groups.length >= MAX_GROUPS;
      }

      groups.forEach(function (group, groupIndex) {
        const addIngredientButton = group.querySelector(
          '[data-action="add-ingredient"]',
        );

        if (addIngredientButton) {
          addIngredientButton.disabled = rows.length >= MAX_INGREDIENTS;
        }

        const moveUp = group.querySelector('[data-action="move-group-up"]');

        const moveDown = group.querySelector('[data-action="move-group-down"]');

        if (moveUp) {
          moveUp.disabled = groupIndex === 0;
        }

        if (moveDown) {
          moveDown.disabled = groupIndex === groups.length - 1;
        }

        const rows = getIngredientRows(group);

        rows.forEach(function (row, ingredientIndex) {
          const rowMoveUp = row.querySelector(
            '[data-action="move-ingredient-up"]',
          );

          const rowMoveDown = row.querySelector(
            '[data-action="move-ingredient-down"]',
          );

          if (rowMoveUp) {
            rowMoveUp.disabled = ingredientIndex === 0;
          }

          if (rowMoveDown) {
            rowMoveDown.disabled = ingredientIndex === rows.length - 1;
          }
        });
      });
    }

    /**
     * Update all editor state.
     */
    function updateEditor() {
      updateInputNames();
      updateMoveButtons();
    }

    /**
     * Move a group up.
     */
    function moveGroupUp(group) {
      const previous = group.previousElementSibling;

      if (!previous) {
        return;
      }

      groupsContainer.insertBefore(group, previous);

      updateEditor();
    }

    /**
     * Move a group down.
     */
    function moveGroupDown(group) {
      const next = group.nextElementSibling;

      if (!next) {
        return;
      }

      groupsContainer.insertBefore(next, group);

      updateEditor();
    }

    /**
     * Move an ingredient up within its group.
     */
    function moveIngredientUp(row, group) {
      const previous = row.previousElementSibling;

      if (!previous || !previous.classList.contains("hd-ingredient-row")) {
        return;
      }

      const container = group.querySelector("[data-ingredient-rows]");

      container.insertBefore(row, previous);

      updateEditor();
    }

    /**
     * Move an ingredient down within its group.
     */
    function moveIngredientDown(row, group) {
      const next = row.nextElementSibling;

      if (!next || !next.classList.contains("hd-ingredient-row")) {
        return;
      }

      const container = group.querySelector("[data-ingredient-rows]");

      container.insertBefore(next, row);

      updateEditor();
    }

    /**
     * Handle all editor button actions.
     */
    editor.addEventListener("click", function (event) {
      const button = event.target.closest("button[data-action]");

      if (!button || !editor.contains(button)) {
        return;
      }

      const action = button.dataset.action;

      const group = button.closest(".hd-ingredient-group");

      const row = button.closest(".hd-ingredient-row");

      switch (action) {
        case "add-group":
          addIngredientGroup();
          break;

        case "add-ingredient":
          if (group) {
            addIngredientRow(group);
          }
          break;

        case "remove-group":
          if (group) {
            group.remove();
            updateEditor();
          }
          break;

        case "remove-ingredient":
          if (row) {
            row.remove();
            updateEditor();
          }
          break;

        case "move-group-up":
          if (group) {
            moveGroupUp(group);
          }
          break;

        case "move-group-down":
          if (group) {
            moveGroupDown(group);
          }
          break;

        case "move-ingredient-up":
          if (row && group) {
            moveIngredientUp(row, group);
          }
          break;

        case "move-ingredient-down":
          if (row && group) {
            moveIngredientDown(row, group);
          }
          break;
      }
    });

    // Set correct field names and button states on initial load.
    updateEditor();
  }

  // Support scripts loaded before or after DOMContentLoaded.
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initIngredientsEditor);
  } else {
    initIngredientsEditor();
  }
})();
