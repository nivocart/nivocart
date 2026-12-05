<?php
/**
 * Class ControllerModificationGelato (Catalog)
 *
 * Personalisation of Gelato products on the product page: the panel with the customer's fields, photo
 * upload and removal, and the preview. Adding to the cart is handled by checkout/cart.
 *
 * Location: catalog/controller/modification/gelato.php
 *
 * @package NivoCart
 */
class ControllerModificationGelato extends Controller {
	/** Biggest photo accepted, in bytes. The browser sends the cropped picture, which is far smaller. */
	private const UPLOAD_BYTES = 15728640;

	/** Uploads accepted from one visitor in an hour */
	private const UPLOADS_AN_HOUR = 60;

	/**
	 * Panel shown on the product page, called by product/product.
	 *
	 * @param array<string, mixed> $args  setup, from the model
	 *
	 * @return void
	 */
	public function panel(array $args = []): void {
		$setup = $args['setup'] ?? [];

		if (!$setup) {
			return;
		}

		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		$this->language->load('modification/gelato');

		foreach ([
			'text_gelato_title', 'text_gelato_info', 'text_gelato_preview', 'text_gelato_preview_note',
			'text_gelato_updating', 'text_gelato_photo_replace', 'text_gelato_photo_help', 'text_gelato_crop_help',
			'text_gelato_uploading', 'text_gelato_low', 'text_gelato_pick', 'text_gelato_font', 'text_gelato_colour',
			'text_gelato_characters', 'text_gelato_consent', 'text_gelato_cancellation', 'text_gelato_privacy',
			'text_gelato_unavailable', 'button_gelato_browse', 'button_gelato_use', 'button_gelato_undo',
			'button_gelato_cancel', 'button_gelato_remove', 'button_gelato_rotate', 'error_gelato_file',
			'error_gelato_upload'
		] as $key) {
			$this->data[$key] = $this->language->get($key);
		}

		$retention_unordered = max(1, (int)($this->config->get('gelato_retention_unordered') ?: 7));
		$retention_delivered = max(1, (int)($this->config->get('gelato_retention_delivered') ?: 60));

		$this->data['text_gelato_privacy'] = sprintf($this->language->get('text_gelato_privacy'), $retention_unordered, $retention_delivered);

		$this->data['product_id'] = (int)$setup['product_id'];
		$this->data['product_option_id'] = (int)$setup['product_option_id'];
		$this->data['available'] = (bool)$setup['available'] && GelatoRender::available();

		$this->data['fonts'] = [];

		foreach (GelatoRender::FONTS as $key => $font) {
			$this->data['fonts'][$key] = $font['name'];
		}

		$this->data['fields'] = [];
		$this->data['has_photo'] = false;

		$thumbs = $this->data['available'] ? $this->model_modification_gelato->getPhotoThumbs((int)$setup['product_id']) : [];

		foreach ($setup['elements'] as $element_id => $element) {
			if (!$this->model_modification_gelato->isPersonal($element)) {
				continue;
			}

			$area = $setup['areas'][(int)$element['area_id']];

			$colours = GelatoRender::COLOURS;
			$colour = strtolower((string)$element['colour']);

			// The colour of the design stays on offer when it is not in the list
			if (($colour !== '') && !isset($colours[$colour])) {
				$colours = [$colour => $colour] + $colours;
			}

			$this->data['fields'][] = [
				'element_id'      => $element_id,
				'type'            => $element['type'],
				'label'           => $element['label'],
				'area'            => (count($setup['areas']) > 1) ? $area['name'] : '',
				'required'        => !empty($element['required']) && !empty($element['customer_text']),
				'customer_text'   => !empty($element['customer_text']),
				'customer_font'   => !empty($element['customer_font']),
				'customer_colour' => !empty($element['customer_colour']),
				'value'           => $element['default_text'],
				'max_length'      => max(1, (int)$element['max_length']),
				'font'            => (string)$element['font'],
				'colour'          => $colour,
				'colours'         => $colours,
				'has_picture'     => ((string)$element['image'] !== ''),
				'ratio'           => round((float)$element['width'] / max(0.01, (float)$element['height']), 5),
				'pixels'          => min($this->model_modification_gelato::PHOTO_SIDE, (int)round(max((float)$element['width'], (float)$element['height']) / 25.4 * (int)$area['dpi'])),
				'thumb'           => $thumbs[$element_id] ?? ''
			];

			if (($element['type'] === 'photo') && !empty($element['customer_text'])) {
				$this->data['has_photo'] = true;
			}
		}

		$theme = (string)$this->config->get('config_template');

		$folder = file_exists(DIR_TEMPLATE . $theme . '/stylesheet/gelato.css') ? $theme : 'default';

		// The file date in the address makes browsers and caches fetch the stylesheet again after it changed
		$this->document->addStyle('catalog/view/theme/' . $folder . '/stylesheet/gelato.css?v=' . (int)filemtime(DIR_TEMPLATE . $folder . '/stylesheet/gelato.css'));

		if ($this->data['has_photo']) {
			$this->document->addStyle('catalog/view/javascript/jquery/cropper/cropper.min.css');
			$this->document->addStyle('catalog/view/javascript/jquery/sfi/css/jquery.simplefileinput.min.css');
			$this->document->addScript('catalog/view/javascript/jquery/cropper/cropper.min.js');
			$this->document->addScript('catalog/view/javascript/jquery/sfi/js/jquery.simplefileinput.min.js');
		}

		$this->resolveTemplate('modification/gelato_panel');

		$this->render();
	}

	/**
	 * Keep the cropped photo of one photo place.
	 *
	 * @return void
	 */
	public function upload(): void {
		$setup = $this->requestSetup();

		if (!$setup) {
			$this->sendJson(['error' => $this->language->get('error_gelato_upload')]);

			return;
		}

		$element_id = (int)($this->request->post['element_id'] ?? 0);
		$element = $setup['elements'][$element_id] ?? [];

		$file = $this->request->files['file'] ?? [];

		if (!$element || ($element['type'] !== 'photo') || empty($element['customer_text']) || empty($file['tmp_name']) || !is_string($file['tmp_name']) || ($file['error'] !== UPLOAD_ERR_OK) || !is_uploaded_file($file['tmp_name'])) {
			$this->sendJson(['error' => $this->language->get('error_gelato_upload')]);

			return;
		}

		$size = @getimagesize($file['tmp_name']);

		if (($file['size'] > self::UPLOAD_BYTES) || !$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
			$this->sendJson(['error' => $this->language->get('error_gelato_file')]);

			return;
		}

		$recent = array_filter((array)($this->session->data['gelato_uploads'] ?? []), fn($time) => $time > time() - 3600);

		if (count($recent) >= self::UPLOADS_AN_HOUR) {
			$this->sendJson(['error' => $this->language->get('error_gelato_many')]);

			return;
		}

		$recent[] = time();

		$this->session->data['gelato_uploads'] = array_values($recent);

		try {
			$photo = $this->model_modification_gelato->addPhoto($setup, $element_id, $file['tmp_name']);

			$this->sendJson(['success' => true, 'thumb' => $photo['thumb'], 'low' => $photo['low']]);
		} catch (\Throwable $e) {
			$this->log->write('Gelato photo upload: ' . $e->getMessage());

			$this->sendJson(['error' => $this->language->get('error_gelato_upload')]);
		}
	}

	/**
	 * Delete the photo of one photo place.
	 *
	 * @return void
	 */
	public function remove(): void {
		$setup = $this->requestSetup();

		if (!$setup) {
			$this->sendJson(['error' => $this->language->get('error_gelato_upload')]);

			return;
		}

		$this->model_modification_gelato->removePhoto((int)$setup['product_id'], (int)($this->request->post['element_id'] ?? 0));

		$this->sendJson(['success' => true]);
	}

	/**
	 * Preview of the product with the customer's choices so far.
	 *
	 * @return void
	 */
	public function preview(): void {
		$setup = $this->requestSetup();

		if (!$setup) {
			$this->sendJson(['error' => $this->language->get('error_gelato_unavailable')]);

			return;
		}

		try {
			$posted = $this->request->post['gelato'] ?? [];

			$composed = $this->model_modification_gelato->compose($setup, is_array($posted) ? $posted : [], false);

			$this->sendJson([
				'images'   => $this->model_modification_gelato->preview($composed, html_entity_decode($this->language->get('text_gelato_your_photo'), ENT_QUOTES, 'UTF-8')),
				'messages' => $this->model_modification_gelato->errorMessages(array_filter($composed['errors'], fn($error) => $error[0] === 'error_gelato_text_characters'))
			]);
		} catch (\Throwable $e) {
			$this->log->write('Gelato preview: ' . $e->getMessage());

			$this->sendJson(['error' => $this->language->get('error_gelato_preview')]);
		}
	}

	/**
	 * @return array<string, mixed>  Setup of the posted product, empty when it cannot be personalised
	 */
	private function requestSetup(): array {
		$this->language->load('modification/gelato');

		$this->load->model('modification/gelato');

		if (($this->request->server['REQUEST_METHOD'] !== 'POST') || !$this->model_modification_gelato->installed()) {
			return [];
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);

		$this->load->model('catalog/product');

		// Only products on sale to this visitor
		if (!$this->model_catalog_product->getProduct($product_id)) {
			return [];
		}

		$setup = $this->model_modification_gelato->getSetup($product_id);

		return !empty($setup['available']) ? $setup : [];
	}

	/**
	 * @param array<string, mixed> $json
	 *
	 * @return void
	 */
	private function sendJson(array $json): void {
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
