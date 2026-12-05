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
require_once DIR_SYSTEM . 'library/db.php';

$token = (isset($_GET['t']) && is_string($_GET['t'])) ? $_GET['t'] : '';
$number = (isset($_GET['f']) && is_string($_GET['f'])) ? $_GET['f'] : '';

if (!preg_match('/^[a-f0-9]{48}$/', $token) || !preg_match('/^[0-9]{1,3}$/', $number)) {
	http_response_code(404);
	exit();
}

try {
	$db = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);

	$query = $db->query("SELECT `gelato_order_id` FROM `" . DB_PREFIX . "gelato_order` WHERE `token` = '" . $db->escape($token) . "'");
} catch (\Throwable $e) {
	http_response_code(503);
	exit();
}

$file = DIR_SYSTEM . 'upload/gelato_print/' . $token . '/' . (int)$number . '.png';

if (!$query->num_rows || !is_file($file)) {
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
