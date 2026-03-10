<?php

if (!defined('ABSPATH')) {
	exit;
}

class CAG_Admin {
	public function init() {
		add_action('admin_menu', [$this, 'add_admin_menu']);
		add_action('admin_init', [$this, 'register_settings']);
	}

	public function add_admin_menu() {
		add_options_page(
			'Catálogo Access Gate',
			'Catálogo Access Gate',
			'manage_options',
			'catalog-access-gate',
			[$this, 'render_settings_page']
		);
	}

	public function register_settings() {
		register_setting(
			'cag_settings_group',
			CAG_Helpers::get_option_key(),
			[$this, 'sanitize_settings']
		);

		add_settings_section(
			'cag_main_section',
			'Configurações do plugin',
			function () {
				echo '<p>Defina o formulário do Elementor que libera acesso e a página protegida.</p>';
			},
			'catalog-access-gate'
		);

		add_settings_field(
			'form_name',
			'Nome do formulário no Elementor',
			[$this, 'render_form_name_field'],
			'catalog-access-gate',
			'cag_main_section'
		);

		add_settings_field(
			'download_page_id',
			'Página de downloads protegida',
			[$this, 'render_download_page_field'],
			'catalog-access-gate',
			'cag_main_section'
		);

		add_settings_field(
			'blocked_redirect_id',
			'Página para redirecionar quando bloqueado',
			[$this, 'render_blocked_redirect_field'],
			'catalog-access-gate',
			'cag_main_section'
		);

		add_settings_field(
			'form_page_id',
			'Página do formulário',
			[$this, 'render_form_page_field'],
			'catalog-access-gate',
			'cag_main_section'
		);

		add_settings_field(
			'cookie_days',
			'Validade do cookie (dias)',
			[$this, 'render_cookie_days_field'],
			'catalog-access-gate',
			'cag_main_section'
		);
	}

	public function sanitize_settings($input) {
		return [
			'form_name'           => isset($input['form_name']) ? sanitize_text_field($input['form_name']) : '',
			'download_page_id'    => isset($input['download_page_id']) ? absint($input['download_page_id']) : 0,
			'blocked_redirect_id' => isset($input['blocked_redirect_id']) ? absint($input['blocked_redirect_id']) : 0,
			'form_page_id'        => isset($input['form_page_id']) ? absint($input['form_page_id']) : 0,
			'cookie_days'         => isset($input['cookie_days']) ? max(1, absint($input['cookie_days'])) : 30,
		];
	}

	public function render_form_name_field() {
		$settings = CAG_Helpers::get_settings();
		$option_key = CAG_Helpers::get_option_key();
?>
		<input
			type="text"
			name="<?php echo esc_attr($option_key); ?>[form_name]"
			value="<?php echo esc_attr($settings['form_name']); ?>"
			class="regular-text"
			placeholder="Ex.: Download de Catálogo" />
		<p class="description">Use exatamente o nome configurado no widget Form do Elementor.</p>
	<?php
	}

	public function render_download_page_field() {
		$settings = CAG_Helpers::get_settings();

		wp_dropdown_pages([
			'name'              => CAG_Helpers::get_option_key() . '[download_page_id]',
			'selected'          => $settings['download_page_id'],
			'show_option_none'  => 'Selecione uma página',
			'option_none_value' => 0,
		]);
	}

	public function render_blocked_redirect_field() {
		$settings = CAG_Helpers::get_settings();

		wp_dropdown_pages([
			'name'              => CAG_Helpers::get_option_key() . '[blocked_redirect_id]',
			'selected'          => $settings['blocked_redirect_id'],
			'show_option_none'  => 'Selecione uma página',
			'option_none_value' => 0,
		]);
	?>
		<p class="description">Ex.: a própria página do formulário, landing page ou página de aviso.</p>
	<?php
	}

	public function render_form_page_field() {
		$settings = CAG_Helpers::get_settings();

		wp_dropdown_pages([
			'name'              => CAG_Helpers::get_option_key() . '[form_page_id]',
			'selected'          => isset($settings['form_page_id']) ? $settings['form_page_id'] : 0,
			'show_option_none'  => 'Selecione uma página',
			'option_none_value' => 0,
		]);
	?>
		<p class="description">Página onde está o formulário que libera o acesso aos catálogos.</p>
	<?php
	}

	public function render_cookie_days_field() {
		$settings = CAG_Helpers::get_settings();
		$option_key = CAG_Helpers::get_option_key();
	?>
		<input
			type="number"
			min="1"
			name="<?php echo esc_attr($option_key); ?>[cookie_days]"
			value="<?php echo esc_attr($settings['cookie_days']); ?>"
			class="small-text" />
	<?php
	}

	public function render_settings_page() {
		$tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'settings';
	?>
		<div class="wrap">
			<h1>Catálogo Access Gate</h1>

			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url(admin_url('options-general.php?page=catalog-access-gate&tab=settings')); ?>" class="nav-tab <?php echo $tab === 'settings' ? 'nav-tab-active' : ''; ?>">
					Configurações
				</a>
				<a href="<?php echo esc_url(admin_url('options-general.php?page=catalog-access-gate&tab=catalogs')); ?>" class="nav-tab <?php echo $tab === 'catalogs' ? 'nav-tab-active' : ''; ?>">
					Catálogos
				</a>
			</h2>

			<?php $this->render_admin_notices(); ?>

			<?php if ($tab === 'catalogs') : ?>
				<?php $this->render_catalogs_tab(); ?>
			<?php else : ?>
				<form method="post" action="options.php">
					<?php
					settings_fields('cag_settings_group');
					do_settings_sections('catalog-access-gate');
					submit_button();
					?>
				</form>

				<hr>

				<h2>Como configurar no Elementor</h2>
				<ol>
					<li>No widget Form, defina um nome para o formulário.</li>
					<li>Use esse mesmo nome no campo "Nome do formulário no Elementor".</li>
					<li>Na ação após envio do Elementor, configure <strong>Redirect</strong> para a página de downloads.</li>
					<li>Salve as configurações do plugin.</li>
				</ol>
			<?php endif; ?>
		</div>
	<?php
	}

	protected function render_admin_notices() {
		if (empty($_GET['cag_message'])) {
			return;
		}

		$message_code = sanitize_key($_GET['cag_message']);
		$message = '';
		$class = 'updated';

		switch ($message_code) {
			case 'uploaded':
				$message = 'Catálogo enviado com sucesso.';
				break;
			case 'deleted':
				$message = 'Catálogo excluído com sucesso.';
				break;
			case 'no_file':
				$message = 'Selecione um arquivo para enviar.';
				$class = 'error';
				break;
			case 'invalid_type':
				$message = 'Tipo de arquivo inválido. Envie apenas PDF.';
				$class = 'error';
				break;
			case 'upload_error':
				$message = 'Erro ao enviar o arquivo.';
				$class = 'error';
				break;
			case 'invalid_request':
				$message = 'Requisição inválida.';
				$class = 'error';
				break;
			case 'uploaded_no_thumb':
				$message = 'Catálogo enviado com sucesso, mas a thumbnail não pôde ser gerada. Verifique se o servidor possui Imagick/Ghostscript.';
				$class = 'warning';
				break;
		}

		if (!$message) {
			return;
		}
	?>
		<div class="notice <?php echo esc_attr($class); ?> is-dismissible">
			<p><?php echo esc_html($message); ?></p>
		</div>
	<?php
	}

	protected function render_catalogs_tab() {
		$catalogs = CAG_Helpers::get_catalogs();
	?>
		<h2>Catálogos protegidos</h2>

		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
			<?php wp_nonce_field('cag_upload_catalog'); ?>
			<input type="hidden" name="action" value="cag_upload_catalog" />

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="cag_catalog_title">Título</label>
					</th>
					<td>
						<input type="text" name="cag_catalog_title" id="cag_catalog_title" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="cag_catalog_file">Arquivo PDF</label>
					</th>
					<td>
						<input type="file" name="cag_catalog_file" id="cag_catalog_file" accept=".pdf,application/pdf" required />
					</td>
				</tr>
			</table>

			<?php submit_button('Enviar catálogo'); ?>
		</form>

		<hr>

		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width: 80px;">ID</th>
					<th>Título</th>
					<th>Arquivo original</th>
					<th>Shortcode</th>
					<th style="width: 120px;">Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($catalogs)) : ?>
					<tr>
						<td colspan="5">Nenhum catálogo cadastrado.</td>
					</tr>
				<?php else : ?>
					<?php foreach ($catalogs as $catalog) : ?>
						<tr>
							<td><?php echo esc_html($catalog['id']); ?></td>
							<td><?php echo esc_html($catalog['title']); ?></td>
							<td><?php echo esc_html($catalog['original_name']); ?></td>
							<td>
								<code><?php echo esc_html(CAG_Helpers::generate_shortcode($catalog['id'])); ?></code>
							</td>
							<td>
								<a
									href="<?php echo esc_url(wp_nonce_url(
												add_query_arg(
													[
														'action' => 'cag_delete_catalog',
														'id'     => $catalog['id'],
													],
													admin_url('admin-post.php')
												),
												'cag_delete_catalog'
											)); ?>"
									onclick="return confirm('Deseja excluir este catálogo?');">
									Excluir
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
<?php
	}
}
