# Recursos Educativos DGE - Grid y Filtros

Bloque Gutenberg dinamico para mostrar recursos educativos con buscador, filtros, ordenamiento, paginacion AJAX y multiples layouts.

## Version 2.3.0

Ajuste especifico para el sitio Mendoza/DGE donde los filtros no son taxonomias separadas, sino universos dentro de la taxonomia nativa `category`.

Configuracion recomendada:

- Post type: `post`
- Filtro 1 taxonomia: `category`
- Filtro 1 categoria padre: `area-curricular`
- Filtro 2 taxonomia: `category`
- Filtro 2 categoria padre: `niveles-modalidades`
- Filtro 3 taxonomia: `category`
- Filtro 3 categoria padre: `destinatarios`
- Meta principal: `category` + padre `area-curricular`
- Badge: `category` + padre `niveles-modalidades`

El plugin muestra los descendientes de cada categoria padre y consulta los posts con relacion AND entre universos.

## Cambios 2.3.0

- Se agrega busqueda AJAX en vivo al buscador superior.
- La busqueda en vivo usa debounce configurable para evitar consultas excesivas.
- Las peticiones anteriores se cancelan con `AbortController` cuando el usuario sigue tipeando.
- Se agregan controles en Gutenberg para activar/desactivar busqueda en vivo, retardo y caracteres minimos.
- La busqueda conserva filtros activos, ordenamiento y paginacion AJAX.

## Cambios 2.2.0

- Nuevo layout general: `Listado`.
- El layout `Listado` muestra una entrada por fila con imagen izquierda de 120px, texto a la derecha, titulo destacado, fecha, extracto y badge.
- Ajuste responsive para imagen de 96px en movil.
