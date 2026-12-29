(function () {
    'use strict';

    var TAU = Math.PI * 2;
    var MOODS = ['calm', 'happy', 'curious', 'sleepy', 'focused', 'surprised', 'sad', 'angry', 'thinking'];
    var MOOD_LABELS = {
        calm: '平静',
        happy: '开心',
        curious: '好奇',
        sleepy: '困倦',
        focused: '专注',
        surprised: '惊讶',
        sad: '难过',
        angry: '生气',
        thinking: '思考'
    };

    /* 快捷状态 → 机器人表情 + 小动作 */
    var ICON_VARIANT = {
        leaf: { mood: 'calm', fx: 'leaf' },
        smile: { mood: 'happy', fx: 'none' },
        bomb: { mood: 'surprised', fx: 'burst' },
        fish: { mood: 'calm', fx: 'bubbles' },
        sun: { mood: 'happy', fx: 'rays' },
        'battery-low': { mood: 'sleepy', fx: 'lowbatt' },
        hourglass: { mood: 'sleepy', fx: 'hourglass' },
        zap: { mood: 'happy', fx: 'bolt' },
        'cloud-rain': { mood: 'sad', fx: 'rain' },
        brain: { mood: 'thinking', fx: 'dots' },
        sparkles: { mood: 'happy', fx: 'sparkles' },
        bot: { mood: 'curious', fx: 'scan' },
        'brick-wall': { mood: 'focused', fx: 'bricks' },
        'book-open': { mood: 'focused', fx: 'study' },
        'briefcase-business': { mood: 'focused', fx: 'work' },
        plane: { mood: 'happy', fx: 'fly' },
        house: { mood: 'happy', fx: 'heart' },
        moon: { mood: 'sleepy', fx: 'zzz' },
        'party-popper': { mood: 'happy', fx: 'confetti' },
        pencil: { mood: 'thinking', fx: 'pencil' }
    };

    var FACE = {
        calm: { eye: 'open', brow: 'neutral', mouth: 'soft', glow: '#ffc46b', screen: '#2e2928', blush: false },
        happy: { eye: 'happy', brow: 'up', mouth: 'smile', glow: '#ffd166', screen: '#332a24', blush: true },
        curious: { eye: 'wide', brow: 'one', mouth: 'smallO', glow: '#ffd07a', screen: '#2c2928', blush: false },
        sleepy: { eye: 'closed', brow: 'down', mouth: 'flat', glow: '#aeb8c6', screen: '#27282d', blush: false },
        focused: { eye: 'narrow', brow: 'straight', mouth: 'flat', glow: '#ffb04f', screen: '#2a2726', blush: false },
        surprised: { eye: 'wide', brow: 'high', mouth: 'O', glow: '#ffd166', screen: '#2e2928', blush: false },
        sad: { eye: 'sad', brow: 'sad', mouth: 'frown', glow: '#8fc7ff', screen: '#252a32', blush: false },
        angry: { eye: 'angry', brow: 'angry', mouth: 'flat', glow: '#ff6b5e', screen: '#342321', blush: false },
        thinking: { eye: 'open', brow: 'one', mouth: 'wave', glow: '#ffc46b', screen: '#2b2828', blush: false }
    };

    var GLOW_DEFAULT = '#ffc46b';

    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }

    function variantFromIcon(icon) {
        var name = String(icon || '');
        if (name.indexOf('mood-') === 0) return '';
        return ICON_VARIANT[name] ? name : '';
    }

    function moodFromIcon(icon) {
        var name = String(icon || '');
        if (name.indexOf('mood-') === 0) {
            var key = name.slice(5);
            if (MOODS.indexOf(key) !== -1) return key;
        }
        var v = ICON_VARIANT[name];
        return v ? v.mood : 'calm';
    }

    function variantFx(variant) {
        var v = ICON_VARIANT[variant];
        return v ? v.fx : 'none';
    }

    function roundedRect(ctx, x, y, w, h, r) {
        var rr = Math.min(r, Math.abs(w) / 2, Math.abs(h) / 2);
        ctx.beginPath();
        ctx.moveTo(x + rr, y);
        ctx.lineTo(x + w - rr, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + rr);
        ctx.lineTo(x + w, y + h - rr);
        ctx.quadraticCurveTo(x + w, y + h, x + w - rr, y + h);
        ctx.lineTo(x + rr, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - rr);
        ctx.lineTo(x, y + rr);
        ctx.quadraticCurveTo(x, y, x + rr, y);
        ctx.closePath();
    }

    /* ---------- 圆脸机器人 ---------- */

    function drawAntenna(ctx, R, t, phase, item, conf, compact) {
        var sway = Math.sin(t * 1.35 + phase) * 0.18;
        if (item.mood === 'sleepy') sway *= 0.35;
        if (item.mood === 'angry') sway += Math.sin(t * 17 + phase) * 0.06;
        var tipX = R * (0.08 + sway * 0.42);
        var tipY = compact ? -R * 1.20 : -R * 1.30;
        var baseY = compact ? -R * 0.90 : -R * 0.93;

        ctx.save();
        ctx.lineCap = 'round';
        ctx.strokeStyle = compact ? '#c9bba7' : '#b7a998';
        ctx.lineWidth = Math.max(1, R * (compact ? 0.085 : 0.052));
        ctx.beginPath();
        ctx.moveTo(0, baseY);
        ctx.quadraticCurveTo(tipX * 0.55, compact ? -R * 1.06 : -R * 1.15, tipX, tipY);
        ctx.stroke();

        /* 天线底座 */
        ctx.fillStyle = '#d7c9b6';
        roundedRect(ctx, -R * 0.10, baseY - R * 0.03, R * 0.20, R * 0.10, R * 0.05);
        ctx.fill();

        var pulse = 0.72 + 0.28 * Math.sin(t * 3.1 + phase);
        if (item.mood === 'surprised' || variantFx(item.variant) === 'burst') {
            pulse = 0.58 + 0.42 * Math.abs(Math.sin(t * 7.5 + phase));
        }
        if (item.mood === 'sleepy' || variantFx(item.variant) === 'lowbatt') pulse *= 0.55;
        if (item.mood === 'angry') pulse = 0.62 + 0.38 * Math.abs(Math.sin(t * 9 + phase));

        var glow = conf.glow || GLOW_DEFAULT;
        var haloRadius = R * (0.30 + pulse * 0.12);
        var halo = ctx.createRadialGradient(tipX, tipY, 0, tipX, tipY, haloRadius);
        halo.addColorStop(0, hexToRgba(glow, 0.55 * pulse));
        halo.addColorStop(1, hexToRgba(glow, 0));
        ctx.fillStyle = halo;
        ctx.beginPath();
        ctx.arc(tipX, tipY, haloRadius, 0, TAU);
        ctx.fill();

        ctx.shadowColor = glow;
        ctx.shadowBlur = R * (0.16 + 0.12 * pulse);
        ctx.fillStyle = glow;
        ctx.beginPath();
        ctx.arc(tipX, tipY, R * (compact ? 0.105 : 0.092), 0, TAU);
        ctx.fill();
        ctx.shadowBlur = 0;

        if (!compact) {
            ctx.fillStyle = 'rgba(255,255,255,0.78)';
            ctx.beginPath();
            ctx.arc(tipX - R * 0.025, tipY - R * 0.028, R * 0.028, 0, TAU);
            ctx.fill();
        }
        ctx.restore();
    }

    function drawEars(ctx, R, t, phase, conf, compact) {
        var glow = conf.glow || GLOW_DEFAULT;
        var pulse = 0.58 + 0.42 * Math.sin(t * 2.4 + phase);
        [-1, 1].forEach(function (side) {
            var ew = R * 0.25;
            var eh = R * (compact ? 0.42 : 0.48);
            var ex = side * R * 1.00 - ew / 2;
            var ey = -eh / 2 + R * 0.02;

            ctx.save();
            var eg = ctx.createLinearGradient(0, ey, 0, ey + eh);
            eg.addColorStop(0, '#f4ecdf');
            eg.addColorStop(0.55, '#d8cbb8');
            eg.addColorStop(1, '#b7a794');
            ctx.fillStyle = eg;
            ctx.strokeStyle = 'rgba(102,86,68,0.22)';
            ctx.lineWidth = Math.max(0.7, R * 0.032);
            roundedRect(ctx, ex, ey, ew, eh, ew * 0.48);
            ctx.fill();
            ctx.stroke();

            /* 耳侧指示灯 */
            if (!compact) {
                var ix = side * R * 1.02;
                ctx.shadowColor = glow;
                ctx.shadowBlur = R * 0.10;
                ctx.fillStyle = hexToRgba(glow, 0.55 + 0.35 * pulse);
                ctx.beginPath();
                ctx.arc(ix, R * 0.02, R * 0.048, 0, TAU);
                ctx.fill();
            }
            ctx.restore();
        });
    }

    function drawShell(ctx, R, compact) {
        ctx.save();
        var grad = ctx.createLinearGradient(-R * 0.75, -R, R * 0.8, R);
        grad.addColorStop(0, '#fffdf8');
        grad.addColorStop(0.48, '#f5eee2');
        grad.addColorStop(0.82, '#e1d5c4');
        grad.addColorStop(1, '#cfc0ad');
        ctx.fillStyle = grad;
        ctx.strokeStyle = compact ? 'rgba(92,78,62,0.5)' : 'rgba(92,78,62,0.26)';
        ctx.lineWidth = Math.max(compact ? 1 : 0.8, R * (compact ? 0.055 : 0.036));
        ctx.beginPath();
        ctx.arc(0, 0, R, 0, TAU);
        ctx.fill();
        ctx.stroke();

        /* 高光与底部暗部 */
        ctx.save();
        ctx.beginPath();
        ctx.arc(0, 0, R * 0.97, 0, TAU);
        ctx.clip();

        var hl = ctx.createRadialGradient(-R * 0.38, -R * 0.48, R * 0.02, -R * 0.38, -R * 0.48, R * 1.05);
        hl.addColorStop(0, 'rgba(255,255,255,0.86)');
        hl.addColorStop(0.38, 'rgba(255,255,255,0.22)');
        hl.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = hl;
        ctx.fillRect(-R, -R, R * 2, R * 2);

        var shade = ctx.createLinearGradient(0, R * 0.15, 0, R);
        shade.addColorStop(0, 'rgba(116,94,68,0)');
        shade.addColorStop(1, 'rgba(116,94,68,0.18)');
        ctx.fillStyle = shade;
        ctx.fillRect(-R, 0, R * 2, R);

        if (!compact) {
            /* 头顶一道很轻的面板接缝 */
            ctx.strokeStyle = 'rgba(112,94,72,0.14)';
            ctx.lineWidth = R * 0.025;
            ctx.beginPath();
            ctx.arc(0, R * 0.05, R * 0.88, Math.PI * 1.15, Math.PI * 1.85);
            ctx.stroke();
        }
        ctx.restore();
        ctx.restore();
    }

    function drawLedEye(ctx, x, y, r, kind, blink, side, glow, compact) {
        ctx.save();
        ctx.translate(x, y);
        ctx.shadowColor = glow;
        ctx.shadowBlur = r * (compact ? 1.15 : 1.55);
        ctx.fillStyle = glow;
        ctx.strokeStyle = glow;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        if (kind === 'happy') {
            ctx.lineWidth = Math.max(1, r * 0.52);
            ctx.beginPath();
            ctx.arc(0, r * 0.32, r * 0.95, Math.PI * 1.15, Math.PI * 1.85);
            ctx.stroke();
            ctx.restore();
            return;
        }

        if (kind === 'closed') {
            ctx.lineWidth = Math.max(1, r * 0.44);
            ctx.beginPath();
            ctx.moveTo(-r * 0.9, 0);
            ctx.quadraticCurveTo(0, r * 0.36, r * 0.9, 0);
            ctx.stroke();
            ctx.restore();
            return;
        }

        if (blink > 0.72) {
            ctx.lineWidth = Math.max(1, r * 0.40);
            ctx.beginPath();
            ctx.moveTo(-r * 0.78, 0);
            ctx.lineTo(r * 0.78, 0);
            ctx.stroke();
            ctx.restore();
            return;
        }

        var squash = 1 - blink * 0.88;
        if (kind === 'narrow') {
            ctx.rotate(side * 0.12);
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 1.08, r * 0.38, 0, 0, TAU);
            ctx.fill();
        } else if (kind === 'angry') {
            ctx.rotate(side * 0.36);
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 1.02, r * 0.52, 0, 0, TAU);
            ctx.fill();
        } else if (kind === 'sad') {
            ctx.rotate(side * -0.22);
            ctx.beginPath();
            ctx.ellipse(0, r * 0.06, r * 0.9, r * 1.02, 0, 0, TAU);
            ctx.fill();
        } else if (kind === 'wide') {
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 1.04, r * 1.16, 0, 0, TAU);
            ctx.fill();
        } else {
            ctx.scale(1, squash);
            ctx.beginPath();
            ctx.ellipse(0, 0, r * 0.88, r * 1.08, 0, 0, TAU);
            ctx.fill();
        }

        if (!compact && r > 2.4) {
            ctx.shadowBlur = 0;
            ctx.fillStyle = 'rgba(255,255,255,0.86)';
            ctx.beginPath();
            ctx.ellipse(-r * 0.22, -r * 0.25, r * 0.23, r * 0.25, 0, 0, TAU);
            ctx.fill();
        }
        ctx.restore();
    }

    function drawLedBrow(ctx, x, y, len, angle, glow, r) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(angle);
        ctx.strokeStyle = glow;
        ctx.shadowColor = glow;
        ctx.shadowBlur = r * 0.9;
        ctx.globalAlpha *= 0.9;
        ctx.lineWidth = Math.max(1, r * 0.26);
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(-len / 2, 0);
        ctx.lineTo(len / 2, 0);
        ctx.stroke();
        ctx.restore();
    }

    function drawBrows(ctx, R, item, conf, eyeX, eyeY, eyeR, glow) {
        var kind = conf.brow;
        if (!kind || kind === 'neutral') return;
        var y = eyeY - eyeR * 1.95;
        var len = eyeR * 1.25;
        if (kind === 'up') {
            drawLedBrow(ctx, -eyeX, y - eyeR * 0.18, len, -0.16, glow, eyeR);
            drawLedBrow(ctx, eyeX, y - eyeR * 0.18, len, 0.16, glow, eyeR);
        } else if (kind === 'down') {
            drawLedBrow(ctx, -eyeX, y + eyeR * 0.08, len, 0.16, glow, eyeR);
            drawLedBrow(ctx, eyeX, y + eyeR * 0.08, len, -0.16, glow, eyeR);
        } else if (kind === 'high') {
            drawLedBrow(ctx, -eyeX, y - eyeR * 0.30, len * 1.05, -0.08, glow, eyeR);
            drawLedBrow(ctx, eyeX, y - eyeR * 0.30, len * 1.05, 0.08, glow, eyeR);
        } else if (kind === 'straight') {
            drawLedBrow(ctx, -eyeX, y + eyeR * 0.04, len, 0.13, glow, eyeR);
            drawLedBrow(ctx, eyeX, y + eyeR * 0.04, len, -0.13, glow, eyeR);
        } else if (kind === 'angry') {
            drawLedBrow(ctx, -eyeX, y + eyeR * 0.12, len * 1.06, 0.48, glow, eyeR);
            drawLedBrow(ctx, eyeX, y + eyeR * 0.12, len * 1.06, -0.48, glow, eyeR);
        } else if (kind === 'sad') {
            drawLedBrow(ctx, -eyeX, y + eyeR * 0.10, len * 1.02, -0.42, glow, eyeR);
            drawLedBrow(ctx, eyeX, y + eyeR * 0.10, len * 1.02, 0.42, glow, eyeR);
        } else if (kind === 'one') {
            drawLedBrow(ctx, -eyeX, y - eyeR * 0.36, len, -0.30, glow, eyeR);
            drawLedBrow(ctx, eyeX, y + eyeR * 0.06, len, 0.05, glow, eyeR);
        }
    }

    function drawLedMouth(ctx, y, R, kind, glow) {
        var w = R * 0.34;
        ctx.save();
        ctx.translate(0, y);
        ctx.strokeStyle = glow;
        ctx.fillStyle = glow;
        ctx.shadowColor = glow;
        ctx.shadowBlur = R * 0.11;
        ctx.lineWidth = Math.max(1, R * 0.055);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        if (kind === 'smile' || kind === 'excited') {
            if (kind === 'excited') {
                ctx.beginPath();
                ctx.moveTo(-w, 0);
                ctx.quadraticCurveTo(-w * 0.5, R * 0.22, 0, R * 0.22);
                ctx.quadraticCurveTo(w * 0.5, R * 0.22, w, 0);
                ctx.quadraticCurveTo(0, R * 0.04, -w, 0);
                ctx.closePath();
                ctx.fill();
            } else {
                ctx.beginPath();
                ctx.arc(0, -R * 0.06, w * 0.86, Math.PI * 0.18, Math.PI * 0.82);
                ctx.stroke();
            }
        } else if (kind === 'soft') {
            ctx.beginPath();
            ctx.moveTo(-w * 0.55, 0);
            ctx.quadraticCurveTo(0, R * 0.11, w * 0.55, 0);
            ctx.stroke();
        } else if (kind === 'O' || kind === 'smallO') {
            var rx = kind === 'O' ? w * 0.35 : w * 0.22;
            var ry = kind === 'O' ? R * 0.125 : R * 0.078;
            ctx.beginPath();
            ctx.ellipse(0, 0, rx, ry, 0, 0, TAU);
            ctx.stroke();
        } else if (kind === 'frown') {
            ctx.beginPath();
            ctx.moveTo(-w * 0.82, R * 0.11);
            ctx.quadraticCurveTo(0, -R * 0.12, w * 0.82, R * 0.11);
            ctx.stroke();
        } else if (kind === 'wave') {
            ctx.beginPath();
            ctx.moveTo(-w, 0);
            ctx.bezierCurveTo(-w * 0.55, -R * 0.13, -w * 0.2, R * 0.13, w * 0.15, 0);
            ctx.bezierCurveTo(w * 0.4, -R * 0.08, w * 0.65, -R * 0.04, w * 0.9, 0);
            ctx.stroke();
        } else {
            ctx.beginPath();
            ctx.moveTo(-w * 0.65, 0);
            ctx.lineTo(w * 0.65, 0);
            ctx.stroke();
        }
        ctx.restore();
    }

    function drawFace(ctx, R, item, conf, compact) {
        var eyeX = R * (compact ? 0.34 : 0.30);
        var eyeY = R * (compact ? 0.0 : -0.01);
        var eyeR = R * (compact ? 0.16 : 0.108);
        var glow = conf.glow || GLOW_DEFAULT;

        var left = item.eyes[0];
        var right = item.eyes[1];
        var lookX = ((left.x + right.x) * 0.5) * R * 0.055;
        var lookY = ((left.y + right.y) * 0.5) * R * 0.040;

        if (item.mood === 'thinking') {
            lookX = R * 0.055;
            lookY = -R * 0.045;
        } else if (item.mood === 'focused') {
            lookY += R * 0.012;
        }

        if (!compact) {
            drawBrows(ctx, R, item, conf, eyeX, eyeY, eyeR, glow);
        }

        drawLedEye(ctx, -eyeX + lookX, eyeY + lookY, eyeR, conf.eye, left.blink, -1, glow, compact);
        drawLedEye(ctx, eyeX + lookX, eyeY + lookY, eyeR, conf.eye, right.blink, 1, glow, compact);

        /* 腮红小灯 */
        if (conf.blush && !compact) {
            ctx.save();
            ctx.fillStyle = 'rgba(255,128,102,0.42)';
            ctx.shadowColor = 'rgba(255,110,90,0.5)';
            ctx.shadowBlur = R * 0.08;
            [-1, 1].forEach(function (side) {
                ctx.beginPath();
                ctx.ellipse(side * R * 0.47, R * 0.18, R * 0.075, R * 0.036, side * 0.1, 0, TAU);
                ctx.fill();
            });
            ctx.restore();
        }

        drawLedMouth(ctx, R * (compact ? 0.37 : 0.32), R, conf.mouth, glow);
    }

    function drawVisor(ctx, R, item, conf, compact) {
        var vw = R * (compact ? 1.58 : 1.46);
        var vh = R * (compact ? 1.24 : 1.10);
        var vx = -vw / 2;
        var vy = R * (compact ? 0.01 : 0.02) - vh / 2;
        var vr = R * (compact ? 0.58 : 0.52);

        ctx.save();
        roundedRect(ctx, vx, vy, vw, vh, vr);
        var screen = ctx.createLinearGradient(0, vy, 0, vy + vh);
        screen.addColorStop(0, conf.screen || '#2d2827');
        screen.addColorStop(1, '#141214');
        ctx.fillStyle = screen;
        ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.14)';
        ctx.lineWidth = Math.max(0.7, R * 0.024);
        ctx.stroke();

        ctx.save();
        roundedRect(ctx, vx, vy, vw, vh, vr);
        ctx.clip();

        /* 玻璃斜向高光 */
        var glass = ctx.createLinearGradient(vx, vy, vx + vw * 0.85, vy + vh);
        glass.addColorStop(0, 'rgba(255,255,255,0.16)');
        glass.addColorStop(0.32, 'rgba(255,255,255,0.03)');
        glass.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = glass;
        ctx.fillRect(vx, vy, vw, vh);

        if (!compact) {
            ctx.strokeStyle = 'rgba(255,255,255,0.035)';
            ctx.lineWidth = Math.max(0.5, R * 0.012);
            for (var ly = vy + R * 0.08; ly < vy + vh; ly += R * 0.12) {
                ctx.beginPath();
                ctx.moveTo(vx, ly);
                ctx.lineTo(vx + vw, ly);
                ctx.stroke();
            }
        }

        drawFace(ctx, R, item, conf, compact);

        /* bot：面罩内的扫描光带 */
        if (variantFx(item.variant) === 'scan') {
            var scanP = (item.time * 0.42 + item.phase) % 1;
            var sy = vy + vh * (0.12 + scanP * 0.76);
            var scanGrad = ctx.createLinearGradient(vx, 0, vx + vw, 0);
            scanGrad.addColorStop(0, 'rgba(255,196,107,0)');
            scanGrad.addColorStop(0.3, 'rgba(255,196,107,0.34)');
            scanGrad.addColorStop(0.7, 'rgba(255,196,107,0.34)');
            scanGrad.addColorStop(1, 'rgba(255,196,107,0)');
            ctx.fillStyle = scanGrad;
            ctx.fillRect(vx, sy - R * 0.025, vw, R * 0.05);
        }

        ctx.restore();
        ctx.restore();
    }

    /* ---------- 快捷状态的小动作 ---------- */

    function drawLeaf(ctx, x, y, size, rot, color) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(rot);
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.moveTo(0, -size);
        ctx.bezierCurveTo(size * 0.85, -size * 0.32, size * 0.6, size * 0.78, 0, size);
        ctx.bezierCurveTo(-size * 0.6, size * 0.78, -size * 0.85, -size * 0.32, 0, -size);
        ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.45)';
        ctx.lineWidth = Math.max(0.6, size * 0.09);
        ctx.beginPath();
        ctx.moveTo(0, -size * 0.72);
        ctx.lineTo(0, size * 0.72);
        ctx.stroke();
        ctx.restore();
    }

    function drawStar4(ctx, x, y, r, rot, color, alpha) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(rot);
        ctx.globalAlpha = alpha;
        ctx.fillStyle = color;
        ctx.shadowColor = color;
        ctx.shadowBlur = r * 0.7;
        ctx.beginPath();
        for (var i = 0; i < 8; i++) {
            var ang = (i / 8) * TAU;
            var rad = i % 2 === 0 ? r : r * 0.34;
            var px = Math.cos(ang) * rad;
            var py = Math.sin(ang) * rad;
            if (i === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
        }
        ctx.closePath();
        ctx.fill();
        ctx.restore();
    }

    function drawHeart(ctx, x, y, size, color, alpha) {
        ctx.save();
        ctx.translate(x, y);
        ctx.scale(size, size);
        ctx.globalAlpha = alpha;
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.moveTo(0, 0.85);
        ctx.bezierCurveTo(-1.5, -0.1, -0.85, -1.05, 0, -0.36);
        ctx.bezierCurveTo(0.85, -1.05, 1.5, -0.1, 0, 0.85);
        ctx.closePath();
        ctx.fill();
        ctx.restore();
    }

    function drawFxBack(ctx, R, t, phase, item, conf, compact) {
        var fx = variantFx(item.variant);
        if (compact || !fx || fx === 'none') return;

        if (fx === 'leaf') {
            drawLeaf(ctx, -R * 0.88, -R * 0.68, R * 0.17, -0.45 + Math.sin(t * 1.3 + phase) * 0.22, '#7eaa72');
            drawLeaf(ctx, R * 0.92, -R * 0.44, R * 0.12, 0.55 + Math.sin(t * 1.1 + phase + 1) * 0.20, '#93bd83');
        } else if (fx === 'rays') {
            ctx.save();
            ctx.strokeStyle = '#f5b64f';
            ctx.lineCap = 'round';
            ctx.lineWidth = R * 0.045;
            ctx.globalAlpha = 0.58;
            for (var i = 0; i < 8; i++) {
                var a = (i / 8) * TAU + t * 0.16;
                var r1 = R * 1.16;
                var r2 = R * (1.30 + 0.04 * Math.sin(t * 3 + i));
                ctx.beginPath();
                ctx.moveTo(Math.cos(a) * r1, Math.sin(a) * r1);
                ctx.lineTo(Math.cos(a) * r2, Math.sin(a) * r2);
                ctx.stroke();
            }
            ctx.restore();
        } else if (fx === 'burst') {
            var prog = (t * 1.6 + phase) % 1;
            ctx.save();
            ctx.strokeStyle = '#ff8e5c';
            ctx.lineCap = 'round';
            ctx.lineWidth = R * 0.05;
            ctx.globalAlpha = 0.5 + 0.35 * (1 - prog);
            for (var j = 0; j < 7; j++) {
                var ba = -Math.PI * 0.88 + (j / 6) * Math.PI * 0.76;
                var rr1 = R * (1.12 + prog * 0.10);
                var rr2 = R * (1.25 + prog * 0.16);
                ctx.beginPath();
                ctx.moveTo(Math.cos(ba) * rr1, Math.sin(ba) * rr1);
                ctx.lineTo(Math.cos(ba) * rr2, Math.sin(ba) * rr2);
                ctx.stroke();
            }
            ctx.restore();
        } else if (fx === 'fly') {
            ctx.save();
            ctx.strokeStyle = 'rgba(255,255,255,0.62)';
            ctx.lineCap = 'round';
            ctx.lineWidth = R * 0.035;
            for (var s = 0; s < 3; s++) {
                var fp = (t * 1.8 + s * 0.31 + phase) % 1;
                var fy = -R * 0.35 + s * R * 0.30;
                var fx1 = -R * (1.10 + fp * 0.25);
                ctx.globalAlpha = 0.65 * (1 - fp);
                ctx.beginPath();
                ctx.moveTo(fx1, fy);
                ctx.lineTo(fx1 - R * 0.20, fy + R * 0.02);
                ctx.stroke();
            }
            ctx.restore();
            /* 纸飞机 */
            ctx.save();
            ctx.translate(R * 0.86, -R * 0.88 + Math.sin(t * 2.2 + phase) * R * 0.05);
            ctx.rotate(-0.25);
            ctx.fillStyle = '#fff7e6';
            ctx.strokeStyle = 'rgba(132,106,72,0.45)';
            ctx.lineWidth = Math.max(0.6, R * 0.022);
            ctx.beginPath();
            ctx.moveTo(R * 0.24, 0);
            ctx.lineTo(-R * 0.18, -R * 0.13);
            ctx.lineTo(-R * 0.07, 0);
            ctx.lineTo(-R * 0.18, R * 0.13);
            ctx.closePath();
            ctx.fill();
            ctx.stroke();
            ctx.restore();
        }
    }

    function drawFxFront(ctx, R, t, phase, item, conf, compact) {
        var fx = variantFx(item.variant);
        if (compact || !fx || fx === 'none') return;
        var glow = conf.glow || GLOW_DEFAULT;

        if (fx === 'bubbles') {
            for (var i = 0; i < 3; i++) {
                var p = ((t * 0.22 + phase + i * 0.33) % 1);
                var bx = R * (1.02 + 0.08 * Math.sin(i * 2 + t * 1.6));
                var by = R * (0.92 - p * 1.95);
                var br = R * (0.050 + i * 0.014);
                ctx.save();
                ctx.globalAlpha = Math.sin(p * Math.PI) * 0.82;
                ctx.strokeStyle = '#84d2ff';
                ctx.lineWidth = Math.max(0.7, R * 0.025);
                ctx.beginPath();
                ctx.arc(bx, by, br, 0, TAU);
                ctx.stroke();
                ctx.fillStyle = 'rgba(132,210,255,0.16)';
                ctx.fill();
                ctx.restore();
            }
        } else if (fx === 'bolt') {
            var flick = 0.58 + 0.42 * Math.abs(Math.sin(t * 5.5 + phase));
            ctx.save();
            ctx.translate(R * 0.78, -R * 0.92);
            ctx.globalAlpha = flick;
            ctx.fillStyle = '#ffd15c';
            ctx.strokeStyle = '#ffd15c';
            ctx.lineJoin = 'round';
            ctx.lineWidth = Math.max(0.8, R * 0.028);
            ctx.shadowColor = '#ffd15c';
            ctx.shadowBlur = R * 0.12;
            ctx.beginPath();
            ctx.moveTo(R * 0.02, -R * 0.22);
            ctx.lineTo(-R * 0.11, R * 0.02);
            ctx.lineTo(-R * 0.01, R * 0.02);
            ctx.lineTo(-R * 0.07, R * 0.24);
            ctx.lineTo(R * 0.14, -R * 0.05);
            ctx.lineTo(R * 0.03, -R * 0.05);
            ctx.closePath();
            ctx.fill();
            ctx.restore();
        } else if (fx === 'rain') {
            ctx.save();
            ctx.strokeStyle = '#82c9ff';
            ctx.lineCap = 'round';
            ctx.lineWidth = R * 0.038;
            for (var ri = 0; ri < 4; ri++) {
                var rp = (t * 0.65 + ri * 0.27 + phase) % 1;
                var side = ri % 2 === 0 ? -1 : 1;
                var rx = side * R * (1.03 + 0.05 * (ri % 2));
                var ry = R * (-0.36 + rp * 1.38);
                ctx.globalAlpha = Math.sin(rp * Math.PI) * 0.72;
                ctx.beginPath();
                ctx.moveTo(rx, ry);
                ctx.lineTo(rx - R * 0.04, ry + R * 0.13);
                ctx.stroke();
            }
            ctx.restore();
        } else if (fx === 'sparkles') {
            var tw1 = 0.55 + 0.45 * Math.sin(t * 3.2 + phase);
            var tw2 = 0.55 + 0.45 * Math.sin(t * 3.2 + phase + 2.1);
            drawStar4(ctx, -R * 0.96, -R * 0.68, R * (0.13 + tw1 * 0.04), t * 0.4, '#ffcf6e', 0.55 + tw1 * 0.4);
            drawStar4(ctx, R * 0.98, -R * 0.58, R * (0.11 + tw2 * 0.03), -t * 0.35, '#ff9d72', 0.5 + tw2 * 0.42);
            drawStar4(ctx, R * 0.78, R * 0.72, R * (0.085 + tw1 * 0.025), t * 0.5, '#ffd489', 0.45 + tw2 * 0.35);
        } else if (fx === 'dots') {
            for (var di = 0; di < 3; di++) {
                var da = 0.25 + 0.75 * ((Math.sin(t * 3.4 - di * 0.75 + phase) + 1) / 2);
                var dx = R * (0.62 + di * 0.20);
                var dy = -R * (0.95 + 0.06 * Math.sin(t * 2.2 + di));
                ctx.save();
                ctx.globalAlpha = da;
                ctx.fillStyle = glow;
                ctx.shadowColor = glow;
                ctx.shadowBlur = R * 0.10;
                ctx.beginPath();
                ctx.arc(dx, dy, R * 0.052, 0, TAU);
                ctx.fill();
                ctx.restore();
            }
        } else if (fx === 'zzz') {
            ctx.save();
            ctx.strokeStyle = '#ffd27d';
            ctx.lineWidth = Math.max(0.8, R * 0.032);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            for (var zi = 0; zi < 3; zi++) {
                var zp = ((t * 0.20 + phase + zi * 0.30) % 1);
                var zx = R * (0.66 + zi * 0.14 + zp * 0.10);
                var zy = -R * (0.64 + zp * 0.52);
                var zs = R * (0.07 + zi * 0.022);
                ctx.globalAlpha = Math.sin(zp * Math.PI) * 0.85;
                ctx.beginPath();
                ctx.moveTo(zx, zy);
                ctx.lineTo(zx + zs, zy);
                ctx.lineTo(zx, zy + zs);
                ctx.lineTo(zx + zs, zy + zs);
                ctx.stroke();
            }
            ctx.restore();
        } else if (fx === 'confetti') {
            var colors = ['#ff8a5c', '#ffd166', '#6fd6c3', '#8fb8ff'];
            for (var ci = 0; ci < 7; ci++) {
                var cp = ((t * 0.32 + ci * 0.17 + phase) % 1);
                var ca = ci * 1.9 + t * 0.3;
                var cr = R * (1.02 + 0.12 * Math.sin(ci * 1.7 + t * 1.1));
                var cx2 = Math.cos(ca) * cr;
                var cy2 = Math.sin(ca) * cr * 0.86 - R * 0.06 - cp * R * 0.10;
                ctx.save();
                ctx.translate(cx2, cy2);
                ctx.rotate(ca + cp * 3);
                ctx.globalAlpha = 0.82;
                ctx.fillStyle = colors[ci % colors.length];
                ctx.fillRect(-R * 0.045, -R * 0.022, R * 0.09, R * 0.044);
                ctx.restore();
            }
        } else if (fx === 'heart') {
            var hp = 0.75 + 0.25 * Math.sin(t * 3 + phase);
            drawHeart(ctx, R * 0.86, -R * 0.92 - Math.sin(t * 1.6 + phase) * R * 0.04, R * 0.13 * hp, '#ff8b78', 0.92);
        } else if (fx === 'lowbatt') {
            ctx.save();
            var bx2 = R * 0.64;
            var by2 = -R * 1.04;
            var bw = R * 0.34;
            var bh = R * 0.17;
            ctx.strokeStyle = '#d99a86';
            ctx.lineWidth = Math.max(0.7, R * 0.026);
            roundedRect(ctx, bx2, by2, bw, bh, R * 0.035);
            ctx.stroke();
            ctx.fillStyle = '#d99a86';
            roundedRect(ctx, bx2 + bw + R * 0.012, by2 + bh * 0.28, R * 0.035, bh * 0.44, R * 0.015);
            ctx.fill();
            ctx.globalAlpha = 0.45 + 0.55 * Math.abs(Math.sin(t * 4 + phase));
            ctx.fillStyle = '#ff6b5e';
            roundedRect(ctx, bx2 + bw * 0.12, by2 + bh * 0.20, bw * 0.20, bh * 0.60, R * 0.015);
            ctx.fill();
            ctx.restore();
        } else if (fx === 'hourglass') {
            ctx.save();
            ctx.translate(R * 0.82, -R * 0.93);
            ctx.rotate(Math.sin(t * 1.4 + phase) * 0.16);
            var hs = R * 0.16;
            ctx.strokeStyle = '#d8b27b';
            ctx.fillStyle = 'rgba(216,178,123,0.28)';
            ctx.lineWidth = Math.max(0.7, R * 0.026);
            ctx.lineJoin = 'round';
            ctx.beginPath();
            ctx.moveTo(-hs, -hs);
            ctx.lineTo(hs, -hs);
            ctx.lineTo(hs * 0.12, 0);
            ctx.lineTo(hs, hs);
            ctx.lineTo(-hs, hs);
            ctx.lineTo(-hs * 0.12, 0);
            ctx.closePath();
            ctx.fill();
            ctx.stroke();
            /* 沙漏上方的沙面 */
            var sp = (t * 0.5 + phase) % 1;
            ctx.fillStyle = '#f0c97e';
            ctx.beginPath();
            ctx.moveTo(-hs * 0.55 + sp * hs * 0.20, -hs * (0.78 - sp * 0.34));
            ctx.lineTo(hs * 0.55 - sp * hs * 0.20, -hs * (0.78 - sp * 0.34));
            ctx.lineTo(0, 0);
            ctx.closePath();
            ctx.fill();
            ctx.restore();
        } else if (fx === 'bricks') {
            ctx.save();
            ctx.translate(R * 0.84, R * 0.74);
            ctx.rotate(-0.08);
            ctx.fillStyle = '#c58a6b';
            ctx.strokeStyle = 'rgba(255,255,255,0.32)';
            ctx.lineWidth = Math.max(0.5, R * 0.018);
            var blocks = [[-0.16, 0.08, 0.20], [0.06, 0.08, 0.20], [-0.05, -0.05, 0.20]];
            for (var bi = 0; bi < blocks.length; bi++) {
                var bb = blocks[bi];
                var drop = bi === 2 ? Math.abs(Math.sin(t * 2.4 + phase)) * R * 0.025 : 0;
                roundedRect(ctx, R * bb[0], R * bb[1] - drop, R * bb[2], R * 0.105, R * 0.022);
                ctx.fill();
                ctx.stroke();
            }
            ctx.restore();
        } else if (fx === 'study') {
            ctx.save();
            ctx.translate(R * 0.84, -R * 0.93);
            ctx.rotate(Math.sin(t * 1.2 + phase) * 0.06);
            var bs = R * 0.19;
            ctx.fillStyle = '#f6ead7';
            ctx.strokeStyle = '#b99268';
            ctx.lineWidth = Math.max(0.6, R * 0.022);
            ctx.beginPath();
            ctx.moveTo(0, -bs * 0.55);
            ctx.quadraticCurveTo(-bs * 0.5, -bs * 0.92, -bs, -bs * 0.55);
            ctx.lineTo(-bs, bs * 0.55);
            ctx.quadraticCurveTo(-bs * 0.5, bs * 0.22, 0, bs * 0.62);
            ctx.quadraticCurveTo(bs * 0.5, bs * 0.22, bs, bs * 0.55);
            ctx.lineTo(bs, -bs * 0.55);
            ctx.quadraticCurveTo(bs * 0.5, -bs * 0.92, 0, -bs * 0.55);
            ctx.closePath();
            ctx.fill();
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(0, -bs * 0.55);
            ctx.lineTo(0, bs * 0.62);
            ctx.stroke();
            ctx.restore();
        } else if (fx === 'work') {
            ctx.save();
            ctx.translate(R * 0.84, -R * 0.95 + Math.sin(t * 1.8 + phase) * R * 0.03);
            var ws = R * 0.17;
            ctx.fillStyle = '#c9a26b';
            ctx.strokeStyle = 'rgba(255,248,236,0.6)';
            ctx.lineWidth = Math.max(0.6, R * 0.022);
            roundedRect(ctx, -ws, -ws * 0.58, ws * 2, ws * 1.30, ws * 0.24);
            ctx.fill();
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(0, -ws * 0.58, ws * 0.46, Math.PI * 1.04, Math.PI * 1.96);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-ws, ws * 0.02);
            ctx.lineTo(ws, ws * 0.02);
            ctx.stroke();
            ctx.restore();
        } else if (fx === 'pencil') {
            ctx.save();
            ctx.translate(R * 0.82, -R * 0.94);
            ctx.rotate(0.62 + Math.sin(t * 2.0 + phase) * 0.18);
            var ps = R * 0.065;
            ctx.fillStyle = '#ffd166';
            ctx.strokeStyle = 'rgba(110,80,40,0.45)';
            ctx.lineWidth = Math.max(0.5, R * 0.022);
            roundedRect(ctx, -ps * 0.5, -ps * 1.5, ps, ps * 2.6, ps * 0.35);
            ctx.fill();
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-ps * 0.5, ps * 1.1);
            ctx.lineTo(0, ps * 1.8);
            ctx.lineTo(ps * 0.5, ps * 1.1);
            ctx.closePath();
            ctx.fillStyle = '#f4d9b0';
            ctx.fill();
            ctx.stroke();
            ctx.restore();
        }
    }

    /* ---------- 图1廓形屏幕机器人 + 图2蓝色发光 LED 表情 ---------- */

    var BADGE_LED_BLUE = '#55cfff';
    var BADGE_LED_CORE = '#e8fbff';
    var BADGE_LED_DEEP = '#1f9fff';
    var BADGE_GLOW = '#1688ff';

    function ledStroke(ctx, R, lw, buildPath, coreRatio) {
        ctx.save();
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        ctx.shadowColor = BADGE_GLOW;
        ctx.shadowBlur = R * 0.34;
        ctx.strokeStyle = BADGE_LED_BLUE;
        ctx.lineWidth = lw;
        buildPath();
        ctx.stroke();

        ctx.shadowBlur = R * 0.16;
        ctx.strokeStyle = '#9fe9ff';
        ctx.lineWidth = Math.max(0.75, lw * 0.68);
        buildPath();
        ctx.stroke();

        ctx.shadowBlur = R * 0.04;
        ctx.strokeStyle = BADGE_LED_CORE;
        ctx.lineWidth = Math.max(0.5, lw * (coreRatio || 0.32));
        buildPath();
        ctx.stroke();
        ctx.restore();
    }

    function ledBlock(ctx, R, x, y, w, h, r, rot) {
        ctx.save();
        if (rot) {
            ctx.translate(x + w / 2, y + h / 2);
            ctx.rotate(rot);
            ctx.translate(-(x + w / 2), -(y + h / 2));
        }
        ctx.shadowColor = BADGE_GLOW;
        ctx.shadowBlur = R * 0.36;
        var g = ctx.createLinearGradient(0, y, 0, y + h);
        g.addColorStop(0, '#f4feff');
        g.addColorStop(0.30, '#a9edff');
        g.addColorStop(0.66, BADGE_LED_BLUE);
        g.addColorStop(1, BADGE_LED_DEEP);
        ctx.fillStyle = g;
        roundedRect(ctx, x, y, w, h, r);
        ctx.fill();

        ctx.shadowBlur = R * 0.14;
        ctx.fillStyle = 'rgba(85,207,255,0.34)';
        roundedRect(ctx, x, y, w, h, r);
        ctx.fill();

        ctx.shadowBlur = 0;
        ctx.fillStyle = 'rgba(255,255,255,0.70)';
        var hw = w * 0.20;
        var hh = h * 0.13;
        roundedRect(ctx, x + w * 0.20, y + h * 0.14, hw, hh, Math.min(hw, hh) * 0.5);
        ctx.fill();
        ctx.restore();
    }

    function drawLedHeart(ctx, x, y, size, R) {
        ctx.save();
        ctx.shadowColor = BADGE_GLOW;
        ctx.shadowBlur = R * 0.34;
        drawHeart(ctx, x, y, size, BADGE_LED_BLUE, 1);
        ctx.shadowBlur = R * 0.12;
        drawHeart(ctx, x, y, size * 0.60, BADGE_LED_CORE, 0.96);
        ctx.restore();
    }

    function drawLedTear(ctx, x, y, R) {
        ctx.save();
        ctx.shadowColor = BADGE_GLOW;
        ctx.shadowBlur = R * 0.28;
        var g = ctx.createLinearGradient(0, y - R * 0.11, 0, y + R * 0.11);
        g.addColorStop(0, BADGE_LED_CORE);
        g.addColorStop(1, BADGE_LED_BLUE);
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.moveTo(x, y - R * 0.115);
        ctx.bezierCurveTo(x + R * 0.095, y + R * 0.005, x + R * 0.085, y + R * 0.11, x, y + R * 0.11);
        ctx.bezierCurveTo(x - R * 0.085, y + R * 0.11, x - R * 0.095, y + R * 0.005, x, y - R * 0.115);
        ctx.closePath();
        ctx.fill();
        ctx.restore();
    }

    function drawLedFlame(ctx, x, y, w, h, R, lean) {
        ctx.save();
        ctx.translate(x, y);
        if (lean) ctx.rotate(lean);
        ctx.shadowColor = BADGE_GLOW;
        ctx.shadowBlur = R * 0.36;
        var g = ctx.createLinearGradient(0, -h * 0.5, 0, h * 0.5);
        g.addColorStop(0, '#f2feff');
        g.addColorStop(0.35, '#9cecff');
        g.addColorStop(0.72, BADGE_LED_BLUE);
        g.addColorStop(1, BADGE_LED_DEEP);
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.moveTo(w * 0.06, -h * 0.50);
        ctx.bezierCurveTo(w * 0.50, -h * 0.20, w * 0.62, h * 0.18, 0, h * 0.47);
        ctx.bezierCurveTo(-w * 0.62, h * 0.18, -w * 0.50, -h * 0.12, -w * 0.18, -h * 0.34);
        ctx.quadraticCurveTo(-w * 0.04, -h * 0.44, w * 0.06, -h * 0.50);
        ctx.closePath();
        ctx.fill();

        ctx.shadowBlur = 0;
        ctx.fillStyle = 'rgba(233,252,255,0.86)';
        ctx.beginPath();
        ctx.ellipse(0, h * 0.14, w * 0.20, h * 0.22, 0, 0, TAU);
        ctx.fill();
        ctx.restore();
    }

    function badgeMouthKind(item, conf) {
        var fx = variantFx(item.variant);
        var mood = item.mood;
        if (fx === 'bolt') return 'smallO';
        if (fx === 'burst' || mood === 'angry' || mood === 'thinking' || fx === 'dots' || item.variant === 'pencil') return 'wave';
        if (mood === 'sad' || fx === 'rain') return 'frown';
        if (mood === 'sleepy' || mood === 'focused') return 'flat';
        if (mood === 'surprised') return 'O';
        if (mood === 'curious') return 'smallO';
        if (fx === 'heart' || item.variant === 'smile' || mood === 'happy') return 'smile';
        if (fx === 'sparkles' || fx === 'confetti') return 'smile';
        if (item.variant === 'sun' || item.variant === 'plane') return 'smile';
        if (fx === 'study' || fx === 'work' || fx === 'bricks') return 'flat';
        return conf.mouth || 'soft';
    }

    function drawBadgeEyes(ctx, R, item, conf, compact) {
        var t = item.time;
        var phase = item.phase;
        var fx = variantFx(item.variant);
        var mood = item.mood;
        var isBot = item.variant === 'bot';
        var kind = conf.eye || 'open';

        /* 按图2参考选表情造型 */
        var mode = 'calm';
        if (isBot) mode = 'bot';
        else if (item.variant === 'smile' || fx === 'heart') mode = 'heart';
        else if (fx === 'sparkles' || fx === 'confetti') mode = 'star';
        else if (fx === 'bolt') mode = 'flame';
        else if (fx === 'burst') mode = 'xeyes';
        else if (item.variant === 'sun' || item.variant === 'plane') mode = 'calm';
        else if (fx === 'rain' || mood === 'sad') mode = 'sad';
        else if (mood === 'happy') mode = 'heart';
        else if (mood === 'sleepy' || kind === 'closed') mode = 'sleepy';
        else if (mood === 'focused' || kind === 'narrow') mode = 'focused';
        else if (mood === 'curious' || mood === 'thinking') mode = 'side';
        else if (mood === 'surprised' || kind === 'wide') mode = 'surprised';
        else if (mood === 'angry' || kind === 'angry') mode = 'angry';

        var eyeX = R * 0.42;
        var eyeY = R * -0.070;
        var baseW = R * 0.30;
        var baseH = R * 0.39;

        if (mode === 'heart') {
            var beat = 0.93 + 0.07 * Math.sin(t * 4.2 + phase);
            drawLedHeart(ctx, -eyeX, eyeY + R * 0.012, R * 0.175 * beat, R);
            drawLedHeart(ctx, eyeX, eyeY + R * 0.012, R * 0.175 * beat, R);
            return;
        }

        if (mode === 'star') {
            var tw = 0.92 + 0.08 * Math.sin(t * 4.0 + phase);
            drawStar4(ctx, -eyeX, eyeY, R * 0.215 * tw, t * 0.35, BADGE_LED_BLUE, 1);
            drawStar4(ctx, eyeX, eyeY, R * 0.215 * tw, -t * 0.35, BADGE_LED_BLUE, 1);
            ctx.save();
            ctx.shadowColor = BADGE_GLOW;
            ctx.shadowBlur = R * 0.14;
            drawStar4(ctx, -eyeX, eyeY, R * 0.112 * tw, t * 0.35, BADGE_LED_CORE, 1);
            drawStar4(ctx, eyeX, eyeY, R * 0.112 * tw, -t * 0.35, BADGE_LED_CORE, 1);
            ctx.restore();
            return;
        }

        if (mode === 'flame') {
            var flick = Math.sin(t * 5.5 + phase) * 0.05;
            drawLedFlame(ctx, -eyeX, eyeY, R * 0.315, R * 0.50 * (1 + flick), R, -0.06 + Math.sin(t * 4.2 + phase) * 0.04);
            drawLedFlame(ctx, eyeX, eyeY, R * 0.315, R * 0.50 * (1 - flick), R, 0.06 - Math.sin(t * 4.2 + phase) * 0.04);
            return;
        }

        if (mode === 'xeyes') {
            var xr = R * 0.128;
            ledStroke(ctx, R, Math.max(1.5, R * 0.112), function () {
                ctx.beginPath();
                [-1, 1].forEach(function (side) {
                    var cx = side * eyeX;
                    ctx.moveTo(cx - xr, eyeY - xr);
                    ctx.lineTo(cx + xr, eyeY + xr);
                    ctx.moveTo(cx + xr, eyeY - xr);
                    ctx.lineTo(cx - xr, eyeY + xr);
                });
            }, 0.34);
            return;
        }

        if (mode === 'sad') {
            var sway = Math.sin(t * 1.8 + phase) * R * 0.012;
            ledStroke(ctx, R, Math.max(1.35, R * 0.114), function () {
                ctx.beginPath();
                [-1, 1].forEach(function (side) {
                    var cx = side * eyeX;
                    ctx.moveTo(cx - side * R * 0.135, eyeY - R * 0.025);
                    ctx.quadraticCurveTo(cx + side * R * 0.03, eyeY + R * 0.155, cx + side * R * 0.145, eyeY + R * 0.075);
                });
            }, 0.34);
            drawLedTear(ctx, eyeX + R * 0.02, eyeY + R * 0.305 + sway, R);
            return;
        }

        if (mode === 'sleepy') {
            var sw = R * 0.30;
            var sh = R * 0.098;
            ledBlock(ctx, R, -eyeX - sw / 2, eyeY - sh / 2, sw, sh, sh * 0.48, 0);
            ledBlock(ctx, R, eyeX - sw / 2, eyeY - sh / 2, sw, sh, sh * 0.48, 0);
            return;
        }

        if (mode === 'focused') {
            var fw2 = R * 0.19;
            var fh2 = R * 0.365;
            ledBlock(ctx, R, -eyeX - fw2 / 2, eyeY - fh2 / 2, fw2, fh2, fw2 * 0.34, 0.10);
            ledBlock(ctx, R, eyeX - fw2 / 2, eyeY - fh2 / 2, fw2, fh2, fw2 * 0.34, -0.10);
            return;
        }

        if (mode === 'side') {
            /* 图2 疑惑/思考：一大一小的方块眼 + 问号 */
            var lw2 = R * 0.255;
            var lh2 = R * 0.355;
            var rw2 = R * 0.25;
            var rh2 = R * 0.16;
            var lookX = 0;
            var lookY = 0;
            if (item.eyes && item.eyes[0] && item.eyes[1]) {
                lookX = (item.eyes[0].x + item.eyes[1].x) * 0.5;
                lookY = (item.eyes[0].y + item.eyes[1].y) * 0.5;
            }
            if (mood === 'thinking') {
                lookX = Math.max(lookX, 0.55) + 0.25;
                lookY = Math.min(lookY, -0.45) - 0.22;
            }
            lookX *= R * 0.040;
            lookY *= R * 0.022;
            ledBlock(ctx, R, -eyeX - lw2 / 2 + lookX, eyeY - lh2 / 2 + lookY, lw2, lh2, lw2 * 0.30, 0);
            ledBlock(ctx, R, eyeX - rw2 / 2 + lookX, eyeY + R * 0.105 - rh2 / 2 + lookY, rw2, rh2, rh2 * 0.38, 0);
            return;
        }

        if (mode === 'bot') {
            var bw2 = baseW;
            var bh2 = baseH;
            var bx2 = Math.sin(t * 1.05 + phase) * R * 0.055;
            ledBlock(ctx, R, -eyeX - bw2 / 2 + bx2, eyeY - bh2 / 2, bw2, bh2, bw2 * 0.30, 0);
            ledBlock(ctx, R, eyeX - bw2 / 2 + bx2, eyeY - bh2 / 2, bw2, bh2, bw2 * 0.30, 0);
            return;
        }

        if (mode === 'surprised') {
            var uw = R * 0.33;
            var uh = R * 0.435;
            ledBlock(ctx, R, -eyeX - uw / 2, eyeY - uh / 2, uw, uh, uw * 0.36, 0);
            ledBlock(ctx, R, eyeX - uw / 2, eyeY - uh / 2, uw, uh, uw * 0.36, 0);
            return;
        }

        if (mode === 'angry') {
            var aw = R * 0.33;
            var ah = R * 0.185;
            var ay = eyeY + R * 0.015;
            ledBlock(ctx, R, -eyeX - aw / 2, ay - ah / 2, aw, ah, ah * 0.42, 0.38);
            ledBlock(ctx, R, eyeX - aw / 2, ay - ah / 2, aw, ah, ah * 0.42, -0.38);
            return;
        }

        /* calm：图2 基础方块 LED 眼，带视线漂移和眨眼 */
        var lookXc = 0;
        var lookYc = 0;
        if (item.eyes && item.eyes[0] && item.eyes[1]) {
            lookXc = (item.eyes[0].x + item.eyes[1].x) * 0.5 * R * 0.055;
            lookYc = (item.eyes[0].y + item.eyes[1].y) * 0.5 * R * 0.028;
        }
        var blink = (item.eyes && item.eyes[0]) ? item.eyes[0].blink || 0 : 0;
        var cw2 = baseW;
        var ch2 = baseH;
        if (blink > 0.01) ch2 *= Math.max(0.16, 1 - blink * 0.86);
        ledBlock(ctx, R, -eyeX - cw2 / 2 + lookXc, eyeY - ch2 / 2 + lookYc, cw2, ch2, cw2 * 0.30, 0);
        ledBlock(ctx, R, eyeX - cw2 / 2 + lookXc, eyeY - ch2 / 2 + lookYc, cw2, ch2, cw2 * 0.30, 0);
    }

    function drawBadgeMouth(ctx, R, item, conf, compact) {
        var kind = badgeMouthKind(item, conf);
        var y = R * 0.295;
        var w = R * 0.18;
        var lw = Math.max(1.1, R * 0.066);

        ledStroke(ctx, R, lw, function () {
            ctx.beginPath();
            if (kind === 'smile') {
                var sw = R * 0.215;
                ctx.moveTo(-sw, y - R * 0.035);
                ctx.quadraticCurveTo(0, y + R * 0.115, sw, y - R * 0.035);
            } else if (kind === 'soft') {
                ctx.moveTo(-w * 0.9, y - R * 0.012);
                ctx.quadraticCurveTo(0, y + R * 0.062, w * 0.9, y - R * 0.012);
            } else if (kind === 'flat') {
                ctx.moveTo(-w * 0.72, y + R * 0.015);
                ctx.lineTo(w * 0.72, y + R * 0.015);
            } else if (kind === 'frown') {
                ctx.moveTo(-w, y + R * 0.060);
                ctx.quadraticCurveTo(0, y - R * 0.050, w, y + R * 0.060);
            } else if (kind === 'wave') {
                ctx.moveTo(-w, y + R * 0.015);
                ctx.quadraticCurveTo(-w * 0.45, y - R * 0.060, 0, y + R * 0.012);
                ctx.quadraticCurveTo(w * 0.45, y + R * 0.075, w, y - R * 0.008);
            } else if (kind === 'smallO' || kind === 'O') {
                var mr = R * (kind === 'O' ? 0.086 : 0.060);
                ctx.ellipse(0, y + R * 0.02, mr, mr * 1.12, 0, 0, TAU);
            } else {
                ctx.moveTo(-w * 0.7, y);
                ctx.lineTo(w * 0.7, y);
            }
        }, 0.34);
    }

    function drawBadgeGlyphs(ctx, R, item, conf, compact) {
        var mood = item.mood;
        var fx = variantFx(item.variant);
        var isBot = item.variant === 'bot';
        if (isBot) return;

        if (mood === 'curious' || mood === 'thinking') {
            var qx = R * 0.595;
            var qy = R * -0.320;
            var qr = R * 0.096;
            ledStroke(ctx, R, Math.max(1, R * 0.050), function () {
                ctx.beginPath();
                ctx.arc(qx, qy - R * 0.025, qr, Math.PI * 0.92, Math.PI * 2.25);
                ctx.quadraticCurveTo(qx + qr * 0.10, qy + R * 0.062, qx, qy + R * 0.100);
                ctx.moveTo(qx, qy + R * 0.200);
                ctx.lineTo(qx, qy + R * 0.215);
            }, 0.34);
        }

        if (mood === 'sleepy' && fx === 'none') {
            var zx = R * 0.56;
            var zy = R * -0.365;
            var zs = R * 0.115;
            ledStroke(ctx, R, Math.max(0.9, R * 0.044), function () {
                ctx.beginPath();
                ctx.moveTo(zx, zy);
                ctx.lineTo(zx + zs, zy);
                ctx.lineTo(zx, zy + zs);
                ctx.lineTo(zx + zs, zy + zs);
                var z2 = zs * 0.66;
                var z2x = zx + R * 0.125;
                var z2y = zy - R * 0.105;
                ctx.moveTo(z2x, z2y);
                ctx.lineTo(z2x + z2, z2y);
                ctx.lineTo(z2x, z2y + z2);
                ctx.lineTo(z2x + z2, z2y + z2);
            }, 0.34);
        }
    }

    function drawBadgeRobot(ctx, R, item, conf, compact) {
        var t = item.time;
        var phase = item.phase;

        /* 图1廓形：横向圆角矩形屏幕框（深蓝灰外壳 + 浅蓝灰内圈 + 暖黑屏 + 青蓝底反光） */
        var W = R * 2.24;
        var H = R * 1.46;
        var fx0 = -W / 2;
        var fy0 = -H / 2;
        var fr = H * 0.47;

        ctx.save();
        ctx.shadowColor = 'rgba(8,12,18,0.42)';
        ctx.shadowBlur = R * 0.18;
        ctx.shadowOffsetY = R * 0.035;
        var fg = ctx.createLinearGradient(0, fy0, 0, fy0 + H);
        fg.addColorStop(0, '#5a6674');
        fg.addColorStop(0.30, '#38434f');
        fg.addColorStop(0.72, '#28323d');
        fg.addColorStop(1, '#18202a');
        ctx.fillStyle = fg;
        roundedRect(ctx, fx0, fy0, W, H, fr);
        ctx.fill();
        ctx.restore();

        ctx.strokeStyle = 'rgba(8,12,17,0.62)';
        ctx.lineWidth = Math.max(0.7, R * 0.032);
        roundedRect(ctx, fx0, fy0, W, H, fr);
        ctx.stroke();

        /* 外壳上缘高光 */
        ctx.strokeStyle = 'rgba(190,211,228,0.30)';
        ctx.lineWidth = Math.max(0.55, R * 0.024);
        roundedRect(ctx, fx0 + R * 0.025, fy0 + R * 0.025, W - R * 0.05, H - R * 0.05, fr - R * 0.025);
        ctx.stroke();

        /* 浅蓝灰内圈 */
        var rimInset = R * 0.080;
        var rg = ctx.createLinearGradient(0, fy0 + rimInset, 0, fy0 + H - rimInset);
        rg.addColorStop(0, '#cddde8');
        rg.addColorStop(0.42, '#a3bac9');
        rg.addColorStop(1, '#6d8699');
        ctx.fillStyle = rg;
        roundedRect(ctx, fx0 + rimInset, fy0 + rimInset, W - rimInset * 2, H - rimInset * 2, fr - rimInset * 0.9);
        ctx.fill();

        /* 内圈与屏幕之间的暗槽 */
        var gapInset = R * 0.145;
        ctx.fillStyle = '#141d26';
        roundedRect(ctx, fx0 + gapInset, fy0 + gapInset, W - gapInset * 2, H - gapInset * 2, fr - gapInset * 0.9);
        ctx.fill();

        /* 屏幕本体 */
        var inset = R * 0.180;
        var sx = fx0 + inset;
        var sy = fy0 + inset;
        var sw = W - inset * 2;
        var sh = H - inset * 2;
        var sr = Math.min(fr - inset * 0.88, sh * 0.47);

        ctx.save();
        roundedRect(ctx, sx, sy, sw, sh, sr);
        ctx.clip();

        var sg = ctx.createLinearGradient(0, sy, 0, sy + sh);
        sg.addColorStop(0, '#3b2518');
        sg.addColorStop(0.48, '#24170f');
        sg.addColorStop(1, '#150e0a');
        ctx.fillStyle = sg;
        ctx.fillRect(sx, sy, sw, sh);

        /* 左上暖棕反光 */
        var warm = ctx.createRadialGradient(sx + sw * 0.17, sy + sh * 0.20, 0, sx + sw * 0.17, sy + sh * 0.20, sw * 0.42);
        warm.addColorStop(0, 'rgba(170,102,46,0.46)');
        warm.addColorStop(0.5, 'rgba(125,68,28,0.15)');
        warm.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = warm;
        ctx.fillRect(sx, sy, sw, sh);

        /* 屏幕下缘青蓝色弧形反光 */
        var waveY = sy + sh * 0.68;
        var wg = ctx.createLinearGradient(0, waveY, 0, sy + sh);
        wg.addColorStop(0, '#214e57');
        wg.addColorStop(0.55, '#153a43');
        wg.addColorStop(1, '#0c2730');
        ctx.fillStyle = wg;
        ctx.beginPath();
        ctx.moveTo(sx, sy + sh);
        ctx.lineTo(sx, waveY + sh * 0.025);
        ctx.quadraticCurveTo(sx + sw * 0.24, waveY - sh * 0.065, sx + sw * 0.52, waveY + sh * 0.02);
        ctx.quadraticCurveTo(sx + sw * 0.78, waveY + sh * 0.10, sx + sw, waveY - sh * 0.04);
        ctx.lineTo(sx + sw, sy + sh);
        ctx.closePath();
        ctx.fill();

        /* 玻璃高光与屏幕内蓝色环境光 */
        var glass = ctx.createLinearGradient(sx, sy, sx + sw * 0.60, sy + sh);
        glass.addColorStop(0, 'rgba(255,236,218,0.11)');
        glass.addColorStop(0.30, 'rgba(255,255,255,0.02)');
        glass.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = glass;
        ctx.fillRect(sx, sy, sw, sh);

        var amb = ctx.createRadialGradient(0, -R * 0.04, R * 0.04, 0, -R * 0.04, R * 0.95);
        amb.addColorStop(0, 'rgba(42,155,255,0.20)');
        amb.addColorStop(0.58, 'rgba(28,105,220,0.06)');
        amb.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = amb;
        ctx.fillRect(sx, sy, sw, sh);

        if (!compact && item.variant === 'bot') {
            var p = (t * 0.36 + phase) % 1;
            var scanY = sy + sh * (0.10 + p * 0.80);
            var scan = ctx.createLinearGradient(sx, 0, sx + sw, 0);
            scan.addColorStop(0, 'rgba(100,215,255,0)');
            scan.addColorStop(0.3, 'rgba(100,215,255,0.36)');
            scan.addColorStop(0.7, 'rgba(100,215,255,0.36)');
            scan.addColorStop(1, 'rgba(100,215,255,0)');
            ctx.fillStyle = scan;
            ctx.fillRect(sx, scanY - R * 0.032, sw, R * 0.064);
        }

        /* 蓝色发光 LED 表情（裁切在屏幕内） */
        drawBadgeEyes(ctx, R, item, conf, compact);
        drawBadgeMouth(ctx, R, item, conf, compact);
        drawBadgeGlyphs(ctx, R, item, conf, compact);
        ctx.restore();

        /* 屏幕暗边 + 内圈亮边 */
        ctx.strokeStyle = 'rgba(7,11,16,0.55)';
        ctx.lineWidth = Math.max(0.6, R * 0.024);
        roundedRect(ctx, sx, sy, sw, sh, sr);
        ctx.stroke();

        ctx.strokeStyle = 'rgba(215,236,248,0.38)';
        ctx.lineWidth = Math.max(0.5, R * 0.018);
        roundedRect(ctx, fx0 + rimInset + R * 0.015, fy0 + rimInset + R * 0.015,
            W - (rimInset + R * 0.015) * 2, H - (rimInset + R * 0.015) * 2,
            fr - (rimInset + R * 0.015) * 0.9);
        ctx.stroke();

        /* bot 状态：屏幕四角取景框 */
        if (item.variant === 'bot') {
            ctx.save();
            ctx.strokeStyle = 'rgba(145,230,255,0.74)';
            ctx.lineWidth = Math.max(0.8, R * 0.034);
            ctx.lineCap = 'round';
            ctx.shadowColor = BADGE_GLOW;
            ctx.shadowBlur = R * 0.12;
            var bx = sx + R * 0.16;
            var by = sy + R * 0.18;
            var bw = sx + sw - R * 0.16;
            var bh = sy + sh - R * 0.18;
            var bl = R * 0.105;
            [[bx, by, 1, 1], [bw, by, -1, 1], [bx, bh, 1, -1], [bw, bh, -1, -1]].forEach(function (c) {
                ctx.beginPath();
                ctx.moveTo(c[0] + c[2] * bl, c[1]);
                ctx.lineTo(c[0], c[1]);
                ctx.lineTo(c[0], c[1] + c[3] * bl);
                ctx.stroke();
            });
            ctx.restore();
        }
    }

    function drawRobot(ctx, w, h, item, compact) {
        var t = item.time;
        var phase = item.phase;
        var s = Math.min(w, h);
        var cx = w / 2;
        var cy = h * (compact ? 0.5 : 0.525);
        var R = s * (compact ? 0.415 : 0.350);
        var conf = FACE[item.mood] || FACE.calm;

        var bobAmp = item.mood === 'sleepy' ? 0.010 : (item.mood === 'surprised' ? 0.048 : 0.032);
        var bob = Math.sin(t * (item.mood === 'happy' ? 2.15 : 1.65) + phase) * R * bobAmp;
        var tilt = Math.sin(t * 0.78 + phase) * (item.mood === 'sleepy' ? 0.014 : 0.022);
        if (item.mood === 'curious') tilt += Math.sin(t * 1.22 + phase + 0.6) * 0.046;
        if (item.mood === 'angry') tilt += Math.sin(t * 19 + phase) * 0.008;

        var breath = item.breath || 0;
        var squash = item.squash || 0;
        var sx = 1 + breath * 0.010 + squash * 0.060;
        var sy = 1 - breath * 0.008 - squash * 0.052;

        ctx.save();
        ctx.translate(cx, cy + bob);
        ctx.rotate(tilt);
        ctx.scale(sx, sy);

        var fxR = R * 1.18;
        drawFxBack(ctx, fxR, t, phase, item, conf, compact);
        drawBadgeRobot(ctx, R, item, conf, compact);
        drawFxFront(ctx, fxR, t, phase, item, conf, compact);

        ctx.restore();
    }

    function hexToRgba(hex, alpha) {
        var h = String(hex || GLOW_DEFAULT).replace('#', '');
        if (h.length === 3) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
        var num = parseInt(h, 16);
        if (isNaN(num)) return 'rgba(255,196,107,' + alpha + ')';
        var r = (num >> 16) & 255;
        var g = (num >> 8) & 255;
        var b = num & 255;
        return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
    }

    /* ---------- 动画引擎 ---------- */

    function Avatar(canvas, options) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.options = options || {};
        this.mood = MOOD_LABELS[this.options.mood] ? this.options.mood : 'calm';
        this.variant = variantFromIcon(this.options.variant || '');
        if (this.variant) this.mood = ICON_VARIANT[this.variant].mood;
        this.followPointer = !!this.options.followPointer;
        this.seed = typeof this.options.seed === 'number' ? this.options.seed : Math.random();
        this.size = this.options.size || 0;
        this.compact = !!this.options.compact;
        this.phase = this.seed * TAU;
        this.time = 0;
        this.last = 0;
        this.visible = true;
        this.destroyed = false;
        this.w = 0;
        this.h = 0;
        this.dpr = 1;
        this.pointerX = 0;
        this.pointerY = 0;
        this.targetX = 0;
        this.targetY = 0;
        this.nextBlink = 1.5 + this.seed * 3.5;
        this.blinkStart = -10;
        this.blinkDur = 0.16;
        this.eyes = [{ x: 0, y: 0, blink: 0 }, { x: 0, y: 0, blink: 0 }];
        this.breath = 0;
        this.squash = 0;
        this.squashVel = 0;
        this.prevMood = this.mood;
        this.resize();
        this._onPointer = this.onPointer.bind(this);
        if (this.followPointer) {
            window.addEventListener('pointermove', this._onPointer, { passive: true });
        }
    }

    Avatar.prototype.onPointer = function (e) {
        var rect = this.canvas.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        this.targetX = clamp(((e.clientX - rect.left) / rect.width) * 2 - 1, -1, 1);
        this.targetY = clamp(((e.clientY - rect.top) / rect.height) * 2 - 1, -1, 1);
    };

    Avatar.prototype.resize = function () {
        if (!this.canvas) return;
        var rect = this.canvas.getBoundingClientRect();
        var w = Math.round(rect.width || this.size || 40);
        var h = Math.round(rect.height || this.size || 40);
        if (!w || !h) { w = h = this.size || 40; }
        var dpr = Math.min(window.devicePixelRatio || 1, 2.5);
        this.w = w;
        this.h = h;
        this.dpr = dpr;
        this.canvas.width = Math.round(w * dpr);
        this.canvas.height = Math.round(h * dpr);
        if (this.ctx) {
            this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
    };

    Avatar.prototype.setMood = function (mood) {
        if (!MOOD_LABELS[mood]) return;
        if (this.mood !== mood) {
            this.squashVel = 1.4;
            this.nextBlink = Math.min(this.nextBlink, 0.6);
        }
        this.mood = mood;
        this.variant = '';
    };

    Avatar.prototype.setVariant = function (icon) {
        var v = variantFromIcon(icon);
        if (!v) return;
        this.variant = v;
        this.mood = ICON_VARIANT[v].mood;
        this.squashVel = 1.2;
    };

    Avatar.prototype.update = function (now) {
        if (!this.last) this.last = now;
        var dt = Math.min(0.05, Math.max(0, (now - this.last) / 1000));
        this.last = now;
        this.time += dt;

        /* pointer 平滑 */
        this.pointerX += (this.targetX - this.pointerX) * Math.min(1, dt * 7);
        this.pointerY += (this.targetY - this.pointerY) * Math.min(1, dt * 7);

        /* 眼球跟随：不跟随指针时做轻微视线漂移 */
        for (var i = 0; i < 2; i++) {
            var side = i === 0 ? -1 : 1;
            var driftX = Math.sin(this.time * 0.9 + this.phase + i * 0.7) * 0.34;
            var driftY = Math.cos(this.time * 0.7 + this.phase + i * 0.5) * 0.18;
            var tx = this.followPointer ? this.pointerX : driftX;
            var ty = this.followPointer ? this.pointerY : driftY;
            this.eyes[i].x += (tx - this.eyes[i].x) * Math.min(1, dt * 6);
            this.eyes[i].y += (ty - this.eyes[i].y) * Math.min(1, dt * 6);
        }

        /* 眨眼 */
        if (this.time >= this.nextBlink) {
            this.blinkStart = this.time;
            this.nextBlink = this.time + 2.2 + Math.random() * 3.6;
            this.blinkDur = 0.13 + Math.random() * 0.06;
        }
        var blink = 0;
        if (this.time >= this.blinkStart && this.time <= this.blinkStart + this.blinkDur) {
            var p = (this.time - this.blinkStart) / this.blinkDur;
            blink = Math.sin(p * Math.PI);
        }
        this.eyes[0].blink = blink;
        this.eyes[1].blink = blink;

        /* 呼吸 */
        this.breath = Math.sin(this.time * 1.9 + this.phase) * 0.5 + 0.5;

        /* 弹性 */
        this.squashVel += (-this.squash * 50 - this.squashVel * 8.5) * dt;
        this.squash += this.squashVel * dt;
        this.squash = clamp(this.squash, -0.25, 0.35);
    };

    Avatar.prototype.draw = function () {
        if (!this.ctx || !this.w || !this.h) return;
        this.ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
        this.ctx.clearRect(0, 0, this.w, this.h);
        var compact = this.compact || Math.min(this.w, this.h) < 30;
        drawRobot(this.ctx, this.w, this.h, this, compact);
    };

    Avatar.prototype.destroy = function () {
        this.destroyed = true;
        if (this.followPointer) {
            window.removeEventListener('pointermove', this._onPointer);
        }
    };

    /* ---------- 全局渲染器 ---------- */

    var Renderer = {
        items: [],
        running: false,
        raf: 0,
        last: 0,
        reduced: false,
        booted: false,
        io: null,

        init: function () {
            if (this.booted) return;
            this.booted = true;
            var mq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
            this.reduced = !!(mq && mq.matches);
            if (mq && mq.addEventListener) {
                mq.addEventListener('change', function (e) {
                    Renderer.setReduced(e.matches);
                });
            }
            if ('IntersectionObserver' in window) {
                this.io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        var item = entry.target.__carefreeAvatar;
                        if (!item) return;
                        item.visible = entry.isIntersecting;
                        if (entry.isIntersecting) {
                            item.resize();
                            if (Renderer.reduced) item.draw();
                            else Renderer.start();
                        }
                    });
                }, { rootMargin: '60px' });
            }
            this.bindGlobal();
        },

        bindGlobal: function () {
            var self = this;
            var onResize = function () {
                clearTimeout(self._rt);
                self._rt = setTimeout(function () { self.resizeAll(); }, 120);
            };
            window.addEventListener('resize', onResize, { passive: true });
            window.addEventListener('orientationchange', onResize);
            window.addEventListener('load', function () { self.attachAll(document); self.refresh(); });
            document.addEventListener('sleek:pjax', function () { self.attachAll(document); self.refresh(); });
            document.addEventListener('visibilitychange', function () {
                if (document.hidden) self.stop();
                else if (!self.reduced) self.start();
            });
        },

        setReduced: function (reduced) {
            this.reduced = !!reduced;
            if (this.reduced) {
                this.stop();
                this.items.forEach(function (item) {
                    if (!item.destroyed) { item.time = 0.45; item.draw(); }
                });
            } else {
                this.start();
            }
        },

        create: function (canvas, options) {
            if (!canvas || !canvas.getContext) return null;
            if (canvas.__carefreeAvatar) return canvas.__carefreeAvatar;
            this.init();
            var item = new Avatar(canvas, options || {});
            canvas.__carefreeAvatar = item;
            this.items.push(item);
            if (this.io) this.io.observe(canvas);
            var self = this;
            requestAnimationFrame(function () {
                item.resize();
                if (self.reduced) item.draw();
                else self.start();
            });
            return item;
        },

        attach: function (host) {
            if (!host) return null;
            var existing = host.querySelector('canvas.status-avatar-canvas');
            if (existing) {
                if (existing.__carefreeAvatar) return existing.__carefreeAvatar;
                existing.remove();
            }
            var icon = host.getAttribute('data-status-icon') || '';
            var canvas = document.createElement('canvas');
            canvas.className = 'status-avatar-canvas';
            canvas.setAttribute('aria-hidden', 'true');
            host.appendChild(canvas);
            host.classList.add('has-avatar');
            var size = host.clientWidth || host.clientHeight || 34;
            return this.create(canvas, {
                mood: moodFromIcon(icon),
                variant: variantFromIcon(icon),
                size: size,
                compact: size < 30,
                seed: (icon.length * 0.13) % 1
            });
        },

        attachAll: function (root) {
            var scope = root || document;
            var hosts = scope.querySelectorAll('[data-status-avatar]');
            for (var i = 0; i < hosts.length; i++) this.attach(hosts[i]);
        },

        resizeAll: function () {
            this.items.forEach(function (item) {
                if (!item.destroyed && item.canvas.isConnected) {
                    item.resize();
                    item.draw();
                }
            });
        },

        start: function () {
            if (this.running || this.reduced) return;
            var anyVisible = this.items.some(function (item) { return !item.destroyed && item.visible && item.canvas.isConnected; });
            if (!anyVisible) return;
            this.running = true;
            this.last = 0;
            var self = this;
            var loop = function (now) {
                if (!self.running) return;
                if (document.hidden) { self.stop(); return; }
                self.tick(now);
                self.raf = requestAnimationFrame(loop);
            };
            this.raf = requestAnimationFrame(loop);
        },

        stop: function () {
            this.running = false;
            if (this.raf) cancelAnimationFrame(this.raf);
            this.raf = 0;
        },

        tick: function (now) {
            var active = false;
            for (var i = 0; i < this.items.length; i++) {
                var item = this.items[i];
                if (item.destroyed || !item.canvas.isConnected) continue;
                if (!item.visible) continue;
                active = true;
                item.update(now);
                if (item.w < 40 && !item.followPointer && item._lastPaint && now - item._lastPaint < 28) {
                    continue;
                }
                item._lastPaint = now;
                item.draw();
            }
            if (!active) this.stop();
        },

        refresh: function () {
            this.attachAll(document);
            this.items.forEach(function (item) {
                if (!item.destroyed && item.canvas.isConnected) {
                    item.resize();
                }
            });
            if (this.reduced) {
                this.items.forEach(function (item) { if (!item.destroyed) item.draw(); });
            } else {
                this.start();
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            Renderer.attachAll(document);
            if (!Renderer.reduced) Renderer.start();
        });
    } else {
        Renderer.attachAll(document);
        if (!Renderer.reduced) Renderer.start();
    }

    window.CarefreeAvatar = {
        create: function (canvas, options) { return Renderer.create(canvas, options); },
        attach: function (host) { return Renderer.attach(host); },
        attachAll: function (root) { return Renderer.attachAll(root); },
        refresh: function () { return Renderer.refresh(); },
        moodFromIcon: moodFromIcon,
        variantFromIcon: variantFromIcon,
        moodLabel: function (key) { return MOOD_LABELS[key] || MOOD_LABELS.calm; },
        moods: MOODS.slice(),
        labels: MOOD_LABELS,
        isReduced: function () { return Renderer.reduced; }
    };
})();