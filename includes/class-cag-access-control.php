<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Access_Control {
	public function init() {
		add_action('template_redirect', [$this, 'protect_download_page']);
		add_filter('wp_robots', [$this, 'add_noindex_robots']);
		add_action('send_headers', [$this, 'send_x_robots_header']);
	}

	public function protect_download_page() {
		if (is_admin() || wp_doing_ajax()) {
			return;
		}

		$settings = CAG_Helpers::get_settings();
		$download_page_id = absint($settings['download_page_id']);
		$blocked_redirect_id = absint($settings['blocked_redirect_id']);

		if (!$download_page_id || !is_page($download_page_id)) {
			return;
		}

		if (CAG_Helpers::has_catalog_access()) {
			return;
		}

		if ($blocked_redirect_id) {
			$redirect_url = get_permalink($blocked_redirect_id);

			if ($redirect_url) {
				wp_safe_redirect($redirect_url);
				exit;
			}
		}

		wp_die(
			'<h1>Acesso restrito</h1><p>Você precisa preencher o formulário antes de acessar esta página.</p>',
			'Acesso restrito',
			['response' => 403]
		);
	}

	public function add_noindex_robots($robots) {
		$settings = CAG_Helpers::get_settings();
		$download_page_id = absint($settings['download_page_id']);

		if ($download_page_id && is_page($download_page_id)) {
			$robots['noindex'] = true;
			$robots['nofollow'] = true;
			$robots['noarchive'] = true;
		}

		return $robots;
	}

	public function send_x_robots_header() {
		if (is_admin()) {
			return;
		}

		$settings = CAG_Helpers::get_settings();
		$download_page_id = absint($settings['download_page_id']);

		if ($download_page_id && is_page($download_page_id)) {
			header('X-Robots-Tag: noindex, nofollow, noarchive', true);
		}
	}
}