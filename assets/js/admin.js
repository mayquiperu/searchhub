/**
 * SearchHub - comportamiento de la página de administración.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// Mostrar/ocultar el modo de coincidencia según el checkbox "exactas".
		var exact = document.getElementById('sh-exact');
		var modeWrap = document.getElementById('sh-exact-mode-wrap');
		if (exact && modeWrap) {
			exact.addEventListener('change', function () {
				modeWrap.hidden = !exact.checked;
			});
		}

		// Mostrar/ocultar el ancho personalizado según el tamaño elegido.
		var size = document.getElementById('sh-size');
		var widthWrap = document.getElementById('sh-custom-width-wrap');
		if (size && widthWrap) {
			size.addEventListener('change', function () {
				widthWrap.hidden = size.value !== 'custom';
			});
		}
	});
})();
