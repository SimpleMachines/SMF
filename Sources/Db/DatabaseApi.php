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

namespace SMF\Db;

use SMF\BackwardCompatibility;
use SMF\Config;
use SMF\ErrorHandler;
use SMF\IP;
use SMF\Utils;
use SMF\Uuid;

/**
 * Class DatabaseApi
 * @mixin DatabaseApiInterface
 */
abstract class DatabaseApi
{
	use BackwardCompatibility;

	/*******************
	 * Public properties
	 *******************/

	/**
	 * @var object
	 *
	 * The database connection object (mysqli or PgSql\Connection).
	 */
	public $connection;

	/**
	 * @var string
	 *
	 * Value of the appropriate *_TITLE constant.
	 */
	public string $title;

	/**
	 * @var bool
	 *
	 * Describes the database's method for escaping single quotes.
	 * If false, escapes by using backslashes (i.e. `\'`).
	 * If true, escapes by doubling them (i.e. `''`).
	 */
	public bool $sybase;

	/**
	 * @var bool
	 *
	 * Whether database is case sensitive.
	 */
	public bool $case_sensitive;

	/**
	 * @var bool
	 *
	 * Whether the database translation layer can accept INSERT IGNORE queries.
	 * MySQL does natively. PostgreSQL does not natively, but our PostgreSQL
	 * layer can rewrite such queries into an alternative syntax, so this will
	 * be true for both.
	 */
	public bool $support_ignore;

	/**
	 * @var bool
	 *
	 * Whether the database supports ICU regular expressions.
	 */
	public bool $regex_icu;

	/**
	 * @var bool
	 *
	 * Whether the database supports PCRE regular expressions.
	 */
	public bool $regex_pcre;

	/**
	 * @var bool
	 *
	 * Whether the database supports TCL regular expressions.
	 */
	public bool $regex_tcl;

	/**
	 * @var bool
	 *
	 * Whether the database supports POSIX regular expressions.
	 */
	public bool $regex_posix;

	/**
	 * @var string
	 *
	 * Local copy of Config::$db_server.
	 */
	public string $server;

	/**
	 * @var string
	 *
	 * Local copy of Config::$db_name.
	 */
	public string $name;

	/**
	 * @var string
	 *
	 * Local copy of Config::$db_prefix.
	 */
	public string $prefix;

	/**
	 * @var int
	 *
	 * Local copy of Config::$db_port.
	 */
	public int $port;

	/**
	 * @var bool
	 *
	 * Local copy of Config::$db_persist.
	 */
	public bool $persist;

	/**
	 * @var bool
	 *
	 * Whether the database supports 4-byte UTF-8 characters.
	 *
	 * For PostgreSQL, this will always be set to true.
	 * For MySQL, this will be determined automatically.
	 */
	public bool $mb4;

	/**
	 * @var string
	 *
	 * The default character set.
	 */
	public string $character_set;

	/**
	 * @var bool
	 *
	 * Local copy of Config::$modSettings['disableQueryCheck'].
	 */
	public bool $disableQueryCheck;

	/**************************
	 * Public static properties
	 **************************/

	/**
	 * @var object
	 *
	 * A loaded instance of a child class of this class.
	 */
	public static object $db;

	/**
	 * @var int
	 *
	 * The number of queries that have been run.
	 *
	 * For backward compatibility, also referenced as global $db_count.
	 */
	public static int $count = 0;

	/**
	 * @var array
	 *
	 * Records debugging info when $this->show_debug is true.
	 *
	 * For backward compatibility, also referenced as global $db_cache.
	 */
	public static array $cache = [];

	/**
	 * @var array
	 *
	 * Tracks package install/uninstall actions as they are performed.
	 *
	 * For backward compatibility, also referenced as global $db_package_log.
	 */
	public static array $package_log = [];

	/**
	 * @var object|false
	 *
	 * A static copy of $this->connection. This exists solely to facilitate
	 * backward compatibility by populating the global $db_connection variable.
	 * Once such backward compatibility is no longer required in future versions
	 * of SMF, this variable can be completely removed from this class.
	 *
	 * If multiple DatabaseApi instances are created, this static variable will
	 * always be a reference to the first instance's local $connection object.
	 * It will not be overwritten by later instances.
	 */
	public static $db_connection;

	/**
	 * @var bool
	 *
	 * Force unbuffered output. Only applicable to MySQL.
	 */
	public static bool $unbuffered = false;

	/*********************
	 * Internal properties
	 *********************/

	/**
	 * @var array
	 *
	 * SMF tables that can't be auto-removed - in case a mod writer cocks it up!
	 */
	protected array $reservedTables = [
		'admin_info_files',
		'approval_queue',
		'attachments',
		'background_tasks',
		'ban_groups',
		'ban_items',
		'board_permissions',
		'board_permissions_view',
		'boards',
		'calendar',
		'categories',
		'custom_fields',
		'group_moderators',
		'log_actions',
		'log_activity',
		'log_banned',
		'log_boards',
		'log_comments',
		'log_digest',
		'log_errors',
		'log_floodcontrol',
		'log_group_requests',
		'log_mark_read',
		'log_member_notices',
		'log_notify',
		'log_online',
		'log_packages',
		'log_polls',
		'log_reported',
		'log_reported_comments',
		'log_scheduled_tasks',
		'log_search_messages',
		'log_search_results',
		'log_search_subjects',
		'log_search_topics',
		'log_spider_hits',
		'log_spider_stats',
		'log_subscribed',
		'log_topics',
		'mail_queue',
		'member_logins',
		'membergroups',
		'members',
		'mentions',
		'message_icons',
		'messages',
		'moderator_groups',
		'moderators',
		'package_servers',
		'permission_profiles',
		'permissions',
		'personal_messages',
		'pm_labeled_messages',
		'pm_labels',
		'pm_recipients',
		'pm_rules',
		'poll_choices',
		'polls',
		'qanda',
		'scheduled_tasks',
		'sessions',
		'settings',
		'smiley_files',
		'smileys',
		'spiders',
		'subscriptions',
		'themes',
		'topics',
		'user_alerts',
		'user_alerts_prefs',
		'user_drafts',
		'user_likes',
	];

	/****************************
	 * Internal static properties
	 ****************************/

	/**
	 * @var array
	 *
	 * BackwardCompatibility settings for this class.
	 */
	private static $backcompat = [
		'prop_names' => [
			'count' => 'db_count',
			'cache' => 'db_cache',
			'package_log' => 'db_package_log',
			'db_connection' => 'db_connection',
		],
	];

	/****************
	 * Public methods
	 ****************/

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		if (!isset($this->server)) {
			$this->server = (string) Config::$db_server;
		}

		if (!isset($this->name)) {
			$this->name = (string) Config::$db_name;
		}

		if (!isset($this->prefix)) {
			$this->prefix = (string) Config::$db_prefix;
		}

		if (!isset($this->port)) {
			$this->port = !empty(Config::$db_port) ? (int) Config::$db_port : 0;
		}

		if (!isset($this->persist)) {
			$this->persist = !empty(Config::$db_persist);
		}

		if (!isset($this->disableQueryCheck)) {
			$this->disableQueryCheck = !empty(Config::$modSettings['disableQueryCheck']);
		}

		$this->prefixReservedTables();
	}

	/**
	 * Figures out the best type indicators to use in SMF's query placeholder
	 * strings and/or insert column type definitions for a given set of columns.
	 *
	 * In most cases, this is simply a matter of looking up the expected data
	 * type for the target column and then translating it to the type indicator
	 * string that Db::$db->quote() and Db::$db->insert() would expect for that
	 * column's data type. There are a couple of special cases that we need to
	 * check for, though, so this method takes care of that.
	 *
	 * Calling this method is usually only necessary if we are trying to save
	 * values to custom columns that were added by mods.
	 *
	 * @param string $table_name The name of a table.
	 * @param array $column_values Array where keys are possible column names
	 *    and values are the values we plan to set.
	 * @return array List of recognized column names and their corresponding
	 *    data type indicators.
	 */
	public function getTypeIndicators(string $table_name, array $column_values): array
	{
		static $column_types = [];

		// Strip off the prefix.
		foreach (['{db_prefix}', Config::$db_prefix, $this->prefix] as $prefix) {
			if (str_starts_with($table_name, $prefix)) {
				$table_name = substr($table_name, \strlen($prefix));
				break;
			}
		}

		if (!isset($column_types[$table_name])) {
			$column_types[$table_name] = [];

			// First try looking up the column info from the schema files.
			// We do this first to try to avoid an extra database query.
			// This approach does assume that the columns in the database are
			// defined the way they are supposed to be, but that's fine since
			// if the theoretical column type doesn't match the actual column
			// type, we are doomed to run into errors anyway.
			$table = Schema\Table::find($table_name, preg_replace('/^(\d+)\.(\d+).*/', 'v$1_$2', SMF_VERSION));

			if ($table instanceof Schema\Table) {
				foreach ($table->columns as $col) {
					$column_types[$table_name][$col->name] = $col->type;
				}
			}

			// If we didn't find a schema file for this table, or if $column_values
			// refers to any columns that are not defined in the schema file, then
			// we need to do a database query.
			if (array_diff_key($column_values, $column_types[$table_name]) !== []) {
				foreach ($this->list_columns('{db_prefix}' . $table_name, true) as $col) {
					$column_types[$table_name][$col['name']] = $col['type'];
				}
			}
		}

		$types = [];

		foreach ($column_values as $column_name => $value) {
			if (!isset($column_types[$table_name][$column_name])) {
				continue;
			}

			switch (strtolower($column_types[$table_name][$column_name])) {
				case 'decimal':
				case 'numeric':
				case 'float':
				case 'double':
				case 'real':
				case 'double precision':
				case 'money':
					$type = 'float';
					break;

				case 'integer':
				case 'int':
				case 'tinyint':
				case 'smallint':
				case 'mediumint':
				case 'bigint':
				case 'bool':
				case 'boolean':
					$type = 'int';
					break;

				case 'year':
					$type = 'int';
					break;

				case 'datetime':
				case 'timestamp':
					$type = 'datetime';
					break;

				case 'date':
					$type = 'date';
					break;

				case 'time':
					$type = 'time';
					break;

				case 'inet':
					$type = 'inet';
					break;

				case 'uuid':
					$type = 'uuid';
					break;

				case 'json':
				case 'jsonb':
				case 'enum':
				case 'set':
					$type = 'string';
					break;

				default:
					$test = \is_array($value) ? reset($value) : $value;

					if ($test !== '' && (string) IP::create((string) $test) === $test) {
						$type = 'inet';
					} elseif ($test instanceof Uuid || (string) @Uuid::createFromString((string) $test) === $test) {
						$type = 'uuid';
					} else {
						$type = 'string';
					}

					break;
			}

			$types[$column_name] = $type;
		}

		return $types;
	}

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Static method used to instantiate the child class specified by Config::$db_type.
	 *
	 * If $options is empty, correct settings will be determined automatically.
	 *
	 * @param array $options An array of database options.
	 * @return object An instance of a child class of this class.
	 */
	final public static function load(array $options = []): DatabaseApi
	{
		if (isset(self::$db)) {
			return self::$db;
		}

		// Figure out what type of database we are using.
		$class = self::getClass(!empty(Config::$db_type) ? strtolower(Config::$db_type) : 'mysql');

		if (!class_exists(__NAMESPACE__ . '\\APIs\\' . $class)) {
			ErrorHandler::displayDbError();
		}

		$class = __NAMESPACE__ . '\\APIs\\' . $class;
		self::$db = new $class($options);

		// Double check that we found what we expected.
		if (!(self::$db instanceof DatabaseApi)) {
			unset(self::$db);
			ErrorHandler::displayDbError();
		}

		self::$db->initialize($options);

		// For backward compatibility.
		self::$db->mapToSmcFunc();

		return self::$db;
	}

	public static function getClass(string $db_type): string
	{
		switch (strtolower($db_type)) {
			// PostgreSQL is known by many names.
			case 'postgresql':
			case 'postgres':
			case 'postgre':
			case 'pg':
				$class = POSTGRE_TITLE;
				break;

			// MySQL and its forks.
			case 'mysql':
			case 'mariadb':
			case 'percona':
				$class = MYSQL_TITLE;
				break;

			// Something else?
			default:
				$class = ucwords(Config::$db_type);

				// If the necessary class doesn't exist, fall back to MySQL.
				if (!class_exists(__NAMESPACE__ . '\\APIs\\' . $class)) {
					$class = MYSQL_TITLE;
				}

				break;
		}

		return $class;
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Finds the ID of an existing row that matches the values of an ignored insert.
	 *
	 * @param string $table The table name, with the prefix already expanded.
	 * @param array $columns Column names and their database types.
	 * @param array $row The values for the row that was not inserted.
	 * @param string $key The numeric ID column to return.
	 * @param object $connection The connection used for the insert.
	 * @return ?int The matching row's ID, or null if no ID can be resolved.
	 */
	protected function getExistingInsertId(string $table, array $columns, array $row, string $key, object $connection): ?int
	{
		$values = array_combine(array_keys($columns), $row);
		$conditions = [];

		foreach ($columns as $column => $type) {
			if ($values[$column] === null) {
				$conditions[] = $column . ' IS NULL';
			} elseif (str_contains($type, 'string-')) {
				$conditions[] = $column . ' = ' . \sprintf('SUBSTRING({string:%1$s}, 1, ' . substr($type, 7) . ')', $column);
			} else {
				$conditions[] = $column . ' = ' . \sprintf('{%1$s:%2$s}', $type, $column);
			}
		}

		$request = $this->query(
			'SELECT ' . $key . '
			FROM ' . $table . '
			WHERE ' . implode(' AND ', $conditions) . '
			LIMIT 1',
			$values,
			$connection,
		);

		if ($request === false) {
			return null;
		}

		$result = $this->fetch_row($request);
		$this->free_result($request);

		return isset($result[0]) && is_numeric($result[0]) ? (int) $result[0] : null;
	}

	/**
	 * Appends the correct prefix to the reserved tables' names.
	 */
	protected function prefixReservedTables(): void
	{
		// Reset $reservedTables to default.
		$class_vars = get_class_vars(__CLASS__);
		$this->reservedTables = $class_vars['reservedTables'];

		// Prepend the prefix.
		foreach ($this->reservedTables as $k => $table_name) {
			$this->reservedTables[$k] = strtolower($this->prefix . $table_name);
		}
	}

	/**
	 * For backward compatibility, make various public methods available as
	 * Utils::$smcFunc functions.
	 */
	protected function mapToSmcFunc(): void
	{
		// Only do this once.
		if (isset(Utils::$smcFunc['db_fetch_assoc'])) {
			return;
		}

		// Scalar values to export.
		Utils::$smcFunc += [
			'db_title' => &$this->title,
			'db_sybase' => &$this->sybase,
			'db_case_sensitive' => &$this->case_sensitive,
			'db_mb4' => &$this->mb4,
			'db_support_ignore' => &$this->support_ignore,
		];

		// Previous versions of SMF didn't distinguish between PCRE vs. ICU regex support.
		if ($this->regex_icu) {
			Utils::$smcFunc['db_supports_pcre'] = &$this->regex_icu;
		} else {
			Utils::$smcFunc['db_supports_pcre'] = &$this->regex_pcre;
		}

		// Methods to export.
		$methods = [
			// Basic
			'db_affected_rows' => 'affected_rows',
			'db_connect_errno' => 'connect_errno',
			'db_connect_error' => 'connect_error',
			'db_cte_support' => 'cte_support',
			'db_custom_order' => 'custom_order',
			'db_data_seek' => 'data_seek',
			'db_error' => 'error',
			'db_error_insert' => 'error_insert',
			'db_escape_string' => 'escape_string',
			'db_escape_wildcard_string' => 'escape_wildcard_string',
			'db_fetch_all' => 'fetch_all',
			'db_fetch_assoc' => 'fetch_assoc',
			'db_fetch_row' => 'fetch_row',
			'db_free_result' => 'free_result',
			'db_insert' => 'insert',
			'db_insert_id' => 'insert_id',
			'db_is_resource' => 'is_resource',
			'db_native_replace' => 'native_replace',
			'db_num_fields' => 'num_fields',
			'db_num_rows' => 'num_rows',
			'db_ping' => 'ping',
			'db_quote' => 'quote',
			'db_select_db' => 'select',
			'db_server_info' => 'server_info',
			'db_transaction' => 'transaction',
			'db_unescape_string' => 'unescape_string',

			// Extra
			'db_allow_persistent' => 'allow_persistent',
			'db_backup_table' => 'backup_table',
			'db_get_vendor' => 'get_vendor',
			'db_get_version' => 'get_version',
			'db_list_tables' => 'list_tables',
			'db_optimize_table' => 'optimize_table',
			'db_table_sql' => 'table_sql',

			// Packages
			'db_add_column' => 'add_column',
			'db_add_index' => 'add_index',
			'db_calculate_type' => 'calculate_type',
			'db_change_column' => 'change_column',
			'db_create_table' => 'create_table',
			'db_drop_table' => 'drop_table',
			'db_list_columns' => 'list_columns',
			'db_list_indexes' => 'list_indexes',
			'db_remove_column' => 'remove_column',
			'db_remove_index' => 'remove_index',
			'db_table_structure' => 'table_structure',

			// Search
			'db_create_word_search' => 'create_word_search',
			'db_search_language' => 'search_language',
			'db_search_query' => 'query',
			'db_search_support' => 'search_support',
		];

		// Wrap each method in a closure that calls it.
		foreach ($methods as $key => $method) {
			Utils::$smcFunc[$key] = function (...$args) use ($method) {
				return $this->$method(...$args);
			};
		}

		// Parameters reorded.
		Utils::$smcFunc['db_query'] = fn(string $identifier, string $db_string, array $db_values = [], ?object $connection = null) => $this->query($db_string, $db_values, $connection, $identifier);
		Utils::$smcFunc['db_search_query'] = fn(string $identifier, string $db_string, array $db_values = [], ?object $connection = null) => $this->search_query($db_string, $db_values, $connection, $identifier);

	}
}

// Export properties to global namespace for backward compatibility.
if (\is_callable([DatabaseApi::class, 'exportStatic'])) {
	DatabaseApi::exportStatic();
}
