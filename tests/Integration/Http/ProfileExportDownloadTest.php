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

namespace SMF\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Malformed profile export download requests must fail cleanly before
 * constructing a file path or attempting to serve a file.
 */
#[CoversNothing]
class ProfileExportDownloadTest extends HttpTestCase
{
	/**
	 * Expected: HTTP 400 and no logged errors for invalid request parameters.
	 * Guards: the constructor previously accessed the unvalidated format and
	 * assigned null to a string property before execute() could reject it.
	 */
	#[DataProvider('invalidParameters')]
	public function testInvalidParametersAreRejected(string $parameters): void
	{
		$this->signInAsAdmin();
		$this->fetch('?action=profile;area=download;u=' . $this->adminId() . $parameters, 400);
		$this->assertNoErrorsLogged();
	}

	public static function invalidParameters(): iterable
	{
		yield 'missing format' => [';t=invalid'];
		yield 'empty format' => [';format=;t=invalid'];
		yield 'unsupported format' => [';format=unsupported;t=invalid'];
		yield 'array format' => [';format%5B%5D=XML;t=invalid'];
		yield 'missing token' => [';format=XML'];
		yield 'empty token' => [';format=XML;t='];
		yield 'array token' => [';format=XML;t%5B%5D=invalid'];
	}

	/**
	 * A supported format does not bypass the existing download-token check.
	 */
	public function testAnInvalidTokenIsStillRefused(): void
	{
		$this->signInAsAdmin();
		$this->fetch('?action=profile;area=download;u=' . $this->adminId() . ';format=XML;t=invalid', 403);
		$this->assertNoErrorsLogged();
	}
}
