<?php
/**
 * Server render for newsroom/byline — builds a view model and renders it via a
 * Pug template (server-side, in the WordPress render lifecycle).
 *
 * @var array $attributes Block attributes.
 *
 * @package NewsroomStudio
 */

$authors  = isset( $attributes['authors'] ) ? (string) $attributes['authors'] : '';
$role     = isset( $attributes['role'] ) ? (string) $attributes['role'] : '';
$location = isset( $attributes['location'] ) ? (string) $attributes['location'] : '';
$datetime = isset( $attributes['datetime'] ) ? (string) $attributes['datetime'] : '';
$source   = isset( $attributes['source'] ) ? (string) $attributes['source'] : '';

if ( '' === trim( wp_strip_all_tags( $authors ) ) ) {
	return;
}

$dateline = '';
if ( '' !== $datetime ) {
	// Preserve the article's own UTC offset (e.g. +10:00) rather than
	// converting to the server timezone — a newsroom shows local publish time.
	$parsed   = date_create( $datetime );
	$dateline = false !== $parsed
		? $parsed->format( 'j F Y, g:ia' )
		: $datetime;
}

$wrapper = get_block_wrapper_attributes( array( 'class' => 'nrs-byline' ) );

$data = array(
	'attrs'       => \NewsroomStudio\Pug_Renderer::attributes_to_array( $wrapper ),
	'byLabel'     => __( 'By ', 'newsroom-studio' ),
	'sourceLabel' => __( 'Source: ', 'newsroom-studio' ),
	'authors'     => $authors,
	'role'        => $role,
	'location'    => $location,
	'datetime'    => $datetime,
	'dateline'    => $dateline,
	'source'      => $source,
);

// Plain-text fields are escaped within the Pug template (see the .pug).
echo \NewsroomStudio\Pug_Renderer::instance()->render( 'byline', $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
