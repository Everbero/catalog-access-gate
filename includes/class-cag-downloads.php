<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Downloads {
	const ACTION = 'cag_download';

	public function init() {
		add_action('admin_post_' . self::ACTION, [$this, 'handle_download']);
		add_action('admin_post_nopriv_' . self::ACTION, [$this, 'handle_download']);
		add_shortcode('cag_catalog', [$this, 'render_shortcode']);
	}
public function render_shortcode($atts = []) {
	$atts = shortcode_atts([
		'id'    => 0,
		'label' => 'Clique aqui para baixar',
		'class' => '',
	], $atts, 'cag_catalog');

	$id = absint($atts['id']);

	if (!$id) {
		return '';
	}

	$catalog = CAG_Helpers::get_catalog_by_id($id);

	if (!$catalog) {
		return '';
	}

	$label = sanitize_text_field($atts['label']);
	$class = sanitize_text_field($atts['class']);

	$url = add_query_arg(
		[
			'action' => self::ACTION,
			'id'     => $id,
			'token'  => wp_create_nonce('cag_download_' . $id),
		],
		admin_url('admin-post.php')
	);

	$classes = 'cag-download-button';

	if ($class) {
		$classes .= ' ' . $class;
	}

	$title = !empty($catalog['title']) ? $catalog['title'] : 'Catálogo';
	$thumbnail_html = '';

	if (!empty($catalog['thumbnail_name'])) {
		$thumbnail_url = CAG_Helpers::get_catalog_thumbnail_url($catalog['thumbnail_name']);

		if ($thumbnail_url) {
			$thumbnail_html = sprintf(
				'<div class="cag-catalog-card__thumb-wrap">
					<img src="%s" alt="%s" class="cag-catalog-card__thumb" loading="lazy" />
				</div>',
				esc_url($thumbnail_url),
				esc_attr($title)
			);
		}
	}

	return sprintf(
		'<div class="cag-catalog-card">
			%s
			<div class="cag-catalog-card__title">%s</div>
			<a href="%s" class="%s">%s</a>
		</div>',
		$thumbnail_html,
		esc_html($title),
		esc_url($url),
		esc_attr($classes),
		esc_html($label)
	);
}

	public function handle_download() {
		$id = isset($_GET['id']) ? absint($_GET['id']) : 0;
		$token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';

		if (!$id || !wp_verify_nonce($token, 'cag_download_' . $id)) {
			$this->deny(403, 'Link inválido.');
		}

		if (!CAG_Helpers::has_catalog_access()) {
			$this->deny(403, 'Você precisa preencher o formulário antes de baixar este catálogo.');
		}

		$catalog = CAG_Helpers::get_catalog_by_id($id);

		if (!$catalog) {
			$this->deny(404, 'Catálogo não encontrado.');
		}

		$file_path = CAG_Helpers::get_catalog_file_path($catalog['stored_name']);

		if (!file_exists($file_path) || !is_readable($file_path)) {
			$this->deny(404, 'Arquivo não encontrado.');
		}

		$this->stream_file($file_path, $catalog['original_name']);
	}

	protected function stream_file($file_path, $download_name) {
		if (ob_get_length()) {
			ob_end_clean();
		}

		nocache_headers();
		header('Content-Type: application/pdf');
		header('Content-Disposition: attachment; filename="' . basename($download_name) . '"');
		header('Content-Transfer-Encoding: binary');
		header('Content-Length: ' . filesize($file_path));
		header('X-Robots-Tag: noindex, nofollow, noarchive');

		readfile($file_path);
		exit;
	}

	protected function deny($status, $message) {
		status_header($status);
		wp_die(esc_html($message), 'Download protegido', ['response' => $status]);
	}
}
