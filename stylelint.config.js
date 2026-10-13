export default {
    extends: ['stylelint-config-standard-scss'],
    rules: {
        'no-duplicate-selectors': true,
        'selector-class-pattern': '^[a-z][a-z0-9]*(-{1,2}[a-z0-9]+)*$',
        // Sass globals are required by the current Bootstrap 5.3 import workflow.
        'scss/no-global-function-names': null,
    },
};
