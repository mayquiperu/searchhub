<?php
/**
 * Widget de Elementor: SearchHub
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

class GE_Buscador_Widget extends Widget_Base {

	public function get_name() {
		return 'ge_buscador';
	}

	public function get_title() {
		return __( 'SearchHub', 'searchhub' );
	}

	public function get_icon() {
		return 'eicon-search';
	}

	public function get_categories() {
		return array( 'grupo-eureka', 'general' );
	}

	public function get_keywords() {
		return array( 'buscar', 'buscador', 'search', 'searchhub', 'colegio', 'feria', 'producto', 'página' );
	}

	/* ---------------------------------------------------------------------
	 * Controles
	 * ------------------------------------------------------------------ */

	protected function register_controls() {

		/* ---------- Contenido: búsqueda ---------- */
		$this->start_controls_section(
			'ge_seccion_busqueda',
			array(
				'label' => __( 'Búsqueda', 'searchhub' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$feria_activa = class_exists( 'Feria_DB' );
		$opciones     = array(
			'productos' => __( 'Productos (tienda)', 'searchhub' ),
			'paginas'   => __( 'Páginas', 'searchhub' ),
			'entradas'  => __( 'Entradas (blog)', 'searchhub' ),
			'todo'      => __( 'Todo el contenido habilitado', 'searchhub' ),
		);
		if ( $feria_activa ) {
			$opciones = array( 'colegios' => __( 'Colegios de la feria virtual', 'searchhub' ) ) + $opciones;
		}

		$this->add_control(
			'ge_tipo',
			array(
				'label'   => __( '¿Qué debe buscar?', 'searchhub' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $feria_activa ? 'colegios' : 'todo',
				'options' => $opciones,
			)
		);

		$this->add_control(
			'ge_label',
			array(
				'label'       => __( 'Texto del label', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Buscar colegio', 'searchhub' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'ge_placeholder',
			array(
				'label'       => __( 'Texto del campo (placeholder)', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Escribe el nombre del colegio...', 'searchhub' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'ge_button',
			array(
				'label'       => __( 'Texto del botón', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Buscar', 'searchhub' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'ge_ocultar_boton',
			array(
				'label'        => __( 'Ocultar el botón (buscar con Enter)', 'searchhub' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Sí', 'searchhub' ),
				'label_off'    => __( 'No', 'searchhub' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* ---------- Contenido: incluir / excluir ---------- */
		$this->start_controls_section(
			'ge_seccion_filtros',
			array(
				'label' => __( 'Filtrar contenido', 'searchhub' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'ge_aviso_filtros',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'Limita dónde busca <strong>este widget</strong>. «Incluir» deja solo lo elegido; «Excluir» lo retira de los resultados. Vacío = sin restricción.', 'searchhub' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'ge_paginas_incluir',
			array(
				'label'       => __( 'Páginas: buscar solo en…', 'searchhub' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $this->opciones_paginas(),
				'multiple'    => true,
				'label_block' => true,
				'condition'   => array( 'ge_tipo' => array( 'paginas', 'todo' ) ),
			)
		);

		$this->add_control(
			'ge_paginas_excluir',
			array(
				'label'       => __( 'Páginas: excluir…', 'searchhub' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $this->opciones_paginas(),
				'multiple'    => true,
				'label_block' => true,
				'condition'   => array( 'ge_tipo' => array( 'paginas', 'todo' ) ),
			)
		);

		$this->add_control(
			'ge_productos_incluir',
			array(
				'label'       => __( 'Productos: incluir solo (IDs o SKUs)', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Ej: 101, 204, SKU-015', 'searchhub' ),
				'description' => __( 'Separados por comas. Vacío = todos los productos.', 'searchhub' ),
				'label_block' => true,
				'condition'   => array( 'ge_tipo' => array( 'productos', 'todo' ) ),
			)
		);

		$this->add_control(
			'ge_productos_excluir',
			array(
				'label'       => __( 'Productos: excluir (IDs o SKUs)', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Ej: 108, SKU-020', 'searchhub' ),
				'description' => __( 'Separados por comas. Se excluyen aunque coincidan con la búsqueda.', 'searchhub' ),
				'label_block' => true,
				'condition'   => array( 'ge_tipo' => array( 'productos', 'todo' ) ),
			)
		);

		$this->add_control(
			'ge_categorias_incluir',
			array(
				'label'       => __( 'Categorías: incluir solo…', 'searchhub' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $this->opciones_categorias_producto(),
				'multiple'    => true,
				'label_block' => true,
				'description' => __( 'Incluye sus subcategorías. Vacío = todas las categorías.', 'searchhub' ),
				'condition'   => array( 'ge_tipo' => array( 'productos', 'todo' ) ),
			)
		);

		$this->add_control(
			'ge_categorias_excluir',
			array(
				'label'       => __( 'Categorías: excluir…', 'searchhub' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $this->opciones_categorias_producto(),
				'multiple'    => true,
				'label_block' => true,
				'description' => __( 'También excluye los productos de sus subcategorías.', 'searchhub' ),
				'condition'   => array( 'ge_tipo' => array( 'productos', 'todo' ) ),
			)
		);

		$this->end_controls_section();

		/* ---------- Contenido: resultados ---------- */
		$this->start_controls_section(
			'ge_seccion_resultados',
			array(
				'label' => __( 'Resultados', 'searchhub' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'ge_mostrar',
			array(
				'label'        => __( 'Mostrar resultados debajo del buscador', 'searchhub' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$pagina_res_id  = (int) get_option( 'ge_buscador_resultados_page', 0 );
		$pagina_res_url = $pagina_res_id ? get_permalink( $pagina_res_id ) : '';
		$aviso_pagina   = __( 'Para la página de resultados coloca el shortcode <code>[searchhub_resultados]</code> en esa página (o un widget SearchHub con «Mostrar resultados» activado). Si el buscador va en el header, apaga «Mostrar resultados debajo» y elige la página aquí.', 'searchhub' );
		if ( $pagina_res_url ) {
			$aviso_pagina .= ' <a href="' . esc_url( $pagina_res_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Abrir la página de resultados', 'searchhub' ) . '</a>.';
		}

		$this->add_control(
			'ge_aviso_pagina',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => $aviso_pagina,
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'ge_pagina_resultados',
			array(
				'label'       => __( 'Página de resultados (opcional)', 'searchhub' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $this->lista_paginas(),
				'label_block' => true,
				'default'     => '',
			)
		);

		$this->add_control(
			'ge_limite',
			array(
				'label'     => __( 'Máximo de resultados por grupo', 'searchhub' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 50,
				'step'      => 1,
				'default'   => 12,
				'condition' => array( 'ge_mostrar' => 'yes' ),
			)
		);

		$this->add_control(
			'ge_directo',
			array(
				'label'        => __( 'Si hay un solo colegio, ir directo a su feria', 'searchhub' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'ge_tipo' => 'colegios' ),
			)
		);

		$this->add_control(
			'ge_ver_todos',
			array(
				'label'        => __( 'Mostrar enlace «Ver todos los resultados»', 'searchhub' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'ge_mostrar' => 'yes' ),
			)
		);

		$this->add_control(
			'ge_sin_resultados',
			array(
				'label'       => __( 'Texto cuando no hay resultados', 'searchhub' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No encontramos resultados para', 'searchhub' ),
				'label_block' => true,
				'condition'   => array( 'ge_mostrar' => 'yes' ),
			)
		);

		$this->add_control(
			'ge_txt_comprar',
			array(
				'label'     => __( 'Texto del botón en productos', 'searchhub' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Comprar', 'searchhub' ),
				'condition' => array( 'ge_mostrar' => 'yes' ),
			)
		);

		$this->add_control(
			'ge_txt_ver',
			array(
				'label'     => __( 'Texto del botón en colegios y páginas', 'searchhub' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Ver más', 'searchhub' ),
				'condition' => array( 'ge_mostrar' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Estilo: campo ---------- */
		$this->start_controls_section(
			'ge_estilo_campo',
			array(
				'label' => __( 'Campo de búsqueda', 'searchhub' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ge_campo_typo',
				'selector' => '{{WRAPPER}} .ge-input',
			)
		);

		$this->add_control(
			'ge_campo_color',
			array(
				'label'     => __( 'Color del texto', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-input' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_campo_placeholder',
			array(
				'label'     => __( 'Color del placeholder', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-input::placeholder' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_campo_bg',
			array(
				'label'     => __( 'Fondo', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-input' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'ge_campo_borde',
				'selector' => '{{WRAPPER}} .ge-input',
			)
		);

		$this->add_control(
			'ge_campo_radio',
			array(
				'label'      => __( 'Radio del borde', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .ge-input' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ge_campo_padding',
			array(
				'label'      => __( 'Espaciado interno', 'searchhub' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ge-input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Estilo: botón ---------- */
		$this->start_controls_section(
			'ge_estilo_boton',
			array(
				'label'     => __( 'Botón', 'searchhub' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'ge_ocultar_boton!' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ge_btn_typo',
				'selector' => '{{WRAPPER}} .ge-btn',
			)
		);

		$this->start_controls_tabs( 'ge_btn_tabs' );

		$this->start_controls_tab( 'ge_btn_normal', array( 'label' => __( 'Normal', 'searchhub' ) ) );

		$this->add_control(
			'ge_btn_color',
			array(
				'label'     => __( 'Color del texto', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-btn' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_btn_bg',
			array(
				'label'     => __( 'Fondo', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-btn' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'ge_btn_hover', array( 'label' => __( 'Hover', 'searchhub' ) ) );

		$this->add_control(
			'ge_btn_color_hover',
			array(
				'label'     => __( 'Color del texto', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-btn:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_btn_bg_hover',
			array(
				'label'     => __( 'Fondo', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-btn:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'ge_btn_radio',
			array(
				'label'      => __( 'Radio del borde', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .ge-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'ge_btn_padding',
			array(
				'label'      => __( 'Espaciado interno', 'searchhub' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ge-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ge_gap',
			array(
				'label'      => __( 'Separación campo / botón', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 8 ),
				'selectors'  => array( '{{WRAPPER}} .ge-campo' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Estilo: resultados ---------- */
		$this->start_controls_section(
			'ge_estilo_resultados',
			array(
				'label'     => __( 'Resultados', 'searchhub' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'ge_mostrar' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ge_res_titulo_typo',
				'label'    => __( 'Títulos de grupo', 'searchhub' ),
				'selector' => '{{WRAPPER}} .ge-grupo-titulo',
			)
		);

		$this->add_control(
			'ge_res_titulo_color',
			array(
				'label'     => __( 'Color de los títulos', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-grupo-titulo' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_res_texto',
			array(
				'label'     => __( 'Color del texto principal', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ge-colegio-info strong' => 'color: {{VALUE}};',
					'{{WRAPPER}} .ge-producto-info strong' => 'color: {{VALUE}};',
					'{{WRAPPER}} .ge-pagina strong'        => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'ge_res_secundario',
			array(
				'label'     => __( 'Color del texto secundario', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ge-colegio-info small' => 'color: {{VALUE}};',
					'{{WRAPPER}} .ge-producto-precio'    => 'color: {{VALUE}};',
					'{{WRAPPER}} .ge-pagina .ge-pagina-resumen' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'ge_res_card_bg',
			array(
				'label'     => __( 'Fondo de las tarjetas', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ge-colegio' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .ge-producto' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .ge-pagina'  => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'ge_res_card_borde',
				'selector' => '{{WRAPPER}} .ge-colegio, {{WRAPPER}} .ge-producto, {{WRAPPER}} .ge-pagina',
			)
		);

		$this->add_control(
			'ge_res_card_radio',
			array(
				'label'      => __( 'Radio del borde', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ge-colegio' => 'border-radius: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ge-producto' => 'border-radius: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ge-pagina'  => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'ge_res_espacio',
			array(
				'label'      => __( 'Separación entre grupos', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
					'em' => array( 'min' => 0, 'max' => 5, 'step' => 0.1 ),
				),
				'default'    => array( 'size' => 1.6, 'unit' => 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ge-resultados' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ge_ver_todos_color',
			array(
				'label'     => __( 'Color del enlace «Ver todos»', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-ver-todos a' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'ge_logo_bg',
			array(
				'label'     => __( 'Fondo del círculo del colegio', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-colegio-logo' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_logo_color',
			array(
				'label'     => __( 'Color de la inicial del colegio', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-colegio-logo' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Estilo: botones de resultados ---------- */
		$this->start_controls_section(
			'ge_estilo_botones_resultados',
			array(
				'label'     => __( 'Botones de resultados', 'searchhub' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'ge_mostrar' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ge_btn_res_typo',
				'label'    => __( 'Tipografía', 'searchhub' ),
				'selector' => '{{WRAPPER}} .ge-card-btn',
			)
		);

		$this->add_control(
			'ge_btn_res_color',
			array(
				'label'     => __( 'Color del texto', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-card-btn' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_btn_res_bg',
			array(
				'label'     => __( 'Fondo', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ge-card-btn' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ge_btn_res_hover_color',
			array(
				'label'     => __( 'Color del texto al pasar el mouse', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ge-colegio:hover .ge-card-btn, {{WRAPPER}} .ge-producto:hover .ge-card-btn, {{WRAPPER}} .ge-pagina:hover .ge-card-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'ge_btn_res_hover_bg',
			array(
				'label'     => __( 'Fondo al pasar el mouse', 'searchhub' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ge-colegio:hover .ge-card-btn, {{WRAPPER}} .ge-producto:hover .ge-card-btn, {{WRAPPER}} .ge-pagina:hover .ge-card-btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'ge_btn_res_radio',
			array(
				'label'      => __( 'Radio del borde', 'searchhub' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ge-card-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ge_btn_res_padding',
			array(
				'label'      => __( 'Espaciado interno', 'searchhub' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .ge-card-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	private function lista_paginas() {
		$opciones = array( '' => __( '— Misma página —', 'searchhub' ) );
		$paginas  = get_pages( array( 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) );
		foreach ( $paginas as $pagina ) {
			$opciones[ $pagina->ID ] = $pagina->post_title;
		}
		return $opciones;
	}

	/**
	 * Páginas para los selectores múltiples de incluir/excluir.
	 */
	private function opciones_paginas() {
		$opciones = $this->lista_paginas();
		unset( $opciones[''] );
		return $opciones;
	}

	/**
	 * Categorías de WooCommerce para los selectores incluir/excluir.
	 */
	private function opciones_categorias_producto() {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return array();
		}
		$opciones = array();
		$terms    = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		foreach ( $terms as $term ) {
			$opciones[ $term->term_id ] = $term->name . ' (' . $term->slug . ')';
		}
		return $opciones;
	}

	/* ---------------------------------------------------------------------
	 * Render
	 * ------------------------------------------------------------------ */

	protected function render() {
		$s = $this->get_settings_for_display();

		echo GE_Buscador::render_buscador( // phpcs:ignore WordPress.Security.EscapeOutput
			array(
				'tipo'              => isset( $s['ge_tipo'] ) ? $s['ge_tipo'] : ( class_exists( 'Feria_DB' ) ? 'colegios' : 'todo' ),
				'label'             => isset( $s['ge_label'] ) ? $s['ge_label'] : null,
				'placeholder'       => isset( $s['ge_placeholder'] ) ? $s['ge_placeholder'] : null,
				'boton'             => isset( $s['ge_button'] ) ? $s['ge_button'] : null,
				'limite'            => isset( $s['ge_limite'] ) ? $s['ge_limite'] : 12,
				'mostrar'           => isset( $s['ge_mostrar'] ) ? $s['ge_mostrar'] : 'yes',
				'directo'           => isset( $s['ge_directo'] ) ? $s['ge_directo'] : 'no',
				'ver_todos'         => isset( $s['ge_ver_todos'] ) ? $s['ge_ver_todos'] : 'yes',
				'sin_resultados'    => isset( $s['ge_sin_resultados'] ) ? $s['ge_sin_resultados'] : '',
				'pagina_resultados' => isset( $s['ge_pagina_resultados'] ) ? $s['ge_pagina_resultados'] : '',
				'ocultar_boton'     => isset( $s['ge_ocultar_boton'] ) ? $s['ge_ocultar_boton'] : 'no',
				'clase'             => '',
				'txt_comprar'       => isset( $s['ge_txt_comprar'] ) ? $s['ge_txt_comprar'] : null,
				'txt_ver'           => isset( $s['ge_txt_ver'] ) ? $s['ge_txt_ver'] : null,
				'paginas_incluir'   => isset( $s['ge_paginas_incluir'] ) ? $s['ge_paginas_incluir'] : '',
				'paginas_excluir'   => isset( $s['ge_paginas_excluir'] ) ? $s['ge_paginas_excluir'] : '',
				'productos_incluir' => isset( $s['ge_productos_incluir'] ) ? $s['ge_productos_incluir'] : '',
				'productos_excluir' => isset( $s['ge_productos_excluir'] ) ? $s['ge_productos_excluir'] : '',
				'categorias_incluir' => isset( $s['ge_categorias_incluir'] ) ? $s['ge_categorias_incluir'] : '',
				'categorias_excluir' => isset( $s['ge_categorias_excluir'] ) ? $s['ge_categorias_excluir'] : '',
			)
		);
	}
}
