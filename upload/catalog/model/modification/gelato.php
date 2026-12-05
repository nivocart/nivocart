<?php
/**
 * Class ModelModificationGelato (Catalog)
 *
 * Personalisation of Gelato products by customers: what a product lets the customer change, the photos
 * they upload, the record tied to their cart line and order, and the clean-up of their files.
 *
 * Customer files are kept below system/upload/gelato/, one folder for each record. The web server is told
 * to refuse that folder, pictures reach the browser through PHP only. Artwork and main images chosen by
 * the shop stay in the image folder and are never copied or deleted here.
 *
 * Location: catalog/model/modification/gelato.php
 *
 * @package NivoCart
 */
class ModelModificationGelato extends Model {
	/** Longest side of a customer photo in pixels */
	public const PHOTO_SIDE = 3000;

	/** Longest side of a preview in pixels */
	private const PROOF_SIDE = 800;

	/** Letters and figures of a reference, without those easily mistaken for each other */
	private const REF_CHARACTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

	/** Start of the order option value which ties an order line to its personalisation */
	private const REF_PATTERN = '/^Ref ([A-HJ-NP-Z2-9]{8})\b/';

	private ?bool $installed = null;

	/**
	 * Whether the modification is installed with the table this part needs.
	 *
	 * @return bool
	 */
	public function installed(): bool {
		if ($this->installed === null) {
			$this->installed = false;

			if ((string)$this->config->get('gelato_country') !== '') {
				$result = $this->db->query("SHOW TABLES LIKE '" . $this->db->escape(str_replace('_', '\_', DB_PREFIX . 'gelato_personalisation')) . "'");

				$this->installed = (bool)$result->num_rows;
			}
		}

		return $this->installed;
	}

	/**
	 * @return int  The shop option which carries the reference on the cart line and order, 0 when not made yet
	 */
	public function getOptionId(): int {
		$query = $this->db->query("SELECT `option_id` FROM `" . DB_PREFIX . "gelato_option_map` WHERE `variant_id` = '0' AND `base_id` = '0'");

		return $query->num_rows ? (int)$query->row['option_id'] : 0;
	}

	/**
	 * Everything about the personalisation of a product.
	 *
	 * @param int $product_id
	 *
	 * @return array<string, mixed>  Empty when the product is not personalised. Otherwise product_id,
	 *                               product_option_id, available, design_id, areas (keyed by ID) and elements
	 */
	public function getSetup(int $product_id): array {
		if (!$this->installed()) {
			return [];
		}

		$option_id = $this->getOptionId();

		if (!$option_id) {
			return [];
		}

		$query = $this->db->query("SELECT `product_option_id` FROM `" . DB_PREFIX . "product_option` WHERE `product_id` = '" . (int)$product_id . "' AND `option_id` = '" . $option_id . "'");

		if (!$query->num_rows) {
			return [];
		}

		$setup = [
			'product_id'        => $product_id,
			'product_option_id' => (int)$query->row['product_option_id'],
			'available'         => false,
			'design_id'         => 0,
			'areas'             => [],
			'elements'          => []
		];

		$design = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_design` WHERE `product_id` = '" . (int)$product_id . "' AND `status` = '1' ORDER BY `design_id` DESC LIMIT 1");

		if (!$design->num_rows) {
			return $setup;
		}

		$setup['design_id'] = (int)$design->row['design_id'];

		$areas = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_base_area` WHERE `base_id` = '" . (int)$design->row['base_id'] . "' AND `variant_id` = '0' ORDER BY `sort_order`, `area_id`");

		foreach ($areas->rows as $area) {
			$setup['areas'][(int)$area['area_id']] = $area;
		}

		$elements = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_design_element` WHERE `design_id` = '" . $setup['design_id'] . "' ORDER BY `sort_order`, `element_id`");

		foreach ($elements->rows as $element) {
			if (!isset($setup['areas'][(int)$element['area_id']])) {
				continue;
			}

			// A photo place without a main image is always filled in by the customer
			if (($element['type'] === 'photo') && ((string)$element['image'] === '')) {
				$element['customer_text'] = 1;
			}

			if ($element['type'] === 'art') {
				$element['customer_text'] = 0;
				$element['customer_font'] = 0;
				$element['customer_colour'] = 0;
			} elseif ($element['type'] === 'photo') {
				$element['customer_font'] = 0;
				$element['customer_colour'] = 0;
			}

			$setup['elements'][(int)$element['element_id']] = $element;
		}

		$setup['available'] = (bool)$setup['elements'];

		return $setup;
	}

	/**
	 * Whether the customer can fill in or change an element.
	 *
	 * @param array<string, mixed> $element
	 *
	 * @return bool
	 */
	public function isPersonal(array $element): bool {
		return !empty($element['customer_text']) || !empty($element['customer_font']) || !empty($element['customer_colour']);
	}

	/**
	 * Put the customer's choices into the design.
	 *
	 * @param array<string, mixed> $setup   From getSetup()
	 * @param array<string, mixed> $posted  text, font and colour keyed by element ID, and consent. As cleaned by the request class.
	 * @param bool                 $strict  true for an order: everything required has to be there
	 *
	 * @return array<string, mixed>  areas (the record), photos (file name => full path), summary (typed texts),
	 *                               errors (each a language key and the name of the element)
	 */
	public function compose(array $setup, array $posted, bool $strict): array {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		$draft = $this->getDraft((int)$setup['product_id']);

		$result = ['areas' => [], 'photos' => [], 'summary' => [], 'errors' => []];

		foreach ($setup['areas'] as $area_id => $area) {
			$drawn = [];

			foreach ($setup['elements'] as $element_id => $element) {
				if ((int)$element['area_id'] !== $area_id) {
					continue;
				}

				$label = (string)$element['label'];

				$item = [
					'element_id' => $element_id,
					'type'       => $element['type'],
					'label'      => $this->decode($label),
					'x'          => (float)$element['x'],
					'y'          => (float)$element['y'],
					'width'      => (float)$element['width'],
					'height'     => (float)$element['height']
				];

				if ($element['type'] === 'text') {
					$text = $this->decode((string)$element['default_text']);

					if (!empty($element['customer_text'])) {
						$text = $this->postedText($posted, 'text', $element_id);

						if (($text === '') && !empty($element['required'])) {
							$result['errors'][] = ['error_gelato_text_required', $label];
						} elseif (mb_strlen($text, 'UTF-8') > max(1, (int)$element['max_length'])) {
							$result['errors'][] = ['error_gelato_text_length', $label];
							$text = mb_substr($text, 0, max(1, (int)$element['max_length']), 'UTF-8');
						} elseif (!GelatoRender::allowedText($text)) {
							$result['errors'][] = ['error_gelato_text_characters', $label];
							$text = '';
						}

						if ($text !== '') {
							$result['summary'][] = $text;
						}
					}

					$font = (string)$element['font'];

					if (!empty($element['customer_font'])) {
						$choice = $this->postedText($posted, 'font', $element_id);

						if (isset(GelatoRender::FONTS[$choice])) {
							$font = $choice;
						}
					}

					$colour = strtolower((string)$element['colour']);

					if (!empty($element['customer_colour'])) {
						$choice = strtolower($this->postedText($posted, 'colour', $element_id));

						if (isset(GelatoRender::COLOURS[$choice])) {
							$colour = $choice;
						}
					}

					$item['text'] = $text;
					$item['font'] = $font;
					$item['colour'] = $colour;
					$item['align'] = (string)$element['align'];
				} else {
					$image = $this->shopImage((string)$element['image']);

					if (($element['type'] === 'photo') && !empty($element['customer_text'])) {
						$photo = $draft['photos'][$element_id] ?? [];
						$file = $photo ? $this->folder($draft['ref']) . basename((string)$photo['file']) : '';

						if ($file && is_file($file)) {
							$item['photo'] = basename($file);
							$result['photos'][basename($file)] = $file;
							$image = '';
						} elseif (!empty($element['required'])) {
							$result['errors'][] = ['error_gelato_photo_required', $label];
						}
					}

					// A picture chosen by the shop must not silently go missing from an order
					if ($strict && ((string)$element['image'] !== '') && empty($item['photo']) && ($this->shopImage((string)$element['image']) === '')) {
						$result['errors'][] = ['error_gelato_unavailable', ''];
					}

					$item['image'] = $image;
				}

				$drawn[] = $item;
			}

			if (!$drawn) {
				continue;
			}

			$result['areas'][] = [
				'area_id'   => $area_id,
				'name'      => $this->decode((string)$area['name']),
				'file_type' => (string)$area['file_type'],
				'width_mm'  => (float)$area['width_mm'],
				'height_mm' => (float)$area['height_mm'],
				'bleed_mm'  => (float)$area['bleed_mm'],
				'dpi'       => (int)$area['dpi'],
				'elements'  => $drawn
			];
		}

		if ($strict && !empty($posted['pending'])) {
			$result['errors'][] = ['error_gelato_pending', ''];
		}

		if ($strict && empty($posted['consent'])) {
			$result['errors'][] = ['error_gelato_consent', ''];
		}

		return $result;
	}

	/**
	 * Preview pictures of a composed design, one for each print area.
	 *
	 * @param array<string, mixed> $composed     From compose()
	 * @param string               $photo_label  Shown in an empty photo place
	 *
	 * @return array<int, array<string, string>>  name and src (a data address)
	 */
	public function preview(array $composed, string $photo_label): array {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		$renderer = new GelatoRender();

		$images = [];

		foreach ($composed['areas'] as $area) {
			$elements = [];

			foreach ($area['elements'] as $element) {
				if (!empty($element['photo'])) {
					$element['file'] = $composed['photos'][$element['photo']] ?? '';
				} elseif (!empty($element['image'])) {
					$element['file'] = DIR_IMAGE . $element['image'];
				}

				$elements[] = $element;
			}

			$longest = max($area['width_mm'], $area['height_mm']) + 2 * $area['bleed_mm'];

			$picture = $renderer->render($area, $elements, [
				'dpi'         => min((float)$area['dpi'], self::PROOF_SIDE / ($longest / 25.4)),
				'proof'       => true,
				'photo_label' => $photo_label
			]);

			$images[] = ['name' => $area['name'], 'src' => $this->dataAddress($picture, 85)];
		}

		return $images;
	}

	/**
	 * Keep a photo uploaded for one photo place. A photo uploaded before for the same place is deleted.
	 *
	 * @param array<string, mixed> $setup
	 * @param int                  $element_id
	 * @param string               $source      Uploaded file
	 *
	 * @return array<string, mixed>  thumb (a data address) and low (true when the print may look soft)
	 */
	public function addPhoto(array $setup, int $element_id, string $source): array {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		$element = $setup['elements'][$element_id];
		$area = $setup['areas'][(int)$element['area_id']];

		$renderer = new GelatoRender();

		$wanted = (int)round(max((float)$element['width'], (float)$element['height']) / 25.4 * (int)$area['dpi']);

		$photo = $renderer->cleanPhoto($source, max(600, min(self::PHOTO_SIDE, $wanted)));

		$draft = $this->getDraft((int)$setup['product_id']);

		if (!$draft) {
			$draft = $this->addRecord($setup, 'draft', '', ['photos' => []]);

			$this->session->data['gelato_draft'][(int)$setup['product_id']] = $draft['ref'];
		}

		$folder = $this->makeFolder($draft['ref']);

		$name = 'photo-' . $element_id . '-' . bin2hex(random_bytes(6)) . '.jpg';

		if (!imagejpeg($photo, $folder . $name, 90)) {
			throw new \RuntimeException('The photo could not be saved.');
		}

		$this->deletePhoto($draft, $element_id);

		$draft['photos'][$element_id] = ['file' => $name];

		$this->saveDraft($draft);

		// Resolution on the product: the picture fills its place, so the weaker direction counts
		$dpi = min(imagesx($photo) / ((float)$element['width'] / 25.4), imagesy($photo) / ((float)$element['height'] / 25.4));

		return ['thumb' => $this->thumb($folder . $name), 'low' => ($dpi < min(150, (int)$area['dpi']))];
	}

	/**
	 * Delete the photo of a photo place at once.
	 *
	 * @param int $product_id
	 * @param int $element_id
	 *
	 * @return void
	 */
	public function removePhoto(int $product_id, int $element_id): void {
		$draft = $this->getDraft($product_id);

		if (!$draft) {
			return;
		}

		$this->deletePhoto($draft, $element_id);

		unset($draft['photos'][$element_id]);

		$this->saveDraft($draft);
	}

	/**
	 * Thumbnails of the photos the customer uploaded for a product earlier in this visit.
	 *
	 * @param int $product_id
	 *
	 * @return array<int, string>  Data addresses keyed by element ID
	 */
	public function getPhotoThumbs(int $product_id): array {
		$thumbs = [];

		$draft = $this->getDraft($product_id);

		foreach ($draft['photos'] ?? [] as $element_id => $photo) {
			$file = $this->folder($draft['ref']) . basename((string)$photo['file']);

			if (is_file($file)) {
				$thumbs[(int)$element_id] = $this->thumb($file);
			}
		}

		return $thumbs;
	}

	/**
	 * Messages for the errors of compose(). The language file of the modification has to be loaded.
	 *
	 * @param array<int, array<int, string>> $errors
	 *
	 * @return array<int, string>  HTML safe, the element names are stored encoded
	 */
	public function errorMessages(array $errors): array {
		$messages = [];

		foreach ($errors as [$key, $label]) {
			$messages[$key . $label] = sprintf($this->language->get($key), $label);
		}

		return array_values($messages);
	}

	/**
	 * Short plain text description of a composed design: what was typed, and whether there is a photo.
	 *
	 * @param array<string, mixed> $composed
	 *
	 * @return string
	 */
	public function describe(array $composed): string {
		$parts = $composed['summary'];

		if ($composed['photos']) {
			$parts[] = $this->decode($this->language->get('text_gelato_summary_photo'));
		}

		return $parts ? implode(', ', $parts) : $this->decode($this->language->get('text_gelato_summary_standard'));
	}

	/**
	 * Save a composed design for the cart. The same choices made again in a visit keep the same reference,
	 * so the cart counts them as one line.
	 *
	 * @param array<string, mixed> $setup
	 * @param array<string, mixed> $composed
	 *
	 * @return string  Value of the personalisation option, HTML encoded as the cart stores typed values
	 */
	public function saveCartRecord(array $setup, array $composed): string {
		$summary = mb_substr($this->describe($composed), 0, 100, 'UTF-8');

		$hash = md5($setup['design_id'] . ':' . json_encode($composed['areas']));

		$ref = (string)($this->session->data['gelato_cart'][$hash] ?? '');

		$record = $ref ? $this->getRecord($ref) : [];

		if ($record && $this->isComplete($record)) {
			$this->db->query("UPDATE `" . DB_PREFIX . "gelato_personalisation` SET `date_modified` = NOW() WHERE `ref` = '" . $this->db->escape($ref) . "'");
		} else {
			$record = $this->addRecord($setup, 'cart', $summary, ['areas' => $composed['areas']]);

			$ref = $record['ref'];

			if ($composed['photos']) {
				$folder = $this->makeFolder($ref);

				foreach ($composed['photos'] as $name => $file) {
					if (!copy($file, $folder . basename($name))) {
						$this->deleteRecord($ref);

						throw new \RuntimeException('The photo could not be saved.');
					}
				}
			}

			$this->session->data['gelato_cart'][$hash] = $ref;
		}

		return htmlspecialchars('Ref ' . $ref . ': ' . $summary, ENT_QUOTES, 'UTF-8');
	}

	/**
	 * Check every personalised product in the cart still has its saved design and photos. It can be missing
	 * when a cart is older than the clean-up allows, or an old order is ordered again.
	 *
	 * @param array<mixed> $products  From the cart
	 *
	 * @return string  Name of the first product with a problem, empty when all is well
	 */
	public function findCartProblem(array $products): string {
		if (!$this->installed()) {
			return '';
		}

		$option_id = $this->getOptionId();

		if (!$option_id) {
			return '';
		}

		foreach ($products as $product) {
			$query = $this->db->query("SELECT `product_option_id` FROM `" . DB_PREFIX . "product_option` WHERE `product_id` = '" . (int)$product['product_id'] . "' AND `option_id` = '" . $option_id . "'");

			if (!$query->num_rows) {
				continue;
			}

			$record = [];

			foreach ($product['option'] as $option) {
				if (((int)$option['product_option_id'] === (int)$query->row['product_option_id']) && preg_match(self::REF_PATTERN, (string)$option['option_value'], $match)) {
					$record = $this->getRecord($match[1]);
				}
			}

			if (!$record || ((int)$record['product_id'] !== (int)$product['product_id']) || !$this->isComplete($record)) {
				return (string)$product['name'];
			}
		}

		return '';
	}

	/**
	 * Delete customer files which are no longer needed: not ordered after some days, or some days after
	 * the order was completed or cancelled. Only records and files of customers are touched.
	 *
	 * @return array<string, int>  unordered, delivered, cancelled, folders
	 */
	public function cleanUp(): array {
		$deleted = ['unordered' => 0, 'delivered' => 0, 'cancelled' => 0, 'folders' => 0];

		if (!$this->installed()) {
			return $deleted;
		}

		$unordered_days = max(1, (int)($this->config->get('gelato_retention_unordered') ?: 7));
		$delivered_days = max(1, (int)($this->config->get('gelato_retention_delivered') ?: 60));
		$complete = (int)$this->config->get('config_complete_status_id');

		$now = strtotime((string)$this->db->query("SELECT NOW() AS `now`")->row['now']);

		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		$cancel_statuses = array_diff(GelatoRender::cancelledStatuses($this->db, $this->config->get('gelato_cancel_statuses')), [$complete]);

		// For a cancelled order the days run from when it last went from another status to a cancelled one
		$cancelled = 'NULL';

		if ($cancel_statuses) {
			$list = implode(', ', array_map('intval', $cancel_statuses));

			$cancelled = "IF(o.order_status_id IN (" . $list . "), (SELECT MIN(x.date_added) FROM `" . DB_PREFIX . "order_history` x WHERE x.order_id = o.order_id AND x.order_status_id IN (" . $list . ")
				AND x.order_history_id > COALESCE((SELECT MAX(n.order_history_id) FROM `" . DB_PREFIX . "order_history` n WHERE n.order_id = o.order_id AND n.order_status_id NOT IN (" . $list . ")), 0)), NULL)";
		}

		// An order counts once it is confirmed, which is when its first history line is written
		$query = $this->db->query("SELECT oo.value,
			(SELECT MAX(h.date_added) FROM `" . DB_PREFIX . "order_history` h WHERE h.order_id = o.order_id AND h.order_status_id = '" . $complete . "') AS `completed`,
			" . $cancelled . " AS `cancelled`
			FROM `" . DB_PREFIX . "order_option` oo
			INNER JOIN `" . DB_PREFIX . "order` o ON (o.order_id = oo.order_id)
			WHERE oo.type = 'text' AND oo.value LIKE 'Ref %' AND o.order_status_id > '0'
			AND EXISTS (SELECT 1 FROM `" . DB_PREFIX . "order_history` c WHERE c.order_id = o.order_id)");

		$orders = [];

		foreach ($query->rows as $row) {
			if (preg_match(self::REF_PATTERN, (string)$row['value'], $match)) {
				$orders[$match[1]][] = [
					'ended'     => $row['completed'] ?? $row['cancelled'],
					'completed' => ($row['completed'] !== null)
				];
			}
		}

		$records = $this->db->query("SELECT `ref`, `date_modified` FROM `" . DB_PREFIX . "gelato_personalisation`");

		$known = [];

		foreach ($records->rows as $record) {
			$ref = (string)$record['ref'];
			$known[$ref] = true;

			if (!isset($orders[$ref])) {
				if (strtotime((string)$record['date_modified']) < $now - $unordered_days * 86400) {
					$this->deleteRecord($ref);

					$deleted['unordered']++;
				}

				continue;
			}

			// Every order which holds this personalisation has to be over, long enough ago
			$ended = array_column($orders[$ref], 'ended');

			if (!in_array(null, $ended, true) && (strtotime((string)max($ended)) < $now - $delivered_days * 86400)) {
				$this->deleteRecord($ref);

				$deleted[in_array(true, array_column($orders[$ref], 'completed'), true) ? 'delivered' : 'cancelled']++;
			}
		}

		// Folders left behind without a record
		foreach (glob(DIR_SYSTEM . $this->personalFolder() . '*', GLOB_ONLYDIR) ?: [] as $folder) {
			$ref = basename($folder);

			if (!isset($known[$ref]) && preg_match('/^[A-Z2-9]{8}$/', $ref) && (filemtime($folder) < time() - $unordered_days * 86400)) {
				$this->deleteFolder($ref);

				$deleted['folders']++;
			}
		}

		return $deleted;
	}

	/**
	 * Path below the image folder of a picture chosen by the shop, empty when it is not usable.
	 *
	 * @param string $image  As stored with the element
	 *
	 * @return string
	 */
	public function shopImage(string $image): string {
		$image = str_replace('\\', '/', $this->decode($image));

		if (!str_starts_with($image, 'data/') || str_contains($image, '..') || str_contains($image, "\0")) {
			return '';
		}

		if (!preg_match('/\.(png|jpe?g|gif|webp)$/i', $image) || !is_file(DIR_IMAGE . $image)) {
			return '';
		}

		return $image;
	}

	/**
	 * @param string $ref
	 *
	 * @return array<string, mixed>
	 */
	private function getRecord(string $ref): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "gelato_personalisation` WHERE `ref` = '" . $this->db->escape($ref) . "'");

		return $query->num_rows ? $query->row : [];
	}

	/**
	 * Whether the saved design and all its photos are still there.
	 *
	 * @param array<string, mixed> $record
	 */
	private function isComplete(array $record): bool {
		$data = json_decode((string)$record['data'], true);

		if (empty($data['areas'])) {
			return false;
		}

		foreach ($data['areas'] as $area) {
			foreach ($area['elements'] as $element) {
				if (!empty($element['photo']) && !is_file($this->folder((string)$record['ref']) . basename((string)$element['photo']))) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * The unfinished design of this visit for a product, holding the uploaded photos.
	 *
	 * @param int $product_id
	 *
	 * @return array<string, mixed>  ref and photos, empty when there is none
	 */
	private function getDraft(int $product_id): array {
		$ref = (string)($this->session->data['gelato_draft'][$product_id] ?? '');

		$record = $ref ? $this->getRecord($ref) : [];

		if (!$record || ($record['status'] !== 'draft') || ((int)$record['product_id'] !== $product_id)) {
			return [];
		}

		$data = json_decode((string)$record['data'], true);

		return ['ref' => $ref, 'photos' => (array)($data['photos'] ?? [])];
	}

	/**
	 * @param array<string, mixed> $draft
	 */
	private function saveDraft(array $draft): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "gelato_personalisation` SET `data` = '" . $this->db->escape((string)json_encode(['photos' => $draft['photos']])) . "', `date_modified` = NOW() WHERE `ref` = '" . $this->db->escape($draft['ref']) . "'");
	}

	/**
	 * @param array<string, mixed> $setup
	 * @param string               $status   draft or cart
	 * @param string               $summary
	 * @param array<string, mixed> $data
	 *
	 * @return array<string, mixed>  The new record: ref and its data
	 */
	private function addRecord(array $setup, string $status, string $summary, array $data): array {
		do {
			$ref = '';

			for ($i = 0; $i < 8; $i++) {
				$ref .= self::REF_CHARACTERS[random_int(0, strlen(self::REF_CHARACTERS) - 1)];
			}
		} while ($this->getRecord($ref));

		$this->db->query("INSERT INTO `" . DB_PREFIX . "gelato_personalisation` SET `ref` = '" . $ref . "', `design_id` = '" . (int)$setup['design_id'] . "', `product_id` = '" . (int)$setup['product_id'] . "', `customer_id` = '" . (int)$this->customer->getId() . "', `status` = '" . $this->db->escape($status) . "', `summary` = '" . $this->db->escape($summary) . "', `data` = '" . $this->db->escape((string)json_encode($data)) . "', `date_added` = NOW(), `date_modified` = NOW()");

		return ['ref' => $ref] + $data;
	}

	private function deleteRecord(string $ref): void {
		$this->deleteFolder($ref);

		$this->db->query("DELETE FROM `" . DB_PREFIX . "gelato_personalisation` WHERE `ref` = '" . $this->db->escape($ref) . "'");
	}

	/**
	 * @param array<string, mixed> $draft
	 * @param int                  $element_id
	 */
	private function deletePhoto(array $draft, int $element_id): void {
		if (empty($draft['photos'][$element_id]['file'])) {
			return;
		}

		$file = $this->folder($draft['ref']) . basename((string)$draft['photos'][$element_id]['file']);

		if (is_file($file)) {
			unlink($file);
		}
	}

	private function personalFolder(): string {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		return GelatoRender::PERSONAL_FOLDER;
	}

	private function folder(string $ref): string {
		return DIR_SYSTEM . $this->personalFolder() . basename($ref) . '/';
	}

	/**
	 * Create the folder of a record and make sure the web server refuses the whole customer folder.
	 */
	private function makeFolder(string $ref): string {
		$folder = $this->folder($ref);

		if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
			throw new \RuntimeException('The folder for customer photos could not be created.');
		}

		$guard = DIR_SYSTEM . $this->personalFolder() . '.htaccess';

		if (!is_file($guard)) {
			$rules = "# NivoCart: deny all direct web access to this folder.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";

			if (file_put_contents($guard, $rules) === false) {
				throw new \RuntimeException('The folder for customer photos could not be protected.');
			}
		}

		return $folder;
	}

	private function deleteFolder(string $ref): void {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		GelatoRender::deletePersonalFolder($ref);
	}

	private function thumb(string $file): string {
		require_once DIR_SYSTEM . 'dropship/gelato_render.php';

		$renderer = new GelatoRender();

		return $this->dataAddress($renderer->cleanPhoto($file, 240), 80);
	}

	private function dataAddress(\GdImage $image, int $quality): string {
		ob_start();

		imagejpeg($image, null, $quality);

		return 'data:image/jpeg;base64,' . base64_encode((string)ob_get_clean());
	}

	/**
	 * @param array<string, mixed> $posted
	 */
	private function postedText(array $posted, string $group, int $element_id): string {
		$value = $posted[$group][$element_id] ?? '';

		return is_string($value) ? trim($this->decode($value)) : '';
	}

	private function decode(string $value): string {
		return html_entity_decode($value, ENT_QUOTES, 'UTF-8');
	}
}
