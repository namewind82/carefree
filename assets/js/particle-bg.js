/* 粒子背景：无数细点缓慢游走，靠近光标时向它汇聚、彼此轻轻连线 */
(function () {
    'use strict';

    var host = document.querySelector('[data-orbit-bg]');
    if (!host) {
        return;
    }

    var canvas = host.querySelector('canvas');
    if (!canvas) {
        canvas = document.createElement('canvas');
        host.appendChild(canvas);
    }

    var ctx = canvas.getContext('2d');
    var box = host;

    var config = window.sleekOrbitConfig || {};
    var opacity = typeof config.opacity === 'number' ? Math.min(1, Math.max(0, config.opacity)) : 0.5;
    var speed = typeof config.speed === 'number' ? Math.min(3, Math.max(0.2, config.speed)) : 1;

    var width = 0;
    var height = 0;
    var dpr = 1;
    var parts = [];
    var pointer = { tx: 0, ty: 0, cx: 0, cy: 0, x: -9999, y: -9999, active: false };
    var pres = 0;
    var start = performance.now();
    var frame = 0;
    var running = false;
    var reduced = false;

    function isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function rnd(seed) {
        var s = Math.sin(seed * 127.1 + 311.7) * 43758.5453;
        return s - Math.floor(s);
    }

    /* 左暖右冷：朱砂与靛青各占一侧，中间自然过渡 */
    function ink(x, alpha) {
        var t = Math.min(1, Math.max(0, x / Math.max(1, width)));
        var dark = isDark();
        var warm = dark ? [226, 150, 112] : [176, 96, 62];
        var cool = dark ? [146, 182, 214] : [74, 116, 158];
        var r = Math.round(warm[0] + (cool[0] - warm[0]) * t);
        var g = Math.round(warm[1] + (cool[1] - warm[1]) * t);
        var b = Math.round(warm[2] + (cool[2] - warm[2]) * t);
        return 'rgba(' + r + ',' + g + ',' + b + ',' + Math.max(0, alpha).toFixed(3) + ')';
    }

    function build() {
        var count = Math.round((width * height) / 9500);
        var i;
        count = Math.max(70, Math.min(240, count));
        parts = [];
        for (i = 0; i < count; i += 1) {
            parts.push({
                x: rnd(i + 3) * width,
                y: rnd(i + 11) * height,
                vx: (rnd(i + 17) - 0.5) * 0.22,
                vy: (rnd(i + 23) - 0.5) * 0.22,
                r: 0.8 + rnd(i + 29) * 1.5,
                a: 0.22 + rnd(i + 31) * 0.42,
                glow: rnd(i + 37) > 0.9,
                phase: rnd(i + 41) * Math.PI * 2,
                wob: 0.4 + rnd(i + 43) * 1.2
            });
        }
    }

    function step(p, t) {
        /* 常态漂移：极小幅度，靠相位错开，看起来像浮尘 */
        p.vx += Math.sin(t * 0.00013 * p.wob + p.phase) * 0.004;
        p.vy += Math.cos(t * 0.00011 * p.wob + p.phase) * 0.004;

        if (pointer.active && pres > 0.01) {
            var dx = pointer.x - p.x;
            var dy = pointer.y - p.y;
            var d = Math.sqrt(dx * dx + dy * dy) || 1;
            if (d < 300) {
                var pull = (1 - d / 300) * 0.055 * pres;
                p.vx += (dx / d) * pull;
                p.vy += (dy / d) * pull;
            }
            if (d < 62) {
                var push = (1 - d / 62) * 0.09 * pres;
                p.vx -= (dx / d) * push;
                p.vy -= (dy / d) * push;
            }
        } else {
            /* 指针不在：轻微回到画布中部，散开 */
            p.vx += (width / 2 - p.x) * 0.0000006;
            p.vy += (height / 2 - p.y) * 0.0000006;
        }

        p.vx *= 0.978;
        p.vy *= 0.978;

        var sp = Math.sqrt(p.vx * p.vx + p.vy * p.vy);
        if (sp > 1.1) {
            p.vx = (p.vx / sp) * 1.1;
            p.vy = (p.vy / sp) * 1.1;
        }

        p.x += p.vx * speed;
        p.y += p.vy * speed;

        if (p.x < -24) {
            p.x = width + 24;
        } else if (p.x > width + 24) {
            p.x = -24;
        }
        if (p.y < -24) {
            p.y = height + 24;
        } else if (p.y > height + 24) {
            p.y = -24;
        }
    }

    function paint(now, still) {
        var t = (now - start) * speed;
        var dark = isDark();
        var i;
        var j;

        ctx.clearRect(0, 0, width, height);

        if (still) {
            pres = pointer.active ? 1 : 0;
        } else {
            pres += ((pointer.active ? 1 : 0) - pres) * 0.05;
            if (pres < 0.002) {
                pres = 0;
            }
            for (i = 0; i < parts.length; i += 1) {
                step(parts[i], t);
            }
        }

        /* 光标附近的粒子之间牵几根很淡的线，聚成一小团星群 */
        if (pres > 0.02) {
            ctx.lineWidth = 0.5;
            for (i = 0; i < parts.length; i += 1) {
                var a = parts[i];
                if (Math.hypot(a.x - pointer.x, a.y - pointer.y) > 210) {
                    continue;
                }
                for (j = i + 1; j < parts.length; j += 1) {
                    var b = parts[j];
                    if (Math.hypot(b.x - pointer.x, b.y - pointer.y) > 210) {
                        continue;
                    }
                    var dd = Math.hypot(a.x - b.x, a.y - b.y);
                    if (dd > 104) {
                        continue;
                    }
                    ctx.beginPath();
                    ctx.moveTo(a.x, a.y);
                    ctx.lineTo(b.x, b.y);
                    ctx.strokeStyle = ink((a.x + b.x) / 2, (1 - dd / 104) * 0.16 * pres * opacity);
                    ctx.stroke();
                }
            }
        }

        /* 粒子本体 */
        for (i = 0; i < parts.length; i += 1) {
            var p = parts[i];
            var near = 0;
            if (pointer.active) {
                near = Math.max(0, 1 - Math.hypot(p.x - pointer.x, p.y - pointer.y) / 240);
            }
            var alpha = p.a * (0.72 + 0.28 * Math.sin(t * 0.0012 + p.phase)) * (1 + near * 1.1) * opacity;
            var rad = p.r * (1 + near * 0.55);

            if (p.glow) {
                var tone = dark ? '226,150,112' : '176,96,62';
                var halo = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, rad * 5);
                halo.addColorStop(0, 'rgba(' + tone + ',' + (alpha * 0.2).toFixed(3) + ')');
                halo.addColorStop(1, 'rgba(' + tone + ',0)');
                ctx.fillStyle = halo;
                ctx.beginPath();
                ctx.arc(p.x, p.y, rad * 5, 0, Math.PI * 2);
                ctx.fill();
            }

            ctx.beginPath();
            ctx.arc(p.x, p.y, rad, 0, Math.PI * 2);
            ctx.fillStyle = ink(p.x, alpha);
            ctx.fill();
        }

        /* 光标处一团极淡的光 */
        if (pointer.active) {
            var tone2 = dark ? '226,150,112' : '176,96,62';
            var g = ctx.createRadialGradient(pointer.x, pointer.y, 0, pointer.x, pointer.y, 150);
            g.addColorStop(0, 'rgba(' + tone2 + ',' + (0.045 * opacity).toFixed(3) + ')');
            g.addColorStop(1, 'rgba(' + tone2 + ',0)');
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(pointer.x, pointer.y, 150, 0, Math.PI * 2);
            ctx.fill();
        }

        /* 四周淡出，避免边缘堆点 */
        var fade = ctx.createRadialGradient(
            width / 2, height / 2, Math.min(width, height) * 0.3,
            width / 2, height / 2, Math.max(width, height) * 0.78
        );
        fade.addColorStop(0, 'rgba(0,0,0,1)');
        fade.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.globalCompositeOperation = 'destination-in';
        ctx.fillStyle = fade;
        ctx.fillRect(0, 0, width, height);
        ctx.globalCompositeOperation = 'source-over';
    }

    function resize() {
        width = Math.max(1, box.clientWidth || window.innerWidth);
        height = Math.max(1, box.clientHeight || window.innerHeight);
        dpr = Math.min(2, window.devicePixelRatio || 1);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        build();
        paint(performance.now(), true);
    }

    function loop(now) {
        frame = 0;
        if (document.hidden || reduced || !running) {
            return;
        }
        paint(now, false);
        frame = window.requestAnimationFrame(loop);
    }

    function kick() {
        if (frame || document.hidden || reduced) {
            return;
        }
        running = true;
        frame = window.requestAnimationFrame(loop);
    }

    function onMove(e) {
        pointer.x = e.clientX;
        pointer.y = e.clientY;
        pointer.tx = Math.min(1, Math.max(-1, (e.clientX / Math.max(1, width) - 0.5) * 2));
        pointer.ty = Math.min(1, Math.max(-1, (e.clientY / Math.max(1, height) - 0.5) * 2));
        pointer.active = true;
        kick();
    }

    function onLeave() {
        pointer.tx = 0;
        pointer.ty = 0;
        pointer.active = false;
    }

    document.addEventListener('pointermove', onMove, { passive: true });
    document.documentElement.addEventListener('pointerleave', onLeave);
    document.addEventListener('mouseleave', onLeave);

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            if (frame) {
                window.cancelAnimationFrame(frame);
                frame = 0;
            }
        } else {
            kick();
        }
    });

    if (window.matchMedia) {
        var mq = window.matchMedia('(prefers-reduced-motion: reduce)');
        reduced = mq.matches;
        var onMq = function (e) {
            reduced = e.matches;
            if (reduced) {
                if (frame) {
                    window.cancelAnimationFrame(frame);
                    frame = 0;
                }
                paint(performance.now(), true);
            } else {
                kick();
            }
        };
        if (mq.addEventListener) {
            mq.addEventListener('change', onMq);
        } else if (mq.addListener) {
            mq.addListener(onMq);
        }
    }

    if (window.ResizeObserver) {
        new ResizeObserver(function () {
            resize();
        }).observe(box);
    } else {
        window.addEventListener('resize', resize);
    }

    new MutationObserver(function () {
        paint(performance.now(), true);
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    resize();
    paint(performance.now(), true);
    kick();
}());
