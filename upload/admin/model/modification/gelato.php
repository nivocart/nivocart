<?php
/**
 * Class ModelModificationGelato
 *
 * Database helpers for the Gelato modification: blank products, their variants (Gelato product IDs)
 * and their print areas. It also creates and removes all the tables of the modification, designs are
 * handled by admin/model/modification/gelato_design.php
 *
 * Location: admin/model/modification/gelato.php
 *
 * @package NivoCart
 */
class ModelModificationGelato extends Model {
	private const TABLES = ['gelato_base', 'gelato_variant', 'gelato_base_area', 'gelato_design', 'gelato_design_element', 'gelato_option_map', 'gelato_personalisation', 'gelato_order', 'gelato_product'];

	/**
	 * Check whether all tables of the modification exist.
	 *
	 * @return bool
	 */
	public function tablesExist(): bool {
		foreach (self::TABLES as $table) {
			$result = $this->db->query("SHOW TABLES LIKE '" . $this->db->escape(str_replace('_', '\_', DB_PREFIX . $table)) . "'");

			if (!$result->num_rows) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Create the missing tables and the default settings.
	 *
	 * @return void
	 */
	public function install(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_base` (
			`base_id` int NOT NULL AUTO_INCREMENT,
			`name` varchar(255) NOT NULL,
			`category` varchar(128) NOT NULL DEFAULT '',
			`note` text NOT NULL,
			`status` tinyint(1) NOT NULL DEFAULT '1',
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`base_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_variant` (
			`variant_id` int NOT NULL AUTO_INCREMENT,
			`base_id` int NOT NULL,
			`product_uid` varchar(255) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
			`label` varchar(255) NOT NULL DEFAULT '',
			`attributes` text NOT NULL,
			`weight` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`weight_unit` varchar(16) NOT NULL DEFAULT '',
			`supported` tinyint(1) NOT NULL DEFAULT '0',
			`check_status` varchar(16) NOT NULL DEFAULT 'unchecked',
			`message` varchar(255) NOT NULL DEFAULT '',
			`cost` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`shipping` decimal(15,4) DEFAULT NULL,
			`shipping_method` varchar(255) NOT NULL DEFAULT '',
			`days_min` int NOT NULL DEFAULT '0',
			`days_max` int NOT NULL DEFAULT '0',
			`currency` varchar(3) NOT NULL DEFAULT '',
			`fulfilment_country` varchar(2) NOT NULL DEFAULT '',
			`quote_country` varchar(2) NOT NULL DEFAULT '',
			`date_checked` datetime DEFAULT NULL,
			`sort_order` int NOT NULL DEFAULT '0',
			PRIMARY KEY (`variant_id`),
			UNIQUE KEY `base_product` (`base_id`,`product_uid`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_base_area` (
			`area_id` int NOT NULL AUTO_INCREMENT,
			`base_id` int NOT NULL,
			`variant_id` int NOT NULL DEFAULT '0',
			`name` varchar(128) NOT NULL,
			`file_type` varchar(32) NOT NULL DEFAULT 'default',
			`width_mm` decimal(8,2) NOT NULL,
			`height_mm` decimal(8,2) NOT NULL,
			`bleed_mm` decimal(8,2) NOT NULL DEFAULT '0.00',
			`dpi` int NOT NULL DEFAULT '300',
			`sort_order` int NOT NULL DEFAULT '0',
			PRIMARY KEY (`area_id`),
			KEY `base_id` (`base_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_design` (
			`design_id` int NOT NULL AUTO_INCREMENT,
			`base_id` int NOT NULL,
			`name` varchar(255) NOT NULL,
			`status` tinyint(1) NOT NULL DEFAULT '1',
			`product_id` int NOT NULL DEFAULT '0',
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`design_id`),
			KEY `base_id` (`base_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_design_element` (
			`element_id` int NOT NULL AUTO_INCREMENT,
			`design_id` int NOT NULL,
			`area_id` int NOT NULL,
			`type` varchar(16) NOT NULL,
			`label` varchar(255) NOT NULL DEFAULT '',
			`x` decimal(8,2) NOT NULL DEFAULT '0.00',
			`y` decimal(8,2) NOT NULL DEFAULT '0.00',
			`width` decimal(8,2) NOT NULL,
			`height` decimal(8,2) NOT NULL,
			`image` varchar(255) NOT NULL DEFAULT '',
			`default_text` varchar(768) NOT NULL DEFAULT '',
			`font` varchar(32) NOT NULL DEFAULT '',
			`colour` varchar(7) NOT NULL DEFAULT '',
			`align` varchar(8) NOT NULL DEFAULT 'center',
			`max_length` int NOT NULL DEFAULT '20',
			`customer_text` tinyint(1) NOT NULL DEFAULT '0',
			`customer_font` tinyint(1) NOT NULL DEFAULT '0',
			`customer_colour` tinyint(1) NOT NULL DEFAULT '0',
			`required` tinyint(1) NOT NULL DEFAULT '0',
			`sort_order` int NOT NULL DEFAULT '0',
			PRIMARY KEY (`element_id`),
			KEY `design_id` (`design_id`),
			KEY `area_id` (`area_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_option_map` (
			`variant_id` int NOT NULL,
			`base_id` int NOT NULL,
			`option_id` int NOT NULL,
			`option_value_id` int NOT NULL,
			PRIMARY KEY (`variant_id`),
			KEY `base_id` (`base_id`),
			KEY `option_value_id` (`option_value_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_personalisation` (
			`personalisation_id` int NOT NULL AUTO_INCREMENT,
			`ref` varchar(8) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
			`design_id` int NOT NULL,
			`product_id` int NOT NULL,
			`customer_id` int NOT NULL DEFAULT '0',
			`status` varchar(8) NOT NULL DEFAULT 'draft',
			`summary` varchar(255) NOT NULL DEFAULT '',
			`data` mediumtext NOT NULL,
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`personalisation_id`),
			UNIQUE KEY `ref` (`ref`),
			KEY `status_date` (`status`,`date_modified`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_order` (
			`gelato_order_id` int NOT NULL AUTO_INCREMENT,
			`order_id` int NOT NULL,
			`reference` varchar(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
			`gelato_id` varchar(64) NOT NULL DEFAULT '',
			`order_type` varchar(8) NOT NULL DEFAULT 'draft',
			`status` varchar(32) NOT NULL DEFAULT 'sending',
			`financial_status` varchar(32) NOT NULL DEFAULT '',
			`shipment_method` varchar(128) NOT NULL DEFAULT '',
			`currency` varchar(3) NOT NULL DEFAULT '',
			`total` decimal(15,4) DEFAULT NULL,
			`token` varchar(48) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL DEFAULT '',
			`data` mediumtext NOT NULL,
			`tracking` text NOT NULL,
			`message` varchar(255) NOT NULL DEFAULT '',
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`gelato_order_id`),
			UNIQUE KEY `reference` (`reference`),
			KEY `order_id` (`order_id`),
			KEY `gelato_id` (`gelato_id`),
			KEY `token` (`token`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		// Which design a shop product was made from, kept even when the design makes a new product later
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "gelato_product` (
			`product_id` int NOT NULL,
			`design_id` int NOT NULL,
			`variant_id` int NOT NULL DEFAULT '0',
			PRIMARY KEY (`product_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("INSERT IGNORE INTO `" . DB_PREFIX . "gelato_product` (`product_id`, `design_id`, `variant_id`) SELECT `product_id`, `design_id`, '0' FROM `" . DB_PREFIX . "gelato_design` WHERE `product_id` > '0'");

		$this->load->model('setting/setting');

		if (!$this->model_setting_setting->getSetting('gelato')) {
			$this->load->model('localisation/country');

			$country = $this->model_localisation_country->getCountry((int)$this->config->get('config_country_id'));

			$this->model_setting_setting->editSetting('gelato', [
				'gelato_api_key'             => '',
				'gelato_country'             => !empty($country['iso_code_2']) ? $country['iso_code_2'] : 'GB',
				'gelato_currency'            => (string)$this->config->get('config_currency') ?: 'GBP',
				'gelato_quote_city'          => 'London',
				'gelato_quote_postcode'      => 'SW1A 1AA',
				'gelato_order_mode'          => 'draft',
				'gelato_retention_unordered' => 7,
				'gelato_retention_delivered' => 60
			]);
		}

		$this->webhookKey();
	}

	/**
	 * The secret in the webhook address, made the first time it is needed.
	 *
	 * @return string
	 */
	public function webhookKey(): string {
		$query = $this->db->query("SELECT `value` FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `group` = 'gelato' AND `key` = 'gelato_webhook_key'");

		if ($query->num_rows && preg_match('/^[a-f0-9]{40}$/', (string)$query->row['value'])) {
			return (string)$query->row['value'];
		}

		$key = bin2hex(random_bytes(20));

		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `group` = 'gelato' AND `key` = 'gelato_webhook_key'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '0', `group` = 'gelato', `key` = 'gelato_webhook_key', `value` = '" . $this->db->escape($key) . "', `serialized` = '0'");

		return $key;
	}

	/**
	 * Remove the tables of the modification.
	 *
	 * @return void
	 */
	public function uninstall(): void {
		// The photos of customers go with their records
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		foreach (glob(DIR_SYSTEM . GelatoRender::PERSONAL_FOLDER . '*', GLOB_ONLYDIR) ?: [] as $folder) {
			GelatoRender::deletePersonalFolder(basename($folder));
		}

		require_once DIR_SYSTEM . 'dropship/gelato_sync.php';

		foreach (glob(DIR_SYSTEM . GelatoSync::PRINT_FOLDER . '*', GLOB_ONLYDIR) ?: [] as $folder) {
			GelatoSync::deleteFiles(basename($folder));
		}

		foreach (self::TABLES as $table) {
			$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . $table . "`");
		}
	}

	/**
	 * Personalisations which were put in a cart, those with an order first.
	 *
	 * @param int $start
	 * @param int $limit
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getPersonalisations(int $start = 0, int $limit = 20): array {
		$query = $this->db->query($this->personalisationQuery() . " WHERE p.status = 'cart' ORDER BY (`order_id` IS NULL), p.date_added DESC, p.personalisation_id DESC LIMIT " . max(0, $start) . "," . max(1, $limit));

		return $query->rows;
	}

	/**
	 * @return int
	 */
	public function getTotalPersonalisations(): int {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "gelato_personalisation` WHERE `status` = 'cart'");

		return (int)$query->row['total'];
	}

	/**
	 * @param int $personalisation_id
	 *
	 * @return array<string, mixed>
	 */
	public function getPersonalisation(int $personalisation_id): array {
		$query = $this->db->query($this->personalisationQuery() . " WHERE p.status = 'cart' AND p.personalisation_id = '" . (int)$personalisation_id . "'");

		return $query->num_rows ? $query->row : [];
	}

	/**
	 * Delete a personalisation with its photos.
	 *
	 * @param int $personalisation_id
	 *
	 * @return void
	 */
	public function deletePersonalisation(int $personalisation_id): void {
		$record = $this->getPersonalisation($personalisation_id);

		if (!$record) {
			return;
		}

		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		GelatoRender::deletePersonalFolder((string)$record['ref']);

		$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_personalisation` WHERE `personalisation_id` = '" . (int)$personalisation_id . "'");
	}

	/**
	 * @param string $ref
	 *
	 * @return array<string, mixed>
	 */
	public function getPersonalisationByRef(string $ref): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_personalisation` WHERE `ref` = '" . $this->db->escape($ref) . "'");

		return $query->num_rows ? $query->row : [];
	}

	/**
	 * @return array<string, mixed>  Last run of the clean-up script, empty when it never ran
	 */
	public function getLastCleanUp(): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "cron_log` WHERE `task` = 'gelato_cron' ORDER BY `log_id` DESC LIMIT 1");

		return $query->num_rows ? $query->row : [];
	}

	/**
	 * Personalisations with the name of their product and the latest confirmed order using them.
	 */
	private function personalisationQuery(): string {
		return "SELECT p.*,
			(SELECT pd.name FROM `" . DB_PREFIX . "product_description` pd WHERE pd.product_id = p.product_id AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "') AS product_name,
			(SELECT MAX(oo.order_id) FROM `" . DB_PREFIX . "order_option` oo
				INNER JOIN `" . DB_PREFIX . "order` o ON (o.order_id = oo.order_id)
				WHERE oo.type = 'text' AND oo.value LIKE CONCAT('Ref ', p.ref, '%') AND o.order_status_id > '0'
				AND EXISTS (SELECT 1 FROM `" . DB_PREFIX . "order_history` h WHERE h.order_id = o.order_id)) AS `order_id`
			FROM `" . DB_PREFIX . "gelato_personalisation` p";
	}

	/**
	 * List of the blank products with their variant and print area totals.
	 *
	 * @param int $start
	 * @param int $limit
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getBases(int $start = 0, int $limit = 20): array {
		$query = $this->db->query("SELECT b.*,
			(SELECT COUNT(*) FROM `" . DB_PREFIX . "gelato_variant` v WHERE v.base_id = b.base_id) AS variant_total,
			(SELECT COUNT(*) FROM `" . DB_PREFIX . "gelato_variant` v WHERE v.base_id = b.base_id AND v.check_status = 'ok') AS variant_ok,
			(SELECT COUNT(*) FROM `" . DB_PREFIX . "gelato_base_area` a WHERE a.base_id = b.base_id) AS area_total,
			(SELECT MIN(v.cost) FROM `" . DB_PREFIX . "gelato_variant` v WHERE v.base_id = b.base_id AND v.check_status = 'ok') AS cost_min,
			(SELECT MAX(v.cost) FROM `" . DB_PREFIX . "gelato_variant` v WHERE v.base_id = b.base_id AND v.check_status = 'ok') AS cost_max,
			(SELECT MAX(v.currency) FROM `" . DB_PREFIX . "gelato_variant` v WHERE v.base_id = b.base_id AND v.check_status = 'ok') AS currency
			FROM `" . DB_PREFIX . "gelato_base` b
			ORDER BY b.name ASC, b.base_id ASC
			LIMIT " . max(0, $start) . "," . max(1, $limit));

		return $query->rows;
	}

	/**
	 * @return int
	 */
	public function getTotalBases(): int {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "gelato_base`");

		return (int)$query->row['total'];
	}

	/**
	 * @param int $base_id
	 *
	 * @return array<string, mixed>
	 */
	public function getBase(int $base_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_base` WHERE `base_id` = '" . (int)$base_id . "'");

		return $query->row;
	}

	/**
	 * @param array<string, mixed> $data  name, category, note, status
	 *
	 * @return int  base_id
	 */
	public function addBase(array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "gelato_base` SET " . $this->baseFields($data) . ", `date_added` = NOW(), `date_modified` = NOW()");

		return (int)$this->db->getLastId();
	}

	/**
	 * @param int                  $base_id
	 * @param array<string, mixed> $data
	 *
	 * @return void
	 */
	public function editBase(int $base_id, array $data): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "gelato_base` SET " . $this->baseFields($data) . ", `date_modified` = NOW() WHERE `base_id` = '" . (int)$base_id . "'");
	}

	/**
	 * Delete a blank product with its variants and print areas. The page does not allow this while designs use it.
	 *
	 * @param int $base_id
	 *
	 * @return void
	 */
	public function deleteBase(int $base_id): void {
		foreach (['gelato_option_map', 'gelato_base_area', 'gelato_variant', 'gelato_base'] as $table) {
			$this->db->query("DELETE FROM `" . DB_PREFIX . $table . "` WHERE `base_id` = '" . (int)$base_id . "'");
		}
	}

	/**
	 * @param int $base_id
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getVariants(int $base_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_variant` WHERE `base_id` = '" . (int)$base_id . "' ORDER BY `sort_order` ASC, `variant_id` ASC");

		return $query->rows;
	}

	/**
	 * @param int $variant_id
	 *
	 * @return array<string, mixed>
	 */
	public function getVariant(int $variant_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_variant` WHERE `variant_id` = '" . (int)$variant_id . "'");

		return $query->row;
	}

	/**
	 * Add a Gelato product ID to a blank product, an ID already listed is ignored.
	 *
	 * @param int    $base_id
	 * @param string $product_uid
	 * @param int    $sort_order
	 *
	 * @return void
	 */
	public function addVariant(int $base_id, string $product_uid, int $sort_order = 0): void {
		$this->db->query("INSERT IGNORE INTO `" . DB_PREFIX . "gelato_variant` SET `base_id` = '" . (int)$base_id . "', `product_uid` = '" . $this->db->escape($product_uid) . "', `attributes` = '', `sort_order` = '" . (int)$sort_order . "'");
	}

	/**
	 * @param int    $base_id
	 * @param int    $variant_id
	 * @param string $label
	 * @param int    $sort_order
	 *
	 * @return void
	 */
	public function editVariant(int $base_id, int $variant_id, string $label, int $sort_order): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "gelato_variant` SET `label` = '" . $this->db->escape($label) . "', `sort_order` = '" . (int)$sort_order . "' WHERE `variant_id` = '" . (int)$variant_id . "' AND `base_id` = '" . (int)$base_id . "'");
	}

	/**
	 * Delete a variant and the print areas made for this variant only.
	 *
	 * @param int $base_id
	 * @param int $variant_id
	 *
	 * @return void
	 */
	public function deleteVariant(int $base_id, int $variant_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_variant` WHERE `variant_id` = '" . (int)$variant_id . "' AND `base_id` = '" . (int)$base_id . "'");

		if ($variant_id > 0) {
			$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_option_map` WHERE `variant_id` = '" . (int)$variant_id . "' AND `base_id` = '" . (int)$base_id . "'");
			$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_base_area` WHERE `variant_id` = '" . (int)$variant_id . "' AND `base_id` = '" . (int)$base_id . "'");
		}
	}

	/**
	 * Store the result of a check with Gelato. Only the given fields are changed.
	 *
	 * @param int                  $variant_id
	 * @param array<string, mixed> $data
	 *
	 * @return void
	 */
	public function saveCheck(int $variant_id, array $data): void {
		$columns = ['label', 'attributes', 'weight', 'weight_unit', 'supported', 'check_status', 'message', 'cost', 'shipping', 'shipping_method', 'days_min', 'days_max', 'currency', 'fulfilment_country', 'quote_country'];

		$fields = ["`date_checked` = NOW()"];

		foreach ($columns as $column) {
			if (!array_key_exists($column, $data)) {
				continue;
			}

			if ($data[$column] === null) {
				$fields[] = "`" . $column . "` = NULL";
			} else {
				$fields[] = "`" . $column . "` = '" . $this->db->escape((string)$data[$column]) . "'";
			}
		}

		$this->db->query("UPDATE `" . DB_PREFIX . "gelato_variant` SET " . implode(', ', $fields) . " WHERE `variant_id` = '" . (int)$variant_id . "'");
	}

	/**
	 * @param int $base_id
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getAreas(int $base_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_base_area` WHERE `base_id` = '" . (int)$base_id . "' ORDER BY `sort_order` ASC, `area_id` ASC");

		return $query->rows;
	}

	/**
	 * Save the print areas of a blank product. Existing areas keep their ID, areas not in the list are removed.
	 *
	 * @param int                              $base_id
	 * @param array<int, array<string, mixed>> $areas
	 *
	 * @return void
	 */
	public function saveAreas(int $base_id, array $areas): void {
		$existing = array_map('intval', array_column($this->getAreas($base_id), 'area_id'));
		$variants = array_map('intval', array_column($this->getVariants($base_id), 'variant_id'));

		$kept = [];

		foreach ($areas as $area) {
			$variant_id = (int)($area['variant_id'] ?? 0);

			// An area made for a variant which has just been removed goes with it
			if ($variant_id && !in_array($variant_id, $variants, true)) {
				continue;
			}

			$fields = "`variant_id` = '" . $variant_id . "',
				`name` = '" . $this->db->escape((string)$area['name']) . "',
				`file_type` = '" . $this->db->escape((string)$area['file_type']) . "',
				`width_mm` = '" . (float)$area['width_mm'] . "',
				`height_mm` = '" . (float)$area['height_mm'] . "',
				`bleed_mm` = '" . (float)$area['bleed_mm'] . "',
				`dpi` = '" . (int)$area['dpi'] . "',
				`sort_order` = '" . (int)$area['sort_order'] . "'";

			$area_id = (int)($area['area_id'] ?? 0);

			if ($area_id && in_array($area_id, $existing, true)) {
				$this->db->query("UPDATE `" . DB_PREFIX . "gelato_base_area` SET " . $fields . " WHERE `area_id` = '" . $area_id . "'");

				$kept[] = $area_id;
			} else {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "gelato_base_area` SET `base_id` = '" . (int)$base_id . "', " . $fields);
			}
		}

		foreach (array_diff($existing, $kept) as $area_id) {
			$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_base_area` WHERE `area_id` = '" . (int)$area_id . "'");
		}
	}

	/**
	 * @param array<string, mixed> $data
	 *
	 * @return string
	 */
	private function baseFields(array $data): string {
		return "`name` = '" . $this->db->escape((string)$data['name']) . "',
			`category` = '" . $this->db->escape((string)$data['category']) . "',
			`note` = '" . $this->db->escape((string)$data['note']) . "',
			`status` = '" . (int)!empty($data['status']) . "'";
	}
}
