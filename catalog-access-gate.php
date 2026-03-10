<?php
/**
 * Plugin Name: Catálogo Access Gate
 * Description: Controla o acesso a catálogos protegidos após envio de formulário do Elementor Pro.
 * Version: 2.0.1
 * Author: 3X Web
 * License: GPL2+
 */

if (!defined('ABSPATH')) {
	exit;
}

define('CAG_PLUGIN_FILE', __FILE__);
define('CAG_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CAG_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once CAG_PLUGIN_PATH . 'includes/class-cag-helpers.php';
require_once CAG_PLUGIN_PATH . 'includes/class-cag-installer.php';
require_once CAG_PLUGIN_PATH . 'includes/class-cag-plugin.php';
require_once CAG_PLUGIN_PATH . 'includes/class-cag-admin.php';
require_once CAG_PLUGIN_PATH . 'includes/class-cag-elementor.php';
require_once CAG_PLUGIN_PATH . 'includes/class-cag-access-control.php';
require_once CAG_PLUGIN_PATH . 'includes/class-cag-downloads.php';
require_once CAG_PLUGIN_PATH . 'includes/class-cag-catalog-manager.php';

register_activation_hook(__FILE__, ['CAG_Installer', 'activate']);

function cag_init_plugin() {
	$plugin = new CAG_Plugin();
	$plugin->init();
}

cag_init_plugin();