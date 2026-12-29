/* global window, document, ResizeObserver, requestAnimationFrame, cancelAnimationFrame */
/*
 * 双图背景：左边一枚朱砂「星盘」，右边一枚靛青「星轨」，中间一条合参弧线相连。
 * 取观序首屏那张双图插画的意：一幅讲方位与格局（圆环、卦符、五角星与节点），
 * 一幅讲轨道与运行（同心圆、交叉椭圆、行星与中心核）。
 * 落到博客上压成宣纸底色上的极淡笔触，只留结构与缓慢的转动。
 *
 * 用法：页面里放 <div class="orbit-layer" data-orbit-bg></div>，
 * 可选 window.sleekOrbitConfig = { opacity: 0.5, speed: 1 }。
 */
(function () {
    'use strict';

    var layer = document.querySelector('[data-orbit-bg]');
    if (!layer) return;

    var config = window.sleekOrbitConfig || {};
    var opacity = typeof config.opacity === 'number' ? Math.max(0, Math.min(1, config.opacity)) : 0.5;
    var speed = typeof config.speed === 'number' && config.speed > 0 ? config.speed : 1;

    var canvas = document.createElement('canvas');
    canvas.className = 'orbit-canvas';
    layer.appendChild(canvas);

    var ctx = canvas.getContext('2d');
    if (!ctx) {
        layer.setAttribute('data-orbit-failed', '1');
        return;
    }

    var width = 0;
    var height = 0;
    var dpr = 1;
    var frame = 0;
    var running = false;
    var startTime = 0;
    var now = 0;
    var reduced = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

    var warmGeo = { x: 0, y: 0, r: 0 };
    var coolGeo = { x: 0, y: 0, r: 0 };

    /* 先天八卦的爻序，用来在星盘外圈点出方位符 */
    var TRIGRAMS = [
        [1, 1, 1], [0, 1, 1], [0, 1, 0], [0, 0, 1],
        [0, 0, 0], [1, 0, 0], [1, 0, 1], [1, 1, 0]
    ];

    /* 星轨上的行星：半长轴、半短轴、轨道倾角、初相、角速度、半径 */
    var PLANETS = [
        { a: 0.34, b: 0.34, rot: 0, phase: 0.4, speed: 0.00016, size: 2.1, ring: false },
        { a: 0.56, b: 0.56, rot: 0, phase: 2.1, speed: 0.00012, size: 1.7, ring: false },
        { a: 0.8, b: 0.8, rot: 0, phase: 3.6, speed: 0.00009, size: 2.4, ring: true },
        { a: 0.94, b: 0.5, rot: 0.62, phase: 1.2, speed: 0.00007, size: 2, ring: false },
        { a: 0.94, b: 0.5, rot: -0.62, phase: 4.4, speed: 0.00006, size: 2.6, ring: true }
    ];

    function isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function warm(alpha) {
        return isDark()
            ? 'rgba(226, 150, 112, ' + alpha.toFixed(3) + ')'
            : 'rgba(176, 96, 62, ' + alpha.toFixed(3) + ')';
    }

    function cool(alpha) {
        return isDark()
            ? 'rgba(146, 182, 214, ' + alpha.toFixed(3) + ')'
            : 'rgba(74, 116, 158, ' + alpha.toFixed(3) + ')';
    }

    /* 量一次正文栏的左右留白，两枚图各占一边 */
    function measure() {
        var probe = document.querySelector('.shuo-item, .post-card, article, .site-main');
        var padL = 0;
        var padR = 0;
        if (probe) {
            var rect = probe.getBoundingClientRect();
            if (rect.left > 0 && rect.left < width * 0.45) padL = rect.left;
            var gap = width - rect.right;
            if (gap > 0 && gap < width * 0.45) padR = gap;
        }

        if (padL > 90) {
            warmGeo.r = Math.max(78, Math.min(padL * 0.46, height * 0.3, 215));
            warmGeo.x = Math.max(padL / 2, warmGeo.r + 10);
        } else {
            warmGeo.x = width * 0.07;
            warmGeo.r = Math.max(72, Math.min(width * 0.2, 150));
        }
        warmGeo.y = height * 0.42;

        if (padR > 90) {
            coolGeo.r = Math.max(72, Math.min(padR * 0.44, height * 0.28, 200));
            coolGeo.x = Math.min(width - padR / 2, width - coolGeo.r - 10);
        } else {
            coolGeo.x = width * 0.93;
            coolGeo.r = Math.max(64, Math.min(width * 0.18, 135));
        }
        coolGeo.y = height * 0.68;
    }

    function resize() {
        var rect = layer.getBoundingClientRect();
        dpr = Math.min(2, window.devicePixelRatio || 1);
        width = Math.max(1, Math.round(rect.width || window.innerWidth));
        height = Math.max(1, Math.round(rect.height || window.innerHeight));
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        measure();
        draw(now);
    }

    function ring(radius, color, lineWidth, from, to) {
        ctx.beginPath();
        ctx.arc(0, 0, radius, from || 0, to === undefined ? Math.PI * 2 : to);
        ctx.strokeStyle = color;
        ctx.lineWidth = lineWidth || 1;
        ctx.stroke();
    }

    /* 点：阳数空圈、阴数实点，河图的老规矩 */
    function dotAt(x, y, radius, filled, alpha) {
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        if (filled) {
            ctx.fillStyle = warm(alpha);
            ctx.fill();
        } else {
            ctx.strokeStyle = warm(alpha * 0.9);
            ctx.lineWidth = Math.max(1, radius * 0.55);
            ctx.stroke();
        }
    }

    /* 河图：中央五与十，四正各一对（一六、二七、三八、四九） */
    function drawHetu(r, time) {
        var unit = r * 0.062;
        var dot = Math.max(1.7, r * 0.02);
        var i;
        var a;

        ctx.save();

        /* 中宫五：十字五点，阳数用空圈 */
        dotAt(0, 0, dot, false, 0.42);
        dotAt(-unit, 0, dot, false, 0.42);
        dotAt(unit, 0, dot, false, 0.42);
        dotAt(0, -unit, dot, false, 0.42);
        dotAt(0, unit, dot, false, 0.42);

        /* 中宫十：围一圈十点，阴数用实点 */
        for (i = 0; i < 10; i += 1) {
            a = (i / 10) * Math.PI * 2 + Math.PI / 10;
            dotAt(Math.cos(a) * r * 0.215, Math.sin(a) * r * 0.215, dot * 0.8, true, 0.34);
        }

        /* 四正各一对：内数靠中心，外数在更外一圈成环 */
        var pairs = [
            { ax: 0, ay: 1, inner: 1, outer: 6 },
            { ax: 0, ay: -1, inner: 2, outer: 7 },
            { ax: -1, ay: 0, inner: 3, outer: 8 },
            { ax: 1, ay: 0, inner: 4, outer: 9 }
        ];

        for (i = 0; i < pairs.length; i += 1) {
            var pr = pairs[i];
            var ir = r * 0.34;
            var cx = pr.ax * ir;
            var cy = pr.ay * ir;
            var px = -pr.ay;
            var py = pr.ax;
            var j;

            /* 内数：一单点、二并排、三品字、四四角 */
            if (pr.inner === 1) {
                dotAt(cx, cy, dot, false, 0.44);
            } else if (pr.inner === 2) {
                dotAt(cx + px * unit * 0.85, cy + py * unit * 0.85, dot, false, 0.44);
                dotAt(cx - px * unit * 0.85, cy - py * unit * 0.85, dot, false, 0.44);
            } else if (pr.inner === 3) {
                dotAt(cx + px * unit, cy + py * unit, dot, false, 0.44);
                dotAt(cx - px * unit, cy - py * unit, dot, false, 0.44);
                dotAt(cx + pr.ax * unit * 0.9, cy + pr.ay * unit * 0.9, dot, false, 0.44);
            } else {
                dotAt(cx + px * unit * 0.8 + pr.ax * unit * 0.8, cy + py * unit * 0.8 + pr.ay * unit * 0.8, dot, false, 0.44);
                dotAt(cx - px * unit * 0.8 + pr.ax * unit * 0.8, cy - py * unit * 0.8 + pr.ay * unit * 0.8, dot, false, 0.44);
                dotAt(cx + px * unit * 0.8 - pr.ax * unit * 0.8, cy + py * unit * 0.8 - pr.ay * unit * 0.8, dot, false, 0.44);
                dotAt(cx - px * unit * 0.8 - pr.ax * unit * 0.8, cy - py * unit * 0.8 - pr.ay * unit * 0.8, dot, false, 0.44);
            }

            /* 外数：绕内数一圈，六七八九点 */
            var os = r * 0.62;
            var rc = r * 0.1;
            var base = Math.atan2(pr.ay, pr.ax);
            for (j = 0; j < pr.outer; j += 1) {
                a = base + (j / pr.outer) * Math.PI * 2;
                dotAt(pr.ax * os + Math.cos(a) * rc, pr.ay * os + Math.sin(a) * rc, dot * 0.8, true, 0.34);
            }
        }

        ctx.restore();
    }

    /* 左图：朱砂星盘 */
    function drawWarm(geo, time) {
        var r = geo.r;
        var spin = time * 0.0000345 * speed;   /* 整盘转，约三分钟一圈 */
        var i;

        ctx.save();
        ctx.translate(geo.x, geo.y);
        ctx.rotate(spin);

        /* 三层圆环 */
        ring(r, warm(0.34), 1);
        ring(r * 0.93, warm(0.18), 1);
        ring(r * 0.86, warm(0.1), 1);

        /* 外圈刻度：每 15° 一道短痕，每 45° 加长 */
        for (i = 0; i < 24; i += 1) {
            var a = (i / 24) * Math.PI * 2;
            var long = i % 3 === 0;
            ctx.beginPath();
            ctx.moveTo(Math.cos(a) * r * 0.865, Math.sin(a) * r * 0.865);
            ctx.lineTo(Math.cos(a) * r * (long ? 0.925 : 0.9), Math.sin(a) * r * (long ? 0.925 : 0.9));
            ctx.strokeStyle = warm(long ? 0.3 : 0.16);
            ctx.stroke();
        }

        /* 八方位卦符：三道短爻，阳连阴断 */
        for (i = 0; i < 8; i += 1) {
            var b = -Math.PI / 2 + (i * Math.PI) / 4;
            ctx.save();
            ctx.rotate(b);
            ctx.translate(0, -r * 0.945);
            var k;
            for (k = 0; k < 3; k += 1) {
                var y = (k - 1) * Math.max(2, r * 0.022);
                var len = r * 0.062;
                ctx.beginPath();
                if (TRIGRAMS[i][k]) {
                    ctx.moveTo(-len / 2, y);
                    ctx.lineTo(len / 2, y);
                } else {
                    ctx.moveTo(-len / 2, y);
                    ctx.lineTo(-len * 0.09, y);
                    ctx.moveTo(len * 0.09, y);
                    ctx.lineTo(len / 2, y);
                }
                ctx.strokeStyle = warm(0.22);
                ctx.lineWidth = 1;
                ctx.stroke();
            }
            ctx.restore();
        }

        /* 放射细线：从内环到外环，交代方位 */
        for (i = 0; i < 12; i += 1) {
            var c = (i / 12) * Math.PI * 2;
            ctx.beginPath();
            ctx.moveTo(Math.cos(c) * r * 0.24, Math.sin(c) * r * 0.24);
            ctx.lineTo(Math.cos(c) * r * 0.86, Math.sin(c) * r * 0.86);
            ctx.strokeStyle = warm(0.045);
            ctx.stroke();
        }

        /* 河图点阵：取代原来的五角星 */
        drawHetu(r, time);

        ctx.restore();
    }

    /* 右图：靛青星轨 */
    function drawCool(geo, time) {
        var r = geo.r;
        var i;

        ctx.save();
        ctx.translate(geo.x, geo.y);

        /* 十字基准线 */
        ctx.beginPath();
        ctx.moveTo(-r, 0);
        ctx.lineTo(r, 0);
        ctx.moveTo(0, -r);
        ctx.lineTo(0, r);
        ctx.strokeStyle = cool(0.07);
        ctx.lineWidth = 1;
        ctx.stroke();

        /* 同心圆 */
        ring(r, cool(0.26), 1);
        ring(r * 0.78, cool(0.14), 1);
        ring(r * 0.56, cool(0.1), 1);
        ring(r * 0.32, cool(0.12), 1);

        /* 交叉椭圆轨道：两条斜的，构成「双盘」的错位感 */
        ctx.save();
        ctx.rotate(0.62);
        ctx.beginPath();
        ctx.ellipse(0, 0, r * 0.94, r * 0.5, 0, 0, Math.PI * 2);
        ctx.strokeStyle = cool(0.2);
        ctx.stroke();
        ctx.restore();

        ctx.save();
        ctx.rotate(-0.62);
        ctx.beginPath();
        ctx.ellipse(0, 0, r * 0.78, r * 0.36, 0, 0, Math.PI * 2);
        ctx.strokeStyle = cool(0.1);
        ctx.stroke();
        ctx.restore();

        /* 中心核：两层环加一点实心 */
        ring(r * 0.1, cool(0.3), 1);
        ring(r * 0.05, cool(0.2), 1);
        ctx.beginPath();
        ctx.arc(0, 0, Math.max(1.4, r * 0.018), 0, Math.PI * 2);
        ctx.fillStyle = cool(0.5);
        ctx.fill();

        /* 行星：沿轨道走，带环的两颗画一圈扁环 */
        for (i = 0; i < PLANETS.length; i += 1) {
            var p = PLANETS[i];
            var ang = p.phase + time * p.speed * speed;
            var lx = Math.cos(ang) * r * p.a;
            var ly = Math.sin(ang) * r * p.b;
            var px = lx * Math.cos(p.rot) - ly * Math.sin(p.rot);
            var py = lx * Math.sin(p.rot) + ly * Math.cos(p.rot);

            ctx.beginPath();
            ctx.arc(px, py, p.size * 2.2, 0, Math.PI * 2);
            ctx.fillStyle = cool(0.05);
            ctx.fill();

            ctx.beginPath();
            ctx.arc(px, py, p.size, 0, Math.PI * 2);
            ctx.strokeStyle = cool(0.5);
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(px, py, p.size * 0.4, 0, Math.PI * 2);
            ctx.fillStyle = cool(0.45);
            ctx.fill();

            if (p.ring) {
                ctx.save();
                ctx.translate(px, py);
                ctx.rotate(0.5);
                ctx.beginPath();
                ctx.ellipse(0, 0, p.size * 3, p.size * 1.1, 0, 0, Math.PI * 2);
                ctx.strokeStyle = cool(0.3);
                ctx.stroke();
                ctx.restore();
            }

            /* 轨道上的细刻度，暗示「位置」而不是随便飘 */
            var tickAng = ang + Math.PI / 2;
            ctx.beginPath();
            ctx.moveTo(px + Math.cos(tickAng) * 4, py + Math.sin(tickAng) * 4);
            ctx.lineTo(px + Math.cos(tickAng) * 8, py + Math.sin(tickAng) * 8);
            ctx.strokeStyle = cool(0.12);
            ctx.stroke();
        }

        ctx.restore();
    }

    /* 合参弧线：两图之间一条很淡的曲线，中点挂一枚交汇环 */
    function drawLink(time) {
        var x0 = warmGeo.x + warmGeo.r * 0.72;
        var y0 = warmGeo.y + warmGeo.r * 0.5;
        var x1 = coolGeo.x - coolGeo.r * 0.78;
        var y1 = coolGeo.y - coolGeo.r * 0.42;
        var cx = (x0 + x1) / 2 + 24;
        var cy = (y0 + y1) / 2 - 34;

        var grad = ctx.createLinearGradient(x0, y0, x1, y1);
        grad.addColorStop(0, warm(0.16));
        grad.addColorStop(0.5, 'rgba(120, 106, 96, 0.12)');
        grad.addColorStop(1, cool(0.16));

        ctx.beginPath();
        ctx.moveTo(x0, y0);
        ctx.quadraticCurveTo(cx, cy, x1, y1);
        ctx.strokeStyle = grad;
        ctx.lineWidth = 1;
        ctx.stroke();

        /* 中点：一枚小环，呼吸式放大 */
        var mx = 0.25 * x0 + 0.5 * cx + 0.25 * x1;
        var my = 0.25 * y0 + 0.5 * cy + 0.25 * y1;
        var pulse = 0.5 + Math.sin(time * 0.0011 * speed) * 0.5;
        ctx.beginPath();
        ctx.arc(mx, my, 3.4 + pulse * 1.6, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(128, 112, 100, ' + (0.16 + pulse * 0.16).toFixed(3) + ')';
        ctx.stroke();
        ctx.beginPath();
        ctx.arc(mx, my, 1, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(128, 112, 100, 0.3)';
        ctx.fill();
    }

    function draw(time) {
        now = time;
        ctx.clearRect(0, 0, width, height);
        if (!width || !height) return;

        ctx.globalAlpha = opacity;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        drawWarm(warmGeo, time);
        drawCool(coolGeo, time);
        drawLink(time);
        ctx.globalAlpha = 1;
    }

    function loop(time) {
        if (!running) return;
        if (!startTime) startTime = time;
        draw(time - startTime);
        frame = requestAnimationFrame(loop);
    }

    function start() {
        if (running) return;
        running = true;
        frame = requestAnimationFrame(loop);
    }

    function stop() {
        running = false;
        if (frame) cancelAnimationFrame(frame);
        frame = 0;
    }

    function applyMotionPreference() {
        if (reduced && reduced.matches) {
            stop();
            draw(7000 * speed);
        } else {
            start();
        }
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) stop();
        else applyMotionPreference();
    });

    if (window.ResizeObserver) {
        new ResizeObserver(function () {
            resize();
        }).observe(layer);
    } else {
        window.addEventListener('resize', resize);
    }

    if (window.MutationObserver) {
        new MutationObserver(function () {
            draw(now);
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    }

    if (reduced && reduced.addEventListener) {
        reduced.addEventListener('change', applyMotionPreference);
    }

    resize();
    applyMotionPreference();
})();
