<?php
/**
 * Orchestrates a single Methode article migration: parse → serialize → upsert.
 *
 * Idempotency is keyed on the Methode GUID stored in post meta, so re-running a
 * migration updates the existing post instead of creating duplicates — the
 * behaviour you need when re-running batches against a live newsroom.
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Migrator {

	public const GUID_META_KEY = '_methode_guid';

	/**
	 * Migrate one Methode XML document.
	 *
	 * @param string               $xml  Raw Methode XML.
	 * @param array{dry_run?:bool} $args Options.
	 * @return array<string,mixed> Result summary.
	 * @throws \RuntimeException On parse or insert failure.
	 */
	public function migrate( string $xml, array $args = array() ): array {
		$dry_run = ! empty( $args['dry_run'] );

		$model   = ( new Methode_Parser() )->parse( $xml );
		$content = ( new Block_Serializer() )->serialize( $model['nodes'] );

		$guid     = $model['guid'];
		$existing = '' !== $guid ? $this->find_by_guid( $guid ) : 0;

		$result = array(
			'guid'        => $guid,
			'title'       => $model['title'],
			'node_count'  => count( $model['nodes'] ),
			'content'     => $content,
			'dry_run'     => $dry_run,
			'post_id'     => $existing,
			'action'      => '',
		);

		if ( $dry_run ) {
			$result['action'] = $existing ? 'would update' : 'would create';
			return $result;
		}

		$postarr = array(
			'post_title'   => $model['title'],
			'post_content' => $content,
			'post_status'  => 'draft',
			'post_type'    => 'post',
		);

		if ( $existing ) {
			$postarr['ID'] = $existing;
		}

		$post_id = wp_insert_post( wp_slash( $postarr ), true );

		if ( is_wp_error( $post_id ) ) {
			throw new \RuntimeException( esc_html( $post_id->get_error_message() ) );
		}

		if ( '' !== $guid ) {
			update_post_meta( $post_id, self::GUID_META_KEY, $guid );
		}

		$result['post_id'] = (int) $post_id;
		$result['action']  = $existing ? 'updated' : 'created';

		return $result;
	}

	/**
	 * Find an existing post previously imported with this Methode GUID.
	 *
	 * @param string $guid Methode GUID.
	 * @return int Post ID, or 0 if none.
	 */
	private function find_by_guid( string $guid ): int {
		$posts = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'any',
				'numberposts'      => 1,
				'fields'           => 'ids',
				'suppress_filters' => false,
				'meta_key'         => self::GUID_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- demo lookup; production would use a custom table or search index.
				'meta_value'       => $guid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		return ! empty( $posts ) ? (int) $posts[0] : 0;
	}
}
