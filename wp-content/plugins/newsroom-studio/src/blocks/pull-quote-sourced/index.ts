import { registerBlockType } from '@wordpress/blocks';
import type { BlockConfiguration } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';
import save from './save';
import type { PullQuoteAttributes } from './types';
import './style.scss';

// title/category/attributes come from block.json (registered server-side via
// register_block_type); the editor only needs edit/save here.
registerBlockType(
	metadata.name,
	{ edit: Edit, save } as unknown as BlockConfiguration< PullQuoteAttributes >
);
