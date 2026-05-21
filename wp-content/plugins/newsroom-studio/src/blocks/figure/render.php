<?php
/**
 * Server render for newsroom/figure — builds a view model and renders it via a
 * Pug template (server-side, in the WordPress render lifecycle).
 *
 * @var array $attributes Block attributes.
 *
 * @package NewsroomStudio
 */

$url     = isset( $attributes['url'] ) ? esc_url_raw( (string) $attributes['url'] ) : '';
$alt     = isset( $attributes['alt'] ) ? (string) $attributes['alt'] : '';
$caption = isset( $attributes['caption'] ) ? (string) $attributes['caption'] : '';
$credit  = isset( $attributes['credit'] ) ? (string) $attributes['credit'] : '';

if ( '' === $url ) {
	return;
}

$wrapper = get_block_wrapper_attributes( array( 'class' => 'nrs-figure' ) );

$data = array(
	'attrs'   => \NewsroomStudio\Pug_Renderer::attributes_to_array( $wrapper ),
	'url'     => $url,
	'alt'     => $alt,
	'caption' => wp_kses_post( $caption ),
	'credit'  => $credit,
);

// url/alt/credit are escaped within the Pug template; caption is pre-sanitised.
echo \NewsroomStudio\Pug_Renderer::instance()->render( 'figure', $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
