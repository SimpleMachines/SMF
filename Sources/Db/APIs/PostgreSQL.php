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

namespace SMF\Db\APIs;

use SMF\Config;
use SMF\Db\DatabaseApi;
use SMF\Db\DatabaseApiInterface;
use SMF\Db\InsertType;
use SMF\Db\ReturnMode;
use SMF\Debug\DebugUtils;
use SMF\ErrorHandler;
use SMF\IP;
use SMF\Lang;
use SMF\User;
use SMF\Utils;
use SMF\Uuid;

/**
 * Interacts with PostgreSQL databases.
 */
class PostgreSQL extends DatabaseApi implements DatabaseApiInterface
{
	/*******************
	 * Public properties
	 *******************/

	/**
	 *
	 */
	public string $title = POSTGRE_TITLE;

	/**
	 *
	 */
	public bool $sybase = true;

	/**
	 *
	 */
	public bool $mb4 = true;

	/**
	 *
	 */
	public bool $case_sensitive = true;

	/**
	 *
	 */
	public bool $support_ignore = true;

	/**
	 *
	 */
	public bool $regex_icu = false;

	/**
	 *
	 */
	public bool $regex_pcre = false;

	/**
	 *
	 */
	public bool $regex_tcl = true;

	/**
	 *
	 */
	public bool $regex_posix = true;

	/*********************
	 * Internal properties
	 *********************/

	/**
	 * @var object
	 *
	 * Temporary reference to a \PgSQL\Connection object.
	 * Might be the same as $this->connection, but might not be.
	 * Used to pass the correct connection to $this->replace__callback.
	 */
	protected $temp_connection;

	/**
	 * @var array
	 *
	 * Used to pass values to $this->replace__callback.
	 */
	protected $temp_values;

	/**
	 * @var object
	 *
	 * A prepared PostgreSQL statement (a PgSql\Result object).
	 */
	protected $error_data_prep;

	/**
	 * @var string
	 *
	 * Fulltext search language.
	 */
	protected $language_ftx;

	/**
	 * @var \PgSql\Result|false
	 *
	 * Result of most recent query (a PgSql\Result object).
	 */
	protected $last_result;

	/**
	 * @var mixed
	 *
	 * If not empty, overrides the returned value of $this->affected_rows().
	 * Stores the affected-row total for a compound insert.
	 */
	protected $replace_result;

	/**
	 * @var bool
	 *
	 * Whether we are currently in the middle of a transaction or not.
	 */
	protected $inTransaction;

	/**
	 * @var string
	 *
	 * Error message produced by a failed connection attempt.
	 */
	protected $connect_error;

	/**
	 * @var int
	 *
	 * Error code produced by a failed connection attempt.
	 */
	protected $connect_errno;

	/**
	 * @var array
	 *
	 * Cache for list_indexes() method.
	 */
	private array $index_cache = [];

	/****************
	 * Public methods
	 ****************/

	/**
	 *
	 */
	public function query(string $db_string, array $db_values = [], ?object $connection = null, ?string $identifier = null): object|bool
	{
		// Decide which connection to use.
		$connection = $connection ?? $this->connection;

		// Special queries that need processing.
		$replacements = [
			'profile_board_stats' => [
				'~COUNT\(\*\) \/ MAX\(b.num_posts\)~' => 'CAST(COUNT(*) AS DECIMAL) / CAST(b.num_posts AS DECIMAL)',
			],
			'ban_like' => [
				'/\bLIKE\b/' => 'ILIKE',
			],
		];

		// Special optimizer Hints
		$query_opt = [
			'load_board_info' => [
				'join_collapse_limit' => 1,
			],
			'calendar_get_events' => [
				'enable_seqscan' => 'off',
			],
		];

		if ($identifier !== null && isset($replacements[$identifier])) {
			$db_string = preg_replace(array_keys($replacements[$identifier]), array_values($replacements[$identifier]), $db_string);
		}

		// Limits need to be a little different.
		$db_string = preg_replace('~\sLIMIT\s(\d+|{int:.+}),\s*(\d+|{int:.+})\s*$~i', 'LIMIT $2 OFFSET $1', $db_string);

		if (trim($db_string) == '') {
			return false;
		}

		// Comments that are allowed in a query are preg_removed.
		$allowed_comments_from = [
			'~\'\X*?\'~s',
			'~\s+~s',
			'~/\*!40001 SQL_NO_CACHE \*/~',
			'~/\*!40000 USE INDEX \([A-Za-z\_]+?\) \*/~',
			'~/\*!40100 ON DUPLICATE KEY UPDATE id_msg = \d+ \*/~',
		];
		$allowed_comments_to = [
			' %s ',
			' ',
			'',
			'',
			'',
		];

		// One more query....
		self::$count++;

		$this->replace_result = null;

		if (!$this->disableQueryCheck && str_contains($db_string, '\'') && empty($db_values['security_override'])) {
			$this->error_backtrace('Invalid query string', 'Illegal character (\') used in query:' . "\n" . $db_string, true, __FILE__, __LINE__);
		}

		// Use "ORDER BY null" to prevent Mysql doing filesorts for Group By clauses without an Order By
		if (str_contains($db_string, 'GROUP BY') && !str_contains($db_string, 'ORDER BY') && preg_match('~^\s+SELECT~i', $db_string)) {
			// Add before LIMIT
			if ($pos = strpos($db_string, 'LIMIT ')) {
				$db_string = substr($db_string, 0, $pos) . "\t\t\tORDER BY null\n" . substr($db_string, $pos, \strlen($db_string));
			} else {
				// Append it.
				$db_string .= "\n\t\t\tORDER BY null";
			}
		}

		// Inject the values passed to this function.
		if (empty($db_values['security_override']) && (!empty($db_values) || str_contains($db_string, '{db_prefix}'))) {
			$db_string = $this->quote($db_string, $db_values, $connection);
		}

		// First, we clean strings out of the query, reduce whitespace, lowercase, and trim - so we can check it over.
		if (!$this->disableQueryCheck) {
			// Clear out escaped single quotes first, to make it simpler to ID & remove string literals
			$clean = str_replace('\'\'', ' ', $db_string);
			$clean = trim(strtolower(preg_replace($allowed_comments_from, $allowed_comments_to, $clean)));

			if (
				// Empty string?
				$clean === ''
				// Comments?  We don't use comments in our queries, we leave 'em outside!
				|| strpos($clean, '/*') > 2
				|| str_contains($clean, '--')
				|| str_contains($clean, ';')
				// Trying to change passwords, slow us down, or something?
				|| preg_match('~(^|[^a-z])sleep($|[^[_a-z])~s', $clean)
				|| preg_match('~(^|[^a-z])benchmark($|[^[a-z])~s', $clean)
			) {
				$this->error_backtrace('Invalid query string', 'Invalid query string:' . "\n" . $db_string, E_USER_ERROR, __FILE__, __LINE__);
			}
		}

		// Set optimize stuff
		if ($identifier !== null && isset($query_opt[$identifier])) {
			$query_hints = $query_opt[$identifier];
			$query_hints_set = '';

			if (isset($query_hints['join_collapse_limit'])) {
				$query_hints_set .= 'SET LOCAL join_collapse_limit = ' . $query_hints['join_collapse_limit'] . ';';
			}

			if (isset($query_hints['enable_seqscan'])) {
				$query_hints_set .= 'SET LOCAL enable_seqscan = ' . $query_hints['enable_seqscan'] . ';';
			}

			$db_string = $query_hints_set . $db_string;
		}

		// Debugging.
		if (DebugUtils::isDebugEnabled()) {
			// Get the file and line number this function was called.
			list($file, $line) = $this->error_backtrace('', '', 'return', __FILE__, __LINE__);

			if (!empty($_SESSION['debug_redirect'])) {
				self::$cache = array_merge($_SESSION['debug_redirect'], self::$cache);
				self::$count = \count(self::$cache) + 1;
				$_SESSION['debug_redirect'] = [];
			}

			// Don't overload it.
			self::$cache[self::$count]['q'] = self::$count < 50 ? $db_string : '...';
			self::$cache[self::$count]['f'] = $file;
			self::$cache[self::$count]['l'] = $line;
			self::$cache[self::$count]['s'] = ($st = microtime(true)) - TIME_START;
		}

		$this->last_result = @pg_query($connection, $db_string);

		// Debugging.
		if (DebugUtils::isDebugEnabled()) {
			self::$cache[self::$count]['t'] = microtime(true) - $st;
		}

		if ($this->last_result === false && empty($db_values['db_error_skip'])) {
			list($file, $line) = $this->error_backtrace('', '', 'return', __FILE__, __LINE__);
			$query_error = $this->error();

			// Nothing's defined yet... just die with it.
			if (empty(Utils::$context) || empty(Lang::$txt) || \defined('SMF_INSTALLING')) {
				die($query_error);
			}

			// Show an error message, if possible.
			Utils::$context['error_title'] = Lang::getTxt('database_error', file: 'General');
			$error_message = Lang::getTxt('try_again', file: 'General');

			if (isset(User::$me) && User::$me->allowedTo('admin_forum')) {
				$error_message = nl2br($query_error) . '<br>' . Lang::getTxt('file', file: 'General') . ': ' . $file . '<br>' . Lang::getTxt('line', file: 'General') . ': ' . $line;

				if (DebugUtils::isDebugEnabled()) {
					$error_message .= '<br><br>' . nl2br($db_string);
				}
			}

			ErrorHandler::log(Lang::getTxt('database_error', file: 'General') . ': ' . $query_error . (!empty(Config::$modSettings['enableErrorQueryLogging']) ? "\n\n{$db_string}" : ''), 'database', $file, $line);
			ErrorHandler::fatal($error_message, false);
		}

		return $this->last_result;
	}

	/**
	 *
	 */
	public function quote(string $db_string, array $db_values, ?object $connection = null): string
	{
		// Only bother if there's something to replace.
		if (str_contains($db_string, '{')) {
			// Do the quoting and escaping
			$db_string = preg_replace_callback(
				[
					// The literal type can have arbitrary content.
					'~{(literal):([^}]*)}~',
					// The column_ci type names a column inline rather than by key,
					// so that the column a comparison is case folding is visible
					// in the query itself. Only a column name, optionally
					// qualified by a table alias, is accepted.
					'~{(column_ci):([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)?)}~',
					// Everything else needs to be a key in $db_values.
					'~{([a-z_]+)(?::([a-zA-Z0-9_-]+))?}~',
				],
				fn($matches) => $this->replacement__callback($matches, $db_values, $connection ?? $this->connection),
				$db_string,
			);
		}

		$db_string = $this->backcompatQuoteFixes($db_string);

		return $db_string;
	}

	/**
	 *
	 */
	public function fetch_row(object $result): array|false|null
	{
		return pg_fetch_row($result);
	}

	/**
	 *
	 */
	public function fetch_assoc(object $result): array|false|null
	{
		return pg_fetch_assoc($result);
	}

	/**
	 *
	 */
	public function fetch_all(object $request): array
	{
		$return = @pg_fetch_all($request);

		return !empty($return) ? $return : [];
	}

	/**
	 *
	 */
	public function fetch_object(object $result, string $class = 'stdClass', array $args = []): object|false|null
	{
		return pg_fetch_object($result, null, $class, $args);
	}

	/**
	 *
	 */
	public function free_result(object $result): bool
	{
		return pg_free_result($result);
	}

	/**
	 *
	 */
	public function insert(string|InsertType $method, string $table, array $columns, array $data, array $keys, int|ReturnMode $returnmode = ReturnMode::Off, ?object $connection = null): int|array|null
	{
		$connection = $connection ?? $this->connection;

		$replace = '';

		// With nothing to insert, simply return.
		if (empty($table) || empty($data)) {
			return null;
		}

		// Convert to the InsertType.
		if (\is_string($method)) {
			// Force method to lower case
			$method = InsertType::tryFrom(strtolower($method)) ?? InsertType::Insert;
		}

		// Convert to the ReturnMode.
		if (\is_int($returnmode)) {
			// Force method to lower case
			$returnmode = ReturnMode::tryFrom($returnmode) ?? ReturnMode::Off;
		}

		// Ensure that $data is a multidimensional array.
		if (array_filter($data, fn($dataRow) => \is_array($dataRow)) !== $data) {
			// If backward compatibility mode is enabled, quietly clean up after
			// old mods that did the wrong thing. Otherwise, trigger an error.
			if (!empty(Config::$backward_compatibility)) {
				$data = [$data];
			} else {
				$this->error_backtrace(
					'Invalid data structure sent to the database.',
					'',
					E_USER_ERROR,
					__FILE__,
					__LINE__,
				);
			}
		}

		// Replace the prefix holder with the actual prefix.
		$table = str_replace('{db_prefix}', $this->prefix, $table);

		// Sanity check for replace is key part of the columns array
		if ($method == InsertType::Replace) {
			if (empty($keys)) {
				$this->error_backtrace(
					'When using the replace mode, the key column is a required entry.',
					'Change the method of db insert to insert or add the pk field to the key array',
					E_USER_ERROR,
					__FILE__,
					__LINE__,
				);
			}

			if (\count(array_intersect_key($columns, array_flip($keys))) !== \count($keys)) {
				$this->error_backtrace(
					'Primary Key field missing in insert call',
					'Change the method of db insert to insert or add the pk field to the columns array',
					E_USER_ERROR,
					__FILE__,
					__LINE__,
				);
			}
		}

		// PostgreSQL doesn't support replace: we implement a MySQL-compatible behavior instead
		if ($method === InsertType::Ignore) {
			// Ignore conflicts on any unique constraint, not just one selected index.
			$replace = ' ON CONFLICT DO NOTHING';
		} elseif ($method === InsertType::Replace) {
			// The columns in an ON CONFLICT statement must exactly match the columns
			// of some primary or unique index.
			$possibly_conflicting_columns = [];
			$column_names = array_keys($columns);

			foreach ($this->list_indexes($table, true) as $index) {
				if (
					// Skip if not a primary or unique index.
					!\in_array($index['type'], ['primary', 'unique'])
					// Skip if some of the columns in this index are not being inserted into.
					|| array_intersect($index['columns'], $column_names) !== $index['columns']
					// Prefer the primary index over others.
					|| ($index['type'] !== 'primary' && !empty($possibly_conflicting_columns))
				) {
					continue;
				}

				$possibly_conflicting_columns = $index['columns'];
			}

			if (!empty($possibly_conflicting_columns)) {
				$key_str = implode(',', $possibly_conflicting_columns);
				$col_str = '';
				$count = 0;

				// Make a list of the non-pk fields.
				foreach ($columns as $column_name => $type) {
					if (
						!\in_array($column_name, $possibly_conflicting_columns)
						&& $method == InsertType::Replace
					) {
						$col_str .= ($count > 0 ? ',' : '');
						$col_str .= $column_name . ' = EXCLUDED.' . $column_name;
						$count++;
					}
				}

				if ($method == InsertType::Replace && !empty($col_str)) {
					$replace = ' ON CONFLICT (' . $key_str . ') DO UPDATE SET ' . $col_str;
				} else {
					$replace = ' ON CONFLICT (' . $key_str . ') DO NOTHING';
				}
			}
		}

		$returning = '';
		$with_returning = false;

		// Let's build the returning string. (MySQL allows this only in normal mode)
		if (!empty($keys) && (\count($keys) > 0) && $returnmode !== ReturnMode::Off) {
			// We only take the first key.
			$returning = ' RETURNING ' . $keys[0];
			$with_returning = true;
		}

		// Apply any adjustments needed for backward compatibility.
		[$columns, $data, $keys] = $this->backcompatInsertFixes($table, $columns, $data, $keys);

		if (!empty($data)) {
			// Create the mold for a single row insert.
			$insertData = '(';

			foreach ($columns as $columnName => $type) {
				// Are we restricting the length?
				if (str_contains($type, 'string-')) {
					$insertData .= \sprintf('SUBSTRING({string:%1$s}, 1, ' . substr($type, 7) . '), ', $columnName);
				} else {
					$insertData .= \sprintf('{%1$s:%2$s}, ', $type, $columnName);
				}
			}
			$insertData = substr($insertData, 0, -2) . ')';

			// Create an array consisting of only the columns.
			$indexed_columns = array_keys($columns);

			// Here's where the variables are injected to the query.
			$insertRows = [];

			foreach ($data as $dataRow) {
				if (\count($indexed_columns) !== \count($dataRow)) {
					$this->error_backtrace(
						'Invalid insert query.  Requested column count does not match the number of keys on inserted data.',
						'',
						E_USER_ERROR,
						__FILE__,
						__LINE__,
					);
				}

				$insertRows[] = $this->quote($insertData, array_combine($indexed_columns, $dataRow), $connection);
			}

			// RETURNING omits ignored rows. Resolve those IDs using their supplied values.
			if ($method === InsertType::Ignore && $with_returning) {
				$return_var = $returnmode === ReturnMode::MultiRow ? [] : null;
				$affected_rows = 0;

				foreach (array_values($data) as $i => $data_row) {
					$request = $this->query(
						'INSERT INTO ' . $table . '("' . implode('", "', $indexed_columns) . '")
						VALUES ' . $insertRows[$i] . $replace . $returning,
						[
							'security_override' => true,
							'db_error_skip' => true,
						],
						$connection,
					);
					$id = null;

					if ($request !== false) {
						$affected_rows += pg_affected_rows($request);
						$row = $this->fetch_row($request);
						$this->free_result($request);

						if (isset($row[0])) {
							if (!is_numeric($row[0])) {
								throw new \TypeError('postgres_id_not_int');
							}

							$id = (int) $row[0];
						} else {
							$id = $this->getExistingInsertId($table, $columns, $data_row, $keys[0], $connection);
						}
					}

					if ($returnmode === ReturnMode::MultiRow) {
						if ($id !== null) {
							$return_var[] = $id;
						}
					} else {
						$return_var = $id;
					}
				}

				// The lookups must not change the affected-row count of the insert.
				$this->last_result = false;
				$this->replace_result = $affected_rows;

				return $return_var === [] ? null : $return_var;
			}

			// Do the insert.
			$request = $this->query(
				'INSERT INTO ' . $table . '("' . implode('", "', $indexed_columns) . '")
				VALUES
					' . implode(',
					', $insertRows) . $replace . $returning,
				[
					'security_override' => true,
					'db_error_skip' => $method == InsertType::Ignore || $table === $this->prefix . 'log_errors',
				],
				$connection,
			);

			if ($with_returning && $request !== false) {
				if ($returnmode === ReturnMode::MultiRow) {
					$return_var = [];
				}

				while (($row = $this->fetch_row($request)) && $with_returning) {
					if (is_numeric($row[0])) { // try to emulate mysql limitation
						switch ($returnmode) {
							case ReturnMode::MultiRow:
								$return_var[] = (int) $row[0];
								break;

							default:
								$return_var = (int) $row[0];
								break;
						}
					} else {
						$with_returning = false;

						throw new \TypeError('postgres_id_not_int');
					}
				}
			}
		}

		if ($with_returning && !empty($return_var)) {
			return $return_var;
		}

		return null;
	}

	/**
	 *
	 */
	public function insert_id(string $table, ?string $field = null, ?object $connection = null): int
	{
		$table = str_replace('{db_prefix}', $this->prefix, $table);

		// Try get the last ID for the auto increment field.
		$request = $this->query(
			'SELECT CURRVAL(\'' . $table . '_seq\') AS insertID',
			[],
		);

		if (!$request) {
			return 0;
		}
		list($lastID) = $this->fetch_row($request);
		$this->free_result($request);

		return (int) $lastID;
	}

	/**
	 *
	 */
	public function update_from(array $table, array $from_tables, string $set, string $where, array $db_values, ?object $connection = null): bool
	{
		if (empty($table['name']) || empty($table['alias']) || empty($set)) {
			return false;
		}

		if (!empty($where)) {
			$where = '(' . $where . ')';
		}

		$from = [];

		foreach ($from_tables as $ft) {
			if (empty($ft['name']) || empty($ft['alias']) || empty($ft['condition'])) {
				continue;
			}

			$from[] = $ft['name'] . ' AS ' . $ft['alias'];
			$where = (!empty($where) ? $where . ' AND ' : '') . '(' . $ft['condition'] . ')';
		}

		if (empty($from)) {
			return false;
		}

		// PostgreSQL doesn't like prefixes on the columns to be set.
		$set = preg_replace('~\b' . $table['alias'] . '\.\b~', '', $set);

		$result = $this->query(
			'UPDATE ' . $table['name'] . ' AS ' . $table['alias'] . '
			SET ' . $set . '
			FROM ' . implode(', ', $from) . (!empty($where) ? '
			WHERE ' . $where : ''),
			$db_values,
			$connection,
		);

		return $result !== false;
	}

	/**
	 *
	 */
	public function num_rows(object $result): int
	{
		return pg_num_rows($result);
	}

	/**
	 *
	 */
	public function data_seek(object $result, int $offset): bool
	{
		return pg_result_seek($result, $offset);
	}

	/**
	 *
	 */
	public function num_fields(object $result): int
	{
		return pg_num_fields($result);
	}

	/**
	 *
	 */
	public function escape_string(string $string, ?object $connection = null): string
	{
		return pg_escape_string($connection ?? $this->connection, $string);
	}

	/**
	 *
	 */
	public function unescape_string(string $string): string
	{
		return stripslashes($string);
	}

	/**
	 *
	 */
	public function fix_mb4(string $string): string
	{
		return $string;
	}

	/**
	 *
	 */
	public function server_info(?object $connection = null): string
	{
		$version = pg_version($connection ?? $this->connection);

		return $version['client'];
	}

	/**
	 *
	 */
	public function affected_rows(?object $connection = null): int
	{
		if ($connection === null && isset($this->replace_result)) {
			return $this->replace_result;
		}

		if ($connection === null && !$this->last_result) {
			return 0;
		}

		return pg_affected_rows($connection === null ? $this->last_result : $connection);
	}

	/**
	 *
	 */
	public function transaction(string $type = 'commit', ?object $connection = null): bool
	{
		$type = strtoupper($type);

		if (\in_array($type, ['BEGIN', 'ROLLBACK', 'COMMIT'])) {
			$this->inTransaction = $type === 'BEGIN';

			$return = @pg_query($connection ?? $this->connection, $type);

			if (\is_bool($return)) {
				return $return;
			}

			return ($return instanceof \PgSql\Result);
		}

		return false;
	}

	/**
	 *
	 */
	public function error(?object $connection = null): string
	{
		if (!(($connection ?? $this->connection) instanceof \PgSql\Connection)) {
			return '';
		}

		return pg_last_error($connection ?? $this->connection);
	}

	/**
	 *
	 */
	public function select(string $database, ?object $connection = null): bool
	{
		return true;
	}

	/**
	 *
	 */
	public function get_engines(): array
	{
		return [];
	}

	/**
	 *
	 */
	public function escape_wildcard_string(string $string, bool $translate_human_wildcards = false): string
	{
		$replacements = [
			'%' => '\%',
			'_' => '\_',
			'\\' => '\\\\',
		];

		if ($translate_human_wildcards) {
			$replacements += [
				'*' => '%',
			];
		}

		return strtr($string, $replacements);
	}

	/**
	 *
	 */
	public function is_resource(mixed $result): bool
	{
		return \is_resource($result);
	}

	/**
	 *
	 */
	public function error_insert(array $error_array): void
	{
		// Without a database we can't do anything.
		if (empty($this->connection)) {
			return;
		}

		// String keys are easier to work with.
		if (!isset($error_array['ip'])) {
			$error_array = array_combine(['id_member', 'log_time', 'ip', 'url', 'message', 'session', 'error_type', 'file', 'line', 'backtrace'], $error_array);
		}

		if (filter_var($error_array['ip'], FILTER_VALIDATE_IP) === false) {
			$error_array['ip'] = null;
		}

		// If we are in a transaction, abort.
		if (!empty($this->inTransaction)) {
			$this->transaction('rollback');
		}

		// Without pooling.
		if (empty($this->persist)) {
			if (empty($this->error_data_prep)) {
				$this->error_data_prep = pg_prepare(
					$this->connection,
					'smf_log_errors',
					'INSERT INTO ' . $this->prefix . 'log_errors
						(id_member, log_time, ip, url, message, session, error_type, file, line, backtrace)
					VALUES( $1, $2, $3, $4, $5, $6, $7, $8,	$9, $10)',
				);
			}

			pg_execute($this->connection, 'smf_log_errors', $error_array);
		}
		// With pooling.
		else {
			$this->error_data_prep = pg_prepare(
				$this->connection,
				'',
				'INSERT INTO ' . $this->prefix . 'log_errors
					(id_member, log_time, ip, url, message, session, error_type, file, line, backtrace)
				VALUES( $1, $2, $3, $4, $5, $6, $7, $8,	$9, $10)',
			);

			pg_execute($this->connection, '', $error_array);
		}
	}

	/**
	 *
	 */
	public function custom_order(string $field, array $array_values, bool $desc = false): string
	{
		$return = 'CASE ' . $field . ' ';
		$count = \count($array_values);
		$then = ($desc ? ' THEN -' : ' THEN ');

		for ($i = 0; $i < $count; $i++) {
			$return .= 'WHEN ' . (int) $array_values[$i] . $then . $i . ' ';
		}

		$return .= 'END';

		return $return;
	}

	/**
	 *
	 */
	public function native_replace(): bool
	{
		return true;
	}

	/**
	 *
	 */
	public function cte_support(): bool
	{
		return true;
	}

	/**
	 *
	 */
	public function connect_error(): string
	{
		if (empty($this->connect_error)) {
			$this->connect_error = '';
		}

		return $this->connect_error;
	}

	/**
	 *
	 */
	public function connect_errno(): int
	{
		return (int) $this->connect_errno;
	}

	/**
	 *
	 */
	public function detect_charset(?string $table = null, ?string $column = null, bool $reset = false): string
	{
		static $detected;

		if ($reset) {
			$detected = null;
		}

		// PostgreSQL uses one character set per database. So sane and simple.
		if (!isset($detected)) {
			$request = $this->query(
				'SHOW SERVER_ENCODING',
				[],
			);

			$detected = $this->fetch_all($request);
			$this->free_result($request);
		}

		// If no results were returned, the database doesn't exist yet.
		// Therefore, assume that it will be utf8 once it is created.
		if (!isset($detected['server_encoding'])) {
			return 'utf8';
		}

		return strtolower($detected['server_encoding']);
	}

	/**
	 *
	 */
	public function backup_table(string $table, string $backup_table): object|bool
	{
		$table = str_replace('{db_prefix}', $this->prefix, $table);

		// Do we need to drop it first?
		$tables = $this->list_tables(false, $backup_table);

		if (!empty($tables)) {
			$this->query(
				'DROP TABLE {raw:backup_table}',
				[
					'backup_table' => $backup_table,
				],
			);
		}

		/**
		 * @todo Should we create backups of sequences as well?
		 */
		$result = $this->query(
			'CREATE TABLE {raw:backup_table}
			(
				LIKE {raw:table}
				INCLUDING DEFAULTS
			)',
			[
				'backup_table' => $backup_table,
				'table' => $table,
			],
		);

		$this->query(
			'INSERT INTO {raw:backup_table}
			SELECT * FROM {raw:table}',
			[
				'backup_table' => $backup_table,
				'table' => $table,
			],
		);

		return $result;
	}

	/**
	 *
	 */
	public function optimize_table(string $table): int|float
	{
		$table = str_replace('{db_prefix}', $this->prefix, $table);

		$pg_tables = ['pg_catalog', 'information_schema'];

		$request = $this->query(
			'SELECT pg_relation_size(C.oid) AS "size"
			FROM pg_class C
				LEFT JOIN pg_namespace N ON (N.oid = C.relnamespace)
			WHERE nspname NOT IN ({array_string:pg_tables})
				AND relname = {string:table}',
			[
				'table' => $table,
				'pg_tables' => $pg_tables,
			],
		);

		$row = $this->fetch_assoc($request);
		$this->free_result($request);

		$old_size = $row['size'];

		$request = $this->query(
			'VACUUM FULL ANALYZE {raw:table}',
			[
				'table' => $table,
			],
		);

		if (!$request) {
			return -1;
		}

		$request = $this->query(
			'SELECT pg_relation_size(C.oid) AS "size"
			FROM pg_class C
				LEFT JOIN pg_namespace N ON (N.oid = C.relnamespace)
			WHERE nspname NOT IN ({array_string:pg_tables})
				AND relname = {string:table}',
			[
				'table' => $table,
				'pg_tables' => $pg_tables,
			],
		);

		$row = $this->fetch_assoc($request);
		$this->free_result($request);

		if (isset($row['size'])) {
			return ($old_size - $row['size']) / 1024;
		}

		return 0;
	}

	/**
	 *
	 */
	public function table_sql(string $table_name): string
	{
		$table_name = str_replace('{db_prefix}', $this->prefix, $table_name);

		// Drop it if it exists.
		$schema_create = 'DROP TABLE IF EXISTS ' . $table_name . ';' . "\n\n";

		// A table that is not written to the write-ahead log says so in the way
		// it is made, and sessions, log_online and log_floodcontrol are all built
		// that way. Rebuilding one from this without saying so would quietly give
		// it a durability it was never meant to pay for.
		$unlogged = '';

		$persistence = $this->query(
			'SELECT c.relpersistence
			FROM pg_class AS c
				INNER JOIN pg_namespace AS n ON (n.oid = c.relnamespace)
			WHERE c.relname = {string:table}
				AND n.nspname = {string:schema}',
			[
				'table' => $table_name,
				'schema' => 'public',
			],
		);

		$row = $this->fetch_assoc($persistence);

		if (\is_array($row) && $row['relpersistence'] === 'u') {
			$unlogged = 'UNLOGGED ';
		}

		$this->free_result($persistence);

		// Start the create table...
		$schema_create .= 'CREATE ' . $unlogged . 'TABLE ' . $table_name . ' (' . "\n";
		$index_create = '';
		$seq_create = '';

		// Find all the fields.
		$result = $this->query(
			'SELECT column_name, column_default, is_nullable, data_type, character_maximum_length
			FROM information_schema.columns
			WHERE table_name = {string:table}
			ORDER BY ordinal_position',
			[
				'table' => $table_name,
			],
		);

		while ($row = $this->fetch_assoc($result)) {
			if ($row['data_type'] == 'character varying') {
				$row['data_type'] = 'varchar';
			} elseif ($row['data_type'] == 'character') {
				$row['data_type'] = 'char';
			}

			if ($row['character_maximum_length']) {
				$row['data_type'] .= '(' . $row['character_maximum_length'] . ')';
			}

			// Make the CREATE for this column.
			$schema_create .= ' "' . $row['column_name'] . '" ' . $row['data_type'] . ($row['is_nullable'] != 'YES' ? ' NOT NULL' : '');

			// Add a default...? A column without one reads as null here.
			if (trim($row['column_default'] ?? '') != '') {
				$schema_create .= ' default ' . $row['column_default'] . '';

				// Auto increment?
				if (preg_match('~nextval\(\'(.+?)\'(.+?)*\)~i', $row['column_default'], $matches) != 0) {
					// Get to find the next variable first!
					$count_req = $this->query(
						'SELECT MAX("{raw:column}")
						FROM {raw:table}',
						[
							'column' => $row['column_name'],
							'table' => $table_name,
						],
					);
					list($max_ind) = $this->fetch_row($count_req);
					$this->free_result($count_req);

					// Get the right bloody start!
					$seq_create .= 'CREATE SEQUENCE ' . $matches[1] . ' START WITH ' . ($max_ind + 1) . ';' . "\n\n";
				}
			}

			$schema_create .= ',' . "\n";
		}
		$this->free_result($result);

		// Take off the last comma.
		$schema_create = substr($schema_create, 0, -2);

		// Finish it off!
		$schema_create .= "\n" . ');';

		// Now the indexes.
		$result = $this->query(
			'SELECT pg_get_indexdef(i.indexrelid) AS inddef
			FROM pg_class AS c
				INNER JOIN pg_index AS i ON (i.indrelid = c.oid)
				INNER JOIN pg_class AS c2 ON (c2.oid = i.indexrelid)
			WHERE c.relname = {string:table} AND i.indisprimary is {raw:pk}',
			[
				'table' => $table_name,
				'pk'	=> 'false',
			],
		);

		while ($row = $this->fetch_assoc($result)) {
			$index_create .= "\n" . $row['inddef'] . ';';
		}
		$this->free_result($result);

		$result = $this->query(
			'SELECT pg_get_constraintdef(c.oid) as pkdef
			FROM pg_constraint as c
			WHERE c.conrelid::regclass::text = {string:table} AND
				c.contype = {string:constraint_type}',
			[
				'table' 			=> $table_name,
				'constraint_type'	=> 'p',
			],
		);

		while ($row = $this->fetch_assoc($result)) {
			$index_create .= "\n" . 'ALTER TABLE ' . $table_name . ' ADD ' . $row['pkdef'] . ';';
		}
		$this->free_result($result);

		return $seq_create . $schema_create . $index_create;
	}

	/**
	 *
	 */
	public function list_tables(string|bool $db = false, string|bool $filter = false): array
	{
		$tables = [];

		$request = $this->query(
			'SELECT tablename
			FROM pg_tables
			WHERE schemaname = {string:schema_public}' . (!\is_string($filter) ? '' : '
				AND tablename LIKE {string:filter}') . '
			ORDER BY tablename',
			[
				'schema_public' => 'public',
				'filter' => $filter,
			],
		);

		while ($row = $this->fetch_row($request)) {
			$tables[] = $row[0];
		}
		$this->free_result($request);

		return $tables;
	}

	/**
	 *
	 */
	public function list_views(string|bool $db = false, string|bool $filter = false): array
	{
		$views = [];

		$request = $this->query(
			'SELECT viewname
			FROM pg_views
			WHERE schemaname = {string:schema_public}' . (!\is_string($filter) ? '' : '
				AND viewname LIKE {string:filter}') . '
			ORDER BY viewname',
			[
				'schema_public' => 'public',
				'filter' => $filter,
			],
		);

		while ($row = $this->fetch_row($request)) {
			$views[] = $row[0];
		}

		$this->free_result($request);

		return $views;
	}

	/**
	 *
	 */
	public function get_version(): string
	{
		$version = pg_version($this->connection);

		return $version['server'];
	}

	/**
	 *
	 */
	public function get_vendor(): string
	{
		return $this->title;
	}

	/**
	 *
	 */
	public function allow_persistent(): bool
	{
		$value = \ini_get('pgsql.allow_persistent');

		return (bool) (strtolower($value) == 'on' || strtolower($value) == 'true' || $value == '1');
	}

	/**
	 *
	 */
	public function search_query(string $db_string, array $db_values = [], ?object $connection = null, ?string $identifier = null): object|bool
	{
		$replacements = [
			'insert_into_log_messages_fulltext' => [
				'/NOT\sLIKE/' => 'NOT ILIKE',
				'/\bLIKE\b/' => 'ILIKE',
				'/NOT RLIKE/' => '!~*',
				'/RLIKE/' => '~*',
			],
			'insert_log_search_results_subject' => [
				'/NOT\sLIKE/' => 'NOT ILIKE',
				'/\bLIKE\b/' => 'ILIKE',
				'/NOT RLIKE/' => '!~*',
				'/RLIKE/' => '~*',
			],
			'insert_log_search_topics' => [
				'/NOT\sLIKE/' => 'NOT ILIKE',
				'/\bLIKE\b/' => 'ILIKE',
				'/NOT RLIKE/' => '!~*',
				'/RLIKE/' => '~*',
			],
			'insert_log_search_results_no_index' => [
				'/NOT\sLIKE/' => 'NOT ILIKE',
				'/\bLIKE\b/' => 'ILIKE',
				'/NOT RLIKE/' => '!~*',
				'/RLIKE/' => '~*',
			],
		];

		if ($identifier !== null && isset($replacements[$identifier])) {
			$db_string = preg_replace(array_keys($replacements[$identifier]), array_values($replacements[$identifier]), $db_string);
		}

		if (preg_match('~^\s*INSERT\s+IGNORE\b~i', $db_string) != 0) {
			$db_string = preg_replace('~^\s*INSERT\s+IGNORE\b~i', 'INSERT', $db_string);

			if ($this->support_ignore) {
				// pg style "INSERT INTO.... ON CONFLICT DO NOTHING"
				$db_string = $db_string . ' ON CONFLICT DO NOTHING';
			} else {
				// Don't error on multi-insert.
				$db_values['db_error_skip'] = true;
			}
		}

		// Fix double quotes.
		if ($identifier == 'insert_into_log_messages_fulltext') {
			$db_string = str_replace('"', "'", $db_string);
		}

		$return = $this->query(
			$db_string,
			$db_values,
			$this->connection,
		);

		return $return;
	}

	/**
	 *
	 */
	public function search_support(string $search_type): bool
	{
		$supported_types = ['custom', 'fulltext'];

		return \in_array($search_type, $supported_types);
	}

	/**
	 *
	 */
	public function create_word_search($size): void
	{
		$size = 'int';

		$this->query(
			'CREATE TABLE {db_prefix}log_search_words (
				id_word {raw:size} NOT NULL default {string:string_zero},
				id_msg int NOT NULL default {string:string_zero},
				PRIMARY KEY (id_word, id_msg)
			)',
			[
				'size' => $size,
				'string_zero' => '0',
			],
		);
	}

	/**
	 *
	 */
	public function search_language(): ?string
	{
		if (!empty(Config::$modSettings['search_language'])) {
			$this->language_ftx = Config::$modSettings['search_language'];
		}

		if (empty($this->language_ftx)) {
			$request = $this->query(
				'SELECT cfgname FROM pg_ts_config WHERE oid = current_setting({string:default_language})::regconfig',
				[
					'default_language' => 'default_text_search_config',
				],
			);

			if ($request !== false && $this->num_rows($request) == 1) {
				$row = $this->fetch_assoc($request);
				$this->language_ftx = $row['cfgname'];

				$this->insert(
					'replace',
					'{db_prefix}settings',
					['variable' => 'string', 'value' => 'string'],
					['search_language', $this->language_ftx],
					['variable'],
				);
			}
		}

		if (empty($this->language_ftx)) {
			$this->language_ftx = 'english';
		}

		return $this->language_ftx;
	}

	/**
	 *
	 */
	public function add_column(string $table_name, array $column_info, array $parameters = [], string $if_exists = 'update', string $error = 'fatal'): bool
	{
		$short_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$column_info = array_change_key_case($column_info);

		// Log that we will want to uninstall this!
		self::$package_log[] = ['remove_column', $short_table_name, $column_info['name']];

		// Does it exist - if so don't add it again!
		$columns = $this->list_columns($table_name, false);

		foreach ($columns as $column) {
			if ($column == $column_info['name']) {
				// If we're going to overwrite then use change column.
				if ($if_exists == 'update') {
					return $this->change_column($table_name, $column_info['name'], $column_info);
				}

				return false;
			}
		}

		// Get the specifics...
		$column_info['size'] = isset($column_info['size']) && is_numeric($column_info['size']) ? (int) $column_info['size'] : null;

		list($type, $size) = $this->calculate_type($column_info['type'], $column_info['size']);

		if ($size !== null) {
			$type = $type . '(' . $size . ')';
		}

		// Is this a generated column?
		if (isset($column['generation_expression'])) {
			// PostgreSQL only supports stored generated columns, not virtual ones.
			$generated = ' GENERATED ALWAYS AS (' . $column['generation_expression'] . ') STORED';

			// These are never used for generated columns.
			unset($column['not_null'], $column['default'], $column['auto']);
		} else {
			$generated = '';
		}

		// Now add the thing!
		$result = $this->query(
			'ALTER TABLE ' . $short_table_name . '
			ADD COLUMN ' . $column_info['name'] . ' ' . $type . $generated,
			[
				'security_override' => true,
			],
		);

		// If there's more attributes they need to be done via a change on PostgreSQL.
		unset(
			$column_info['type'],
			$column_info['size'],
			$column_info['generation_expression'],
			$column_info['stored'],
		);

		if (\count($column_info) != 1) {
			return $this->change_column($table_name, $column_info['name'], $column_info);
		}

		unset($this->index_cache[$short_table_name]);

		return $result !== false;
	}

	/**
	 *
	 */
	public function add_index(string $table_name, array $index_info, array $parameters = [], string $if_exists = 'update', string $error = 'fatal'): bool
	{
		$parsed_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$real_table_name = preg_match('~^(`?)(.+?)\\1\\.(.*?)$~', $parsed_table_name, $match) === 1 ? $match[3] : $parsed_table_name;

		// No columns = no index.
		if (empty($index_info['columns'])) {
			return false;
		}

		// MySQL you can do a "column_name (length)", postgresql does not allow this.  Strip it.
		foreach ($index_info['columns'] as &$c) {
			if (\is_array($c)) {
				$c = $c['name'] . (isset($c['opclass']) ? ' ' . $c['opclass'] : '');
			}

			$c = preg_replace('~\s*\(\d+\)~', '', $c);
		}

		$columns = implode(',', $index_info['columns']);

		// No name - make it up!
		if (empty($index_info['name'])) {
			// No need for primary.
			if (isset($index_info['type']) && $index_info['type'] == 'primary') {
				$index_info['name'] = '';
			} else {
				$index_info['name'] = trim(implode('_', preg_replace('~(\(\d+\))~', '', $index_info['columns'])));
			}
		}

		// Log that we are going to want to remove this!
		self::$package_log[] = ['remove_index', $parsed_table_name, $index_info['name']];

		// Let's get all our indexes.
		$indexes = $this->list_indexes($table_name, true);

		// Do we already have it?
		foreach ($indexes as $index) {
			if ($index['name'] == $index_info['name'] || ($index['type'] == 'primary' && isset($index_info['type']) && $index_info['type'] == 'primary')) {
				// If we want to overwrite simply remove the current one then continue.
				if ($if_exists != 'update' || $index['type'] == 'primary') {
					return false;
				}

				$this->remove_index($table_name, $index_info['name']);
			}
		}

		// If we're here we know we don't have the index - so just add it.
		if (!empty($index_info['type']) && $index_info['type'] == 'primary') {
			$result = $this->query(
				'ALTER TABLE ' . $real_table_name . '
				ADD PRIMARY KEY (' . $columns . ')',
				[
					'security_override' => true,
				],
			);
		} else {
			$result = $this->query(
				'CREATE ' . (isset($index_info['type']) && $index_info['type'] == 'unique' ? 'UNIQUE' : '') . ' INDEX ' . $real_table_name . '_' . $index_info['name'] . ' ON ' . $real_table_name . ' (' . $columns . ')',
				[
					'security_override' => true,
				],
			);
		}

		unset($this->index_cache[$parsed_table_name]);

		// Query returns a result or true if successful, false otherwise.
		return $result !== false;
	}

	/**
	 *
	 */
	public function calculate_type(string $type_name, ?int $type_size = null, bool $reverse = false): array
	{
		// Let's be sure it's lowercase MySQL likes both, others no.
		$type_name = strtolower($type_name);

		// Generic => Specific.
		if (!$reverse) {
			$types = [
				'varchar' => 'character varying',
				'char' => 'character',
				'mediumint' => 'int',
				'tinyint' => 'smallint',
				'tinytext' => 'character varying',
				'mediumtext' => 'text',
				'longtext' => 'text',
				'inet' => 'inet',
				'time' => 'time without time zone',
				'datetime' => 'timestamp without time zone',
				'timestamp' => 'timestamp without time zone',
				'json' => 'jsonb',
			];
		} else {
			$types = [
				'character varying' => 'varchar',
				'character' => 'char',
				'integer' => 'int',
				'inet' => 'inet',
				'time without time zone' => 'time',
				'timestamp without time zone' => 'datetime',
				'numeric' => 'decimal',
				'jsonb' => 'json',
			];
		}

		// Got it? Change it!
		if (isset($types[$type_name])) {
			if ($type_name == 'tinytext') {
				$type_size = 255;
			}
			$type_name = $types[$type_name];
		}

		if (
			// We can't have a zero size.
			$type_size === 0
			// Only char fields have a size.
			|| !str_contains($type_name, 'char')
		) {
			$type_size = null;
		}

		return [$type_name, $type_size];
	}

	/**
	 *
	 */
	public function change_column(string $table_name, string $old_column, array $column_info): bool
	{
		$short_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$column_info = array_change_key_case($column_info);

		// Check it does exist!
		$columns = $this->list_columns($table_name, true);
		$old_info = null;

		foreach ($columns as $column) {
			if ($column['name'] == $old_column) {
				$old_info = $column;
			}
		}

		// Nothing?
		if ($old_info == null) {
			return false;
		}

		// backward compatibility
		if (isset($column_info['null']) && !isset($column_info['not_null'])) {
			$column_info['not_null'] = !$column_info['null'];
		}

		// Get the right bits.
		$column_info['drop_default'] = !empty($column_info['drop_default']);

		if (!isset($column_info['name'])) {
			$column_info['name'] = $old_column;
		}

		if (
			!\array_key_exists('default', $column_info)
			&& \array_key_exists('default', $old_info)
			&& !$column_info['drop_default']
		) {
			$column_info['default'] = $old_info['default'];
		}

		if (!isset($column_info['not_null'])) {
			$column_info['not_null'] = $old_info['not_null'];
		}

		if (!isset($column_info['auto'])) {
			$column_info['auto'] = $old_info['auto'];
		}

		if (!isset($column_info['type'])) {
			$column_info['type'] = $old_info['type'];
		}

		if (
			!\array_key_exists('size', $column_info)
			|| (
				!is_numeric($column_info['size'])
				&& !\is_null($column_info['size'])
			)
		) {
			$column_info['size'] = $old_info['size'];
		}

		if (!isset($column_info['unsigned']) || !\in_array($column_info['type'], ['int', 'tinyint', 'smallint', 'mediumint', 'bigint'])) {
			$column_info['unsigned'] = '';
		}

		foreach (['generation_expression', 'stored'] as $key) {
			if (!\array_key_exists($key, $column_info) && \array_key_exists($key, $old_info)) {
				$column_info[$key] = $old_info[$key];
			}
		}

		// Default values and such are inapplicable to generated columns.
		if (isset($column_info['generation_expression'])) {
			$column_info['drop_default'] = !isset($old_info['generation_expression']);
			unset($column_info['default'], $column_info['not_null'], $column_info['auto']);
		}

		// If truly unspecified, make that clear, otherwise, might be confused with NULL...
		// (Unspecified = no default whatsoever = column is not nullable with a value of null...)
		if (
			!empty($column_info['not_null'])
			&& empty($column_info['drop_default'])
			&& \array_key_exists('default', $column_info)
			&& \is_null($column_info['default'])
		) {
			unset($column_info['default']);
		}

		// If you need to drop the default, that needs its own thing...
		// Must be done first, in case the default type is inconsistent with the other changes.
		if ($column_info['drop_default']) {
			$this->query(
				'ALTER TABLE ' . $short_table_name . '
				ALTER COLUMN ' . $old_column . ' DROP DEFAULT',
				[
					'security_override' => true,
				],
			);
		}

		// Now we check each bit individually and ALTER as required.
		if (isset($column_info['name']) && $column_info['name'] != $old_column) {
			$this->query(
				'ALTER TABLE ' . $short_table_name . '
				RENAME COLUMN ' . $old_column . ' TO ' . $column_info['name'],
				[
					'security_override' => true,
				],
			);
		}

		// What about a change in type, or a change to/from a generated column?
		if (
			(
				isset($column_info['type'])
				&& (
					$column_info['type'] != $old_info['type']
					|| (
						isset($column_info['size'])
						&& $column_info['size'] != $old_info['size']
					)
				)
			)
			|| ($column_info['generation_expression'] ?? '') !== ($old_info['generation_expression'] ?? '')
		) {
			$column_info['size'] = isset($column_info['size']) && is_numeric($column_info['size']) ? (int) $column_info['size'] : null;

			list($type, $size) = $this->calculate_type($column_info['type'], $column_info['size']);

			if ($size !== null) {
				$type .= '(' . $size . ')';
			}

			$generated = !isset($column_info['generation_expression']) ? '' : ' GENERATED ALWAYS AS (' . $column_info['generation_expression'] . ') STORED';

			// The alter is a pain.
			$this->transaction('begin');

			$this->query(
				'ALTER TABLE ' . $short_table_name . '
				ADD COLUMN ' . $column_info['name'] . '_tempxx ' . $type . $generated,
				[
					'security_override' => true,
				],
			);

			if (empty($generated)) {
				$this->query(
					'UPDATE ' . $short_table_name . '
					SET ' . $column_info['name'] . '_tempxx = CAST(' . $column_info['name'] . ' AS ' . $type . ')',
					[
						'security_override' => true,
					],
				);
			}

			if (isset($old_info['generation_expression'])) {
				$this->query(
					'ALTER TABLE ' . $short_table_name . '
					ALTER COLUMN ' . $column_info['name'] . ' DROP EXPRESSION',
					[
						'security_override' => true,
					],
				);
			}

			$this->query(
				'ALTER TABLE ' . $short_table_name . '
				DROP COLUMN ' . $column_info['name'],
				[
					'security_override' => true,
				],
			);

			$this->query(
				'ALTER TABLE ' . $short_table_name . '
				RENAME COLUMN ' . $column_info['name'] . '_tempxx TO ' . $column_info['name'],
				[
					'security_override' => true,
				],
			);

			$this->transaction('commit');
		}

		// Different default?
		// Just go ahead & honor the setting.  Type changes above introduce defaults that we might need to override here...
		if (!$column_info['drop_default'] && \array_key_exists('default', $column_info)) {
			// Fix the default.
			$default = '';

			if (\is_null($column_info['default'])) {
				$default = 'NULL';
			} elseif (isset($column_info['default']) && is_numeric($column_info['default'])) {
				$default = strpos((string) $column_info['default'], '.') ? \floatval($column_info['default']) : \intval($column_info['default']);
			} else {
				$default = '\'' . $this->escape_string($column_info['default']) . '\'';
			}

			$action = 'SET DEFAULT ' . $default;
			$this->query(
				'ALTER TABLE ' . $short_table_name . '
				ALTER COLUMN ' . $column_info['name'] . ' ' . $action,
				[
					'security_override' => true,
				],
			);

			// In PostgreSQL SET DEFAULT does not backfill existing rows, so do it manually.
			if ($default !== 'NULL' && !empty($column_info['not_null'])) {
				$this->query(
					'UPDATE ' . $short_table_name . '
					SET ' . $column_info['name'] . ' = ' . $default . '
					WHERE ' . $column_info['name'] . ' IS NULL',
					[
						'security_override' => true,
					],
				);
			}
		}

		// Is it null - or otherwise?
		// Just go ahead & honor the setting.  Type changes above introduce defaults that we might need to override here...
		if (!empty($column_info['not_null'])) {
			$action = 'SET NOT NULL';
		} else {
			$action = 'DROP NOT NULL';
		}

		$this->query(
			'ALTER TABLE ' . $short_table_name . '
			ALTER COLUMN ' . $column_info['name'] . ' ' . $action,
			[
				'security_override' => true,
			],
		);

		unset($this->index_cache[$short_table_name]);

		return true;
	}

	/**
	 *
	 */
	public function rename_index(string $table_name, string $old_name, string $new_name): bool
	{
		$parsed_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$real_table_name = preg_match('~^(`?)(.+?)\\1\\.(.*?)$~', $parsed_table_name, $match) === 1 ? $match[3] : $parsed_table_name;

		$result = false;

		$indexes = $this->list_indexes($table_name, false);

		if (\in_array($old_name, $indexes) && !\in_array($new_name, $indexes)) {
			$result = $this->query(
				'ALTER INDEX ' . $real_table_name . '_' . $old_name . ' RENAME TO ' . $real_table_name . '_' . $new_name,
				[
					'security_override' => true,
				],
			);
		}

		unset($this->index_cache[$parsed_table_name]);

		return $result !== false;
	}

	/**
	 *
	 */
	public function create_view(string $view_name, string $select, array $db_values = []): bool
	{
		$result = Db::$db->query(
			'CREATE OR REPLACE VIEW ' . str_replace('{db_prefix}', $this->prefix, $view_name) . ' AS (
				' . $select . '
			)',
			$db_values,
		);

		return $result !== false;
	}

	/**
	 *
	 */
	public function drop_view(string $view_name): bool
	{
		$result = Db::$db->query('DROP VIEW IF EXISTS ' . str_replace('{db_prefix}', $this->prefix, $view_name));

		return $result !== false;
	}

	/**
	 *
	 */
	public function create_table(string $table_name, array $columns, array $indexes = [], array $parameters = [], string $if_exists = 'ignore', string $error = 'fatal'): bool
	{
		$db_trans = false;
		$old_table_exists = false;

		// Strip out the table name, we might not need it in some cases
		$real_prefix = preg_match('~^("?)(.+?)\\1\\.(.*?)$~', $this->prefix, $match) === 1 ? $match[3] : $this->prefix;
		$database = !empty($match[2]) ? $match[2] : $this->name;

		// With or without the database name, the fullname looks like this.
		$full_table_name = str_replace('{db_prefix}', $real_prefix, $table_name);
		$short_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);

		// First - no way do we touch SMF tables.
		if (!\defined('SMF_INSTALLING') && \in_array(strtolower($short_table_name), $this->reservedTables)) {
			return false;
		}

		// Log that we'll want to remove this on uninstall.
		self::$package_log[] = ['remove_table', $short_table_name];

		// This... my friends... is a function in a half - let's start by checking if the table exists!
		$tables = $this->list_tables($database);

		if (\in_array($full_table_name, $tables)) {
			// This is a sad day... drop the table? If not, return false (error) by default.
			if ($if_exists == 'overwrite') {
				$this->drop_table($table_name);
			} elseif ($if_exists == 'update') {
				$this->drop_table($table_name . '_old');
				$this->transaction('begin');
				$db_trans = true;
				$this->query(
					'ALTER TABLE ' . $short_table_name . ' RENAME TO ' . $short_table_name . '_old',
					[
						'security_override' => true,
					],
				);
				$old_table_exists = true;
			} else {
				return $if_exists == 'ignore';
			}
		}

		unset($this->index_cache[$short_table_name]);

		// If we've got this far - good news - no table exists. We can build our own!
		if (!$db_trans) {
			$this->transaction('begin');
		}
		$table_query = 'CREATE TABLE ' . $short_table_name . "\n" . '(';

		foreach ($columns as $column) {
			$column = array_change_key_case($column);

			// Is this a generated column?
			if (isset($column['generation_expression'])) {
				// PostgreSQL only supports stored generated columns, not virtual ones.
				$generated = ' GENERATED ALWAYS AS (' . $column['generation_expression'] . ') STORED';

				// These are never used for generated columns.
				unset($column['not_null'], $column['default'], $column['auto']);
			} else {
				$generated = '';
			}

			// If we have an auto increment do it!
			if (!empty($column['auto'])) {
				if (!$old_table_exists) {
					$this->query(
						'DROP SEQUENCE IF EXISTS ' . $short_table_name . '_seq',
						[
							'security_override' => true,
						],
					);
				}

				if (!$old_table_exists) {
					$this->query(
						'CREATE SEQUENCE ' . $short_table_name . '_seq',
						[
							'security_override' => true,
						],
					);
				}
				$default = 'default nextval(\'' . $short_table_name . '_seq\')';
			} elseif (isset($column['default']) && $column['default'] !== null) {
				// Numbers don't need quotes.
				if (is_numeric($column['default'])) {
					$default = 'default ' . $column['default'];
				} else {
					$default = 'default \'' . $this->escape_string($column['default']) . '\'';
				}
			} else {
				$default = '';
			}

			// Sort out the size...
			$column['size'] = isset($column['size']) && is_numeric($column['size']) ? (int) $column['size'] : null;
			list($type, $size) = $this->calculate_type($column['type'], $column['size']);

			if ($size !== null) {
				$type = $type . '(' . $size . ')';
			}

			// backward compatibility
			if (isset($column['null']) && !isset($column['not_null'])) {
				$column['not_null'] = !$column['null'];
			}

			// Now just put it together!
			$table_query .= "\n\t\"" . $column['name'] . '" ' . $type . $generated . (!empty($column['not_null']) ? ' NOT NULL' : '') . ' ' . $default . ',';
		}

		// Loop through the indexes next...
		$index_queries = [];

		foreach ($indexes as $index) {
			foreach ($index['columns'] as &$c) {
				if (\is_array($c)) {
					$c = $c['name'] . (isset($c['opclass']) ? ' ' . $c['opclass'] : '');
				}

				// MySQL you can do a "column_name (length)", postgresql does not allow this.  Strip it.
				$c = preg_replace('~\s+(\(\d+\))~', '', $c);
			}

			$idx_columns = implode(',', $index['columns']);

			// Is it the primary?
			if (isset($index['type']) && $index['type'] == 'primary') {
				$table_query .= "\n\t" . 'PRIMARY KEY (' . implode(',', $index['columns']) . '),';
			} else {
				if (empty($index['name'])) {
					$index['name'] = trim(implode('_', preg_replace('~(\(\d+\))~', '', $index['columns'])));
				}

				$index_queries[] = 'CREATE ' . (isset($index['type']) && $index['type'] == 'unique' ? 'UNIQUE' : '') . ' INDEX ' . $short_table_name . '_' . $index['name'] . ' ON ' . $short_table_name . ' (' . $idx_columns . ')';
			}
		}

		// No trailing commas!
		if (str_ends_with($table_query, ',')) {
			$table_query = substr($table_query, 0, -1);
		}

		$table_query .= ')';

		// Create the table!
		$result = $this->query(
			$table_query,
			[
				'security_override' => true,
			],
		);

		// Fill the old data
		if ($old_table_exists) {
			$same_col = [];

			$request = $this->query(
				'SELECT count(*), column_name
				FROM information_schema.columns
				WHERE table_name in ({string:table1},{string:table2}) AND table_schema = {string:schema}
				GROUP BY column_name
				HAVING count(*) > 1',
				[
					'table1' => $short_table_name,
					'table2' => $short_table_name . '_old',
					'schema' => 'public',
				],
			);

			while ($row = $this->fetch_assoc($request)) {
				$same_col[] = $row['column_name'];
			}

			$this->query(
				'INSERT INTO ' . $short_table_name . '('
				. implode(',', $same_col) .
				')
				SELECT ' . implode(',', $same_col) . '
				FROM ' . $short_table_name . '_old',
				[],
			);
		}

		// And the indexes...
		foreach ($index_queries as $query) {
			$this->query(
				$query,
				[
					'security_override' => true,
				],
			);
		}

		// Go, go power rangers!
		$this->transaction('commit');

		if ($old_table_exists) {
			$this->drop_table($table_name . '_old');
		}

		return $result !== false;
	}

	/**
	 *
	 */
	public function drop_table(string $table_name, array $parameters = [], string $error = 'fatal'): bool
	{
		// After stripping away the database name, this is what's left.
		$real_prefix = preg_match('~^("?)(.+?)\\1\\.(.*?)$~', $this->prefix, $match) === 1 ? $match[3] : $this->prefix;
		$database = !empty($match[2]) ? $match[2] : $this->name;

		// Get some aliases.
		$full_table_name = str_replace('{db_prefix}', $real_prefix, $table_name);
		$short_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);

		// God no - dropping one of these = bad.
		if (\in_array(strtolower($table_name), $this->reservedTables)) {
			return false;
		}

		// Does it exist?
		$tables = $this->list_tables($database);

		if (\in_array($full_table_name, $tables)) {
			unset($this->index_cache[$short_table_name]);

			// We can then drop the table.
			$this->transaction('begin');

			// the table
			$table_query = 'DROP TABLE ' . $short_table_name;

			// and the associated sequence, if any
			$sequence_query = 'DROP SEQUENCE IF EXISTS ' . $short_table_name . '_seq';

			// drop them
			$result = $this->query(
				$table_query,
				[
					'security_override' => true,
				],
			);
			$this->query(
				$sequence_query,
				[
					'security_override' => true,
				],
			);

			$this->transaction('commit');

			return $result !== false;
		}

		// Otherwise do 'nout.
		return false;
	}

	/**
	 *
	 */
	public function rename_table(string $old_name, string $new_name, bool $allowed_reserved = false, string $error = 'fatal'): bool
	{
		// After stripping away the database name, this is what's left.
		$real_prefix = preg_match('~^(`?)(.+?)\\1\\.(.*?)$~', $this->prefix, $match) === 1 ? $match[3] : $this->prefix;
		$database = !empty($match[2]) ? $match[2] : $this->name;

		$full_old_name = str_replace('{db_prefix}', $real_prefix, $old_name);
		$short_old_name = str_replace('{db_prefix}', $this->prefix, $old_name);

		$full_new_name = str_replace('{db_prefix}', $real_prefix, $new_name);
		$short_new_name = str_replace('{db_prefix}', $this->prefix, $new_name);

		if (
			!$allowed_reserved
			&& (
				\in_array(strtolower($short_old_name), $this->reservedTables)
				|| \in_array(strtolower($short_new_name), $this->reservedTables)
			)
		) {
			return false;
		}

		// What tables currently exist?
		$tables = $this->list_tables($database);

		if (
			// Can't rename a table that doesn't exist.
			!\in_array($full_old_name, $tables)
			// Can't rename if the new name is already taken.
			|| \in_array($full_new_name, $tables)
		) {
			return false;
		}

		unset($this->index_cache[$short_old_name]);

		$result = $this->query(
			'ALTER TABLE ' . $short_old_name . ' RENAME TO ' . $short_new_name,
			[
				'security_override' => true,
			],
		);

		return $result !== false;
	}

	/**
	 *
	 */
	public function table_structure(string $table_name): array
	{
		$parsed_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$real_table_name = preg_match('~^(`?)(.+?)\\1\\.(.*?)$~', $parsed_table_name, $match) === 1 ? $match[3] : $parsed_table_name;

		return [
			'name' => $real_table_name,
			'columns' => $this->list_columns($table_name, true),
			'indexes' => $this->list_indexes($table_name, true),
		];
	}

	/**
	 *
	 */
	public function list_columns(string $table_name, bool $detail = false, array $parameters = []): array
	{
		$parsed_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$real_table_name = preg_match('~^(`?)(.+?)\\1\\.(.*?)$~', $parsed_table_name, $match) === 1 ? $match[3] : $parsed_table_name;
		$database = !empty($match[2]) ? $match[2] : $this->name;

		$result = $this->query(
			'SELECT column_name, column_default, is_nullable, data_type, character_maximum_length, is_generated, generation_expression
			FROM information_schema.columns
			WHERE table_schema = {string:schema_public}
				AND table_name = {string:table_name}
			ORDER BY ordinal_position',
			[
				'schema_public' => 'public',
				'table_name' => $real_table_name,
			],
		);
		$columns = [];

		while ($row = $this->fetch_assoc($result)) {
			if (!$detail) {
				$columns[] = $row['column_name'];
			} else {
				$auto = false;
				$default = null;

				// What is the default?
				if ($row['column_default'] !== null) {
					if (preg_match('~nextval\(\'(.+?)\'(.+?)*\)~i', $row['column_default'], $matches) != 0) {
						$auto = true;
					} elseif (!str_starts_with($row['column_default'], 'NULL') && trim($row['column_default']) != '') {
						$pos = strpos($row['column_default'], '::');
						$default = trim($pos === false ? $row['column_default'] : substr($row['column_default'], 0, $pos), '\'');
					}
				}

				// Make the type generic.
				list($type, $size) = $this->calculate_type($row['data_type'], (int) $row['character_maximum_length'], true);

				$columns[$row['column_name']] = [
					'name' => $row['column_name'],
					'not_null' => $row['is_nullable'] != 'YES',
					'null' => $row['is_nullable'] == 'YES',
					'default' => $default,
					'type' => $type,
					'size' => $size,
					'auto' => $auto,
				];

				if ($row['is_generated'] !== 'NEVER') {
					$columns[$row['column_name']]['generation_expression'] = $row['generation_expression'];
					// Generated columns are always stored in PostgreSQL.
					$columns[$row['column_name']]['stored'] = true;
				}
			}
		}
		$this->free_result($result);

		return $columns;
	}

	/**
	 *
	 */
	public function list_indexes(string $table_name, bool $detail = false, array $parameters = []): array
	{
		$parsed_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$real_table_name = preg_match('~^(`?)(.+?)\\1\\.(.*?)$~', $parsed_table_name, $match) === 1 ? $match[3] : $parsed_table_name;
		$database = !empty($match[2]) ? $match[2] : $this->name;

		if (isset($this->index_cache[$parsed_table_name][$detail ? 'detail' : 'simple'])) {
			return $this->index_cache[$parsed_table_name][$detail ? 'detail' : 'simple'];
		}

		$result = $this->query(
			'SELECT CASE WHEN i.indisprimary THEN 1 ELSE 0 END AS is_primary,
				CASE WHEN i.indisunique THEN 1 ELSE 0 END AS is_unique,
				c2.relname AS name,
				pg_get_indexdef(i.indexrelid) AS inddef
			FROM pg_class AS c, pg_class AS c2, pg_index AS i
			WHERE c.relname = {string:table_name}
				AND c.oid = i.indrelid
				AND i.indexrelid = c2.oid',
			[
				'table_name' => $real_table_name,
			],
		);
		$indexes = [];

		while ($row = $this->fetch_assoc($result)) {
			// Try get the columns that make it up.
			if (preg_match('~\(([^\)]+?)\)~i', $row['inddef'], $matches) == 0) {
				continue;
			}

			$columns = explode(',', $matches[1]);

			if (empty($columns)) {
				continue;
			}

			foreach ($columns as $k => $v) {
				// Remove the opclass suffix, if present.
				$columns[$k] = preg_replace('/\s+\w+_ops$/', '', trim($v));
			}

			// We only want the basic column name.
			$row['name'] = str_replace($real_table_name . '_', '', $row['name']);

			if (!$detail) {
				$indexes[] = $row['name'];
			} else {
				$indexes[$row['name']] = [
					'name' => $row['name'],
					'type' => $row['is_primary'] ? 'primary' : ($row['is_unique'] ? 'unique' : 'index'),
					'columns' => $columns,
				];
			}
		}

		$this->free_result($result);

		if ($detail) {
			$this->index_cache[$parsed_table_name]['detail'] = $indexes;
			$this->index_cache[$parsed_table_name]['simple'] = array_keys($indexes);
		} else {
			$this->index_cache[$parsed_table_name]['simple'] = $indexes;
		}

		return $indexes;
	}

	/**
	 *
	 */
	public function remove_column(string $table_name, string $column_name, array $parameters = [], string $error = 'fatal'): bool
	{
		$short_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);

		unset($this->index_cache[$short_table_name]);

		// Does it exist?
		$columns = $this->list_columns($table_name, true);

		foreach ($columns as $column) {
			if (strtolower($column['name']) == strtolower($column_name)) {
				// If there is an auto we need remove it!
				if ($column['auto']) {
					$this->query(
						'DROP SEQUENCE IF EXISTS ' . $short_table_name . '_seq',
						[
							'security_override' => true,
						],
					);
				}

				$result = $this->query(
					'ALTER TABLE ' . $short_table_name . '
					DROP COLUMN ' . $column_name,
					[
						'security_override' => true,
					],
				);

				return $result !== false;
			}
		}

		// If here we didn't have to work - joy!
		return false;
	}

	/**
	 *
	 */
	public function remove_index(string $table_name, string $index_name, array $parameters = [], string $error = 'fatal'): bool
	{
		$parsed_table_name = str_replace('{db_prefix}', $this->prefix, $table_name);
		$real_table_name = preg_match('~^(`?)(.+?)\\1\\.(.*?)$~', $parsed_table_name, $match) === 1 ? $match[3] : $parsed_table_name;

		unset($this->index_cache[$parsed_table_name]);

		// The list_indexes() method will report the name of the primary key as
		// 'primary' on MySQL and 'pkey' on PostgreSQL. If we were handed the
		// name for the wrong database engine, fix it.
		if ($index_name === 'primary') {
			$index_name = 'pkey';
		}

		// Better exist!
		$indexes = $this->list_indexes($table_name, true);

		// The list_indexes() method removes the table name from the names of
		// the indexes, so make sure to do the same to $index_name.
		$index_name = str_replace($real_table_name . '_', '', $index_name);

		foreach ($indexes as $index) {
			if ($index['name'] === $index_name) {
				if ($index['type'] == 'primary') {
					$result = $this->query(
						'ALTER TABLE ' . $real_table_name . '
						DROP CONSTRAINT ' . $real_table_name . '_' . $index['name'],
						[
							'security_override' => true,
						],
					);
				} else {
					$result = $this->query(
						'DROP INDEX ' . $real_table_name . '_' . $index['name'],
						[
							'security_override' => true,
						],
					);

				}

				return $result !== false;
			}
		}

		// Not to be found ;(
		return false;
	}

	/**************************************
	 * Methods used during installion, etc.
	 **************************************/

	/**
	 *
	 */
	public function getMinimumVersion(): string
	{
		return '12.17';
	}

	/**
	 *
	 */
	public function isSupported(): bool
	{
		return \function_exists('pg_connect');
	}

	/**
	 *
	 */
	public function skipSelectDatabase(): bool
	{
		return true;
	}

	/**
	 *
	 */
	public function getDefaultUser(): string
	{
		return '';
	}

	/**
	 *
	 */
	public function getDefaultPassword(): string
	{
		return '';
	}

	/**
	 *
	 */
	public function getDefaultHost(): string
	{
		return '';
	}

	/**
	 *
	 */
	public function getDefaultPort(): int
	{
		return 5432;
	}

	/**
	 *
	 */
	public function getDefaultName(): string
	{
		return 'smf';
	}

	public function checkConfiguration(): bool
	{
		$result = $this->query(
			'show standard_conforming_strings',
			[
				'db_error_skip' => true,
			],
		);

		if ($result !== false) {
			$row = $this->fetch_assoc($result);

			if ($row['standard_conforming_strings'] !== 'on') {
				throw new \Exception(Lang::getTxt('error_pg_scs', file: 'Maintenance'));
			}
			$this->free_result($result);
		}

		return true;
	}

	/**
	 *
	 */
	public function hasPermissions(): bool
	{
		return true;
	}

	/**
	 *
	 */
	public function validatePrefix(string $prefix): void
	{
		if ($prefix !== preg_replace('~[^A-Za-z0-9_\$]~', '', $prefix)) {
			throw new \Exception(Lang::getTxt('error_db_prefix_invalid', ['prefix' => $prefix], file: 'Maintenance'));
		}

		// Is it reserved?
		if ($prefix == 'pg_') {
			throw new \Exception(Lang::getTxt('error_db_prefix_reserved', file: 'Maintenance'));
		}

		// Is the prefix numeric?
		if (preg_match('~^\d~', $prefix)) {
			throw new \Exception(Lang::getTxt('error_db_prefix_numeric', file: 'Maintenance'));
		}
	}

	/**
	 *
	 */
	public function alwaysHasDb(): bool
	{
		return true;
	}

	/**
	 *
	 */
	public function setSqlMode(string $mode = 'default'): bool
	{
		return true;
	}

	/**
	 *
	 */
	public function processError(string $error_msg, string $query): mixed
	{
		if (\in_array(substr(trim($query), 0, 8), ['CREATE T', 'CREATE S', 'DROP TABL', 'ALTER TA', 'CREATE I', 'CREATE U'])) {
			if (strpos($error_msg, 'exist') !== false) {
				return false;
			}
		} elseif (strpos(trim($query), 'INSERT ') !== false) {
			if (strpos($error_msg, 'duplicate') !== false) {
				return false;
			}
		}

		return true;
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Prepares this instance for use.
	 *
	 * If $options is empty, correct settings will be determined automatically.
	 *
	 * @param array $options An array of database options.
	 */
	protected function initialize(array $options = []): void
	{
		if ($this !== DatabaseApi::$db) {
			return;
		}

		// If caller was explicit about non_fatal, respect that.
		$non_fatal = !empty($options['non_fatal']);

		// If we are in SSI try them first, but don't worry if it doesn't work, we have the normal username and password we can use.
		if (SMF == 'SSI' && !empty(Config::$ssi_db_user) && !empty(Config::$ssi_db_passwd)) {
			if (empty($options)) {
				$options = ['non_fatal' => true, 'dont_select_db' => true];
			}

			$this->connect(Config::$ssi_db_user, Config::$ssi_db_passwd, $options);
		}

		// Either we aren't in SSI mode, or it failed.
		if (empty($this->connection)) {
			if (empty($options)) {
				$options = ['dont_select_db' => SMF == 'SSI'];
			}

			$this->connect(Config::$db_user, Config::$db_passwd, $options);
		}

		// Safe guard here, if there isn't a valid connection let's put a stop to it.
		if (empty($this->connection) && !$non_fatal) {
			ErrorHandler::displayDbError();
		}

		// At this point, if we don't have a connection, nothing else can be done.
		if (empty($this->connection)) {
			return;
		}

		// For backward compatibility.
		if (!\is_object(self::$db_connection)) {
			self::$db_connection = $this->connection;
		}

		$this->character_set = strtolower($this->detect_charset());
		$this->mb4 = $this->character_set === 'utf8';

		// Ensure database has UTF-8 as its default input charset.
		$this->query(
			'SET NAMES {string:db_character_set}',
			[
				'db_character_set' => $this->character_set,
			],
		);
	}

	/**
	 * Initiates a connection to a database.
	 *
	 * Resulting connection is stored as $this->connection.
	 *
	 * @param string $user The database username
	 * @param string $passwd The database password
	 * @param array $options An array of database options
	 */
	protected function connect(string $user, string $passwd, array $options = []): void
	{
		// We are not going to make it very far without this.
		if (!\function_exists('pg_pconnect')) {
			ErrorHandler::displayDbError();
		}

		// We need to escape ' and \
		$passwd = str_replace(['\\', '\''], ['\\\\', '\\\''], $passwd);

		// Since pg_connect doesn't feed error info to pg_last_error, we have to catch issues with a try/catch.
		set_error_handler(
			function ($errno, $errstr) {
				throw new \ErrorException($errstr, $errno);
			},
		);

		try {
			$connection_string = (empty($this->server) ? '' : 'host=' . $this->server . ' ') . 'dbname=' . $this->name . ' user=\'' . $user . '\' password=\'' . $passwd . '\'' . (empty($options['port']) ? '' : ' port=\'' . $options['port'] . '\'');

			if (!empty($options['persist'])) {
				$this->connection = @pg_pconnect($connection_string);
			} else {
				$this->connection = @pg_connect($connection_string);
			}
		} catch (\Exception $e) {
			// Make error info available to calling processes
			$this->connect_error = $e->getMessage();
			$this->connect_errno = $e->getCode();
			$this->connection = null;
		}
		restore_error_handler();

		// Something's wrong, show an error if it's fatal (which we assume it is)
		if (empty($this->connection) && empty($options['non_fatal'])) {
			ErrorHandler::displayDbError();
		}
	}

	/**
	 * Callback for preg_replace_callback on the query.
	 *
	 * It replaces on the fly a few pre-defined strings ('query_see_board',
	 * 'query_wanna_see_board', etc.) with their current values from User::$me.
	 *
	 * In addition, it performs checks and sanitization on the values sent to
	 * the database.
	 *
	 * @param array $matches The matches from preg_replace_callback
	 * @param array $db_values = array() The values to be inserted into the string
	 * @param object $connection The connection to use.
	 * @return string The appropriate string depending on $matches[1]
	 */
	protected function replacement__callback(array $matches, array $db_values, object $connection): string
	{
		if ($matches[1] === 'db_prefix') {
			return $this->prefix;
		}

		if (isset(User::$me->{$matches[1]}) && str_contains($matches[1], 'query_')) {
			return User::$me->{$matches[1]};
		}

		if ($matches[1] === 'empty') {
			return '\'\'';
		}

		if (!isset($matches[2])) {
			$this->error_backtrace('Invalid value inserted or no type specified.', '', E_USER_ERROR, __FILE__, __LINE__);
		}

		if ($matches[1] === 'literal') {
			return '\'' . pg_escape_string($this->connection, $matches[2]) . '\'';
		}

		// PostgreSQL compares strings exactly, so a case insensitive comparison
		// folds the column and pairs it with a value folded the same way.
		if ($matches[1] === 'column_ci') {
			return 'LOWER(' . $matches[2] . ')';
		}

		if (!\array_key_exists($matches[2], $db_values)) {
			$this->error_backtrace('The database value you\'re trying to insert does not exist: ' . Utils::htmlspecialchars($matches[2]), '', E_USER_ERROR, __FILE__, __LINE__);
		}

		$replacement = $db_values[$matches[2]];

		if ($replacement === null) {
			if (str_starts_with($matches[1], 'array_')) {
				$this->error_backtrace('The database value you\'re trying to insert does not exist: ' . Utils::htmlspecialchars($matches[2]), '', E_USER_ERROR, __FILE__, __LINE__);
			}

			return 'NULL';
		}

		switch ($matches[1]) {
			case 'int':
				if (!is_numeric($replacement) || (string) $replacement !== (string) (int) $replacement) {
					$this->error_backtrace('Wrong value type sent to the database. Integer expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
				}

				return (string) (int) $replacement;

			case 'string':
			case 'text':
				return \sprintf('\'%1$s\'', pg_escape_string($this->connection, (string) $replacement));

			// Folded to match a column that {column_ci:} has folded.
			case 'string_ci':
				return \sprintf('LOWER(\'%1$s\')', pg_escape_string($this->connection, (string) $replacement));

			case 'array_int':
				if (\is_array($replacement)) {
					if (empty($replacement)) {
						$this->error_backtrace('Database error, given array of integer values is empty. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
					}

					foreach ($replacement as $key => $value) {
						if (!is_numeric($value) || (string) $value !== (string) (int) $value) {
							$this->error_backtrace('Wrong value type sent to the database. Array of integers expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
						}

						$replacement[$key] = (string) (int) $value;
					}

					return implode(', ', $replacement);
				}

				$this->error_backtrace('Wrong value type sent to the database. Array of integers expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			case 'array_string':
				if (\is_array($replacement)) {
					if (empty($replacement)) {
						$this->error_backtrace('Database error, given array of string values is empty. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
					}

					foreach ($replacement as $key => $value) {
						$replacement[$key] = \sprintf('\'%1$s\'', pg_escape_string($this->connection, (string) $value));
					}

					return implode(', ', $replacement);
				}

				$this->error_backtrace('Wrong value type sent to the database. Array of strings expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			// Each of these folded to match a column that {column_ci:} has folded.
			case 'array_string_ci':
				if (\is_array($replacement)) {
					if (empty($replacement)) {
						$this->error_backtrace('Database error, given array of string values is empty. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
					}

					foreach ($replacement as $key => $value) {
						$replacement[$key] = \sprintf('LOWER(\'%1$s\')', pg_escape_string($this->connection, (string) $value));
					}

					return implode(', ', $replacement);
				}

				$this->error_backtrace('Wrong value type sent to the database. Array of strings expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			case 'array_uuid':
				if (\is_array($replacement)) {
					if (empty($replacement)) {
						$this->error_backtrace('Database error, given array of UUID values is empty. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
					}

					foreach ($replacement as $key => $value) {
						if ($value instanceof Uuid) {
							$replacement[$key] = \sprintf('\'%1$s\'::uuid', (string) $value);
							continue;
						}

						$uuid = @Uuid::createFromString($value, false);

						if (
							str_replace(['{', '-', '}'], '', strtolower($value)) === str_replace('-', '', (string) $uuid)
							|| $value === $uuid->getBinary()
							|| $value === $uuid->getShortForm(false)
							|| $value === $uuid->getShortForm(true)
						) {
							$replacement[$key] = \sprintf('\'%1$s\'::uuid', (string) $uuid);
							continue;
						}

						$this->error_backtrace('Wrong value type sent to the database. UUID expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
					}

					return implode(', ', $replacement);
				}

				$this->error_backtrace('Wrong value type sent to the database. Array of strings expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			case 'date':
				if (preg_match('~^(\d{4})-([0-1]?\d)-([0-3]?\d)$~', $replacement, $date_matches) === 1) {
					return \sprintf('\'%04d-%02d-%02d\'', $date_matches[1], $date_matches[2], $date_matches[3]) . '::date';
				}

				$this->error_backtrace('Wrong value type sent to the database. Date expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			case 'time':
				if (preg_match('~^([0-1]?\d|2[0-3]):([0-5]\d):([0-5]\d)$~', $replacement, $time_matches) === 1) {
					return \sprintf('\'%02d:%02d:%02d\'', $time_matches[1], $time_matches[2], $time_matches[3]) . '::time';
				}

				$this->error_backtrace('Wrong value type sent to the database. Time expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			case 'datetime':
				if (preg_match('~^(\d{4})-([0-1]?\d)-([0-3]?\d) ([0-1]?\d|2[0-3]):([0-5]\d):([0-5]\d)$~', $replacement, $datetime_matches) === 1) {
					return 'to_timestamp(' .
						\sprintf('\'%04d-%02d-%02d %02d:%02d:%02d\'', $datetime_matches[1], $datetime_matches[2], $datetime_matches[3], $datetime_matches[4], $datetime_matches[5], $datetime_matches[6]) .
						',\'YYYY-MM-DD HH24:MI:SS\')';
				}

				$this->error_backtrace('Wrong value type sent to the database. Datetime expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			case 'float':
				if (!is_numeric($replacement)) {
					$this->error_backtrace('Wrong value type sent to the database. Floating point number expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
				}

				return (string) (float) $replacement;

			case 'identifier':
				return '"' . implode('"."', array_filter(explode('.', strtr($replacement, ['`' => ''])), 'strlen')) . '"';

			case 'raw':
				return (string) $replacement;

			case 'uuid':
				if ($replacement instanceof Uuid) {
					return \sprintf('\'%1$s\'::uuid', (string) $replacement);
				}

				$uuid = @Uuid::createFromString($replacement, false);

				if (
					str_replace(['{', '-', '}'], '', strtolower($replacement)) === str_replace('-', '', (string) $uuid)
					|| $replacement === $uuid->getBinary()
					|| $replacement === $uuid->getShortForm(false)
					|| $replacement === $uuid->getShortForm(true)
				) {
					return \sprintf('\'%1$s\'::uuid', (string) $uuid);
				}

				$this->error_backtrace('Wrong value type sent to the database. UUID expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			case 'inet':
				if ($replacement == 'null' || $replacement == '') {
					return 'null';
				}

				$ip = new IP($replacement);

				if (!$ip->isValid()) {
					$this->error_backtrace('Wrong value type sent to the database. IPv4 or IPv6 expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
				}

				return \sprintf('\'%1$s\'::inet', pg_escape_string($this->connection, \strval($ip)));

			case 'array_inet':
				if (\is_array($replacement)) {
					if (empty($replacement)) {
						$this->error_backtrace('Database error, given array of IPv4 or IPv6 values is empty. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
					}

					foreach ($replacement as $key => $value) {
						if ($value == 'null' || $value == '') {
							$replacement[$key] = 'null';
						}

						$ip = new IP($value);

						if (!$ip->isValid()) {
							$this->error_backtrace('Wrong value type sent to the database. IPv4 or IPv6 expected.(' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);
						}

						$replacement[$key] = \sprintf('\'%1$s\'::inet', pg_escape_string($this->connection, \strval($ip)));
					}

					return implode(', ', $replacement);
				}

				$this->error_backtrace('Wrong value type sent to the database. Array of IPv4 or IPv6 expected. (' . $matches[2] . ')', '', E_USER_ERROR, __FILE__, __LINE__);

				break;

			default:
				$this->error_backtrace('Undefined type used in the database query. (' . $matches[1] . ':' . $matches[2] . ')', '', false, __FILE__, __LINE__);
				break;
		}

		// We reached a impossible location, but static anlaysis doesnt know that.
		throw new \Exception();
	}

	/**
	 * Helper for $this->quote() that makes any changes to the query string that
	 * might be required for backward compatibility support.
	 *
	 * Assumes $db_string has already been processed by replacement_callback().
	 *
	 * Does nothing while the forum is being installed or upgraded. Those tools
	 * run no mod code, since Maintenance turns the hooks off, and they meet the
	 * database in shapes that these fixes would misread.
	 *
	 * @param string $db_string The database query string.
	 * @return string Possibly modified version of $db_string.
	 */
	protected function backcompatQuoteFixes(string $db_string): string
	{
		if (empty(Config::$backward_compatibility) || \defined('SMF_INSTALLING')) {
			return $db_string;
		}

		// Prior to SMF 3.0, the boards table contained a 'count_posts' column
		// that used inverted logic (i.e. 0 = true, 1 = false). That column was
		// replaced in 3.0 with a 'posts_count' column that uses normal logic
		// (i.e. 0 = false, 1 = true). This code detects references to the old
		// column and replaces them with references to the new column.
		if (
			str_contains($db_string, 'count_posts')
			&& preg_match('/\b' . preg_quote(Config::$db_prefix) . 'boards\b(?:\s+AS\s+(\w+))?/i', $db_string, $matches)
		) {
			$old_col = (!empty($matches[1]) ? '(?:' . $matches[1] . '\.)?' : '') . 'count_posts';
			$new_col = (!empty($matches[1]) ? $matches[1] . '.' : '') . 'posts_count';

			$db_string = preg_replace_callback_array(
				[
					'/(\bSELECT\b(?:.(?!\bFROM\b))*)((?<![\w.])' . $old_col . '\b)/s' => fn($m) => $m[1] . $new_col . ', (1 - ' . $new_col . ') AS ' . md5('count_posts'),
					'/(?<![\w.])' . $old_col . '\s*(!=|<(?:=|>)?|=|>=?)\s*([01])\b/' => function ($m) use ($new_col) {
						$m[1] = match ($m[1]) {
							'>' => '<',
							'>=' => '<=',
							'<' => '>',
							'<=' => '>=',
							default => $m[1],
						};

						return $new_col . ' ' . $m[1] . ' ' . ((int) !$m[2]);
					},
					'/(?<![\w.])' . $old_col . '\b/' => fn($m) => $new_col,
					'/' . md5('count_posts') . '/' => fn($m) => 'count_posts',
				],
				$db_string,
			);
		}

		return $db_string;
	}

	/**
	 * Helper for $this->insert() that makes any changes to the columns, data,
	 * and/or keys that might be required for backward compatibility support.
	 *
	 * Does nothing while the forum is being installed or upgraded, for the
	 * reasons given on $this->backcompatQuoteFixes().
	 *
	 * @param string $table The table.
	 * @param array $columns Array of the columns we're inserting the data into.
	 *    Should contain 'column' => 'datatype' pairs.
	 * @param array $data Rows of data to insert. Each element of $data must
	 *    be an array of values corresponding to $columns.
	 * @param array $keys The keys for the table.
	 * @return array Updated versions $columns, $data, and $keys.
	 */
	protected function backcompatInsertFixes(string $table, array $columns, array $data, array $keys): array
	{
		if (empty(Config::$backward_compatibility) || \defined('SMF_INSTALLING')) {
			return [$columns, $data, $keys];
		}

		// Prior to SMF 3.0, the boards table contained a 'count_posts' column
		// that used inverted logic (i.e. 0 = true, 1 = false). That column was
		// replaced in 3.0 with a 'posts_count' column that uses normal logic
		// (i.e. 0 = false, 1 = true). This code detects references to the old
		// column and replaces them with references to the new column.
		if ($table === $this->prefix . 'boards') {
			if (isset($columns['count_posts'])) {
				$pos = array_search('count_posts', array_keys($columns));

				foreach ($data as $row_num => $row) {
					$data[$row_num][$pos] = (int) !$row[$pos];
				}

				$columns = array_merge(
					\array_slice($columns, 0, $pos),
					['posts_count' => 'int'],
					\array_slice($columns, $pos + 1),
				);
			}

			if (\in_array('count_posts', $keys)) {
				$keys[array_search('count_posts', $keys)] = 'posts_count';
			}
		}

		return [$columns, $data, $keys];
	}

	/**
	 * This function tries to work out additional error information from a back trace.
	 *
	 * @param string $error_message The error message
	 * @param string $log_message The message to log
	 * @param string|int|bool $error_type What type of error this is
	 * @param string|null $file The file the error occurred in
	 * @param int|null $line What line of $file the code which generated the error is on
	 * @return array Returns an array with the file and line if $error_type is
	 *    'return'. Otherwise, just dies.
	 */
	protected function error_backtrace(string $error_message, string $log_message = '', string|int|bool $error_type = false, ?string $file = null, ?int $line = null): array
	{
		if (empty($log_message)) {
			$log_message = $error_message;
		}

		foreach (debug_backtrace() as $step) {
			// Found it?
			if (!str_contains($step['function'], 'query') && !\in_array(substr($step['function'], 0, 7), ['smf_db_', 'preg_re', 'db_erro', 'call_us']) && !str_starts_with($step['function'], '__') && (empty($step['class']) || $step['class'] != $this::class)) {
				$log_message .= '<br>Function: ' . $step['function'];
				break;
			}

			if (isset($step['line'])) {
				$file = $step['file'];
				$line = $step['line'];
			}
		}

		// A special case - we want the file and line numbers for debugging.
		if ($error_type == 'return') {
			return [$file, $line];
		}

		// Is always a critical error.
		try {
			ErrorHandler::log($log_message, 'critical', $file, $line);
			ErrorHandler::fatal($error_message, false);
		} catch (\Throwable $e) {
			echo $error_message . ($line !== null ? '<em>(' . basename($file) . '-' . $line . ')</em>' : '');
		}

		die();
	}
}
