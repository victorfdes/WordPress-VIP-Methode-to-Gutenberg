<?php
/**
 * Server render for newsroom/pull-quote-sourced.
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

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'nrs-pullquote' ) );
?>
<figure <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?>>
	<blockquote class="nrs-pullquote__quote">
		<p><?php echo wp_kses_post( $quote ); ?></p>
	</blockquote>
	<?php if ( '' !== $attribution || '' !== $source ) : ?>
		<figcaption class="nrs-pullquote__cite">
			<?php if ( '' !== $attribution ) : ?>
				<span class="nrs-pullquote__name"><?php echo esc_html( $attribution ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $source ) : ?>
				<span class="nrs-pullquote__source"><?php echo esc_html( $source ); ?></span>
			<?php endif; ?>
		</figcaption>
	<?php endif; ?>
</figure>
