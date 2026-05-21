import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
} from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import type { BlockEditProps } from '@wordpress/blocks';
import type { PullQuoteAttributes } from './types';

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< PullQuoteAttributes > ) {
	const { quote, attribution, source } = attributes;
	const blockProps = useBlockProps( { className: 'nrs-pullquote' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Attribution', 'newsroom-studio' ) }>
					<TextControl
						label={ __( 'Attribution', 'newsroom-studio' ) }
						value={ attribution }
						onChange={ ( value ) =>
							setAttributes( { attribution: value } )
						}
						placeholder={ __( 'Jane Citizen', 'newsroom-studio' ) }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Source / affiliation', 'newsroom-studio' ) }
						value={ source }
						onChange={ ( value ) => setAttributes( { source: value } ) }
						placeholder={ __( 'Minister for Health', 'newsroom-studio' ) }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>

			<figure { ...blockProps }>
				<blockquote className="nrs-pullquote__quote">
					<RichText
						tagName="p"
						value={ quote }
						onChange={ ( value ) => setAttributes( { quote: value } ) }
						placeholder={ __( 'Pull a striking line…', 'newsroom-studio' ) }
					/>
				</blockquote>
				{ ( attribution || source ) && (
					<figcaption className="nrs-pullquote__cite">
						{ attribution && (
							<span className="nrs-pullquote__name">
								{ attribution }
							</span>
						) }
						{ source && (
							<span className="nrs-pullquote__source">
								{ source }
							</span>
						) }
					</figcaption>
				) }
			</figure>
		</>
	);
}
