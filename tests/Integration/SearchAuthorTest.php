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

namespace SMF\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversMethod;
use SMF\Db\DatabaseApi as Db;
use SMF\Db\InsertType;
use SMF\Search\APIs\Standard;
use SMF\Search\SearchApi;

/**
 * Checks the author filter shared by the public message search APIs.
 */
#[CoversMethod(SearchApi::class, 'setUserQuery')]
class SearchAuthorTest extends IntegrationTestCase
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * Registered members and guests match irrespective of the name's case.
	 *
	 * Expected: both engines find the same fixture messages, preserve the
	 *           wildcard syntax and match literal percent and underscore.
	 * Guards:   bare LIKE comparisons on PostgreSQL missed authors whose
	 *           names differed in case from the search input.
	 *
	 * @link https://github.com/SimpleMachines/SMF/issues/9593
	 */
	public function testAuthorFiltersFoldCaseOnBothEngines(): void
	{
		$prefix = 'SearchAuthor' . bin2hex(random_bytes(6));
		$john = $this->makeMember($prefix . 'John');
		$jane = $this->makeMember($prefix . 'Jane Doe');
		$comma = $this->makeMember($prefix . 'Comma, Name');

		// The current display name, not the name stored in an old member post,
		// determines whether a registered member matches the filter.
		$member_post = $this->makeMessage($john, $prefix . 'Old Name');
		$guest_post = $this->makeMessage(0, $prefix . 'JOHN');
		$guest_only = $this->makeMessage(0, $prefix . 'Guest Name');
		$jane_post = $this->makeMessage($jane, $prefix . 'Jane Doe');
		$comma_post = $this->makeMessage($comma, $prefix . 'Comma, Name');
		$percent_post = $this->makeMessage(0, $prefix . 'Literal%Name');
		$percent_other = $this->makeMessage(0, $prefix . 'LiteralXName');
		$underscore_post = $this->makeMessage(0, $prefix . 'Under_score');
		$underscore_other = $this->makeMessage(0, $prefix . 'UnderXscore');

		$fixtures = [$member_post, $guest_post, $guest_only, $jane_post, $comma_post, $percent_post, $percent_other, $underscore_post, $underscore_other];

		$cases = [
			strtolower($prefix . 'John') => [$member_post, $guest_post],
			strtoupper($prefix . 'John') => [$member_post, $guest_post],
			$prefix . 'jOh*' => [$member_post, $guest_post],
			$prefix . 'jOh?' => [$member_post, $guest_post],
			strtolower($prefix . 'Guest Name') => [$guest_only],
			$prefix . 'GUEST*' => [$guest_only],
			strtolower($prefix . 'John, ' . $prefix . 'Jane Doe') => [$member_post, $guest_post, $jane_post],
			'"' . strtolower($prefix . 'Comma, Name') . '", ' . strtolower($prefix . 'John') => [$member_post, $guest_post, $comma_post],
			strtolower($prefix . 'Literal%Name') => [$percent_post],
			strtolower($prefix . 'Under_score') => [$underscore_post],
			$prefix . 'Not Found' => [],
		];

		foreach ($cases as $input => $expected) {
			$search = new Standard();
			$search->params['userspec'] = $input;
			(new \ReflectionMethod(SearchApi::class, 'setUserQuery'))->invoke($search);
			$filter = (new \ReflectionProperty(SearchApi::class, 'userQuery'))->getValue($search);

			$this->assertNotSame('', $filter, $input);

			$request = Db::$db->query(
				'SELECT m.id_msg
				FROM {db_prefix}messages AS m
				WHERE m.id_msg IN ({array_int:fixtures})
					AND ({raw:author_filter})
				ORDER BY m.id_msg',
				['fixtures' => $fixtures, 'author_filter' => $filter],
			);

			$this->assertNotFalse($request, $input);
			$actual = array_map(fn($row) => (int) $row['id_msg'], Db::$db->fetch_all($request));
			Db::$db->free_result($request);

			sort($expected);
			$this->assertSame($expected, $actual, $input);
		}
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Inserts a member within the test transaction.
	 */
	private function makeMember(string $name): int
	{
		$email = strtolower(str_replace([' ', ','], '', $name)) . '@example.com';

		return (int) Db::$db->insert(
			InsertType::Insert,
			'{db_prefix}members',
			[
				'member_name' => 'string',
				'real_name' => 'string',
				'email_address' => 'string',
				'email_address_ci' => 'string',
				'buddy_list' => 'string',
				'signature' => 'string',
				'ignore_boards' => 'string',
			],
			[[$name, $name, $email, $email, '', '', '']],
			['id_member'],
			1,
		);
	}

	/**
	 * Inserts a message within the test transaction.
	 */
	private function makeMessage(int $member, string $name): int
	{
		return (int) Db::$db->insert(
			InsertType::Insert,
			'{db_prefix}messages',
			[
				'id_member' => 'int',
				'poster_name' => 'string',
				'body' => 'string',
			],
			[[$member, $name, 'Author search regression test']],
			['id_msg'],
			1,
		);
	}
}
