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

namespace SMF\Subscriptions;

/**
 * Contract for the display and configuration side of a payment gateway.
 */
interface DisplayInterface
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * Returns the name of this payment gateway.
	 */
	public function getTitle(): string;

	/**
	 * Returns the admin settings for this gateway.
	 *
	 * @return array Settings data.
	 */
	public function getGatewaySettings(): array;

	/**
	 * Whether this gateway is enabled for new payments.
	 */
	public function gatewayEnabled(): bool;

	/**
	 * Returns the fields for the subscription payment form.
	 *
	 * @param string $unique_id The unique identifier for this payment.
	 * @param array $sub_data Subscription data.
	 * @param int|float $value The subscription amount.
	 * @param string $period The subscription period.
	 * @param string $return_url Where to return the user after payment.
	 * @return array Form data.
	 */
	public function fetchGatewayFields(string $unique_id, array $sub_data, int|float $value, string $period, string $return_url): array;
}
