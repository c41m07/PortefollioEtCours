import js from '@eslint/js';
import globals from 'globals';

export default [
    {
        files: ['assets/**/*.js'],
        ...js.configs.recommended,
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: globals.browser,
        },
        rules: {
            ...js.configs.recommended.rules,
            curly: ['error', 'all'],
            eqeqeq: 'error',
            'no-console': 'error',
        },
    },
];
