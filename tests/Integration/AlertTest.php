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
use SMF\Alert;
use SMF\Config;
use SMF\Db\DatabaseApi as Db;

/**
 * Alert::createBatch(), which every notification task saves its alerts with.
 */
#[CoversMethod(Alert::class, 'createBatch')]
#[CoversMethod(Alert::class, 'count')]
#[CoversMethod(Alert::class, 'mark')]
#[CoversMethod(Alert::class, 'markAll')]
#[CoversMethod(Alert::class, 'delete')]
class AlertTest extends IntegrationTestCase
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * Every alert in a batch is saved, each as itself.
	 *
	 * Expected: Alert::createBatch() with one alert for each of three members
	 *           saves exactly that alert for each of them and logs nothing.
	 * Guards:   the visibility checks walked the batch by reference and never
	 *           let go of the reference, so the loop that built the rows wrote
	 *           every alert into the last one. In a batch of three, the third
	 *           was lost and the second was saved twice.
	 *
	 * @link https://github.com/SimpleMachines/SMF/commit/7e805d241 Introduced by "Implements SMF\Alert"
	 * @link https://github.com/SimpleMachines/SMF/pull/9738
	 */
	public function testEveryAlertInABatchIsSavedAsItself(): void
	{
		$members = [$this->makeMember(), $this->makeMember(), $this->makeMember()];

		Alert::createBatch(array_map(fn(int $member) => $this->memberAlert($member), $members));

		foreach ($members as $member) {
			$this->assertSame(
				[$member],
				$this->alertedAbout($member),
				'member ' . $member . ' did not get exactly the alert made for them',
			);
		}

		$this->assertNoErrorsLogged();
	}

	/**
	 * Alerts about messages are checked for visibility without complaint.
	 *
	 * Expected: Alert::createBatch() with alerts about a message the members can
	 *           see saves an alert about that message for each of them and logs
	 *           nothing.
	 * Guards:   the check looked them up by id_alert, which an alert does not
	 *           have until it is saved, so every batch logged an undefined array
	 *           key three times, and every alert in it was checked under the same
	 *           empty key.
	 *
	 * @link https://github.com/SimpleMachines/SMF/commit/7e805d241 Introduced by "Implements SMF\Alert"
	 * @link https://github.com/SimpleMachines/SMF/pull/9738
	 */
	public function testAlertsAboutAMessageAreSavedWithoutErrors(): void
	{
		$msg = (int) $this->queryRow(
			'SELECT m.id_msg
			FROM {db_prefix}messages AS m
				INNER JOIN {db_prefix}boards AS b ON (b.id_board = m.id_board)
			WHERE FIND_IN_SET({string:regular}, b.member_groups) != 0
				AND m.approved = {int:approved}
			ORDER BY m.id_msg
			LIMIT 1',
			['regular' => '0', 'approved' => 1],
		)['id_msg'];

		$members = [$this->makeMember(), $this->makeMember()];

		Alert::createBatch(array_map(fn(int $member) => [
			'alert_time' => time(),
			'id_member' => $member,
			'id_member_started' => 0,
			'member_name' => '',
			'content_type' => 'msg',
			'content_id' => $msg,
			'content_action' => 'quote',
			'is_read' => 0,
			'extra' => '',
		], $members));

		foreach ($members as $member) {
			$this->assertSame([$msg], $this->alertedAbout($member, 'msg'), 'member ' . $member . ' got no alert about a message they can see');
		}

		$this->assertNoErrorsLogged();
	}

	/**
	 * The count must not depend on the configured page size or cache contents.
	 */
	public function testCountsAreIndependentOfPageSizeAndCache(): void
	{
		$member = $this->makeMember();
		$other = $this->makeMember();
		Config::$modSettings['alerts_per_page'] = 2;
		$this->insertAlertsForCount($member, 5, 3);
		$this->insertAlertsForCount($other, 2, 1);

		$cache = Alert::$loaded;

		try {
			$this->assertSame(8, Alert::count($member));
			$this->assertSame(5, Alert::count($member, true));
			$this->assertSame(3, Alert::count($other));
			$this->assertSame(2, Alert::count($other, true));
			$this->assertSame($cache, Alert::$loaded);

			Alert::loadForMember($member, true, 2);
			$cache = Alert::$loaded;
			$this->assertSame(8, Alert::count($member));
			$this->assertSame(5, Alert::count($member, true));
			$this->assertSame($cache, Alert::$loaded);
			$this->assertNoErrorsLogged();
		} finally {
			Alert::$loaded = array_filter(Alert::$loaded, static fn(Alert $alert): bool => !\in_array($alert->member, [$member, $other], true));
		}
	}

	/**
	 * More alerts than the old hard limit must still be counted.
	 */
	public function testCountsBeyondOneThousandAlerts(): void
	{
		$member = $this->makeMember();
		Config::$modSettings['alerts_per_page'] = 25;
		$this->insertAlertsForCount($member, 1001, 4);

		$this->assertSame(1005, Alert::count($member));
		$this->assertSame(1001, Alert::count($member, true));
		$this->assertNoErrorsLogged();
	}

	/**
	 * An alert about a deleted message must not contribute to either count.
	 */
	public function testInvisibleAlertsAreNotCounted(): void
	{
		$member = $this->makeMember();
		Config::$modSettings['alerts_per_page'] = 1;
		$this->insertAlertsForCount($member, 3, 1);

		$missing = (int) $this->queryRow('SELECT MAX(id_msg) AS max_id FROM {db_prefix}messages')['max_id'] + 1;

		Db::$db->insert(
			'insert',
			'{db_prefix}user_alerts',
			['alert_time' => 'int', 'id_member' => 'int', 'content_type' => 'string', 'content_id' => 'int', 'content_action' => 'string', 'is_read' => 'int', 'extra' => 'string'],
			[[time(), $member, 'msg', $missing, 'quote', 0, '{}']],
			['id_alert'],
		);

		$this->assertSame(4, Alert::count($member));
		$this->assertSame(3, Alert::count($member, true));
		$this->assertNoErrorsLogged();
	}

	/**
	 * Marking an alert read or unread changes the badge, not the history.
	 */
	public function testMemberCounterTracksUnreadAlerts(): void
	{
		$member = $this->makeMember();
		$this->insertAlertsForCount($member, 3, 2);
		$ids = array_keys(Alert::loadForMember($member, false, 3));

		try {
			$this->assertCount(3, $ids);
			Alert::mark($member, $ids[0], true);
			$this->assertSame(2, $this->storedUnreadCount($member));
			$this->assertSame(5, Alert::count($member));

			Alert::mark($member, $ids[0], false);
			$this->assertSame(3, $this->storedUnreadCount($member));

			Alert::markAll($member, true);
			$this->assertSame(0, $this->storedUnreadCount($member));
			$this->assertSame(5, Alert::count($member));

			Alert::markAll($member, false);
			$this->assertSame(5, $this->storedUnreadCount($member));
			$this->assertNoErrorsLogged();
		} finally {
			Alert::$loaded = array_filter(Alert::$loaded, static fn(Alert $alert): bool => $alert->member !== $member);
		}
	}

	/**
	 * Creating a new alert must not include older read alerts in the badge.
	 */
	public function testNewAlertDoesNotCountReadHistory(): void
	{
		$member = $this->makeMember();
		$this->insertAlertsForCount($member, 2, 4);

		try {
			Alert::createBatch([$this->memberAlert($member)]);
			$this->assertSame(3, $this->storedUnreadCount($member));
			$this->assertSame(7, Alert::count($member));
			$this->assertNoErrorsLogged();
		} finally {
			Alert::$loaded = array_filter(Alert::$loaded, static fn(Alert $alert): bool => $alert->member !== $member);
		}
	}

	/**
	 * Deleting a read alert leaves the unread count unchanged.
	 */
	public function testDeletingReadAndUnreadAlertsUpdatesCounter(): void
	{
		$member = $this->makeMember();
		$this->insertAlertsForCount($member, 2, 1);
		$alerts = Alert::loadForMember($member, true, 3);

		try {
			$this->assertCount(3, $alerts);
			foreach ($alerts as $alert) {
				if ($alert->is_read > 0) {
					Alert::delete($alert->id, $member);
					break;
				}
			}
			$this->assertSame(2, $this->storedUnreadCount($member));
			$this->assertSame(2, Alert::count($member));

			$unread = Alert::loadForMember($member, false, 2);
			$this->assertCount(2, $unread);
			Alert::delete((int) array_key_first($unread), $member);
			$this->assertSame(1, $this->storedUnreadCount($member));
			$this->assertSame(1, Alert::count($member));
			$this->assertNoErrorsLogged();
		} finally {
			Alert::$loaded = array_filter(Alert::$loaded, static fn(Alert $alert): bool => $alert->member !== $member);
		}
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Read the persisted badge value, not the alert count method under test.
	 */
	private function storedUnreadCount(int $member): int
	{
		return (int) $this->queryRow(
			'SELECT alerts FROM {db_prefix}members WHERE id_member = {int:member}',
			['member' => $member],
		)['alerts'];
	}


	/**
	 * Seed the database without calling createBatch(), which itself counts
	 * alerts and would prime the cache before testing the count.
	 */
	private function insertAlertsForCount(int $member, int $unread, int $read): void
	{
		$rows = [];

		for ($i = 0; $i < $unread + $read; $i++) {
			$rows[] = [time(), $member, $member, '', 'member', $member, 'register_standard', $i < $unread ? 0 : time(), '{}'];
		}

		foreach (array_chunk($rows, 100) as $batch) {
			Db::$db->insert(
				'insert',
				'{db_prefix}user_alerts',
				['alert_time' => 'int', 'id_member' => 'int', 'id_member_started' => 'int', 'member_name' => 'string', 'content_type' => 'string', 'content_id' => 'int', 'content_action' => 'string', 'is_read' => 'int', 'extra' => 'string'],
				$batch,
				['id_alert'],
			);
		}
	}


	/**
	 * An alert about the member themselves, which needs no visibility check.
	 *
	 * @param int $member The member.
	 * @return array The alert's properties.
	 */
	private function memberAlert(int $member): array
	{
		return [
			'alert_time' => time(),
			'id_member' => $member,
			'id_member_started' => $member,
			'member_name' => '',
			'content_type' => 'member',
			'content_id' => $member,
			'content_action' => 'register_standard',
			'is_read' => 0,
			'extra' => '',
		];
	}

	/**
	 * @param int $member The member.
	 * @param string $type The content type of the alerts to look at.
	 * @return array The content IDs of their alerts of that type.
	 */
	private function alertedAbout(int $member, string $type = 'member'): array
	{
		$request = Db::$db->query(
			'SELECT content_id
			FROM {db_prefix}user_alerts
			WHERE id_member = {int:member}
				AND content_type = {string:type}
			ORDER BY id_alert',
			['member' => $member, 'type' => $type],
		);

		$ids = [];

		while ($row = Db::$db->fetch_assoc($request)) {
			$ids[] = (int) $row['content_id'];
		}

		Db::$db->free_result($request);

		return $ids;
	}

	/**
	 * Makes a regular member, inside this test's transaction.
	 *
	 * @return int The member's id.
	 */
	private function makeMember(): int
	{
		$name = 'alert_' . bin2hex(random_bytes(4));

		return (int) Db::$db->insert(
			'insert',
			'{db_prefix}members',
			[
				'member_name' => 'string',
				'real_name' => 'string',
				'email_address' => 'string',
				'passwd' => 'string',
				'date_registered' => 'int',
				'is_activated' => 'int',
				'buddy_list' => 'string',
				'signature' => 'string',
				'ignore_boards' => 'string',
			],
			[[$name, $name, $name . '@example.com', '', time(), 1, '', '', '']],
			['id_member'],
			1,
		);
	}
}
