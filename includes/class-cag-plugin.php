<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Plugin {
	public function init() {
		$admin = new CAG_Admin();
		$elementor = new CAG_Elementor();
		$access_control = new CAG_Access_Control();
		$downloads = new CAG_Downloads();
		$catalog_manager = new CAG_Catalog_Manager();

		$admin->init();
		$elementor->init();
		$access_control->init();
		$downloads->init();
		$catalog_manager->init();

		add_action('wp_enqueue_scripts', [$this, 'enqueue_styles']);
	}

	public function enqueue_styles() {
		wp_enqueue_style(
			'cag-style',
			CAG_PLUGIN_URL . 'assets/cag-style.css',
			[],
			'1.0.0'
		);
	}
}
