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

namespace SMF\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use SMF\TaskRunner;
use SMF\Tasks\BackgroundTask;
use SMF\Tests\Support\DeferredBackgroundTask;

/**
 * Checks the queue disposition returned when a task cannot execute yet.
 */
#[CoversClass(TaskRunner::class)]
#[CoversClass(BackgroundTask::class)]
final class TaskRunnerTest extends TestCase
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * A task blocked by another instance remains queued and can be retried.
	 *
	 * Expected: performTask() returns false while another process owns the
	 *           lock, without running the task or removing that lock. After
	 *           release, the same task runs and returns true.
	 * Guards:   a failed canExecute() was treated as successful execution,
	 *           causing the caller to delete work that never ran.
	 */
	public function testLockedTasksRemainQueuedUntilTheyCanExecute(): void
	{
		$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'smf_task_retry_' . bin2hex(random_bytes(8));
		$this->assertTrue(mkdir($directory));

		$lock = $directory . DIRECTORY_SEPARATOR . 'task.lock';
		$marker = $directory . DIRECTORY_SEPARATOR . 'task.marker';
		$other_pid = (string) (getmypid() + 1);

		try {
			// Simulate a fresh lock file owned by a different process.
			$this->assertNotFalse(file_put_contents($lock, $other_pid));

			$details = [
				'lockfile' => $lock,
				'marker' => $marker,
				'success' => true,
			];
			$task = [
				'task_class' => DeferredBackgroundTask::class,
				'task_data' => json_encode($details, JSON_THROW_ON_ERROR),
			];

			$runner = new TaskRunner();
			$perform = new \ReflectionMethod(TaskRunner::class, 'performTask');

			$this->assertFalse($perform->invoke($runner, $task));
			$this->assertFileDoesNotExist($marker);
			$this->assertSame($other_pid, file_get_contents($lock));

			$this->assertTrue(unlink($lock));
			clearstatcache(true, $lock);

			$this->assertTrue($perform->invoke($runner, $task));
			$this->assertSame('run', file_get_contents($marker));
			$this->assertFileDoesNotExist($lock);

			// A task that actually ran but reported failure must still retry.
			$details['success'] = false;
			$task['task_data'] = json_encode($details, JSON_THROW_ON_ERROR);

			$this->assertFalse($perform->invoke($runner, $task));
			$this->assertSame('runrun', file_get_contents($marker));
			$this->assertFileDoesNotExist($lock);
		} finally {
			foreach ([$lock, $marker] as $file) {
				if (is_file($file)) {
					unlink($file);
				}
			}

			rmdir($directory);
		}
	}
}
