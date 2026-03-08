<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Catalog_Manager {
	public function init() {
		add_action('admin_post_cag_upload_catalog', [$this, 'handle_upload']);
		add_action('admin_post_cag_delete_catalog', [$this, 'handle_delete']);
	}

	public function handle_upload() {
		if (!current_user_can('manage_options')) {
			wp_die('Acesso negado.');
		}

		check_admin_referer('cag_upload_catalog');

		if (empty($_FILES['cag_catalog_file']) || empty($_FILES['cag_catalog_file']['name'])) {
			$this->redirect_admin(['cag_message' => 'no_file']);
		}

		$title = isset($_POST['cag_catalog_title'])
			? CAG_Helpers::sanitize_catalog_title(wp_unslash($_POST['cag_catalog_title']))
			: '';

		$file = $_FILES['cag_catalog_file'];

		if (!empty($file['error']) && (int) $file['error'] !== UPLOAD_ERR_OK) {
			$this->redirect_admin(['cag_message' => 'upload_error']);
		}

		$original_name = CAG_Helpers::sanitize_original_filename($file['name']);
		$extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

		if ($extension !== 'pdf') {
			$this->redirect_admin(['cag_message' => 'invalid_type']);
		}

		$filetype = wp_check_filetype_and_ext($file['tmp_name'], $original_name);

		if (empty($filetype['ext']) || $filetype['ext'] !== 'pdf') {
			$this->redirect_admin(['cag_message' => 'invalid_type']);
		}

		CAG_Installer::ensure_protected_directory();

		$stored_name = CAG_Helpers::generate_stored_filename($original_name);
		$target_path = CAG_Helpers::get_catalog_file_path($stored_name);

		if (!move_uploaded_file($file['tmp_name'], $target_path)) {
			$this->redirect_admin(['cag_message' => 'upload_error']);
		}

		$thumbnail_name = $this->generate_thumbnail_filename($stored_name);
		$thumbnail_path = CAG_Helpers::get_catalog_file_path($thumbnail_name);
		$thumbnail_generated = $this->generate_pdf_thumbnail($target_path, $thumbnail_path);

		$catalogs = CAG_Helpers::get_catalogs();
		$id = CAG_Helpers::get_next_catalog_id();

		$catalogs[] = [
			'id'              => $id,
			'title'           => $title ?: pathinfo($original_name, PATHINFO_FILENAME),
			'original_name'   => $original_name,
			'stored_name'     => $stored_name,
			'thumbnail_name'  => $thumbnail_generated ? $thumbnail_name : '',
			'created_at'      => current_time('mysql'),
		];

		CAG_Helpers::save_catalogs($catalogs);

		$this->redirect_admin([
			'cag_message' => $thumbnail_generated ? 'uploaded' : 'uploaded_no_thumb',
		]);
	}

	public function handle_delete() {
		if (!current_user_can('manage_options')) {
			wp_die('Acesso negado.');
		}

		check_admin_referer('cag_delete_catalog');

		$id = isset($_GET['id']) ? absint($_GET['id']) : 0;

		if (!$id) {
			$this->redirect_admin(['cag_message' => 'invalid_request']);
		}

		$catalogs = CAG_Helpers::get_catalogs();
		$updated_catalogs = [];

		foreach ($catalogs as $catalog) {
			if ((int) $catalog['id'] === $id) {
				$file_path = CAG_Helpers::get_catalog_file_path($catalog['stored_name']);

				if (file_exists($file_path)) {
					@unlink($file_path);
				}

				if (!empty($catalog['thumbnail_name'])) {
					$thumbnail_path = CAG_Helpers::get_catalog_file_path($catalog['thumbnail_name']);

					if (file_exists($thumbnail_path)) {
						@unlink($thumbnail_path);
					}
				}

				continue;
			}

			$updated_catalogs[] = $catalog;
		}

		CAG_Helpers::save_catalogs($updated_catalogs);

		$this->redirect_admin(['cag_message' => 'deleted']);
	}

	protected function redirect_admin($args = []) {
		$url = add_query_arg(
			$args,
			admin_url('options-general.php?page=catalog-access-gate&tab=catalogs')
		);

		wp_safe_redirect($url);
		exit;
	}

	private function generate_thumbnail_filename($stored_name) {
		$extension = strtolower(pathinfo($stored_name, PATHINFO_EXTENSION));
		$basename = pathinfo($stored_name, PATHINFO_FILENAME);

		if ($extension) {
			return $basename . '-thumb.jpg';
		}

		return $stored_name . '-thumb.jpg';
	}

private function generate_pdf_thumbnail($pdf_path, $thumb_path) {
	if (!extension_loaded('imagick') || !class_exists('Imagick')) {
		error_log('CAG thumbnail: Imagick não está disponível.');
		return false;
	}

	try {
		$imagick = new Imagick();
		$imagick->setResolution(150, 150);
		$imagick->readImage($pdf_path . '[0]');
		$imagick->setImageFormat('jpg');
		$imagick->setImageCompressionQuality(90);
		$imagick->setImageBackgroundColor('white');

		if (method_exists($imagick, 'setImageAlphaChannel') && defined('Imagick::ALPHACHANNEL_REMOVE')) {
			$imagick->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
		}

		$imagick = $imagick->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
		$imagick->thumbnailImage(400, 0, true);

		$written = $imagick->writeImage($thumb_path);

		$imagick->clear();
		$imagick->destroy();

		if (!$written) {
			error_log('CAG thumbnail: writeImage retornou false.');
		}

		return (bool) $written;
	} catch (Exception $e) {
		error_log('CAG thumbnail error: ' . $e->getMessage());
		return false;
	}
}
}