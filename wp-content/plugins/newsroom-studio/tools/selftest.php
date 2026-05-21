<?php
/**
 * Standalone pipeline self-test (dev tool, not loaded by the plugin).
 *
 * Boots WordPress, runs the bundled sample through the Migrator, and prints the
 * generated block markup. Run from inside the container:
 *
 *   php wp-content/plugins/newsroom-studio/tools/selftest.php
 *
 * @package NewsroomStudio
 */

require '/var/www/html/wp-load.php';

require __DIR__ . '/../includes/class-methode-parser.php';
require __DIR__ . '/../includes/class-block-serializer.php';
require __DIR__ . '/../includes/class-migrator.php';

$xml = file_get_contents( __DIR__ . '/../samples/methode-article.xml' );

$model = ( new NewsroomStudio\Methode_Parser() )->parse( $xml );
echo "Title: {$model['title']}\n";
echo 'GUID:  ' . $model['guid'] . "\n";
echo 'Nodes: ' . count( $model['nodes'] ) . "\n";
echo str_repeat( '-', 60 ) . "\n";
foreach ( $model['nodes'] as $node ) {
	echo '  • ' . $node['type'] . "\n";
}
echo str_repeat( '-', 60 ) . "\n\n";

$content = ( new NewsroomStudio\Block_Serializer() )->serialize( $model['nodes'] );
echo $content . "\n";
