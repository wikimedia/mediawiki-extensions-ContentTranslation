const { defineConfig, globalIgnores } = require("eslint/config");
const pluginVue = require("eslint-plugin-vue");
const pluginPrettier = require("eslint-plugin-prettier");
const configPrettier = require("eslint-config-prettier");

module.exports = defineConfig([
  globalIgnores([
    "dist/",
    "build/",
    "storybook-static/",
    "tests/e2e/",
    "**/*.snap.js",
  ]),

  ...pluginVue.configs["flat/recommended"],

  // Same as "plugin:prettier/recommended", with prettier/prettier as a warning
  {
    plugins: { prettier: pluginPrettier },
    rules: {
      ...configPrettier.rules,
      "prettier/prettier": "warn",
      "arrow-body-style": "off",
      "prefer-arrow-callback": "off",
    },
  },

  {
    languageOptions: {
      globals: {
        mw: "writable",
      },
    },
    rules: {
      // Avoid bare strings in templates. In order to be able to internationalize your application,
      // you will need to avoid using plain strings in your templates.
      "vue/no-bare-strings-in-template": "error",
      // This rule disallow a potential typo in your component options
      "vue/no-potential-component-option-typo": "error",
      "vue/no-static-inline-styles": "error",
      "vue/no-unused-properties": "error",
      // Line padding configurations for readability
      "vue/padding-line-between-blocks": "warn",
      "lines-between-class-members": "warn",
      "padding-line-between-statements": [
        "warn",
        { blankLine: "always", prev: "*", next: "return" },
        { blankLine: "always", prev: "*", next: "function" },
        { blankLine: "always", prev: "*", next: "class" },
        { blankLine: "always", prev: "*", next: "multiline-block-like" },
      ],
      "no-console": process.env.NODE_ENV === "production" ? "warn" : "off",
      "no-debugger": process.env.NODE_ENV === "production" ? "error" : "off",
    },
  },
]);
