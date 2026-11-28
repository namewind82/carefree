(function () {
    'use strict';

    var state = {
        ready: false,
        busy: false,
        actor: null,
        thread: null,
        path: null,
        paths: [],
        cargo: null,
        cargoImage: null,
        web: null,
        mirrorRoot: null,
        mirrorBound: false,
        initTimer: 0
    };

    function sleep(ms) {
        return new Promise(function (resolve) {
            window.setTimeout(resolve, ms);
        });
    }

    function rectOf(node) {
        if (!node) {
            return null;
        }

        var rect = node.getBoundingClientRect();

        if (!rect || rect.width <= 0 || rect.height <= 0) {
            return null;
        }

        return rect;
    }

    function textOf(root, selector) {
        var node = root ? root.querySelector(selector) : null;
        return node ? node.textContent.replace(/\s+/g, ' ').trim() : '';
    }

    function nearest(target, selector) {
        return target && target.closest ? target.closest(selector) : null;
    }

    function dockRoot() {
        return document.querySelector('[data-sm-dock]');
    }

    function reopenButton() {
        return document.querySelector('[data-sm-reopen]');
    }

    function reducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function buildActor() {
        var actor = document.createElement('div');
        actor.className = 'sleek-spider-actor';
        actor.setAttribute('aria-hidden', 'true');
        actor.innerHTML = '<div class="spider-music-idle"><span class="spider-music-art"></span></div>';
        document.body.appendChild(actor);
        return actor;
    }

    function buildThread() {
        var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'sleek-spider-thread');
        svg.setAttribute('aria-hidden', 'true');
        state.paths = [];
        var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        svg.appendChild(path);
        state.paths.push(path);

        document.body.appendChild(svg);
        state.thread = svg;
        state.path = state.paths[0] || null;
    }

    function buildCargo() {
        var cargo = document.createElement('div');
        cargo.className = 'sleek-spider-cargo';
        cargo.setAttribute('aria-hidden', 'true');
        var image = document.createElement('img');
        image.alt = '';
        cargo.appendChild(image);
        document.body.appendChild(cargo);
        state.cargo = cargo;
        state.cargoImage = image;
    }

    function buildWeb() {
        var web = document.createElement('div');
        web.className = 'sleek-spider-web';
        web.setAttribute('aria-hidden', 'true');

        document.body.appendChild(web);
        state.web = web;
    }

    function setWeb(x, y, scale, duration) {
        if (!state.web) {
            return;
        }

        var halfW = state.web.offsetWidth / 2 || 44;
        var halfH = state.web.offsetHeight / 2 || 44;
        state.web.style.transition = duration
            ? 'opacity 0.24s ease, transform ' + duration + 'ms cubic-bezier(0.22, 1, 0.36, 1)'
            : 'none';
        state.web.style.transform = 'translate3d(' + Math.round(x - halfW) + 'px, ' + Math.round(y - halfH) + 'px, 0) scale(' + scale + ') rotate(-8deg)';
    }

    function getAnchor() {
        var reopen = reopenButton();
        var dock = dockRoot();
        var rect = null;

        if (reopen && !reopen.hidden) {
            rect = rectOf(reopen);
        }

        if (!rect && dock && !dock.hidden) {
            rect = rectOf(dock);
        }

        if (!rect) {
            return null;
        }

        var width = state.actor ? state.actor.offsetWidth : 44;
        var height = state.actor ? state.actor.offsetHeight : 56;
        var y = Math.max(8, Math.round(rect.top - height - 4));
        var nav = document.getElementById('top-nav');
        var navRect = nav ? rectOf(nav) : null;

        // When the handle sits at the very top of the page, keep the spider
        // inside the nav band instead of letting it poke out below it.
        if (navRect && rect.top < navRect.bottom + 72) {
            y = Math.max(4, Math.min(y, Math.round(navRect.bottom - height - 7)));
        }

        return {
            x: Math.round(rect.left + 2),
            y: y
        };
    }

    function actorSize() {
        return {
            w: state.actor ? state.actor.offsetWidth : 44,
            h: state.actor ? state.actor.offsetHeight : 56
        };
    }

    function setActor(x, y, duration) {
        if (!state.actor) {
            return;
        }

        state.actor.style.transition = duration
            ? 'opacity 0.24s ease, transform ' + duration + 'ms cubic-bezier(0.22, 1, 0.36, 1)'
            : 'none';
        state.actor.style.transform = 'translate3d(' + Math.round(x) + 'px, ' + Math.round(y) + 'px, 0)';
    }

    function setCargo(x, y, duration) {
        if (!state.cargo) {
            return;
        }

        state.cargo.style.transition = duration
            ? 'opacity 0.2s ease, transform ' + duration + 'ms cubic-bezier(0.22, 1, 0.36, 1)'
            : 'none';
        state.cargo.style.transform = 'translate3d(' + Math.round(x) + 'px, ' + Math.round(y) + 'px, 0)';
    }

    function placeAtDock(force) {
        if (!state.actor || (state.busy && !force)) {
            return;
        }

        var anchor = getAnchor();

        if (!anchor) {
            state.actor.classList.remove('is-ready');
            return;
        }

        setActor(anchor.x, anchor.y, 0);
        state.actor.classList.add('is-ready');
    }

    function setThreadGeometry(from, to) {
        if (!state.paths || !state.paths.length) {
            return;
        }

        if (!state.paths[0]) {
            return;
        }

        var midX = (from.x + to.x) / 2;
        var midY = (from.y + to.y) / 2;
        state.paths[0].setAttribute(
            'd',
            'M ' + from.x + ' ' + from.y +
            ' Q ' + midX + ' ' + midY + ' ' + to.x + ' ' + to.y
        );
    }

    function updateThread(from, to) {
        setThreadGeometry(from, to);
    }

    function drawThread(from, to, duration) {
        if (!state.thread || !state.paths.length) {
            return;
        }

        setThreadGeometry(from, to);
        state.thread.classList.add('is-visible');

        for (var i = 0; i < state.paths.length; i += 1) {
            var path = state.paths[i];
            var length = 0;

            try {
                length = path.getTotalLength();
            } catch (e) {
                length = 0;
            }

            if (!length) {
                continue;
            }

            path.style.transition = 'none';
            path.style.strokeDasharray = String(length);
            path.style.strokeDashoffset = String(length);

            (function (strand, len) {
                window.requestAnimationFrame(function () {
                    strand.style.transition = 'stroke-dashoffset ' + (duration || 520) + 'ms ease';
                    strand.style.strokeDashoffset = '0';
                });
            })(path, length);
        }
    }

    function hideThread() {
        if (!state.thread) {
            return;
        }

        state.thread.classList.remove('is-visible');

        for (var i = 0; i < state.paths.length; i += 1) {
            state.paths[i].style.strokeDashoffset = '0';
        }
    }

    function formatTime(value) {
        if (!isFinite(value) || value < 0) {
            return '0:00';
        }

        var total = Math.floor(value);
        return Math.floor(total / 60) + ':' + (total % 60 < 10 ? '0' : '') + (total % 60);
    }

    function syncMirror() {
        var root = state.mirrorRoot;
        var dock = dockRoot();

        if (!root || !dock) {
            return;
        }

        var audio = dock.querySelector('audio[data-sm-audio]');
        var title = dock.querySelector('.sm-dock-title');

        if (!audio) {
            return;
        }

        if (title && root.querySelector('.sm-title') && title.textContent.trim() !== root.querySelector('.sm-title').textContent.trim()) {
            root.classList.remove('is-playing');
            state.mirrorRoot = null;
            return;
        }

        var playing = !audio.paused;
        var current = isFinite(audio.currentTime) ? audio.currentTime : 0;
        var duration = isFinite(audio.duration) ? audio.duration : 0;
        var time = root.querySelector('.sm-time');
        var seek = root.querySelector('.sm-seek');
        var play = root.querySelector('.sm-play');

        root.classList.toggle('is-playing', playing);

        if (play) {
            play.setAttribute('aria-label', playing ? '暂停' : '播放');
        }

        if (time) {
            time.textContent = formatTime(current) + ' / ' + (duration ? formatTime(duration) : '0:00');
        }

        if (seek) {
            if (duration) {
                seek.max = String(duration);
            }
            seek.value = String(current);
        }
    }

    function bindMirror() {
        if (state.mirrorBound) {
            return;
        }

        var dock = dockRoot();
        var audio = dock ? dock.querySelector('audio[data-sm-audio]') : null;

        if (!audio) {
            return;
        }

        ['play', 'pause', 'ended', 'timeupdate', 'loadedmetadata', 'durationchange'].forEach(function (event) {
            audio.addEventListener(event, syncMirror);
        });
        state.mirrorBound = true;
    }

    function clearMirror() {
        if (state.mirrorRoot) {
            state.mirrorRoot.classList.remove('is-playing');
        }
        state.mirrorRoot = null;
    }

    function readTrack(root) {
        var audio = root ? root.querySelector('audio[data-sm-audio]') : null;
        var cover = root ? root.querySelector('.sm-cover img') : null;
        var url = '';

        if (audio) {
            url = audio.currentSrc || audio.src || audio.getAttribute('src') || '';
        }

        return {
            url: url,
            title: textOf(root, '.sm-title') || '音乐',
            artist: textOf(root, '.sm-artist') || '未知艺术家',
            cover: cover ? (cover.currentSrc || cover.src || '') : ''
        };
    }

    function coverRect(root) {
        var cover = root ? root.querySelector('.sm-cover') : null;
        return rectOf(cover) || rectOf(root);
    }

    function findPlaylistButton(track) {
        var dock = dockRoot();

        if (!dock) {
            return null;
        }

        var buttons = Array.prototype.slice.call(dock.querySelectorAll('.sm-track-main'));
        var title = String(track.title || '').replace(/\s+/g, ' ').trim();
        var artist = String(track.artist || '').replace(/\s+/g, ' ').trim();

        if (!buttons.length) {
            return null;
        }

        if (title) {
            for (var i = 0; i < buttons.length; i += 1) {
                var text = buttons[i].textContent.replace(/\s+/g, ' ');
                if (text.indexOf(title) !== -1 && (!artist || text.indexOf(artist) !== -1)) {
                    return buttons[i];
                }
            }

            for (var j = 0; j < buttons.length; j += 1) {
                if (buttons[j].textContent.indexOf(title) !== -1) {
                    return buttons[j];
                }
            }
        }

        if (artist) {
            for (var k = 0; k < buttons.length; k += 1) {
                if (buttons[k].textContent.indexOf(artist) !== -1) {
                    return buttons[k];
                }
            }
        }

        return null;
    }

    function directDockPlay(track) {
        var dock = dockRoot();

        if (!dock) {
            return false;
        }

        var audio = dock.querySelector('audio[data-sm-audio]');
        var reopen = reopenButton();
        var title = dock.querySelector('.sm-dock-title');
        var artist = dock.querySelector('.sm-dock-artist');
        var image = dock.querySelector('.sm-dock-cover img');

        /* keep closed: card play must not expand the dock */;

        if (reopen) {

        }

        if (title) {
            title.textContent = track.title;
        }

        if (artist) {
            artist.textContent = track.artist;
        }

        if (image && track.cover) {
            image.src = track.cover;
        }

        if (!audio || !track.url) {
            return false;
        }

        audio.src = track.url;
        audio.preload = 'auto';
        audio.load();

        var promise = audio.play();

        if (promise && promise.catch) {
            promise.catch(function () {
                /* autoplay can be blocked after the animation */
            });
        }

        return true;
    }

    function seekDockTime(seconds) {
        var dock = dockRoot();

        if (!dock || !(seconds > 0.2)) {
            return;
        }

        var audio = dock.querySelector('audio[data-sm-audio]');

        if (!audio) {
            return;
        }

        function applyTime() {
            try {
                var duration = isFinite(audio.duration) && audio.duration > 0
                    ? audio.duration
                    : seconds;
                audio.currentTime = Math.min(seconds, Math.max(0, duration - 0.15));
            } catch (e) {
                /* ignore */
            }
        }

        if (audio.readyState >= 1) {
            applyTime();
        } else {
            audio.addEventListener('loadedmetadata', applyTime, { once: true });
        }
    }

    async function waitForDockAt(audio, at) {
        if (!audio) {
            return false;
        }

        var deadline = performance.now() + 1500;
        var target = Math.max(0, at - 0.35);

        while (performance.now() < deadline) {
            if (!audio.paused && audio.currentTime >= target) {
                return true;
            }

            await sleep(60);
        }

        return !audio.paused;
    }

    function openDock() {
        var dock = dockRoot();
        var reopen = reopenButton();

        if (!dock) {
            return;
        }

        if (dock.hidden) {
            // Show the compact player directly; do not auto-open the full list.
            /* keep closed: card play must not expand the dock */;

            if (reopen) {

            }
        }
    }

    async function playTrack(track) {
        openDock();

        // First attempt stays synchronous so that the browser still sees the
        // user gesture: Safari and some mobile browsers reject play() as soon
        // as it happens after an await, which made tapping a card look dead.
        var immediate = findPlaylistButton(track);

        if (immediate) {
            immediate.click();
            return true;
        }

        await sleep(90);

        for (var attempt = 0; attempt < 10; attempt += 1) {
            var button = findPlaylistButton(track);

            if (button) {
                button.click();
                return true;
            }

            await sleep(90);
        }

        return directDockPlay(track);
    }

    async function pull(root) {
        if (state.busy) {
            return;
        }

        state.busy = true;
        clearMirror();
        state.actor.classList.add('is-pulling');

        var track = readTrack(root);
        var from = getAnchor();
        var media = root.querySelector('audio[data-sm-audio]');

        // There is only one audible source: the dock. Never run the inline
        // player in parallel, which caused an audible gap during handoff.
        if (media) {
            try {
                media.pause();
            } catch (e) {
                /* ignore */
            }
        }

        // Start playback while the tap is still "live", then put the dock back
        // the way it was so the reveal animation below still plays. Waiting
        // for the animation first left mobile browsers with a dead tap.
        var earlyDock = dockRoot();
        var earlyWasHidden = earlyDock ? earlyDock.hidden : false;
        var earlyReopen = reopenButton();
        var earlyReopenHidden = earlyReopen ? earlyReopen.hidden : false;
        var earlyPlay = playTrack(track);

        if (earlyDock && earlyWasHidden) {
            earlyDock.hidden = true;
        }

        if (earlyReopen) {
            earlyReopen.hidden = earlyReopenHidden;
        }

        try {
            if (!from) {
                openDock();
                await earlyPlay;
                return;
            }

            setActor(from.x, from.y, 0);
            state.actor.classList.add('is-ready');

            if (reducedMotion()) {
                openDock();
                await earlyPlay;
                return;
            }

            var target = coverRect(root);

            if (!target) {
                openDock();
                await earlyPlay;
                return;
            }

            var actor = actorSize();
            var targetCenter = {
                x: target.left + target.width / 2,
                y: target.top + target.height / 2
            };
            var origin = {
                x: from.x + actor.w / 2,
                y: from.y + actor.h * 0.62
            };

            drawThread(origin, targetCenter, 460);
            await sleep(420);

            if (state.web) {
                setWeb(targetCenter.x, targetCenter.y, 0.35, 0);
                state.web.classList.add('is-visible');
                window.requestAnimationFrame(function () {
                    setWeb(targetCenter.x, targetCenter.y, 1.02, 280);
                });
            }

            await sleep(170);

            if (state.cargo && state.cargoImage) {
                state.cargo.classList.toggle('is-fallback', !track.cover);

                if (track.cover) {
                    state.cargoImage.src = track.cover;
                }

                state.cargo.style.transition = 'none';
                setCargo(target.left + (target.width - 46) / 2, target.top + (target.height - 46) / 2, 0);
                state.cargo.classList.add('is-visible');
            }

            await sleep(130);
            openDock();
            await sleep(200);

            var destination = getAnchor() || from;

            if (destination.x !== from.x || destination.y !== from.y) {
                setActor(destination.x, destination.y, 240);
                await sleep(180);
            }

            var dockCover = dockRoot() ? rectOf(dockRoot().querySelector('.sm-dock-cover')) : null;
            var cargoTarget = dockCover
                ? {
                    x: dockCover.left + (dockCover.width - 46) / 2,
                    y: dockCover.top + (dockCover.height - 46) / 2
                }
                : {
                    x: destination.x + 8,
                    y: destination.y + 14
                };

            if (state.cargo) {
                setCargo(cargoTarget.x, cargoTarget.y, 660);
            }

            var startedAt = performance.now();

            function followCargo() {
                if (!state.actor || !state.cargo) {
                    return;
                }

                var actorRect = state.actor.getBoundingClientRect();
                var cargoRect = state.cargo.getBoundingClientRect();

                var cargoCenterX = cargoRect.left + cargoRect.width / 2;
                var cargoCenterY = cargoRect.top + cargoRect.height / 2;

                updateThread(
                    {
                        x: actorRect.left + actorRect.width / 2,
                        y: actorRect.top + actorRect.height * 0.62
                    },
                    {
                        x: cargoCenterX,
                        y: cargoCenterY
                    }
                );

                if (state.web && state.web.classList.contains('is-visible')) {
                    setWeb(cargoCenterX, cargoCenterY, 0.82, 0);
                }

                if (performance.now() - startedAt < 660) {
                    window.requestAnimationFrame(followCargo);
                }
            }

            window.requestAnimationFrame(followCargo);
            await sleep(690);
            hideThread();

            if (state.cargo) {
                state.cargo.classList.remove('is-visible');
            }

            if (state.web) {
                state.web.classList.remove('is-visible');
            }

            await sleep(90);

            var dockNode = dockRoot();
            var dockAudio = dockNode ? dockNode.querySelector('audio[data-sm-audio]') : null;

            await earlyPlay;
            await sleep(160);

            if (!dockAudio || dockAudio.paused) {
                await playTrack(track);
                await sleep(180);
            }

            if (dockAudio && !dockAudio.paused) {
                dockAudio.muted = false;
                state.mirrorRoot = root;
                bindMirror();
                syncMirror();
            } else if (media) {
                // If the dock is blocked, keep the page player usable.
                var localPlayback = media.play();

                if (localPlayback && typeof localPlayback.catch === 'function') {
                    localPlayback.catch(function () {
                        /* ignore */
                    });
                }
            }
        } catch (e) {
            openDock();

            var retryDock = dockRoot();
            var retryAudio = retryDock ? retryDock.querySelector('audio[data-sm-audio]') : null;

            if (!retryAudio || retryAudio.paused) {
                await playTrack(track);
            }
        } finally {
            state.actor.classList.remove('is-pulling');

            if (state.web) {
                state.web.classList.remove('is-visible');
            }

            placeAtDock(true);
            state.busy = false;
        }
    }

    function onDocumentClick(event) {
        var target = event.target;
        var root = nearest(target, '[data-sm-player]');

        if (!root || !state.ready) {
            return;
        }

        if (root.hasAttribute('data-sm-dock') || nearest(target, '[data-sm-dock]')) {
            return;
        }

        if (state.mirrorRoot === root && !state.busy && !nearest(target, 'a, input, textarea, select')) {
            var mirrorDock = dockRoot();
            var mirrorAudio = mirrorDock ? mirrorDock.querySelector('audio[data-sm-audio]') : null;

            if (mirrorAudio) {
                event.preventDefault();
                event.stopPropagation();

                if (typeof event.stopImmediatePropagation === 'function') {
                    event.stopImmediatePropagation();
                }

                if (mirrorAudio.paused) {
                    var resume = mirrorAudio.play();

                    if (resume && resume.catch) {
                        resume.catch(function () {
                            /* ignore */
                        });
                    }
                } else {
                    mirrorAudio.pause();
                }

                return;
            }
        }

        if (nearest(target, 'a, input, textarea, select, [data-sm-seek]')) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        if (typeof event.stopImmediatePropagation === 'function') {
            event.stopImmediatePropagation();
        }

        if (state.busy) {
            return;
        }

        pull(root);
    }

    function bindDockReposition() {
        document.addEventListener('click', function (event) {
            if (nearest(event.target, '[data-sm-reopen], [data-sm-close], [data-sm-toggle]')) {
                window.setTimeout(function () {
                    placeAtDock(false);
                }, 220);
            }
        }, true);

        window.addEventListener('resize', function () {
            placeAtDock(false);
        });

        document.addEventListener('sleek:pjax', function () {
            window.setTimeout(function () {
                placeAtDock(true);
            }, 120);
        });
    }

    function init() {
        if (state.ready) {
            return;
        }

        var dock = dockRoot();

        if (!dock) {
            if (state.initTimer < 40) {
                state.initTimer += 1;
                window.setTimeout(init, 250);
            }
            return;
        }

        state.actor = buildActor();
        buildThread();
        buildCargo();
        buildWeb();
        state.ready = true;

        document.addEventListener('click', onDocumentClick, true);
        bindDockReposition();
        window.requestAnimationFrame(function () {
            placeAtDock(true);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.addEventListener('load', function () {
        window.setTimeout(init, 80);
    });
})();

/* reflect playback state on the dock so the vinyl spins while playing */
(function () {
    var sleekDockPlaying = function (ev) {
        var dock = document.querySelector('.sleek-music-dock');
        if (!dock) { return; }
        var audio = (ev && ev.target && ev.target.matches && ev.target.matches('[data-sm-audio]'))
            ? ev.target
            : dock.querySelector('[data-sm-audio]');
        if (!audio) { return; }
        dock.classList.toggle('is-playing', !audio.paused && !audio.ended);
    };

    document.addEventListener('play', sleekDockPlaying, true);
    document.addEventListener('pause', sleekDockPlaying, true);
    document.addEventListener('ended', sleekDockPlaying, true);

    window.setTimeout(function () { sleekDockPlaying(null); }, 600);
})();
/* From Uiverse.io by hoshikawamaki - https://uiverse.io/hoshikawamaki/pretty-panther-5
   MIT License, Copyright (c) hoshikawamaki (Haruhi Yunona)
   Hover player: mirrors the SleekMusic dock and proxies its controls. */
(function () {
    var DISC = '<svg viewBox="0 0 128 128" aria-hidden="true"><rect width="128" height="128" fill="black"/>' +
        '<circle cx="20" cy="20" r="2" fill="white"/><circle cx="40" cy="30" r="2" fill="white"/>' +
        '<circle cx="60" cy="10" r="2" fill="white"/><circle cx="80" cy="40" r="2" fill="white"/>' +
        '<circle cx="100" cy="20" r="2" fill="white"/><circle cx="120" cy="50" r="2" fill="white"/>' +
        '<circle cx="90" cy="30" r="10" fill="white" fill-opacity="0.5"/><circle cx="90" cy="30" r="8" fill="white"/>' +
        '<path d="M0 128 Q32 64 64 128 T128 128" fill="purple" stroke="black" stroke-width="1"/>' +
        '<path d="M0 128 Q32 48 64 128 T128 128" fill="mediumpurple" stroke="black" stroke-width="1"/>' +
        '<path d="M0 128 Q32 32 64 128 T128 128" fill="rebeccapurple" stroke="black" stroke-width="1"/>' +
        '<path d="M0 128 Q16 64 32 128 T64 128" fill="purple" stroke="black" stroke-width="1"/>' +
        '<path d="M64 128 Q80 64 96 128 T128 128" fill="mediumpurple" stroke="black" stroke-width="1"/></svg>';
    var ICON_MODE = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#777" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>';
    var ICON_PREV = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="19 20 9 12 19 4 19 20"/><line x1="5" y1="19" x2="5" y2="5"/></svg>';
    var ICON_PLAY = '<svg class="shp-i-play" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>' +
        '<svg class="shp-i-pause" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
    var ICON_NEXT = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 4 15 12 5 20 5 4"/><line x1="19" y1="5" x2="19" y2="19"/></svg>';
    var ICON_LIST = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#777" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>';

    function build() {
        var existing = document.querySelector('.sleek-hover-player');
        if (existing) { return existing; }
        var root = document.createElement('div');
        root.className = 'sleek-hover-player';
        root.innerHTML =
            '<div class="shp-disc-wrap"><div class="shp-disc">' + DISC + '</div><div class="shp-hole"></div></div>' +
            '<div class="shp-card">' +
              '<div class="shp-top"><div class="shp-mini">' + DISC + '<div class="shp-mini-hole"></div></div>' +
                '<div class="shp-meta"><p class="shp-title">Music Name</p><p class="shp-artist">Singer &amp; artist</p></div></div>' +
              '<div class="shp-bar"><span class="shp-time shp-cur">0:00</span><input type="range" class="shp-seek" min="0" max="1000" value="0"><span class="shp-time shp-total">0:00</span></div>' +
              '<div class="shp-controls">' +
                '<button type="button" class="shp-btn shp-mode" aria-label="播放模式">' + ICON_MODE + '</button>' +
                '<button type="button" class="shp-btn shp-prev" aria-label="上一首">' + ICON_PREV + '</button>' +
                '<button type="button" class="shp-btn shp-play" aria-label="播放">' + ICON_PLAY + '</button>' +
                '<button type="button" class="shp-btn shp-next" aria-label="下一首">' + ICON_NEXT + '</button>' +
                '<button type="button" class="shp-btn shp-list" aria-label="播放列表">' + ICON_LIST + '</button>' +
              '</div>' +
            '</div>';
        document.body.appendChild(root);
        return root;
    }

    function dock() { return document.querySelector('[data-sm-dock]'); }
    function act(sel) { var d = dock(); var b = d && d.querySelector(sel); if (b) { b.click(); } }
    function fmt(v) { if (!isFinite(v) || v < 0) { return '0:00'; } var t = Math.floor(v), m = Math.floor(t / 60), s = t % 60; return m + ':' + (s < 10 ? '0' : '') + s; }

    function sync() {
        var root = build(), d = dock();
        if (!d) { return; }
        var audio = d.querySelector('[data-sm-audio]');
        var title = d.querySelector('.sm-dock-title');
        var artist = d.querySelector('.sm-dock-artist');
        var cover = d.querySelector('.sm-dock-cover img');
        var tEl = root.querySelector('.shp-title'), aEl = root.querySelector('.shp-artist');
        if (title && tEl && tEl.textContent !== title.textContent) { tEl.textContent = title.textContent; }
        if (artist && aEl && aEl.textContent !== artist.textContent) { aEl.textContent = artist.textContent; }
        if (cover && cover.src && root.dataset.cover !== cover.src) {
            root.dataset.cover = cover.src;
            root.querySelector('.shp-disc').style.background = 'url("' + cover.src + '") center/cover';
            root.querySelector('.shp-mini').style.background = 'url("' + cover.src + '") center/cover';
        }
        if (!audio) { return; }
        var playing = !audio.paused && !audio.ended;
        root.classList.toggle('is-playing', playing);
        root.querySelector('.shp-i-play').style.display = playing ? 'none' : '';
        root.querySelector('.shp-i-pause').style.display = playing ? '' : 'none';
        var seek = root.querySelector('.shp-seek');
        if (audio.duration && isFinite(audio.duration)) {
            seek.max = Math.round(audio.duration * 10);
            if (!seek.dataset.drag) { seek.value = Math.round(audio.currentTime * 10); }
            root.querySelector('.shp-total').textContent = fmt(audio.duration);
        }
        root.querySelector('.shp-cur').textContent = fmt(audio.currentTime);
    }

    function bind() {
        var root = build();
        root.addEventListener('mouseenter', function () { root.classList.add('is-open'); });
        root.addEventListener('mouseleave', function () { root.classList.remove('is-open'); });
        root.addEventListener('click', function (e) { if (!e.target.closest('.shp-btn')) { root.classList.toggle('is-open'); } });
        root.querySelector('.shp-play').addEventListener('click', function () { act('[data-sm-toggle]'); setTimeout(sync, 120); });
        root.querySelector('.shp-prev').addEventListener('click', function () { act('[data-sm-prev]'); });
        root.querySelector('.shp-next').addEventListener('click', function () { act('[data-sm-next]'); });
        root.querySelector('.shp-mode').addEventListener('click', function () { act('[data-sm-mode-toggle]'); });
        root.querySelector('.shp-list').addEventListener('click', function () {
            var panel = root.querySelector('.shp-list-panel');
            if (!panel) {
                panel = document.createElement('div');
                panel.className = 'shp-list-panel';
                root.appendChild(panel);
            }
            if (panel.classList.contains('is-shown')) {
                panel.classList.remove('is-shown');
                return;
            }
            var d = dock();
            var source = d && d.querySelector('.sm-playlist');
            if (source && !source.children.length) { act('[data-sm-list-toggle]'); }
            source = d && d.querySelector('.sm-playlist');
            var listBox = source ? source.querySelector('.sm-dock-list') : null;
            var items = listBox ? listBox.children : [];
            panel.innerHTML = '';
            Array.prototype.forEach.call(items, function (node, i) {
                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'shp-list-item';
                item.textContent = node.textContent.replace(/\s+/g, ' ').trim().slice(0, 40);
                item.addEventListener('click', function () { node.click(); panel.classList.remove('is-shown'); });
                panel.appendChild(item);
            });
            if (!panel.children.length) {
                var empty = document.createElement('div');
                empty.className = 'shp-list-item is-empty';
                empty.textContent = '播放列表为空';
                panel.appendChild(empty);
            }
            panel.classList.add('is-shown');
        });
        var seek = root.querySelector('.shp-seek');
        seek.addEventListener('input', function () { seek.dataset.drag = '1'; });
        seek.addEventListener('change', function () {
            var d = dock(), audio = d && d.querySelector('[data-sm-audio]');
            if (audio) { audio.currentTime = parseFloat(seek.value) / 10; }
            delete seek.dataset.drag;
        });
        setInterval(sync, 900);
        window.setTimeout(sync, 800);
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', bind); } else { bind(); }
})();


/* keep the dock closed when a card starts playing, and show the cover on the disc */
(function () {
    function dockEl() { return document.querySelector('[data-sm-dock]'); }
    function reopenEl() { return document.querySelector('[data-sm-reopen]'); }

    function tick() {
        var d = dockEl();
        var r = reopenEl();
        if (!d) { return; }

        var cover = d.querySelector('.sm-dock-cover img');
        var src = cover ? (cover.getAttribute('src') || '') : '';`r`n        if (r && src) {`r`n            r.classList.remove('has-default');
            var img = r.querySelector('img');
            var src = cover.getAttribute('src');
            if (img && img.getAttribute('src') !== src) {
                img.setAttribute('src', src);
                img.removeAttribute('srcset');
            }
            r.classList.add('has-cover');
        }

        var audio = d.querySelector('audio[data-sm-audio]');
        if (r && audio) {
            if (audio.paused) {
                r.classList.remove('is-playing');
            } else {
                r.classList.add('is-playing');
            }
        }
    }

    window.setInterval(tick, 900);
    window.setTimeout(tick, 1200);
})();



/* dock visibility: allow user-opened, block auto-open, no flash */
(function () {
    var userOpened = false;

    function dockEl() { return document.querySelector('[data-sm-dock]'); }
    function reopenEl() { return document.querySelector('[data-sm-reopen]'); }

    document.addEventListener('click', function (ev) {
        var t = ev.target;
        if (!t || !t.closest) { return; }
        if (t.closest('[data-sm-reopen], .sleek-music-reopen')) {
            userOpened = true;
            return;
        }
        if (t.closest('[data-sm-close], .sm-dock-close, [data-sm-dock] .sm-close')) {
            userOpened = false;
        }
    }, true);

    function trap(d) {
        if (!d || d.__shpTrap) { return; }
        d.__shpTrap = true;
        var proto = Object.getOwnPropertyDescriptor(HTMLElement.prototype, 'hidden');
        try {
            Object.defineProperty(d, 'hidden', {
                configurable: true,
                get: function () { return proto.get.call(this); },
                set: function (v) {
                    if (v === false && !userOpened) {
                        proto.set.call(this, true);
                        var r = reopenEl();
                        if (r) { r.hidden = false; }
                        return;
                    }
                    proto.set.call(this, v);
                }
            });
        } catch (e) { /* ignore */ }
    }

    function watch() {
        var d = dockEl();
        if (!d) { return; }
        trap(d);
        if (!d.hidden && !userOpened) {
            d.hidden = true;
            var r = reopenEl();
            if (r) { r.hidden = false; }
        }
    }

    window.setInterval(watch, 400);

    var mo = new MutationObserver(function () {
        var d = dockEl();
        if (!d) { return; }
        trap(d);
        if (!d.hidden && !userOpened) {
            d.hidden = true;
            var r = reopenEl();
            if (r) { r.hidden = false; }
        }
    });
    mo.observe(document.documentElement, { attributes: true, attributeFilter: ['hidden'], subtree: true });
})();

/* disc click: open the dock only, never start playback */
(function () {
    document.addEventListener('click', function (ev) {
        var t = ev.target;
        if (!t || !t.closest) { return; }
        var disc = t.closest('[data-sm-reopen], .sleek-music-reopen');
        if (!disc) { return; }
        ev.preventDefault();
        ev.stopImmediatePropagation();

        var d = document.querySelector('[data-sm-dock]');
        if (!d) { return; }
        d.hidden = false;
        disc.hidden = true;

        var audio = d.querySelector('audio[data-sm-audio]');
        if (audio && !audio.paused) { /* keep current state */ }
    }, true);
})();
