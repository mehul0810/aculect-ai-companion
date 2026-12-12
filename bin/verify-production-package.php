#!/usr/bin/env php
<?php
/**
 * Verify that a prepared plugin package contains production files only.
 *
 * @package Aculect_AI_Companion
 */

declare(strict_types=1);

// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- This CLI verifier uses bounded local files and subprocesses to inspect a prepared package.

$root_dir    = dirname( __DIR__ );
$release_dir = $argv[1] ?? $root_dir . '/release';
$release_dir = rtrim( (string) $release_dir, '/\\' );

if ( '' === $release_dir || ! is_dir( $release_dir ) ) {
	fwrite( STDERR, "Release directory does not exist: {$release_dir}\n" );
	exit( 1 );
}

$failures = array();

$required_paths = array(
	'build/index.asset.php',
	'build/index.js',
	'build/style-index.css',
	'build/style-index-rtl.css',
	'vendor/autoload.php',
	'vendor/composer/installed.json',
	'assets/js/webmcp.js',
	'src/WebMCP/WebMcpAssets.php',
	'src/WebMCP/WebMcpRequestPolicy.php',
	'src/Diagnostics/WebMcpReadiness.php',
	'assets/mcp-apps/site-info/v1/site-info.html',
	'assets/mcp-apps/site-audit/v1/site-audit.html',
	'assets/mcp-apps/post-update/v1/post-update.html',
	'assets/mcp-apps/pattern-picker/v1/pattern-picker.html',
	'assets/mcp-apps/media-picker/v1/media-picker.html',
	'assets/mcp-apps/content-picker/v1/content-picker.html',
	'assets/mcp-apps/image-upload/v1/image-upload.html',
	'src/Admin/McpApprovalQueue.php',
	'src/Connectors/MCP/McpAppApprovalHandoff.php',
	'src/Connectors/MCP/PendingApprovalInstaller.php',
	'src/Connectors/MCP/PendingApprovalCanonicalizer.php',
	'src/Connectors/MCP/PendingOperationApprovalStore.php',
	'src/Connectors/MCP/Skills/AgentSkillsDiscoveryCatalog.php',
	'skills/core/wordpress-site-audit/SKILL.md',
	'skills/core/content-optimization/SKILL.md',
	'skills/core/wordpress-troubleshooting/SKILL.md',
);

foreach ( $required_paths as $required_path ) {
	if ( ! file_exists( $release_dir . '/' . $required_path ) ) {
		$failures[] = "Required production path is missing: {$required_path}";
	}
}

$autoload_file = $release_dir . '/vendor/autoload.php';
if ( file_exists( $autoload_file ) ) {
	require_once $autoload_file;

	if ( ! interface_exists( 'League\\OAuth2\\Server\\Repositories\\AccessTokenRepositoryInterface' ) ) {
		$failures[] = 'Required OAuth2 Server runtime interface is not loadable from vendor/autoload.php.';
	}
}

$forbidden_paths = array(
	'.codex',
	'.distignore',
	'.editorconfig',
	'.git',
	'.github',
	'.gitignore',
	'.nvmrc',
	'.wordpress-org',
	'AGENTS.md',
	'artifacts',
	'CONTRIBUTING.md',
	'README.md',
	'SECURITY.md',
	'bin',
	'docs',
	'scripts',
	'TESTING.md',
	'RELEASE.md',
	'assets/mcp-apps/runtime',
	'DESIGN.md',
	'design-qa.md',
	'composer.json',
	'composer.lock',
	'eslint.config.cjs',
	'webpack.config.js',
	'node_modules',
	'package-lock.json',
	'package.json',
	'phpcs.xml.dist',
	'phpstan-bootstrap.php',
	'phpstan-baseline.neon',
	'phpstan.neon.dist',
	'phpunit.xml.dist',
	'tests',
	'vendor/bin',
);

foreach ( $forbidden_paths as $forbidden_path ) {
	if ( file_exists( $release_dir . '/' . $forbidden_path ) ) {
		$failures[] = "Development-only path is present: {$forbidden_path}";
	}
}

$forbidden_file_names = array(
	'build-phar.sh',
	'build_phar.php',
	'phpstan.neon',
	'phpstan.neon.dist',
	'phpunit.xml',
	'phpunit.xml.dist',
	'psalm.xml',
);

$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $release_dir, FilesystemIterator::SKIP_DOTS )
);

foreach ( $iterator as $file ) {
	if ( ! $file instanceof SplFileInfo || ! $file->isFile() ) {
		continue;
	}

	$file_name = $file->getFilename();
	if ( in_array( $file_name, $forbidden_file_names, true ) ) {
		$relative_path = ltrim( str_replace( $release_dir, '', $file->getPathname() ), '/\\' );
		$failures[]    = "Development-only file is present: {$relative_path}";
	}

	if ( preg_match( '/^CODE-REVIEW.*\.md$/', $file_name ) ) {
		$relative_path = ltrim( str_replace( $release_dir, '', $file->getPathname() ), '/\\' );
		$failures[]    = "Internal review file is present: {$relative_path}";
	}
}

$root_composer_file      = $root_dir . '/composer.json';
$installed_composer_file = $release_dir . '/vendor/composer/installed.json';

// Compare the complete runtime lock, including transitive version and source drift.
if ( is_file( $installed_composer_file ) ) {
	$lock      = json_decode( (string) file_get_contents( $root_dir . '/composer.lock' ), true, 512, JSON_THROW_ON_ERROR );
	$inventory = json_decode( (string) file_get_contents( $installed_composer_file ), true, 512, JSON_THROW_ON_ERROR );
	$identity  = static function ( array $packages ): array {
		$rows = array();
		foreach ( $packages as $package ) {
			$rows[] = array( $package['name'], $package['version'], $package['source']['reference'] ?? null, $package['dist']['reference'] ?? null );
		}
		sort( $rows );
		return $rows;
	};
	if ( false !== ( $inventory['dev'] ?? null ) || $identity( $lock['packages'] ) !== $identity( $inventory['packages'] ?? array() ) ) {
		$failures[] = 'Installed Composer packages do not match the production lock.';
	}
}

if ( file_exists( $root_composer_file ) && file_exists( $installed_composer_file ) ) {
	$root_composer = json_decode( (string) file_get_contents( $root_composer_file ), true );
	$installed     = json_decode( (string) file_get_contents( $installed_composer_file ), true );

	if ( is_array( $root_composer ) && is_array( $installed ) ) {
		$dev_packages       = array_keys( $root_composer['require-dev'] ?? array() );
		$installed_packages = $installed['packages'] ?? $installed;
		$installed_names    = array();

		if ( is_array( $installed_packages ) ) {
			foreach ( $installed_packages as $package ) {
				if ( is_array( $package ) && isset( $package['name'] ) ) {
					$installed_names[] = (string) $package['name'];
				}
			}
		}

		$shipped_dev_packages = array_values( array_intersect( $dev_packages, $installed_names ) );
		if ( array() !== $shipped_dev_packages ) {
			$failures[] = 'Composer require-dev packages are present: ' . implode( ', ', $shipped_dev_packages );
		}
	}
}

if ( array() !== $failures ) {
	fwrite( STDERR, "Production package verification failed:\n" );
	foreach ( $failures as $failure ) {
		fwrite( STDERR, "- {$failure}\n" );
	}
	exit( 1 );
}

echo "Production package verification passed.\n";
