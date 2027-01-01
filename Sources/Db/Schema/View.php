<?php

/**
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2027 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 *
 * @version 3.0 Alpha 5-dev
 */

declare(strict_types=1);

namespace SMF\Db\Schema;

use SMF\Db\DatabaseApi as Db;

/**
 * Represents a database view.
 */
abstract class View
{
	/*******************
	 * Public properties
	 *******************/

	/**
	 * @var string
	 *
	 * Name of the view.
	 */
	public string $name;

	/**
	 * @var string
	 *
	 * The SELECT statement to create the view.
	 *
	 * Will typically use the get property hook to choose the correct SELECT
	 * statement based on Db::$db->title.
	 */
	public string $select;

	/**
	 * @var array
	 *
	 * Any default values to substitute into the SELECT statement using SMF's
	 * typical value substitution techniques.
	 */
	public array $values = [];

	/****************************
	 * Internal static properties
	 ****************************/

	/**
	 * @var array
	 *
	 * Cached output of Db::$db->list_views
	 */
	protected static array $existing_views = [];

	/****************
	 * Public methods
	 ****************/

	/**
	 * Creates the view in the database.
	 *
	 * @return bool Whether or not the operation was successful.
	 */
	public function create(): bool
	{
		$success = Db::$db->create_view(
			'{db_prefix}' . $this->name,
			$this->select,
			$this->values,
		);

		if ($success) {
			// Force a refresh of the list of views.
			self::$existing_views = [];
		}

		return $success;
	}

	/**
	 * Checks whether a view with this name exists in the database.
	 *
	 * @param bool $force_refresh If true, force a refresh of the views list.
	 * @return bool Whether this view exists.
	 */
	public function exists(bool $force_refresh = false)
	{
		if ($force_refresh || empty(self::$existing_views)) {
			self::$existing_views = Db::$db->list_views();
		}

		return \in_array(Db::$db->prefix . $this->name, self::$existing_views);
	}

	/**
	 * Drop the view from the database.
	 *
	 * @return bool Whether or not the operation was successful.
	 */
	public function drop(): bool
	{
		$success = Db::$db->drop_view('{db_prefix}' . $this->name);

		if ($success) {
			// Force a refresh of the list of views.
			self::$existing_views = [];
		}

		return $success;
	}

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Gets all known view schemas.
	 *
	 * @return array All known view schemas.
	 */
	final public static function getAll(string $schema_version): array
	{
		$views = [];

		$file_list = new \GlobIterator(__DIR__ . '/' . $schema_version . '/*.php', \FilesystemIterator::NEW_CURRENT_AND_KEY);

		foreach ($file_list as $file_path => $file_info) {
			if ($file_info->getBasename() === 'index.php') {
				continue;
			}

			$class_name = $file_info->getBasename('.php');
			$fully_qualified_class_name = __NAMESPACE__ . '\\' . $schema_version . '\\' . $class_name;

			if (!class_exists($fully_qualified_class_name)) {
				continue;
			}

			$obj = new $fully_qualified_class_name();

			if ($obj instanceof View) {
				$views[$obj->name] = $obj;
			}
		}

		return $views;
	}

	/**
	 * Finds and returns the view schema class for the specified view name.
	 *
	 * @param string $view_name The name of the view.
	 * @param string $schema_version E.g. 'v3_0'.
	 * @return ?self An instance of this class, or null if nothing was found.
	 */
	final public static function find(string $view_name, string $schema_version): ?self
	{
		// Strip off the prefix.
		foreach (['{db_prefix}', Config::$db_prefix, Db::$db?->prefix ?? ''] as $prefix) {
			if (str_starts_with($view_name, $prefix)) {
				$view_name = substr($view_name, \strlen($prefix));
				break;
			}
		}

		// Try to reverse-engineer the class name from the view name.
		$fully_qualified_class_name = __NAMESPACE__ . '\\' . $schema_version . '\\' . ucfirst(preg_replace_callback(
			'/_(\w)/',
			fn($matches) => strtoupper($matches[1]),
			$view_name,
		));

		// Does it exist?
		if (class_exists($fully_qualified_class_name)) {
			$view = new $fully_qualified_class_name();

			return $view instanceof View ? $view : null;
		}

		// Failed to reverse-engineer the class name, so loop through them all
		// to see if we can find a match that way.
		foreach (self::getAll($schema_version) as $view) {
			if ($view->name === $view_name) {
				return $view;
			}
		}

		// Couldn't find it.
		return null;
	}
}
