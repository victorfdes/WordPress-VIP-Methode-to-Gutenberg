import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
} from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import type { BlockEditProps } from '@wordpress/blocks';
import type { BylineAttributes } from './types';
import { formatDateline } from './format';

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< BylineAttributes > ) {
	const { authors, role, location, datetime, source } = attributes;
	const blockProps = useBlockProps( { className: 'nrs-byline' } );
	const dateline = formatDateline( datetime );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Byline details', 'newsroom-studio' ) }>
					<TextControl
						label={ __( 'Role / title', 'newsroom-studio' ) }
						value={ role }
						onChange={ ( value ) => setAttributes( { role: value } ) }
						placeholder={ __( 'National Affairs Editor', 'newsroom-studio' ) }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Location', 'newsroom-studio' ) }
						value={ location }
						onChange={ ( value ) => setAttributes( { location: value } ) }
						placeholder={ __( 'SYDNEY', 'newsroom-studio' ) }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Published (ISO 8601)', 'newsroom-studio' ) }
						type="datetime-local"
						value={ datetime }
						onChange={ ( value ) => setAttributes( { datetime: value } ) }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Source / wire', 'newsroom-studio' ) }
						value={ source }
						onChange={ ( value ) => setAttributes( { source: value } ) }
						placeholder={ __( 'Australian Associated Press', 'newsroom-studio' ) }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<p className="nrs-byline__line">
					<span className="nrs-byline__by">
						{ __( 'By ', 'newsroom-studio' ) }
					</span>
					<RichText
						tagName="span"
						className="nrs-byline__authors"
						value={ authors }
						allowedFormats={ [] }
						onChange={ ( value ) => setAttributes( { authors: value } ) }
						placeholder={ __( 'Author name(s)', 'newsroom-studio' ) }
					/>
					{ role && <span className="nrs-byline__role">, { role }</span> }
				</p>
				{ ( location || dateline ) && (
					<p className="nrs-byline__dateline">
						{ location && (
							<span className="nrs-byline__location">{ location }</span>
						) }
						{ location && dateline ? ' · ' : '' }
						{ dateline && (
							<time dateTime={ datetime }>{ dateline }</time>
						) }
					</p>
				) }
				{ source && (
					<p className="nrs-byline__source">
						{ __( 'Source: ', 'newsroom-studio' ) }
						{ source }
					</p>
				) }
			</div>
		</>
	);
}
