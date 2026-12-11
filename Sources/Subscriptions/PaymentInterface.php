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
 * Contract for the payment processing side of a subscription gateway.
 *
 * Gateways may additionally implement performCancel() when they need to
 * perform gateway-specific work on cancellation.
 */
interface PaymentInterface
{
	/****************
	 * Public methods
	 ****************/

	/**
	 * Whether the incoming transaction is intended for this gateway.
	 */
	public function isValid(): bool;

	/**
	 * Validates the transaction before it is processed.
	 *
	 * Implementations must not return a successful result for an unverified
	 * transaction.
	 *
	 * @return array An array containing the subscription ID and member ID,
	 * in that order.
	 */
	public function precheck(): array;

	/**
	 * Whether the transaction is a refund.
	 */
	public function isRefund(): bool;

	/**
	 * Whether the transaction is a recurring subscription payment.
	 */
	public function isSubscription(): bool;

	/**
	 * Whether the transaction is a normal payment.
	 */
	public function isPayment(): bool;

	/**
	 * Whether the transaction is a cancellation.
	 */
	public function isCancellation(): bool;

	/**
	 * Returns the amount paid.
	 */
	public function getCost(): float;

	/**
	 * Performs any final processing for the transaction.
	 */
	public function close(): void;
}
