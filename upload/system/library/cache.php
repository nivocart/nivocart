<?php
/**
 * Library Class Cache
 *
 * @package NivoCart
 */
class Cache {
	/**
	 * @var int
	 */
	private int $expire;

	/**
	 * Constructor
	 *
	 * @param int $expire
	 */
	public function __construct(int $expire = 3600) {
		$this->expire = $expire;

		if (!is_dir(DIR_CACHE)) {
			return;
		}

		$iterator = new FilesystemIterator(DIR_CACHE, FilesystemIterator::SKIP_DOTS);

		foreach ($iterator as $entry) {
			if (!$entry->isFile()) {
				continue;
			}

			$filename = $entry->getFilename();

			if (!str_starts_with($filename, 'cache.')) {
				continue;
			}

			// Expiry timestamp is the last segment after the final dot
			$time = substr(strrchr($filename, '.'), 1);

			if (is_numeric($time) && (int)$time < time()) {
				$this->remove($entry->getPathname());
			}
		}
	}

	/**
	 * Sanitise a cache key to a safe filename segment
	 *
	 * @param string $key
	 *
	 * @return string
	 */
	private function sanitiseKey(string $key): string {
		return preg_replace('/[^A-Z0-9\._-]/i', '', $key);
	}

	/**
	 * Get
	 *
	 * @param string $key
	 *
	 * @return mixed
	 */
	public function get(string $key) {
		$file = $this->findCacheFile($key);

		if ($file === null) {
			return false;
		}

		// Another request may remove the file between finding and reading it, that is a normal cache miss
		$data = $this->quietly(static fn() => file_get_contents($file));

		if ($data === false || $data === '') {
			return false;
		}

		return json_decode($data, true);
	}

	/**
	 * Set
	 *
	 * @param string $key
	 * @param mixed  $value
	 *
	 * @return void
	 */
	public function set(string $key, $value): void {
		$this->delete($key);

		$expires = time() + $this->expire;

		$file = DIR_CACHE . 'cache.' . $this->sanitiseKey($key) . '.' . $expires;

		// Written under a temporary name first, so another request never reads a half written file.
		// A temporary file left behind is cleared like any other expired cache file
		$temp = DIR_CACHE . 'cache.tmp.' . bin2hex(random_bytes(8)) . '.' . $expires;

		$data = (string)json_encode($value);

		$saved = $this->quietly(static fn() => file_put_contents($temp, $data) === strlen($data) && rename($temp, $file));

		if (!$saved) {
			if (is_file($temp)) {
				$this->remove($temp);
			}

			trigger_error('Cache: could not write ' . $file, E_USER_WARNING);
		}
	}

	/**
	 * Delete
	 *
	 * Removes EVERY cache file whose name starts with the key, so delete('product') clears
	 * product.latest.*, product.bestseller.*, product.popular.* and so on, as the catalogue
	 * models expect.
	 *
	 * @param string $key
	 *
	 * @return void
	 */
	public function delete(string $key): void {
		if (!is_dir(DIR_CACHE)) {
			return;
		}

		$prefix = 'cache.' . $this->sanitiseKey($key) . '.';

		$iterator = new FilesystemIterator(DIR_CACHE, FilesystemIterator::SKIP_DOTS);

		foreach ($iterator as $entry) {
			if ($entry->isFile() && str_starts_with($entry->getFilename(), $prefix)) {
				$this->remove($entry->getPathname());
			}
		}
	}

	/**
	 * Find an existing cache file for a given key, regardless of timestamp suffix
	 *
	 * @param string $key
	 *
	 * @return string|null Full path, or null if not found
	 */
	private function findCacheFile(string $key): ?string {
		if (!is_dir(DIR_CACHE)) {
			return null;
		}

		$prefix = 'cache.' . $this->sanitiseKey($key) . '.';

		$iterator = new FilesystemIterator(DIR_CACHE, FilesystemIterator::SKIP_DOTS);

		foreach ($iterator as $entry) {
			if ($entry->isFile() && str_starts_with($entry->getFilename(), $prefix)) {
				return $entry->getPathname();
			}
		}

		return null;
	}

	/**
	 * Remove a cache file. Several requests can try to remove the same file at the same moment,
	 * only a file which is still there afterwards is a real problem.
	 *
	 * @param string $file  Full path
	 *
	 * @return void
	 */
	private function remove(string $file): void {
		if ($this->quietly(static fn() => unlink($file))) {
			return;
		}

		clearstatcache(true, $file);

		// A new file of the same name may just have been written, so try once more
		if (is_file($file) && !$this->quietly(static fn() => unlink($file)) && is_file($file)) {
			trigger_error('Cache: could not delete ' . $file, E_USER_WARNING);
		}
	}

	/**
	 * Run a file operation without its PHP warning. The @ operator is not enough here,
	 * because the NivoCart error handler logs silenced warnings too.
	 *
	 * @param callable $operation
	 *
	 * @return mixed  Result of the operation
	 */
	private function quietly(callable $operation) {
		set_error_handler(static fn() => true);

		try {
			return $operation();
		} finally {
			restore_error_handler();
		}
	}
}
