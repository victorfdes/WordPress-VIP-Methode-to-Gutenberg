export type KeyFactsVariant = 'at-a-glance' | 'why-it-matters' | 'the-context';

export interface KeyFactsAttributes {
	heading: string;
	variant: KeyFactsVariant;
	facts: string[];
}
