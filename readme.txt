=== SearchHub ===
Contributors: mayquiperu
Tags: buscador, search, elementor, woocommerce, colegios, feria virtual
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: searchhub

Buscador para Elementor y shortcodes: colegios de la feria virtual, productos de WooCommerce y páginas. 100% configurable.

== Description ==

SearchHub agrega un widget arrastrable a Elementor y dos shortcodes para buscar en el contenido real del sitio:

* **Colegios de la feria virtual**: lee la tabla del plugin Feria Escolar (`wp_feria_colegios`), algo que el buscador nativo de WordPress no puede ver.
* **Productos de WooCommerce**: título, imagen y precio.
* **Páginas**: busca en el título, extracto, contenido y también dentro del contenido guardado por Elementor (`_elementor_data`).
* **Todo**: muestra los tres grupos a la vez.

Cada buscador se configura por separado, así que puedes tener una caja para colegios y otra para productos en la misma página.

= Características =

* Widget **SearchHub** en la categoría *Grupo Eureka* de Elementor.
* Widget **SearchHub Icono**: una lupa que lleva a la página de resultados, para el inicio o la cabecera.
* Tipo de búsqueda: colegios, productos, páginas o todo.
* Textos editables: label, placeholder, botón, texto de «sin resultados».
* Resultados en tarjetas: los productos muestran el botón «Comprar» y los colegios/páginas el botón «Ver más».
* Botones de resultados personalizables: texto, tipografía, colores, hover, radio y espaciado.
* Estilos editables: tipografía, colores, fondo, bordes, radios, espaciados y color del enlace «Ver todos».
* Los colegios muestran su logo (o inicial) y cuántos paquetes tienen; al hacer clic abren la feria con el colegio ya seleccionado (`?colegio=slug`).
* Opción de ir directo a la feria cuando hay un solo colegio.
* Página de resultados opcional: coloca el buscador en el header y los resultados en otra página.
* La página de resultados se puede editar con Elementor usando el shortcode `[searchhub_resultados]`.
* Enlace directo a la página de resultados desde la lista de plugins.
* Búsqueda sin distinguir tildes ni mayúsculas.
* Actualizaciones desde GitHub.

== Installation ==

1. Sube el zip desde *Plugins → Añadir nuevo → Subir plugin*.
2. Activa **SearchHub**. Se crea automáticamente la página *Resultados de búsqueda* con el shortcode `[searchhub_resultados]`.
3. Edita una página con Elementor, busca el widget **SearchHub** y arrástralo donde quieras.
4. En *Contenido → Búsqueda* elige qué debe buscar: colegios, productos, páginas o todo.
5. Opcional: en *Resultados* elige la página de resultados si el buscador va en el header.

== Shortcodes ==

= Caja de búsqueda =

`[ge_buscador tipo="colegios"]`

Atributos:

* `tipo`: `colegios`, `productos`, `paginas` o `todo`. Por defecto `colegios`.
* `label`: texto encima del campo.
* `placeholder`: texto dentro del campo.
* `boton`: texto del botón.
* `boton_producto`: texto del botón en las tarjetas de producto. Por defecto «Comprar».
* `boton_ver`: texto del botón en las tarjetas de colegios y páginas. Por defecto «Ver más».
* `limite`: máximo de resultados por grupo. Por defecto `12`.
* `mostrar`: `yes` o `no`. Muestra los resultados debajo del formulario.
* `directo`: `yes` o `no`. Si hay un solo colegio, salta directo a su feria.
* `ver_todos`: `yes` o `no`. Muestra el enlace «Ver todos».
* `sin_resultados`: texto cuando no hay coincidencias.
* `pagina_resultados`: ID o URL de la página de resultados.
* `ocultar_boton`: `yes` o `no`.
* `clase`: clase CSS adicional.
* `paginas_incluir`: IDs o slugs de páginas donde buscar, separados por comas.
* `paginas_excluir`: IDs o slugs de páginas a excluir, separados por comas.
* `productos_incluir`: IDs o SKUs de productos a incluir, separados por comas.
* `productos_excluir`: IDs o SKUs de productos a excluir, separados por comas.
* `categorias_incluir`: IDs o slugs de categorías de producto a incluir, separados por comas.
* `categorias_excluir`: IDs o slugs de categorías de producto a excluir, separados por comas.

Ejemplos:

`[ge_buscador tipo="colegios" label="Busca tu colegio" placeholder="Nombre del colegio..." boton="Buscar"]`

`[ge_buscador tipo="productos" limite="8" mostrar="no" pagina_resultados="123"]`

`[searchhub tipo="paginas" paginas_incluir="12,34,contacto" paginas_excluir="56"]`

`[searchhub tipo="productos" productos_excluir="SKU-020,108"]`

`[searchhub tipo="productos" categorias_incluir="libros,45" categorias_excluir="ofertas"]`

= Página de resultados =

`[searchhub_resultados]`

Toma el tipo enviado por el buscador (`ge_tipo`) y muestra los resultados. Atributos:

* `tipo`: `auto` (por defecto), `colegios`, `productos`, `paginas` o `todo`.
* `limite`: máximo de resultados por grupo. Por defecto `12`.
* `ver_todos`: `yes` o `no`.
* `sin_resultados`: texto cuando no hay coincidencias.
* `form`: `yes` o `no`. Muestra también el formulario de búsqueda.
* `label`, `placeholder`, `boton`: textos del formulario.
* `boton_producto`: texto del botón en productos. Por defecto «Comprar».
* `boton_ver`: texto del botón en colegios y páginas. Por defecto «Ver más».
* `directo`: `yes` o `no`. Si hay un solo colegio, redirige a su feria. También se activa solo cuando el buscador envía `ge_directo=1`.
* `pagina_resultados`: ID o URL de la página de resultados.
* `clase`: clase CSS adicional.

Ejemplo de página de resultados editable con Elementor:

`[ge_buscador_resultados form="no" boton_producto="Comprar" boton_ver="Ver más"]`

Si el buscador del header tiene activada la opción de ir directo al colegio único, la página de resultados hará la redirección automáticamente.

= Icono de búsqueda =

`[searchhub_icono]`

Icono (lupa) que al hacer clic lleva a la página de resultados con el formulario listo para escribir. Atributos:

* `pagina`: ID, slug o URL de destino. Por defecto, la página de resultados de SearchHub.
* `tipo`: `colegios`, `productos`, `paginas`, `entradas` o `todo`. Si lo eliges, la página de resultados se abre con ese filtro.
* `texto`: texto junto al icono. Vacío = solo la lupa.
* `titulo`: texto del tooltip y del `aria-label`. Por defecto «Buscar».
* `tamano`: tamaño del icono (`24`, `32px`, `1.5em`…). Por defecto `24` px.
* `color`: color del icono. Por defecto `#006d8f`.
* `fondo`: color de fondo. Por defecto transparente.
* `radio`: redondeo del borde. Por defecto `50%` (círculo).
* `pad`, `gap`: espaciado interno y separación icono/texto.
* `clase`: clases CSS adicional.
* `blank`: `yes` o `no` para abrir en una pestaña nueva.

Ejemplos:

`[searchhub_icono]`

`[searchhub_icono texto="Buscar" tipo="productos"]`

`[searchhub_icono pagina="catalogo" color="#ffffff" fondo="#006d8f" radio="8px" tamano="28"]`

En Elementor está el widget **SearchHub Icono** en la categoría *Grupo Eureka*: elige la página de destino, el tipo de búsqueda, el texto y los estilos (tamaño, colores normal y hover, radio, espaciado, tipografía y alineación).

== Frequently Asked Questions ==

= ¿Por qué no uso el buscador normal de WordPress? =

Porque los colegios de la feria virtual no son páginas ni productos: viven en una tabla propia del plugin Feria Escolar. El buscador nativo no los encuentra. SearchHub consulta esa tabla directamente.

= ¿Puedo tener dos buscadores en la misma página? =

Sí. Arrastra dos widgets: uno configurado en *Colegios* y otro en *Productos*. Cada uno muestra solo los resultados del tipo que tiene configurado.

= ¿Funciona sin Elementor? =

Sí. Los shortcodes funcionan en cualquier página o entrada, con o sin Elementor.

= ¿Cómo edito el diseño de la página de resultados? =

Crea una página con Elementor y coloca el shortcode `[searchhub_resultados]` en un widget de Shortcode. Así puedes diseñar el fondo, las columnas, los títulos y todo lo que rodea a los resultados. Los resultados salen en tarjetas con su botón «Comprar» o «Ver más».

= ¿Por qué la página de resultados no muestra nada? =

Revisa que en esa página esté el shortcode `[searchhub_resultados]` (no `[searchhub]`, que solo es la caja) y que el buscador tenga seleccionada esa página en «Página de resultados». Si usas un widget SearchHub en la página de resultados, activa «Mostrar resultados debajo» y elige el tipo «Todo» o el mismo tipo que buscaste.

= ¿Cómo se actualiza? =

El plugin revisa las releases del repositorio de GitHub y muestra la actualización en *Plugins*, igual que cualquier plugin del directorio.

== Screenshots ==

1. Widget SearchHub en Elementor.
2. Resultados de colegios con logo y paquetes disponibles.
3. Resultados de productos con imagen y precio.

== Changelog ==

= 1.5.0 =
* Nuevo icono de búsqueda (lupa) que lleva a la página de resultados.
* Nuevo widget **SearchHub Icono** en Elementor: página de destino, tipo de búsqueda, texto, tooltip y estilos completos (tamaño, colores normal/hover, radio, espaciado, tipografía y alineación).
* Nuevo shortcode `[searchhub_icono]` con atributos pagina, tipo, texto, titulo, tamano, color, fondo, radio, pad, gap, clase y blank.
* El destino por defecto es la página de resultados configurada en SearchHub, y se le puede añadir el filtro `ge_tipo`.

= 1.4.0 =
* Productos: incluir/excluir por categorías de WooCommerce, además de IDs/SKUs.
* Elementor: selectores múltiples de categorías en «Filtrar contenido».
* Las categorías incluyen sus subcategorías y se conservan al usar una página de resultados separada.
* Shortcodes: categorias_incluir y categorias_excluir, con IDs o slugs separados por comas.
* Elementor: nueva sección «Filtrar contenido» para elegir páginas donde buscar y productos a incluir/excluir.
* Páginas con selector múltiple; productos por IDs o SKUs separados por comas.
* Los filtros se conservan al enviar el buscador a una página de resultados separada.
* Shortcodes: paginas_incluir, paginas_excluir, productos_incluir, productos_excluir (y equivalentes para entradas).
* Nuevo panel de administración en wp-admin (menú SearchHub) con pestañas General y Estado.
* General: tipo de búsqueda (colegios, productos, páginas, entradas), páginas específicas, tamaño del buscador y comportamiento de coincidencia exacta.
* Estado: versión, autor, actualizaciones y shortcodes.
* El buscador ahora respeta los tipos habilitados, el tamaño y el modo de coincidencia configurados.

= 1.1.0 =
* Resultados en tarjetas: los productos muestran el botón «Comprar» y los colegios/páginas el botón «Ver más».
* Textos de los botones configurables desde el widget o con los atributos `boton_producto` y `boton_ver`.
* Nuevos estilos para los botones de resultados: tipografía, colores, hover, radio y espaciado.
* La página de resultados acepta `[searchhub_resultados]` y respeta la redirección directa al colegio único mediante `ge_directo`.
* La página de resultados se puede editar con Elementor usando el shortcode.

= 1.0.3 =
* Corregido: si borras el texto del label, ya no vuelve a aparecer el texto por defecto. Un label vacío se respeta.
* Lo mismo para el placeholder y el texto del botón.

= 1.0.2 =
* Nuevo shortcode `[searchhub]` para colocar el buscador en cualquier página.
* Nuevo shortcode `[searchhub_resultados]` para una página de resultados.
* Al activar, se crea la página *Resultados de búsqueda* automáticamente.
* Actualizador desde GitHub.
* El ZIP de cada release lleva la versión en el nombre (`searchhub-vX.Y.Z.zip`).
* Autoría: mayquiperu.

= 1.0.0 =
* Versión inicial: widget de Elementor para colegios, productos, páginas y todo.
* Estilos y textos configurables.

== Upgrade Notice ==

= 1.5.0 =
Agrega el icono de búsqueda (widget y shortcode) para llevar al inicio a la página de resultados.

= 1.4.0 =
Resultados en tarjetas con botones Comprar/Ver más y página de resultados con shortcode.

= 1.0.3 =
Permite dejar el label, el placeholder o el botón sin texto.

= 1.0.2 =
Agrega shortcodes, página de resultados automática y actualizaciones desde GitHub.
