<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Installer {
	public static function activate() {
		self::ensure_protected_directory();
	}

	public static function ensure_protected_directory() {
		$dir = CAG_Helpers::get_protected_base_dir();

		if (!file_exists($dir)) {
			wp_mkdir_p($dir);
		}

		self::ensure_htaccess($dir);
		self::ensure_index_file($dir);
	}

	protected static function ensure_htaccess($dir) {
		$htaccess_file = trailingslashit($dir) . '.htaccess';

		if (file_exists($htaccess_file)) {
			return;
		}

		$content = "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n";

		file_put_contents($htaccess_file, $content);
	}

	protected static function ensure_index_file($dir) {
		$index_file = trailingslashit($dir) . 'index.php';

		if (file_exists($index_file)) {
			return;
		}

		file_put_contents($index_file, "<?php\n// Silence is golden.\n");
	}
}