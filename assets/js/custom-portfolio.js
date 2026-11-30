/**
 * imagesLoaded for a grid, skipping lazy images that are not loaded yet
 * (DOTREX-17). imagesLoaded downloads every pending image through a proxy
 * Image(), which would defeat loading="lazy". Lazy images relayout the grid
 * on their own 'load' event (see the lazy load helpers at the end of this file).
 */
function powerfolioImagesLoaded($container) {
    var $images = $container.find('img').filter(function () {
        return this.getAttribute('loading') !== 'lazy' || (this.complete && this.naturalWidth > 0);
    });
    return $images.imagesLoaded();
}

jQuery(window).on('load', function () {


    // Aqui eu consigo alternar entre a versao paginada ou normal, apenas pela classe
    // vamos deixar tudo no mesmo arquivo, e mudar a classe atraves do elementor.
    // vamos precisar passar algumas informacoes para o JS (numero de paginas, etc)

    // Talvez de para deixar o packery etc tudo na mesma variavel, porque o packery tambem pode ser paginado

    if ( jQuery( ".elpt-portfolio-content" ).length ) {
        // IMPORTANT: Use :not(.elpt-portfolio-content-isotope-pro) to prevent double Isotope
        // initialization. Elements with -pro class are handled by $container for pagination.

        //Isotope Layout (masonry without pagination)
        var $grid = jQuery('.elpt-portfolio-content-isotope:not(.elpt-portfolio-content-isotope-pro)').isotope({
            //layoutMode: 'packery',
            layoutMode: 'masonry',
            itemSelector: '.portfolio-item-wrapper'
        });

        powerfolioImagesLoaded($grid).progress( function() {
            $grid.isotope('layout');
        });

        //Packery Layout (without pagination)
        var $packery = jQuery('.elpt-portfolio-content-packery:not(.elpt-portfolio-content-isotope-pro)').isotope({
            layoutMode: 'packery',
            itemSelector: '.portfolio-item-wrapper'
        });

        powerfolioImagesLoaded($packery).progress( function() {
            $packery.isotope('layout');
        });

        //fitRows Layout (for Special Grid 7 and similar, without pagination)
        var $fitrows = jQuery('.elpt-portfolio-content-fitrows:not(.elpt-portfolio-content-isotope-pro)').isotope({
            layoutMode: 'fitRows',
            itemSelector: '.portfolio-item-wrapper'
        });

        powerfolioImagesLoaded($fitrows).progress( function() {
            $fitrows.isotope('layout');
        });

        /*
        * Paginated Isotope
        */
        //https://codepen.io/TimRizzo/details/ervrRq
        //https://codepen.io/Igorxp5/pen/ojJLQE

        var itemSelector = ".portfolio-item-wrapper";

        // Support masonry, packery, and fitRows pagination
        var $container = jQuery('.elpt-portfolio-content-isotope-pro').isotope({
            layoutMode: 'masonry',
            itemSelector: itemSelector
        });

        // Check layout mode based on additional classes
        if ($container.hasClass('elpt-portfolio-content-fitrows')) {
            // Special Grid 7 - Alternate Rows 1
            $container.isotope('option', { layoutMode: 'fitRows' });
        } else if ($container.hasClass('elpt-portfolio-content-packery')) {
            // Grid Builder
            $container.isotope('option', { layoutMode: 'packery' });
        }

        powerfolioImagesLoaded($container).progress( function() {
            $container.isotope('layout');
        });

        // Pagination Variables
        var itemsPerPageDefault = 10; // Default value

        // Prefer the per-container data attribute (works in shortcode + Elementor
        // contexts and per container). Fall back to the legacy gridSettings global.
        var containerPerPage = parseInt($container.attr('data-items-per-page'), 10);
        if (!isNaN(containerPerPage) && containerPerPage > 0) {
            itemsPerPageDefault = containerPerPage;
        } else if (typeof gridSettings !== 'undefined' && gridSettings.itemsPerPageDefault !== undefined) {
            itemsPerPageDefault = gridSettings.itemsPerPageDefault;
        }

        var itemsPerPage = defineItemsPerPage();
        var currentNumberPages = 1;
        var currentPage = 1;
        var currentFilter = '*';
        var filterAtribute = 'data-filter';
        var pageAtribute = 'data-page';
        var pagerClass = 'isotope-pager';
        var numberedSearchActive = false; // DOTREX-16: search box combined with numbered pagination
        // DOTREX-16: grids with load more / infinite scroll / search are filtered by
        // PowerfolioGridExtras (below). The legacy filter handler skips them so the two
        // don't start competing Isotope transitions on the same grid.
        var extrasManagedSelector = '.elpt-extras-managed';

        // ===========================================
        // Fixed Layout Mode: Race Condition Prevention
        // ===========================================
        // These variables prevent race conditions when users click rapidly on
        // pagination or filters. Only affects Fixed Layout Mode (Grid Builder).
        //
        // KEY CONCEPT: Each filter/pagination click should be treated as a fresh start.
        // We cache the original DOM order and sizes, then restore from cache on each operation.
        var fixedLayoutEventId = 0;           // Invalidates outdated event handlers
        var fixedLayoutOriginalOrder = [];    // Cache of items in original DOM order
        var fixedLayoutInitialized = false;   // Whether cache has been built
        var fixedLayoutCompletedEventId = 0;  // Tracks which eventId has completed (prevents infinite loop)

        // Debug logging for Fixed Layout Mode (disabled in production)
        var FIXED_LAYOUT_DEBUG = false;
        function fixedLayoutLog(message, data) {
            if (FIXED_LAYOUT_DEBUG) {
                if (data !== undefined) {
                    console.log('[FixedLayout]', message, data);
                } else {
                    console.log('[FixedLayout]', message);
                }
            }
        }

        /**
         * Initialize Fixed Layout cache - stores original DOM order of all items.
         * This should be called once on page load for Fixed Layout grids.
         */
        function initFixedLayoutCache($containerElement) {
            if (fixedLayoutInitialized) {
                return;
            }

            var $allItems = $containerElement.children('.portfolio-item-wrapper');
            fixedLayoutOriginalOrder = [];

            $allItems.each(function(index) {
                fixedLayoutOriginalOrder.push({
                    element: this,
                    originalIndex: index
                });
            });

            fixedLayoutInitialized = true;
            fixedLayoutLog('Cache initialized with ' + fixedLayoutOriginalOrder.length + ' items');
        }

        /**
         * Reset all position classes to original state based on cached order.
         * This ensures each operation starts from a clean, consistent state.
         */
        function resetFixedLayoutPositions($containerElement) {
            var $allItems = $containerElement.children('.portfolio-item-wrapper');

            // Remove ALL position classes from ALL items
            $allItems.removeClass(function(index, className) {
                return (className.match(/\belpt-grid-pos-\d+\b/g) || []).join(' ');
            });

            fixedLayoutLog('All position classes removed');
        }

        /**
         * Scroll to the top of the grid container INSTANTLY (no animation).
         * This must happen BEFORE any layout processing so user sees the grid top first.
         * Only applies to Fixed Layout Mode (Grid Builder).
         *
         * Addons can modify the scroll target via 'powerfolio:scroll_target' filter.
         *
         * @param {jQuery} $containerElement - The grid container element
         */
        function scrollToGridTop($containerElement) {
            if (!$containerElement || $containerElement.length === 0) {
                return;
            }

            var gridTop = $containerElement.offset().top;
            var margin = 100; // pixels above the grid to account for headers/nav
            var targetScroll = Math.max(0, gridTop - margin);
            var currentScroll = jQuery(window).scrollTop();

            // Allow addons to modify scroll target (e.g., scroll to page top instead of grid top)
            var scrollData = {
                target: targetScroll,
                gridTop: gridTop,
                margin: margin,
                container: $containerElement
            };
            jQuery(document).trigger('powerfolio:scroll_target', [scrollData]);
            targetScroll = scrollData.target;

            // Only scroll if user is below the target (don't scroll up if already above)
            if (currentScroll > targetScroll) {
                // INSTANT scroll - no animation, must complete before layout processing
                window.scrollTo(0, targetScroll);

                fixedLayoutLog('Scrolled to: ' + targetScroll + 'px');
            }
        }

        // Resize handler with debounce
        // Fixed Layout Mode requires special handling to maintain positions
        var resizeTimeout;
        jQuery(window).resize(function(){
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                // Check if Fixed Layout Mode is enabled (only for Grid Builder)
                var $gridBuilder = jQuery('.elpt-portfolio-content-packery.elpt-portfolio-grid-builder');
                var isFixedLayout = $gridBuilder.length > 0 && $gridBuilder.hasClass('elpt-fixed-layout-mode');

                if ($container.length > 0) {
                    // Has pagination: maintain current page and filter
                    if (isFixedLayout) {
                        fixedLayoutLog('Resize detected - triggering fresh layout');
                        // For Fixed Layout, just trigger goToPage which will handle everything
                    }
                    goToPage(currentPage);
                } else {
                    // No pagination: just refresh layout
                    if (isFixedLayout) {
                        // Fixed Layout without pagination: re-apply positions
                        applyFixedLayoutPositionsFromIsotope($packery);
                        $packery.isotope('layout');
                    } else {
                        // Normal grids: just trigger layout refresh
                        $grid.isotope('layout');
                        $packery.isotope('layout');
                        $fitrows.isotope('layout');
                    }
                }
            }, 150); // 150ms debounce
        });



        // update items based on current filters
        function changeFilter(selector) {
            $container.isotope({ filter: selector }
        ); }


        function getFilterSelector() {
            var selector = itemSelector;
            if (currentFilter != '*') {
              selector += currentFilter;
            }
            // Text search (DOTREX-16): skip items that don't match the search box
            if (numberedSearchActive) {
              selector += ':not(.elpt-search-miss)';
            }
            return selector;
        }

        function goToPage(n) {
            // Check if Fixed Layout Mode is enabled (only for Grid Builder)
            var $gridBuilder = jQuery('.elpt-portfolio-content-packery.elpt-portfolio-grid-builder');
            var isFixedLayout = $gridBuilder.length > 0 && $gridBuilder.hasClass('elpt-fixed-layout-mode');

            currentPage = n;

            var selector = getFilterSelector();
            selector += '[' + pageAtribute + '="' + currentPage + '"]';

            if (isFixedLayout) {
                // FIXED LAYOUT MODE - Fresh Start Approach
                // ========================================
                // Each call to goToPage CANCELS any previous operation and starts fresh.
                // No queuing, no waiting - just invalidate old handlers and restart.
                //
                // Strategy:
                // 1. Increment eventId to invalidate ALL previous handlers
                // 2. Initialize cache if needed (first run only)
                // 3. Reset all position classes to clean state
                // 4. Apply position classes for visible items (DOM order)
                // 5. Apply Isotope filter and layout
                // 6. On arrangeComplete, correct positions based on visual order
                // 7. Final layout pass (deferred with setTimeout to break recursion)

                // Step 1: Invalidate ALL previous operations
                fixedLayoutEventId++;
                var currentEventId = fixedLayoutEventId;

                fixedLayoutLog('goToPage(' + n + ') START - eventId: ' + currentEventId + ' (previous operations cancelled)');

                // Step 2: Initialize cache on first run
                initFixedLayoutCache($container);

                // Step 3: Reset ALL position classes to clean state
                resetFixedLayoutPositions($container);

                // Step 4: Apply position classes for items matching selector (DOM order)
                applyFixedLayoutPositionsForCurrentFilter($container, selector);

                // Step 5: Apply Isotope filter
                changeFilter(selector);

                // Step 6: Force layout - Isotope will calculate positions
                $container.isotope('layout');

                fixedLayoutLog('goToPage(' + n + ') - layout triggered, eventId: ' + currentEventId);

                // Step 7: After Isotope arranges, correct positions and do final layout
                $container.isotope('once', 'arrangeComplete', function() {
                    // CRITICAL: Ignore if this event is outdated (user clicked something else)
                    if (currentEventId !== fixedLayoutEventId) {
                        fixedLayoutLog('arrangeComplete SKIPPED - outdated eventId: ' + currentEventId + ', current: ' + fixedLayoutEventId);
                        return;
                    }

                    // Prevent infinite loop: if this eventId already completed its final pass, ignore
                    // This happens when layout() triggers another arrangeComplete
                    if (currentEventId <= fixedLayoutCompletedEventId) {
                        fixedLayoutLog('arrangeComplete SKIPPED - eventId ' + currentEventId + ' already completed');
                        return;
                    }

                    fixedLayoutLog('goToPage(' + n + ') arrangeComplete - eventId: ' + currentEventId);

                    // Correct position classes based on Isotope's visual order
                    applyFixedLayoutPositionsFromIsotope($container);

                    // Mark this event as completed BEFORE the final layout
                    // This prevents the arrangeComplete triggered by layout() from running again
                    fixedLayoutCompletedEventId = currentEventId;

                    // Final layout pass - deferred to break synchronous chain
                    setTimeout(function() {
                        // Check again - user might have clicked during the timeout
                        if (currentEventId !== fixedLayoutEventId) {
                            fixedLayoutLog('setTimeout SKIPPED - outdated eventId: ' + currentEventId);
                            return;
                        }

                        fixedLayoutLog('goToPage(' + n + ') FINAL layout - eventId: ' + currentEventId);
                        $container.isotope('layout');

                        fixedLayoutLog('goToPage(' + n + ') COMPLETE - eventId: ' + currentEventId);

                        // Trigger event for addons (e.g., parallax effects)
                        jQuery(document).trigger('powerfolio:layout_complete', [$container, currentPage, currentFilter]);
                    }, 0);
                });
            } else {
                // Normal mode: just apply filter (unchanged behavior)
                changeFilter(selector);

                // Trigger event for addons after layout settles
                setTimeout(function() {
                    jQuery(document).trigger('powerfolio:layout_complete', [$container, currentPage, currentFilter]);
                }, 100);
            }
        }

        /**
         * Fixed Layout Mode: Apply position classes based on current filter selector
         * This applies classes BEFORE Isotope calculates positions, using DOM order.
         * Used to ensure items have correct sizes during initial layout calculation.
         */
        function applyFixedLayoutPositionsForCurrentFilter($containerElement, filterSelector) {
            var $allItems = $containerElement.children('.portfolio-item-wrapper');

            // Remove all position classes from all items
            $allItems.removeClass(function(index, className) {
                return (className.match(/\belpt-grid-pos-\d+\b/g) || []).join(' ');
            });

            // Get items matching the filter selector
            var $matchingItems = $allItems.filter(filterSelector);

            // Apply position classes in DOM order
            $matchingItems.each(function(index) {
                jQuery(this).addClass('elpt-grid-pos-' + (index + 1));
            });
        }

        function defineItemsPerPage() {
            var pages = itemsPerPageDefault;

            return pages;
        }

        function setPagination() {

            var SettingsPagesOnItems = function(){

                var item = 1;
                var page = 1;
                var selector = getFilterSelector();

                $container.children(selector).each(function(){
                    if( item > itemsPerPage ) {
                        page++;
                        item = 1;
                    }
                    jQuery(this).attr(pageAtribute, page);
                    item++;
                });

                currentNumberPages = page;

            }();

            var CreatePagers = function() {

                var $isotopePager = ( jQuery('.'+pagerClass).length == 0 ) ? jQuery('<div class="'+pagerClass+'"></div>') : jQuery('.'+pagerClass);

                $isotopePager.html('');

                for( var i = 0; i < currentNumberPages; i++ ) {
                    var $pager = jQuery('<a href="javascript:void(0);" class="pager" '+pageAtribute+'="'+(i+1)+'"></a>');
                        $pager.html(i+1);

                        $pager.click(function(){
                            jQuery('.isotope-pager .active').removeClass('active');
                            jQuery(this).addClass('active');
                            var page = jQuery(this).eq(0).attr(pageAtribute);

                            // Scroll to grid top BEFORE processing (Fixed Layout Mode)
                            var $gridBuilder = jQuery('.elpt-portfolio-content-packery.elpt-portfolio-grid-builder');
                            if ($gridBuilder.length > 0 && $gridBuilder.hasClass('elpt-fixed-layout-mode')) {
                                scrollToGridTop($container);
                            }

                            goToPage(page);
                        });

                    $pager.appendTo($isotopePager);
                }

                $container.after($isotopePager);

            }();

        }

        setPagination();
        goToPage(1);

        /**
         * Fixed Layout Mode: Apply position classes based on Isotope's visual order
         *
         * This function uses Isotope's internal filteredItems array to get elements
         * in their correct visual order (not DOM order). This is essential for
         * Fixed Layout Mode where CSS classes determine element sizes/positions.
         *
         * @param {jQuery} $isotopeContainer - The Isotope container element
         */
        function applyFixedLayoutPositionsFromIsotope($isotopeContainer) {
            var isotope = $isotopeContainer.data('isotope');
            if (!isotope) {
                return;
            }

            var $allItems = $isotopeContainer.children('.portfolio-item-wrapper');

            // Remove all position classes from all items
            $allItems.removeClass(function(index, className) {
                return (className.match(/\belpt-grid-pos-\d+\b/g) || []).join(' ');
            });

            // Get filtered items in Isotope's visual order
            var filteredItems = isotope.filteredItems;
            if (!filteredItems || filteredItems.length === 0) {
                return;
            }

            // Apply position classes based on visual order
            filteredItems.forEach(function(item, index) {
                jQuery(item.element).addClass('elpt-grid-pos-' + (index + 1));
            });
        }

        /**
         * Fixed Layout Mode: Apply position classes for filtered items (pre-pagination)
         *
         * This function is called BEFORE pagination is applied. It assigns position
         * classes to ALL items matching the filter, which will then be narrowed down
         * by pagination. Uses DOM order since Isotope hasn't filtered yet.
         *
         * Note: This is kept for the initial filter application. After Isotope
         * arranges items, applyFixedLayoutPositionsFromIsotope() corrects the order.
         *
         * @param {jQuery} $containerElement - The grid container element
         * @param {string} filterValue - The filter selector (e.g., '.category-1' or '*')
         */
        function applyFixedLayoutFilter($containerElement, filterValue) {
            var $allItems = $containerElement.children('.portfolio-item-wrapper');

            // Determine which items match the filter
            var $matchingItems;
            if (filterValue === '*') {
                $matchingItems = $allItems;
            } else {
                $matchingItems = $allItems.filter(filterValue);
            }

            // Remove all position classes from all items
            $allItems.removeClass(function(index, className) {
                return (className.match(/\belpt-grid-pos-\d+\b/g) || []).join(' ');
            });

            // Apply initial position classes (will be corrected after Isotope arranges)
            $matchingItems.each(function(visualIndex) {
                jQuery(this).addClass('elpt-grid-pos-' + (visualIndex + 1));
            });
        }

        // On Click Actions
        jQuery('.elpt-portfolio-filter').on('click', 'button', function () {
            jQuery('.elpt-portfolio-filter button').removeClass('item-active');
            jQuery(this).addClass('item-active');

            var filterValue = jQuery(this).attr(filterAtribute);
            var filter = filterValue;
            currentFilter = filter;

            // Check if Fixed Layout Mode is enabled (only for Grid Builder)
            var $gridBuilder = jQuery('.elpt-portfolio-content-packery.elpt-portfolio-grid-builder').not(extrasManagedSelector);
            var isFixedLayout = $gridBuilder.hasClass('elpt-fixed-layout-mode');
            var $legacyPackery = $packery.not(extrasManagedSelector);

            if (isFixedLayout) {
                fixedLayoutLog('Filter clicked: ' + filterValue);

                // If pagination is NOT enabled, apply Isotope filter directly
                if ($container.length === 0) {
                    // No pagination: apply Isotope filter on $packery
                    // Use Fresh Start Approach - cancel previous and restart

                    fixedLayoutEventId++;
                    var currentEventId = fixedLayoutEventId;

                    fixedLayoutLog('Filter START (no pagination) - eventId: ' + currentEventId);

                    // Reset and apply position classes
                    resetFixedLayoutPositions($legacyPackery);
                    applyFixedLayoutFilter($gridBuilder, filterValue);

                    $legacyPackery.isotope({ filter: filterValue });
                    $legacyPackery.isotope('layout');

                    // After Isotope arranges, correct the position classes and do final layout
                    $legacyPackery.isotope('once', 'arrangeComplete', function() {
                        if (currentEventId !== fixedLayoutEventId) {
                            fixedLayoutLog('Filter arrangeComplete SKIPPED - outdated eventId: ' + currentEventId);
                            return;
                        }

                        // Prevent infinite loop: if this eventId already completed, ignore
                        if (currentEventId <= fixedLayoutCompletedEventId) {
                            fixedLayoutLog('Filter arrangeComplete SKIPPED - eventId ' + currentEventId + ' already completed');
                            return;
                        }

                        fixedLayoutLog('Filter arrangeComplete (no pagination) - eventId: ' + currentEventId);

                        applyFixedLayoutPositionsFromIsotope($legacyPackery);

                        // Mark as completed before final layout
                        fixedLayoutCompletedEventId = currentEventId;

                        setTimeout(function() {
                            if (currentEventId !== fixedLayoutEventId) {
                                return;
                            }

                            fixedLayoutLog('Filter FINAL layout (no pagination) - eventId: ' + currentEventId);
                            $legacyPackery.isotope('layout');

                            fixedLayoutLog('Filter COMPLETE (no pagination) - eventId: ' + currentEventId);

                            // Trigger event for addons (Fixed Layout without pagination)
                            jQuery(document).trigger('powerfolio:layout_complete', [$legacyPackery, 1, filterValue]);
                        }, 0);
                    });
                }
                // If pagination IS enabled, we'll handle it below with setPagination + goToPage
            } else {
                // Normal: Use Isotope filter (current behavior for non-Fixed Layout)
                $grid.not(extrasManagedSelector).isotope({
                    filter: filterValue
                });
                $legacyPackery.isotope({
                    filter: filterValue
                });
                $fitrows.not(extrasManagedSelector).isotope({
                    filter: filterValue
                });

                // Trigger event for addons after filter layout settles (non-paginated grids)
                if ($container.length === 0) {
                    setTimeout(function() {
                        // Pass whichever grid is active
                        var $activeGrid = $packery.length > 0 ? $packery : ($grid.length > 0 ? $grid : $fitrows);
                        jQuery(document).trigger('powerfolio:layout_complete', [$activeGrid, 1, filterValue]);
                    }, 100);
                }
            }

            // Only call pagination functions if pagination is enabled
            // ($container targets .elpt-portfolio-content-isotope-pro which only exists with pagination)
            if ($container.length > 0) {
                if (isFixedLayout) {
                    // Scroll to grid top BEFORE processing
                    scrollToGridTop($container);
                    fixedLayoutLog('Filter with pagination - calling setPagination + goToPage(1)');
                }
                setPagination();
                goToPage(1);
            }
        });

        /*
        * Load more, infinite scroll and text search (DOTREX-16)
        * ======================================================
        * Runs per grid (.elpt-portfolio wrapper), only when the PHP emitted
        * data-pagination-type="load_more|infinite" on the grid or the search box.
        * Everything stays client-side: all items are already in the HTML and
        * Isotope shows/hides them (same model as the numbered pagination).
        */
        var extrasVisibleClass = 'elpt-lm-visible';
        var extrasSearchMissClass = 'elpt-search-miss';

        function extrasNormalizeText(text) {
            text = (text || '').toString().toLowerCase();
            if (typeof text.normalize === 'function') {
                text = text.normalize('NFD').replace(/[̀-ͯ]/g, '');
            }
            return jQuery.trim(text.replace(/\s+/g, ' '));
        }

        function extrasGetItemSearchText(item) {
            var cached = jQuery.data(item, 'elptSearchText');
            if (cached !== undefined) {
                return cached;
            }

            var $item = jQuery(item);
            var parts = [];

            // Title: the item link title attribute is always printed (even when the title is hidden)
            parts.push($item.find('a.portfolio-item').first().attr('title') || '');
            parts.push($item.find('.portfolio-item-title').first().text());

            // Categories / tags: visible names + the category slugs from the item classes
            $item.find('.elpt-portfolio-cat').each(function() {
                parts.push(jQuery(this).text());
            });
            var classMatches = (item.className || '').match(/\belemenfoliocategory-[^\s]+/g) || [];
            for (var i = 0; i < classMatches.length; i++) {
                parts.push(classMatches[i].replace('elemenfoliocategory-', '').replace(/[-_]+/g, ' '));
            }

            var text = extrasNormalizeText(parts.join(' '));
            jQuery.data(item, 'elptSearchText', text);
            return text;
        }

        function PowerfolioGridExtras($wrap) {
            var self = this;

            self.$wrap = $wrap;
            self.$content = $wrap.children('.elpt-portfolio-content').first();
            self.$items = self.$content.children(itemSelector);
            self.mode = self.$content.attr('data-pagination-type') || '';
            if (self.mode !== 'load_more' && self.mode !== 'infinite') {
                self.mode = '';
            }
            self.step = parseInt(self.$content.attr('data-items-per-page'), 10);
            if (isNaN(self.step) || self.step < 1) {
                self.step = 9;
            }
            self.limit = self.step;
            self.category = '*';
            self.queryTokens = [];
            self.hasMore = false;
            self.shownCount = 0;
            self.loading = false;
            self.sentinelVisible = false;
            self.numbered = self.$content.hasClass('elpt-portfolio-content-isotope-pro');
            self.isFixedLayout = self.$content.hasClass('elpt-portfolio-grid-builder') && self.$content.hasClass('elpt-fixed-layout-mode');
            self.$search = $wrap.children('.elpt-portfolio-search').find('.elpt-portfolio-search-input').first();
            self.$noResults = $wrap.children('.elpt-portfolio-no-results').first();
            self.$loadMoreWrap = $wrap.children('.elpt-load-more-wrapper').first();
            self.$button = self.$loadMoreWrap.find('.elpt-load-more-button').first();

            // Numbered pagination keeps the legacy filter flow (search plugs into getFilterSelector)
            if (!self.numbered) {
                self.$content.addClass('elpt-extras-managed');
            }

            // Category filter: the legacy handler (bound earlier) runs first, then this one
            // re-applies the limit/search for this grid. Changing the filter restarts the count.
            $wrap.children('.elpt-portfolio-filter').on('click', 'button', function() {
                self.category = jQuery(this).attr('data-filter') || '*';
                if (self.numbered) {
                    // Numbered pagination: the legacy handler already rebuilt the pages,
                    // the search exclusion is applied through getFilterSelector().
                    self.updateNoResults(self.countNumberedMatches());
                    return;
                }
                self.limit = self.step;
                self.apply();
            });

            // Search box (PRO): debounced, combined (AND) with the active category
            if (self.$search.length) {
                var searchTimeout;
                self.$search.on('input search', function() {
                    var value = this.value;
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(function() {
                        self.setQuery(value);
                    }, 200);
                });
            }

            // Load more button
            if (self.mode) {
                self.$button.on('click', function() {
                    self.loadMore(true);
                });
            }

            // Infinite scroll (PRO): sentinel below the grid, button as fallback
            if (self.mode === 'infinite' && typeof window.IntersectionObserver === 'function') {
                self.$loadMoreWrap.addClass('elpt-infinite-scroll-active');
                self.$sentinel = jQuery('<div class="elpt-infinite-sentinel" aria-hidden="true"></div>').appendTo(self.$loadMoreWrap);
                self.observer = new window.IntersectionObserver(function(entries) {
                    for (var i = 0; i < entries.length; i++) {
                        self.sentinelVisible = entries[i].isIntersecting;
                    }
                    if (self.sentinelVisible) {
                        self.maybeLoadNext();
                    }
                }, { rootMargin: '0px 0px 200px 0px' });
                self.observer.observe(self.$sentinel[0]);
            }

            if (!self.numbered) {
                self.apply();
            }
        }

        PowerfolioGridExtras.prototype.matchesQuery = function(item) {
            if (!this.queryTokens.length) {
                return true;
            }
            var text = extrasGetItemSearchText(item);
            for (var i = 0; i < this.queryTokens.length; i++) {
                if (text.indexOf(this.queryTokens[i]) === -1) {
                    return false;
                }
            }
            return true;
        };

        PowerfolioGridExtras.prototype.matchesCategory = function(item) {
            if (!this.category || this.category === '*') {
                return true;
            }
            try {
                return jQuery(item).is(this.category);
            } catch (e) {
                return true;
            }
        };

        PowerfolioGridExtras.prototype.setQuery = function(value) {
            var query = extrasNormalizeText(value);
            var tokens = query ? query.split(' ') : [];

            if (tokens.join(' ') === this.queryTokens.join(' ')) {
                return;
            }
            this.queryTokens = tokens;

            if (this.numbered) {
                var self = this;
                self.$items.each(function() {
                    jQuery(this).toggleClass(extrasSearchMissClass, !self.matchesQuery(this));
                });
                numberedSearchActive = tokens.length > 0;
                setPagination();
                goToPage(1);
                jQuery('.' + pagerClass + ' .pager').first().addClass('active');
                self.updateNoResults(self.countNumberedMatches());
                return;
            }

            // A new search restarts the load more count
            this.limit = this.step;
            this.apply();
        };

        PowerfolioGridExtras.prototype.countNumberedMatches = function() {
            var selector = getFilterSelector();
            return this.$content.children(selector).length;
        };

        PowerfolioGridExtras.prototype.apply = function() {
            var self = this;
            var matched = [];

            self.$items.each(function() {
                if (self.matchesCategory(this) && self.matchesQuery(this)) {
                    matched.push(this);
                }
            });

            var shown = self.mode ? matched.slice(0, self.limit) : matched;
            var previousCount = self.shownCount;

            self.$items.removeClass(extrasVisibleClass);
            jQuery(shown).addClass(extrasVisibleClass);

            self.shownCount = shown.length;
            self.hasMore = !!self.mode && matched.length > shown.length;

            self.layout('.' + extrasVisibleClass);
            self.updateLoadMore();
            self.updateNoResults(matched.length);

            return { shown: shown, previousCount: previousCount };
        };

        PowerfolioGridExtras.prototype.layout = function(filterSelector) {
            var self = this;
            var $c = self.$content;

            if (!$c.data('isotope')) {
                return;
            }

            if (self.isFixedLayout) {
                // Same "fresh start" approach as goToPage(): cancel previous operations,
                // assign positions in DOM order, then correct them from Isotope's visual order.
                fixedLayoutEventId++;
                var eventId = fixedLayoutEventId;

                $c.isotope('once', 'arrangeComplete', function() {
                    if (eventId !== fixedLayoutEventId || eventId <= fixedLayoutCompletedEventId) {
                        return;
                    }
                    applyFixedLayoutPositionsFromIsotope($c);
                    fixedLayoutCompletedEventId = eventId;

                    setTimeout(function() {
                        if (eventId !== fixedLayoutEventId) {
                            return;
                        }
                        $c.isotope('layout');
                        jQuery(document).trigger('powerfolio:layout_complete', [$c, 1, self.category]);
                    }, 0);
                });

                applyFixedLayoutPositionsForCurrentFilter($c, filterSelector);
                $c.isotope({ filter: filterSelector });
                $c.isotope('layout');
            } else {
                $c.isotope({ filter: filterSelector });

                setTimeout(function() {
                    jQuery(document).trigger('powerfolio:layout_complete', [$c, 1, self.category]);
                }, 100);
            }
        };

        PowerfolioGridExtras.prototype.updateLoadMore = function() {
            if (!this.mode) {
                return;
            }
            this.$loadMoreWrap.toggleClass('elpt-load-more-active', this.hasMore);
        };

        PowerfolioGridExtras.prototype.updateNoResults = function(matchedCount) {
            if (!this.$noResults.length) {
                return;
            }
            var empty = matchedCount === 0;
            this.$noResults.toggleClass('elpt-no-results-visible', empty);
            this.$noResults.text(empty ? (this.$noResults.attr('data-message') || '') : '');
        };

        PowerfolioGridExtras.prototype.loadMore = function(fromButton) {
            if (!this.hasMore) {
                return;
            }

            this.limit += this.step;
            var result = this.apply();

            jQuery(document).trigger('powerfolio:load_more', [this.$content, this.shownCount]);

            // Keyboard users: when the button disappears, move focus to the first new item
            if (fromButton && !this.hasMore && result.shown[result.previousCount]) {
                var $link = jQuery(result.shown[result.previousCount]).find('a').first();
                if ($link.length) {
                    $link.trigger('focus');
                }
            }
        };

        PowerfolioGridExtras.prototype.maybeLoadNext = function() {
            var self = this;

            if (self.loading || !self.hasMore) {
                return;
            }

            self.loading = true;
            self.loadMore(false);

            // Wait for the Isotope transition, then keep loading while the sentinel is still visible
            setTimeout(function() {
                self.loading = false;
                if (self.sentinelVisible) {
                    self.maybeLoadNext();
                }
            }, 500);
        };

        jQuery('.elpt-portfolio').each(function() {
            var $wrap = jQuery(this);

            // Guard against the script being enqueued twice (shortcode + Elementor handles)
            if ($wrap.data('elptGridExtras')) {
                return;
            }

            var $content = $wrap.children('.elpt-portfolio-content').first();
            var hasMode = !!$content.attr('data-pagination-type');
            var hasSearch = $wrap.children('.elpt-portfolio-search').length > 0;

            if ($content.length && (hasMode || hasSearch)) {
                $wrap.data('elptGridExtras', new PowerfolioGridExtras($wrap));
            }
        });

        // Trigger initialization event for addons
        // Provides references to all grid containers for addon initialization
        jQuery(document).trigger('powerfolio:grid_initialized', [{
            grid: $grid,
            packery: $packery,
            fitrows: $fitrows,
            container: $container
        }]);

    }

});

/**
 * Lazy load helpers and image protection (DOTREX-17).
 *
 * - Masonry items rendered with lazy load carry the background image in
 *   data-elpt-bg; it is applied once the <img> loads (same look as before
 *   without downloading every image up front).
 * - Every grid image that finishes loading relayouts its Isotope container,
 *   so lazy images never leave overlapping items.
 * - Image protection (PRO): only active on grids rendered with
 *   data-elpt-protect, and on the lightbox opened from them.
 */
(function (window, document, $) {
    'use strict';

    if (!$ || window.powerfolioLazyProtectInit) {
        return;
    }
    window.powerfolioLazyProtectInit = true;

    // ===== Lazy background + Isotope relayout =====
    function cssUrl(url) {
        return 'url("' + String(url).replace(/[\r\n]/g, '').replace(/(["\\])/g, '\\$1') + '")';
    }

    function applyLazyBackground(img) {
        var link = img.closest ? img.closest('[data-elpt-bg]') : null;
        if (!link || link.getAttribute('data-elpt-bg-done')) {
            return;
        }
        var url = link.getAttribute('data-elpt-bg');
        if (url) {
            link.style.backgroundImage = cssUrl(url);
        }
        link.setAttribute('data-elpt-bg-done', '1');
    }

    var relayoutTimers = [];
    function scheduleRelayout(img) {
        var $container = $(img).closest('.elpt-portfolio-content');
        if (!$container.length) {
            return;
        }
        var container = $container[0];
        for (var i = 0; i < relayoutTimers.length; i++) {
            if (relayoutTimers[i].el === container) {
                return; // already scheduled
            }
        }
        var entry = { el: container };
        relayoutTimers.push(entry);
        setTimeout(function () {
            relayoutTimers.splice(relayoutTimers.indexOf(entry), 1);
            if ($container.data('isotope')) {
                $container.isotope('layout');
            }
        }, 60);
    }

    function isGridImage(el) {
        return el && el.tagName === 'IMG' && el.classList && el.classList.contains('elpt-main-image');
    }

    document.addEventListener('load', function (e) {
        var img = e.target;
        if (!isGridImage(img)) {
            return;
        }
        applyLazyBackground(img);
        if (img.getAttribute('loading') === 'lazy') {
            scheduleRelayout(img);
        }
    }, true);

    function applyLoadedBackgrounds() {
        var imgs = document.querySelectorAll('[data-elpt-bg] img.elpt-main-image');
        for (var i = 0; i < imgs.length; i++) {
            if (imgs[i].complete && imgs[i].naturalWidth > 0) {
                applyLazyBackground(imgs[i]);
            }
        }
    }
    $(applyLoadedBackgrounds);
    $(window).on('load', applyLoadedBackgrounds);

    // ===== Image protection (PRO) =====
    var protectedGridSelector = '[data-elpt-protect]';
    var lightboxSelector = '.sl-wrapper, .sl-overlay, #elpt-video-overlay';
    var lightboxProtectedClass = 'elpt-lightbox-protected';
    var lightboxMessage = '';

    function setLightboxProtection(el) {
        var $grid = $(el).closest(protectedGridSelector);
        if ($grid.length) {
            lightboxMessage = $grid.attr('data-elpt-protect-message') || '';
            $('body').addClass(lightboxProtectedClass);
        } else {
            lightboxMessage = '';
            $('body').removeClass(lightboxProtectedClass);
        }
    }

    function clearLightboxProtection() {
        lightboxMessage = '';
        $('body').removeClass(lightboxProtectedClass);
    }

    // Returns null when the element is not protected, or the message to show ('' = none).
    function getProtection(target) {
        var $target = $(target);
        var $grid = $target.closest(protectedGridSelector);
        if ($grid.length && $target.closest('.portfolio-item, .elpt-content-below-link, img').length) {
            return $grid.attr('data-elpt-protect-message') || '';
        }
        if ($('body').hasClass(lightboxProtectedClass) && $target.closest(lightboxSelector).length) {
            return lightboxMessage;
        }
        return null;
    }

    $(document).on('contextmenu', function (e) {
        var message = getProtection(e.target);
        if (message === null) {
            return;
        }
        e.preventDefault();
        if (message) {
            window.alert(message);
        }
    });

    $(document).on('dragstart', function (e) {
        if (getProtection(e.target) !== null) {
            e.preventDefault();
        }
    });

    // Track which grid opened the lightbox (image and video lightbox).
    // Capture phase: the lightbox handlers stop the click propagation.
    document.addEventListener('click', function (e) {
        var link = e.target && e.target.closest ? e.target.closest('a.elpt-portfolio-lightbox, a.elpt-portfolio-video-lightbox') : null;
        if (link) {
            setLightboxProtection(link);
        }
    }, true);
    $(document).on('show.simplelightbox changed.simplelightbox', function (e) {
        setLightboxProtection(e.target);
    });
    $(document).on('closed.simplelightbox elpt-video-lightbox-closed', clearLightboxProtection);

})(window, document, window.jQuery);
