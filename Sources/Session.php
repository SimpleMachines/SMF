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

namespace SMF;

use SMF\Cache\CacheApi;
use SMF\Db\DatabaseApi as Db;
use SMF\Db\InsertType;

/**
 *  Implementation of PHP's session API.
 *
 * 	What it does:
 * 	- it handles the session data in the database (more scalable.)
 * 	- it uses the databaseSession_lifetime setting for garbage collection.
 * 	- the custom session handler is set by Session::load().
 */
class Session extends \SessionHandler implements \SessionHandlerInterface, \SessionIdInterface, \SessionUpdateTimestampHandlerInterface
{
	/*********************
	 * Internal properties
	 *********************/

	/**
	 * @var string
	 *
	 * Holds our session data, used for multiple reads/validations to reduce database impact.
	 */
	private ?string $data = null;

	/****************************
	 * Internal static properties
	 ****************************/

	/**
	 * @var string[]
	 *
	 * Any action that is not dependent on data within the session may be added to this array.
	 */
	private static array $no_writes = ['dlattach'];

	/****************
	 * Public methods
	 ****************/

	/**
	 * Initializes the session.
	 *
	 * @interface SessionHandlerInterface
	 * @param string $path The path to save the session to.
	 * @param string $name The name of the session.
	 * @return bool Always returns true.
	 */
	public function open(string $path, string $name): bool
	{
		return true;
	}

	/**
	 * Closes the session.
	 *
	 * @interface SessionHandlerInterface
	 * @return bool Always returns true.
	 */
	public function close(): bool
	{
		return true;
	}

	/**
	 * Read session data.
	 *
	 * Note: The PHP manual says to return false if no record was found, but
	 * doing so causes errors on some versions of PHP when the user logs out.
	 * Returning an empty string works for all versions.
	 *
	 * @interface SessionHandlerInterface
	 * @param string $id The session ID.
	 * @return string The session data.
	 */
	public function read(string $id): string
	{
		if (!$this->isValidSessionID($id)) {
			return '';
		}

		if ($this->data === null) {
			// Look for it in the database.
			$result = Db::$db->query(
				'SELECT data
				FROM {db_prefix}sessions
				WHERE session_id = {string:session_id}
				LIMIT 1',
				[
					'session_id' => $id,
				],
			);

			// Make sure we actually have something first...
			if (Db::$db->num_rows($result) != 0) {
				list($sess_data) = Db::$db->fetch_row($result);
				Db::$db->free_result($result);

				$this->data = $sess_data;
			}
		}

		return $this->data != null ? $this->data : '';
	}

	/**
	 * Writes session data.
	 *
	 * @interface SessionHandlerInterface
	 * @param string $id The session ID.
	 * @param string $data The data to write to the session.
	 * @return bool Whether the info was successfully written.
	 */
	public function write(string $id, string $data): bool
	{
		// Don't bother writing the session if cookies are disabled
		if (empty($_COOKIE)) {
			return true;
		}

		// Don't bother writing the session for users just browsing
		// If verification is required, always write the session
		if ((empty($_REQUEST['action']) || \in_array($_REQUEST['action'], static::$no_writes, true)) && !empty(Config::$scripturl) && empty(Utils::$context['require_verification']) && !empty(Config::$modSettings['allow_guest_access'])) {
			return true;
		}

		if (!$this->isValidSessionID($id)) {
			return false;
		}

		if (empty(Db::$db_connection)) {
			Db::load();
		}

		// If an insert fails due to a duplicate, replace the existing session...
		Db::$db->insert(
			InsertType::Replace,
			'{db_prefix}sessions',
			[
				'session_id' => 'string',
				'data' => 'string',
				'last_update' => 'int',
			],
			[
				[
					$id,
					$data,
					time(),
				],
			],
			['session_id'],
		);

		$this->data = $data;

		return (Db::$db->affected_rows() == 0 ? false : true);
	}

	/**
	 * Destroys a session.
	 *
	 * @interface SessionHandlerInterface
	 * @param string $id The session ID.
	 * @return bool Whether the session was successfully destroyed.
	 */
	public function destroy(string $id): bool
	{
		if (!$this->isValidSessionID($id)) {
			return false;
		}

		// Just delete the row...
		Db::$db->query(
			'DELETE FROM {db_prefix}sessions
			WHERE session_id = {string:session_id}',
			[
				'session_id' => $id,
			],
		);

		return true;
	}

	/**
	 * Cleans up old sessions.
	 *
	 * @interface SessionHandlerInterface
	 * @param int $max_lifetime Sessions that have not updated for the last
	 *    $max_lifetime seconds will be removed.
	 * @return int|false The number of deleted sessions, or false on failure.
	 */
	public function gc(int $max_lifetime): int|false
	{
		// Just set to the default or lower?  Ignore it for a higher value. (hopefully)
		if (!empty(Config::$modSettings['databaseSession_lifetime']) && ($max_lifetime <= 1440 || Config::$modSettings['databaseSession_lifetime'] > $max_lifetime)) {
			$max_lifetime = max(Config::$modSettings['databaseSession_lifetime'], 60);
		}

		// Clean up after yerself ;).
		Db::$db->query(
			'DELETE FROM {db_prefix}sessions
			WHERE last_update < {int:last_update}',
			[
				'last_update' => time() - $max_lifetime,
			],
		);

		$num_deleted = Db::$db->affected_rows();

		return $num_deleted == 0 ? false : $num_deleted;
	}

	/**
	 *  Creates a session ID. This simply wraps up to PHP's session_create_id.
	 *
	 * @interface SessionIdInterface
	 * @return string The session ID.
	 */
	public function create_sid(): string
	{
		$id = session_create_id();

		if ($id === false) {
			throw new \RuntimeException('Unable to create a session ID.');
		}

		return $id;
	}

	/**
	 *  Validates a given session ID. A session ID is valid, if a session with that ID already exists.
	 *  This function is automatically executed when a session is to be started, a session ID is supplied
	 *  and session.use_strict_mode is enabled.
	 *
	 * @interface SessionUpdateTimestampHandlerInterface
	 * @param string $id The session ID
	 * @return bool Whether session actually exists or not.
	 */
	public function validateId(string $id): bool
	{
		if (!$this->isValidSessionID($id)) {
			return false;
		}

		if ($this->data === null) {
			$this->read($id);
		}

		return $this->data !== '';
	}

	 /**
	  *  Updates the last modification timestamp of the session.
	  *  This function is automatically executed when a session is updated.
	  *
	  * @interface SessionUpdateTimestampHandlerInterface
	  * @param string $id The session ID
	  * @param string $data The data to write to the session
	  * @return bool Whether we updated the timestamp or not.
	  */
	 public function updateTimestamp(string $id, string $data): bool
	 {
		if (!$this->isValidSessionID($id)) {
			return false;
		}

		// Unless data has changed, lets not force this.
		if (strcmp($this->data, $data) === 0) {
			return true;
		}

		// Just call the write.
		return $this->write($id, $data);
	 }

	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Attempt to start the session, unless it already has been.
	 */
	public static function load(): void
	{
		// Attempt to change a few PHP settings.
		@ini_set('session.use_cookies', '1');
		@ini_set('url_rewriter.tags', '');
		@ini_set('arg_separator.output', '&amp;');
		@ini_set('session.lazy_write', '1');
		@ini_set('session.cookie_secure', !empty(Config::$modSettings['secureCookies']));

		// Allows mods to change/add PHP settings
		IntegrationHook::call('integrate_load_session');

		if (!empty(Config::$modSettings['globalCookies'])) {
			$url = new Url(Config::$boardurl);

			if (preg_match('~^\d{1,3}(\.\d{1,3}){3}$~', $url->host) == 0 && preg_match('~(?:[^.]+\.)?([^.]{2,}\..+)\z~i', $url->host, $parts) == 1) {
				@ini_set('session.cookie_domain', '.' . $parts[1]);
			}
		}
		// @todo Set the session cookie path?

		// If it's already been started... probably best to skip this.
		if ((\ini_get('session.auto_start') == 1 && !empty(Config::$modSettings['databaseSession_enable'])) || session_id() == '') {
			// Attempt to end the already-started session.
			if (\ini_get('session.auto_start') == 1) {
				session_write_close();
			}

			// This is here to stop people from using bad junky PHPSESSIDs.
			if (isset($_REQUEST[session_name()]) && preg_match('~^[A-Za-z0-9,-]{16,64}$~', $_REQUEST[session_name()]) == 0 && !isset($_COOKIE[session_name()])) {
				$session_id = bin2hex(random_bytes(16));
				$_REQUEST[session_name()] = $session_id;
				$_GET[session_name()] = $session_id;
				$_POST[session_name()] = $session_id;
			}

			// Use database sessions? (they don't work in 4.1.x!)
			if (!empty(Config::$modSettings['databaseSession_enable'])) {
				@ini_set('session.serialize_handler', 'php_serialize');

				if (\ini_get('session.serialize_handler') != 'php_serialize') {
					@ini_set('session.serialize_handler', 'php');
				}

				session_set_save_handler(new self(), true);

				@ini_set('session.gc_probability', '1');
			} elseif (\ini_get('session.gc_maxlifetime') <= 1440 && !empty(Config::$modSettings['databaseSession_lifetime'])) {
				@ini_set('session.gc_maxlifetime', max(Config::$modSettings['databaseSession_lifetime'], 60));
			}

			// Use cache setting sessions?
			if (empty(Config::$modSettings['databaseSession_enable']) && !empty(CacheApi::$enable) && php_sapi_name() != 'cli') {
				IntegrationHook::call('integrate_session_handlers');
			}

			session_start();

			// Change it so the cache settings are a little looser than default.
			if (!empty(Config::$modSettings['databaseSession_loose'])) {
				header('cache-control: private');
			}
		}

		// Set the randomly generated code.
		if (!isset($_SESSION['session_var'])) {
			// Ensure session_var always starts with a letter.
			$_SESSION['session_var'] = dechex(random_int(0xA000000000, 0xFFFFFFFFFF));
			$_SESSION['session_value'] = bin2hex(random_bytes(16));
		}

		User::$sc = $_SESSION['session_value'];
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Validates a given string conforms to our testing for a valid session id.
	 *
	 * @internal
	 * @param string $id The session ID
	 * @return bool Whether the string is valid format or not
	 */
	private function isValidSessionID(string $id): bool
	{
		return preg_match('~^[A-Za-z0-9,-]{16,64}$~', $id) === 1;
	}
}
