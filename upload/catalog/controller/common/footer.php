<?php
/**
 * Class ControllerCommonFooter
 *
 * @package NivoCart
 */
class ControllerCommonFooter extends Controller {
	/** Error array Placeholder */

	protected function index() {
		$this->language->load('common/footer');

		$this->data['scripts'] = $this->document->getScripts();

		// Footer
		$this->load->model('design/footer');

		$this->data['total_footers'] = $this->model_design_footer->getTotalFooters();
		$this->data['max_position'] = $this->model_design_footer->getFooterMaxPosition();

		$this->data['footer_routes'] = [];
		$this->data['footer_blocks'] = [];

		$routes = $this->model_design_footer->getFooterRoutes();

		if ($routes) {
			foreach ($routes as $route) {
				if ($route['external_link']) {
					$href = html_entity_decode($route['route'], ENT_QUOTES, 'UTF-8');
				} else {
					$href = $this->url->link($route['route']);
				}

				$this->data['footer_routes'][] = [
					'footer_id' => $route['footer_id'],
					'title'     => $route['title'],
					'route'     => $href
				];
			}
		}

		$blocks = $this->model_design_footer->getFooters();

		if ($blocks) {
			foreach ($blocks as $block) {
				$this->data['footer_blocks'][] = [
					'footer_id' => $block['footer_id'],
					'name'      => $block['name'],
					'position'  => $block['position'],
					'status'    => $block['status']
				];
			}
		}

		$this->data['company'] = $this->config->get('config_name');
		$this->data['address'] = nl2br($this->config->get('config_address'));
		$this->data['telephone'] = $this->config->get('config_telephone');
		$this->data['email'] = $this->config->get('config_email');

		$this->data['facebook'] = html_entity_decode($this->config->get('config_facebook'), ENT_QUOTES, 'UTF-8');
		$this->data['twitter'] = html_entity_decode($this->config->get('config_twitter'), ENT_QUOTES, 'UTF-8');
		$this->data['pinterest'] = html_entity_decode($this->config->get('config_pinterest'), ENT_QUOTES, 'UTF-8');
		$this->data['instagram'] = html_entity_decode($this->config->get('config_instagram'), ENT_QUOTES, 'UTF-8');

		$template = $this->config->get('config_template');

		$web_design = $this->config->get($template . '_web_design');

		$this->data['web_design'] = $web_design ? html_entity_decode($web_design, ENT_QUOTES, 'UTF-8') : '';

		$this->data['powered'] = $this->language->get('text_powered');
		$this->data['copyright'] = sprintf($this->language->get('text_copyright'), $this->config->get('config_name'), date('Y', time()));

		// Theme
		$footer_theme = $this->config->get($template . '_footer_theme');
		$footer_color = $this->config->get($template . '_footer_color');
		$footer_shape = $this->config->get($template . '_footer_shape');

		$mod_color = ($footer_color) ? $footer_color . '-skin' : 'white-skin';
		$mod_shape = ($footer_shape) ? $footer_shape : 'rounded-0';

		if ($footer_theme === 'custom') {
			$this->document->addStyle('catalog/view/theme/' . $template . '/stylesheet/footer/footer-custom.css');

			// Forces the use of footer_dark for better contrast with lighter skins
			if ($mod_color === 'white-skin' || $mod_color === 'beige-skin' || $mod_color === 'ash-skin' || $mod_color === 'silver-skin' || $mod_color === 'citrus-skin' || $mod_color === 'yellow-skin' || $mod_color === 'mist-skin' || $mod_color === 'clear-skin') {
				$footer_class = 'footer-dark';
			} else {
				$footer_class = 'footer-light';
			}

		} else {
			$this->document->addStyle('catalog/view/theme/' . $template . '/stylesheet/footer/footer.css');

			$mod_color = '';
			$mod_shape = '';

			$footer_class = 'footer-' . $footer_theme;
		}

		$this->data['mod_color'] = $mod_color;
		$this->data['mod_shape'] = $mod_shape;

		$this->data['footer_class'] = $footer_class;

		// Footer background rgba override (Custom theme + opacity < 1.0)
		$this->data['footer_bg_rgba'] = '';

		if ($footer_theme === 'custom' && $footer_color && $footer_color !== 'clear') {
			$raw_opacity = $this->config->get($template . '_footer_color_opacity');

			$footer_color_opacity = ($raw_opacity !== null && $raw_opacity !== '') ? (float)$raw_opacity : 1.0;

			if ($footer_color_opacity < 1.0) {
				$this->load->model('setting/setting');

				$skins = $this->model_setting_setting->getColors();

				$color_map = array_column($skins, 'color', 'skin');

				if (isset($color_map[$footer_color])) {
					$hex = ltrim($color_map[$footer_color], '#');

					if (strlen($hex) === 6) {
						$r = hexdec(substr($hex, 0, 2));
						$g = hexdec(substr($hex, 2, 2));
						$b = hexdec(substr($hex, 4, 2));

						$this->data['footer_bg_rgba'] = 'rgba(' . $r . ',' . $g . ',' . $b . ',' . $footer_color_opacity . ')';
					}
				}
			}
		}

		// Matomo — only load when visitor has given analytics cookie consent
		$matomo_code = html_entity_decode($this->config->get('config_matomo_analytics'), ENT_QUOTES, 'UTF-8');

		$ga_raw = trim($this->config->get('config_google_analytics') ?? '');
		$matomo_raw = trim($this->config->get('config_matomo_analytics') ?? '');
		$reviews_raw = trim($this->config->get('config_google_reviews') ?? '');

		// Banner only appears when at least one analytics tool is configured
		$analytics_configured = ($ga_raw !== '' || $matomo_raw !== '' || $reviews_raw !== '');

		// Determine consent state (DB for logged-in customers; browser cookie for guests)
		$consented = false;
		$decision_made = false;

		if ($this->customer->isLogged()) {
			$this->load->model('account/customer');

			$customer_info = $this->model_account_customer->getCustomer($this->customer->getId());

			$db_consent = isset($customer_info['cookie_analytics_consent']) ? $customer_info['cookie_analytics_consent'] : null;

			if ($db_consent !== null) {
				$decision_made = true;
				$consented = (int)$db_consent === 1;
			} else {
				// Fall back to browser cookie
				if (isset($_COOKIE['cc_accepted'])) {
					$decision_made = true;
					$consented = $_COOKIE['cc_accepted'] === '1';
				}
			}
		} else {
			if (isset($_COOKIE['cc_accepted'])) {
				$decision_made = true;
				$consented = $_COOKIE['cc_accepted'] === '1';
			}
		}

		$this->data['matomo'] = ($matomo_code && $consented) ? $matomo_code : '';

		// Whos Online
		if (isset($this->request->server['HTTP_USER_AGENT'])) {
			$user_agent = $this->request->server['HTTP_USER_AGENT'];

			$this->load->model('tool/online');

			$ip = isset($this->request->server['REMOTE_ADDR']) ? $this->request->server['REMOTE_ADDR'] : '';

			if ($this->config->get('config_customer_online')) {
				if (isset($this->request->server['HTTP_HOST']) && isset($this->request->server['REQUEST_URI'])) {
					$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
					$url = $scheme . '://' . $this->request->server['HTTP_HOST'] . $this->request->server['REQUEST_URI'];
				} else {
					$url = '';
				}

				$referer = isset($this->request->server['HTTP_REFERER']) ? $this->request->server['HTTP_REFERER'] : '';

				$this->model_tool_online->whosOnline($ip, $this->customer->getId(), $url, $referer, $user_agent);
			}

			// Robot log
			if ($this->config->get('config_robots_online')) {
				$lower_agent = strtolower($this->request->server['HTTP_USER_AGENT']);

				$signatures = $this->model_tool_online->getRobotSignatures();

				foreach ($signatures as $signature) {
					$robot_signature = strtolower($signature['signature']);

					if (strpos($lower_agent, $robot_signature) !== false) {
						$robot_name = $signature['name'];
						break;
					}
				}

				if (isset($robot_name)) {
					$this->model_tool_online->robotsOnline($ip, $robot_name, $user_agent);
				}
			}
		}

		// Cookie Consent
		$this->data['text_message'] = $this->language->get('text_message');
		$this->data['text_policy'] = $this->language->get('text_policy');
		$this->data['text_accept'] = $this->language->get('text_accept');
		$this->data['text_decline'] = $this->language->get('text_decline');

		// Show banner only when: admin has enabled it AND analytics are configured AND visitor has not yet decided
		$this->data['cookie_consent'] = $this->config->get('config_cookie_consent') && $analytics_configured && !$decision_made;

		$cookie_theme = $this->config->get('config_cookie_theme');

		if ($cookie_theme === "dark") {
			$this->data['cookie_popup'] = "#323435";
			$this->data['cookie_text'] = "#FCFCFC";
			$this->data['cookie_button'] = "#14A7D0";
		} else {
			$this->data['cookie_popup'] = "#EDEDED";
			$this->data['cookie_text'] = "#777777";
			$this->data['cookie_button'] = "#14A7D0";
		}

		$this->data['cookie_position'] = $this->config->get('config_cookie_position');

		$cookie_privacy = $this->config->get('config_cookie_privacy');

		$this->data['cookie_privacy'] = $this->url->link('information/information', 'information_id=' . $cookie_privacy, 'SSL');

		$cookie_age = (int)$this->config->get('config_cookie_age');

		$this->data['cookie_age'] = (isset($cookie_age) && ($cookie_age > 0)) ? $cookie_age : 365;

		$this->data['cookie_secure'] = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '; Secure' : '';

		// Back to top
		$this->data['back_to_top'] = $this->config->get('config_back_to_top');

		// Theme
		$this->data['template'] = $template;

		$this->resolveTemplate('common/footer');
		$this->render();
	}

	// Banner clicks
	public function add() {
		$this->load->model('design/banner');

		$json = [];

		$banner_image_id = isset($this->request->post['banner_image_id']) ? $this->request->post['banner_image_id'] : 0;

		$this->model_design_banner->updateClicked($banner_image_id);

		$json['success'] = 'clicked';

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
