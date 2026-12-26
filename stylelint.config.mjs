import stylisticPlugin from '@stylistic/stylelint-plugin';

export default {
  customSyntax: 'postcss-syntax',
  extends: ['stylelint-config-standard'],
  plugins: [stylisticPlugin],
  rules: {
    'string-no-newline': null,
    'selector-class-pattern': '^[a-z][a-z0-9_-]*$',
    'selector-pseudo-element-no-unknown': [
      true,
      {
        ignorePseudoElements: ['ng-deep'],
      },
    ],
    '@stylistic/indentation': [2, { baseIndentLevel: 0 }],
    '@stylistic/string-quotes': 'double',
    '@stylistic/color-hex-case': 'lower',
    '@stylistic/declaration-colon-space-after': 'always',
    '@stylistic/declaration-colon-space-before': 'never',
    '@stylistic/block-opening-brace-space-before': 'always',
    '@stylistic/block-closing-brace-newline-after': 'always',
  },
};
