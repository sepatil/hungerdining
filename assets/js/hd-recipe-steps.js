(function () {
  "use strict";

  function initRecipeStepsEditor() {
    const editor = document.getElementById("hd-recipe-steps-editor");

    if (!editor) {
      return;
    }

    const stepsContainer = editor.querySelector("[data-steps]");

    const stepTemplate = document.getElementById("hd-recipe-step-template");

    const MAX_STEPS = 50;

    if (!stepsContainer || !stepTemplate) {
      return;
    }

    /**
     * Get all cooking step elements.
     */
    function getSteps() {
      return Array.from(stepsContainer.children).filter(function (step) {
        return step.classList.contains("hd-recipe-step");
      });
    }

    /**
     * Add a new cooking step.
     */
    function addStep() {
      if (getSteps().length >= MAX_STEPS) {
        return;
      }

      const step = stepTemplate.content.firstElementChild.cloneNode(true);

      stepsContainer.appendChild(step);

      updateEditor();

      const titleInput = step.querySelector('[data-field="title"]');

      if (titleInput) {
        titleInput.focus();
      }
    }

    /**
     * Update all input names and step numbers.
     */
    function updateStepIndexes() {
      const steps = getSteps();

      steps.forEach(function (step, index) {
        const fields = ["title", "description", "image_id", "timer_minutes"];

        fields.forEach(function (field) {
          const input = step.querySelector('[data-field="' + field + '"]');

          if (!input) {
            return;
          }

          input.name = "hd_recipe_steps[" + index + "][" + field + "]";
        });

        const number = step.querySelector("[data-step-number]");

        if (number) {
          number.textContent = "Step " + (index + 1);
        }
      });
    }

    /**
     * Enable or disable reorder buttons.
     */
    function updateMoveButtons() {
      const steps = getSteps();

      const addButton = editor.querySelector('[data-action="add-step"]');

      if (addButton) {
        addButton.disabled = steps.length >= MAX_STEPS;
      }

      steps.forEach(function (step, index) {
        const moveUp = step.querySelector('[data-action="move-step-up"]');

        const moveDown = step.querySelector('[data-action="move-step-down"]');

        if (moveUp) {
          moveUp.disabled = index === 0;
        }

        if (moveDown) {
          moveDown.disabled = index === steps.length - 1;
        }
      });
    }

    /**
     * Update the complete editor.
     */
    function updateEditor() {
      updateStepIndexes();
      updateMoveButtons();
    }

    /**
     * Move a step up.
     */
    function moveStepUp(step) {
      const previous = step.previousElementSibling;

      if (!previous || !previous.classList.contains("hd-recipe-step")) {
        return;
      }

      stepsContainer.insertBefore(step, previous);

      updateEditor();
    }

    /**
     * Move a step down.
     */
    function moveStepDown(step) {
      const next = step.nextElementSibling;

      if (!next || !next.classList.contains("hd-recipe-step")) {
        return;
      }

      stepsContainer.insertBefore(next, step);

      updateEditor();
    }

    /**
     * Open WordPress Media Library for a step image.
     */
    function chooseStepImage(step) {
      if (typeof wp === "undefined" || !wp.media) {
        window.alert(
          "WordPress Media Library is not available. Please reload the editor.",
        );
        return;
      }

      const imageInput = step.querySelector('[data-field="image_id"]');

      const preview = step.querySelector("[data-image-preview]");

      const placeholder = step.querySelector("[data-image-placeholder]");

      if (!imageInput || !preview) {
        return;
      }

      const mediaFrame = wp.media({
        title: "Select Step Image",

        button: {
          text: "Use This Image",
        },

        library: {
          type: "image",
        },

        multiple: false,
      });

      mediaFrame.on("select", function () {
        const selection = mediaFrame.state().get("selection").first();

        if (!selection) {
          return;
        }

        const attachment = selection.toJSON();

        imageInput.value = attachment.id;

        let imageUrl = attachment.url;

        if (attachment.sizes && attachment.sizes.thumbnail) {
          imageUrl = attachment.sizes.thumbnail.url;
        }

        preview.src = imageUrl;
        preview.hidden = false;

        if (placeholder) {
          placeholder.hidden = true;
        }
      });

      mediaFrame.open();
    }

    /**
     * Remove the selected image from a step.
     */
    function removeStepImage(step) {
      const imageInput = step.querySelector('[data-field="image_id"]');

      const preview = step.querySelector("[data-image-preview]");

      const placeholder = step.querySelector("[data-image-placeholder]");

      if (imageInput) {
        imageInput.value = "0";
      }

      if (preview) {
        preview.src = "";
        preview.hidden = true;
      }

      if (placeholder) {
        placeholder.hidden = false;
      }
    }

    /**
     * Handle editor actions through event delegation.
     */
    editor.addEventListener("click", function (event) {
      const button = event.target.closest("button[data-action]");

      if (!button || !editor.contains(button)) {
        return;
      }

      event.preventDefault();

      const action = button.dataset.action;

      const step = button.closest(".hd-recipe-step");

      switch (action) {
        case "add-step":
          addStep();
          break;

        case "remove-step":
          if (step) {
            step.remove();
            updateEditor();
          }
          break;

        case "move-step-up":
          if (step) {
            moveStepUp(step);
          }
          break;

        case "move-step-down":
          if (step) {
            moveStepDown(step);
          }
          break;

        case "choose-image":
          if (step) {
            chooseStepImage(step);
          }
          break;

        case "remove-image":
          if (step) {
            removeStepImage(step);
          }
          break;
      }
    });

    // Set initial indexes and button states.
    updateEditor();
  }

  /**
   * Initialize when the document is ready.
   */
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initRecipeStepsEditor);
  } else {
    initRecipeStepsEditor();
  }
})();
