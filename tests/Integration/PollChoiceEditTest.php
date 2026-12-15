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
use SMF\Config;
use SMF\Db\DatabaseApi as Db;
use SMF\Db\ReturnMode;
use SMF\Poll;
use SMF\PollChoice;

/**
 * Editing an existing poll must preserve the relationship between choice IDs
 * and vote records, even when the submitted options are no longer contiguous.
 */
#[CoversMethod(Poll::class, 'applyChoiceEdits')]
#[CoversMethod(Poll::class, 'save')]
final class PollChoiceEditTest extends IntegrationTestCase
{
	public function testRemovingMiddleChoiceAndAddingAnotherPreservesVotes(): void
	{
		$poll = $this->makePoll([0 => ['A', 1], 1 => ['B', 1], 2 => ['C', 1]]);

		// The blank option 1 has been removed by sanitizeInput().
		$poll->applyChoiceEdits([0 => 'A', 2 => 'C', 3 => 'D']);
		$poll->save();

		$this->assertSame([0 => ['A', 1], 2 => ['C', 1], 3 => ['D', 0]], $this->choices($poll->id));
		$this->assertSame([0, 2], $this->votes($poll->id));
		$this->assertNoErrorsLogged();
	}

	public function testSparseChoiceIdsAndNewFieldsBeyondTinyintRange(): void
	{
		$poll = $this->makePoll([0 => ['A', 1], 255 => ['B', 1]]);

		// The editor increments its last field ID; 256 cannot be stored.
		$poll->applyChoiceEdits([0 => 'A', 255 => 'B renamed', 256 => 'C']);
		$poll->save();

		$this->assertSame([0 => ['A', 1], 1 => ['C', 0], 255 => ['B renamed', 1]], $this->choices($poll->id));
		$this->assertSame([0, 255], $this->votes($poll->id));
		$this->assertNoErrorsLogged();
	}

	public function testEditingWithoutRemovingChoicesPreservesTheirIds(): void
	{
		$poll = $this->makePoll([3 => ['A', 1], 9 => ['B', 1]]);
		$poll->applyChoiceEdits([3 => 'A renamed', 9 => 'B']);
		$poll->save();

		$this->assertSame([3 => ['A renamed', 1], 9 => ['B', 1]], $this->choices($poll->id));
		$this->assertSame([3, 9], $this->votes($poll->id));
		$this->assertNoErrorsLogged();
	}

	private function makePoll(array $choices): Poll
	{
		$member = $this->adminId();
		$this->actingAs($member);
		Config::$modSettings['pollMode'] = 1;

		$id = Db::$db->insert(
			'insert',
			'{db_prefix}polls',
			['question' => 'string', 'id_member' => 'int', 'poster_name' => 'string'],
			[['Test poll', $member, 'Test']],
			['id_poll'],
			ReturnMode::SingleRow,
		);
		$this->assertIsInt($id);

		// The fixture does not need a topic: the administrator may edit any poll.
		$poll = (new \ReflectionClass(Poll::class))->newInstanceWithoutConstructor();
		$poll->id = $id;
		$poll->question = 'Test poll';
		$poll->member = $member;

		foreach ($choices as $choice_id => [$label, $votes]) {
			Db::$db->insert(
				'insert',
				'{db_prefix}poll_choices',
				['id_poll' => 'int', 'id_choice' => 'int', 'label' => 'string', 'votes' => 'int'],
				[[$id, $choice_id, $label, $votes]],
				['id_poll', 'id_choice'],
			);

			Db::$db->insert(
				'insert',
				'{db_prefix}log_polls',
				['id_poll' => 'int', 'id_member' => 'int', 'id_choice' => 'int'],
				[[$id, $member, $choice_id]],
				[],
			);

			$poll->choices[$choice_id] = new PollChoice([
				'id' => $choice_id,
				'poll' => $id,
				'label' => $label,
				'votes' => $votes,
			]);
		}

		return $poll;
	}

	private function choices(int $id): array
	{
		$request = Db::$db->query(
			'SELECT id_choice, label, votes
			FROM {db_prefix}poll_choices
			WHERE id_poll = {int:id}
			ORDER BY id_choice',
			['id' => $id],
		);
		$this->assertNotFalse($request);
		$choices = [];

		while ($row = Db::$db->fetch_assoc($request)) {
			$choices[(int) $row['id_choice']] = [$row['label'], (int) $row['votes']];
		}

		Db::$db->free_result($request);

		return $choices;
	}

	private function votes(int $id): array
	{
		$request = Db::$db->query(
			'SELECT id_choice
			FROM {db_prefix}log_polls
			WHERE id_poll = {int:id}
			ORDER BY id_choice',
			['id' => $id],
		);
		$this->assertNotFalse($request);
		$votes = array_map('intval', array_column(Db::$db->fetch_all($request), 'id_choice'));
		Db::$db->free_result($request);

		return $votes;
	}
}
