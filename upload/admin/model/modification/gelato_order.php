<?php
/**
 * Class ModelModificationGelatoOrder
 *
 * Shop orders which hold Gelato products, and the orders sent to Gelato for them
 *
 * @package NivoCart
 */
class ModelModificationGelatoOrder extends Model {

	/**
	 * Confirmed shop orders with at least one Gelato product, newest first.
	 *
	 * @param int $start
	 * @param int $limit
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrders(int $start = 0, int $limit = 20): array {
		$query = $this->db->query("SELECT o.order_id, o.firstname, o.lastname, o.date_added, o.total, o.currency_code, o.currency_value,
			(SELECT os.name FROM `" . DB_PREFIX . "order_status` os WHERE os.order_status_id = o.order_status_id AND os.language_id = '" . (int)$this->config->get('config_language_id') . "') AS `order_status`,
			(SELECT g.status FROM `" . DB_PREFIX . "gelato_order` g WHERE g.order_id = o.order_id ORDER BY g.gelato_order_id DESC LIMIT 1) AS `gelato_status`,
			(SELECT g.order_type FROM `" . DB_PREFIX . "gelato_order` g WHERE g.order_id = o.order_id ORDER BY g.gelato_order_id DESC LIMIT 1) AS `gelato_type`
			" . $this->orderQuery() . "
			ORDER BY o.order_id DESC LIMIT " . max(0, (int)$start) . "," . max(1, (int)$limit));

		return $query->rows;
	}

	/**
	 * @return int
	 */
	public function getTotalOrders(): int {
		return (int)$this->db->query("SELECT COUNT(*) AS `total` " . $this->orderQuery())->row['total'];
	}

	/**
	 * A confirmed shop order with what is needed to send it.
	 *
	 * @param int $order_id
	 *
	 * @return array<string, mixed>
	 */
	public function getOrder(int $order_id): array {
		$query = $this->db->query("SELECT o.*,
			(SELECT c.iso_code_2 FROM `" . DB_PREFIX . "country` c WHERE c.country_id = o.shipping_country_id) AS `shipping_iso`,
			(SELECT z.code FROM `" . DB_PREFIX . "zone` z WHERE z.zone_id = o.shipping_zone_id) AS `shipping_zone_code`,
			(SELECT os.name FROM `" . DB_PREFIX . "order_status` os WHERE os.order_status_id = o.order_status_id AND os.language_id = '" . (int)$this->config->get('config_language_id') . "') AS `order_status`
			" . $this->orderQuery() . " AND o.order_id = '" . (int)$order_id . "'");

		return $query->num_rows ? $query->row : [];
	}

	/**
	 * The lines of a shop order which are Gelato products.
	 *
	 * @param int $order_id
	 *
	 * @return array<int, array<string, mixed>>  order_product_id, name, model, quantity, design_id, variant_id (0 when not known), ref
	 */
	public function getLines(int $order_id): array {
		$lines = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_product` WHERE order_id = '" . (int)$order_id . "' ORDER BY order_product_id");

		foreach ($query->rows as $product) {
			$link = $this->getProductLink((int)$product['product_id']);

			if (!$link) {
				continue;
			}

			$ref = '';

			$options = $this->db->query("SELECT oo.type, oo.value, pov.option_value_id FROM `" . DB_PREFIX . "order_option` oo
				LEFT JOIN `" . DB_PREFIX . "product_option_value` pov ON (pov.product_option_value_id = oo.product_option_value_id)
				WHERE oo.order_id = '" . (int)$order_id . "' AND oo.order_product_id = '" . (int)$product['order_product_id'] . "'");

			$variant_id = $link['variant_id'];

			foreach ($options->rows as $option) {
				if (($option['type'] === 'text') && preg_match('/^Ref ([A-HJ-NP-Z2-9]{8})\b/', (string)$option['value'], $match)) {
					$ref = $match[1];
				} elseif ($option['option_value_id']) {
					$map = $this->db->query("SELECT variant_id FROM `" . DB_PREFIX . "gelato_option_map` WHERE option_value_id = '" . (int)$option['option_value_id'] . "' AND variant_id > '0'");

					if ($map->num_rows) {
						$variant_id = (int)$map->row['variant_id'];
					}
				}
			}

			$lines[] = [
				'order_product_id' => (int)$product['order_product_id'],
				'name'             => $product['name'],
				'model'            => $product['model'],
				'quantity'         => (int)$product['quantity'],
				'design_id'        => $link['design_id'],
				'variant_id'       => $variant_id,
				'ref'              => $ref
			];
		}

		return $lines;
	}

	/**
	 * Orders sent to Gelato for a shop order, newest first.
	 *
	 * @param int $order_id
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getRows(int $order_id): array {
		return $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_order` WHERE `order_id` = '" . (int)$order_id . "' ORDER BY `gelato_order_id` DESC")->rows;
	}

	/**
	 * Saved before anything is sent, so a lost answer can be traced by the reference.
	 *
	 * @param array<string, mixed> $data  order_id, reference, order_type, currency, shipment_method, token, data
	 *
	 * @return int
	 */
	public function addRow(array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "gelato_order` SET `order_id` = '" . (int)$data['order_id'] . "', `reference` = '" . $this->db->escape($data['reference']) . "', `gelato_id` = '', `order_type` = '" . $this->db->escape($data['order_type']) . "', `status` = 'sending', `financial_status` = '', `shipment_method` = '" . $this->db->escape($data['shipment_method']) . "', `currency` = '" . $this->db->escape($data['currency']) . "', `total` = NULL, `token` = '" . $this->db->escape($data['token']) . "', `data` = '" . $this->db->escape((string)json_encode($data['data'])) . "', `tracking` = '', `message` = '', `date_added` = NOW(), `date_modified` = NOW()");

		return (int)$this->db->getLastId();
	}

	/**
	 * Only one person at a time may send a shop order.
	 *
	 * @param int $order_id
	 *
	 * @return bool
	 */
	public function lock(int $order_id): bool {
		return (int)$this->db->query("SELECT GET_LOCK('" . $this->db->escape(DB_PREFIX . 'gelato_' . (int)$order_id) . "', 0) AS `locked`")->row['locked'] === 1;
	}

	/**
	 * @param int $order_id
	 */
	public function unlock(int $order_id): void {
		$this->db->query("SELECT RELEASE_LOCK('" . $this->db->escape(DB_PREFIX . 'gelato_' . (int)$order_id) . "')");
	}

	/**
	 * Which design, and variant when there was only one, a shop product was made from.
	 *
	 * @param int $product_id
	 *
	 * @return array<string, int>
	 */
	public function getProductLink(int $product_id): array {
		$query = $this->db->query("SELECT `design_id`, `variant_id` FROM `" . DB_PREFIX . "gelato_product` WHERE `product_id` = '" . (int)$product_id . "'");

		if (!$query->num_rows) {
			$query = $this->db->query("SELECT `design_id`, '0' AS `variant_id` FROM `" . DB_PREFIX . "gelato_design` WHERE `product_id` = '" . (int)$product_id . "' AND `product_id` > '0'");
		}

		return $query->num_rows ? ['design_id' => (int)$query->row['design_id'], 'variant_id' => (int)$query->row['variant_id']] : [];
	}

	/**
	 * The shop orders in question, as the end of a query.
	 *
	 * @return string
	 */
	private function orderQuery(): string {
		return "FROM `" . DB_PREFIX . "order` o WHERE o.order_status_id > '0'
			AND EXISTS (SELECT 1 FROM `" . DB_PREFIX . "order_history` h WHERE h.order_id = o.order_id)
			AND EXISTS (SELECT 1 FROM `" . DB_PREFIX . "order_product` op WHERE op.order_id = o.order_id AND (op.product_id IN (SELECT gp.product_id FROM `" . DB_PREFIX . "gelato_product` gp) OR op.product_id IN (SELECT gd.product_id FROM `" . DB_PREFIX . "gelato_design` gd WHERE gd.product_id > '0')))";
	}
}
