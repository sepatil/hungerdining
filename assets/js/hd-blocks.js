/**
 * Hungerdining Gutenberg Blocks.
 *
 * @package Hungerdining
 */

(function (wp) {
  "use strict";

  const registerBlockType = wp.blocks.registerBlockType;
  const createElement = wp.element.createElement;
  const Fragment = wp.element.Fragment;

  const InspectorControls = wp.blockEditor.InspectorControls;

  const {
    PanelBody,
    RangeControl,
    SelectControl,
    TextControl,
    ToggleControl,
    Notice,
  } = wp.components;

  const ServerSideRender = wp.serverSideRender;
  const __ = wp.i18n.__;

  /**
   * Create server-rendered editor preview.
   *
   * The PHP renderer supplies the same markup used on the frontend.
   */
  function recipePreview(blockName, attributes) {
    if (!ServerSideRender) {
      return createElement(
        Notice,
        {
          status: "warning",
          isDismissible: false,
        },
        __("Recipe preview is not available in this editor.", "hungerdining"),
      );
    }

    return createElement(ServerSideRender, {
      block: blockName,
      attributes: attributes,
    });
  }

  /*
   * -----------------------------------------------------
   * BLOCK 1: RECIPE GRID
   * -----------------------------------------------------
   */

  registerBlockType("hungerdining/recipe-grid", {
    title: __("Hungerdining Recipe Grid", "hungerdining"),

    description: __(
      "Display a responsive grid of Hungerdining recipes.",
      "hungerdining",
    ),

    icon: "food",

    category: "widgets",

    attributes: {
      limit: {
        type: "integer",
        default: 6,
      },
      columns: {
        type: "integer",
        default: 3,
      },
      category: {
        type: "string",
        default: "",
      },
      cuisine: {
        type: "string",
        default: "",
      },
      tag: {
        type: "string",
        default: "",
      },
      orderby: {
        type: "string",
        default: "date",
      },
      order: {
        type: "string",
        default: "DESC",
      },
    },

    edit: function (props) {
      const attributes = props.attributes;
      const setAttributes = props.setAttributes;

      return createElement(
        Fragment,
        null,

        /*
         * Sidebar settings.
         */
        createElement(
          InspectorControls,
          null,

          createElement(
            PanelBody,
            {
              title: __("Recipe Grid Settings", "hungerdining"),
              initialOpen: true,
            },

            createElement(RangeControl, {
              label: __("Number of Recipes", "hungerdining"),
              value: attributes.limit,
              onChange: function (value) {
                setAttributes({ limit: value || 1 });
              },
              min: 1,
              max: 24,
            }),

            createElement(RangeControl, {
              label: __("Number of Columns", "hungerdining"),
              value: attributes.columns,
              onChange: function (value) {
                setAttributes({ columns: value || 1 });
              },
              min: 1,
              max: 4,
            }),

            createElement(TextControl, {
              label: __("Category Slug", "hungerdining"),
              help: __("Example: dinner or breakfast", "hungerdining"),
              value: attributes.category,
              onChange: function (value) {
                setAttributes({ category: value });
              },
            }),

            createElement(TextControl, {
              label: __("Cuisine Slug", "hungerdining"),
              help: __("Example: indian or italian", "hungerdining"),
              value: attributes.cuisine,
              onChange: function (value) {
                setAttributes({ cuisine: value });
              },
            }),

            createElement(TextControl, {
              label: __("Recipe Tag Slug", "hungerdining"),
              help: __("Example: vegetarian or spicy", "hungerdining"),
              value: attributes.tag,
              onChange: function (value) {
                setAttributes({ tag: value });
              },
            }),

            createElement(SelectControl, {
              label: __("Order By", "hungerdining"),
              value: attributes.orderby,
              options: [
                {
                  label: __("Date", "hungerdining"),
                  value: "date",
                },
                {
                  label: __("Title", "hungerdining"),
                  value: "title",
                },
                {
                  label: __("Last Modified", "hungerdining"),
                  value: "modified",
                },
                {
                  label: __("Menu Order", "hungerdining"),
                  value: "menu_order",
                },
                {
                  label: __("Random", "hungerdining"),
                  value: "rand",
                },
              ],
              onChange: function (value) {
                setAttributes({ orderby: value });
              },
            }),

            createElement(SelectControl, {
              label: __("Sort Direction", "hungerdining"),
              value: attributes.order,
              options: [
                {
                  label: __("Newest / Descending", "hungerdining"),
                  value: "DESC",
                },
                {
                  label: __("Oldest / Ascending", "hungerdining"),
                  value: "ASC",
                },
              ],
              onChange: function (value) {
                setAttributes({ order: value });
              },
            }),
          ),
        ),

        /*
         * Block preview.
         */
        createElement(
          "div",
          {
            className: "hd-block-editor-preview",
          },

          recipePreview("hungerdining/recipe-grid", attributes),
        ),
      );
    },

    save: function () {
      return null;
    },
  });

  /*
   * -----------------------------------------------------
   * BLOCK 2: SINGLE RECIPE CARD
   * -----------------------------------------------------
   */

  registerBlockType("hungerdining/recipe-card", {
    title: __("Hungerdining Recipe Card", "hungerdining"),

    description: __("Display one selected recipe card.", "hungerdining"),

    icon: "food",

    category: "widgets",

    attributes: {
      recipeId: {
        type: "integer",
        default: 0,
      },
    },

    edit: function (props) {
      const attributes = props.attributes;
      const setAttributes = props.setAttributes;

      return createElement(
        Fragment,
        null,

        createElement(
          InspectorControls,
          null,

          createElement(
            PanelBody,
            {
              title: __("Recipe Selection", "hungerdining"),
              initialOpen: true,
            },

            createElement(TextControl, {
              label: __("Recipe Post ID", "hungerdining"),
              type: "number",
              min: 1,
              value: attributes.recipeId || "",
              help: __(
                "Enter the WordPress post ID of a published recipe.",
                "hungerdining",
              ),
              onChange: function (value) {
                const recipeId = parseInt(value, 10);

                setAttributes({
                  recipeId:
                    Number.isFinite(recipeId) && recipeId > 0 ? recipeId : 0,
                });
              },
            }),
          ),
        ),

        createElement(
          "div",
          {
            className: "hd-block-editor-preview",
          },

          recipePreview("hungerdining/recipe-card", attributes),
        ),
      );
    },

    save: function () {
      return null;
    },
  });

  /*
   * -----------------------------------------------------
   * BLOCK 3: RECIPE CATEGORIES
   * -----------------------------------------------------
   */

  registerBlockType("hungerdining/recipe-categories", {
    title: __("Hungerdining Recipe Categories", "hungerdining"),

    description: __(
      "Display links to recipe categories, cuisines or tags.",
      "hungerdining",
    ),

    icon: "category",

    category: "widgets",

    attributes: {
      taxonomy: {
        type: "string",
        default: "hd_recipe_category",
      },
      showCount: {
        type: "boolean",
        default: false,
      },
      hideEmpty: {
        type: "boolean",
        default: true,
      },
    },

    edit: function (props) {
      const attributes = props.attributes;
      const setAttributes = props.setAttributes;

      return createElement(
        Fragment,
        null,

        createElement(
          InspectorControls,
          null,

          createElement(
            PanelBody,
            {
              title: __("Taxonomy List Settings", "hungerdining"),
              initialOpen: true,
            },

            createElement(SelectControl, {
              label: __("Display Type", "hungerdining"),
              value: attributes.taxonomy,
              options: [
                {
                  label: __("Recipe Categories", "hungerdining"),
                  value: "hd_recipe_category",
                },
                {
                  label: __("Cuisines", "hungerdining"),
                  value: "hd_cuisine",
                },
                {
                  label: __("Recipe Tags", "hungerdining"),
                  value: "hd_recipe_tag",
                },
              ],
              onChange: function (value) {
                setAttributes({ taxonomy: value });
              },
            }),

            createElement(ToggleControl, {
              label: __("Show Recipe Counts", "hungerdining"),
              checked: attributes.showCount,
              onChange: function (value) {
                setAttributes({ showCount: value });
              },
            }),

            createElement(ToggleControl, {
              label: __("Hide Empty Terms", "hungerdining"),
              checked: attributes.hideEmpty,
              onChange: function (value) {
                setAttributes({ hideEmpty: value });
              },
            }),
          ),
        ),

        createElement(
          "div",
          {
            className: "hd-block-editor-preview",
          },

          recipePreview("hungerdining/recipe-categories", attributes),
        ),
      );
    },

    save: function () {
      return null;
    },
  });
})(window.wp);
