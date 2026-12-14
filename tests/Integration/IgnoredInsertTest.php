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

use PHPUnit\Framework\Attributes\CoversClass;
use SMF\Db\APIs\MySQL;
use SMF\Db\APIs\PostgreSQL;
use SMF\Db\DatabaseApi as Db;
use SMF\Db\InsertType;
use SMF\Db\ReturnMode;

/**
 * Checks returned IDs and unique conflicts for ignored inserts on both engines.
 */
#[CoversClass(MySQL::class)]
#[CoversClass(PostgreSQL::class)]
#[CoversClass(Db::class)]
final class IgnoredInsertTest extends IntegrationTestCase
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * Ignored duplicates resolve their existing IDs instead of inventing new ones.
	 *
	 * Expected: repeated inserts return the original ID, mixed batches return
	 *           the IDs in input order, and unrelated unique conflicts do not
	 *           abort the transaction or return an ID from a previous row.
	 * Guards:   MySQL compared an InsertType enum to a string, bypassing its
	 *           duplicate lookup; PostgreSQL RETURNING omitted ignored rows
	 *           and its conflict target covered only one unique index.
	 *
	 * @link https://github.com/SimpleMachines/SMF/pull/8353
	 */
	public function testIgnoredInsertIdsAndConflicts(): void
	{
		$table = 'smf_ignore_test_' . bin2hex(random_bytes(6));
		$postgres = Db::$db->title === POSTGRE_TITLE;

		$this->assertNotFalse(Db::$db->query(
			'CREATE TEMPORARY TABLE ' . $table . ' (
				id ' . ($postgres ? 'SERIAL' : 'INT AUTO_INCREMENT') . ' PRIMARY KEY,
				word VARCHAR(100) NOT NULL UNIQUE,
				alternate VARCHAR(100) NOT NULL UNIQUE,
				payload VARCHAR(100)
			)' . ($postgres ? '' : ' ENGINE=InnoDB'),
		));

		try {
			$this->assertTrue(Db::$db->transaction('begin'));
			$columns = ['word' => 'string-100', 'alternate' => 'string', 'payload' => 'string'];
			$insert = static fn(array $rows, ReturnMode $mode = ReturnMode::SingleRow, string|InsertType $method = InsertType::Ignore) => Db::$db->insert(
				$method,
				$table,
				$columns,
				$rows,
				['id'],
				$mode,
			);

			$first = $insert([['apple', 'a', null]], method: InsertType::Insert);
			$this->assertIsInt($first);
			$this->assertGreaterThan(0, $first);
			$this->assertSame($first, $insert([['apple', 'a', null]]));
			$this->assertSame($first, $insert([['apple', 'a', null]], method: 'ignore'));

			if ($postgres) {
				$this->assertSame(0, Db::$db->affected_rows());
			}

			$ids = $insert([['apple', 'a', null], ['pear', 'p', 'fruit'], ['apple', 'a', null]], ReturnMode::MultiRow);

			if ($postgres) {
				$this->assertSame(1, Db::$db->affected_rows());
			}

			$pear = (int) $this->queryRow('SELECT id FROM ' . $table . ' WHERE word = {string:word}', ['word' => 'pear'])['id'];
			$this->assertGreaterThan(0, $pear);
			$this->assertNotSame($first, $pear);
			$this->assertSame([$first, $pear, $first], $ids);

			// A conflict with different values is not an exact existing row.
			$this->assertNull($insert([['apple', 'different', 'different']]));
			$this->assertSame([$first], $insert([['apple', 'a', null], ['apple', 'different', 'different']], ReturnMode::MultiRow));
			$this->assertNull($insert([['apple', 'a', null], ['apple', 'different', 'different']]));

			// Include the primary key in the insert so a conflict on another
			// unique index would have escaped PostgreSQL's old conflict target.
			Db::$db->insert(
				InsertType::Ignore,
				$table,
				['id' => 'int'] + $columns,
				[[10001, 'apple', 'unused', null], [10002, 'plum', 'p', null], [10003, 'peach', 'h', null]],
				['id'],
			);

			$this->assertSame(3, (int) $this->queryRow('SELECT COUNT(*) AS total FROM ' . $table)['total']);
			$this->assertSame(10003, (int) $this->queryRow('SELECT id FROM ' . $table . ' WHERE word = {string:word}', ['word' => 'peach'])['id']);
			$this->assertNoErrorsLogged();
		} finally {
			Db::$db->transaction('rollback');
			Db::$db->query('DROP TABLE ' . $table);
		}
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Uses an explicitly managed transaction around a temporary table.
	 *
	 * @return bool Whether the base class should begin a transaction.
	 */
	protected function usesTransaction(): bool
	{
		return false;
	}
}
