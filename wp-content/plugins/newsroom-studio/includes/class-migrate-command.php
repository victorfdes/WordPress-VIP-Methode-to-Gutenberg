<?php
/**
 * WP-CLI command: wp newsroom migrate <file> [--dry-run]
 *
 * Production newsroom migrations on VIP run as idempotent, batchable WP-CLI
 * commands rather than UI imports. This command wraps the same Migrator engine
 * the admin screen uses, so the demo and the "real" path share one code path.
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Migrate_Command {

	/**
	 * Migrate one or more Methode XML files into Gutenberg posts.
	 *
	 * ## OPTIONS
	 *
	 * <file>...
	 * : One or more paths to Methode XML files.
	 *
	 * [--dry-run]
	 * : Parse and report what would happen without writing any posts.
	 *
	 * ## EXAMPLES
	 *
	 *     wp newsroom migrate samples/methode-article.xml
	 *     wp newsroom migrate samples/*.xml --dry-run
	 *
	 * @param string[]              $args       Positional file paths.
	 * @param array<string,string>  $assoc_args Flags.
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		$dry_run  = isset( $assoc_args['dry-run'] );
		$migrator = new Migrator();
		$created  = 0;
		$updated  = 0;
		$failed   = 0;

		foreach ( $args as $file ) {
			if ( ! is_readable( $file ) ) {
				\WP_CLI::warning( "Cannot read file: {$file}" );
				++$failed;
				continue;
			}

			$xml = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local CLI file read.

			try {
				$result = $migrator->migrate( $xml, array( 'dry_run' => $dry_run ) );
			} catch ( \RuntimeException $e ) {
				\WP_CLI::warning( "{$file}: " . $e->getMessage() );
				++$failed;
				continue;
			}

			$post_ref = $result['post_id'] ? " (post #{$result['post_id']})" : '';
			\WP_CLI::log(
				sprintf(
					'%s — %s%s · %d blocks · "%s"',
					basename( $file ),
					strtoupper( $result['action'] ),
					$post_ref,
					$result['node_count'],
					$result['title']
				)
			);

			if ( str_contains( $result['action'], 'updat' ) ) {
				++$updated;
			} elseif ( str_contains( $result['action'], 'creat' ) ) {
				++$created;
			}
		}

		$summary = sprintf(
			'%s%d created, %d updated, %d failed.',
			$dry_run ? '[dry-run] ' : '',
			$created,
			$updated,
			$failed
		);

		if ( $failed > 0 ) {
			\WP_CLI::warning( $summary );
		} else {
			\WP_CLI::success( $summary );
		}
	}
}
