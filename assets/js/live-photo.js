/* 实况图卡片：桌面悬停播放、触屏长按播放、松手/移出回到封面 */
(function () {
  'use strict';

  var touchCard = null;

  var SOUND_SVG = '<svg class="wx-live-sound-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 9.5v5h3.2l4.3 3.6V5.9L7.2 9.5H4Z" fill="currentColor" stroke="none"/><path d="M15 9.2a4.2 4.2 0 0 1 0 5.6M17.7 6.6a8 8 0 0 1 0 10.8"/></svg>'
    + '<svg class="wx-live-sound-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 9.5v5h3.2l4.3 3.6V5.9L7.2 9.5H4Z" fill="currentColor" stroke="none"/><path d="M16.2 9.2l4.6 5.6M20.8 9.2l-4.6 5.6"/></svg>';

  function parts(card) {
    return {
      video: card.querySelector('.wx-live-video'),
      bar: card.querySelector('.wx-live-progress i')
    };
  }

  function ensureSoundButton(card) {
    if (!card) return;
    var btn = card.querySelector('.wx-live-sound');
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'wx-live-sound';
      btn.innerHTML = SOUND_SVG;
      card.appendChild(btn);
    }
    var v = card.querySelector('.wx-live-video');
    if (v) v.muted = !card.__liveSoundOn;
    syncSound(card);
  }

  function syncSound(card) {
    if (!card) return;
    var on = !!card.__liveSoundOn;
    var btn = card.querySelector('.wx-live-sound');
    if (btn) {
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      btn.setAttribute('aria-label', on ? '关闭声音' : '打开声音');
      btn.setAttribute('title', on ? '关闭声音' : '打开声音');
    }
    var v = card.querySelector('.wx-live-video');
    if (v) v.muted = !on;
  }

  function resetBar(card) {
    var p = parts(card);
    if (p.bar) p.bar.style.transform = 'scaleX(0)';
  }

  function setCue(card, text) {
    var cue = card ? card.querySelector('.wx-live-cue-hover') : null;
    if (!cue) return;
    if (!cue.__liveDefaultText) cue.__liveDefaultText = cue.textContent || '悬停播放';
    cue.textContent = text || cue.__liveDefaultText;
  }

  function fail(card) {
    if (!card) return;
    card.__liveOn = false;
    card.classList.remove('is-playing');
    resetBar(card);
  }

  function start(card) {
    if (!card || card.__liveOn) return;
    ensureSoundButton(card);
    var p = parts(card);
    var v = p.video;
    if (!v) return;
    card.__liveOn = true;
    /* 默认静音播放；点击右上角声音按钮后带原声播放 */
    v.muted = !card.__liveSoundOn;
    v.volume = 1;
    v.loop = true;
    v.playsInline = true;
    v.setAttribute('playsinline', '');
    v.setAttribute('webkit-playsinline', '');
    try { v.currentTime = 0; } catch (e) {}
    resetBar(card);
    setCue(card, null);
    card.classList.add('is-playing');
    syncSound(card);
    play(card, true);
  }

  function play(card, muteFallback) {
    var p = parts(card);
    var v = p.video;
    if (!v) return;
    var pr;
    try { pr = v.play(); } catch (e) { pr = null; }
    if (pr && typeof pr.catch === 'function') {
      pr.catch(function () {
        if (!card.__liveOn) return;
        if (muteFallback && card.__liveSoundOn) {
          card.__liveSoundOn = false;
          v.muted = true;
          syncSound(card);
          var pr2;
          try { pr2 = v.play(); } catch (e) { pr2 = null; }
          if (pr2 && typeof pr2.catch === 'function') {
            pr2.catch(function () {
              if (!card.__liveOn) return;
              fail(card);
              setCue(card, '点击播放');
            });
          }
          return;
        }
        fail(card);
        setCue(card, '点击播放');
      });
    }
  }

  function toggleSound(card) {
    if (!card) return;
    ensureSoundButton(card);
    var p = parts(card);
    var v = p.video;
    if (!v) return;
    card.__liveSoundOn = !card.__liveSoundOn;
    v.muted = !card.__liveSoundOn;
    v.volume = 1;
    syncSound(card);
    if (!card.__liveSoundOn) return;

    // 同一时间只让一张实况图出声
    var cards = document.querySelectorAll('.wx-live-card');
    for (var i = 0; i < cards.length; i++) {
      if (cards[i] !== card) stop(cards[i]);
    }
    if (!card.__liveOn) {
      start(card);
    } else {
      setCue(card, null);
      play(card, true);
    }
  }

  function stop(card) {
    if (!card) return;
    if (card === touchCard) touchCard = null;
    card.__liveSoundOn = false;
    syncSound(card);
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
    setCue(card, null);
  }

  function stopAll() {
    var cards = document.querySelectorAll('.wx-live-card');
    for (var i = 0; i < cards.length; i++) stop(cards[i]);
    touchCard = null;
  }

  function cardFrom(target) {
    return target && target.closest ? target.closest('.wx-live-card') : null;
  }

  function soundButtonFrom(target) {
    return target && target.closest ? target.closest('.wx-live-sound') : null;
  }

  // 桌面：鼠标移入播放，移出停止
  document.addEventListener('pointerover', function (e) {
    if (e.pointerType !== 'mouse') return;
    var card = cardFrom(e.target);
    if (!card) return;
    if (e.relatedTarget && card.contains(e.relatedTarget)) return;
    ensureSoundButton(card);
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

  var lastPointer = 'mouse';

  // 触屏：按住播放，松手/滑动/取消停止
  document.addEventListener('pointerdown', function (e) {
    lastPointer = e.pointerType || 'mouse';
    if (e.pointerType === 'mouse') return;
    if (e.button && e.button !== 0) return;
    if (soundButtonFrom(e.target)) return;
    var card = cardFrom(e.target);
    if (!card) return;
    touchCard = card;
    start(card);
  });

  function endTouch(e) {
    if (e.pointerType === 'mouse') return;
    if (soundButtonFrom(e.target)) return;
    var card = cardFrom(e.target) || touchCard;
    if (card) stop(card);
  }
  document.addEventListener('pointerup', endTouch);
  document.addEventListener('pointercancel', endTouch);

  window.addEventListener('scroll', function () {
    if (touchCard) stop(touchCard);
  }, { passive: true });

  // 点击声音按钮：默认静音，点击后带声音播放，再点静音
  document.addEventListener('click', function (e) {
    var sbtn = soundButtonFrom(e.target);
    if (sbtn) {
      e.preventDefault();
      var scard = cardFrom(sbtn);
      if (scard) toggleSound(scard);
      return;
    }
    // 桌面点击：悬停被浏览器拦截播放时，点击重新播放
    if (e.pointerType && e.pointerType !== 'mouse') return;
    if (lastPointer !== 'mouse') return;
    var card = cardFrom(e.target);
    if (!card) return;
    var p = parts(card);
    if (!p.video) return;
    if (card.__liveOn && !p.video.paused) return;
    stop(card);
    start(card);
  });

  // 键盘：按住空格 / 回车播放，松开停止
  document.addEventListener('keydown', function (e) {
    if (e.key !== ' ' && e.key !== 'Spacebar' && e.key !== 'Enter') return;
    if (soundButtonFrom(e.target)) return;
    var card = cardFrom(e.target);
    if (!card) return;
    e.preventDefault();
    if (e.repeat) return;
    start(card);
  });

  document.addEventListener('keyup', function (e) {
    if (e.key !== ' ' && e.key !== 'Spacebar' && e.key !== 'Enter') return;
    if (soundButtonFrom(e.target)) return;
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

  function ensureAll() {
    var cards = document.querySelectorAll('.wx-live-card');
    for (var i = 0; i < cards.length; i++) ensureSoundButton(cards[i]);
  }

  ensureAll();
  document.addEventListener('DOMContentLoaded', ensureAll);
  document.addEventListener('sleek:pjax', ensureAll);
  document.addEventListener('pjax:end', ensureAll);

  if (window.MutationObserver && document.body) {
    var mo = new MutationObserver(function (mutations) {
      for (var i = 0; i < mutations.length; i++) {
        var added = mutations[i].addedNodes;
        for (var j = 0; j < added.length; j++) {
          var node = added[j];
          if (!node || node.nodeType !== 1) continue;
          if (node.classList && node.classList.contains('wx-live-card')) ensureSoundButton(node);
          else if (node.querySelectorAll) {
            var cards = node.querySelectorAll('.wx-live-card');
            for (var k = 0; k < cards.length; k++) ensureSoundButton(cards[k]);
          }
        }
      }
    });
    mo.observe(document.body, { childList: true, subtree: true });
  }
})();
