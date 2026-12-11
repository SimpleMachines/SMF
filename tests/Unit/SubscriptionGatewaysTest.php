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
use SMF\Actions\Admin\Subscriptions;
use SMF\Config;
use SMF\Subscriptions\DisplayInterface;
use SMF\Subscriptions\PaymentInterface;
use SMF\Subscriptions\PayPal\Display;
use SMF\Subscriptions\PayPal\Payment;

#[CoversClass(Subscriptions::class)]
#[CoversClass(Display::class)]
#[CoversClass(Payment::class)]
final class SubscriptionGatewaysTest extends TestCase
{
	/**
	 * The bundled gateway implements both contracts.
	 */
	public function testPayPalImplementsGatewayContracts(): void
	{
		$display = new Display();
		$payment = new Payment();

		$this->assertInstanceOf(DisplayInterface::class, $display);
		$this->assertInstanceOf(PaymentInterface::class, $payment);
		$this->assertSame('PayPal', $display->getTitle());
		$this->assertSame('array', (string) (new \ReflectionMethod($payment, 'precheck'))->getReturnType());

		// The callback passes integer IDs under strict_types.
		$payment->performCancel(1, 2, []);
	}

	/**
	 * New interface files and incomplete gateway directories are not gateways.
	 * Legacy comment-based gateways remain discoverable.
	 */
	public function testGatewayDiscovery(): void
	{
		$original = Config::$sourcedir;
		$directory = sys_get_temp_dir() . '/smf_gateway_test_' . bin2hex(random_bytes(8));

		mkdir($directory . '/Subscriptions/PayPal', 0777, true);
		mkdir($directory . '/Subscriptions/IncompleteGateway');
		touch($directory . '/Subscriptions/DisplayInterface.php');
		touch($directory . '/Subscriptions/PaymentInterface.php');
		touch($directory . '/Subscriptions/index.php');

		$legacy = $directory . '/Subscriptions-InterfaceTest.php';

		file_put_contents($legacy, <<<'PHP'
<?php
// SMF Payment Gateway: interfacetest
class interfacetest_payment {}
class interfacetest_display {}
PHP);

		try {
			// Ensure the actual bundled classes are loaded before changing the directory.
			$this->assertTrue(class_exists(Display::class));
			$this->assertTrue(class_exists(Payment::class));

			Config::$sourcedir = $directory;
			$gateways = array_column(Subscriptions::loadPaymentGateways(), null, 'code');

			$this->assertCount(2, $gateways);
			$this->assertSame(Payment::class, $gateways['paypal']['payment_class']);
			$this->assertSame(Display::class, $gateways['paypal']['display_class']);
			$this->assertTrue($gateways['paypal']['valid_version']);
			$this->assertSame('interfacetest_payment', $gateways['interfacetest']['payment_class']);
			$this->assertSame('interfacetest_display', $gateways['interfacetest']['display_class']);
			$this->assertTrue($gateways['interfacetest']['valid_version']);
		} finally {
			Config::$sourcedir = $original;
			unlink($legacy);
			unlink($directory . '/Subscriptions/DisplayInterface.php');
			unlink($directory . '/Subscriptions/PaymentInterface.php');
			unlink($directory . '/Subscriptions/index.php');
			rmdir($directory . '/Subscriptions/PayPal');
			rmdir($directory . '/Subscriptions/IncompleteGateway');
			rmdir($directory . '/Subscriptions');
			rmdir($directory);
		}
	}
}
