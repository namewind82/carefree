/* 实况图卡片：桌面悬停播放、触屏长按播放、松手/移出回到封面 */
(function () {
  'use strict';

  var touchCard = null;

  function parts(card) {
    return {
      video: card.querySelector('.wx-live-video'),
      bar: card.querySelector('.wx-live-progress i')
    };
  }

  function resetBar(card) {
    var p = parts(card);
    if (p.bar) p.bar.style.transform = 'scaleX(0)';
  }

  function start(card) {
    if (!card || card.__liveOn) return;
    var p = parts(card);
    var v = p.video;
    if (!v) return;
    card.__liveOn = true;
    v.muted = true;
    v.loop = true;
    v.playsInline = true;
    v.setAttribute('playsinline', '');
    v.setAttribute('webkit-playsinline', '');
    try { v.currentTime = 0; } catch (e) {}
    resetBar(card);
    card.classList.add('is-playing');
    var pr;
    try { pr = v.play(); } catch (e) { pr = null; }
    if (pr && typeof pr.catch === 'function') {
      pr.catch(function () {
        if (!card.__liveOn) return;
        card.__liveOn = false;
        card.classList.remove('is-playing');
        resetBar(card);
      });
    }
  }

  function stop(card) {
    if (!card) return;
    if (card === touchCard) touchCard = null;
    if (!card.__liveOn) {
      card.classList.remove('is-playing');
      resetBar(card);
      return;
    }
    card.__liveOn = false;
    card.classList.remove('is-playing');
    resetBar(card);
    var p = parts(card);
    if (p.video) {
      try { p.video.pause(); } catch (e) {}
      try { p.video.currentTime = 0; } catch (e) {}
    }
  }

  function stopAll() {
    var cards = document.querySelectorAll('.wx-live-card');
    for (var i = 0; i < cards.length; i++) stop(cards[i]);
    touchCard = null;
  }

  function cardFrom(target) {
    return target && target.closest ? target.closest('.wx-live-card') : null;
  }

  // 桌面：鼠标移入播放，移出停止
  document.addEventListener('pointerover', function (e) {
    if (e.pointerType !== 'mouse') return;
    var card = cardFrom(e.target);
    if (!card) return;
    if (e.relatedTarget && card.contains(e.relatedTarget)) return;
    start(card);
  });

  document.addEventListener('pointerout', function (e) {
    var card = cardFrom(e.target);
    if (!card) return;
    if (e.relatedTarget && card.contains(e.relatedTarget)) return;
    if (e.pointerType === 'mouse') {
      stop(card);
    } else if (card === touchCard) {
      stop(card);
    }
  });

  // 触屏：按住播放，松手/滑动/取消停止
  document.addEventListener('pointerdown', function (e) {
    if (e.pointerType === 'mouse') return;
    if (e.button && e.button !== 0) return;
    var card = cardFrom(e.target);
    if (!card) return;
    touchCard = card;
    start(card);
  });

  function endTouch(e) {
    if (e.pointerType === 'mouse') return;
    var card = cardFrom(e.target) || touchCard;
    if (card) stop(card);
  }
  document.addEventListener('pointerup', endTouch);
  document.addEventListener('pointercancel', endTouch);

  window.addEventListener('scroll', function () {
    if (touchCard) stop(touchCard);
  }, { passive: true });

  // 键盘：按住空格 / 回车播放，松开停止
  document.addEventListener('keydown', function (e) {
    if (e.key !== ' ' && e.key !== 'Spacebar' && e.key !== 'Enter') return;
    var card = cardFrom(e.target);
    if (!card) return;
    e.preventDefault();
    if (e.repeat) return;
    start(card);
  });

  document.addEventListener('keyup', function (e) {
    if (e.key !== ' ' && e.key !== 'Spacebar' && e.key !== 'Enter') return;
    var card = cardFrom(e.target);
    if (!card) return;
    e.preventDefault();
    stop(card);
  });

  // 长按不弹出系统菜单 / 不触发图片拖拽
  document.addEventListener('contextmenu', function (e) {
    if (cardFrom(e.target)) e.preventDefault();
  });
  document.addEventListener('dragstart', function (e) {
    if (cardFrom(e.target)) e.preventDefault();
  });

  // 播放进度
  document.addEventListener('timeupdate', function (e) {
    var v = e.target;
    if (!v || !v.classList || !v.classList.contains('wx-live-video')) return;
    var card = v.closest('.wx-live-card');
    if (!card || !card.classList.contains('is-playing')) return;
    var bar = card.querySelector('.wx-live-progress i');
    if (!bar) return;
    var d = v.duration;
    var r = (isFinite(d) && d > 0) ? Math.min(1, Math.max(0, v.currentTime / d)) : 0;
    bar.style.transform = 'scaleX(' + r + ')';
  }, true);

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) stopAll();
  });

  window.addEventListener('pagehide', stopAll);
  document.addEventListener('sleek:before-pjax', stopAll);
})();
