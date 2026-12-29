<?php
/** 初始化组件（沿用 Typecho 旧别名，与现有插件面板保持一致） */
Typecho_Widget::widget('Widget_Init');
Typecho_Plugin::factory('admin/common.php')->begin();

Typecho_Widget::widget('Widget_Options')->to($options);
Typecho_Widget::widget('Widget_User')->to($user);
Typecho_Widget::widget('Widget_Security')->to($security);
Typecho_Widget::widget('Widget_Menu')->to($menu);

require_once __DIR__ . '/lib.php';

if (!$user->pass('administrator', true)) {
    http_response_code(403);
    exit('无权访问');
}

$request = $options->request;
$response = $options->response;
$cfg = Wxp::config();
$state = Wxp::stateRead();
$bindCode = (string) ($state['bind_code'] ?? '');
$callbackUrl = Wxp::callbackUrl();
$outboundIp = (string) ($state['outbound_ip'] ?? '');
if ($outboundIp === '') {
    $outboundIp = Wxp::detectOutboundIp(false);
}
$token = (string) $security->getToken('WeChatPublish');
$settingsUrl = (string) $options->adminUrl('options-plugin.php?config=WeChatPublish');

include 'header.php';
include 'menu.php';
?>
<style>
.wxp-wrap { max-width: 1080px; }
.wxp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 16px; }
@media (max-width: 860px) { .wxp-grid { grid-template-columns: 1fr; } }
.wxp-card { background: #fff; border: 1px solid #dfe3e8; border-radius: 10px; padding: 16px 18px; box-shadow: 0 2px 8px rgba(0,0,0,.03); }
.wxp-card h3 { margin: 0 0 10px; font-size: 15px; color: #2b3440; }
.wxp-card p { margin: 6px 0; color: #5c6775; line-height: 1.7; }
.wxp-row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin: 8px 0; }
.wxp-input { flex: 1; min-width: 220px; padding: 7px 9px; border: 1px solid #d5dbe3; border-radius: 6px; background: #f8fafc; font-family: Consolas, Monaco, monospace; font-size: 12px; color: #2f3b4a; }
.wxp-btn { cursor: pointer; border: 1px solid #cbd4df; background: #fff; color: #334155; border-radius: 6px; padding: 6px 12px; font-size: 13px; line-height: 1.4; }
.wxp-btn:hover { border-color: #75a4d8; color: #1f5f9e; }
.wxp-btn.primary { background: #4a90e2; border-color: #4a90e2; color: #fff; }
.wxp-btn.primary:hover { background: #3b7fce; color: #fff; }
.wxp-btn:disabled { opacity: .55; cursor: not-allowed; }
.wxp-code { display: inline-block; font-family: Consolas, Monaco, monospace; font-size: 28px; letter-spacing: 4px; font-weight: 700; color: #1f5f9e; background: #f0f6ff; border-radius: 8px; padding: 5px 14px; margin: 4px 0; }
.wxp-note { font-size: 12px; color: #8a95a3; }
.wxp-warn { background: #fff8e6; border: 1px solid #f1d68b; color: #7a5a00; border-radius: 8px; padding: 10px 12px; margin-top: 12px; font-size: 13px; }
.wxp-ok { color: #1b7f4b; }
.wxp-bad { color: #b42318; }
.wxp-log { background: #f7f9fc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; min-height: 56px; margin-top: 10px; font-size: 13px; line-height: 1.7; color: #3d4a5c; white-space: pre-wrap; word-break: break-word; }
.wxp-list { margin: 8px 0 0; padding: 0; list-style: none; }
.wxp-list li { display: flex; justify-content: space-between; gap: 10px; align-items: center; padding: 7px 0; border-bottom: 1px dashed #e5e9ef; font-size: 13px; color: #465265; }
.wxp-list li:last-child { border-bottom: 0; }
.wxp-table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
.wxp-table th, .wxp-table td { text-align: left; padding: 9px 8px; border-bottom: 1px solid #e8edf3; vertical-align: middle; }
.wxp-table th { background: #f7f9fc; color: #526071; font-weight: 600; }
.wxp-badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 12px; }
.wxp-badge.ok { background: #eaf8f0; color: #1b7f4b; }
.wxp-badge.no { background: #fff1f0; color: #b42318; }
.wxp-steps { margin: 8px 0 0 18px; padding: 0; color: #5c6775; line-height: 1.9; font-size: 13px; }
.wxp-tabs-note { margin-bottom: 12px; }
</style>

<section class="typecho-page-title">
    <h2>微信发布</h2>
</section>

<div class="row typecho-page-main wxp-wrap">
    <div class="col-mb-12">
        <div class="wxp-tabs-note">
            <a class="wxp-btn" href="<?php echo htmlspecialchars($settingsUrl, ENT_QUOTES, 'UTF-8'); ?>">插件设置（AppID / AppSecret / Token）</a>
            <button type="button" class="wxp-btn primary" id="wxp-diagnose-btn">检测公众号接口权限</button>
        </div>

        <?php if ($cfg['appId'] === '' || $cfg['appSecret'] === ''): ?>
            <div class="wxp-warn">还没有填写公众号 AppID 或 AppSecret。请先点击上方「插件设置」填写，否则公众号无法绑定和同步草稿。</div>
        <?php endif; ?>

        <div class="wxp-grid">
            <div class="wxp-card">
                <h3>1. 公众号后台配置</h3>
                <p>公众号后台 → 设置与开发 → 基本配置：</p>
                <div class="wxp-row">
                    <input class="wxp-input" id="wxp-callback-url" readonly value="<?php echo htmlspecialchars($callbackUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="button" class="wxp-btn" id="wxp-copy-url">复制</button>
                </div>
                <div class="wxp-row"><span class="wxp-note">服务器 URL 填上面这个地址；Token 填插件设置里的「服务器配置 Token」；消息加解密可选「明文模式」。</span></div>
                <p>服务器出口 IP（加入公众号 IP 白名单）：<strong id="wxp-ip"><?php echo htmlspecialchars($outboundIp !== '' ? $outboundIp : '请在后台查看服务器公网 IP', ENT_QUOTES, 'UTF-8'); ?></strong></p>
                <ol class="wxp-steps">
                    <li>插件设置里填写 AppID、AppSecret，保存。</li>
                    <li>公众号后台添加服务器 IP 白名单。</li>
                    <li>公众号后台「服务器配置」填 URL 和 Token，提交并启用。</li>
                    <li>点击本页「检测公众号接口权限」确认凭证和草稿接口状态。</li>
                </ol>
            </div>

            <div class="wxp-card">
                <h3>2. 绑定管理员微信</h3>
                <p>只有绑定的微信才能给公众号发内容发布文章，避免陌生人发稿。</p>
                <div class="wxp-row">
                    <span class="wxp-code" id="wxp-bind-code"><?php echo htmlspecialchars($bindCode, ENT_QUOTES, 'UTF-8'); ?></span>
                    <button type="button" class="wxp-btn" id="wxp-refresh-code">刷新绑定码</button>
                </div>
                <p>用你的微信给公众号发送：<strong>绑定 <?php echo htmlspecialchars($bindCode, ENT_QUOTES, 'UTF-8'); ?></strong></p>
                <div class="wxp-log" id="wxp-binding-status">正在读取绑定状态…</div>
                <ul class="wxp-list" id="wxp-openids"></ul>
            </div>

            <div class="wxp-card" style="grid-column: 1 / -1;">
                <h3>3. 从公众号草稿箱同步到博客</h3>
                <p>在公众号后台或「订阅号助手」里写好草稿，然后在这里一键同步。同步时会自动把正文图片上传到 7bu 图床（不占用本站存储）并直接发布。</p>
                <div class="wxp-row">
                    <button type="button" class="wxp-btn primary" id="wxp-load-drafts">刷新草稿列表</button>
                    <button type="button" class="wxp-btn" id="wxp-sync-all">同步全部未同步草稿</button>
                    <span class="wxp-note" id="wxp-drafts-note"></span>
                </div>
                <div id="wxp-drafts-box"><div class="wxp-log">点击「刷新草稿列表」读取公众号草稿。</div></div>
            </div>

            <div class="wxp-card">
                <h3>接口诊断结果</h3>
                <div class="wxp-log" id="wxp-diagnose-box">点击上方「检测公众号接口权限」查看 AppID/AppSecret、IP 白名单和草稿接口权限。</div>
            </div>

            <div class="wxp-card">
                <h3>最近通过微信发布的文章</h3>
                <div class="wxp-log" id="wxp-imported-box">正在读取…</div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var API = '/usr/plugins/WeChatPublish/admin-api.php';
    var TOKEN = <?php echo json_encode($token, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    function api(action, data) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('_token', TOKEN);
        if (data) {
            Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
        }
        return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return { ok: false, error: '服务器返回异常（HTTP ' + r.status + '）' }; }); });
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function fmtTime(ts) {
        if (!ts) return '-';
        var d = new Date(ts * 1000);
        function p(n) { return n < 10 ? '0' + n : '' + n; }
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes());
    }

    function loadState() {
        return api('state').then(function (res) {
            if (!res.ok) {
                document.getElementById('wxp-binding-status').textContent = res.error || '读取失败';
                return;
            }
            var codeEl = document.getElementById('wxp-bind-code');
            if (codeEl && res.bind_code) codeEl.textContent = res.bind_code;
            var urlEl = document.getElementById('wxp-callback-url');
            if (urlEl && res.callback_url) urlEl.value = res.callback_url;

            var openids = res.openids || [];
            document.getElementById('wxp-binding-status').textContent = openids.length
                ? '已绑定 ' + openids.length + ' 个管理员微信。'
                : '还没有绑定管理员微信。发送 绑定 ' + res.bind_code + ' 到公众号即可。';
            var list = document.getElementById('wxp-openids');
            list.innerHTML = openids.map(function (o) {
                return '<li><span>' + esc(o.short) + '</span><button type="button" class="wxp-btn" data-unbind="' + esc(o.openid) + '">解绑</button></li>';
            }).join('');
            list.querySelectorAll('[data-unbind]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!confirm('确认解绑这个微信吗？解绑后它将不能再发文章。')) return;
                    api('unbind', { openid: btn.getAttribute('data-unbind') }).then(function (r) {
                        if (!r.ok) alert(r.error || '解绑失败');
                        loadState();
                    });
                });
            });

            var imported = res.imported || [];
            document.getElementById('wxp-imported-box').innerHTML = imported.length
                ? imported.map(function (it) {
                    var links = (it.urls || []).map(function (u, i) {
                        return '<a href="' + esc(u) + '" target="_blank">文章' + (i + 1) + '</a>';
                    }).join(' ');
                    return '<div>' + fmtTime(it.time) + ' · 《' + esc(it.title) + '》 ' + links + '</div>';
                }).join('')
                : '还没有通过微信发布的文章。';
        });
    }

    document.getElementById('wxp-copy-url').addEventListener('click', function () {
        var el = document.getElementById('wxp-callback-url');
        el.select();
        try { document.execCommand('copy'); } catch (e) {}
        if (navigator.clipboard) navigator.clipboard.writeText(el.value).catch(function(){});
        var btn = this;
        btn.textContent = '已复制';
        setTimeout(function () { btn.textContent = '复制'; }, 1200);
    });

    document.getElementById('wxp-refresh-code').addEventListener('click', function () {
        if (!confirm('刷新后旧绑定码立即失效，确定吗？')) return;
        api('refresh_code').then(function (r) {
            if (!r.ok) { alert(r.error || '刷新失败'); return; }
            location.reload();
        });
    });

    document.getElementById('wxp-diagnose-btn').addEventListener('click', function () {
        var box = document.getElementById('wxp-diagnose-box');
        box.textContent = '正在检测，请稍候…';
        api('diagnose').then(function (r) {
            if (!r.ok) { box.textContent = r.error || '检测失败'; return; }
            var lines = [];
            lines.push('配置：AppID ' + (r.appId_set ? '已填' : '未填') + '，AppSecret ' + (r.appSecret_set ? '已填' : '未填') + '，Token ' + (r.token_set ? '已填' : '未填'));
            if (r.outbound_ip) {
                document.getElementById('wxp-ip').textContent = r.outbound_ip;
                lines.push('服务器出口 IP：' + r.outbound_ip);
            }
            if (r.token_ok) {
                lines.push('access_token：获取成功');
                lines.push('草稿箱接口：' + (r.draft_api_ok ? '可用' : '不可用 — ' + (r.draft_api_error || '未知错误')));
            } else {
                lines.push('access_token：失败 — ' + (r.token_error || '未知错误'));
                lines.push('草稿箱接口：未能检测');
            }
            lines.push('聊天窗口发布：只需服务器 URL 和 Token 配置成功即可使用，不依赖草稿接口。');
            box.innerHTML = lines.map(esc).join('\n');
        });
    });

    function loadDrafts() {
        var box = document.getElementById('wxp-drafts-box');
        var note = document.getElementById('wxp-drafts-note');
        box.innerHTML = '<div class="wxp-log">正在读取公众号草稿…</div>';
        api('list_drafts').then(function (r) {
            if (!r.ok) {
                note.textContent = '';
                box.innerHTML = '<div class="wxp-log wxp-bad">读取失败：' + esc(r.error || '未知错误') + '</div>';
                return;
            }
            var items = r.items || [];
            note.textContent = '共 ' + (r.total_count || items.length) + ' 篇草稿';
            if (!items.length) {
                box.innerHTML = '<div class="wxp-log">公众号草稿箱里还没有草稿。</div>';
                return;
            }
            var rows = items.map(function (it) {
                var status = it.imported ? '<span class="wxp-badge ok">已同步</span>' : '<span class="wxp-badge no">未同步</span>';
                var action = it.imported
                    ? (it.imported_urls || []).map(function (u, i) { return '<a target="_blank" href="' + esc(u) + '">查看文章' + (i + 1) + '</a>'; }).join(' ')
                    : '<button type="button" class="wxp-btn primary" data-sync="' + esc(it.media_id) + '">同步并发布</button>';
                return '<tr><td>《' + esc(it.title) + '》' + (it.count > 1 ? ' <span class="wxp-note">共 ' + it.count + ' 篇</span>' : '') + '</td>'
                    + '<td>' + fmtTime(it.update_time) + '</td><td>' + status + '</td><td>' + action + '</td></tr>';
            }).join('');
            box.innerHTML = '<table class="wxp-table"><thead><tr><th>草稿标题</th><th>更新时间</th><th>状态</th><th>操作</th></tr></thead><tbody>' + rows + '</tbody></table>';
            box.querySelectorAll('[data-sync]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    btn.disabled = true;
                    btn.textContent = '同步中…';
                    api('sync_draft', { media_id: btn.getAttribute('data-sync') }).then(function (res) {
                        if (!res.ok) {
                            alert(res.error || '同步失败');
                            btn.disabled = false;
                            btn.textContent = '同步并发布';
                            return;
                        }
                        var links = (res.posts || []).map(function (p) { return '《' + p.title + '》 ' + p.url; }).join('\n');
                        alert('同步成功，已发布：\n' + links);
                        loadDrafts();
                        loadState();
                    });
                });
            });
        });
    }

    document.getElementById('wxp-load-drafts').addEventListener('click', loadDrafts);

    document.getElementById('wxp-sync-all').addEventListener('click', function () {
        var btn = this;
        if (!confirm('把所有未同步的公众号草稿（最多 10 篇）直接发布到网站，确定吗？')) return;
        btn.disabled = true;
        btn.textContent = '同步中…';
        api('sync_all').then(function (r) {
            btn.disabled = false;
            btn.textContent = '同步全部未同步草稿';
            if (!r.ok) { alert(r.error || '同步失败'); return; }
            var results = r.results || [];
            if (!results.length) { alert('没有需要同步的新草稿。'); return; }
            var okCount = results.filter(function (x) { return x.ok; }).length;
            alert('同步完成：成功 ' + okCount + ' 篇，失败 ' + (results.length - okCount) + ' 篇。');
            loadDrafts();
            loadState();
        });
    });

    loadState();
})();
</script>

<?php include 'footer.php'; ?>