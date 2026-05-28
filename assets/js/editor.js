( function ( wp ) {
    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody = wp.components.PanelBody;
    var ToggleControl = wp.components.ToggleControl;
    var RangeControl = wp.components.RangeControl;
    var SelectControl = wp.components.SelectControl;
    var TextControl = wp.components.TextControl;
    var Spinner = wp.components.Spinner;
    var Notice = wp.components.Notice;
    var useSelect = wp.data.useSelect;
    var ServerSideRender = wp.serverSideRender;

    function taxonomyOptions( taxonomies ) {
        var opts = [ { label: __( 'No usar', 'recursos-educativos-dge' ), value: '' } ];
        if ( ! taxonomies ) {
            return opts;
        }
        return opts.concat( taxonomies.map( function ( tax ) {
            return { label: tax.name + ' (' + tax.slug + ')', value: tax.slug };
        } ) );
    }

    wp.blocks.registerBlockType( 'recursos-educativos-dge/filter-grid', {
        title: __( 'Recursos: filtros y grid', 'recursos-educativos-dge' ),
        description: __( 'Buscador, filtros por taxonomias y grid de recursos educativos.', 'recursos-educativos-dge' ),
        icon: 'screenoptions',
        category: 'widgets',
        attributes: {
            headingText: { type: 'string', default: 'Recursos Educativos' },
            postType: { type: 'string', default: 'post' },
            postsPerPage: { type: 'number', default: 9 },
            columns: { type: 'number', default: 3 },
            columnsTablet: { type: 'number', default: 2 },
            columnsMobile: { type: 'number', default: 1 },
            gap: { type: 'number', default: 22 },
            layoutStyle: { type: 'string', default: 'sidebar' },
            cardStyle: { type: 'string', default: 'resource-card' },
            queryPrefix: { type: 'string', default: 'redge' },
            enableSearch: { type: 'boolean', default: true },
            enableLiveSearch: { type: 'boolean', default: true },
            liveSearchDelay: { type: 'number', default: 350 },
            liveSearchMinChars: { type: 'number', default: 1 },
            searchPlaceholder: { type: 'string', default: 'Buscar recursos educativos...' },
            enableSort: { type: 'boolean', default: true },
            defaultSort: { type: 'string', default: 'date_desc' },
            enablePagination: { type: 'boolean', default: true },
            showFilterCounts: { type: 'boolean', default: true },
            showResultCount: { type: 'boolean', default: true },
            showClearButton: { type: 'boolean', default: true },
            filterOneTaxonomy: { type: 'string', default: 'category' },
            filterOneLabel: { type: 'string', default: 'Área curricular' },
            filterOneParentSlug: { type: 'string', default: 'area-curricular' },
            filterTwoTaxonomy: { type: 'string', default: 'category' },
            filterTwoLabel: { type: 'string', default: 'Niveles/Modalidades' },
            filterTwoParentSlug: { type: 'string', default: 'niveles-modalidades' },
            filterThreeTaxonomy: { type: 'string', default: 'category' },
            filterThreeLabel: { type: 'string', default: 'Destinatarios' },
            filterThreeParentSlug: { type: 'string', default: 'destinatarios' },
            primaryMetaTaxonomy: { type: 'string', default: 'category' },
            primaryMetaParentSlug: { type: 'string', default: 'area-curricular' },
            badgeTaxonomy: { type: 'string', default: 'category' },
            badgeParentSlug: { type: 'string', default: 'niveles-modalidades' },
            showImage: { type: 'boolean', default: true },
            imageSize: { type: 'string', default: 'medium_large' },
            imageRatio: { type: 'string', default: '16-9' },
            showDate: { type: 'boolean', default: true },
            showPrimaryMetaTaxonomy: { type: 'boolean', default: true },
            showExcerpt: { type: 'boolean', default: true },
            excerptLength: { type: 'number', default: 18 },
            showBadge: { type: 'boolean', default: true },
            openNewTab: { type: 'boolean', default: false },
            noResultsText: { type: 'string', default: 'No se encontraron recursos con los filtros seleccionados.' }
        },
        edit: function ( props ) {
            var attrs = props.attributes;
            var setAttributes = props.setAttributes;

            var postTypes = useSelect( function ( select ) {
                var pts = select( 'core' ).getPostTypes( { per_page: -1 } );
                if ( ! pts ) return null;
                return pts
                    .filter( function ( pt ) { return pt.viewable; } )
                    .map( function ( pt ) { return { label: pt.labels.singular_name + ' (' + pt.slug + ')', value: pt.slug }; } );
            }, [] );

            var taxonomies = useSelect( function ( select ) {
                var txs = select( 'core' ).getTaxonomies( { per_page: -1 } );
                if ( ! txs ) return null;
                return txs.filter( function ( tx ) {
                    return tx.types && tx.types.indexOf( attrs.postType ) !== -1;
                } );
            }, [ attrs.postType ] );

            var taxOpts = taxonomyOptions( taxonomies );

            var inspector = el(
                InspectorControls,
                null,
                el(
                    PanelBody,
                    { title: __( 'Consulta', 'recursos-educativos-dge' ), initialOpen: true },
                    el( TextControl, {
                        label: __( 'Titulo del bloque', 'recursos-educativos-dge' ),
                        value: attrs.headingText,
                        onChange: function ( value ) { setAttributes( { headingText: value } ); }
                    } ),
                    ! postTypes ? el( Spinner, null ) : el( SelectControl, {
                        label: __( 'Post type', 'recursos-educativos-dge' ),
                        value: attrs.postType,
                        options: postTypes,
                        onChange: function ( value ) { setAttributes( { postType: value } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Recursos por pagina', 'recursos-educativos-dge' ),
                        value: attrs.postsPerPage,
                        min: 1,
                        max: 60,
                        onChange: function ( value ) { setAttributes( { postsPerPage: value } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Orden inicial', 'recursos-educativos-dge' ),
                        value: attrs.defaultSort,
                        options: [
                            { label: __( 'Mas recientes', 'recursos-educativos-dge' ), value: 'date_desc' },
                            { label: __( 'Mas antiguos', 'recursos-educativos-dge' ), value: 'date_asc' },
                            { label: 'A-Z', value: 'title_asc' },
                            { label: 'Z-A', value: 'title_desc' }
                        ],
                        onChange: function ( value ) { setAttributes( { defaultSort: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Prefijo de query vars', 'recursos-educativos-dge' ),
                        help: __( 'Usalo para evitar conflictos si hay mas de un bloque en la misma pagina. Ej: redge, rec1.', 'recursos-educativos-dge' ),
                        value: attrs.queryPrefix,
                        onChange: function ( value ) { setAttributes( { queryPrefix: value } ); }
                    } )
                ),
                el(
                    PanelBody,
                    { title: __( 'Filtros', 'recursos-educativos-dge' ), initialOpen: false },
                    ! taxonomies ? el( Spinner, null ) : null,
                    taxonomies && ! taxonomies.length ? el( Notice, { status: 'warning', isDismissible: false }, __( 'El post type seleccionado no tiene taxonomias visibles por REST.', 'recursos-educativos-dge' ) ) : null,
                    el( Notice, { status: 'info', isDismissible: false }, __( 'Para este portal usa Taxonomía: category y limita cada filtro por el slug de su categoría padre.', 'recursos-educativos-dge' ) ),
                    el( TextControl, {
                        label: __( 'Etiqueta filtro 1', 'recursos-educativos-dge' ),
                        value: attrs.filterOneLabel,
                        onChange: function ( value ) { setAttributes( { filterOneLabel: value } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Taxonomia filtro 1', 'recursos-educativos-dge' ),
                        value: attrs.filterOneTaxonomy,
                        options: taxOpts,
                        onChange: function ( value ) { setAttributes( { filterOneTaxonomy: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Slug categoria padre filtro 1', 'recursos-educativos-dge' ),
                        help: 'area-curricular',
                        value: attrs.filterOneParentSlug,
                        onChange: function ( value ) { setAttributes( { filterOneParentSlug: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Etiqueta filtro 2', 'recursos-educativos-dge' ),
                        value: attrs.filterTwoLabel,
                        onChange: function ( value ) { setAttributes( { filterTwoLabel: value } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Taxonomia filtro 2', 'recursos-educativos-dge' ),
                        value: attrs.filterTwoTaxonomy,
                        options: taxOpts,
                        onChange: function ( value ) { setAttributes( { filterTwoTaxonomy: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Slug categoria padre filtro 2', 'recursos-educativos-dge' ),
                        help: 'niveles-modalidades',
                        value: attrs.filterTwoParentSlug,
                        onChange: function ( value ) { setAttributes( { filterTwoParentSlug: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Etiqueta filtro 3', 'recursos-educativos-dge' ),
                        value: attrs.filterThreeLabel,
                        onChange: function ( value ) { setAttributes( { filterThreeLabel: value } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Taxonomia filtro 3', 'recursos-educativos-dge' ),
                        value: attrs.filterThreeTaxonomy,
                        options: taxOpts,
                        onChange: function ( value ) { setAttributes( { filterThreeTaxonomy: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Slug categoria padre filtro 3', 'recursos-educativos-dge' ),
                        help: 'destinatarios',
                        value: attrs.filterThreeParentSlug,
                        onChange: function ( value ) { setAttributes( { filterThreeParentSlug: value } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Mostrar conteo por termino', 'recursos-educativos-dge' ),
                        checked: attrs.showFilterCounts,
                        onChange: function ( value ) { setAttributes( { showFilterCounts: value } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Mostrar boton limpiar', 'recursos-educativos-dge' ),
                        checked: attrs.showClearButton,
                        onChange: function ( value ) { setAttributes( { showClearButton: value } ); }
                    } )
                ),
                el(
                    PanelBody,
                    { title: __( 'Layout', 'recursos-educativos-dge' ), initialOpen: false },
                    el( SelectControl, {
                        label: __( 'Layout general', 'recursos-educativos-dge' ),
                        value: attrs.layoutStyle,
                        options: [
                            { label: __( 'Sidebar + grid', 'recursos-educativos-dge' ), value: 'sidebar' },
                            { label: __( 'Filtros superiores + grid', 'recursos-educativos-dge' ), value: 'topbar' },
                            { label: __( 'Lista compacta', 'recursos-educativos-dge' ), value: 'compact-list' },
                            { label: __( 'Listado', 'recursos-educativos-dge' ), value: 'listado' },
                            { label: __( 'Grid limpio', 'recursos-educativos-dge' ), value: 'clean-grid' }
                        ],
                        onChange: function ( value ) { setAttributes( { layoutStyle: value } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Estilo de tarjeta', 'recursos-educativos-dge' ),
                        value: attrs.cardStyle,
                        options: [
                            { label: __( 'Recurso con sombra', 'recursos-educativos-dge' ), value: 'resource-card' },
                            { label: __( 'Minimal', 'recursos-educativos-dge' ), value: 'minimal' },
                            { label: __( 'Sin borde', 'recursos-educativos-dge' ), value: 'borderless' }
                        ],
                        onChange: function ( value ) { setAttributes( { cardStyle: value } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Columnas desktop', 'recursos-educativos-dge' ),
                        value: attrs.columns,
                        min: 1,
                        max: 6,
                        onChange: function ( value ) { setAttributes( { columns: value } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Columnas tablet', 'recursos-educativos-dge' ),
                        value: attrs.columnsTablet,
                        min: 1,
                        max: 6,
                        onChange: function ( value ) { setAttributes( { columnsTablet: value } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Columnas movil', 'recursos-educativos-dge' ),
                        value: attrs.columnsMobile,
                        min: 1,
                        max: 3,
                        onChange: function ( value ) { setAttributes( { columnsMobile: value } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Separacion', 'recursos-educativos-dge' ),
                        value: attrs.gap,
                        min: 0,
                        max: 60,
                        onChange: function ( value ) { setAttributes( { gap: value } ); }
                    } )
                ),
                el(
                    PanelBody,
                    { title: __( 'Tarjeta', 'recursos-educativos-dge' ), initialOpen: false },
                    el( ToggleControl, {
                        label: __( 'Mostrar imagen', 'recursos-educativos-dge' ),
                        checked: attrs.showImage,
                        onChange: function ( value ) { setAttributes( { showImage: value } ); }
                    } ),
                    attrs.showImage ? el( TextControl, {
                        label: __( 'Tamano de imagen', 'recursos-educativos-dge' ),
                        help: __( 'Ej: thumbnail, medium, medium_large, large, full o un tamano registrado por el tema.', 'recursos-educativos-dge' ),
                        value: attrs.imageSize,
                        onChange: function ( value ) { setAttributes( { imageSize: value } ); }
                    } ) : null,
                    attrs.showImage ? el( SelectControl, {
                        label: __( 'Proporcion de imagen', 'recursos-educativos-dge' ),
                        value: attrs.imageRatio,
                        options: [
                            { label: 'auto', value: 'auto' },
                            { label: '1:1', value: '1-1' },
                            { label: '4:3', value: '4-3' },
                            { label: '3:2', value: '3-2' },
                            { label: '16:9', value: '16-9' }
                        ],
                        onChange: function ( value ) { setAttributes( { imageRatio: value } ); }
                    } ) : null,
                    el( ToggleControl, {
                        label: __( 'Mostrar fecha', 'recursos-educativos-dge' ),
                        checked: attrs.showDate,
                        onChange: function ( value ) { setAttributes( { showDate: value } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Mostrar taxonomia principal en meta', 'recursos-educativos-dge' ),
                        checked: attrs.showPrimaryMetaTaxonomy,
                        onChange: function ( value ) { setAttributes( { showPrimaryMetaTaxonomy: value } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Taxonomia principal en meta', 'recursos-educativos-dge' ),
                        value: attrs.primaryMetaTaxonomy,
                        options: taxOpts,
                        onChange: function ( value ) { setAttributes( { primaryMetaTaxonomy: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Slug padre meta principal', 'recursos-educativos-dge' ),
                        help: 'area-curricular',
                        value: attrs.primaryMetaParentSlug,
                        onChange: function ( value ) { setAttributes( { primaryMetaParentSlug: value } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Mostrar extracto', 'recursos-educativos-dge' ),
                        checked: attrs.showExcerpt,
                        onChange: function ( value ) { setAttributes( { showExcerpt: value } ); }
                    } ),
                    attrs.showExcerpt ? el( RangeControl, {
                        label: __( 'Palabras del extracto', 'recursos-educativos-dge' ),
                        value: attrs.excerptLength,
                        min: 0,
                        max: 80,
                        onChange: function ( value ) { setAttributes( { excerptLength: value } ); }
                    } ) : null,
                    el( ToggleControl, {
                        label: __( 'Mostrar badge', 'recursos-educativos-dge' ),
                        checked: attrs.showBadge,
                        onChange: function ( value ) { setAttributes( { showBadge: value } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Taxonomia del badge', 'recursos-educativos-dge' ),
                        value: attrs.badgeTaxonomy,
                        options: taxOpts,
                        onChange: function ( value ) { setAttributes( { badgeTaxonomy: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Slug padre badge', 'recursos-educativos-dge' ),
                        help: 'niveles-modalidades',
                        value: attrs.badgeParentSlug,
                        onChange: function ( value ) { setAttributes( { badgeParentSlug: value } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Abrir enlaces en nueva pestana', 'recursos-educativos-dge' ),
                        checked: attrs.openNewTab,
                        onChange: function ( value ) { setAttributes( { openNewTab: value } ); }
                    } )
                ),
                el(
                    PanelBody,
                    { title: __( 'Controles visibles', 'recursos-educativos-dge' ), initialOpen: false },
                    el( ToggleControl, {
                        label: __( 'Buscador', 'recursos-educativos-dge' ),
                        checked: attrs.enableSearch,
                        onChange: function ( value ) { setAttributes( { enableSearch: value } ); }
                    } ),
                    attrs.enableSearch ? el( TextControl, {
                        label: __( 'Placeholder del buscador', 'recursos-educativos-dge' ),
                        value: attrs.searchPlaceholder,
                        onChange: function ( value ) { setAttributes( { searchPlaceholder: value } ); }
                    } ) : null,
                    attrs.enableSearch ? el( ToggleControl, {
                        label: __( 'Busqueda AJAX en vivo', 'recursos-educativos-dge' ),
                        help: __( 'Actualiza resultados mientras el usuario escribe, con debounce y cancelacion de peticiones anteriores.', 'recursos-educativos-dge' ),
                        checked: attrs.enableLiveSearch,
                        onChange: function ( value ) { setAttributes( { enableLiveSearch: value } ); }
                    } ) : null,
                    attrs.enableSearch && attrs.enableLiveSearch ? el( RangeControl, {
                        label: __( 'Retardo de busqueda en vivo (ms)', 'recursos-educativos-dge' ),
                        value: attrs.liveSearchDelay,
                        min: 150,
                        max: 1200,
                        step: 50,
                        onChange: function ( value ) { setAttributes( { liveSearchDelay: value } ); }
                    } ) : null,
                    attrs.enableSearch && attrs.enableLiveSearch ? el( RangeControl, {
                        label: __( 'Caracteres minimos para buscar', 'recursos-educativos-dge' ),
                        value: attrs.liveSearchMinChars,
                        min: 0,
                        max: 5,
                        onChange: function ( value ) { setAttributes( { liveSearchMinChars: value } ); }
                    } ) : null,
                    el( ToggleControl, {
                        label: __( 'Ordenamiento', 'recursos-educativos-dge' ),
                        checked: attrs.enableSort,
                        onChange: function ( value ) { setAttributes( { enableSort: value } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Paginacion', 'recursos-educativos-dge' ),
                        checked: attrs.enablePagination,
                        onChange: function ( value ) { setAttributes( { enablePagination: value } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Conteo total', 'recursos-educativos-dge' ),
                        checked: attrs.showResultCount,
                        onChange: function ( value ) { setAttributes( { showResultCount: value } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Texto sin resultados', 'recursos-educativos-dge' ),
                        value: attrs.noResultsText,
                        onChange: function ( value ) { setAttributes( { noResultsText: value } ); }
                    } )
                )
            );

            return el(
                'div',
                { className: 'redge-editor-wrapper' },
                inspector,
                el( ServerSideRender, {
                    block: 'recursos-educativos-dge/filter-grid',
                    attributes: attrs
                } )
            );
        },
        save: function () {
            return null;
        }
    } );
} )( window.wp );
