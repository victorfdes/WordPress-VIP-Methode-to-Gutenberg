<?php
/**
 * Server render for newsroom/byline.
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

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'nrs-byline' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?>>
	<p class="nrs-byline__line">
		<span class="nrs-byline__by"><?php esc_html_e( 'By ', 'newsroom-studio' ); ?></span>
		<span class="nrs-byline__authors"><?php echo esc_html( $authors ); ?></span>
		<?php if ( '' !== $role ) : ?>
			<span class="nrs-byline__role">, <?php echo esc_html( $role ); ?></span>
		<?php endif; ?>
	</p>
	<?php if ( '' !== $location || '' !== $dateline ) : ?>
		<p class="nrs-byline__dateline">
			<?php if ( '' !== $location ) : ?>
				<span class="nrs-byline__location"><?php echo esc_html( $location ); ?></span>
			<?php endif; ?>
			<?php echo ( '' !== $location && '' !== $dateline ) ? ' &middot; ' : ''; ?>
			<?php if ( '' !== $dateline ) : ?>
				<time datetime="<?php echo esc_attr( $datetime ); ?>"><?php echo esc_html( $dateline ); ?></time>
			<?php endif; ?>
		</p>
	<?php endif; ?>
	<?php if ( '' !== $source ) : ?>
		<p class="nrs-byline__source"><?php esc_html_e( 'Source: ', 'newsroom-studio' ); ?><?php echo esc_html( $source ); ?></p>
	<?php endif; ?>
</div>
