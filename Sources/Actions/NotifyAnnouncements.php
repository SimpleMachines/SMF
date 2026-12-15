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

namespace SMF\Actions;

use SMF\Lang;
use SMF\Utils;

/**
 * Toggles email notification preferences for announcements.
 */
class NotifyAnnouncements extends Notify
{
	/*******************
	 * Public properties
	 *******************/

	/**
	 * @var string
	 *
	 * The notification type that this action handles.
	 */
	public string $type = 'announcements';

	/******************
	 * Internal methods
	 ******************/

	/**
	 * This does nothing for announcements.
	 */
	protected function setId(): void {}

	/**
	 * Converts $_GET['sa'] to $_GET['mode'].
	 *
	 * sa=on/off is used for email subscribe/unsubscribe links.
	 */
	protected function saToMode(): void
	{
		if (!isset($_GET['mode']) && isset($_GET['sa'])) {
			$_GET['mode'] = $_GET['sa'] == 'on' ? 3 : 0;
			unset($_GET['sa']);
		}
	}

	/**
	 * Sets $this->mode.
	 */
	protected function setMode(): void
	{
		$this->saToMode();

		// What do we do?  Better ask if they didn't say..
		if (!isset($_GET['mode'])) {
			$this->ask();
			return;
		}

		// Query parameters are strings, while saToMode() supplies integers.
		// Reject malformed modes rather than coercing them into a preference.
		$mode = $_GET['mode'];

		if (!\is_int($mode) && (!\is_string($mode) || !preg_match('~^-?[0-3]$~D', $mode))) {
			Utils::sendHttpStatus(400);

			exit;
		}

		$mode = (int) $mode;

		if ($mode < self::MODE_NO_EMAIL || $mode > self::MODE_BOTH) {
			Utils::sendHttpStatus(400);

			exit;
		}

		$this->mode = $mode;
	}

	/**
	 * Sets any additional data needed for the ask template.
	 */
	protected function askTemplateData(): void
	{
		Utils::$context['sub_template'] = 'notify_announcements';
	}

	/**
	 * Updates the notification preference in the database.
	 */
	protected function changePref(): void
	{
		// Get the preference like normal, but then drop the alert bit.
		$this->setAlertPref();
		$this->alert_pref = $this->alert_pref & parent::PREF_EMAIL;

		// Update their announcement notification preference.
		parent::setNotifyPrefs((int) self::$member_info['id'], ['announcements' => $this->alert_pref]);

		// Show a confirmation message.
		Utils::$context['sub_template'] = 'notify_pref_changed';
		Utils::$context['notify_success_msg'] = Lang::getTxt('notify_announcements' . (!empty($this->alert_pref) ? '_subscribed' : '_unsubscribed'), self::$member_info, file: 'General');
	}

	/**
	 * Announcements have a single preference, not a board or topic ID.
	 */
	protected function getCurrentPref(): int
	{
		$member = (int) self::$member_info['id'];
		$prefs = self::getNotifyPrefs($member, 'announcements', true);

		return (int) ($prefs[$member]['announcements'] ?? self::PREF_NONE);
	}

	/**
	 * Gets the success message to display.
	 */
	protected function getSuccessMsg(): string
	{
		return Lang::getTxt('notify_announcements' . (!empty($this->alert_pref) ? '_subscribed' : '_unsubscribed'), self::$member_info, file: 'General');
	}
}
