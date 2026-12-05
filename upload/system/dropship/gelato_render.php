<?php
/**
 * Class GelatoRender
 *
 * Draws a Gelato design with GD: one renderer for the proof shown on screen and for the print file.
 * All positions and sizes are in millimetres, measured from the top left corner of the finished
 * (trimmed) print area. The picture itself is bigger than that by the bleed on every side.
 *
 * Element array: type (art, text or photo), x, y, width, height, and depending on the type:
 * file (full path of the artwork or photo), text, font (key of FONTS), colour (#rrggbb), align.
 *
 * Location: system/dropship/gelato_render.php
 *
 * @package NivoCart
 */
class GelatoRender {
	/** Fonts offered in designs: key => name and file below system/fonts/gelato/ (SIL Open Font License) */
	public const FONTS = [
		'poppins'     => ['name' => 'Poppins SemiBold', 'file' => 'poppins/Poppins-SemiBold.ttf'],
		'lilitaone'   => ['name' => 'Lilita One', 'file' => 'lilitaone/LilitaOne-Regular.ttf'],
		'dmserif'     => ['name' => 'DM Serif Display', 'file' => 'dmserifdisplay/DMSerifDisplay-Regular.ttf'],
		'patrickhand' => ['name' => 'Patrick Hand', 'file' => 'patrickhand/PatrickHand-Regular.ttf'],
		'pacifico'    => ['name' => 'Pacifico', 'file' => 'pacifico/Pacifico-Regular.ttf'],
		'greatvibes'  => ['name' => 'Great Vibes', 'file' => 'greatvibes/GreatVibes-Regular.ttf']
	];

	/** Colours a customer can choose: those of the NivoCart colour list ("Clear" cannot be printed) */
	public const COLOURS = [
		'#ffffff' => 'White',
		'#f2f2f2' => 'Mist',
		'#f5f0e8' => 'Beige',
		'#e5e5d0' => 'Ash',
		'#bdc3c7' => 'Silver',
		'#6b7280' => 'Grey',
		'#647687' => 'Steel',
		'#36454f' => 'Charcoal',
		'#000000' => 'Black',
		'#ef4444' => 'Red',
		'#9f1239' => 'Crimson',
		'#f97316' => 'Orange',
		'#b77733' => 'Sienna',
		'#825a2c' => 'Brown',
		'#f59e0b' => 'Amber',
		'#facc15' => 'Citrus',
		'#eab308' => 'Yellow',
		'#84cc16' => 'Lime',
		'#93c572' => 'Pistachio',
		'#6d8759' => 'Olive',
		'#16a34a' => 'Green',
		'#059669' => 'Emerald',
		'#0d9488' => 'Teal',
		'#0ea5e9' => 'Cyan',
		'#0050ef' => 'Cobalt',
		'#1e3a5f' => 'Navy',
		'#6366f1' => 'Indigo',
		'#8b5cf6' => 'Violet',
		'#76608a' => 'Mauve',
		'#be185d' => 'Magenta',
		'#ec4899' => 'Pink'
	];

	/** Folder of the customer files below the system folder, closed to web visitors */
	public const PERSONAL_FOLDER = 'upload/gelato/';

	/** Order statuses which count as cancelled until the shop has chosen its own, by name in lower case */
	private const CANCELLED_NAMES = ['canceled', 'cancelled', 'chargeback', 'denied', 'expired', 'failed', 'refunded', 'reversed', 'voided'];

	/** Characters every one of the fonts can draw */
	private const ALLOWED_TEXT = '/^[\x20-\x7E\x{A0}-\x{AC}\x{AE}\x{B0}-\x{B4}\x{B6}-\x{FF}\x{131}\x{141}\x{142}\x{152}\x{153}\x{160}\x{161}\x{178}\x{17D}\x{17E}\x{2013}\x{2014}\x{2018}-\x{201A}\x{201C}\x{201D}\x{20AC}]*$/u';

	/** Biggest picture drawn or opened, in pixels */
	public const MAX_PIXELS = 40000000;

	/**
	 * Order statuses after which the customer files of an order are no longer needed.
	 *
	 * @param object $db     Database of the shop
	 * @param mixed  $saved  The saved setting gelato_cancel_statuses, null when it was never saved
	 *
	 * @return array<int, int>
	 */
	public static function cancelledStatuses(object $db, mixed $saved): array {
		if (is_array($saved)) {
			return array_values(array_unique(array_filter(array_map('intval', $saved))));
		}

		$query = $db->query("SELECT DISTINCT `order_status_id` FROM `" . DB_PREFIX . "order_status` WHERE LOWER(TRIM(`name`)) IN ('" . implode("', '", self::CANCELLED_NAMES) . "')");

		return array_map(fn($row) => (int)$row['order_status_id'], $query->rows);
	}

	/**
	 * Move a layout to a print area of another size, as one variant of a product may have. Everything
	 * is scaled by the same amount and centred, so nothing is stretched or cut off.
	 *
	 * @param array<string, mixed>             $area      The area the layout was made on
	 * @param array<int, array<string, mixed>> $elements
	 * @param array<string, mixed>             $target    The area to draw on
	 *
	 * @return array<int, array<string, mixed>>  The elements in their new places
	 */
	public static function fitElements(array $area, array $elements, array $target): array {
		$scale = min((float)$target['width_mm'] / max(0.01, (float)$area['width_mm']), (float)$target['height_mm'] / max(0.01, (float)$area['height_mm']));

		$left = ((float)$target['width_mm'] - (float)$area['width_mm'] * $scale) / 2;
		$top = ((float)$target['height_mm'] - (float)$area['height_mm'] * $scale) / 2;

		foreach ($elements as $key => $element) {
			$elements[$key]['x'] = $left + (float)$element['x'] * $scale;
			$elements[$key]['y'] = $top + (float)$element['y'] * $scale;
			$elements[$key]['width'] = (float)$element['width'] * $scale;
			$elements[$key]['height'] = (float)$element['height'] * $scale;
		}

		return $elements;
	}

	/**
	 * Check that GD can draw TrueType text.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		return function_exists('imagecreatetruecolor') && function_exists('imagettftext');
	}

	/**
	 * @param string $key
	 *
	 * @return string  Full path of the font file, the first font when the key is unknown
	 */
	public static function fontFile(string $key): string {
		$font = self::FONTS[$key] ?? self::FONTS['poppins'];

		return DIR_SYSTEM . 'fonts/gelato/' . $font['file'];
	}

	/**
	 * @param string $text  Plain text, not HTML encoded
	 *
	 * @return bool
	 */
	public static function allowedText(string $text): bool {
		return (bool)preg_match(self::ALLOWED_TEXT, $text);
	}

	/**
	 * Size in pixels of the picture of a print area.
	 *
	 * @param array<string, mixed> $area  width_mm, height_mm, bleed_mm
	 * @param float                $dpi
	 *
	 * @return array<int, int>  width, height
	 */
	public static function size(array $area, float $dpi): array {
		$bleed = (float)($area['bleed_mm'] ?? 0);

		return [
			max(1, self::pixels((float)$area['width_mm'] + 2 * $bleed, $dpi)),
			max(1, self::pixels((float)$area['height_mm'] + 2 * $bleed, $dpi))
		];
	}

	/**
	 * Draw a print area. The elements are drawn in the order given, the first one at the back.
	 *
	 * @param array<string, mixed>             $area      width_mm, height_mm, bleed_mm, dpi
	 * @param array<int, array<string, mixed>> $elements
	 * @param array<string, mixed>             $options   dpi: overrides the area,
	 *                                                    proof: white background, empty photo places and trim lines,
	 *                                                    photo_label: text shown in an empty photo place,
	 *                                                    guides: false leaves out the trim lines and frame of a proof
	 *
	 * @return GdImage
	 */
	public function render(array $area, array $elements, array $options = []): GdImage {
		$dpi = (float)($options['dpi'] ?? $area['dpi']);
		$proof = !empty($options['proof']);
		$bleed = (float)($area['bleed_mm'] ?? 0);

		[$width, $height] = self::size($area, $dpi);

		if ($width * $height > self::MAX_PIXELS) {
			throw new \RuntimeException('This print area is too large to draw: ' . $width . ' x ' . $height . ' pixels.');
		}

		$canvas = imagecreatetruecolor($width, $height);

		if ($canvas === false) {
			throw new \RuntimeException('Not enough memory to draw a picture of ' . $width . ' x ' . $height . ' pixels.');
		}

		// The print file stays transparent where nothing is drawn, the proof is shown on white
		imagealphablending($canvas, false);
		imagefilledrectangle($canvas, 0, 0, $width - 1, $height - 1, imagecolorallocatealpha($canvas, 255, 255, 255, $proof ? 0 : 127));
		imagesavealpha($canvas, true);
		imagealphablending($canvas, true);

		foreach ($elements as $element) {
			$box = [
				self::pixels((float)$element['x'] + $bleed, $dpi),
				self::pixels((float)$element['y'] + $bleed, $dpi),
				max(1, self::pixels((float)$element['width'], $dpi)),
				max(1, self::pixels((float)$element['height'], $dpi))
			];

			if ($element['type'] === 'text') {
				$this->drawText($canvas, $box, (string)($element['text'] ?? ''), (string)($element['font'] ?? ''), (string)($element['colour'] ?? ''), (string)($element['align'] ?? 'center'));
			} elseif (!empty($element['file'])) {
				// A photo fills its place, artwork is shown whole
				$this->drawImage($canvas, $box, (string)$element['file'], $element['type'] === 'photo');
			} elseif ($element['type'] === 'photo' && $proof) {
				$this->drawPhotoPlace($canvas, $box, (string)($options['photo_label'] ?? 'Photo'));
			}
		}

		if ($proof && ($options['guides'] ?? true)) {
			$this->drawGuides($canvas, self::pixels($bleed, $dpi));
		} elseif (!$proof) {
			imageresolution($canvas, (int)round($dpi), (int)round($dpi));
		}

		return $canvas;
	}

	/**
	 * Square white picture of a print area, used as the image of a shop product.
	 *
	 * @param array<string, mixed>             $area
	 * @param array<int, array<string, mixed>> $elements
	 * @param string                           $photo_label
	 * @param int                              $size         Width and height in pixels
	 *
	 * @return GdImage
	 */
	public function productImage(array $area, array $elements, string $photo_label, int $size = 1000): GdImage {
		$longest = max((float)$area['width_mm'], (float)$area['height_mm']) + 2 * (float)($area['bleed_mm'] ?? 0);

		$design = $this->render($area, $elements, [
			'dpi'         => ($size * 0.94) / ($longest / 25.4),
			'proof'       => true,
			'guides'      => false,
			'photo_label' => $photo_label
		]);

		$canvas = imagecreatetruecolor($size, $size);

		imagefilledrectangle($canvas, 0, 0, $size - 1, $size - 1, imagecolorallocate($canvas, 255, 255, 255));
		imagecopy($canvas, $design, (int)(($size - imagesx($design)) / 2), (int)(($size - imagesy($design)) / 2), 0, 0, imagesx($design), imagesy($design));

		return $canvas;
	}

	/**
	 * Stand-in artwork for the example design, clearly marked as a placeholder.
	 *
	 * @return GdImage  Transparent picture of 1960 x 320 pixels
	 */
	public function placeholderArtwork(): GdImage {
		$canvas = imagecreatetruecolor(1960, 320);

		imagealphablending($canvas, false);
		imagefilledrectangle($canvas, 0, 0, 1959, 319, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
		imagesavealpha($canvas, true);
		imagealphablending($canvas, true);

		$orange = imagecolorallocate($canvas, 214, 110, 20);

		for ($x = 10; $x < 1950; $x += 80) {
			imagefilledrectangle($canvas, $x, 10, min($x + 48, 1949), 21, $orange);
			imagefilledrectangle($canvas, $x, 298, min($x + 48, 1949), 309, $orange);
		}

		for ($y = 10; $y < 300; $y += 80) {
			imagefilledrectangle($canvas, 10, $y, 21, min($y + 48, 309), $orange);
			imagefilledrectangle($canvas, 1938, $y, 1949, min($y + 48, 309), $orange);
		}

		$this->drawText($canvas, [90, 100, 1780, 120], 'PLACEHOLDER ARTWORK', 'poppins', '#d66e14', 'center');

		return $canvas;
	}

	/**
	 * @param GdImage $image
	 *
	 * @return string  PNG file contents
	 */
	public function png(GdImage $image): string {
		ob_start();

		imagepng($image, null, 6);

		return (string)ob_get_clean();
	}

	private static function pixels(float $mm, float $dpi): int {
		return (int)round($mm / 25.4 * $dpi);
	}

	/**
	 * One line of text, as large as fits in its box.
	 *
	 * @param array<int, int> $box  left, top, width, height
	 */
	private function drawText(GdImage $canvas, array $box, string $text, string $font, string $colour, string $align): void {
		$text = trim($text);

		if ($text === '') {
			return;
		}

		[$left, $top, $width, $height] = $box;

		$file = self::fontFile($font);

		if (!is_file($file)) {
			throw new \RuntimeException('Font file missing: ' . basename($file));
		}

		// GD reads "&#...;" as a character code, so a plain "&" has to be written that way
		$text = str_replace('&', '&#38;', $text);

		// The height comes from the same sample letters every time, so lines of one size look alike
		$sample = "\u{C1}Hgjy";

		$size = 100.0;
		$tall = $this->bounds($size, $file, $sample);
		$size *= $height / max(1, $tall[1] - $tall[7]);

		$wide = $this->bounds($size, $file, $text);

		if (($wide[2] - $wide[0]) > $width) {
			$size *= $width / ($wide[2] - $wide[0]);
		}

		$size = max(1.0, $size * 0.98);

		$tall = $this->bounds($size, $file, $sample);
		$wide = $this->bounds($size, $file, $text);

		$text_width = $wide[2] - $wide[0];

		if ($align === 'left') {
			$x = $left - $wide[0];
		} elseif ($align === 'right') {
			$x = $left + $width - $text_width - $wide[0];
		} else {
			$x = $left + (int)(($width - $text_width) / 2) - $wide[0];
		}

		$y = $top + (int)(($height - ($tall[1] - $tall[7])) / 2) - $tall[7];

		imagettftext($canvas, $size, 0, (int)$x, (int)$y, $this->colour($canvas, $colour), $file, $text);
	}

	/**
	 * @return array<int, int>
	 */
	private function bounds(float $size, string $file, string $text): array {
		$bounds = imagettfbbox($size, 0, $file, $text);

		if ($bounds === false) {
			throw new \RuntimeException('The font could not be used: ' . basename($file));
		}

		return $bounds;
	}

	/**
	 * @param array<int, int> $box    left, top, width, height
	 * @param bool            $cover  true fills the box and crops, false shows the whole picture
	 */
	private function drawImage(GdImage $canvas, array $box, string $file, bool $cover): void {
		$image = $this->open($file);

		[$left, $top, $width, $height] = $box;

		$source_width = imagesx($image);
		$source_height = imagesy($image);
		$source_x = 0;
		$source_y = 0;

		if ($cover) {
			$scale = max($width / $source_width, $height / $source_height);

			$crop_width = min($source_width, (int)round($width / $scale));
			$crop_height = min($source_height, (int)round($height / $scale));

			$source_x = (int)(($source_width - $crop_width) / 2);
			$source_y = (int)(($source_height - $crop_height) / 2);
			$source_width = $crop_width;
			$source_height = $crop_height;
		} else {
			$scale = min($width / $source_width, $height / $source_height);

			$shown_width = max(1, (int)round($source_width * $scale));
			$shown_height = max(1, (int)round($source_height * $scale));

			$left += (int)(($width - $shown_width) / 2);
			$top += (int)(($height - $shown_height) / 2);
			$width = $shown_width;
			$height = $shown_height;
		}

		imagecopyresampled($canvas, $image, $left, $top, $source_x, $source_y, $width, $height, $source_width, $source_height);

		unset($image);
	}

	/**
	 * Delete the folder of one personalisation with the customer's photos in it.
	 *
	 * @param string $ref
	 *
	 * @return void
	 */
	public static function deletePersonalFolder(string $ref): void {
		if (!preg_match('/^[A-Z2-9]{8}$/', $ref)) {
			return;
		}

		$folder = DIR_SYSTEM . self::PERSONAL_FOLDER . $ref;

		if (!is_dir($folder)) {
			return;
		}

		foreach (glob($folder . '/*') ?: [] as $file) {
			if (is_file($file)) {
				unlink($file);
			}
		}

		@rmdir($folder);
	}

	/**
	 * Print area and elements of a saved personalisation, ready for render().
	 *
	 * @param array<string, mixed> $snapshot  Data of the personalisation record
	 * @param int                  $index     Number of the print area in the record
	 * @param string               $ref       Reference of the record, its photos are in the folder of that name
	 *
	 * @return array<int, array<mixed>>  area, elements
	 */
	public static function fromSnapshot(array $snapshot, int $index, string $ref): array {
		$area = $snapshot['areas'][$index] ?? [];
		$elements = [];

		foreach ($area['elements'] ?? [] as $element) {
			if (!empty($element['photo'])) {
				$element['file'] = DIR_SYSTEM . self::PERSONAL_FOLDER . basename($ref) . '/' . basename((string)$element['photo']);
			} elseif (!empty($element['image'])) {
				$element['file'] = DIR_IMAGE . $element['image'];
			}

			$elements[] = $element;
		}

		return [$area, $elements];
	}

	/**
	 * An uploaded picture, turned upright and no bigger than asked, on white. Saving it again as a new
	 * picture drops everything else the file carried (camera details, location, hidden content).
	 *
	 * @param string $file
	 * @param int    $longest  Longest side of the result in pixels
	 *
	 * @return GdImage
	 */
	public function cleanPhoto(string $file, int $longest): GdImage {
		$image = $this->open($file);

		$width = imagesx($image);
		$height = imagesy($image);

		$scale = min(1.0, $longest / max($width, $height));

		$new_width = max(1, (int)round($width * $scale));
		$new_height = max(1, (int)round($height * $scale));

		$canvas = imagecreatetruecolor($new_width, $new_height);

		imagefilledrectangle($canvas, 0, 0, $new_width - 1, $new_height - 1, imagecolorallocate($canvas, 255, 255, 255));
		imagecopyresampled($canvas, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);

		return $canvas;
	}

	private function open(string $file): GdImage {
		$info = is_file($file) ? getimagesize($file) : false;

		if (!$info) {
			throw new \RuntimeException('Not a readable image: ' . basename($file));
		}

		if ($info[0] * $info[1] > self::MAX_PIXELS) {
			throw new \RuntimeException('The image is too large: ' . basename($file) . ' (' . $info[0] . ' x ' . $info[1] . ').');
		}

		$loaders = [
			IMAGETYPE_JPEG => 'imagecreatefromjpeg',
			IMAGETYPE_PNG  => 'imagecreatefrompng',
			IMAGETYPE_GIF  => 'imagecreatefromgif',
			IMAGETYPE_WEBP => 'imagecreatefromwebp'
		];

		if (!isset($loaders[$info[2]]) || !function_exists($loaders[$info[2]])) {
			throw new \RuntimeException('Please use a PNG, JPEG, GIF or WEBP image: ' . basename($file));
		}

		$image = $loaders[$info[2]]($file);

		if (!$image) {
			throw new \RuntimeException('The image could not be opened: ' . basename($file));
		}

		if (!imageistruecolor($image)) {
			imagepalettetotruecolor($image);
		}

		// Cameras and phones often save a photo sideways and note how to turn it
		$turn = [3 => 180, 6 => 270, 8 => 90][self::orientation($file)] ?? 0;

		if ($turn) {
			$turned = imagerotate($image, $turn, 0);

			if ($turned) {
				$image = $turned;
			}
		}

		return $image;
	}

	/**
	 * Whether a photo is shown with its width and height swapped.
	 *
	 * @param string $file
	 *
	 * @return bool
	 */
	public static function sideways(string $file): bool {
		return in_array(self::orientation($file), [6, 8], true);
	}

	/**
	 * Orientation noted by the camera in a JPEG, 1 (upright) when there is none.
	 *
	 * @param string $file
	 *
	 * @return int
	 */
	private static function orientation(string $file): int {
		// The contents decide, an upload has no file name ending
		$info = function_exists('exif_read_data') ? @getimagesize($file) : false;

		if (!$info || ($info[2] !== IMAGETYPE_JPEG)) {
			return 1;
		}

		$exif = @exif_read_data($file);

		return (int)($exif['Orientation'] ?? 1);
	}

	/**
	 * Grey box marking where the customer's photo goes, only on the proof.
	 *
	 * @param array<int, int> $box
	 */
	private function drawPhotoPlace(GdImage $canvas, array $box, string $label): void {
		[$left, $top, $width, $height] = $box;

		$right = $left + $width - 1;
		$bottom = $top + $height - 1;

		imagefilledrectangle($canvas, $left, $top, $right, $bottom, imagecolorallocate($canvas, 226, 229, 233));

		$line = imagecolorallocate($canvas, 140, 148, 160);

		imagerectangle($canvas, $left, $top, $right, $bottom, $line);
		imageline($canvas, $left, $top, $right, $bottom, $line);
		imageline($canvas, $left, $bottom, $right, $top, $line);

		$text_box = [$left + (int)($width * 0.1), $top + (int)($height * 0.42), max(1, (int)($width * 0.8)), max(1, (int)($height * 0.16))];

		imagefilledrectangle($canvas, $text_box[0], $text_box[1], $text_box[0] + $text_box[2], $text_box[1] + $text_box[3], imagecolorallocate($canvas, 226, 229, 233));

		$this->drawText($canvas, $text_box, $label, 'poppins', '#4a5260', 'center');
	}

	/**
	 * Dashed line where the product is trimmed (when there is bleed) and a thin frame around the proof.
	 */
	private function drawGuides(GdImage $canvas, int $bleed): void {
		$width = imagesx($canvas);
		$height = imagesy($canvas);

		if ($bleed > 0) {
			$red = imagecolorallocate($canvas, 214, 60, 60);
			$clear = IMG_COLOR_TRANSPARENT;

			imagesetstyle($canvas, [$red, $red, $red, $red, $red, $red, $clear, $clear, $clear, $clear]);
			imagerectangle($canvas, $bleed, $bleed, $width - 1 - $bleed, $height - 1 - $bleed, IMG_COLOR_STYLED);
		}

		imagerectangle($canvas, 0, 0, $width - 1, $height - 1, imagecolorallocate($canvas, 150, 156, 166));
	}

	private function colour(GdImage $canvas, string $hex): int {
		if (!preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
			$hex = '#1e1e1e';
		}

		return (int)imagecolorallocate($canvas, (int)hexdec(substr($hex, 1, 2)), (int)hexdec(substr($hex, 3, 2)), (int)hexdec(substr($hex, 5, 2)));
	}
}
