<?php
/**
 * Turns the intermediate model into serialised Gutenberg block markup.
 *
 * Core blocks (paragraph, heading, image) are emitted as static markup that
 * matches their save output so they validate cleanly in the editor. Our custom
 * newsroom blocks are dynamic, so they are emitted as self-closing block
 * comments carrying only attributes — these can never drift out of validation.
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Block_Serializer {

	/**
	 * Serialise a parsed model's nodes into block markup.
	 *
	 * @param array<int,array<string,mixed>> $nodes Intermediate model nodes.
	 * @return string Block markup suitable for post_content.
	 */
	public function serialize( array $nodes ): string {
		$blocks = array();

		foreach ( $nodes as $node ) {
			$block = $this->node_to_block( $node );
			if ( null !== $block ) {
				$blocks[] = $block;
			}
		}

		return serialize_blocks( $blocks );
	}

	/**
	 * Map a single model node to a block array.
	 *
	 * @param array<string,mixed> $node Model node.
	 * @return array<string,mixed>|null
	 */
	private function node_to_block( array $node ): ?array {
		switch ( $node['type'] ) {
			case 'standfirst':
				return $this->static_block(
					'core/paragraph',
					array( 'className' => 'nrs-standfirst' ),
					'<p class="nrs-standfirst">' . esc_html( (string) $node['text'] ) . '</p>'
				);

			case 'paragraph':
				$html = wp_kses_post( (string) $node['html'] );
				return $this->static_block(
					'core/paragraph',
					array(),
					'<p>' . $html . '</p>'
				);

			case 'heading':
				$level = (int) ( $node['level'] ?? 2 );
				return $this->static_block(
					'core/heading',
					array( 'level' => $level ),
					sprintf( '<h%1$d>%2$s</h%1$d>', $level, esc_html( (string) $node['text'] ) )
				);

			case 'image':
				return $this->image_block( $node );

			case 'byline':
				return $this->dynamic_block(
					'newsroom/byline',
					array(
						'authors'  => (string) $node['authors'],
						'role'     => (string) $node['role'],
						'location' => (string) $node['location'],
						'datetime' => (string) $node['datetime'],
						'source'   => (string) $node['source'],
					)
				);

			case 'pullquote':
				return $this->dynamic_block(
					'newsroom/pull-quote-sourced',
					array(
						'quote'       => (string) $node['quote'],
						'attribution' => (string) $node['attribution'],
						'source'      => (string) $node['source'],
					)
				);

			case 'key_facts':
				return $this->dynamic_block(
					'newsroom/key-facts',
					array(
						'heading' => (string) $node['heading'],
						'variant' => (string) $node['variant'],
						'facts'   => array_map( 'strval', (array) $node['facts'] ),
					)
				);

			default:
				return null;
		}
	}

	/**
	 * Build a dynamic newsroom/figure block.
	 *
	 * Using a dynamic block (rather than core/image) keeps migrated media in the
	 * same always-valid, server-rendered model as the other newsroom blocks and
	 * carries a structured credit line.
	 *
	 * @param array<string,mixed> $node Image node.
	 */
	private function image_block( array $node ): ?array {
		$url = esc_url_raw( (string) $node['url'] );
		if ( '' === $url ) {
			return null;
		}

		return $this->dynamic_block(
			'newsroom/figure',
			array(
				'url'     => $url,
				'alt'     => (string) $node['alt'],
				'caption' => (string) $node['caption'],
				'credit'  => (string) ( $node['credit'] ?? '' ),
			)
		);
	}

	/**
	 * Assemble a static block (markup stored inline, validated by save()).
	 *
	 * @param string              $name  Block name.
	 * @param array<string,mixed> $attrs Block attributes.
	 * @param string              $html  Inner markup.
	 * @return array<string,mixed>
	 */
	private function static_block( string $name, array $attrs, string $html ): array {
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => $html,
			'innerContent' => array( $html ),
		);
	}

	/**
	 * Assemble a dynamic (server-rendered) block as a self-closing comment.
	 *
	 * @param string              $name  Block name.
	 * @param array<string,mixed> $attrs Block attributes.
	 * @return array<string,mixed>
	 */
	private function dynamic_block( string $name, array $attrs ): array {
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
	}
}
