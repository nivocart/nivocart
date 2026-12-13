<?php
/**
 * Gelato Dropship Adapter
 *
 * Handles the communication with the Gelato API (print on demand):
 *   - Catalogue list (also used to test the API key)
 *   - Product details and product templates
 *   - Order quotes (product price and delivery methods)
 *   - Orders: create (draft or real), read, search, submit a draft and cancel
 *
 * Gelato errors are thrown as exceptions, the exception code holds the HTTP status (0 = no answer received).
 *
 * Location: system/dropship/gelato.php
 *
 * Usage (from a model or controller):
 *   require_once DIR_SYSTEM . 'dropship/gelato.php';
 *   $gelato = new Gelato($api_key);
 *   $product = $gelato->getProduct($product_uid);
 *
 * @package NivoCart
 */
class Gelato {
	private const PRODUCT_URL = 'https://product.gelatoapis.com/v3';
	private const ORDER_URL = 'https://order.gelatoapis.com/v4';
	private const TEMPLATE_URL = 'https://ecommerce.gelatoapis.com/v1';

	/** Public sample print file of Gelato, used for price checks when no design exists yet */
	public const SAMPLE_FILE = 'https://cdn-origin.gelato-api-dashboard.ie.live.gelato.tech/docs/sample-print-files/logo.png';

	private const TIMEOUT = 20;
	private const CONNECT_TIMEOUT = 8;
	private const ATTEMPTS = 2;

	private string $apiKey;

	/**
	 * @param string $api_key  API key created in the Gelato dashboard (Developer > API Keys)
	 */
	public function __construct(string $api_key) {
		$api_key = trim($api_key);

		if ($api_key === '') {
			throw new \Exception('Gelato: the API key is missing.');
		}

		$this->apiKey = $api_key;
	}

	/**
	 * List of the Gelato product catalogues.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getCatalogs(): array {
		$response = $this->request('GET', self::PRODUCT_URL . '/catalogs');

		return isset($response['data']) && is_array($response['data']) ? $response['data'] : array_values($response);
	}

	/**
	 * Details of one product.
	 *
	 * @param string $product_uid
	 *
	 * @return array<string, mixed>
	 */
	public function getProduct(string $product_uid): array {
		return $this->request('GET', self::PRODUCT_URL . '/products/' . rawurlencode($product_uid));
	}

	/**
	 * A product template made in the Gelato dashboard (its variants hold the image placeholders).
	 *
	 * @param string $template_id
	 *
	 * @return array<string, mixed>
	 */
	public function getTemplate(string $template_id): array {
		return $this->request('GET', self::TEMPLATE_URL . '/templates/' . rawurlencode($template_id));
	}

	/**
	 * Price and delivery quote for one unit of a product.
	 *
	 * Nothing is ordered, a quote is free of charge.
	 *
	 * @param string               $product_uid
	 * @param array<string, mixed> $recipient   country, firstName, lastName, addressLine1, city, postCode, email
	 * @param string               $currency    ISO code, for example GBP
	 *
	 * @return array<string, mixed> price, currency, shipping, shipping_method, days_min, days_max, fulfilment_country
	 */
	public function quoteProduct(string $product_uid, array $recipient, string $currency): array {
		$reference = 'check-' . date('YmdHis');

		$response = $this->request('POST', self::ORDER_URL . '/orders:quote', [
			'orderReferenceId'    => $reference,
			'customerReferenceId' => $reference,
			'currency'            => $currency,
			'recipient'           => $recipient,
			'products'            => [
				[
					'itemReferenceId' => $reference . '-1',
					'productUid'      => $product_uid,
					'quantity'        => 1,
					'files'           => [
						['type' => 'default', 'url' => self::SAMPLE_FILE]
					]
				]
			]
		]);

		$quote = $response['quotes'][0] ?? null;

		if (!is_array($quote) || !isset($quote['products'][0]['price'])) {
			throw new \Exception('Gelato returned no price for this product and destination.', 422);
		}

		// Cheapest delivery method, "pick up" points are not home delivery
		$delivery = null;

		foreach (($quote['shipmentMethods'] ?? []) as $method) {
			if (!is_array($method) || !isset($method['price']) || ($method['type'] ?? '') === 'pick_up') {
				continue;
			}

			if ($delivery === null || (float)$method['price'] < (float)$delivery['price']) {
				$delivery = $method;
			}
		}

		return [
			'price'              => (float)$quote['products'][0]['price'],
			'currency'           => (string)($quote['products'][0]['currency'] ?? $currency),
			'shipping'           => $delivery === null ? null : (float)$delivery['price'],
			'shipping_method'    => $delivery === null ? '' : (string)($delivery['name'] ?? $delivery['shipmentMethodUid'] ?? ''),
			'days_min'           => (int)($delivery['minDeliveryDays'] ?? 0),
			'days_max'           => (int)($delivery['maxDeliveryDays'] ?? 0),
			'fulfilment_country' => (string)($quote['fulfillmentCountry'] ?? '')
		];
	}

	/**
	 * Price and delivery methods of a whole order. Nothing is ordered.
	 *
	 * @param string                           $reference
	 * @param array<string, mixed>             $recipient
	 * @param string                           $currency
	 * @param array<int, array<string, mixed>> $products   itemReferenceId, productUid, quantity, files
	 *
	 * @return array<string, mixed>  price, currency, methods (uid, name, price, days_min, days_max)
	 */
	public function quoteOrder(string $reference, array $recipient, string $currency, array $products): array {
		$response = $this->request('POST', self::ORDER_URL . '/orders:quote', [
			'orderReferenceId'    => $reference,
			'customerReferenceId' => $reference,
			'currency'            => $currency,
			'recipient'           => $recipient,
			'products'            => $products
		]);

		$quotes = array_filter((array)($response['quotes'] ?? []), 'is_array');

		if (!$quotes) {
			throw new \Exception('Gelato returned no price for this order and destination.', 422);
		}

		$price = 0.0;
		$cheapest = 0.0;
		$methods = [];

		foreach ($quotes as $quote) {
			foreach ((array)($quote['products'] ?? []) as $product) {
				$price += (float)($product['price'] ?? 0);
				$currency = (string)($product['currency'] ?? $currency);
			}

			$list = [];

			foreach ((array)($quote['shipmentMethods'] ?? []) as $method) {
				if (!is_array($method) || !isset($method['price'], $method['shipmentMethodUid']) || (($method['type'] ?? '') === 'pick_up')) {
					continue;
				}

				$list[] = [
					'uid'      => (string)$method['shipmentMethodUid'],
					'name'     => (string)($method['name'] ?? $method['shipmentMethodUid']),
					'price'    => (float)$method['price'],
					'days_min' => (int)($method['minDeliveryDays'] ?? 0),
					'days_max' => (int)($method['maxDeliveryDays'] ?? 0)
				];
			}

			if (!$list) {
				throw new \Exception('Gelato offers no delivery method for this order and destination.', 422);
			}

			usort($list, fn($a, $b) => $a['price'] <=> $b['price']);

			$cheapest += $list[0]['price'];
			$methods = $list;
		}

		// An order made in several places gets the cheapest delivery of each, it cannot be chosen here
		if (count($quotes) > 1) {
			$methods = [['uid' => '', 'name' => count($quotes) . ' parcels', 'price' => $cheapest, 'days_min' => 0, 'days_max' => 0]];
		}

		return ['price' => $price, 'currency' => $currency, 'methods' => $methods];
	}

	/**
	 * Create an order. It is sent once only: trying again by itself could order the goods twice.
	 *
	 * @param array<string, mixed> $order
	 *
	 * @return array<string, mixed>
	 */
	public function createOrder(array $order): array {
		return $this->request('POST', self::ORDER_URL . '/orders', $order, 1, 60);
	}

	/**
	 * @param string $id  Gelato order ID
	 *
	 * @return array<string, mixed>
	 */
	public function getOrder(string $id): array {
		return $this->request('GET', self::ORDER_URL . '/orders/' . rawurlencode($id));
	}

	/**
	 * Orders which carry our reference.
	 *
	 * @param string $reference
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function findOrders(string $reference): array {
		$response = $this->request('POST', self::ORDER_URL . '/orders:search', ['orderReferenceId' => $reference, 'orderTypes' => ['order', 'draft'], 'limit' => 10]);

		return array_values(array_filter((array)($response['orders'] ?? []), fn($order) => is_array($order) && (($order['orderReferenceId'] ?? '') === $reference)));
	}

	/**
	 * Turn a draft into a real order: Gelato starts production and charges the account.
	 *
	 * @param string $id
	 *
	 * @return array<string, mixed>
	 */
	public function submitDraft(string $id): array {
		return $this->request('PATCH', self::ORDER_URL . '/orders/' . rawurlencode($id), ['orderType' => 'order'], 1, 60);
	}

	/**
	 * Cancel an order. Gelato refuses once production has started.
	 *
	 * @param string $id
	 *
	 * @return void
	 */
	public function cancelOrder(string $id): void {
		$this->request('POST', self::ORDER_URL . '/orders/' . rawurlencode($id) . ':cancel', null, 1, 30, true);
	}

	/**
	 * Send a request to Gelato.
	 *
	 * Connection problems, rate limits and server errors are tried a second time.
	 *
	 * @param string                    $method    GET, POST or PATCH
	 * @param string                    $url
	 * @param array<string, mixed>|null $body
	 * @param int                       $attempts
	 * @param int                       $timeout   Seconds
	 * @param bool                      $empty     An empty answer is fine
	 *
	 * @return array<mixed>
	 */
	private function request(string $method, string $url, ?array $body = null, int $attempts = self::ATTEMPTS, int $timeout = self::TIMEOUT, bool $empty = false): array {
		if (!function_exists('curl_init')) {
			throw new \Exception('Gelato: the PHP cURL extension is not enabled on this server.');
		}

		$headers = [
			'X-API-KEY: ' . $this->apiKey,
			'Accept: application/json'
		];

		if ($body !== null) {
			$headers[] = 'Content-Type: application/json';
		}

		$status = 0;
		$output = false;
		$error = '';

		for ($attempt = 1; $attempt <= $attempts; $attempt++) {
			$ch = curl_init($url);

			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, self::CONNECT_TIMEOUT);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

			// Windows servers without a CA bundle in php.ini can use the certificate store of the system
			if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo')) {
				curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
			}

			if ($method === 'POST') {
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, $body === null ? '' : json_encode($body));
			} elseif ($method !== 'GET') {
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
			}

			$output = curl_exec($ch);
			$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$error = curl_error($ch);

			unset($ch);

			if ($output !== false && $status !== 429 && $status < 500) {
				break;
			}

			if ($attempt < $attempts) {
				sleep(1);
			}
		}

		if ($output === false) {
			throw new \Exception('Gelato could not be reached: ' . $error, 0);
		}

		$data = json_decode((string)$output, true);

		if ($status < 200 || $status >= 300) {
			$message = is_array($data) && isset($data['message']) && is_string($data['message']) ? $data['message'] : '';

			throw new \Exception('Gelato answered with HTTP ' . $status . ($message !== '' ? ': ' . $message : '.'), $status);
		}

		if (!is_array($data)) {
			if ($empty) {
				return [];
			}

			throw new \Exception('Gelato sent an answer which could not be read.', $status);
		}

		return $data;
	}
}
