<?php
/**
 * Class ControllerModificationGelato
 *
 * Optional modification: Gelato print on demand.
 * Settings, blank products (Gelato product IDs, price checks, print areas) and the install / uninstall of
 * its own database tables. Nothing here depends on the kind of product.
 *
 * Location: admin/controller/modification/gelato.php
 *
 * @package NivoCart
 */
class ControllerModificationGelato extends Controller {
	private array $error = [];
	private string $name = 'gelato';

	/** Most product IDs of one blank product, so the form stays inside the PHP limit of posted fields */
	private const MAX_VARIANTS = 250;

	/**
	 * Blank products list and settings.
	 *
	 * @return void
	 */
	public function index(): void {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		// The tables are created on install, show the install page if one is missing
		if (!$this->model_modification_gelato->tablesExist()) {
			$this->installPage();

			return;
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] === 'POST') && $this->validateSettings()) {
			$api_key = $this->postedKey();

			if (!empty($this->request->post['gelato_api_key_remove'])) {
				$api_key = '';
			} elseif ($api_key === '') {
				$api_key = (string)$this->config->get('gelato_api_key');
			}

			$this->model_setting_setting->editSetting('gelato', [
				'gelato_api_key'             => $api_key,
				'gelato_country'             => $this->posted('gelato_country'),
				'gelato_currency'            => $this->posted('gelato_currency'),
				'gelato_quote_city'          => $this->posted('gelato_quote_city'),
				'gelato_quote_postcode'      => $this->posted('gelato_quote_postcode'),
				'gelato_order_mode'          => $this->posted('gelato_order_mode') === 'order' ? 'order' : 'draft',
				'gelato_retention_unordered' => (int)$this->posted('gelato_retention_unordered'),
				'gelato_retention_delivered' => (int)$this->posted('gelato_retention_delivered')
			]);

			$this->session->data['success'] = $this->language->get('text_success_settings');

			$this->redirect($this->link('modification/gelato'));
		}

		$this->loadTexts([
			'tab_products', 'tab_settings', 'text_info', 'text_settings_info', 'text_no_results', 'text_yes', 'text_no',
			'text_enabled', 'text_disabled', 'text_edit', 'text_confirm_delete', 'text_key_saved', 'text_key_missing',
			'text_draft', 'text_order', 'text_days', 'column_name', 'column_category', 'column_variants', 'column_areas',
			'column_price', 'column_status', 'column_action', 'entry_api_key', 'entry_api_key_remove', 'entry_test',
			'entry_country', 'entry_currency', 'entry_quote_city', 'entry_quote_postcode', 'entry_order_mode',
			'entry_retention_unordered', 'entry_retention_delivered', 'help_api_key', 'help_test', 'help_country',
			'help_currency', 'help_quote_address', 'help_order_mode', 'help_retention_unordered',
			'help_retention_delivered', 'button_add', 'button_delete', 'button_delete_title', 'button_test',
			'button_save', 'button_cancel'
		]);

		$this->flash();

		foreach (['api_key', 'quote_city', 'quote_postcode', 'retention_unordered', 'retention_delivered'] as $key) {
			$this->data['error_' . $key] = $this->error[$key] ?? '';
		}

		$this->data['settings_error'] = !empty($this->error);

		// Settings (posted values win so a failed save keeps what was typed). The API key is never sent back to the page
		foreach (['gelato_country', 'gelato_currency', 'gelato_quote_city', 'gelato_quote_postcode', 'gelato_order_mode', 'gelato_retention_unordered', 'gelato_retention_delivered'] as $key) {
			$this->data[$key] = $this->request->post[$key] ?? (string)$this->config->get($key);
		}

		$saved_key = (string)$this->config->get('gelato_api_key');

		$this->data['has_key'] = ($saved_key !== '');
		$this->data['key_hint'] = ($saved_key !== '') ? substr($saved_key, -4) : '';

		$this->load->model('localisation/country');
		$this->load->model('localisation/currency');

		$this->data['countries'] = $this->model_localisation_country->getCountries();
		$this->data['currencies'] = $this->model_localisation_currency->getCurrencies();

		// Blank products
		$page = max(1, (int)($this->request->get['page'] ?? 1));
		$limit = (int)$this->config->get('config_admin_limit') ?: 20;

		$total = $this->model_modification_gelato->getTotalBases();

		$this->data['bases'] = [];

		foreach ($this->model_modification_gelato->getBases(($page - 1) * $limit, $limit) as $result) {
			$price = '';

			if ($result['variant_ok']) {
				$price = $this->money($result['cost_min']);

				if ((float)$result['cost_max'] > (float)$result['cost_min']) {
					$price .= ' - ' . $this->money($result['cost_max']);
				}

				$price .= ' ' . $result['currency'];
			}

			$this->data['bases'][] = [
				'base_id'  => (int)$result['base_id'],
				'name'     => $result['name'],
				'category' => $result['category'],
				'variants' => sprintf($this->language->get('text_variant_total'), (int)$result['variant_ok'], (int)$result['variant_total']),
				'areas'    => (int)$result['area_total'],
				'price'    => $price,
				'status'   => (int)$result['status'],
				'edit'     => $this->link('modification/gelato/edit', '&base_id=' . (int)$result['base_id'])
			];
		}

		$pagination = new Pagination();
		$pagination->total = $total;
		$pagination->page = $page;
		$pagination->limit = $limit;
		$pagination->text = $this->language->get('text_pagination');
		$pagination->url = $this->link('modification/gelato', '&page={page}');

		$this->data['pagination'] = $pagination->render();

		$this->data['action'] = $this->link('modification/gelato');
		$this->data['add'] = $this->link('modification/gelato/add');
		$this->data['delete'] = $this->link('modification/gelato/delete');
		$this->data['cancel'] = $this->link('extension/modification');
		$this->data['token'] = $this->session->data['token'];

		$this->output('modification/gelato.tpl');
	}

	/**
	 * New blank product.
	 *
	 * @return void
	 */
	public function add(): void {
		$this->form(0);
	}

	/**
	 * Change a blank product.
	 *
	 * @return void
	 */
	public function edit(): void {
		$base_id = (int)($this->request->get['base_id'] ?? 0);

		if (!$base_id) {
			$this->redirect($this->link('modification/gelato'));
		}

		$this->form($base_id);
	}

	/**
	 * Delete the ticked blank products.
	 *
	 * @return void
	 */
	public function delete(): void {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		if ($this->request->server['REQUEST_METHOD'] === 'POST') {
			if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
				$this->session->data['error'] = $this->language->get('error_permission');
			} elseif (!empty($this->request->post['selected']) && is_array($this->request->post['selected'])) {
				foreach ($this->request->post['selected'] as $base_id) {
					$this->model_modification_gelato->deleteBase((int)$base_id);
				}

				$this->session->data['success'] = $this->language->get('text_success_delete');
			}
		}

		$this->redirect($this->link('modification/gelato'));
	}

	/**
	 * Ajax: test the connection with the typed API key, or the saved one.
	 *
	 * @return void
	 */
	public function test(): void {
		$this->language->load('modification/' . $this->name);

		$json = [];

		if (($this->request->server['REQUEST_METHOD'] !== 'POST') || !$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$api_key = $this->postedKey();

			if ($api_key === '') {
				$api_key = (string)$this->config->get('gelato_api_key');
			}

			if ($api_key === '') {
				$json['error'] = $this->language->get('error_no_key');
			} elseif (!$this->isKey($api_key)) {
				$json['error'] = $this->language->get('error_api_key');
			} else {
				try {
					$catalogs = $this->client($api_key)->getCatalogs();

					$json['success'] = sprintf($this->language->get('text_test_success'), count($catalogs));
				} catch (\Exception $e) {
					$json['error'] = $this->apiError($e);
				}
			}
		}

		$this->json($json);
	}

	/**
	 * Ajax: check one product ID with Gelato (product details, then a price and delivery quote).
	 *
	 * @return void
	 */
	public function check(): void {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		if (($this->request->server['REQUEST_METHOD'] !== 'POST') || !$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$this->json(['error' => $this->language->get('error_permission')]);

			return;
		}

		$variant = $this->model_modification_gelato->getVariant((int)($this->request->post['variant_id'] ?? 0));

		if (!$variant) {
			$this->json(['error' => $this->language->get('error_variant')]);

			return;
		}

		if ((string)$this->config->get('gelato_api_key') === '') {
			$this->json(['error' => $this->language->get('error_no_key'), 'stop' => true]);

			return;
		}

		$error = '';
		$stop = false;

		try {
			$client = $this->client((string)$this->config->get('gelato_api_key'));
		} catch (\Exception $e) {
			$this->json(['error' => $e->getMessage(), 'stop' => true]);

			return;
		}

		$country = (string)$this->config->get('gelato_country') ?: 'GB';
		$currency = (string)$this->config->get('gelato_currency') ?: 'GBP';

		$data = [];

		// Product details
		try {
			$product = $client->getProduct($variant['product_uid']);

			$attributes = [];

			foreach ((array)($product['attributes'] ?? []) as $key => $value) {
				if (is_scalar($value)) {
					$attributes[(string)$key] = (string)$value;
				}
			}

			$data['attributes'] = json_encode($attributes);
			$data['weight'] = (float)($product['weight']['value'] ?? 0);
			$data['weight_unit'] = mb_substr((string)($product['weight']['measureUnit'] ?? ''), 0, 16, 'UTF-8');
			$data['supported'] = in_array($country, (array)($product['supportedCountries'] ?? []), true) ? 1 : 0;

			if ($variant['label'] === '') {
				$data['label'] = $this->autoLabel($attributes);
			}
		} catch (\Exception $e) {
			if (in_array((int)$e->getCode(), [400, 404], true)) {
				$data = $this->noPrice('error', $this->language->get('error_not_found'), $country);
			} else {
				$error = $this->apiError($e);
				$stop = in_array((int)$e->getCode(), [401, 403], true);
			}
		}

		// Price and delivery for the destination country. The quote decides whether the product can be sent there
		if (!$error && !isset($data['check_status'])) {
			try {
				$quote = $client->quoteProduct($variant['product_uid'], [
					'country'      => $country,
					'firstName'    => 'Quote',
					'lastName'     => 'Check',
					'addressLine1' => '1 High Street',
					'city'         => $this->decode((string)$this->config->get('gelato_quote_city')) ?: 'London',
					'postCode'     => $this->decode((string)$this->config->get('gelato_quote_postcode')) ?: 'SW1A 1AA',
					'email'        => (string)$this->config->get('config_email')
				], $currency);

				$data['check_status'] = 'ok';
				$data['message'] = ($quote['shipping'] === null) ? $this->language->get('text_no_delivery') : '';
				$data['cost'] = $quote['price'];
				$data['currency'] = mb_substr($quote['currency'], 0, 3, 'UTF-8');
				$data['shipping'] = $quote['shipping'];
				$data['shipping_method'] = mb_substr($quote['shipping_method'], 0, 255, 'UTF-8');
				$data['days_min'] = $quote['days_min'];
				$data['days_max'] = $quote['days_max'];
				$data['fulfilment_country'] = mb_substr($quote['fulfilment_country'], 0, 2, 'UTF-8');
				$data['quote_country'] = $country;
			} catch (\Exception $e) {
				if (in_array((int)$e->getCode(), [400, 404, 422], true)) {
					$data = array_merge($data, $this->noPrice('unavailable', $e->getMessage(), $country));
				} else {
					$error = $this->apiError($e);
					$stop = in_array((int)$e->getCode(), [401, 403], true);
				}
			}
		}

		// A connection problem leaves the last result as it was
		if ($data) {
			$this->model_modification_gelato->saveCheck((int)$variant['variant_id'], $data);
		}

		$json = ['row' => $this->variantRow($this->model_modification_gelato->getVariant((int)$variant['variant_id']))];

		$json['row']['label'] = $this->decode($json['row']['label']);

		if ($error) {
			$json['error'] = $error;
			$json['stop'] = $stop;
		}

		$this->json($json);
	}

	/**
	 * Called by Extensions > Modifications when the modification is installed.
	 *
	 * @return void
	 */
	public function install(): void {
		if (!$this->user->hasPermission('modify', 'extension/modification')) {
			return;
		}

		$this->load->model('modification/gelato');

		$this->model_modification_gelato->install();
	}

	/**
	 * Called by Extensions > Modifications when the modification is uninstalled.
	 * The settings (group "gelato") are removed by the Modifications page itself.
	 *
	 * @return void
	 */
	public function uninstall(): void {
		if (!$this->user->hasPermission('modify', 'extension/modification')) {
			return;
		}

		$this->load->model('modification/gelato');

		$this->model_modification_gelato->uninstall();
	}

	/**
	 * Install page button: create the missing tables and open the modification.
	 *
	 * @return void
	 */
	public function setup(): void {
		$this->language->load('modification/' . $this->name);

		if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$this->session->data['error'] = $this->language->get('error_permission');

			$this->redirect($this->link('extension/modification'));
		}

		$this->load->model('modification/gelato');

		$this->model_modification_gelato->install();

		$this->redirect($this->link('modification/gelato'));
	}

	/**
	 * Add and edit page of a blank product.
	 *
	 * @param int $base_id  0 for a new one
	 *
	 * @return void
	 */
	private function form(int $base_id): void {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		if (!$this->model_modification_gelato->tablesExist()) {
			$this->redirect($this->link('modification/gelato'));
		}

		$base = [];
		$variants = [];

		if ($base_id) {
			$base = $this->model_modification_gelato->getBase($base_id);

			if (!$base) {
				$this->redirect($this->link('modification/gelato'));
			}

			$variants = $this->model_modification_gelato->getVariants($base_id);
		}

		$this->document->setTitle($this->language->get('heading_title'));

		if (($this->request->server['REQUEST_METHOD'] === 'POST') && $this->validateForm($variants)) {
			$data = [
				'name'     => $this->posted('name'),
				'category' => $this->posted('category'),
				'note'     => $this->posted('note'),
				'status'   => (int)$this->posted('status')
			];

			if ($base_id) {
				$this->model_modification_gelato->editBase($base_id, $data);
			} else {
				$base_id = $this->model_modification_gelato->addBase($data);
			}

			$sort_order = 0;

			foreach ($variants as $variant) {
				$row = $this->request->post['variant'][$variant['variant_id']] ?? null;

				if (!is_array($row)) {
					continue;
				}

				if (!empty($row['remove'])) {
					$this->model_modification_gelato->deleteVariant($base_id, (int)$variant['variant_id']);

					continue;
				}

				$sort_order = max($sort_order, (int)($row['sort_order'] ?? 0));

				$this->model_modification_gelato->editVariant($base_id, (int)$variant['variant_id'], mb_substr(trim((string)($row['label'] ?? '')), 0, 255, 'UTF-8'), (int)($row['sort_order'] ?? 0));
			}

			foreach ($this->newUids() as $product_uid) {
				$this->model_modification_gelato->addVariant($base_id, $product_uid, ++$sort_order);
			}

			$this->model_modification_gelato->saveAreas($base_id, $this->postedAreas());

			$this->session->data['success'] = $this->language->get('text_success');

			if (!empty($this->request->post['apply'])) {
				$this->redirect($this->link('modification/gelato/edit', '&base_id=' . $base_id));
			}

			$this->redirect($this->link('modification/gelato'));
		}

		$this->loadTexts([
			'tab_general', 'tab_variants', 'tab_areas', 'text_add', 'text_edit_base', 'text_yes', 'text_no',
			'text_all_variants', 'text_variants_info', 'text_areas_info', 'text_no_variants', 'text_no_areas',
			'text_confirm_check_all', 'text_checking', 'text_save_first', 'text_very_large', 'column_label', 'column_product_uid',
			'column_sort', 'column_check', 'column_price', 'column_delivery', 'column_remove', 'column_action',
			'column_area_name', 'column_file_type', 'column_variant', 'column_width', 'column_height', 'column_bleed',
			'column_dpi', 'column_pixels', 'entry_name', 'entry_category', 'entry_note', 'entry_status',
			'entry_new_uids', 'help_name', 'help_category', 'help_note', 'help_status', 'help_new_uids',
			'button_check', 'button_check_all', 'button_check_title', 'button_add_area', 'button_remove',
			'button_save', 'button_apply', 'button_cancel'
		]);

		$this->flash();

		$this->data['error_name'] = $this->error['name'] ?? '';
		$this->data['error_category'] = $this->error['category'] ?? '';
		$this->data['error_new_uids'] = $this->error['new_uids'] ?? '';
		$this->data['error_areas'] = $this->error['areas'] ?? [];

		// Tab to open when a save failed
		$this->data['error_tab'] = '';

		if (isset($this->error['areas'])) {
			$this->data['error_tab'] = '#tab-areas';
		}

		if (isset($this->error['new_uids'])) {
			$this->data['error_tab'] = '#tab-variants';
		}

		if (isset($this->error['name']) || isset($this->error['category'])) {
			$this->data['error_tab'] = '#tab-general';
		}

		$posted = ($this->request->server['REQUEST_METHOD'] === 'POST');

		foreach (['name' => '', 'category' => '', 'note' => '', 'status' => '1'] as $key => $default) {
			$this->data[$key] = $posted ? $this->posted($key) : (string)($base[$key] ?? $default);
		}

		$this->data['new_uids'] = $posted ? (string)($this->request->post['new_uids'] ?? '') : '';

		$this->data['variants'] = [];

		foreach ($variants as $variant) {
			$row = $this->variantRow($variant);
			$typed = $this->request->post['variant'][$variant['variant_id']] ?? null;

			if ($posted && is_array($typed)) {
				$row['label'] = (string)($typed['label'] ?? '');
				$row['sort_order'] = (int)($typed['sort_order'] ?? 0);
				$row['remove'] = !empty($typed['remove']);
			}

			$this->data['variants'][] = $row;
		}

		$this->data['areas'] = [];

		$areas = $posted ? $this->postedAreas() : ($base_id ? $this->model_modification_gelato->getAreas($base_id) : []);

		foreach ($areas as $area) {
			$this->data['areas'][] = [
				'area_id'    => (int)($area['area_id'] ?? 0),
				'variant_id' => (int)($area['variant_id'] ?? 0),
				'name'       => (string)$area['name'],
				'file_type'  => (string)$area['file_type'],
				'width_mm'   => $this->trimNumber((string)$area['width_mm']),
				'height_mm'  => $this->trimNumber((string)$area['height_mm']),
				'bleed_mm'   => $this->trimNumber((string)$area['bleed_mm']),
				'dpi'        => (string)$area['dpi'],
				'sort_order' => (int)$area['sort_order']
			];
		}

		$this->data['form_title'] = $base_id ? $this->language->get('text_edit_base') : $this->language->get('text_add');

		$this->data['action'] = $base_id ? $this->link('modification/gelato/edit', '&base_id=' . $base_id) : $this->link('modification/gelato/add');
		$this->data['cancel'] = $this->link('modification/gelato');
		$this->data['token'] = $this->session->data['token'];

		$this->output('modification/gelato_base.tpl');
	}

	/**
	 * @return bool
	 */
	private function validateSettings(): bool {
		if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		$api_key = $this->postedKey();

		if (($api_key !== '') && !$this->isKey($api_key)) {
			$this->error['api_key'] = $this->language->get('error_api_key');
		}

		if (!preg_match('/^[A-Z]{2}$/', $this->posted('gelato_country')) || !preg_match('/^[A-Z]{3}$/', $this->posted('gelato_currency'))) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		if ($this->posted('gelato_quote_city') === '') {
			$this->error['quote_city'] = $this->language->get('error_quote_city');
		}

		if ($this->posted('gelato_quote_postcode') === '') {
			$this->error['quote_postcode'] = $this->language->get('error_quote_postcode');
		}

		foreach (['retention_unordered', 'retention_delivered'] as $key) {
			$days = $this->posted('gelato_' . $key);

			if (!ctype_digit($days) || ((int)$days < 1) || ((int)$days > 730)) {
				$this->error[$key] = $this->language->get('error_retention');
			}
		}

		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		return empty($this->error);
	}

	/**
	 * @param array<int, array<string, mixed>> $variants  Variants already saved
	 *
	 * @return bool
	 */
	private function validateForm(array $variants): bool {
		if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		$name = $this->posted('name');

		if (($name === '') || (mb_strlen($name, 'UTF-8') > 255)) {
			$this->error['name'] = $this->language->get('error_name');
		}

		if (mb_strlen($this->posted('category'), 'UTF-8') > 128) {
			$this->error['category'] = $this->language->get('error_category');
		}

		// Product IDs
		$new_uids = $this->newUids();

		$invalid = [];

		foreach ($new_uids as $product_uid) {
			if (!preg_match('/^[A-Za-z0-9_\-\.]{3,255}$/', $product_uid)) {
				$invalid[] = $product_uid;
			}
		}

		$remaining = [];

		foreach ($variants as $variant) {
			if (empty($this->request->post['variant'][$variant['variant_id']]['remove'])) {
				$remaining[] = $variant['product_uid'];
			}
		}

		if ($invalid) {
			$this->error['new_uids'] = sprintf($this->language->get('error_uid'), implode(', ', array_slice($invalid, 0, 3)));
		} elseif (count(array_unique(array_merge($remaining, $new_uids))) > self::MAX_VARIANTS) {
			$this->error['new_uids'] = sprintf($this->language->get('error_max_variants'), self::MAX_VARIANTS);
		}

		// Print areas
		foreach ($this->postedAreas() as $row => $area) {
			$message = '';

			if (($area['name'] === '') || (mb_strlen($area['name'], 'UTF-8') > 128)) {
				$message = $this->language->get('error_area_name');
			} elseif (!preg_match('/^[a-z0-9_\-]{1,32}$/', $area['file_type'])) {
				$message = $this->language->get('error_file_type');
			} elseif (!$this->between($area['width_mm'], 10, 3000) || !$this->between($area['height_mm'], 10, 3000)) {
				$message = $this->language->get('error_size');
			} elseif (!$this->between($area['bleed_mm'], 0, 100)) {
				$message = $this->language->get('error_bleed');
			} elseif (!ctype_digit($area['dpi']) || !$this->between($area['dpi'], 72, 600)) {
				$message = $this->language->get('error_dpi');
			}

			if ($message) {
				$this->error['areas'][$row] = $message;
			}
		}

		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		return empty($this->error);
	}

	/**
	 * Product IDs typed in the "add" box, one per line (commas and spaces work too).
	 *
	 * @return array<int, string>
	 */
	private function newUids(): array {
		$list = preg_split('/[\s,;]+/', (string)($this->request->post['new_uids'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);

		return array_values(array_unique($list ?: []));
	}

	/**
	 * Print area rows of the form, in the order they were posted.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function postedAreas(): array {
		$areas = [];

		foreach ((array)($this->request->post['area'] ?? []) as $area) {
			if (!is_array($area)) {
				continue;
			}

			$bleed = str_replace(',', '.', trim((string)($area['bleed_mm'] ?? '')));

			$areas[] = [
				'area_id'    => (int)($area['area_id'] ?? 0),
				'variant_id' => (int)($area['variant_id'] ?? 0),
				'name'       => trim((string)($area['name'] ?? '')),
				'file_type'  => strtolower(trim((string)($area['file_type'] ?? ''))),
				'width_mm'   => str_replace(',', '.', trim((string)($area['width_mm'] ?? ''))),
				'height_mm'  => str_replace(',', '.', trim((string)($area['height_mm'] ?? ''))),
				'bleed_mm'   => ($bleed === '') ? '0' : $bleed,
				'dpi'        => trim((string)($area['dpi'] ?? '')),
				'sort_order' => (int)($area['sort_order'] ?? 0)
			];
		}

		return $areas;
	}

	/**
	 * One variant prepared for the page and for the Ajax answer. Everything which came from Gelato is escaped here.
	 *
	 * @param array<string, mixed> $variant
	 *
	 * @return array<string, mixed>
	 */
	private function variantRow(array $variant): array {
		$status = (string)$variant['check_status'];

		if (!in_array($status, ['ok', 'unavailable', 'error'], true)) {
			$status = 'unchecked';
		}

		$price = '';
		$delivery = '';

		if ($status === 'ok') {
			$price = $this->money($variant['cost']) . ' ' . $variant['currency'];

			if ($variant['shipping'] !== null) {
				$delivery = $this->money($variant['shipping']) . ' ' . $variant['currency'];

				if ($variant['days_max']) {
					$delivery .= ' (' . sprintf($this->language->get('text_days'), (int)$variant['days_min'], (int)$variant['days_max']) . ')';
				}
			}
		}

		$details = [];

		$attributes = json_decode((string)$variant['attributes'], true);

		if (is_array($attributes)) {
			foreach ($attributes as $key => $value) {
				if (!in_array($key, ['ProductStatus', 'State'], true)) {
					$details[] = $key . ': ' . $value;
				}
			}
		}

		if ((float)$variant['weight'] > 0) {
			$details[] = sprintf($this->language->get('text_weight'), $this->trimNumber((string)$variant['weight']), $variant['weight_unit']);
		}

		$notes = [];

		if ($variant['message'] !== '') {
			$notes[] = $variant['message'];
		}

		if ($status === 'ok' && $variant['fulfilment_country'] !== '') {
			$notes[] = sprintf($this->language->get('text_made_in'), $variant['fulfilment_country']);
		}

		if ($variant['date_checked']) {
			$notes[] = sprintf($this->language->get('text_checked'), date('Y-m-d H:i', strtotime($variant['date_checked'])), $variant['quote_country']);
		}

		return [
			'variant_id'  => (int)$variant['variant_id'],
			'product_uid' => htmlspecialchars((string)$variant['product_uid'], ENT_QUOTES, 'UTF-8'),
			'label'       => (string)$variant['label'],
			'sort_order'  => (int)$variant['sort_order'],
			'remove'      => false,
			'status'      => $status,
			'status_text' => $this->language->get('text_status_' . $status),
			'price'       => htmlspecialchars($price, ENT_QUOTES, 'UTF-8'),
			'delivery'    => htmlspecialchars($delivery, ENT_QUOTES, 'UTF-8'),
			'details'     => htmlspecialchars(implode(', ', $details), ENT_QUOTES, 'UTF-8'),
			'notes'       => htmlspecialchars(implode(' · ', $notes), ENT_QUOTES, 'UTF-8')
		];
	}

	/**
	 * Fields saved when a product ID has no price.
	 *
	 * @param string $status
	 * @param string $message
	 * @param string $country
	 *
	 * @return array<string, mixed>
	 */
	private function noPrice(string $status, string $message, string $country): array {
		return [
			'check_status'       => $status,
			'message'            => mb_substr($message, 0, 255, 'UTF-8'),
			'cost'               => 0,
			'shipping'           => null,
			'shipping_method'    => '',
			'days_min'           => 0,
			'days_max'           => 0,
			'currency'           => '',
			'fulfilment_country' => '',
			'quote_country'      => $country
		];
	}

	/**
	 * First label of a variant, made from its size, colour and material when Gelato names them.
	 * Works for any kind of product, the label can be changed afterwards.
	 *
	 * @param array<string, string> $attributes
	 *
	 * @return string
	 */
	private function autoLabel(array $attributes): string {
		unset($attributes['ProductStatus'], $attributes['State'], $attributes['ColorType']);

		$main = array_filter($attributes, fn($key) => (bool)preg_match('/(size|color|colour|material)$/i', (string)$key), ARRAY_FILTER_USE_KEY);

		$values = array_map(fn($value) => ucwords(str_replace(['-', '_'], ' ', $value)), array_values($main ?: $attributes));

		return mb_substr(htmlspecialchars(implode(' / ', array_filter($values)), ENT_QUOTES, 'UTF-8'), 0, 255, 'UTF-8');
	}

	/**
	 * Readable message for a failed call to Gelato.
	 *
	 * @param \Exception $e
	 *
	 * @return string
	 */
	private function apiError(\Exception $e): string {
		if (in_array((int)$e->getCode(), [401, 403], true)) {
			return $this->language->get('error_key_refused');
		}

		return $e->getMessage();
	}

	private function client(string $api_key): Gelato {
		require_once DIR_SYSTEM . 'dropship/gelato.php';

		return new Gelato($api_key);
	}

	/**
	 * API key typed in the settings, exactly as typed.
	 *
	 * @return string
	 */
	private function postedKey(): string {
		return trim($this->decode((string)($this->request->post['gelato_api_key'] ?? '')));
	}

	private function isKey(string $api_key): bool {
		return (bool)preg_match('/^[\x21-\x7E]{10,255}$/', $api_key);
	}

	private function posted(string $key): string {
		$value = $this->request->post[$key] ?? '';

		return is_string($value) ? trim($value) : '';
	}

	private function decode(string $value): string {
		return html_entity_decode($value, ENT_QUOTES, 'UTF-8');
	}

	private function between(string $value, float $min, float $max): bool {
		return is_numeric($value) && ((float)$value >= $min) && ((float)$value <= $max);
	}

	private function money($value): string {
		return number_format((float)$value, 2, '.', '');
	}

	/**
	 * 200.00 is shown as 200, 3.50 as 3.5.
	 */
	private function trimNumber(string $value): string {
		return (strpos($value, '.') !== false) ? rtrim(rtrim($value, '0'), '.') : $value;
	}

	private function link(string $route, string $args = ''): string {
		return $this->url->link($route, 'token=' . $this->session->data['token'] . $args, 'SSL');
	}

	/**
	 * @param array<int, string> $keys
	 */
	private function loadTexts(array $keys): void {
		$this->data['heading_title'] = $this->language->get('heading_title');

		foreach ($keys as $key) {
			$this->data[$key] = $this->language->get($key);
		}
	}

	/**
	 * Warning and success messages of the page, and the breadcrumbs.
	 */
	private function flash(): void {
		$this->data['error_warning'] = $this->error['warning'] ?? '';

		if (isset($this->session->data['error'])) {
			$this->data['error_warning'] = $this->session->data['error'];

			unset($this->session->data['error']);
		}

		$this->data['success'] = $this->session->data['success'] ?? '';

		unset($this->session->data['success']);

		$this->data['breadcrumbs'] = $this->breadcrumbs();
	}

	private function installPage(): void {
		$this->document->setTitle($this->language->get('heading_title'));

		$this->loadTexts(['text_install_message', 'text_install_btn']);

		$this->data['install_url'] = $this->link('modification/gelato/setup');
		$this->data['breadcrumbs'] = $this->breadcrumbs();

		$this->output('modification/gelato_install.tpl');
	}

	private function output(string $template): void {
		$this->template = $template;
		$this->children = [
			'common/header',
			'common/footer'
		];

		$this->response->setOutput($this->render());
	}

	/**
	 * @param array<string, mixed> $json
	 */
	private function json(array $json): void {
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function breadcrumbs(): array {
		return [
			[
				'text'      => $this->language->get('text_home'),
				'href'      => $this->link('common/home'),
				'separator' => false
			],
			[
				'text'      => $this->language->get('text_modification'),
				'href'      => $this->link('extension/modification'),
				'separator' => ' :: '
			],
			[
				'text'      => $this->language->get('heading_title'),
				'href'      => $this->link('modification/gelato'),
				'separator' => ' :: '
			]
		];
	}
}
