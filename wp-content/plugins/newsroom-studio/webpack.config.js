/**
 * Extends the default @wordpress/scripts webpack config.
 *
 * The default config auto-detects every block.json under ./src and wires up its
 * `editorScript` / `viewScript` / `style` entries. We additionally register the
 * editorial-empathy sidebar (a plugin, not a block) as its own entry point.
 */
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry() {
		const base =
			typeof defaultConfig.entry === 'function'
				? defaultConfig.entry()
				: defaultConfig.entry;

		return {
			...base,
			'editorial/index': './src/editorial/sidebar.tsx',
		};
	},
};
