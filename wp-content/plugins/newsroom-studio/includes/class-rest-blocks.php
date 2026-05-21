<?php
/**
 * Read-only REST endpoint exposing an article's raw block markup.
 *
 * GET /wp-json/newsroom/v1/article/<id>
 *
 * The headless Pug renderer consumes this so it can parse the block grammar
 * (block name + attributes) rather than pre-rendered HTML — the point being to
 * demonstrate a genuine block-data → Pug-template transformation. In production
 * this would be authenticated / capability-gated; kept open here for the demo.
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class REST_Blocks {

	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route(
			'newsroom/v1',
			'/article/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'validate_callback' => static fn( $param ) => is_numeric( $param ),
						'sanitize_callback' => 'absint',
					),
				),
				'callback'            => array( $this, 'get_article' ),
			)
		);
	}

	/**
	 * Return the raw block markup and metadata for one article.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_article( \WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );

		if ( ! $post instanceof \WP_Post ) {
			return new \WP_Error( 'nrs_not_found', 'Article not found.', array( 'status' => 404 ) );
		}

		return rest_ensure_response(
			array(
				'id'       => $post->ID,
				'title'    => get_the_title( $post ),
				'link'     => get_permalink( $post ),
				'guid'     => get_post_meta( $post->ID, Migrator::GUID_META_KEY, true ),
				'modified' => $post->post_modified_gmt,
				'blocks'   => $post->post_content,
			)
		);
	}
}
