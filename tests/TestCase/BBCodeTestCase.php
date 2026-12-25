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

namespace SMF\Tests\TestCase;

use PHPUnit\Framework\Attributes\DataProvider;
use SMF\BBCode\{BBCode, BBCodeInterface, GenericBBCode};
use SMF\IntegrationHook;
use SMF\Parser;
use SMF\Parsers\BBCodeParser;
use SMF\Tests\Integration\IntegrationTestCase;

/**
 * Base test case for classes implementing {@see BBCodeInterface}.
 *
 * Subclasses must declare {@see provideClassNameCases()}, but rather than
 * hand-rolling it, they should delegate to
 * {@see provideRegisteredClassNameCases()}, naming the specific class(es)
 * they're testing. That helper yields every currently-registered
 * {@see GenericBBCode} instance (since those aren't tied to any one class
 * name) plus any registered instance whose class matches one of the names
 * given, so a subclass's own list only has to name the non-generic
 * class(es) it cares about.
 *
 * If the class(es) under test are only registered via the integrate_bbc_codes
 * hook (rather than being part of core's built-in self::$codes), a subclass
 * should set {@see static::$integration_hook_function} to the name of its
 * hook callback. When set, it's only active for the duration of that
 * subclass's own test run and never leaks into other test classes.
 *
 * This abstract class provides tests that verify every registered BBCode
 * instance implements {@see BBCodeInterface} and has properties that conform
 * to the shapes documented in BBCode.php, and that BBCodes build and parse
 * correctly through {@see BBCodeParser}.
 */
abstract class BBCodeTestCase extends IntegrationTestCase
{
	/****************************
	 * Internal static properties
	 ****************************/

	/**
	 * Name of this subclass's integrate_bbc_codes hook callback, or null if
	 * the class(es) under test don't need one (i.e. they're already part of
	 * the core self::$codes registry).
	 */
	protected static ?string $integration_hook_function = null;

	/****************
	 * Public methods
	 ****************/

	/**
	 * Each registered BBCode instance implements BBCodeInterface and its
	 * properties conform to the shapes documented in BBCode.php's docblocks:
	 *
	 *   - $tag: non-empty, lowercase alphanumeric string.
	 *   - $type: null or one of BBCode's TYPE_* constants (nothing else).
	 *   - $parameters: if set, an array of arrays, each using only the
	 *     documented keys (match, quoted, validate, value, optional, default),
	 *     and never setting both 'value' and 'validate' on the same parameter.
	 *   - $quoted: if set, only on parsed_equals/unparsed_equals types, and
	 *     only 'optional' or 'required'.
	 *   - $trim: one of '', 'inside', 'outside', 'both'.
	 *   - $content: if set, only on types that support it (unparsed_content,
	 *     closed, unparsed_commas_content, unparsed_equals_content), and never
	 *     alongside $before/$after (the docblocks say $before/$after are "only
	 *     used when $content is not used").
	 *   - $require_parents / $require_children / $disallow_children /
	 *     $parsed_tags_allowed: if set, arrays of tag-name strings.
	 *
	 * Tests the actual loaded object instance from provideClassNameCases()
	 * (i.e. the real runtime state after construction and the
	 * integrate_bbc_codes hook have run), not a class's declared defaults.
	 *
	 * Expected: each instance from provideClassNameCases() is a BBCodeInterface
	 *           whose properties follow the documented shapes above.
	 */
	#[DataProvider('provideClassNameCases')]
	public function testImplementsBBCodeInterface(BBCodeInterface $code): void
	{
		$this->assertInstanceOf(BBCode::class, $code);

		$class_name = $code::class;

		$this->assertTrue(isset($code->tag), "{$class_name} must set \$tag.");
		$this->assertIsString($code->tag, "{$class_name} \$tag must be a string.");
		$this->assertNotSame('', $code->tag, "{$class_name} \$tag must not be empty.");
		$this->assertMatchesRegularExpression(
			'/^[a-z][a-z0-9]*$/',
			$code->tag,
			"{$class_name} \$tag ('{$code->tag}') must be lowercase alphanumeric, per \"should be lowercase!\".",
		);

		$valid_types = [
			BBCode::TYPE_PARSED_CONTENT,
			BBCode::TYPE_PARSED_EQUALS,
			BBCode::TYPE_UNPARSED_EQUALS,
			BBCode::TYPE_UNPARSED_COMMAS,
			BBCode::TYPE_CLOSED,
			BBCode::TYPE_UNPARSED_CONTENT,
			BBCode::TYPE_UNPARSED_COMMAS_CONTENT,
			BBCode::TYPE_UNPARSED_EQUALS_CONTENT,
		];
		$type = $code->type ?? null;
		$this->assertContains($type, $valid_types, "{$class_name} \$type ('{$type}') must be null or one of BBCode's TYPE_* constants.");

		if (!empty($code->parameters)) {
			$this->assertIsArray($code->parameters, "{$class_name} \$parameters must be an array.");

			$allowed_keys = ['match', 'quoted', 'validate', 'value', 'optional', 'default'];

			foreach ($code->parameters as $param_name => $param_def) {
				$this->assertIsArray(
					$param_def,
					"{$class_name} \$parameters['{$param_name}'] must itself be an array.",
				);

				$unknown_keys = array_diff(array_keys($param_def), $allowed_keys);
				$this->assertSame(
					[],
					$unknown_keys,
					"{$class_name} \$parameters['{$param_name}'] has unrecognized keys: " . implode(', ', $unknown_keys),
				);

				$this->assertFalse(
					isset($param_def['value']) && isset($param_def['validate']),
					"{$class_name} \$parameters['{$param_name}'] sets both 'value' and 'validate'; the docblock says \"Either value or validate may be used, not both.\"",
				);
			}
		}

		if (isset($code->quoted)) {
			$this->assertContains(
				$type,
				[BBCode::TYPE_UNPARSED_EQUALS, BBCode::TYPE_PARSED_EQUALS],
				"{$class_name} sets \$quoted, but \$quoted is documented as valid \"When type is 'unparsed_equals' or 'parsed_equals' only\" (actual type: '{$type}').",
			);

			$this->assertContains(
				$code->quoted,
				['optional', 'required'],
				"{$class_name} \$quoted ('{$code->quoted}') must be 'optional' or 'required'.",
			);
		}

		$this->assertContains(
			$code->trim ?? '',
			['', 'inside', 'outside', 'both'],
			"{$class_name} \$trim must be '', 'inside', 'outside', or 'both'.",
		);

		$content_capable_types = [
			BBCode::TYPE_UNPARSED_CONTENT,
			BBCode::TYPE_CLOSED,
			BBCode::TYPE_UNPARSED_COMMAS_CONTENT,
			BBCode::TYPE_UNPARSED_EQUALS_CONTENT,
		];

		if (!empty($code->content)) {
			$this->assertContains(
				$type,
				$content_capable_types,
				"{$class_name} sets \$content, but \$content is only documented for unparsed_content, closed, unparsed_commas_content, and unparsed_equals_content types (actual type: '{$type}').",
			);

			$this->assertTrue(
				empty($code->before) && empty($code->after),
				"{$class_name} sets \$content together with \$before/\$after; the docblock says \$before/\$after are \"only used when the \$content property is not used.\"",
			);
		}

		foreach (['require_parents', 'require_children', 'disallow_children', 'parsed_tags_allowed'] as $prop) {
			if (empty($code->{$prop})) {
				continue;
			}

			$this->assertIsArray($code->{$prop}, "{$class_name} \${$prop} must be an array.");

			foreach ($code->{$prop} as $tag_name) {
				$this->assertIsString($tag_name, "{$class_name} \${$prop} must contain only tag-name strings.");
				$this->assertNotSame('', $tag_name, "{$class_name} \${$prop} must not contain empty tag names.");
				$this->assertContains($tag_name, array_column(Parser::getBBCodes(), 'tag'));
			}
		}
	}

	/**
	 * A BBCode is built from its parameters and parses back to them.
	 *
	 * Expected: for each case in provideBBCodeCases(), BBCodeParser::parse()
	 *           parses that BBCode into its defined HTML.
	 */
	#[DataProvider('provideBBCodeCases')]
	public function testBBCode(array|string $tag, string $test, string $expected): void
	{
		if (!empty($tag)) {
			foreach ((array) $tag as $t) {
				$this->assertContains($t, array_column(Parser::getBBCodes(), 'tag'));
			}
		}

		$this->assertSame($expected, Parser::transform($test, Parser::INPUT_BBC));
		$this->assertSame($expected, Parser::transform($test, Parser::INPUT_BBC, Parser::OUTPUT_HTML, ['parse_tags' => (array) $tag]));
	}

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Provides the BBCodeInterface instances to test.
	 *
	 * Subclasses should delegate to {@see provideRegisteredClassNameCases()},
	 * passing the specific class name(s) under test; GenericBBCode instances
	 * are always included automatically, so there's no need to name those.
	 *
	 * @return iterable<array{0: BBCodeInterface}>
	 */

	/**
	 * @return iterable<string, array{
	 *     0: array<string, string>|string,
	 *     1: string,
	 *     2: string,
	 * }>
	 */
	abstract public static function provideBBCodeCases(): iterable;

	/**
	 * Yields every registered {@see GenericBBCode} instance, plus every
	 * registered instance whose class is in $class_names.
	 *
	 * Subclasses that only add BBCodes through the integrate_bbc_codes hook
	 * should set {@see static::$integration_hook_function}.
	 *
	 * @param list<class-string> $class_names
	 *
	 * @return iterable<array{0: BBCodeInterface}>
	 */
	public static function provideClassNameCases(): iterable
	//~ protected static function provideRegisteredClassNameCases(array $class_names = []): iterable
	{
		$guard = new \ReflectionProperty(BBCodeParser::class, 'integrate_bbc_codes_done');
		$guard->setValue(null, false);

		if (static::$integration_hook_function !== null) {
			IntegrationHook::add('integrate_bbc_codes', static::$integration_hook_function, false);
		}

		foreach (BBCodeParser::getCodes() as $code) {
			//~ if ($code instanceof GenericBBCode || \in_array($code::class, $class_names, true)) {
				yield [$code];
			//~ }
		}

		if (static::$integration_hook_function !== null) {
			IntegrationHook::remove('integrate_bbc_codes', static::$integration_hook_function, false);
		}
	}
}
