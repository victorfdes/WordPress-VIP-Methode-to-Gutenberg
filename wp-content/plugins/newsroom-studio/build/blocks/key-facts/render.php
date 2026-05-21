<?php
/**
 * Server render for newsroom/key-facts — builds a view model and renders it via
 * a Pug template (server-side, in the WordPress render lifecycle).
 *
 * @var array $attributes Block attributes.
 *
 * @package NewsroomStudio
 */

$heading = isset( $attributes['heading'] ) ? (string) $attributes['heading'] : '';
$variant = isset( $attributes['variant'] ) ? (string) $attributes['variant'] : 'at-a-glance';
$facts   = isset( $attributes['facts'] ) && is_array( $attributes['facts'] ) ? $attributes['facts'] : array();

$facts = array_values(
	array_filter(
		$facts,
		static function ( $fact ): bool {
			return '' !== trim( wp_strip_all_tags( (string) $fact ) );
		}
	)
);

if ( '' === trim( wp_strip_all_tags( $heading ) ) && empty( $facts ) ) {
	return;
}

$wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'nrs-key-facts is-variant-' . sanitize_html_class( $variant ),
	)
);

$data = array(
	'attrs'   => \NewsroomStudio\Pug_Renderer::attributes_to_array( $wrapper ),
	'heading' => wp_kses_post( $heading ),
	'facts'   => array_map( static fn( $fact ) => wp_kses_post( (string) $fact ), $facts ),
);

// Output is escaped within the Pug template (see render discipline in the .pug).
echo \NewsroomStudio\Pug_Renderer::instance()->render( 'key-facts', $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
