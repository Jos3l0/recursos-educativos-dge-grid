<?php
/**
 * Plugin Name: Recursos Educativos DGE - Grid y Filtros
 * Description: Bloque Gutenberg para mostrar recursos educativos con buscador, filtros por taxonomias, ordenamiento, paginacion y multiples layouts.
 * Version: 2.3.0
 * Author: Equipo Portal Educativo Gob. de Mendoza
 * License: GPL2+
 * Text Domain: recursos-educativos-dge
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Recursos_Educativos_DGE_Grid {
    const VERSION    = '2.3.0';
    const BLOCK      = 'recursos-educativos-dge/filter-grid';
    const REST_NS    = 'recursos-educativos-dge/v1';
    const REST_ROUTE = '/resources';

    public function __construct() {
        add_action( 'init', array( $this, 'register_block' ) );
        add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );
    }

    public function register_block() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        $base_url = plugin_dir_url( __FILE__ );

        wp_register_script(
            'recursos-educativos-dge-editor',
            $base_url . 'assets/js/editor.js',
            array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-server-side-render' ),
            self::VERSION,
            true
        );

        wp_register_script(
            'recursos-educativos-dge-frontend',
            $base_url . 'assets/js/frontend.js',
            array(),
            self::VERSION,
            true
        );

        wp_register_style(
            'recursos-educativos-dge-frontend',
            $base_url . 'assets/css/frontend.css',
            array(),
            self::VERSION
        );

        wp_register_style(
            'recursos-educativos-dge-editor',
            $base_url . 'assets/css/editor.css',
            array(),
            self::VERSION
        );

        register_block_type(
            self::BLOCK,
            array(
                'api_version'     => 2,
                'editor_script'   => 'recursos-educativos-dge-editor',
                'editor_style'    => 'recursos-educativos-dge-editor',
                'style'           => 'recursos-educativos-dge-frontend',
                'script'          => 'recursos-educativos-dge-frontend',
                'render_callback' => array( $this, 'render' ),
                'attributes'      => $this->get_block_attributes(),
            )
        );
    }

    public function register_rest_route() {
        register_rest_route(
            self::REST_NS,
            self::REST_ROUTE,
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'rest_render_resources' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'attributes' => array(
                        'required' => true,
                        'type'     => 'object',
                    ),
                    'state'      => array(
                        'required' => false,
                        'type'     => 'object',
                    ),
                ),
            )
        );
    }

    public function rest_render_resources( WP_REST_Request $request ) {
        $attributes = $request->get_param( 'attributes' );
        $state      = $request->get_param( 'state' );

        if ( ! is_array( $attributes ) ) {
            $attributes = array();
        }
        if ( ! is_array( $state ) ) {
            $state = array();
        }

        $atts  = $this->sanitize_attributes( $attributes );
        $state = $this->sanitize_state( $state, $atts );
        $data  = $this->query_resources( $atts, $state );

        return rest_ensure_response(
            array(
                'html'       => $this->render_results( $atts, $data, $state ),
                'total'      => (int) $data['total'],
                'maxPages'   => (int) $data['max_pages'],
                'page'       => (int) $state['page'],
                'countLabel' => $this->get_count_label( (int) $data['total'], $atts ),
            )
        );
    }

    private function get_block_attributes() {
        return array(
            'headingText'             => array( 'type' => 'string', 'default' => 'Recursos Educativos' ),
            'postType'                => array( 'type' => 'string', 'default' => 'post' ),
            'postsPerPage'            => array( 'type' => 'number', 'default' => 9 ),
            'columns'                 => array( 'type' => 'number', 'default' => 3 ),
            'columnsTablet'           => array( 'type' => 'number', 'default' => 2 ),
            'columnsMobile'           => array( 'type' => 'number', 'default' => 1 ),
            'gap'                     => array( 'type' => 'number', 'default' => 22 ),
            'layoutStyle'             => array( 'type' => 'string', 'default' => 'sidebar' ),
            'cardStyle'               => array( 'type' => 'string', 'default' => 'resource-card' ),
            'queryPrefix'             => array( 'type' => 'string', 'default' => 'redge' ),
            'enableSearch'            => array( 'type' => 'boolean', 'default' => true ),
            'enableLiveSearch'        => array( 'type' => 'boolean', 'default' => true ),
            'liveSearchDelay'         => array( 'type' => 'number', 'default' => 350 ),
            'liveSearchMinChars'      => array( 'type' => 'number', 'default' => 1 ),
            'searchPlaceholder'       => array( 'type' => 'string', 'default' => 'Buscar recursos educativos...' ),
            'enableSort'              => array( 'type' => 'boolean', 'default' => true ),
            'defaultSort'             => array( 'type' => 'string', 'default' => 'date_desc' ),
            'enablePagination'        => array( 'type' => 'boolean', 'default' => true ),
            'showFilterCounts'        => array( 'type' => 'boolean', 'default' => true ),
            'showResultCount'         => array( 'type' => 'boolean', 'default' => true ),
            'showClearButton'         => array( 'type' => 'boolean', 'default' => true ),
            'filterOneTaxonomy'       => array( 'type' => 'string', 'default' => 'category' ),
            'filterOneLabel'          => array( 'type' => 'string', 'default' => 'Área curricular' ),
            'filterOneParentSlug'     => array( 'type' => 'string', 'default' => 'area-curricular' ),
            'filterTwoTaxonomy'       => array( 'type' => 'string', 'default' => 'category' ),
            'filterTwoLabel'          => array( 'type' => 'string', 'default' => 'Niveles/Modalidades' ),
            'filterTwoParentSlug'     => array( 'type' => 'string', 'default' => 'niveles-modalidades' ),
            'filterThreeTaxonomy'     => array( 'type' => 'string', 'default' => 'category' ),
            'filterThreeLabel'        => array( 'type' => 'string', 'default' => 'Destinatarios' ),
            'filterThreeParentSlug'   => array( 'type' => 'string', 'default' => 'destinatarios' ),
            'primaryMetaTaxonomy'     => array( 'type' => 'string', 'default' => 'category' ),
            'primaryMetaParentSlug'   => array( 'type' => 'string', 'default' => 'area-curricular' ),
            'badgeTaxonomy'           => array( 'type' => 'string', 'default' => 'category' ),
            'badgeParentSlug'         => array( 'type' => 'string', 'default' => 'niveles-modalidades' ),
            'showImage'               => array( 'type' => 'boolean', 'default' => true ),
            'imageSize'               => array( 'type' => 'string', 'default' => 'medium_large' ),
            'imageRatio'              => array( 'type' => 'string', 'default' => '16-9' ),
            'showDate'                => array( 'type' => 'boolean', 'default' => true ),
            'showPrimaryMetaTaxonomy' => array( 'type' => 'boolean', 'default' => true ),
            'showExcerpt'             => array( 'type' => 'boolean', 'default' => true ),
            'excerptLength'           => array( 'type' => 'number', 'default' => 18 ),
            'showBadge'               => array( 'type' => 'boolean', 'default' => true ),
            'openNewTab'              => array( 'type' => 'boolean', 'default' => false ),
            'noResultsText'           => array( 'type' => 'string', 'default' => 'No se encontraron recursos con los filtros seleccionados.' ),
        );
    }

    public function render( $attributes ) {
        $atts  = $this->sanitize_attributes( is_array( $attributes ) ? $attributes : array() );
        $state = $this->get_state_from_request( $atts );
        $data  = $this->query_resources( $atts, $state );
        $uid   = wp_unique_id( 'redge-' );

        $classes = array(
            'redge-wrap',
            'redge-layout-' . $atts['layoutStyle'],
            'redge-cardstyle-' . $atts['cardStyle'],
        );

        $style = sprintf(
            '--redge-cols:%d;--redge-cols-t:%d;--redge-cols-m:%d;--redge-gap:%dpx;',
            (int) $atts['columns'],
            (int) $atts['columnsTablet'],
            (int) $atts['columnsMobile'],
            (int) $atts['gap']
        );

        $json_atts = wp_json_encode( $atts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT );
        if ( false === $json_atts ) {
            $json_atts = '{}';
        }

        ob_start();
        ?>
        <section id="<?php echo esc_attr( $uid ); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( $style ); ?>" data-redge-block="1" data-redge-rest-url="<?php echo esc_url( rest_url( self::REST_NS . self::REST_ROUTE ) ); ?>" data-redge-attributes="<?php echo esc_attr( $json_atts ); ?>">
            <?php if ( '' !== $atts['headingText'] || $atts['enableSearch'] || $atts['showResultCount'] ) : ?>
                <div class="redge-toolbar">
                    <?php if ( '' !== $atts['headingText'] ) : ?>
                        <h2 class="redge-heading"><?php echo esc_html( $atts['headingText'] ); ?></h2>
                    <?php endif; ?>

                    <?php if ( $atts['enableSearch'] ) : ?>
                        <form class="redge-search-form" method="get" action="<?php echo esc_url( $this->get_current_url() ); ?>" data-redge-search-form>
                            <label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>-search"><?php echo esc_html__( 'Buscar recursos', 'recursos-educativos-dge' ); ?></label>
                            <input id="<?php echo esc_attr( $uid ); ?>-search" class="redge-search-input" type="search" name="<?php echo esc_attr( $atts['queryPrefix'] . '_buscar' ); ?>" value="<?php echo esc_attr( $state['search'] ); ?>" placeholder="<?php echo esc_attr( $atts['searchPlaceholder'] ); ?>" data-redge-search-input>
                            <button class="redge-search-button" type="submit"><?php echo esc_html__( 'Buscar', 'recursos-educativos-dge' ); ?></button>
                        </form>
                    <?php endif; ?>

                    <?php if ( $atts['showResultCount'] ) : ?>
                        <div class="redge-count" data-redge-count><?php echo esc_html( $this->get_count_label( (int) $data['total'], $atts ) ); ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="redge-main">
                <?php echo $this->render_filters( $atts, $state, $uid ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                <div class="redge-content">
                    <?php if ( $atts['enableSort'] ) : ?>
                        <div class="redge-sortbar">
                            <label for="<?php echo esc_attr( $uid ); ?>-sort"><?php echo esc_html__( 'Ordenar', 'recursos-educativos-dge' ); ?></label>
                            <select id="<?php echo esc_attr( $uid ); ?>-sort" class="redge-sort-select" name="<?php echo esc_attr( $atts['queryPrefix'] . '_orden' ); ?>" data-redge-sort>
                                <?php foreach ( $this->get_sort_options() as $value => $label ) : ?>
                                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $state['sort'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="redge-results" data-redge-results>
                        <?php echo $this->render_results( $atts, $data, $state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    private function sanitize_attributes( array $attributes ) {
        $defaults = array();
        foreach ( $this->get_block_attributes() as $key => $schema ) {
            $defaults[ $key ] = $schema['default'];
        }

        $atts = wp_parse_args( $attributes, $defaults );

        $atts['headingText']       = sanitize_text_field( (string) $atts['headingText'] );
        $atts['postType']          = sanitize_key( (string) $atts['postType'] );
        $atts['postsPerPage']      = max( 1, min( 60, absint( $atts['postsPerPage'] ) ) );
        $atts['columns']           = max( 1, min( 6, absint( $atts['columns'] ) ) );
        $atts['columnsTablet']     = max( 1, min( 6, absint( $atts['columnsTablet'] ) ) );
        $atts['columnsMobile']     = max( 1, min( 3, absint( $atts['columnsMobile'] ) ) );
        $atts['gap']               = max( 0, min( 60, absint( $atts['gap'] ) ) );
        $atts['layoutStyle']       = $this->sanitize_choice( $atts['layoutStyle'], array( 'sidebar', 'topbar', 'compact-list', 'listado', 'clean-grid' ), 'sidebar' );
        $atts['cardStyle']         = $this->sanitize_choice( $atts['cardStyle'], array( 'resource-card', 'minimal', 'borderless' ), 'resource-card' );
        $atts['queryPrefix']       = sanitize_key( (string) $atts['queryPrefix'] );
        $atts['queryPrefix']       = '' !== $atts['queryPrefix'] ? $atts['queryPrefix'] : 'redge';
        $atts['searchPlaceholder'] = sanitize_text_field( (string) $atts['searchPlaceholder'] );
        $atts['liveSearchDelay']   = max( 150, min( 1200, absint( $atts['liveSearchDelay'] ) ) );
        $atts['liveSearchMinChars'] = max( 0, min( 5, absint( $atts['liveSearchMinChars'] ) ) );
        $atts['defaultSort']       = $this->sanitize_choice( $atts['defaultSort'], array_keys( $this->get_sort_options() ), 'date_desc' );

        foreach ( array( 'enableSearch', 'enableLiveSearch', 'enableSort', 'enablePagination', 'showFilterCounts', 'showResultCount', 'showClearButton', 'showImage', 'showDate', 'showPrimaryMetaTaxonomy', 'showExcerpt', 'showBadge', 'openNewTab' ) as $bool_key ) {
            $atts[ $bool_key ] = ! empty( $atts[ $bool_key ] );
        }

        foreach ( array( 'filterOneTaxonomy', 'filterTwoTaxonomy', 'filterThreeTaxonomy', 'primaryMetaTaxonomy', 'badgeTaxonomy' ) as $tax_key ) {
            $atts[ $tax_key ] = sanitize_key( (string) $atts[ $tax_key ] );
        }

        foreach ( array( 'filterOneParentSlug', 'filterTwoParentSlug', 'filterThreeParentSlug', 'primaryMetaParentSlug', 'badgeParentSlug' ) as $slug_key ) {
            $atts[ $slug_key ] = sanitize_title( (string) $atts[ $slug_key ] );
        }

        $atts = $this->normalize_category_filter_attributes( $atts );

        foreach ( array( 'filterOneLabel', 'filterTwoLabel', 'filterThreeLabel', 'noResultsText' ) as $text_key ) {
            $atts[ $text_key ] = sanitize_text_field( (string) $atts[ $text_key ] );
        }

        $atts['imageSize']     = sanitize_key( (string) $atts['imageSize'] );
        $atts['imageRatio']    = $this->sanitize_choice( $atts['imageRatio'], array( 'auto', '1-1', '4-3', '3-2', '16-9' ), '16-9' );
        $atts['excerptLength'] = max( 0, min( 80, absint( $atts['excerptLength'] ) ) );

        if ( ! post_type_exists( $atts['postType'] ) || ! is_post_type_viewable( get_post_type_object( $atts['postType'] ) ) ) {
            $atts['postType'] = 'post';
        }

        return $atts;
    }

    private function normalize_category_filter_attributes( array $atts ) {
        $legacy_filters = array(
            'filterOne'   => array(
                'taxonomy_key' => 'filterOneTaxonomy',
                'parent_key'   => 'filterOneParentSlug',
                'legacy'       => 'area_tematica',
                'parent'       => 'area-curricular',
            ),
            'filterTwo'   => array(
                'taxonomy_key' => 'filterTwoTaxonomy',
                'parent_key'   => 'filterTwoParentSlug',
                'legacy'       => 'nivel_educativo',
                'parent'       => 'niveles-modalidades',
            ),
            'filterThree' => array(
                'taxonomy_key' => 'filterThreeTaxonomy',
                'parent_key'   => 'filterThreeParentSlug',
                'legacy'       => 'destinatarios',
                'parent'       => 'destinatarios',
            ),
        );

        foreach ( $legacy_filters as $config ) {
            $taxonomy_key = $config['taxonomy_key'];
            $parent_key   = $config['parent_key'];

            if ( $config['legacy'] === $atts[ $taxonomy_key ] || ! taxonomy_exists( $atts[ $taxonomy_key ] ) ) {
                $atts[ $taxonomy_key ] = 'category';
            }

            if ( 'category' === $atts[ $taxonomy_key ] && '' === $atts[ $parent_key ] ) {
                $atts[ $parent_key ] = $config['parent'];
            }
        }

        if ( 'area_tematica' === $atts['primaryMetaTaxonomy'] || ! taxonomy_exists( $atts['primaryMetaTaxonomy'] ) ) {
            $atts['primaryMetaTaxonomy'] = 'category';
        }

        if ( 'nivel_educativo' === $atts['badgeTaxonomy'] || ! taxonomy_exists( $atts['badgeTaxonomy'] ) ) {
            $atts['badgeTaxonomy'] = 'category';
        }

        if ( 'category' === $atts['primaryMetaTaxonomy'] && '' === $atts['primaryMetaParentSlug'] ) {
            $atts['primaryMetaParentSlug'] = 'area-curricular';
        }

        if ( 'category' === $atts['badgeTaxonomy'] && '' === $atts['badgeParentSlug'] ) {
            $atts['badgeParentSlug'] = 'niveles-modalidades';
        }

        return $atts;
    }

    private function sanitize_state( array $state, array $atts ) {
        $clean = array(
            'search'  => isset( $state['search'] ) ? sanitize_text_field( wp_unslash( (string) $state['search'] ) ) : '',
            'sort'    => isset( $state['sort'] ) ? sanitize_key( (string) $state['sort'] ) : $atts['defaultSort'],
            'page'    => isset( $state['page'] ) ? max( 1, absint( $state['page'] ) ) : 1,
            'filters' => array(),
        );

        if ( ! isset( $this->get_sort_options()[ $clean['sort'] ] ) ) {
            $clean['sort'] = $atts['defaultSort'];
        }

        $filters = isset( $state['filters'] ) && is_array( $state['filters'] ) ? $state['filters'] : array();
        foreach ( $this->get_filter_definitions( $atts ) as $filter ) {
            $filter_key = $filter['key'];
            $taxonomy   = $filter['taxonomy'];
            $values     = isset( $filters[ $filter_key ] ) ? $filters[ $filter_key ] : array();

            if ( empty( $values ) && isset( $filters[ $taxonomy ] ) ) {
                $values = $filters[ $taxonomy ];
            }

            $clean['filters'][ $filter_key ] = $this->clean_term_ids( $values );
        }

        return $clean;
    }

    private function get_state_from_request( array $atts ) {
        $prefix = $atts['queryPrefix'];
        $state  = array(
            'search'  => isset( $_GET[ $prefix . '_buscar' ] ) ? sanitize_text_field( wp_unslash( $_GET[ $prefix . '_buscar' ] ) ) : '',
            'sort'    => isset( $_GET[ $prefix . '_orden' ] ) ? sanitize_key( wp_unslash( $_GET[ $prefix . '_orden' ] ) ) : $atts['defaultSort'],
            'page'    => isset( $_GET[ $prefix . '_pagina' ] ) ? max( 1, absint( wp_unslash( $_GET[ $prefix . '_pagina' ] ) ) ) : 1,
            'filters' => array(),
        );

        foreach ( $this->get_filter_definitions( $atts ) as $filter ) {
            $name = $prefix . '_' . $filter['key'];
            $raw  = isset( $_GET[ $name ] ) ? wp_unslash( $_GET[ $name ] ) : array();
            $state['filters'][ $filter['key'] ] = $this->clean_term_ids( $raw );
        }

        return $this->sanitize_state( $state, $atts );
    }

    private function query_resources( array $atts, array $state ) {
        $sort = $this->parse_sort( $state['sort'] );

        $args = array(
            'post_type'              => $atts['postType'],
            'post_status'            => 'publish',
            'posts_per_page'         => $atts['postsPerPage'],
            'paged'                  => $state['page'],
            'orderby'                => $sort['orderby'],
            'order'                  => $sort['order'],
            'ignore_sticky_posts'    => true,
            'no_found_rows'          => false,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => true,
        );

        if ( '' !== $state['search'] ) {
            $args['s'] = $state['search'];
        }

        $tax_query = array( 'relation' => 'AND' );
        foreach ( $this->get_filter_definitions( $atts ) as $filter ) {
            $taxonomy   = $filter['taxonomy'];
            $filter_key = $filter['key'];

            if ( ! taxonomy_exists( $taxonomy ) || empty( $state['filters'][ $filter_key ] ) ) {
                continue;
            }

            $tax_query[] = array(
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => $state['filters'][ $filter_key ],
                'operator'         => 'IN',
                'include_children' => true,
            );
        }

        if ( count( $tax_query ) > 1 ) {
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query( $args );

        return array(
            'query'     => $query,
            'total'     => (int) $query->found_posts,
            'max_pages' => (int) $query->max_num_pages,
        );
    }

    private function render_filters( array $atts, array $state, $uid ) {
        $filters = $this->get_filter_definitions( $atts );
        if ( empty( $filters ) ) {
            return '';
        }

        ob_start();
        ?>
        <aside class="redge-filters" aria-label="<?php echo esc_attr__( 'Filtros de recursos', 'recursos-educativos-dge' ); ?>">
            <form class="redge-filter-form" method="get" action="<?php echo esc_url( $this->get_current_url() ); ?>" data-redge-filter-form>
                <div class="redge-filter-title"><?php echo esc_html__( 'Filtros', 'recursos-educativos-dge' ); ?></div>

                <?php foreach ( $filters as $filter ) : ?>
                    <?php
                    $terms = $this->get_filter_terms( $filter );

                    if ( empty( $terms ) ) {
                        continue;
                    }
                    ?>
                    <fieldset class="redge-filter-group" data-redge-taxonomy="<?php echo esc_attr( $filter['taxonomy'] ); ?>" data-redge-filter-key="<?php echo esc_attr( $filter['key'] ); ?>">
                        <legend><?php echo esc_html( $filter['label'] ); ?></legend>
                        <div class="redge-filter-options">
                            <?php foreach ( $terms as $term_item ) : ?>
                                <?php
                                $term     = $term_item['term'];
                                $depth    = (int) $term_item['depth'];
                                $input_id = $uid . '-' . $filter['key'] . '-' . (int) $term->term_id;
                                $checked  = in_array( (int) $term->term_id, $state['filters'][ $filter['key'] ] ?? array(), true );
                                ?>
                                <label class="redge-filter-option" style="--redge-depth:<?php echo esc_attr( (string) $depth ); ?>" for="<?php echo esc_attr( $input_id ); ?>">
                                    <input id="<?php echo esc_attr( $input_id ); ?>" type="checkbox" name="<?php echo esc_attr( $atts['queryPrefix'] . '_' . $filter['key'] ); ?>[]" value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php checked( $checked ); ?> data-redge-filter-input data-redge-taxonomy="<?php echo esc_attr( $filter['taxonomy'] ); ?>" data-redge-filter-key="<?php echo esc_attr( $filter['key'] ); ?>">
                                    <span class="redge-check" aria-hidden="true"></span>
                                    <span class="redge-option-name"><?php echo esc_html( $this->get_term_display_name( $term ) ); ?></span>
                                    <?php if ( $atts['showFilterCounts'] ) : ?>
                                        <span class="redge-option-count"><?php echo esc_html( '(' . (int) $term->count . ')' ); ?></span>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>

                <?php if ( $atts['showClearButton'] ) : ?>
                    <button class="redge-clear-button" type="button" data-redge-clear><?php echo esc_html__( 'Limpiar filtros', 'recursos-educativos-dge' ); ?></button>
                <?php endif; ?>
            </form>
        </aside>
        <?php
        return ob_get_clean();
    }

    private function render_results( array $atts, array $data, array $state ) {
        $query = $data['query'];

        ob_start();
        if ( ! $query->have_posts() ) :
            ?>
            <div class="redge-no-results">
                <h3><?php echo esc_html__( 'Sin resultados', 'recursos-educativos-dge' ); ?></h3>
                <p><?php echo esc_html( $atts['noResultsText'] ); ?></p>
            </div>
            <?php
        else :
            ?>
            <div class="redge-grid" aria-live="polite">
                <?php
                while ( $query->have_posts() ) :
                    $query->the_post();
                    echo $this->render_card( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                endwhile;
                wp_reset_postdata();
                ?>
            </div>

            <?php if ( $atts['enablePagination'] && (int) $data['max_pages'] > 1 ) : ?>
                <?php echo $this->render_pagination( $atts, $state, (int) $data['max_pages'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endif; ?>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }

    private function render_card( array $atts ) {
        $permalink   = get_permalink();
        $title       = get_the_title();
        $link_target = $atts['openNewTab'] ? ' target="_blank" rel="noopener"' : '';
        $ratio_class = 'auto' !== $atts['imageRatio'] ? ' redge-ratio-' . $atts['imageRatio'] : '';

        ob_start();
        ?>
        <article class="redge-card">
            <?php if ( $atts['showImage'] ) : ?>
                <a class="redge-card-media<?php echo esc_attr( $ratio_class ); ?>" href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                    <?php if ( has_post_thumbnail() ) : ?>
                        <?php echo get_the_post_thumbnail( get_the_ID(), $atts['imageSize'], array( 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php else : ?>
                        <span class="redge-card-placeholder" aria-hidden="true"></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <div class="redge-card-body">
                <div class="redge-card-meta">
                    <?php if ( $atts['showDate'] ) : ?>
                        <span class="redge-card-date"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></span>
                    <?php endif; ?>
                    <?php if ( $atts['showPrimaryMetaTaxonomy'] && taxonomy_exists( $atts['primaryMetaTaxonomy'] ) ) : ?>
                        <?php $primary_term = $this->get_post_term_for_parent( get_the_ID(), $atts['primaryMetaTaxonomy'], $atts['primaryMetaParentSlug'] ); ?>
                        <?php if ( $primary_term ) : ?>
                            <span class="redge-card-tax"><?php echo esc_html( $this->get_term_display_name( $primary_term ) ); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <h3 class="redge-card-title"><a href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $title ); ?></a></h3>

                <?php if ( $atts['showExcerpt'] && $atts['excerptLength'] > 0 ) : ?>
                    <div class="redge-card-excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), $atts['excerptLength'], '...' ) ); ?></div>
                <?php endif; ?>

                <?php if ( $atts['showBadge'] && taxonomy_exists( $atts['badgeTaxonomy'] ) ) : ?>
                    <?php $badge_term = $this->get_post_term_for_parent( get_the_ID(), $atts['badgeTaxonomy'], $atts['badgeParentSlug'] ); ?>
                    <?php if ( $badge_term ) : ?>
                        <div class="redge-card-badges">
                            <span class="redge-card-badge"><?php echo esc_html( $this->get_term_display_name( $badge_term ) ); ?></span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </article>
        <?php
        return ob_get_clean();
    }

    private function render_pagination( array $atts, array $state, $max_pages ) {
        $current = max( 1, (int) $state['page'] );
        $prefix  = $atts['queryPrefix'];

        ob_start();
        ?>
        <nav class="redge-pagination" aria-label="<?php echo esc_attr__( 'Paginacion de recursos', 'recursos-educativos-dge' ); ?>">
            <?php
            $links = paginate_links(
                array(
                    'base'      => esc_url_raw( add_query_arg( $prefix . '_pagina', '%#%', $this->get_current_url() ) ),
                    'format'    => '',
                    'current'   => $current,
                    'total'     => $max_pages,
                    'mid_size'  => 1,
                    'prev_text' => '‹',
                    'next_text' => '›',
                    'type'      => 'array',
                )
            );

            if ( is_array( $links ) ) {
                echo '<ul>';
                foreach ( $links as $link ) {
                    $page = $this->extract_page_from_link( $link, $prefix );
                    echo '<li>' . wp_kses_post( str_replace( '<a ', '<a data-redge-page="' . esc_attr( (string) $page ) . '" ', $link ) ) . '</li>';
                }
                echo '</ul>';
            }
            ?>
        </nav>
        <?php
        return ob_get_clean();
    }

    private function extract_page_from_link( $link, $prefix ) {
        $decoded_link = html_entity_decode( (string) $link, ENT_QUOTES, get_bloginfo( 'charset' ) );
        if ( preg_match( '/[?&]' . preg_quote( $prefix . '_pagina', '/' ) . '=([0-9]+)/', $decoded_link, $matches ) ) {
            return max( 1, absint( $matches[1] ) );
        }

        if ( preg_match( '/current[^>]*>([0-9]+)</', $decoded_link, $matches ) ) {
            return max( 1, absint( $matches[1] ) );
        }

        return 1;
    }

    private function get_filter_definitions( array $atts ) {
        $items = array(
            array(
                'key'         => 'area',
                'taxonomy'    => $atts['filterOneTaxonomy'],
                'label'       => $atts['filterOneLabel'],
                'parent_slug' => $atts['filterOneParentSlug'],
            ),
            array(
                'key'         => 'nivel',
                'taxonomy'    => $atts['filterTwoTaxonomy'],
                'label'       => $atts['filterTwoLabel'],
                'parent_slug' => $atts['filterTwoParentSlug'],
            ),
            array(
                'key'         => 'destinatario',
                'taxonomy'    => $atts['filterThreeTaxonomy'],
                'label'       => $atts['filterThreeLabel'],
                'parent_slug' => $atts['filterThreeParentSlug'],
            ),
        );

        $filters = array();
        foreach ( $items as $item ) {
            if ( '' === $item['taxonomy'] || ! taxonomy_exists( $item['taxonomy'] ) ) {
                continue;
            }
            $filters[] = $item;
        }

        return $filters;
    }

    private function get_filter_terms( array $filter ) {
        if ( ! taxonomy_exists( $filter['taxonomy'] ) ) {
            return array();
        }

        if ( ! empty( $filter['parent_slug'] ) ) {
            $parent = get_term_by( 'slug', $filter['parent_slug'], $filter['taxonomy'] );

            if ( ! $parent || is_wp_error( $parent ) ) {
                return array();
            }

            return $this->get_descendant_filter_terms( (int) $parent->term_id, $filter['taxonomy'], 0 );
        }

        $terms = get_terms(
            array(
                'taxonomy'   => $filter['taxonomy'],
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );

        if ( is_wp_error( $terms ) || empty( $terms ) ) {
            return array();
        }

        return array_map(
            static function ( $term ) {
                return array(
                    'term'  => $term,
                    'depth' => 0,
                );
            },
            $terms
        );
    }

    private function get_descendant_filter_terms( $parent_id, $taxonomy, $depth ) {
        $children = get_terms(
            array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
                'parent'     => (int) $parent_id,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );

        if ( is_wp_error( $children ) || empty( $children ) ) {
            return array();
        }

        $items = array();

        foreach ( $children as $term ) {
            $descendants = $this->get_descendant_filter_terms( (int) $term->term_id, $taxonomy, $depth + 1 );

            if ( (int) $term->count > 0 || ! empty( $descendants ) ) {
                $items[] = array(
                    'term'  => $term,
                    'depth' => (int) $depth,
                );
                $items   = array_merge( $items, $descendants );
            }
        }

        return $items;
    }

    private function get_post_term_for_parent( $post_id, $taxonomy, $parent_slug = '' ) {
        $terms = get_the_terms( $post_id, $taxonomy );

        if ( is_wp_error( $terms ) || empty( $terms ) ) {
            return null;
        }

        if ( '' === $parent_slug ) {
            return reset( $terms );
        }

        $parent = get_term_by( 'slug', $parent_slug, $taxonomy );

        if ( ! $parent || is_wp_error( $parent ) ) {
            return reset( $terms );
        }

        foreach ( $terms as $term ) {
            if ( (int) $term->term_id === (int) $parent->term_id ) {
                continue;
            }

            if ( term_is_ancestor_of( (int) $parent->term_id, (int) $term->term_id, $taxonomy ) ) {
                return $term;
            }
        }

        return null;
    }

    private function get_term_display_name( $term ) {
        $name = is_object( $term ) && isset( $term->name ) ? (string) $term->name : '';
        $clean = preg_replace( '/^\s*[-–—]+\s*/u', '', $name );

        return '' !== $clean ? $clean : $name;
    }

    private function get_sort_options() {
        return array(
            'date_desc'  => __( 'Mas recientes', 'recursos-educativos-dge' ),
            'date_asc'   => __( 'Mas antiguos', 'recursos-educativos-dge' ),
            'title_asc'  => __( 'A-Z', 'recursos-educativos-dge' ),
            'title_desc' => __( 'Z-A', 'recursos-educativos-dge' ),
        );
    }

    private function parse_sort( $sort ) {
        switch ( $sort ) {
            case 'date_asc':
                return array( 'orderby' => 'date', 'order' => 'ASC' );
            case 'title_asc':
                return array( 'orderby' => 'title', 'order' => 'ASC' );
            case 'title_desc':
                return array( 'orderby' => 'title', 'order' => 'DESC' );
            case 'date_desc':
            default:
                return array( 'orderby' => 'date', 'order' => 'DESC' );
        }
    }

    private function get_count_label( $total, array $atts ) {
        return sprintf(
            /* translators: %d is the number of resources. */
            _n( '%d recurso', '%d recursos', $total, 'recursos-educativos-dge' ),
            $total
        );
    }

    private function clean_term_ids( $values ) {
        if ( ! is_array( $values ) ) {
            $values = explode( ',', (string) $values );
        }

        $ids = array();
        foreach ( $values as $value ) {
            $id = absint( $value );
            if ( $id > 0 ) {
                $ids[] = $id;
            }
        }

        return array_values( array_unique( array_slice( $ids, 0, 100 ) ) );
    }

    private function sanitize_choice( $value, array $allowed, $default ) {
        $value = sanitize_key( (string) $value );
        return in_array( $value, $allowed, true ) ? $value : $default;
    }

    private function get_current_url() {
        $scheme = is_ssl() ? 'https://' : 'http://';
        $host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
        $uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        $url    = remove_query_arg( array( 'preview', 'preview_id', 'preview_nonce' ), $scheme . $host . $uri );

        return $url ? $url : home_url( '/' );
    }
}

new Recursos_Educativos_DGE_Grid();
