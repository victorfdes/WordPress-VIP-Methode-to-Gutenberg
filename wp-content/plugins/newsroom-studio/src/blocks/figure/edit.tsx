import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import { PanelBody, TextControl, Button, Placeholder } from '@wordpress/components';
import { image as imageIcon } from '@wordpress/icons';
import type { BlockEditProps } from '@wordpress/blocks';
import type { FigureAttributes } from './types';

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< FigureAttributes > ) {
	const { url, alt, caption, credit } = attributes;
	const blockProps = useBlockProps( { className: 'nrs-figure' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Image', 'newsroom-studio' ) }>
					<TextControl
						label={ __( 'Image URL', 'newsroom-studio' ) }
						value={ url }
						onChange={ ( value ) => setAttributes( { url: value } ) }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Alt text', 'newsroom-studio' ) }
						help={ __( 'Required for accessibility.', 'newsroom-studio' ) }
						value={ alt }
						onChange={ ( value ) => setAttributes( { alt: value } ) }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Credit', 'newsroom-studio' ) }
						value={ credit }
						onChange={ ( value ) => setAttributes( { credit: value } ) }
						placeholder={ __( 'Picture: AAP', 'newsroom-studio' ) }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>

			<figure { ...blockProps }>
				{ url ? (
					<img src={ url } alt={ alt } />
				) : (
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) =>
								setAttributes( {
									url: ( media.url as string ) ?? '',
									alt: ( media.alt as string ) ?? '',
									caption: ( media.caption as string ) ?? caption,
								} )
							}
							allowedTypes={ [ 'image' ] }
							render={ ( { open } ) => (
								<Placeholder
									icon={ imageIcon }
									label={ __( 'Newsroom figure', 'newsroom-studio' ) }
									instructions={ __(
										'Select an image, or set a URL in the block settings.',
										'newsroom-studio'
									) }
								>
									<Button variant="primary" onClick={ open }>
										{ __( 'Media Library', 'newsroom-studio' ) }
									</Button>
								</Placeholder>
							) }
						/>
					</MediaUploadCheck>
				) }
				<figcaption className="nrs-figure__caption">
					<RichText
						tagName="span"
						className="nrs-figure__text"
						value={ caption }
						onChange={ ( value ) => setAttributes( { caption: value } ) }
						placeholder={ __( 'Add a caption…', 'newsroom-studio' ) }
					/>
					{ credit && (
						<span className="nrs-figure__credit">{ credit }</span>
					) }
				</figcaption>
			</figure>
		</>
	);
}
