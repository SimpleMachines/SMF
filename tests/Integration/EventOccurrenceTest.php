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
use SMF\Calendar\Event;
use SMF\Calendar\EventOccurrence;

/**
 * Covers changing a single occurrence of a recurring event.
 */
#[CoversMethod(EventOccurrence::class, 'modify')]
#[CoversMethod(EventOccurrence::class, 'save')]
class EventOccurrenceTest extends IntegrationTestCase
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * An occurrence moved to an earlier date is shown on that date.
	 *
	 * Expected: the second occurrence of a weekly event, moved one day earlier
	 *           with EventOccurrence::modify(), starts one day earlier when the
	 *           event is loaded again.
	 * Guards:   the offset from the original date lost its direction, so the
	 *           occurrence moved one day later instead.
	 *
	 * @link https://github.com/SimpleMachines/SMF/commit/7b31585f8 Introduced by "Improves SMF\TimeInterval thanks to property hooks"
	 * @link https://github.com/SimpleMachines/SMF/issues/9982
	 */
	public function testAnOccurrenceCanBeMovedEarlier(): void
	{
		$this->actingAs($this->adminId());

		$second = new \DateTimeImmutable('today +14 days');
		$event_id = $this->createWeeklyEvent($second->modify('-7 days'));

		$this->moveOccurrence($event_id, $second, $second->modify('-1 day'));

		$this->assertSame(
			$second->modify('-1 day')->format('Y-m-d'),
			$this->startDate($event_id, $second),
		);
	}

	/**
	 * An occurrence can be moved the same distance the other way.
	 *
	 * Expected: the second occurrence of a weekly event, moved one day later and
	 *           then to one day before its original date, starts on the earlier
	 *           date when the event is loaded again.
	 * Guards:   EventOccurrence::save() compares durations, which say nothing
	 *           about direction, so it took the second move for no change.
	 *
	 * @link https://github.com/SimpleMachines/SMF/commit/c5d55cf86 Introduced by "Adds support for altering event occurrences"
	 * @link https://github.com/SimpleMachines/SMF/issues/9982
	 */
	public function testAnOccurrenceCanBeMovedTheSameDistanceTheOtherWay(): void
	{
		$this->actingAs($this->adminId());

		$second = new \DateTimeImmutable('today +14 days');
		$event_id = $this->createWeeklyEvent($second->modify('-7 days'));

		$this->moveOccurrence($event_id, $second, $second->modify('+1 day'));
		$this->moveOccurrence($event_id, $second, $second->modify('-1 day'));

		$this->assertSame(
			$second->modify('-1 day')->format('Y-m-d'),
			$this->startDate($event_id, $second),
		);
	}

	/******************
	 * Internal methods
	 ******************/

	/**
	 * Saves an all-day event that repeats every week.
	 *
	 * @param \DateTimeImmutable $start The date of the first occurrence.
	 * @return int The ID of the event.
	 */
	private function createWeeklyEvent(\DateTimeImmutable $start): int
	{
		$event = new Event(0, [
			'start' => $start,
			'duration' => new \DateInterval('P1D'),
			'allday' => true,
			'title' => 'Weekly',
			'rrule' => 'FREQ=WEEKLY;COUNT=4',
		]);

		$event->save();

		return $event->id;
	}

	/**
	 * Moves one occurrence and forgets the loaded copy of the event.
	 *
	 * @param int $event_id The ID of the event.
	 * @param \DateTimeImmutable $original The original date of the occurrence.
	 * @param \DateTimeImmutable $new The date to move it to.
	 */
	private function moveOccurrence(int $event_id, \DateTimeImmutable $original, \DateTimeImmutable $new): void
	{
		$options = [
			'allday' => true,
			'start_date' => $new->format('Y-m-d'),
			'end_date' => $new->format('Y-m-d'),
		];

		EventOccurrence::modify($event_id, $original->format('Ymd'), $options);

		unset(Event::$loaded[$event_id]);
	}

	/**
	 * Loads the event again and finds out when an occurrence starts.
	 *
	 * @param int $event_id The ID of the event.
	 * @param \DateTimeImmutable $original The original date of the occurrence.
	 * @return string The start date, as Y-m-d.
	 */
	private function startDate(int $event_id, \DateTimeImmutable $original): string
	{
		unset(Event::$loaded[$event_id]);

		[$event] = Event::load($event_id);

		return $event->getOccurrence($original->format('Ymd'))->start->format('Y-m-d');
	}
}
