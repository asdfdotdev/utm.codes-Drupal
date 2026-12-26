import js from '@eslint/js';

export default [
  {
    ignores: ['node_modules', 'dist'],
  },
  {
    files: ['./assets/js/**/*.js'],
    languageOptions: {
      ecmaVersion: 2021,
      sourceType: 'module',
      globals: {
        Drupal: 'readonly',
        drupalSettings: 'readonly',
        jQuery: 'readonly',
        once: 'readonly',
        browser: true,
        console: 'readonly',
      },
    },
    rules: {
      ...js.configs.recommended.rules,
      'indent': ['error', 2],
      'linebreak-style': ['error', 'unix'],
      'quotes': ['error', 'single'],
      'semi': ['error', 'always'],
    },
  },
];
