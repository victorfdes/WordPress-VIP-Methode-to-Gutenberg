<?php
/**
 * Tools → Methode Importer: a demo-friendly UI over the Migrator engine.
 *
 * Paste Methode XML, see the generated Gutenberg block markup, and create a
 * draft you can open straight in the editor. The production path is the WP-CLI
 * command; this screen exists for interactive walkthroughs and spot-checks.
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Importer {

	private const NONCE_ACTION = 'nrs_methode_import';
	private const NONCE_FIELD  = 'nrs_nonce';

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_page' ) );
	}

	public function register_page(): void {
		add_management_page(
			__( 'Methode Importer', 'newsroom-studio' ),
			__( 'Methode Importer', 'newsroom-studio' ),
			'edit_posts',
			'newsroom-methode-importer',
			array( $this, 'render_page' )
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to import content.', 'newsroom-studio' ) );
		}

		$xml    = '';
		$result = null;
		$error  = '';

		if ( isset( $_POST[ self::NONCE_FIELD ] ) ) {
			check_admin_referer( self::NONCE_ACTION, self::NONCE_FIELD );

			$xml = isset( $_POST['methode_xml'] )
				? wp_unslash( $_POST['methode_xml'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw XML; sanitised downstream by parser + block escaping.
				: '';

			if ( isset( $_POST['load_sample'] ) ) {
				$xml = $this->load_sample();
			} elseif ( isset( $_POST['do_import'] ) ) {
				try {
					$result = ( new Migrator() )->migrate( (string) $xml );
				} catch ( \RuntimeException $e ) {
					$error = $e->getMessage();
				}
			}
		}

		$this->render_markup( (string) $xml, $result, $error );
	}

	/**
	 * Render the page markup.
	 *
	 * @param string                   $xml    Current XML in the textarea.
	 * @param array<string,mixed>|null $result Migration result, if any.
	 * @param string                   $error  Error message, if any.
	 */
	private function render_markup( string $xml, ?array $result, string $error ): void {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Methode → Gutenberg Importer', 'newsroom-studio' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Paste a Methode article XML payload below. Newsroom Studio parses it into a normalised model and serialises native Gutenberg blocks — core blocks for prose, custom newsroom blocks for byline, pull quotes and fact boxes.', 'newsroom-studio' ); ?>
			</p>

			<?php if ( '' !== $error ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<?php if ( null !== $result ) : ?>
				<?php $edit_link = get_edit_post_link( (int) $result['post_id'], 'raw' ); ?>
				<div class="notice notice-success">
					<p>
						<strong><?php echo esc_html( ucfirst( (string) $result['action'] ) ); ?></strong>
						<?php
						printf(
							/* translators: 1: block count, 2: article title */
							esc_html__( '%1$d blocks from "%2$s".', 'newsroom-studio' ),
							(int) $result['node_count'],
							esc_html( (string) $result['title'] )
						);
						?>
						<?php if ( $edit_link ) : ?>
							&nbsp;<a href="<?php echo esc_url( $edit_link ); ?>"><?php esc_html_e( 'Open draft in the editor →', 'newsroom-studio' ); ?></a>
						<?php endif; ?>
					</p>
				</div>
				<h2><?php esc_html_e( 'Generated block markup', 'newsroom-studio' ); ?></h2>
				<pre style="background:#1d2327;color:#c3c4c7;padding:1rem;overflow:auto;max-height:320px;border-radius:4px;"><?php echo esc_html( (string) $result['content'] ); ?></pre>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>
				<h2><?php esc_html_e( 'Methode XML', 'newsroom-studio' ); ?></h2>
				<textarea name="methode_xml" rows="18" class="large-text code" spellcheck="false" placeholder="<?php esc_attr_e( '<methode:article …>', 'newsroom-studio' ); ?>"><?php echo esc_textarea( $xml ); ?></textarea>
				<p class="submit">
					<button type="submit" name="do_import" class="button button-primary"><?php esc_html_e( 'Transform & create draft', 'newsroom-studio' ); ?></button>
					<button type="submit" name="load_sample" class="button"><?php esc_html_e( 'Load sample article', 'newsroom-studio' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Load the bundled sample Methode article.
	 */
	private function load_sample(): string {
		$path = NEWSROOM_STUDIO_PATH . 'samples/methode-article.xml';
		return is_readable( $path )
			? (string) file_get_contents( $path ) // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- bundled local sample.
			: '';
	}
}
