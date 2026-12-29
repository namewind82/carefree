/* ==========================================================================
   Carefree 主题 · 侧边栏导航脚本
   仅在后台将「导航栏位置」设为侧边栏时加载；保留顶部导航 DOM 作为数据源。
   ========================================================================== */
(function () {
  'use strict';

  var sidebarConfig = window.__carefreeSidebar || {};
  var socialState = {
    qq: String(sidebarConfig.qq == null ? '' : sidebarConfig.qq),
    github: String(sidebarConfig.github == null ? '' : sidebarConfig.github)
  };

  function setInlineStyle(el, prop, value) {
    if (el.style[prop] !== value) el.style[prop] = value;
  }

  function positionRail(rail, doc) {
    if (!rail || !doc) return;
    var shell = doc.querySelector('.page-shell') || doc.querySelector('.site-main');
    var rect = shell ? shell.getBoundingClientRect() : null;
    var railW = 198;
    var left = rect ? Math.round(rect.left - railW) : Math.round((doc.documentElement.clientWidth - 760) / 2 - railW);
    if (left < 8) left = 8;
    setInlineStyle(rail, 'left', left + 'px');

    /* 侧栏始终贴住视口顶部：只用视口高度，不随页面滚动位置变化，避免滚动时跳动 */
    var viewportH = doc.documentElement.clientHeight || window.innerHeight || 900;
    setInlineStyle(rail, 'top', '0px');
    setInlineStyle(rail, 'height', viewportH + 'px');
    rail.classList.toggle('xs-compact', viewportH < 700);

    /* 内容不足一屏时让页面与侧栏一起铺满视口，页脚沉到页面底部（按元素自身高度判断，与滚动无关） */
    if (rect && rect.height > 200 && rect.height < viewportH - 40 && !shell.classList.contains('xs-fill')) {
      shell.classList.add('xs-fill');
    }
  }

  /* ---------- 音乐：歌曲栏 + 歌词同步 ---------- */
  var LRC_TAG = /\[(\d{1,3}):(\d{1,2})(?:[.:](\d{1,3}))?\]/g;
  var musicState = { key: '', track: null, lyrics: [], loading: false, reqSeq: 0, started: false, lyricLinesRef: null, lyricEls: null, lyricIdx: -1, lyricY: null };
  var XS_PLAY_SVG = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8.5 5.6v12.8L19 12z"/></svg>';
  var XS_PAUSE_SVG = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6.5" y="5" width="3.6" height="14" rx="1.2"/><rect x="13.9" y="5" width="3.6" height="14" rx="1.2"/></svg>';

  function fmtTime(sec) {
    if (!isFinite(sec) || sec < 0) sec = 0;
    var m = Math.floor(sec / 60);
    var s = Math.floor(sec % 60);
    return m + ':' + (s < 10 ? '0' : '') + s;
  }

  function parseLyrics(raw) {
    var out = [];
    if (!raw) return out;
    raw.split(/\r?\n/).forEach(function (line) {
      var text = line.replace(LRC_TAG, '').trim();
      if (!text) return;
      if (/^(作词|作曲|编曲|制作人|录音|混音|母带|吉他|贝斯|鼓|和声|弦乐|OP|SP)\s*[:：]/i.test(text)) return;
      var tag;
      LRC_TAG.lastIndex = 0;
      while ((tag = LRC_TAG.exec(line))) {
        var minutes = parseInt(tag[1], 10) || 0;
        var seconds = parseInt(tag[2], 10) || 0;
        var fraction = tag[3] ? parseInt((tag[3] + '00').slice(0, 3), 10) / 1000 : 0;
        out.push({ time: minutes * 60 + seconds + fraction, text: text });
      }
    });
    out.sort(function (a, b) { return a.time - b.time; });
    return out;
  }

  function readPlaylist(doc) {
    var el = doc.getElementById('sleek-music-playlist');
    if (!el) return [];
    try {
      var data = JSON.parse(el.textContent || '[]');
      return Array.isArray(data) ? data : [];
    } catch (e) { return []; }
  }

  function escHtml(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function positionPlaylistPop(doc) {
    var pop = doc && doc.getElementById('xs-playlist-pop');
    var rail = doc && doc.getElementById('xs-rail');
    if (!pop || !rail) return;
    var vh = doc.documentElement.clientHeight || window.innerHeight || 900;
    var vw = doc.documentElement.clientWidth || window.innerWidth || 1440;
    var list = pop.querySelector('.xs-pop-list');
    if (list) {
      var head = pop.querySelector('.xs-pop-head');
      var foot = pop.querySelector('.xs-pop-foot');
      var fixedH = (head ? head.offsetHeight : 62) + (foot ? foot.offsetHeight : 34);
      var maxList = Math.min(392, Math.max(120, vh - 24 - fixedH));
      list.style.maxHeight = maxList + 'px';
    }
    var rr = rail.getBoundingClientRect();
    var anchor = rail.querySelector('.xs-player') || rail.querySelector('.xs-song');
    var ar = anchor ? anchor.getBoundingClientRect() : rr;
    var w = pop.offsetWidth || 304;
    var h = pop.offsetHeight || 460;
    var left = Math.round(rr.right + 12);
    if (left + w > vw - 12) left = Math.max(12, Math.round(rr.left - w - 12));
    var availBottom = Math.min(vh, Math.round(rr.bottom));
    var top = Math.round(ar.top - 24);
    top = Math.max(12, Math.min(top, Math.max(12, availBottom - h - 12)));
    pop.style.left = left + 'px';
    pop.style.top = top + 'px';
    var q = rail.querySelector('.xs-queue');
    if (q) {
      var qr = q.getBoundingClientRect();
      var ay = Math.max(26, Math.min(h - 26, Math.round(qr.top + qr.height / 2 - top)));
      pop.style.setProperty('--arrow-y', ay + 'px');
    }
  }

  function buildPlaylistPop(doc) {
    var old = doc.getElementById('xs-playlist-pop');
    if (old) old.remove();
    var rail = doc.getElementById('xs-rail');
    var playlist = readPlaylist(doc);
    musicState.popIdx = -2;
    musicState.started = false;

    var items = playlist.map(function (t, i) {
      var cover = String((t && t.cover) || '').replace(/^http:\/\//, 'https://');
      var num = (i + 1 < 10 ? '0' : '') + (i + 1);
      return '<button type="button" class="xs-pop-item" role="option" aria-selected="false" data-xs-track="' + i + '">' +
        '<span class="xs-pop-idx"><span class="xs-pop-num">' + num + '</span><span class="xs-pop-eq" aria-hidden="true"><i></i><i></i><i></i></span></span>' +
        '<span class="xs-pop-art">' + (cover ? '<img src="' + escHtml(cover) + '" alt="" loading="lazy">' : '') + '</span>' +
        '<span class="xs-pop-meta"><span class="xs-pop-name">' + escHtml((t && t.title) || '未知曲目') + '</span><span class="xs-pop-singer">' + escHtml((t && t.artist) || '未知歌手') + '</span></span>' +
      '</button>';
    }).join('');

    var pop = doc.createElement('div');
    pop.id = 'xs-playlist-pop';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-label', '歌曲栏');
    pop.setAttribute('aria-hidden', 'true');
    pop.innerHTML =
      '<div class="xs-pop-head">' +
        '<div>' +
          '<div class="xs-pop-kicker">PLAYLIST</div>' +
          '<div class="xs-pop-title-row"><h3 class="xs-pop-title">歌曲栏</h3><span class="xs-pop-count">共 ' + playlist.length + ' 首</span></div>' +
        '</div>' +
        '<button class="xs-pop-close" type="button" data-action="close-playlist" aria-label="关闭歌曲栏" title="关闭"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' +
      '</div>' +
      '<div class="xs-pop-list" role="listbox" aria-label="歌单">' + (items || '<div class="xs-pop-empty">歌单暂时为空</div>') + '</div>' +
      '<div class="xs-pop-foot"><span><b>●</b> 轻触曲目切换歌曲</span><span>' + playlist.length + ' 首</span></div>';
    doc.body.appendChild(pop);

    var qc = rail && rail.querySelector('.xs-queue-count');
    if (qc) qc.textContent = playlist.length ? playlist.length + ' 首' : '暂无曲目';

    var list = pop.querySelector('.xs-pop-list');
    if (list) list.addEventListener('click', function (e) {
      var item = e.target && e.target.closest ? e.target.closest('.xs-pop-item') : null;
      if (!item) return;
      selectPlaylistTrack(doc, parseInt(item.getAttribute('data-xs-track'), 10));
    });
    var closeBtn = pop.querySelector('[data-action="close-playlist"]');
    if (closeBtn) closeBtn.addEventListener('click', function (e) { e.stopPropagation(); setPlaylistOpen(doc, false); });
    Array.prototype.forEach.call(pop.querySelectorAll('.xs-pop-art img'), function (img) {
      img.addEventListener('error', function () { this.style.display = 'none'; });
    });
    positionPlaylistPop(doc);
  }

  function updatePlaylistActive(doc, idx) {
    var pop = doc.getElementById('xs-playlist-pop');
    if (!pop || musicState.popIdx === idx) return;
    musicState.popIdx = idx;
    var items = pop.querySelectorAll('.xs-pop-item');
    for (var i = 0; i < items.length; i++) {
      var on = i === idx;
      items[i].classList.toggle('is-active', on);
      items[i].setAttribute('aria-selected', on ? 'true' : 'false');
    }
    if (pop.classList.contains('is-open')) centerPlaylistActive(doc);
  }

  function centerPlaylistActive(doc) {
    var pop = doc.getElementById('xs-playlist-pop');
    var list = pop ? pop.querySelector('.xs-pop-list') : null;
    var item = list ? list.querySelector('.xs-pop-item.is-active') : null;
    if (!list || !item) return;
    var max = list.scrollHeight - list.clientHeight;
    if (max <= 0) { list.scrollTop = 0; return; }
    var target = item.offsetTop - list.clientHeight / 2 + item.offsetHeight / 2;
    list.scrollTop = Math.max(0, Math.min(max, target));
  }

  function isPlaylistOpen(doc) {
    var pop = doc.getElementById('xs-playlist-pop');
    return !!(pop && pop.classList.contains('is-open'));
  }

  function setPlaylistOpen(doc, open) {
    var pop = doc.getElementById('xs-playlist-pop');
    var rail = doc.getElementById('xs-rail');
    if (!pop || !rail) return;
    pop.classList.toggle('is-open', !!open);
    pop.setAttribute('aria-hidden', open ? 'false' : 'true');
    var q = rail.querySelector('.xs-queue');
    if (q) {
      q.classList.toggle('is-open', !!open);
      q.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (open) {
      if (isMoonOpen(doc)) setMoonOpen(doc, false);
      positionPlaylistPop(doc);
      window.setTimeout(function () {
        if (!pop.isConnected) return;
        positionPlaylistPop(doc);
        centerPlaylistActive(doc);
      }, 30);
    }
  }

  function selectPlaylistTrack(doc, idx) {
    if (!isFinite(idx) || idx < 0) return;
    var btn = doc.querySelector('[data-sm-dock] [data-sm-track="' + idx + '"]') || doc.querySelector('[data-sm-track="' + idx + '"]');
    if (!btn) return;
    btn.click();
    updatePlaylistActive(doc, idx);
    window.setTimeout(syncMusicUI, 120);
    window.setTimeout(syncMusicUI, 420);
    window.setTimeout(syncMusicUI, 1000);
    window.setTimeout(syncMusicUI, 1800);
  }

  function updateLyricsUI(doc) {
    var rail = doc.getElementById('xs-rail');
    if (!rail) return;
    var body = rail.querySelector('.xs-lyrics-body');
    var empty = rail.querySelector('.xs-lyrics-empty');
    if (!body || !empty) return;
    var titleNode = empty.querySelector('.xs-lyrics-empty-title');
    var nextBtn = empty.querySelector('.xs-lyrics-next');

    if (musicState.loading) {
      body.style.visibility = 'hidden';
      empty.classList.add('is-show');
      if (titleNode) titleNode.textContent = '歌词加载中…';
      if (nextBtn) nextBtn.style.display = 'none';
      return;
    }

    var lines = musicState.lyrics;
    if (!lines.length) {
      body.style.visibility = 'hidden';
      empty.classList.add('is-show');
      var track = musicState.track;
      var playlist = readPlaylist(doc);
      var hasMore = playlist.length > 1;
      if (track && track.kind !== '163') {
        if (titleNode) titleNode.textContent = '纯音乐，请欣赏';
        if (nextBtn) { nextBtn.style.display = hasMore ? '' : 'none'; nextBtn.textContent = '换一首'; }
      } else {
        if (titleNode) titleNode.textContent = '暂无歌词';
        if (nextBtn) { nextBtn.style.display = hasMore ? '' : 'none'; nextBtn.textContent = '下一首'; }
      }
      return;
    }

    empty.classList.remove('is-show');
    body.style.visibility = '';
    var audio = doc.querySelector('[data-sm-dock] audio[data-sm-audio]');
    var time = audio && isFinite(audio.currentTime) ? audio.currentTime : 0;
    var idx = 0;
    for (var i = 0; i < lines.length; i++) {
      if (time >= lines[i].time) idx = i; else break;
    }

    var trackEl = body.querySelector('.xs-lyrics-track');
    if (!trackEl) {
      trackEl = doc.createElement('div');
      trackEl.className = 'xs-lyrics-track';
      body.appendChild(trackEl);
    }

    var rebuilt = false;
    if (musicState.lyricLinesRef !== lines) {
      trackEl.innerHTML = '';
      var frag = doc.createDocumentFragment();
      for (var k = 0; k < lines.length; k++) {
        var lineEl = doc.createElement('div');
        lineEl.className = 'xs-lyric-line';
        lineEl.textContent = lines[k].text || '';
        frag.appendChild(lineEl);
      }
      trackEl.appendChild(frag);
      trackEl.style.transition = 'none';
      musicState.lyricLinesRef = lines;
      musicState.lyricEls = trackEl.querySelectorAll('.xs-lyric-line');
      musicState.lyricIdx = -1;
      musicState.lyricY = null;
      rebuilt = true;
    }

    var els = musicState.lyricEls || trackEl.querySelectorAll('.xs-lyric-line');
    if (musicState.lyricIdx !== idx) {
      for (var j = 0; j < els.length; j++) {
        var offset = j - idx;
        els[j].classList.toggle('is-current', offset === 0);
        els[j].classList.toggle('is-near', Math.abs(offset) === 1);
        els[j].classList.toggle('is-far', Math.abs(offset) >= 2);
      }
      musicState.lyricIdx = idx;
    }

    var current = els[idx];
    if (current) {
      var bodyStyle = window.getComputedStyle ? window.getComputedStyle(body) : null;
      var paddingTop = bodyStyle ? (parseFloat(bodyStyle.paddingTop) || 0) : 0;
      var paddingBottom = bodyStyle ? (parseFloat(bodyStyle.paddingBottom) || 0) : 0;
      var visibleH = Math.max(0, body.clientHeight - paddingTop - paddingBottom);
      var center = current.offsetTop + current.offsetHeight / 2;
      var maxY = Math.max(0, trackEl.scrollHeight - visibleH);
      var y = Math.max(0, Math.min(center - visibleH / 2, maxY));
      var yRounded = Math.round(y * 10) / 10;
      if (musicState.lyricY !== yRounded) {
        trackEl.style.transform = 'translate3d(0,' + (-yRounded) + 'px,0)';
        musicState.lyricY = yRounded;
      }
      if (rebuilt) {
        void trackEl.offsetWidth;
        trackEl.style.transition = '';
      }
    }
  }

  function loadTrackLyrics(doc, track) {
    var seq = ++musicState.reqSeq;
    musicState.lyrics = [];
    musicState.loading = false;
    if (!track) { updateLyricsUI(doc); return; }
    if (track.kind !== '163' || !track.id) { updateLyricsUI(doc); return; }
    var dock = doc.querySelector('[data-sm-dock]');
    var endpoint = dock ? (dock.getAttribute('data-sm-lyrics-url') || '') : '';
    if (!endpoint) { updateLyricsUI(doc); return; }
    musicState.loading = true;
    updateLyricsUI(doc);
    fetch(endpoint + '?id=' + encodeURIComponent(String(track.id)), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    }).then(function (response) { return response.json(); }).then(function (data) {
      if (seq !== musicState.reqSeq) return;
      musicState.loading = false;
      musicState.lyrics = data && data.ok ? parseLyrics(data.lrc || '') : [];
      updateLyricsUI(doc);
    }).catch(function () {
      if (seq !== musicState.reqSeq) return;
      musicState.loading = false;
      musicState.lyrics = [];
      updateLyricsUI(doc);
    });
  }

  function warmupAudio(doc) {
    var audio = doc.querySelector('[data-sm-dock] audio[data-sm-audio]');
    if (!audio || !audio.paused || audio.currentTime > 0.05) return;
    if (audio.preload === 'auto' && audio.networkState !== 0) return;
    try {
      audio.preload = 'auto';
      if (audio.networkState === 0 || audio.networkState === 1) audio.load();
    } catch (e) {}
  }

  function togglePlayback(doc) {
    var audio = doc.querySelector('[data-sm-dock] audio[data-sm-audio]');
    if (!audio) return;
    if (audio.paused) {
      try {
        audio.muted = false;
        var p = audio.play();
        if (p && p.catch) p.catch(function () {});
      } catch (e) {}
    } else {
      try { audio.pause(); } catch (e) {}
    }
    window.setTimeout(syncMusicUI, 80);
    window.setTimeout(syncMusicUI, 340);
  }

  function skipTrack(doc, dir) {
    var dock = doc.querySelector('[data-sm-dock]');
    var btn = dock ? dock.querySelector(dir === 'prev' ? '[data-sm-prev]' : '[data-sm-next]') : null;
    if (!btn) return;
    btn.click();
    window.setTimeout(syncMusicUI, 140);
    window.setTimeout(syncMusicUI, 520);
    window.setTimeout(syncMusicUI, 1100);
  }

  function renderSongTitle(node, text) {
    if (!node) return;
    var inner = node.querySelector('.xs-song-title-in');
    if (!inner) {
      inner = document.createElement('span');
      inner.className = 'xs-song-title-in';
      node.textContent = '';
      node.appendChild(inner);
    }
    if (inner.textContent !== text) inner.textContent = text;
    if (node.dataset.marqueeText === text && node.dataset.marqueeWidth === String(node.clientWidth)) return;
    node.dataset.marqueeText = text;
    node.dataset.marqueeWidth = String(node.clientWidth);
    node.classList.remove('is-marquee');
    node.style.removeProperty('--xs-marquee-distance');
    node.style.removeProperty('--xs-marquee-dur');
    var overflow = Math.ceil(inner.scrollWidth - node.clientWidth);
    if (overflow > 1 && node.clientWidth > 0) {
      var dist = overflow + 8;
      var dur = Math.max(6.5, Math.min(15, 4 + dist / 26));
      node.style.setProperty('--xs-marquee-distance', dist + 'px');
      node.style.setProperty('--xs-marquee-dur', dur.toFixed(1) + 's');
      node.classList.add('is-marquee');
    }
  }

  function syncMusicUI() {
    var doc = document;
    if (!doc || !doc.body) return;
    var rail = doc.getElementById('xs-rail');
    if (!rail) return;
    var dock = doc.querySelector('[data-sm-dock]');
    var audio = dock ? dock.querySelector('audio[data-sm-audio]') : null;
    if (!dock || !audio) return;

    var titleNode = rail.querySelector('.xs-song-title');
    var artistNode = rail.querySelector('.xs-song-artist');
    var artImg = rail.querySelector('.xs-song-art img');
    var titleEl = dock.querySelector('.sm-dock-title');
    var artistEl = dock.querySelector('.sm-dock-artist');
    var coverEl = dock.querySelector('.sm-dock-cover img');
    var title = titleEl ? titleEl.textContent.trim() : '';
    var artist = artistEl ? artistEl.textContent.trim() : '';
    var cover = coverEl ? (coverEl.getAttribute('src') || '') : '';
    if (cover.indexOf('http://') === 0) cover = 'https://' + cover.slice(7);

    var rows = doc.querySelectorAll('[data-sm-playlist] .sm-track');
    var activeIdx = 0;
    for (var i = 0; i < rows.length; i++) {
      if (rows[i].classList.contains('is-active')) { activeIdx = i; break; }
    }
    var playlist = readPlaylist(doc);
    var track = playlist[activeIdx] || null;
    var key = track ? ((track.kind || '') + ':' + (track.id || track.url || track.title || '')) : (title + '|' + artist);

    if (titleNode) renderSongTitle(titleNode, title || '未知曲目');
    if (titleNode) titleNode.setAttribute('title', title || '');
    if (artistNode && artistNode.textContent !== (artist || '未知歌手')) artistNode.textContent = artist || '未知歌手';
    if (artistNode) artistNode.setAttribute('title', artist || '');
    if (artImg && artImg.getAttribute('data-xs-src') !== cover) {
      artImg.setAttribute('data-xs-src', cover);
      artImg.onerror = function () { this.style.visibility = 'hidden'; };
      artImg.style.visibility = '';
      if (cover) artImg.src = cover; else artImg.removeAttribute('src');
    }

    if (key !== musicState.key) {
      musicState.key = key;
      musicState.track = track;
      loadTrackLyrics(doc, track);
    }
    updatePlaylistActive(doc, activeIdx);

    var playing = !audio.paused && !audio.ended;
    rail.classList.toggle('xs-playing', playing);
    var playBtn = rail.querySelector('.xs-song-play');
    if (playBtn && playBtn.getAttribute('data-playing') !== String(playing)) {
      playBtn.setAttribute('data-playing', String(playing));
      playBtn.innerHTML = playing ? XS_PAUSE_SVG : XS_PLAY_SVG;
      playBtn.setAttribute('aria-label', playing ? '暂停' : '播放');
      playBtn.setAttribute('title', playing ? '暂停' : '播放');
    }
    if (playing) musicState.started = true;
    var stateEl = rail.querySelector('.xs-music-state');
    if (stateEl) {
      var stateTxt = playing ? '正在播放' : (musicState.started ? '已暂停' : '心斋电台');
      if (stateEl.textContent !== stateTxt) stateEl.textContent = stateTxt;
    }

    var dur = isFinite(audio.duration) ? audio.duration : 0;
    var cur = isFinite(audio.currentTime) ? audio.currentTime : 0;
    var seek = rail.querySelector('.xs-song-seek');
    if (seek && !seek.dataset.dragging) {
      var ratio = dur > 0 ? Math.min(1, cur / dur) : 0;
      seek.value = String(Math.round(ratio * 1000) / 10);
      seek.style.setProperty('--p', (ratio * 100).toFixed(1) + '%');
    }
    var timeEl = rail.querySelector('.xs-song-time');
    if (timeEl) {
      var txt = fmtTime(cur) + ' / ' + (dur > 0 ? fmtTime(dur) : '--:--');
      if (timeEl.textContent !== txt) timeEl.textContent = txt;
    }
    updateLyricsUI(doc);
  }


  /* ---------- 侧栏当地天气 ---------- */
  var XS_WEATHER_SVGS = {
    sun: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="7.4" fill="#f8cf6a" opacity=".34"/><circle cx="12" cy="12" r="4.1" fill="#f3b541" stroke="#df9827" stroke-width="1"/><path d="M12 1.8v2.4M12 19.8v2.4M1.8 12h2.4M19.8 12h2.4M4.8 4.8l1.7 1.7M17.5 17.5l1.7 1.7M19.2 4.8l-1.7 1.7M6.5 17.5l-1.7 1.7" stroke="#e2a02f" stroke-width="1.7" stroke-linecap="round"/></svg>',
    moon: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20.2 14.8A8.8 8.8 0 0 1 9.2 3.8a8.8 8.8 0 1 0 11 11Z" fill="#f4d27d" stroke="#d3ab52" stroke-width=".9" stroke-linejoin="round"/><circle cx="17.2" cy="5.4" r="1" fill="#e8bf62"/><circle cx="20.4" cy="9.1" r=".7" fill="#e8bf62"/></svg>',
    'cloud-sun': '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="8.2" cy="7.3" r="3" fill="#f4bf4a" stroke="#df9827" stroke-width=".9"/><path d="M8.2 1.8v1.4M2.5 7.3h1.4M4.1 3.3l1 1M12.3 3.3l-1 1" stroke="#e2a02f" stroke-width="1.4" stroke-linecap="round"/><path d="M7.9 20h9.2a3.9 3.9 0 0 0 .6-7.8 5.6 5.6 0 0 0-10.7 1.7A3.15 3.15 0 0 0 7.9 20Z" fill="#e6f1fa" stroke="#7fa0ba" stroke-width="1.4" stroke-linejoin="round"/></svg>',
    cloud: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7.2 18.7h9.6a3.9 3.9 0 0 0 .6-7.8 5.6 5.6 0 0 0-10.7 1.7 3.15 3.15 0 0 0 .5 6.1Z" fill="#e6f1fa" stroke="#7fa0ba" stroke-width="1.45" stroke-linejoin="round"/></svg>',
    rain: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7.4 14h9.2a3.7 3.7 0 0 0 .6-7.4A5.4 5.4 0 0 0 6.9 8.2 3 3 0 0 0 7.4 14Z" fill="#e3eff8" stroke="#7d9fb9" stroke-width="1.4" stroke-linejoin="round"/><path d="M8.6 16.5 8 19.2M12.2 16.5l-.6 2.7M15.8 16.5l-.6 2.7" stroke="#4a93c7" stroke-width="1.8" stroke-linecap="round"/></svg>',
    snow: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7.4 14h9.2a3.7 3.7 0 0 0 .6-7.4A5.4 5.4 0 0 0 6.9 8.2 3 3 0 0 0 7.4 14Z" fill="#e8f3fb" stroke="#83a7c2" stroke-width="1.4" stroke-linejoin="round"/><circle cx="8.3" cy="17.7" r="1.15" fill="#6aa8cd"/><circle cx="12" cy="19.4" r="1.15" fill="#8cc1df"/><circle cx="15.7" cy="17.7" r="1.15" fill="#6aa8cd"/></svg>',
    fog: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8.2h16M6 12.1h12M4 16h16M7.5 19.8h9" stroke="#91a3af" stroke-width="1.7" stroke-linecap="round"/><path d="M6.5 12.1h4" stroke="#c2a274" stroke-width="1.7" stroke-linecap="round"/></svg>',
    storm: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7.4 13.6h9.2a3.7 3.7 0 0 0 .6-7.4A5.4 5.4 0 0 0 6.9 7.8a3 3 0 0 0 .5 5.8Z" fill="#dfe2ee" stroke="#7b819c" stroke-width="1.4" stroke-linejoin="round"/><path d="m12.8 14.4-2.3 3.8h2.3l-1.1 3.5 4-4.7h-2.3l1.2-2.6Z" fill="#f3b43f" stroke="#d49422" stroke-width=".6" stroke-linejoin="round"/></svg>'
  };

  function weatherSvg(kind) {
    return XS_WEATHER_SVGS[kind] || XS_WEATHER_SVGS.cloud;
  }

  function initWeather(rail, doc) {
    var box = rail.querySelector('.xs-weather');
    if (!box) return;
    var win = doc.defaultView || window;
    /* 手机等窄屏不显示天气，也不发起定位授权请求 */
    if (win.matchMedia && win.matchMedia('(max-width: 1199px)').matches) {
      box.remove();
      return;
    }
    var cityCfg = String(sidebarConfig.weatherCity == null ? '' : sidebarConfig.weatherCity).trim();
    if (/^auto$/i.test(cityCfg)) cityCfg = '';
    var baseUrl = '/usr/themes/carefree/weather.php';
    var cityQuery = cityCfg ? ('city=' + encodeURIComponent(cityCfg)) : '';
    var cityCacheKey = 'xs-weather-v3:city:' + (cityCfg || 'auto');
    var geoPosKey = 'xs-weather-geo-v1';
    var geoSkipKey = 'xs-weather-geo-skip';
    var geoTTL = 12 * 60 * 60 * 1000;
    var iconEl = box.querySelector('.xs-weather-ico');
    var numEl = box.querySelector('.xs-weather-num');
    var cityEl = box.querySelector('.xs-weather-city');
    var descEl = box.querySelector('.xs-weather-desc');
    var rangeEl = box.querySelector('.xs-weather-range');
    var humEl = box.querySelector('.xs-weather-hum');
    var reqSeq = 0;

    function paintIcon(kind) {
      if (!iconEl) return;
      iconEl.className = 'xs-weather-ico is-' + (kind || 'cloud');
      iconEl.innerHTML = weatherSvg(kind);
    }

    function setLoading(copy, cityLabel, rangeCopy) {
      box.classList.add('is-loading');
      box.classList.remove('is-error');
      paintIcon('cloud');
      if (numEl) numEl.textContent = '--';
      if (cityEl) cityEl.textContent = cityLabel || '当地天气';
      if (descEl) descEl.textContent = copy || '读取中…';
      if (rangeEl) rangeEl.textContent = rangeCopy || '最高 — · 最低 —';
      if (humEl) humEl.textContent = '湿度 —';
    }

    function render(d, isGeo) {
      box.classList.remove('is-loading', 'is-error');
      paintIcon(d.icon || 'cloud');
      if (numEl) numEl.textContent = String(d.temp);
      if (cityEl) cityEl.textContent = d.city || '当地';
      if (descEl) descEl.textContent = d.text || '';
      if (rangeEl) {
        if (d.high != null && d.low != null) {
          rangeEl.textContent = '最高 ' + d.high + '° · 最低 ' + d.low + '°';
        } else {
          rangeEl.textContent = d.feels != null ? ('体感 ' + d.feels + '°') : '';
        }
      }
      if (humEl) humEl.textContent = d.humidity != null ? ('湿度 ' + d.humidity + '%') : '';
      var label = (d.city || '当地') + '天气：' + (d.text || '') + ' ' + d.temp + '°'
        + (d.high != null && d.low != null ? '，最高 ' + d.high + '°、最低 ' + d.low + '°' : '')
        + (d.humidity != null ? '，湿度 ' + d.humidity + '%' : '')
        + (isGeo ? '（设备定位）' : '') + '。点击重新定位并刷新';
      box.setAttribute('aria-label', label);
      box.setAttribute('title', label + (d.updated ? '（' + d.updated + ' 更新）' : ''));
    }

    function renderError() {
      box.classList.remove('is-loading');
      box.classList.add('is-error');
      paintIcon('cloud');
      if (numEl) numEl.textContent = '--';
      if (cityEl) cityEl.textContent = '当地天气';
      if (descEl) descEl.textContent = '天气暂不可用';
      if (rangeEl) rangeEl.textContent = '点击重试';
      if (humEl) humEl.textContent = '';
      box.setAttribute('aria-label', '天气暂不可用，点击重试');
    }

    function readSavedGeo() {
      try {
        var raw = win.localStorage && win.localStorage.getItem(geoPosKey);
        if (!raw) return null;
        var g = JSON.parse(raw);
        if (g && isFinite(g.lat) && isFinite(g.lon) && g.ts && (Date.now() - g.ts) < geoTTL) {
          return { lat: Number(g.lat), lon: Number(g.lon) };
        }
      } catch (e) { /* ignore */ }
      return null;
    }

    function saveGeo(lat, lon) {
      try {
        if (win.localStorage) {
          win.localStorage.setItem(geoPosKey, JSON.stringify({ lat: lat, lon: lon, ts: Date.now() }));
          win.localStorage.removeItem(geoSkipKey);
        }
      } catch (e) { /* ignore */ }
    }

    function skipAutoGeo() {
      try {
        return !!(win.localStorage && win.localStorage.getItem(geoSkipKey) === '1');
      } catch (e) { return false; }
    }

    function requestWeather(query, cacheId, force, seq, onFail) {
      if (!force) {
        try {
          var raw = win.sessionStorage && win.sessionStorage.getItem(cacheId);
          if (raw) {
            var cached = JSON.parse(raw);
            if (cached && cached.ts && (Date.now() - cached.ts) < 600000 && cached.data && cached.data.ok) {
              render(cached.data, cachedId.indexOf(':geo:') !== -1);
              return;
            }
          }
        } catch (e) { /* ignore */ }
      }
      var controller = win.AbortController ? new win.AbortController() : null;
      var timer = win.setTimeout(function () { if (controller) controller.abort(); }, 9000);
      fetch(baseUrl + (query ? '?' + query : ''), {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: controller ? controller.signal : undefined
      }).then(function (r) {
        if (!r.ok) throw new Error('http ' + r.status);
        return r.json();
      }).then(function (d) {
        if (seq !== reqSeq) return;
        win.clearTimeout(timer);
        if (d && d.ok) {
          render(d, cacheId.indexOf(':geo:') !== -1);
          try {
            if (win.sessionStorage) win.sessionStorage.setItem(cacheId, JSON.stringify({ ts: Date.now(), data: d }));
          } catch (e) { /* ignore */ }
        } else if (onFail) {
          onFail();
        } else {
          renderError();
        }
      }).catch(function () {
        if (seq !== reqSeq) return;
        win.clearTimeout(timer);
        if (onFail) onFail(); else renderError();
      });
    }

    function loadFallback(seq, force) {
      if (seq !== reqSeq) return;
      setLoading('读取中…', cityCfg || '当地天气', '最高 — · 最低 —');
      requestWeather(cityQuery, cityCacheKey, force, seq, function () {
        if (seq === reqSeq) renderError();
      });
    }

    function handleGeoError(err, seq, manual) {
      if (seq !== reqSeq) return;
      if (err && err.code === 1) {
        try { if (win.localStorage) win.localStorage.setItem(geoSkipKey, '1'); } catch (e) { /* ignore */ }
      }
      /* 未授权/定位失败：回退到后台设置的城市（或 IP 自动定位），保证天气仍可用 */
      loadFallback(seq, !!manual);
    }

    function requestGeo(seq, manual) {
      var nav = win.navigator;
      if (!nav || !nav.geolocation) {
        loadFallback(seq, !!manual);
        return;
      }
      setLoading('正在定位…', '设备定位', '正在获取位置');
      var settled = false;
      var guard = win.setTimeout(function () {
        if (settled) return;
        settled = true;
        handleGeoError({ code: 3 }, seq, manual);
      }, 13000);
      var ok = function (pos) {
        if (settled) return;
        settled = true;
        win.clearTimeout(guard);
        if (seq !== reqSeq) return;
        var lat = Math.round(pos.coords.latitude * 100) / 100;
        var lon = Math.round(pos.coords.longitude * 100) / 100;
        saveGeo(lat, lon);
        requestWeather('lat=' + lat + '&lon=' + lon, 'xs-weather-v3:geo:' + lat + ',' + lon, true, seq, function () {
          if (seq === reqSeq) loadFallback(seq, false);
        });
      };
      var fail = function (err) {
        if (settled) return;
        settled = true;
        win.clearTimeout(guard);
        handleGeoError(err || { code: 3 }, seq, manual);
      };
      try {
        nav.geolocation.getCurrentPosition(ok, fail, {
          enableHighAccuracy: true,
          timeout: 10000,
          maximumAge: manual ? 0 : 300000
        });
      } catch (e) {
        fail({ code: 2 });
      }
    }

    function start(manual) {
      var seq = ++reqSeq;
      if (!manual) {
        /* 1. 非手动刷新：优先复用近期设备定位结果，避免每次加载都定位 */
        var saved = readSavedGeo();
        if (saved) {
          requestWeather('lat=' + saved.lat + '&lon=' + saved.lon, 'xs-weather-v3:geo:' + saved.lat + ',' + saved.lon, false, seq, function () {
            if (seq === reqSeq) loadFallback(seq, false);
          });
          return;
        }
        /* 2. 用户此前拒绝过定位时不再自动弹窗，回退到默认城市天气 */
        if (skipAutoGeo()) {
          loadFallback(seq, false);
          return;
        }
      }
      /* 3. 请求设备 GPS / 网络定位（首次需浏览器授权） */
      requestGeo(seq, manual);
    }

    box.addEventListener('click', function () { start(true); });
    box.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') {
        ev.preventDefault();
        start(true);
      }
    });
    start(false);
  }

  /* ---------- 月相历：月相计算、农历日期与月历弹窗 ---------- */
  var MOON_SYN = 29.530588853;
  var MOON_REF = Date.UTC(2000, 0, 6, 18, 14);
  var MOON_NAMES = ['新月', '蛾眉月', '上弦月', '盈凸月', '满月', '亏凸月', '下弦月', '残月'];
  var LUNAR_DAYS = ['初一', '初二', '初三', '初四', '初五', '初六', '初七', '初八', '初九', '初十',
    '十一', '十二', '十三', '十四', '十五', '十六', '十七', '十八', '十九', '二十',
    '廿一', '廿二', '廿三', '廿四', '廿五', '廿六', '廿七', '廿八', '廿九', '三十'];
  var moonState = { viewYear: 0, viewMonth: 0, selected: '' };

  function moonAge(ms) {
    var days = (ms - MOON_REF) / 86400000;
    return ((days % MOON_SYN) + MOON_SYN) % MOON_SYN;
  }

  function moonInfo(ms) {
    var age = moonAge(ms);
    var angle = age / MOON_SYN * Math.PI * 2;
    var idx = Math.round(angle / (Math.PI / 4)) % 8;
    return { age: age, frac: (1 - Math.cos(angle)) / 2, name: MOON_NAMES[idx] };
  }

  function moonDayKey(d) {
    var y = d.getFullYear(), m = d.getMonth() + 1, day = d.getDate();
    return y + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
  }

  function moonKeyDate(key) {
    var p = String(key || '').split('-');
    return new Date(parseInt(p[0], 10) || 1970, (parseInt(p[1], 10) || 1) - 1, parseInt(p[2], 10) || 1, 12, 0, 0, 0);
  }

  function moonSvg(ms, size) {
    var age = moonAge(ms);
    var p = age / MOON_SYN;
    var q = p <= 0.5 ? p : 1 - p;
    var c = Math.cos(2 * Math.PI * q);
    var rx = Math.abs(c) * 9;
    var dark = '#5d5b54', light = '#f3eddf', stroke = '#9a9384';
    var half = p <= 0.5 ? 'M12 3 A9 9 0 0 0 12 21 Z' : 'M12 3 A9 9 0 0 1 12 21 Z';
    var cut = '';
    if (rx > 0.25) {
      cut = '<path d="M12 3 A' + rx.toFixed(2) + ' 9 0 1 1 12 21 A' + rx.toFixed(2) + ' 9 0 1 1 12 3 Z" fill="' + (c < 0 ? light : dark) + '"/>';
    }
    return '<svg class="xs-moon-svg" width="' + size + '" height="' + size + '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' +
      '<circle cx="12" cy="12" r="9" fill="' + light + '" stroke="' + stroke + '" stroke-width=".8"/>' +
      '<path d="' + half + '" fill="' + dark + '"/>' + cut + '</svg>';
  }

  function lunarInfo(ms) {
    try {
      var f = new Intl.DateTimeFormat('zh-CN-u-ca-chinese', { year: 'numeric', month: 'long', day: 'numeric' });
      var parts = f.formatToParts(new Date(ms));
      var map = {};
      parts.forEach(function (p) { map[p.type] = p.value; });
      var day = parseInt(map.day, 10);
      var dayName = LUNAR_DAYS[day - 1] || (map.day + '日');
      var month = map.month || '';
      var yearName = map.yearName || '';
      return { month: month, day: dayName, year: yearName, full: (yearName ? yearName + '年' : '') + month + dayName };
    } catch (e) { return null; }
  }

  function buildMoonPop(doc) {
    var old = doc.getElementById('xs-moon-pop');
    if (old) old.remove();
    var pop = doc.createElement('div');
    pop.id = 'xs-moon-pop';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-label', '月相日历');
    pop.setAttribute('aria-hidden', 'true');
    var closeSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
    pop.innerHTML =
      '<div class="xs-moon-head">' +
        '<div>' +
          '<div class="xs-moon-kicker">MOON CALENDAR</div>' +
          '<h3 class="xs-moon-title">月相历</h3>' +
        '</div>' +
        '<button class="xs-moon-close" type="button" data-action="close-moon" aria-label="关闭月相历" title="关闭">' + closeSvg + '</button>' +
      '</div>' +
      '<div class="xs-moon-nav">' +
        '<button class="xs-moon-nav-btn" type="button" data-moon-nav="-1" aria-label="上个月" title="上个月">‹</button>' +
        '<span class="xs-moon-month"></span>' +
        '<span class="xs-moon-nav-right">' +
          '<button class="xs-moon-today-btn" type="button" data-moon-today>今</button>' +
          '<button class="xs-moon-nav-btn" type="button" data-moon-nav="1" aria-label="下个月" title="下个月">›</button>' +
        '</span>' +
      '</div>' +
      '<div class="xs-moon-detail"></div>' +
      '<div class="xs-moon-weekdays"><span>日</span><span>一</span><span>二</span><span>三</span><span>四</span><span>五</span><span>六</span></div>' +
      '<div class="xs-moon-grid" role="grid" aria-label="月相日历"></div>' +
      '<div class="xs-moon-foot"><span data-moon-next="full"></span><span data-moon-next="new"></span></div>';
    doc.body.appendChild(pop);
    var now = new Date();
    moonState.viewYear = now.getFullYear();
    moonState.viewMonth = now.getMonth();
    moonState.selected = moonDayKey(now);
    pop.addEventListener('click', function (ev) {
      ev.stopPropagation();
      if (ev.target.closest && ev.target.closest('[data-action="close-moon"]')) {
        ev.stopPropagation();
        setMoonOpen(doc, false);
        return;
      }
      var nav = ev.target && ev.target.closest ? ev.target.closest('[data-moon-nav]') : null;
      if (nav) {
        var delta = parseInt(nav.getAttribute('data-moon-nav'), 10) || 0;
        var base = new Date(moonState.viewYear, moonState.viewMonth + delta, 1, 12);
        moonState.viewYear = base.getFullYear();
        moonState.viewMonth = base.getMonth();
        var today = new Date();
        moonState.selected = (base.getFullYear() === today.getFullYear() && base.getMonth() === today.getMonth()) ? moonDayKey(today) : moonDayKey(base);
        renderMoon(doc);
        return;
      }
      if (ev.target.closest && ev.target.closest('[data-moon-today]')) {
        var now = new Date();
        moonState.viewYear = now.getFullYear();
        moonState.viewMonth = now.getMonth();
        moonState.selected = moonDayKey(now);
        renderMoon(doc);
        return;
      }
      var dayBtn = ev.target.closest ? ev.target.closest('.xs-moon-day') : null;
      if (dayBtn) {
        var key = dayBtn.getAttribute('data-moon-day');
        if (!key) return;
        moonState.selected = key;
        var d = moonKeyDate(key);
        moonState.viewYear = d.getFullYear();
        moonState.viewMonth = d.getMonth();
        renderMoon(doc);
      }
    });
    renderMoon(doc);
    positionMoonPop(doc);
  }

  function renderMoon(doc) {
    var pop = doc.getElementById('xs-moon-pop');
    if (!pop) return;
    var y = moonState.viewYear, m = moonState.viewMonth;
    var first = new Date(y, m, 1, 12);
    var startDay = first.getDay();
    var daysInMonth = new Date(y, m + 1, 0).getDate();
    var total = Math.ceil((startDay + daysInMonth) / 7) * 7;
    var todayKey = moonDayKey(new Date());
    if (!moonState.selected) moonState.selected = todayKey;
    var label = pop.querySelector('.xs-moon-month');
    if (label) label.textContent = y + '年' + (m + 1) + '月';
    var grid = pop.querySelector('.xs-moon-grid');
    var html = '';
    for (var i = 0; i < total; i++) {
      var d = new Date(y, m, 1 - startDay + i, 12);
      var key = moonDayKey(d);
      var cls = 'xs-moon-day';
      if (d.getMonth() !== m) cls += ' is-out';
      if (key === todayKey) cls += ' is-today';
      if (key === moonState.selected) cls += ' is-selected';
      html += '<button type="button" class="' + cls + '" data-moon-day="' + key + '" aria-label="' + (d.getMonth() + 1) + '月' + d.getDate() + '日 ' + moonInfo(d.getTime()).name + '"' + (key === moonState.selected ? ' aria-pressed="true"' : ' aria-pressed="false"') + '>' +
        '<span class="xs-moon-day-num">' + d.getDate() + '</span>' + moonSvg(d.getTime(), 18) + '</button>';
    }
    if (grid) grid.innerHTML = html;

    var sel = moonKeyDate(moonState.selected);
    var ms = sel.getTime();
    var info = moonInfo(ms);
    var lunar = lunarInfo(ms);
    var detail = pop.querySelector('.xs-moon-detail');
    if (detail) {
      detail.innerHTML =
        '<div class="xs-moon-detail-art">' + moonSvg(ms, 52) + '</div>' +
        '<div class="xs-moon-detail-copy">' +
          '<div class="xs-moon-detail-name">' + info.name + '</div>' +
          '<div class="xs-moon-detail-sub">月龄 ' + info.age.toFixed(1) + ' 天 · 照亮 ' + Math.round(info.frac * 100) + '%</div>' +
          '<div class="xs-moon-detail-date">' + (sel.getMonth() + 1) + '月' + sel.getDate() + '日' + (lunar && lunar.full ? ' · ' + lunar.full : '') + '</div>' +
        '</div>';
    }
    var fullOffset = (14.765294 - info.age + MOON_SYN) % MOON_SYN;
    var newOffset = (MOON_SYN - info.age) % MOON_SYN;
    var fmtNext = function (offset, text) {
      if (offset < 0.35) return '今日' + text;
      var nd = new Date(ms + offset * 86400000);
      return '下次' + text + ' · ' + (nd.getMonth() + 1) + '月' + nd.getDate() + '日';
    };
    var nf = pop.querySelector('[data-moon-next="full"]');
    var nn = pop.querySelector('[data-moon-next="new"]');
    if (nf) nf.textContent = fmtNext(fullOffset, '满月');
    if (nn) nn.textContent = fmtNext(newOffset, '新月');
  }

  function positionMoonPop(doc) {
    var pop = doc && doc.getElementById('xs-moon-pop');
    var rail = doc && doc.getElementById('xs-rail');
    if (!pop || !rail) return;
    var vw = doc.documentElement.clientWidth || window.innerWidth || 1440;
    var vh = doc.documentElement.clientHeight || window.innerHeight || 900;
    var rr = rail.getBoundingClientRect();
    var btn = rail.querySelector('.xs-moon-btn');
    var br = btn ? btn.getBoundingClientRect() : rr;
    var w = pop.offsetWidth || 312;
    var h = pop.offsetHeight || 440;
    var left = Math.round(rr.right + 12);
    if (left + w > vw - 12) left = Math.max(12, Math.round(rr.left - w - 12));
    var top = Math.round(br.top - 12);
    top = Math.max(10, Math.min(top, Math.max(10, vh - h - 10)));
    pop.style.left = left + 'px';
    pop.style.top = top + 'px';
    pop.style.maxHeight = Math.max(320, vh - 20) + 'px';
    var ay = Math.round(br.top + br.height / 2 - top);
    pop.style.setProperty('--arrow-y', Math.max(22, Math.min(h - 22, ay)) + 'px');
  }

  function isMoonOpen(doc) {
    var pop = doc.getElementById('xs-moon-pop');
    return !!(pop && pop.classList.contains('is-open'));
  }

  function setMoonOpen(doc, open) {
    var pop = doc.getElementById('xs-moon-pop');
    var rail = doc.getElementById('xs-rail');
    if (!pop || !rail) return;
    if (open) {
      if (isPlaylistOpen(doc)) setPlaylistOpen(doc, false);
      renderMoon(doc);
    }
    pop.classList.toggle('is-open', !!open);
    pop.setAttribute('aria-hidden', open ? 'false' : 'true');
    var btn = rail.querySelector('.xs-moon-btn');
    if (btn) {
      btn.classList.toggle('is-active', !!open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (open) {
      positionMoonPop(doc);
      window.setTimeout(function () {
        if (!pop.isConnected) return;
        positionMoonPop(doc);
      }, 30);
    }
  }

  function injectRail() {
    var doc = document;
    if (!doc || !doc.body) return;
    if (doc.getElementById('xs-rail')) return;
    var topNav = doc.querySelector('.top-nav');
    if (!topNav) return;

    var oldRail = doc.getElementById('xs-rail');
    if (oldRail) oldRail.remove();
    var oldPop = doc.getElementById('xs-playlist-pop');
    if (oldPop) oldPop.remove();

    var logo = (topNav.querySelector('.top-nav-logo img') || {}).src || '';
    var homeLink = 'https://www.xinzhai.work/';
    var links = Array.prototype.slice.call(topNav.querySelectorAll('.top-nav-link')).map(function (a) {
      var labelEl = a.querySelector('.top-nav-label');
      var iconEl = a.querySelector('.top-nav-icon');
      var badgeEl = a.querySelector('.top-nav-badge');
      var label = labelEl ? labelEl.textContent.trim() : a.textContent.trim();
      if (label === '首页') homeLink = a.getAttribute('href') || homeLink;
      return {
        href: a.getAttribute('href') || '#',
        label: label,
        icon: iconEl ? iconEl.innerHTML : '',
        active: a.classList.contains('is-current'),
        badge: badgeEl ? badgeEl.textContent.trim() : ''
      };
    });
    var firstMatch = links.filter(function (l) { return l.label === '首页'; })[0];
    if (firstMatch && firstMatch.href && firstMatch.href !== '#') homeLink = firstMatch.href;

    var searchEl = topNav.querySelector('.top-nav-search');
    var searchInner = searchEl ? searchEl.innerHTML : '';
    var accountEl = topNav.querySelector('.top-nav-account');
    var accountHref = accountEl ? (accountEl.getAttribute('href') || '#') : '#';
    var accountInner = accountEl ? accountEl.innerHTML : '';
    var accountLabel = accountEl ? (accountEl.getAttribute('title') || accountEl.getAttribute('aria-label') || '账号') : '账号';

    var queueSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 7h12M8 12h12M8 17h12"/><circle cx="4" cy="7" r="1.05" fill="currentColor" stroke="none"/><circle cx="4" cy="12" r="1.05" fill="currentColor" stroke="none"/><circle cx="4" cy="17" r="1.05" fill="currentColor" stroke="none"/></svg>';
    var chevSvg = '<svg class="xs-queue-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>';
    var playSvg = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8.5 5.6v12.8L19 12z"/></svg>';
    var pauseSvg = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6.5" y="5" width="3.6" height="14" rx="1.2"/><rect x="13.9" y="5" width="3.6" height="14" rx="1.2"/></svg>';
    var prevSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14.5 6-6 6 6 6"/></svg>';
    var nextSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9.5 6 6 6-6 6"/></svg>';
    var noteSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/></svg>';

    var navHtml = links.map(function (l) {
      var tip = l.label + (l.badge ? ' · ' + l.badge + ' 条待审核申请' : '');
      return '<a class="xs-link' + (l.active ? ' is-current' : '') + '" href="' + l.href + '" data-no-pjax="1" data-label="' + tip.replace(/"/g, '&quot;') + '"' + (l.active ? ' aria-current="page"' : '') + '>' +
        '<span class="xs-ico" aria-hidden="true">' + l.icon + '</span>' +
        '<span class="xs-label">' + l.label + '</span>' +
        (l.badge ? '<span class="xs-badge">' + l.badge + '</span>' : '') +
      '</a>';
    }).join('');

    var rail = doc.createElement('aside');
    rail.id = 'xs-rail';
    rail.setAttribute('aria-label', '主导航');
    var sidebarScript = doc.querySelector('script[src*="sidebar-nav.js"]');
    var sidebarBase = sidebarScript ? sidebarScript.src.replace(/\/assets\/js\/sidebar-nav\.js.*$/, '') : '';
    var qqIconHtml = '<img class="xs-qq-img" src="' + sidebarBase + '/assets/img/qq.png" alt="" width="20" height="20">';
    var githubIconSvg = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>';
    var moonNowInfo = moonInfo(Date.now());
    var moonNowLunar = lunarInfo(Date.now());
    var moonLunarDay = moonNowLunar ? moonNowLunar.day : '';
    var moonIconSvg = moonSvg(Date.now(), 21);
    var moonBtnTip = '月相历 · 今日' + moonNowInfo.name + (moonNowLunar ? ' · 农历' + moonNowLunar.month + moonNowLunar.day : '');
    rail.innerHTML =
      '<div class="xs-head">' +
        '<a class="xs-logo" href="' + homeLink + '" data-no-pjax="1" aria-label="心斋 · 首页" title="首页"><img src="' + logo + '" alt="心斋"></a>' +
        '<div class="xs-head-actions">' +
          '<button class="xs-moon-btn" type="button" data-action="moon" aria-label="' + moonBtnTip + '" aria-expanded="false" title="' + moonBtnTip + '">' + moonIconSvg + (moonLunarDay ? '<span class="xs-moon-lunar">' + moonLunarDay + '</span>' : '') + '</button>' +
          '<button class="xs-search" type="button" data-action="search" aria-label="搜索" title="搜索">' + searchInner + '</button>' +
        '</div>' +
      '</div>' +
      '<nav class="xs-nav" aria-label="站内导航">' + navHtml + '</nav>' +
      '<section class="xs-music" aria-label="音乐与歌词">' +
        '<div class="xs-music-head">' +
          '<span class="xs-music-kicker"><span class="xs-eq" aria-hidden="true"><i></i><i></i><i></i></span><span class="xs-music-state">心斋电台</span></span>' +
          '<span class="xs-music-actions">' +
            '<button class="xs-music-nav" type="button" data-action="music-prev" aria-label="上一首" title="上一首">' + prevSvg + '</button>' +
            '<button class="xs-song-play" type="button" data-action="music-play" aria-label="播放" title="播放" data-playing="false">' + playSvg + '</button>' +
            '<button class="xs-music-nav" type="button" data-action="music-next" aria-label="下一首" title="下一首">' + nextSvg + '</button>' +
          '</span>' +
        '</div>' +
        '<div class="xs-player">' +
          '<div class="xs-song" data-action="open-playlist" role="button" tabindex="0" title="打开歌曲栏" aria-label="打开歌曲栏">' +
            '<div class="xs-song-art"><img alt="" loading="lazy"></div>' +
            '<div class="xs-song-meta"><span class="xs-song-title">正在读取歌单…</span><span class="xs-song-artist">—</span></div>' +
          '</div>' +
          '<div class="xs-song-progress">' +
            '<input class="xs-song-seek" type="range" min="0" max="100" step="0.1" value="0" aria-label="播放进度">' +
            '<span class="xs-song-time">0:00 / 0:00</span>' +
          '</div>' +
          '<button class="xs-queue" type="button" data-action="open-playlist" aria-label="打开歌曲栏" aria-expanded="false" title="打开歌曲栏">' +
            '<span class="xs-queue-ico" aria-hidden="true">' + queueSvg + '</span>' +
            '<span class="xs-queue-label">歌曲栏</span>' +
            '<span class="xs-queue-count">— 首</span>' + chevSvg +
          '</button>' +
        '</div>' +
        '<div class="xs-lyrics">' +
          '<div class="xs-lyrics-body"><div class="xs-lyrics-track"></div></div>' +
          '<div class="xs-lyrics-empty">' + noteSvg + '<p class="xs-lyrics-empty-title">正在读取歌单…</p><button class="xs-lyrics-next" type="button" data-action="music-next">换一首</button></div>' +
        '</div>' +
      '</section>' +
      '<div class="xs-weather is-loading" role="button" tabindex="0" aria-label="当地天气，读取中" title="点击刷新天气">' +
        '<div class="xs-weather-main">' +
          '<span class="xs-weather-ico is-cloud" aria-hidden="true">' + weatherSvg('cloud') + '</span>' +
          '<span class="xs-weather-temp"><span class="xs-weather-num">--</span><span class="xs-weather-deg">°</span></span>' +
          '<span class="xs-weather-meta"><span class="xs-weather-city">当地天气</span><span class="xs-weather-desc">读取中…</span></span>' +
        '</div>' +
        '<div class="xs-weather-sub"><span class="xs-weather-range">最高 — · 最低 —</span><span class="xs-weather-hum">湿度 —</span></div>' +
      '</div>' +
      '<div class="xs-foot">' +
        '<span class="xs-spacer"></span>' +
        '<a class="xs-contact" data-contact="qq" href="#" aria-label="QQ" title="QQ">' + qqIconHtml + '</a>' +
        '<a class="xs-contact" data-contact="github" href="#" target="_blank" rel="noopener noreferrer" aria-label="GitHub" title="GitHub">' + githubIconSvg + '</a>' +
        '<a class="xs-tool" href="' + accountHref + '" aria-label="' + accountLabel + '" title="' + accountLabel + '">' + accountInner + '</a>' +
      '</div>' +
      '<div class="xs-toast" role="status" aria-live="polite"></div>';
    doc.body.appendChild(rail);
    buildMoonPop(doc);
    /* 十年之约虫洞：侧栏模式下从页面左下角移到 GitHub 后面，与联系图标同一行 */
    var origWormhole = doc.querySelector('body > .forever-wormhole');
    var ghLink = rail.querySelector('.xs-foot .xs-contact[data-contact="github"]');
    if (origWormhole && ghLink) {
      var railWormhole = origWormhole.cloneNode(true);
      railWormhole.classList.add('xs-wormhole');
      railWormhole.removeAttribute('id');
      ghLink.parentNode.insertBefore(railWormhole, ghLink.nextSibling);
    }
    buildPlaylistPop(doc);
    applySocialUI(doc);
    Array.prototype.forEach.call(rail.querySelectorAll('.xs-contact'), function (el) {
      el.addEventListener('click', function (ev) {
        if (el.getAttribute('aria-disabled') === 'true') {
          ev.preventDefault();
          if (typeof el.animate === 'function') {
            el.animate([
              { transform: 'rotate(0deg) scale(1)' },
              { transform: 'rotate(-10deg) scale(1.12)' },
              { transform: 'rotate(8deg) scale(1.1)' },
              { transform: 'rotate(0deg) scale(1)' }
            ], { duration: 420, easing: 'ease' });
          }
          var kind = el.getAttribute('data-contact');
          showRailToast(doc, kind === 'qq'
            ? '请先在后台「外观 → 设置外观」填写 QQ 号码'
            : '请先在后台「外观 → 设置外观」填写 GitHub 地址');
        }
      });
    });
    var boundSoftLinks = rail.querySelectorAll('.xs-link, .xs-logo');
    Array.prototype.forEach.call(boundSoftLinks, function (a) {
      a.addEventListener('click', function (ev) {
        var ico = a.querySelector('.xs-ico');
        if (ico && typeof ico.animate === 'function') {
          ico.animate([
            { transform: 'scale(1) rotate(0deg)' },
            { transform: 'scale(1.28) rotate(-8deg)', offset: .38 },
            { transform: 'scale(.94) rotate(4deg)', offset: .72 },
            { transform: 'scale(1) rotate(0deg)' }
          ], { duration: 460, easing: 'cubic-bezier(.34,1.56,.64,1)' });
        }
        if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || a.target === '_blank' || a.hasAttribute('download')) return;
        var href = a.getAttribute('href');
        if (!href || href === '#') return;
        var u;
        try { u = new URL(href, doc.defaultView.location.href); } catch (e) { return; }
        if (u.origin !== doc.defaultView.location.origin) return;
        if (u.pathname === doc.defaultView.location.pathname && u.search === doc.defaultView.location.search) {
          ev.preventDefault();
          doc.defaultView.scrollTo({ top: 0, behavior: 'smooth' });
          return;
        }
        ev.preventDefault();
        softNavigate(u.href, true);
      });
    });
    positionRail(rail, doc);
    positionPlaylistPop(doc);
    positionMoonPop(doc);
    [200, 600, 1500].forEach(function (delay) {
      window.setTimeout(function () {
        if (rail.isConnected) positionRail(rail, doc);
      }, delay);
    });

    var searchBtn = rail.querySelector('[data-action="search"]');
    if (searchBtn) searchBtn.addEventListener('click', function () {
      var realBtn = doc.querySelector('.top-nav-search');
      if (realBtn) realBtn.click();
    });
    var playBtn = rail.querySelector('[data-action="music-play"]');
    if (playBtn) {
      playBtn.addEventListener('click', function () { togglePlayback(doc); });
      ['pointerenter', 'touchstart', 'focus'].forEach(function (evt) {
        playBtn.addEventListener(evt, function () { warmupAudio(doc); }, { passive: true });
      });
    }
    var warmOnIdle = function () {
      if (rail.isConnected && rail.offsetWidth > 0) warmupAudio(doc);
    };
    if (doc.readyState === 'complete') {
      window.setTimeout(warmOnIdle, 1200);
    } else {
      window.addEventListener('load', function () {
        window.setTimeout(warmOnIdle, 1200);
      }, { once: true });
    }
    var prevBtn = rail.querySelector('[data-action="music-prev"]');
    if (prevBtn) prevBtn.addEventListener('click', function () { skipTrack(doc, 'prev'); });
    Array.prototype.forEach.call(rail.querySelectorAll('[data-action="music-next"]'), function (btn) {
      btn.addEventListener('click', function () { skipTrack(doc, 'next'); });
    });
    var moonBtn = rail.querySelector('.xs-moon-btn');
    if (moonBtn) moonBtn.addEventListener('click', function (e) {
      if (e) { e.preventDefault(); e.stopPropagation(); }
      setMoonOpen(doc, !isMoonOpen(doc));
    });
    doc.addEventListener('click', function (e) {
      if (!isMoonOpen(doc)) return;
      var pop = doc.getElementById('xs-moon-pop');
      if (pop && pop.contains(e.target)) return;
      setMoonOpen(doc, false);
    });
    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isMoonOpen(doc)) setMoonOpen(doc, false);
    });
    var seek = rail.querySelector('.xs-song-seek');
    if (seek) {
      seek.addEventListener('pointerdown', function () { seek.dataset.dragging = '1'; });
      var endSeekDrag = function () { delete seek.dataset.dragging; };
      seek.addEventListener('pointerup', endSeekDrag);
      seek.addEventListener('pointercancel', endSeekDrag);
      seek.addEventListener('change', endSeekDrag);
      seek.addEventListener('input', function () {
        var audio = doc.querySelector('[data-sm-dock] audio[data-sm-audio]');
        if (!audio || !isFinite(audio.duration) || audio.duration <= 0) return;
        var pct = Math.max(0, Math.min(100, parseFloat(seek.value) || 0)) / 100;
        try { audio.currentTime = pct * audio.duration; } catch (e) {}
        seek.style.setProperty('--p', (pct * 100).toFixed(1) + '%');
        var t = rail.querySelector('.xs-song-time');
        if (t) t.textContent = fmtTime(pct * audio.duration) + ' / ' + fmtTime(audio.duration);
      });
    }
    var togglePop = function (e) {
      if (e) { e.preventDefault(); e.stopPropagation(); }
      setPlaylistOpen(doc, !isPlaylistOpen(doc));
    };
    var queueBtn = rail.querySelector('.xs-queue');
    if (queueBtn) queueBtn.addEventListener('click', togglePop);
    var songCard = rail.querySelector('.xs-song');
    if (songCard) {
      songCard.addEventListener('click', togglePop);
      songCard.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') togglePop(e);
      });
    }
    doc.addEventListener('click', function (e) {
      if (!isPlaylistOpen(doc)) return;
      var pop = doc.getElementById('xs-playlist-pop');
      if (pop && pop.contains(e.target)) return;
      if (rail.contains(e.target)) return;
      setPlaylistOpen(doc, false);
    });
    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isPlaylistOpen(doc)) setPlaylistOpen(doc, false);
    });
    /* 侧栏高亮按当前地址同步，软切换时侧栏保持常驻不闪烁 */
    var normPath = function (p) {
      p = String(p || '/').replace(/\/index\.php$/i, '/').replace(/\/+$/, '');
      return p || '/';
    };
    var linkPath = function (a) {
      try { return normPath(new URL(a.getAttribute('href') || '/', doc.defaultView.location.href).pathname); } catch (e) { return ''; }
    };
    var setRailActive = function (href) {
      var target;
      try { target = normPath(new URL(href, doc.defaultView.location.href).pathname); } catch (e) { target = normPath(doc.defaultView.location.pathname); }
      Array.prototype.forEach.call(rail.querySelectorAll('.xs-link'), function (a) {
        var on = linkPath(a) === target;
        a.classList.toggle('is-current', on);
        if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
      });
    };
    var syncRailActive = function () {
      if (!rail.isConnected) return;
      setRailActive(doc.defaultView.location.href);
      positionRail(rail, doc);
      positionPlaylistPop(doc);
    };
    var runPjaxScripts = function (container) {
      Array.prototype.forEach.call(container.querySelectorAll('script'), function (oldScript) {
        var script = doc.createElement('script');
        Array.prototype.forEach.call(oldScript.attributes, function (attr) {
          script.setAttribute(attr.name, attr.value);
        });
        script.text = oldScript.textContent;
        oldScript.parentNode.replaceChild(script, oldScript);
      });
    };
    var navBusy = false;
    var softNavigate = function (url, push) {
      if (navBusy) return;
      navBusy = true;
      if (push) setRailActive(url);
      fetch(url, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'SleekPjax' }
      }).then(function (response) {
        if (!response.ok) throw new Error('http ' + response.status);
        return response.text();
      }).then(function (html) {
        var nextDoc = new DOMParser().parseFromString(html, 'text/html');
        var nextMain = nextDoc.getElementById('main');
        var curMain = doc.getElementById('main');
        if (!nextMain || !curMain) throw new Error('missing main');
        var imported = doc.importNode(nextMain, true);
        curMain.replaceWith(imported);
        doc.title = nextDoc.title;
        var keepClasses = ['has-mini-player', 'lightbox-open', 'overlay-open', 'status-open', 'mui-scrolling', 'nav-open'];
        var kept = keepClasses.filter(function (cls) { return doc.body.classList.contains(cls); });
        doc.body.className = nextDoc.body.className;
        kept.forEach(function (cls) { doc.body.classList.add(cls); });
        runPjaxScripts(imported);
        if (push) {
          try { doc.defaultView.history.pushState({ sleekPjax: true }, '', url); } catch (e) {}
        }
        doc.defaultView.scrollTo(0, 0);
        doc.dispatchEvent(new CustomEvent('sleek:pjax', { detail: { url: url } }));
        syncRailActive();
        navBusy = false;
      }).catch(function (err) {
        navBusy = false;
        if (err && err.name === 'AbortError') return;
        doc.defaultView.location.href = url;
      });
    };
    doc.addEventListener('sleek:pjax', function () {
      syncRailActive();
      window.setTimeout(syncRailActive, 150);
      window.setTimeout(syncRailActive, 600);
    });
    initWeather(rail, doc);
    syncMusicUI();
    document.documentElement.classList.add('xs-rail-ready');
  }



  function showRailToast(doc, msg) {
    var rail = doc.getElementById('xs-rail');
    if (!rail) return;
    var toast = rail.querySelector('.xs-toast');
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('is-show');
    window.clearTimeout(rail._xsToastTimer);
    rail._xsToastTimer = window.setTimeout(function () {
      toast.classList.remove('is-show');
    }, 2400);
  }

  function resolveQQ(v) {
    v = String(v || '').trim();
    if (!v) return '';
    if (/^(https?:\/\/|tencent:\/\/|mqqwpa:\/\/)/i.test(v)) return v;
    var digits = v.replace(/^qq[:：]?\s*/i, '').replace(/\D/g, '');
    if (!digits) return '';
    return 'https://wpa.qq.com/msgrd?v=3&uin=' + encodeURIComponent(digits) + '&site=qq&menu=yes';
  }

  function resolveGithub(v) {
    v = String(v || '').trim();
    if (!v) return '';
    if (/^https?:\/\//i.test(v)) return v;
    if (/^[a-z0-9-]+(\.[a-z0-9-]+)+([\/?#].*)?$/i.test(v)) return 'https://' + v;
    return 'https://github.com/' + v.replace(/^@/, '').replace(/^\/+/, '');
  }

  function applySocialUI(doc) {
    var rail = doc.getElementById('xs-rail');
    if (!rail) return;
    var qqEl = rail.querySelector('[data-contact="qq"]');
    var ghEl = rail.querySelector('[data-contact="github"]');
    var qqRaw = String(socialState.qq || '').trim();
    var qqHref = resolveQQ(qqRaw);
    if (qqEl) {
      if (qqHref) {
        var qqDigits = qqRaw.replace(/\D/g, '');
        var qqTitle = qqDigits ? ('QQ：' + qqDigits) : 'QQ';
        qqEl.setAttribute('href', qqHref);
        qqEl.setAttribute('target', '_blank');
        qqEl.setAttribute('rel', 'noopener noreferrer');
        qqEl.setAttribute('title', qqTitle);
        qqEl.setAttribute('aria-label', qqTitle);
        qqEl.removeAttribute('aria-disabled');
      } else {
        qqEl.setAttribute('href', '#');
        qqEl.setAttribute('title', 'QQ（后台未填写）');
        qqEl.setAttribute('aria-label', 'QQ（后台未填写）');
        qqEl.setAttribute('aria-disabled', 'true');
      }
    }
    var ghRaw = String(socialState.github || '').trim();
    var ghHref = resolveGithub(ghRaw);
    if (ghEl) {
      if (ghHref) {
        ghEl.setAttribute('href', ghHref);
        ghEl.setAttribute('target', '_blank');
        ghEl.setAttribute('rel', 'noopener noreferrer');
        ghEl.setAttribute('title', 'GitHub');
        ghEl.setAttribute('aria-label', 'GitHub');
        ghEl.removeAttribute('aria-disabled');
      } else {
        ghEl.setAttribute('href', '#');
        ghEl.setAttribute('title', 'GitHub（后台未填写）');
        ghEl.setAttribute('aria-label', 'GitHub（后台未填写）');
        ghEl.setAttribute('aria-disabled', 'true');
      }
    }
  }


  var boot = function () {
    if (!document.querySelector('.top-nav')) return;
    injectRail();
    window.setInterval(syncMusicUI, 250);
    /* 只有视口尺寸变化时才重新定位；滚动时不再反复改写侧栏位置与高度 */
    var lastViewportW = window.innerWidth;
    var lastViewportH = window.innerHeight;
    var relocate = function () {
      positionRail(document.getElementById('xs-rail'), document);
      positionPlaylistPop(document);
      positionMoonPop(document);
    };
    window.addEventListener('resize', function () {
      var w = window.innerWidth;
      var h = window.innerHeight;
      if (w === lastViewportW && h === lastViewportH) return;
      lastViewportW = w;
      lastViewportH = h;
      relocate();
    });
    document.addEventListener('sleek:pjax', function () {
      window.setTimeout(relocate, 160);
      window.setTimeout(relocate, 600);
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
