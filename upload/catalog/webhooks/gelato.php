<?php
/**
 * NivoCart Gelato Webhook
 *
 * Gelato calls this address when an order changes. The message is only taken as a sign to look: the real
 * state is always asked from Gelato with the API key, so a forged message cannot change anything.
 *
 * The address holds a secret key, shown on the Settings tab of the Gelato page:
 *   https://yourdomain.com/catalog/webhooks/gelato.php?key=SECRET
 *
 * Problems are written to:
 *   system/logs/gelato_webhook.log
 *
 * NOTE: Add to .htaccess to prevent URL rewriting for this folder:
 *   RewriteRule ^catalog/webhooks/ - [L]
 *
 * Intended location: catalog/webhooks/gelato.php
 *
 * @package NivoCart
 */

// -----------------------------------------------------------------
// Bootstrap, same pattern as the other webhooks, no startup.php
// catalog/webhooks/ is two levels below store root
// -----------------------------------------------------------------
define('DIR_ROOT', realpath(__DIR__ . '/../../') . '/');

if (!file_exists(DIR_ROOT . 'config.php')) {
	http_response_code(404);
	exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	http_response_code(405);
	header('Allow: POST');
	exit();
}

require_once DIR_ROOT . 'config.php';
require_once DIR_SYSTEM . 'database/mysqli.php';
require_once DIR_SYSTEM . 'library/log.php';

try {
	$db = new DBMySQLi(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT);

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

	// Anything which does not look like a Gelato order number or one of our references is left out
	if (!preg_match('/^[A-Za-z0-9\-]{1,64}\z/', $id)) {
		$id = '';
	}

	if (!preg_match('/^NC[0-9]{1,11}\-[A-F0-9]{8}\z/', $reference)) {
		$reference = '';
	}

	$gelato_order_id = 0;

	if (($id !== '') || ($reference !== '')) {
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

		$link = new \mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT ?: 3306);
		$link->set_charset('utf8mb4');

		// A prepared statement: nothing from the message is part of the SQL text. An empty value matches nothing.
		$statement = $link->prepare("SELECT `gelato_order_id` FROM `" . DB_PREFIX . "gelato_order` WHERE (? <> '' AND `gelato_id` = ?) OR (? <> '' AND `reference` = ?) LIMIT 1");
		$statement->bind_param('ssss', $id, $id, $reference, $reference);
		$statement->execute();
		$statement->bind_result($found);

		if ($statement->fetch()) {
			$gelato_order_id = (int)$found;
		}

		$statement->close();
		$link->close();
	}

	$row = [];

	if ($gelato_order_id) {
		$query = $db->query("SELECT * FROM `" . DB_PREFIX . "gelato_order` WHERE `gelato_order_id` = '" . (int)$gelato_order_id . "'");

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
