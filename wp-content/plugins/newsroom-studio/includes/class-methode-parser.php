<?php
/**
 * Parses Methode (EidosMedia) article XML into a normalised intermediate model.
 *
 * The model is renderer-agnostic: a flat, typed node list that the
 * Block_Serializer turns into Gutenberg block markup. Keeping parsing and
 * serialisation separate means the same model could target Pug, AMP, etc.
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Methode_Parser {

	/**
	 * Parse a Methode XML string into an intermediate model.
	 *
	 * @param string $xml Raw Methode XML.
	 * @return array{guid:string,status:string,title:string,nodes:array<int,array<string,mixed>>}
	 * @throws \RuntimeException When the XML cannot be parsed.
	 */
	public function parse( string $xml ): array {
		$previous = libxml_use_internal_errors( true );
		$doc      = new \DOMDocument();
		$loaded   = $doc->loadXML( $xml, LIBXML_NONET | LIBXML_NOENT );

		if ( ! $loaded ) {
			$errors = array_map(
				static fn( $e ) => trim( $e->message ),
				libxml_get_errors()
			);
			libxml_clear_errors();
			libxml_use_internal_errors( $previous );
			throw new \RuntimeException(
				'Invalid Methode XML: ' . implode( '; ', $errors )
			);
		}
		libxml_use_internal_errors( $previous );

		$root = $doc->documentElement;

		$model = array(
			'guid'   => (string) $root->getAttribute( 'guid' ),
			'status' => (string) ( $root->getAttribute( 'status' ) ?: 'draft' ),
			'title'  => $this->first_text( $root, 'headline' ),
			'nodes'  => array(),
		);

		// Lead / standfirst sits directly under the headline.
		$standfirst = $this->first_text( $root, 'subhead' );
		if ( '' !== $standfirst ) {
			$model['nodes'][] = array(
				'type' => 'standfirst',
				'text' => $standfirst,
			);
		}

		$byline = $this->parse_byline( $root );
		if ( null !== $byline ) {
			$model['nodes'][] = $byline;
		}

		$body = $this->first_element( $root, 'body' );
		if ( $body instanceof \DOMElement ) {
			foreach ( $body->childNodes as $child ) {
				if ( ! $child instanceof \DOMElement ) {
					continue;
				}
				$node = $this->parse_body_node( $child );
				if ( null !== $node ) {
					$model['nodes'][] = $node;
				}
			}
		}

		return $model;
	}

	/**
	 * Map a single body element to a model node.
	 *
	 * @param \DOMElement $el Body child element.
	 * @return array<string,mixed>|null
	 */
	private function parse_body_node( \DOMElement $el ): ?array {
		switch ( $el->localName ) {
			case 'para':
				$html = trim( $this->inner_html( $el ) );
				return '' === $html ? null : array(
					'type' => 'paragraph',
					'html' => $html,
				);

			case 'crosshead':
				return array(
					'type'  => 'heading',
					'level' => 2,
					'text'  => trim( $el->textContent ),
				);

			case 'pullquote':
				return array(
					'type'        => 'pullquote',
					'quote'       => $this->first_text( $el, 'text' ),
					'attribution' => $this->first_text( $el, 'attribution' ),
					'source'      => $this->first_text( $el, 'source' ),
				);

			case 'media':
				if ( 'image' !== $el->getAttribute( 'type' ) ) {
					return null;
				}
				return array(
					'type'    => 'image',
					'url'     => (string) $el->getAttribute( 'href' ),
					'alt'     => $this->first_text( $el, 'alt' ),
					'caption' => $this->first_text( $el, 'caption' ),
					'credit'  => $this->first_text( $el, 'credit' ),
				);

			case 'factbox':
				$facts = array();
				foreach ( $el->getElementsByTagName( 'item' ) as $item ) {
					$text = trim( $item->textContent );
					if ( '' !== $text ) {
						$facts[] = $text;
					}
				}
				$title = (string) $el->getAttribute( 'title' );
				return array(
					'type'    => 'key_facts',
					'heading' => '' !== $title ? $title : 'Key facts',
					'variant' => $this->variant_from_title( $title ),
					'facts'   => $facts,
				);

			default:
				return null;
		}
	}

	/**
	 * Build a byline node from the <head> block, if present.
	 *
	 * @param \DOMElement $root Document root.
	 * @return array<string,mixed>|null
	 */
	private function parse_byline( \DOMElement $root ): ?array {
		$byline_el = $this->first_element( $root, 'byline' );
		if ( ! $byline_el instanceof \DOMElement ) {
			return null;
		}

		$authors = array();
		foreach ( $byline_el->getElementsByTagName( 'author' ) as $author ) {
			$name = trim( $author->textContent );
			if ( '' !== $name ) {
				$authors[] = $name;
			}
		}

		$dateline_el = $this->first_element( $root, 'dateline' );
		$location    = $dateline_el instanceof \DOMElement ? (string) $dateline_el->getAttribute( 'location' ) : '';
		$date        = $dateline_el instanceof \DOMElement ? (string) $dateline_el->getAttribute( 'date' ) : '';

		return array(
			'type'     => 'byline',
			'authors'  => $this->join_authors( $authors ),
			'role'     => $this->first_text( $byline_el, 'role' ),
			'location' => $location,
			'datetime' => $date,
			'source'   => $this->first_text( $root, 'source' ),
		);
	}

	/**
	 * Join author names with an Oxford-style conjunction.
	 *
	 * @param string[] $authors Author names.
	 */
	private function join_authors( array $authors ): string {
		$count = count( $authors );
		if ( 0 === $count ) {
			return '';
		}
		if ( 1 === $count ) {
			return $authors[0];
		}
		$last = array_pop( $authors );
		return implode( ', ', $authors ) . ' and ' . $last;
	}

	/**
	 * Map a factbox title to a Key Facts block style variant.
	 */
	private function variant_from_title( string $title ): string {
		$normalised = strtolower( trim( $title ) );
		return match ( $normalised ) {
			'why it matters' => 'why-it-matters',
			'the context'    => 'the-context',
			default          => 'at-a-glance',
		};
	}

	/**
	 * Text content of the first descendant with the given local name.
	 */
	private function first_text( \DOMElement $context, string $local_name ): string {
		$el = $this->first_element( $context, $local_name );
		return $el instanceof \DOMElement ? trim( $el->textContent ) : '';
	}

	/**
	 * First descendant element with the given local name.
	 */
	private function first_element( \DOMElement $context, string $local_name ): ?\DOMElement {
		$nodes = $context->getElementsByTagName( $local_name );
		$first = $nodes->item( 0 );
		return $first instanceof \DOMElement ? $first : null;
	}

	/**
	 * Serialise the inner markup of an element (preserving inline tags such as <em>).
	 */
	private function inner_html( \DOMElement $el ): string {
		$html = '';
		foreach ( $el->childNodes as $child ) {
			$html .= $el->ownerDocument->saveHTML( $child );
		}
		return $html;
	}
}
