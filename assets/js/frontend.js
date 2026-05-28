( function () {
    function ready( fn ) {
        if ( document.readyState !== 'loading' ) {
            fn();
            return;
        }
        document.addEventListener( 'DOMContentLoaded', fn );
    }

    function parseAttributes( block ) {
        try {
            return JSON.parse( block.getAttribute( 'data-redge-attributes' ) || '{}' );
        } catch ( e ) {
            return {};
        }
    }

    function collectState( block, attrs, forcedPage ) {
        var prefix = attrs.queryPrefix || 'redge';
        var searchInput = block.querySelector( '[data-redge-search-input]' );
        var sortSelect = block.querySelector( '[data-redge-sort]' );
        var filters = {};
        var inputs = block.querySelectorAll( '[data-redge-filter-input]' );

        inputs.forEach( function ( input ) {
            var filterKey = input.getAttribute( 'data-redge-filter-key' ) || input.getAttribute( 'data-redge-taxonomy' );
            if ( ! filterKey ) {
                return;
            }
            if ( ! filters[ filterKey ] ) {
                filters[ filterKey ] = [];
            }
            if ( input.checked ) {
                filters[ filterKey ].push( parseInt( input.value, 10 ) );
            }
        } );

        return {
            search: searchInput ? searchInput.value : '',
            sort: sortSelect ? sortSelect.value : ( attrs.defaultSort || 'date_desc' ),
            page: forcedPage || 1,
            filters: filters,
            prefix: prefix
        };
    }

    function updateUrl( block, attrs, state ) {
        if ( ! window.history || ! window.URL ) {
            return;
        }

        var prefix = attrs.queryPrefix || 'redge';
        var url = new URL( window.location.href );
        var names = [ prefix + '_buscar', prefix + '_orden', prefix + '_pagina' ];

        block.querySelectorAll( '[data-redge-filter-input]' ).forEach( function ( input ) {
            var name = input.getAttribute( 'name' );
            if ( name ) {
                names.push( name.replace( /\[\]$/, '' ) );
            }
        } );

        names.forEach( function ( name ) {
            url.searchParams.delete( name );
            url.searchParams.delete( name + '[]' );
        } );

        if ( state.search ) {
            url.searchParams.set( prefix + '_buscar', state.search );
        }
        if ( state.sort && state.sort !== ( attrs.defaultSort || 'date_desc' ) ) {
            url.searchParams.set( prefix + '_orden', state.sort );
        }
        if ( state.page && state.page > 1 ) {
            url.searchParams.set( prefix + '_pagina', state.page );
        }

        block.querySelectorAll( '[data-redge-filter-input]:checked' ).forEach( function ( input ) {
            var name = input.getAttribute( 'name' );
            if ( name ) {
                url.searchParams.append( name.replace( /\[\]$/, '' ), input.value );
            }
        } );

        window.history.replaceState( {}, '', url.toString() );
    }

    function getRequestKey( attrs, state ) {
        return JSON.stringify( {
            postType: attrs.postType || 'post',
            postsPerPage: attrs.postsPerPage || 9,
            sort: state.sort || '',
            page: state.page || 1,
            search: state.search || '',
            filters: state.filters || {}
        } );
    }

    function requestResults( block, attrs, state ) {
        var endpoint = block.getAttribute( 'data-redge-rest-url' );
        var results = block.querySelector( '[data-redge-results]' );
        var count = block.querySelector( '[data-redge-count]' );
        var requestKey = getRequestKey( attrs, state );
        var controller = null;
        var fetchOptions = null;

        if ( ! endpoint || ! results ) {
            return;
        }

        if ( block.redgeLastRequestKey === requestKey && ! block.classList.contains( 'redge-is-loading' ) ) {
            return;
        }

        block.redgeLastRequestKey = requestKey;

        if ( block.redgeAbortController && typeof block.redgeAbortController.abort === 'function' ) {
            block.redgeAbortController.abort();
        }

        if ( window.AbortController ) {
            controller = new window.AbortController();
            block.redgeAbortController = controller;
        } else {
            block.redgeAbortController = null;
        }

        block.classList.add( 'redge-is-loading' );
        results.setAttribute( 'aria-busy', 'true' );

        fetchOptions = {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify( {
                attributes: attrs,
                state: state
            } )
        };

        if ( controller ) {
            fetchOptions.signal = controller.signal;
        }

        window.fetch( endpoint, fetchOptions )
            .then( function ( response ) {
                if ( ! response.ok ) {
                    throw new Error( 'HTTP ' + response.status );
                }
                return response.json();
            } )
            .then( function ( payload ) {
                results.innerHTML = payload.html || '';
                if ( count && payload.countLabel ) {
                    count.textContent = payload.countLabel;
                }
                updateUrl( block, attrs, state );
            } )
            .catch( function ( error ) {
                if ( error && error.name === 'AbortError' ) {
                    return;
                }
                results.innerHTML = '<div class="redge-no-results"><h3>Error</h3><p>No se pudo cargar la consulta. Recargue la pagina e intente nuevamente.</p></div>';
            } )
            .finally( function () {
                if ( controller && block.redgeAbortController !== controller ) {
                    return;
                }
                block.classList.remove( 'redge-is-loading' );
                results.removeAttribute( 'aria-busy' );
                block.redgeAbortController = null;
            } );
    }

    function bindBlock( block ) {
        var attrs = parseAttributes( block );
        var searchForm = block.querySelector( '[data-redge-search-form]' );
        var searchInput = block.querySelector( '[data-redge-search-input]' );
        var filterForm = block.querySelector( '[data-redge-filter-form]' );
        var sortSelect = block.querySelector( '[data-redge-sort]' );
        var clearButton = block.querySelector( '[data-redge-clear]' );
        var timer = null;
        var liveDelay = parseInt( attrs.liveSearchDelay, 10 );
        var liveMinChars = parseInt( attrs.liveSearchMinChars, 10 );
        var liveSearchEnabled = attrs.enableSearch !== false && attrs.enableLiveSearch !== false;

        if ( ! liveDelay || liveDelay < 150 ) {
            liveDelay = 350;
        }

        if ( isNaN( liveMinChars ) || liveMinChars < 0 ) {
            liveMinChars = 1;
        }

        function run( page ) {
            var state = collectState( block, attrs, page || 1 );
            requestResults( block, attrs, state );
        }

        function debouncedRun( delay ) {
            window.clearTimeout( timer );
            timer = window.setTimeout( function () {
                run( 1 );
            }, delay || 180 );
        }

        function runLiveSearch() {
            var value = searchInput ? searchInput.value.trim() : '';

            if ( value.length > 0 && value.length < liveMinChars ) {
                return;
            }

            debouncedRun( liveDelay );
        }

        if ( searchForm ) {
            searchForm.addEventListener( 'submit', function ( event ) {
                event.preventDefault();
                run( 1 );
            } );
        }

        if ( searchInput && liveSearchEnabled ) {
            searchInput.setAttribute( 'autocomplete', 'off' );
            searchInput.addEventListener( 'input', runLiveSearch );
            searchInput.addEventListener( 'search', function () {
                debouncedRun( 0 );
            } );
        }

        if ( filterForm ) {
            filterForm.addEventListener( 'submit', function ( event ) {
                event.preventDefault();
                run( 1 );
            } );
            filterForm.addEventListener( 'change', function () {
                debouncedRun( 180 );
            } );
        }

        if ( sortSelect ) {
            sortSelect.addEventListener( 'change', function () {
                run( 1 );
            } );
        }

        if ( clearButton ) {
            clearButton.addEventListener( 'click', function () {
                block.querySelectorAll( '[data-redge-filter-input]' ).forEach( function ( input ) {
                    input.checked = false;
                } );
                if ( searchInput ) {
                    searchInput.value = '';
                }
                if ( sortSelect ) {
                    sortSelect.value = attrs.defaultSort || 'date_desc';
                }
                run( 1 );
            } );
        }

        block.addEventListener( 'click', function ( event ) {
            var link = event.target.closest( '.redge-pagination a[data-redge-page]' );
            if ( ! link ) {
                return;
            }
            var page = parseInt( link.getAttribute( 'data-redge-page' ), 10 );
            if ( ! page || page < 1 ) {
                return;
            }
            event.preventDefault();
            run( page );
            block.scrollIntoView( { behavior: 'smooth', block: 'start' } );
        } );
    }

    ready( function () {
        document.querySelectorAll( '[data-redge-block]' ).forEach( bindBlock );
    } );
} )();
