/*!
 * mini-player.js v1.3.5 — 页面内任一原生视频播放中滚出视口，收进右下角小窗继续播放
 * 交互参考 B 站：小窗可返回原处 / 关闭；原位置重新进入视野时自动收回。
 *
 * v1.3.5 变更（同一时间只允许一个视频播放）：
 *  - 点击/播放另一个视频时，先暂停页面里其它正在播放的视频（包括小窗里的旧视频）
 *  - 小窗里正在播旧视频、用户又点了新视频：旧视频暂停并放回原位，小窗关闭，
 *    新视频在卡片内播放；滚出视口后再接管进小窗，不再出现两个视频同时出声
 *  - 进入小窗时也顺手暂停其它视频，避免两条内嵌视频同时播放
 *
 * v1.3.2 变更：
 *  - 小窗加「放大」按钮：直接对 video 调 requestFullscreen / webkitEnterFullscreen，
 *    并在调用前清掉容器 transform，避免全屏被裁剪成小窗大小
 *  - 全屏期间不判定、刚进小窗 / 刚收回 1.2s 内不反向切换，消除卡片与小窗来回跳
 *  - 占位块高度取「视频高度」和「父容器高度」的较大值，竖屏视频进小窗后正文不再窜动
 *
 * v1.3.1 变更：
 *  - 角标/无标题栏的小窗样式从 B 站专用改成通用（is-compact），抖音卡片也用同一套
 *  - 角标文字按来源取：「B」= B 站，「抖」= 抖音
 *
 * v1.3.0 变更（B 站视频也走小窗）：
 *  - B 站卡片（插件 BilibiliPlayer 的 DASH 原生 video）纳入接管
 *  - B 站视频的小窗去掉标题栏，画面撑满，左上角一个「B」角标，
 *    悬停才浮出「返回原处 / 关闭」
 *  - B 站视频在小窗里播放失败（.bili-dash-error）时自动放回原位
 *
 * v1.2.4 变更（再修「视频播放中下拉不出小窗」）：
 *  - 加 500ms 心跳兜底：iOS / WebView / 惯性滚动里 scroll 事件可能漏发，纯靠 scroll 会彻底失灵
 *  - pointerup / touchend / click / visibilitychange 后都补一次检测
 *  - 同页多个视频同时在播时，优先接管「最近一次点播放」的那条，不再抢第一条
 *  - 视频宽度阈值 160→120，窄屏竖版视频也能收
 *  - 进小窗后若播放进度被浏览器重置为 0，回填到进入时的进度
 *  - 对外暴露 window.__mpDiag()，真机上可直接查「为什么没出小窗」
 *
 * v1.2.0 变更（修「下拉了却没有小窗」）：
 *  - 触发不再依赖 IntersectionObserver，改为滚动位置实时测量（rAF 节流），
 *    页面缩放、内部滚动容器、IA 失效等情况都能正常收
 *  - 判定换成：视频可见高度低于 40% 就收（原来是可见度 <15%，太迟钝）
 *  - 新增 MutationObserver：后来插入的视频（加载更多、Pjax、懒加载）也会被接管
 *  - 进小窗后校验是否真的在播，黑窗则自动收回原位
 *
 * v1.1.0 变更：
 *  - 不再只认 .shuo-video，接管页面里所有原生 <video>
 *  - 跳过装饰性视频（hero 背景、autoplay+muted+loop、data-no-mini）
 *  - 占位块插在原视频位置，恢复时原位放回
 */
(function () {
    'use strict';

    if (window.__sleekMiniPlayer) {
        return;
    }
    window.__sleekMiniPlayer = true;

    var ENTER_RATIO = 0.5;       /* 可见高度低于 50% 时收进小窗 */
    var BACK_RATIO = 0.6;        /* 占位块可见超过 60% 时自动收回 */

    var holder = null;
    var current = null;          /* { video, ghost, parent, title } */
    var watching = [];           /* 当前页面需要监测的视频 */
    var rafQueued = false;
    var restoring = false;
    var lastPlayed = null;       /* 最近一次点播放的 video，多条同时在播时优先它 */
    var lastCt = 0;              /* 进小窗时的播放进度，用于回填 */
    var holdRestore = 0;         /* 刚进小窗的一小段时间内不再收回（防来回跳） */
    var holdEnter = 0;           /* 刚收回的一小段时间内不再收进（防来回跳） */

    /* ---------- 基础 ---------- */

    function isFullscreen() {
        return !!(document.fullscreenElement || document.webkitFullscreenElement);
    }

    function vpH() {
        return window.innerHeight || document.documentElement.clientHeight || 0;
    }

    function labelOf(video) {
        var card = video.closest('.shuo-item, .feed-item, .post-card, article, .card');
        var node = null;
        var text = '';

        if (card) {
            node = card.querySelector('.shuo-title')
                || card.querySelector('.post-title')
                || card.querySelector('h1')
                || card.querySelector('h2')
                || card.querySelector('h3');
        }

        text = node ? (node.textContent || '').trim() : '';

        if (!text && card) {
            var body = card.querySelector('.shuo-text');
            if (body) {
                text = (body.textContent || '').trim();
            }
        }

        text = text.replace(/\s+/g, ' ').trim();

        if (text.length > 22) {
            text = text.slice(0, 22) + '…';
        }

        return text || '正在播放';
    }

    /* 装饰性视频不接管：首页 hero、背景循环、显式标注的 */
    function skip(video) {
        if (!video || video.tagName !== 'VIDEO') {
            return true;
        }
        if (video.dataset.noMini === '1') {
            return true;
        }
        if (video.classList.contains('hero-image')) {
            return true;
        }
        if (video.autoplay && video.muted && video.loop && !video.controls) {
            return true;
        }
        if (video.closest('.mini-player')) {
            return true;
        }
        if (video.closest('.mvf')) {
            return true;
        }
        return false;
    }

    /* 同一时间只允许一个视频在播：暂停除 keep 以外所有普通视频（含小窗里的视频）。
       首页 hero 这类装饰性背景视频保持原样，不受影响。 */
    function pauseOthers(keep) {
        var list = document.querySelectorAll('video');

        Array.prototype.forEach.call(list, function (v) {
            if (!v || v === keep) {
                return;
            }
            if (v.classList && v.classList.contains('hero-image')) {
                return;
            }
            if (v.autoplay && v.muted && v.loop && !v.controls) {
                return;
            }
            if (v.paused || v.ended) {
                return;
            }
            try {
                v.pause();
            } catch (e) { /* ignore */ }
        });
    }

    /* 可见高度占比 */
    function ratioOf(el) {
        var r = el.getBoundingClientRect();
        var vh = vpH();

        if (r.height <= 0 || vh <= 0) {
            return 0;
        }

        var top = Math.max(r.top, 0);
        var bottom = Math.min(r.bottom, vh);
        var vis = Math.max(0, bottom - top);

        return vis / r.height;
    }

    /* ---------- 小窗进度条 ---------- */

    var progressBound = typeof WeakSet === 'function' ? new WeakSet() : null;

    function updateProgress() {
        if (!holder) {
            return;
        }

        var bar = holder.querySelector('.mini-player-progress');
        var fill = holder.querySelector('.mini-player-progress-fill');

        if (!fill) {
            return;
        }

        var video = current ? current.video : null;
        var pct = 0;

        if (video && isFinite(video.duration) && video.duration > 0) {
            pct = Math.max(0, Math.min(100, ((video.currentTime || 0) / video.duration) * 100));
        }

        fill.style.width = pct.toFixed(2) + '%';

        if (bar) {
            bar.setAttribute('aria-valuenow', String(Math.round(pct)));
        }
    }

    function bindProgress(video) {
        if (!video) {
            return;
        }

        if (progressBound) {
            if (progressBound.has(video)) {
                return;
            }
            progressBound.add(video);
        } else {
            if (video.__mpProgressBound) {
                return;
            }
            video.__mpProgressBound = true;
        }

        ['timeupdate', 'durationchange', 'loadedmetadata', 'seeked', 'emptied', 'play', 'pause', 'ended'].forEach(function (ev) {
            video.addEventListener(ev, function () {
                updateProgress();
                updatePlayState();
            });
        });
    }

    function updatePlayState() {
        if (!holder) {
            return;
        }

        var video = current ? current.video : null;
        var paused = !video || video.paused || video.ended;

        holder.classList.toggle('is-paused', !!video && !!paused);

        var toggle = holder.querySelector('.mini-player-toggle');

        if (toggle) {
            toggle.setAttribute('aria-label', paused ? '播放' : '暂停');
            toggle.setAttribute('title', paused ? '播放' : '暂停');
        }
    }

    function togglePlayback() {
        if (!current || !current.video) {
            return;
        }

        var video = current.video;

        try {
            if (video.paused || video.ended) {
                var p = video.play();

                if (p && p.catch) {
                    p.catch(function () { /* ignore */ });
                }
            } else {
                video.pause();
            }
        } catch (e) { /* ignore */ }

        updatePlayState();
    }

    /* ---------- 小窗骨架 ---------- */

    function buildHolder() {
        if (holder) {
            return holder;
        }

        holder = document.createElement('div');
        holder.className = 'mini-player';
        holder.setAttribute('aria-hidden', 'true');
        holder.innerHTML = [
            '<div class="mini-player-head">',
            '  <span class="mini-player-title">正在播放</span>',
            '  <span class="mini-player-actions">',
            '    <button type="button" class="mini-player-back" aria-label="返回原处" title="返回原处">',
            '      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9 l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg>',
            '    </button>',
            '    <button type="button" class="mini-player-full" aria-label="放大" title="放大">',
            '      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4H4v5"/><path d="M15 4h5v5"/><path d="M15 20h5v-5"/><path d="M9 20H4v-5"/></svg>',
            '    </button>',
            '    <button type="button" class="mini-player-close" aria-label="关闭小窗" title="关闭小窗">',
            '      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>',
            '    </button>',
            '  </span>',
            '</div>',
            '<div class="mini-player-stage">',
            '  <button type="button" class="mini-player-toggle" aria-label="播放/暂停" title="播放/暂停">',
            '    <svg class="icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.2v13.6L19 12z"/></svg>',
            '    <svg class="icon-pause" viewBox="0 0 24 24" aria-hidden="true"><rect x="6.6" y="5" width="3.8" height="14" rx="1.3"/><rect x="13.6" y="5" width="3.8" height="14" rx="1.3"/></svg>',
            '  </button>',
            '</div>',
            '<div class="mini-player-progress" role="slider" aria-label="播放进度" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">',
            '  <span class="mini-player-progress-fill"></span>',
            '</div>'
        ].join('');

        document.body.appendChild(holder);

        holder.querySelector('.mini-player-back').addEventListener('click', function (event) {
            event.stopPropagation();
            restore(true);
        });

        holder.querySelector('.mini-player-full').addEventListener('click', function (event) {
            event.stopPropagation();
            goFullscreen();
        });

        holder.querySelector('.mini-player-close').addEventListener('click', function (event) {
            event.stopPropagation();
            var v = current ? current.video : null;

            restore(false);

            if (v) {
                try {
                    v.pause();
                } catch (e) { /* ignore */ }
            }
        });

        /* 小窗内播放/暂停：点画面或中间浮钮 */
        holder.querySelector('.mini-player-toggle').addEventListener('click', function (event) {
            event.stopPropagation();
            togglePlayback();
        });
        holder.querySelector('.mini-player-stage').addEventListener('click', function (event) {
            if (event.target && event.target.closest && event.target.closest('.mini-player-toggle')) {
                return;
            }
            togglePlayback();
        });

        /* 进度条：点击 / 拖动跳转 */
        var bar = holder.querySelector('.mini-player-progress');
        var dragging = false;

        function seekFromEvent(event) {
            if (!current || !current.video || !bar) {
                return;
            }

            var rect = bar.getBoundingClientRect();

            if (!rect.width) {
                return;
            }

            var clientX = event.touches && event.touches[0] ? event.touches[0].clientX : event.clientX;
            var ratio = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
            var duration = current.video.duration;

            if (isFinite(duration) && duration > 0) {
                try {
                    current.video.currentTime = ratio * duration;
                } catch (e) { /* ignore */ }
                updateProgress();
            }
        }

        bar.addEventListener('click', function (event) {
            event.stopPropagation();
            seekFromEvent(event);
        });

        bar.addEventListener('pointerdown', function (event) {
            event.stopPropagation();
            dragging = true;
            try {
                bar.setPointerCapture(event.pointerId);
            } catch (e) { /* ignore */ }
            seekFromEvent(event);
        });

        bar.addEventListener('pointermove', function (event) {
            if (!dragging) {
                return;
            }
            event.stopPropagation();
            seekFromEvent(event);
        });

        bar.addEventListener('pointerup', function (event) {
            dragging = false;
            event.stopPropagation();
        });

        bar.addEventListener('pointercancel', function () {
            dragging = false;
        });

        return holder;
    }

    /* 小窗里的「放大」：容器带 transform / overflow 时原生全屏会被裁成小窗那么大，
       所以先把 transform 抹掉，再对 video 本身请求全屏 */
    function goFullscreen() {
        if (!current) {
            return;
        }

        var video = current.video;

        if (holder) {
            holder.style.transform = 'none';
        }

        try {
            if (typeof video.webkitEnterFullscreen === 'function' && !video.requestFullscreen) {
                video.webkitEnterFullscreen();       /* iOS Safari 走原生播放器全屏 */
                return;
            }

            if (typeof video.requestFullscreen === 'function') {
                var p = video.requestFullscreen();

                if (p && p.catch) {
                    p.catch(function () { /* 被策略拒绝时忽略 */ });
                }
                return;
            }

            if (typeof video.webkitRequestFullscreen === 'function') {
                video.webkitRequestFullscreen();
                return;
            }

            if (typeof video.msRequestFullscreen === 'function') {
                video.msRequestFullscreen();
            }
        } catch (e) { /* ignore */ }
    }

    /* ---------- 收进小窗 ---------- */

    function enterMini(video) {
        if (current || restoring || isFullscreen() || skip(video)) {
            return;
        }

        if (video.paused || video.ended) {
            return;
        }

        /* 进小窗时只保留这一条在播，页面里其它正在响的视频全部暂停 */
        pauseOthers(video);

        var cardBox = video.closest ? video.closest('.douyin-card') : null;
        var rect = video.getBoundingClientRect();

        if (rect.width < 120 && cardBox) {
            rect = cardBox.getBoundingClientRect(); /* 视频被裁切/隐藏时用卡片量 */
        }

        if (rect.width < 120) {
            return; /* 太小的内嵌视频不值得收 */
        }

        /* 带来源角标的视频：B 站（插件用 dash.js 挂在原生 video 上）和抖音卡片 */
        var brand = '';

        if (video.closest('.bili-card')
            || video.classList.contains('bili-dash-video')
            || video.hasAttribute('data-bili-dash')) {
            brand = 'B';
        } else if (video.closest('.douyin-card')) {
            brand = '抖';
        }

        var parent = video.parentNode;
        lastCt = 0;

        try { lastCt = video.currentTime || 0; } catch (e) { lastCt = 0; }

        if (!parent) {
            return;
        }

        var ghost = document.createElement('div');
        ghost.className = 'mini-player-ghost';
        ghost.innerHTML = '<span class="mini-player-ghost-text">'
            + (brand === 'B' ? 'B 站视频正在小窗播放'
                : (brand === '抖' ? '抖音视频正在小窗播放' : '正在小窗播放'))
            + '</span>'
            + '<button type="button" class="mini-player-ghost-btn">回到原处</button>';
        var boxRect = parent.getBoundingClientRect();
        ghost.style.height = Math.round(Math.max(rect.height, boxRect.height)) + 'px';

        ghost.querySelector('.mini-player-ghost-btn').addEventListener('click', function () {
            restore(true);
        });

        /* 占位块直接落在原视频的位置上，正文不会跳 */
        parent.insertBefore(ghost, video);

        var head = buildHolder().querySelector('.mini-player-title');
        var stage = buildHolder().querySelector('.mini-player-stage');
        var wrap = video.closest('.shuo-video');

        current = {
            video: video,
            ghost: ghost,
            parent: parent,
            title: labelOf(video),
            hadControls: !!video.controls
        };

        if (wrap) {
            wrap.classList.add('is-mini-src');
        }

        var dyCard = video.closest('.douyin-card');

        if (dyCard) {
            dyCard.classList.add('is-mini-src');
        }

        video.classList.add('is-mini-video');

        /* 小窗使用自带播放/进度控件，收起原生控制条，避免小尺寸下遮挡画面 */
        if (current.hadControls) {
            video.controls = false;
        }

        Array.prototype.slice.call(stage.querySelectorAll('video')).forEach(function (node) {
            if (node.parentNode === stage) {
                stage.removeChild(node);
            }
        });
        stage.insertBefore(video, stage.firstChild);

        if (head) {
            head.textContent = current.title;
        }

        document.body.classList.add('has-mini-player');
        bindProgress(video);
        updateProgress();
        updatePlayState();

        /* 带品牌角标的视频不显示标题栏，只留左上角一个来源角标 */
        holder.classList.toggle('is-compact', brand !== '');

        var badge = holder.querySelector('.mini-player-badge');

        if (brand !== '' && !badge) {
            badge = document.createElement('span');
            badge.className = 'mini-player-badge';
            badge.textContent = brand;
            badge.setAttribute('aria-label', brand === 'B' ? 'Bilibili' : '抖音');
            holder.appendChild(badge);
        } else if (brand !== '' && badge) {
            badge.textContent = brand;
            badge.setAttribute('aria-label', brand === 'B' ? 'Bilibili' : '抖音');
        } else if (brand === '' && badge && badge.parentNode) {
            badge.parentNode.removeChild(badge);
        }

        holdRestore = Date.now() + 1200;

        holder.classList.add('is-open');
        holder.setAttribute('aria-hidden', 'false');

        try {
            var p = video.play();

            if (p && p.catch) {
                p.catch(function () { /* 手势缺失时忽略 */ });
            }
        } catch (e) { /* ignore */ }

        /* 小窗初始 opacity:0，必须挂上 is-in 才可见；
           这里同样不用 rAF，避免被延迟/跳过导致小窗透明看不见 */
        setTimeout(function () {
            if (holder) {
                holder.classList.add('is-in');
            }
        }, 30);

        /* 元素从卡片移到小窗时，个别浏览器会把播放停住；这里补两次续播，
           不主动收回（误收回比黑窗更烦人，真停了用户点关闭即可） */
        function keepPlaying() {
            if (!current || current.video !== video) {
                return;
            }

            try {
                if (lastCt > 0.5 && (!video.currentTime || video.currentTime < 0.3)) {
                    video.currentTime = lastCt;
                }
            } catch (e) { /* ignore */ }

            if (!video.paused) {
                return;
            }

            try {
                var p2 = video.play();

                if (p2 && p2.catch) {
                    p2.catch(function () { /* ignore */ });
                }
            } catch (e) { /* ignore */ }
        }

        setTimeout(keepPlaying, 120);
        setTimeout(keepPlaying, 600);
    }

    /* ---------- 收回原处 ---------- */

    function restore(scrollBack) {
        if (!current || restoring) {
            return;
        }

        restoring = true;

        var state = current;
        current = null;
        updateProgress();

        var stage = holder ? holder.querySelector('.mini-player-stage') : null;

        state.video.classList.remove('is-mini-video');

        if (state.hadControls) {
            state.video.controls = true;
        }

        try {
            if (state.parent && state.ghost && state.ghost.parentNode === state.parent) {
                state.parent.insertBefore(state.video, state.ghost);
                state.parent.removeChild(state.ghost);
            } else if (stage && state.video.parentNode === stage) {
                if (state.parent) {
                    state.parent.appendChild(state.video);
                }

                if (state.ghost && state.ghost.parentNode) {
                    state.ghost.parentNode.removeChild(state.ghost);
                }
            }
        } catch (e) { /* ignore */ }

        var wrap = state.video.closest('.shuo-video');

        if (wrap) {
            wrap.classList.remove('is-mini-src');
        }

        var dyCard = state.video.closest('.douyin-card');

        if (dyCard) {
            dyCard.classList.remove('is-mini-src');
        }

        if (holder) {
            holder.classList.remove('is-in');
            holder.classList.remove('is-open');
            holder.classList.remove('is-compact');

            var badge = holder.querySelector('.mini-player-badge');

            if (badge && badge.parentNode) {
                badge.parentNode.removeChild(badge);
            }
            holder.setAttribute('aria-hidden', 'true');
        }

        document.body.classList.remove('has-mini-player');
        updatePlayState();

        if (scrollBack) {
            try {
                state.video.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } catch (e) {
                state.video.scrollIntoView();
            }
        }

        holdEnter = Date.now() + 1200;

        setTimeout(function () {
            restoring = false;
        }, 300);
    }

    /* ---------- 实时判定 ---------- */

    function queueTick() {
        if (rafQueued) {
            return;
        }

        rafQueued = true;

        /* 不用 requestAnimationFrame：后台标签或长任务里 rAF 会被暂停，
           滚动检测就彻底失效，这里用定时器保证一定会跑一次 */
        setTimeout(tick, 16);
    }

    function tick() {
        rafQueued = false;

        if (restoring) {
            return;
        }

        /* 全屏时不做任何收放判断，否则全屏进出会被当成"滚出视野" */
        if (isFullscreen()) {
            return;
        }

        var vh = vpH();

        /* 已有小窗：占位块回到视野就收 */
        if (current) {
            if (!current.ghost || !current.ghost.isConnected) {
                return; /* 页面被整体替换了，交给 boot 处理 */
            }

            if (Date.now() < holdRestore) {
                return; /* 刚收进来，先稳一会儿 */
            }

            if (ratioOf(current.ghost) >= BACK_RATIO) {
                restore(false);

                return;
            }

            /* B 站 DASH 在小窗里彻底失败时不留在黑窗，放回原位带错误提示 */
            var stageErr = holder ? holder.querySelector('.mini-player-stage .bili-dash-error') : null;

            if (stageErr) {
                restore(true);
            }

            return;
        }

        if (Date.now() < holdEnter) {
            return; /* 刚收回原位，别立刻又收进去 */
        }

        var pick = null;
        var i;

        for (i = 0; i < watching.length; i++) {
            var v = watching[i];

            if (!v || !v.isConnected || v.paused || v.ended || skip(v)) {
                continue;
            }

            /* 卡片里的视频用卡片本身量可见度：video 的 rect 会被 object-fit /
               父容器裁切影响，直接量会偏大，导致迟迟不进小窗 */
            var box = (v.closest && v.closest('.douyin-card')) || v;
            var r = box.getBoundingClientRect();

            /* 还在视口下方、没被看到过，不动 */
            if (r.top >= vh) {
                continue;
            }

            /* 已经整体滚出上方，直接收 */
            if (r.bottom <= 0) {
                pick = v;
                break;
            }

            if (ratioOf(box) < ENTER_RATIO) {
                pick = v;
                break;
            }
        }

        /* 多条同时在播时，用户真正在看的应该是最后点播放那条 */
        if (lastPlayed && lastPlayed !== pick && lastPlayed.isConnected && !lastPlayed.paused
            && !skip(lastPlayed) && lastPlayed.closest('.mini-player') === null) {
            var lbox = (lastPlayed.closest && lastPlayed.closest('.douyin-card')) || lastPlayed;
            var lr = lbox.getBoundingClientRect();

            if (lr.bottom <= 0 || lr.top >= vh || ratioOf(lbox) < ENTER_RATIO) {
                pick = lastPlayed;
            }
        }

        if (pick) {
            enterMini(pick);
        }
    }

    /* ---------- 扫描 ---------- */

    function collect() {
        var list = document.querySelectorAll('video');
        var next = [];

        Array.prototype.forEach.call(list, function (video) {
            if (skip(video)) {
                return;
            }

            if (current && current.video === video) {
                return;
            }

            next.push(video);
        });

        watching = next;
    }

    function onPlay(event) {
        var video = event.target;

        if (skip(video)) {
            return;
        }

        /* 小窗里自身续播 / 换源触发的 play 不当作新视频 */
        if (current && current.video === video) {
            lastPlayed = video;
            return;
        }

        /* 全站同一时间只允许一个视频在播：
           先把其它正在播放的视频（包括小窗里的旧视频）全部暂停 */
        pauseOthers(video);
        lastPlayed = video;

        /* 小窗里正在播另一条：把旧视频暂停并放回原卡片，小窗让给新点的视频 */
        if (current && current.video !== video) {
            var outgoing = current.video;

            try {
                outgoing.pause();
            } catch (e) { /* ignore */ }

            restore(false);

            /* restore 有 300ms 收尾锁，等它结束后按新视频位置处理：
               新视频若在视野外就立刻收进小窗，否则留在卡片里继续播 */
            setTimeout(function () {
                if (current || !video.isConnected || video.paused || video.ended || skip(video)) {
                    return;
                }

                var nbox = (video.closest && video.closest('.douyin-card')) || video;
                var nr = nbox.getBoundingClientRect();
                var nvh = vpH();

                if (nr.bottom < 40 || nr.top > nvh - 40) {
                    enterMini(video);
                } else {
                    queueTick();
                }
            }, 320);

            return;
        }

        if (current) {
            return;
        }

        var pbox = (video.closest && video.closest('.douyin-card')) || video;
        var rect = pbox.getBoundingClientRect();
        var vh = vpH();

        /* 点播放时它本身已经在视野外，直接收 */
        if (rect.bottom < 40 || rect.top > vh - 40) {
            enterMini(video);
        }
    }

    function onEnded(event) {
        if (current && event.target === current.video) {
            restore(false);
        }
    }

    function boot() {
        if (current) {
            restore(false);
        }

        collect();
        queueTick();
    }

    /* 后来插入的视频（加载更多 / 懒加载 / Pjax 局部替换）也要接管 */
    function watchDom() {
        if (!window.MutationObserver) {
            return;
        }

        var mo = new MutationObserver(function (records) {
            var found = false;
            var i;

            for (i = 0; i < records.length; i++) {
                var nodes = records[i].addedNodes;

                for (var j = 0; j < nodes.length; j++) {
                    var n = nodes[j];

                    if (n.nodeType !== 1) {
                        continue;
                    }

                    if (n.tagName === 'VIDEO' || (n.querySelector && n.querySelector('video'))) {
                        found = true;
                        break;
                    }
                }

                if (found) {
                    break;
                }
            }

            if (found) {
                collect();
                queueTick();
            }
        });

        mo.observe(document.body, { childList: true, subtree: true });
    }

    /* ---------- 绑定 ---------- */

    window.addEventListener('scroll', queueTick, { passive: true });
    window.addEventListener('resize', queueTick);
    document.addEventListener('scroll', queueTick, { passive: true, capture: true });
    document.addEventListener('pointerup', queueTick, true);
    document.addEventListener('touchend', queueTick, { passive: true, capture: true });
    document.addEventListener('click', queueTick, true);
    document.addEventListener('visibilitychange', queueTick);

    /* 心跳兜底：滚动事件在 iOS Safari / 某些 WebView 的惯性滚动里会漏发，
       只靠事件会出现「用户明明下拉了，却一直没有小窗」。 */
    setInterval(function () {
        if (!document.hidden) {
            queueTick();
        }
    }, 500);

    /* 真机自检：控制台执行 __mpDiag() 可看每条视频为什么没被接管 */
    window.__mpDiag = function () {
        var out = [];

        Array.prototype.forEach.call(document.querySelectorAll('video'), function (v) {
            var r = v.getBoundingClientRect();
            var why = 'ok';

            if (skip(v)) {
                why = 'skip';
            } else if (v.paused) {
                why = 'paused';
            } else if (r.width < 120) {
                why = 'narrow';
            }

            out.push({
                why: why,
                paused: v.paused,
                conn: v.isConnected,
                ratio: Math.round(ratioOf(v) * 100) / 100,
                w: Math.round(r.width),
                top: Math.round(r.top),
                src: (v.currentSrc || v.src || '').slice(-28),
                cls: v.parentElement ? v.parentElement.className : ''
            });
        });

        return { open: !!current, videos: out };
    };

    document.addEventListener('play', onPlay, true);
    document.addEventListener('ended', onEnded, true);

    document.addEventListener('sleek:pjax', boot);

    /* iOS 的视频全屏走 webkit 原生播放器，不进 document.fullscreenElement，
       这时页面滚动不会发生，必须单独处理 */
    /* 以前一进全屏就把视频收回卡片、小窗关掉，结果就是小窗里的「放大」点不动。
       现在全屏期间保留小窗（只是被遮住），退出全屏后继续正常判定 */
    document.addEventListener('webkitbeginfullscreen', function () {
        if (holder) {
            holder.style.transform = 'none';
        }
    }, true);

    document.addEventListener('webkitendfullscreen', queueTick, true);

    document.addEventListener('fullscreenchange', function () {
        if (isFullscreen()) {
            if (holder) {
                holder.style.transform = 'none';
            }
        } else {
            queueTick();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    watchDom();
})();
