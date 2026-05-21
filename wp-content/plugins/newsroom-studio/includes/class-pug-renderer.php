<?php
/**
 * Server-side Pug rendering via Phug (pug-php/pug).
 *
 * The block render callbacks build a view model from block attributes and hand
 * it to this service, which renders a `.pug` template *inside the WordPress PHP
 * rendering lifecycle* — no headless tier. Compiled templates are cached to the
 * uploads directory so repeated renders are cheap (the VIP performance angle).
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Pug_Renderer {

	private static ?Pug_Renderer $instance = null;

	private ?\Pug\Pug $pug = null;

	private bool $available;

	private function __construct() {
		$this->available = class_exists( '\Pug\Pug' );

		if ( ! $this->available ) {
			return;
		}

		$options = array(
			'basedir'       => NEWSROOM_STUDIO_PATH . 'templates/pug',
			'upToDateCheck' => true, // Recompile on template change. Production: false + pre-warmed cache.
		);

		$cache = $this->cache_dir();
		if ( null !== $cache ) {
			$options['cache'] = $cache;
		}

		$this->pug = new \Pug\Pug( $options );
	}

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Render a block template with a view model.
	 *
	 * @param string              $template Template name (without extension).
	 * @param array<string,mixed> $data     View model.
	 * @return string Rendered HTML (output already escaped within the template).
	 */
	public function render( string $template, array $data = array() ): string {
		if ( ! $this->available || null === $this->pug ) {
			return '<!-- Newsroom Studio: Pug engine unavailable; run `composer install` in the plugin directory. -->';
		}

		$file = NEWSROOM_STUDIO_PATH . 'templates/pug/' . $template . '.pug';

		return $this->pug->renderFile( $file, $data );
	}

	/**
	 * Convert a serialised HTML attribute string (e.g. from
	 * get_block_wrapper_attributes()) into an associative array for Pug's
	 * `&attributes()`. Values are entity-decoded so Phug re-escapes from raw,
	 * avoiding any double-encoding.
	 *
	 * @param string $html_attributes e.g. `class="foo" id="bar"`.
	 * @return array<string,string>
	 */
	public static function attributes_to_array( string $html_attributes ): array {
		$attrs = array();

		if ( preg_match_all( '/([a-zA-Z_:][a-zA-Z0-9_:.\-]*)\s*=\s*"([^"]*)"/', $html_attributes, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $pair ) {
				$attrs[ $pair[1] ] = html_entity_decode( $pair[2], ENT_QUOTES, 'UTF-8' );
			}
		}

		return $attrs;
	}

	/**
	 * Writable cache directory for compiled templates, or null if unavailable.
	 */
	private function cache_dir(): ?string {
		$uploads = wp_upload_dir();

		if ( ! empty( $uploads['error'] ) ) {
			return null;
		}

		$dir = trailingslashit( $uploads['basedir'] ) . 'newsroom-pug-cache';

		if ( ! wp_mkdir_p( $dir ) ) {
			return null;
		}

		return is_writable( $dir ) ? $dir : null;
	}
}
