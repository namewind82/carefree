(function () {
    'use strict';

    if (!window.fetch || !window.history || !window.history.pushState || !window.DOMParser) {
        return;
    }

    var root = document.documentElement;
    var main = document.getElementById('main');
    var currentRequest = null;
    var loading = false;
    var loadingUrl = '';
    var loadSeq = 0;
    var pjaxMode = false;
    var lastPath = window.location.pathname + window.location.search;
    var PREFETCH_TTL = 10000;
    var prefetchCache = {};

    if (!main) {
        return;
    }

    function musicPlaying() {
        var audios = document.querySelectorAll('audio');

        return Array.prototype.some.call(audios, function (audio) {
            return !audio.paused && !audio.ended;
        });
    }

    function isEligible(link) {
        if (!link || link.target || link.hasAttribute('download') || link.hasAttribute('data-no-pjax')) {
            return false;
        }

        if (link.origin !== window.location.origin) {
            return false;
        }

        if (!musicPlaying()) {
            return false;
        }

        var href = link.getAttribute('href') || '';

        if (href === '' || href.charAt(0) === '#' || /^(?:mailto|tel|javascript):/i.test(href)) {
            return false;
        }

        if (link.pathname === '/' && link.hash !== '') {
            return false;
        }

        if (/\/(?:admin|action|comment)(?:\/|$)/i.test(link.pathname)) {
            return false;
        }

        if (/\/(?:feed|rss)(?:\/|$)/i.test(link.pathname) || /\.(?:xml|json|zip|rar|7z|pdf|jpe?g|png|webp|gif|mp3|mp4|m3u8)$/i.test(link.pathname)) {
            return false;
        }

        return true;
    }

    function requestHtml(url, timeoutMs) {
        var controller = window.AbortController ? new AbortController() : null;
        var timedOut = false;
        var timer = window.setTimeout(function () {
            timedOut = true;

            if (controller) {
                controller.abort();
            }
        }, timeoutMs || 9000);

        var promise = fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'SleekPjax'
            },
            signal: controller ? controller.signal : undefined
        }).then(function (response) {
            if (!response.ok) {
                var err = new Error('http ' + response.status);
                err.timedOut = timedOut;
                throw err;
            }

            return response.text();
        }).then(function (text) {
            window.clearTimeout(timer);
            return text;
        }, function (error) {
            window.clearTimeout(timer);
            if (error) {
                error.timedOut = timedOut || !!error.timedOut;
            }
            throw error;
        });

        return {
            promise: promise,
            abort: function () {
                window.clearTimeout(timer);

                if (controller) {
                    controller.abort();
                }
            }
        };
    }

    function prunePrefetch() {
        var now = Date.now();
        var keys = Object.keys(prefetchCache);

        keys.forEach(function (key) {
            var item = prefetchCache[key];

            if (!item || now - item.at > PREFETCH_TTL * 2) {
                if (item && item.abort) {
                    item.abort();
                }
                delete prefetchCache[key];
            }
        });

        keys = Object.keys(prefetchCache);

        if (keys.length > 6) {
            keys.sort(function (a, b) {
                return (prefetchCache[a] ? prefetchCache[a].at : 0) - (prefetchCache[b] ? prefetchCache[b].at : 0);
            });

            while (keys.length > 6) {
                var oldKey = keys.shift();
                var oldItem = prefetchCache[oldKey];

                if (oldItem && oldItem.abort) {
                    oldItem.abort();
                }
                delete prefetchCache[oldKey];
            }
        }
    }

    function prefetch(url) {
        var now = Date.now();
        var cached = prefetchCache[url];

        if (cached && now - cached.at < PREFETCH_TTL) {
            return cached;
        }

        if (cached && cached.abort) {
            cached.abort();
        }

        var request = requestHtml(url, 12000);
        var entry = {
            at: now,
            abort: request.abort,
            promise: request.promise.then(function (html) {
                entry.at = Date.now();
                return html;
            }, function (error) {
                if (prefetchCache[url] === entry) {
                    delete prefetchCache[url];
                }
                throw error;
            })
        };

        prefetchCache[url] = entry;
        prunePrefetch();

        return entry;
    }

    function prefetchLink(event) {
        if (!musicPlaying()) {
            return;
        }

        var link = event.target && event.target.closest ? event.target.closest('a') : null;

        if (!link || !isEligible(link)) {
            return;
        }

        prefetch(link.href);
    }

    function syncNav(nextDoc) {
        var nextCurrent = nextDoc.querySelector('.hero-nav .nav-link.current');
        var nextHref = nextCurrent ? nextCurrent.getAttribute('href') : '';

        Array.prototype.forEach.call(document.querySelectorAll('.hero-nav .nav-link'), function (link) {
            var match = nextHref !== '' && link.getAttribute('href') === nextHref;
            link.classList.toggle('current', match);

            if (match) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        var nextTop = nextDoc.querySelector('.top-nav-link.is-current');
        var nextTopHref = nextTop ? nextTop.getAttribute('href') : '';

        Array.prototype.forEach.call(document.querySelectorAll('.top-nav-link'), function (link) {
            var match = nextTopHref !== '' && link.getAttribute('href') === nextTopHref;
            link.classList.toggle('is-current', match);

            if (match) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function syncBody(nextDoc) {
        if (!nextDoc.body) {
            return;
        }

        var runtimeClasses = ['has-mini-player', 'lightbox-open', 'overlay-open', 'status-open', 'mui-scrolling', 'nav-open'];
        var kept = [];

        Array.prototype.forEach.call(runtimeClasses, function (cls) {
            if (document.body.classList.contains(cls)) {
                kept.push(cls);
            }
        });

        document.body.className = nextDoc.body.className;

        Array.prototype.forEach.call(kept, function (cls) {
            document.body.classList.add(cls);
        });
    }

    function runScripts(container) {
        Array.prototype.forEach.call(container.querySelectorAll('script'), function (oldScript) {
            var script = document.createElement('script');

            Array.prototype.forEach.call(oldScript.attributes, function (attr) {
                script.setAttribute(attr.name, attr.value);
            });

            script.text = oldScript.textContent;
            oldScript.parentNode.replaceChild(script, oldScript);
        });
    }

    function scrollToHash(hash) {
        if (!hash || hash.length < 2) {
            return;
        }

        var id = hash.slice(1);

        try {
            id = decodeURIComponent(id);
        } catch (e) {
            /* keep raw id */
        }

        var target = document.getElementById(id);

        if (!target) {
            return;
        }

        var top = target.getBoundingClientRect().top + window.pageYOffset - 86;
        window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
    }

    function replaceMain(nextDoc, url, push) {
        var nextMain = nextDoc.getElementById('main');

        if (!nextMain) {
            throw new Error('missing main');
        }

        main.replaceWith(nextMain);
        main = nextMain;
        pjaxMode = true;

        document.title = nextDoc.title;
        syncNav(nextDoc);
        syncBody(nextDoc);
        runScripts(main);

        if (push) {
            window.history.pushState({ sleekPjax: true }, '', url);
        }

        window.scrollTo(0, 0);
        lastPath = window.location.pathname + window.location.search;

        if (window.location.hash) {
            scrollToHash(window.location.hash);
        }

        root.classList.remove('is-pjaxing');
        loading = false;
        loadingUrl = '';
        currentRequest = null;

        document.dispatchEvent(new CustomEvent('sleek:pjax', {
            detail: { url: url }
        }));
    }

    function load(url, push) {
        if (loading && loadingUrl === url) {
            return;
        }

        if (currentRequest && currentRequest.abort) {
            currentRequest.abort();
        }

        var seq = ++loadSeq;
        loading = true;
        loadingUrl = url;
        root.classList.add('is-pjaxing');

        var cached = prefetchCache[url];
        var entry = cached && Date.now() - cached.at < PREFETCH_TTL ? cached : prefetch(url);
        currentRequest = entry;

        entry.promise.then(function (html) {
            if (seq !== loadSeq) {
                return;
            }

            if (prefetchCache[url] === entry) {
                delete prefetchCache[url];
            }

            var nextDoc = new DOMParser().parseFromString(html, 'text/html');
            replaceMain(nextDoc, url, push);
        }).catch(function (error) {
            if (seq !== loadSeq) {
                return;
            }

            root.classList.remove('is-pjaxing');
            loading = false;
            loadingUrl = '';
            currentRequest = null;

            if (prefetchCache[url] === entry) {
                delete prefetchCache[url];
            }

            if (error && error.name === 'AbortError' && !error.timedOut) {
                return;
            }

            window.location.href = url;
        });
    }

    window.addEventListener('click', function (event) {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        var link = event.target.closest('a');

        if (link && (link.hasAttribute('data-comment-toggle')
            || link.hasAttribute('data-say-comment')
            || link.hasAttribute('data-reply-preview')
            || link.closest('.home-comments'))) {
            return;
        }

        if (link && link.hash && link.pathname === window.location.pathname && link.search === window.location.search) {
            event.preventDefault();

            if (link.hash.length > 1) {
                window.history.pushState({ sleekPjax: true }, '', link.hash);
                scrollToHash(link.hash);
            }

            return;
        }

        if (!isEligible(link)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        document.dispatchEvent(new CustomEvent('sleek:before-pjax'));
        load(link.href, true);
    }, true);

    ['mouseover', 'touchstart', 'focusin'].forEach(function (evt) {
        window.addEventListener(evt, prefetchLink, { passive: true });
    });

    window.addEventListener('popstate', function () {
        var currentPath = window.location.pathname + window.location.search;

        if (currentPath === lastPath) {
            if (window.location.hash) {
                scrollToHash(window.location.hash);
            }

            return;
        }

        lastPath = currentPath;

        if ((window.location.pathname === '/' || window.location.pathname === '') && !musicPlaying()) {
            window.location.reload();
            return;
        }

        load(window.location.href, false);
    });

    document.addEventListener('click', function (event) {
        if (!pjaxMode || event.defaultPrevented || event.button !== 0) {
            return;
        }

        var button = event.target.closest('[data-like-cid]');

        if (!button || button.dataset.busy === '1' || button.classList.contains('is-liked')) {
            return;
        }

        event.preventDefault();

        var cid = button.getAttribute('data-like-cid');
        var url = button.getAttribute('data-like-url');

        if (!cid || !url) {
            return;
        }

        button.dataset.busy = '1';
        button.classList.add('is-loading');

        fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            if (!data || !data.ok) {
                throw new Error('like failed');
            }

            Array.prototype.forEach.call(document.querySelectorAll('[data-like-cid="' + cid + '"]'), function (item) {
                var counter = item.querySelector('.like-count');

                if (counter) {
                    counter.textContent = data.count;
                }

                item.classList.remove('is-loading');
                item.classList.add('is-liked');
                item.setAttribute('aria-pressed', 'true');
                item.disabled = true;
            });

            Array.prototype.forEach.call(document.querySelectorAll('[data-like-summary-cid="' + cid + '"]'), function (summary) {
                var counter = summary.querySelector('.like-summary-count');

                if (counter) {
                    counter.textContent = data.count;
                }

                summary.hidden = false;
            });
        }).catch(function () {
            button.classList.remove('is-loading');
        }).then(function () {
            button.dataset.busy = '0';
        });
    });

    window.history.replaceState({ sleekPjax: true }, '', window.location.href);
})();
