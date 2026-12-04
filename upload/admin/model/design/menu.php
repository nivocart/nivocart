<?php
/**
 * Class ModelDesignMenu
 *
 * @package NivoCart
 */
class ModelDesignMenu extends Model {
	/**
	 * Functions Add, Edit, Delete, Get
	 */
	public function addMenu(array $data = []): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "menu` SET title = '" . $this->db->escape($data['title']) . "', status = '1'");

		$menu_id = $this->db->getLastId();

		// Save and Continue
		$this->session->data['new_menu_id'] = $menu_id;

		if (isset($data['menu_store'])) {
			foreach ($data['menu_store'] as $store_id) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "menu_to_store` SET menu_id = '" . (int)$menu_id . "', store_id = '" . (int)$store_id . "'");
			}
		}

		$this->cache->delete('store');
		$this->cache->delete('menu_items');
	}

	public function editMenu(int $menu_id, array $data = []): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "menu` SET title = '" . $this->db->escape($data['title']) . "', status = '" . (int)$data['status'] . "' WHERE menu_id = '" . (int)$menu_id . "'");

		$this->db->query("DELETE FROM `" . DB_PREFIX . "menu_to_store` WHERE menu_id = '" . (int)$menu_id . "'");

		if (isset($data['menu_store'])) {
			foreach ($data['menu_store'] as $store_id) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "menu_to_store` SET menu_id = '" . (int)$menu_id . "', store_id = '" . (int)$store_id . "'");
			}
		}

		$this->cache->delete('store');
		$this->cache->delete('menu_items');
	}

	public function deleteMenu(int $menu_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "menu` WHERE menu_id = '" . (int)$menu_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "menu_item` WHERE menu_id = '" . (int)$menu_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "menu_item_description` WHERE menu_id = '" . (int)$menu_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "menu_to_store` WHERE menu_id = '" . (int)$menu_id . "'");

		$this->cache->delete('store');
		$this->cache->delete('menu_items');
	}

	public function getMenu(int $menu_id) {
		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "menu` WHERE menu_id = '" . (int)$menu_id . "'");

		return $query->row;
	}

	public function getMenuTitle(int $menu_id) {
		$query = $this->db->query("SELECT `title` FROM `" . DB_PREFIX . "menu` WHERE menu_id = '" . (int)$menu_id . "'");

		return $query->row['title'];
	}

	public function getMenus(array $data = []) {
		$menu_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "menu` ORDER BY menu_id ASC");

		foreach ($query->rows as $result) {
			$menu_data[] = [
				'menu_id' => $result['menu_id'],
				'title'   => $result['title'],
				'status'  => $result['status']
			];
		}

		if ($menu_data) {
			return $menu_data;
		} else {
			return false;
		}
	}

	public function getMenuStores(int $menu_id): array {
		$menu_store_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "menu_to_store` WHERE menu_id = '" . (int)$menu_id . "'");

		foreach ($query->rows as $result) {
			$menu_store_data[] = $result['store_id'];
		}

		return $menu_store_data;
	}

	public function getTotalMenus(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "menu`");

		return $query->row['total'];
	}
}
