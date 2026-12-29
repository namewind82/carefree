/* 鼠标流体线描背景：细线随指针错动，不抢正文 */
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
    var lines = [];
    var dust = [];
    var conv = [];
    var pres = 0;
    var pointer = { tx: 0, ty: 0, cx: 0, cy: 0, x: -9999, y: -9999, active: false };
    var start = performance.now();
    var frame = 0;
    var running = false;
    var reduced = false;

    function isDark() {
        return document.documentElement.classList.contains('dark');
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

    function rnd(seed) {
        var s = Math.sin(seed * 127.1 + 311.7) * 43758.5453;
        return s - Math.floor(s);
    }

    function build() {
        var count = Math.max(28, Math.min(96, Math.round(width / 16)));
        var i;
        lines = [];
        for (i = 0; i < count; i += 1) {
            lines.push({
                y: (i + 0.5) / count * height + (rnd(i + 1) - 0.5) * (height / count),
                amp: 6 + rnd(i + 7) * 26,
                freq: 0.0016 + rnd(i + 13) * 0.0028,
                phase: rnd(i + 19) * Math.PI * 2,
                drift: (0.15 + rnd(i + 23) * 0.5) * (rnd(i + 29) > 0.5 ? 1 : -1),
                alpha: 0.09 + rnd(i + 31) * 0.13,
                weight: rnd(i + 37) > 0.82 ? 1 : 0.62
            });
        }

        dust = [];
        for (i = 0; i < 60; i += 1) {
            dust.push({
                x: rnd(i + 101) * width,
                y: rnd(i + 137) * height,
                r: 0.5 + rnd(i + 149) * 1.3,
                a: 0.04 + rnd(i + 157) * 0.1,
                vy: -(0.04 + rnd(i + 163) * 0.16),
                vx: (rnd(i + 167) - 0.5) * 0.08
            });
        }

        buildConv();
    }

    function buildConv() {
        var n = 26;
        var i;
        conv = [];
        for (i = 0; i < n; i += 1) {
            conv.push({
                skew: (rnd(i + 211) - 0.5) * 0.42,
                inner: 34 + rnd(i + 223) * 76,
                len: 210 + rnd(i + 227) * 520,
                bend: (rnd(i + 233) - 0.5) * 0.9,
                phase: rnd(i + 241),
                weight: 0.45 + rnd(i + 251) * 0.55,
                alpha: 0.07 + rnd(i + 257) * 0.09,
                pace: 0.45 + rnd(i + 263) * 0.9
            });
        }
    }

    /* 收束层：一圈细线自四周向光标汇拢，线尾一点淡光顺着走 */
    function drawConverge(now, t) {
        var cx = pointer.x;
        var cy = pointer.y;
        var dark = isDark();
        var warm = dark ? '226,150,112' : '176,96,62';
        var n = conv.length;
        var turn = t * 0.000018;
        var i;

        ctx.save();
        ctx.lineCap = 'round';
        for (i = 0; i < n; i += 1) {
            var cv = conv[i];
            var ang = turn + (i / n) * Math.PI * 2 + cv.skew;
            var ca = Math.cos(ang);
            var sa = Math.sin(ang);
            var ex = cx + ca * cv.inner;
            var ey = cy + sa * cv.inner;
            var far = cv.inner + cv.len;
            var sx = cx + ca * far;
            var sy = cy + sa * far;
            var mx = (ex + sx) / 2 - sa * cv.bend * cv.len * 0.16;
            var my = (ey + sy) / 2 + ca * cv.bend * cv.len * 0.16;
            var a = cv.alpha * pres * opacity;

            var g = ctx.createLinearGradient(ex, ey, sx, sy);
            g.addColorStop(0, 'rgba(' + warm + ',' + a.toFixed(3) + ')');
            g.addColorStop(0.45, 'rgba(' + warm + ',' + (a * 0.42).toFixed(3) + ')');
            g.addColorStop(1, 'rgba(' + warm + ',0)');
            ctx.beginPath();
            ctx.moveTo(ex, ey);
            ctx.quadraticCurveTo(mx, my, sx, sy);
            ctx.strokeStyle = g;
            ctx.lineWidth = cv.weight;
            ctx.stroke();

            /* 沿线往光标走的光点 */
            var k = (t * 0.00003 * cv.pace + cv.phase) % 1;
            var u = 1 - k;
            var px = u * u * ex + 2 * u * k * mx + k * k * sx;
            var py = u * u * ey + 2 * u * k * my + k * k * sy;
            ctx.beginPath();
            ctx.arc(px, py, 0.85, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(' + warm + ',' + (a * (0.4 + k * 1.9)).toFixed(3) + ')';
            ctx.fill();
        }
        ctx.restore();
    }

    function waveY(line, x, t) {
        return line.y +
            Math.sin(x * line.freq + line.phase + t * line.drift * 0.00035) * line.amp +
            Math.sin(x * line.freq * 2.3 - line.phase + t * line.drift * 0.00022) * line.amp * 0.35;
    }

    function paint(now, still) {
        var t = (now - start) * speed;
        var dark = isDark();
        var i;
        var x;
        var step;

        ctx.clearRect(0, 0, width, height);

        if (still) {
            pointer.cx = pointer.tx;
            pointer.cy = pointer.ty;
        } else {
            pointer.cx += (pointer.tx - pointer.cx) * 0.045;
            pointer.cy += (pointer.ty - pointer.cy) * 0.045;
        }

        pres += ((pointer.active ? 1 : 0) - pres) * 0.06;
        if (pres < 0.002) {
            pres = 0;
        }

        var ox = pointer.cx * 17;
        var oy = pointer.cy * 13;

        ctx.save();
        ctx.translate(ox, oy);
        ctx.lineCap = 'round';

        step = Math.max(26, width / 46);
        for (i = 0; i < lines.length; i += 1) {
            var ln = lines[i];
            var boost = 0;
            if (pointer.active) {
                var mid = waveY(ln, pointer.x - ox, t);
                boost = Math.max(0, 1 - Math.abs(mid - (pointer.y - oy)) / 210);
            }
            ctx.beginPath();
            for (x = -40; x <= width + 40; x += step) {
                var yy = waveY(ln, x, t);
                if (pointer.active) {
                    var dist = Math.abs(yy - (pointer.y - oy));
                    if (dist < 210) {
                        yy -= (yy - (pointer.y - oy)) * 0.34 * (1 - dist / 210);
                    }
                }
                if (x === -40) {
                    ctx.moveTo(x, yy);
                } else {
                    ctx.lineTo(x, yy);
                }
            }
            ctx.strokeStyle = ink(width * 0.5, ln.alpha * (1 + boost * 2.2) * opacity * (dark ? 1.15 : 1));
            ctx.lineWidth = ln.weight + boost * 0.45;
            ctx.stroke();
        }
        ctx.restore();

        /* 收束层：向光标汇拢的那一层 */
        if (pres > 0.01) {
            drawConverge(now, t);
        }

        /* 浮尘：极慢上浮，随指针轻微错位 */
        for (i = 0; i < dust.length; i += 1) {
            var p = dust[i];
            if (!still) {
                p.y += p.vy * speed;
                p.x += p.vx * speed;
                if (p.y < -6) {
                    p.y = height + 6;
                    p.x = rnd(i + now * 0.001) * width;
                }
            }
            ctx.beginPath();
            ctx.arc(p.x + ox * 0.6, p.y + oy * 0.5, p.r, 0, Math.PI * 2);
            ctx.fillStyle = ink(p.x, p.a * opacity);
            ctx.fill();
        }

        /* 指针处一团极淡的呼吸光，提示「它跟着你走」 */
        if (pointer.active) {
            var g = ctx.createRadialGradient(pointer.x, pointer.y, 0, pointer.x, pointer.y, 170);
            var halo = dark ? '226,150,112' : '176,96,62';
            g.addColorStop(0, 'rgba(' + halo + ',' + (0.05 * opacity).toFixed(3) + ')');
            g.addColorStop(1, 'rgba(' + halo + ',0)');
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(pointer.x, pointer.y, 170, 0, Math.PI * 2);
            ctx.fill();
        }

        /* 四周淡出，避免边缘出现硬线 */
        var fade = ctx.createRadialGradient(
            width / 2, height / 2, Math.min(width, height) * 0.32,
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
