# Publicar una actualización de SearchHub

1. Actualiza la versión en `searchhub.php` (header `Version` y constante `GE_BUSCADOR_VERSION`) y el changelog en `readme.txt`.
2. Haz commit y sube la rama `main`.
3. Crea y sube una etiqueta con exactamente la misma versión, con una `v` delante:

```bash
git tag v1.4.1
git push origin v1.4.1
```

GitHub Actions creará la release y adjuntará `searchhub-vX.Y.Z.zip` y `searchhub.zip`, ambos con la carpeta raíz `searchhub/` que necesita el actualizador. No uses el ZIP «Source code» de GitHub.

WordPress puede tardar hasta 12 horas en volver a consultar GitHub (caché del actualizador). En Escritorio → Actualizaciones puedes comprobarlo manualmente.
