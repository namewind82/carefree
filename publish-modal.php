<?php
/**
 * 前台发布弹窗局部模板
 *
 * @package carefree
 */

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

$spUser = \Widget\User::alloc();
$spCanPublish = false;
try {
    $spCanPublish = $spUser->hasLogin() && $spUser->pass('administrator', true);
} catch (Throwable $e) {
    $spCanPublish = false;
}
if (!$spCanPublish) {
    return;
}

$spUrl = sleek_publish_url();
$spSecurity = \Widget\Security::alloc();
$spToken = $spSecurity->getToken($spUrl);
$spAutoOpen = !empty($spAutoOpen);
?>
<div class="sp-mask" id="sp-publish-mask"<?php echo $spAutoOpen ? ' data-auto-open="1"' : ''; ?> hidden>
    <div class="sp-modal sp-dialog" role="dialog" aria-modal="true" aria-labelledby="sp-publish-title">
        <div class="sp-modal-head">
            <h1 id="sp-publish-title">发布新动态</h1>
            <button type="button" class="sp-close" data-sp-close aria-label="关闭发布窗口" title="关闭">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="sp-form" autocomplete="off">
            <label class="sp-label" for="sp-title">标题<span>可选</span></label>
            <input class="sp-field" id="sp-title" name="title" type="text" maxlength="150" placeholder="添加标题，留空将作为说说发布">

            <label class="sp-label" for="sp-text">内容</label>
            <textarea class="sp-field sp-text" id="sp-text" name="text" rows="5" placeholder="想分享点什么？"></textarea>

            <label class="sp-label">图片 / 实况图 / 视频</label>
            <div class="sp-upload-row">
                <button type="button" class="sp-btn sp-btn-ghost sp-pick" id="sp-image-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><circle cx="8.5" cy="9.5" r="1.4"/><path d="m4.5 17 4.8-4.6 3.2 3 2.4-2.2 4.6 4"/></svg>
                    图片
                </button>
                <button type="button" class="sp-btn sp-btn-ghost sp-pick" id="sp-live-btn" aria-expanded="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8.2"/><circle cx="12" cy="12" r="3.1" fill="currentColor" stroke="none"/><path d="M12 1.8v2.4M12 19.8v2.4M1.8 12h2.4M19.8 12h2.4" stroke-linecap="round"/></svg>
                    实况图
                    <span class="sp-pick-count" id="sp-live-count-badge" hidden>0</span>
                </button>
                <button type="button" class="sp-btn sp-btn-ghost sp-pick" id="sp-video-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="14" height="14" rx="2.6"/><path d="m17.5 10 3-1.8v7.6l-3-1.8"/></svg>
                    视频
                </button>
                <input type="file" id="sp-image-file" accept="image/*" multiple hidden>
                <input type="file" id="sp-video-file" accept="video/*" hidden>
                <input type="file" id="sp-live-files" accept="image/jpeg,image/jpg,image/png,image/webp,video/mp4,video/quicktime,video/webm,video/x-m4v,.jpg,.jpeg,.png,.webp,.mp4,.mov,.m4v,.webm" multiple hidden>
                <span class="sp-hint">图片自动上传图床；视频建议 64MB 以内；实况图支持安卓动态照片直传，或「照片 + 短片」配对上传。</span>
            </div>

            <div class="sp-live-panel" id="sp-live-panel" hidden>
                <div class="sp-live-guide">
                    <div class="sp-live-guide-item">
                        <span class="sp-live-guide-tag">安卓</span>
                        <span><b>单文件直传</b>　选一张手机实况图，自动拆出封面与内嵌短片</span>
                    </div>
                    <div class="sp-live-guide-item">
                        <span class="sp-live-guide-tag">iPhone / 手动</span>
                        <span><b>配对上传</b>　同时选照片和短片，按文件名自动配对</span>
                    </div>
                </div>
                <button type="button" class="sp-live-drop" id="sp-live-drop">
                    <span class="sp-live-drop-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.2"/><circle cx="12" cy="12" r="3.1" fill="currentColor" stroke="none"/><path d="M12 1.8v2.4M12 19.8v2.4M1.8 12h2.4M19.8 12h2.4"/></svg>
                    </span>
                    <span class="sp-live-drop-copy">
                        <strong>选择实况图</strong>
                        <span>单张自动识别动态照片，多张自动配对照片与短片</span>
                    </span>
                    <span class="sp-live-drop-side">最多 9 张</span>
                </button>
                <div class="sp-live-grid" id="sp-live-grid" hidden></div>
                <div class="sp-live-foot">
                    <span id="sp-live-count">支持最多 9 张</span>
                    <span class="sp-live-foot-tip">发布后桌面悬停、手机长按播放</span>
                </div>
            </div>

            <div class="sp-thumbs" id="sp-thumbs" hidden></div>

            <div class="sp-video" id="sp-video" hidden>
                <video id="sp-video-el" controls playsinline preload="metadata"></video>
                <button type="button" class="sp-media-remove" id="sp-video-remove" aria-label="移除视频">×</button>
                <div class="sp-progress" id="sp-video-progress" hidden><i></i></div>
            </div>

            <div class="sp-ext" id="sp-ext" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.1.1l2-2a5 5 0 0 0-7.1-7.1l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1-.1l-2 2a5 5 0 0 0 7.1 7.1l1.1-1.1"/></svg>
                <span id="sp-ext-url"></span>
                <button type="button" class="sp-media-remove" id="sp-ext-remove" aria-label="移除链接视频">×</button>
            </div>

            <textarea class="sp-field sp-links" id="sp-links" rows="2" placeholder="或手动填写图片 / 视频链接，每行一个（可选）"></textarea>

            <div class="sp-msg" id="sp-msg" role="alert" hidden></div>

            <div class="sp-actions">
                <button type="button" class="sp-btn sp-btn-ghost" data-sp-close>取消</button>
                <button class="sp-btn sp-btn-primary" id="sp-submit" type="submit">
                    <span class="sp-submit-text" id="sp-submit-text">发布</span>
                    <span class="sp-spinner" hidden></span>
                </button>
            </div>
        </form>
    </div>

    <script>
    (function () {
        var cfg = {
            uploadUrl: <?php echo json_encode($spUrl . '?sleek_publish=upload', JSON_UNESCAPED_SLASHES); ?>,
            chunkUrl: <?php echo json_encode($spUrl . '?sleek_publish=upload_chunk', JSON_UNESCAPED_SLASHES); ?>,
            saveUrl: <?php echo json_encode($spUrl . '?sleek_publish=save', JSON_UNESCAPED_SLASHES); ?>,
            token: <?php echo json_encode($spToken); ?>
        };

        var MAX_LIVE = 9;
        var images = [];
        var video = '';
        var videoType = '';
        var uploading = 0;
        var liveOpen = false;
        var liveItems = [];
        var liveSeq = 0;

        var $ = function (id) { return document.getElementById(id); };
        var form = $('sp-form'), text = $('sp-text'), title = $('sp-title'), links = $('sp-links');
        var thumbs = $('sp-thumbs'), videoBox = $('sp-video'), videoEl = $('sp-video-el');
        var extBox = $('sp-ext'), extUrl = $('sp-ext-url');
        var livePanel = $('sp-live-panel'), liveBtn = $('sp-live-btn');
        var liveDrop = $('sp-live-drop'), liveGrid = $('sp-live-grid'), liveFilesInput = $('sp-live-files');
        var liveCount = $('sp-live-count'), liveCountBadge = $('sp-live-count-badge');
        var msg = $('sp-msg'), submit = $('sp-submit');
        var mask = $('sp-publish-mask');
        var lastFocus = null;

        function openPublishModal() {
            if (!mask || !mask.hidden) return;
            lastFocus = document.activeElement;
            mask.hidden = false;
            document.body.classList.add('sp-modal-open');
            window.setTimeout(function () { text.focus(); }, 70);
        }

        function closePublishModal() {
            if (!mask || submit.disabled) return;
            mask.hidden = true;
            document.body.classList.remove('sp-modal-open');
            if (window.location.hash === '#sp-publish') {
                window.history.replaceState(null, '', window.location.pathname + window.location.search);
            }
            if (lastFocus && typeof lastFocus.focus === 'function') {
                try { lastFocus.focus(); } catch (e) {}
            }
        }

        document.addEventListener('click', function (e) {
            var opener = e.target.closest ? e.target.closest('[data-sp-publish-open]') : null;
            if (opener) {
                e.preventDefault();
                openPublishModal();
                return;
            }
            if (!mask || mask.hidden) return;
            if (e.target === mask || (e.target.closest && e.target.closest('[data-sp-close]'))) {
                closePublishModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mask && !mask.hidden) {
                closePublishModal();
            }
        });

        if (mask && (mask.getAttribute('data-auto-open') === '1' || window.location.hash === '#sp-publish')) {
            openPublishModal();
        }

        function showMsg(s) {
            msg.textContent = s || '';
            msg.hidden = !s;
        }

        function setBusy(busy) {
            submit.disabled = busy;
            $('sp-submit-text').textContent = busy ? '发布中…' : '发布';
            submit.querySelector('.sp-spinner').hidden = !busy;
        }

        function isImageUrl(url) {
            if (!url) return false;
            var extTest = /\.(jpe?g|png|gif|webp|bmp|avif)(?:[?#&\/]|$)/i;
            if (extTest.test(url)) return true;
            var decoded = url;
            try { decoded = decodeURIComponent(url); } catch (e) {}
            if (decoded !== url && extTest.test(decoded)) return true;
            try {
                var parsed = new URL(url, window.location.href);
                if (/\.(jpe?g|png|gif|webp|bmp|avif)$/i.test(parsed.pathname)) return true;
                var fmt = (parsed.searchParams.get('wx_fmt') || parsed.searchParams.get('format') || '').toLowerCase();
                if (/^(jpe?g|png|gif|webp|bmp|avif)$/.test(fmt)) return true;
                var keys = ['url', 'src', 'image', 'img', 'file', 'pic', 'imgurl', 'imageurl'];
                for (var k = 0; k < keys.length; k++) {
                    var val = parsed.searchParams.get(keys[k]);
                    if (val && extTest.test(val)) return true;
                }
            } catch (e) {}
            return false;
        }

        function isDirectVideoUrl(url) {
            return /\.(mp4|webm|m4v|mov)(?:[?#]|$)/i.test(url);
        }

        function renderImages() {
            thumbs.innerHTML = '';
            thumbs.hidden = images.length === 0;
            images.forEach(function (src, i) {
                var item = document.createElement('div');
                item.className = 'sp-thumb';
                var img = document.createElement('img');
                img.src = src;
                img.alt = '';
                var del = document.createElement('button');
                del.type = 'button';
                del.className = 'sp-media-remove';
                del.setAttribute('aria-label', '移除图片');
                del.textContent = '×';
                del.onclick = function () { images.splice(i, 1); renderImages(); };
                item.appendChild(img);
                item.appendChild(del);
                thumbs.appendChild(item);
            });
        }

        function renderVideo() {
            videoBox.hidden = !(video && videoType === 'file');
            extBox.hidden = !(video && videoType === 'link');

            if (video && videoType === 'file') {
                videoEl.src = video;
            } else {
                videoEl.removeAttribute('src');
                videoEl.load();
            }

            if (video && videoType === 'link') {
                extUrl.textContent = video;
                extUrl.title = video;
            } else {
                extUrl.textContent = '';
            }
        }

        function clearVideo() {
            video = '';
            videoType = '';
            renderVideo();
        }

        function isLiveImageFile(file) {
            if (!file) return false;
            return /^image\/(jpe?g|png|webp)$/i.test(file.type || '') || /\.(jpe?g|png|webp)$/i.test(file.name || '');
        }

        function isLiveVideoFile(file) {
            if (!file) return false;
            return /^video\/(mp4|quicktime|webm|x-m4v)$/i.test(file.type || '') || /\.(mp4|mov|m4v|webm)$/i.test(file.name || '');
        }

        function liveBusyCount() {
            var n = 0;
            for (var i = 0; i < liveItems.length; i++) {
                if (liveItems[i].busy) n++;
            }
            return n;
        }

        function releaseLiveItem(item) {
            if (item && item.preview && item.preview.indexOf('blob:') === 0) {
                try { URL.revokeObjectURL(item.preview); } catch (e) {}
            }
            if (item) item.preview = '';
        }

        function removeLiveItemSilent(item) {
            var idx = liveItems.indexOf(item);
            if (idx >= 0) liveItems.splice(idx, 1);
            releaseLiveItem(item);
            renderLive();
        }

        function removeLiveItem(id) {
            var target = null;
            for (var i = 0; i < liveItems.length; i++) {
                if (liveItems[i].id === id) { target = liveItems[i]; break; }
            }
            if (!target) return;
            if (target.busy) {
                showMsg('这张实况图还在上传，请稍候。');
                return;
            }
            removeLiveItemSilent(target);
            showMsg('');
        }

        function makeLiveItem(previewUrl) {
            liveSeq++;
            return {
                id: 'live' + Date.now() + '_' + liveSeq,
                image: '',
                video: '',
                duration: 0,
                preview: previewUrl || '',
                busy: false,
                error: '',
                progress: 0,
                _pct: -1,
                _resume: null,
                _resumeVideo: null,
                _retry: null
            };
        }

        function setLiveProgress(item, p) {
            var clamped = Math.max(0, Math.min(1, Number(p) || 0));
            item.progress = clamped;
            var pct = Math.floor(clamped * 100);
            if (pct === item._pct) return;
            item._pct = pct;
            var tile = liveGrid.querySelector('[data-lid="' + item.id + '"]');
            if (!tile) return;
            var em = tile.querySelector('.sp-live-uploading em');
            if (em) em.textContent = pct + '%';
        }

        function renderLive() {
            if (!livePanel) return;
            livePanel.hidden = !liveOpen;
            if (liveBtn) {
                liveBtn.classList.toggle('is-active', liveOpen);
                liveBtn.setAttribute('aria-expanded', liveOpen ? 'true' : 'false');
            }
            if (liveCountBadge) {
                liveCountBadge.hidden = liveItems.length === 0;
                liveCountBadge.textContent = String(liveItems.length);
            }

            var hasItems = liveItems.length > 0;
            var busy = liveBusyCount();
            var failed = 0;
            for (var k = 0; k < liveItems.length; k++) {
                if (!liveItems[k].busy && liveItems[k].error) failed++;
            }
            liveDrop.hidden = hasItems;
            liveGrid.hidden = !hasItems;
            if (liveCount) {
                liveCount.textContent = hasItems
                    ? (liveItems.length + '/' + MAX_LIVE + ' 张实况' + (busy ? ' · 上传中' : (failed ? ' · 有上传中断' : '')))
                    : '支持最多 9 张';
            }
            if (!hasItems) {
                liveGrid.innerHTML = '';
                return;
            }

            liveGrid.innerHTML = '';
            liveItems.forEach(function (item) {
                var tile = document.createElement('div');
                tile.className = 'sp-live-item' + (item.busy ? ' is-uploading' : '') + (!item.busy && item.error ? ' is-error' : '');
                tile.setAttribute('data-lid', item.id);

                var img = document.createElement('img');
                img.src = item.image || item.preview || '';
                img.alt = '';
                img.draggable = false;
                tile.appendChild(img);

                var badge = document.createElement('span');
                badge.className = 'sp-live-badge';
                badge.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5" fill="currentColor" stroke="none"/><path d="M12 1.5v2M12 20.5v2M1.5 12h2M20.5 12h2" stroke-linecap="round"/></svg>实况';
                tile.appendChild(badge);

                var del = document.createElement('button');
                del.type = 'button';
                del.className = 'sp-live-del';
                del.setAttribute('aria-label', '移除实况图');
                del.textContent = '×';
                del.onclick = function () { removeLiveItem(item.id); };
                tile.appendChild(del);

                if (item.busy) {
                    var up = document.createElement('span');
                    up.className = 'sp-live-uploading';
                    up.innerHTML = '<i class="sp-live-spin"></i><em>' + Math.round((item.progress || 0) * 100) + '%</em>';
                    tile.appendChild(up);
                } else if (item.error) {
                    var retry = document.createElement('button');
                    retry.type = 'button';
                    retry.className = 'sp-live-retry';
                    retry.innerHTML = '<strong>上传中断</strong><span>点击重试</span>';
                    retry.onclick = function (e) {
                        e.stopPropagation();
                        if (!item.busy && typeof item._retry === 'function') item._retry();
                    };
                    tile.appendChild(retry);
                }
                liveGrid.appendChild(tile);
            });

            if (liveItems.length < MAX_LIVE) {
                var add = document.createElement('button');
                add.type = 'button';
                add.className = 'sp-live-add-tile';
                add.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>添加实况</span>';
                add.onclick = function () { liveFilesInput.click(); };
                liveGrid.appendChild(add);
            }
        }

        function probeLiveVideo(file) {
            return new Promise(function (resolve, reject) {
                if (!isLiveVideoFile(file)) {
                    reject(new Error('动态短片仅支持 MOV / MP4 / WebM。'));
                    return;
                }
                if (file.size > 20 * 1024 * 1024) {
                    reject(new Error('动态短片请控制在 20MB 以内。'));
                    return;
                }

                var url = URL.createObjectURL(file);
                var probe = document.createElement('video');
                var settled = false;

                function finish(err, duration) {
                    if (settled) return;
                    settled = true;
                    try { URL.revokeObjectURL(url); } catch (e) {}
                    if (err) reject(new Error(err));
                    else resolve(duration);
                }

                probe.preload = 'metadata';
                probe.onloadedmetadata = function () {
                    var d = Number(probe.duration || 0);
                    if (isFinite(d) && d > 5.5) finish('实况短片请剪到 5 秒以内再选。');
                    else finish(null, isFinite(d) ? d : 0);
                };
                probe.onerror = function () { finish('无法读取这段短片，请换一段 MOV / MP4。'); };
                window.setTimeout(function () { finish(null, 0); }, 4500);
                probe.src = url;
            });
        }

        function prepareLivePhoto(file) {
            return new Promise(function (resolve) {
                var isJpeg = /^image\/jpe?g$/i.test(file.type || '') || /\.jpe?g$/i.test(file.name || '');
                if (!isJpeg || file.size < 700 * 1024) {
                    resolve(file);
                    return;
                }
                var url = URL.createObjectURL(file);
                var img = new Image();
                var settled = false;
                function finish(f) {
                    if (settled) return;
                    settled = true;
                    try { URL.revokeObjectURL(url); } catch (e) {}
                    resolve(f || file);
                }
                img.onload = function () {
                    try {
                        var w = img.naturalWidth || img.width;
                        var h = img.naturalHeight || img.height;
                        if (!w || !h) { finish(file); return; }
                        var max = 2000;
                        var scale = Math.min(1, max / Math.max(w, h));
                        if (scale === 1 && file.size < 2.5 * 1024 * 1024) { finish(file); return; }
                        var cw = Math.max(1, Math.round(w * scale));
                        var ch = Math.max(1, Math.round(h * scale));
                        var canvas = document.createElement('canvas');
                        canvas.width = cw;
                        canvas.height = ch;
                        var ctx = canvas.getContext('2d');
                        if (!ctx) { finish(file); return; }
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, cw, ch);
                        ctx.drawImage(img, 0, 0, cw, ch);
                        canvas.toBlob(function (blob) {
                            if (blob && blob.size > 1024 && blob.size < file.size) {
                                var base = (file.name || 'live-cover').replace(/\.[^.]+$/, '');
                                try {
                                    finish(new File([blob], base + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                                    return;
                                } catch (e) {}
                            }
                            finish(file);
                        }, 'image/jpeg', 0.82);
                    } catch (e) { finish(file); }
                };
                img.onerror = function () { finish(file); };
                window.setTimeout(function () { finish(file); }, 6000);
                img.src = url;
            });
        }

        function makeUploadId() {
            try {
                var arr = new Uint8Array(16);
                (window.crypto || window.msCrypto).getRandomValues(arr);
                var out = '';
                for (var i = 0; i < arr.length; i++) out += ('0' + arr[i].toString(16)).slice(-2);
                return out;
            } catch (e) {
                return (Date.now().toString(16) + Math.random().toString(16).slice(2) + Math.random().toString(16).slice(2)).replace(/[^a-f0-9]/g, '').slice(0, 32);
            }
        }

        // 分片上传：512KB/片，单片失败自动重试；purpose=motion 时用于安卓动态照片
        function waitForOnline(maxWait) {
            if (navigator.onLine !== false) return Promise.resolve();
            return new Promise(function (resolve) {
                var done = false;
                function finish() {
                    if (done) return;
                    done = true;
                    window.removeEventListener('online', finish);
                    resolve();
                }
                window.addEventListener('online', finish);
                window.setTimeout(finish, maxWait || 60000);
            });
        }

        function retryDelay(attempt) {
            var base = Math.min(8000, 600 * Math.pow(1.7, Math.max(0, attempt - 1)));
            return Math.round(base + Math.random() * 350);
        }

        function uploadFileChunked(file, onProgress, options) {
            options = options || {};
            var purpose = options.purpose || '';
            var label = options.label || (purpose === 'motion' ? '动态照片' : '短片');
            var chunkSize = 512 * 1024;
            var totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
            var resume = options.resume || null;
            var uploadId = (resume && resume.uploadId && resume.chunks === totalChunks) ? resume.uploadId : makeUploadId();
            var fileName = file.name || 'live-file';
            var chunkUrl = cfg.chunkUrl || String(cfg.uploadUrl || '').replace('sleek_publish=upload', 'sleek_publish=upload_chunk');
            var startIndex = (resume && typeof resume.next === 'number')
                ? Math.max(0, Math.min(totalChunks - 1, resume.next))
                : 0;
            if (resume) {
                resume.uploadId = uploadId;
                resume.chunks = totalChunks;
                resume.next = startIndex;
            }

            function saveNext(i) {
                if (resume) resume.next = i;
            }

            function sendChunk(index, attempt) {
                return new Promise(function (resolve, reject) {
                    var start = index * chunkSize;
                    var end = Math.min(file.size, start + chunkSize);
                    var chunk = file.slice(start, end);
                    var xhr = new XMLHttpRequest();
                    var fd = new FormData();
                    fd.append('_', cfg.token);
                    if (purpose) fd.append('purpose', purpose);
                    fd.append('upload_id', uploadId);
                    fd.append('index', String(index));
                    fd.append('chunks', String(totalChunks));
                    fd.append('name', fileName);
                    fd.append('file', chunk, fileName);
                    xhr.open('POST', chunkUrl);
                    xhr.timeout = 60000;
                    xhr.upload.onprogress = function (e) {
                        if (e.lengthComputable && onProgress) {
                            onProgress((index + e.loaded / Math.max(1, e.total)) / totalChunks);
                        }
                    };
                    xhr.onload = function () {
                        var data = {};
                        try { data = JSON.parse(xhr.responseText); } catch (e) {}
                        if (xhr.status >= 200 && xhr.status < 300 && data.ok) {
                            resolve(data);
                        } else {
                            var err = new Error(data.message || (xhr.status === 413
                                ? (label + '超过服务器上传限制。')
                                : (label + '上传失败（' + xhr.status + '）')));
                            err.retry = xhr.status >= 500 || xhr.status === 429 || xhr.status === 0;
                            reject(err);
                        }
                    };
                    xhr.onerror = function () {
                        var err = new Error('网络错误，' + label + '上传中断');
                        err.retry = true;
                        reject(err);
                    };
                    xhr.ontimeout = function () {
                        var err = new Error(label + '上传超时，请重试');
                        err.retry = true;
                        reject(err);
                    };
                    xhr.send(fd);
                }).catch(function (err) {
                    var maxAttempts = 8;
                    if (err && err.retry && attempt < maxAttempts) {
                        return waitForOnline(60000).then(function () {
                            return new Promise(function (resolve) { window.setTimeout(resolve, retryDelay(attempt)); });
                        }).then(function () {
                            return sendChunk(index, attempt + 1);
                        });
                    }
                    throw err;
                });
            }

            function next(index) {
                return sendChunk(index, 1).then(function (data) {
                    saveNext(index + 1);
                    if (index === totalChunks - 1) {
                        if (onProgress) onProgress(1);
                        return data;
                    }
                    return next(index + 1);
                });
            }

            if (startIndex > 0 && onProgress) onProgress(startIndex / totalChunks);
            return next(startIndex);
        }

        function uploadFile(file, onProgress, timeoutMs, attempt) {
            attempt = attempt || 1;
            return new Promise(function (resolve, reject) {
                var xhr = new XMLHttpRequest();
                var fd = new FormData();
                fd.append('_', cfg.token);
                fd.append('file', file);
                xhr.open('POST', cfg.uploadUrl);
                if (timeoutMs) xhr.timeout = timeoutMs;
                xhr.upload.onprogress = function (e) {
                    if (e.lengthComputable && onProgress) onProgress(e.loaded / Math.max(1, e.total));
                };
                xhr.onload = function () {
                    var data = {};
                    try { data = JSON.parse(xhr.responseText); } catch (e) {}
                    if (xhr.status >= 200 && xhr.status < 300 && data.ok) {
                        resolve(data);
                    } else {
                        var err = new Error(data.message || ('上传失败（' + xhr.status + '）'));
                        err.retry = xhr.status >= 500 || xhr.status === 429 || xhr.status === 0;
                        reject(err);
                    }
                };
                xhr.onerror = function () {
                    var err = new Error('网络错误，上传中断');
                    err.retry = true;
                    reject(err);
                };
                xhr.ontimeout = function () {
                    var err = new Error('上传超时，请重试');
                    err.retry = true;
                    reject(err);
                };
                xhr.send(fd);
            }).catch(function (err) {
                if (err && err.retry && attempt < 4) {
                    return waitForOnline(45000).then(function () {
                        return new Promise(function (resolve) { window.setTimeout(resolve, retryDelay(attempt)); });
                    }).then(function () {
                        return uploadFile(file, onProgress, timeoutMs, attempt + 1);
                    });
                }
                throw err;
            });
        }

        function fileExtOf(name) {
            var m = String(name || '').match(/\.([a-z0-9]+)$/i);
            return m ? m[1].toLowerCase() : '';
        }

        function fileBaseName(name) {
            return String(name || '').replace(/\.[^.]+$/, '').toLowerCase();
        }

        function renameFileExt(file, ext, mime) {
            var name = file.name || 'file';
            if (fileExtOf(name)) return file;
            try {
                return new File([file], name + '.' + ext, {
                    type: file.type || mime || '',
                    lastModified: file.lastModified || Date.now()
                });
            } catch (e) {
                return file;
            }
        }

        function detectFileKind(bytes) {
            if (!bytes || !bytes.length) return null;
            if (bytes.length >= 3 && bytes[0] === 0xFF && bytes[1] === 0xD8 && bytes[2] === 0xFF) {
                return { kind: 'image', ext: 'jpg', mime: 'image/jpeg' };
            }
            if (bytes.length >= 4 && bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4E && bytes[3] === 0x47) {
                return { kind: 'image', ext: 'png', mime: 'image/png' };
            }
            if (bytes.length >= 12 && bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46
                && bytes[8] === 0x57 && bytes[9] === 0x45 && bytes[10] === 0x42 && bytes[11] === 0x50) {
                return { kind: 'image', ext: 'webp', mime: 'image/webp' };
            }
            if (bytes.length >= 12) {
                var ftyp = String.fromCharCode(bytes[4], bytes[5], bytes[6], bytes[7]);
                if (ftyp === 'ftyp') {
                    var brand = String.fromCharCode(bytes[8], bytes[9], bytes[10], bytes[11]).toLowerCase();
                    if (brand === 'heic' || brand === 'heix' || brand === 'hevc' || brand === 'mif1' || brand === 'msf1') {
                        return { kind: 'heic', ext: 'heic', mime: 'image/heic' };
                    }
                    if (brand === 'qt  ') return { kind: 'video', ext: 'mov', mime: 'video/quicktime' };
                    if (brand === 'isom' || brand === 'iso2' || brand === 'mp41' || brand === 'mp42'
                        || brand === 'avc1' || brand === 'M4V ' || brand === 'msnv' || brand === '3gp4'
                        || brand === '3gp5' || brand === 'dash') {
                        return { kind: 'video', ext: brand === 'M4V ' ? 'm4v' : 'mp4', mime: 'video/mp4' };
                    }
                }
            }
            return null;
        }

        function convertImageToJpeg(file, quality) {
            return new Promise(function (resolve) {
                var url = '';
                try { url = URL.createObjectURL(file); } catch (e) { resolve(null); return; }
                var img = new Image();
                var settled = false;
                function finish(out) {
                    if (settled) return;
                    settled = true;
                    try { URL.revokeObjectURL(url); } catch (e) {}
                    resolve(out);
                }
                img.onload = function () {
                    try {
                        var w = img.naturalWidth || img.width;
                        var h = img.naturalHeight || img.height;
                        if (!w || !h) { finish(null); return; }
                        var max = 2400;
                        var scale = Math.min(1, max / Math.max(w, h));
                        var canvas = document.createElement('canvas');
                        canvas.width = Math.max(1, Math.round(w * scale));
                        canvas.height = Math.max(1, Math.round(h * scale));
                        var ctx = canvas.getContext('2d');
                        if (!ctx) { finish(null); return; }
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);
                        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                        canvas.toBlob(function (blob) {
                            if (!blob || !blob.size) { finish(null); return; }
                            var base = (file.name || 'photo').replace(/\.[^.]+$/, '') || 'photo';
                            try {
                                finish(new File([blob], base + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                            } catch (e) { finish(null); }
                        }, 'image/jpeg', quality || 0.86);
                    } catch (e) { finish(null); }
                };
                img.onerror = function () { finish(null); };
                window.setTimeout(function () { finish(null); }, 8000);
                img.src = url;
            });
        }

        // 手机相册/文件选择器偶尔返回无扩展名、无 MIME 或 HEIC 的照片，先统一整理成可上传格式
        function normalizeLiveFile(file) {
            return new Promise(function (resolve) {
                if (!file) { resolve(null); return; }
                var name = file.name || 'file';
                var type = String(file.type || '').toLowerCase();
                var ext = fileExtOf(name);
                var isHeic = /^image\/hei[cf]$/.test(type) || ext === 'heic' || ext === 'heif';

                function finish(f, detected) {
                    if (!f) { resolve(null); return; }
                    if (fileExtOf(f.name || '')) { resolve(f); return; }
                    var e = detected && detected.ext ? detected.ext : '';
                    if (!e) {
                        if (/^image\/jpe?g$/.test(f.type || '')) e = 'jpg';
                        else if (f.type === 'image/png') e = 'png';
                        else if (f.type === 'image/webp') e = 'webp';
                        else if (f.type === 'video/quicktime') e = 'mov';
                        else if (f.type === 'video/webm') e = 'webm';
                        else if (f.type === 'video/x-m4v') e = 'm4v';
                        else if (/^video\//.test(f.type || '')) e = 'mp4';
                        else e = 'jpg';
                    }
                    resolve(renameFileExt(f, e, detected && detected.mime));
                }

                if (isHeic) {
                    convertImageToJpeg(file, 0.88).then(function (out) {
                        resolve(out || file);
                    });
                    return;
                }
                if (isLiveImageFile(file) || isLiveVideoFile(file)) {
                    finish(file, null);
                    return;
                }
                if (file.size > 0 && (!ext || !type)) {
                    try {
                        var reader = new FileReader();
                        reader.onload = function () {
                            var bytes = new Uint8Array(reader.result || new ArrayBuffer(0));
                            var detected = detectFileKind(bytes);
                            if (detected && detected.kind === 'heic') {
                                var nm = file.name || 'photo';
                                var heicFile = file;
                                if (!fileExtOf(nm)) {
                                    try { heicFile = new File([file], nm + '.heic', { type: 'image/heic', lastModified: file.lastModified || Date.now() }); } catch (e) {}
                                }
                                convertImageToJpeg(heicFile, 0.88).then(function (out) { resolve(out || file); });
                                return;
                            }
                            finish(file, detected);
                        };
                        reader.onerror = function () { resolve(file); };
                        reader.readAsArrayBuffer(file.slice(0, 32));
                    } catch (e) { resolve(file); }
                    return;
                }
                resolve(file);
            });
        }

        function createMotionItem(file) {
            if (!file) return null;
            if (!isLiveImageFile(file)) {
                showMsg('实况图仅支持 JPG / PNG / WebP 照片。');
                return null;
            }
            if (file.size > 64 * 1024 * 1024) {
                showMsg('动态照片请控制在 64MB 以内。');
                return null;
            }
            var preview = '';
            try { preview = URL.createObjectURL(file); } catch (e) {}
            var item = makeLiveItem(preview);
            item._file = file;
            item._resume = { next: 0 };
            item.busy = true;
            item.progress = 0;
            item._queued = true;
            item._retry = function () {
                if (!item._active) runMotionItem(item);
            };
            liveItems.push(item);
            liveOpen = true;
            renderLive();
            return item;
        }

        function runMotionItem(item) {
            return new Promise(function (resolve) {
                if (!item || item._active || item.video) { resolve(null); return; }
                var file = item._file;
                if (!file) { resolve(null); return; }
                showMsg('');
                item._active = true;
                item._queued = false;
                var finished = false;
                function settle(value) {
                    if (!finished) { finished = true; resolve(value); }
                }

                var totalChunks = Math.max(1, Math.ceil(file.size / (512 * 1024)));
                item.busy = true;
                item.error = '';
                item._pct = -1;
                item.progress = item._resume && item._resume.next ? Math.min(0.99, item._resume.next / totalChunks) : 0;
                renderLive();
                uploadFileChunked(file, function (p) {
                    setLiveProgress(item, p);
                }, {
                    purpose: 'motion',
                    label: '动态照片',
                    resume: item._resume
                }).then(function (res) {
                    item._active = false;
                    if (res && res.is_live && res.image && res.video) {
                        item.image = res.image;
                        item.video = res.video;
                        item.busy = false;
                        item.error = '';
                        item.progress = 1;
                        item._retry = null;
                        releaseLiveItem(item);
                        renderLive();
                        settle(true);
                    } else if (res && res.image) {
                        item.busy = false;
                        removeLiveItemSilent(item);
                        if (images.indexOf(res.image) === -1) images.push(res.image);
                        renderImages();
                        settle(false);
                    } else {
                        throw new Error('动态照片处理失败，请重试。');
                    }
                }).catch(function (err) {
                    item._active = false;
                    item.busy = false;
                    item.error = (err && err.message) || '动态照片上传中断';
                    renderLive();
                    showMsg(item.error + '，进度已保留，点击缩略图可继续上传。');
                    settle(null);
                });
            });
        }

        function uploadMotionItem(file) {
            var item = createMotionItem(file);
            if (!item) return Promise.resolve(null);
            return runMotionItem(item);
        }

        function createLivePairItem(imageFile, videoFile) {
            if (!imageFile || !videoFile) return null;
            if (!isLiveImageFile(imageFile)) {
                showMsg('封面仅支持 JPG / PNG / WebP 照片。');
                return null;
            }
            if (!isLiveVideoFile(videoFile)) {
                showMsg('动态短片仅支持 MOV / MP4 / WebM。');
                return null;
            }
            if (videoFile.size > 20 * 1024 * 1024) {
                showMsg('动态短片请控制在 20MB 以内。');
                return null;
            }
            if (imageFile.size > 64 * 1024 * 1024) {
                showMsg('封面照片请控制在 64MB 以内。');
                return null;
            }
            var preview = '';
            try { preview = URL.createObjectURL(imageFile); } catch (e) {}
            var item = makeLiveItem(preview);
            item._pairImage = imageFile;
            item._pairVideo = videoFile;
            item._resumeVideo = { next: 0 };
            item.busy = true;
            item.progress = 0;
            item._queued = true;
            item._retry = function () {
                if (!item._active) runLivePairItem(item);
            };
            liveItems.push(item);
            liveOpen = true;
            renderLive();
            return item;
        }

        function runLivePairItem(item) {
            return new Promise(function (resolve) {
                if (!item || item._active || item.video) { resolve(null); return; }
                var imageFile = item._pairImage, videoFile = item._pairVideo;
                if (!imageFile || !videoFile) { resolve(null); return; }
                showMsg('');
                item._active = true;
                item._queued = false;
                item.busy = true;
                item.error = '';
                item._pct = -1;
                item.progress = item.image ? 0.35 : 0;
                renderLive();
                var finished = false;
                function settle(value) {
                    if (!finished) { finished = true; resolve(value); }
                }

                probeLiveVideo(videoFile).then(function (duration) {
                    var cover = item.image ? Promise.resolve({ url: item.image }) : prepareLivePhoto(imageFile).then(function (prepared) {
                        return uploadFile(prepared, function (p) {
                            setLiveProgress(item, p * 0.35);
                        }, 90000).then(function (res) {
                            var url = (res && res.url) || '';
                            if (!url) throw new Error('封面上传失败，请重试。');
                            item.image = url;
                            return res;
                        });
                    });
                    return cover.then(function () {
                        return uploadFileChunked(videoFile, function (p) {
                            setLiveProgress(item, 0.35 + p * 0.65);
                        }, {
                            label: '短片',
                            resume: item._resumeVideo
                        });
                    }).then(function (res) {
                        item.video = (res && res.url) || '';
                        if (!item.video) throw new Error('短片上传失败，请重试。');
                        item.duration = duration || 0;
                    });
                }).then(function () {
                    item._active = false;
                    item.busy = false;
                    item.error = '';
                    item.progress = 1;
                    item._retry = null;
                    releaseLiveItem(item);
                    renderLive();
                    settle(true);
                }).catch(function (err) {
                    item._active = false;
                    item.busy = false;
                    item.error = (err && err.message) || '实况图上传中断';
                    renderLive();
                    showMsg(item.error + (item.image
                        ? '，封面已保留，点击缩略图可继续上传短片。'
                        : '，进度已保留，点击缩略图可继续上传。'));
                    settle(null);
                });
            });
        }

        function uploadLivePair(imageFile, videoFile) {
            var item = createLivePairItem(imageFile, videoFile);
            if (!item) return Promise.resolve(null);
            return runLivePairItem(item);
        }

        function handleLiveFiles(fileList) {
            var rawFiles = Array.prototype.slice.call(fileList || []);
            if (!rawFiles.length) return;
            showMsg('');
            if (liveItems.length >= MAX_LIVE) {
                showMsg('实况图最多 9 张。');
                return;
            }

            Promise.all(rawFiles.map(normalizeLiveFile)).then(function (files) {
                files = files.filter(Boolean);
                if (!files.length) return;

                var imageFiles = [], videoFiles = [], invalid = 0, heicUnsupported = 0;
                files.forEach(function (f) {
                    if (isLiveImageFile(f)) imageFiles.push(f);
                    else if (isLiveVideoFile(f)) videoFiles.push(f);
                    else {
                        invalid++;
                        if (/^image\/hei[cf]$/i.test(f.type || '') || /\.(heic|heif)$/i.test(f.name || '')) heicUnsupported++;
                    }
                });
                if (invalid > 0) {
                    showMsg('实况图仅支持 JPG / PNG / WebP 照片，以及 MP4 / MOV / WebM 短片。' + (heicUnsupported ? ' 当前浏览器无法读取 HEIC 照片，请先转为 JPG。' : ''));
                    return;
                }

                var slots = MAX_LIVE - liveItems.length;
                if (slots <= 0) {
                    showMsg('实况图最多 9 张。');
                    return;
                }

                // 只选了照片：一次性把所选缩略图全部加入列表，再按顺序逐张上传，修复手机端多选时只看到第一张的问题
                if (!videoFiles.length) {
                    var batch = imageFiles.slice(0, slots);
                    var skipped = imageFiles.length - batch.length;
                    var normalCount = 0, liveAdded = 0, failed = 0;
                    var chain = Promise.resolve();
                    var items = [];
                    batch.forEach(function (f) {
                        var item = createMotionItem(f);
                        if (item) items.push(item);
                    });
                    items.forEach(function (item) {
                        chain = chain.then(function () {
                            return runMotionItem(item).then(function (r) {
                                if (r === true) liveAdded++;
                                else if (r === false) normalCount++;
                                else failed++;
                            });
                        });
                    });
                    chain.then(function () {
                        var parts = [];
                        if (skipped > 0) parts.push('实况图最多 ' + MAX_LIVE + ' 张，已保留前 ' + batch.length + ' 张。');
                        if (normalCount > 0) parts.push(normalCount + ' 张图片没有内嵌动态短片，已作为普通图片加入' + (liveAdded ? '；' + liveAdded + ' 张识别为实况图。' : '。'));
                        if (failed > 0) parts.push(failed + ' 张实况图上传中断，点击缩略图可继续上传。');
                        showMsg(parts.join(' '));
                    });
                    return;
                }

                // 同时选了照片和短片：先按文件名配对；同名多张也不覆盖，剩余照片与短片再按选择顺序配对
                var pairs = [], pairedImg = {}, pairedVid = {};
                imageFiles.forEach(function (img, ii) {
                    var base = fileBaseName(img.name);
                    for (var vi = 0; vi < videoFiles.length; vi++) {
                        if (pairedVid[vi]) continue;
                        if (fileBaseName(videoFiles[vi].name) === base) {
                            pairedImg[ii] = true;
                            pairedVid[vi] = true;
                            pairs.push({ image: img, video: videoFiles[vi] });
                            break;
                        }
                    }
                });
                var remImgs = [], remVids = [];
                imageFiles.forEach(function (img, ii) { if (!pairedImg[ii]) remImgs.push(img); });
                videoFiles.forEach(function (v, vi) { if (!pairedVid[vi]) remVids.push(v); });
                var orderPairs = Math.min(remImgs.length, remVids.length);
                for (var oi = 0; oi < orderPairs; oi++) {
                    pairs.push({ image: remImgs[oi], video: remVids[oi] });
                }
                var leftovers = remImgs.slice(orderPairs);
                var orphans = remVids.length - orderPairs;

                var pairSlice = pairs.slice(0, slots);
                var leftoverSlots = Math.max(0, slots - pairSlice.length);
                var leftoverSlice = leftovers.slice(0, leftoverSlots);
                var keptFiles = pairSlice.length * 2 + leftoverSlice.length;
                var skippedFiles = Math.max(0, imageFiles.length + videoFiles.length - keptFiles);

                var warnings = [];
                if (skippedFiles > 0) warnings.push('实况图最多 ' + MAX_LIVE + ' 张，已保留前 ' + slots + ' 张。');
                if (orphans > 0) warnings.push('有 ' + orphans + ' 段短片没有配对照片，请同时选择同名或同数量的照片与短片。');
                if (!pairSlice.length && !leftoverSlice.length) {
                    showMsg(warnings.join(' ') || '实况图需要照片和短片配对。');
                    return;
                }

                var pairItems = [], motionItems = [];
                pairSlice.forEach(function (pair) {
                    var item = createLivePairItem(pair.image, pair.video);
                    if (item) pairItems.push(item);
                });
                leftoverSlice.forEach(function (f) {
                    var item = createMotionItem(f);
                    if (item) motionItems.push(item);
                });

                var chain2 = Promise.resolve();
                var pairUsed = 0, normalLeft = 0, pairFailed = 0, motionFailed = 0;
                pairItems.forEach(function (item) {
                    chain2 = chain2.then(function () {
                        return runLivePairItem(item).then(function (r) {
                            if (r) pairUsed++;
                            else if (item.error) pairFailed++;
                        });
                    });
                });
                motionItems.forEach(function (item) {
                    chain2 = chain2.then(function () {
                        return runMotionItem(item).then(function (r) {
                            if (r === false) normalLeft++;
                            else if (r === null) motionFailed++;
                        });
                    });
                });
                chain2.then(function () {
                    var parts = warnings.slice();
                    if (normalLeft > 0) parts.push(normalLeft + ' 张照片没有内嵌短片，已作为普通图片加入。');
                    if (pairFailed + motionFailed > 0) parts.push((pairFailed + motionFailed) + ' 张实况图上传中断，点击缩略图可继续上传。');
                    showMsg(parts.join(' '));
                });
            }).catch(function (err) {
                showMsg((err && err.message) || '读取所选文件失败，请重试。');
            });
        }

        function parseLinks() {
            var lines = (links.value || '').split(/\r?\n/);
            var firstVideo = '';
            var firstVideoType = '';

            for (var i = 0; i < lines.length; i++) {
                var url = lines[i].trim();
                if (!url) continue;
                if (!/^https?:\/\//i.test(url)) {
                    showMsg('链接需以 http(s):// 开头：' + url);
                    return false;
                }

                if (isImageUrl(url)) {
                    if (images.indexOf(url) === -1) images.push(url);
                } else if (!firstVideo) {
                    firstVideo = url;
                    firstVideoType = isDirectVideoUrl(url) ? 'file' : 'link';
                }
            }

            if (firstVideo && !video) {
                video = firstVideo;
                videoType = firstVideoType;
            }

            renderImages();
            renderVideo();
            return true;
        }

        $('sp-image-btn').onclick = function () {
            liveOpen = false;
            renderLive();
            $('sp-image-file').click();
        };
        $('sp-video-btn').onclick = function () {
            liveOpen = false;
            renderLive();
            $('sp-video-file').click();
        };

        liveBtn.onclick = function () {
            liveOpen = !liveOpen;
            renderLive();
        };

        liveDrop.onclick = function () {
            liveFilesInput.click();
        };

        liveFilesInput.onchange = function () {
            var arr = Array.prototype.slice.call(this.files || []);
            this.value = '';
            if (!arr.length) return;
            handleLiveFiles(arr);
        };

        $('sp-image-file').onchange = function () {
            var files = Array.prototype.slice.call(this.files || []);
            this.value = '';
            if (!files.length) return;
            showMsg('');
            files.forEach(function (file) {
                uploading++;
                var placeholder = document.createElement('div');
                placeholder.className = 'sp-thumb is-uploading';
                placeholder.innerHTML = '<span>上传中</span><i></i>';
                thumbs.hidden = false;
                thumbs.appendChild(placeholder);
                uploadFile(file).then(function (res) {
                    placeholder.remove();
                    images.push(res.url);
                    renderImages();
                }).catch(function (err) {
                    placeholder.remove();
                    showMsg(err.message);
                }).then(function () { uploading--; });
            });
        };

        $('sp-video-file').onchange = function () {
            var file = (this.files || [])[0];
            this.value = '';
            if (!file) return;
            showMsg('');
            var bar = $('sp-video-progress');
            bar.hidden = false;
            bar.querySelector('i').style.width = '0%';
            var canChunk = file.size > 1536 * 1024 && /\.(mp4|mov|m4v|webm)$/i.test(file.name || '');
            var task = canChunk ? uploadFileChunked(file, function (p) {
                bar.querySelector('i').style.width = Math.round(p * 100) + '%';
            }) : uploadFile(file, function (p) {
                bar.querySelector('i').style.width = Math.round(p * 100) + '%';
            });
            task.then(function (res) {
                video = res.url;
                videoType = 'file';
                renderVideo();
            }).catch(function (err) {
                showMsg(err.message);
            }).then(function () { bar.hidden = true; });
        };

        $('sp-video-remove').onclick = clearVideo;
        $('sp-ext-remove').onclick = clearVideo;
        links.addEventListener('input', function () { showMsg(''); });

        text.addEventListener('input', function () {
            text.style.height = 'auto';
            text.style.height = Math.min(text.scrollHeight, 260) + 'px';
        });

        renderLive();

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (uploading > 0 || liveBusyCount() > 0) { showMsg('素材还在上传，请稍候。'); return; }
            if (!parseLinks()) return;

            var brokenLives = liveItems.filter(function (it) {
                return !it.busy && !(it.image && it.video);
            });
            if (brokenLives.length) {
                showMsg('有实况图上传中断，请点击缩略图重试或移除后再发布。');
                return;
            }
            var readyLives = liveItems.filter(function (it) {
                return !it.busy && it.image && it.video;
            });
            if (!text.value.trim() && !images.length && !video && !readyLives.length) {
                showMsg('写点内容，或添加图片 / 视频 / 实况图。');
                return;
            }

            setBusy(true);
            showMsg('');
            var fd = new FormData();
            fd.append('_', cfg.token);
            fd.append('title', title.value);
            fd.append('text', text.value);
            fd.append('video', video);
            fd.append('images', JSON.stringify(images));
            fd.append('live_photos', JSON.stringify(readyLives.map(function (it) {
                return { image: it.image, video: it.video };
            })));

            fetch(cfg.saveUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
                .then(function (res) {
                    if (res.data.ok && res.data.url) {
                        window.location.assign(res.data.url);
                    } else {
                        setBusy(false);
                        showMsg(res.data.message || '发布失败，请重试。');
                    }
                })
                .catch(function () {
                    setBusy(false);
                    showMsg('网络错误，发布失败。');
                });
        });
    })();
    </script>
</div>

<style>
.sp-mask{
    position:fixed;
    inset:0;
    z-index:1000;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:22px;
    background:rgba(18,16,13,.48);
    backdrop-filter:blur(4px);
    -webkit-backdrop-filter:blur(4px);
    overflow-y:auto;
}
.sp-mask[hidden]{display:none}
.sp-dialog{
    width:min(100%,500px);
    max-height:calc(100dvh - 44px);
    margin:auto;
}
.sp-modal{
    display:flex;
    flex-direction:column;
    overflow:hidden;
    padding:0;
    background:var(--card,#fffdf8);
    border:1px solid var(--line,#e7ddcb);
    border-radius:16px;
    box-shadow:0 24px 70px -34px rgba(20,16,10,.58);
}
.sp-modal-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    flex:0 0 auto;
    margin:0;
    padding:16px 20px 13px;
    border-bottom:1px solid var(--line,#e7ddcb);
}
.sp-modal-head h1{
    margin:0;
    font-size:15.5px;
    line-height:1.35;
    font-weight:700;
    color:var(--text,#3b352b);
    letter-spacing:.01em;
}
.sp-close{
    width:30px;
    height:30px;
    border:0;
    border-radius:50%;
    display:grid;
    place-items:center;
    background:var(--card-2,#f8f1e4);
    color:var(--muted,#6f6658);
    text-decoration:none;
    cursor:pointer;
    transition:background .18s,color .18s;
    flex:0 0 auto;
}
.sp-close svg{width:16px;height:16px}
.sp-close:hover{background:var(--accent-soft,#f3e6cc);color:var(--accent-strong,#a66f1b)}
#sp-form{
    overflow-y:auto;
    padding:15px 20px 18px;
}
.sp-label{
    display:flex;
    align-items:center;
    gap:7px;
    margin:13px 0 6px;
    font-size:12px;
    line-height:1.4;
    color:var(--text-2,#62594b);
    font-weight:600;
}
.sp-label:first-child{margin-top:0}
.sp-label span{
    font-weight:400;
    color:var(--muted,#6f6658);
    opacity:.78;
}
.sp-field{
    width:100%;
    box-sizing:border-box;
    border:1px solid var(--line,#e7ddcb);
    background:var(--card,#fffdf8);
    border-radius:10px;
    padding:10px 12px;
    color:var(--text,#3b352b);
    font:inherit;
    font-size:13.5px;
    line-height:1.65;
    outline:none;
    resize:none;
    transition:border-color .18s,background .18s,box-shadow .18s;
}
.sp-field::placeholder{color:var(--muted,#6f6658);opacity:.72}
.sp-field:focus{
    border-color:var(--accent,#333);
    background:var(--card,#fffdf8);
    box-shadow:0 0 0 3px var(--accent-soft,rgba(51,51,51,.12));
}
.sp-title{min-height:42px;font-weight:600}
.sp-text{min-height:108px}
.sp-links{min-height:56px;margin-top:10px;line-height:1.55}
.sp-upload-row{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:8px;
}
.sp-pick{
    flex:1 1 0;
    min-width:0;
    min-height:39px;
    padding:0 10px;
    border:1px solid var(--line,#e7ddcb);
    border-radius:10px;
    background:var(--card-2,#f8f1e4);
    color:var(--text-2,#62594b);
    font-size:12.5px;
    font-weight:600;
    white-space:nowrap;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    transition:border-color .16s,background .16s,color .16s,box-shadow .16s;
}
.sp-pick svg{width:15px;height:15px;flex:0 0 auto;opacity:.82}
.sp-pick:hover{
    border-color:rgba(var(--accent-rgb,51,51,51),.28);
    background:var(--accent-soft,rgba(51,51,51,.10));
    color:var(--accent-strong,#1f1f1f);
}
.sp-pick:hover svg{opacity:1}
.sp-pick.is-active{
    border-color:var(--accent-strong,#1f1f1f);
    background:var(--card,#fffdf8);
    color:var(--accent-strong,#1f1f1f);
    box-shadow:0 0 0 2px rgba(var(--accent-rgb,51,51,51),.08);
}
.sp-pick.is-active svg{opacity:1}
.sp-hint{
    flex:1 1 100%;
    margin-top:1px;
    font-size:11.5px;
    line-height:1.55;
    color:var(--muted,#6f6658);
}
.sp-thumbs[hidden],
.sp-video[hidden],
.sp-ext[hidden],
.sp-live-panel[hidden],
.sp-live-grid[hidden],
.sp-live-drop[hidden],
.sp-pick-count[hidden],
.sp-progress[hidden]{display:none !important}
.sp-thumbs{
    display:flex;
    flex-wrap:wrap;
    gap:8px;
    margin-top:11px;
}
.sp-thumb{
    position:relative;
    width:72px;
    height:72px;
    border-radius:10px;
    overflow:hidden;
    background:var(--card-2,#f8f1e4);
    border:1px solid var(--line,#e7ddcb);
}
.sp-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.sp-thumb.is-uploading{
    display:flex;
    align-items:center;
    justify-content:center;
    flex-direction:column;
    gap:8px;
    color:var(--muted,#6f6658);
    font-size:11px;
}
.sp-thumb.is-uploading i{
    width:62%;
    height:3px;
    border-radius:99px;
    background:rgba(var(--accent-rgb,51,51,51),.14);
    overflow:hidden;
}
.sp-thumb.is-uploading i::after{
    content:"";
    display:block;
    width:45%;
    height:100%;
    background:var(--accent,#333);
    border-radius:99px;
    animation:spLoad 1s infinite ease-in-out;
}
@keyframes spLoad{0%{transform:translateX(-120%)}100%{transform:translateX(260%)}}
.sp-video{
    position:relative;
    margin-top:11px;
    border-radius:10px;
    overflow:hidden;
    background:#111;
    border:1px solid var(--line,#e7ddcb);
}
.sp-pick-count{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:16px;
    height:16px;
    padding:0 4px;
    margin-left:1px;
    border-radius:99px;
    background:var(--accent-strong,#1f1f1f);
    color:var(--card,#fff);
    font-size:9.5px;
    font-weight:700;
    line-height:1;
    font-variant-numeric:tabular-nums;
}
.sp-pick-count[hidden]{display:none}
.sp-live-panel{
    margin-top:10px;
    padding:12px;
    border:1px solid var(--line,#e7ddcb);
    border-radius:13px;
    background:var(--card-2,#f8f1e4);
    display:flex;
    flex-direction:column;
    gap:9px;
}
.sp-live-guide{
    display:flex;
    flex-direction:column;
    gap:5px;
    padding:0 1px;
}
.sp-live-guide-item{
    display:flex;
    align-items:flex-start;
    gap:7px;
    font-size:10.5px;
    line-height:1.55;
    color:var(--muted,#6f6658);
}
.sp-live-guide-tag{
    flex:0 0 auto;
    margin-top:1px;
    padding:1px 5px;
    border-radius:5px;
    border:1px solid var(--line,#e7ddcb);
    background:color-mix(in srgb,var(--card,#fffdf8) 70%,transparent);
    font-size:9px;
    font-weight:600;
    line-height:1.4;
    color:var(--text-2,#62594b);
    white-space:nowrap;
}
.sp-live-guide-item b{color:var(--text-2,#62594b);font-weight:600}
.sp-live-drop{
    width:100%;
    box-sizing:border-box;
    display:flex;
    align-items:center;
    gap:11px;
    padding:12px 13px;
    border:1px dashed var(--line-strong,#d9c9ad);
    border-radius:12px;
    background:color-mix(in srgb,var(--card,#fffdf8) 64%,transparent);
    text-align:left;
    color:var(--text-2,#62594b);
    font:inherit;
    cursor:pointer;
    transition:border-color .16s,background .16s,box-shadow .16s;
}
.sp-live-drop:hover{
    border-color:rgba(var(--accent-rgb,51,51,51),.42);
    background:var(--card,#fffdf8);
    box-shadow:0 6px 18px -14px rgba(20,16,10,.35);
}
.sp-live-drop-icon{
    width:38px;
    height:38px;
    flex:0 0 auto;
    display:grid;
    place-items:center;
    border-radius:10px;
    border:1px solid var(--line,#e7ddcb);
    background:var(--card,#fffdf8);
    color:var(--accent-strong,#1f1f1f);
}
.sp-live-drop-icon svg{width:19px;height:19px}
.sp-live-drop-copy{min-width:0;flex:1;display:flex;flex-direction:column;gap:2px}
.sp-live-drop-copy strong{font-size:12.5px;font-weight:650;line-height:1.35;color:var(--text,#3b352b)}
.sp-live-drop-copy span{font-size:10px;line-height:1.45;color:var(--muted,#6f6658)}
.sp-live-drop-side{flex:0 0 auto;font-size:9.5px;color:var(--muted,#6f6658);white-space:nowrap}
.sp-live-grid{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:7px;
}
.sp-live-item{
    position:relative;
    aspect-ratio:1/1;
    overflow:hidden;
    border-radius:10px;
    border:1px solid var(--line,#e7ddcb);
    background:var(--card,#fffdf8);
}
.sp-live-item img{display:block;width:100%;height:100%;object-fit:cover}
.sp-live-item.is-uploading img{filter:saturate(.86)}
.sp-live-item.is-error img{filter:saturate(.8) brightness(.68)}
.sp-live-badge{
    position:absolute;
    left:5px;
    top:5px;
    z-index:2;
    display:inline-flex;
    align-items:center;
    gap:3px;
    padding:2px 6px 2px 4px;
    border-radius:99px;
    background:rgba(17,17,15,.56);
    color:#fff;
    font-size:9px;
    font-weight:600;
    line-height:1.25;
    letter-spacing:.02em;
    backdrop-filter:blur(5px);
    -webkit-backdrop-filter:blur(5px);
}
.sp-live-badge svg{width:9px;height:9px;animation:spLiveSpin 5s linear infinite}
@keyframes spLiveSpin{to{transform:rotate(360deg)}}
.sp-live-del{
    position:absolute;
    right:5px;
    top:5px;
    z-index:5;
    width:22px;
    height:22px;
    padding:0;
    border:0;
    border-radius:50%;
    background:rgba(0,0,0,.52);
    color:#fff;
    font:inherit;
    font-size:15px;
    line-height:22px;
    text-align:center;
    cursor:pointer;
    transition:background .15s,opacity .15s;
}
.sp-live-del:hover{background:rgba(0,0,0,.72)}
.sp-live-uploading{
    position:absolute;
    inset:0;
    z-index:4;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:6px;
    background:rgba(20,18,14,.46);
    color:#fff;
    font-size:10px;
    font-weight:600;
    font-variant-numeric:tabular-nums;
    backdrop-filter:blur(1.5px);
    -webkit-backdrop-filter:blur(1.5px);
}
.sp-live-uploading em{font-style:normal}
.sp-live-retry{
    position:absolute;
    inset:0;
    z-index:3;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:2px;
    padding:0;
    border:0;
    border-radius:0;
    background:rgba(20,18,14,.28);
    color:#fff;
    font:inherit;
    text-align:center;
    cursor:pointer;
}
.sp-live-retry strong{font-size:10px;font-weight:650;line-height:1.3}
.sp-live-retry span{font-size:9px;line-height:1.3;opacity:.86;text-decoration:underline;text-underline-offset:2px}
.sp-live-spin{
    width:19px;
    height:19px;
    border-radius:50%;
    border:2px solid rgba(255,255,255,.34);
    border-top-color:#fff;
    animation:spSpin .7s linear infinite;
}
.sp-live-add-tile{
    aspect-ratio:1/1;
    min-width:0;
    padding:0;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:4px;
    border:1px dashed var(--line-strong,#d9c9ad);
    border-radius:10px;
    background:color-mix(in srgb,var(--card,#fffdf8) 45%,transparent);
    color:var(--muted,#6f6658);
    font:inherit;
    font-size:9.5px;
    cursor:pointer;
    transition:border-color .16s,background .16s,color .16s;
}
.sp-live-add-tile svg{width:16px;height:16px}
.sp-live-add-tile:hover{
    border-color:rgba(var(--accent-rgb,51,51,51),.42);
    background:var(--card,#fffdf8);
    color:var(--text-2,#62594b);
}
.sp-live-foot{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
    padding:0 1px;
    font-size:9.8px;
    line-height:1.4;
    color:var(--muted,#6f6658);
}
.sp-live-foot-tip{text-align:right}
.sp-video video{display:block;width:100%;max-height:360px;background:#000}
.sp-media-remove{
    position:absolute;
    top:6px;
    right:6px;
    width:24px;
    height:24px;
    padding:0;
    border:0;
    border-radius:50%;
    background:rgba(0,0,0,.56);
    color:#fff;
    font-size:17px;
    line-height:24px;
    text-align:center;
    cursor:pointer;
    z-index:2;
}
.sp-ext{
    position:relative;
    display:flex;
    align-items:center;
    gap:9px;
    margin-top:11px;
    padding:10px 34px 10px 12px;
    border:1px solid var(--line,#e7ddcb);
    border-radius:10px;
    background:var(--card-2,#f8f1e4);
    color:var(--text-2,#62594b);
    font-size:12px;
    line-height:1.5;
}
.sp-ext svg{width:16px;height:16px;flex:0 0 auto;color:var(--accent-strong,#1f1f1f)}
.sp-ext span{
    min-width:0;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}
.sp-ext .sp-media-remove{
    top:50%;
    right:7px;
    transform:translateY(-50%);
    background:rgba(38,32,24,.42);
}
.sp-progress{
    position:absolute;
    left:0;
    right:0;
    bottom:0;
    height:3px;
    background:rgba(255,255,255,.22);
}
.sp-progress i{display:block;height:100%;width:0;background:var(--accent,#333)}
.sp-actions{
    display:flex;
    gap:8px;
    margin-top:16px;
    padding-top:14px;
    border-top:1px solid var(--line,#e7ddcb);
}
.sp-btn{
    flex:1;
    min-height:41px;
    border-radius:10px;
    border:1px solid transparent;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    font:inherit;
    font-size:13.5px;
    font-weight:650;
    text-decoration:none;
    cursor:pointer;
    transition:transform .16s,opacity .16s,background .16s,border-color .16s,color .16s;
}
.sp-btn:active{transform:scale(.985)}
.sp-btn-ghost{
    border-color:var(--line,#e7ddcb);
    background:var(--card,#fffdf8);
    color:var(--text-2,#62594b);
}
.sp-btn-ghost:hover{
    border-color:var(--line-strong,#d9c9ad);
    background:var(--card-2,#f8f1e4);
    color:var(--text,#3b352b);
}
.sp-btn-primary{
    background:var(--accent,#333);
    color:var(--card,#fff);
    box-shadow:none;
}
.sp-btn-primary:hover{background:var(--accent-strong,#1f1f1f)}
.sp-btn-primary:disabled{opacity:.58;cursor:not-allowed;box-shadow:none}
.sp-spinner{
    width:15px;
    height:15px;
    border:2px solid color-mix(in srgb,currentColor 30%,transparent);
    border-top-color:currentColor;
    border-radius:50%;
    animation:spSpin .7s linear infinite;
}
@keyframes spSpin{to{transform:rotate(360deg)}}
.sp-msg{
    margin-top:12px;
    padding:9px 11px;
    border:1px solid color-mix(in srgb,#d14343 18%,var(--line,#e7ddcb));
    border-radius:10px;
    background:color-mix(in srgb,#d14343 8%,var(--card,#fffdf8));
    color:#b42318;
    font-size:12.5px;
    line-height:1.55;
}
.sp-login{
    text-align:center;
    padding:46px 26px;
}
.sp-login-icon{
    width:52px;
    height:52px;
    border-radius:14px;
    display:grid;
    place-items:center;
    margin:0 auto 16px;
    background:var(--card-2,#f8f1e4);
    border:1px solid var(--line,#e7ddcb);
    color:var(--text-2,#62594b);
}
.sp-login-icon svg{width:25px;height:25px}
.sp-login h1{font-size:18px;margin:0 0 8px;color:var(--text,#3b352b)}
.sp-login p{
    color:var(--text-2,#62594b);
    font-size:13.5px;
    line-height:1.75;
    margin:0 auto 22px;
    max-width:380px;
}
.sp-login .sp-btn{max-width:220px;margin:0 auto}
html.dark .sp-modal{
    box-shadow:0 26px 80px -30px rgba(0,0,0,.72);
}
html.dark .sp-msg{
    border-color:rgba(244,63,94,.24);
    background:rgba(244,63,94,.12);
    color:#fda4af;
}
body.sp-modal-open{overflow:hidden}
.floating-actions .floating-publish{
    width:38px;
    height:38px;
    background:#242422;
    color:#fff;
    box-shadow:0 6px 14px -9px rgba(20,20,20,.55);
    transition:transform .18s var(--ease,ease),background .18s ease,box-shadow .18s ease;
}
.floating-actions .floating-publish svg{width:18px;height:18px;stroke-width:1.75}
.floating-actions .floating-publish:hover{
    background:#a33328;
    color:#fff;
    transform:translateY(-1px);
    box-shadow:0 8px 18px -9px rgba(163,51,40,.55);
}
.floating-actions .floating-publish:active{transform:scale(.94)}
html.dark .floating-actions .floating-publish{
    background:#f2efe8;
    color:#1d1d1b;
    box-shadow:0 6px 14px -9px rgba(0,0,0,.7);
}
html.dark .floating-actions .floating-publish:hover{
    background:#a33328;
    color:#fff;
}
@media(max-width:600px){
    .floating-actions{
        right:max(10px,env(safe-area-inset-right));
        bottom:calc(10px + env(safe-area-inset-bottom));
        z-index:90;
    }
    .floating-actions .floating-publish{
        width:40px;
        height:40px;
    }
    .floating-actions .floating-publish svg{width:19px;height:19px}
    .sp-mask{padding:0;align-items:flex-end}
    .sp-dialog{width:100%;margin:0;max-height:92dvh;border-radius:18px 18px 0 0}
    .sp-modal{border-radius:18px 18px 0 0}
    .sp-modal-head{padding:15px 16px 12px}
    .sp-modal-head h1{font-size:15.5px}
    #sp-form{padding:14px 16px calc(16px + env(safe-area-inset-bottom))}
    .sp-upload-row{gap:8px}
    .sp-pick{padding:0 6px;font-size:12px;gap:4px}
    .sp-pick svg{width:14px;height:14px}
    .sp-live-guide-item{font-size:10px;gap:6px}
    .sp-live-drop{padding:11px 12px;gap:9px}
    .sp-live-drop-side{display:none}
    .sp-live-foot-tip{display:none}
    .sp-hint{flex-basis:100%}
    .sp-actions{gap:8px;margin-top:15px;padding-top:13px}
    .sp-btn{min-height:42px;font-size:13.5px}
}
</style>
