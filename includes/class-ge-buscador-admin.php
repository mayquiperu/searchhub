<?php
defined( 'ABSPATH' ) || exit;

/**
 * Página de administración de SearchHub (menú en wp-admin).
 *
 * Pestañas:
 *  - General: tipo de búsqueda, tamaño del buscador y comportamiento.
 *  - Estado: versión, autor, actualizaciones y shortcodes.
 *
 * Las opciones se guardan en la opción "searchhub_settings" y las usa
 * GE_Buscador_Settings (includes/class-ge-buscador-settings.php).
 */
class GE_Buscador_Admin {

	const OPTION = 'searchhub_settings';
	const NONCE  = 'searchhub_save';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_searchhub_save', array( __CLASS__, 'save' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'SearchHub', 'searchhub' ),
			__( 'SearchHub', 'searchhub' ),
			'manage_options',
			'searchhub',
			array( __CLASS__, 'render' ),
			'dashicons-search',
			58
		);
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_searchhub' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'searchhub-admin', GE_BUSCADOR_URL . 'assets/css/admin.css', array(), GE_BUSCADOR_VERSION );
		wp_enqueue_script( 'searchhub-admin', GE_BUSCADOR_URL . 'assets/js/admin.js', array(), GE_BUSCADOR_VERSION, true );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sin permisos.', 'searchhub' ) );
		}

		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$tabs = array(
			'general' => __( 'General', 'searchhub' ),
			'estado'  => __( 'Estado', 'searchhub' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'general';
		}

		$repo = get_file_data( GE_BUSCADOR_FILE, array( 'repo' => 'SearchHub Repo' ), false );
		$repo = ! empty( $repo['repo'] ) ? trim( $repo['repo'] ) : '';
		$s    = GE_Buscador_Settings::get();
		?>
		<div class="wrap sh-admin-wrap">

			<header class="sh-hero">
				<div class="sh-hero-top">
					<div class="sh-hero-brand">
						<span class="sh-hero-logo">
							<img src="<?php echo esc_url( GE_BUSCADOR_URL . 'assets/img/searchhub-logo.png' ); ?>" alt="SearchHub" />
						</span>
						<h1>SearchHub</h1>
					</div>
					<span class="sh-hero-version">
						v<?php echo esc_html( GE_BUSCADOR_VERSION ); ?> · <?php esc_html_e( 'creado por', 'searchhub' ); ?> <strong>mayquiperu</strong>
					</span>
				</div>
				<p class="sh-hero-lead">
					<?php esc_html_e( 'Buscador de productos y páginas: tipos de contenido, tamaño y comportamiento. Todo configurable.', 'searchhub' ); ?>
				</p>
			</header>

			<?php if ( isset( $_GET['sh_saved'] ) ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Configuración guardada.', 'searchhub' ); ?></p></div>
			<?php endif; ?>

			<nav class="sh-tabs">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="sh-tab<?php echo $slug === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'searchhub', 'tab' => $slug ), admin_url( 'admin.php' ) ) ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'estado' === $tab ) {
				self::tab_estado( $repo );
			} else {
				self::tab_general( $s );
			}
			?>

			<footer class="sh-footer">
				<span class="sh-footer-by"><?php esc_html_e( 'by mayquiperu', 'searchhub' ); ?></span>
				<span class="sh-footer-version">v<?php echo esc_html( GE_BUSCADOR_VERSION ); ?></span>
			</footer>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Pestaña General                                                    */
	/* ------------------------------------------------------------------ */

	private static function tab_general( $s ) {
		$types = array(
			'productos' => array(
				'label' => __( 'Productos', 'searchhub' ),
				'desc'  => __( 'Productos de WooCommerce.', 'searchhub' ),
			),
			'paginas'   => array(
				'label' => __( 'Páginas', 'searchhub' ),
				'desc'  => __( 'Páginas del sitio (incluye contenido de Elementor).', 'searchhub' ),
			),
			'entradas'  => array(
				'label' => __( 'Entradas', 'searchhub' ),
				'desc'  => __( 'Entradas del blog (posts).', 'searchhub' ),
			),
		);

		// Colegios es un extra: solo si existe el plugin Feria Escolar.
		$feria_activa = class_exists( 'Feria_DB' );
		if ( $feria_activa ) {
			$types = array_merge(
				array(
					'colegios' => array(
						'label' => __( 'Colegios', 'searchhub' ),
						'desc'  => __( 'Colegios de la feria virtual (tabla propia).', 'searchhub' ),
					),
				),
				$types
			);
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sh-form">
			<input type="hidden" name="action" value="searchhub_save" />
			<?php wp_nonce_field( self::NONCE ); ?>

			<section class="sh-card">
				<h3><?php esc_html_e( 'Tipo de Búsqueda', 'searchhub' ); ?></h3>
				<p class="sh-muted"><?php esc_html_e( 'Elige en qué contenido puede buscar el buscador. Lo que desactives no aparecerá en los resultados ni como opción.', 'searchhub' ); ?></p>
				<div class="sh-types">
					<?php foreach ( $types as $slug => $data ) : ?>
						<label class="sh-type">
							<input type="checkbox" name="sh_types[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $s['types'], true ) ); ?> />
							<span>
								<strong><?php echo esc_html( $data['label'] ); ?></strong>
								<small><?php echo esc_html( $data['desc'] ); ?></small>
							</span>
						</label>
					<?php endforeach; ?>
				</div>

				<?php if ( ! $feria_activa ) : ?>
					<p class="sh-muted" style="margin-top:12px;">
						<?php esc_html_e( 'El buscador funciona con productos, páginas y entradas de cualquier WordPress. Si algún día instalas el plugin Feria Escolar, aparecerá también la opción "Colegios".', 'searchhub' ); ?>
					</p>
				<?php endif; ?>

				<p style="margin-top:16px;">
					<label for="sh-pages"><?php esc_html_e( 'Páginas específicas (opcional)', 'searchhub' ); ?></label>
					<input type="text" id="sh-pages" name="sh_pages" value="<?php echo esc_attr( $s['pages'] ); ?>" placeholder="<?php esc_attr_e( 'IDs o slugs separados por coma, ej: 12, 34, contacto', 'searchhub' ); ?>" />
					<small class="sh-muted"><?php esc_html_e( 'Si lo dejas vacío, se busca en todas las páginas. Si escribes IDs o slugs, la búsqueda de páginas se limita a esas.', 'searchhub' ); ?></small>
				</p>
			</section>

			<section class="sh-card">
				<h3><?php esc_html_e( 'Tamaño del Buscador', 'searchhub' ); ?></h3>
				<p class="sh-muted"><?php esc_html_e( 'Controla el ancho de la caja de búsqueda en el frontend.', 'searchhub' ); ?></p>
				<div class="sh-inline">
					<label for="sh-size" style="margin:0;"><?php esc_html_e( 'Tamaño', 'searchhub' ); ?></label>
					<select id="sh-size" name="sh_size">
						<option value="small" <?php selected( $s['size'], 'small' ); ?>><?php esc_html_e( 'Pequeño', 'searchhub' ); ?></option>
						<option value="medium" <?php selected( $s['size'], 'medium' ); ?>><?php esc_html_e( 'Mediano', 'searchhub' ); ?></option>
						<option value="large" <?php selected( $s['size'], 'large' ); ?>><?php esc_html_e( 'Grande', 'searchhub' ); ?></option>
						<option value="full" <?php selected( $s['size'], 'full' ); ?>><?php esc_html_e( 'Ancho completo', 'searchhub' ); ?></option>
						<option value="custom" <?php selected( $s['size'], 'custom' ); ?>><?php esc_html_e( 'Personalizado (px)', 'searchhub' ); ?></option>
					</select>
				</div>
				<p class="sh-conditional" id="sh-custom-width-wrap" <?php echo 'custom' === $s['size'] ? '' : 'hidden'; ?>>
					<label for="sh-custom-width"><?php esc_html_e( 'Ancho personalizado (px)', 'searchhub' ); ?></label>
					<input type="number" id="sh-custom-width" name="sh_custom_width" min="160" max="2000" step="10" value="<?php echo esc_attr( $s['custom_width'] ); ?>" />
				</p>
			</section>

			<section class="sh-card">
				<h3><?php esc_html_e( 'Comportamiento', 'searchhub' ); ?></h3>
				<label class="sh-check">
					<input type="checkbox" id="sh-exact" name="sh_exact" value="1" <?php checked( ! empty( $s['exact'] ) ); ?> />
					<span>
						<strong><?php esc_html_e( '¿Buscamos solo coincidencias exactas?', 'searchhub' ); ?></strong>
						<small><?php esc_html_e( 'Al activarlo puedes elegir cómo debe coincidir la frase con el contenido.', 'searchhub' ); ?></small>
					</span>
				</label>

				<div class="sh-conditional" id="sh-exact-mode-wrap" <?php echo ! empty( $s['exact'] ) ? '' : 'hidden'; ?>>
					<label for="sh-exact-mode"><?php esc_html_e( 'Modo de coincidencia', 'searchhub' ); ?></label>
					<select id="sh-exact-mode" name="sh_exact_mode">
						<option value="anywhere" <?php selected( $s['exact_mode'], 'anywhere' ); ?>><?php esc_html_e( 'En cualquier parte', 'searchhub' ); ?></option>
						<option value="starts" <?php selected( $s['exact_mode'], 'starts' ); ?>><?php esc_html_e( 'Empieza con la frase', 'searchhub' ); ?></option>
						<option value="ends" <?php selected( $s['exact_mode'], 'ends' ); ?>><?php esc_html_e( 'Finaliza con la frase', 'searchhub' ); ?></option>
						<option value="exact" <?php selected( $s['exact_mode'], 'exact' ); ?>><?php esc_html_e( 'Coincidencia exacta', 'searchhub' ); ?></option>
					</select>
					<small class="sh-muted"><?php esc_html_e( 'Se aplica al título y al contenido de productos, páginas y entradas, y al nombre de los colegios.', 'searchhub' ); ?></small>
				</div>
			</section>

			<p>
				<button type="submit" class="sh-btn sh-btn-primary"><?php esc_html_e( 'Guardar configuración', 'searchhub' ); ?></button>
			</p>
		</form>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Pestaña Estado                                                     */
	/* ------------------------------------------------------------------ */

	private static function tab_estado( $repo ) {
		$results_page = (int) get_option( 'ge_buscador_resultados_page', 0 );
		?>
		<section class="sh-card">
			<h3><?php esc_html_e( 'Estado', 'searchhub' ); ?></h3>
			<table class="sh-status">
				<tr><th><?php esc_html_e( 'Versión', 'searchhub' ); ?></th><td><?php echo esc_html( GE_BUSCADOR_VERSION ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Realizado por', 'searchhub' ); ?></th><td>mayquiperu</td></tr>
				<tr>
					<th><?php esc_html_e( 'Actualizaciones', 'searchhub' ); ?></th>
					<td>
						<?php if ( $repo ) : ?>
							<?php
							/* translators: %s: repositorio de GitHub */
							printf( esc_html__( 'GitHub (%s)', 'searchhub' ), '<code>' . esc_html( $repo ) . '</code>' );
							?>
						<?php else : ?>
							<?php esc_html_e( 'Desactivadas', 'searchhub' ); ?>
						<?php endif; ?>
					</td>
				</tr>
				<tr><th><?php esc_html_e( 'Shortcode (buscador)', 'searchhub' ); ?></th><td><code>[searchhub]</code></td></tr>
				<tr><th><?php esc_html_e( 'Shortcode (resultados)', 'searchhub' ); ?></th><td><code>[searchhub_resultados]</code></td></tr>
				<tr><th><?php esc_html_e( 'Shortcode (icono)', 'searchhub' ); ?></th><td><code>[searchhub_icono]</code></td></tr>
				<?php if ( $results_page && get_post( $results_page ) ) : ?>
					<tr>
						<th><?php esc_html_e( 'Página de resultados', 'searchhub' ); ?></th>
						<td><a href="<?php echo esc_url( get_permalink( $results_page ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $results_page ) ); ?></a></td>
					</tr>
				<?php endif; ?>
			</table>
		</section>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Guardado                                                           */
	/* ------------------------------------------------------------------ */

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sin permisos.', 'searchhub' ) );
		}
		check_admin_referer( self::NONCE );

		$types = isset( $_POST['sh_types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['sh_types'] ) ) : array();
		$types = array_values( array_intersect( $types, array( 'colegios', 'productos', 'paginas', 'entradas' ) ) );

		// Si no existe Feria Escolar, no tiene sentido guardar "colegios".
		if ( ! class_exists( 'Feria_DB' ) ) {
			$types = array_values( array_diff( $types, array( 'colegios' ) ) );
		}
		if ( empty( $types ) ) {
			$types = array( 'productos', 'paginas' ); // Nunca dejar el buscador sin contenido.
		}

		$size = isset( $_POST['sh_size'] ) ? sanitize_key( wp_unslash( $_POST['sh_size'] ) ) : 'medium';
		if ( ! in_array( $size, array( 'small', 'medium', 'large', 'full', 'custom' ), true ) ) {
			$size = 'medium';
		}

		$mode = isset( $_POST['sh_exact_mode'] ) ? sanitize_key( wp_unslash( $_POST['sh_exact_mode'] ) ) : 'anywhere';
		if ( ! in_array( $mode, array( 'anywhere', 'starts', 'ends', 'exact' ), true ) ) {
			$mode = 'anywhere';
		}

		$settings = array(
			'types'        => $types,
			'pages'        => isset( $_POST['sh_pages'] ) ? sanitize_text_field( wp_unslash( $_POST['sh_pages'] ) ) : '',
			'size'         => $size,
			'custom_width' => isset( $_POST['sh_custom_width'] ) ? absint( $_POST['sh_custom_width'] ) : 600,
			'exact'        => empty( $_POST['sh_exact'] ) ? 0 : 1,
			'exact_mode'   => $mode,
		);

		update_option( self::OPTION, $settings );

		wp_safe_redirect( add_query_arg( array( 'page' => 'searchhub', 'tab' => 'general', 'sh_saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}
}

GE_Buscador_Admin::init();
