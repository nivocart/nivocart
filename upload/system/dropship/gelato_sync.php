<?php
/**
 * Gelato Order Sync
 *
 * Keeps the saved Gelato orders up to date. Used by the Admin page, the webhook and the daily cron job,
 * so it needs nothing but the database.
 *
 * Tracking numbers are added to the history of the shop order. The status of the order is left as it is
 * and the customer is not emailed: both are for the shop to decide.
 *
 * Location: system/dropship/gelato_sync.php
 *
 * @package NivoCart
 */
class GelatoSync {
	/** Folder of the print files below the system folder, closed to web visitors */
	public const PRINT_FOLDER = 'upload/gelato_print/';

	/** After these Gelato no longer needs the print files */
	public const FILES_DONE = ['shipped', 'in_transit', 'delivered', 'returned', 'canceled'];

	/** Nothing was ordered, or nothing can change any more: another order may be sent */
	public const CLOSED = ['canceled', 'failed', 'error'];

	private object $db;

	/**
	 * @param object $db  Database of the shop
	 */
	public function __construct(object $db) {
		$this->db = $db;
	}

	/**
	 * Save what Gelato says about an order.
	 *
	 * @param array<string, mixed> $row    Row of the gelato_order table
	 * @param array<string, mixed> $order  Answer of Gelato
	 *
	 * @return array<string, mixed>  The new row
	 */
	public function apply(array $row, array $order): array {
		$type = (string)($order['orderType'] ?? $row['order_type']);
		$status = strtolower((string)($order['fulfillmentStatus'] ?? ''));

		if ($status === '') {
			$status = ($type === 'draft') ? 'draft' : 'created';
		}

		$fields = [
			'gelato_id'        => (string)($order['id'] ?? $row['gelato_id']),
			'order_type'       => $type,
			'status'           => substr($status, 0, 32),
			'financial_status' => substr((string)($order['financialStatus'] ?? $row['financial_status']), 0, 32),
			'message'          => ''
		];

		$shipment = (array)($order['shipment'] ?? []);

		$method = (string)($shipment['shipmentMethodName'] ?? $shipment['shipmentMethodUid'] ?? '');

		if ($method !== '') {
			$fields['shipment_method'] = mb_substr($method, 0, 128, 'UTF-8');
		}

		// What Gelato charged, refunds taken off
		$total = null;

		foreach ((array)($order['receipts'] ?? []) as $receipt) {
			if (!is_array($receipt) || !isset($receipt['totalInclVat'])) {
				continue;
			}

			$amount = abs((float)$receipt['totalInclVat']);

			$total = (float)$total + ((($receipt['transactionType'] ?? '') === 'refund') ? -$amount : $amount);

			$fields['currency'] = substr((string)($receipt['currency'] ?? ''), 0, 3);
		}

		if ($total !== null) {
			$fields['total'] = number_format($total, 4, '.', '');
		}

		$known = (array)json_decode((string)$row['tracking'], true);
		$tracking = $known;

		$parcels = (array)($shipment['packages'] ?? []);

		foreach ((array)($order['items'] ?? []) as $item) {
			$parcels = array_merge($parcels, (array)($item['fulfillments'] ?? []));
		}

		$new = [];

		foreach ($parcels as $parcel) {
			$code = trim((string)($parcel['trackingCode'] ?? ''));

			if (($code === '') || isset($tracking[$code])) {
				continue;
			}

			$url = trim((string)($parcel['trackingUrl'] ?? ''));

			$tracking[$code] = preg_match('#^https?://[^\s"<>]+$#i', $url) ? $url : '';
			$new[$code] = $tracking[$code];
		}

		if ($new) {
			$fields['tracking'] = (string)json_encode($tracking);
		}

		$this->update((int)$row['gelato_order_id'], $fields);

		foreach ($new as $code => $url) {
			$this->addComment((int)$row['order_id'], 'Your order is on its way. Tracking number: ' . $code . ($url !== '' ? ' ' . $url : ''));
		}

		return $this->getRow((int)$row['gelato_order_id']);
	}

	/**
	 * Ask Gelato about one order. An order whose answer was lost is first looked up by our reference.
	 *
	 * @param array<string, mixed> $row
	 * @param Gelato               $client
	 *
	 * @return array<string, mixed>  The new row
	 */
	public function refresh(array $row, Gelato $client): array {
		$id = (string)$row['gelato_id'];

		if ($id === '') {
			$found = $client->findOrders((string)$row['reference']);

			if (!$found) {
				$recent = $this->db->query("SELECT `gelato_order_id` FROM `" . DB_PREFIX . "gelato_order` WHERE `gelato_order_id` = '" . (int)$row['gelato_order_id'] . "' AND `date_added` > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");

				if ($recent->num_rows) {
					throw new \Exception('Gelato does not list this order yet. Please try again in a few minutes.', 409);
				}

				$this->update((int)$row['gelato_order_id'], ['status' => 'error', 'message' => 'Gelato has no order with this reference.']);

				return $this->getRow((int)$row['gelato_order_id']);
			}

			$id = (string)$found[0]['id'];
		}

		return $this->apply($row, $client->getOrder($id));
	}

	/**
	 * Refresh every order which may still change.
	 *
	 * @param Gelato $client
	 *
	 * @return array<string, int>  checked, failed
	 */
	public function refreshOpen(Gelato $client): array {
		$result = ['checked' => 0, 'failed' => 0];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_order` WHERE `status` NOT IN ('delivered', 'returned', 'canceled', 'failed', 'error')
			AND `date_added` > DATE_SUB(NOW(), INTERVAL 120 DAY) AND `date_added` < DATE_SUB(NOW(), INTERVAL 5 MINUTE) ORDER BY `gelato_order_id` LIMIT 200");

		foreach ($query->rows as $row) {
			try {
				$this->refresh($row, $client);

				$result['checked']++;
			} catch (\Exception $e) {
				$result['failed']++;
			}
		}

		return $result;
	}

	/**
	 * Delete print files which are no longer needed. They hold the pictures of customers, so they also go
	 * as soon as a personalisation they were made from has been deleted.
	 *
	 * @return int  Folders deleted
	 */
	public function cleanFiles(): int {
		$deleted = 0;
		$keep = [];

		$query = $this->db->query("SELECT `gelato_order_id`, `status`, `token`, `data` FROM `" . DB_PREFIX . "gelato_order` WHERE `token` != ''");

		foreach ($query->rows as $row) {
			$data = (array)json_decode((string)$row['data'], true);
			$done = in_array($row['status'], array_merge(self::FILES_DONE, ['failed', 'error']), true);

			foreach ((array)($data['refs'] ?? []) as $ref) {
				if (!$this->db->query("SELECT `ref` FROM `" . DB_PREFIX . "gelato_personalisation` WHERE `ref` = '" . $this->db->escape((string)$ref) . "'")->num_rows) {
					$done = true;
				}
			}

			if ($done) {
				$this->deleteFiles((string)$row['token']);
				$this->update((int)$row['gelato_order_id'], ['token' => '']);

				$deleted++;
			} else {
				$keep[(string)$row['token']] = true;
			}
		}

		// Folders without an order, old enough not to be one being made right now
		foreach (glob(DIR_SYSTEM . self::PRINT_FOLDER . '*', GLOB_ONLYDIR) ?: [] as $folder) {
			if (!isset($keep[basename($folder)]) && (filemtime($folder) < time() - 86400)) {
				$this->deleteFiles(basename($folder));

				$deleted++;
			}
		}

		return $deleted;
	}

	/**
	 * @param string $token
	 *
	 * @return string  Folder of the print files of one order, made when missing
	 */
	public static function makeFolder(string $token): string {
		$base = DIR_SYSTEM . self::PRINT_FOLDER;
		$folder = $base . $token . '/';

		if (!preg_match('/^[a-f0-9]{48}$/', $token) || (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder))) {
			throw new \RuntimeException('The folder for the print files could not be made: system/' . self::PRINT_FOLDER);
		}

		if (!is_file($base . '.htaccess')) {
			file_put_contents($base . '.htaccess', "Require all denied\n");
		}

		return $folder;
	}

	/**
	 * @param string $token
	 */
	public static function deleteFiles(string $token): void {
		if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
			return;
		}

		$folder = DIR_SYSTEM . self::PRINT_FOLDER . $token;

		foreach (glob($folder . '/*') ?: [] as $file) {
			if (is_file($file)) {
				unlink($file);
			}
		}

		if (is_dir($folder)) {
			rmdir($folder);
		}
	}

	/**
	 * @param int $gelato_order_id
	 *
	 * @return array<string, mixed>
	 */
	public function getRow(int $gelato_order_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_order` WHERE `gelato_order_id` = '" . (int)$gelato_order_id . "'");

		return $query->num_rows ? $query->row : [];
	}

	/**
	 * @param int                  $gelato_order_id
	 * @param array<string, mixed> $fields  Column names of the code only, never from a request
	 */
	public function update(int $gelato_order_id, array $fields): void {
		$set = [];

		foreach ($fields as $column => $value) {
			$set[] = "`" . $column . "` = '" . $this->db->escape((string)$value) . "'";
		}

		$this->db->query("UPDATE `" . DB_PREFIX . "gelato_order` SET " . implode(', ', $set) . ", `date_modified` = NOW() WHERE `gelato_order_id` = '" . (int)$gelato_order_id . "'");
	}

	/**
	 * A line in the history of the shop order, which keeps its status. The customer is not emailed.
	 *
	 * @param int    $order_id
	 * @param string $comment
	 */
	private function addComment(int $order_id, string $comment): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "order_history` (`order_id`, `order_status_id`, `notify`, `comment`, `date_added`)
			SELECT `order_id`, `order_status_id`, '0', '" . $this->db->escape(strip_tags($comment)) . "', NOW() FROM `" . DB_PREFIX . "order` WHERE `order_id` = '" . (int)$order_id . "' AND `order_status_id` > '0'");
	}
}
