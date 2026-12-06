<?php
/**
 * Class ControllerCheckoutSuccess
 *
 * @package NivoCart
 */
class ControllerCheckoutSuccess extends Controller {
	/** Error array Placeholder */

	public function index() {
		if ($this->config->get('config_secure') && !$this->request->isSecure()) {
			$this->redirect($this->url->link('checkout/success', '', 'SSL'), 301);
		}

		// The order ID is cleared from the session below, so keep it for the Google Customer Reviews opt-in
		$order_id = isset($this->session->data['order_id']) ? (int)$this->session->data['order_id'] : 0;

		if (isset($this->session->data['order_id'])) {
			$this->cart->clear();

			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
			unset($this->session->data['guest']);
			unset($this->session->data['comment']);
			unset($this->session->data['order_id']);
			unset($this->session->data['coupon']);
			unset($this->session->data['reward']);
			unset($this->session->data['voucher']);
			unset($this->session->data['vouchers']);
			unset($this->session->data['totals']);
		}

		$this->language->load('checkout/success');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->data['breadcrumbs'] = [];

		$this->data['breadcrumbs'][] = [
			'text'      => $this->language->get('text_home'),
			'href'      => $this->url->link('common/home', '', 'SSL'),
			'separator' => false
		];

		$this->data['breadcrumbs'][] = [
			'text'      => $this->language->get('text_basket'),
			'href'      => $this->url->link('checkout/cart', '', 'SSL'),
			'separator' => $this->language->get('text_separator')
		];

		$this->data['breadcrumbs'][] = [
			'text'      => $this->language->get('text_checkout'),
			'href'      => $this->url->link('checkout/checkout', '', 'SSL'),
			'separator' => $this->language->get('text_separator')
		];

		$this->data['breadcrumbs'][] = [
			'text'      => $this->language->get('text_success'),
			'href'      => $this->url->link('checkout/success', '', 'SSL'),
			'separator' => $this->language->get('text_separator')
		];

		$this->data['heading_title'] = $this->language->get('heading_title');

		if ($this->customer->isLogged()) {
			$this->data['text_message'] = sprintf($this->language->get('text_customer'), $this->url->link('account/account', '', 'SSL'), $this->url->link('account/order', '', 'SSL'), $this->url->link('account/download', '', 'SSL'), $this->url->link('information/contact', '', 'SSL'));
		} else {
			$this->data['text_message'] = sprintf($this->language->get('text_guest'), $this->url->link('information/contact', '', 'SSL'));
		}

		$this->data['button_continue'] = $this->language->get('button_continue');

		$this->data['continue'] = $this->url->link('common/home', '', 'SSL');

		// Google Customer Reviews opt-in — only when visitor has given cookie consent
		$this->data['google_reviews'] = $this->getGoogleReviews($order_id);

		// Theme
		$this->data['template'] = $this->config->get('config_template');

		$this->resolveTemplate('common/success');

		$this->children = [
			'common/content_higher',
			'common/content_high',
			'common/content_left',
			'common/content_right',
			'common/content_low',
			'common/content_lower',
			'common/footer',
			'common/header'
		];

		$this->response->setOutput($this->render());
	}

	/**
	 * Builds the Google Customer Reviews opt-in script for an order.
	 * The Merchant Center code is saved in Settings exactly as Google supplies it. Its placeholders
	 * (ORDER_ID, CUSTOMER_EMAIL, COUNTRY_CODE, YYYY-MM-DD and the GTIN list) are replaced here.
	 *
	 * @param int $order_id
	 * @return string
	 */
	private function getGoogleReviews(int $order_id): string {
		$code = html_entity_decode((string)$this->config->get('config_google_reviews'), ENT_QUOTES, 'UTF-8');

		if (!$order_id || trim($code) === '' || !$this->hasCookieConsent()) {
			return '';
		}

		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($order_id);

		if (!$order_info) {
			return '';
		}

		// Virtual orders have no shipping address, so use the payment country instead
		$country = $order_info['shipping_iso_code_2'] ? $order_info['shipping_iso_code_2'] : $order_info['payment_iso_code_2'];

		$days = (int)$this->config->get('config_google_reviews_days');

		if ($days < 1) {
			$days = 15;
		}

		$delivery_date = date('Y-m-d', strtotime($order_info['date_added'] . ' +' . $days . ' days'));

		// GTIN is optional: use the product EAN when it is filled in
		$gtins = [];

		$query = $this->db->query("SELECT DISTINCT p.ean FROM `" . DB_PREFIX . "order_product` op LEFT JOIN `" . DB_PREFIX . "product` p ON (p.product_id = op.product_id) WHERE op.order_id = '" . (int)$order_id . "'");

		foreach ($query->rows as $row) {
			$ean = trim((string)$row['ean']);

			if (preg_match('/^\d{8}$|^\d{12,14}$/', $ean)) {
				$gtins[] = ['gtin' => $ean];
			}
		}

		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;

		$code = str_replace(
			['"ORDER_ID"', '"CUSTOMER_EMAIL"', '"COUNTRY_CODE"', '"YYYY-MM-DD"'],
			[json_encode((string)$order_id, $flags), json_encode((string)$order_info['email'], $flags), json_encode((string)$country, $flags), json_encode($delivery_date, $flags)],
			$code
		);

		// Replace Google's example GTIN list; when no product has a valid EAN the optional field is left out
		$products_pattern = '/\[\s*\{\s*"gtin"\s*:\s*"GTIN1"\s*\}.*?\]/s';

		if ($gtins) {
			$code = preg_replace_callback($products_pattern, function () use ($gtins, $flags) {
				return json_encode($gtins, $flags);
			}, $code);
		} else {
			$code = preg_replace('/,?\s*(\/\/\s*OPTIONAL FIELDS\s*)?"products"\s*:\s*\[\s*\{\s*"gtin"\s*:\s*"GTIN1"\s*\}.*?\]/s', '', $code);
		}

		return $code;
	}

	/**
	 * Same cookie consent rule as Google Analytics and Matomo (customer account value first, then browser cookie),
	 * after the customer's own review invitation opt-out.
	 *
	 * @return bool
	 */
	private function hasCookieConsent(): bool {
		if ($this->customer->isLogged()) {
			$this->load->model('account/customer');

			$customer_info = $this->model_account_customer->getCustomer($this->customer->getId());

			// Customers can opt out of review invitations in their account (not set means invited)
			if (isset($customer_info['cookie_reviews_consent']) && $customer_info['cookie_reviews_consent'] !== null && (int)$customer_info['cookie_reviews_consent'] === 0) {
				return false;
			}

			if (isset($customer_info['cookie_analytics_consent']) && $customer_info['cookie_analytics_consent'] !== null) {
				return (int)$customer_info['cookie_analytics_consent'] === 1;
			}
		}

		return isset($_COOKIE['cc_accepted']) && $_COOKIE['cc_accepted'] === '1';
	}
}
