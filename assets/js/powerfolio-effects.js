/**
 * PowerFolio effects
 *
 * - Style 23 (Tilt 3D): the item tilts following the mouse (fine pointers only).
 * - Entrance animation: items animate once when they enter the screen.
 * - Reduced motion: both effects are disabled when the visitor prefers reduced motion.
 *
 * Vanilla JS, no dependencies. Items stay visible when this script, or
 * IntersectionObserver, is not available: the hidden state only exists after
 * this script adds the "elpt-entrance-ready" class to the grid.
 */
(function () {
	'use strict';

	var MAX_TILT = 8; // degrees
	var STAGGER = 60; // ms between items revealed together
	var MAX_STAGGER_STEPS = 10;
	var MIN_ITEM_SIZE = 30; // px: masonry items without a loaded (lazy) image are not "seen" yet

	function prefersReducedMotion() {
		return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	function hasFinePointer() {
		return !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
	}

	function closest(el, selector) {
		while (el && el.nodeType === 1) {
			if (el.matches ? el.matches(selector) : el.msMatchesSelector(selector)) {
				return el;
			}
			el = el.parentNode;
		}
		return null;
	}

	/*
	 * Tilt 3D (hover23)
	 */
	var TILT_ITEM_SELECTOR = '.elpt-portfolio-content.hover23 .portfolio-item';
	var tiltActive = null;
	var tiltFrame = null;
	var tiltPoint = null;

	function resetTilt(item) {
		item.classList.remove('elpt-tilt-active');
		item.style.setProperty('--elpt-tilt-x', '0deg');
		item.style.setProperty('--elpt-tilt-y', '0deg');
	}

	function renderTilt() {
		tiltFrame = null;
		if (!tiltActive || !tiltPoint) {
			return;
		}
		var rect = tiltActive.getBoundingClientRect();
		if (!rect.width || !rect.height) {
			return;
		}
		var px = Math.min(Math.max((tiltPoint.x - rect.left) / rect.width, 0), 1);
		var py = Math.min(Math.max((tiltPoint.y - rect.top) / rect.height, 0), 1);

		tiltActive.style.setProperty('--elpt-tilt-x', ((0.5 - py) * 2 * MAX_TILT).toFixed(2) + 'deg');
		tiltActive.style.setProperty('--elpt-tilt-y', ((px - 0.5) * 2 * MAX_TILT).toFixed(2) + 'deg');
		tiltActive.style.setProperty('--elpt-glare-x', (px * 100).toFixed(1) + '%');
		tiltActive.style.setProperty('--elpt-glare-y', (py * 100).toFixed(1) + '%');
	}

	function onPointerMove(event) {
		if (event.pointerType && event.pointerType !== 'mouse') {
			return;
		}
		var item = closest(event.target, TILT_ITEM_SELECTOR);

		if (item !== tiltActive) {
			if (tiltActive) {
				resetTilt(tiltActive);
			}
			tiltActive = item;
			if (item) {
				item.classList.add('elpt-tilt-active');
			}
		}
		if (!item) {
			return;
		}
		if (prefersReducedMotion()) {
			resetTilt(item);
			return;
		}
		tiltPoint = { x: event.clientX, y: event.clientY };
		if (!tiltFrame) {
			tiltFrame = window.requestAnimationFrame(renderTilt);
		}
	}

	function onPointerLeaveDocument() {
		if (tiltActive) {
			resetTilt(tiltActive);
			tiltActive = null;
		}
	}

	function initTilt() {
		if (!window.requestAnimationFrame || !hasFinePointer()) {
			return;
		}
		var moveEvent = window.PointerEvent ? 'pointermove' : 'mousemove';
		// Delegated listener: also works for grids rendered later (Elementor editor, AJAX).
		document.addEventListener(moveEvent, onPointerMove, { passive: true });
		document.documentElement.addEventListener('mouseleave', onPointerLeaveDocument);
	}

	/*
	 * Entrance animation
	 */
	var ENTRANCE_GRID_SELECTOR = '.elpt-portfolio-content.elpt-entrance';
	var observer = null;
	var resizeObserver = null;
	var pendingGrids = [];
	var activeGrids = [];
	var layoutReady = document.readyState === 'complete';
	var sweepTimer = null;
	var sweepInterval = null;
	var SWEEP_EVERY = 1000; // ms, only while some item is still waiting

	// Fail-safe: any unexpected error shows every item (content is never hidden for good).
	function failSafe() {
		var grids = document.querySelectorAll(ENTRANCE_GRID_SELECTOR);
		for (var g = 0; g < grids.length; g++) {
			grids[g].classList.remove('elpt-entrance-ready');
			showAll(grids[g]);
		}
	}

	function safe(fn) {
		return function () {
			try {
				return fn.apply(this, arguments);
			} catch (e) {
				failSafe();
			}
		};
	}

	function markDone(wrapper) {
		wrapper.classList.add('elpt-entrance-done');
		wrapper.style.removeProperty('--elpt-entrance-delay');
	}

	function hasRealSize(rect) {
		return rect.height >= MIN_ITEM_SIZE && rect.width >= MIN_ITEM_SIZE;
	}

	function enter(wrapper, step) {
		if (wrapper.classList.contains('elpt-entered')) {
			return;
		}
		if (observer) {
			observer.unobserve(wrapper);
		}
		if (resizeObserver) {
			resizeObserver.unobserve(wrapper);
		}
		var delay = Math.min(step, MAX_STAGGER_STEPS) * STAGGER;
		wrapper.style.setProperty('--elpt-entrance-delay', delay + 'ms');
		wrapper.classList.add('elpt-entered');
		// Clean up after the animation so it never runs again (e.g. after filtering).
		window.setTimeout(markDone.bind(null, wrapper), delay + 900);
	}

	function reveal(entries) {
		var step = 0;
		for (var i = 0; i < entries.length; i++) {
			var entry = entries[i];
			// Collapsed item (image not loaded yet): keep observing. The resize,
			// layout and sweep re-checks handle it once it has its real size.
			if (!entry.isIntersecting || !hasRealSize(entry.boundingClientRect)) {
				continue;
			}
			enter(entry.target, step++);
		}
	}

	// Re-observe pending items: IntersectionObserver does not report a size or
	// position change of an element that stays in view.
	function recheck(grid) {
		var items = grid.querySelectorAll('.portfolio-item-wrapper:not(.elpt-entered)');
		for (var i = 0; i < items.length; i++) {
			observer.unobserve(items[i]);
			observer.observe(items[i]);
		}
	}

	// Geometric check that does not depend on IntersectionObserver callbacks.
	// Returns the number of items still waiting.
	function sweep() {
		var step = 0;
		var pending = 0;
		for (var g = 0; g < activeGrids.length; g++) {
			var items = activeGrids[g].querySelectorAll('.portfolio-item-wrapper:not(.elpt-entered)');
			for (var i = 0; i < items.length; i++) {
				var rect = items[i].getBoundingClientRect();
				if (hasRealSize(rect) && rect.bottom > 0 && rect.top < window.innerHeight) {
					enter(items[i], step++);
				} else {
					pending++;
				}
			}
		}
		return pending;
	}

	// Low-frequency watchdog (read-only geometry) while items are waiting: covers
	// items that grow or move into view without any observer, layout or scroll event.
	function startWatchdog() {
		if (sweepInterval) {
			return;
		}
		sweepInterval = window.setInterval(function () {
			try {
				if (document.hidden) {
					return;
				}
				if (sweep() === 0) {
					window.clearInterval(sweepInterval);
					sweepInterval = null;
				}
			} catch (e) {
				window.clearInterval(sweepInterval);
				sweepInterval = null;
				failSafe();
			}
		}, SWEEP_EVERY);
	}

	var scheduleSweep = function () {
		if (sweepTimer) {
			window.clearTimeout(sweepTimer);
		}
		sweepTimer = window.setTimeout(safe(sweep), 200);
	};

	function bindLayoutRecheck(grid) {
		if (!window.jQuery) {
			return;
		}
		var frame = null;
		window.jQuery(grid).on('layoutComplete arrangeComplete', safe(function () {
			if (frame) {
				return;
			}
			frame = window.requestAnimationFrame(safe(function () {
				frame = null;
				recheck(grid);
				scheduleSweep();
			}));
		}));
	}

	function observeGrid(grid) {
		if (!observer) {
			observer = new IntersectionObserver(safe(reveal), { rootMargin: '0px 0px -40px 0px', threshold: 0.05 });
		}
		if (!resizeObserver && 'ResizeObserver' in window) {
			resizeObserver = new ResizeObserver(safe(function (entries) {
				for (var i = 0; i < entries.length; i++) {
					var wrapper = entries[i].target;
					if (!wrapper.classList.contains('elpt-entered')) {
						observer.unobserve(wrapper);
						observer.observe(wrapper);
					}
				}
			}));
		}
		activeGrids.push(grid);
		var items = grid.querySelectorAll('.portfolio-item-wrapper');
		for (var i = 0; i < items.length; i++) {
			observer.observe(items[i]);
			if (resizeObserver) {
				resizeObserver.observe(items[i]);
			}
		}
		bindLayoutRecheck(grid);
		// Safety net: geometric sweeps on scroll/resize and a watchdog while items wait.
		startWatchdog();
	}

	// Start observing after the grid layout (Isotope runs on window load), so the
	// items animate in their final position. Fallback timer for slow pages.
	function onLayoutReady() {
		if (layoutReady && !pendingGrids.length) {
			return;
		}
		layoutReady = true;
		var grids = pendingGrids;
		pendingGrids = [];
		for (var g = 0; g < grids.length; g++) {
			observeGrid(grids[g]);
		}
	}

	function showAll(grid) {
		var items = grid.querySelectorAll('.portfolio-item-wrapper');
		for (var i = 0; i < items.length; i++) {
			items[i].classList.add('elpt-entered', 'elpt-entrance-done');
		}
	}

	function initEntrance(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var grids = scope.querySelectorAll(ENTRANCE_GRID_SELECTOR);
		if (!grids.length && scope.matches && scope.matches(ENTRANCE_GRID_SELECTOR)) {
			grids = [scope];
		}
		if (!grids.length) {
			return;
		}

		var supported = 'IntersectionObserver' in window && !prefersReducedMotion();

		for (var g = 0; g < grids.length; g++) {
			var grid = grids[g];
			if (grid.getAttribute('data-elpt-entrance-init')) {
				continue;
			}
			grid.setAttribute('data-elpt-entrance-init', '1');

			if (!supported) {
				showAll(grid);
				continue;
			}
			grid.classList.add('elpt-entrance-ready');
			if (layoutReady) {
				observeGrid(grid);
			} else {
				pendingGrids.push(grid);
			}
		}
	}

	var init = safe(initEntrance);

	// Public hook for addons and dynamic content.
	window.PowerfolioEffects = { init: init };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			init(document);
		});
	} else {
		init(document);
	}

	if (!layoutReady) {
		window.addEventListener('load', function () {
			// Let the Isotope load handlers run first.
			window.setTimeout(safe(onLayoutReady), 50);
		});
		window.setTimeout(safe(onLayoutReady), 3000);
	}

	var onViewportChange = safe(function () {
		if (activeGrids.length) {
			scheduleSweep();
			startWatchdog();
		}
	});
	window.addEventListener('scroll', onViewportChange, { passive: true });
	window.addEventListener('resize', onViewportChange);

	initTilt();

	// Visitor switches the OS setting while the page is open: show everything at once.
	if (window.matchMedia) {
		var mq = window.matchMedia('(prefers-reduced-motion: reduce)');
		var onChange = safe(function () {
			if (!mq.matches) {
				return;
			}
			var grids = document.querySelectorAll(ENTRANCE_GRID_SELECTOR);
			for (var g = 0; g < grids.length; g++) {
				showAll(grids[g]);
			}
			if (tiltActive) {
				resetTilt(tiltActive);
			}
		});
		if (mq.addEventListener) {
			mq.addEventListener('change', onChange);
		} else if (mq.addListener) {
			mq.addListener(onChange);
		}
	}

	// Elementor: widgets rendered in the editor preview or loaded later.
	function bindElementor() {
		if (!window.elementorFrontend || !window.elementorFrontend.hooks) {
			return;
		}
		var handler = function ($scope) {
			var el = $scope && $scope[0] ? $scope[0] : null;
			if (el) {
				init(el);
			}
		};
		window.elementorFrontend.hooks.addAction('frontend/element_ready/elpug.default', handler);
		window.elementorFrontend.hooks.addAction('frontend/element_ready/powerfolio_gallery.default', handler);
	}

	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', bindElementor);
	}
})();
