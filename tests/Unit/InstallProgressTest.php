<?php

/**
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2026 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 *
 * @version 3.0 Alpha 5-dev
 */

declare(strict_types=1);

namespace SMF\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use SMF\Maintenance\InstallProgress;

/**
 * Covers the web installer's session-based step tracking.
 */
#[CoversClass(InstallProgress::class)]
final class InstallProgressTest extends TestCase
{
	/*********************
	 * Internal properties
	 *********************/

	/**
	 * @var ?array The session before this test.
	 */
	private ?array $original_session;

	/****************
	 * Public methods
	 ****************/

	public function setUp(): void
	{
		$this->original_session = $_SESSION ?? null;
		$_SESSION = [];
	}

	public function tearDown(): void
	{
		if ($this->original_session === null) {
			unset($_SESSION);
		} else {
			$_SESSION = $this->original_session;
		}
	}

	/**
	 * A new session cannot skip ahead of the welcome page.
	 *
	 * Expected: step 0 is accepted and steps 1 through 6 redirect to 0.
	 * Guards:   a request for a later step used to bypass the prerequisite
	 *           steps in Maintenance::execute().
	 *
	 * @link https://github.com/SimpleMachines/SMF/issues/8959
	 */
	public function testNewSessionCanOnlyVisitWelcome(): void
	{
		$this->assertNull(InstallProgress::getStep());
		$this->assertNull(InstallProgress::getRedirectStep('0'));

		foreach (range(1, 6) as $step) {
			$this->assertSame(0, InstallProgress::getRedirectStep((string) $step));
		}
	}

	/**
	 * Reaching the welcome page is distinct from having no progress.
	 */
	public function testWelcomeProgressIsDistinctFromNoProgress(): void
	{
		InstallProgress::saveStep(0);

		$this->assertSame(0, InstallProgress::getStep());

		InstallProgress::saveStep(null);

		$this->assertNull(InstallProgress::getStep());
	}

	/**
	 * A resumed session accepts its current page or an explicit restart.
	 */
	public function testResumedSessionCannotSkipOrSubmitAnOldStep(): void
	{
		foreach (range(1, 6) as $step) {
			InstallProgress::saveStep($step);

			$this->assertNull(InstallProgress::getRedirectStep((string) $step));
			$this->assertNull(InstallProgress::getRedirectStep('0'));
			$this->assertSame($step, InstallProgress::getRedirectStep((string) ($step + 1)));

			if ($step > 1) {
				$this->assertSame($step, InstallProgress::getRedirectStep((string) ($step - 1)));
			}
		}
	}

	/**
	 * Invalid step values redirect to the last reached page.
	 */
	public function testMalformedStepRedirectsToCurrentStep(): void
	{
		InstallProgress::saveStep(2);

		foreach (['-1', 'abc', '2.5', ['2'], '99'] as $step) {
			$this->assertSame(2, InstallProgress::getRedirectStep($step));
		}
	}

	/**
	 * Clearing progress does not affect a different installation.
	 */
	public function testClearingProgressIsScopedToThisInstallation(): void
	{
		$other_settings_file = SMF_SETTINGS_FILE . '.other';
		$_SESSION['smf_install_step'][$other_settings_file] = 5;

		InstallProgress::saveStep(6);
		InstallProgress::saveStep(null);

		$this->assertNull(InstallProgress::getStep());
		$this->assertSame(0, InstallProgress::getRedirectStep('6'));
		$this->assertSame(5, $_SESSION['smf_install_step'][$other_settings_file]);
	}
}
