<?php
/**
 * 微信发布后台 AJAX 接口（需管理员登录 + Typecho CSRF Token）。
 */
$configFile = dirname(__DIR__, 3) . '/config.inc.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('ok' => false, 'error' => 'Config not found'), JSON_UNESCAPED_UNICODE);
    exit;
}
require_once $configFile;
require_once __DIR__ . '/lib.php';

\Widget\Init::alloc();
$user = \Widget\User::alloc();
$security = \Widget\Security::alloc();

function wxp_api_json($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!$user->hasLogin() || !$user->pass('administrator', true)) {
    wxp_api_json(array('ok' => false, 'error' => '请先以管理员身份登录后台。'), 401);
}

$provided = (string) ($_POST['_token'] ?? $_GET['_token'] ?? '');
$expected = (string) $security->getToken('WeChatPublish');
if ($expected === '' || !hash_equals($expected, $provided)) {
    wxp_api_json(array('ok' => false, 'error' => '页面令牌已过期，请刷新后台页面后重试。'), 403);
}

$action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');

try {
    if ($action === 'state') {
        $state = Wxp::stateRead();
        $openids = array();
        foreach (($state['openids'] ?? array()) as $oid) {
            $openids[] = array('openid' => (string) $oid, 'short' => '…' . substr((string) $oid, -8));
        }
        $imported = array();
        foreach (($state['imported'] ?? array()) as $mid => $item) {
            $imported[] = array(
                'media_id' => (string) $mid,
                'time' => (int) ($item['time'] ?? 0),
                'title' => (string) ($item['title'] ?? ''),
                'urls' => isset($item['urls']) && is_array($item['urls']) ? $item['urls'] : array(),
            );
        }
        usort($imported, function ($a, $b) { return $b['time'] <=> $a['time']; });
        wxp_api_json(array(
            'ok' => true,
            'bind_code' => (string) ($state['bind_code'] ?? ''),
            'openids' => $openids,
            'imported' => array_slice($imported, 0, 20),
            'callback_url' => Wxp::callbackUrl(),
        ));
    }

    if ($action === 'refresh_code') {
        $newCode = '';
        Wxp::stateMutate(function ($s) use (&$newCode) {
            do {
                $newCode = (string) mt_rand(100000, 999999);
            } while ($newCode === (string) ($s['bind_code'] ?? ''));
            $s['bind_code'] = $newCode;
            return $s;
        });
        wxp_api_json(array('ok' => true, 'bind_code' => $newCode));
    }

    if ($action === 'unbind') {
        $oid = trim((string) ($_POST['openid'] ?? ''));
        if ($oid === '') {
            wxp_api_json(array('ok' => false, 'error' => '缺少 openid'));
        }
        Wxp::stateMutate(function ($s) use ($oid) {
            $s['openids'] = array_values(array_filter(($s['openids'] ?? array()), function ($x) use ($oid) {
                return (string) $x !== $oid;
            }));
            unset($s['sessions'][$oid]);
            return $s;
        });
        wxp_api_json(array('ok' => true));
    }

    if ($action === 'diagnose') {
        wxp_api_json(Wxp::diagnose());
    }

    if ($action === 'list_drafts') {
        @set_time_limit(60);
        $res = Wxp::listDrafts(0, 20);
        if (empty($res['ok'])) {
            wxp_api_json($res);
        }
        $state = Wxp::stateRead();
        $imported = $state['imported'] ?? array();
        foreach ($res['items'] as &$item) {
            $item['imported'] = !empty($imported[$item['media_id']]);
            $item['imported_time'] = $item['imported'] ? (int) ($imported[$item['media_id']]['time'] ?? 0) : 0;
            $item['imported_urls'] = $item['imported'] && !empty($imported[$item['media_id']]['urls'])
                ? $imported[$item['media_id']]['urls'] : array();
        }
        unset($item);
        wxp_api_json(array('ok' => true, 'items' => $res['items'], 'total_count' => $res['total_count']));
    }

    if ($action === 'sync_draft') {
        @set_time_limit(180);
        $mediaId = trim((string) ($_POST['media_id'] ?? ''));
        if ($mediaId === '') {
            wxp_api_json(array('ok' => false, 'error' => '缺少 media_id'));
        }
        $state = Wxp::stateRead();
        if (!empty($state['imported'][$mediaId])) {
            wxp_api_json(array('ok' => false, 'error' => '这篇草稿已经同步过，如需重新同步请先删除旧文章。'));
        }
        $res = Wxp::importDraft($mediaId);
        if (empty($res['ok'])) {
            wxp_api_json($res);
        }
        wxp_api_json(array('ok' => true, 'posts' => $res['posts']));
    }

    if ($action === 'sync_all') {
        @set_time_limit(240);
        $res = Wxp::listDrafts(0, 20);
        if (empty($res['ok'])) {
            wxp_api_json($res);
        }
        $state = Wxp::stateRead();
        $imported = $state['imported'] ?? array();
        $results = array();
        $done = 0;
        foreach ($res['items'] as $item) {
            if (!empty($imported[$item['media_id']])) {
                continue;
            }
            if ($done >= 10) {
                break;
            }
            $done++;
            $one = Wxp::importDraft($item['media_id']);
            $results[] = array(
                'media_id' => $item['media_id'],
                'title' => $item['title'],
                'ok' => !empty($one['ok']),
                'posts' => $one['posts'] ?? array(),
                'error' => $one['error'] ?? '',
            );
        }
        wxp_api_json(array('ok' => true, 'results' => $results));
    }

    wxp_api_json(array('ok' => false, 'error' => '未知操作：' . $action), 400);
} catch (\Throwable $e) {
    wxp_api_json(array('ok' => false, 'error' => $e->getMessage()), 500);
}