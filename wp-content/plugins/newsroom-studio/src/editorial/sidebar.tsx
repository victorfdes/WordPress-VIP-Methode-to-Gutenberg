import { __, sprintf, _n } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';
import { PluginSidebar, PluginSidebarMoreMenuItem } from '@wordpress/editor';
import { useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { store as blockEditorStore } from '@wordpress/block-editor';
import { PanelBody, Notice } from '@wordpress/components';
import { megaphone } from '@wordpress/icons';
import type { BlockInstance } from '@wordpress/blocks';

const WORDS_PER_MINUTE = 220;

/** Recursively flatten nested blocks (columns, groups, etc.) into a flat list. */
function flatten( blocks: BlockInstance[] ): BlockInstance[] {
	return blocks.reduce< BlockInstance[] >( ( acc, block ) => {
		acc.push( block );
		if ( block.innerBlocks?.length ) {
			acc.push( ...flatten( block.innerBlocks ) );
		}
		return acc;
	}, [] );
}

interface EditorialStats {
	readMinutes: number;
	wordCount: number;
	imagesMissingAlt: number;
	sourceCount: number;
	isScheduled: boolean;
	publishDate: string | null;
}

// The public @wordpress/data store typings are incomplete, so we describe just
// the selectors we use and cast the resolved stores to them.
interface EditorSelectors {
	getEditedPostContent(): string;
	getEditedPostAttribute( name: string ): unknown;
}
interface BlockEditorSelectors {
	getBlocks(): BlockInstance[];
}

function EditorialPanel() {
	const stats = useSelect( ( select ): EditorialStats => {
		const editor = select( editorStore ) as unknown as EditorSelectors;
		const blockEditor = select(
			blockEditorStore
		) as unknown as BlockEditorSelectors;

		const content = editor.getEditedPostContent() ?? '';
		const plain = content.replace( /<[^>]+>/g, ' ' );
		const words = plain.split( /\s+/ ).filter( Boolean );
		const wordCount = words.length;

		const blocks = flatten( blockEditor.getBlocks() );

		const imagesMissingAlt = blocks.filter(
			( b ) =>
				( b.name === 'core/image' || b.name === 'newsroom/figure' ) &&
				! String( b.attributes?.alt ?? '' ).trim()
		).length;

		const sourceCount = blocks.filter( ( b ) => {
			if ( b.name === 'newsroom/byline' ) {
				return Boolean( String( b.attributes?.source ?? '' ).trim() );
			}
			if ( b.name === 'newsroom/pull-quote-sourced' ) {
				return Boolean( String( b.attributes?.source ?? '' ).trim() );
			}
			return false;
		} ).length;

		const status = editor.getEditedPostAttribute( 'status' ) as string;
		const date = editor.getEditedPostAttribute( 'date' ) as string | null;

		return {
			wordCount,
			readMinutes: Math.max( 1, Math.round( wordCount / WORDS_PER_MINUTE ) ),
			imagesMissingAlt,
			sourceCount,
			isScheduled: status === 'future',
			publishDate: date,
		};
	}, [] );

	return (
		<PanelBody title={ __( 'Newsroom checks', 'newsroom-studio' ) }>
			<ul className="nrs-editorial__metrics">
				<li>
					<strong>{ stats.readMinutes }</strong>{ ' ' }
					{ _n( 'min read', 'mins read', stats.readMinutes, 'newsroom-studio' ) }
					<span className="nrs-editorial__sub">
						{ sprintf(
							/* translators: %d: word count */
							__( '%d words', 'newsroom-studio' ),
							stats.wordCount
						) }
					</span>
				</li>
				<li>
					<strong>{ stats.sourceCount }</strong>{ ' ' }
					{ _n(
						'attributed source',
						'attributed sources',
						stats.sourceCount,
						'newsroom-studio'
					) }
				</li>
			</ul>

			{ stats.imagesMissingAlt > 0 ? (
				<Notice status="warning" isDismissible={ false }>
					{ sprintf(
						/* translators: %d: number of images */
						_n(
							'%d image is missing alt text — fix before publishing.',
							'%d images are missing alt text — fix before publishing.',
							stats.imagesMissingAlt,
							'newsroom-studio'
						),
						stats.imagesMissingAlt
					) }
				</Notice>
			) : (
				<Notice status="success" isDismissible={ false }>
					{ __( 'All images have alt text.', 'newsroom-studio' ) }
				</Notice>
			) }

			{ stats.sourceCount === 0 && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'No attributed sources yet. Add a byline or sourced pull quote.',
						'newsroom-studio'
					) }
				</Notice>
			) }

			{ stats.isScheduled && stats.publishDate && (
				<Notice status="info" isDismissible={ false }>
					{ sprintf(
						/* translators: %s: publish date */
						__( 'Embargoed until %s.', 'newsroom-studio' ),
						new Date( stats.publishDate ).toLocaleString( 'en-AU' )
					) }
				</Notice>
			) }
		</PanelBody>
	);
}

registerPlugin( 'newsroom-studio-editorial', {
	icon: megaphone,
	render: () => (
		<>
			<PluginSidebarMoreMenuItem
				target="newsroom-studio-editorial-sidebar"
				icon={ megaphone }
			>
				{ __( 'Newsroom checks', 'newsroom-studio' ) }
			</PluginSidebarMoreMenuItem>
			<PluginSidebar
				name="newsroom-studio-editorial-sidebar"
				title={ __( 'Newsroom checks', 'newsroom-studio' ) }
				icon={ megaphone }
			>
				<EditorialPanel />
			</PluginSidebar>
		</>
	),
} );
