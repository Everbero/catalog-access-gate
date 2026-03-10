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
		$form_page_id = absint($settings['form_page_id']);

		if (!$download_page_id || !is_page($download_page_id)) {
			return;
		}

		if (CAG_Helpers::has_catalog_access()) {
			return;
		}

		$form_url = '';

		if ($form_page_id) {
			$form_url = get_permalink($form_page_id);
		} elseif ($blocked_redirect_id) {
			$form_url = get_permalink($blocked_redirect_id);
		}

		if ($form_url) {
			wp_die(
				sprintf(
					'<h1>Acesso restrito</h1>
				<p>Para acessar os catálogos, é necessário preencher o formulário de solicitação.</p>
				<p><a href="%s" style="display:inline-block;padding:10px 18px;background:#3b3f86;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;">Ir para o formulário</a></p>',
					esc_url($form_url)
				),
				'Acesso restrito',
				['response' => 403]
			);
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
