<?php
/**
 * Widget de Elementor: SearchHub Icono de búsqueda
 *
 * Icono (lupa) que lleva a la página de resultados de SearchHub.
 * Pensado para la cabecera o para el inicio.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class GE_Buscador_Icono_Widget extends Widget_Base {

	public function get_name() {
		return 'ge_buscador_icono';
	}

	public function get_title() {
		return __( 'SearchHub Icono', 'searchhub' );
	}

	public function get_icon() {
		return 'eicon-search';
	}

	public function get_categories() {
		return array( 'grupo-eureka', 'general' );
	}

	public function get_keywords() {
		return array( 'icono', 'lupa', 'buscar', 'búsqueda', 'busqueda', 'search', 'searchhub', 'header', 'menú' );
	}

	/* ---------------------------------------------------------------------
	 * Controles
	 * ------------------------------------------------------------------ */

	protected function register_controls() {

		/* ---------- Contenido: destino ---------- */
		$this->start_controls_section(
			'ge_icono_seccion_destino',
			array(
				'label' => __( 'Destino', 'searchhub' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'ge_icono_pagina',
			array(
				'label'       => __( 'Página a la que lleva', 'searchhub' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $this->lista_paginas(),
				'default'     => '',
				'description' => __( 'Por defecto lleva a la página de resultados de SearchHub.', 'searchhub' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'ge_icono_tipo',
			array(
				'label'       => __( 'Tipo de búsqueda', 'searchhub' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $this->opciones_tipo(),
				'default'     => '',
				'description' => __( 'Si eliges un tipo, la página de resultados se abre con ese filtro aplicado.', 'searchhub' ),
			)
		);

		$this->add_control(
			'ge_icono_aviso',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'Al hacer clic se navega a la página elegida con el formulario de búsqueda listo para escribir.', 'searchhub' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();

		/* ---------- Contenido: etiqueta ---------- */
		$this->start_controls_section(
			'ge_icono_seccion_etiqueta',
			array(
				'label' => __( 'Icono', 'searchhub' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'ge_icono_titulo',
			array(
				'label'       => __( 'Texto al pasar el mouse (también lo leen los lectores de pantalla)', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Buscar', 'searchhub' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'ge_icono_texto',
			array(
				'label'       => __( 'Texto junto al icono (opcional)', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Ej: Buscar', 'searchhub' ),
				'description' => __( 'Déjalo vacío para mostrar solo la lupa.', 'searchhub' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'ge_icono_blank',
			array(
				'label'        => __( 'Abrir en una pestaña nueva', 'searchhub' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* ---------- Estilo: icono ---------- */
		$this->start_controls_section(
			'ge_icono_seccion_estilo',
			array(
				'label' => __( 'Icono', 'searchhub' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'ge_icono_tamano',
			array(
				'label'      => __( 'Tamaño del icono', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 8, 'max' => 96 ),
					'em'  => array( 'min' => 0.5, 'max' => 6, 'step' => 0.1 ),
					'rem' => array( 'min' => 0.5, 'max' => 6, 'step' => 0.1 ),
				),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ge-icono-busqueda svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'ge_icono_tabs' );

		$this->start_controls_tab( 'ge_icono_normal', array( 'label' => __( 'Normal', 'searchhub' ) ) );

		$this->add_control(
			'ge_icono_color',
			array(
				'label'     => __( 'Color del icono', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#006d8f',
				'selectors' => array( '{{WRAPPER}} .ge-icono-busqueda' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_icono_bg',
			array(
				'label'     => __( 'Fondo', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ge-icono-busqueda' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'ge_icono_hover', array( 'label' => __( 'Hover', 'searchhub' ) ) );

		$this->add_control(
			'ge_icono_color_hover',
			array(
				'label'     => __( 'Color del icono', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-icono-busqueda:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_icono_bg_hover',
			array(
				'label'     => __( 'Fondo', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-icono-busqueda:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'ge_icono_radio',
			array(
				'label'      => __( 'Radio del borde', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
					'%'  => array( 'min' => 0, 'max' => 100 ),
				),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .ge-icono-busqueda' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ge_icono_padding',
			array(
				'label'      => __( 'Espaciado interno', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 40 ),
					'em' => array( 'min' => 0, 'max' => 3, 'step' => 0.1 ),
				),
				'default'    => array( 'size' => 0.5, 'unit' => 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ge-icono-busqueda' => 'padding: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ge_icono_gap',
			array(
				'label'      => __( 'Separación icono / texto', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 40 ),
					'em' => array( 'min' => 0, 'max' => 3, 'step' => 0.1 ),
				),
				'default'    => array( 'size' => 0.5, 'unit' => 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ge-icono-busqueda' => 'gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'ge_icono_texto!' => '' ),
			)
		);

		$this->add_control(
			'ge_icono_alineacion',
			array(
				'label'     => __( 'Alineación', 'searchhub' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Izquierda', 'searchhub' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centro', 'searchhub' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Derecha', 'searchhub' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'left',
				'selectors' => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------- Estilo: texto ---------- */
		$this->start_controls_section(
			'ge_icono_seccion_texto',
			array(
				'label'     => __( 'Texto', 'searchhub' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'ge_icono_texto!' => '' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ge_icono_typo',
				'label'    => __( 'Tipografía', 'searchhub' ),
				'selector' => '{{WRAPPER}} .ge-icono-texto',
			)
		);

		$this->add_control(
			'ge_icono_texto_color',
			array(
				'label'     => __( 'Color del texto', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-icono-texto' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Opciones
	 * ------------------------------------------------------------------ */

	/**
	 * Páginas del sitio; la primera opción deja el destino por defecto
	 * (la página de resultados configurada en SearchHub).
	 */
	private function lista_paginas() {
		$opciones = array( '' => __( '— Página de resultados de SearchHub —', 'searchhub' ) );
		$paginas  = get_pages( array( 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) );
		foreach ( $paginas as $pagina ) {
			$opciones[ $pagina->ID ] = $pagina->post_title;
		}
		return $opciones;
	}

	/**
	 * Tipos de búsqueda habilitados en el panel de SearchHub.
	 */
	private function opciones_tipo() {
		$etiquetas = array(
			'colegios'  => __( 'Colegios de la feria virtual', 'searchhub' ),
			'productos' => __( 'Productos (tienda)', 'searchhub' ),
			'paginas'   => __( 'Páginas', 'searchhub' ),
			'entradas'  => __( 'Entradas (blog)', 'searchhub' ),
			'todo'      => __( 'Todo el contenido habilitado', 'searchhub' ),
		);

		$opciones = array( '' => __( '— Igual que la página de resultados —', 'searchhub' ) );
		foreach ( GE_Buscador::TIPOS as $tipo ) {
			if ( 'todo' !== $tipo && ! GE_Buscador_Settings::allows( $tipo ) ) {
				continue;
			}
			$opciones[ $tipo ] = $etiquetas[ $tipo ];
		}
		return $opciones;
	}

	/* ---------------------------------------------------------------------
	 * Render
	 * ------------------------------------------------------------------ */

	protected function render() {
		$s = $this->get_settings_for_display();

		echo GE_Buscador::icono_html( // phpcs:ignore WordPress.Security.EscapeOutput
			array(
				'pagina' => isset( $s['ge_icono_pagina'] ) ? $s['ge_icono_pagina'] : '',
				'tipo'   => isset( $s['ge_icono_tipo'] ) ? $s['ge_icono_tipo'] : '',
				'texto'  => isset( $s['ge_icono_texto'] ) ? $s['ge_icono_texto'] : '',
				'titulo' => isset( $s['ge_icono_titulo'] ) ? $s['ge_icono_titulo'] : '',
				'tamano' => ! empty( $s['ge_icono_tamano']['size'] ) && ! empty( $s['ge_icono_tamano']['unit'] )
					? $s['ge_icono_tamano']['size'] . $s['ge_icono_tamano']['unit']
					: '24px',
				'color'  => '',
				'fondo'  => '',
				'radio'  => '',
				'pad'    => '',
				'gap'    => '',
				'clase'  => '',
				'blank'  => ! empty( $s['ge_icono_blank'] ),
			)
		);
	}
}
