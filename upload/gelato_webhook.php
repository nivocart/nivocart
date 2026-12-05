<?php
/**
 * NivoCart Gelato Webhook
 *
 * Gelato calls this address when an order changes. The message is only taken as a sign to look: the real
 * state is always asked from Gelato with the API key, so a forged message cannot change anything.
 *
 * The address holds a secret key, shown on the Settings tab of the Gelato page.
 *
 * @package NivoCart
 */
if (!file_exists(__DIR__ . '/config.php')) {
	http_response_code(404);
	exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	http_response_code(405);
	header('Allow: POST');
	exit();
}

require_once __DIR__ . '/config.php';
require_once DIR_SYSTEM . 'library/db.php';
require_once DIR_SYSTEM . 'library/log.php';

try {
	$db = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);

	$settings = [];

	foreach ($db->query("SELECT `key`, `value` FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `group` = 'gelato'")->rows as $row) {
		$settings[$row['key']] = $row['value'];
	}

	$secret = (string)($settings['gelato_webhook_key'] ?? '');

	// The key may come in the address or in a header
	$given = (isset($_GET['key']) && is_string($_GET['key'])) ? $_GET['key'] : (string)($_SERVER['HTTP_X_GELATO_KEY'] ?? '');

	if (($secret === '') || !hash_equals($secret, $given)) {
		http_response_code(401);
		exit();
	}

	$message = json_decode((string)file_get_contents('php://input', false, null, 0, 262144), true);

	$id = (is_array($message) && isset($message['orderId']) && is_string($message['orderId'])) ? $message['orderId'] : '';
	$reference = (is_array($message) && isset($message['orderReferenceId']) && is_string($message['orderReferenceId'])) ? $message['orderReferenceId'] : '';

	$row = [];

	if (($id !== '') || ($reference !== '')) {
		$query = $db->query("SELECT * FROM `" . DB_PREFIX . "gelato_order` WHERE " . ($id !== '' ? "`gelato_id` = '" . $db->escape($id) . "' OR " : "") . "`reference` = '" . $db->escape($reference) . "' LIMIT 1");

		$row = $query->num_rows ? $query->row : [];
	}

	// Orders of other shops on the same Gelato account are none of our business
	if ($row && !empty($settings['gelato_api_key'])) {
		require_once DIR_SYSTEM . 'dropship/gelato.php';
		require_once DIR_SYSTEM . 'dropship/gelato_sync.php';

		$sync = new GelatoSync($db);

		$sync->refresh($row, new Gelato($settings['gelato_api_key']));
		$sync->cleanFiles();
	}

	header('Content-Type: application/json');
	echo '{"ok":true}';
} catch (\Throwable $e) {
	$log = new Log('gelato_webhook.log');
	$log->write('Gelato webhook: ' . $e->getMessage());

	// Gelato tries again after an error
	http_response_code(500);
}
