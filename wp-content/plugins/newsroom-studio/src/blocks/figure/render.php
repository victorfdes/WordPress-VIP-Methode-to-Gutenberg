<?php
/**
 * Server render for newsroom/figure.
 *
 * @var array $attributes Block attributes.
 *
 * @package NewsroomStudio
 */

$url     = isset( $attributes['url'] ) ? esc_url( (string) $attributes['url'] ) : '';
$alt     = isset( $attributes['alt'] ) ? (string) $attributes['alt'] : '';
$caption = isset( $attributes['caption'] ) ? (string) $attributes['caption'] : '';
$credit  = isset( $attributes['credit'] ) ? (string) $attributes['credit'] : '';

if ( '' === $url ) {
	return;
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'nrs-figure' ) );
$has_caption        = '' !== trim( wp_strip_all_tags( $caption ) ) || '' !== $credit;
?>
<figure <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?>>
	<img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" />
	<?php if ( $has_caption ) : ?>
		<figcaption class="nrs-figure__caption">
			<span class="nrs-figure__text"><?php echo wp_kses_post( $caption ); ?></span>
			<?php if ( '' !== $credit ) : ?>
				<span class="nrs-figure__credit"><?php echo esc_html( $credit ); ?></span>
			<?php endif; ?>
		</figcaption>
	<?php endif; ?>
</figure>
