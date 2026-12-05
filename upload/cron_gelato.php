<?php
/**
 * NivoCart Gelato Clean-up Cron
 *
 * CLI-only entry point. Deletes the photos and personalisation records of customers which are no longer
 * needed: not ordered after the days set in the Gelato settings, or those days after the order was
 * completed or cancelled. Artwork and other pictures of the shop are never touched.
 *
 * It also asks Gelato how open orders stand and deletes print files which are no longer needed.
 *
 * Usage:
 *   php cron_gelato.php
 *
 * Recommended, once a day:
 *   30 2 * * * /usr/bin/php /path/to/public_html/cron_gelato.php > /dev/null 2>&1
 *
 * The result of each run is written to nc_cron_log (task "gelato_cron") and to system/logs/gelato_cron.log.
 *
 * @package NivoCart
 */

// -------------------------------------------------------
// Refuse web requests
// -------------------------------------------------------
if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit('Access denied: this script must be run from the command line.');
}

// -------------------------------------------------------
// Configuration
// -------------------------------------------------------
if (!file_exists(__DIR__ . '/config.php')) {
	exit('Error: config.php not found. Run the installer first.' . PHP_EOL);
}

require_once __DIR__ . '/config.php';

// -------------------------------------------------------
// Startup (defines Registry, Loader, DB, Config, Log …)
// -------------------------------------------------------
require_once DIR_SYSTEM . 'startup.php';

// -------------------------------------------------------
// Lock: refuse to start while a previous run is still working
// -------------------------------------------------------
$lock_dir = defined('DIR_LOGS') ? DIR_LOGS : DIR_SYSTEM . 'logs/';
$lock = fopen($lock_dir . 'gelato_cron.lock', 'c');

if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
	exit('[' . date('Y-m-d H:i:s') . '] Another Gelato clean-up is still running. Nothing done.' . PHP_EOL);
}

// -------------------------------------------------------
// Bootstrap registry
// -------------------------------------------------------
$registry = new Registry();

$loader = new Loader($registry);
$registry->set('load', $loader);

$config = new Config();
$registry->set('config', $config);

$log = new Log('gelato_cron.log');
$registry->set('log', $log);

$db = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);
$registry->set('db', $db);

// Load store settings (store_id 0 only — cron has no store context)
$query = $db->query("SELECT * FROM `" . DB_PREFIX . "setting` WHERE store_id = '0'");

foreach ($query->rows as $setting) {
	if (!$setting['serialized']) {
		$config->set($setting['key'], $setting['value']);
	} else {
		$config->set($setting['key'], json_decode($setting['value'], true));
	}
}

// -------------------------------------------------------
// Gelato model of the storefront
// -------------------------------------------------------
require_once __DIR__ . '/catalog/model/modification/gelato.php';

$model = new ModelModificationGelato($registry);

// -------------------------------------------------------
// Run
// -------------------------------------------------------
$status = 'success';
$total = 0;

try {
	if (!$model->installed()) {
		$message = 'The Gelato modification is not installed. Nothing to do.';
	} else {
		$deleted = $model->cleanUp();

		$total = array_sum($deleted);

		$message = 'Deleted: ' . $deleted['unordered'] . ' not ordered, ' . $deleted['delivered'] . ' after completed orders, ' . $deleted['cancelled'] . ' after cancelled orders, ' . $deleted['folders'] . ' left over folders.';

		// Orders sent to Gelato: how they stand, and print files no longer needed
		if ($db->query("SHOW TABLES LIKE '" . $db->escape(str_replace('_', '\_', DB_PREFIX . 'gelato_order')) . "'")->num_rows) {
			require_once DIR_SYSTEM . 'dropship/gelato.php';
			require_once DIR_SYSTEM . 'dropship/gelato_sync.php';

			$sync = new GelatoSync($db);

			if ((string)$config->get('gelato_api_key') !== '') {
				$orders = $sync->refreshOpen(new Gelato((string)$config->get('gelato_api_key')));

				$message .= ' Orders checked: ' . $orders['checked'] . ', not answered: ' . $orders['failed'] . '.';
			}

			$message .= ' Print file folders deleted: ' . $sync->cleanFiles() . '.';
		}
	}
} catch (\Throwable $e) {
	$status = 'error';
	$message = 'Unexpected error: ' . $e->getMessage();
}

$log->write('Gelato clean-up finished (' . $status . '). ' . $message);

$db->query("INSERT INTO `" . DB_PREFIX . "cron_log` SET `task` = 'gelato_cron', `rows_affected` = '" . (int)$total . "', `status` = '" . $db->escape($status) . "', `message` = '" . $db->escape($message) . "', `date_added` = NOW()");

echo '[' . date('Y-m-d H:i:s') . '] ' . ucfirst($status) . ': ' . $message . PHP_EOL;

flock($lock, LOCK_UN);
fclose($lock);

exit(($status === 'success') ? 0 : 1);
