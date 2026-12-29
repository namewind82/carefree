/*!
 * Sleek theme scripts
 * 主题交互：深色模式 / 抽屉导航 / 搜索 / 加载更多 / 灯箱 / 代码复制 / 表情
 */
(function () {
    'use strict';

    var doc = document;
    var root = doc.documentElement;
    var body = doc.body;

    function $(selector, scope) {
        return (scope || doc).querySelector(selector);
    }

    function $all(selector, scope) {
        return Array.prototype.slice.call((scope || doc).querySelectorAll(selector));
    }

    /* ------------------------------------------------------------ theme */
    var THEME_KEY = 'sleek-mode';
    var metaTheme = $('meta[name="theme-color"]');

    function storedMode() {
        try {
            return localStorage.getItem(THEME_KEY);
        } catch (e) {
            return null;
        }
    }

    function systemDark() {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    }

    function applyTheme(mode, persist) {
        var dark = mode === 'dark' || (mode === 'auto' && systemDark());
        root.classList.toggle('dark', dark);
        root.setAttribute('data-mode', mode);
        root.style.colorScheme = dark ? 'dark' : 'light';
        if (metaTheme) {
            metaTheme.setAttribute('content', dark ? '#0e1626' : '#f4f5f7');
        }
        if (persist) {
            try {
                localStorage.setItem(THEME_KEY, mode);
            } catch (e) {
                /* ignore */
            }
        }
    }

    function currentMode() {
        var mode = root.getAttribute('data-mode');
        return mode === 'light' || mode === 'dark' ? mode : 'auto';
    }

    function toggleTheme() {
        applyTheme(root.classList.contains('dark') ? 'light' : 'dark', true);
    }

    applyTheme(storedMode() || currentMode(), false);

    ['theme-toggle', 'drawer-theme', 'footer-theme'].forEach(function (id) {
        var el = doc.getElementById(id);
        if (el) {
            el.addEventListener('click', toggleTheme);
        }
    });

    if (window.matchMedia) {
        var mq = window.matchMedia('(prefers-color-scheme: dark)');
        var onSystemChange = function () {
            if (!storedMode() && currentMode() === 'auto') {
                applyTheme('auto', false);
            }
        };
        if (mq.addEventListener) {
            mq.addEventListener('change', onSystemChange);
        } else if (mq.addListener) {
            mq.addListener(onSystemChange);
        }
    }

    /* ------------------------------------------------------------ drawer */
    var menuToggle = doc.getElementById('menu-toggle');
    var drawerMask = doc.getElementById('drawer-mask');
    var drawer = doc.getElementById('nav-drawer');

    function setDrawer(open) {
        body.classList.toggle('nav-open', open);
        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (drawer) {
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        }
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function () {
            setDrawer(!body.classList.contains('nav-open'));
        });
    }
    if (drawerMask) {
        drawerMask.addEventListener('click', function () {
            setDrawer(false);
        });
    }
    if (drawer) {
        $all('a', drawer).forEach(function (link) {
            link.addEventListener('click', function () {
                setDrawer(false);
            });
        });
    }

    /* ------------------------------------------------------------ search */
    var overlay = doc.getElementById('search-overlay');
    var searchInput = doc.getElementById('search-input');
    var lastFocus = null;

    function openSearch() {
        if (!overlay) {
            return;
        }
        setDrawer(false);
        lastFocus = doc.activeElement;
        overlay.classList.add('open');
        overlay.setAttribute('aria-hidden', 'false');
        body.classList.add('overlay-open');
        window.setTimeout(function () {
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }, 60);
    }

    function closeSearch() {
        if (!overlay || !overlay.classList.contains('open')) {
            return;
        }
        overlay.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        body.classList.remove('overlay-open');
        if (lastFocus && lastFocus.focus) {
            lastFocus.focus();
        }
    }

    ['search-toggle', 'drawer-search', 'error-search', 'compact-search', 'top-nav-search'].forEach(function (id) {
        var el = doc.getElementById(id);
        if (el) {
            el.addEventListener('click', openSearch);
        }
    });

    if (overlay) {
        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) {
                closeSearch();
            }
        });
    }

    doc.addEventListener('keydown', function (event) {
        var tag = (event.target.tagName || '').toLowerCase();
        var typing = tag === 'input' || tag === 'textarea' || event.target.isContentEditable;

        if (event.key === 'Escape') {
            closeSearch();
            closeLightbox();
            setDrawer(false);
            return;
        }

        if (!typing && (event.key === '/' || ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k'))) {
            event.preventDefault();
            openSearch();
        }
    });

    /* ------------------------------------------------------------ floating header */
    var siteHeader = doc.getElementById('site-header');
    var headerNav = $('.header-nav');
    var navGlider = headerNav ? $('.nav-glider', headerNav) : null;

    function moveNavGlider(link) {
        if (!headerNav || !navGlider || !link) {
            return;
        }

        var navRect = headerNav.getBoundingClientRect();
        var linkRect = link.getBoundingClientRect();

        navGlider.style.width = linkRect.width + 'px';
        navGlider.style.height = linkRect.height + 'px';
        navGlider.style.transform = 'translate('
            + (linkRect.left - navRect.left + headerNav.scrollLeft) + 'px,'
            + (linkRect.top - navRect.top + headerNav.scrollTop) + 'px)';
        navGlider.classList.add('is-visible');
    }

    function hideNavGlider() {
        if (navGlider) {
            navGlider.classList.remove('is-visible');
        }
    }

    function resetNavGlider() {
        if (!headerNav) {
            return;
        }

        var current = $('.nav-link.current', headerNav);
        if (current) {
            moveNavGlider(current);
        } else {
            hideNavGlider();
        }
    }

    if (headerNav) {
        $all('.nav-link', headerNav).forEach(function (link) {
            link.addEventListener('mouseenter', function () {
                moveNavGlider(link);
            });
            link.addEventListener('focus', function () {
                moveNavGlider(link);
            });
        });

        headerNav.addEventListener('mouseleave', resetNavGlider);
        headerNav.addEventListener('scroll', resetNavGlider, { passive: true });

        resetNavGlider();
        window.addEventListener('load', resetNavGlider);
        window.addEventListener('resize', resetNavGlider);

        if (doc.fonts && doc.fonts.ready && doc.fonts.ready.then) {
            doc.fonts.ready.then(resetNavGlider);
        }
    }

    function updateHeaderState() {
        if (!siteHeader) {
            return;
        }

        var state = window.pageYOffset > 12 ? '1' : '0';
        if (siteHeader.getAttribute('data-scrolled') !== state) {
            siteHeader.setAttribute('data-scrolled', state);
        }
    }

    if (siteHeader) {
        window.addEventListener('scroll', updateHeaderState, { passive: true });
        updateHeaderState();
    }

    /* ------------------------------------------------------------ WeChat dropdown nav */
    var wechatNav = doc.querySelector('[data-wechat-nav]');

    if (wechatNav) {
        var wechatToggle = wechatNav.querySelector('.wechat-nav-toggle');
        var wechatPanel = wechatNav.querySelector('.wechat-nav-panel');

        function setWechatNav(open) {
            if (!wechatToggle || !wechatPanel) {
                return;
            }

            wechatPanel.hidden = !open;
            wechatToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            wechatNav.classList.toggle('is-open', open);
        }

        if (wechatToggle && wechatPanel) {
            wechatToggle.addEventListener('click', function (event) {
                event.stopPropagation();
                setWechatNav(wechatPanel.hidden);
            });

            doc.addEventListener('click', function (event) {
                if (!wechatNav.contains(event.target)) {
                    setWechatNav(false);
                }
            });

            doc.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !wechatPanel.hidden) {
                    setWechatNav(false);
                    wechatToggle.focus();
                }
            });
        }
    }

    /* ------------------------------------------------------------ compact glass nav */
    var compactNav = doc.getElementById('compact-nav');

    if (compactNav) {
        var compactTick = false;
        var compactLinks = $all('.compact-link', compactNav);

        function updateCompactNav() {
            var hero = doc.querySelector('.site-hero');

            if (!hero) {
                return;
            }

            var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
            var canScroll = document.documentElement.scrollHeight > window.innerHeight + 2;
            var show = scrollTop > 2 || !canScroll;
            var visible = compactNav.classList.contains('is-visible');

            if (show === visible) {
                return;
            }

            compactNav.classList.toggle('is-visible', show);
            compactNav.setAttribute('aria-hidden', show ? 'false' : 'true');

            if (show) {
                compactNav.removeAttribute('inert');
            } else {
                compactNav.setAttribute('inert', '');
            }

            compactLinks.forEach(function (link) {
                link.tabIndex = show ? 0 : -1;
            });
        }

        function queueCompactNav() {
            if (compactTick) {
                return;
            }

            compactTick = true;
            window.requestAnimationFrame(function () {
                compactTick = false;
                updateCompactNav();
            });
        }

        compactLinks.forEach(function (link) {
            link.addEventListener('mouseenter', function () {
                compactNav.classList.add('is-hovering');
            });

            link.addEventListener('focus', function () {
                compactNav.classList.add('is-hovering');
            });
        });

        compactNav.addEventListener('mouseleave', function () {
            compactNav.classList.remove('is-hovering');
        });

        compactNav.addEventListener('focusout', function (event) {
            if (!compactNav.contains(event.relatedTarget)) {
                compactNav.classList.remove('is-hovering');
            }
        });

        window.addEventListener('scroll', queueCompactNav, { passive: true });
        window.addEventListener('resize', queueCompactNav);
        window.addEventListener('load', updateCompactNav);
        doc.addEventListener('sleek:pjax', updateCompactNav);
        updateCompactNav();
    }

    /* ------------------------------------------------------------ infinite scroll */
    var feedList = null;
    var pager = null;
    var feedEnd = null;
    var loadStatus = null;
    var loadRetry = null;
    var feedSentinel = null;
    var feedBusy = false;
    var feedObserver = null;
    var lastLoadedHref = '';
    var scrollTick = false;
    var feedScrollBound = false;

    function nextPageLink() {
        var link = pager ? ($('li.next > a', pager) || $('a.next', pager)) : null;
        if (link) {
            return link;
        }
        var wrap = doc.querySelector('.pager-wrap[data-next-url]');
        var raw = wrap ? (wrap.getAttribute('data-next-url') || '') : '';
        if (!raw) {
            return null;
        }
        var href = raw;
        try {
            href = new URL(raw, window.location.href).href;
        } catch (e) {}
        return { href: href };
    }

    function setFeedLoading(on) {
        if (loadStatus) {
            loadStatus.hidden = !on;
        }
        if (on && loadRetry) {
            loadRetry.hidden = true;
        }
    }

    function endOfFeed() {
        if (feedObserver) {
            feedObserver.disconnect();
            feedObserver = null;
        }
        if (pager) {
            pager.style.display = 'none';
        }
        if (loadStatus) {
            loadStatus.hidden = true;
        }
        if (loadRetry) {
            loadRetry.hidden = true;
        }
        if (feedEnd) {
            feedEnd.hidden = false;
        }
        feedBusy = false;
    }

    function nearFeedEnd() {
        if (feedSentinel) {
            return feedSentinel.getBoundingClientRect().top < window.innerHeight + 700;
        }
        return (window.innerHeight + window.pageYOffset)
            >= (document.documentElement.scrollHeight - 700);
    }

    function scheduleFeedCheck(delay) {
        window.setTimeout(function () {
            if (!feedBusy && nearFeedEnd()) {
                loadNextFeedPage();
            }
        }, delay || 0);
    }

    function loadNextFeedPage() {
        if (feedBusy) {
            return;
        }

        var link = nextPageLink();
        if (!link) {
            endOfFeed();
            return;
        }
        if (link.href === lastLoadedHref) {
            endOfFeed();
            return;
        }

        var requestHref = link.href;
        feedBusy = true;
        setFeedLoading(true);
        if (pager) {
            pager.style.display = 'none';
        }

        fetch(requestHref, {
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.text();
        }).then(function (html) {
            var parsed = new DOMParser().parseFromString(html, 'text/html');
            var items = $all('#feed-list .feed-item', parsed);

            if (!items.length) {
                endOfFeed();
                return;
            }

            var fragment = doc.createDocumentFragment();
            var clones = [];
            items.forEach(function (item) {
                var clone = doc.importNode(item, true);
                clone.style.animationDelay = '0ms';
                fragment.appendChild(clone);
                clones.push(clone);
            });
            feedList.appendChild(fragment);
            /* 追加进来的内容里的脚本不会自动执行（如 B 站播放器），重新挂一遍 */
            Array.prototype.forEach.call(clones, function (root) {
            Array.prototype.forEach.call(root.querySelectorAll('script'), function (old) {
                var fresh = doc.createElement('script');
                if (old.src) { fresh.src = old.src; fresh.async = false; }
                else { fresh.textContent = old.textContent; }
                old.parentNode.appendChild(fresh);
            });
            });
            lastLoadedHref = requestHref;

            var newWrap = parsed.querySelector('.pager-wrap[data-next-url]');
            if (newWrap) {
                var currentWrap = doc.querySelector('.pager-wrap[data-next-url]');
                if (currentWrap) {
                    currentWrap.setAttribute('data-next-url', newWrap.getAttribute('data-next-url') || '');
                }
                if (pager) {
                    pager.innerHTML = '';
                }
            } else {
                var newPager = parsed.getElementById('pager');
                if (newPager && pager) {
                    pager.innerHTML = newPager.innerHTML;
                }
            }

            feedBusy = false;
            setFeedLoading(false);

            if (!nextPageLink()) {
                endOfFeed();
                return;
            }

            // 内容不足一屏时继续补齐，避免停在半屏。
            scheduleFeedCheck(350);
        }).catch(function () {
            feedBusy = false;
            setFeedLoading(false);
            if (loadRetry) {
                loadRetry.hidden = false;
            }
        });
    }

    function setupInfiniteScroll() {
        if (feedObserver) {
            feedObserver.disconnect();
            feedObserver = null;
        }

        feedList = doc.getElementById('feed-list');
        pager = doc.getElementById('pager');
        feedEnd = doc.getElementById('feed-end');
        loadStatus = doc.getElementById('load-status');
        loadRetry = doc.getElementById('load-retry');
        feedSentinel = doc.getElementById('feed-sentinel');
        feedBusy = false;
        lastLoadedHref = '';

        if (!feedList) {
            return;
        }

        if (pager) {
            pager.style.display = 'none';
        }

        if (!nextPageLink()) {
            return;
        }

        if (loadRetry) {
            loadRetry.addEventListener('click', function () {
                lastLoadedHref = '';
                loadRetry.hidden = true;
                loadNextFeedPage();
            });
        }

        if (!feedScrollBound) {
            feedScrollBound = true;

            window.addEventListener('scroll', function () {
                if (!feedList || scrollTick) {
                    return;
                }
                scrollTick = true;
                window.requestAnimationFrame(function () {
                    scrollTick = false;
                    if (nearFeedEnd()) {
                        loadNextFeedPage();
                    }
                });
            }, { passive: true });

            window.addEventListener('resize', function () {
                if (feedList && nearFeedEnd()) {
                    loadNextFeedPage();
                }
            });
        }

        if ('IntersectionObserver' in window && feedSentinel) {
            feedObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        loadNextFeedPage();
                    }
                });
            }, {
                root: null,
                rootMargin: '0px 0px 700px 0px',
                threshold: 0
            });

            feedObserver.observe(feedSentinel);
        }

        scheduleFeedCheck(500);
    }

    if (doc.readyState === 'loading') {
        doc.addEventListener('DOMContentLoaded', setupInfiniteScroll);
    } else {
        setupInfiniteScroll();
    }

    doc.addEventListener('sleek:pjax', setupInfiniteScroll);

    /* ------------------------------------------------------------ lightbox */
    var lightbox = doc.getElementById('lightbox');
    var lbImage = doc.getElementById('lb-image');
    var lbCaption = doc.getElementById('lb-caption');
    var lbPrev = doc.getElementById('lb-prev');
    var lbNext = doc.getElementById('lb-next');
    var lbClose = doc.getElementById('lb-close');
    var lbCount = doc.getElementById('lb-count');
    var lbFigure = lightbox ? lightbox.querySelector('.lb-figure') : null;
    var gallery = [];
    var galleryIndex = 0;
    var zoomScale = 1;
    var panX = 0;
    var panY = 0;
    var drag = null;
    var pinch = null;
    var swallowClick = false;

    function collectGroup(target) {
        var item = target.closest('.gallery-item, .photo-item');
        if (item) {
            var container = item.closest('.gallery, .photo-grid, .shuo-photos');
            if (container) {
                return $all('.gallery-item, .photo-item', container);
            }
            return [item];
        }

        if (target.tagName === 'IMG' && target.closest('.article')) {
            return $all('.article img', target.closest('.article'));
        }

        return [];
    }

    function resetZoom() {
        zoomScale = 1;
        panX = 0;
        panY = 0;
        drag = null;
        pinch = null;
        if (lbImage) {
            lbImage.style.transform = '';
            lbImage.classList.remove('is-zoom');
        }
        if (lbFigure) {
            lbFigure.classList.remove('is-dragging');
            lbFigure.style.opacity = '';
        }
    }

    function applyTransform(animate) {
        if (!lbImage) {
            return;
        }
        if (lbFigure) {
            lbFigure.classList.toggle('is-dragging', !animate);
            lbFigure.style.opacity = '';
        }
        lbImage.style.transform = 'translate3d(' + panX + 'px,' + panY + 'px,0) scale(' + zoomScale + ')';
        lbImage.classList.toggle('is-zoom', zoomScale > 1);
    }

    function preload(index) {
        if (!gallery.length) {
            return;
        }
        var item = gallery[(index + gallery.length) % gallery.length];
        if (!item || item._preloaded) {
            return;
        }
        item._preloaded = new Image();
        item._preloaded.src = item.src;
    }

    function syncChrome() {
        var multi = gallery.length > 1;
        if (lbCount) {
            lbCount.textContent = multi ? (galleryIndex + 1) + ' / ' + gallery.length : '';
            lbCount.hidden = !multi;
        }
        if (lbPrev) {
            lbPrev.hidden = !multi;
            lbPrev.classList.remove('is-disabled');
        }
        if (lbNext) {
            lbNext.hidden = !multi;
            lbNext.classList.remove('is-disabled');
        }
        if (lbImage) {
            lbImage.classList.toggle('is-zoom', zoomScale > 1);
        }
        if (lbCaption) {
            lbCaption.hidden = !lbCaption.textContent;
        }
    }

    function openLightbox(target) {
        if (!lightbox || !lbImage) {
            return;
        }

        var items = collectGroup(target);
        if (!items.length) {
            return;
        }

        gallery = items.map(function (el) {
            return {
                src: el.getAttribute('data-src') || el.getAttribute('src') || (el.querySelector('img') ? el.querySelector('img').getAttribute('src') : ''),
                alt: el.getAttribute('data-alt') || el.getAttribute('alt') || ''
            };
        });

        swallowClick = false;
        var index = items.indexOf(target) > -1 ? items.indexOf(target) : 0;
        showLightboxItem(index < 0 ? 0 : index, 0);
        lightbox.classList.add('open');
        lightbox.setAttribute('aria-hidden', 'false');
        body.classList.add('lightbox-open');
    }

    function showLightboxItem(index, dir) {
        if (!gallery.length) {
            return;
        }
        galleryIndex = (index + gallery.length) % gallery.length;
        var item = gallery[galleryIndex];
        resetZoom();
        if (lbImage) {
            lbImage.src = item.src;
            lbImage.alt = item.alt || '';
        }
        if (lbCaption) {
            lbCaption.textContent = item.alt || '';
        }
        syncChrome();
        preload(galleryIndex + 1);
        preload(galleryIndex - 1);
        if (lbFigure && dir) {
            lbFigure.classList.remove('slide-next', 'slide-prev');
            void lbFigure.offsetWidth;
            lbFigure.classList.add(dir > 0 ? 'slide-next' : 'slide-prev');
        }
    }

    function closeLightbox() {
        if (!lightbox || !lightbox.classList.contains('open')) {
            return;
        }
        lightbox.classList.remove('open');
        lightbox.setAttribute('aria-hidden', 'true');
        body.classList.remove('lightbox-open');
        resetZoom();
        if (lbImage) {
            lbImage.src = '';
        }
    }

    function stepGallery(dir) {
        showLightboxItem(galleryIndex + dir, dir);
        return true;
    }

    doc.addEventListener('click', function (event) {
        var target = event.target;

        if (target.closest('.wx-live-card')) return;

        if (target.closest('.gallery-item, .photo-item')) {
            event.preventDefault();
            openLightbox(target.closest('.gallery-item, .photo-item'));
            return;
        }

        if (target.tagName === 'IMG' && target.closest('.article')) {
            event.preventDefault();
            openLightbox(target);
        }
    });

    if (lbClose) {
        lbClose.addEventListener('click', closeLightbox);
    }

    if (lightbox) {
        lightbox.addEventListener('dragstart', function (event) {
            event.preventDefault();
        });
    }
    if (lightbox) {
        lightbox.addEventListener('click', function (event) {
            if (swallowClick) {
                swallowClick = false;
                return;
            }
            if (event.target === lightbox) {
                closeLightbox();
            }
        });
    }
    if (lbPrev) {
        lbPrev.addEventListener('click', function () {
            stepGallery(-1);
        });
    }
    if (lbNext) {
        lbNext.addEventListener('click', function () {
            stepGallery(1);
        });
    }

    doc.addEventListener('keydown', function (event) {
        if (!lightbox || !lightbox.classList.contains('open')) {
            return;
        }
        if (event.key === 'ArrowLeft') {
            stepGallery(-1);
        } else if (event.key === 'ArrowRight') {
            stepGallery(1);
        } else if (event.key === '+' || event.key === '=') {
            zoomScale = Math.min(4, zoomScale + 0.4);
            applyTransform(true);
        } else if (event.key === '-') {
            zoomScale = Math.max(1, zoomScale - 0.4);
            if (zoomScale === 1) {
                panX = 0;
                panY = 0;
            }
            applyTransform(true);
        } else if (event.key === '0') {
            resetZoom();
        }
    });

    /* ---------------------------------------------- swipe / pinch / dismiss */
    function pointerList(store) {
        var out = [];
        for (var id in store) {
            if (Object.prototype.hasOwnProperty.call(store, id)) {
                out.push(store[id]);
            }
        }
        return out;
    }

    if (lightbox) {
        var pointers = {};

        lightbox.addEventListener('pointerdown', function (event) {
            if (!lightbox.classList.contains('open') || event.target.closest('.lb-btn')) {
                return;
            }
            if (event.pointerType === 'mouse' && event.button !== 0) {
                return;
            }
            pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
            var list = pointerList(pointers);
            if (list.length === 1) {
                drag = {
                    id: event.pointerId,
                    startX: event.clientX,
                    startY: event.clientY,
                    lastX: event.clientX,
                    lastY: event.clientY,
                    dx: 0,
                    dy: 0,
                    moved: false
                };
                if (lightbox.setPointerCapture) {
                    try {
                        lightbox.setPointerCapture(event.pointerId);
                    } catch (err) {
                        /* ignore */
                    }
                }
            } else if (list.length === 2) {
                var a = list[0];
                var b = list[1];
                pinch = {
                    dist: Math.sqrt(Math.pow(a.x - b.x, 2) + Math.pow(a.y - b.y, 2)) || 1,
                    scale: zoomScale
                };
                drag = null;
            }
        });

        lightbox.addEventListener('pointermove', function (event) {
            if (!pointers[event.pointerId]) {
                return;
            }
            pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
            var list = pointerList(pointers);

            if (pinch && list.length >= 2) {
                var a = list[0];
                var b = list[1];
                var dist = Math.sqrt(Math.pow(a.x - b.x, 2) + Math.pow(a.y - b.y, 2)) || 1;
                zoomScale = Math.max(1, Math.min(4, pinch.scale * (dist / pinch.dist)));
                if (zoomScale <= 1) {
                    panX = 0;
                    panY = 0;
                }
                applyTransform(true);
                if (event.cancelable) {
                    event.preventDefault();
                }
                return;
            }

            if (!drag || event.pointerId !== drag.id) {
                return;
            }

            drag.dx = event.clientX - drag.startX;
            drag.dy = event.clientY - drag.startY;
            if (Math.abs(drag.dx) > 4 || Math.abs(drag.dy) > 4) {
                drag.moved = true;
            }

            if (zoomScale > 1) {
                panX += event.clientX - drag.lastX;
                panY += event.clientY - drag.lastY;
                drag.lastX = event.clientX;
                drag.lastY = event.clientY;
                if (lbFigure) {
                    lbFigure.classList.add('is-dragging');
                }
                if (lbImage) {
                    lbImage.style.transform = 'translate3d(' + panX + 'px,' + panY + 'px,0) scale(' + zoomScale + ')';
                }
            } else if (Math.abs(drag.dx) > Math.abs(drag.dy)) {
                panX = drag.dx;
                panY = 0;
                if (lbImage) {
                    lbImage.style.transform = 'translate3d(' + panX + 'px,0,0)';
                }
            } else {
                panX = 0;
                panY = Math.max(0, drag.dy);
                if (lbImage) {
                    lbImage.style.transform = 'translate3d(0,' + panY + 'px,0)';
                }
                if (lbFigure) {
                    lbFigure.style.opacity = String(Math.max(0.3, 1 - panY / 340));
                }
            }
            if (event.cancelable) {
                event.preventDefault();
            }
        });

        function endPointer(event) {
            delete pointers[event.pointerId];
            var list = pointerList(pointers);

            if (pinch) {
                if (list.length < 2) {
                    pinch = null;
                }
                if (zoomScale <= 1.02) {
                    zoomScale = 1;
                    panX = 0;
                    panY = 0;
                    applyTransform(true);
                }
                return;
            }

            if (!drag || event.pointerId !== drag.id) {
                return;
            }

            var dx = drag.dx;
            var dy = drag.dy;
            var moved = drag.moved;
            drag = null;
            if (moved) {
                swallowClick = true;
            }

            if (zoomScale > 1) {
                applyTransform(true);
                return;
            }

            if (lbFigure) {
                lbFigure.classList.remove('is-dragging');
                lbFigure.style.opacity = '';
            }

            if (moved && Math.abs(dx) > 64 && Math.abs(dx) > Math.abs(dy)) {
                if (stepGallery(dx < 0 ? 1 : -1)) {
                    return;
                }
            }

            if (moved && dy > 110 && dy > Math.abs(dx)) {
                closeLightbox();
                return;
            }

            panX = 0;
            panY = 0;
            if (lbImage) {
                lbImage.style.transform = '';
            }
        }

        lightbox.addEventListener('pointerup', endPointer);
        lightbox.addEventListener('pointercancel', endPointer);

        if (lbImage) {
            lbImage.addEventListener('dblclick', function (event) {
                if (zoomScale > 1) {
                    resetZoom();
                } else {
                    zoomScale = 2.2;
                    applyTransform(true);
                }
                event.preventDefault();
            });
        }
    }

    /* ------------------------------------------------------------ code copy */
    function enhanceCode() {
        $all('.article pre').forEach(function (pre) {
            if (pre.querySelector('.code-copy')) {
                return;
            }
            var code = pre.querySelector('code');
            var text = (code || pre).textContent || '';
            var btn = doc.createElement('button');
            btn.type = 'button';
            btn.className = 'code-copy';
            btn.textContent = '复制';
            btn.addEventListener('click', function () {
                var done = function () {
                    btn.textContent = '已复制';
                    btn.classList.add('is-done');
                    window.setTimeout(function () {
                        btn.textContent = '复制';
                        btn.classList.remove('is-done');
                    }, 1600);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done, fallback);
                } else {
                    fallback();
                }

                function fallback() {
                    var area = doc.createElement('textarea');
                    area.value = text;
                    area.style.position = 'fixed';
                    area.style.opacity = '0';
                    doc.body.appendChild(area);
                    area.select();
                    try {
                        doc.execCommand('copy');
                        done();
                    } catch (e) {
                        /* ignore */
                    }
                    doc.body.removeChild(area);
                }
            });
            pre.appendChild(btn);
        });
    }

    if (doc.readyState === 'loading') {
        doc.addEventListener('DOMContentLoaded', enhanceCode);
    } else {
        enhanceCode();
    }

    /* ------------------------------------------------------------ emoji */
function closeEmojiPanels() {
    $all('.emoji-panel').forEach(function (panel) {
        panel.hidden = true;
    });

    $all('[data-emoji-toggle]').forEach(function (button) {
        button.setAttribute('aria-expanded', 'false');
    });
}

doc.addEventListener('click', function (event) {
    var toggle = event.target.closest('[data-emoji-toggle]');

    if (toggle) {
        event.preventDefault();
        event.stopPropagation();

        var form = toggle.closest('form');
        var panel = form ? form.querySelector('.emoji-panel') : null;

        if (!form) {
            return;
        }

        if (!panel) {
            var holder = document.createElement('div');
            holder.innerHTML = homeEmojiPanelHTML();
            panel = holder.firstElementChild;

            if (!panel) {
                return;
            }

            var compose = form.querySelector('.qzone-compose');

            if (compose && compose.parentNode) {
                compose.parentNode.insertBefore(panel, compose.nextSibling);
            } else {
                form.appendChild(panel);
            }
        }

        var open = panel.hidden;
        closeEmojiPanels();
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        return;
    }

    var item = event.target.closest('.emoji-item');

    if (item) {
        var emojiPanel = item.closest('.emoji-panel');
        var emojiForm = emojiPanel ? emojiPanel.closest('form') : null;
        var textarea = emojiForm ? emojiForm.querySelector('textarea[name="text"], input[name="text"]') : null;

        if (!textarea) {
            return;
        }

        var emoji = item.getAttribute('data-emoji') || item.textContent;
        var start = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : textarea.value.length;
        var end = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : start;
        var value = textarea.value;

        textarea.value = value.slice(0, start) + emoji + value.slice(end);
        textarea.selectionStart = textarea.selectionEnd = start + emoji.length;
        textarea.focus();
        return;
    }

    if (!event.target.closest('.emoji-panel')) {
        closeEmojiPanels();
    }
});

/* ------------------------------------------------------------ to top */
    var toTop = doc.getElementById('to-top');

    function onScroll() {
        if (!toTop) {
            return;
        }
        toTop.classList.toggle('show', window.pageYOffset > 420);
    }

    if (toTop) {
        toTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ------------------------------------------------------------ home comments */
    var homeActive = null;
    var homeProfileKey = 'sleek-comment-profile';

    function escapeAttr(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[ch];
        });
    }

    function readCommentProfile() {
        try {
            return JSON.parse(localStorage.getItem(homeProfileKey) || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function saveCommentProfile(values) {
        try {
            localStorage.setItem(homeProfileKey, JSON.stringify({
                author: values.author || '',
                mail: values.mail || '',
                url: values.url || ''
            }));
        } catch (e) {
            /* ignore */
        }
    }

    function isTouchLayout() {
        try {
            if (window.matchMedia && window.matchMedia('(hover: none), (pointer: coarse)').matches) {
                return true;
            }
        } catch (e) {
            /* ignore */
        }
        return ('ontouchstart' in window) && window.innerWidth <= 900;
    }

    function revealHomeCompose(form) {
        if (!form || !isTouchLayout()) {
            return;
        }

        var oldTimers = form.__sleekRevealTimers || [];
        oldTimers.forEach(function (id) {
            window.clearTimeout(id);
        });

        function run() {
            if (!form.classList.contains('is-visible') && !form.classList.contains('is-active')) {
                return;
            }

            var compose = form.querySelector('.qzone-compose') || form;
            var rect = compose.getBoundingClientRect();
            var top = rect.top;
            var bottom = rect.bottom;
            var hint = form.querySelector('.reply-hint');

            if (hint && !hint.hidden) {
                var hintRect = hint.getBoundingClientRect();
                if (hintRect.height > 0 && hintRect.top < top) {
                    top = hintRect.top;
                }
            }

            var vv = window.visualViewport;
            var viewHeight = vv ? vv.height : window.innerHeight;
            var viewTop = vv ? (vv.offsetTop || 0) : 0;
            var margin = 12;
            var topOffset = top - viewTop;
            var bottomOffset = bottom - viewTop;
            var delta = 0;

            if (bottomOffset > viewHeight - margin) {
                delta = bottomOffset - (viewHeight - margin);
            } else if (topOffset < margin) {
                delta = topOffset - margin;
            }

            if (delta) {
                window.scrollBy(0, Math.round(delta));
            }
        }

        form.__sleekRevealTimers = [50, 220, 480, 760].map(function (delay) {
            return window.setTimeout(run, delay);
        });
    }

    function focusHomeField(field, form) {
        if (!field) {
            return;
        }

        if (isTouchLayout()) {
            try {
                field.focus();
            } catch (e) {
                /* ignore */
            }
            revealHomeCompose(form);
            return;
        }

        try {
            field.focus({ preventScroll: true });
        } catch (e) {
            field.focus();
        }
    }

    window.sleekFocusHomeField = focusHomeField;

    function revealHomeNotice(panel) {
        if (!panel || !isTouchLayout()) {
            return;
        }

        window.setTimeout(function () {
            var notice = panel.querySelector('.comment-notice');
            if (!notice || notice.hidden) {
                return;
            }

            var vv = window.visualViewport;
            var viewHeight = vv ? vv.height : window.innerHeight;
            var viewTop = vv ? (vv.offsetTop || 0) : 0;
            var rect = notice.getBoundingClientRect();
            var margin = 12;

            if (rect.bottom - viewTop > viewHeight - margin) {
                window.scrollBy(0, Math.round(rect.bottom - viewTop - (viewHeight - margin)));
            } else if (rect.top - viewTop < margin) {
                window.scrollBy(0, Math.round(rect.top - viewTop - margin));
            }
        }, 80);
    }

    function commentCountOf(root) {
        if (!root) {
            return 0;
        }
        var title = root.querySelector('.comments-title');
        if (title) {
            var match = title.textContent.match(/\d+/);
            if (match) {
                return parseInt(match[0], 10);
            }
        }
        return root.querySelectorAll('.comment-body').length;
    }

    function sanitizeCommentList(list) {
        if (!list) {
            return '';
        }
        var clone = list.cloneNode(true);
        Array.prototype.forEach.call(clone.querySelectorAll('script, iframe, style, link'), function (node) {
            if (node.parentNode) {
                node.parentNode.removeChild(node);
            }
        });
        Array.prototype.forEach.call(clone.querySelectorAll('[id]'), function (node) {
            node.removeAttribute('id');
        });
        Array.prototype.forEach.call(clone.querySelectorAll('*'), function (node) {
            Array.prototype.slice.call(node.attributes || []).forEach(function (attr) {
                if (/^on/i.test(attr.name)) {
                    node.removeAttribute(attr.name);
                }
            });
        });
        return clone.outerHTML;
    }

    var COMMENT_EMOJI_COUNT = 45;

    function commentEmojiToken(index) {
        return ':e' + (index < 10 ? '0' + index : String(index)) + ':';
    }

    function commentEmojiSrc(index) {
        return '/usr/themes/carefree/assets/img/comment-emojis/e'
            + (index < 10 ? '0' + index : String(index)) + '.png?v=2';
    }

function homeEmojiPanelHTML() {
    var buttons = '';

    for (var i = 1; i <= COMMENT_EMOJI_COUNT; i++) {
        var token = commentEmojiToken(i);
        buttons += '<button type="button" class="emoji-item comment-emoji-item" data-emoji="' + token
            + '" title="表情 ' + i + '" aria-label="表情 ' + i + '">'
            + '<img src="' + commentEmojiSrc(i) + '" alt="" width="26" height="26" loading="lazy">'
            + '</button>';
    }

    return '<div class="emoji-panel comment-emoji-panel" hidden><div class="comment-emoji-grid">'
        + buttons + '</div></div>';
}

function appendCommentTextWithEmojis(container, value) {
    var text = String(value || '');
    var pattern = /:e(\d{2}):/g;
    var lastIndex = 0;
    var match;

    while ((match = pattern.exec(text)) !== null) {
        if (match.index > lastIndex) {
            container.appendChild(doc.createTextNode(text.slice(lastIndex, match.index)));
        }

        var index = parseInt(match[1], 10);

        if (index >= 1 && index <= COMMENT_EMOJI_COUNT) {
            var img = doc.createElement('img');
            img.className = 'comment-emoji';
            img.src = commentEmojiSrc(index);
            img.alt = '表情 ' + index;
            img.width = 22;
            img.height = 22;
            container.appendChild(img);
        } else {
            container.appendChild(doc.createTextNode(match[0]));
        }

        lastIndex = pattern.lastIndex;
    }

    if (lastIndex < text.length) {
        container.appendChild(doc.createTextNode(text.slice(lastIndex)));
    }
}

function homeFormHTML(toggle, count) {
        var profile = readCommentProfile();
        var requireMail = toggle.getAttribute('data-require-mail') === '1';
        var requireUrl = toggle.getAttribute('data-require-url') === '1';
        var mailStar = requireMail ? ' <em>*</em>' : '';
        var urlStar = requireUrl ? ' <em>*</em>' : '';
        var mailRequired = requireMail ? ' required' : '';
        var urlRequired = requireUrl ? ' required' : '';

        return [
            '<form class="home-comment-form" method="post" action="',
            escapeAttr(toggle.getAttribute('data-comment-url') || ''),
            '" data-cid="',
            escapeAttr(toggle.getAttribute('data-cid') || ''),
            '">',
            '<div class="reply-hint" hidden><span class="reply-hint-text"></span>',
            '<button type="button" class="reply-cancel">取消回复</button></div>',
            '<div class="form-grid">',
            '<label class="field"><span class="field-label">称呼 <em>*</em></span>',
            '<input type="text" name="author" value="', escapeAttr(profile.author || ''),
            '" placeholder="怎么称呼你" autocomplete="nickname" required></label>',
            '<label class="field"><span class="field-label">邮箱', mailStar, '</span>',
            '<input type="email" name="mail" value="', escapeAttr(profile.mail || ''),
            '" placeholder="name@example.com" autocomplete="email"', mailRequired, '></label>',
            '<label class="field"><span class="field-label">网站', urlStar, '</span>',
            '<input type="url" name="url" value="', escapeAttr(profile.url || ''),
            '" placeholder="https://" autocomplete="url"', urlRequired, '></label>',
            '</div>',
            '<div class="form-editor">',
            '<textarea name="text" rows="3" placeholder="' + replyPlaceholder + '" required></textarea>',
            '<div class="editor-tools"><button type="button" class="tool-btn" data-emoji-toggle aria-expanded="false">',
'<svg class="icon" aria-hidden="true"><use href="#i-smile"></use></svg>表情</button>',
'<span class="tool-tip">友善交流</span>',
            '<button type="submit" class="submit-btn"><span class="submit-label">发送</span>',
            '<svg class="icon" aria-hidden="true"><use href="#i-send"></use></svg></button>',
            '</div>',
homeEmojiPanelHTML(),
'</div>',
            '<p class="comment-notice" hidden></p>',
            '</form>'
        ].join('');
    }

    function updateHomeCount(toggle, count) {
        var counter = toggle.querySelector('.stat-count');
        if (counter && !isNaN(count)) {
            counter.textContent = count;
        }
    }

    function showHomeNotice(panel, text, type) {
        if (!panel) {
            return;
        }
        var notice = panel.querySelector('.comment-notice');
        if (!notice) {
            notice = doc.createElement('p');
            notice.className = 'comment-notice';
            var form = panel.querySelector('.home-comment-form');
            (form || panel).appendChild(notice);
        }
        notice.hidden = false;
        notice.className = 'comment-notice is-' + (type || 'success');
        notice.textContent = text;
    }

    function hideHomeNotice(panel) {
        var notice = panel && panel.querySelector('.comment-notice');
        if (notice) {
            notice.hidden = true;
            notice.textContent = '';
        }
    }

    function renderHomePanel(panel, toggle, data) {
        var count = parseInt(data.count, 10);
        if (isNaN(count)) {
            count = 0;
        }

        var html = '<div class="home-comments-inner">';
        html += '<div class="home-comments-head">';
        html += '<span class="home-comments-title">评论</span>';
        if (count > 0) {
            html += '<span class="home-comments-count">' + count + '</span>';
        }
        html += '<a class="home-comments-all" href="'
            + escapeAttr(toggle.getAttribute('data-permalink'))
            + '#comments">查看全部</a></div>';

        if (data.listHTML) {
            html += '<div class="home-comments-list">' + data.listHTML + '</div>';
        } else {
            html += '<p class="home-comments-empty">还没有评论，来坐个沙发。</p>';
        }

        if (data.canComment) {
            html += homeFormHTML(toggle, count);
        } else {
            html += '<p class="home-comments-closed">评论已关闭。</p>';
        }

        html += '</div>';
        panel.innerHTML = html;
        panel.dataset.loaded = '1';
        panel.dataset.count = String(count);
        panel.dataset.parent = '0';
        updateHomeCount(toggle, count);

        if (data.notice) {
            if (data.notice && data.noticeType !== 'success') {
        showHomeNotice(panel, data.notice, data.noticeType);
    }
        }
    }

    function loadHomePanel(panel, toggle) {
        if (panel.dataset.loading === '1') {
            return;
        }

        var permalink = toggle.getAttribute('data-permalink');
        panel.dataset.loading = '1';
        panel.setAttribute('aria-busy', 'true');
        panel.innerHTML = '<div class="home-comments-loading" aria-hidden="true"><span></span><span></span><span></span></div>';

        fetch(permalink, {
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.text();
        }).then(function (html) {
            var parsed = new DOMParser().parseFromString(html, 'text/html');
            var root = parsed.querySelector('#comments');

            if (!root) {
                throw new Error('未找到评论区域');
            }

            renderHomePanel(panel, toggle, {
                listHTML: sanitizeCommentList(root.querySelector('.comment-list')),
                count: commentCountOf(root),
                canComment: !!root.querySelector('.respond form')
            });
        }).catch(function () {
            panel.dataset.loaded = '';
            panel.innerHTML = '<div class="home-comments-error">评论暂时加载失败，'
                + '<a href="' + escapeAttr(permalink) + '#comments">去文章页查看</a></div>';
        }).then(function () {
            panel.dataset.loading = '';
            panel.removeAttribute('aria-busy');
        });
    }

    function setReplyPreviewVisibility(card, open) {
        var preview = card && card.querySelector('[data-reply-preview]');
        if (preview) {
            preview.hidden = !!open;
        }

        var say = card && card.querySelector('[data-say-comment]');
        if (say) {
            say.hidden = !!open;
        }
    }

    function toggleHomePanel(toggle) {
        var card = toggle.closest('.feed-item');
        var panel = card && card.querySelector('.home-comments');

        if (!panel) {
            return;
        }

        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');

        var form = panel.querySelector('.home-comment-form');
        var field = form && form.querySelector('textarea[name="text"], input[name="text"]');

        if (form) {
            form.classList.add('is-visible');
            form.classList.add('is-active');
        }

        if (field) {
            focusHomeField(field, form);
        }

    }

    function setHomeReply(panel, id, name, url, tag) {
        var form = panel && panel.querySelector('.home-comment-form');
        if (!form || !id) {
            return;
        }

        panel.dataset.parent = id;
        panel.dataset.replyName = name || '';
        panel.dataset.replyUrl = url || '';
        panel.dataset.replyTag = tag || '';
        form.classList.add('is-visible');
        form.classList.add('is-active');
        var hint = form.querySelector('.reply-hint');
        if (hint) {
            hint.hidden = false;
            var text = hint.querySelector('.reply-hint-text');
            if (text) {
                text.textContent = '正在回复 @' + (name || '评论');
            }
        }

        var textarea = form.querySelector('textarea[name="text"], input[name="text"]');
        if (textarea) {
            focusHomeField(textarea, form);
        }
    }

    function cancelHomeReply(panel) {
        if (!panel) {
            return;
        }
        panel.dataset.parent = '0';
        panel.dataset.replyName = '';
        panel.dataset.replyUrl = '';
        panel.dataset.replyTag = '';
        var hint = panel.querySelector('.reply-hint');
        if (hint) {
            hint.hidden = true;
        }
    }

    function replaceHomeCommentList(panel, listHTML) {
        if (!panel) {
            return;
        }

        var inner = panel.querySelector('.home-comments-inner');

        if (!inner) {
            return;
        }

        var social = panel.querySelector('.home-social');

        if (!social) {
            social = doc.createElement('div');
            social.className = 'home-social';
            var form = panel.querySelector('.home-comment-form');
            inner.insertBefore(social, form || null);
        }

        var holder = doc.createElement('div');
        holder.innerHTML = listHTML || '';

        var next = holder.querySelector('.qzone-comment-list');

        if (!next) {
            next = doc.createElement('div');
            next.className = 'qzone-comment-list';
        }

        var current = social.querySelector('.qzone-comment-list');
        var anchorIndex = -1;
        var anchorTop = 0;

        if (current && current.parentNode) {
            var currentRect = current.getBoundingClientRect();
            if (currentRect.top < window.innerHeight && currentRect.bottom > 0) {
                var currentItems = current.querySelectorAll('.qzone-comment');
                for (var i = 0; i < currentItems.length; i++) {
                    var itemRect = currentItems[i].getBoundingClientRect();
                    if (itemRect.bottom > 0) {
                        anchorIndex = i;
                        anchorTop = itemRect.top;
                        break;
                    }
                }
            }
            current.parentNode.replaceChild(next, current);
        } else {
            social.appendChild(next);
        }

        if (anchorIndex > -1) {
            var nextItems = next.querySelectorAll('.qzone-comment');
            var anchorNode = nextItems[Math.min(anchorIndex, nextItems.length - 1)];
            if (anchorNode) {
                var delta = anchorNode.getBoundingClientRect().top - anchorTop;
                if (Math.abs(delta) > 1) {
                    var root = document.documentElement;
                    var previousBehavior = root.style.scrollBehavior;
                    root.style.scrollBehavior = 'auto';
                    window.scrollTo(0, window.pageYOffset + delta);
                    root.style.scrollBehavior = previousBehavior;
                }
            }
        }

        var empty = panel.querySelector('.qzone-empty');

        if (empty && empty.parentNode) {
            empty.parentNode.removeChild(empty);
        }

        social.classList.toggle('has-activity', !!next.children.length);
        panel.classList.toggle('is-empty', !next.children.length);
    }

    function fetchFreshHomeComments(toggle) {
        var cid = toggle ? toggle.getAttribute('data-cid') : '';

        if (!cid) {
            return Promise.reject(new Error('missing cid'));
        }

        var url = window.location.pathname + window.location.search;
        url += (url.indexOf('?') === -1 ? '?' : '&') + 'sleek_comment_refresh=' + Date.now()
            + '_' + Math.random().toString(36).slice(2, 6);

        return fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.text();
        }).then(function (html) {
            var parsed = new DOMParser().parseFromString(html, 'text/html');
            var fresh = parsed.querySelector('#home-comments-' + cid)
                || parsed.querySelector('.home-comments[data-cid="' + cid + '"]');
            var list = fresh && fresh.querySelector('.qzone-comment-list');

            if (!fresh || !list) {
                throw new Error('missing comments');
            }

            return {
                fresh: fresh,
                list: list,
                count: fresh.querySelectorAll('.qzone-comment').length
            };
        });
    }

    function freshListHasAuthor(list, author) {
        var want = String(author || '').replace(/\s+/g, ' ').trim();
        if (!want) {
            return true;
        }

        return Array.prototype.some.call(list.querySelectorAll('.qzone-name'), function (node) {
            return node.textContent.replace(/\s+/g, ' ').trim() === want;
        });
    }

    function refreshHomeCommentList(panel, toggle, expected) {
        if (!panel) {
            return Promise.resolve(false);
        }

        return fetchFreshHomeComments(toggle).then(function (data) {
            if (expected) {
                if (typeof expected.minCount === 'number' && data.count < expected.minCount) {
                    return false;
                }
                if (expected.author && !freshListHasAuthor(data.list, expected.author)) {
                    return false;
                }
            }

            replaceHomeCommentList(panel, sanitizeCommentList(data.list));
            updateHomeCount(toggle, data.count);
            panel.dataset.count = String(data.count);
            return true;
        }).catch(function () {
            return false;
        });
    }

    function verifyHomeCommentSaved(panel, toggle, beforeCount, author) {
        if (!panel) {
            return Promise.resolve(false);
        }

        return fetchFreshHomeComments(toggle).then(function (data) {
            if (data.count <= beforeCount) {
                return false;
            }
            if (!freshListHasAuthor(data.list, author)) {
                return false;
            }

            replaceHomeCommentList(panel, sanitizeCommentList(data.list));
            updateHomeCount(toggle, data.count);
            panel.dataset.count = String(data.count);
            return true;
        }).catch(function () {
            return false;
        });
    }

    function utf8BytesOf(str) {
        var out = [];
        for (var i = 0; i < str.length; i++) {
            var code = str.charCodeAt(i);
            if (code < 0x80) {
                out.push(code);
            } else if (code < 0x800) {
                out.push(0xc0 | (code >> 6), 0x80 | (code & 0x3f));
            } else if (code < 0xd800 || code >= 0xe000) {
                out.push(0xe0 | (code >> 12), 0x80 | ((code >> 6) & 0x3f), 0x80 | (code & 0x3f));
            } else {
                i++;
                var next = str.charCodeAt(i);
                var cp = 0x10000 + (((code & 0x3ff) << 10) | (next & 0x3ff));
                out.push(0xf0 | (cp >> 18), 0x80 | ((cp >> 12) & 0x3f), 0x80 | ((cp >> 6) & 0x3f), 0x80 | (cp & 0x3f));
            }
        }
        return out;
    }

    function md5Hex(input) {
        var bytes = utf8BytesOf(String(input));
        var shifts = [7, 12, 17, 22, 7, 12, 17, 22, 7, 12, 17, 22, 7, 12, 17, 22,
            5, 9, 14, 20, 5, 9, 14, 20, 5, 9, 14, 20, 5, 9, 14, 20,
            4, 11, 16, 23, 4, 11, 16, 23, 4, 11, 16, 23, 4, 11, 16, 23,
            6, 10, 15, 21, 6, 10, 15, 21, 6, 10, 15, 21, 6, 10, 15, 21];
        var k = [];
        for (var i = 0; i < 64; i++) {
            k[i] = Math.floor(Math.abs(Math.sin(i + 1)) * 4294967296) >>> 0;
        }
        var bitLen = bytes.length * 8;
        bytes.push(0x80);
        while (bytes.length % 64 !== 56) {
            bytes.push(0);
        }
        var low = bitLen >>> 0;
        var high = Math.floor(bitLen / 4294967296) >>> 0;
        for (var j = 0; j < 4; j++) {
            bytes.push((low >>> (j * 8)) & 0xff);
        }
        for (var j2 = 0; j2 < 4; j2++) {
            bytes.push((high >>> (j2 * 8)) & 0xff);
        }
        var a0 = 0x67452301, b0 = 0xefcdab89, c0 = 0x98badcfe, d0 = 0x10325476;
        for (var offset = 0; offset < bytes.length; offset += 64) {
            var m = [];
            for (var w = 0; w < 16; w++) {
                var idx = offset + w * 4;
                m[w] = (bytes[idx] | (bytes[idx + 1] << 8) | (bytes[idx + 2] << 16) | (bytes[idx + 3] << 24)) >>> 0;
            }
            var A = a0, B = b0, C = c0, D = d0;
            for (var r = 0; r < 64; r++) {
                var F, g;
                if (r < 16) {
                    F = (B & C) | (~B & D);
                    g = r;
                } else if (r < 32) {
                    F = (D & B) | (~D & C);
                    g = (5 * r + 1) % 16;
                } else if (r < 48) {
                    F = B ^ C ^ D;
                    g = (3 * r + 5) % 16;
                } else {
                    F = C ^ (B | ~D);
                    g = (7 * r) % 16;
                }
                F = (F + A + k[r] + m[g]) >>> 0;
                A = D;
                D = C;
                C = B;
                B = (B + ((F << shifts[r]) | (F >>> (32 - shifts[r])))) >>> 0;
            }
            a0 = (a0 + A) >>> 0;
            b0 = (b0 + B) >>> 0;
            c0 = (c0 + C) >>> 0;
            d0 = (d0 + D) >>> 0;
        }
        function leHex(v) {
            var out = '';
            for (var n = 0; n < 4; n++) {
                out += ('0' + ((v >>> (n * 8)) & 0xff).toString(16)).slice(-2);
            }
            return out;
        }
        return leHex(a0) + leHex(b0) + leHex(c0) + leHex(d0);
    }

    var crcTableCache = null;

    function crc32Value(str) {
        if (!crcTableCache) {
            crcTableCache = [];
            for (var n = 0; n < 256; n++) {
                var c = n;
                for (var k = 0; k < 8; k++) {
                    c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
                }
                crcTableCache[n] = c >>> 0;
            }
        }
        var bytes = utf8BytesOf(String(str));
        var crc = 0xffffffff;
        for (var i = 0; i < bytes.length; i++) {
            crc = (crcTableCache[(crc ^ bytes[i]) & 0xff] ^ (crc >>> 8)) >>> 0;
        }
        return (crc ^ 0xffffffff) >>> 0;
    }

    function rawUrlEncode(str) {
        return encodeURIComponent(str).replace(/[!'()*]/g, function (ch) {
            return '%' + ch.charCodeAt(0).toString(16).toUpperCase();
        });
    }

    function initialAvatarData(name) {
        name = String(name == null ? '' : name).trim();
        var chars = Array.from ? Array.from(name) : name.split('');
        var initial = chars.length ? chars[0] : '?';
        var hue = crc32Value(name) % 360;
        var safe = initial.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&apos;');
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 60 60">'
            + '<rect width="60" height="60" rx="30" fill="hsl(' + hue + ',52%,58%)"/>'
            + '<text x="30" y="31" text-anchor="middle" dominant-baseline="central" '
            + 'font-family="Arial,Helvetica,sans-serif" font-size="26" font-weight="600" fill="#fff">'
            + safe + '</text></svg>';
        return 'data:image/svg+xml;charset=UTF-8,' + rawUrlEncode(svg);
    }

    function parseJsonArray(value) {
        try {
            var arr = JSON.parse(value || '[]');
            return Array.isArray(arr) ? arr : [];
        } catch (e) {
            return [];
        }
    }

    function friendNameKey(name) {
        return String(name || '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function homeIsFriend(panel, name, url) {
        var hosts = parseJsonArray(panel.getAttribute('data-friend-hosts'));
        var names = parseJsonArray(panel.getAttribute('data-friend-names'));
        var siteUrl = String(url || '').trim();
        if (siteUrl.indexOf('//') === 0) {
            siteUrl = 'https:' + siteUrl;
        }
        if (/^https?:\/\//i.test(siteUrl)) {
            try {
                var host = new URL(siteUrl).hostname.toLowerCase().replace(/^www\./i, '');
                if (host && hosts.indexOf(host) !== -1) {
                    return true;
                }
            } catch (e) {
                /* ignore */
            }
        }
        var key = friendNameKey(name);
        return !!key && names.indexOf(key) !== -1;
    }

    function homeAuthorTag(panel, form, author, url) {
        var isLoggedIn = form && form.getAttribute('data-logged-in') === '1';
        if (isLoggedIn && form.getAttribute('data-user-owner') === '1') {
            return 'owner';
        }
        if (homeIsFriend(panel, author, url)) {
            return 'friend';
        }
        return 'guest';
    }

    function buildCommentTag(kind, hasSite) {
        if (kind !== 'owner' && kind !== 'friend' && kind !== 'guest') {
            return null;
        }
        var tag = doc.createElement('span');
        if (kind === 'owner') {
            tag.className = 'qzone-owner';
            tag.textContent = '博主';
        } else if (kind === 'friend') {
            tag.className = 'qzone-friend';
            tag.title = '友链好友';
            tag.textContent = '好友';
        } else if (hasSite === false) {
            tag.className = 'qzone-guest is-visitor';
            tag.title = '访客';
            tag.textContent = '访客';
        } else {
            tag.className = 'qzone-guest';
            tag.title = '新朋友';
            tag.textContent = '新朋友';
        }
        return tag;
    }

    function commentAvatarSource(panel, form, values) {
        if (form && form.getAttribute('data-logged-in') === '1') {
            return form.getAttribute('data-user-avatar') || panel.getAttribute('data-default-avatar') || '';
        }
        var email = String(values.mail || '').toLowerCase().trim();
        if (!email) {
            return panel.getAttribute('data-default-avatar') || '';
        }
        var mirror = String(panel.getAttribute('data-gravatar-mirror') || 'https://cravatar.cn/avatar/').trim();
        if (!mirror) {
            mirror = 'https://cravatar.cn/avatar/';
        }
        return mirror.replace(/\/+$/, '') + '/' + md5Hex(email) + '?d=mp&s=60';
    }

    function insertHomeCommentNode(list, item, parentId) {
        var safeParent = String(parentId || '').replace(/[^0-9]/g, '');
        if (!safeParent || safeParent === '0') {
            list.appendChild(item);
            return;
        }
        var target = list.querySelector('.qzone-comment[data-coid="' + safeParent + '"]');
        if (!target) {
            list.appendChild(item);
            return;
        }
        var items = Array.prototype.slice.call(list.children).filter(function (node) {
            return node.classList && node.classList.contains('qzone-comment');
        });
        var byCoid = {};
        items.forEach(function (node) {
            var coid = node.getAttribute('data-coid');
            if (coid) {
                byCoid[coid] = node;
            }
        });
        var isDescendant = function (node) {
            var walk = node.getAttribute('data-parent');
            var guard = 0;
            while (walk && walk !== '0' && guard < 20) {
                if (String(walk) === safeParent) {
                    return true;
                }
                var parentNode = byCoid[String(walk)];
                if (!parentNode) {
                    break;
                }
                walk = parentNode.getAttribute('data-parent');
                guard++;
            }
            return false;
        };
        var ref = target;
        var start = items.indexOf(target);
        for (var i = start + 1; i < items.length; i++) {
            if (isDescendant(items[i])) {
                ref = items[i];
            } else {
                break;
            }
        }
        list.insertBefore(item, ref.nextSibling);
    }

    function appendHomeComment(panel, values, pending, parentId) {
        var inner = panel.querySelector('.home-comments-inner');
        if (!inner) {
            return;
        }

        var social = panel.querySelector('.home-social');
        var list = panel.querySelector('.qzone-comment-list');

        if (!social) {
            social = doc.createElement('div');
            social.className = 'home-social';
            var form = panel.querySelector('.home-comment-form');
            inner.insertBefore(social, form || null);
        }

        if (!list) {
            list = doc.createElement('div');
            list.className = 'qzone-comment-list';
            social.appendChild(list);
        }

        social.classList.add('has-activity');

        var empty = panel.querySelector('.qzone-empty');
        if (empty && empty.parentNode) {
            empty.parentNode.removeChild(empty);
        }

        var formEl = panel.querySelector('.home-comment-form');
        var isReply = parentId && parentId !== '0';

        var item = doc.createElement('div');
        item.className = 'qzone-comment' + (isReply ? ' is-reply' : '');
        item.setAttribute('data-parent', isReply ? String(parentId) : '0');

        var avatar = doc.createElement('img');
        avatar.className = 'qzone-avatar';
        var avatarSrc = commentAvatarSource(panel, formEl, values);
        var initialAvatar = initialAvatarData(values.author);
        avatar.alt = '';
        avatar.width = isReply ? 26 : 30;
        avatar.height = avatar.width;
        avatar.setAttribute('loading', 'eager');
        avatar.referrerPolicy = 'no-referrer';
        avatar.style.backgroundImage = 'url("' + initialAvatar + '")';
        avatar.style.backgroundPosition = 'center';
        avatar.style.backgroundSize = 'cover';
        avatar.style.backgroundRepeat = 'no-repeat';
        avatar.onerror = function () {
            this.onerror = null;
            this.src = initialAvatar;
        };
        avatar.src = avatarSrc;

        var body = doc.createElement('div');
        body.className = 'qzone-body';

        var head = doc.createElement('div');
        head.className = 'qzone-head';

        var name = doc.createElement('span');
        name.className = 'qzone-name';
        name.textContent = values.author;
        var authorSiteUrl = String(values.url || '').trim();
        if (authorSiteUrl.indexOf('//') === 0) {
            authorSiteUrl = 'https:' + authorSiteUrl;
        }
        if (/^https?:\/\//i.test(authorSiteUrl)) {
            var nameLink = doc.createElement('a');
            nameLink.className = 'qzone-name comment-site-link';
            nameLink.href = authorSiteUrl;
            nameLink.target = '_blank';
            nameLink.rel = 'nofollow ugc noopener noreferrer';
            nameLink.setAttribute('data-site-jump', '1');
            try {
                nameLink.setAttribute('data-site-host', new URL(authorSiteUrl).hostname.replace(/^www\./i, ''));
            } catch (e) {
                nameLink.setAttribute('data-site-host', '');
            }
            nameLink.textContent = values.author;
            name = nameLink;
        } else {
            authorSiteUrl = '';
        }

        var time = doc.createElement('time');
        time.className = 'qzone-time';
        var now = new Date();
        time.textContent = (now.getMonth() + 1) + '月' + now.getDate() + '日 '
            + (now.getHours() < 10 ? '0' : '') + now.getHours() + ':'
            + (now.getMinutes() < 10 ? '0' : '') + now.getMinutes();

        head.appendChild(name);

        var authorTagKind = homeAuthorTag(panel, formEl, values.author, values.url);
        var authorTag = buildCommentTag(authorTagKind, !!authorSiteUrl);
        if (authorTag) {
            head.appendChild(authorTag);
        }

        if (pending) {
            var badge = doc.createElement('span');
            badge.className = 'qzone-pending';
            badge.textContent = '待审核';
            head.appendChild(badge);
        }

        var text = doc.createElement('div');
        text.className = 'qzone-text';
        var textMain = doc.createElement('span');
        textMain.className = 'qzone-text-main';

        if (parentId && parentId !== '0' && panel.dataset.replyName) {
            var replyTo = doc.createElement('span');
            replyTo.className = 'qzone-reply-to';
            var replyPerson = doc.createElement('span');
            replyPerson.className = 'qzone-reply-person';
            var replyName = doc.createElement('b');
            var replySiteUrl = String(panel.dataset.replyUrl || '').trim();
            if (replySiteUrl.indexOf('//') === 0) {
                replySiteUrl = 'https:' + replySiteUrl;
            }
            if (/^https?:\/\//i.test(replySiteUrl)) {
                var replyLink = doc.createElement('a');
                replyLink.className = 'qzone-reply-author comment-site-link';
                replyLink.href = replySiteUrl;
                replyLink.target = '_blank';
                replyLink.rel = 'nofollow ugc noopener noreferrer';
                replyLink.setAttribute('data-site-jump', '1');
                try {
                    replyLink.setAttribute('data-site-host', new URL(replySiteUrl).hostname.replace(/^www\./i, ''));
                } catch (e) {
                    replyLink.setAttribute('data-site-host', '');
                }
                replyLink.textContent = panel.dataset.replyName;
                replyName.appendChild(replyLink);
            } else {
                replyName.textContent = panel.dataset.replyName;
            }
            replyPerson.appendChild(replyName);
            var replyTagKind = panel.dataset.replyTag || homeAuthorTag(panel, formEl, panel.dataset.replyName || '', replySiteUrl);
            var replyTag = buildCommentTag(replyTagKind, !!replySiteUrl);
            if (replyTag) {
                replyPerson.appendChild(replyTag);
            }
            replyPerson.appendChild(doc.createTextNode('：'));
            replyTo.appendChild(doc.createTextNode('回复 '));
            replyTo.appendChild(replyPerson);
            textMain.appendChild(replyTo);
        }

        appendCommentTextWithEmojis(textMain, values.text);
        text.appendChild(textMain);
        body.appendChild(head);
        body.appendChild(text);

        var foot = doc.createElement('div');
        foot.className = 'qzone-foot';
        foot.appendChild(time);
        var optimisticReply = doc.createElement('button');
        optimisticReply.type = 'button';
        optimisticReply.className = 'qzone-reply';
        optimisticReply.setAttribute('data-reply-to', '');
        optimisticReply.setAttribute('data-reply-name', values.author);
        optimisticReply.setAttribute('data-reply-url', authorSiteUrl);
        optimisticReply.setAttribute('data-reply-tag', authorTagKind || 'guest');
        optimisticReply.textContent = '回复';
        foot.appendChild(optimisticReply);
        body.appendChild(foot);

        var input = panel.querySelector('input[name="text"], textarea[name="text"]');

        if (input) {
            input.placeholder = '我也说一句';
        }

        item.appendChild(avatar);
        item.appendChild(body);
        insertHomeCommentNode(list, item, parentId);
        panel.classList.remove('is-empty');

        // 不在发送后自动滚动，避免页面跳动；保持用户当前浏览位置
        return item;
    }

    function submitHomeComment(form) {
        if (form.dataset.busy === '1') {
            return;
        }

        var panel = form.closest('.home-comments');
        var card = form.closest('.feed-item');
        var toggle = card && card.querySelector('[data-comment-toggle]');
        if (!panel || !toggle) {
            return;
        }

        var isLoggedIn = form.getAttribute('data-logged-in') === '1';
        var authorField = form.elements['author'];
        var mailField = form.elements['mail'];
        var urlField = form.elements['url'];
        var textField = form.elements['text'];
        var values = {
            author: authorField ? authorField.value.trim() : '',
            mail: mailField ? mailField.value.trim() : '',
            url: urlField ? urlField.value.trim() : '',
            text: textField ? textField.value.trim() : '',
            token: form.elements['_'] ? form.elements['_'].value : ''
        };

        if (isLoggedIn) {
            values.author = values.author || form.getAttribute('data-user-name') || '';
            values.mail = values.mail || form.getAttribute('data-user-mail') || '';
            values.url = values.url || form.getAttribute('data-user-url') || '';
        }

        if (!isLoggedIn && !values.author) {
            form.classList.add('is-active');
            showHomeNotice(panel, '请填写称呼。', 'error');
            if (authorField) {
                authorField.focus();
            }
            revealHomeNotice(panel);
            return;
        }
        if (!values.text) {
            form.classList.add('is-active');
            showHomeNotice(panel, '请填写评论内容。', 'error');
            if (textField) {
                textField.focus();
            }
            revealHomeNotice(panel);
            return;
        }
        if (!isLoggedIn && toggle.getAttribute('data-require-mail') === '1' && !values.mail) {
            form.classList.add('is-active');
            showHomeNotice(panel, '请填写邮箱地址。', 'error');
            if (mailField) {
                mailField.focus();
            }
            revealHomeNotice(panel);
            return;
        }
        if (!isLoggedIn && toggle.getAttribute('data-require-url') === '1' && !values.url) {
            form.classList.add('is-active');
            showHomeNotice(panel, '请填写网站地址。', 'error');
            if (urlField) {
                urlField.focus();
            }
            revealHomeNotice(panel);
            return;
        }

        form.dataset.busy = '1';
        var button = form.querySelector('.submit-btn');
        var originalButton = button ? button.innerHTML : '';
        if (button) {
            button.disabled = true;
            button.classList.add('is-loading');

            var submitLabel = button.querySelector('.submit-label');

            if (submitLabel) {
                submitLabel.textContent = '提交中…';
            }
        }
        hideHomeNotice(panel);

        var beforeCount = parseInt(panel.dataset.count || '0', 10);
        var parentId = panel.dataset.parent || '0';
        var previousReplyName = panel.dataset.replyName || '';
        var previousReplyUrl = panel.dataset.replyUrl || '';
        var previousReplyTag = panel.dataset.replyTag || '';
        var submittedText = values.text;

        // 先在页面中立即显示评论，不等待服务器响应和重定向
        var optimisticItem = appendHomeComment(panel, values, false, parentId);
        if (optimisticItem) {
            optimisticItem.classList.add('is-optimistic');
        }
        updateHomeCount(toggle, beforeCount + 1);
        panel.dataset.count = String(beforeCount + 1);
        panel.dataset.parent = '0';
        panel.dataset.replyName = '';
        panel.dataset.replyUrl = '';
        panel.dataset.replyTag = '';

        var hint = form.querySelector('.reply-hint');
        if (hint) {
            hint.hidden = true;
        }

        var composerCleared = false;

        function finishHomeSubmit() {
            form.dataset.busy = '0';
            if (button) {
                button.disabled = false;
                button.classList.remove('is-loading');
                button.innerHTML = originalButton;
            }
        }

        function clearHomeComposer() {
            if (composerCleared) {
                return;
            }
            composerCleared = true;
            if (textField) {
                textField.value = '';
            }
            form.classList.remove('is-active');
            form.classList.remove('is-visible');
        }

        function restoreHomeComposer() {
            composerCleared = false;
            panel.dataset.parent = parentId;
            panel.dataset.replyName = previousReplyName;
            panel.dataset.replyUrl = previousReplyUrl;
            panel.dataset.replyTag = previousReplyTag;
            if (hint) {
                hint.hidden = !parentId || parentId === '0';
                var hintText = hint.querySelector('.reply-hint-text');
                if (hintText && parentId && parentId !== '0') {
                    hintText.textContent = '正在回复 @' + (previousReplyName || '评论');
                }
            }
            if (textField) {
                textField.value = submittedText;
            }
            form.classList.add('is-visible');
            form.classList.add('is-active');
        }

        clearHomeComposer();

        submitHomeViaFetch(
            form.getAttribute('action'),
            toggle.getAttribute('data-permalink'),
            values,
            parentId,
            beforeCount
        ).then(function (result) {
            if (!isLoggedIn) {
                saveCommentProfile(values);
            }

            var count = parseInt(result.count, 10);
            if (isNaN(count)) {
                count = beforeCount + (result.pending ? 0 : 1);
            }

            if (result.pending) {
                if (optimisticItem) {
                    var pendingHead = optimisticItem.querySelector('.qzone-head');
                    if (pendingHead) {
                        var badge = doc.createElement('span');
                        badge.className = 'qzone-pending';
                        badge.textContent = '待审核';
                        pendingHead.appendChild(badge);
                    }
                }
            } else {
                // 用服务器列表替换临时评论；若列表还未包含新评论则保留临时评论
                refreshHomeCommentList(panel, toggle, {
                    minCount: beforeCount + 1,
                    author: values.author
                });
            }

            updateHomeCount(toggle, count);
            panel.dataset.count = String(count);
            clearHomeComposer();
            finishHomeSubmit();

            if (result.pending) {
                showHomeNotice(panel, '评论已提交，审核通过后显示。', 'success');
            } else {
                hideHomeNotice(panel);
            }
        }).catch(function (error) {
            // 请求异常时核对评论是否其实已写入，避免误删已提交的评论
            verifyHomeCommentSaved(panel, toggle, beforeCount, values.author).then(function (saved) {
                if (saved) {
                    clearHomeComposer();
                    finishHomeSubmit();
                    hideHomeNotice(panel);
                    return;
                }

                if (optimisticItem && optimisticItem.parentNode) {
                    optimisticItem.parentNode.removeChild(optimisticItem);
                }
                refreshHomeCommentList(panel, toggle);
                updateHomeCount(toggle, beforeCount);
                panel.dataset.count = String(beforeCount);
                panel.classList.toggle('is-empty', !panel.querySelector('.qzone-comment'));
                restoreHomeComposer();
                var errMessage = (error && error.message) || '评论提交失败，请稍后再试。';
                if (/failed to fetch|load failed|networkerror|network request/i.test(errMessage)) {
                    errMessage = '网络异常，评论未提交，请稍后重试。';
                }
                showHomeNotice(panel, errMessage, 'error');
                revealHomeNotice(panel);
                finishHomeSubmit();
            });
        });
    }

    function submitHomeViaFetch(commentUrl, permalink, values, parentId, beforeCount) {
        return new Promise(function (resolve, reject) {
            var pageUrl = window.location.href;
            try {
                pageUrl = new URL(permalink || window.location.href, window.location.href).href;
            } catch (e) {
                /* keep current page */
            }

            var endpoint = pageUrl.replace(/\/+$/, '') + '/comment';
            try {
                if (commentUrl) {
                    endpoint = new URL(commentUrl, window.location.href).href;
                }
            } catch (e) {
                /* fall back to permalink + /comment */
            }

            var body = new URLSearchParams();
            ['author', 'mail', 'url', 'text'].forEach(function (name) {
                body.set(name, values[name] || '');
            });
            body.set('_', values.token || '');
            body.set('parent', String(parentId || '0'));

            var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            var timer = controller ? window.setTimeout(function () {
                controller.abort();
            }, 30000) : 0;

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: body.toString(),
                credentials: 'same-origin',
                redirect: 'manual',
                referrer: pageUrl,
                referrerPolicy: 'unsafe-url',
                signal: controller ? controller.signal : undefined
            }).then(function (response) {
                if (timer) {
                    window.clearTimeout(timer);
                }
                if (response.type === 'opaqueredirect' || response.status === 0 || response.status === 301 || response.status === 302 || response.status === 303) {
                    resolve({
                        listHTML: '',
                        canComment: true,
                        count: beforeCount + 1,
                        pending: false
                    });
                    return Promise.resolve();
                }
                return response.text().then(function (html) {
                    if (!response.ok) {
                        var errDoc = new DOMParser().parseFromString(html, 'text/html');
                        var errText = (errDoc.body ? errDoc.body.textContent : '')
                            .replace(/\s+/g, ' ')
                            .trim()
                            .slice(0, 100);
                        throw new Error(errText || ('提交失败（HTTP ' + response.status + '）'));
                    }

                    var parsed = new DOMParser().parseFromString(html, 'text/html');
                    var root = parsed.querySelector('#comments');
                    if (!root) {
                        var errorNode = parsed.querySelector('h1, .error, .message');
                        var message = (errorNode ? errorNode.textContent : (parsed.body ? parsed.body.textContent : ''))
                            .replace(/\s+/g, ' ')
                            .trim()
                            .slice(0, 100);
                        throw new Error(message || '提交失败，请稍后重试。');
                    }

                    var list = root.querySelector('.comment-list');
                    var count = commentCountOf(root);
                    var pending = !!root.querySelector('.badge-pending, .comment-awaiting-moderation');
                    var hasText = false;
                    var needle = (values.text || '').trim().slice(0, 12);

                    if (needle) {
                        hasText = Array.prototype.some.call(root.querySelectorAll('.comment-text'), function (node) {
                            return node.textContent.indexOf(needle) !== -1;
                        });
                    }

                    if (!pending && count <= beforeCount && !hasText) {
                        throw new Error('评论未能提交，请刷新后重试或前往文章页评论。');
                    }

                    resolve({
                        listHTML: sanitizeCommentList(list),
                        canComment: !!root.querySelector('.respond form'),
                        count: count,
                        pending: pending
                    });
                });
            }).catch(function (error) {
                if (timer) {
                    window.clearTimeout(timer);
                }
                if (error && error.name === 'AbortError') {
                    reject(new Error('提交超时，请刷新后重试。'));
                    return;
                }
                reject(error);
            });
        });
    }

    doc.addEventListener('click', function (event) {
        var say = event.target.closest('[data-say-comment]');
        if (say) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            var sayCard = say.closest('.feed-item');
            var sayToggle = sayCard && sayCard.querySelector('[data-comment-toggle]');
            var sayPanel = sayCard && sayCard.querySelector('.home-comments');

            if (sayToggle && sayPanel) {
                event.preventDefault();
                if (sayPanel.hidden) {
                    toggleHomePanel(sayToggle);
                } else {
                    var sayForm = sayPanel.querySelector('.home-comment-form');
                    var sayInput = sayPanel.querySelector('textarea[name="text"], input[name="text"]');
                    if (sayInput) {
                        focusHomeField(sayInput, sayForm);
                    }
                }
            }
            return;
        }

        var preview = event.target.closest('[data-reply-preview]');
        if (preview) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            var card = preview.closest('.feed-item');
            var toggle = card && card.querySelector('[data-comment-toggle]');
            var panel = card && card.querySelector('.home-comments');

            if (toggle && panel) {
                event.preventDefault();
                if (panel.hidden) {
                    toggleHomePanel(toggle);
                }
            }
            return;
        }

        var toggle = event.target.closest('[data-comment-toggle]');
        if (toggle) {
            event.preventDefault();
            var toggleCard = toggle.closest('.feed-item');
            var togglePanel = toggleCard && toggleCard.querySelector('.home-comments');
            var toggleForm = togglePanel && togglePanel.querySelector('.qzone-form');

            $all('.home-comments').forEach(function (panel) {
                hideHomeNotice(panel);
            });

            if (toggleForm && toggleForm.classList.contains('is-visible') && !homeFormHasComment(toggleForm)) {
                hideHomeCommentForm(toggleForm);
                var closeField = toggleForm.querySelector('input[name="text"], textarea[name="text"]');
                if (closeField) {
                    closeField.blur();
                }
                return;
            }

            $all('.home-comments .home-comment-form.is-visible').forEach(function (otherForm) {
                if (otherForm !== toggleForm && !homeFormHasComment(otherForm)) {
                    hideHomeCommentForm(otherForm);
                }
            });

            if (toggleForm && togglePanel && !togglePanel.hidden && homeFormCanCollapse(toggleForm)) {
                collapseHomeForm(toggleForm);
                var toggleField = toggleForm.querySelector('input[name="text"], textarea[name="text"]');
                if (toggleField) {
                    toggleField.blur();
                }
                return;
            }

            $all('.qzone-form.is-active').forEach(function (otherForm) {
                if (otherForm !== toggleForm && homeFormCanCollapse(otherForm)) {
                    collapseHomeForm(otherForm);
                }
            });

            toggleHomePanel(toggle);
            return;
        }

        var cancel = event.target.closest('.home-comments .reply-cancel');
        if (cancel) {
            event.preventDefault();
            cancelHomeReply(cancel.closest('.home-comments'));
            return;
        }

        var qzoneReply = event.target.closest('.home-comments .qzone-reply');
        if (qzoneReply) {
            event.preventDefault();
            var qzonePanel = qzoneReply.closest('.home-comments');
            setHomeReply(
                qzonePanel,
                qzoneReply.getAttribute('data-reply-to'),
                qzoneReply.getAttribute('data-reply-name'),
                qzoneReply.getAttribute('data-reply-url'),
                qzoneReply.getAttribute('data-reply-tag') || ''
            );
            return;
        }

        var reply = event.target.closest('.home-comments .comment-actions a');
        if (!reply) {
            return;
        }

        var panel = reply.closest('.home-comments');
        var form = panel && panel.querySelector('.home-comment-form');
        if (!form) {
            return;
        }

        var match = (reply.getAttribute('href') || '').match(/replyTo=(\d+)/);
        if (!match) {
            return;
        }

        event.preventDefault();
        var body = reply.closest('.comment-body');
        var nameNode = body && body.querySelector('.comment-name');
        setHomeReply(panel, match[1], nameNode ? nameNode.textContent.trim() : '');
    });

    doc.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.classList || !form.classList.contains('home-comment-form')) {
            return;
        }
        event.preventDefault();
        submitHomeComment(form);
    }, true);

    /* ------------------------------------------------------------ misc */
    var hydratedProfile = readCommentProfile();

    $all('.qzone-form').forEach(function (form) {
        ['author', 'mail', 'url'].forEach(function (name) {
            var field = form.elements[name];

            if (field && !field.value && hydratedProfile[name]) {
                field.value = hydratedProfile[name];
            }

            if (field) {
                field.addEventListener('input', function () {
                    form.setAttribute('data-fields-touched', '1');
                });
            }
        });

        var input = form.querySelector('input[name="text"], textarea[name="text"]');
        if (input) {
            input.addEventListener('focus', function () {
                form.classList.add('is-active');
                syncCommentAction(form);
            });
        }
    });

    function syncCommentAction(form) {
    if (!form) {
        return;
    }

    var card = form.closest('.feed-item');
    var toggle = card && card.querySelector('[data-comment-toggle]');

    if (toggle) {
        toggle.classList.toggle('is-commenting', form.classList.contains('is-active'));
    }
}

function collapseHomeForm(form) {
    if (!form) {
        return;
    }

    form.classList.remove('is-active');
    syncCommentAction(form);

    var panel = form.closest('.home-comments');
    if (panel) {
        hideHomeNotice(panel);
    }
}

function homeFormHasComment(form) {
    var field = form && form.querySelector('textarea[name="text"], input[name="text"]');

    return !!(field && field.value.trim() !== '');
}

function hideHomeCommentForm(form) {
    if (!form) {
        return;
    }

    form.classList.remove('is-visible');
    form.classList.remove('is-active');

    var panel = form.closest('.home-comments');
    if (panel) {
        hideHomeNotice(panel);
        cancelHomeReply(panel);
    }
}

function homeFormCanCollapse(form) {
        if (!form || !form.classList.contains('is-active')) {
            return false;
        }

        var touched = form.getAttribute('data-fields-touched') === '1';
        var empty = ['author', 'mail', 'url'].every(function (name) {
            var field = form.elements[name];
            return !field || String(field.value || '').trim() === '';
        });

        return empty || !touched;
    }

    doc.addEventListener('click', function (event) {
        if (event.target.closest('[data-comment-toggle]')) {
            return;
        }

        var clickedForm = event.target.closest('.qzone-form');

        $all('.qzone-form.is-active').forEach(function (form) {
            if (form === clickedForm) {
                return;
            }

            if (homeFormCanCollapse(form)) {
                collapseHomeForm(form);
            }
        });

        if (clickedForm) {
            var clickedPanel = clickedForm.closest('.home-comments');

            $all('.home-comments').forEach(function (panel) {
                if (panel !== clickedPanel) {
                    hideHomeNotice(panel);
                }
            });

            $all('.home-comments .home-comment-form.is-visible').forEach(function (form) {
                if (form !== clickedForm && !homeFormHasComment(form)) {
                    hideHomeCommentForm(form);
                }
            });
            return;
        }

        $all('.home-comments').forEach(function (panel) {
            hideHomeNotice(panel);
        });

        $all('.home-comments .home-comment-form.is-visible').forEach(function (form) {
            if (!homeFormHasComment(form)) {
                hideHomeCommentForm(form);
            }
        });

        $all('.qzone-form.is-active').forEach(function (form) {
            if (homeFormCanCollapse(form)) {
                collapseHomeForm(form);
            }
        });
    });

    doc.addEventListener('focusin', function (event) {
        var form = event.target.closest('.qzone-form');

        if (!form || !event.target.matches('input, textarea')) {
            return;
        }

        form.classList.add('is-active');
        syncCommentAction(form);
    });

    doc.addEventListener('input', function (event) {
        var field = event.target.closest('.qzone-form input, .qzone-form textarea');

        if (!field) {
            return;
        }

        var form = field.closest('.qzone-form');

        if (field.name === 'author' || field.name === 'mail' || field.name === 'url') {
            form.setAttribute('data-fields-touched', '1');
        }

        var panel = form.closest('.home-comments');
        if (panel) {
            hideHomeNotice(panel);
        }
    });

    var LIKED_POSTS_KEY = 'sleek-liked-posts';

    function readLikedPosts() {
        try {
            var raw = localStorage.getItem(LIKED_POSTS_KEY);
            var list = raw ? JSON.parse(raw) : [];

            return Array.isArray(list) ? list.map(String) : [];
        } catch (e) {
            return [];
        }
    }

    function rememberLikedPost(cid) {
        cid = String(cid || '');

        if (!cid) {
            return;
        }

        try {
            var list = readLikedPosts();

            if (list.indexOf(cid) === -1) {
                list.push(cid);
                localStorage.setItem(LIKED_POSTS_KEY, JSON.stringify(list));
            }
        } catch (e) {
            /* ignore */
        }
    }

    function forgetLikedPost(cid) {
        cid = String(cid || '');

        try {
            var list = readLikedPosts().filter(function (item) {
                return item !== cid;
            });

            localStorage.setItem(LIKED_POSTS_KEY, JSON.stringify(list));
        } catch (e) {
            /* ignore */
        }
    }

    function setLikeButtonState(button, liked) {
        button.classList.toggle('is-liked', liked);
        button.setAttribute('aria-pressed', liked ? 'true' : 'false');
        button.disabled = false;
        button.title = liked ? '取消点赞' : '点赞';

        var label = button.querySelector('.shuo-act-label');

        if (label) {
            label.textContent = liked ? '已赞' : '点赞';
        }
    }

    function syncHomeSocial(panel) {
    var social = panel && panel.querySelector('.home-social');

    if (!social) {
        return;
    }

    var likes = social.querySelector('.qzone-likes:not([hidden])');
    var list = social.querySelector('.qzone-comment-list');
    var hasActivity = !!likes || !!(list && list.children.length);

    social.classList.toggle('has-activity', hasActivity);
}

function syncLikeSummary(cid, count) {
        $all('[data-like-summary-cid="' + cid + '"]').forEach(function (summary) {
            var counter = summary.querySelector('.like-summary-count');

            if (counter) {
                counter.textContent = count;
            }

            summary.hidden = count < 1;

            var panel = summary.closest('.home-comments');

            if (!panel) {
                return;
            }

            if (count > 0 || panel.querySelector('.qzone-comment')) {
                panel.classList.remove('is-empty');
            } else {
                panel.classList.add('is-empty');
            }

            syncHomeSocial(panel);
        });
    }

    function syncLikedButtons() {
        var liked = readLikedPosts();

        $all('[data-like-cid]').forEach(function (button) {
            var cid = String(button.getAttribute('data-like-cid') || '');
            var isLiked = button.classList.contains('is-liked');

            setLikeButtonState(button, isLiked);

            if (isLiked && liked.indexOf(cid) === -1) {
                rememberLikedPost(cid);
            } else if (!isLiked && liked.indexOf(cid) !== -1) {
                forgetLikedPost(cid);
            }
        });
    }

    syncLikedButtons();
    doc.addEventListener('sleek:pjax', syncLikedButtons);

    /* Likes: one delegated handler toggles like and unlike */
    var likeBusy = {};
    var LIKE_CLIENT_KEY = 'sleek-like-client';

    function likeClientId() {
        try {
            var id = localStorage.getItem(LIKE_CLIENT_KEY);

            if (!id) {
                if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                    id = window.crypto.randomUUID().replace(/-/g, '');
                } else {
                    id = 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
                }

                localStorage.setItem(LIKE_CLIENT_KEY, id);
            }

            return id;
        } catch (e) {
            return '';
        }
    }
    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0) {
            return;
        }

        var button = event.target.closest ? event.target.closest('[data-like-cid]') : null;

        if (!button || button.dataset.busy === '1') {
            return;
        }

        var cid = button.getAttribute('data-like-cid');
        var url = button.getAttribute('data-like-url');

        if (!cid || !url || likeBusy[cid]) {
            return;
        }

        event.preventDefault();

        var wasLiked = button.classList.contains('is-liked') || readLikedPosts().indexOf(String(cid)) !== -1;
        var nextLiked = !wasLiked;
        var client = likeClientId();
        var requestUrl = url + (url.indexOf('?') === -1 ? '?' : '&') + 'action=' + (wasLiked ? 'unlike' : 'like')
            + (client ? '&client=' + encodeURIComponent(client) : '');
        var items = $all('[data-like-cid="' + cid + '"]');
        var snapshots = [];
        var optimisticCount = 0;

        items.forEach(function (item, index) {
            var counter = item.querySelector('.like-count');
            var countText = counter ? String(counter.textContent || '').trim() : '';
            var currentCount = /^\d+$/.test(countText) ? parseInt(countText, 10) : 0;

            if (index === 0) {
                optimisticCount = Math.max(0, currentCount + (nextLiked ? 1 : -1));
            }

            snapshots.push({
                item: item,
                count: counter ? counter.textContent : '',
                liked: item.classList.contains('is-liked'),
                pressed: item.getAttribute('aria-pressed'),
                title: item.getAttribute('title'),
                ariaLabel: item.getAttribute('aria-label')
            });

            /* 先乐观更新，点按即时有反馈；服务端返回后再校准 */
            if (counter) {
                counter.textContent = optimisticCount;
            }

            setLikeButtonState(item, nextLiked);
        });

        likeBusy[cid] = true;
        button.dataset.busy = '1';
        items.forEach(function (item) {
            item.disabled = true;
            item.classList.add('is-loading');
        });

        fetch(requestUrl, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Like failed');
            }
            return response.json();
        }).then(function (data) {
            if (!data || !data.ok) {
                throw new Error('Like failed');
            }

            if (data.liked) {
                rememberLikedPost(cid);
            } else {
                forgetLikedPost(cid);
            }

            items.forEach(function (item) {
                var counter = item.querySelector('.like-count');

                if (counter) {
                    counter.textContent = data.count;
                    counter.classList.remove('is-bumping');
                    void counter.offsetWidth;
                    counter.classList.add('is-bumping');
                }

                item.classList.remove('is-loading');
                setLikeButtonState(item, !!data.liked);

                if (data.liked && !wasLiked) {
                    item.classList.remove('is-popping');
                    void item.offsetWidth;
                    item.classList.add('is-popping');
                    window.setTimeout(function () {
                        item.classList.remove('is-popping');
                    }, 920);
                }
            });

            syncLikeSummary(cid, Number(data.count) || 0);
        }).catch(function () {
            snapshots.forEach(function (snap) {
                var item = snap.item;
                var counter = item.querySelector('.like-count');

                if (counter) {
                    counter.textContent = snap.count;
                }

                item.classList.toggle('is-liked', !!snap.liked);
                item.setAttribute('aria-pressed', snap.pressed === null ? (snap.liked ? 'true' : 'false') : snap.pressed);
                if (snap.title !== null) {
                    item.setAttribute('title', snap.title);
                }
                if (snap.ariaLabel !== null) {
                    item.setAttribute('aria-label', snap.ariaLabel);
                }
                item.disabled = false;
                item.classList.remove('is-loading');
            });
        }).finally(function () {
            delete likeBusy[cid];
            button.dataset.busy = '0';
            items.forEach(function (item) {
                item.disabled = false;
                item.classList.remove('is-loading');
            });
        });
    });

    /* Long comments can expand and collapse */
document.addEventListener('click', function (event) {
    var button = event.target && event.target.closest
        ? event.target.closest('[data-comment-expand]')
        : null;

    if (!button) {
        return;
    }

    var body = button.closest('.qzone-body');
    var text = body ? body.querySelector('.qzone-text-main') : null;

    if (!text) {
        return;
    }

    event.preventDefault();
    var expanded = !text.classList.contains('is-expanded');
    text.classList.toggle('is-expanded', expanded);
    text.classList.toggle('is-clamped', !expanded);
    var label = button.querySelector('.qzone-expand-text');

    if (label) {
        label.textContent = expanded ? '收起' : '显示全部';
    } else {
        button.textContent = expanded ? '收起' : '显示全部';
    }

    button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
});

$all('.hero-avatar img, .shuo-avatar img, .drawer-brand img').forEach(function (img) {
        function recoverAvatar() {
            if (img.getAttribute('data-avatar-retry') !== '1') {
                img.setAttribute('data-avatar-retry', '1');
                var src = img.getAttribute('src') || '';
                if (src) {
                    img.src = src + (src.indexOf('?') > -1 ? '&' : '?') + '_r=' + Date.now();
                    return;
                }
            }
            img.style.display = 'none';
        }

        img.addEventListener('error', recoverAvatar);
        if (img.complete && !img.naturalWidth) {
            recoverAvatar();
        }
    });

    $all('.post-nav .pn-item').forEach(function (item) {
        var link = item.querySelector('a[href]');

        if (!link) {
            return;
        }

        item.addEventListener('click', function (event) {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            if (event.target.closest('a, button')) {
                return;
            }

            window.location.href = link.href;
        });
    });

    $all('.article a[href^="http"]').forEach(function (link) {
        if (link.hostname && link.hostname !== window.location.hostname) {
            link.target = '_blank';
            link.rel = 'noopener nofollow';
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 900 && body.classList.contains('nav-open')) {
            setDrawer(false);
        }
    });

    /* 评论提交时给出反馈，避免重复点击 */
    var commentForm = doc.getElementById('comment-form');
    if (commentForm) {
        commentForm.addEventListener('submit', function () {
            var btn = doc.getElementById('comment-submit');
            if (btn) {
                window.setTimeout(function () {
                    btn.disabled = true;
                    btn.classList.add('is-loading');

                    var submitLabel = btn.querySelector('.submit-label');

                    if (submitLabel) {
                        submitLabel.textContent = '提交中…';
                    }
                }, 10);
            }
        });
    }


/* ------------------------------------------------------------ card reveal */
(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        return;
    }

    var selector = '.feed-item, .card, .about-card, .about-heat-card, .archive-card, .archive-year, .archive-item, .album-card, .album-item, .links-card, .link-card, .tag-card, .tag-cloud-card, .post-card';
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
        });
    }, {
        root: null,
        rootMargin: '0px 0px -6% 0px',
        threshold: 0
    });

    var queued = false;

    function prepare(root) {
        var scope = root && root.nodeType === 1 ? root : document;
        var nodes = [];

        if (scope.matches && scope.matches(selector)) {
            nodes.push(scope);
        }

        if (scope.querySelectorAll) {
            Array.prototype.forEach.call(scope.querySelectorAll(selector), function (node) {
                nodes.push(node);
            });
        }

        nodes.forEach(function (node, index) {
            if (node.classList.contains('sleek-reveal') || node.closest('.sleek-music-dock, .site-header, .hero, .site-footer, .comments-list, .comment-body, .post-nav, .lightbox, .search-overlay, .drawer')) {
                return;
            }

            node.classList.add('sleek-reveal');
            node.style.setProperty('--reveal-delay', Math.min(index * 32, 140) + 'ms');
            observer.observe(node);
        });
    }

    function queuePrepare() {
        if (queued) {
            return;
        }

        queued = true;
        window.requestAnimationFrame(function () {
            queued = false;
            prepare(document);
        });
    }

    prepare(document);
    document.addEventListener('sleek:pjax', queuePrepare);

    if ('MutationObserver' in window) {
        var mutationObserver = new MutationObserver(queuePrepare);
        mutationObserver.observe(document.body, { childList: true, subtree: true });
    }
})();

})();

(function () {
    'use strict';

    var cleanup = null;

    function initPostToc() {
        if (cleanup) {
            cleanup();
            cleanup = null;
        }

        var article = document.querySelector('.post-card .article');
        var card = article ? article.closest('.post-card') : null;

        if (!article || !card) {
            return;
        }

        var headings = Array.prototype.slice.call(article.querySelectorAll('h2, h3')).filter(function (heading) {
            return heading.textContent.trim() !== '';
        });

        if (headings.length < 2) {
            return;
        }

        var usedIds = {};

        headings.forEach(function (heading, index) {
            if (!heading.id) {
                heading.id = 'toc-' + (index + 1);
            }

            var base = heading.id;
            var suffix = 2;

            while (usedIds[heading.id]) {
                heading.id = base + '-' + suffix;
                suffix++;
            }

            usedIds[heading.id] = true;
        });

        function buildNav(className) {
            var nav = document.createElement('nav');
            nav.className = className;

            headings.forEach(function (heading) {
                var link = document.createElement('a');
                link.href = '#' + heading.id;
                link.textContent = heading.textContent.trim().replace(/\s+/g, ' ');
                link.className = heading.tagName === 'H3' ? 'is-sub' : '';
                nav.appendChild(link);
            });

            return nav;
        }

        var aside = document.createElement('aside');
        aside.className = 'post-toc';
        aside.setAttribute('data-post-toc', '');
        aside.setAttribute('aria-label', '文章目录');
        aside.innerHTML = '<div class="post-toc-head"><div><span class="post-toc-kicker">CONTENTS</span><strong>目录</strong></div><em>' + headings.length + ' 节</em></div><div class="post-toc-progress"><i></i></div>';
        aside.appendChild(buildNav('post-toc-nav'));
        document.body.appendChild(aside);

        var mobile = document.createElement('details');
        mobile.className = 'post-toc-mobile';
        mobile.setAttribute('data-post-toc', '');
        mobile.innerHTML = '<summary><span><b>目录</b><em>' + headings.length + ' 节</em></span><i aria-hidden="true"></i></summary>';
        mobile.appendChild(buildNav('post-toc-mobile-nav'));
        card.insertBefore(mobile, article);

        var links = Array.prototype.slice.call(document.querySelectorAll('.post-toc-nav a, .post-toc-mobile-nav a'));
        var progress = aside.querySelector('.post-toc-progress i');
        var articleTop = 0;
        var articleHeight = 0;

        function measure() {
            var rect = article.getBoundingClientRect();
            articleTop = rect.top + window.pageYOffset;
            articleHeight = article.offsetHeight;
        }

        function update() {
            var scrollY = window.pageYOffset || document.documentElement.scrollTop;
            var threshold = scrollY + 150;
            var current = 0;

            headings.forEach(function (heading, index) {
                if (heading.getBoundingClientRect().top + scrollY <= threshold) {
                    current = index;
                }
            });

            if (scrollY + window.innerHeight >= document.documentElement.scrollHeight - 80) {
                current = headings.length - 1;
            }

            links.forEach(function (link) {
                var active = link.getAttribute('href') === '#' + headings[current].id;
                link.classList.toggle('is-active', active);

                if (active) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });

            var visible = scrollY + 180 > articleTop && scrollY < articleTop + articleHeight - 160;
            aside.classList.toggle('is-visible', visible);

            if (progress) {
                var ratio = (scrollY + 160 - articleTop) / Math.max(1, articleHeight - 260);
                progress.style.width = Math.min(100, Math.max(0, ratio * 100)) + '%';
            }
        }

        var ticking = false;

        function onScroll() {
            if (ticking) {
                return;
            }

            ticking = true;
            window.requestAnimationFrame(function () {
                ticking = false;
                update();
            });
        }

        links.forEach(function (link) {
            link.addEventListener('click', function (event) {
                var target = document.getElementById(link.getAttribute('href').slice(1));

                if (!target) {
                    return;
                }

                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });

                var parent = link.closest('details');

                if (parent) {
                    parent.open = false;
                }
            });
        });

        measure();
        update();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', measure, { passive: true });

        cleanup = function () {
            aside.remove();
            mobile.remove();
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', measure);
        };
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPostToc);
    } else {
        initPostToc();
    }

    document.addEventListener('sleek:pjax', initPostToc);
})();

/* Homepage photo carousel: drag, damping, arrows and native touch swipe */
(function () {
    function initPhotoCarousels() {
        var carousels = document.querySelectorAll('[data-photo-carousel]');

        Array.prototype.forEach.call(carousels, function (carousel) {
            if (carousel.getAttribute('data-carousel-ready') === '1') {
                return;
            }

            carousel.setAttribute('data-carousel-ready', '1');
            var wrapper = carousel.closest('.shuo-gallery');
            var prev = wrapper ? wrapper.querySelector('[data-gallery-prev]') : null;
            var next = wrapper ? wrapper.querySelector('[data-gallery-next]') : null;
            var dots = wrapper ? wrapper.querySelector('[data-gallery-dots]') : null;
            /* Rubber-band track: the slides ride on an inner track so the strip can be
               pulled past either end without fighting the native scroll clamp. */
            var track = carousel.querySelector('.shuo-track');

            if (!track) {
                track = document.createElement('div');
                track.className = 'shuo-track';

                while (carousel.firstChild) {
                    track.appendChild(carousel.firstChild);
                }

                carousel.appendChild(track);
            }

            var slides = Array.prototype.slice.call(track.querySelectorAll('.shuo-photo'));
            var overshoot = 0;
            var down = false;
            var moved = false;
            var startX = 0;
            var startScroll = 0;
            var lastX = 0;
            var lastTime = 0;
            var velocity = 0;
            var glideFrame = 0;

            function applyOvershoot() {
                track.style.transform = overshoot
                    ? 'translate3d(' + overshoot.toFixed(2) + 'px,0,0)'
                    : '';
                carousel.setAttribute('data-shift', overshoot.toFixed(1));
            }

            function stepSize() {
                var first = carousel.querySelector('.shuo-photo');

                if (!first) {
                    return carousel.clientWidth;
                }

                var host = track || carousel;
                var gap = parseFloat(getComputedStyle(host).columnGap || '0') || 0;

                return first.getBoundingClientRect().width + gap;
            }

            function maxScroll() {
                return Math.max(0, carousel.scrollWidth - carousel.clientWidth);
            }

            function slideLeft(index) {
                var slide = slides[index];

                if (!slide) {
                    return 0;
                }

                var track = carousel.getBoundingClientRect();
                var rect = slide.getBoundingClientRect();

                return Math.max(0, carousel.scrollLeft + rect.left - track.left);
            }

            function nearestSlide() {
                var max = maxScroll();

                if (max <= 2) {
                    return 0;
                }

                if (carousel.scrollLeft >= max - 2) {
                    return slides.length - 1;
                }

                if (carousel.scrollLeft <= 2) {
                    return 0;
                }

                var active = 0;
                var line = carousel.scrollLeft + 8;

                slides.forEach(function (slide, index) {
                    if (slideLeft(index) <= line) {
                        active = index;
                    }
                });

                return active;
            }

            function scrollToSlide(index) {
                var slide = slides[index];

                if (!slide) {
                    return;
                }

                stopGlide();

                carousel.scrollTo({
                    left: Math.min(maxScroll(), slideLeft(index)),
                    behavior: 'smooth'
                });
            }

            function updateControls() {
                var max = maxScroll();
                var scrollable = max > 2;

                if (wrapper) {
                    wrapper.classList.toggle('is-scrollable', scrollable);
                    wrapper.classList.toggle('is-start', carousel.scrollLeft <= 2);
                    wrapper.classList.toggle('is-end', carousel.scrollLeft >= max - 2);
                }

                if (prev) {
                    prev.disabled = carousel.scrollLeft <= 2;
                }

                if (next) {
                    next.disabled = carousel.scrollLeft >= max - 2;
                }

                if (dots) {
                    var active = nearestSlide();

                    Array.prototype.forEach.call(dots.querySelectorAll('button'), function (dot, index) {
                        dot.classList.toggle('is-active', index === active);
                        dot.setAttribute('aria-selected', index === active ? 'true' : 'false');
                    });
                }
            }

            function stopGlide() {
                if (glideFrame) {
                    cancelAnimationFrame(glideFrame);
                    glideFrame = 0;
                }

                carousel.classList.remove('is-gliding');
            }

            function snapToNearest() {
                updateControls();
            }

            function glide(initialVelocity) {
                stopGlide();

                if (Math.abs(initialVelocity) < 0.4) {
                    snapToNearest();
                    return;
                }

                carousel.classList.add('is-gliding');
                var speed = initialVelocity;
                var last = performance.now();

                function frame(now) {
                    var dt = Math.min(32, now - last);
                    last = now;
                    var factor = dt / 16.67;
                    var before = carousel.scrollLeft;

                    carousel.scrollLeft = before + speed * factor;
                    speed *= Math.pow(0.9, factor);

                    if (carousel.scrollLeft === before) {
                        speed = 0;
                    }

                    if (Math.abs(speed) > 0.3) {
                        glideFrame = requestAnimationFrame(frame);
                    } else {
                        glideFrame = 0;
                        carousel.classList.remove('is-gliding');
                        snapToNearest();
                    }
                }

                glideFrame = requestAnimationFrame(frame);
            }

            function scrollByStep(direction) {
                stopGlide();

                var max = maxScroll();
                var current = carousel.scrollLeft;
                var target = direction > 0 ? max : 0;

                if (direction > 0) {
                    for (var i = 0; i < slides.length; i++) {
                        var left = slideLeft(i);

                        if (left > current + 4) {
                            target = left;
                            break;
                        }
                    }
                } else {
                    for (var j = slides.length - 1; j >= 0; j--) {
                        var back = slideLeft(j);

                        if (back < current - 4) {
                            target = back;
                            break;
                        }
                    }
                }

                carousel.scrollTo({
                    left: Math.max(0, Math.min(max, target)),
                    behavior: 'smooth'
                });
            }

            carousel.addEventListener('dragstart', function (event) {
                event.preventDefault();
            });

            carousel.addEventListener('pointerdown', function (event) {
                if (event.pointerType !== 'mouse' || event.button !== 0) {
                    return;
                }

                stopGlide();
                down = true;
                moved = false;
                velocity = 0;
                startX = event.clientX;
                startScroll = carousel.scrollLeft;
                lastX = event.clientX;
                lastTime = performance.now();
                carousel.classList.add('is-dragging');
            });

            function moveDrag(event) {
                if (event.__sleekPhotoMoved) {
                    return;
                }

                event.__sleekPhotoMoved = true;

                if (!down) {
                    return;
                }

                var distance = event.clientX - startX;
                var now = performance.now();

                if (Math.abs(distance) > 4) {
                    moved = true;

                    var max = maxScroll();
                    var next = startScroll - distance;
                    var clamped = Math.max(0, Math.min(max, next));

                    /* Damped overshoot past either end; scrollLeft itself stays clamped. */
                    overshoot = -(next - clamped) * 0.34;
                    carousel.scrollLeft = clamped;
                    applyOvershoot();
                    event.preventDefault();
                }

                if (now - lastTime > 0) {
                    velocity = (event.clientX - lastX) / (now - lastTime);
                }

                lastX = event.clientX;
                lastTime = now;
            }

            // The document fallback keeps dragging working when pointer capture is unavailable.
            carousel.addEventListener('pointermove', moveDrag);
            document.addEventListener('pointermove', moveDrag, { passive: false });

            function endDrag(event) {
                if (event.__sleekPhotoEnded) {
                    return;
                }

                event.__sleekPhotoEnded = true;

                if (!down) {
                    return;
                }

                down = false;
                carousel.classList.remove('is-dragging');

                if (overshoot !== 0) {
                    overshoot = 0;
                    applyOvershoot();
                    return;
                }
                var recent = performance.now() - lastTime < 90;

                if (moved && recent && Math.abs(velocity) > 0.05) {
                    glide(-velocity * 14);
                } else {
                    snapToNearest();
                }
            }

            carousel.addEventListener('pointerup', endDrag);
            carousel.addEventListener('pointercancel', endDrag);
            document.addEventListener('pointerup', endDrag);
            document.addEventListener('pointercancel', endDrag);

            carousel.addEventListener('click', function (event) {
                if (moved) {
                    event.preventDefault();
                    event.stopPropagation();
                    moved = false;
                }
            }, true);

            carousel.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                    return;
                }

                event.preventDefault();
                var goingNext = event.key === 'ArrowRight';

                if (goingNext) {
                    carousel.setAttribute('data-gallery-navigated', '1');
                }

                scrollByStep(goingNext ? 1 : -1);
            });

            if (dots) {
                slides.forEach(function (slide, index) {
                    var dot = document.createElement('button');
                    dot.type = 'button';
                    dot.setAttribute('role', 'tab');
                    dot.setAttribute('aria-label', '第 ' + (index + 1) + ' 张图片');
                    dot.addEventListener('click', function () {
                        scrollToSlide(index);
                    });
                    dots.appendChild(dot);
                });
            }

            carousel.__sleekScrollStep = scrollByStep;
            slides.forEach(function (slide) {
                var image = slide.querySelector('img');

                if (!image) {
                    return;
                }

                if (image.complete) {
                    updateControls();
                } else {
                    image.addEventListener('load', updateControls, { once: true });
                }
            });

            if (window.ResizeObserver) {
                new ResizeObserver(updateControls).observe(carousel);
            }

            requestAnimationFrame(updateControls);
            carousel.addEventListener('scroll', updateControls, { passive: true });
            window.addEventListener('resize', updateControls);

            updateControls();
        });
    }

    document.addEventListener('click', function (event) {
        var button = event.target && event.target.closest
            ? event.target.closest('[data-gallery-prev], [data-gallery-next]')
            : null;

        if (!button || button.disabled) {
            return;
        }

        var gallery = button.closest('.shuo-gallery');
        var carousel = gallery ? gallery.querySelector('[data-photo-carousel]') : null;

        if (!carousel) {
            return;
        }

        event.preventDefault();
        var goingNext = button.hasAttribute('data-gallery-next');

        if (typeof carousel.__sleekScrollStep === 'function') {
            carousel.__sleekScrollStep(goingNext ? 1 : -1);
            return;
        }

        carousel.classList.remove('is-gliding');
        carousel.scrollBy({
            left: (goingNext ? 1 : -1) * carousel.clientWidth / 2,
            behavior: 'smooth'
        });
    });

    document.addEventListener('DOMContentLoaded', initPhotoCarousels);
    document.addEventListener('sleek:pjax', initPhotoCarousels);
    window.addEventListener('load', initPhotoCarousels);
    window.setTimeout(initPhotoCarousels, 800);

    // Infinite scroll appends new cards without a pjax event; initialize those too.
    if (window.MutationObserver) {
        var photoObserverQueued = false;
        var photoObserver = new MutationObserver(function () {
            if (photoObserverQueued) {
                return;
            }

            photoObserverQueued = true;
            requestAnimationFrame(function () {
                photoObserverQueued = false;
                initPhotoCarousels();
            });
        });

        document.addEventListener('DOMContentLoaded', function () {
            if (document.body) {
                photoObserver.observe(document.body, { childList: true, subtree: true });
            }
        });
    }
})();


/* Single-image thumbnails: 16:9 images get a wider preview */
(function () {
    function markSingleImage(box, img) {
        if (!box || !img || !img.naturalWidth || !img.naturalHeight) {
            return;
        }

        var ratio = img.naturalWidth / img.naturalHeight;
        box.classList.toggle('is-wide', Math.abs(ratio - 16 / 9) <= 0.05);
    }

    function initSingleImages() {
        var boxes = document.querySelectorAll('.shuo-photos.count-1');
        Array.prototype.forEach.call(boxes, function (box) {
            var img = box.querySelector('img');

            if (!img) {
                return;
            }

            if (img.complete) {
                markSingleImage(box, img);
            } else {
                img.addEventListener('load', function () {
                    markSingleImage(box, img);
                }, { once: true });
            }
        });
    }

    document.addEventListener('load', function (event) {
        var img = event.target;

        if (img && img.tagName === 'IMG') {
            markSingleImage(img.closest('.shuo-photos.count-1'), img);
        }
    }, true);

    document.addEventListener('DOMContentLoaded', initSingleImages);
    document.addEventListener('sleek:pjax', initSingleImages);
})();

/* Sliding navigation indicator */
(function () {
    function initNavIndicator() {
        var nav = document.querySelector('.hero-nav .header-nav');

        if (!nav || nav.getAttribute('data-indicator-ready') === '1') {
            return;
        }

        var links = Array.prototype.slice.call(nav.querySelectorAll('.nav-link'));

        if (!links.length) {
            return;
        }

        nav.setAttribute('data-indicator-ready', '1');

        var indicator = nav.querySelector('.nav-indicator');

        if (!indicator) {
            indicator = document.createElement('span');
            indicator.className = 'nav-indicator';
            indicator.setAttribute('aria-hidden', 'true');
            nav.insertBefore(indicator, nav.firstChild);
        }

        var active = nav.querySelector('.nav-link.current') || links[0];
        var current = active;
        var immediate = true;

        function place(link) {
            if (!link) {
                return;
            }

            var navRect = nav.getBoundingClientRect();
            var linkRect = link.getBoundingClientRect();

            if (immediate) {
                indicator.style.transition = 'none';
            }

            indicator.style.left = (linkRect.left - navRect.left + nav.scrollLeft) + 'px';
            indicator.style.width = linkRect.width + 'px';

            if (immediate) {
                requestAnimationFrame(function () {
                    indicator.style.transition = '';
                    immediate = false;
                });
            }
        }

        function show(link) {
            current = link || active;
            nav.classList.toggle('is-hovering', current !== active);
            place(current);
        }

        function reset() {
            current = active;
            nav.classList.remove('is-hovering');
            place(active);
        }

        links.forEach(function (link) {
            link.addEventListener('mouseenter', function () {
                show(link);
            });

            link.addEventListener('focus', function () {
                show(link);
            });
        });

        nav.addEventListener('mouseleave', reset);
        nav.addEventListener('focusout', function (event) {
            if (!nav.contains(event.relatedTarget)) {
                reset();
            }
        });

        window.addEventListener('resize', function () {
            place(current);
        });

        nav.classList.add('nav-indicator-ready');
        place(active);
    }

    document.addEventListener('DOMContentLoaded', initNavIndicator);
    document.addEventListener('sleek:pjax', initNavIndicator);
})();

/* Music handle: mirror the playing cover onto the circular disc. */
(function () {
    'use strict';

    var doc = document;

    function wire() {
        var reopen = doc.querySelector('.sleek-music-reopen');
        if (!reopen || reopen.dataset.discWired === '1') {
            return;
        }

        if (!reopen.querySelector('img')) {
            return;
        }

        reopen.dataset.discWired = '1';

        // The handle now stays a plain vinyl disc, so the album art is never
        // copied into it and can never disagree with what is playing.
        reopen.classList.remove('has-disc-cover');

        // The disc is the only visible music control now, so treat a tap on it
        // as "play" too: resume the loaded track right inside the gesture,
        // before the player panel swaps in.
        function resumeFromDisc() {
            var dock = doc.querySelector('[data-sm-dock]');
            var audio = dock ? dock.querySelector('audio[data-sm-audio]') : null;

            if (!audio || !audio.getAttribute('src') || !audio.paused) {
                return;
            }

            try {
                audio.muted = false;
                var promise = audio.play();

                if (promise && typeof promise.catch === 'function') {
                    promise.catch(function () {});
                }
            } catch (e) {
                /* ignore */
            }
        }

        // A dead NetEase track must not quietly turn into another song: keep
        // the dock on the track that was tapped and say it is unavailable.
        function markDockError() {
            var dock = doc.querySelector('[data-sm-dock]');
            var main = dock ? dock.querySelector('.sm-dock-main') : null;

            if (!main || main.querySelector('.sm-dock-error')) {
                return;
            }

            var badge = doc.createElement('span');
            badge.className = 'sm-dock-error';
            badge.textContent = '该歌曲暂无音源';
            main.appendChild(badge);
        }

        function clearDockError() {
            var badge = doc.querySelector('[data-sm-dock] .sm-dock-error');

            if (badge && badge.parentNode) {
                badge.parentNode.removeChild(badge);
            }
        }

        function guardAudio() {
            var audio = doc.querySelector('[data-sm-dock] audio[data-sm-audio]');

            if (!audio || audio.dataset.errorGuard === '1') {
                return;
            }

            audio.dataset.errorGuard = '1';

            audio.addEventListener('error', markDockError);
            audio.addEventListener('playing', clearDockError);
            audio.addEventListener('loadstart', clearDockError);
            audio.addEventListener('emptied', clearDockError);
        }

        window.setTimeout(guardAudio, 400);

        doc.addEventListener('click', function (event) {
            var target = event.target;
            if (!target || !target.closest) {
                return;
            }
            if (target.closest('.sleek-music-reopen')) {
                resumeFromDisc();
            }
        }, true);
    }

    document.addEventListener('DOMContentLoaded', wire);
    document.addEventListener('sleek:pjax', wire);
    window.addEventListener('load', wire);
})();
/* ------------------------------------------------------- now-playing lyric */
(function () {
    'use strict';

    var LRC_TAG = /\[(\d{1,3}):(\d{1,2})(?:[.:](\d{1,3}))?\]/g;

    var box = null;
    var textEl = null;
    var lines = [];
    var cache = {};
    var trackKey = '';
    var lineIndex = -2;
    var requestSeq = 0;
    var swapTimer = 0;
    var started = false;

    function dockRoot() {
        return document.querySelector('[data-sm-dock]');
    }

    function audioEl() {
        return document.querySelector('[data-sm-dock] audio[data-sm-audio]')
            || document.querySelector('audio[data-sm-audio]');
    }

    function trackId(audio) {
        var src = audio.currentSrc || audio.src || '';
        var match = /[?&]id=(\d+)/.exec(src);
        return match ? match[1] : '';
    }

    function parseLrc(raw) {
        var out = [];
        if (!raw) {
            return out;
        }
        raw.split(/\r?\n/).forEach(function (line) {
            var text = line.replace(LRC_TAG, '').trim();
            if (!text) {
                return;
            }
            var tag;
            LRC_TAG.lastIndex = 0;
            while ((tag = LRC_TAG.exec(line))) {
                var minutes = parseInt(tag[1], 10) || 0;
                var seconds = parseInt(tag[2], 10) || 0;
                var fraction = tag[3] ? parseInt((tag[3] + '00').slice(0, 3), 10) / 1000 : 0;
                out.push({ time: minutes * 60 + seconds + fraction, text: text });
            }
        });
        out.sort(function (a, b) {
            return a.time - b.time;
        });
        return out;
    }

    function indexAt(time) {
        var low = 0;
        var high = lines.length - 1;
        var found = -1;
        while (low <= high) {
            var mid = (low + high) >> 1;
            if (lines[mid].time <= time) {
                found = mid;
                low = mid + 1;
            } else {
                high = mid - 1;
            }
        }
        return found;
    }

    function hideBox() {
        if (box && !box.hidden) {
            box.hidden = true;
        }
        lineIndex = -2;
    }

    function showBox() {
        if (box && box.hidden) {
            box.hidden = false;
        }
    }

    function swapText(next) {
        if (!textEl || textEl.textContent === next) {
            return;
        }
        if (swapTimer) {
            window.clearTimeout(swapTimer);
        }
        textEl.classList.add('is-swapping');
        swapTimer = window.setTimeout(function () {
            swapTimer = 0;
            textEl.textContent = next;
            textEl.classList.remove('is-swapping');
        }, 130);
    }

    function loadLyrics(id) {
        var seq = ++requestSeq;
        var root = dockRoot();
        var endpoint = root ? (root.getAttribute('data-sm-lyrics-url') || '') : '';

        if (cache[id]) {
            lines = cache[id];
            lineIndex = -2;
            return;
        }

        lines = [];
        lineIndex = -2;

        if (!endpoint || !window.fetch) {
            return;
        }

        fetch(endpoint + '?id=' + encodeURIComponent(id), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            if (seq !== requestSeq) {
                return;
            }
            var parsed = data && data.ok ? parseLrc(data.lrc || '') : [];
            cache[id] = parsed;
            lines = parsed;
            lineIndex = -2;
        }).catch(function () {
            if (seq === requestSeq) {
                lines = [];
            }
        });
    }

    function sync() {
        var audio = audioEl();
        if (!audio) {
            hideBox();
            return;
        }

        var id = trackId(audio);
        var dock = dockRoot();
        var playing = !!dock && dock.classList.contains('is-playing');

        if (!playing && !audio.paused) {
            playing = true;
        }

        if (id !== trackKey) {
            trackKey = id;
            lines = [];
            lineIndex = -2;
            if (id) {
                loadLyrics(id);
            }
        }

        if (!id || !playing || !lines.length) {
            hideBox();
            return;
        }

        var index = indexAt(audio.currentTime);
        if (index < 0) {
            hideBox();
            return;
        }

        showBox();

        if (index !== lineIndex) {
            lineIndex = index;
            swapText(lines[index].text);
        }
    }

    function togglePlayback() {
        var audio = audioEl();
        if (!audio) {
            return;
        }
        var button = document.querySelector('[data-sm-dock] .sm-dock-play');
        if (button) {
            button.click();
            return;
        }
        if (audio.paused) {
            audio.play();
        } else {
            audio.pause();
        }
    }

    function ready() {
        box = document.getElementById('top-nav-lyric');
        textEl = document.getElementById('top-nav-lyric-text');

        if (!box || !textEl) {
            return;
        }

        if (!box.dataset.lyricWired) {
            box.dataset.lyricWired = '1';
            box.addEventListener('click', togglePlayback);
        }

        if (started) {
            sync();
            return;
        }

        started = true;
        window.setInterval(sync, 260);
        document.addEventListener('click', function () {
            window.setTimeout(sync, 80);
        }, true);

        sync();
    }

    document.addEventListener('DOMContentLoaded', ready);
    document.addEventListener('sleek:pjax', ready);
    window.addEventListener('load', ready);
})();

/* Fit the nav lyric line: measure, and start the marquee when it overflows. */
(function () {
    'use strict';

    var box = null;
    var textEl = null;
    var noteEl = null;
    var refitTimer = 0;

    function fit() {
        if (!box || !textEl || box.hidden || !box.getClientRects().length) {
            return;
        }

        box.classList.remove('is-scrolling');
        box.style.removeProperty('--lyric-shift');
        box.style.removeProperty('--lyric-dur');

        if (!textEl.textContent) {
            return;
        }

        var noteW = noteEl ? Math.round(noteEl.getBoundingClientRect().width) : 0;
        var padRight = parseFloat(window.getComputedStyle(box).paddingRight || 0) || 0;
        var avail = box.clientWidth - (noteW > 0 ? noteW + 7 : 0) - padRight;

        var natural = Math.round(textEl.getBoundingClientRect().width);

        if (!isFinite(avail) || !isFinite(natural) || avail < 24 || natural < 1) {
            return;
        }

        if (natural <= avail + 2) {
            return;
        }

        var shift = avail - natural;
        var duration = Math.min(11, Math.max(3, Math.abs(shift) / 26 + 1.8));

        box.style.setProperty('--lyric-shift', Math.round(shift) + 'px');
        box.style.setProperty('--lyric-dur', duration.toFixed(1) + 's');
        box.classList.add('is-scrolling');
    }

    function refit() {
        window.clearTimeout(refitTimer);
        refitTimer = window.setTimeout(fit, 160);
    }

    function wire() {
        var next = document.getElementById('top-nav-lyric');
        var nextText = document.getElementById('top-nav-lyric-text');

        if (!next || !nextText) {
            return;
        }

        box = next;
        textEl = nextText;
        noteEl = box.querySelector('.tl-note');

        if (!box.dataset.fitWired) {
            box.dataset.fitWired = '1';
            window.addEventListener('resize', refit);
            document.addEventListener('sleek:pjax', refit);
            new MutationObserver(refit).observe(textEl, {
                childList: true,
                characterData: true,
                subtree: true
            });
            new MutationObserver(refit).observe(box, {
                attributes: true,
                attributeFilter: ['hidden']
            });
        }

        refit();
    }

    document.addEventListener('DOMContentLoaded', wire);
    document.addEventListener('sleek:pjax', wire);
    window.addEventListener('load', wire);
})();

/* Reaction bar: pick an emoji instead of a single heart */
(function () {
    'use strict';

    var CLIENT_KEY = 'sleek-like-client';
    var LABELS = {
        like: '爱心眼', smile: '微笑', gentle: '浅笑', shock: '吃惊',
        cry: '大哭', sad: '难过', sleepy: '犯困', wave: '打招呼',
        flushed: '脸红', kiss: '亲亲', cool: '酷', playful: '俏皮', grin: '大笑'
    };
    var ORDER = [
        'like', 'smile', 'gentle', 'shock', 'cry', 'sad', 'sleepy',
        'wave', 'flushed', 'kiss', 'cool', 'playful', 'grin'
    ];
    var LEGACY = {
        heart: 'like', thumb: 'like',
        love: 'kiss', flirt: 'kiss', tea: 'kiss', sleazy: 'kiss',
        haha: 'grin', happy: 'grin', tonguebig: 'grin', biglaugh: 'grin',
        wow: 'shock', wry: 'shock', awkward: 'shock', run: 'shock',
        sorry: 'shock', coldsweat: 'shock', sweat: 'shock', daze: 'shock',
        yes: 'smile', bow: 'smile',
        no: 'gentle', sigh: 'sad', whisk: 'gentle', drool: 'gentle',
        fakesmile: 'gentle', disdain: 'gentle',
        weary: 'sad',
        muyu: 'sleepy', zen: 'sleepy', free: 'sleepy', sleep: 'sleepy', sleepy: 'sleepy',
        music: 'cool', cool: 'cool', think: 'cool', sideeye: 'cool', smug: 'cool',
        badsmile: 'playful', tongue: 'playful', wink: 'playful',
        laughcry: 'cry', sob: 'cry',
        angry: 'flushed', roar: 'flushed'
    };

    function emojiSrc(key) {
        var base = window.__sleekReactionBase || '/usr/themes/carefree/assets/img/reactions/';
        return base + 'blob/' + key + '.gif?v=12';
    }

    function emojiImg(key, size) {
        return '<img class="reaction-emoji" src="' + emojiSrc(key) + '" alt="" width="' + size + '" height="' + size + '" loading="lazy">';
    }

    function readCookie(name) {
        try {
            var parts = document.cookie ? document.cookie.split('; ') : [];

            for (var i = 0; i < parts.length; i++) {
                var pair = parts[i].split('=');

                if (pair[0] === name) {
                    return decodeURIComponent(pair.slice(1).join('=') || '');
                }
            }
        } catch (e) {
            /* ignore */
        }

        return '';
    }

    function clientId() {
        var cookieId = readCookie('sleek_client');
        var stored = '';

        try {
            stored = localStorage.getItem(CLIENT_KEY) || '';
        } catch (e) {
            /* ignore */
        }

        /* 服务端按 cookie 识别当前用户，优先沿用同一个 id，避免无法取消 */
        var id = cookieId || stored;

        if (!id) {
            try {
                id = (window.crypto && typeof window.crypto.randomUUID === 'function')
                    ? window.crypto.randomUUID().replace(/-/g, '')
                    : 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
            } catch (e) {
                id = 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
            }
        }

        try {
            if (stored !== id) {
                localStorage.setItem(CLIENT_KEY, id);
            }
        } catch (e) {
            /* ignore */
        }

        try {
            document.cookie = 'sleek_client=' + encodeURIComponent(id) + ';path=/;max-age=31536000;samesite=Lax';
        } catch (e) {
            /* ignore */
        }

        /* cookie 写不进去时交给服务端按 IP/UA 识别，避免每次都用新身份 */
        if (readCookie('sleek_client') !== id) {
            return '';
        }

        return id;
    }

    function closePickers() {
        Array.prototype.forEach.call(document.querySelectorAll('.reaction-picker:not([hidden])'), function (picker) {
            picker.hidden = true;
            var add = picker.parentNode.querySelector('.reaction-add');

            if (add) {
                add.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function chipsHtml(breakdown, mine) {
        var out = '';

        breakdown = breakdown || {};
        mine = LEGACY[mine] || mine || '';

        var keys = ORDER.filter(function (key) {
            return (breakdown[key] || 0) > 0;
        });

        Object.keys(breakdown).forEach(function (key) {
            if (keys.indexOf(key) === -1 && (breakdown[key] || 0) > 0) {
                keys.push(key);
            }
        });

        keys.forEach(function (key) {
            var n = breakdown[key] || 0;
            var label = LABELS[key] || key;

            out += '<button type="button" class="reaction-chip' + (mine === key ? ' is-mine' : '')
                + '" data-reaction="' + key + '" title="' + label + '" aria-label="' + label + '">'
                + emojiImg(key, 26)
                + '<span class="reaction-num">' + n + '</span></button>';
        });

        return out;
    }

    function render(bar, data) {
        var chips = bar.querySelector('.reaction-chips');

        if (chips) {
            chips.innerHTML = chipsHtml(data.breakdown, data.mine);
        }

        bar.setAttribute('data-reaction-mine', data.mine || '');
        bar.classList.toggle('has-reactions', (data.count || 0) > 0);

        var hint = bar.querySelector('.reaction-hint');

        if (hint) {
            hint.hidden = !!data.mine || (data.count || 0) > 0;
        }

        var cid = bar.getAttribute('data-reaction-cid');

        Array.prototype.forEach.call(document.querySelectorAll('[data-like-cid="' + cid + '"]'), function (button) {
            var countEl = button.querySelector('.like-count');

            if (countEl) {
                countEl.textContent = data.count;
            }

            button.classList.toggle('is-liked', !!data.mine);
            button.setAttribute('aria-pressed', data.mine ? 'true' : 'false');
        });
    }

    function currentState(bar) {
        var breakdown = {};
        var total = 0;

        Array.prototype.forEach.call(bar.querySelectorAll('.reaction-chip[data-reaction]'), function (chip) {
            var key = chip.getAttribute('data-reaction') || '';
            var n = parseInt((chip.querySelector('.reaction-num') || {}).textContent || '0', 10) || 0;

            if (!key || n < 1) {
                return;
            }

            breakdown[key] = (breakdown[key] || 0) + n;
            total += n;
        });

        var cid = bar.getAttribute('data-reaction-cid');
        var counter = cid
            ? document.querySelector('[data-like-cid="' + cid + '"] .like-count')
            : null;

        if (counter) {
            var countText = String(counter.textContent || '').trim();

            if (/^\d+$/.test(countText)) {
                total = parseInt(countText, 10);
            }
        }

        return {
            count: total,
            mine: bar.getAttribute('data-reaction-mine') || '',
            breakdown: breakdown
        };
    }

    function optimisticState(state, key) {
        var mine = state.mine || '';
        var like = mine !== key;
        var breakdown = {};

        Object.keys(state.breakdown || {}).forEach(function (name) {
            breakdown[name] = state.breakdown[name];
        });

        if (!like) {
            breakdown[key] = Math.max(0, (breakdown[key] || 0) - 1);
            if (!breakdown[key]) {
                delete breakdown[key];
            }
        } else {
            if (mine && mine !== key) {
                breakdown[mine] = Math.max(0, (breakdown[mine] || 0) - 1);
                if (!breakdown[mine]) {
                    delete breakdown[mine];
                }
            }
            breakdown[key] = (breakdown[key] || 0) + 1;
        }

        return {
            count: Math.max(0, (state.count || 0) + (like ? (mine ? 0 : 1) : -1)),
            mine: like ? key : '',
            breakdown: breakdown
        };
    }

    function vote(bar, key) {
        var cid = bar.getAttribute('data-reaction-cid');
        var url = bar.getAttribute('data-reaction-url');

        if (!cid || !url || !key) {
            return;
        }

        /* 一次只允许一个请求在途，避免连点把同一个人算成两票 */
        if (bar.classList.contains('is-busy')) {
            return;
        }

        var previous = currentState(bar);
        var mine = previous.mine;
        var action = mine === key ? 'unlike' : 'like';
        var client = clientId();
        var full = url + (url.indexOf('?') === -1 ? '?' : '&')
            + 'action=' + action
            + '&reaction=' + encodeURIComponent(key)
            + (client ? '&client=' + encodeURIComponent(client) : '');

        bar.classList.add('is-busy');
        /* 先乐观更新界面，点按即时有反馈；服务端返回后再校准 */
        render(bar, optimisticState(previous, key));

        fetch(full, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Reaction failed');
            }
            return response.json();
        }).then(function (data) {
            if (data && data.ok) {
                render(bar, data);
            } else {
                render(bar, previous);
            }
        }).catch(function () {
            render(bar, previous);
        }).then(function () {
            bar.classList.remove('is-busy');
        });
    }

    document.addEventListener('click', function (event) {
        var add = event.target.closest ? event.target.closest('.reaction-add') : null;

        if (add) {
            var bar = add.closest('.reaction-bar');
            var picker = bar ? bar.querySelector('.reaction-picker') : null;

            if (picker) {
                var willOpen = picker.hidden;
                closePickers();
                picker.hidden = !willOpen;
                add.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            }

            return;
        }

        var chip = event.target.closest ? event.target.closest('[data-reaction]') : null;

        if (chip) {
            var owner = chip.closest('.reaction-bar');

            if (owner) {
                event.preventDefault();
                event.stopPropagation();
                vote(owner, chip.getAttribute('data-reaction'));
                closePickers();
            }

            return;
        }

        closePickers();
    }, true);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closePickers();
        }
    });
})();
/* sleekReplyFallback */
(function () {
    if (window.sleekReplyFallback) { return; }
    window.sleekReplyFallback = true;

    function openReply(panel, btn) {
        var form = panel.querySelector('.home-comment-form');
        if (!form) { return; }
        panel.dataset.parent = btn.getAttribute('data-reply-to') || '0';
        panel.dataset.replyName = btn.getAttribute('data-reply-name') || '';
        panel.dataset.replyUrl = btn.getAttribute('data-reply-url') || '';
        panel.dataset.replyTag = btn.getAttribute('data-reply-tag') || '';
        form.classList.add('is-visible');
        form.classList.add('is-active');
        var hint = form.querySelector('.reply-hint');
        if (hint) {
            hint.hidden = false;
            var text = hint.querySelector('.reply-hint-text');
            if (text) { text.textContent = '\u6b63\u5728\u56de\u590d @' + (panel.dataset.replyName || '\u8bc4\u8bba'); }
        }
        var ta = form.querySelector('textarea[name="text"], input[name="text"]');
        if (ta) {
            if (window.sleekFocusHomeField) {
                window.sleekFocusHomeField(ta, form);
            } else {
                try { ta.focus({ preventScroll: true }); } catch (e) { ta.focus(); }
            }
        }
    }

    function closeReply(panel) {
        var form = panel.querySelector('.home-comment-form');
        panel.dataset.parent = '0';
        panel.dataset.replyName = '';
        panel.dataset.replyUrl = '';
        panel.dataset.replyTag = '';
        var hint = panel.querySelector('.reply-hint');
        if (hint) { hint.hidden = true; }
        if (form) {
            form.classList.remove('is-visible');
            form.classList.remove('is-active');
        }
    }

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) { return; }
        var panel = target.closest('.home-comments');
        if (!panel) { return; }
        var replyBtn = target.closest('.qzone-reply');
        if (replyBtn) {
            event.preventDefault();
            event.stopPropagation();
            openReply(panel, replyBtn);
            return;
        }
        var cancel = target.closest('.reply-cancel');
        if (cancel) {
            event.preventDefault();
            event.stopPropagation();
            closeReply(panel);
            return;
        }
    }, true);
})();
/* bilibili card facade: click to mount the official player */
(function () {
    function init() {
        var cards = document.querySelectorAll('.bili-card[data-bili-src]:not([data-bili-engine="dash"])');
        Array.prototype.forEach.call(cards, function (card) {
            if (card.getAttribute('data-bili-ready')) { return; }
            card.setAttribute('data-bili-ready', '1');
            var cover = card.getAttribute('data-bili-cover');
            if (cover) { card.style.backgroundImage = 'url("' + cover + '")'; }
            card.addEventListener('click', function () {
                if (card.classList.contains('is-playing')) { return; }
                var iframe = document.createElement('iframe');
                iframe.className = 'bili-card-frame';
                iframe.setAttribute('src', card.getAttribute('data-bili-src') || '');
                iframe.setAttribute('allowfullscreen', 'true');
                iframe.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture');
                iframe.setAttribute('referrerpolicy', 'no-referrer-when-downgrade');
                card.innerHTML = '';
                card.classList.add('is-playing');
                card.appendChild(iframe);
            });
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    document.addEventListener('pjax:end', init);
})();

/* __biliDelegated: capture-phase fallback so card clicks always mount the player */
(function(){document.addEventListener('click',function(e){if(!e.target||!e.target.closest)return;var c=e.target.closest('.bili-card[data-bili-src]');if(!c)return;if(c.getAttribute('data-bili-engine')==='dash')return;if(c.classList.contains('is-playing'))return;var src=c.getAttribute('data-bili-src');if(!src)return;e.preventDefault();var f=document.createElement('iframe');f.className='bili-card-frame';f.src=src;f.setAttribute('allow','autoplay; fullscreen; picture-in-picture');f.setAttribute('allowfullscreen','');f.setAttribute('frameborder','0');f.setAttribute('scrolling','no');c.classList.add('is-playing');c.innerHTML='';c.appendChild(f);},true);})();

/* comment author external link confirmation */
(function () {
    if (window.sleekSiteJumpReady) { return; }
    window.sleekSiteJumpReady = true;

    var modal = null;
    var pendingUrl = '';

    function hostFromUrl(url) {
        try {
            return new URL(url, window.location.href).hostname.replace(/^www\./i, '');
        } catch (e) {
            return '';
        }
    }

    function ensureModal() {
        if (modal) { return modal; }
        modal = document.createElement('div');
        modal.className = 'site-jump-modal';
        modal.hidden = true;
        modal.innerHTML = ''
            + '<div class="site-jump-backdrop" data-site-jump-close></div>'
            + '<section class="site-jump-dialog" role="dialog" aria-modal="true" aria-labelledby="site-jump-title" tabindex="-1">'
            + '<span class="site-jump-icon" aria-hidden="true">'
            + '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/></svg>'
            + '</span>'
            + '<h2 class="site-jump-title" id="site-jump-title">即将离开本站</h2>'
            + '<p class="site-jump-desc">将前往 <strong class="site-jump-host"></strong></p>'
            + '<p class="site-jump-note">该链接由评论者填写的个人网站提供，请注意甄别内容。</p>'
            + '<div class="site-jump-actions">'
            + '<button type="button" class="site-jump-cancel" data-site-jump-close>取消</button>'
            + '<button type="button" class="site-jump-confirm">继续访问</button>'
            + '</div>'
            + '</section>';
        document.body.appendChild(modal);

        modal.addEventListener('click', function (event) {
            if (event.target.closest('[data-site-jump-close]')) {
                event.preventDefault();
                closeModal();
                return;
            }
            if (event.target.closest('.site-jump-confirm')) {
                event.preventDefault();
                var url = pendingUrl;
                closeModal();
                if (!url) { return; }
                var a = document.createElement('a');
                a.href = url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                document.body.appendChild(a);
                a.click();
                if (a.parentNode) { a.parentNode.removeChild(a); }
            }
        });
        return modal;
    }

    function openModal(url, host) {
        pendingUrl = url;
        var box = ensureModal();
        var hostNode = box.querySelector('.site-jump-host');
        if (hostNode) {
            hostNode.textContent = host || hostFromUrl(url) || url;
        }
        box.hidden = false;
        document.documentElement.classList.add('site-jump-open');
        var cancel = box.querySelector('.site-jump-cancel');
        if (cancel) {
            window.setTimeout(function () { cancel.focus(); }, 30);
        }
    }

    function closeModal() {
        if (!modal) { return; }
        modal.hidden = true;
        pendingUrl = '';
        document.documentElement.classList.remove('site-jump-open');
        if (!modal.hidden) { return; }
        var focusBack = modal._lastTrigger;
        if (focusBack && focusBack.focus) {
            try { focusBack.focus(); } catch (e) {}
        }
        modal._lastTrigger = null;
    }

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) { return; }
        var link = target.closest('a.comment-site-link[data-site-jump]');
        if (!link) { return; }
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) { return; }
        var href = link.getAttribute('href') || '';
        if (!/^https?:\/\//i.test(href)) { return; }
        event.preventDefault();
        var box = ensureModal();
        box._lastTrigger = link;
        openModal(href, link.getAttribute('data-site-host') || '');
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.hidden) {
            event.preventDefault();
            closeModal();
        }
    });
})();
