<?php
/**
 * Class ControllerModificationGelato
 *
 * Optional modification: Gelato print on demand.
 * Settings, blank products (Gelato product IDs, price checks, print areas), designs (artwork, text and photo
 * places, proofs, shop products) and the install / uninstall of its own database tables.
 * Nothing here depends on the kind of product.
 *
 * Location: admin/controller/modification/gelato.php
 *
 * @package NivoCart
 */
class ControllerModificationGelato extends Controller {
	/** Where the shop owner signs in to Gelato */
	private const DASHBOARD_URL = 'https://dashboard.gelato.com/home/dashboard';

	private array $error = [];
	private string $name = 'gelato';

	/** Most product IDs of one blank product, so the form stays inside the PHP limit of posted fields */
	private const MAX_VARIANTS = 250;

	/**
	 * Blank products list, designs list and settings.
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
				'gelato_retention_delivered' => (int)$this->posted('gelato_retention_delivered'),
				'gelato_cancel_statuses'     => $this->postedStatuses(),
				'gelato_webhook_key'         => $this->model_modification_gelato->webhookKey()
			]);

			$this->session->data['success'] = $this->language->get('text_success_settings');

			$this->redirect($this->link('modification/gelato'));
		}

		$this->load->model('modification/gelato_design');

		$this->loadTexts([
			'tab_products', 'tab_designs', 'tab_settings', 'text_designs_info', 'text_no_designs', 'text_example_info',
			'text_confirm_delete_design', 'text_select', 'text_not_made', 'column_blank', 'column_elements',
			'column_product', 'button_add_design', 'button_example', 'button_delete_design_title', 'text_info', 'text_settings_info', 'text_no_results', 'text_yes', 'text_no',
			'text_enabled', 'text_disabled', 'text_edit', 'text_confirm_delete', 'text_key_saved', 'text_key_missing',
			'text_draft', 'text_order', 'text_days', 'column_name', 'column_category', 'column_variants', 'column_areas',
			'column_price', 'column_status', 'column_action', 'entry_api_key', 'entry_api_key_remove', 'entry_test',
			'entry_country', 'entry_currency', 'entry_quote_city', 'entry_quote_postcode', 'entry_order_mode',
			'entry_retention_unordered', 'entry_retention_delivered', 'help_api_key', 'help_test', 'help_country',
			'help_currency', 'help_quote_address', 'help_order_mode', 'help_retention_unordered',
			'help_retention_delivered', 'entry_cancel_statuses', 'help_cancel_statuses', 'button_add', 'button_delete', 'button_delete_title', 'button_test',
			'button_save', 'button_cancel', 'tab_personal', 'text_personal_info', 'text_no_personalisations',
			'text_not_ordered', 'text_cleanup', 'text_cleanup_last', 'column_reference', 'column_date',
			'column_summary', 'column_order', 'column_shop_product', 'text_view',
			'tab_orders', 'text_orders_info', 'text_no_orders', 'column_customer', 'column_total', 'column_order_status',
			'column_gelato_status', 'entry_webhook', 'help_webhook', 'entry_webhook_key', 'help_webhook_key', 'button_dashboard',
			'entry_probe', 'entry_probe_product', 'entry_probe_template', 'help_probe', 'button_probe', 'text_probe_found',
			'text_probe_none', 'text_probe_raw'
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

		// Order statuses which end an order as cancelled, the completed one has its own rule
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		$this->load->model('localisation/order_status');

		$this->data['order_statuses'] = [];

		foreach ($this->model_localisation_order_status->getOrderStatuses() as $result) {
			if ((int)$result['order_status_id'] !== (int)$this->config->get('config_complete_status_id')) {
				$this->data['order_statuses'][] = [
					'order_status_id' => (int)$result['order_status_id'],
					'name'            => $result['name']
				];
			}
		}

		if ($this->request->server['REQUEST_METHOD'] === 'POST') {
			$this->data['cancel_statuses'] = $this->postedStatuses();
		} else {
			$this->data['cancel_statuses'] = GelatoRender::cancelledStatuses($this->db, $this->config->get('gelato_cancel_statuses'));
		}

		$saved_key = (string)$this->config->get('gelato_api_key');

		$this->data['has_key'] = ($saved_key !== '');
		$this->data['key_hint'] = ($saved_key !== '') ? substr($saved_key, -4) : '';

		$this->load->model('localisation/country');
		$this->load->model('localisation/currency');

		// Gelato only knows a country by its two letter code. England, Scotland and so on share the code GB, and
		// the list would mark all of them as chosen, so only one entry is kept per code: the plain country name
		$this->data['countries'] = [];

		foreach ($this->model_localisation_country->getCountries() as $country) {
			$code = (string)$country['iso_code_2'];

			if ($code === '') {
				continue;
			}

			if (!isset($this->data['countries'][$code]) || (!str_contains((string)$country['name'], ' (') && str_contains((string)$this->data['countries'][$code]['name'], ' ('))) {
				$this->data['countries'][$code] = $country;
			}
		}

		$this->data['countries'] = array_values($this->data['countries']);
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

		// Designs
		$design_page = max(1, (int)($this->request->get['dpage'] ?? 1));

		$this->data['designs'] = [];

		foreach ($this->model_modification_gelato_design->getDesigns(($design_page - 1) * $limit, $limit) as $result) {
			$product = '';
			$product_url = '';

			if ($result['shop_product_id']) {
				$product = $result['product_status'] ? $this->language->get('text_enabled') : $this->language->get('text_disabled');
				$product_url = $this->link('catalog/product/update', '&product_id=' . (int)$result['shop_product_id']);
			}

			$this->data['designs'][] = [
				'design_id'      => (int)$result['design_id'],
				'name'           => $result['name'],
				'blank'          => $result['base_name'],
				'elements'       => (int)$result['element_total'],
				'product'        => $product,
				'product_status' => (int)$result['product_status'],
				'product_url'    => $product_url,
				'status'         => (int)$result['status'],
				'edit'           => $this->link('modification/gelato/designEdit', '&design_id=' . (int)$result['design_id'])
			];
		}

		$design_pagination = new Pagination();
		$design_pagination->total = $this->model_modification_gelato_design->getTotalDesigns();
		$design_pagination->page = $design_page;
		$design_pagination->limit = $limit;
		$design_pagination->text = $this->language->get('text_pagination');
		$design_pagination->url = $this->link('modification/gelato', '&tab=designs&dpage={page}');

		$this->data['design_pagination'] = $design_pagination->render();

		// What customers personalised
		$personal_page = max(1, (int)($this->request->get['ppage'] ?? 1));

		$this->data['personalisations'] = [];

		foreach ($this->model_modification_gelato->getPersonalisations(($personal_page - 1) * $limit, $limit) as $result) {
			$this->data['personalisations'][] = [
				'ref'       => $result['ref'],
				'date'      => date($this->language->get('date_format_short'), strtotime((string)$result['date_added'])),
				'product'   => (string)$result['product_name'],
				'summary'   => htmlspecialchars((string)$result['summary'], ENT_QUOTES, 'UTF-8'),
				'order_id'  => (int)$result['order_id'],
				'order_url' => $result['order_id'] ? $this->link('sale/order/info', '&order_id=' . (int)$result['order_id']) : '',
				'view'      => $this->link('modification/gelato/personal', '&personalisation_id=' . (int)$result['personalisation_id'])
			];
		}

		$personal_pagination = new Pagination();
		$personal_pagination->total = $this->model_modification_gelato->getTotalPersonalisations();
		$personal_pagination->page = $personal_page;
		$personal_pagination->limit = $limit;
		$personal_pagination->text = $this->language->get('text_pagination');
		$personal_pagination->url = $this->link('modification/gelato', '&tab=personal&ppage={page}');

		$this->data['personal_pagination'] = $personal_pagination->render();

		$last = $this->model_modification_gelato->getLastCleanUp();

		$this->data['last_cleanup'] = $last ? $last['date_added'] . ' - ' . htmlspecialchars((string)$last['message'], ENT_QUOTES, 'UTF-8') : $this->language->get('text_cleanup_never');
		$this->data['cron_command'] = htmlspecialchars('/usr/bin/php ' . str_replace('\\', '/', dirname(DIR_SYSTEM)) . '/cron_gelato.php', ENT_QUOTES, 'UTF-8');
		$this->data['open_personal'] = (($this->request->get['tab'] ?? '') === 'personal');

		// Shop orders with Gelato products
		$this->load->model('modification/gelato_order');

		$order_page = max(1, (int)($this->request->get['opage'] ?? 1));

		$this->data['gelato_orders'] = [];

		foreach ($this->model_modification_gelato_order->getOrders(($order_page - 1) * $limit, $limit) as $result) {
			$status = $this->language->get('text_not_sent');

			if ($result['gelato_status'] !== null) {
				$status = $this->statusText((string)$result['gelato_status']);
			}

			$this->data['gelato_orders'][] = [
				'order_id'     => (int)$result['order_id'],
				'date'         => date($this->language->get('date_format_short'), strtotime($result['date_added'])),
				'customer'     => $result['firstname'] . ' ' . $result['lastname'],
				'total'        => $this->currency->format($result['total'], $result['currency_code'], $result['currency_value']),
				'order_status' => $result['order_status'],
				'status'       => $status,
				'view'         => $this->link('modification/gelato/order', '&order_id=' . (int)$result['order_id'])
			];
		}

		$order_pagination = new Pagination();
		$order_pagination->total = $this->model_modification_gelato_order->getTotalOrders();
		$order_pagination->page = $order_page;
		$order_pagination->limit = $limit;
		$order_pagination->text = $this->language->get('text_pagination');
		$order_pagination->url = $this->link('modification/gelato', '&tab=orders&opage={page}');

		$this->data['order_pagination'] = $order_pagination->render();
		$this->data['dashboard'] = self::DASHBOARD_URL;
		$this->data['open_orders'] = (($this->request->get['tab'] ?? '') === 'orders');
		$this->data['webhook_url'] = htmlspecialchars($this->catalogUrl() . 'catalog/webhooks/gelato.php', ENT_QUOTES, 'UTF-8');
		$this->data['webhook_key'] = $this->model_modification_gelato->webhookKey();

		// Setup Reference panel, the same one the payment settings use
		$language_data = $this->language->load('modification/' . $this->name);

		$this->data['setup_title'] = $this->language->get('text_setup_title');
		$this->data['setup_url_label'] = $this->language->get('text_setup_url_label');
		$this->data['setup_url_hint'] = $this->language->get('text_setup_url_hint');
		$this->data['setup_sections'] = $language_data['setup_sections'];
		$this->data['setup_url'] = $this->catalogUrl() . 'catalog/webhooks/gelato.php';

		$this->data['blanks'] = $this->model_modification_gelato->getBases(0, 1000);

		$this->data['open_designs'] = (($this->request->get['tab'] ?? '') === 'designs');

		$this->data['add_design'] = $this->link('modification/gelato/designAdd');
		$this->data['delete_design'] = $this->link('modification/gelato/designDelete');
		$this->data['example'] = $this->link('modification/gelato/designExample');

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
				$this->load->model('modification/gelato_design');

				$used = 0;
				$deleted = 0;

				foreach ($this->request->post['selected'] as $base_id) {
					// A blank product with designs stays until its designs are gone
					if ($this->model_modification_gelato_design->getTotalDesignsByBase((int)$base_id)) {
						$used++;
					} else {
						$this->model_modification_gelato->deleteBase((int)$base_id);

						$deleted++;
					}
				}

				if ($used) {
					$this->session->data['error'] = sprintf($this->language->get('error_blank_used'), $used);
				}

				if ($deleted) {
					$this->session->data['success'] = $this->language->get('text_success_delete');
				}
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
	 * Ajax: show what Gelato answers for one product ID, and for a template if its ID is given.
	 *
	 * Nothing is saved. It is meant to find out whether the print area sizes can be read from the API.
	 *
	 * @return void
	 */
	public function probe(): void {
		$this->language->load('modification/' . $this->name);

		$json = [];

		$product_uid = $this->decode($this->posted('product_uid'));
		$template_id = $this->decode($this->posted('template_id'));

		if (($this->request->server['REQUEST_METHOD'] !== 'POST') || !$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$json['error'] = $this->language->get('error_permission');
		} elseif ((string)$this->config->get('gelato_api_key') === '') {
			$json['error'] = $this->language->get('error_no_key');
		} elseif (($product_uid === '') && ($template_id === '')) {
			$json['error'] = $this->language->get('error_probe_empty');
		} elseif (($product_uid !== '') && !preg_match('/^[A-Za-z0-9_.\-]{1,255}$/', $product_uid)) {
			$json['error'] = $this->language->get('error_probe_product');
		} elseif (($template_id !== '') && !preg_match('/^[A-Za-z0-9\-]{1,64}$/', $template_id)) {
			$json['error'] = $this->language->get('error_probe_template');
		} else {
			try {
				$client = $this->client((string)$this->config->get('gelato_api_key'));

				$json['results'] = [];

				if ($product_uid !== '') {
					$json['results'][] = $this->probeResult($this->language->get('text_probe_product'), fn(): array => $client->getProduct($product_uid));
				}

				if ($template_id !== '') {
					$json['results'][] = $this->probeResult($this->language->get('text_probe_template'), fn(): array => $client->getTemplate($template_id));
				}
			} catch (\Exception $e) {
				$json['error'] = $e->getMessage();
			}
		}

		$this->json($json);
	}

	/**
	 * One answer of Gelato, as text, with the entries which look like sizes picked out.
	 *
	 * @param string   $title
	 * @param callable $call   Asks Gelato, returns the answer
	 *
	 * @return array<string, mixed>
	 */
	private function probeResult(string $title, callable $call): array {
		try {
			$answer = $call();

			$found = [];

			$this->sizeHints($answer, '', $found);

			return [
				'title' => $title,
				'ok'    => true,
				'found' => $found,
				'raw'   => mb_strcut((string)json_encode($answer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 60000, 'UTF-8')
			];
		} catch (\Exception $e) {
			return [
				'title' => $title,
				'ok'    => false,
				'error' => $this->apiError($e)
			];
		}
	}

	/**
	 * Collect the entries of an answer whose name, or the name of the group they sit in, suggests a size or
	 * an area. A list with such a name is shown even when it is empty.
	 *
	 * @param mixed              $data
	 * @param string             $path
	 * @param array<int, string> $found
	 * @param bool               $inside  A group above this level has such a name
	 *
	 * @return void
	 */
	private function sizeHints($data, string $path, array &$found, bool $inside = false): void {
		if (!is_array($data)) {
			return;
		}

		foreach ($data as $key => $value) {
			if (count($found) >= 150) {
				return;
			}

			$name = $path . (is_int($key) ? '[' . $key . ']' : (($path === '') ? '' : '.') . $key);
			$match = $inside || (!is_int($key) && preg_match('/area|print|bleed|placeholder|width|height|dimension|size|measure|unit|length|chest|sleeve/i', (string)$key));

			if (is_array($value)) {
				if (!$value && $match) {
					$found[] = $name . ' = (empty list)';
				}

				$this->sizeHints($value, $name, $found, (bool)$match);
			} elseif ($match && is_scalar($value)) {
				$found[] = $name . ' = ' . mb_substr((string)(is_bool($value) ? ($value ? 'true' : 'false') : $value), 0, 120, 'UTF-8');
			}
		}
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
	 * One personalisation of a customer: preview and print files.
	 *
	 * @return void
	 */
	public function personal(): void {
		$record = $this->requestedPersonalisation();

		$this->document->setTitle($this->language->get('heading_title'));

		$this->loadTexts([
			'text_personal_title', 'text_personal_view_info', 'text_not_ordered', 'text_confirm_delete_personal',
			'column_reference', 'column_date', 'column_summary', 'column_order', 'column_shop_product',
			'entry_print_area', 'button_download', 'button_delete', 'button_delete_personal_title', 'button_cancel'
		]);

		$this->document->addStyle('view/stylesheet/gelato.css?v=' . (int)@filemtime(DIR_APPLICATION . 'view/stylesheet/gelato.css'));

		$this->flash();

		$this->data['ref'] = $record['ref'];
		$this->data['date'] = $record['date_added'];
		$this->data['product'] = (string)$record['product_name'];
		$this->data['summary'] = htmlspecialchars((string)$record['summary'], ENT_QUOTES, 'UTF-8');
		$this->data['order_id'] = (int)$record['order_id'];
		$this->data['order_url'] = $record['order_id'] ? $this->link('sale/order/info', '&order_id=' . (int)$record['order_id']) : '';

		$snapshot = (array)json_decode((string)$record['data'], true);

		$this->data['areas'] = [];

		foreach (array_keys($snapshot['areas'] ?? []) as $index) {
			$row = [
				'name'     => htmlspecialchars((string)$snapshot['areas'][$index]['name'], ENT_QUOTES, 'UTF-8'),
				'proof'    => '',
				'error'    => '',
				'download' => $this->link('modification/gelato/personalPrint', '&personalisation_id=' . (int)$record['personalisation_id'] . '&area=' . (int)$index)
			];

			try {
				$renderer = $this->renderer();

				[$area, $elements] = $this->savedArea($snapshot, (int)$index, (string)$record['ref']);

				$row['proof'] = 'data:image/png;base64,' . base64_encode($renderer->png($renderer->render($area, $elements, ['dpi' => $this->proofDpi($area), 'proof' => true])));
			} catch (\RuntimeException $e) {
				$row['error'] = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
			}

			$this->data['areas'][] = $row;
		}

		$this->data['delete'] = $this->link('modification/gelato/personalDelete', '&personalisation_id=' . (int)$record['personalisation_id']);
		$this->data['cancel'] = $this->link('modification/gelato', '&tab=personal');

		$this->output('modification/gelato_personal.tpl');
	}

	/**
	 * Download the print file of one print area of a personalisation, drawn from what was saved with the order.
	 *
	 * @return void
	 */
	public function personalPrint(): void {
		$record = $this->requestedPersonalisation();

		$snapshot = (array)json_decode((string)$record['data'], true);
		$index = (int)($this->request->get['area'] ?? 0);

		try {
			if (!isset($snapshot['areas'][$index])) {
				throw new \RuntimeException($this->language->get('error_personal'));
			}

			[$area, $elements] = $this->savedArea($snapshot, $index, (string)$record['ref']);

			$renderer = $this->renderer();

			$png = $renderer->png($renderer->render($area, $elements));
		} catch (\RuntimeException $e) {
			$this->session->data['error'] = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');

			$this->redirect($this->link('modification/gelato/personal', '&personalisation_id=' . (int)$record['personalisation_id']));
		}

		$this->response->addHeader('Content-Type: image/png');
		$this->response->addHeader('Content-Disposition: attachment; filename="gelato-' . $record['ref'] . '-' . ($index + 1) . '-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$area['file_type'])) . '.png"');
		$this->response->addHeader('Content-Length: ' . strlen($png));
		$this->response->setOutput($png);
	}

	/**
	 * Delete a personalisation with the customer's photos.
	 *
	 * @return void
	 */
	public function personalDelete(): void {
		$record = $this->requestedPersonalisation();

		if ($this->request->server['REQUEST_METHOD'] === 'POST') {
			if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
				$this->session->data['error'] = $this->language->get('error_permission');
			} else {
				$this->model_modification_gelato->deletePersonalisation((int)$record['personalisation_id']);

				$this->session->data['success'] = $this->language->get('text_success_personal_delete');
			}
		}

		$this->redirect($this->link('modification/gelato', '&tab=personal'));
	}

	/**
	 * @return array<string, mixed>  The personalisation named in the address, back to the list when there is none
	 */
	private function requestedPersonalisation(): array {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		if (!$this->model_modification_gelato->tablesExist()) {
			$this->redirect($this->link('modification/gelato'));
		}

		$record = [];

		if ($this->user->hasPermission('access', 'modification/' . $this->name)) {
			$record = $this->model_modification_gelato->getPersonalisation((int)($this->request->get['personalisation_id'] ?? 0));
		}

		if (!$record) {
			$this->session->data['error'] = $this->language->get('error_personal');

			$this->redirect($this->link('modification/gelato', '&tab=personal'));
		}

		return $record;
	}

	/**
	 * Print area and elements of a saved personalisation. A picture which has gone must not just be left out.
	 *
	 * @param array<string, mixed> $snapshot
	 *
	 * @return array<int, array<mixed>>  area, elements
	 */
	private function savedArea(array $snapshot, int $index, string $ref): array {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		[$area, $elements] = GelatoRender::fromSnapshot($snapshot, $index, $ref);

		foreach ($elements as $element) {
			if (!empty($element['file']) && !is_file($element['file'])) {
				throw new \RuntimeException(sprintf($this->language->get('error_artwork_missing'), basename($element['file'])));
			}
		}

		return [$area, $elements];
	}

	/**
	 * A shop order with Gelato products: check it, price it and send it, or follow what was sent.
	 *
	 * @return void
	 */
	public function order(): void {
		$this->orderPage($this->requestedOrder(), [], []);
	}

	/**
	 * Price of the order and the ways of delivery, asked from Gelato. Nothing is ordered.
	 *
	 * @return void
	 */
	public function orderQuote(): void {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		$json = [];

		$order = [];

		if (($this->request->server['REQUEST_METHOD'] === 'POST') && $this->user->hasPermission('modify', 'modification/' . $this->name) && $this->model_modification_gelato->tablesExist()) {
			$this->loadDesigns();
			$this->load->model('modification/gelato_order');

			$order = $this->model_modification_gelato_order->getOrder((int)($this->request->get['order_id'] ?? 0));
		}

		if (!$order) {
			$this->json(['error' => $this->language->get('error_permission')]);

			return;
		}

		try {
			$errors = [];

			$recipient = $this->recipient($this->recipientValues($order), $errors);

			if ($errors) {
				throw new \RuntimeException(implode(' ', $errors));
			}

			$products = [];

			foreach ($this->orderLines($order) as $line) {
				if ($line['error'] !== '') {
					throw new \RuntimeException($this->decode((string)$line['name']) . ': ' . $line['error']);
				}

				$files = [];

				require_once DIR_SYSTEM . 'dropship/gelato.php';

				foreach ($line['areas'] as $area) {
					$files[] = ['type' => $area['area']['file_type'], 'url' => Gelato::SAMPLE_FILE];
				}

				$products[] = [
					'itemReferenceId' => 'line-' . $line['order_product_id'],
					'productUid'      => $line['product_uid'],
					'quantity'        => $line['quantity'],
					'files'           => $files
				];
			}

			if (!$products) {
				throw new \RuntimeException($this->language->get('error_order_empty'));
			}

			$quote = $this->client((string)$this->config->get('gelato_api_key'))->quoteOrder('quote-' . (int)$order['order_id'] . '-' . time(), $recipient, (string)$this->config->get('gelato_currency'), $products);

			$json['price'] = sprintf($this->language->get('text_quote_price'), $this->money($quote['price']), $quote['currency']);
			$json['methods'] = [];

			foreach ($quote['methods'] as $method) {
				$json['methods'][] = [
					'uid'   => $method['uid'],
					'label' => sprintf($this->language->get('text_quote_method'), $method['name'], $this->money($method['price']), $quote['currency'], $method['days_min'], $method['days_max'])
				];
			}
		} catch (\RuntimeException $e) {
			$json['error'] = $e->getMessage();
		} catch (\Exception $e) {
			$json['error'] = $this->apiError($e);
		}

		$this->json($json);
	}

	/**
	 * Make the print files and send the order to Gelato, as a draft or as a real order.
	 *
	 * @return void
	 */
	public function orderSend(): void {
		$order = $this->requestedOrder();
		$order_id = (int)$order['order_id'];
		$back = $this->link('modification/gelato/order', '&order_id=' . $order_id);

		if (($this->request->server['REQUEST_METHOD'] !== 'POST') || !$this->orderPermission()) {
			$this->redirect($back);
		}

		require_once DIR_SYSTEM . 'dropship/gelato.php';
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';
		require_once DIR_SYSTEM . 'dropship/gelato_sync.php';

		$errors = [];

		$values = $this->recipientValues($order);
		$recipient = $this->recipient($values, $errors);

		if (in_array((int)$order['order_status_id'], GelatoRender::cancelledStatuses($this->db, $this->config->get('gelato_cancel_statuses')), true)) {
			$errors[] = $this->language->get('error_order_cancelled');
		}

		$catalog = $this->catalogUrl();

		if ($this->isLocalAddress($catalog)) {
			$errors[] = $this->language->get('error_order_local');
		}

		if ((string)$this->config->get('gelato_api_key') === '') {
			$errors[] = $this->language->get('error_api_key_missing');
		}

		$lines = $this->orderLines($order);

		foreach ($lines as $line) {
			if ($line['error'] !== '') {
				$errors[] = $this->decode((string)$line['name']) . ': ' . $line['error'];
			}
		}

		if (!$lines) {
			$errors[] = $this->language->get('error_order_empty');
		}

		if ($errors) {
			$this->orderPage($order, $errors, $values);

			return;
		}

		if (!$this->model_modification_gelato_order->lock($order_id)) {
			$this->session->data['error'] = $this->language->get('error_order_busy');

			$this->redirect($back);
		}

		$sync = new GelatoSync($this->db);

		foreach ($this->model_modification_gelato_order->getRows($order_id) as $row) {
			if (!in_array($row['status'], GelatoSync::CLOSED, true)) {
				$this->model_modification_gelato_order->unlock($order_id);

				$this->session->data['error'] = $this->language->get('error_order_sent');

				$this->redirect($back);
			}
		}

		$type = ($this->config->get('gelato_order_mode') === 'order') ? 'order' : 'draft';
		$reference = 'NC' . $order_id . '-' . strtoupper(bin2hex(random_bytes(4)));
		$token = bin2hex(random_bytes(24));
		$method = mb_substr($this->decode($this->posted('shipment_method')), 0, 128, 'UTF-8');

		if (!preg_match('/^[A-Za-z0-9_\-.]*$/', $method)) {
			$method = '';
		}

		set_time_limit(300);

		// The print files
		$items = [];
		$refs = [];

		try {
			$renderer = $this->renderer();
			$folder = GelatoSync::makeFolder($token);
			$number = 0;

			foreach ($lines as $line) {
				$files = [];

				foreach ($line['areas'] as $area) {
					if (file_put_contents($folder . $number . '.png', $renderer->png($renderer->render($area['area'], $area['elements']))) === false) {
						throw new \RuntimeException(sprintf($this->language->get('error_write_print'), 'system/' . GelatoSync::PRINT_FOLDER));
					}

					$files[] = ['type' => $area['area']['file_type'], 'url' => $catalog . 'gelato_file.php?t=' . $token . '&f=' . $number];

					$number++;
				}

				$items[] = [
					'itemReferenceId' => $reference . '-' . $line['order_product_id'],
					'productUid'      => $line['product_uid'],
					'quantity'        => $line['quantity'],
					'files'           => $files
				];

				if ($line['ref'] !== '') {
					$refs[] = $line['ref'];
				}
			}
		} catch (\RuntimeException $e) {
			GelatoSync::deleteFiles($token);

			$this->model_modification_gelato_order->unlock($order_id);

			$this->orderPage($order, [$e->getMessage()], $values);

			return;
		}

		$request = [
			'orderType'           => $type,
			'orderReferenceId'    => $reference,
			'customerReferenceId' => (int)$order['customer_id'] ? 'customer-' . (int)$order['customer_id'] : 'guest-' . $order_id,
			'currency'            => (string)$this->config->get('gelato_currency'),
			'items'               => $items,
			'shippingAddress'     => $recipient
		];

		if ($method !== '') {
			$request['shipmentMethodUid'] = $method;
		}

		// Saved first: if the answer is lost, the order can still be found by its reference
		$gelato_order_id = $this->model_modification_gelato_order->addRow([
			'order_id'        => $order_id,
			'reference'       => $reference,
			'order_type'      => $type,
			'shipment_method' => $method,
			'currency'        => (string)$this->config->get('gelato_currency'),
			'token'           => $token,
			'data'            => ['refs' => $refs, 'variants' => array_column($lines, 'variant_id', 'order_product_id'), 'recipient' => $recipient, 'items' => $items]
		]);

		try {
			$answer = $this->client((string)$this->config->get('gelato_api_key'))->createOrder($request);

			if (empty($answer['id'])) {
				throw new \Exception($this->language->get('error_order_answer'), 200);
			}

			$sync->apply($sync->getRow($gelato_order_id), $answer);

			$this->session->data['success'] = $this->language->get(($type === 'draft') ? 'text_success_draft' : 'text_success_order');
		} catch (\Exception $e) {
			$code = (int)$e->getCode();
			$message = mb_substr($this->apiError($e), 0, 255, 'UTF-8');

			if (($code >= 400) && ($code < 500) && ($code !== 408)) {
				// Refused, so nothing was ordered
				GelatoSync::deleteFiles($token);

				$sync->update($gelato_order_id, ['status' => 'error', 'token' => '', 'message' => $message]);

				$this->session->data['error'] = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
			} else {
				$sync->update($gelato_order_id, ['status' => 'unknown', 'message' => $message]);

				$this->session->data['error'] = $this->language->get('error_order_unknown');
			}
		}

		$this->model_modification_gelato_order->unlock($order_id);

		$this->redirect($back);
	}

	/**
	 * Send a draft to production.
	 *
	 * @return void
	 */
	public function orderConfirm(): void {
		$this->orderAction('confirm');
	}

	/**
	 * Cancel at Gelato.
	 *
	 * @return void
	 */
	public function orderCancel(): void {
		$this->orderAction('cancel');
	}

	/**
	 * Ask Gelato how the order stands.
	 *
	 * @return void
	 */
	public function orderRefresh(): void {
		$this->orderAction('refresh');
	}

	/**
	 * Print file of one line of a shop order, as it would be sent.
	 *
	 * @return void
	 */
	public function orderPrint(): void {
		$order = $this->requestedOrder();
		$back = $this->link('modification/gelato/order', '&order_id=' . (int)$order['order_id']);

		$line_id = (int)($this->request->get['line'] ?? 0);
		$index = (int)($this->request->get['area'] ?? 0);
		$variant = (int)($this->request->get['variant'] ?? 0);

		foreach ($this->orderLines($order, [$line_id => $variant]) as $line) {
			if (($line['order_product_id'] !== $line_id) || !isset($line['areas'][$index])) {
				continue;
			}

			try {
				$renderer = $this->renderer();

				$png = $renderer->png($renderer->render($line['areas'][$index]['area'], $line['areas'][$index]['elements']));
			} catch (\RuntimeException $e) {
				$this->session->data['error'] = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');

				$this->redirect($back);
			}

			$this->response->addHeader('Content-Type: image/png');
			$this->response->addHeader('Content-Disposition: attachment; filename="gelato-order-' . (int)$order['order_id'] . '-' . $line_id . '-' . ($index + 1) . '.png"');
			$this->response->addHeader('Content-Length: ' . strlen($png));
			$this->response->setOutput($png);

			return;
		}

		$this->redirect($back);
	}

	/**
	 * Confirm, cancel or refresh an order already sent.
	 *
	 * @param string $action
	 *
	 * @return void
	 */
	private function orderAction(string $action): void {
		$order = $this->requestedOrder();
		$order_id = (int)$order['order_id'];
		$back = $this->link('modification/gelato/order', '&order_id=' . $order_id);

		if (($this->request->server['REQUEST_METHOD'] !== 'POST') || !$this->orderPermission()) {
			$this->redirect($back);
		}

		require_once DIR_SYSTEM . 'dropship/gelato.php';
		require_once DIR_SYSTEM . 'dropship/gelato_sync.php';

		$sync = new GelatoSync($this->db);

		$row = $sync->getRow((int)($this->request->post['gelato_order_id'] ?? 0));

		if (!$row || ((int)$row['order_id'] !== $order_id)) {
			$this->redirect($back);
		}

		if (!$this->model_modification_gelato_order->lock($order_id)) {
			$this->session->data['error'] = $this->language->get('error_order_busy');

			$this->redirect($back);
		}

		// Read again now that nobody else can change it
		$row = $sync->getRow((int)$row['gelato_order_id']);

		try {
			$client = $this->client((string)$this->config->get('gelato_api_key'));

			if (($action === 'confirm') && ($row['order_type'] === 'draft') && ($row['gelato_id'] !== '') && !in_array($row['status'], GelatoSync::CLOSED, true)) {
				$answer = $client->submitDraft((string)$row['gelato_id']);

				// Written at once, so the button cannot send it a second time even if the next call fails
				$sync->update((int)$row['gelato_order_id'], ['order_type' => 'order', 'status' => 'created']);

				if (!empty($answer['id'])) {
					$sync->apply($sync->getRow((int)$row['gelato_order_id']), $answer);
				}

				$this->session->data['success'] = $this->language->get('text_success_order');
			} elseif (($action === 'cancel') && ($row['gelato_id'] !== '') && !in_array($row['status'], GelatoSync::CLOSED, true)) {
				$client->cancelOrder((string)$row['gelato_id']);

				$sync->update((int)$row['gelato_order_id'], ['status' => 'canceled', 'message' => '']);

				$this->session->data['success'] = $this->language->get('text_success_cancel');
			} elseif ($action === 'refresh') {
				try {
					$sync->refresh($row, $client);

					$this->session->data['success'] = $this->language->get('text_success_refresh');
				} catch (\Exception $e) {
					// A draft deleted in the Gelato dashboard is gone for good
					if (((int)$e->getCode() !== 404) || ($row['order_type'] !== 'draft') || ($row['gelato_id'] === '')) {
						throw $e;
					}

					$sync->update((int)$row['gelato_order_id'], ['status' => 'canceled', 'message' => $this->language->get('text_draft_gone')]);

					$this->session->data['success'] = $this->language->get('text_draft_gone');
				}
			}
		} catch (\Exception $e) {
			$this->session->data['error'] = htmlspecialchars($this->apiError($e), ENT_QUOTES, 'UTF-8') . (($action === 'cancel') ? ' ' . $this->language->get('error_order_cancel') : '');
		}

		$sync->cleanFiles();

		$this->model_modification_gelato_order->unlock($order_id);

		$this->redirect($back);
	}

	/**
	 * @return array<string, mixed>  The shop order named in the address, back to the list when there is none
	 */
	private function requestedOrder(): array {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		if (!$this->model_modification_gelato->tablesExist()) {
			$this->redirect($this->link('modification/gelato'));
		}

		$this->loadDesigns();
		$this->load->model('modification/gelato_order');

		$order = [];

		if ($this->user->hasPermission('access', 'modification/' . $this->name)) {
			$order = $this->model_modification_gelato_order->getOrder((int)($this->request->get['order_id'] ?? 0));
		}

		if (!$order) {
			$this->session->data['error'] = $this->language->get('error_order');

			$this->redirect($this->link('modification/gelato', '&tab=orders'));
		}

		return $order;
	}

	private function orderPermission(): bool {
		if ($this->user->hasPermission('modify', 'modification/' . $this->name)) {
			return true;
		}

		$this->session->data['error'] = $this->language->get('error_permission');

		return false;
	}

	/**
	 * @param array<string, mixed>  $order
	 * @param array<int, string>    $errors  Plain text
	 * @param array<string, string> $values  Recipient as typed, empty to take it from the order
	 *
	 * @return void
	 */
	private function orderPage(array $order, array $errors, array $values): void {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';
		require_once DIR_SYSTEM . 'dropship/gelato_sync.php';

		$order_id = (int)$order['order_id'];
		$escape = fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->addStyle('view/stylesheet/gelato.css');

		$this->loadTexts([
			'text_order_title', 'text_order_info', 'text_order_info_order', 'text_sent_title', 'text_previous', 'text_choose_variant',
			'text_get_price', 'text_cheapest', 'text_not_sendable', 'text_confirm_production', 'text_confirm_cancel', 'text_confirm_order',
			'column_product', 'column_quantity', 'column_print_variant', 'column_proof', 'column_reference', 'column_date', 'column_status',
			'entry_shipping_address', 'entry_first_name', 'entry_last_name', 'entry_company', 'entry_address_1', 'entry_address_2',
			'entry_city', 'entry_postcode', 'entry_state', 'entry_country_code', 'entry_email', 'entry_phone', 'entry_delivery',
			'entry_gelato_id', 'entry_type', 'entry_payment', 'entry_cost', 'entry_tracking', 'entry_shop_order', 'entry_customer',
			'entry_order_status', 'help_delivery', 'help_state', 'button_quote', 'button_send_draft', 'button_send_order',
			'button_production', 'button_cancel_gelato', 'button_refresh', 'button_download', 'button_view_order', 'button_cancel',
			'button_production_title', 'button_cancel_gelato_title', 'button_send_order_title', 'button_dashboard'
		]);

		$this->flash();

		if ($errors) {
			$this->data['error_warning'] = implode('<br />', array_map(fn($error) => $escape($this->decode($error)), $errors));
		}

		$current = [];
		$previous = [];

		foreach ($this->model_modification_gelato_order->getRows($order_id) as $row) {
			$tracking = [];

			foreach ((array)json_decode((string)$row['tracking'], true) as $code => $url) {
				$tracking[] = ['code' => $escape($code), 'url' => $escape($url)];
			}

			$entry = [
				'gelato_order_id' => (int)$row['gelato_order_id'],
				'reference'       => $escape($row['reference']),
				'gelato_id'       => $escape($row['gelato_id']),
				'type'            => $this->language->get(($row['order_type'] === 'draft') ? 'text_type_draft' : 'text_type_order'),
				'status'          => $this->statusText((string)$row['status']),
				'payment'         => $escape(str_replace('_', ' ', $row['financial_status'])),
				'delivery'        => $escape($row['shipment_method']),
				'cost'            => ($row['total'] !== null) ? $this->money($row['total']) . ' ' . $escape($row['currency']) : '',
				'tracking'        => $tracking,
				'message'         => $escape($row['message']),
				'date'            => $escape($row['date_added']),
				'can_confirm'     => ($row['order_type'] === 'draft') && ($row['gelato_id'] !== '') && !in_array($row['status'], GelatoSync::CLOSED, true),
				'can_cancel'      => ($row['gelato_id'] !== '') && !in_array($row['status'], array_merge(GelatoSync::CLOSED, GelatoSync::FILES_DONE, ['in_production', 'printed']), true),
				'can_refresh'     => !in_array($row['status'], ['error'], true)
			];

			if (!$current && !in_array($row['status'], GelatoSync::CLOSED, true)) {
				$current = $entry;
			} else {
				$previous[] = $entry;
			}
		}

		$this->data['current'] = $current;
		$this->data['previous'] = $previous;

		$cancelled = in_array((int)$order['order_status_id'], GelatoRender::cancelledStatuses($this->db, $this->config->get('gelato_cancel_statuses')), true);

		$this->data['can_send'] = !$current;
		$this->data['order_cancelled'] = $cancelled ? $this->language->get('error_order_cancelled') : '';
		$this->data['send_type'] = ($this->config->get('gelato_order_mode') === 'order') ? 'order' : 'draft';

		$this->data['lines'] = [];

		// Without a choice just made, show the variants of the last time the order was sent
		$chosen = [];

		if (!isset($this->request->post['variant'])) {
			$rows = $this->model_modification_gelato_order->getRows($order_id);

			if ($rows) {
				$data = (array)json_decode((string)$rows[0]['data'], true);
				$chosen = array_map('intval', (array)($data['variants'] ?? []));
			}
		}

		foreach ($this->orderLines($order, $chosen) as $line) {
			$areas = [];

			foreach ($line['areas'] as $index => $area) {
				$proof = '';
				$problem = '';

				try {
					$renderer = $this->renderer();

					$proof = 'data:image/png;base64,' . base64_encode($renderer->png($renderer->render($area['area'], $area['elements'], ['dpi' => $this->proofDpi($area['area'])])));
				} catch (\RuntimeException $e) {
					$problem = $escape($e->getMessage());
				}

				$areas[] = [
					'name'     => $escape($this->decode((string)$area['area']['name'])),
					'proof'    => $proof,
					'error'    => $problem,
					'download' => $this->link('modification/gelato/orderPrint', '&order_id=' . $order_id . '&line=' . $line['order_product_id'] . '&area=' . $index . '&variant=' . $line['variant_id'])
				];
			}

			$this->data['lines'][] = [
				'order_product_id' => $line['order_product_id'],
				'name'             => $line['name'],
				'quantity'         => $line['quantity'],
				'ref'              => $line['ref'],
				'variants'         => $line['variants'],
				'variant_id'       => $line['variant_id'],
				'error'            => $escape($line['error']),
				'areas'            => $areas
			];
		}

		if (!$values) {
			$values = $this->recipientValues($order);
		}

		$this->data['recipient'] = array_map($escape, $values);
		$this->data['order_id'] = $order_id;
		$this->data['customer'] = $order['firstname'] . ' ' . $order['lastname'];
		$this->data['order_status'] = $order['order_status'];

		$this->data['dashboard'] = self::DASHBOARD_URL;
		$this->data['reload'] = $this->link('modification/gelato/order', '&order_id=' . $order_id);
		$this->data['view_order'] = $this->link('sale/order/info', '&order_id=' . $order_id);
		$this->data['quote'] = html_entity_decode($this->link('modification/gelato/orderQuote', '&order_id=' . $order_id), ENT_QUOTES, 'UTF-8');
		$this->data['send'] = $this->link('modification/gelato/orderSend', '&order_id=' . $order_id);
		$this->data['confirm_url'] = $this->link('modification/gelato/orderConfirm', '&order_id=' . $order_id);
		$this->data['cancel_url'] = $this->link('modification/gelato/orderCancel', '&order_id=' . $order_id);
		$this->data['refresh_url'] = $this->link('modification/gelato/orderRefresh', '&order_id=' . $order_id);
		$this->data['cancel'] = $this->link('modification/gelato', '&tab=orders');

		$this->output('modification/gelato_order.tpl');
	}

	private function statusText(string $status): string {
		$key = 'text_state_' . $status;
		$text = $this->language->get($key);

		return ($text !== $key) ? $text : htmlspecialchars(ucfirst(str_replace('_', ' ', $status)), ENT_QUOTES, 'UTF-8');
	}

	/**
	 * What has to be printed for each Gelato line of a shop order.
	 *
	 * @param array<string, mixed> $order
	 * @param array<int, int>      $chosen  Variant by order line, the posted choice is used when empty
	 *
	 * @return array<int, array<string, mixed>>  The line with variants, product_uid, areas (area, elements) and error
	 */
	private function orderLines(array $order, array $chosen = []): array {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		if (!$chosen) {
			$posted = $this->request->post['variant'] ?? [];
			$chosen = is_array($posted) ? array_map('intval', $posted) : [];
		}

		$lines = [];

		foreach ($this->model_modification_gelato_order->getLines((int)$order['order_id']) as $line) {
			$line += ['variants' => [], 'product_uid' => '', 'areas' => [], 'error' => ''];

			$design = $this->model_modification_gelato_design->getDesign($line['design_id']);

			if (!$design) {
				$line['error'] = $this->language->get('error_line_design');
				$lines[] = $line;

				continue;
			}

			$variants = [];

			foreach ($this->model_modification_gelato->getVariants((int)$design['base_id']) as $variant) {
				$variants[(int)$variant['variant_id']] = $variant;
				$line['variants'][(int)$variant['variant_id']] = $variant['label'] ?: htmlspecialchars((string)$variant['product_uid'], ENT_QUOTES, 'UTF-8');
			}

			$variant_id = !empty($chosen[$line['order_product_id']]) ? (int)$chosen[$line['order_product_id']] : $line['variant_id'];

			if (!$variant_id && (count($variants) === 1)) {
				$variant_id = (int)array_key_first($variants);
			}

			$line['variant_id'] = isset($variants[$variant_id]) ? $variant_id : 0;

			if ($line['variant_id']) {
				$line['product_uid'] = (string)$variants[$line['variant_id']]['product_uid'];
			} else {
				$line['error'] = $this->language->get('error_line_variant');
			}

			try {
				$line['areas'] = $this->lineAreas($line, $design);
			} catch (\RuntimeException $e) {
				$line['error'] = $e->getMessage();
			}

			$lines[] = $line;
		}

		return $lines;
	}

	/**
	 * Print areas of one order line with what goes on them.
	 *
	 * @param array<string, mixed> $line
	 * @param array<string, mixed> $design
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function lineAreas(array $line, array $design): array {
		$base_areas = $this->model_modification_gelato->getAreas((int)$design['base_id']);
		$general = $this->generalAreas((int)$design['base_id']);
		$list = [];

		if ($line['ref'] !== '') {
			// What the customer made, as saved when it went into the cart
			$record = $this->model_modification_gelato->getPersonalisationByRef($line['ref']);

			if (!$record) {
				throw new \RuntimeException(sprintf($this->language->get('error_line_personal'), $line['ref']));
			}

			$snapshot = (array)json_decode((string)$record['data'], true);

			foreach (array_keys((array)($snapshot['areas'] ?? [])) as $index) {
				[$area, $elements] = $this->savedArea($snapshot, (int)$index, $line['ref']);

				$list[] = ['area' => $area, 'elements' => $elements];
			}
		} else {
			$elements = $this->model_modification_gelato_design->getElements((int)$design['design_id']);

			if ($this->isPersonal($elements)) {
				throw new \RuntimeException($this->language->get('error_line_no_personal'));
			}

			foreach ($general as $area_id => $area) {
				$on_area = $this->areaElements($elements, $area_id);

				if (!$on_area) {
					continue;
				}

				$this->checkArtwork($on_area);

				$drawn = $this->drawable($on_area, false);

				// An empty artwork or text puts nothing on the area
				if (array_filter($drawn, fn($element) => !empty($element['file']) || (($element['text'] ?? '') !== ''))) {
					$list[] = ['area' => $area + ['area_id' => $area_id], 'elements' => $drawn];
				}
			}
		}

		if (!$list) {
			throw new \RuntimeException($this->language->get('error_line_empty'));
		}

		$types = [];

		foreach ($list as $key => $entry) {
			$type = (string)$entry['area']['file_type'];

			// A variant may have the same print area in another size
			foreach ($base_areas as $area) {
				if ($line['variant_id'] && ((int)$area['variant_id'] === $line['variant_id']) && ((string)$area['file_type'] === $type)) {
					$list[$key] = ['area' => $area, 'elements' => GelatoRender::fitElements($entry['area'], $entry['elements'], $area)];
				}
			}

			if (isset($types[$type])) {
				throw new \RuntimeException(sprintf($this->language->get('error_line_types'), $type));
			}

			$types[$type] = true;
		}

		return $list;
	}

	/**
	 * Delivery address as plain text: what was typed, otherwise what the shop order holds.
	 *
	 * @param array<string, mixed> $order
	 *
	 * @return array<string, string>
	 */
	private function recipientValues(array $order): array {
		$posted = $this->request->post['recipient'] ?? null;
		$iso = strtoupper((string)$order['shipping_iso']);
		$phone = trim($this->decode((string)$order['telephone']));

		$values = [
			'first_name' => $order['shipping_firstname'],
			'last_name'  => $order['shipping_lastname'],
			'company'    => $order['shipping_company'],
			'address_1'  => $order['shipping_address_1'],
			'address_2'  => $order['shipping_address_2'],
			'city'       => $order['shipping_city'],
			'postcode'   => $order['shipping_postcode'],
			'state'      => in_array($iso, ['AU', 'CA', 'US'], true) ? $order['shipping_zone_code'] : '',
			'country'    => $iso,
			'email'      => $order['email'],
			'phone'      => preg_match('/^\+?[0-9 ()\-]{6,25}$/', $phone) ? $phone : ''
		];

		foreach ($values as $key => $value) {
			if (is_array($posted)) {
				$value = is_string($posted[$key] ?? null) ? $posted[$key] : '';
			}

			$values[$key] = trim($this->decode((string)$value));
		}

		return $values;
	}

	/**
	 * Delivery address as Gelato wants it.
	 *
	 * @param array<string, string> $values
	 * @param array<int, string>    $errors  Filled with what is wrong, nothing is cut short without saying
	 *
	 * @return array<string, string>
	 */
	private function recipient(array $values, array &$errors): array {
		$fields = [
			'first_name' => ['firstName', 25, true],
			'last_name'  => ['lastName', 25, true],
			'company'    => ['companyName', 60, false],
			'address_1'  => ['addressLine1', 35, true],
			'address_2'  => ['addressLine2', 35, false],
			'city'       => ['city', 30, true],
			'postcode'   => ['postCode', 15, true],
			'state'      => ['state', 35, false],
			'country'    => ['country', 2, true],
			'email'      => ['email', 96, true],
			'phone'      => ['phone', 25, false]
		];

		$recipient = [];

		foreach ($fields as $key => [$name, $length, $required]) {
			$value = $values[$key] ?? '';
			$label = $this->language->get('entry_' . (($key === 'country') ? 'country_code' : $key));

			if (($value === '') && $required) {
				$errors[] = sprintf($this->language->get('error_field_required'), $label);
			} elseif (mb_strlen($value, 'UTF-8') > $length) {
				$errors[] = sprintf($this->language->get('error_field_length'), $label, $length);
			}

			if ($value !== '') {
				$recipient[$name] = $value;
			}
		}

		$country = strtoupper($values['country'] ?? '');

		if (($country !== '') && !preg_match('/^[A-Z]{2}$/', $country)) {
			$errors[] = $this->language->get('error_field_country');
		}

		if (isset($recipient['country'])) {
			$recipient['country'] = $country;
		}

		if (in_array($country, ['AU', 'CA', 'US'], true) && (($values['state'] ?? '') === '')) {
			$errors[] = sprintf($this->language->get('error_field_required'), $this->language->get('entry_state'));
		}

		return $recipient;
	}

	/**
	 * Address of the shop front, which Gelato uses to fetch the print files.
	 */
	private function catalogUrl(): string {
		if (defined('HTTPS_CATALOG') && str_starts_with(HTTPS_CATALOG, 'https://')) {
			return HTTPS_CATALOG;
		}

		return HTTP_CATALOG;
	}

	/**
	 * Whether an address is only reachable on this computer or network.
	 */
	private function isLocalAddress(string $url): bool {
		$host = strtolower((string)parse_url($url, PHP_URL_HOST));

		return ($host === '') || !str_contains($host, '.') || (bool)preg_match('/(^127\.|^10\.|^192\.168\.|^172\.(1[6-9]|2\d|3[01])\.|\.(test|local|localhost)$)/', $host);
	}

	/**
	 * New design.
	 *
	 * @return void
	 */
	public function designAdd(): void {
		$this->designForm(0);
	}

	/**
	 * Change a design.
	 *
	 * @return void
	 */
	public function designEdit(): void {
		$design_id = (int)($this->request->get['design_id'] ?? 0);

		if (!$design_id) {
			$this->redirect($this->designList());
		}

		$this->designForm($design_id);
	}

	/**
	 * Delete the ticked designs. Shop products and image files are kept.
	 *
	 * @return void
	 */
	public function designDelete(): void {
		$this->loadDesigns();

		if ($this->request->server['REQUEST_METHOD'] === 'POST') {
			if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
				$this->session->data['error'] = $this->language->get('error_permission');
			} elseif (!empty($this->request->post['selected']) && is_array($this->request->post['selected'])) {
				foreach ($this->request->post['selected'] as $design_id) {
					$this->model_modification_gelato_design->deleteDesign((int)$design_id);
				}

				$this->session->data['success'] = $this->language->get('text_success_design_delete');
			}
		}

		$this->redirect($this->designList());
	}

	/**
	 * Make a design with stand-in artwork, a photo place and two text lines, to try things out
	 * before the real artwork is ready.
	 *
	 * @return void
	 */
	public function designExample(): void {
		$this->loadDesigns();

		if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
			$this->redirect($this->designList());
		}

		if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$this->session->data['error'] = $this->language->get('error_permission');

			$this->redirect($this->designList());
		}

		$base = $this->model_modification_gelato->getBase((int)($this->request->post['base_id'] ?? 0));

		$areas = $base ? $this->generalAreas((int)$base['base_id']) : [];

		if (!$areas) {
			$this->session->data['error'] = $this->language->get('error_example_area');

			$this->redirect($this->designList());
		}

		$area = reset($areas);

		try {
			$renderer = $this->renderer();

			$image = 'data/gelato/placeholder-artwork.png';

			if (!is_file(DIR_IMAGE . $image)) {
				$this->saveImage($image, $renderer->png($renderer->placeholderArtwork()));
			}
		} catch (\RuntimeException $e) {
			$this->session->data['error'] = $e->getMessage();

			$this->redirect($this->designList());
		}

		// Laid out for a 200 x 96 mm mug, and stretched to the size of the print area
		$scale_x = (float)$area['width_mm'] / 200;
		$scale_y = (float)$area['height_mm'] / 96;

		$examples = [
			['type' => 'art', 'box' => [92, 5, 98, 16], 'label' => $this->language->get('text_example_art'), 'image' => $image],
			['type' => 'photo', 'box' => [10, 8, 70, 80], 'label' => $this->language->get('text_example_photo'), 'customer_text' => 1, 'required' => 1],
			['type' => 'text', 'box' => [92, 26, 98, 28], 'label' => $this->language->get('text_example_name'), 'default_text' => 'Buddy', 'font' => 'lilitaone', 'colour' => '#1e3a5f', 'max_length' => 14, 'customer_text' => 1, 'customer_font' => 1, 'customer_colour' => 1, 'required' => 1],
			['type' => 'text', 'box' => [92, 62, 98, 11], 'label' => $this->language->get('text_example_line'), 'default_text' => 'My best friend', 'font' => 'patrickhand', 'colour' => '#9f1239', 'max_length' => 30, 'customer_text' => 1]
		];

		$elements = [];

		foreach ($examples as $number => $example) {
			[$x, $y, $width, $height] = $example['box'];

			unset($example['box']);

			$example['label'] = htmlspecialchars($example['label'], ENT_QUOTES, 'UTF-8');

			$elements[] = array_merge($example, [
				'area_id'    => (int)$area['area_id'],
				'x'          => round($x * $scale_x, 2),
				'y'          => round($y * $scale_y, 2),
				'width'      => round($width * $scale_x, 2),
				'height'     => round($height * $scale_y, 2),
				'align'      => 'center',
				'sort_order' => $number + 1
			]);
		}

		$design_id = $this->model_modification_gelato_design->addDesign([
			'base_id' => (int)$base['base_id'],
			'name'    => htmlspecialchars($this->language->get('text_example_design'), ENT_QUOTES, 'UTF-8'),
			'status'  => 1
		]);

		$this->model_modification_gelato_design->saveElements($design_id, $elements);

		$this->session->data['success'] = $this->language->get('text_success_example');

		$this->redirect($this->link('modification/gelato/designEdit', '&design_id=' . $design_id));
	}

	/**
	 * Ajax: draw the proof of every print area from the values now in the form.
	 *
	 * @return void
	 */
	public function designProof(): void {
		$this->loadDesigns();

		if (($this->request->server['REQUEST_METHOD'] !== 'POST') || !$this->user->hasPermission('access', 'modification/' . $this->name)) {
			$this->json(['error' => $this->language->get('error_permission')]);

			return;
		}

		$areas = $this->generalAreas((int)($this->request->post['base_id'] ?? 0));

		$elements = $this->postedElements();

		$json = ['areas' => [], 'errors' => [], 'warnings' => []];

		foreach ($areas as $area_id => $area) {
			$drawn = [];

			foreach ($elements as $element) {
				if ((int)$element['area_id'] !== $area_id) {
					continue;
				}

				$message = $this->elementError($element, false);

				if ($message) {
					$json['errors'][] = sprintf($this->language->get('error_element_row'), $this->decode($area['name']), $this->language->get('text_type_' . $element['type']), $message);
				} else {
					$drawn[] = $element;

					$dpi = $this->printResolution($element);

					if ($dpi && ($dpi < 150)) {
						$json['warnings'][] = sprintf($this->language->get('error_element_row'), $this->decode($area['name']), $this->language->get('text_type_' . $element['type']), sprintf($this->language->get('text_low_resolution'), $dpi));
					}
				}
			}

			try {
				$renderer = $this->renderer();

				$picture = $renderer->render($area, $this->drawable($drawn), [
					'dpi'         => $this->proofDpi($area),
					'proof'       => true,
					'photo_label' => $this->language->get('text_photo_place')
				]);

				$json['areas'][$area_id] = 'data:image/png;base64,' . base64_encode($renderer->png($picture));
			} catch (\RuntimeException $e) {
				$json['errors'][] = $this->decode($area['name']) . ': ' . $e->getMessage();
			}
		}

		$this->json($json);
	}

	/**
	 * Download the print file of one print area of a saved design. Photo places without a main image stay empty.
	 *
	 * @return void
	 */
	public function designPrintFile(): void {
		$this->loadDesigns();

		$design = $this->model_modification_gelato_design->getDesign((int)($this->request->get['design_id'] ?? 0));

		if (!$design) {
			$this->redirect($this->designList());
		}

		$areas = $this->generalAreas((int)$design['base_id']);
		$area_id = (int)($this->request->get['area_id'] ?? 0);

		if (!isset($areas[$area_id])) {
			$this->redirect($this->link('modification/gelato/designEdit', '&design_id=' . (int)$design['design_id']));
		}

		$elements = [];

		foreach ($this->model_modification_gelato_design->getElements((int)$design['design_id']) as $element) {
			if ((int)$element['area_id'] === $area_id) {
				$elements[] = $element;
			}
		}

		try {
			$this->checkArtwork($elements);

			$renderer = $this->renderer();

			$file = $renderer->png($renderer->render($areas[$area_id], $this->drawable($elements, false)));
		} catch (\RuntimeException $e) {
			$this->session->data['error'] = $e->getMessage();

			$this->redirect($this->link('modification/gelato/designEdit', '&design_id=' . (int)$design['design_id']));
		}

		$this->response->addHeader('Content-Type: image/png');
		$this->response->addHeader('Content-Disposition: attachment; filename="gelato-design-' . (int)$design['design_id'] . '-' . $areas[$area_id]['file_type'] . '.png"');
		$this->response->setOutput($file);
	}

	/**
	 * Make a shop product from a saved design. The product is created disabled.
	 *
	 * @return void
	 */
	public function designProduct(): void {
		$this->loadDesigns();

		$design = $this->model_modification_gelato_design->getDesign((int)($this->request->get['design_id'] ?? 0));

		if (!$design) {
			$this->redirect($this->designList());
		}

		$design_id = (int)$design['design_id'];
		$back = $this->link('modification/gelato/designEdit', '&design_id=' . $design_id);

		if ($design['product_id'] && $this->model_modification_gelato_design->productExists((int)$design['product_id'])) {
			$this->session->data['error'] = $this->language->get('error_product_exists');

			$this->redirect($back);
		}

		$base = $this->model_modification_gelato->getBase((int)$design['base_id']);
		$areas = $this->generalAreas((int)$design['base_id']);
		// Artwork left empty is not part of the product
		$elements = array_values(array_filter($this->model_modification_gelato_design->getElements($design_id), fn($element) => ($element['type'] !== 'art') || ((string)$element['image'] !== '')));

		if (!$base || !$areas || !$elements) {
			$this->session->data['error'] = $this->language->get('error_product_empty');

			$this->redirect($back);
		}

		$variants = [];

		foreach ($this->model_modification_gelato->getVariants((int)$base['base_id']) as $variant) {
			if ($variant['check_status'] === 'ok') {
				$variants[(int)$variant['variant_id']] = $variant;
			}
		}

		if (!$variants) {
			$this->session->data['error'] = $this->language->get('error_product_variants');

			$this->redirect($back);
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$option_id = $this->model_modification_gelato_design->getOptionId((int)$base['base_id']);

		if (($this->request->server['REQUEST_METHOD'] === 'POST') && $this->validateProduct($variants, $option_id)) {
			try {
				$product_id = $this->createProduct($design, $areas, $elements, $variants, $option_id);

				$this->session->data['success'] = $this->language->get($this->isPersonal($elements) ? 'text_success_product' : 'text_success_product_complete');

				$this->redirect($this->link('catalog/product/update', '&product_id=' . $product_id));
			} catch (\RuntimeException $e) {
				$this->error['warning'] = $e->getMessage();
			}
		}

		$this->loadTexts([
			'text_product_title', 'text_product_info', 'text_default_store', 'text_none', 'column_include',
			'column_label', 'column_cost', 'column_delivery', 'column_selling_price', 'entry_product_name',
			'entry_model', 'entry_categories', 'entry_tax_class', 'entry_description', 'entry_option_name',
			'entry_variants', 'help_product_name', 'help_model', 'help_categories', 'help_tax_class',
			'help_description', 'help_option_name', 'help_option_existing', 'help_variants', 'button_create_product',
			'button_cancel'
		]);

		$this->flash();

		if (!$this->isPersonal($elements)) {
			$this->data['text_product_info'] = $this->language->get('text_product_info_complete');
		}

		foreach (['product_name', 'model', 'option_name', 'variants'] as $key) {
			$this->data['error_' . $key] = $this->error[$key] ?? '';
		}

		$this->data['error_price'] = $this->error['price'] ?? [];

		$posted = ($this->request->server['REQUEST_METHOD'] === 'POST');

		$this->data['product_name'] = $posted ? $this->posted('product_name') : $design['name'];
		$this->data['model'] = $posted ? $this->posted('model') : 'GEL-' . $design_id;
		$this->data['description'] = $posted ? $this->posted('description') : '';
		$this->data['tax_class_id'] = $posted ? (int)$this->posted('tax_class_id') : 0;
		$this->data['option_name'] = $posted ? $this->posted('option_name') : htmlspecialchars($this->language->get('text_default_option'), ENT_QUOTES, 'UTF-8');
		$this->data['existing_option'] = $option_id ? $this->model_modification_gelato_design->getOptionName($option_id) : '';
		$this->data['categories_selected'] = $posted ? array_map('intval', (array)($this->request->post['category'] ?? [])) : [];

		$currency = (string)$this->config->get('config_currency');

		$this->data['currency'] = $currency;

		$this->data['variants'] = [];

		foreach ($variants as $variant_id => $variant) {
			$typed = $this->request->post['variant'][$variant_id] ?? [];

			$delivery = '';

			if ($variant['shipping'] !== null) {
				$delivery = $this->money($this->shopAmount($variant['shipping'], $variant['currency']));
			}

			$this->data['variants'][] = [
				'variant_id' => $variant_id,
				'label'      => $variant['label'] ?: $variant['product_uid'],
				'cost'       => $this->money($this->shopAmount($variant['cost'], $variant['currency'])),
				'delivery'   => $delivery,
				'include'    => $posted ? !empty($typed['include']) : true,
				'price'      => $posted ? (string)($typed['price'] ?? '') : ''
			];
		}

		$this->load->model('catalog/category');
		$this->load->model('localisation/tax_class');

		$this->data['categories'] = $this->model_catalog_category->getCategories();
		$this->data['tax_classes'] = $this->model_localisation_tax_class->getTaxClasses();

		$this->data['preview'] = '';

		try {
			$renderer = $this->renderer();

			$area = $this->firstDrawnArea($areas, $elements);

			$picture = $renderer->productImage($area, $this->drawable($this->areaElements($elements, (int)$area['area_id'])), $this->language->get('text_photo_place'), 300);

			$this->data['preview'] = 'data:image/png;base64,' . base64_encode($renderer->png($picture));
		} catch (\RuntimeException $e) {
			$this->data['error_warning'] = $e->getMessage();
		}

		$this->data['entry_preview'] = $this->language->get('entry_preview');
		$this->data['action'] = $this->link('modification/gelato/designProduct', '&design_id=' . $design_id);
		$this->data['cancel'] = $back;

		$this->output('modification/gelato_product.tpl');
	}

	/**
	 * Add and edit page of a design.
	 *
	 * @param int $design_id  0 for a new one
	 *
	 * @return void
	 */
	private function designForm(int $design_id): void {
		$this->loadDesigns();

		$design = [];

		if ($design_id) {
			$design = $this->model_modification_gelato_design->getDesign($design_id);

			if (!$design) {
				$this->redirect($this->designList());
			}
		}

		$bases = $this->model_modification_gelato->getBases(0, 1000);

		if (!$bases) {
			$this->session->data['error'] = $this->language->get('error_no_blank');

			$this->redirect($this->designList());
		}

		// The blank product is chosen once, it decides the print areas
		if ($design) {
			$base_id = (int)$design['base_id'];
		} else {
			$base_id = (int)($this->request->post['base_id'] ?? $this->request->get['base_id'] ?? 0);

			if (!$base_id && count($bases) === 1) {
				$base_id = (int)$bases[0]['base_id'];
			}
		}

		$base = $base_id ? $this->model_modification_gelato->getBase($base_id) : [];

		if (!$base) {
			$base_id = 0;
		}

		$areas = $base_id ? $this->generalAreas($base_id) : [];

		$this->document->setTitle($this->language->get('heading_title'));

		if (($this->request->server['REQUEST_METHOD'] === 'POST') && $this->validateDesign($base_id, $areas)) {
			$data = [
				'base_id' => $base_id,
				'name'    => $this->posted('name'),
				'status'  => (int)$this->posted('status')
			];

			if ($design_id) {
				$this->model_modification_gelato_design->editDesign($design_id, $data);
			} else {
				$design_id = $this->model_modification_gelato_design->addDesign($data);
			}

			$this->model_modification_gelato_design->saveElements($design_id, $this->postedElements());

			$this->syncPersonalOption($design_id, $this->postedElements());

			$this->session->data['success'] = $this->language->get('text_success_design');

			if (!empty($this->request->post['apply'])) {
				$this->redirect($this->link('modification/gelato/designEdit', '&design_id=' . $design_id));
			}

			$this->redirect($this->designList());
		}

		$this->loadTexts([
			'tab_general', 'tab_layout', 'text_design_add', 'text_design_edit', 'text_layout_info', 'text_yes', 'text_no',
			'text_select', 'text_choose_blank', 'text_no_elements', 'text_no_areas_design', 'text_area_size', 'text_bleed', 'text_proof',
			'text_proof_info', 'text_type_art', 'text_type_text', 'text_type_photo', 'text_label', 'text_default_text',
			'text_font', 'text_colour', 'text_align', 'text_left', 'text_center', 'text_right', 'text_max_length',
			'text_customer_text', 'text_required', 'text_customer_font', 'text_customer_colour', 'text_image_manager',
			'text_artwork_info', 'text_main_image', 'text_main_image_info', 'text_customer_photo', 'text_colour_custom',
			'column_layer', 'column_type', 'column_position', 'column_content', 'column_customer', 'column_action',
			'entry_name', 'entry_blank', 'entry_status', 'help_design_name', 'help_blank', 'help_design_status',
			'button_add_art', 'button_add_text', 'button_add_photo', 'button_proof', 'button_print_file',
			'button_create_product', 'button_view_product', 'button_remove', 'button_save', 'button_apply',
			'button_cancel'
		]);

		$this->flash();

		$this->data['error_name'] = $this->error['name'] ?? '';
		$this->data['error_blank'] = $this->error['blank'] ?? '';
		$this->data['error_elements'] = $this->error['elements'] ?? [];

		$this->data['error_tab'] = isset($this->error['elements']) ? '#tab-layout' : '';

		if (isset($this->error['name']) || isset($this->error['blank'])) {
			$this->data['error_tab'] = '#tab-general';
		}

		$posted = ($this->request->server['REQUEST_METHOD'] === 'POST');

		$this->data['name'] = $posted ? $this->posted('name') : (string)($design['name'] ?? '');
		$this->data['status'] = $posted ? (int)$this->posted('status') : (int)($design['status'] ?? 1);
		$this->data['design_id'] = $design_id;
		$this->data['base_id'] = $base_id;
		$this->data['base_name'] = $base['name'] ?? '';
		$this->data['bases'] = $bases;

		$this->load->model('tool/image');

		$no_image = $this->model_tool_image->resize('no_image.jpg', 100, 100);

		$this->data['no_image'] = $no_image;

		if ($posted) {
			$elements = $this->postedElements();
		} else {
			$elements = $design_id ? $this->model_modification_gelato_design->getElements($design_id) : [];
		}

		$rows = [];

		foreach ($elements as $row => $element) {
			$thumb = $no_image;

			$element = $this->photoDefaults($element);

			if (($element['type'] !== 'text') && $this->imageFile((string)$element['image'])) {
				$thumb = $this->model_tool_image->resize($this->decode((string)$element['image']), 100, 100) ?: $no_image;
			}

			foreach (['x', 'y', 'width', 'height'] as $key) {
				$element[$key] = $this->trimNumber((string)$element[$key]);
			}

			$element['thumb'] = $thumb;

			$rows[(int)$element['area_id']][$row] = $element;
		}

		$this->data['areas'] = [];

		foreach ($areas as $area_id => $area) {
			$this->data['areas'][] = [
				'area_id'    => $area_id,
				'name'       => $area['name'],
				'width'      => $this->trimNumber((string)$area['width_mm']),
				'height'     => $this->trimNumber((string)$area['height_mm']),
				'bleed'      => (float)$area['bleed_mm'] ? $this->trimNumber((string)$area['bleed_mm']) : '',
				'elements'   => $rows[$area_id] ?? [],
				'print_file' => $design_id ? $this->link('modification/gelato/designPrintFile', '&design_id=' . $design_id . '&area_id=' . $area_id) : ''
			];
		}

		$this->data['element_row_count'] = $elements ? max(array_keys($elements)) + 1 : 0;

		$this->data['fonts'] = [];

		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		foreach (GelatoRender::FONTS as $key => $font) {
			$this->data['fonts'][$key] = $font['name'];
		}

		// The colours of the NivoCart colour list, "Clear" cannot be printed
		$this->load->model('setting/setting');

		$this->data['colours'] = [];

		foreach ($this->model_setting_setting->getColors() as $colour) {
			if (preg_match('/^#[0-9a-fA-F]{6}$/', $colour['color'])) {
				$this->data['colours'][strtolower($colour['color'])] = $colour['title'];
			}
		}

		$this->document->addStyle('view/stylesheet/gelato.css?v=' . (int)@filemtime(DIR_APPLICATION . 'view/stylesheet/gelato.css'));

		$this->data['product_url'] = '';
		$this->data['create_url'] = '';

		if ($design_id) {
			if ($design['product_id'] && $this->model_modification_gelato_design->productExists((int)$design['product_id'])) {
				$this->data['product_url'] = $this->link('catalog/product/update', '&product_id=' . (int)$design['product_id']);
			} else {
				$this->data['create_url'] = $this->link('modification/gelato/designProduct', '&design_id=' . $design_id);
			}
		}

		$this->data['form_title'] = $design_id ? $this->language->get('text_design_edit') : $this->language->get('text_design_add');

		$this->data['action'] = $design_id ? $this->link('modification/gelato/designEdit', '&design_id=' . $design_id) : $this->link('modification/gelato/designAdd');
		$this->data['blank_url'] = $this->link('modification/gelato/designAdd');
		$this->data['cancel'] = $this->designList();
		$this->data['token'] = $this->session->data['token'];

		$this->output('modification/gelato_design.tpl');
	}

	/**
	 * Load what every design page needs.
	 *
	 * @return void
	 */
	private function loadDesigns(): void {
		$this->language->load('modification/' . $this->name);

		$this->load->model('modification/gelato');

		if (!$this->model_modification_gelato->tablesExist()) {
			$this->redirect($this->link('modification/gelato'));
		}

		$this->load->model('modification/gelato_design');
	}

	private function designList(): string {
		return $this->link('modification/gelato', '&tab=designs');
	}

	private function renderer(): GelatoRender {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		if (!GelatoRender::available()) {
			throw new \RuntimeException($this->language->get('error_gd'));
		}

		return new GelatoRender();
	}

	/**
	 * Print areas used by all variants of a blank product, keyed by area ID. Designs are laid out on these.
	 *
	 * @param int $base_id
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function generalAreas(int $base_id): array {
		$areas = [];

		foreach ($this->model_modification_gelato->getAreas($base_id) as $area) {
			if (!(int)$area['variant_id']) {
				$areas[(int)$area['area_id']] = $area;
			}
		}

		return $areas;
	}

	/**
	 * Element rows of the form, lowest layer first. The keys are the row numbers of the form.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function postedElements(): array {
		$elements = [];

		foreach ((array)($this->request->post['element'] ?? []) as $row => $element) {
			if (!is_array($element) || !in_array($element['type'] ?? '', ['art', 'text', 'photo'], true)) {
				continue;
			}

			$data = [
				'element_id' => (int)($element['element_id'] ?? 0),
				'area_id'    => (int)($element['area_id'] ?? 0),
				'type'       => $element['type'],
				'sort_order' => (int)($element['sort_order'] ?? 0)
			];

			foreach (['x', 'y', 'width', 'height'] as $key) {
				$data[$key] = str_replace(',', '.', trim((string)($element[$key] ?? '')));
			}

			foreach (['label', 'image', 'default_text', 'font', 'colour', 'align'] as $key) {
				$data[$key] = trim((string)($element[$key] ?? ''));
			}

			$data['max_length'] = trim((string)($element['max_length'] ?? '0'));

			foreach (['customer_text', 'customer_font', 'customer_colour', 'required'] as $key) {
				$data[$key] = empty($element[$key]) ? 0 : 1;
			}

			$elements[(int)$row] = $this->photoDefaults($data);
		}

		uasort($elements, fn($a, $b) => $a['sort_order'] <=> $b['sort_order']);

		return $elements;
	}

	/**
	 * A photo place without a main image is always filled in by the customer. A fixed photo cannot be "required".
	 *
	 * @param array<string, mixed> $element
	 *
	 * @return array<string, mixed>
	 */
	private function photoDefaults(array $element): array {
		if ($element['type'] === 'photo') {
			if ((string)$element['image'] === '') {
				$element['customer_text'] = 1;
			}

			if (empty($element['customer_text'])) {
				$element['required'] = 0;
			}
		}

		return $element;
	}

	/**
	 * Whether the customer has anything to fill in or change.
	 *
	 * @param array<int, array<string, mixed>> $elements
	 *
	 * @return bool
	 */
	private function isPersonal(array $elements): bool {
		foreach ($elements as $element) {
			$element = $this->photoDefaults($element);

			if (($element['type'] !== 'art') && (!empty($element['customer_text']) || !empty($element['customer_font']) || !empty($element['customer_colour']))) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Keep the shop product of a design in step: it carries the personalisation option only while
	 * the customer has something to fill in or change.
	 *
	 * @param int                              $design_id
	 * @param array<int, array<string, mixed>> $elements
	 *
	 * @return void
	 */
	private function syncPersonalOption(int $design_id, array $elements): void {
		$design = $this->model_modification_gelato_design->getDesign($design_id);

		if (empty($design['product_id']) || !$this->model_modification_gelato_design->productExists((int)$design['product_id'])) {
			return;
		}

		$this->load->model('localisation/language');

		$languages = array_map('intval', array_column($this->model_localisation_language->getLanguages(), 'language_id'));

		$option_id = $this->model_modification_gelato_design->getPersonalOptionId(htmlspecialchars($this->language->get('text_personal_option'), ENT_QUOTES, 'UTF-8'), $languages);

		$this->model_modification_gelato_design->setPersonalOption((int)$design['product_id'], $option_id, $this->isPersonal($elements));
	}

	/**
	 * Resolution an artwork or main image will print at, in dots per inch. 0 when there is no picture.
	 *
	 * @param array<string, mixed> $element
	 *
	 * @return int
	 */
	private function printResolution(array $element): int {
		if ($element['type'] === 'text') {
			return 0;
		}

		$file = $this->imageFile((string)$element['image']);

		$size = $file ? getimagesize($file) : false;

		if (!$size) {
			return 0;
		}

		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		if (GelatoRender::sideways($file)) {
			$size = [$size[1], $size[0]];
		}

		$across = $size[0] / ((float)$element['width'] / 25.4);
		$down = $size[1] / ((float)$element['height'] / 25.4);

		// A photo is cropped to fill its box, artwork is shown whole
		return (int)round(($element['type'] === 'photo') ? min($across, $down) : max($across, $down));
	}

	/**
	 * What is wrong with an element, an empty string when nothing is.
	 *
	 * @param array<string, mixed> $element
	 * @param bool                 $saving   false for a proof, which does not need names or artwork yet
	 *
	 * @return string
	 */
	private function elementError(array $element, bool $saving): string {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		if (!$this->between((string)$element['x'], -100, 3000) || !$this->between((string)$element['y'], -100, 3000)
			|| !$this->between((string)$element['width'], 1, 3000) || !$this->between((string)$element['height'], 1, 3000)) {
			return $this->language->get('error_position');
		}

		$customer = ($element['type'] !== 'art') && $element['customer_text'];

		if ($saving) {
			$label = $this->decode($element['label']);

			if (($customer && ($label === '')) || (mb_strlen($label, 'UTF-8') > 40)) {
				return $this->language->get('error_label');
			}
		}

		// Artwork is optional, but a chosen image has to be usable
		if (($element['type'] === 'art') && ($element['image'] !== '') && !$this->imageFile($element['image'])) {
			return $this->language->get('error_artwork');
		}

		if (($element['type'] === 'photo') && ($element['image'] !== '') && !$this->imageFile($element['image'])) {
			return $this->language->get('error_main_image');
		}

		if ($element['type'] === 'text') {
			$text = $this->decode($element['default_text']);

			if (!GelatoRender::allowedText($text)) {
				return $this->language->get('error_characters');
			}

			if (mb_strlen($text, 'UTF-8') > 100) {
				return $this->language->get('error_text_long');
			}

			if ($saving && !$element['customer_text'] && ($text === '')) {
				return $this->language->get('error_text_required');
			}

			if (!isset(GelatoRender::FONTS[$element['font']]) || !preg_match('/^#[0-9a-fA-F]{6}$/', $element['colour']) || !in_array($element['align'], ['left', 'center', 'right'], true)) {
				return $this->language->get('error_style');
			}

			if ($saving && $element['customer_text']) {
				if (!ctype_digit((string)$element['max_length']) || !$this->between((string)$element['max_length'], 1, 100)) {
					return $this->language->get('error_max_length');
				}

				if (mb_strlen($text, 'UTF-8') > (int)$element['max_length']) {
					return $this->language->get('error_text_over');
				}
			}
		}

		return '';
	}

	/**
	 * @param int                              $base_id
	 * @param array<int, array<string, mixed>> $areas    General print areas of the blank product
	 *
	 * @return bool
	 */
	private function validateDesign(int $base_id, array $areas): bool {
		if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		$name = $this->posted('name');

		if (($name === '') || (mb_strlen($name, 'UTF-8') > 255)) {
			$this->error['name'] = $this->language->get('error_name');
		}

		if (!$base_id) {
			$this->error['blank'] = $this->language->get('error_blank');
		}

		foreach ($this->postedElements() as $row => $element) {
			if (!isset($areas[$element['area_id']])) {
				$message = $this->language->get('error_variant_area');
			} else {
				$message = $this->elementError($element, true);
			}

			if ($message) {
				$this->error['elements'][$row] = $message;
			}
		}

		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		return empty($this->error);
	}

	/**
	 * Full path of an image chosen in the Image Manager, an empty string when it is not usable.
	 *
	 * @param string $image  HTML encoded path below the image folder, starting with data/
	 *
	 * @return string
	 */
	private function imageFile(string $image): string {
		$image = str_replace('\\', '/', $this->decode($image));

		if (!str_starts_with($image, 'data/') || str_contains($image, '..') || str_contains($image, "\0")) {
			return '';
		}

		if (!preg_match('/\.(png|jpe?g|gif|webp)$/i', $image) || !is_file(DIR_IMAGE . $image)) {
			return '';
		}

		return DIR_IMAGE . $image;
	}

	/**
	 * Elements as the renderer wants them: plain text and full file paths.
	 *
	 * @param array<int, array<string, mixed>> $elements
	 * @param bool                             $show_labels  Show the name of a customer text which has no default
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function drawable(array $elements, bool $show_labels = true): array {
		$list = [];

		foreach ($elements as $element) {
			$item = [
				'type'   => $element['type'],
				'x'      => (float)$element['x'],
				'y'      => (float)$element['y'],
				'width'  => (float)$element['width'],
				'height' => (float)$element['height']
			];

			if (($element['type'] === 'art') || ($element['type'] === 'photo')) {
				$item['file'] = $this->imageFile((string)$element['image']);
			}

			if ($element['type'] === 'text') {
				$text = $this->decode((string)$element['default_text']);

				if ($show_labels && ($text === '') && !empty($element['customer_text'])) {
					$text = $this->decode((string)$element['label']);
				}

				$item['text'] = $text;
				$item['font'] = (string)$element['font'];
				$item['colour'] = (string)$element['colour'];
				$item['align'] = (string)$element['align'];
			}

			$list[] = $item;
		}

		return $list;
	}

	/**
	 * A print file or product image must not silently lose a picture which has been moved or deleted.
	 *
	 * @param array<int, array<string, mixed>> $elements
	 *
	 * @return void
	 */
	private function checkArtwork(array $elements): void {
		foreach ($elements as $element) {
			if (($element['type'] !== 'text') && ((string)$element['image'] !== '') && !$this->imageFile((string)$element['image'])) {
				throw new \RuntimeException(sprintf($this->language->get('error_artwork_missing'), htmlspecialchars($this->decode((string)$element['image']), ENT_QUOTES, 'UTF-8')));
			}
		}
	}

	/**
	 * @param array<int, array<string, mixed>> $elements
	 * @param int                              $area_id
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function areaElements(array $elements, int $area_id): array {
		return array_values(array_filter($elements, fn($element) => (int)$element['area_id'] === $area_id));
	}

	/**
	 * @param array<int, array<string, mixed>> $areas
	 * @param array<int, array<string, mixed>> $elements
	 *
	 * @return array<string, mixed>  First print area with something on it
	 */
	private function firstDrawnArea(array $areas, array $elements): array {
		foreach ($areas as $area_id => $area) {
			if ($this->areaElements($elements, $area_id)) {
				return $area;
			}
		}

		return reset($areas);
	}

	/**
	 * Resolution of a proof: its longest side is 800 pixels at most.
	 *
	 * @param array<string, mixed> $area
	 *
	 * @return float
	 */
	private function proofDpi(array $area): float {
		$longest = max((float)$area['width_mm'], (float)$area['height_mm']) + 2 * (float)$area['bleed_mm'];

		return min((float)$area['dpi'], 800 / ($longest / 25.4));
	}

	/**
	 * @param string $image     Path below the image folder
	 * @param string $contents
	 *
	 * @return void
	 */
	private function saveImage(string $image, string $contents): void {
		$directory = dirname(DIR_IMAGE . $image);

		if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
			throw new \RuntimeException(sprintf($this->language->get('error_write'), dirname($image)));
		}

		if (!is_writable($directory) || (file_put_contents(DIR_IMAGE . $image, $contents) === false)) {
			throw new \RuntimeException(sprintf($this->language->get('error_write'), dirname($image)));
		}
	}

	/**
	 * An amount from Gelato in the default currency of the shop.
	 */
	private function shopAmount($amount, string $currency): float {
		$shop = (string)$this->config->get('config_currency');

		if (($currency === '') || ($currency === $shop)) {
			return (float)$amount;
		}

		return (float)$this->currency->convert((float)$amount, $currency, $shop);
	}

	/**
	 * @param array<int, array<string, mixed>> $variants   Available variants, keyed by ID
	 * @param int                              $option_id  Option made earlier for the blank product, or 0
	 *
	 * @return bool
	 */
	private function validateProduct(array $variants, int $option_id): bool {
		if (!$this->user->hasPermission('modify', 'modification/' . $this->name)) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if (!$this->user->hasPermission('modify', 'catalog/product')) {
			$this->error['warning'] = $this->language->get('error_permission_product');
		}

		$name = $this->posted('product_name');

		if (($name === '') || (mb_strlen($name, 'UTF-8') > 255)) {
			$this->error['product_name'] = $this->language->get('error_name');
		}

		$model = $this->posted('model');

		if (($model === '') || (mb_strlen($model, 'UTF-8') > 64)) {
			$this->error['model'] = $this->language->get('error_model');
		}

		$included = 0;

		foreach ($variants as $variant_id => $variant) {
			$row = $this->request->post['variant'][$variant_id] ?? [];

			if (empty($row['include'])) {
				continue;
			}

			$included++;

			$price = str_replace(',', '.', trim((string)($row['price'] ?? '')));

			if (!$this->between($price, 0.01, 1000000)) {
				$this->error['price'][$variant_id] = $this->language->get('error_price');
			}
		}

		if (!$included) {
			$this->error['variants'] = $this->language->get('error_include');
		}

		if (($included > 1) && !$option_id) {
			$option_name = $this->posted('option_name');

			if (($option_name === '') || (mb_strlen($option_name, 'UTF-8') > 128)) {
				$this->error['option_name'] = $this->language->get('error_option_name');
			}
		}

		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		return empty($this->error);
	}

	/**
	 * Add the product through the catalogue model of the shop.
	 *
	 * @param array<string, mixed>             $design
	 * @param array<int, array<string, mixed>> $areas
	 * @param array<int, array<string, mixed>> $elements
	 * @param array<int, array<string, mixed>> $variants
	 * @param int                              $option_id
	 *
	 * @return int  product_id
	 */
	private function createProduct(array $design, array $areas, array $elements, array $variants, int $option_id): int {
		$design_id = (int)$design['design_id'];

		// One picture for every print area with something on it
		$renderer = $this->renderer();

		$images = [];

		foreach ($areas as $area_id => $area) {
			$on_area = $this->areaElements($elements, $area_id);

			if (!$on_area) {
				continue;
			}

			$this->checkArtwork($on_area);

			$image = 'data/gelato/design-' . $design_id . '-' . $area_id . '-' . time() . '.png';

			$this->saveImage($image, $renderer->png($renderer->productImage($area, $this->drawable($on_area), $this->language->get('text_photo_place'))));

			$images[] = $image;
		}

		$chosen = [];

		foreach ($variants as $variant_id => $variant) {
			$row = $this->request->post['variant'][$variant_id] ?? [];

			if (empty($row['include'])) {
				continue;
			}

			$variant['selling_price'] = round((float)str_replace(',', '.', trim((string)$row['price'])), 4);

			$chosen[$variant_id] = $variant;
		}

		$price = min(array_column($chosen, 'selling_price'));

		$costs = [];

		foreach ($chosen as $variant) {
			$costs[] = $this->shopAmount($variant['cost'], $variant['currency']);
		}

		// Weight in grams or kilograms, whichever the shop has
		$grams = [];

		foreach ($chosen as $variant_id => $variant) {
			$unit = strtolower((string)$variant['weight_unit']);

			$grams[$variant_id] = (float)$variant['weight'] * (in_array($unit, ['kg', 'kilograms'], true) ? 1000 : 1);
		}

		$weight_class_id = (int)$this->config->get('config_weight_class_id');
		$weight_divisor = 0;

		$this->load->model('localisation/weight_class');

		foreach ($this->model_localisation_weight_class->getWeightClasses() as $weight_class) {
			$unit = strtolower(trim((string)$weight_class['unit']));

			if (($unit === 'g') || (($unit === 'kg') && !$weight_divisor)) {
				$weight_class_id = (int)$weight_class['weight_class_id'];
				$weight_divisor = ($unit === 'g') ? 1 : 1000;
			}
		}

		$weight = $weight_divisor ? min($grams) / $weight_divisor : 0;

		$this->load->model('localisation/language');
		$this->load->model('setting/store');
		$this->load->model('catalog/product');

		$languages = array_map('intval', array_column($this->model_localisation_language->getLanguages(), 'language_id'));

		// The description is stored the way the product editor stores it
		$description = '';
		$typed = $this->decode($this->posted('description'));

		if ($typed !== '') {
			$description = htmlspecialchars('<p>' . nl2br(htmlspecialchars($typed, ENT_NOQUOTES, 'UTF-8')) . '</p>', ENT_COMPAT, 'UTF-8');
		}

		$descriptions = [];

		foreach ($languages as $language_id) {
			$descriptions[$language_id] = [
				'name'             => $this->posted('product_name'),
				'meta_description' => '',
				'meta_keyword'     => '',
				'description'      => $description,
				'tag'              => ''
			];
		}

		$data = [
			'product_description' => $descriptions,
			'model'               => $this->posted('model'),
			'sku'                 => '',
			'upc'                 => '',
			'ean'                 => '',
			'jan'                 => '',
			'isbn'                => '',
			'mpn'                 => '',
			'location'            => '',
			'price'               => $price,
			'cost'                => round(min($costs), 4),
			'quote'               => 0,
			'age_minimum'         => 0,
			'tax_class_id'        => (int)$this->posted('tax_class_id'),
			'date_available'      => date('Y-m-d', strtotime('-1 day')),
			'sort_order'          => 0,
			'status'              => 0,
			'quantity'            => 1000,
			'minimum'             => 1,
			'subtract'            => 0,
			'stock_status_id'     => (int)$this->config->get('config_stock_status_id'),
			'shipping'            => 1,
			'length'              => 0,
			'width'               => 0,
			'height'              => 0,
			'length_class_id'     => (int)$this->config->get('config_length_class_id'),
			'weight'              => $weight,
			'weight_class_id'     => $weight_class_id,
			'manufacturer_id'     => 0,
			'points'              => 0,
			'image'               => $images[0] ?? '',
			'product_store'       => array_merge([0], array_map('intval', array_column($this->model_setting_store->getStores(), 'store_id'))),
			'product_category'    => array_values(array_unique(array_filter(array_map('intval', (array)($this->request->post['category'] ?? []))))),
			'product_image'       => []
		];

		foreach (array_slice($images, 1) as $number => $image) {
			$data['product_image'][] = ['image' => $image, 'sort_order' => $number + 1];
		}

		// Several variants become one drop down list on the product page
		if (count($chosen) > 1) {
			if (!$option_id) {
				$option_id = $this->model_modification_gelato_design->addOption($this->posted('option_name'), $languages);
			}

			$values = [];
			$sort_order = 0;

			foreach ($chosen as $variant_id => $variant) {
				$label = $variant['label'] ?: htmlspecialchars((string)$variant['product_uid'], ENT_QUOTES, 'UTF-8');

				$values[] = [
					'option_value_id' => $this->model_modification_gelato_design->getOptionValueId((int)$design['base_id'], $variant_id, $option_id, $label, ++$sort_order, $languages),
					'quantity'        => 1000,
					'subtract'        => 0,
					'price'           => round($variant['selling_price'] - $price, 4),
					'price_prefix'    => '+',
					'points'          => 0,
					'points_prefix'   => '+',
					'weight'          => $weight_divisor ? ($grams[$variant_id] - min($grams)) / $weight_divisor : 0,
					'weight_prefix'   => '+'
				];
			}

			$data['product_option'] = [
				[
					'type'                 => 'select',
					'option_id'            => $option_id,
					'required'             => 1,
					'product_option_value' => $values
				]
			];
		}

		// What the customer types or uploads is tied to the cart line and order through an option
		if ($this->isPersonal($elements)) {
			$data['product_option'][] = [
				'type'         => 'text',
				'option_id'    => $this->model_modification_gelato_design->getPersonalOptionId(htmlspecialchars($this->language->get('text_personal_option'), ENT_QUOTES, 'UTF-8'), $languages),
				'required'     => 1,
				'option_value' => ''
			];
		}

		unset($this->session->data['new_product_id']);

		$this->model_catalog_product->addProduct($data);

		$product_id = (int)($this->session->data['new_product_id'] ?? 0);

		unset($this->session->data['new_product_id']);

		if (!$product_id) {
			throw new \RuntimeException($this->language->get('error_product_failed'));
		}

		$this->model_modification_gelato_design->setProduct($design_id, $product_id);
		$this->model_modification_gelato_design->linkProduct($product_id, $design_id, (count($chosen) === 1) ? (int)array_key_first($chosen) : 0);

		return $product_id;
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

		if (($this->request->server['REQUEST_METHOD'] === 'POST') && $this->validateForm($variants, $base_id)) {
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
	 * The order statuses ticked in the settings.
	 *
	 * @return array<int, int>
	 */
	private function postedStatuses(): array {
		return array_values(array_filter(array_map('intval', (array)($this->request->post['gelato_cancel_statuses'] ?? []))));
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
	 * @param int                              $base_id   0 for a new blank product
	 *
	 * @return bool
	 */
	private function validateForm(array $variants, int $base_id): bool {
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

		// A print area with something on it in a design cannot be removed or limited to one variant
		if ($base_id) {
			$this->load->model('modification/gelato_design');

			$general = [];

			foreach ($this->postedAreas() as $area) {
				if (!$area['variant_id']) {
					$general[] = $area['area_id'];
				}
			}

			if (array_diff($this->model_modification_gelato_design->getUsedAreaIds($base_id), $general)) {
				$this->error['warning'] = $this->language->get('error_area_used');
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
