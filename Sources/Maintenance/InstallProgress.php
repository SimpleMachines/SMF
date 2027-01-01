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

namespace SMF\Maintenance;

/**
 * Tracks the web installer's last reached step in the PHP session.
 */
final class InstallProgress
{
	/***********************
	 * Public static methods
	 ***********************/

	/**
	 * Gets the step last reached by this installation in the current session.
	 *
	 * @return ?int The step, or null if none has been reached.
	 */
	public static function getStep(): ?int
	{
		return $_SESSION['smf_install_step'][SMF_SETTINGS_FILE] ?? null;
	}

	/**
	 * Records or clears the step last reached by this installation.
	 *
	 * @param ?int $step The step to record, or null to clear the progress.
	 */
	public static function saveStep(?int $step): void
	{
		if ($step === null) {
			unset($_SESSION['smf_install_step'][SMF_SETTINGS_FILE]);
		} else {
			$_SESSION['smf_install_step'][SMF_SETTINGS_FILE] = $step;
		}
	}

	/**
	 * Checks whether a requested step is valid for this session.
	 *
	 * The welcome page can always be used to restart. Otherwise only the
	 * last reached step is valid, including when a stale form is submitted.
	 *
	 * @param mixed $requested_step The step supplied in the request.
	 * @return ?int The step to redirect to, or null if no redirect is needed.
	 */
	public static function getRedirectStep(mixed $requested_step): ?int
	{
		$allowed_step = self::getStep() ?? 0;
		$requested_step = filter_var($requested_step, FILTER_VALIDATE_INT);

		return $requested_step === 0 || $requested_step === $allowed_step ? null : $allowed_step;
	}
}
