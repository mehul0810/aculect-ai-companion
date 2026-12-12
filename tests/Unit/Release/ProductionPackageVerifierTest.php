<?php
/**
 * Production package verifier tests.
 *
 * @package Aculect\AICompanion\Tests\Unit\Release
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Release;

// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_mkdir, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec -- Package staging tests create disposable local fixtures and invoke the production CLI verifier.

use PHPUnit\Framework\TestCase;

/**
 * Verifies that release packages contain the Composer runtime required at boot.
 */
final class ProductionPackageVerifierTest extends TestCase {

	public function test_verifier_rejects_package_without_runtime_autoloader(): void {
		$package = $this->package_fixture();

		try {
			$result = $this->run_verifier( $package );

			self::assertSame( 1, $result['status'] );
			self::assertStringContainsString( 'vendor/autoload.php', $result['output'] );
		} finally {
			$this->remove_directory( dirname( $package ) );
		}
	}

	public function test_verifier_loads_required_oauth_runtime_interface_from_package_autoloader(): void {
		$package = $this->package_fixture();
		$this->write_file(
			$package . '/vendor/autoload.php',
			"<?php\nnamespace League\\OAuth2\\Server\\Repositories;\ninterface AccessTokenRepositoryInterface {}\n"
		);

		try {
			$result = $this->run_verifier( $package );

			self::assertSame( 0, $result['status'] );
			self::assertStringContainsString( 'Production package verification passed.', $result['output'] );
		} finally {
			$this->remove_directory( dirname( $package ) );
		}
	}

	public function test_verifier_rejects_transitive_runtime_drift(): void {
		$package = $this->package_fixture();
		try {
			$path = $package . '/vendor/composer/installed.json';
			$data = json_decode( file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );
			$data['packages'][0]['version'] = '0.0.0';
			$this->write_file( $path, json_encode( $data, JSON_THROW_ON_ERROR ) );
			$result = $this->run_verifier( $package );
			self::assertSame( 1, $result['status'] );
			self::assertStringContainsString( 'do not match the production lock', $result['output'] );
		} finally {
			$this->remove_directory( dirname( $package ) );
		}
	}

	public function test_verifier_rejects_generated_smoke_artifacts(): void {
		$package = $this->package_fixture();
		$this->write_file(
			$package . '/vendor/autoload.php',
			"<?php\nnamespace League\\OAuth2\\Server\\Repositories;\ninterface AccessTokenRepositoryInterface {}\n"
		);
		$this->write_file(
			$package . '/artifacts/smoke/release-fixture/latest/summary.json',
			"{\"status\":\"pass\"}\n"
		);

		try {
			$result = $this->run_verifier( $package );

			self::assertSame( 1, $result['status'] );
			self::assertStringContainsString( 'Development-only path is present: artifacts', $result['output'] );
		} finally {
			$this->remove_directory( dirname( $package ) );
		}
	}

	public function test_verifier_rejects_package_missing_either_reference_picker_asset(): void {
		foreach ( array( 'media-picker/v1/media-picker.html', 'content-picker/v1/content-picker.html' ) as $asset ) {
			$package = $this->package_fixture();
			$this->write_file(
				$package . '/vendor/autoload.php',
				"<?php\nnamespace League\\OAuth2\\Server\\Repositories;\ninterface AccessTokenRepositoryInterface {}\n"
			);
			self::assertTrue( unlink( $package . '/assets/mcp-apps/' . $asset ) );

			try {
				$result = $this->run_verifier( $package );

				self::assertSame( 1, $result['status'] );
				self::assertStringContainsString( 'Required production path is missing: assets/mcp-apps/' . $asset, $result['output'] );
			} finally {
				$this->remove_directory( dirname( $package ) );
			}
		}
	}

	public function test_verifier_rejects_internal_design_qa_notes(): void {
		$package = $this->package_fixture();
		$this->write_file(
			$package . '/vendor/autoload.php',
			"<?php\nnamespace League\\OAuth2\\Server\\Repositories;\ninterface AccessTokenRepositoryInterface {}\n"
		);
		$this->write_file( $package . '/design-qa.md', "Internal design QA notes.\n" );

		try {
			$result = $this->run_verifier( $package );

			self::assertSame( 1, $result['status'] );
			self::assertStringContainsString( 'Development-only path is present: design-qa.md', $result['output'] );
		} finally {
			$this->remove_directory( dirname( $package ) );
		}
	}

	public function test_verifier_rejects_missing_public_webmcp_asset(): void {
		$package = $this->package_fixture();
		try {
			self::assertTrue( unlink( $package . '/assets/js/webmcp.js' ) );
			$result = $this->run_verifier( $package );
			self::assertSame( 1, $result['status'] );
			self::assertStringContainsString( 'Required production path is missing: assets/js/webmcp.js', $result['output'] );
		} finally {
			$this->remove_directory( dirname( $package ) );
		}
	}

	public function test_distignore_excludes_generated_smoke_artifacts_from_package_staging(): void {
		$parent  = sys_get_temp_dir() . '/aculect-package-staging-' . bin2hex( random_bytes( 8 ) );
		$source  = $parent . '/source';
		$package = $parent . '/aculect-ai-companion';
		$root    = dirname( __DIR__, 3 );

		self::assertTrue( mkdir( $source, 0755, true ) );
		self::assertTrue( mkdir( $package, 0755, true ) );
		self::assertTrue( copy( $root . '/.distignore', $source . '/.distignore' ) );
		$this->write_file(
			$source . '/artifacts/smoke/release-fixture/latest/summary.json',
			"{\"status\":\"pass\"}\n"
		);
		$this->write_file( $source . '/aculect-ai-companion.php', "<?php\n" );
		$this->write_file( $source . '/design-qa.md', "Internal design QA notes.\n" );
		$this->write_file( $source . '/assets/mcp-apps/runtime/v1/fixture.html', "<p>Test fixture</p>\n" );
		$this->write_file( $source . '/src/Admin/McpApprovalQueue.php', "<?php\n" );
		$this->write_file( $source . '/src/Connectors/MCP/McpAppApprovalHandoff.php', "<?php\n" );
		$this->write_file( $source . '/src/Connectors/MCP/PendingApprovalInstaller.php', "<?php\n" );
		$this->write_file( $source . '/src/Connectors/MCP/PendingApprovalCanonicalizer.php', "<?php\n" );
		$this->write_file( $source . '/src/Connectors/MCP/PendingOperationApprovalStore.php', "<?php\n" );
		$this->write_file( $source . '/src/Connectors/MCP/Skills/AgentSkillsDiscoveryCatalog.php', "<?php\n" );

		try {
			$result = $this->run_package_staging( $source, $package );

			self::assertSame( 0, $result['status'], $result['output'] );
			self::assertFileExists( $package . '/aculect-ai-companion.php' );
			self::assertFileDoesNotExist( $package . '/artifacts' );
			self::assertFileDoesNotExist( $package . '/design-qa.md' );
			self::assertFileDoesNotExist( $package . '/assets/mcp-apps/runtime' );
			self::assertFileExists( $package . '/src/Admin/McpApprovalQueue.php' );
			self::assertFileExists( $package . '/src/Connectors/MCP/McpAppApprovalHandoff.php' );
			self::assertFileExists( $package . '/src/Connectors/MCP/PendingApprovalInstaller.php' );
			self::assertFileExists( $package . '/src/Connectors/MCP/PendingApprovalCanonicalizer.php' );
			self::assertFileExists( $package . '/src/Connectors/MCP/PendingOperationApprovalStore.php' );
			self::assertFileExists( $package . '/src/Connectors/MCP/Skills/AgentSkillsDiscoveryCatalog.php' );
		} finally {
			$this->remove_directory( $parent );
		}
	}

	/**
	 * Create the minimal production package fixture.
	 *
	 * @return string
	 */
	private function package_fixture(): string {
		$parent  = sys_get_temp_dir() . '/aculect-package-' . bin2hex( random_bytes( 8 ) );
		$package = $parent . '/aculect-ai-companion';

		self::assertTrue( mkdir( $package . '/build', 0755, true ) );
		$lock = json_decode( file_get_contents( dirname( __DIR__, 3 ) . '/composer.lock' ), true, 512, JSON_THROW_ON_ERROR );
		$this->write_file( $package . '/vendor/composer/installed.json', json_encode( array( 'dev' => false, 'packages' => $lock['packages'] ), JSON_THROW_ON_ERROR ) );
		$this->write_file( $package . '/assets/js/webmcp.js', '' );
		foreach ( array( 'src/WebMCP/WebMcpAssets.php', 'src/WebMCP/WebMcpRequestPolicy.php', 'src/Diagnostics/WebMcpReadiness.php' ) as $path ) {
			$this->write_file( $package . '/' . $path, "<?php\n" );
		}
		foreach ( array( 'index.asset.php', 'index.js', 'style-index.css', 'style-index-rtl.css' ) as $asset ) {
			$this->write_file( $package . '/build/' . $asset, '' );
		}
		foreach ( array( 'site-info/v1/site-info.html', 'site-audit/v1/site-audit.html', 'post-update/v1/post-update.html', 'pattern-picker/v1/pattern-picker.html', 'media-picker/v1/media-picker.html', 'content-picker/v1/content-picker.html', 'image-upload/v1/image-upload.html' ) as $asset ) {
			$this->write_file( $package . '/assets/mcp-apps/' . $asset, '' );
		}
		foreach ( array( 'wordpress-site-audit', 'content-optimization', 'wordpress-troubleshooting' ) as $skill ) {
			$this->write_file( $package . '/skills/core/' . $skill . '/SKILL.md', '' );
		}
		foreach ( array( 'src/Admin/McpApprovalQueue.php', 'src/Connectors/MCP/McpAppApprovalHandoff.php', 'src/Connectors/MCP/PendingApprovalInstaller.php', 'src/Connectors/MCP/PendingApprovalCanonicalizer.php', 'src/Connectors/MCP/PendingOperationApprovalStore.php', 'src/Connectors/MCP/Skills/AgentSkillsDiscoveryCatalog.php' ) as $path ) {
			$this->write_file( $package . '/' . $path, "<?php\n" );
		}

		return $package;
	}

	/**
	 * Run the production package verifier for a fixture.
	 *
	 * @param string $package Package directory.
	 * @return array{status: int, output: string}
	 */
	private function run_verifier( string $package ): array {
		$root    = dirname( __DIR__, 3 );
		$command = sprintf(
			'%s %s %s 2>&1',
			escapeshellarg( PHP_BINARY ),
			escapeshellarg( $root . '/bin/verify-production-package.php' ),
			escapeshellarg( $package )
		);
		$output  = array();
		$status  = 0;

		exec( $command, $output, $status );

		return array(
			'status' => $status,
			'output' => implode( "\n", $output ),
		);
	}

	/**
	 * Assemble a package fixture with the same exclusion mechanism used by CI.
	 *
	 * @param string $source Source fixture directory.
	 * @param string $package Package fixture directory.
	 * @return array{status: int, output: string}
	 */
	private function run_package_staging( string $source, string $package ): array {
		$command = sprintf(
			'rsync -rc --exclude-from=%s %s/ %s/ --delete --delete-excluded 2>&1',
			escapeshellarg( $source . '/.distignore' ),
			escapeshellarg( $source ),
			escapeshellarg( $package )
		);
		$output  = array();
		$status  = 0;

		exec( $command, $output, $status );

		return array(
			'status' => $status,
			'output' => implode( "\n", $output ),
		);
	}

	/**
	 * Write a fixture file, creating its parent directory.
	 *
	 * @param string $file File path.
	 * @param string $contents File contents.
	 */
	private function write_file( string $file, string $contents ): void {
		$directory = dirname( $file );
		if ( ! is_dir( $directory ) ) {
			self::assertTrue( mkdir( $directory, 0755, true ) );
		}

		self::assertNotFalse( file_put_contents( $file, $contents ) );
	}

	/**
	 * Remove a temporary fixture directory.
	 *
	 * @param string $directory Directory path.
	 */
	private function remove_directory( string $directory ): void {
		if ( ! is_dir( $directory ) ) {
			return;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $directory, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ( $iterator as $file ) {
			if ( $file->isDir() ) {
				rmdir( $file->getPathname() );
			} else {
				unlink( $file->getPathname() );
			}
		}

		rmdir( $directory );
	}
}
