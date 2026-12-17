![SearchHub](assets/img/searchhub-logo.png)

# SearchHub

> Antes llamado *GE Buscador para Elementor*.

Buscador para WordPress con widget de Elementor y shortcodes. Encuentra **colegios de la feria virtual**, **productos de WooCommerce** y **páginas** (incluido el contenido hecho con Elementor).

Hecho por [mayquiperu](https://mayquiperu.com).

## Qué resuelve

El buscador nativo de WordPress no puede encontrar los colegios de la feria virtual porque no son páginas ni productos: están en una tabla propia del plugin Feria Escolar (`wp_feria_colegios`). SearchHub consulta esa tabla directamente y enlaza cada colegio a su feria con el colegio ya seleccionado.

## Características

- Widget **SearchHub** en la categoría *Grupo Eureka* de Elementor.
- Widget **SearchHub Icono**: una lupa que lleva a la página de resultados (para el inicio o la cabecera).
- Tipo de búsqueda por widget: colegios, productos, páginas o todo.
- Shortcodes para usar el buscador, la página de resultados y el icono sin Elementor.
- Textos y estilos 100 % editables desde Elementor.
- Resultados en tarjetas con botón «Comprar» (productos) o «Ver más» (colegios y páginas).
- Botones de resultados personalizables: texto, tipografía, colores, hover, radio y espaciado.
- Búsqueda sin distinguir tildes ni mayúsculas.
- Resultados de colegios con logo/inicial y número de paquetes.
- Opción de ir directo a la feria cuando hay un solo colegio.
- Página de resultados opcional para poner el buscador en el header.
- La página de resultados se puede editar con Elementor usando el shortcode `[searchhub_resultados]`.
- Enlace directo a la página de resultados desde la lista de plugins.
- Actualizaciones desde las releases de GitHub.

## Instalación

1. Descarga `searchhub-vX.Y.Z.zip` desde la última release.
2. En WordPress: *Plugins → Añadir nuevo → Subir plugin*.
3. Activa **SearchHub**.
4. Se crea la página *Resultados de búsqueda* con `[searchhub_resultados]`.
5. En Elementor busca el widget **SearchHub** y arrástralo.

## Shortcodes

### Caja de búsqueda

```text
[ge_buscador tipo="colegios"]
```

| Atributo | Valores | Por defecto |
| --- | --- | --- |
| `tipo` | `colegios`, `productos`, `paginas`, `todo` | `colegios` |
| `label` | texto | según el tipo |
| `placeholder` | texto | según el tipo |
| `boton` | texto | `Buscar` |
| `boton_producto` | texto | `Comprar` |
| `boton_ver` | texto | `Ver más` |
| `limite` | número | `12` |
| `mostrar` | `yes`, `no` | `yes` |
| `directo` | `yes`, `no` | `no` |
| `ver_todos` | `yes`, `no` | `yes` |
| `sin_resultados` | texto | — |
| `pagina_resultados` | ID o URL | página actual |
| `ocultar_boton` | `yes`, `no` | `no` |
| `clase` | clase CSS | — |

### Página de resultados

```text
[searchhub_resultados]
```

| Atributo | Valores | Por defecto |
| --- | --- | --- |
| `tipo` | `auto`, `colegios`, `productos`, `paginas`, `todo` | `auto` |
| `limite` | número | `12` |
| `ver_todos` | `yes`, `no` | `yes` |
| `sin_resultados` | texto | — |
| `form` | `yes`, `no` | `yes` |
| `label`, `placeholder`, `boton` | texto | según el tipo |
| `boton_producto` | texto | `Comprar` |
| `boton_ver` | texto | `Ver más` |
| `directo` | `yes`, `no` | `no` |
| `pagina_resultados` | ID o URL | página actual |
| `clase` | clase CSS | — |

### Página de resultados editable

Crea una página con Elementor y coloca `[searchhub_resultados]` en un widget de Shortcode. Así diseñas el fondo, las columnas y los títulos de la página; los resultados salen dentro como tarjetas.

Si el buscador del header tiene activada la opción de ir directo al colegio único, la página de resultados hace la redirección automáticamente. También puedes forzarla con `directo="yes"`.

> Importante: `[searchhub]` es solo la caja de búsqueda. Para la página de resultados usa `[searchhub_resultados]`. (También funcionan los nombres anteriores `[ge_buscador]` y `[ge_buscador_resultados]`).

### Icono de búsqueda

```text
[searchhub_icono]
```

Icono (lupa) que al hacer clic lleva a la página de resultados, con el formulario listo para escribir.

| Atributo | Valores | Por defecto |
| --- | --- | --- |
| `pagina` | ID, slug o URL | página de resultados del plugin |
| `tipo` | `colegios`, `productos`, `paginas`, `entradas`, `todo` | el de la página |
| `texto` | texto junto al icono | vacío (solo icono) |
| `titulo` | texto del tooltip y del `aria-label` | `Buscar` |
| `tamano` | px, em, rem o % | `24` (px) |
| `color` | `#hex` o `transparent` | `#006d8f` |
| `fondo` | `#hex` o `transparent` | transparent |
| `radio` | px o % | `50%` |
| `pad`, `gap` | medidas CSS | `.5em` |
| `clase` | clases CSS | — |
| `blank` | `yes`, `no` | `no` |

Ejemplos:

```text
[searchhub_icono]
[searchhub_icono texto="Buscar" tipo="productos"]
[searchhub_icono pagina="catalogo" color="#ffffff" fondo="#006d8f" radio="8px" tamano="28"]
```

En Elementor está el widget **SearchHub Icono** (misma categoría *Grupo Eureka*): eliges la página de destino, el tipo de búsqueda, el texto y todos los estilos (tamaño, colores normal/hover, radio, espaciado, tipografía y alineación).

## Estructura

```text
searchhub/
├── searchhub.php
├── class-ge-buscador-widget.php
├── class-ge-buscador-icono-widget.php
├── includes/
│   └── class-ge-buscador-updater.php
├── readme.txt
└── README.md
```

## Actualizaciones

El plugin lee el header `SearchHub Repo: mayquiperu/ge-buscador` y consulta las releases de GitHub.

Para publicar una versión:

1. Sube el número de versión en `ge-buscador.php` (header y constante) y en `readme.txt`.
2. Genera el zip con la carpeta interna `ge-buscador` y el nombre `searchhub-vX.Y.Z.zip`.
3. Crea una release con etiqueta `vX.Y.Z` y adjunta ese asset (también se acepta `searchhub.zip`).
4. WordPress mostrará la actualización en *Plugins* en un máximo de 12 horas (o al borrar el transient `ge_buscador_updater_latest`).

## Licencia

GPLv2 o posterior.
