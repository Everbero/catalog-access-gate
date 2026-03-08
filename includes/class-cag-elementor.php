<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Elementor {
	public function init() {
		add_action('elementor_pro/forms/new_record', [$this, 'handle_form_submission'], 10, 2);
	}

	public function handle_form_submission($record, $handler) {
		$settings = CAG_Helpers::get_settings();

		if (empty($settings['form_name'])) {
			return;
		}

		$form_name = (string) $record->get_form_settings('form_name');
		$configured_form_name = (string) $settings['form_name'];

		if (trim($form_name) !== trim($configured_form_name)) {
			return;
		}

		$cookie_days = !empty($settings['cookie_days']) ? absint($settings['cookie_days']) : 30;
		$expires = time() + ($cookie_days * DAY_IN_SECONDS);
		$cookie_name = CAG_Helpers::get_cookie_name();
		$cookie_value = wp_hash($configured_form_name . '|' . $expires . '|' . wp_salt());

		if (headers_sent($file, $line)) {
			error_log('CAG: headers already sent in ' . $file . ':' . $line);
			return;
		}

		$domain = wp_parse_url(home_url(), PHP_URL_HOST);
		$secure = is_ssl();

		$options = [
			'expires'  => $expires,
			'path'     => '/',
			'secure'   => $secure,
			'httponly' => true,
			'samesite' => 'Lax',
		];

		// Tenta com domain definido
		if (!empty($domain) && $domain !== 'localhost') {
			$options['domain'] = $domain;
		}

		$cookie_set = setcookie($cookie_name, $cookie_value, $options);

		// fallback sem domain, caso o navegador rejeite por host/www/subdomínio
		if (!$cookie_set) {
			$fallback_options = [
				'expires'  => $expires,
				'path'     => '/',
				'secure'   => $secure,
				'httponly' => true,
				'samesite' => 'Lax',
			];

			$cookie_set = setcookie($cookie_name, $cookie_value, $fallback_options);
		}

		if ($cookie_set) {
			$_COOKIE[$cookie_name] = $cookie_value;
			error_log('CAG: cookie created successfully for form "' . $form_name . '"');
		} else {
			error_log('CAG: failed to create cookie for form "' . $form_name . '"');
		}
	}
}