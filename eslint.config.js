'use strict';

const { defineConfig, globalIgnores } = require( 'eslint/config' );
const wikimedia = require( 'eslint-config-wikimedia/flat' );

// Directories with their own config, which other configs don't apply to.
// These were directories with `"root": true` in .eslintrc.json.
const rootDirs = {
	modules: [ 'modules/**', 'tests/qunit/**' ],
	minT: [ 'minT/**' ]
};

module.exports = defineConfig( [
	globalIgnores( [
		'lib/',
		'vendor/',
		// Separate project with its own ESLint config
		'app/',

		// Language files written automatically by TranslateWiki
		'**/i18n/**/*.json',
		'!**/i18n/**/en.json',
		'!**/i18n/**/qqq.json'
	] ),

	{
		ignores: Object.values( rootDirs ).flat(),
		extends: [ wikimedia( 'server', 'mediawiki' ) ]
	},

	{
		files: rootDirs.modules,
		extends: [ wikimedia( 'client', 'jquery', 'mediawiki' ) ],
		languageOptions: {
			globals: {
				ve: 'readonly',
				moment: 'readonly',
				Promise: 'readonly',
				publishErrorCaptcha: 'writable',
				mouseenter: 'writable',
				mouseleave: 'writable',
				enter: 'writable'
			}
		},
		rules: {
			'es-x/no-object-fromentries': 'off',
			'max-len': 'off',
			'no-jquery/no-global-selector': 'off',
			'no-shadow': 'warn',
			'compat/compat': 'warn',
			'es-x/no-resizable-and-growable-arraybuffers': 'off',
			'no-throw-literal': 'warn',
			'no-jquery/no-done-fail': 'warn'
		}
	},
	{
		files: [ 'modules/**/*.vue' ],
		rules: {
			'vue/no-v-text': 'warn'
		}
	},
	{
		files: [ 'tests/qunit/**' ],
		extends: [ wikimedia( 'qunit' ) ]
	},

	{
		files: rootDirs.minT,
		extends: [ wikimedia( 'client', 'jquery', 'mediawiki', 'language/es2019' ) ],
		languageOptions: {
			globals: {
				Ref: 'writable',
				ComputedRef: 'writable'
			}
		},
		rules: {
			'no-implicit-globals': 'off',
			'es-x/no-array-prototype-includes': 'off',
			'es-x/no-async-functions': 'off',
			'es-x/no-object-values': 'off',
			'es-x/no-promise-prototype-finally': 'off'
		}
	}
] );
