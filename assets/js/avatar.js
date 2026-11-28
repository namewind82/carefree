/*!
 * Carefree squishy avatar
 * A tiny shared canvas renderer for the site status face.
 *
 * One requestAnimationFrame loop drives every avatar on the page.
 * Each face owns its eyes, blink timer and squash spring; the body and
 * its darker folded layer are drawn from the same deformed path.
 */
(function () {
    'use strict';

    var TAU = Math.PI * 2;

    var MOODS = [
        { key: 'calm', label: '平静' },
        { key: 'happy', label: '开心' },
        { key: 'curious', label: '好奇' },
        { key: 'sleepy', label: '困倦' },
        { key: 'focused', label: '专注' },
        { key: 'surprised', label: '惊讶' },
        { key: 'sad', label: '难过' },
        { key: 'angry', label: '生气' },
        { key: 'thinking', label: '思考' }
    ];

    var MOOD_MAP = {};
    MOODS.forEach(function (mood) { MOOD_MAP[mood.key] = mood; });

    var ICON_MOOD = {
        leaf: 'calm',
        smile: 'happy',
        sun: 'happy',
        sparkles: 'happy',
        'party-popper': 'happy',
        bot: 'curious',
        brain: 'thinking',
        pencil: 'thinking',
        hourglass: 'sleepy',
        'battery-low': 'sleepy',
        moon: 'sleepy',
        'cloud-rain': 'sad',
        bomb: 'surprised',
        fish: 'calm',
        zap: 'happy',
        'brick-wall': 'focused',
        'book-open': 'focused',
        'briefcase-business': 'focused',
        plane: 'happy',
        house: 'happy'
    };

    var FACE = {
        calm:      { eye: 'open',   brow: 0,     mouth: 'soft',  blush: false },
        happy:     { eye: 'happy',  brow: 1,     mouth: 'smile', blush: true },
        curious:   { eye: 'wide',   brow: 'one', mouth: 'smallO', blush: false },
        sleepy:    { eye: 'closed', brow: -1,    mouth: 'flat',  blush: false },
        focused:   { eye: 'narrow', brow: -2,    mouth: 'flat',  blush: false },
        surprised: { eye: 'wide',   brow: 2,     mouth: 'O',     blush: false },
        sad:       { eye: 'sad',    brow: 'sad', mouth: 'frown', blush: false },
        angry:     { eye: 'angry',  brow: -2,    mouth: 'frown', blush: false },
        thinking:  { eye: 'open',   brow: 'one', mouth: 'wave',  blush: false }
    };

    var INK = '#11142b';

    function clamp(value, min, max) {
        return value < min ? min : (value > max ? max : value);
    }

    function easeOut(value) {
        return 1 - Math.pow(1 - value, 3);
    }

    function moodFromIcon(icon) {
        var name = String(icon || '');

        if (MOOD_MAP[name]) {
            return name;
        }

        if (name.indexOf('mood-') === 0) {
            var key = name.slice(5);
            return MOOD_MAP[key] ? key : 'calm';
        }

        return ICON_MOOD[name] || 'calm';
    }

    function moodLabel(key) {
        return MOOD_MAP[key] ? MOOD_MAP[key].label : '平静';
    }

    /* ------------------------------------------------------------------ *
     * Geometry
     * ------------------------------------------------------------------ */

    function blobPath(ctx, rx, ry, time, phase, wobble) {
        var steps = 56;
        var i;
        var angle;
        var c;
        var s;
        var wave;
        var px;
        var py;
        var exp = 0.645; // 2 / 3.1, a soft superellipse
        var amp = wobble === false ? 0 : 1;

        ctx.beginPath();

        for (i = 0; i <= steps; i += 1) {
            angle = i / steps * TAU;
            c = Math.cos(angle);
            s = Math.sin(angle);
            wave = 1 +
                Math.sin(angle * 3 + time * 0.7 + phase) * 0.016 * amp +
                Math.sin(angle * 5 - time * 0.5 + phase * 1.7) * 0.009 * amp;

            px = (c < 0 ? -1 : 1) * Math.pow(Math.abs(c), exp) * rx * wave;
            py = (s < 0 ? -1 : 1) * Math.pow(Math.abs(s), exp) * ry * wave;

            if (i === 0) {
                ctx.moveTo(px, py);
            } else {
                ctx.lineTo(px, py);
            }
        }

        ctx.closePath();
    }

    function roundedRect(ctx, x, y, w, h, r) {
        var radius = Math.min(r, w / 2, h / 2);

        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.lineTo(x + w - radius, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
        ctx.lineTo(x + w, y + h - radius);
        ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
        ctx.lineTo(x + radius, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
        ctx.lineTo(x, y + radius);
        ctx.quadraticCurveTo(x, y, x + radius, y);
        ctx.closePath();
    }

    /* ------------------------------------------------------------------ *
     * Face
     * ------------------------------------------------------------------ */

    function drawEye(ctx, x, y, r, kind, blink, side) {
        var squash = 1 - blink * 0.94;

        ctx.save();
        ctx.translate(x, y);

        if (kind === 'happy') {
            ctx.strokeStyle = INK;
            ctx.lineWidth = r * 0.42;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.arc(0, r * 0.18, r * 0.92, Math.PI * 1.14, Math.PI * 1.86);
            ctx.stroke();
            ctx.restore();
            return;
        }

        if (kind === 'closed') {
            ctx.strokeStyle = INK;
            ctx.lineWidth = r * 0.34;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(-r * 0.82, 0);
            ctx.quadraticCurveTo(0, r * 0.22, r * 0.82, 0);
            ctx.stroke();
            ctx.restore();
            return;
        }

        if (blink > 0.72) {
            ctx.strokeStyle = INK;
            ctx.lineWidth = r * 0.32;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(-r * 0.72, 0);
            ctx.lineTo(r * 0.72, 0);
            ctx.stroke();
            ctx.restore();
            return;
        }

        ctx.scale(1, squash);

        if (kind === 'narrow') {
            ctx.rotate(side * 0.22);
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 1.02, r * 0.42, 0, 0, TAU);
            ctx.fillStyle = INK;
            ctx.fill();
        } else if (kind === 'angry') {
            ctx.rotate(side * 0.34);
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 0.98, r * 0.58, 0, 0, TAU);
            ctx.fillStyle = INK;
            ctx.fill();
        } else if (kind === 'sad') {
            ctx.rotate(side * -0.18);
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 0.9, r * 0.98, 0, 0, TAU);
            ctx.fillStyle = INK;
            ctx.fill();
        } else if (kind === 'wide') {
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 1.02, r * 1.16, 0, 0, TAU);
            ctx.fillStyle = INK;
            ctx.fill();
        } else {
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 0.9, r * 1.04, 0, 0, TAU);
            ctx.fillStyle = INK;
            ctx.fill();
        }

        /* The catchlight is the one detail that makes the face feel alive. */
        if (r > 3.2) {
            ctx.beginPath();
            ctx.ellipse(r * 0.26, -r * 0.3, r * 0.2, r * 0.2, 0, 0, TAU);
            ctx.fillStyle = 'rgba(255, 255, 255, 0.86)';
            ctx.fill();
        }

        ctx.restore();
    }

    function drawBrow(ctx, x, y, length, angle, width) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(angle);
        ctx.strokeStyle = INK;
        ctx.lineWidth = width;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(-length / 2, 0);
        ctx.quadraticCurveTo(0, -length * 0.08, length / 2, 0);
        ctx.stroke();
        ctx.restore();
    }

    function drawMouth(ctx, y, s, kind) {
        var w = s * 0.09;
        var h = s * 0.042;

        ctx.save();
        ctx.translate(0, y);

        if (kind === 'smile' || kind === 'excited') {
            if (kind === 'excited') {
                ctx.beginPath();
                ctx.moveTo(-w, 0);
                ctx.quadraticCurveTo(-w * 0.35, h * 2.1, 0, h * 2.1);
                ctx.quadraticCurveTo(w * 0.35, h * 2.1, w, 0);
                ctx.quadraticCurveTo(0, h * 0.7, -w, 0);
                ctx.closePath();
                ctx.fillStyle = INK;
                ctx.fill();

                ctx.beginPath();
                ctx.ellipse(0, h * 1.45, w * 0.38, h * 0.62, 0, 0, TAU);
                ctx.fillStyle = '#f07a96';
                ctx.fill();
            } else {
                ctx.strokeStyle = INK;
                ctx.lineWidth = s * 0.022;
                ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.arc(0, -h * 0.4, w * 1.25, Math.PI * 0.16, Math.PI * 0.84);
                ctx.stroke();
            }
        } else if (kind === 'soft') {
            ctx.beginPath();
            ctx.ellipse(0, h * 0.15, w * 0.72, h * 1.0, 0, 0, TAU);
            ctx.fillStyle = INK;
            ctx.fill();
        } else if (kind === 'O' || kind === 'smallO') {
            var rx = kind === 'O' ? w * 0.62 : w * 0.46;
            var ry = kind === 'O' ? h * 1.15 : h * 0.82;
            ctx.beginPath();
            ctx.ellipse(0, h * 0.2, rx, ry, 0, 0, TAU);
            ctx.fillStyle = INK;
            ctx.fill();
        } else if (kind === 'frown') {
            ctx.strokeStyle = INK;
            ctx.lineWidth = s * 0.02;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.arc(0, h * 1.7, w * 1.05, Math.PI * 1.16, Math.PI * 1.84);
            ctx.stroke();
        } else if (kind === 'wave') {
            ctx.strokeStyle = INK;
            ctx.lineWidth = s * 0.018;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(-w, 0);
            ctx.bezierCurveTo(-w * 0.5, -h * 1.1, 0, h * 0.9, w * 0.35, -h * 0.1);
            ctx.stroke();
        } else {
            ctx.strokeStyle = INK;
            ctx.lineWidth = s * 0.02;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(-w * 0.8, 0);
            ctx.lineTo(w * 0.8, 0);
            ctx.stroke();
        }

        ctx.restore();
    }

    function drawFace(ctx, s, item, compact) {
        var config = FACE[item.mood] || FACE.calm;
        var eyeY = -s * 0.032;
        var eyeX = s * 0.168;
        var eyeR = s * 0.068 * (s < 30 ? 1.16 : 1);
        var left = item.eyes[0];
        var right = item.eyes[1];
        var blinkLeft = left.blink;
        var blinkRight = right.blink;

        ctx.save();
        ctx.translate(0, s * 0.012);

        drawEye(ctx, -eyeX + left.x * s * 0.042, eyeY + left.y * s * 0.03, eyeR, config.eye, blinkLeft, -1);
        drawEye(ctx, eyeX + right.x * s * 0.042, eyeY + right.y * s * 0.03, eyeR, config.eye, blinkRight, 1);

        if (!compact) {
            var browY = eyeY - s * 0.08;
            var browLen = s * 0.082;
            var browW = s * 0.017;
            var base = 0.1;

            if (config.brow === 1) {
                drawBrow(ctx, -eyeX, browY - s * 0.012, browLen, -base, browW);
                drawBrow(ctx, eyeX, browY - s * 0.012, browLen, base, browW);
            } else if (config.brow === -1) {
                drawBrow(ctx, -eyeX, browY + s * 0.006, browLen, base * 0.6, browW);
                drawBrow(ctx, eyeX, browY + s * 0.006, browLen, -base * 0.6, browW);
            } else if (config.brow === 2) {
                drawBrow(ctx, -eyeX, browY - s * 0.01, browLen, -base * 0.4, browW);
                drawBrow(ctx, eyeX, browY - s * 0.01, browLen, base * 0.4, browW);
            } else if (config.brow === -2) {
                drawBrow(ctx, -eyeX, browY + s * 0.004, browLen, base * 1.1, browW);
                drawBrow(ctx, eyeX, browY + s * 0.004, browLen, -base * 1.1, browW);
            } else if (config.brow === 'one') {
                drawBrow(ctx, -eyeX, browY - s * 0.014, browLen, -base * 1.6, browW);
                drawBrow(ctx, eyeX, browY + s * 0.004, browLen, base * 0.2, browW);
            } else if (config.brow === 'sad') {
                drawBrow(ctx, -eyeX, browY - s * 0.002, browLen, base * 1.5, browW);
                drawBrow(ctx, eyeX, browY - s * 0.002, browLen, -base * 1.5, browW);
            } else {
                drawBrow(ctx, -eyeX, browY, browLen, -base * 0.25, browW);
                drawBrow(ctx, eyeX, browY, browLen, base * 0.25, browW);
            }
        }

        drawMouth(ctx, s * 0.135, s, config.mouth);

        if (config.blush && !compact) {
            ctx.beginPath();
            ctx.ellipse(-s * 0.245, s * 0.072, s * 0.042, s * 0.024, 0, 0, TAU);
            ctx.fillStyle = 'rgba(255, 118, 148, 0.2)';
            ctx.fill();
            ctx.beginPath();
            ctx.ellipse(s * 0.245, s * 0.072, s * 0.042, s * 0.024, 0, 0, TAU);
            ctx.fillStyle = 'rgba(255, 118, 148, 0.2)';
            ctx.fill();
        }

        ctx.restore();
    }

    /* ------------------------------------------------------------------ *
     * Avatar instance
     * ------------------------------------------------------------------ */

    function Avatar(canvas, options) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.options = options || {};
        this.mood = moodFromIcon(this.options.mood || 'calm');
        this.seed = typeof this.options.seed === 'number' ? this.options.seed : Math.random();
        this.phase = this.seed * TAU;
        this.followPointer = !!this.options.followPointer;
        this.pointer = { x: 0, y: 0 };
        this.w = 0;
        this.h = 0;
        this.dpr = 1;
        this.time = 0;
        this.wobbleTime = 0;
        this.breath = 0;
        this.squash = 0;
        this.squashV = 0;
        this.blinkScale = 1;
        this.visible = false;
        this.eyes = [
            this.makeEye(0.9, 2.2),
            this.makeEye(1.1, 3.1)
        ];
        this.resize();
    }

    Avatar.prototype.makeEye = function (speed, phaseOffset) {
        return {
            x: 0,
            y: 0,
            tx: 0,
            ty: 0,
            speed: speed,
            phase: phaseOffset,
            blink: 0,
            nextBlink: 1.4 + ((this.seed * 9.7 + phaseOffset * 3.1) % 4.2),
            blinking: false,
            blinkStart: 0
        };
    };

    Avatar.prototype.resize = function () {
        var rect = this.canvas.getBoundingClientRect();
        var w = rect.width || this.options.size || 0;
        var h = rect.height || this.options.size || 0;

        if (!w || !h) {
            return false;
        }

        var dpr = Math.min(window.devicePixelRatio || 1, 2);

        if (Math.round(w * dpr) !== this.canvas.width || Math.round(h * dpr) !== this.canvas.height) {
            this.canvas.width = Math.round(w * dpr);
            this.canvas.height = Math.round(h * dpr);
        }

        this.w = w;
        this.h = h;
        this.dpr = dpr;
        return true;
    };

    Avatar.prototype.setMood = function (mood) {
        var next = moodFromIcon(mood);

        if (next === this.mood) {
            return;
        }

        this.mood = next;
        this.squashV += 2.2;
    };

    Avatar.prototype.update = function (dt, now) {
        var i;
        var eye;
        var targetX;
        var targetY;
        var follow = this.followPointer ? this.pointer : null;
        var t = this.time;

        this.time += dt;
        this.wobbleTime += dt;

        /* A soft, separate breathing motion for the body. */
        this.breath = Math.sin(t * 1.15 + this.phase);

        /* Under-damped squash on a mood change. */
        this.squashV += (-this.squash * 64 - this.squashV * 9) * dt;
        this.squash += this.squashV * dt;
        this.squash = clamp(this.squash, -0.16, 0.2);

        for (i = 0; i < 2; i += 1) {
            eye = this.eyes[i];

            /* Each eye wanders on its own clock and eases at its own speed. */
            targetX = Math.sin(t * 0.63 + this.phase + eye.phase) * 0.48 +
                Math.sin(t * 1.63 + eye.phase * 1.7) * 0.14;
            targetY = Math.cos(t * 0.47 + this.phase + eye.phase * 1.3) * 0.3 +
                Math.sin(t * 1.21 + eye.phase) * 0.1;

            if (follow) {
                targetX = follow.x * 0.9 + targetX * 0.18;
                targetY = follow.y * 0.78 + targetY * 0.18;
            }

            eye.x += (targetX - eye.x) * Math.min(1, dt * eye.speed);
            eye.y += (targetY - eye.y) * Math.min(1, dt * eye.speed * 0.86);

            /* Independent blink timers. */
            if (!eye.blinking && t > eye.nextBlink) {
                eye.blinking = true;
                eye.blinkStart = t;
            }

            if (eye.blinking) {
                var progress = (t - eye.blinkStart) / 0.17;

                if (progress >= 1) {
                    eye.blinking = false;
                    eye.blink = 0;
                    eye.nextBlink = t + 2.2 + ((this.seed * 5.3 + eye.phase * 2.7) % 4.6);
                } else {
                    eye.blink = progress < 0.5
                        ? easeOut(progress * 2)
                        : easeOut((1 - progress) * 2);
                }
            }
        }
    };

    Avatar.prototype.draw = function () {
        var ctx = this.ctx;
        var w = this.w;
        var h = this.h;

        if (!ctx || !w || !h) {
            return;
        }

        var s = Math.min(w, h);
        var compact = s < 30;
        var cx = w / 2;
        var cy = h * 0.52;
        var rx = s * 0.43;
        var ry = s * 0.405;
        var breath = this.breath;
        var squash = this.squash;
        var sx = 1 + breath * 0.012 + squash * 0.065;
        var sy = 1 - breath * 0.012 - squash * 0.05;
        var tilt = Math.sin(this.time * 0.5 + this.phase) * 0.018;
        var bodyGrad;
        var foldGrad;
        var highlight;
        var shadow;

        ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
        ctx.clearRect(0, 0, w, h);

        /* Contact shadow: offset and soft, so the face sits on the surface. */
        if (!compact) {
            ctx.save();
            ctx.translate(cx, cy + ry * 0.96);
            ctx.scale(1, 0.28);
            shadow = ctx.createRadialGradient(0, 0, 0, 0, 0, rx * 1.15);
            shadow.addColorStop(0, 'rgba(18, 28, 78, 0.22)');
            shadow.addColorStop(1, 'rgba(18, 28, 78, 0)');
            ctx.fillStyle = shadow;
            ctx.beginPath();
            ctx.arc(0, 0, rx * 1.15, 0, TAU);
            ctx.fill();
            ctx.restore();
        }

        /* Folded back layer: same path, offset and darker. */
        ctx.save();
        ctx.translate(cx + s * 0.085, cy + s * 0.07);
        ctx.rotate(tilt);
        ctx.scale(sx * 0.975, sy * 0.975);
        foldGrad = ctx.createLinearGradient(-rx, -ry, rx, ry);
        foldGrad.addColorStop(0, '#3b56e0');
        foldGrad.addColorStop(1, '#263cba');
        ctx.fillStyle = foldGrad;
        blobPath(ctx, rx, ry, this.wobbleTime, this.phase, true);
        ctx.fill();
        ctx.restore();

        /* Body. */
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(tilt);
        ctx.scale(sx, sy);
        bodyGrad = ctx.createLinearGradient(-rx, -ry, rx, ry);
        bodyGrad.addColorStop(0, '#c6d9ff');
        bodyGrad.addColorStop(0.5, '#a5bdfb');
        bodyGrad.addColorStop(1, '#7f9cf0');
        ctx.fillStyle = bodyGrad;
        blobPath(ctx, rx, ry, this.wobbleTime, this.phase, true);
        ctx.fill();

        ctx.strokeStyle = 'rgba(38, 56, 150, 0.14)';
        ctx.lineWidth = Math.max(0.7, s * 0.007);
        ctx.stroke();

        /* Soft top-left sheen, clipped to the body. */
        ctx.save();
        ctx.clip();
        highlight = ctx.createRadialGradient(-rx * 0.42, -ry * 0.5, 0, -rx * 0.42, -ry * 0.5, rx * 1.15);
        highlight.addColorStop(0, 'rgba(255, 255, 255, 0.38)');
        highlight.addColorStop(0.5, 'rgba(255, 255, 255, 0.08)');
        highlight.addColorStop(1, 'rgba(255, 255, 255, 0)');
        ctx.fillStyle = highlight;
        ctx.fillRect(-rx * 1.2, -ry * 1.2, rx * 2.4, ry * 2.4);
        ctx.restore();

        drawFace(ctx, s, this, compact);

        ctx.restore();
    };

    /* ------------------------------------------------------------------ *
     * Shared renderer
     * ------------------------------------------------------------------ */

    function Renderer() {
        var self = this;

        this.items = [];
        this.raf = 0;
        this.last = 0;
        this.reduced = false;
        this.mq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
        this.io = 'IntersectionObserver' in window ? new IntersectionObserver(this.onIntersect.bind(this), {
            rootMargin: '100px'
        }) : null;

        if (this.mq) {
            this.reduced = this.mq.matches;

            if (this.mq.addEventListener) {
                this.mq.addEventListener('change', function (event) {
                    self.setReduced(event.matches);
                });
            } else if (this.mq.addListener) {
                this.mq.addListener(function (event) {
                    self.setReduced(event.matches);
                });
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                self.stop();
            } else {
                self.start();
            }
        });

        window.addEventListener('resize', function () {
            self.resizeAll();
        });
    }

    Renderer.prototype.create = function (canvas, options) {
        var item = new Avatar(canvas, options);

        if (item.followPointer) {
            var host = canvas.parentElement || canvas;

            host.addEventListener('pointermove', function (event) {
                var rect = canvas.getBoundingClientRect();

                if (!rect.width || !rect.height) {
                    return;
                }

                item.pointer.x = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
                item.pointer.y = ((event.clientY - rect.top) / rect.height - 0.5) * 2;
            });

            host.addEventListener('pointerleave', function () {
                item.pointer.x = 0;
                item.pointer.y = 0;
            });
        }

        this.items.push(item);

        if (this.io) {
            this.io.observe(canvas);
        } else {
            item.visible = true;
        }

        if (item.visible) {
            item.resize();

            if (this.reduced) {
                item.draw();
            } else {
                this.start();
            }
        }

        return item;
    };

    Renderer.prototype.attach = function (host) {
        if (!host) {
            return null;
        }

        var existing = host.querySelector('canvas.status-avatar-canvas');

        if (existing && existing.__carefreeAvatar) {
            return existing.__carefreeAvatar;
        }

        var icon = host.getAttribute('data-status-icon') || '';
        var canvas = document.createElement('canvas');
        canvas.className = 'status-avatar-canvas';
        canvas.setAttribute('aria-hidden', 'true');
        host.appendChild(canvas);
        host.classList.add('has-avatar');

        var item = this.create(canvas, {
            mood: moodFromIcon(icon),
            size: host.clientWidth || 20,
            compact: true
        });

        existing = canvas;
        existing.__carefreeAvatar = item;
        return item;
    };

    Renderer.prototype.attachAll = function (root) {
        var scope = root || document;
        var hosts = scope.querySelectorAll('[data-status-avatar]');
        var self = this;

        Array.prototype.forEach.call(hosts, function (host) {
            self.attach(host);
        });
    };

    Renderer.prototype.onIntersect = function (entries) {
        var i;

        for (i = 0; i < entries.length; i += 1) {
            var entry = entries[i];
            var item = null;
            var j;

            for (j = 0; j < this.items.length; j += 1) {
                if (this.items[j].canvas === entry.target) {
                    item = this.items[j];
                    break;
                }
            }

            if (!item) {
                continue;
            }

            item.visible = entry.isIntersecting;

            if (item.visible) {
                item.resize();

                if (this.reduced) {
                    item.draw();
                } else {
                    this.start();
                }
            }
        }
    };

    Renderer.prototype.resizeAll = function () {
        var i;

        for (i = 0; i < this.items.length; i += 1) {
            this.items[i].resize();
        }

        if (this.reduced) {
            this.drawOnce();
        }
    };

    Renderer.prototype.setReduced = function (value) {
        this.reduced = !!value;

        if (this.reduced) {
            this.stop();

            for (var i = 0; i < this.items.length; i += 1) {
                var item = this.items[i];
                item.breath = 0;
                item.squash = 0;
                item.squashV = 0;
                item.eyes.forEach(function (eye) {
                    eye.x = 0;
                    eye.y = 0;
                    eye.blink = 0;
                    eye.blinking = false;
                });
            }

            this.drawOnce();
        } else {
            this.start();
        }
    };

    Renderer.prototype.start = function () {
        if (this.raf || this.reduced || document.hidden) {
            return;
        }

        this.last = 0;
        this.raf = window.requestAnimationFrame(this.tick.bind(this));
    };

    Renderer.prototype.stop = function () {
        if (this.raf) {
            window.cancelAnimationFrame(this.raf);
            this.raf = 0;
        }
    };

    Renderer.prototype.tick = function (now) {
        this.raf = 0;

        if (this.reduced || document.hidden) {
            return;
        }

        var dt = this.last ? Math.min(0.05, (now - this.last) / 1000) : 0.016;
        this.last = now;

        var visible = 0;
        var alive = [];
        var i;

        for (i = 0; i < this.items.length; i += 1) {
            var item = this.items[i];

            if (!item.canvas.isConnected) {
                if (this.io) {
                    this.io.unobserve(item.canvas);
                }
                continue;
            }

            alive.push(item);

            if (!item.visible) {
                continue;
            }

            visible += 1;
            item.update(dt, now);
            item.draw();
        }

        this.items = alive;

        if (visible > 0) {
            this.raf = window.requestAnimationFrame(this.tick.bind(this));
        }
    };

    Renderer.prototype.drawOnce = function () {
        var i;

        for (i = 0; i < this.items.length; i += 1) {
            if (this.items[i].visible) {
                this.items[i].draw();
            }
        }
    };

    Renderer.prototype.refresh = function () {
        this.resizeAll();

        if (this.reduced) {
            this.drawOnce();
        } else {
            this.start();
        }
    };

    var renderer = new Renderer();

    window.CarefreeAvatar = {
        create: function (canvas, options) {
            return renderer.create(canvas, options);
        },
        attach: function (host) {
            return renderer.attach(host);
        },
        attachAll: function (root) {
            return renderer.attachAll(root);
        },
        refresh: function () {
            return renderer.refresh();
        },
        moodFromIcon: moodFromIcon,
        moodLabel: moodLabel,
        moods: MOODS.map(function (mood) { return mood.key; }),
        labels: MOODS.map(function (mood) { return mood.label; }),
        isReduced: function () {
            return renderer.reduced;
        }
    };

    function boot() {
        renderer.attachAll(document);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.addEventListener('load', boot);

    document.addEventListener('sleek:pjax', function () {
        renderer.attachAll(document);
        renderer.refresh();
    });
}());
