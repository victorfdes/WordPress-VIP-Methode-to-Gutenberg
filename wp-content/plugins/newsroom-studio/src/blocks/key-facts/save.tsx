/**
 * Dynamic block — rendered server-side by render.php.
 * Returning null keeps attributes in the block delimiter and avoids any
 * save/validation drift, which makes migrated content always valid.
 */
export default function save() {
	return null;
}
