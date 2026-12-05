<?php
/**
 * Class ControllerCheckoutCheckoutConfirm
 *
 * Silent confirm controller for the One Page Checkout.
 * Called via AJAX after the checkout form validates.
 * Builds totals, calls addOrder(), then routes by gateway type.
 *
 * Three gateway types:
 *
 *   $interactive_gateways  — Payment confirmed browser-side BEFORE this runs.
 *                            (Stripe, Klarna, PayPal Express …)
 *                            → verify server-side → redirect to success
 *
 *   $redirect_gateways     — Order created first, then customer sent to
 *                            external payment page. IPN handles status async.
 *                            (PayPal Standard, SagePay…)
 *                            → redirect to payment/{code}
 *
 *   direct/silent          — All payment logic is server-side, no browser step.
 *                            (Free Checkout, COD, Invoice…)
 *                            → getChild confirm → redirect to success
 *
 * Adding a new gateway: add its code to the correct array. That's it.
 *
 * @package NivoCart
 */
class ControllerCheckoutCheckoutConfirm extends Controller {
	/** Error array Placeholder */

	private $interactive_gateways = [
		'stripe_payments',
		'pp_express',
		'klarna',
	];

	private $redirect_gateways = [
		'pp_standard',
		'sagepay',
	];

	public function index() {
		// Guard — must have session data from checkout
		if (empty($this->session->data['one_page_order']) || !isset($this->session->data['payment_method'])) {
			$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
		}

		// Guard — cart must still be valid
		if ((!$this->cart->hasProducts() && empty($this->session->data['vouchers'])) ||
			(!$this->cart->hasStock() && !$this->config->get('config_stock_checkout'))) {
			$this->redirect($this->url->link('checkout/cart', '', 'SSL'));
		}

		// Guard — every personalised product still has its saved design and photos
		if ($this->config->get('gelato_country')) {
			$this->load->model('modification/gelato');

			if ($this->model_modification_gelato->findCartProblem($this->cart->getProducts()) !== '') {
				$this->redirect($this->url->link('checkout/cart', '', 'SSL'));
			}
		}

		// Guard — shipping must be set if required
		if ($this->cart->hasShipping() && empty($this->session->data['shipping_method'])) {
			$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
		}

		$payment_code = $this->session->data['payment_method']['code'];

		// Guard — interactive gateway must have a verified intent in session
		if (in_array($payment_code, $this->interactive_gateways)) {
			if ($payment_code === 'stripe_payments' && empty($this->session->data['stripe_payment_intent_id'])) {
				$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
			}

			if ($payment_code === 'pp_express' && empty($this->session->data['pp_express_order_id'])) {
				$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
			}

			if ($payment_code === 'klarna' && empty($this->session->data['klarna_authorization_token'])) {
				$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
			}
		}

		$order_session = $this->session->data['one_page_order'];

		// ----------------------------------------------------------------
		// Totals
		// ----------------------------------------------------------------
		$total_data = [];
		$total = 0.0;
		$taxes = $this->cart->getTaxes();

		$this->load->model('setting/extension');

		$results = $this->model_setting_extension->getExtensions('total');

		usort($results, fn($a, $b) => $this->config->get($a['code'] . '_sort_order') <=> $this->config->get($b['code'] . '_sort_order'));

		foreach ($results as $result) {
			if ($this->config->get($result['code'] . '_status')) {
				$this->load->model('total/' . $result['code']);

				$model = $this->{'model_total_' . $result['code']};
				$contribution = $model->getTotal($taxes, $total);

				$total_data = array_merge($total_data, $contribution['total_data']);
				$total += $contribution['total'];
				$taxes = OrderTotalHelper::mergeTaxes($taxes, $contribution['taxes']);
			}
		}

		usort($total_data, fn($a, $b) => $a['sort_order'] <=> $b['sort_order']);

		// Guard — PayPal Express: the amount already paid must match the final total.
		// Checked BEFORE addOrder() so a changed cart never produces a part-paid order.
		if ($payment_code === 'pp_express') {
			$pp_capture = $this->session->data['pp_express_capture'] ?? [];

			if (empty($pp_capture)) {
				$this->session->data['error'] = 'Please complete your PayPal payment before confirming your order.';
				$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
			}

			$pp_expected = round((float)$this->currency->convert($total, $this->config->get('config_currency'), $pp_capture['currency_code']), 2);

			if (abs($pp_expected - (float)$pp_capture['amount']) > 0.01) {
				$this->load->model('payment/pp_express');
				$this->model_payment_pp_express->log(['pp_order_id' => $pp_capture['pp_order_id'], 'paid' => $pp_capture['amount'], 'expected' => $pp_expected], 'amount mismatch', true);

				$this->session->data['error'] = 'Your order total changed after payment. Please contact us quoting PayPal reference ' . $pp_capture['pp_order_id'] . '.';
				$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
			}
		}

		// Guard — Stripe: the payment must be complete AND match the final total.
		// Checked BEFORE addOrder() so a changed cart never produces a part-paid order.
		// If the amounts differ the payment is refunded straight away.
		if ($payment_code === 'stripe_payments') {
			require_once(DIR_SYSTEM . 'vendor/stripe/stripe.php');

			$stripe = new Stripe(
				$this->config->get('stripe_payments_secret_key'),
				$this->config->get('stripe_payments_publishable_key'),
				$this->config->get('stripe_payments_webhook_secret')
			);

			$stripe_intent_id = $this->session->data['stripe_payment_intent_id'] ?? '';

			try {
				$stripe_paid = $stripe->verifyPayment($stripe_intent_id);
			} catch (RuntimeException $e) {
				$this->log->write('Stripe checkout_confirm: payment not verified (' . $stripe_intent_id . '): ' . $e->getMessage());

				$this->session->data['error'] = 'Payment could not be verified. Please try again.';
				$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
			}

			$stripe_currency = strtolower($this->config->get('config_currency'));
			$stripe_expected = $stripe->toMinorUnits(round($total, 2), $stripe_currency);

			if ((int)$stripe_paid['amount'] !== $stripe_expected || strtolower($stripe_paid['currency']) !== $stripe_currency) {
				$this->log->write('Stripe checkout_confirm: amount mismatch for ' . $stripe_intent_id . ' (paid ' . $stripe_paid['amount'] . ' ' . $stripe_paid['currency'] . ', expected ' . $stripe_expected . ' ' . $stripe_currency . ')');

				unset($this->session->data['stripe_payment_intent_id']);

				try {
					$stripe->refund($stripe_intent_id);
					$this->session->data['error'] = 'Your order total changed after payment, so the payment has been refunded. Please check your order and try again.';
				} catch (RuntimeException $e) {
					$this->log->write('Stripe checkout_confirm: refund failed for ' . $stripe_intent_id . ': ' . $e->getMessage());
					$this->session->data['error'] = 'Your order total changed after payment. Please contact us quoting Stripe reference ' . $stripe_intent_id . '.';
				}

				$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
			}
		}

		// ----------------------------------------------------------------
		// Build order data
		// ----------------------------------------------------------------
		$data = [];

		$data['invoice_prefix'] = $this->config->get('config_invoice_prefix');
		$data['store_id'] = $this->config->get('config_store_id');
		$data['store_name'] = $this->config->get('config_name');
		$data['store_url'] = $data['store_id'] ? $this->config->get('config_url') : HTTP_SERVER;

		// Customer
		if ($this->customer->isLogged()) {
			$data['customer_id'] = $this->customer->getId();
			$data['customer_group_id'] = $this->customer->getCustomerGroupId();
			$data['firstname'] = $this->customer->getFirstName();
			$data['lastname'] = $this->customer->getLastName();
			$data['email'] = $this->customer->getEmail();
			$data['telephone'] = $this->customer->getTelephone();
			$data['gender'] = $this->customer->getGender();
			$data['date_of_birth'] = $this->customer->getDateOfBirth();
		} else {
			$data['customer_id'] = 0;
			$data['customer_group_id'] = $order_session['customer_group_id'] ?? $this->config->get('config_customer_group_id');
			$data['firstname'] = $order_session['firstname'] ?? '';
			$data['lastname'] = $order_session['lastname'] ?? '';
			$data['email'] = $order_session['email'] ?? '';
			$data['telephone'] = $order_session['telephone'] ?? '';
			$data['gender'] = $order_session['gender'] ?? 1;
			$data['date_of_birth'] = $order_session['date_of_birth'] ?? '1970-01-01';
		}

		// Payment address
		$data['payment_firstname'] = $order_session['payment_firstname'] ?? $data['firstname'];
		$data['payment_lastname'] = $order_session['payment_lastname'] ?? $data['lastname'];
		$data['payment_company'] = $order_session['payment_company'] ?? '';
		$data['payment_company_id'] = $order_session['payment_company_id'] ?? '';
		$data['payment_tax_id'] = $order_session['payment_tax_id'] ?? '';
		$data['payment_address_1'] = $order_session['payment_address_1'] ?? '';
		$data['payment_address_2'] = $order_session['payment_address_2'] ?? '';
		$data['payment_city'] = $order_session['payment_city'] ?? '';
		$data['payment_postcode'] = $order_session['payment_postcode'] ?? '';
		$data['payment_zone'] = $order_session['payment_zone'] ?? '';
		$data['payment_zone_id'] = $order_session['payment_zone_id'] ?? '';
		$data['payment_country'] = $order_session['payment_country'] ?? '';
		$data['payment_country_id'] = $order_session['payment_country_id'] ?? '';
		$data['payment_address_format'] = '';
		$data['payment_method'] = $order_session['payment_method'] ?? '';
		$data['payment_code'] = $order_session['payment_code'] ?? '';

		// Shipping address
		$data['shipping_firstname'] = $order_session['shipping_firstname'] ?? $data['firstname'];
		$data['shipping_lastname'] = $order_session['shipping_lastname'] ?? $data['lastname'];
		$data['shipping_company'] = $order_session['shipping_company'] ?? '';
		$data['shipping_address_1'] = $order_session['shipping_address_1'] ?? '';
		$data['shipping_address_2'] = $order_session['shipping_address_2'] ?? '';
		$data['shipping_city'] = $order_session['shipping_city'] ?? '';
		$data['shipping_postcode'] = $order_session['shipping_postcode'] ?? '';
		$data['shipping_zone'] = $order_session['shipping_zone'] ?? '';
		$data['shipping_zone_id'] = $order_session['shipping_zone_id'] ?? '';
		$data['shipping_country'] = $order_session['shipping_country'] ?? '';
		$data['shipping_country_id'] = $order_session['shipping_country_id'] ?? '';
		$data['shipping_address_format'] = '';
		$data['shipping_method'] = $order_session['shipping_method'] ?? '';
		$data['shipping_code'] = $order_session['shipping_code'] ?? '';

		// Products
		$product_data = [];

		foreach ($this->cart->getProducts() as $product) {
			$option_data = [];

			foreach ($product['option'] as $option) {
				$value = ($option['type'] !== 'file') ? $option['option_value'] : $this->encryption->decrypt($option['option_value']);

				$option_data[] = [
					'product_option_id'       => $option['product_option_id'],
					'product_option_value_id' => $option['product_option_value_id'],
					'option_id'               => $option['option_id'],
					'option_value_id'         => $option['option_value_id'],
					'name'                    => $option['name'],
					'value'                   => $value,
					'type'                    => $option['type'],
				];
			}

			$product_data[] = [
				'product_id' => $product['product_id'],
				'name'       => $product['name'],
				'model'      => $product['model'],
				'option'     => $option_data,
				'download'   => $product['download'],
				'quantity'   => $product['quantity'],
				'subtract'   => $product['subtract'],
				'price'      => $product['price'],
				'cost'       => $product['cost'],
				'total'      => $product['total'],
				'tax'        => $this->tax->getTax($product['price'], $product['tax_class_id']),
				'reward'     => $product['reward'],
			];
		}

		// Gift vouchers
		$voucher_data = [];

		$this->load->model('checkout/voucher');

		if (!empty($this->session->data['vouchers'])) {
			foreach ($this->session->data['vouchers'] as $voucher) {
				$voucher_data[] = [
					'description'      => $voucher['description'],
					'code'             => $this->model_checkout_voucher->generateCode(),
					'to_name'          => $voucher['to_name'],
					'to_email'         => $voucher['to_email'],
					'from_name'        => $voucher['from_name'],
					'from_email'       => $voucher['from_email'],
					'design'           => $voucher['design'] ?? 'general',
					'date_consent'     => !empty($voucher['consent']),
					'message'          => $voucher['message'],
					'amount'           => $voucher['amount'],
				];
			}
		}

		$data['products'] = $product_data;
		$data['vouchers'] = $voucher_data;
		$data['totals'] = $total_data;
		$data['comment'] = $order_session['comment'] ?? '';
		$data['total'] = $total;

		// Affiliate
		if (isset($this->request->cookie['tracking'])) {
			$this->load->model('affiliate/affiliate');

			$affiliate_info = $this->model_affiliate_affiliate->getAffiliateByCode($this->request->cookie['tracking']);

			$subtotal = $this->cart->getSubTotal();

			if ($affiliate_info) {
				$data['affiliate_id'] = $affiliate_info['affiliate_id'];
				$data['commission'] = ($subtotal / 100) * $affiliate_info['commission'];
			} else {
				$data['affiliate_id'] = 0;
				$data['commission'] = 0;
			}
		} else {
			$data['affiliate_id'] = 0;
			$data['commission'] = 0;
		}

		$data['language_id'] = $this->config->get('config_language_id');

		// Currency
		$this->load->model('localisation/currency');

		$currency_info = $this->model_localisation_currency->getCurrencyByCode($this->config->get('config_currency'));

		if ($currency_info) {
			$data['currency_id'] = $currency_info['currency_id'];
			$data['currency_code'] = $currency_info['code'];
			$data['currency_value'] = $currency_info['value'];
		} else {
			$data['currency_id'] = 0;
			$data['currency_code'] = $this->config->get('config_currency');
			$data['currency_value'] = 1.00000000;
		}

		// IP / user agent
		$data['ip'] = $this->request->server['REMOTE_ADDR'];
		$data['forwarded_ip'] = $this->request->server['HTTP_X_FORWARDED_FOR'] ?? ($this->request->server['HTTP_CLIENT_IP'] ?? '');
		$data['user_agent'] = $this->request->server['HTTP_USER_AGENT'] ?? '';
		$data['accept_language'] = $this->request->server['HTTP_ACCEPT_LANGUAGE'] ?? '';

		// Gateway-type-specific order status before addOrder()
		if ($payment_code === 'stripe_payments') {
			// Stripe sets its own confirmed status before addOrder()
			$data['order_status_id'] = (int)$this->config->get('stripe_payments_order_status_id');
		} elseif ($payment_code === 'klarna') {
			// Klarna: order starts at Pending — _confirmInteractivePayment()
			// upgrades to the region's accepted_status_id after createOrder() succeeds.
			// Using 1 (Pending) directly rather than a flat config key since
			// Klarna's accepted status is per-region, not a top-level setting.
			$data['order_status_id'] = 1; // Pending
		} elseif ($payment_code === 'pp_express') {
			// PP Express: order starts at Pending — _confirmInteractivePayment()
			// upgrades to completed_status_id or pending_status_id after capture succeeds.
			$data['order_status_id'] = 1; // Pending
		} elseif (in_array($payment_code, $this->redirect_gateways)) {
			// Redirect: order waits at Pending until IPN fires
			$data['order_status_id'] = 1; // Pending
		}
		// Direct/silent: addOrder() uses config_order_status_id by default

		// ----------------------------------------------------------------
		// Save the order — cart is cleared inside addOrder()
		// ----------------------------------------------------------------
		$this->load->model('checkout/order');

		$this->session->data['order_id'] = $this->model_checkout_order->addOrder($data);

		// Clean up checkout session data before any redirect
		unset($this->session->data['one_page_order']);

		// ----------------------------------------------------------------
		// Route by gateway type
		// ----------------------------------------------------------------
		if (in_array($payment_code, $this->interactive_gateways)) {
			$this->_confirmInteractivePayment($payment_code);
			$this->redirect($this->url->link('checkout/success', '', 'SSL'));

		} elseif (in_array($payment_code, $this->redirect_gateways)) {
			// Redirect to standalone payment page — order_id is now in session
			$this->redirect($this->url->link('payment/' . $payment_code, '', 'SSL'));

		} else {
			// Direct/silent gateway
			$this->getChild('payment/' . $payment_code . '/confirm');
			$this->redirect($this->url->link('checkout/success', '', 'SSL'));
		}
	}

	// -------------------------------------------------------------------------
	// Interactive gateway server-side verification
	// Add a case here for each new interactive gateway.
	// -------------------------------------------------------------------------
	private function _confirmInteractivePayment(string $payment_code): void {
		switch ($payment_code) {

			case 'stripe_payments':
				require_once(DIR_SYSTEM . 'vendor/stripe/stripe.php');

				$stripe = new Stripe(
					$this->config->get('stripe_payments_secret_key'),
					$this->config->get('stripe_payments_publishable_key'),
					$this->config->get('stripe_payments_webhook_secret')
				);

				$intent_id = $this->session->data['stripe_payment_intent_id'] ?? '';

				try {
					$stripe->verifyPayment($intent_id);
				} catch (RuntimeException $e) {
					$this->session->data['error'] = 'Payment could not be verified. Please try again.';
					$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
				}

				$this->model_checkout_order->confirm($this->session->data['order_id'], $this->config->get('stripe_payments_order_status_id'));

				unset($this->session->data['stripe_payment_intent_id']);
				break;

			case 'pp_express':
				$this->load->model('payment/pp_express');
				$this->load->model('checkout/order');

				$pp_order_id = $this->session->data['pp_express_order_id'] ?? '';
				$pp_capture = $this->session->data['pp_express_capture'] ?? [];

				// Verify the payment held in session belongs to this PayPal order
				if (!$pp_order_id || empty($pp_capture) || $pp_capture['pp_order_id'] !== $pp_order_id || !in_array($pp_capture['status'], ['COMPLETED', 'PENDING', 'APPROVED', 'CREATED'], true)) {
					$this->session->data['error'] = 'Payment could not be verified. Please try again.';
					$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
				}

				$order_id = (int)$this->session->data['order_id'];

				// The order now exists: save the PayPal records against it
				$paypal_order_id = $this->model_payment_pp_express->saveOrder([
					'order_id'      => $order_id,
					'pp_order_id'   => $pp_order_id,
					'intent'        => $pp_capture['intent'],
					'status'        => $pp_capture['status'],
					'capture_id'    => $pp_capture['capture_id'],
					'currency_code' => $pp_capture['currency_code'],
					'total'         => $pp_capture['amount'],
				]);

				$this->model_payment_pp_express->saveTransaction([
					'paypal_order_id'  => $paypal_order_id,
					'pp_order_id'      => $pp_order_id,
					'capture_id'       => $pp_capture['capture_id'],
					'transaction_type' => $pp_capture['intent'],
					'status'           => $pp_capture['status'],
					'amount'           => $pp_capture['amount'],
					'currency_code'    => $pp_capture['currency_code'],
					'note'             => 'Initial ' . strtolower($pp_capture['intent']),
					'raw_response'     => $pp_capture['raw_response'],
				]);

				// Completed capture → completed status; pending capture or authorization → pending status
				$status_config_key = ($pp_capture['status'] === 'COMPLETED') ? 'pp_express_completed_status_id' : 'pp_express_pending_status_id';
				$order_status_id = (int)$this->config->get($status_config_key);

				$this->model_checkout_order->confirm($order_id, $order_status_id);

				unset($this->session->data['pp_express_order_id'], $this->session->data['pp_express_capture']);
				break;

			case 'klarna':
				$this->load->model('payment/klarna');
				$this->load->model('checkout/order');

				$authorization_token = $this->session->data['klarna_authorization_token'] ?? '';
				$order_info = $this->model_checkout_order->getOrder($this->session->data['order_id']);

				if (!$order_info) {
					$this->session->data['error'] = 'Order could not be found. Please try again.';
					$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
				}

				$country_code = $order_info['payment_iso_code_2'];
				$currency_code = $order_info['currency_code'];

				$total = (float)$order_info['total'];

				$result = $this->model_payment_klarna->createOrder($authorization_token, $country_code, $currency_code, $total);

				if (isset($result['error'])) {
					$log = new Log('klarna.log');
					$log->write('createOrder failed for NivoCart order #' . $order_info['order_id'] . ': ' . $result['error']);

					$this->session->data['error'] = 'Payment could not be completed with Klarna. Please try again.';
					$this->redirect($this->url->link('checkout/checkout', '', 'SSL'));
				}

				$klarna_order_id = $result['klarna_order_id'];

				// Store Klarna's order ID against the NivoCart order for webhook
				// lookups, refunds, and Klarna dashboard cross-referencing.
				$this->model_checkout_order->updatePaymentReference($this->session->data['order_id'], $klarna_order_id);

				// Best-effort: attach NivoCart order_id as merchant_reference1
				// in Klarna's own dashboard. Non-blocking — a failure here doesn't
				// affect the order outcome, klarna_order_id is already stored above.
				$ref_result = $this->model_payment_klarna->updateOrderReference($klarna_order_id, $country_code, (int)$this->session->data['order_id']);

				if (isset($ref_result['error'])) {
					$log = new Log('klarna.log');
					$log->write('updateOrderReference non-fatal failure for order #' . $this->session->data['order_id'] . ': ' . $ref_result['error']);
				}

				// Klarna's fraud_status: ACCEPTED = clear, PENDING = under review.
				// PENDING maps to the region's pending_status_id (manual review
				// hold) rather than accepted — the push notification webhook will
				// upgrade it once Klarna clears it.
				if ($result['fraud_status'] === 'PENDING') {
					$confirm_status_id = $result['pending_status_id'];
				} else {
					$confirm_status_id = $result['accepted_status_id'];
				}

				$this->model_checkout_order->confirm($this->session->data['order_id'], $confirm_status_id);

				unset($this->session->data['klarna_authorization_token']);
				unset($this->session->data['klarna_session_id']);
				unset($this->session->data['klarna_region']);
				break;
		}
	}
}
