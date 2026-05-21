<?php
/**
 * Server render for newsroom/key-facts.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block default content.
 * @var WP_Block $block      Block instance.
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

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'nrs-key-facts is-variant-' . sanitize_html_class( $variant ),
	)
);
?>
<aside <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?>>
	<p class="nrs-key-facts__heading"><?php echo wp_kses_post( $heading ); ?></p>
	<ul class="nrs-key-facts__list">
		<?php foreach ( $facts as $fact ) : ?>
			<li class="nrs-key-facts__item"><span><?php echo wp_kses_post( (string) $fact ); ?></span></li>
		<?php endforeach; ?>
	</ul>
</aside>
