/*!
 * mobile-video.js v1.3.2
 * 移动端视频全屏流：点击视频立即全屏播放，上下滑动切换上一个 / 下一个视频。
 * 支持 抖音 / B站 DASH / 本地视频；支持浏览器返回键先关闭全屏层。
 * 仅在窄屏触屏设备启用；PC 端不改 DOM、不接管点击、不加载覆盖层。
 */
(function () {
    'use strict';

    if (window.__sleekMobileFeed) {
        return;
    }
    window.__sleekMobileFeed = true;

    var MQ_QUERY = '(max-width: 768px) and (pointer: coarse)';
    var mql = window.matchMedia ? window.matchMedia(MQ_QUERY) : null;
    var DOUYIN_BASE = '/usr/plugins/DouyinPlayer/douyin.php';
    var BILI_DASH_SRC = '/usr/plugins/BilibiliPlayer/dash.all.min.js?v=1';
    var scriptEl = document.querySelector('script[src*="/assets/js/mobile-video.js"]');
    var THEME_BASE = scriptEl ? scriptEl.src.replace(/\/assets\/js\/mobile-video\.js.*$/, '') : '/usr/themes/carefree';
    var FEED_INDEX_URL = THEME_BASE + '/assets/data/feed-videos.json';
    /* 构建时内联，避免旧手机浏览器不支持 fetch、JSON 请求被缓存或网络失败时只剩当前页视频 */
    var EMBEDDED_FEED_ITEMS = [{"kind":"douyin","key":"dy|https://v.douyin.com/DslDrC6StDc/","meta":{"kind":"douyin","poster":"https://p3-sign.douyinpic.com/tos-cn-p-0015/o4t6xxngAvAiv5T1OPcly8jRBaIRIOIwuAliQ~tplv-dy-360p.jpeg?lk3s=138a59ce&x-expires=1798689600&x-signature=TwDg7kKSWf4%2FByVujOVLLnANGdw%3D&from=327834062&s=PackSourceEnum_AWEME_DETAIL&se=false&sc=origin_cover&biz_tag=aweme_video&l=2026121712072990DA432399A1AE422A83","source":"抖音","author":"清纯凤爪","caption":"爱你～～","url":"https://v.douyin.com/DslDrC6StDc/"}},{"kind":"douyin","key":"dy|https://v.douyin.com/lvpaAFUdm5E/","meta":{"kind":"douyin","poster":"https://p3-sign.douyinpic.com/tos-cn-p-0015/o8bnj4AJeAgA3owDBG7WArCwzIBELB6im8egf1~tplv-dy-360p.jpeg?lk3s=138a59ce&x-expires=1798689600&x-signature=jYlXHTIdJWpBCq4wBNHnhjcH2T0%3D&from=327834062&s=PackSourceEnum_AWEME_DETAIL&se=false&sc=origin_cover&biz_tag=aweme_video&l=20261217120735A7A8B7BB38246744C7DD","source":"抖音","author":"戏剧人声","caption":"清波门-官方完整版来了！ 最近火得一塌糊涂的“同船共渡情意深”之清波门震撼版！感谢新编音乐作者@夏离Ls @小伏羲 @吕倩芸 @戏剧人声 郑念 @欢欢JoyWu @王凌霄 @江江好 @戏剧人声-肖正","url":"https://v.douyin.com/lvpaAFUdm5E/"}},{"kind":"native","key":"native|https://www.xinzhai.work/img/争渡.mp4","meta":{"kind":"native","poster":"","source":"视频","author":"河上散人 @ 颐正堂","caption":"如梦令·常记溪亭日暮 （宋·李清照） 常记溪亭日暮， 沉醉不知归路。 兴尽晚回舟， 误入藕花深处。 争渡，争渡， 惊起一滩鸥鹭。","src":"https://www.xinzhai.work/img/争渡.mp4"}},{"kind":"native","key":"native|https://www.xinzhai.work/img/sanguo.mp4","meta":{"kind":"native","poster":"","source":"视频","author":"河上散人 @ 颐正堂","caption":"大国良性互动，不是选择题，而是必答题。——习近平","src":"https://www.xinzhai.work/img/sanguo.mp4"}},{"kind":"bili","key":"bili|/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV13s4y1r7ET%3Fp%3D1","meta":{"kind":"bili","poster":"https://www.xinzhai.work/usr/plugins/BilibiliPlayer/cover.php?u=https%3A%2F%2Fbimp.hdslb.com%2Fvideoshotpvhdboss%2F1190595238_dwxnzb-0001.jpg&w=480&h=270","source":"B站","author":"哔哩哔哩","caption":"【4K60FPS】张学友《小城大事》经典翻唱！活出生命现场！","src":"/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV13s4y1r7ET%3Fp%3D1"}},{"kind":"native","key":"native|https://www.xinzhai.work/img/huangshazima.mp4","meta":{"kind":"native","poster":"","source":"视频","author":"河上散人 @ 颐正堂","caption":"慌啥子嘛，慢慢来，太阳下山还有月亮爬上来！","src":"https://www.xinzhai.work/img/huangshazima.mp4"}},{"kind":"bili","key":"bili|/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV14s411f7h6%3Fp%3D1","meta":{"kind":"bili","poster":"https://www.xinzhai.work/usr/plugins/BilibiliPlayer/cover.php?u=https%3A%2F%2Fi1.hdslb.com%2Fbfs%2Farchive%2F9bebd4c89bc2dca9b8b84b81fb8beffb531322c1.jpg","source":"B站","author":"哔哩哔哩","caption":"【卡农】【睾音质】YTB名人丹麦老头古典吉他演绎卡农","src":"/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV14s411f7h6%3Fp%3D1"}},{"kind":"native","key":"native|https://www.xinzhai.work/img/wind.mp4","meta":{"kind":"native","poster":"","source":"视频","author":"河上散人 @ 颐正堂","caption":"我问风，风不语 只携流云，漫过千里 我问风，风不语 轻掠枝头，摇落残絮 我问风，风不语 穿过长巷，带走旧事几许 我问风，风不语 转身向远山，悄悄去","src":"https://www.xinzhai.work/img/wind.mp4"}},{"kind":"bili","key":"bili|/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV1Hj411j7b5%3Fp%3D1","meta":{"kind":"bili","poster":"https://www.xinzhai.work/usr/plugins/BilibiliPlayer/cover.php?u=https%3A%2F%2Fi0.hdslb.com%2Fbfs%2Farchive%2F63ca37b4376a57bda214ac0d2ecb2ce31fa3dc97.jpg","source":"B站","author":"哔哩哔哩","caption":"46754","src":"/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV1Hj411j7b5%3Fp%3D1"}},{"kind":"native","key":"native|https://www.xinzhai.work/img/mingyun.mp4","meta":{"kind":"native","poster":"","source":"视频","author":"河上散人 @ 颐正堂","caption":"命运","src":"https://www.xinzhai.work/img/mingyun.mp4"}},{"kind":"bili","key":"bili|/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV1M8411m7Ui%3Fp%3D1","meta":{"kind":"bili","poster":"https://www.xinzhai.work/usr/plugins/BilibiliPlayer/cover.php?u=https%3A%2F%2Fi0.hdslb.com%2Fbfs%2Farchive%2Fda1ebd7213f1e620bfa2a9b51350c95ce981cc88.jpg","source":"B站","author":"哔哩哔哩","caption":"听说你们最喜欢周海媚版芷若？主题曲《刀剑如梦》也很经典","src":"/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=1&url=https%3A%2F%2Fwww.bilibili.com%2Fvideo%2FBV1M8411m7Ui%3Fp%3D1"}}];

    var overlay = null;
    var track = null;
    var progressEl = null;
    var countEl = null;
    var infoAuthorEl = null;
    var infoTitleEl = null;
    var hintEl = null;

    var state = {
        open: false,
        items: [],
        index: -1,
        active: null,
        token: 0,
        dragging: false,
        moved: false,
        startX: 0,
        startY: 0,
        deltaY: 0,
        startTime: 0,
        animating: false,
        hintTimer: 0,
        scrollY: 0,
        historyPushed: false,
        suppressPop: false
    };

    var prefetchQueue = [];
    var prefetchBusy = false;
    var domTimer = 0;
    var dashQueue = null;
    var feedIndex = { gen: 0, active: false, loading: false, loaded: false, failed: false, items: EMBEDDED_FEED_ITEMS };

    function isMobile() {
        return !!(mql ? mql.matches : (window.innerWidth <= 768 && 'ontouchstart' in window));
    }

    function toArray(list) {
        return Array.prototype.slice.call(list || []);
    }

    function textOf(el) {
        if (!el) {
            return '';
        }
        return (el.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function cleanCaption(value) {
        var text = (value || '').replace(/\s+/g, ' ').trim();
        if (text.length > 112) {
            text = text.slice(0, 112) + '…';
        }
        return text;
    }

    function isSkippedVideo(video) {
        if (!video || video.tagName !== 'VIDEO') {
            return true;
        }
        if (video.closest('.mvf, .mini-player, #publish-modal, .publish-modal, .sp-video, .sp-modal')) {
            return true;
        }
        if (video.closest('.bili-card, .bili-player')) {
            return true;
        }
        if (video.classList.contains('hero-image')) {
            return true;
        }
        if (video.dataset.noMobileFeed === '1') {
            return true;
        }
        if (video.autoplay && video.muted && video.loop) {
            return true;
        }
        return false;
    }

    /* ---------- 收集页面中的视频（按 DOM 顺序） ---------- */

    function collectItems() {
        var root = document.getElementById('main') || document.body;
        var raw = [];

        toArray(root.querySelectorAll('.douyin-card')).forEach(function (card) {
            if (card.closest('.mvf, .mini-player, #publish-modal, .publish-modal')) {
                return;
            }
            raw.push({ el: card, kind: 'douyin' });
        });

        /* B站 DASH 卡片 */
        toArray(root.querySelectorAll('.bili-card[data-bili-engine="dash"]')).forEach(function (card) {
            if (card.closest('.mvf, .mini-player, #publish-modal, .publish-modal')) {
                return;
            }
            if (!card.getAttribute('data-bili-src')) {
                return;
            }
            raw.push({ el: card, kind: 'bili' });
        });

        /* B站 details 播放器（未展开时也保留它的 MPD 地址） */
        toArray(root.querySelectorAll('.bili-player')).forEach(function (player) {
            if (player.closest('.mvf, .mini-player, #publish-modal, .publish-modal')) {
                return;
            }
            var bv = player.querySelector('video[data-bili-dash]');
            if (bv && (bv.getAttribute('src') || bv.src)) {
                raw.push({ el: player, kind: 'bili' });
            }
        });

        toArray(root.querySelectorAll('video')).forEach(function (video) {
            if (video.closest('.douyin-card, .bili-card, .bili-player') || isSkippedVideo(video)) {
                return;
            }
            raw.push({ el: video, kind: 'native' });
        });

        raw.sort(function (a, b) {
            if (a.el === b.el) {
                return 0;
            }
            var pos = a.el.compareDocumentPosition(b.el);
            if (pos & Node.DOCUMENT_POSITION_FOLLOWING) {
                return -1;
            }
            if (pos & Node.DOCUMENT_POSITION_PRECEDING) {
                return 1;
            }
            return 0;
        });

        var seen = {};
        raw.forEach(function (it) {
            var k = itemKey(it);
            if (k) {
                seen[k] = true;
            }
        });

        var extras = [];
        if (feedIndex.active) {
            for (var i = 0; i < feedIndex.items.length; i++) {
                var entry = feedIndex.items[i];
                if (!entry || !entry.meta) {
                    continue;
                }
                var ek = metaKey(entry.meta);
                if (!ek || seen[ek]) {
                    continue;
                }
                seen[ek] = true;
                extras.push({
                    kind: entry.meta.kind,
                    virtual: true,
                    indexKey: ek,
                    meta: entry.meta
                });
            }
        }

        return raw.concat(extras);
    }

    function canonPart(u) {
        if (!u) {
            return '';
        }
        try {
            return decodeURIComponent(new URL(u, window.location.href).href);
        } catch (err) {
            return u;
        }
    }

    function metaKey(m) {
        if (!m) {
            return '';
        }
        if (m.kind === 'douyin') {
            return 'dy|' + canonPart(m.url || '');
        }
        if (m.kind === 'bili') {
            return 'bili|' + canonPart(m.src || '');
        }
        return 'native|' + canonPart(m.src || '');
    }

    function itemKey(item) {
        if (item.indexKey) {
            return item.indexKey;
        }
        return metaKey(getMeta(item));
    }

    function getMeta(item) {
        if (item.virtual && item.meta) {
            return item.meta;
        }
        if (item.kind === 'douyin') {
            var card = item.el;
            var data = card.__mfeedData || null;
            var cover = card.querySelector('.douyin-cover');
            var existing = card.querySelector('video');
            var title = textOf(card.querySelector('.douyin-title')) || (cover ? (cover.alt || '') : '') || (data && data.title) || '';
            var author = textOf(card.querySelector('.douyin-author')) || (data && data.author) || '抖音视频';
            return {
                kind: 'douyin',
                el: card,
                poster: (cover && cover.src) || (existing && existing.getAttribute('poster')) || (data && data.cover) || '',
                source: textOf(card.querySelector('.douyin-tag')) || '抖音',
                author: author,
                caption: cleanCaption(title),
                url: card.getAttribute('data-douyin-url') || '',
                data: data
            };
        }

        if (item.kind === 'bili') {
            var bel = item.el;
            var isCard = bel.classList && bel.classList.contains('bili-card');
            var bsrc = '';
            var bposter = '';
            var btitle = '';
            var bauthor = '哔哩哔哩';
            if (isCard) {
                bsrc = bel.getAttribute('data-bili-src') || '';
                bposter = bel.getAttribute('data-bili-cover') || '';
                if (!bposter) {
                    var bimg = bel.querySelector('.bili-card-img');
                    bposter = bimg ? (bimg.getAttribute('src') || bimg.src || '') : '';
                }
                btitle = bel.getAttribute('data-bili-title') || textOf(bel.querySelector('.bili-card-txt')) || '';
            } else {
                var bv = bel.querySelector('video[data-bili-dash]');
                bsrc = bv ? (bv.getAttribute('src') || bv.src || '') : '';
                var bcover = bel.querySelector('.bili-cover');
                bposter = bcover ? (bcover.getAttribute('src') || bcover.src || '') : '';
                btitle = textOf(bel.querySelector('.bili-title')) || '';
                var bowner = textOf(bel.querySelector('.bili-owner'));
                if (bowner) {
                    bauthor = '哔哩哔哩 · ' + bowner;
                }
            }
            return {
                kind: 'bili',
                el: bel,
                poster: bposter,
                source: 'B站',
                author: bauthor,
                caption: cleanCaption(btitle),
                src: bsrc
            };
        }

        var video = item.el;
        var src = '';
        var sourceEl = video.querySelector('source[src]');
        if (video.currentSrc) {
            src = video.currentSrc;
        } else if (video.getAttribute('src')) {
            src = video.getAttribute('src');
        } else if (sourceEl) {
            src = sourceEl.getAttribute('src') || sourceEl.src || '';
        }

        var scope = video.closest('.shuo-item, .post-card, article, .feed-item') || document;
        var author = textOf(scope.querySelector('.shuo-author-name, .post-author-name, .shuo-author'));
        var caption = '';

        var body = scope.querySelector('.shuo-text');
        if (body) {
            caption = cleanCaption(textOf(body));
        }
        if (!caption) {
            caption = cleanCaption(textOf(scope.querySelector('.post-title, .shuo-title, h1, h2')));
        }

        return {
            kind: 'native',
            el: video,
            poster: video.getAttribute('poster') || '',
            source: '视频',
            author: author || '河上散人',
            caption: caption,
            src: src
        };
    }

    /* ---------- 抖音解析（复用站内插件接口） ---------- */

    function fetchDouyin(url, skipCache, cb) {
        if (!url) {
            cb(null);
            return;
        }

        var xhr = new XMLHttpRequest();
        xhr.open('GET', DOUYIN_BASE + '?action=parse&url=' + encodeURIComponent(url) + (skipCache ? '&skipCache=1' : ''));
        xhr.timeout = 20000;
        xhr.onload = function () {
            var data = null;
            try {
                data = JSON.parse(xhr.responseText);
            } catch (err) {
                data = null;
            }
            cb(data);
        };
        xhr.onerror = xhr.ontimeout = function () {
            cb(null);
        };
        xhr.send();
    }

    function pumpPrefetch() {
        if (prefetchBusy || !prefetchQueue.length) {
            return;
        }

        var card = prefetchQueue.shift();
        if (!card.isConnected || card.__mfeedData) {
            pumpPrefetch();
            return;
        }

        prefetchBusy = true;
        fetchDouyin(card.getAttribute('data-douyin-url') || '', false, function (data) {
            prefetchBusy = false;
            if (data && data.url) {
                card.__mfeedData = data;
            }
            setTimeout(pumpPrefetch, 120);
        });
    }

    function prefetchCard(card) {
        if (!isMobile() || card.__mfeedData || card.__mfeedQueued === '1') {
            return;
        }
        card.__mfeedQueued = '1';
        prefetchQueue.push(card);
        pumpPrefetch();
    }

    /* ---------- 移动端卡片预处理 ---------- */

    function directChild(parent, selector) {
        var children = parent.children || [];
        for (var i = 0; i < children.length; i++) {
            if (children[i].matches && children[i].matches(selector)) {
                return children[i];
            }
        }
        return null;
    }

    function prepareNative(video) {
        if (video.dataset.mfeedPrepared === '1') {
            return;
        }
        if (video.closest('.douyin-card') || isSkippedVideo(video)) {
            return;
        }

        video.dataset.mfeedPrepared = '1';
        if (video.hasAttribute('controls')) {
            video.dataset.mfeedHadControls = '1';
            video.removeAttribute('controls');
        }
        video.setAttribute('playsinline', '');
        video.setAttribute('webkit-playsinline', '');
        if (!video.getAttribute('preload') || video.getAttribute('preload') === 'auto') {
            video.setAttribute('preload', 'metadata');
        }

        var card = video.closest('.shuo-video');
        if (!card) {
            card = document.createElement('span');
            card.className = 'mfeed-native-wrap';
            video.parentNode.insertBefore(card, video);
            card.appendChild(video);
        }
        card.classList.add('mfeed-card');

        if (!directChild(card, '.mfeed-play')) {
            var play = document.createElement('span');
            play.className = 'mfeed-play';
            play.setAttribute('aria-hidden', 'true');
            play.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5z"/></svg>';
            card.appendChild(play);
        }

        if (!directChild(card, '.mfeed-badge')) {
            var badge = document.createElement('span');
            badge.className = 'mfeed-badge';
            badge.textContent = '全屏播放';
            badge.setAttribute('aria-hidden', 'true');
            card.appendChild(badge);
        }
    }

    function initHeroVideo() {
        if (!isMobile()) {
            return;
        }

        toArray(document.querySelectorAll('.hero-cover > video.hero-image')).forEach(function (video) {
            if (video.dataset.mvfHeroBound === '1') {
                return;
            }
            video.dataset.mvfHeroBound = '1';
            video.muted = true;
            video.volume = 0;
            video.setAttribute('muted', '');
            video.setAttribute('playsinline', '');
            video.setAttribute('webkit-playsinline', '');

            /* 部分手机浏览器忽略 source 的 media 规则：强制改用手机低码率封面视频 */
            var heroMobileSrc = video.getAttribute('data-mobile-src');
            if (heroMobileSrc && !/-mobile\.mp4(?:\?|$)/i.test(video.currentSrc || '')) {
                video.setAttribute('src', heroMobileSrc);
                video.load();
            }

            var lastTry = 0;
            var inView = function () {
                var rect = video.getBoundingClientRect();
                return rect.width > 0 && rect.height > 0 && rect.bottom > 0 && rect.top < (window.innerHeight || document.documentElement.clientHeight);
            };
            var tryPlay = function (force) {
                var now = Date.now();
                if (!force && now - lastTry < 1200) {
                    return;
                }
                lastTry = now;
                if (!inView() || !video.paused || video.ended) {
                    return;
                }
                video.muted = true;
                var result = video.play();
                if (result && typeof result.catch === 'function') {
                    result.catch(function () { /* 等首次触摸或可见性变化后重试 */ });
                }
            };

            tryPlay(true);
            ['loadeddata', 'canplay', 'canplaythrough'].forEach(function (eventName) {
                video.addEventListener(eventName, function () { tryPlay(true); });
            });
            document.addEventListener('touchstart', function () { tryPlay(true); }, { passive: true });
            document.addEventListener('click', function () { tryPlay(true); }, true);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    tryPlay(true);
                }
            });
            window.addEventListener('pageshow', function () { tryPlay(true); });

            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            tryPlay(true);
                        } else if (!video.paused) {
                            video.pause();
                        }
                    });
                }, { threshold: 0.05 });
                observer.observe(video);
            }
        });
    }

    function prepareCards() {
        if (!isMobile()) {
            return;
        }

        initHeroVideo();

        var root = document.getElementById('main') || document.body;
        toArray(root.querySelectorAll('video')).forEach(prepareNative);
        toArray(root.querySelectorAll('.douyin-card')).forEach(prefetchCard);

        /* 有 B站视频时提前拉取 dash.js，点击即可直接起播（保留用户手势授权） */
        if (root.querySelector('.bili-card[data-bili-engine="dash"], .bili-player video[data-bili-dash]')) {
            loadDashScript(function () { /* 预加载失败时点击后再重试 */ });
        }

        /* 首页/列表页：拉取全站视频索引，让全屏流包含尚未滚动加载出来的抖音、B站、本地视频 */
        loadFeedIndex();
    }

    function restoreCards() {
        toArray(document.querySelectorAll('.mfeed-native-wrap')).forEach(function (wrap) {
            var video = wrap.querySelector('video');
            if (video) {
                if (video.dataset.mfeedHadControls === '1') {
                    video.setAttribute('controls', '');
                }
                delete video.dataset.mfeedPrepared;
                if (wrap.parentNode) {
                    wrap.parentNode.insertBefore(video, wrap);
                }
            }
            wrap.remove();
        });

        toArray(document.querySelectorAll('.shuo-video.mfeed-card')).forEach(function (card) {
            card.classList.remove('mfeed-card');
            toArray(card.children).forEach(function (child) {
                if (child.classList.contains('mfeed-play') || child.classList.contains('mfeed-badge')) {
                    child.remove();
                }
            });
            var video = card.querySelector('video');
            if (video) {
                if (video.dataset.mfeedHadControls === '1') {
                    video.setAttribute('controls', '');
                }
                delete video.dataset.mfeedPrepared;
            }
        });
    }

    /* ---------- 全屏流骨架 ---------- */

    function applyBg(el, url) {
        if (!url) {
            el.classList.add('is-empty');
            return;
        }
        el.classList.remove('is-empty');
        el.style.backgroundImage = 'url("' + String(url).replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '")';
    }

    function ensureOverlay() {
        if (overlay) {
            return overlay;
        }

        overlay = document.createElement('div');
        overlay.className = 'mvf';
        overlay.id = 'mvf';
        overlay.setAttribute('aria-hidden', 'true');
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', '全屏视频播放');
        overlay.innerHTML = [
            '<div class="mvf-track"></div>',
            '<div class="mvf-progress" aria-hidden="true"><i></i></div>',
            '<div class="mvf-top">',
            '  <span class="mvf-top-space" aria-hidden="true"></span>',
            '  <span class="mvf-count" aria-live="polite"></span>',
            '  <button type="button" class="mvf-btn mvf-close" aria-label="关闭视频">',
            '    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>',
            '  </button>',
            '</div>',
            '<div class="mvf-indicator" aria-hidden="true">',
            '  <svg class="mvf-indicator-play" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5z"/></svg>',
            '</div>',
            '<div class="mvf-info">',
            '  <div class="mvf-author"></div>',
            '  <div class="mvf-title"></div>',
            '</div>',
            '<div class="mvf-hint" aria-hidden="true">',
            '  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5"/><path d="m6 11 6-6 6 6"/></svg>',
            '  <span>上滑看下一个</span>',
            '</div>'
        ].join('');

        document.body.appendChild(overlay);

        track = overlay.querySelector('.mvf-track');
        progressEl = overlay.querySelector('.mvf-progress i');
        countEl = overlay.querySelector('.mvf-count');
        infoAuthorEl = overlay.querySelector('.mvf-author');
        infoTitleEl = overlay.querySelector('.mvf-title');
        hintEl = overlay.querySelector('.mvf-hint');

        overlay.querySelector('.mvf-close').addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            closeViewer();
        });

        bindGestures();
        return overlay;
    }

    function updateInfo(item) {
        var meta = getMeta(item);
        var authorLine = (meta.source ? meta.source + ' · ' : '') + (meta.author || '视频');
        infoAuthorEl.textContent = authorLine;
        infoTitleEl.textContent = meta.caption || '';
        infoTitleEl.hidden = !meta.caption;
    }

    function buildSlide(item, slot) {
        var meta = getMeta(item);
        var slide = document.createElement('section');
        slide.className = 'mvf-slide is-' + slot;
        slide.dataset.slot = slot;

        var bg = document.createElement('div');
        bg.className = 'mvf-bg';
        applyBg(bg, meta.poster);
        slide.appendChild(bg);

        var video = document.createElement('video');
        video.className = 'mvf-video';
        video.playsInline = true;
        video.setAttribute('playsinline', '');
        video.setAttribute('webkit-playsinline', '');
        video.setAttribute('referrerpolicy', 'no-referrer');
        if (meta.poster) {
            video.poster = meta.poster;
        }
        if (slot === 'active') {
            video.preload = 'auto';
        } else {
            video.preload = 'metadata';
            video.muted = true;
            if (meta.kind === 'native' && meta.src) {
                video.src = meta.src;
            }
        }
        slide.appendChild(video);

        var loading = document.createElement('div');
        loading.className = 'mvf-loading';
        loading.setAttribute('aria-hidden', 'true');
        slide.appendChild(loading);

        var error = document.createElement('button');
        error.type = 'button';
        error.className = 'mvf-error';
        error.textContent = '视频加载失败，点这里重试';
        error.addEventListener('click', function (event) {
            event.stopPropagation();
            if (state.active && state.active.slide === slide) {
                retryActive();
            }
        });
        slide.appendChild(error);

        return { slide: slide, video: video, bg: bg, item: item, meta: meta };
    }

    function renderSlides() {
        ensureOverlay();

        if (state.active) {
            try { state.active.video.pause(); } catch (err) { /* ignore */ }
            resetDash(state.active);
        }
        state.token++;
        state.active = null;

        track.style.transition = 'none';
        track.style.transform = 'translate3d(0,0,0)';
        track.innerHTML = '';

        overlay.classList.remove('is-paused', 'has-error');
        progressEl.style.width = '0%';

        var item = state.items[state.index];
        if (!item) {
            return;
        }

        var total = state.items.length;
        updateCounter();

        if (state.index > 0) {
            track.appendChild(buildSlide(state.items[state.index - 1], 'prev').slide);
        }

        var active = buildSlide(item, 'active');
        track.appendChild(active.slide);

        if (state.index < total - 1) {
            track.appendChild(buildSlide(state.items[state.index + 1], 'next').slide);
        }

        updateInfo(item);

        state.active = {
            slide: active.slide,
            video: active.video,
            bg: active.bg,
            item: item,
            meta: active.meta,
            data: item.kind === 'douyin' ? ((item.el && item.el.__mfeedData) || null) : null,
            proxyUsed: false,
            dash: null,
            biliTries: 0,
            userPaused: false
        };

        bindActiveEvents(state.active);
        loadActive(state.active);
    }

    function updateCounter() {
        if (!countEl) {
            return;
        }
        var total = state.items.length;
        if (total > 1 && state.index >= 0) {
            countEl.textContent = (state.index + 1) + ' / ' + total;
            countEl.hidden = false;
        } else {
            countEl.textContent = '';
            countEl.hidden = true;
        }
    }

    /* ---------- 全站视频索引（补齐未滚动到的列表页视频） ---------- */

    function refreshStreamItems() {
        if (!state.open) {
            return;
        }
        var current = state.items[state.index];
        if (!current) {
            return;
        }
        var activeKey = itemKey(current);
        var fresh = collectItems();
        if (fresh.length <= state.items.length) {
            return;
        }
        var newIndex = -1;
        for (var i = 0; i < fresh.length; i++) {
            if (itemKey(fresh[i]) === activeKey) {
                newIndex = i;
                break;
            }
        }
        if (newIndex < 0) {
            return;
        }
        state.items = fresh;
        state.index = newIndex;
        updateCounter();
    }

    function isHomeFeedPage() {
        var path = window.location.pathname || '/';
        path = path.replace(/\/+$/, '/');
        return path === '/' || /^\/page\/\d+\/$/.test(path);
    }

    function loadFeedIndex() {
        if (!isMobile()) {
            return;
        }

        /* 内联索引只用于首页信息流，避免文章/分类页把无关视频塞进全屏流 */
        if (!isHomeFeedPage() || !document.getElementById('feed-list')) {
            feedIndex.active = false;
            feedIndex.items = [];
            return;
        }

        feedIndex.active = true;
        if (!feedIndex.items.length) {
            feedIndex.items = EMBEDDED_FEED_ITEMS;
        }

        if (feedIndex.loading || feedIndex.loaded || feedIndex.failed) {
            return;
        }
        feedIndex.loading = true;
        var gen = feedIndex.gen;
        var xhr = new XMLHttpRequest();
        xhr.open('GET', FEED_INDEX_URL + (FEED_INDEX_URL.indexOf('?') === -1 ? '?' : '&') + '_=' + Date.now(), true);
        xhr.timeout = 15000;
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) {
                return;
            }
            if (gen !== feedIndex.gen) {
                return;
            }
            if (xhr.status < 200 || xhr.status >= 300) {
                feedIndex.loading = false;
                feedIndex.failed = true;
                return;
            }
            var data = null;
            try {
                data = JSON.parse(xhr.responseText);
            } catch (err) {
                data = null;
            }
            feedIndex.loading = false;
            if (!data || !data.items || !data.items.length) {
                feedIndex.failed = true;
                return;
            }
            feedIndex.items = data.items.filter(function (entry) {
                return entry && entry.meta && entry.meta.kind;
            });
            feedIndex.loaded = true;
            refreshStreamItems();
        };
        xhr.ontimeout = xhr.onerror = function () {
            if (gen === feedIndex.gen) {
                feedIndex.loading = false;
                feedIndex.failed = true;
            }
        };
        try {
            xhr.send();
        } catch (err) {
            feedIndex.loading = false;
            feedIndex.failed = true;
        }
    }

    /* ---------- 播放与错误处理 ---------- */

    function isActive(active) {
        return state.open && state.active === active;
    }

    function playActive(active) {
        if (!isActive(active)) {
            return;
        }
        active.userPaused = false;
        var p = active.video.play();
        if (p && typeof p.then === 'function') {
            p.catch(function () {
                if (isActive(active)) {
                    overlay.classList.add('is-paused');
                    active.slide.classList.remove('is-loading');
                }
            });
        }
    }

    function applyDouyinPoster(active, data) {
        if (!data) {
            return;
        }
        var cover = data.cover || '';
        if (cover) {
            active.video.poster = cover;
            applyBg(active.bg, cover);
        }
        if (data.title || data.author) {
            updateInfo(active.item);
        }
    }

    function setDouyinSource(active, data, useProxy) {
        if (!data || !data.url) {
            active.slide.classList.remove('is-loading');
            active.slide.classList.add('has-error');
            overlay.classList.add('is-paused', 'has-error');
            return;
        }

        active.proxyUsed = !!useProxy;
        applyDouyinPoster(active, data);
        active.slide.classList.remove('has-error');
        overlay.classList.remove('has-error');
        active.slide.classList.add('is-loading');
        active.video.src = useProxy
            ? (DOUYIN_BASE + '?action=proxy&u=' + encodeURIComponent(data.url))
            : data.url;
        playActive(active);
    }

    function resolveDouyin(active, skipCache) {
        var meta = active.meta;
        active.slide.classList.add('is-loading');
        fetchDouyin(meta.url, skipCache, function (data) {
            if (!isActive(active)) {
                return;
            }
            if (!data || !data.url) {
                active.slide.classList.remove('is-loading');
                active.slide.classList.add('has-error');
                overlay.classList.add('is-paused', 'has-error');
                return;
            }
            if (active.item.el) {
                active.item.el.__mfeedData = data;
            }
            active.data = data;
            setDouyinSource(active, data, false);
        });
    }

    /* ---------- B站 DASH 播放 ---------- */

    function biliWithParams(base, params) {
        if (!base) {
            return '';
        }
        return base + (base.indexOf('?') === -1 ? '?' : '&') + params;
    }

    function loadDashScript(cb) {
        if (window.dashjs) {
            cb(false);
            return;
        }
        if (dashQueue) {
            dashQueue.push(cb);
            return;
        }
        dashQueue = [cb];
        var s = document.createElement('script');
        s.src = BILI_DASH_SRC;
        s.onload = function () {
            var q = dashQueue || [];
            dashQueue = null;
            for (var i = 0; i < q.length; i++) {
                q[i](false);
            }
        };
        s.onerror = function () {
            var q = dashQueue || [];
            dashQueue = null;
            for (var i = 0; i < q.length; i++) {
                q[i](true);
            }
        };
        document.head.appendChild(s);
    }

    function resetDash(active) {
        if (active && active.dash) {
            try { active.dash.reset(); } catch (err) { /* ignore */ }
            active.dash = null;
            active.dashReset = null;
        }
    }

    function failBili(active) {
        if (!isActive(active)) {
            return;
        }
        resetDash(active);
        active.slide.classList.remove('is-loading');
        active.slide.classList.add('has-error');
        overlay.classList.add('is-paused', 'has-error');
    }

    function attachBili(active, url, tries) {
        if (!isActive(active)) {
            return;
        }
        resetDash(active);
        active.biliTries = typeof tries === 'number' ? tries : 0;
        active.userPaused = false;
        active.slide.classList.remove('has-error');
        overlay.classList.remove('has-error');
        active.slide.classList.add('is-loading');

        var video = active.video;
        if (!window.MediaSource || !window.MediaSource.isTypeSupported) {
            failBili(active);
            return;
        }

        loadDashScript(function (failed) {
            if (!isActive(active)) {
                return;
            }
            if (failed || !window.dashjs) {
                failBili(active);
                return;
            }

            var currentTry = active.biliTries || 0;
            var dp = window.dashjs.MediaPlayer().create();
            active.dash = dp;
            dp.on('error', function (e) {
                if (!isActive(active) || active.dash !== dp) {
                    return;
                }
                try { console.error('[mvf-bili-dash]', e && e.error && e.error.code, e && e.error && e.error.message); } catch (er) { /* ignore */ }
                if (currentTry < 4) {
                    var next = currentTry + 1;
                    attachBili(active, biliWithParams(active.meta.src, 'fresh=1&alt=' + next + '&_r=' + Date.now()), next);
                } else {
                    failBili(active);
                }
            });
            dp.on('canPlay', function () {
                if (!isActive(active) || active.dash !== dp) {
                    return;
                }
                active.slide.classList.remove('is-loading');
                if (video.paused && !active.userPaused) {
                    playActive(active);
                }
            });
            try {
                dp.initialize(video, url, false);
            } catch (err) {
                failBili(active);
                return;
            }
            try {
                dp.updateSettings({
                    streaming: {
                        fragmentRequestTimeout: 20000,
                        retryAttempts: { MediaSegment: 6, InitializationSegment: 5, IndexSegment: 5, MPD: 5 },
                        retryIntervals: { MediaSegment: 2000, InitializationSegment: 2000, IndexSegment: 2000, MPD: 2000 },
                        buffer: { stableBufferTime: 60, bufferTimeAtTopQuality: 90, bufferTimeAtTopQualityLongForm: 180, longFormContentDurationThreshold: 600 }
                    }
                });
            } catch (err) { /* ignore */ }
            if (!active.userPaused) {
                playActive(active);
            }
        });
    }

    function loadActive(active) {
        var item = active.item;
        var meta = active.meta;

        if (item.kind === 'bili') {
            if (!meta.src) {
                failBili(active);
                return;
            }
            attachBili(active, meta.src, 0);
            return;
        }

        if (item.kind === 'native') {
            if (!meta.src) {
                active.slide.classList.remove('is-loading');
                active.slide.classList.add('has-error');
                overlay.classList.add('is-paused', 'has-error');
                return;
            }
            active.slide.classList.add('is-loading');
            active.video.src = meta.src;
            playActive(active);
            return;
        }

        var data = active.data;
        if (data && data.url) {
            setDouyinSource(active, data, false);
            return;
        }
        resolveDouyin(active, false);
    }

    function retryActive() {
        if (!state.active) {
            return;
        }
        var active = state.active;
        active.slide.classList.remove('has-error');
        overlay.classList.remove('is-paused', 'has-error');

        if (active.item.kind === 'douyin') {
            active.data = null;
            if (active.item.el) {
                active.item.el.__mfeedData = null;
                active.item.el.__mfeedQueued = '';
            }
            resolveDouyin(active, true);
            return;
        }

        if (active.item.kind === 'bili') {
            active.userPaused = false;
            attachBili(active, biliWithParams(active.meta.src, 'fresh=1&_r=' + Date.now()), 0);
            return;
        }

        active.slide.classList.add('is-loading');
        try { active.video.load(); } catch (err) { /* ignore */ }
        playActive(active);
    }

    function bindActiveEvents(active) {
        var video = active.video;
        var slide = active.slide;

        video.addEventListener('loadedmetadata', function () {
            if (!isActive(active)) {
                return;
            }
            if (video.videoWidth && video.videoHeight && (video.videoHeight / video.videoWidth) > 1.15) {
                slide.classList.add('is-cover');
            } else {
                slide.classList.remove('is-cover');
            }
        });

        video.addEventListener('loadeddata', function () {
            if (isActive(active)) {
                slide.classList.remove('is-loading', 'has-error');
            }
        });

        video.addEventListener('canplay', function () {
            if (isActive(active)) {
                slide.classList.remove('is-loading');
            }
        });

        video.addEventListener('playing', function () {
            if (!isActive(active)) {
                return;
            }
            slide.classList.remove('is-loading', 'has-error');
            overlay.classList.remove('is-paused', 'has-error');
        });

        video.addEventListener('waiting', function () {
            if (isActive(active) && !video.paused) {
                slide.classList.add('is-loading');
            }
        });

        video.addEventListener('play', function () {
            if (isActive(active)) {
                overlay.classList.remove('is-paused');
            }
        });

        video.addEventListener('pause', function () {
            if (isActive(active) && !video.ended) {
                overlay.classList.add('is-paused');
            }
        });

        video.addEventListener('ended', function () {
            if (!isActive(active)) {
                return;
            }
            overlay.classList.add('is-paused');
            progressEl.style.width = '100%';
        });

        video.addEventListener('timeupdate', function () {
            if (!isActive(active)) {
                return;
            }
            if (video.duration && isFinite(video.duration)) {
                progressEl.style.width = Math.max(0, Math.min(100, (video.currentTime / video.duration) * 100)) + '%';
            }
        });

        video.addEventListener('error', function () {
            if (!isActive(active)) {
                return;
            }
            if (active.item.kind === 'bili') {
                /* DASH 的错误由 dash.js 的 error 事件统一重试 */
                return;
            }
            if (active.item.kind === 'douyin' && active.data && active.data.url && !active.proxyUsed) {
                active.slide.classList.remove('has-error');
                setDouyinSource(active, active.data, true);
                return;
            }
            slide.classList.remove('is-loading');
            slide.classList.add('has-error');
            overlay.classList.add('is-paused', 'has-error');
        });
    }

    /* ---------- 手势：上下滑动 / 点击暂停 ---------- */

    function bindGestures() {
        overlay.addEventListener('pointerdown', onPointerDown);
        overlay.addEventListener('pointermove', onPointerMove);
        overlay.addEventListener('pointerup', onPointerUp);
        overlay.addEventListener('pointercancel', onPointerUp);
    }

    function onPointerDown(event) {
        if (!state.open || state.animating) {
            return;
        }
        if (event.target.closest && event.target.closest('button')) {
            return;
        }
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        state.dragging = true;
        state.moved = false;
        state.startX = event.clientX;
        state.startY = event.clientY;
        state.deltaY = 0;
        state.startTime = Date.now();

        try { overlay.setPointerCapture(event.pointerId); } catch (err) { /* ignore */ }
    }

    function onPointerMove(event) {
        if (!state.dragging) {
            return;
        }

        var dy = event.clientY - state.startY;
        var dx = event.clientX - state.startX;

        if (!state.moved) {
            if (Math.abs(dy) < 7) {
                return;
            }
            if (Math.abs(dx) > Math.abs(dy) * 1.1) {
                state.dragging = false;
                return;
            }
            state.moved = true;
        }

        if (event.cancelable) {
            event.preventDefault();
        }

        var atTop = state.index <= 0;
        var atEnd = state.index >= state.items.length - 1;
        if ((atTop && dy > 0) || (atEnd && dy < 0)) {
            dy *= 0.28;
        }

        state.deltaY = dy;
        track.style.transition = 'none';
        track.style.transform = 'translate3d(0,' + dy + 'px,0)';
    }

    function onPointerUp(event) {
        if (!state.dragging) {
            return;
        }
        state.dragging = false;
        try { overlay.releasePointerCapture(event.pointerId); } catch (err) { /* ignore */ }

        if (!state.moved) {
            handleTap();
            return;
        }

        var dy = state.deltaY;
        var elapsed = Math.max(1, Date.now() - state.startTime);
        var velocity = Math.abs(dy) / elapsed;
        var threshold = Math.max(64, Math.min(120, (overlay.clientHeight || 640) * 0.13));

        if (Math.abs(dy) > threshold || (Math.abs(dy) > 26 && velocity > 0.55)) {
            if (dy < 0 && state.index < state.items.length - 1) {
                goTo(state.index + 1, 1);
                return;
            }
            if (dy > 0 && state.index > 0) {
                goTo(state.index - 1, -1);
                return;
            }
        }

        snapBack();
    }

    function handleTap() {
        if (!state.active) {
            return;
        }
        if (state.active.slide.classList.contains('has-error')) {
            retryActive();
            return;
        }
        var video = state.active.video;
        if (video.paused || video.ended) {
            if (video.ended) {
                try { video.currentTime = 0; } catch (err) { /* ignore */ }
            }
            playActive(state.active);
        } else {
            state.active.userPaused = true;
            video.pause();
        }
    }

    function snapBack() {
        track.style.transition = 'transform .24s cubic-bezier(.22,.8,.28,1)';
        track.style.transform = 'translate3d(0,0,0)';
    }

    function goTo(nextIndex, direction) {
        if (state.animating || nextIndex < 0 || nextIndex >= state.items.length) {
            return;
        }
        state.animating = true;

        var height = overlay.clientHeight || window.innerHeight || 1;
        if (state.active) {
            try { state.active.video.pause(); } catch (err) { /* ignore */ }
        }

        track.style.transition = 'transform .28s cubic-bezier(.22,.8,.28,1)';
        track.style.transform = 'translate3d(0,' + (-direction * height) + 'px,0)';

        setTimeout(function () {
            state.index = nextIndex;
            state.animating = false;
            renderSlides();
        }, 300);
    }

    function showHint() {
        if (!hintEl) {
            return;
        }
        clearTimeout(state.hintTimer);
        if (state.items.length > 1 && state.index < state.items.length - 1) {
            overlay.classList.add('has-hint');
            state.hintTimer = setTimeout(function () {
                overlay.classList.remove('has-hint');
            }, 2800);
        } else {
            overlay.classList.remove('has-hint');
        }
    }

    /* ---------- 打开 / 关闭 ---------- */

    function openAtElement(targetEl) {
        if (!isMobile() || !targetEl) {
            return;
        }

        var items = collectItems();
        var index = -1;
        for (var i = 0; i < items.length; i++) {
            if (items[i].el === targetEl) {
                index = i;
                break;
            }
        }
        if (index < 0) {
            return;
        }

        ensureOverlay();

        /* 先暂停页面里正在播放的内嵌视频，避免全屏播放时双声道 */
        var pageRoot = document.getElementById('main') || document.body;
        toArray(pageRoot.querySelectorAll('video')).forEach(function (pv) {
            try { pv.pause(); } catch (err) { /* ignore */ }
        });

        state.items = items;
        state.index = index;
        state.open = true;
        state.dragging = false;
        state.moved = false;
        state.animating = false;
        state.scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;

        /* 压入一条历史记录，手机返回键/侧滑先关闭全屏视频而不是退出网页 */
        state.suppressPop = false;
        if (!state.historyPushed && window.history && window.history.pushState) {
            try {
                window.history.pushState({ mvf: true }, '', window.location.href);
                state.historyPushed = true;
            } catch (err) {
                state.historyPushed = false;
            }
        }

        document.documentElement.classList.add('mvf-open');
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');

        renderSlides();
        showHint();
        loadFeedIndex();
    }

    function closeViewer(fromHistory) {
        if (!state.open) {
            return;
        }
        state.open = false;
        state.token++;

        var shouldPopHistory = state.historyPushed && !fromHistory;
        state.historyPushed = false;

        if (state.active) {
            try { state.active.video.pause(); } catch (err) { /* ignore */ }
            resetDash(state.active);
            try {
                state.active.video.removeAttribute('src');
                state.active.video.load();
            } catch (err) { /* ignore */ }
        }
        state.active = null;

        clearTimeout(state.hintTimer);
        if (track) {
            track.innerHTML = '';
        }
        if (overlay) {
            overlay.classList.remove('is-open', 'is-paused', 'has-hint', 'has-error');
            overlay.setAttribute('aria-hidden', 'true');
        }
        document.documentElement.classList.remove('mvf-open');

        try {
            window.scrollTo(0, state.scrollY || 0);
        } catch (err) { /* ignore */ }

        if (shouldPopHistory && window.history && window.history.back) {
            state.suppressPop = true;
            try {
                window.history.back();
            } catch (err) {
                state.suppressPop = false;
            }
            window.setTimeout(function () {
                state.suppressPop = false;
            }, 500);
        }
    }

    /* ---------- 页面点击接管（PC 端直接放行） ---------- */

    function onWindowClick(event) {
        if (!isMobile() || state.open) {
            return;
        }
        var target = event.target;
        if (!target || !target.closest || target.closest('.mvf')) {
            return;
        }

        var douyinCard = target.closest('.douyin-card');
        if (douyinCard) {
            if (target.closest('.douyin-info') || target.closest('a')) {
                return;
            }
            if (!douyinCard.closest('#main') && document.getElementById('main')) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            if (event.stopImmediatePropagation) {
                event.stopImmediatePropagation();
            }
            openAtElement(douyinCard);
            return;
        }

        var biliEl = target.closest('.bili-card[data-bili-src], .bili-player');
        if (biliEl) {
            var biliTarget = null;
            if (biliEl.classList.contains('bili-card')) {
                if (biliEl.getAttribute('data-bili-engine') === 'dash' && biliEl.getAttribute('data-bili-src')) {
                    biliTarget = biliEl;
                }
            } else {
                var biliVideo = biliEl.querySelector('video[data-bili-dash]');
                if (biliVideo && (biliVideo.getAttribute('src') || biliVideo.src)) {
                    biliTarget = biliEl;
                }
            }
            if (biliTarget) {
                if (!biliTarget.closest('#main') && document.getElementById('main')) {
                    return;
                }
                event.preventDefault();
                event.stopPropagation();
                if (event.stopImmediatePropagation) {
                    event.stopImmediatePropagation();
                }
                openAtElement(biliTarget);
                return;
            }
        }

        var card = target.closest('.mfeed-card, .shuo-video');
        var video = target.closest('video') || (card ? card.querySelector('video') : null);
        if (!video) {
            return;
        }
        if (video.closest('.douyin-card, .bili-card, .bili-player') || isSkippedVideo(video)) {
            return;
        }
        if (!video.closest('#main') && document.getElementById('main')) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        if (event.stopImmediatePropagation) {
            event.stopImmediatePropagation();
        }
        openAtElement(video);
    }

    /* ---------- 动态内容与 PJAX ---------- */

    function watchDom() {
        if (!window.MutationObserver) {
            return;
        }

        var mo = new MutationObserver(function (records) {
            if (!isMobile()) {
                return;
            }
            var relevant = false;
            for (var i = 0; i < records.length && !relevant; i++) {
                var nodes = records[i].addedNodes;
                for (var j = 0; j < nodes.length; j++) {
                    var node = nodes[j];
                    if (node.nodeType !== 1) {
                        continue;
                    }
                    if (node.classList && node.classList.contains('mvf')) {
                        continue;
                    }
                    if ((node.matches && node.matches('video, .douyin-card')) || (node.querySelector && node.querySelector('video, .douyin-card'))) {
                        relevant = true;
                        break;
                    }
                }
            }
            if (!relevant || domTimer) {
                return;
            }
            domTimer = setTimeout(function () {
                domTimer = 0;
                prepareCards();
            }, 90);
        });

        mo.observe(document.body, { childList: true, subtree: true });
    }

    function onMediaChange() {
        if (isMobile()) {
            prepareCards();
        } else {
            closeViewer(true);
            restoreCards();
        }
    }

    window.addEventListener('click', onWindowClick, true);

    /* 手机系统返回键 / 侧滑返回：先关闭全屏视频，留在当前网页 */
    window.addEventListener('popstate', function () {
        if (state.suppressPop) {
            return;
        }
        if (state.open) {
            closeViewer(true);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (state.open && (event.key === 'Escape' || event.key === 'Esc')) {
            event.preventDefault();
            closeViewer();
        }
    });

    document.addEventListener('sleek:pjax', function () {
        closeViewer(true);
        prefetchQueue = [];
        prefetchBusy = false;
        feedIndex.gen++;
        feedIndex.active = false;
        feedIndex.loading = false;
        feedIndex.loaded = false;
        feedIndex.failed = false;
        feedIndex.items = [];
        setTimeout(prepareCards, 60);
    });

    if (mql && mql.addEventListener) {
        mql.addEventListener('change', onMediaChange);
    } else if (mql && mql.addListener) {
        mql.addListener(onMediaChange);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            prepareCards();
            watchDom();
        });
    } else {
        prepareCards();
        watchDom();
    }
})();