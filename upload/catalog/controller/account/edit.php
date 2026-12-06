<?php
/**
 * Class ControllerAccountEdit
 *
 * @package NivoCart
 */
class ControllerAccountEdit extends Controller {
	private $error = [];

	public function index() {
		if (!$this->customer->isLogged()) {
			$this->session->data['redirect'] = $this->url->link('account/edit', '', 'SSL');

			$this->redirect($this->url->link('account/login', '', 'SSL'));
		}

		if (!$this->customer->isSecure() || $this->customer->loginExpired()) {
			$this->customer->logout();

			$this->session->data['redirect'] = $this->url->link('account/edit', '', 'SSL');

			$this->redirect($this->url->link('account/login', '', 'SSL'));
		}

		$this->language->load('account/edit');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('account/customer');

		if ($this->request->server['REQUEST_METHOD'] === 'POST') {
			if (!isset($this->request->get['customer_token']) || !isset($this->session->data['customer_token']) || $this->request->get['customer_token'] !== $this->session->data['customer_token']) {
				$this->customer->logout();

				$this->session->data['redirect'] = $this->url->link('account/edit', '', 'SSL');

				$this->redirect($this->url->link('account/login', '', 'SSL'));
			}

			$this->customer->setToken();

			if ($this->validate()) {
				$this->model_account_customer->editCustomer($this->request->post);

				$this->syncCookieConsent();

				$this->session->data['success'] = $this->language->get('text_success');

				$this->redirect($this->url->link('account/account', '', 'SSL'));
			}
		}

		$this->data['breadcrumbs'] = [];

		$this->data['breadcrumbs'][] = [
			'text'      => $this->language->get('text_home'),
			'href'      => $this->url->link('common/home', '', 'SSL'),
			'separator' => false
		];

		$this->data['breadcrumbs'][] = [
			'text'      => $this->language->get('text_account'),
			'href'      => $this->url->link('account/account', '', 'SSL'),
			'separator' => $this->language->get('text_separator')
		];

		$this->data['breadcrumbs'][] = [
			'text'      => $this->language->get('text_edit'),
			'href'      => $this->url->link('account/edit', '', 'SSL'),
			'separator' => $this->language->get('text_separator')
		];

		$this->data['heading_title'] = $this->language->get('heading_title');

		$this->data['heading_gdpr'] = $this->language->get('heading_gdpr');
		$this->data['heading_copying'] = $this->language->get('heading_copying');
		$this->data['heading_closing'] = $this->language->get('heading_closing');

		$this->data['text_your_details'] = $this->language->get('text_your_details');
		$this->data['text_female'] = $this->language->get('text_female');
		$this->data['text_male'] = $this->language->get('text_male');
		$this->data['text_print_data'] = $this->language->get('text_print_data');

		$this->data['entry_firstname'] = $this->language->get('entry_firstname');
		$this->data['entry_lastname'] = $this->language->get('entry_lastname');
		$this->data['entry_email'] = $this->language->get('entry_email');
		$this->data['entry_telephone'] = $this->language->get('entry_telephone');
		$this->data['entry_gender'] = $this->language->get('entry_gender');
		$this->data['entry_date_of_birth'] = $this->language->get('entry_date_of_birth');

		$this->data['gdpr_firstname'] = $this->language->get('gdpr_firstname');
		$this->data['gdpr_lastname'] = $this->language->get('gdpr_lastname');
		$this->data['gdpr_address'] = $this->language->get('gdpr_address');
		$this->data['gdpr_email'] = $this->language->get('gdpr_email');
		$this->data['gdpr_telephone'] = $this->language->get('gdpr_telephone');
		$this->data['gdpr_gender'] = $this->language->get('gdpr_gender');
		$this->data['gdpr_date_of_birth'] = $this->language->get('gdpr_date_of_birth');
		$this->data['gdpr_password'] = $this->language->get('gdpr_password');
		$this->data['gdpr_ip'] = $this->language->get('gdpr_ip');
		$this->data['gdpr_user_agent'] = $this->language->get('gdpr_user_agent');

		$this->data['help_gdpr'] = $this->language->get('help_gdpr');
		$this->data['help_copying'] = $this->language->get('help_copying');
		$this->data['help_closing'] = $this->language->get('help_closing');

		$this->data['dialog_gender'] = $this->language->get('dialog_gender');
		$this->data['dialog_date_of_birth'] = $this->language->get('dialog_date_of_birth');

		$this->data['button_view'] = $this->language->get('button_view');
		$this->data['button_print'] = $this->language->get('button_print');
		$this->data['button_download'] = $this->language->get('button_download');
		$this->data['button_continue'] = $this->language->get('button_continue');
		$this->data['button_delete'] = $this->language->get('button_delete');
		$this->data['button_back'] = $this->language->get('button_back');

		if (isset($this->error['warning'])) {
			$this->data['error_warning'] = $this->error['warning'];
		} else {
			$this->data['error_warning'] = '';
		}

		if (isset($this->error['firstname'])) {
			$this->data['error_firstname'] = $this->error['firstname'];
		} else {
			$this->data['error_firstname'] = '';
		}

		if (isset($this->error['lastname'])) {
			$this->data['error_lastname'] = $this->error['lastname'];
		} else {
			$this->data['error_lastname'] = '';
		}

		if (isset($this->error['email'])) {
			$this->data['error_email'] = $this->error['email'];
		} else {
			$this->data['error_email'] = '';
		}

		if (isset($this->error['telephone'])) {
			$this->data['error_telephone'] = $this->error['telephone'];
		} else {
			$this->data['error_telephone'] = '';
		}

		if (isset($this->error['date_of_birth'])) {
			$this->data['error_date_of_birth'] = $this->error['date_of_birth'];
		} else {
			$this->data['error_date_of_birth'] = '';
		}

		$this->data['action'] = $this->url->link('account/edit', 'customer_token=' . $this->session->data['customer_token'], 'SSL');

		$this->data['close_account'] = $this->url->link('account/delete', '', 'SSL');
		// Redirects to Personal page to View, Download(pdf) and Print GDPR data
		$this->data['customer_data'] = $this->url->link('account/edit/personal', '', 'SSL');

		if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
			$customer_info = $this->model_account_customer->getCustomer($this->customer->getId());
		}

		if (isset($this->request->post['firstname'])) {
			$this->data['firstname'] = $this->request->post['firstname'];
		} elseif (isset($customer_info['firstname'])) {
			$this->data['firstname'] = $customer_info['firstname'];
		} else {
			$this->data['firstname'] = '';
		}

		if (isset($this->request->post['lastname'])) {
			$this->data['lastname'] = $this->request->post['lastname'];
		} elseif (isset($customer_info['lastname'])) {
			$this->data['lastname'] = $customer_info['lastname'];
		} else {
			$this->data['lastname'] = '';
		}

		if (isset($this->request->post['email'])) {
			$this->data['email'] = $this->request->post['email'];
		} elseif (isset($customer_info['email'])) {
			$this->data['email'] = $customer_info['email'];
		} else {
			$this->data['email'] = '';
		}

		if (isset($this->request->post['telephone'])) {
			$this->data['telephone'] = $this->request->post['telephone'];
		} elseif (isset($customer_info['telephone'])) {
			$this->data['telephone'] = $customer_info['telephone'];
		} else {
			$this->data['telephone'] = '';
		}

		$this->data['show_gender'] = $this->config->get('config_customer_gender');

		if (isset($this->request->post['gender'])) {
			$this->data['gender'] = $this->request->post['gender'];
		} elseif (isset($customer_info['gender'])) {
			$this->data['gender'] = $customer_info['gender'];
		} else {
			$this->data['gender'] = 0;
		}

		$this->data['show_dob'] = $this->config->get('config_customer_dob');

		if (isset($this->request->post['date_of_birth'])) {
			$this->data['date_of_birth'] = $this->request->post['date_of_birth'];
		} elseif (isset($customer_info['date_of_birth'])) {
			$this->data['date_of_birth'] = date('Y-m-d', strtotime($customer_info['date_of_birth']));
		} else {
			$this->data['date_of_birth'] = '1970-01-01';
		}

		$this->data['track_online'] = $this->config->get('config_customer_online');

		// Cookie Consent section — only shown when at least one analytics tool is configured
		$ga_raw = trim($this->config->get('config_google_analytics') ?? '');
		$matomo_raw = trim($this->config->get('config_matomo_analytics') ?? '');

		$analytics_configured = ($ga_raw !== '' || $matomo_raw !== '');
		$reviews_configured = (trim($this->config->get('config_google_reviews') ?? '') !== '');

		$this->data['show_analytics_consent'] = $analytics_configured;
		$this->data['show_reviews_consent'] = $reviews_configured;
		$this->data['show_cookie_consent'] = ($analytics_configured || $reviews_configured);

		$this->data['heading_cookie_consent'] = $this->language->get('heading_cookie_consent');
		$this->data['entry_cookie_consent'] = $this->language->get('entry_cookie_consent');
		$this->data['help_cookie_consent'] = $this->language->get('help_cookie_consent');
		$this->data['text_cookie_yes'] = $this->language->get('text_cookie_yes');
		$this->data['text_cookie_no'] = $this->language->get('text_cookie_no');
		$this->data['entry_reviews_consent'] = $this->language->get('entry_reviews_consent');
		$this->data['help_reviews_consent'] = $this->language->get('help_reviews_consent');
		$this->data['text_reviews_yes'] = $this->language->get('text_reviews_yes');
		$this->data['text_reviews_no'] = $this->language->get('text_reviews_no');

		if (isset($this->request->post['cookie_analytics_consent'])) {
			$this->data['cookie_analytics_consent'] = $this->request->post['cookie_analytics_consent'] !== '' ? (int)$this->request->post['cookie_analytics_consent'] : null;
		} elseif (isset($customer_info['cookie_analytics_consent'])) {
			$val = $customer_info['cookie_analytics_consent'];
			$this->data['cookie_analytics_consent'] = ($val !== null && $val !== '') ? (int)$val : null;
		} else {
			$this->data['cookie_analytics_consent'] = null;
		}

		// Review invitations: not set means the customer is invited (opt-in by default)
		if (isset($this->request->post['cookie_reviews_consent'])) {
			$this->data['cookie_reviews_consent'] = $this->request->post['cookie_reviews_consent'] !== '' ? (int)$this->request->post['cookie_reviews_consent'] : null;
		} elseif (isset($customer_info['cookie_reviews_consent'])) {
			$this->data['cookie_reviews_consent'] = (int)$customer_info['cookie_reviews_consent'];
		} else {
			$this->data['cookie_reviews_consent'] = null;
		}

		$this->data['back'] = $this->url->link('account/account', '', 'SSL');

		// Theme
		$this->data['template'] = $this->config->get('config_template');

		$this->resolveTemplate('account/edit');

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
	 * Keeps the cc_accepted browser cookie in step with the saved Cookie Consent choice.
	 * When the customer opts out, the analytics cookies set earlier (Google Analytics
	 * and Matomo) are expired as well, so withdrawing consent removes what was stored.
	 *
	 * @return void
	 */
	protected function syncCookieConsent(): void {
		$ga_raw = trim($this->config->get('config_google_analytics') ?? '');
		$matomo_raw = trim($this->config->get('config_matomo_analytics') ?? '');
		$reviews_raw = trim($this->config->get('config_google_reviews') ?? '');

		if (($ga_raw === '' && $matomo_raw === '' && $reviews_raw === '') || !array_key_exists('cookie_analytics_consent', $this->request->post)) {
			return;
		}

		$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
		$consent_val = $this->request->post['cookie_analytics_consent'];
		$cookie_val = ($consent_val !== '') ? (string)(int)$consent_val : '0';

		setcookie('cc_accepted', $cookie_val, [
			'expires'  => time() + (365 * 24 * 3600),
			'path'     => '/',
			'secure'   => $secure,
			'httponly' => false,
			'samesite' => 'Lax',
		]);

		if ($cookie_val === '0') {
			$this->expireAnalyticsCookies($secure);
		}
	}

	/**
	 * Expires the analytics cookies the browser sent with this request: Google Analytics
	 * (_ga, _ga_<ID>, _gid, _gat*, _gcl_*, _gac_*, __utm*) and Matomo (_pk_*, mtm_*, matomo_*).
	 * They are set by JavaScript on the site domain or one of its parent domains, so each
	 * one is expired for the host itself and for every parent domain of the host.
	 *
	 * @param bool $secure
	 *
	 * @return void
	 */
	protected function expireAnalyticsCookies(bool $secure): void {
		$host = preg_replace('/:\d+$/', '', (string)($this->request->server['HTTP_HOST'] ?? ''));

		$domains = [''];

		if ($host !== '' && !filter_var($host, FILTER_VALIDATE_IP)) {
			$parts = explode('.', $host);

			for ($i = 0; $i < count($parts) - 1; $i++) {
				$domains[] = '.' . implode('.', array_slice($parts, $i));
			}
		}

		$pattern = '/^(_ga|_ga_.+|_gid|_gat|_gat_.+|_gcl_.+|_gac_.+|_gaexp|__utm[a-z]+|_pk_.+|mtm_.+|matomo_.+)$/i';

		foreach (array_keys($_COOKIE) as $name) {
			if (!preg_match($pattern, (string)$name)) {
				continue;
			}

			foreach ($domains as $domain) {
				$options = [
					'expires'  => time() - 3600,
					'path'     => '/',
					'secure'   => $secure,
					'httponly' => false,
					'samesite' => 'Lax',
				];

				if ($domain !== '') {
					$options['domain'] = $domain;
				}

				setcookie((string)$name, '', $options);
			}

			unset($_COOKIE[$name]);
		}
	}

	protected function validate() {
		if ((mb_strlen($this->request->post['firstname'], 'UTF-8') < 1) || (mb_strlen($this->request->post['firstname'], 'UTF-8') > 32)) {
			$this->error['firstname'] = $this->language->get('error_firstname');
		}

		if ((mb_strlen($this->request->post['lastname'], 'UTF-8') < 1) || (mb_strlen($this->request->post['lastname'], 'UTF-8') > 32)) {
			$this->error['lastname'] = $this->language->get('error_lastname');
		}

		if (!emailIsValid($this->request->post['email'])) {
			$this->error['email'] = $this->language->get('error_email');
		} elseif ($this->customer->getEmail() !== $this->request->post['email']) {
			// Only check the domain's mail records when the address has changed
			$this->load->model('tool/email');

			if (!$this->model_tool_email->verifyMail($this->request->post['email'])) {
				$this->error['email'] = $this->language->get('error_email');
			}
		}

		if (($this->customer->getEmail() !== $this->request->post['email']) && $this->model_account_customer->getTotalCustomersByEmail($this->request->post['email'])) {
			$this->error['warning'] = $this->language->get('error_exists');
		}

		if ((mb_strlen($this->request->post['telephone'], 'UTF-8') < 3) || (mb_strlen($this->request->post['telephone'], 'UTF-8') > 32)) {
			$this->error['telephone'] = $this->language->get('error_telephone');
		}

		if ($this->config->get('config_customer_dob')) {
			if (isset($this->request->post['date_of_birth']) && (mb_strlen($this->request->post['date_of_birth'], 'UTF-8') === 10)) {
				if ($this->request->post['date_of_birth'] !== date('Y-m-d', strtotime($this->request->post['date_of_birth']))) {
					$this->error['date_of_birth'] = $this->language->get('error_date_of_birth');
				}
			} else {
				$this->error['date_of_birth'] = $this->language->get('error_date_of_birth');
			}
		}

		return empty($this->error);
	}

	/**
	 * Function personal
	 *
	 * Standalone page to View, Download(pdf) and Print GDPR data.
	 * Uses Dompdf. Strict urls and inline CSS are required.
	 * 
	 * Calls -> account_data.tpl
	 */
	public function personal() {
		$this->language->load('account/edit');

		$this->data['title'] = $this->language->get('heading_title');

		// Resolve server base URL
		if ((isset($this->request->server['HTTPS']) && in_array($this->request->server['HTTPS'], ['on', '1'], true)) ||
			(isset($this->request->server['SERVER_PORT']) && $this->request->server['SERVER_PORT'] === '443') ||
			(isset($this->request->server['HTTP_X_FORWARDED_PROTO']) && $this->request->server['HTTP_X_FORWARDED_PROTO'] === 'https')
		) {
			$image_base = HTTPS_IMAGE;
			$catalog_base = HTTPS_SERVER . '/catalog/';
		} else {
			$image_base = HTTP_IMAGE;
			$catalog_base = HTTP_SERVER . '/catalog/';
		}

		$this->data['direction'] = $this->language->get('direction');
		$this->data['language'] = $this->language->get('code');

		$this->data['text_customer_data'] = $this->language->get('text_customer_data');

		$this->data['text_customer_id'] = $this->language->get('text_customer_id');
		$this->data['text_date_added'] = $this->language->get('text_date_added');
		$this->data['text_email'] = $this->language->get('text_email');
		$this->data['text_telephone'] = $this->language->get('text_telephone');
		$this->data['text_gender'] = $this->language->get('text_gender');
		$this->data['text_date_of_birth'] = $this->language->get('text_date_of_birth');
		$this->data['text_ip'] = $this->language->get('text_ip');
		$this->data['text_user_agent'] = $this->language->get('text_user_agent');
		$this->data['text_copyrights'] = $this->language->get('text_copyrights');

		$this->data['text_firstname'] = $this->language->get('text_firstname');
		$this->data['text_lastname'] = $this->language->get('text_lastname');
		$this->data['text_company'] = $this->language->get('text_company');
		$this->data['text_company_id'] = $this->language->get('text_company_id');
		$this->data['text_tax_id'] = $this->language->get('text_tax_id');
		$this->data['text_address_1'] = $this->language->get('text_address_1');
		$this->data['text_address_2'] = $this->language->get('text_address_2');
		$this->data['text_city'] = $this->language->get('text_city');
		$this->data['text_postcode'] = $this->language->get('text_postcode');
		$this->data['text_zone'] = $this->language->get('text_zone');
		$this->data['text_zone_code'] = $this->language->get('text_zone_code');
		$this->data['text_country'] = $this->language->get('text_country');

		$this->load->model('account/customer');
		$this->load->model('account/address');
		$this->load->model('setting/setting');

		// Check if pdf has been selected
		$pdf = (isset($this->request->get['pdf'])) ? true : false;

		// Get Store Logo
		$config_logo = $this->config->get('config_logo');

		$logo = ($config_logo && file_exists(DIR_IMAGE . $config_logo)) ? $config_logo : 'data/logo.png';

		$this->data['logo_name'] = pathinfo($logo, PATHINFO_FILENAME);
		$this->data['logo_ext'] = pathinfo($logo, PATHINFO_EXTENSION);

		if ($pdf) {
			$this->data['logo'] = DIR_IMAGE . $logo;
		} else {
			$this->data['logo'] = $this->request->server['HTTPS'] ? HTTPS_IMAGE . $logo : HTTP_IMAGE . $logo;
		}

		// Build Customer's data
		$customer_id = $this->customer->getId();

		$this->data['customers'] = [];
		$this->data['addresses'] = [];

		if ($customer_id) {
			$customer_info = $this->model_account_customer->getCustomer($customer_id);

			if ($customer_info) {
				$store_info = $this->model_setting_setting->getSetting('config', $customer_info['store_id']);

				if ($store_info) {
					$store_address = $store_info['config_address'];
					$store_email = $store_info['config_email'];
					$store_telephone = $store_info['config_telephone'];
				} else {
					$store_address = $this->config->get('config_address');
					$store_email = $this->config->get('config_email');
					$store_telephone = $this->config->get('config_telephone');
				}

				$store_url = $this->request->server['HTTPS'] ? rtrim(HTTPS_SERVER, '/') : rtrim(HTTP_SERVER, '/');

				$store_company_id = $this->config->get('config_company_id') ? $this->config->get('config_company_id') : '';
				$store_company_tax_id = $this->config->get('config_company_tax_id') ? $this->config->get('config_company_tax_id') : '';

				$show_gender = $this->config->get('config_customer_gender');

				if ($show_gender && isset($customer_info['gender'])) {
					$customer_gender = $customer_info['gender'] ? $this->language->get('text_female') : $this->language->get('text_male');
				} else {
					$customer_gender = '';
				}

				$show_dob = $this->config->get('config_customer_dob');

				if ($show_dob && isset($customer_info['date_of_birth'])) {
					$customer_date_of_birth = date('Y-m-d', strtotime($customer_info['date_of_birth']));
				} else {
					$customer_date_of_birth = '';
				}

				$track_online = $this->config->get('config_customer_online');

				if ($track_online) {
					$customer_user_agent = $this->model_account_customer->getCustomerUserAgent($customer_id);
				} else {
					$customer_user_agent = '';
				}

				$this->data['customers'][] = [
					'customer_id'          => $customer_id,
					'date_added'           => date($this->language->get('date_format_short'), strtotime($customer_info['date_added'])),
					'store_name'           => $this->config->get('config_name'),
					'store_address'        => nl2br($store_address),
					'store_email'          => $store_email,
					'store_telephone'      => $store_telephone,
					'store_url'            => $store_url,
					'store_company_id'     => $store_company_id,
					'store_company_tax_id' => $store_company_tax_id,
					'firstname'            => $customer_info['firstname'],
					'lastname'             => $customer_info['lastname'],
					'email'                => $customer_info['email'],
					'telephone'            => $customer_info['telephone'],
					'gender'               => $customer_gender,
					'date_of_birth'        => $customer_date_of_birth,
					'user_agent'           => $customer_user_agent,
					'ip'                   => $customer_info['ip']
				];

				// Addresses
				$results = $this->model_account_address->getAddresses();

				foreach ($results as $result) {
					if ($result['address_format']) {
						$format = $result['address_format'];
					} else {
						$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
					}

					$find = [
						'{firstname}',
						'{lastname}',
						'{company}',
						'{address_1}',
						'{address_2}',
						'{city}',
						'{postcode}',
						'{zone}',
						'{zone_code}',
						'{country}'
					];

					$replace = [
						'firstname' => $result['firstname'],
						'lastname'  => $result['lastname'],
						'company'   => $result['company'],
						'address_1' => $result['address_1'],
						'address_2' => $result['address_2'],
						'city'      => $result['city'],
						'postcode'  => $result['postcode'],
						'zone'      => $result['zone'],
						'zone_code' => $result['zone_code'],
						'country'   => $result['country']
					];

					$this->data['addresses'][] = [
						'address_id' => $result['address_id'],
						'address'    => str_replace(["\r\n", "\r", "\n"], '<br />', preg_replace(["/\s\s+/", "/\r\r+/", "/\n\n+/"], '<br />', trim(str_replace($find, $replace, $format))))
					];
				}
			}
		}

		// Get Theme
		$this->data['template'] = $this->config->get('config_template');

		$this->resolveTemplate('account/account_data');

		// Dompdf or View/Print output
		if ($pdf) {
			$this->data['image_base'] = DIR_IMAGE;
			$this->data['catalog_base'] = DIR_APPLICATION;

			$document_type = $this->language->get('text_customer_data');

			$document = str_replace(' ', '-', $document_type);

			$this->response->setOutput(pdf($this->render(), $document, $this->customer->getId()));
		} else {
			$this->data['image_base'] = $image_base;
			$this->data['catalog_base'] = $catalog_base;

			$this->response->setOutput($this->render());
		}
	}
}
