<?php
/**
 * Read-only compatibility checks on disposable WordPress installations.
 *
 * @package Aculect\AICompanion
 */

use Aculect\AICompanion\Connectors\MCP\AbilitiesRegistry;
use Aculect\AICompanion\Connectors\MCP\MediaAuditUsage;
use Aculect\AICompanion\Connectors\MCP\WordPressAbilitiesDiagnostics;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

if ( ! isset( rest_get_server()->get_routes()['/aculect-ai-companion/v1/settings-payload'] ) ) {
	WP_CLI::error( 'Settings route missing.' );
}
if ( version_compare( get_bloginfo( 'version' ), '6.9', '<' ) ) {
	$state = ( new WordPressAbilitiesDiagnostics() )->runtime_context();
	if ( 'runtime_unavailable' !== $state['registration_status'] || ! ( new AbilitiesRegistry() )->module( 'media.audit_usage' ) ) {
		WP_CLI::error( 'MCP fallback unavailable before native Abilities support.' );
	}
}

// Exercise the core HTML and block parsers without persisting any fixture data.
$fixture = new WP_Post(
	(object) array(
		'ID'           => 0,
		'post_content' => '<img data-class="wp-image-42" class="alignleft wp-image-41"><!-- wp:image {"id":41} /--><!-- wp:navigation-link {"id":42} /-->',
	)
);
$matches = MediaAuditUsage::matches(
	$fixture,
	array(
		41 => array( 'url' => '' ),
		42 => array( 'url' => '' ),
	),
	array()
);
if ( array( 41 => array( 'wp_image_class', 'block_attribute_id' ) ) !== $matches ) {
	WP_CLI::error( 'Unexpected attachment evidence from core parsers.' );
}
