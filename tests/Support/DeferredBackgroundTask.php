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

namespace SMF\Tests\Support;

use SMF\Tasks\BackgroundTask;

/**
 * A background task that records each execution in a temporary file.
 */
final class DeferredBackgroundTask extends BackgroundTask
{
	/*********************
	 * Internal properties
	 *********************/

	/**
	 * @var bool Disallow concurrent instances of this task.
	 */
	protected bool $allow_concurrent = false;

	/****************
	 * Public methods
	 ****************/

	/**
	 * Creates a task using a lock file dedicated to the test.
	 *
	 * @param array $details The lock file, marker file, and execution result.
	 */
	public function __construct(array $details)
	{
		$this->_details = $details;
		$this->lockfile = $details['lockfile'];
	}

	/**
	 * Records execution and returns the result requested by the test.
	 *
	 * @return bool Whether execution succeeded.
	 */
	public function execute(): bool
	{
		file_put_contents($this->_details['marker'], 'run', FILE_APPEND);

		return $this->_details['success'];
	}
}
