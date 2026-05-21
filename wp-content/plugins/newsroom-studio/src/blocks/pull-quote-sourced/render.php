<?php
/**
 * Server render for newsroom/pull-quote-sourced — builds a view model and
 * renders it via a Pug template (server-side, in the WordPress render lifecycle).
 *
 * @var array $attributes Block attributes.
 *
 * @package NewsroomStudio
 */

$quote       = isset( $attributes['quote'] ) ? (string) $attributes['quote'] : '';
$attribution = isset( $attributes['attribution'] ) ? (string) $attributes['attribution'] : '';
$source      = isset( $attributes['source'] ) ? (string) $attributes['source'] : '';

if ( '' === trim( wp_strip_all_tags( $quote ) ) ) {
	return;
}

$wrapper = get_block_wrapper_attributes( array( 'class' => 'nrs-pullquote' ) );

$data = array(
	'attrs'       => \NewsroomStudio\Pug_Renderer::attributes_to_array( $wrapper ),
	'quote'       => wp_kses_post( $quote ),
	'attribution' => $attribution,
	'source'      => $source,
);

// Output is escaped within the Pug template (see the .pug).
echo \NewsroomStudio\Pug_Renderer::instance()->render( 'pull-quote-sourced', $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
