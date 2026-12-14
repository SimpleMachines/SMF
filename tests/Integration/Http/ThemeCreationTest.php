<?php

/**
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2026 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 * @version 3.0 Alpha 5-dev
 */

declare(strict_types=1);

namespace SMF\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\CoversNothing;
use SMF\Config;
use SMF\Db\DatabaseApi as Db;

/**
 * Tests the two ways of creating a theme from the default theme.
 */
#[CoversNothing]
class ThemeCreationTest extends HttpTestCase
{
	/*****************
	 * Class constants
	 *****************/

	private const INHERITED = [
		'css/admin.css',
		'css/calendar.css',
		'css/calendar.rtl.css',
		'css/responsive.css',
		'css/rtl.css',
		'scripts/theme.js',
	];

	/****************
	 * Public methods
	 ****************/

	public function testLightweightCopyInheritsSecondaryAssets(): void
	{
		$this->checkThemeCopy(true);
	}

	public function testConventionalCopyStillIncludesSecondaryAssets(): void
	{
		$this->checkThemeCopy(false);
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Creates a theme through the administration form and checks its files.
	 *
	 * @param bool $lightweight Whether to inherit secondary assets.
	 */
	private function checkThemeCopy(bool $lightweight): void
	{
		$name = 'creation_test_' . bin2hex(random_bytes(8));
		$dir = Config::$boarddir . '/Themes/' . $name;
		$default = Config::$boarddir . '/Themes/default';
		$settings = [
			'knownThemes' => Config::$modSettings['knownThemes'],
			'enableThemes' => Config::$modSettings['enableThemes'],
		];

		try {
			$this->signInAsAdmin();
			$page = $this->http->get('?action=admin');
			$form = '//form[.//input[@name="admin_pass"]]';

			if ($page->xpath($form)->length > 0) {
				$this->submitForm($page, ['admin_pass' => self::adminPassword()], $form);
			}

			$page = $this->fetch('?action=admin;area=theme;sa=admin');
			$form = '//form[.//input[@name="save_copy"]]';
			$fields = ['copy' => $name, 'save_copy' => '1'];

			if ($lightweight) {
				$fields['inherit_assets'] = '1';
			}

			$this->submitForm($page, $fields, $form);

			foreach (['index.php', 'index.template.php', 'css/index.css', 'images/smflogo.svg', 'images/boardicons.png', 'images/thumbnail.png', 'languages/en_US/ThemeStrings.php'] as $file) {
				$this->assertFileEquals($default . '/' . $file, $dir . '/' . $file);
			}

			$this->assertFileExists($dir . '/theme_info.xml');

			foreach (self::INHERITED as $file) {
				if ($lightweight) {
					$this->assertFileDoesNotExist($dir . '/' . $file);
					$this->assertFileExists($default . '/' . $file);
				} else {
					$this->assertFileEquals($default . '/' . $file, $dir . '/' . $file);
				}
			}

			if ($lightweight) {
				$this->assertFileExists($dir . '/css/index.php');
				$this->assertFileExists($dir . '/scripts/index.php');
			}

			$row = $this->queryRow(
				'SELECT id_theme
				FROM {db_prefix}themes
				WHERE variable = {literal:theme_dir}
					AND value = {string:dir}',
				['dir' => $dir],
			);
			$this->assertGreaterThan(1, (int) ($row['id_theme'] ?? 0));
			$this->assertNoErrorsLogged('Creating a theme logged an error.');
		} finally {
			$row = $this->queryRow(
				'SELECT id_theme
				FROM {db_prefix}themes
				WHERE variable = {literal:theme_dir}
					AND value = {string:dir}',
				['dir' => $dir],
			);

			if ((int) ($row['id_theme'] ?? 0) > 1) {
				Db::$db->query(
					'DELETE FROM {db_prefix}themes
					WHERE id_theme = {int:theme}',
					['theme' => (int) $row['id_theme']],
				);
			}

			Config::updateModSettings($settings);

			if (is_dir($dir)) {
				$files = new \RecursiveIteratorIterator(
					new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
					\RecursiveIteratorIterator::CHILD_FIRST,
				);

				foreach ($files as $file) {
					if ($file->isDir()) {
						rmdir($file->getPathname());
					} else {
						unlink($file->getPathname());
					}
				}

				rmdir($dir);
			}
		}
	}
}
