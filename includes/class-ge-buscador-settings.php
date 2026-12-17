<?php
defined( 'ABSPATH' ) || exit;

/**
 * Opciones de SearchHub (panel de administración).
 *
 * Guardadas en la opción "searchhub_settings":
 *  - types:        array de contenidos buscables (colegios, productos, paginas, entradas).
 *  - pages:        IDs o slugs de páginas específicas (texto, separados por coma).
 *  - size:         small | medium | large | full | custom.
 *  - custom_width: ancho en px cuando size = custom.
 *  - exact:        1 = solo coincidencias exactas.
 *  - exact_mode:   anywhere | starts | ends | exact.
 */
class GE_Buscador_Settings {

	const OPTION = 'searchhub_settings';

	public static function defaults() {
		return array(
			// Por defecto es un buscador general: productos y páginas.
			// Colegios solo se habilita si el usuario lo marca (y existe Feria).
			'types'        => array( 'productos', 'paginas' ),
			'pages'        => '',
			'size'         => 'medium',
			'custom_width' => 600,
			'exact'        => 0,
			'exact_mode'   => 'anywhere',
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$s = wp_parse_args( $saved, self::defaults() );

		$s['types'] = array_values( array_intersect( (array) $s['types'], array( 'colegios', 'productos', 'paginas', 'entradas' ) ) );
		if ( empty( $s['types'] ) ) {
			$s['types'] = array( 'productos', 'paginas' );
		}
		if ( ! in_array( $s['size'], array( 'small', 'medium', 'large', 'full', 'custom' ), true ) ) {
			$s['size'] = 'medium';
		}
		if ( ! in_array( $s['exact_mode'], array( 'anywhere', 'starts', 'ends', 'exact' ), true ) ) {
			$s['exact_mode'] = 'anywhere';
		}
		$s['custom_width'] = max( 160, (int) $s['custom_width'] );
		$s['exact']        = ! empty( $s['exact'] ) ? 1 : 0;

		return $s;
	}

	/** Si un tipo de contenido está habilitado. */
	public static function allows( $type ) {
		$s = self::get();
		return in_array( $type, $s['types'], true );
	}

	/**
	 * Ancho CSS de la caja de búsqueda según el tamaño configurado.
	 */
	public static function form_style() {
		$s = self::get();
		switch ( $s['size'] ) {
			case 'small':
				return 'max-width:360px;';
			case 'large':
				return 'max-width:900px;';
			case 'full':
				return 'max-width:100%;';
			case 'custom':
				return 'max-width:' . (int) $s['custom_width'] . 'px;';
			case 'medium':
			default:
				return 'max-width:600px;';
		}
	}

	/**
	 * IDs de páginas específicas configuradas (vacío = todas).
	 */
	public static function page_ids() {
		$s = self::get();
		if ( '' === trim( $s['pages'] ) ) {
			return array();
		}
		$ids = array();
		foreach ( explode( ',', $s['pages'] ) as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}
			if ( is_numeric( $part ) ) {
				$ids[] = (int) $part;
			} else {
				$page = get_page_by_path( $part );
				if ( $page ) {
					$ids[] = (int) $page->ID;
				}
			}
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * LIKE pattern para el modo de coincidencia exacta.
	 */
	public static function like_pattern( $q ) {
		global $wpdb;
		$s = self::get();
		switch ( $s['exact_mode'] ) {
			case 'starts':
				return $wpdb->esc_like( $q ) . '%';
			case 'ends':
				return '%' . $wpdb->esc_like( $q );
			case 'exact':
				return $wpdb->esc_like( $q );
			case 'anywhere':
			default:
				return '%' . $wpdb->esc_like( $q ) . '%';
		}
	}
}
