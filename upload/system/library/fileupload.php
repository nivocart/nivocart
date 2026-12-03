<?php
/**
 * Library Class FileUpload
 *
 * Server-side validation for files uploaded by visitors. Never trust anything the browser sends
 * (file name case, MIME type): the extension is normalised, the MIME type is detected from the
 * actual file contents and the contents are scanned for active (executable) content.
 *
 * @package NivoCart
 */
class FileUpload {
	/**
	 * Extensions that can run code or be rendered as active content by a browser.
	 * These are refused even if they have been added to the allowed list in Settings.
	 *
	 * @var array<int, string>
	 */
	private array $blocked_extensions = [
		'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'pht', 'phtml', 'phps', 'phar', 'inc',
		'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz', 'xml', 'xsl', 'xslt', 'swf',
		'js', 'mjs', 'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp', 'exe', 'dll', 'bat', 'cmd',
		'htaccess', 'htpasswd', 'ini'
	];

	/**
	 * MIME types that a browser renders as active content.
	 *
	 * @var array<int, string>
	 */
	private array $blocked_mimes = [
		'image/svg+xml', 'text/html', 'application/xhtml+xml', 'text/xml', 'application/xml',
		'text/javascript', 'application/javascript', 'application/x-javascript', 'application/x-httpd-php',
		'text/x-php', 'application/x-shockwave-flash'
	];

	/**
	 * Validate
	 *
	 * @param string $tmp_name   Path of the uploaded temporary file
	 * @param string $filename   Sanitized original file name
	 * @param string $extensions Allowed extensions, one per line
	 * @param string $mimes      Allowed MIME types, one per line
	 *
	 * @return bool True if the file is safe to store
	 */
	public function validate(string $tmp_name, string $filename, string $extensions, string $mimes): bool {
		if (!is_file($tmp_name)) {
			return false;
		}

		// Extension: case-insensitive, and every extension in the name is checked (e.g. file.php.jpg)
		$parts = explode('.', strtolower($filename));

		if (count($parts) < 2) {
			return false;
		}

		array_shift($parts);

		$extension = (string)end($parts);

		foreach ($parts as $part) {
			if (in_array($part, $this->blocked_extensions, true)) {
				return false;
			}
		}

		if (!in_array($extension, $this->getList($extensions), true)) {
			return false;
		}

		// MIME type: detected from the file itself, not taken from the request
		if (!class_exists('finfo')) {
			return false;
		}

		$finfo = new finfo(FILEINFO_MIME_TYPE);

		$mime = $finfo->file($tmp_name);

		if (!is_string($mime)) {
			return false;
		}

		$mime = strtolower($mime);

		if (in_array($mime, $this->blocked_mimes, true) || !in_array($mime, $this->getList($mimes), true)) {
			return false;
		}

		// Contents: no PHP code and no HTML/SVG/script markup
		$content = file_get_contents($tmp_name);

		if ($content === false || $this->hasActiveContent($content)) {
			return false;
		}

		return true;
	}

	/**
	 * Look for PHP code or HTML/SVG/script markup inside a file
	 *
	 * Long markers are always refused. The short PHP tags ("<?=" and "<? ") are only three bytes long
	 * and turn up by chance in compressed data (photos, PDF, ZIP), so a file holding one of them is
	 * only refused if PHP could actually compile it: a file with a syntax error cannot run at all.
	 *
	 * @param string $content File contents
	 *
	 * @return bool True if the file must be refused
	 */
	private function hasActiveContent(string $content): bool {
		if (preg_match('/<\?php|<script|<svg[\s\/>:]|<html|<iframe|<object|<embed|<!doctype\s+html/i', $content)) {
			return true;
		}

		if (!preg_match('/<\?[=\s]/', $content)) {
			return false;
		}

		// A bare "<?" only opens PHP when short_open_tag is enabled, so read the file both ways: on, then off
		foreach (['<?php ', '< ?'] as $replacement) {
			$source = preg_replace('/<\?(?!=)/', $replacement, $content);

			if ($source === null || $this->isRunnablePhp($source)) {
				return true;
			}

			unset($source);
		}

		return false;
	}

	/**
	 * Check whether a file holds PHP code that compiles. The code is only parsed, never executed.
	 *
	 * @param string $source File contents
	 *
	 * @return bool True if there is PHP code that could run, or if this cannot be checked
	 */
	private function isRunnablePhp(string $source): bool {
		if (!function_exists('token_get_all')) {
			return true;
		}

		// Binary data makes the PHP lexer raise warnings, which must not reach the page or the logs
		set_error_handler(static function (): bool {
			return true;
		});

		try {
			$tokens = @token_get_all($source, TOKEN_PARSE);
		} catch (CompileError $e) {
			return false;
		} finally {
			restore_error_handler();
		}

		foreach ($tokens as $token) {
			if (is_array($token) && ($token[0] === T_OPEN_TAG || $token[0] === T_OPEN_TAG_WITH_ECHO)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Convert a one-per-line setting into a clean lowercase list
	 *
	 * @param string $setting
	 *
	 * @return array<int, string>
	 */
	private function getList(string $setting): array {
		$list = [];

		foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $setting)) as $item) {
			$item = strtolower(trim($item));

			if ($item !== '') {
				$list[] = $item;
			}
		}

		return $list;
	}
}
