<?php
/**
 * Class ModelModificationGelatoDesign
 *
 * Database helpers for the designs of the Gelato modification: the designs, their elements (artwork,
 * text and photo places) and the shop option made for the variants of a blank product.
 * The tables are created by admin/model/modification/gelato.php
 *
 * Location: admin/model/modification/gelato_design.php
 *
 * @package NivoCart
 */
class ModelModificationGelatoDesign extends Model {
	/**
	 * List of designs with the blank product and the shop product made from each.
	 *
	 * @param int $start
	 * @param int $limit
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getDesigns(int $start = 0, int $limit = 20): array {
		$query = $this->db->query("SELECT d.*, b.name AS base_name, p.product_id AS shop_product_id, p.status AS product_status,
			(SELECT COUNT(*) FROM `" . DB_PREFIX . "gelato_design_element` e WHERE e.design_id = d.design_id) AS element_total
			FROM `" . DB_PREFIX . "gelato_design` d
			LEFT JOIN `" . DB_PREFIX . "gelato_base` b ON (b.base_id = d.base_id)
			LEFT JOIN `" . DB_PREFIX . "product` p ON (p.product_id = d.product_id)
			ORDER BY d.name ASC, d.design_id ASC
			LIMIT " . max(0, $start) . "," . max(1, $limit));

		return $query->rows;
	}

	/**
	 * @return int
	 */
	public function getTotalDesigns(): int {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "gelato_design`");

		return (int)$query->row['total'];
	}

	/**
	 * @param int $base_id
	 *
	 * @return int  Designs made on this blank product
	 */
	public function getTotalDesignsByBase(int $base_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "gelato_design` WHERE `base_id` = '" . (int)$base_id . "'");

		return (int)$query->row['total'];
	}

	/**
	 * @param int $base_id
	 *
	 * @return array<int, int>  Print areas of the blank product which have something on them in a design
	 */
	public function getUsedAreaIds(int $base_id): array {
		$query = $this->db->query("SELECT DISTINCT e.area_id FROM `" . DB_PREFIX . "gelato_design_element` e INNER JOIN `" . DB_PREFIX . "gelato_design` d ON (d.design_id = e.design_id) WHERE d.base_id = '" . (int)$base_id . "'");

		return array_map('intval', array_column($query->rows, 'area_id'));
	}

	/**
	 * @param int $design_id
	 *
	 * @return array<string, mixed>
	 */
	public function getDesign(int $design_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_design` WHERE `design_id` = '" . (int)$design_id . "'");

		return $query->row;
	}

	/**
	 * @param array<string, mixed> $data  base_id, name, status
	 *
	 * @return int  design_id
	 */
	public function addDesign(array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "gelato_design` SET `base_id` = '" . (int)$data['base_id'] . "', `name` = '" . $this->db->escape((string)$data['name']) . "', `status` = '" . (int)!empty($data['status']) . "', `date_added` = NOW(), `date_modified` = NOW()");

		return (int)$this->db->getLastId();
	}

	/**
	 * Change the name and status of a design, the blank product stays the same.
	 *
	 * @param int                  $design_id
	 * @param array<string, mixed> $data       name, status
	 *
	 * @return void
	 */
	public function editDesign(int $design_id, array $data): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "gelato_design` SET `name` = '" . $this->db->escape((string)$data['name']) . "', `status` = '" . (int)!empty($data['status']) . "', `date_modified` = NOW() WHERE `design_id` = '" . (int)$design_id . "'");
	}

	/**
	 * Delete a design. The shop product and the image files are kept.
	 *
	 * @param int $design_id
	 *
	 * @return void
	 */
	public function deleteDesign(int $design_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_design_element` WHERE `design_id` = '" . (int)$design_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_design` WHERE `design_id` = '" . (int)$design_id . "'");
	}

	/**
	 * @param int $design_id
	 *
	 * @return array<int, array<string, mixed>>  Lowest layer first
	 */
	public function getElements(int $design_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_design_element` WHERE `design_id` = '" . (int)$design_id . "' ORDER BY `sort_order` ASC, `element_id` ASC");

		return $query->rows;
	}

	/**
	 * Save the elements of a design. Existing elements keep their ID, elements not in the list are removed.
	 *
	 * @param int                              $design_id
	 * @param array<int, array<string, mixed>> $elements
	 *
	 * @return void
	 */
	public function saveElements(int $design_id, array $elements): void {
		$existing = array_map('intval', array_column($this->getElements($design_id), 'element_id'));

		$kept = [];

		foreach ($elements as $element) {
			$fields = [
				"`area_id` = '" . (int)$element['area_id'] . "'",
				"`type` = '" . $this->db->escape((string)$element['type']) . "'"
			];

			foreach (['label', 'image', 'default_text', 'font', 'colour', 'align'] as $column) {
				$fields[] = "`" . $column . "` = '" . $this->db->escape((string)($element[$column] ?? '')) . "'";
			}

			foreach (['x', 'y', 'width', 'height'] as $column) {
				$fields[] = "`" . $column . "` = '" . (float)$element[$column] . "'";
			}

			foreach (['max_length', 'customer_text', 'customer_font', 'customer_colour', 'required', 'sort_order'] as $column) {
				$fields[] = "`" . $column . "` = '" . (int)($element[$column] ?? 0) . "'";
			}

			$element_id = (int)($element['element_id'] ?? 0);

			if ($element_id && in_array($element_id, $existing, true) && !in_array($element_id, $kept, true)) {
				$this->db->query("UPDATE `" . DB_PREFIX . "gelato_design_element` SET " . implode(', ', $fields) . " WHERE `element_id` = '" . $element_id . "'");

				$kept[] = $element_id;
			} else {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "gelato_design_element` SET `design_id` = '" . (int)$design_id . "', " . implode(', ', $fields));
			}
		}

		foreach (array_diff($existing, $kept) as $element_id) {
			$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_design_element` WHERE `element_id` = '" . (int)$element_id . "'");
		}
	}

	/**
	 * @param int $design_id
	 * @param int $product_id  Shop product made from the design
	 *
	 * @return void
	 */
	public function setProduct(int $design_id, int $product_id): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "gelato_design` SET `product_id` = '" . (int)$product_id . "', `date_modified` = NOW() WHERE `design_id` = '" . (int)$design_id . "'");
	}

	/**
	 * Remember what a shop product was made from, for its orders.
	 *
	 * @param int $product_id
	 * @param int $design_id
	 * @param int $variant_id  The only variant sold, 0 when the customer chooses
	 */
	public function linkProduct(int $product_id, int $design_id, int $variant_id): void {
		$this->db->query("REPLACE INTO `" . DB_PREFIX . "gelato_product` SET `product_id` = '" . (int)$product_id . "', `design_id` = '" . (int)$design_id . "', `variant_id` = '" . (int)$variant_id . "'");
	}

	/**
	 * @param int $product_id
	 *
	 * @return bool  The shop product still exists
	 */
	public function productExists(int $product_id): bool {
		$query = $this->db->query("SELECT product_id FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product_id . "'");

		return (bool)$query->num_rows;
	}

	/**
	 * The shop option (a drop down list) of a blank product, made earlier and still there.
	 *
	 * @param int $base_id
	 *
	 * @return int  option_id, 0 when there is none
	 */
	public function getOptionId(int $base_id): int {
		$query = $this->db->query("SELECT m.option_id FROM `" . DB_PREFIX . "gelato_option_map` m INNER JOIN `" . DB_PREFIX . "option` o ON (o.option_id = m.option_id) WHERE m.base_id = '" . (int)$base_id . "' LIMIT 1");

		return $query->num_rows ? (int)$query->row['option_id'] : 0;
	}

	/**
	 * The shop option whose value ties a cart line and order to the customer's personalisation,
	 * made when it does not exist yet.
	 *
	 * @param string          $name       HTML encoded
	 * @param array<int, int> $languages  Language IDs
	 *
	 * @return int  option_id
	 */
	public function getPersonalOptionId(string $name, array $languages): int {
		$query = $this->db->query("SELECT m.option_id FROM `" . DB_PREFIX . "gelato_option_map` m INNER JOIN `" . DB_PREFIX . "option` o ON (o.option_id = m.option_id) WHERE m.variant_id = '0' AND m.base_id = '0'");

		if ($query->num_rows) {
			return (int)$query->row['option_id'];
		}

		$this->db->query("INSERT INTO `" . DB_PREFIX . "option` SET `type` = 'text', `sort_order` = '99'");

		$option_id = (int)$this->db->getLastId();

		foreach ($languages as $language_id) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "option_description` SET `option_id` = '" . $option_id . "', `language_id` = '" . (int)$language_id . "', `name` = '" . $this->db->escape($name) . "'");
		}

		$this->db->query("REPLACE INTO `" . DB_PREFIX . "gelato_option_map` SET `variant_id` = '0', `base_id` = '0', `option_id` = '" . $option_id . "', `option_value_id` = '0'");

		return $option_id;
	}

	/**
	 * Give a product the personalisation option, or take it away, as its design asks.
	 *
	 * @param int  $product_id
	 * @param int  $option_id
	 * @param bool $personal
	 *
	 * @return void
	 */
	public function setPersonalOption(int $product_id, int $option_id, bool $personal): void {
		$query = $this->db->query("SELECT `product_option_id` FROM `" . DB_PREFIX . "product_option` WHERE `product_id` = '" . (int)$product_id . "' AND `option_id` = '" . (int)$option_id . "'");

		if ($personal && !$query->num_rows) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "product_option` SET `product_id` = '" . (int)$product_id . "', `option_id` = '" . (int)$option_id . "', `option_value` = '', `required` = '1'");
		} elseif (!$personal && $query->num_rows) {
			$this->db->query("DELETE FROM `" . DB_PREFIX . "product_option` WHERE `product_id` = '" . (int)$product_id . "' AND `option_id` = '" . (int)$option_id . "'");
		}
	}

	/**
	 * @param int    $option_id
	 *
	 * @return string  Name of the option in the admin language
	 */
	public function getOptionName(int $option_id): string {
		$query = $this->db->query("SELECT `name` FROM `" . DB_PREFIX . "option_description` WHERE `option_id` = '" . (int)$option_id . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->num_rows ? (string)$query->row['name'] : '';
	}

	/**
	 * Make a new shop option of the drop down kind.
	 *
	 * @param string          $name       HTML encoded, as posted
	 * @param array<int, int> $languages  Language IDs
	 *
	 * @return int  option_id
	 */
	public function addOption(string $name, array $languages): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "option` SET `type` = 'select', `sort_order` = '0'");

		$option_id = (int)$this->db->getLastId();

		foreach ($languages as $language_id) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "option_description` SET `option_id` = '" . $option_id . "', `language_id` = '" . (int)$language_id . "', `name` = '" . $this->db->escape($name) . "'");
		}

		return $option_id;
	}

	/**
	 * The option value standing for a variant, made when it does not exist yet.
	 *
	 * @param int             $base_id
	 * @param int             $variant_id
	 * @param int             $option_id
	 * @param string          $name        HTML encoded
	 * @param int             $sort_order
	 * @param array<int, int> $languages   Language IDs
	 *
	 * @return int  option_value_id
	 */
	public function getOptionValueId(int $base_id, int $variant_id, int $option_id, string $name, int $sort_order, array $languages): int {
		$query = $this->db->query("SELECT m.option_value_id FROM `" . DB_PREFIX . "gelato_option_map` m INNER JOIN `" . DB_PREFIX . "option_value` v ON (v.option_value_id = m.option_value_id AND v.option_id = m.option_id) WHERE m.variant_id = '" . (int)$variant_id . "' AND m.option_id = '" . (int)$option_id . "'");

		if ($query->num_rows) {
			return (int)$query->row['option_value_id'];
		}

		$this->db->query("INSERT INTO `" . DB_PREFIX . "option_value` SET `option_id` = '" . (int)$option_id . "', `image` = '', `sort_order` = '" . (int)$sort_order . "'");

		$option_value_id = (int)$this->db->getLastId();

		foreach ($languages as $language_id) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "option_value_description` SET `option_value_id` = '" . $option_value_id . "', `language_id` = '" . (int)$language_id . "', `option_id` = '" . (int)$option_id . "', `name` = '" . $this->db->escape($name) . "'");
		}

		$this->db->query("REPLACE INTO `" . DB_PREFIX . "gelato_option_map` SET `variant_id` = '" . (int)$variant_id . "', `base_id` = '" . (int)$base_id . "', `option_id` = '" . (int)$option_id . "', `option_value_id` = '" . $option_value_id . "'");

		return $option_value_id;
	}
}
