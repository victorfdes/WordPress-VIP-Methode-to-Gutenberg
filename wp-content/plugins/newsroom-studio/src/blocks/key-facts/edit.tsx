import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	Button,
} from '@wordpress/components';
import { plus, trash } from '@wordpress/icons';
import type { BlockEditProps } from '@wordpress/blocks';
import type { KeyFactsAttributes, KeyFactsVariant } from './types';

const VARIANT_OPTIONS: { label: string; value: KeyFactsVariant }[] = [
	{ label: __( 'At a glance', 'newsroom-studio' ), value: 'at-a-glance' },
	{ label: __( 'Why it matters', 'newsroom-studio' ), value: 'why-it-matters' },
	{ label: __( 'The context', 'newsroom-studio' ), value: 'the-context' },
];

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< KeyFactsAttributes > ) {
	const { heading, variant, facts } = attributes;

	const blockProps = useBlockProps( {
		className: `nrs-key-facts is-variant-${ variant }`,
	} );

	const updateFact = ( index: number, value: string ): void => {
		const next = [ ...facts ];
		next[ index ] = value;
		setAttributes( { facts: next } );
	};

	const addFact = (): void => {
		setAttributes( { facts: [ ...facts, '' ] } );
	};

	const removeFact = ( index: number ): void => {
		setAttributes( { facts: facts.filter( ( _, i ) => i !== index ) } );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Fact box', 'newsroom-studio' ) }>
					<SelectControl
						label={ __( 'Style variant', 'newsroom-studio' ) }
						value={ variant }
						options={ VARIANT_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { variant: value as KeyFactsVariant } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>

			<aside { ...blockProps }>
				<RichText
					tagName="p"
					className="nrs-key-facts__heading"
					value={ heading }
					allowedFormats={ [] }
					onChange={ ( value ) => setAttributes( { heading: value } ) }
					placeholder={ __( 'Key facts', 'newsroom-studio' ) }
				/>
				<ul className="nrs-key-facts__list">
					{ facts.map( ( fact, index ) => (
						<li key={ index } className="nrs-key-facts__item">
							<RichText
								tagName="span"
								value={ fact }
								onChange={ ( value ) => updateFact( index, value ) }
								placeholder={ __( 'Add a key fact…', 'newsroom-studio' ) }
							/>
							<Button
								icon={ trash }
								label={ __( 'Remove fact', 'newsroom-studio' ) }
								onClick={ () => removeFact( index ) }
								size="small"
								isDestructive
							/>
						</li>
					) ) }
				</ul>
				<Button
					icon={ plus }
					variant="secondary"
					onClick={ addFact }
					className="nrs-key-facts__add"
				>
					{ __( 'Add fact', 'newsroom-studio' ) }
				</Button>
			</aside>
		</>
	);
}
