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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SMF\Theme;

#[CoversClass(Theme::class)]
class ThemeTest extends TestCase
{
	/**
	 * A saved profile choice must not be masked by a stale session.
	 *
	 * @link https://github.com/SimpleMachines/SMF/issues/9860
	 */
	#[DataProvider('colorModeProvider')]
	public function testResolveColorMode(mixed $requested, mixed $saved, mixed $session, mixed $default, bool $guest, bool $allowed, string $expected): void
	{
		$method = new \ReflectionMethod(Theme::class, 'resolveColorMode');

		$this->assertSame($expected, $method->invoke(null, $requested, $saved, $session, $default, $guest, $allowed));
	}

	public static function colorModeProvider(): array
	{
		return [
			'saved dark' => [null, 'dark', 'light', 'light', false, true, 'dark'],
			'saved system' => [null, 'system', 'light', 'light', false, true, 'system'],
			'saved light' => [null, 'light', 'dark', 'dark', false, true, 'light'],
			'explicit change' => ['dark', 'light', 'light', 'light', false, true, 'dark'],
			'guest session' => [null, 'light', 'dark', 'light', true, true, 'dark'],
			'guest explicit change' => ['system', 'light', 'dark', 'light', true, true, 'system'],
			'no saved choice' => [null, null, 'system', 'light', false, true, 'system'],
			'forced default' => ['dark', 'dark', 'dark', 'light', false, false, 'light'],
			'invalid request' => [['dark'], 'system', 'light', 'light', false, true, 'system'],
			'invalid choices' => ['invalid', 'invalid', 'invalid', 'dark', false, true, 'dark'],
			'invalid default' => [null, null, null, 'invalid', true, true, 'light'],
		];
	}
}
