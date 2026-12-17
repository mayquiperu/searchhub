<?php
/**
 * Plugin Name:       SearchHub
 * Plugin URI:        https://github.com/mayquiperu/ge-buscador
 * Description:       Buscador para Elementor y shortcodes: colegios de la feria virtual, productos de WooCommerce y páginas. Incluye página de resultados, icono de búsqueda y widgets 100% configurables.
 * Version:           1.5.0
 * Author:            mayquiperu
 * Author URI:        https://mayquiperu.com
 * Text Domain:       searchhub
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * SearchHub Repo:    mayquiperu/ge-buscador
 */

defined( 'ABSPATH' ) || exit;

define( 'GE_BUSCADOR_VERSION', '1.5.0' );
define( 'GE_BUSCADOR_FILE', __FILE__ );
define( 'GE_BUSCADOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'GE_BUSCADOR_URL', plugin_dir_url( __FILE__ ) );

require_once GE_BUSCADOR_PATH . 'includes/class-ge-buscador-updater.php';
require_once GE_BUSCADOR_PATH . 'includes/class-ge-buscador-settings.php';
require_once GE_BUSCADOR_PATH . 'includes/class-ge-buscador-admin.php';

final class GE_Buscador {

	const VERSION = GE_BUSCADOR_VERSION;

	const TIPOS = array( 'colegios', 'productos', 'paginas', 'entradas', 'todo' );

	private static $css_impreso = false;

	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'categoria' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'registrar_widget' ) );
		add_action( 'admin_init', array( __CLASS__, 'quizas_crear_pagina' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GE_BUSCADOR_FILE ), array( __CLASS__, 'action_links' ) );
		add_shortcode( 'ge_buscador', array( __CLASS__, 'shortcode_buscador' ) );
		add_shortcode( 'ge_buscador_resultados', array( __CLASS__, 'shortcode_resultados' ) );
		// Alias con el nuevo nombre.
		add_shortcode( 'searchhub', array( __CLASS__, 'shortcode_buscador' ) );
		add_shortcode( 'searchhub_resultados', array( __CLASS__, 'shortcode_resultados' ) );
		// Icono de búsqueda que enlaza a la página de resultados.
		add_shortcode( 'searchhub_icono', array( __CLASS__, 'shortcode_icono' ) );
		add_shortcode( 'ge_buscador_icono', array( __CLASS__, 'shortcode_icono' ) );
	}

	/**
	 * Enlace directo a la página de resultados desde la lista de plugins.
	 */
	public static function action_links( $links ) {
		$pagina = (int) get_option( 'ge_buscador_resultados_page', 0 );
		if ( $pagina && get_permalink( $pagina ) ) {
			$links['ge_resultados'] = '<a href="' . esc_url( get_permalink( $pagina ) ) . '">'
				. esc_html__( 'Página de resultados', 'searchhub' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Si la página de resultados aún no existe (por ejemplo al actualizar
	 * desde una versión anterior), la crea al entrar al escritorio.
	 */
	public static function quizas_crear_pagina() {
		if ( ! get_option( 'ge_buscador_resultados_page' ) ) {
			self::activar();
		}
	}

	/**
	 * Al activar, crea una página de resultados con el shortcode (si no existe).
	 */
	public static function activar() {
		$actual = (int) get_option( 'ge_buscador_resultados_page', 0 );
		if ( $actual && 'page' === get_post_type( $actual ) && 'trash' !== get_post_status( $actual ) ) {
			return;
		}

		global $wpdb;
		$like_new = '%' . $wpdb->esc_like( '[searchhub_resultados' ) . '%';
		$like_old = '%' . $wpdb->esc_like( '[ge_buscador_resultados' ) . '%';
		$existe = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status IN ('publish','draft','private') AND (post_content LIKE %s OR post_content LIKE %s) ORDER BY ID ASC LIMIT 1",
				$like_new,
				$like_old
			)
		);

		if ( $existe ) {
			update_option( 'ge_buscador_resultados_page', $existe );
			return;
		}

		$pagina_id = wp_insert_post(
			array(
				'post_title'   => __( 'Resultados de búsqueda', 'searchhub' ),
				'post_name'    => 'resultados-de-busqueda',
				'post_content' => '[searchhub_resultados]',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);

		if ( $pagina_id && ! is_wp_error( $pagina_id ) ) {
			update_option( 'ge_buscador_resultados_page', (int) $pagina_id );
		}
	}

	public static function categoria( $elements_manager ) {
		$elements_manager->add_category(
			'grupo-eureka',
			array(
				'title' => __( 'Grupo Eureka', 'searchhub' ),
				'icon'  => 'eicon-search',
			)
		);
	}

	public static function registrar_widget( $widgets_manager ) {
		require_once GE_BUSCADOR_PATH . 'class-ge-buscador-widget.php';
		$widgets_manager->register( new GE_Buscador_Widget() );

		require_once GE_BUSCADOR_PATH . 'class-ge-buscador-icono-widget.php';
		$widgets_manager->register( new GE_Buscador_Icono_Widget() );
	}

	/* ---------------------------------------------------------------------
	 * Consultas
	 * ------------------------------------------------------------------ */

	public static function feria_url() {
		if ( class_exists( 'Feria_Frontend' ) ) {
			return Feria_Frontend::page_url();
		}
		return home_url( '/feriasvirtuales/' );
	}

	/**
	 * Si la búsqueda coincide con un solo colegio, devuelve la URL de su feria.
	 */
	public static function colegio_unico_url( $q ) {
		if ( '' === $q ) {
			return '';
		}
		$coincidencias = self::colegios( $q, 2 );
		if ( 1 === count( $coincidencias ) ) {
			return add_query_arg( 'colegio', $coincidencias[0]->slug, self::feria_url() );
		}
		return '';
	}

	/**
	 * Indica si el formulario pidió ir directo al colegio único.
	 */
	private static function directo_pedido() {
		if ( ! isset( $_GET['ge_directo'] ) || ! is_string( $_GET['ge_directo'] ) ) {
			return false;
		}
		return '1' === sanitize_text_field( wp_unslash( $_GET['ge_directo'] ) );
	}

	/**
	 * Colegios de la feria (tabla propia del plugin feria-escolar).
	 */
	public static function colegios( $q, $limit = 50 ) {
		global $wpdb;

		if ( ! class_exists( 'Feria_DB' ) || ! GE_Buscador_Settings::allows( 'colegios' ) ) {
			return array();
		}

		$tabla    = Feria_DB::table( 'colegios' );
		$paquetes = Feria_DB::table( 'paquetes' );
		$like     = GE_Buscador_Settings::like_pattern( $q );
		$empieza  = $wpdb->esc_like( $q ) . '%';

		$sql = $wpdb->prepare(
			"SELECT c.*,
				(SELECT COUNT(*) FROM {$paquetes} p WHERE p.colegio_id = c.id AND p.activo = 1) AS paquetes_activos
			 FROM {$tabla} c
			 WHERE c.activo = 1 AND c.nombre LIKE %s
			 ORDER BY (c.nombre LIKE %s) DESC, c.nombre ASC
			 LIMIT %d",
			$like,
			$empieza,
			(int) $limit
		);

		return $wpdb->get_results( $sql );
	}

	/**
	 * Productos publicados que coinciden con el término.
	 */
	public static function productos( $q, $limit = 12, $scope = null ) {
		if ( ! post_type_exists( 'product' ) || ! GE_Buscador_Settings::allows( 'productos' ) ) {
			return array();
		}

		$query_args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			's'                   => $q,
			'posts_per_page'      => (int) $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$query_args = self::apply_scope( $query_args, $scope );
		if ( false === $query_args ) {
			return array();
		}

		$filter = self::maybe_exact_filter( $q );
		$query  = new WP_Query( $query_args );
		self::remove_exact_filter( $filter );
		return $query->posts;
	}

	/**
	 * Entradas del blog que coinciden con el término.
	 */
	public static function entradas( $q, $limit = 12, $scope = null ) {
		if ( ! GE_Buscador_Settings::allows( 'entradas' ) ) {
			return array();
		}

		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			's'                   => $q,
			'posts_per_page'      => (int) $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$query_args = self::apply_scope( $query_args, $scope );
		if ( false === $query_args ) {
			return array();
		}

		$filter = self::maybe_exact_filter( $q );
		$query  = new WP_Query( $query_args );
		self::remove_exact_filter( $filter );
		return $query->posts;
	}

	/**
	 * Páginas publicadas que coinciden con el término.
	 *
	 * Elementor guarda el contenido en el meta `_elementor_data` (el
	 * post_content suele estar vacío), así que buscamos en ambos sitios.
	 */
	public static function paginas( $q, $limit = 12, $scope = null ) {
		if ( ! GE_Buscador_Settings::allows( 'paginas' ) ) {
			return array();
		}

		$limit    = (int) $limit;
		$page_ids = GE_Buscador_Settings::page_ids();

		// El panel puede limitar páginas globalmente; el widget puede limitarlas más.
		if ( $page_ids ) {
			if ( null === $scope ) {
				$scope = array( 'include' => $page_ids, 'exclude' => array() );
			} elseif ( null === $scope['include'] ) {
				$scope['include'] = $page_ids;
			} else {
				$scope['include'] = array_values( array_intersect( $scope['include'], $page_ids ) );
			}
		}

		$base = array(
			'post_type'           => 'page',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$base = self::apply_scope( $base, $scope );
		if ( false === $base ) {
			return array();
		}

		$filter = self::maybe_exact_filter( $q );
		$ids    = get_posts( array_merge( $base, array( 's' => $q ) ) );

		$ids_elementor = get_posts(
			array_merge(
				$base,
				array(
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'     => '_elementor_data',
							'value'   => $q,
							'compare' => 'LIKE',
						),
					),
				)
			)
		);

		self::remove_exact_filter( $filter );

		$ids = array_slice( array_values( array_unique( array_merge( $ids, $ids_elementor ) ) ), 0, $limit );

		if ( empty( $ids ) ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => $limit,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Filtros por contenido (incluir / excluir)
	 * ------------------------------------------------------------------ */

	/**
	 * Claves aceptadas en shortcodes y su equivalente en la URL del formulario.
	 */
	private static function filter_query_keys() {
		return array(
			'paginas_incluir'    => 'ge_pi',
			'paginas_excluir'    => 'ge_pe',
			'productos_incluir'  => 'ge_ri',
			'productos_excluir'  => 'ge_re',
			'entradas_incluir'   => 'ge_ei',
			'entradas_excluir'   => 'ge_ee',
			'categorias_incluir' => 'ge_ci',
			'categorias_excluir' => 'ge_ce',
		);
	}

	/**
	 * Normaliza los filtros recibidos desde Elementor o shortcode.
	 * include = null significa "sin límite"; include = array() significa
	 * "se pidió algo que no existe" y no debe devolver resultados.
	 */
	private static function normalize_filters( $args ) {
		$scope = array();
		$raw   = array();

		foreach ( self::filter_query_keys() as $key => $query_key ) {
			$value = isset( $args[ $key ] ) ? $args[ $key ] : '';
			$field = false !== strpos( $key, 'incluir' ) ? 'include' : 'exclude';

			// Categorías de producto: IDs o slugs de product_cat.
			if ( 0 === strpos( $key, 'categorias_' ) ) {
				if ( ! isset( $scope['productos'] ) ) {
					$scope['productos'] = array( 'include' => null, 'exclude' => array() );
				}
				$cat_key = 'include' === $field ? 'category_include' : 'category_exclude';
				$cat_ids = self::category_ids( $value );
				$scope['productos'][ $cat_key ] = 'include' === $field ? $cat_ids : ( null === $cat_ids ? array() : $cat_ids );
				$raw[ $key ] = implode( ',', self::filter_values( $value ) );
				continue;
			}

			$type = 0 === strpos( $key, 'paginas_' ) ? 'paginas' : ( 0 === strpos( $key, 'productos_' ) ? 'productos' : 'entradas' );
			if ( ! isset( $scope[ $type ] ) ) {
				$scope[ $type ] = array( 'include' => null, 'exclude' => array() );
			}

			$ids = self::filter_ids( $value, $type );
			if ( 'include' === $field ) {
				$scope[ $type ]['include'] = $ids;
			} else {
				$scope[ $type ]['exclude'] = null === $ids ? array() : $ids;
			}

			$raw[ $key ] = implode( ',', self::filter_values( $value ) );
		}

		return array( 'scope' => $scope, 'raw' => $raw );
	}

	/**
	 * Acepta arrays de Elementor o texto con IDs/SKUs/slugs separados por comas.
	 */
	private static function filter_values( $value ) {
		$values = array();
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				$values = array_merge( $values, self::filter_values( $item ) );
			}
			return array_values( array_unique( $values ) );
		}

		foreach ( preg_split( '/[\s,]+/', (string) $value ) as $item ) {
			$item = trim( sanitize_text_field( $item ) );
			if ( '' !== $item ) {
				$values[] = $item;
			}
		}
		return array_values( array_unique( $values ) );
	}

	/**
	 * Convierte IDs, SKUs o slugs a IDs válidos de cada tipo de contenido.
	 */
	private static function filter_ids( $value, $type ) {
		$values = self::filter_values( $value );
		if ( empty( $values ) ) {
			return null;
		}

		$ids = array();
		foreach ( $values as $item ) {
			$id = 0;
			if ( ctype_digit( $item ) ) {
				$id = (int) $item;
			} elseif ( 'productos' === $type && function_exists( 'wc_get_product_id_by_sku' ) ) {
				$id = (int) wc_get_product_id_by_sku( $item );
			} elseif ( 'productos' !== $type ) {
				$post_type = 'paginas' === $type ? 'page' : 'post';
				$post      = get_page_by_path( $item, OBJECT, $post_type );
				$id        = $post ? (int) $post->ID : 0;
			}

			if ( ! $id ) {
				continue;
			}

			// Validar que el ID corresponde al tipo correcto.
			if ( 'productos' === $type ) {
				if ( function_exists( 'wc_get_product' ) && wc_get_product( $id ) ) {
					$ids[] = $id;
				}
			} else {
				$expected = 'paginas' === $type ? 'page' : 'post';
				if ( get_post_type( $id ) === $expected ) {
					$ids[] = $id;
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Convierte IDs o slugs de categorías de producto a IDs de término.
	 * null = sin filtro; array vacío = se pidió algo inexistente.
	 */
	private static function category_ids( $value ) {
		$values = self::filter_values( $value );
		if ( empty( $values ) ) {
			return null;
		}

		$ids = array();
		foreach ( $values as $item ) {
			if ( ctype_digit( $item ) ) {
				$term = get_term( (int) $item, 'product_cat' );
			} else {
				$term = get_term_by( 'slug', $item, 'product_cat' );
			}
			if ( $term && ! is_wp_error( $term ) ) {
				$ids[] = (int) $term->term_id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Aplica include/exclude a WP_Query. false = no hay nada que buscar.
	 */
	private static function apply_scope( $query_args, $scope ) {
		if ( ! $scope ) {
			return $query_args;
		}

		if ( isset( $scope['include'] ) && is_array( $scope['include'] ) ) {
			if ( empty( $scope['include'] ) ) {
				return false;
			}
			$query_args['post__in'] = array_values( $scope['include'] );
		}
		if ( ! empty( $scope['exclude'] ) ) {
			$query_args['post__not_in'] = array_values( $scope['exclude'] );
		}

		// Categorías de producto (incluyen sus subcategorías).
		$tax_query = array();
		if ( isset( $scope['category_include'] ) && is_array( $scope['category_include'] ) ) {
			if ( empty( $scope['category_include'] ) ) {
				return false;
			}
			$tax_query[] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => $scope['category_include'],
				'operator'         => 'IN',
				'include_children' => true,
			);
		}
		if ( ! empty( $scope['category_exclude'] ) ) {
			$tax_query[] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => $scope['category_exclude'],
				'operator'         => 'NOT IN',
				'include_children' => true,
			);
		}
		if ( $tax_query ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return $query_args;
	}

	/**
	 * En una página de resultados separada, recupera los filtros que el
	 * formulario envió por GET. Los atributos explícitos del shortcode ganan.
	 */
	private static function filters_from_request( $atts ) {
		foreach ( self::filter_query_keys() as $key => $query_key ) {
			if ( ! empty( $atts[ $key ] ) || ! isset( $_GET[ $query_key ] ) ) {
				continue;
			}
			$value = wp_unslash( $_GET[ $query_key ] );
			if ( is_array( $value ) ) {
				$atts[ $key ] = array_map( 'sanitize_text_field', $value );
			} else {
				$atts[ $key ] = sanitize_text_field( $value );
			}
		}
		return $atts;
	}

	/* ---------------------------------------------------------------------
	 * Coincidencia exacta (Comportamiento del panel)
	 * ------------------------------------------------------------------ */

	/**
	 * Si está activada la coincidencia exacta, añade un filtro posts_where
	 * que exige que el título o el contenido coincidan según el modo elegido.
	 * Devuelve el callable para poder quitarlo después.
	 */
	private static function maybe_exact_filter( $q ) {
		$s = GE_Buscador_Settings::get();
		if ( empty( $s['exact'] ) || '' === $q ) {
			return null;
		}

		$filter = function ( $where ) use ( $q ) {
			global $wpdb;
			$pattern = GE_Buscador_Settings::like_pattern( $q );
			$where  .= $wpdb->prepare(
				" AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s ) ",
				$pattern,
				$pattern
			);
			return $where;
		};

		add_filter( 'posts_where', $filter );
		return $filter;
	}

	private static function remove_exact_filter( $filter ) {
		if ( $filter ) {
			remove_filter( 'posts_where', $filter );
		}
	}

	/**
	 * Enlace a los resultados nativos (por si quieren ver más).
	 */
	public static function url_ver_todos( $tipo, $q ) {
		if ( 'colegios' === $tipo ) {
			return self::feria_url();
		}
		$post_type = ( 'productos' === $tipo ) ? 'product' : 'page';
		return add_query_arg(
			array(
				's'         => $q,
				'post_type' => $post_type,
			),
			home_url( '/' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Shortcodes
	 * ------------------------------------------------------------------ */

	/**
	 * [ge_buscador] — caja de búsqueda (con resultados debajo si se quiere).
	 */
	public static function shortcode_buscador( $atts ) {
		$atts = shortcode_atts(
			array(
				'tipo'              => self::default_tipo(),
				'label'             => null,
				'placeholder'       => null,
				'boton'             => null,
				'boton_producto'    => null,
				'boton_ver'         => null,
				'limite'            => 12,
				'mostrar'           => 'yes',
				'directo'           => 'no',
				'ver_todos'         => 'yes',
				'sin_resultados'    => '',
				'pagina_resultados' => '',
				'ocultar_boton'     => 'no',
				'paginas_incluir'   => '',
				'paginas_excluir'   => '',
				'productos_incluir' => '',
				'productos_excluir' => '',
				'entradas_incluir'  => '',
				'entradas_excluir'  => '',
				'categorias_incluir' => '',
				'categorias_excluir' => '',
				'clase'             => '',
			),
			$atts,
			'ge_buscador'
		);

		$atts['txt_comprar'] = $atts['boton_producto'];
		$atts['txt_ver']     = $atts['boton_ver'];

		return self::render_buscador( $atts );
	}

	/**
	 * [ge_buscador_resultados] — página de resultados.
	 *
	 * Por defecto toma el tipo enviado por el buscador (ge_tipo). También se
	 * puede fijar con tipo="colegios|productos|paginas|todo".
	 */
	public static function shortcode_resultados( $atts ) {
		$atts = shortcode_atts(
			array(
				'tipo'              => 'auto',
				'limite'            => 12,
				'ver_todos'         => 'yes',
				'sin_resultados'    => '',
				'form'              => 'yes',
				'label'             => null,
				'placeholder'       => null,
				'boton'             => null,
				'boton_producto'    => null,
				'boton_ver'         => null,
				'directo'           => 'no',
				'pagina_resultados' => '',
				'paginas_incluir'   => '',
				'paginas_excluir'   => '',
				'productos_incluir' => '',
				'productos_excluir' => '',
				'entradas_incluir'  => '',
				'entradas_excluir'  => '',
				'categorias_incluir' => '',
				'categorias_excluir' => '',
				'clase'             => 'ge-resultados-pagina',
			),
			$atts,
			'ge_buscador_resultados'
		);

		$atts['txt_comprar'] = $atts['boton_producto'];
		$atts['txt_ver']     = $atts['boton_ver'];
		$atts                = self::filters_from_request( $atts );

		$pedido = self::tipo_pedido();

		if ( 'auto' === $atts['tipo'] ) {
			$tipo = $pedido ? $pedido : 'todo';
		} else {
			$tipo = sanitize_key( $atts['tipo'] );
			if ( ! in_array( $tipo, self::TIPOS, true ) ) {
				$tipo = 'todo';
			}
		}

		$q       = self::q();
		$directo = self::is_yes( $atts['directo'] ) || self::directo_pedido();

		if ( $q && $directo && 'colegios' === $tipo ) {
			$destino = self::colegio_unico_url( $q );
			if ( $destino ) {
				return '<script>location.replace(' . wp_json_encode( $destino ) . ');</script>'
					. '<p class="ge-redirect"><a href="' . esc_url( $destino ) . '">' . esc_html__( 'Ir a la feria del colegio', 'searchhub' ) . '</a></p>';
			}
		}

		$args = self::normalize_args(
			array(
				'tipo'              => $tipo,
				'label'             => $atts['label'],
				'placeholder'       => $atts['placeholder'],
				'boton'             => $atts['boton'],
				'limite'            => $atts['limite'],
				'mostrar'           => 'yes',
				'directo'           => $directo ? 'yes' : 'no',
				'ver_todos'         => $atts['ver_todos'],
				'sin_resultados'    => $atts['sin_resultados'],
				'pagina_resultados' => $atts['pagina_resultados'],
				'ocultar_boton'     => 'no',
				'clase'             => $atts['clase'],
				'txt_comprar'       => $atts['txt_comprar'],
				'txt_ver'           => $atts['txt_ver'],
				'paginas_incluir'   => $atts['paginas_incluir'],
				'paginas_excluir'   => $atts['paginas_excluir'],
				'productos_incluir' => $atts['productos_incluir'],
				'productos_excluir' => $atts['productos_excluir'],
				'entradas_incluir'  => $atts['entradas_incluir'],
				'entradas_excluir'  => $atts['entradas_excluir'],
				'categorias_incluir' => $atts['categorias_incluir'],
				'categorias_excluir' => $atts['categorias_excluir'],
			)
		);

		$html = self::css_once();
		$html .= '<div class="ge-buscador ge-buscador--resultados' . ( $args['clase'] ? ' ' . esc_attr( $args['clase'] ) : '' ) . '">';

		if ( self::is_yes( $atts['form'] ) ) {
			$html .= self::form_html( $args, $q, self::form_action( $args['pagina_resultados'] ) );
		}

		if ( $q ) {
			$html .= self::resultados(
				$tipo,
				$q,
				$args['limite'],
				array(
					'ge_ver_todos'      => $args['ver_todos'] ? 'yes' : 'no',
					'ge_sin_resultados' => $args['sin_resultados'],
					'ge_txt_comprar'    => $args['txt_comprar'],
					'ge_txt_ver'        => $args['txt_ver'],
					'filtros'           => $args['filtros'],
				)
			);
		} else {
			$html .= '<p class="ge-sin-resultados">' . esc_html__( 'Escribe un término para buscar.', 'searchhub' ) . '</p>';
		}

		$html .= '</div>';

		return $html;
	}

	/* ---------------------------------------------------------------------
	 * Icono de búsqueda
	 * ------------------------------------------------------------------ */

	/**
	 * [searchhub_icono] — icono (lupa) que enlaza a la página de resultados.
	 *
	 * Atributos: pagina, tipo, texto, titulo, tamano, color, fondo, radio,
	 * pad, gap, clase y blank.
	 */
	public static function shortcode_icono( $atts ) {
		$atts = shortcode_atts(
			array(
				'pagina' => '',
				'tipo'   => '',
				'texto'  => '',
				'titulo' => __( 'Buscar', 'searchhub' ),
				'tamano' => 24,
				'color'  => '#006d8f',
				'fondo'  => '',
				'radio'  => '50%',
				'pad'    => '.5em',
				'gap'    => '.5em',
				'clase'  => '',
				'blank'  => 'no',
			),
			$atts,
			'searchhub_icono'
		);

		$atts['blank'] = self::is_yes( $atts['blank'] );

		return self::icono_html( $atts );
	}

	/**
	 * HTML del icono de búsqueda. Lo comparten el shortcode y el widget
	 * de Elementor para que se vean y se comporten igual.
	 */
	public static function icono_html( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'pagina' => '',
				'tipo'   => '',
				'texto'  => '',
				'titulo' => __( 'Buscar', 'searchhub' ),
				'tamano' => 24,
				'color'  => '#006d8f',
				'fondo'  => '',
				'radio'  => '50%',
				'pad'    => '.5em',
				'gap'    => '.5em',
				'clase'  => '',
				'blank'  => false,
			)
		);

		$url    = self::url_resultados( $args['pagina'], $args['tipo'] );
		$titulo = trim( (string) $args['titulo'] );
		$titulo = '' !== $titulo ? $titulo : __( 'Buscar', 'searchhub' );
		$texto  = trim( (string) $args['texto'] );

		$tamano = self::css_valor( $args['tamano'], '24px' );
		if ( preg_match( '/^[0-9]+(\.[0-9]+)?$/', $tamano ) ) {
			$tamano .= 'px';
		}
		if ( ! preg_match( '/^[0-9]+(\.[0-9]+)?(px|em|rem|%)$/', $tamano ) ) {
			$tamano = '24px';
		}
		$color = self::color_valido( $args['color'], '#006d8f' );
		$fondo = self::color_valido( $args['fondo'], 'transparent' );
		$radio = self::css_valor( $args['radio'], '50%' );
		$pad   = self::css_valor( $args['pad'], '.5em' );
		$gap   = self::css_valor( $args['gap'], '.5em' );

		$estilo = sprintf(
			'--ge-ico-size:%s;--ge-ico-color:%s;--ge-ico-bg:%s;--ge-ico-radius:%s;--ge-ico-pad:%s;--ge-ico-gap:%s;',
			$tamano,
			$color,
			$fondo,
			$radio,
			$pad,
			$gap
		);

		$clases = 'ge-icono-busqueda';
		$extra  = trim( (string) $args['clase'] );
		if ( '' !== $extra ) {
			foreach ( preg_split( '/[\s,]+/', $extra ) as $una_clase ) {
				$una_clase = sanitize_html_class( $una_clase );
				if ( '' !== $una_clase && false === strpos( $clases, ' ' . $una_clase ) ) {
					$clases .= ' ' . $una_clase;
				}
			}
		}

		$html  = self::css_once();
		$html .= '<a class="' . esc_attr( $clases ) . '" href="' . esc_url( $url ) . '"';
		$html .= ' title="' . esc_attr( $titulo ) . '" aria-label="' . esc_attr( $titulo ) . '"';
		$html .= ' style="' . esc_attr( $estilo ) . '"';
		if ( ! empty( $args['blank'] ) ) {
			$html .= ' target="_blank" rel="noopener"';
		}
		$html .= '>';
		$html .= self::icono_svg();
		if ( '' !== $texto ) {
			$html .= '<span class="ge-icono-texto">' . esc_html( $texto ) . '</span>';
		}
		$html .= '</a>';

		return $html;
	}

	/**
	 * URL de destino del icono: una página elegida o, por defecto, la
	 * página de resultados del plugin.
	 */
	public static function url_resultados( $pagina = '', $tipo = '' ) {
		$pagina = trim( (string) $pagina );
		$url    = '';

		if ( '' !== $pagina ) {
			if ( is_numeric( $pagina ) ) {
				$url = get_permalink( (int) $pagina );
			} elseif ( preg_match( '#^https?://#i', $pagina ) ) {
				$url = esc_url_raw( $pagina );
			} elseif ( 0 === strpos( $pagina, '/' ) ) {
				$url = home_url( $pagina );
			} else {
				$found = get_page_by_path( trim( $pagina, '/' ) );
				if ( $found ) {
					$url = get_permalink( $found );
				}
			}
		}

		if ( ! $url ) {
			$resultados = (int) get_option( 'ge_buscador_resultados_page', 0 );
			$url        = ( $resultados && 'page' === get_post_type( $resultados ) ) ? get_permalink( $resultados ) : '';
		}

		if ( ! $url ) {
			$url = home_url( '/' );
		}

		$tipo = sanitize_key( $tipo );
		if ( $tipo && in_array( $tipo, self::TIPOS, true ) ) {
			$url = add_query_arg( 'ge_tipo', $tipo, $url );
		}

		return $url;
	}

	/** Lupa en SVG: hereda el color del enlace con currentColor. */
	private static function icono_svg() {
		return '<svg class="ge-icono-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
			. ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. '<circle cx="11" cy="11" r="7"></circle>'
			. '<line x1="16.7" y1="16.7" x2="21.5" y2="21.5"></line>'
			. '</svg>';
	}

	/** Color admitido: #hex o nombres simples (transparent, inherit…). */
	private static function color_valido( $valor, $default = '' ) {
		$valor = trim( (string) $valor );
		if ( '' === $valor ) {
			return $default;
		}
		if ( preg_match( '/^(transparent|inherit|initial|none|currentcolor)$/i', $valor ) ) {
			return strtolower( $valor );
		}
		$hex = sanitize_hex_color( $valor );
		return $hex ? $hex : $default;
	}

	/**
	 * Valor CSS corto (tamaño, radio, separación) sin puntos y comas,
	 * para que no se pueda inyectar código dentro del style.
	 */
	private static function css_valor( $valor, $default = '' ) {
		$valor = trim( (string) $valor );
		if ( '' === $valor || strlen( $valor ) > 32 ) {
			return $default;
		}
		return preg_match( '/^[#a-z0-9().,%\s-]+$/i', $valor ) ? $valor : $default;
	}

	/* ---------------------------------------------------------------------
	 * Render
	 * ------------------------------------------------------------------ */

	public static function render_buscador( $args ) {
		$args = self::normalize_args( $args );
		if ( self::directo_pedido() ) {
			$args['directo'] = true;
		}
		$q        = self::q();
		$pedido   = self::tipo_pedido();
		$coincide = ( '' === $pedido || $pedido === $args['tipo'] || 'todo' === $args['tipo'] );

		$html  = self::css_once();
		$html .= '<div class="ge-buscador ge-buscador--' . esc_attr( $args['tipo'] ) . ( $args['clase'] ? ' ' . esc_attr( $args['clase'] ) : '' ) . '">';
		$html .= self::form_html( $args, $q, self::form_action( $args['pagina_resultados'] ) );

		if ( $q && $args['mostrar'] && $coincide ) {
			$html .= self::resultados(
				$args['tipo'],
				$q,
				$args['limite'],
				array(
					'ge_ver_todos'      => $args['ver_todos'] ? 'yes' : 'no',
					'ge_sin_resultados' => $args['sin_resultados'],
					'ge_txt_comprar'    => $args['txt_comprar'],
					'ge_txt_ver'        => $args['txt_ver'],
					'filtros'           => $args['filtros'],
				)
			);
		}

		$html .= '</div>';

		// Si hay un solo colegio y está activada la opción, ir directo a su feria.
		if ( $q && $coincide && 'colegios' === $args['tipo'] && $args['directo'] ) {
			$destino = self::colegio_unico_url( $q );
			if ( $destino ) {
				$html = '<script>location.replace(' . wp_json_encode( $destino ) . ');</script>' . $html;
			}
		}

		return $html;
	}

	private static function form_html( $args, $q, $action ) {
		$uid = 'ge-q-' . wp_unique_id();

		$html  = '<form class="ge-form" role="search" method="get" action="' . esc_url( $action ) . '" style="' . esc_attr( GE_Buscador_Settings::form_style() ) . '">';
		if ( $args['label'] ) {
			$html .= '<label class="ge-label" for="' . esc_attr( $uid ) . '">' . esc_html( $args['label'] ) . '</label>';
		}
		$html .= '<div class="ge-campo">';
		$html .= '<input id="' . esc_attr( $uid ) . '" class="ge-input" type="search" name="ge_q" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr( $args['placeholder'] ) . '" autocomplete="off" />';
		$html .= '<input type="hidden" name="ge_tipo" value="' . esc_attr( $args['tipo'] ) . '" />';
		// Conservar include/exclude al ir a una página de resultados separada.
		if ( ! empty( $args['filtros_raw'] ) ) {
			foreach ( self::filter_query_keys() as $key => $query_key ) {
				if ( ! empty( $args['filtros_raw'][ $key ] ) ) {
					$html .= '<input type="hidden" name="' . esc_attr( $query_key ) . '" value="' . esc_attr( $args['filtros_raw'][ $key ] ) . '" />';
				}
			}
		}
		if ( $args['directo'] ) {
			$html .= '<input type="hidden" name="ge_directo" value="1" />';
		}
		if ( ! $args['ocultar_boton'] ) {
			$html .= '<button class="ge-btn" type="submit">' . esc_html( $args['boton'] ) . '</button>';
		}
		$html .= '</div></form>';

		return $html;
	}

	private static function normalize_args( $args ) {
		$filters = self::normalize_filters( $args );
		$tipo    = isset( $args['tipo'] ) ? sanitize_key( $args['tipo'] ) : self::default_tipo();
		if ( ! in_array( $tipo, self::TIPOS, true ) ) {
			$tipo = self::default_tipo();
		}

		$def         = self::defaults_por_tipo( $tipo );
		$label       = ( array_key_exists( 'label', $args ) && null !== $args['label'] ) ? trim( (string) $args['label'] ) : null;
		$placeholder = ( array_key_exists( 'placeholder', $args ) && null !== $args['placeholder'] ) ? trim( (string) $args['placeholder'] ) : null;
		$boton       = ( array_key_exists( 'boton', $args ) && null !== $args['boton'] ) ? trim( (string) $args['boton'] ) : null;
		$txt_comprar = ( array_key_exists( 'txt_comprar', $args ) && null !== $args['txt_comprar'] ) ? trim( (string) $args['txt_comprar'] ) : '';
		$txt_ver     = ( array_key_exists( 'txt_ver', $args ) && null !== $args['txt_ver'] ) ? trim( (string) $args['txt_ver'] ) : '';

		return array(
			'tipo'              => $tipo,
			'label'             => null !== $label ? $label : $def['label'],
			'placeholder'       => null !== $placeholder ? $placeholder : $def['placeholder'],
			'boton'             => null !== $boton ? $boton : __( 'Buscar', 'searchhub' ),
			'txt_comprar'       => '' !== $txt_comprar ? $txt_comprar : __( 'Comprar', 'searchhub' ),
			'txt_ver'           => '' !== $txt_ver ? $txt_ver : __( 'Ver más', 'searchhub' ),
			'limite'            => max( 1, (int) ( $args['limite'] ?? 12 ) ),
			'mostrar'           => self::is_yes( $args['mostrar'] ?? 'yes' ),
			'directo'           => self::is_yes( $args['directo'] ?? 'no' ),
			'ver_todos'         => self::is_yes( $args['ver_todos'] ?? 'yes' ),
			'ocultar_boton'     => self::is_yes( $args['ocultar_boton'] ?? 'no' ),
			'sin_resultados'    => isset( $args['sin_resultados'] ) ? (string) $args['sin_resultados'] : '',
			'pagina_resultados' => isset( $args['pagina_resultados'] ) ? $args['pagina_resultados'] : '',
			'clase'             => isset( $args['clase'] ) ? (string) $args['clase'] : '',
			'filtros'           => $filters['scope'],
			'filtros_raw'       => $filters['raw'],
		);
	}

	/**
	 * Tipo de búsqueda por defecto.
	 *
	 * Mantiene el comportamiento antiguo (colegios) solo si existe Feria y
	 * ese tipo está habilitado; en cualquier otro caso, busca en todo el
	 * contenido habilitado, para que el plugin sirva a cualquier sitio.
	 */
	private static function default_tipo() {
		if ( class_exists( 'Feria_DB' ) && GE_Buscador_Settings::allows( 'colegios' ) ) {
			return 'colegios';
		}
		return 'todo';
	}

	private static function defaults_por_tipo( $tipo ) {
		$defaults = array(
			'colegios'  => array(
				'label'       => __( 'Buscar colegio', 'searchhub' ),
				'placeholder' => __( 'Escribe el nombre del colegio...', 'searchhub' ),
			),
			'productos' => array(
				'label'       => __( 'Buscar producto', 'searchhub' ),
				'placeholder' => __( 'Escribe el título del libro...', 'searchhub' ),
			),
			'paginas'   => array(
				'label'       => __( 'Buscar en la web', 'searchhub' ),
				'placeholder' => __( 'Escribe lo que buscas...', 'searchhub' ),
			),
			'todo'      => array(
				'label'       => __( 'Buscar', 'searchhub' ),
				'placeholder' => __( 'Busca colegios, productos, páginas...', 'searchhub' ),
			),
		);

		return isset( $defaults[ $tipo ] ) ? $defaults[ $tipo ] : $defaults['todo'];
	}

	private static function is_yes( $value ) {
		return in_array( strtolower( (string) $value ), array( 'yes', '1', 'true', 'si', 'sí' ), true );
	}

	public static function q() {
		if ( ! isset( $_GET['ge_q'] ) || ! is_string( $_GET['ge_q'] ) ) {
			return '';
		}
		return trim( sanitize_text_field( wp_unslash( $_GET['ge_q'] ) ) );
	}

	public static function tipo_pedido() {
		if ( ! isset( $_GET['ge_tipo'] ) || ! is_string( $_GET['ge_tipo'] ) ) {
			return '';
		}
		$tipo = sanitize_key( wp_unslash( $_GET['ge_tipo'] ) );
		return in_array( $tipo, self::TIPOS, true ) ? $tipo : '';
	}

	private static function current_url() {
		if ( ! empty( $_SERVER['HTTP_HOST'] ) && ! empty( $_SERVER['REQUEST_URI'] ) ) {
			$scheme = is_ssl() ? 'https' : 'http';
			return $scheme . '://' . wp_unslash( $_SERVER['HTTP_HOST'] ) . wp_unslash( $_SERVER['REQUEST_URI'] );
		}
		return home_url( '/' );
	}

	private static function form_action( $pagina ) {
		if ( ! empty( $pagina ) ) {
			if ( is_numeric( $pagina ) ) {
				$url = get_permalink( (int) $pagina );
				if ( $url ) {
					return $url;
				}
			} else {
				$url = esc_url_raw( (string) $pagina );
				if ( $url ) {
					return $url;
				}
			}
		}

		return remove_query_arg( array( 'ge_q', 'ge_tipo', 'colegio' ), self::current_url() );
	}

	/* ---------------------------------------------------------------------
	 * Resultados (HTML)
	 * ------------------------------------------------------------------ */

	public static function resultados( $tipo, $q, $limite, $settings ) {
		$grupos = ( 'todo' === $tipo ) ? array( 'colegios', 'productos', 'paginas', 'entradas' ) : array( $tipo );
		// Respeta los tipos habilitados en el panel.
		$grupos  = array_values( array_filter( $grupos, array( 'GE_Buscador_Settings', 'allows' ) ) );
		$bloques = array();

		foreach ( $grupos as $grupo ) {
			if ( 'colegios' === $grupo ) {
				$items = self::colegios( $q, $limite );
				if ( $items ) {
					$bloques[] = self::html_colegios( $items, $q, $settings );
				}
			} elseif ( 'productos' === $grupo ) {
				$items = self::productos( $q, $limite, isset( $settings['filtros']['productos'] ) ? $settings['filtros']['productos'] : null );
				if ( $items ) {
					$bloques[] = self::html_productos( $items, $q, $settings );
				}
			} elseif ( 'paginas' === $grupo ) {
				$items = self::paginas( $q, $limite, isset( $settings['filtros']['paginas'] ) ? $settings['filtros']['paginas'] : null );
				if ( $items ) {
					$bloques[] = self::html_paginas( $items, $q, $settings );
				}
			} elseif ( 'entradas' === $grupo ) {
				$items = self::entradas( $q, $limite, isset( $settings['filtros']['entradas'] ) ? $settings['filtros']['entradas'] : null );
				if ( $items ) {
					$bloques[] = self::html_entradas( $items, $q, $settings );
				}
			}
		}

		if ( empty( $bloques ) ) {
			$texto = ! empty( $settings['ge_sin_resultados'] ) ? $settings['ge_sin_resultados'] : __( 'No encontramos resultados para', 'searchhub' );
			return '<div class="ge-resultados"><p class="ge-sin-resultados">' . esc_html( $texto ) . ' <strong>&ldquo;' . esc_html( $q ) . '&rdquo;</strong>.</p></div>';
		}

		$ver_todos = '';
		if ( 'yes' === ( $settings['ge_ver_todos'] ?? 'yes' ) && 'todo' !== $tipo ) {
			$url = self::url_ver_todos( $tipo, $q );
			if ( $url ) {
				$textos = array(
					'colegios'  => __( 'Ver todos los colegios', 'searchhub' ),
					'productos' => __( 'Ver todos los productos', 'searchhub' ),
					'paginas'   => __( 'Ver todas las páginas', 'searchhub' ),
				);
				$texto = isset( $textos[ $tipo ] ) ? $textos[ $tipo ] : __( 'Ver todos los resultados', 'searchhub' );
				$ver_todos = '<p class="ge-ver-todos"><a href="' . esc_url( $url ) . '">'
					. esc_html( $texto ) . ' &rarr;</a></p>';
			}
		}

		return '<div class="ge-resultados">' . implode( '', $bloques ) . $ver_todos . '</div>';
	}

	private static function html_colegios( $items, $q, $settings ) {
		$feria      = self::feria_url();
		$texto_ver  = ! empty( $settings['ge_txt_ver'] ) ? $settings['ge_txt_ver'] : __( 'Ver más', 'searchhub' );
		$html       = '<div class="ge-grupo ge-grupo-colegios">';
		$html .= '<h3 class="ge-grupo-titulo">' . sprintf(
			esc_html__( 'Colegios (%d)', 'searchhub' ),
			count( $items )
		) . '</h3>';
		$html .= '<div class="ge-colegios">';

		foreach ( $items as $colegio ) {
			$url     = add_query_arg( 'colegio', $colegio->slug, $feria );
			$inicial = mb_strtoupper( mb_substr( $colegio->nombre, 0, 1 ) );
			$cuenta  = (int) $colegio->paquetes_activos;

			$html .= '<a class="ge-colegio" href="' . esc_url( $url ) . '">';
			$html .= '<span class="ge-colegio-logo">';
			if ( ! empty( $colegio->logo_url ) ) {
				$html .= '<img src="' . esc_url( $colegio->logo_url ) . '" alt="" loading="lazy" />';
			} else {
				$html .= esc_html( $inicial );
			}
			$html .= '</span>';
			$html .= '<span class="ge-colegio-info"><strong>' . esc_html( $colegio->nombre ) . '</strong>';
			if ( $cuenta > 0 ) {
				$html .= '<small>' . sprintf( esc_html( _n( '%d paquete disponible', '%d paquetes disponibles', $cuenta, 'searchhub' ) ), $cuenta ) . '</small>';
			}
			$html .= '</span><span class="ge-card-btn">' . esc_html( $texto_ver ) . '</span></a>';
		}

		$html .= '</div></div>';
		return $html;
	}

	private static function html_productos( $items, $q, $settings ) {
		$texto_comprar = ! empty( $settings['ge_txt_comprar'] ) ? $settings['ge_txt_comprar'] : __( 'Comprar', 'searchhub' );
		$html          = '<div class="ge-grupo ge-grupo-productos">';
		$html .= '<h3 class="ge-grupo-titulo">' . sprintf(
			esc_html__( 'Productos (%d)', 'searchhub' ),
			count( $items )
		) . '</h3>';
		$html .= '<div class="ge-productos">';

		foreach ( $items as $post ) {
			$producto = function_exists( 'wc_get_product' ) ? wc_get_product( $post->ID ) : null;
			$html    .= '<a class="ge-producto" href="' . esc_url( get_permalink( $post ) ) . '">';
			$html    .= '<span class="ge-producto-img">';
			if ( $producto ) {
				$html .= $producto->get_image( 'woocommerce_thumbnail' );
			}
			$html .= '</span><span class="ge-producto-info"><strong>' . esc_html( get_the_title( $post ) ) . '</strong>';
			if ( $producto ) {
				$html .= '<span class="ge-producto-precio">' . wp_kses_post( $producto->get_price_html() ) . '</span>';
			}
			$html .= '</span><span class="ge-card-btn">' . esc_html( $texto_comprar ) . '</span></a>';
		}

		$html .= '</div></div>';
		return $html;
	}

	private static function html_paginas( $items, $q, $settings ) {
		return self::html_lista_simple( $items, $settings, __( 'Páginas', 'searchhub' ), 'paginas' );
	}

	private static function html_entradas( $items, $q, $settings ) {
		return self::html_lista_simple( $items, $settings, __( 'Entradas', 'searchhub' ), 'entradas' );
	}

	/**
	 * Render genérico para páginas y entradas (título + resumen + botón).
	 */
	private static function html_lista_simple( $items, $settings, $titulo, $grupo ) {
		$texto_ver = ! empty( $settings['ge_txt_ver'] ) ? $settings['ge_txt_ver'] : __( 'Ver más', 'searchhub' );
		$html      = '<div class="ge-grupo ge-grupo-' . esc_attr( $grupo ) . '">';
		$html     .= '<h3 class="ge-grupo-titulo">' . sprintf(
			/* translators: 1: nombre del grupo, 2: cantidad */
			esc_html__( '%1$s (%2$d)', 'searchhub' ),
			esc_html( $titulo ),
			count( $items )
		) . '</h3>';
		$html     .= '<div class="ge-paginas">';

		foreach ( $items as $post ) {
			$resumen = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 22 );
			$html   .= '<a class="ge-pagina" href="' . esc_url( get_permalink( $post ) ) . '">';
			$html   .= '<strong>' . esc_html( get_the_title( $post ) ) . '</strong>';
			if ( $resumen ) {
				$html .= '<span class="ge-pagina-resumen">' . esc_html( $resumen ) . '</span>';
			}
			$html .= '<span class="ge-card-btn">' . esc_html( $texto_ver ) . '</span></a>';
		}

		$html .= '</div></div>';
		return $html;
	}

	/* ---------------------------------------------------------------------
	 * CSS base
	 * ------------------------------------------------------------------ */

	private static function css_once() {
		if ( self::$css_impreso ) {
			return '';
		}
		self::$css_impreso = true;
		return '<style id="ge-buscador-css">' . self::css() . '</style>';
	}

	private static function css() {
		return '.ge-buscador .ge-form{margin:0}'
			. '.ge-buscador .ge-label{display:block;margin-bottom:.45em;font-weight:600}'
			. '.ge-buscador .ge-campo{display:flex;gap:8px;align-items:stretch;flex-wrap:wrap}'
			. '.ge-buscador .ge-input{flex:1 1 200px;min-width:0;border:1px solid #d5d8dc;border-radius:8px;padding:.75em 1em;background:#fff;color:#1f2d3d;font-size:1rem;line-height:1.2}'
			. '.ge-buscador .ge-input:focus{outline:2px solid rgba(0,109,143,.35);outline-offset:1px}'
			. '.ge-buscador .ge-btn{border:0;border-radius:8px;padding:.75em 1.4em;background:#006d8f;color:#fff;font-weight:600;cursor:pointer;transition:background .2s,color .2s}'
			. '.ge-buscador .ge-btn:hover{background:#00566f}'
			. '.ge-buscador .ge-resultados{margin-top:1.4em;display:grid;gap:1.6em}'
			. '.ge-buscador .ge-grupo-titulo{margin:0 0 .6em;font-size:1.05em;letter-spacing:.02em;text-transform:uppercase;opacity:.75}'
			. '.ge-buscador .ge-colegios{display:grid;gap:.7em;grid-template-columns:repeat(auto-fill,minmax(280px,1fr))}'
			. '.ge-buscador .ge-colegio,.ge-buscador .ge-producto,.ge-buscador .ge-pagina{display:flex;gap:.8em;padding:.8em;border:1px solid #e6e9ec;border-radius:12px;background:#fff;text-decoration:none;color:inherit;transition:box-shadow .2s,transform .2s}'
			. '.ge-buscador .ge-colegio:hover,.ge-buscador .ge-producto:hover,.ge-buscador .ge-pagina:hover{box-shadow:0 6px 18px rgba(15,40,60,.12);transform:translateY(-1px)}'
			. '.ge-buscador .ge-colegio{align-items:center}'
			. '.ge-buscador .ge-colegio-logo{width:44px;height:44px;flex:0 0 44px;border-radius:50%;background:#006d8f;color:#fff;display:grid;place-items:center;font-weight:700;overflow:hidden}'
			. '.ge-buscador .ge-colegio-logo img{width:100%;height:100%;object-fit:contain;background:#fff}'
			. '.ge-buscador .ge-colegio-info{display:flex;flex-direction:column;min-width:0;flex:1 1 auto}'
			. '.ge-buscador .ge-colegio-info strong,.ge-buscador .ge-producto-info strong{font-size:.98em;line-height:1.25}'
			. '.ge-buscador .ge-colegio-info small,.ge-buscador .ge-producto-precio{font-size:.82em;opacity:.7}'
			. '.ge-buscador .ge-card-btn{display:inline-flex;align-items:center;justify-content:center;padding:.5em 1em;border-radius:8px;background:#006d8f;color:#fff;font-size:.85em;font-weight:600;line-height:1.2;white-space:nowrap;transition:background .2s,color .2s}'
			. '.ge-buscador .ge-colegio .ge-card-btn{margin-left:auto}'
			. '.ge-buscador .ge-colegio:hover .ge-card-btn,.ge-buscador .ge-producto:hover .ge-card-btn,.ge-buscador .ge-pagina:hover .ge-card-btn{background:#00566f}'
			. '.ge-buscador .ge-productos{display:grid;gap:.9em;grid-template-columns:repeat(auto-fill,minmax(220px,1fr))}'
			. '.ge-buscador .ge-producto{flex-direction:column;align-items:stretch}'
			. '.ge-buscador .ge-producto-img{width:100%;height:150px;flex:0 0 auto;border-radius:8px;overflow:hidden;background:#f4f6f8}'
			. '.ge-buscador .ge-producto-img img{width:100%;height:100%;object-fit:cover;display:block}'
			. '.ge-buscador .ge-producto-info{display:flex;flex-direction:column;gap:.25em;min-width:0}'
			. '.ge-buscador .ge-producto .ge-card-btn{margin-top:auto;align-self:flex-start}'
			. '.ge-buscador .ge-paginas{display:grid;gap:.7em;grid-template-columns:repeat(auto-fill,minmax(260px,1fr))}'
			. '.ge-buscador .ge-pagina{flex-direction:column;align-items:flex-start;gap:.3em}'
			. '.ge-buscador .ge-pagina .ge-pagina-resumen{font-size:.86em;opacity:.75}'
			. '.ge-buscador .ge-pagina .ge-card-btn{margin-top:.35em}'
			. '.ge-buscador .ge-ver-todos{margin:0;font-size:.9em}'
			. '.ge-buscador .ge-sin-resultados{margin:0}'
			. 'a.ge-icono-busqueda{display:inline-flex;align-items:center;justify-content:center;gap:var(--ge-ico-gap,.5em);padding:var(--ge-ico-pad,.5em);color:var(--ge-ico-color,#006d8f);background-color:var(--ge-ico-bg,transparent);border-radius:var(--ge-ico-radius,50%);line-height:1;text-decoration:none;transition:transform .15s ease,background-color .2s ease,color .2s ease,box-shadow .2s ease}'
			. 'a.ge-icono-busqueda:hover{transform:scale(1.06);text-decoration:none}'
			. 'a.ge-icono-busqueda:focus-visible{outline:2px solid currentColor;outline-offset:3px}'
			. 'a.ge-icono-busqueda svg{display:block;width:var(--ge-ico-size,24px);height:var(--ge-ico-size,24px);flex:0 0 auto}'
			. '.ge-icono-texto{font-size:.95em;font-weight:600;white-space:nowrap}'
			. '@media (prefers-reduced-motion:reduce){a.ge-icono-busqueda{transition:none}a.ge-icono-busqueda:hover{transform:none}}'
			. '@media (max-width:480px){.ge-buscador .ge-campo .ge-btn{flex:1 1 100%}}';
	}
}

GE_Buscador::init();
register_activation_hook( GE_BUSCADOR_FILE, array( 'GE_Buscador', 'activar' ) );
GE_Buscador_Updater::instance();
