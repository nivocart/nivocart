<?php
/**
 * NivoCart Gelato Print File
 *
 * Gives Gelato one print file of an order. The address holds a long random key which only Gelato is told;
 * without it nothing is shown. The files themselves lie in a folder closed to web visitors and are deleted
 * once Gelato no longer needs them.
 *
 * It is a file of its own so that maintenance mode and visitor checks of the shop cannot block Gelato.
 *
 * @package NivoCart
 */
if (!file_exists(__DIR__ . '/config.php')) {
	http_response_code(404);
	exit();
}

require_once __DIR__ . '/config.php';

$token = (isset($_GET['t']) && is_string($_GET['t'])) ? $_GET['t'] : '';
$number = (isset($_GET['f']) && is_string($_GET['f'])) ? $_GET['f'] : '';

if (!preg_match('/^[a-f0-9]{48}\z/', $token) || !preg_match('/^[0-9]{1,3}\z/', $number)) {
	http_response_code(404);
	exit();
}

$stored = '';

try {
	mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

	$link = new \mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT ?: 3306);
	$link->set_charset('utf8mb4');

	// A prepared statement: the key from the address is never part of the SQL text
	$statement = $link->prepare("SELECT `token` FROM `" . DB_PREFIX . "gelato_order` WHERE `token` = ? LIMIT 1");
	$statement->bind_param('s', $token);
	$statement->execute();
	$statement->bind_result($found);

	if ($statement->fetch()) {
		$stored = (string)$found;
	}

	$statement->close();
	$link->close();
} catch (\Throwable $e) {
	http_response_code(503);
	exit();
}

// The folder is named after the saved key, not after what was asked for
$file = ($stored !== '') ? DIR_SYSTEM . 'upload/gelato_print/' . $stored . '/' . (int)$number . '.png' : '';

if (($file === '') || !is_file($file)) {
	http_response_code(404);
	exit();
}

header('Content-Type: image/png');
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="print-' . (int)$number . '.png"');
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
	readfile($file);
}
