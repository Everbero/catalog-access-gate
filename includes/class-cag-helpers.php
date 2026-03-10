<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Helpers {
	const OPTION_KEY = 'cag_settings';
	const COOKIE_NAME = 'cag_catalog_access';
	const CATALOGS_OPTION_KEY = 'cag_catalogs';

	public static function get_settings() {
		$defaults = [
			'form_name'           => '',
			'download_page_id'    => 0,
			'blocked_redirect_id' => 0,
			'form_page_id'        => 0,
			'cookie_days'         => 30,
		];

		$settings = get_option(self::OPTION_KEY, []);

		return wp_parse_args($settings, $defaults);
	}

	public static function get_option_key() {
		return self::OPTION_KEY;
	}

	public static function get_cookie_name() {
		return self::COOKIE_NAME;
	}

	public static function has_catalog_access() {
		$cookie_name = self::get_cookie_name();
		return !empty($_COOKIE[$cookie_name]);
	}

	public static function get_catalogs() {
		$catalogs = get_option(self::CATALOGS_OPTION_KEY, []);
		return is_array($catalogs) ? array_values($catalogs) : [];
	}

	public static function save_catalogs($catalogs) {
		update_option(self::CATALOGS_OPTION_KEY, array_values($catalogs));
	}

	public static function get_next_catalog_id() {
		$catalogs = self::get_catalogs();
		$ids = array_map(function ($item) {
			return isset($item['id']) ? (int) $item['id'] : 0;
		}, $catalogs);

		return empty($ids) ? 1 : (max($ids) + 1);
	}

	public static function get_catalog_by_id($id) {
		$id = absint($id);

		foreach (self::get_catalogs() as $catalog) {
			if ((int) $catalog['id'] === $id) {
				return $catalog;
			}
		}

		return null;
	}

	public static function get_protected_base_dir() {
		$uploads = wp_get_upload_dir();
		return trailingslashit($uploads['basedir']) . 'cag-protected/';
	}

	public static function get_catalog_file_path($stored_name) {
		return self::get_protected_base_dir() . ltrim($stored_name, '/');
	}

	public static function generate_shortcode($id) {
		return '[cag_catalog id="' . absint($id) . '"]';
	}

	public static function sanitize_catalog_title($title) {
		return sanitize_text_field($title);
	}

	public static function sanitize_original_filename($filename) {
		return sanitize_file_name($filename);
	}

	public static function generate_stored_filename($original_filename) {
		$extension = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
		$base = wp_generate_password(12, false, false);

		return 'cag-' . time() . '-' . $base . ($extension ? '.' . $extension : '');
	}

	public static function get_protected_base_url() {
		$uploads = wp_get_upload_dir();
		return trailingslashit($uploads['baseurl']) . 'cag-protected/';
	}

	public static function get_catalog_thumbnail_url($thumbnail_name) {
		if (empty($thumbnail_name)) {
			return '';
		}

		return self::get_protected_base_url() . ltrim($thumbnail_name, '/');
	}
}
