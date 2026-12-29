<?php
/**
 * 微信公众号服务器回调：验证签名，接收聊天窗口文字/图片并发布到 Typecho。
 */
$configFile = dirname(__DIR__, 3) . '/config.inc.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Config not found');
}
require_once $configFile;
require_once __DIR__ . '/lib.php';

function wxp_cb_parse_xml($raw)
{
    if (!is_string($raw) || trim($raw) === '') {
        return array();
    }
    $prev = libxml_use_internal_errors(true);
    $sx = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    if ($sx === false) {
        return array();
    }
    $get = function ($name) use ($sx) {
        return isset($sx->{$name}) ? trim((string) $sx->{$name}) : '';
    };
    return array(
        'ToUserName' => $get('ToUserName'),
        'FromUserName' => $get('FromUserName'),
        'CreateTime' => $get('CreateTime'),
        'MsgType' => $get('MsgType'),
        'Content' => isset($sx->Content) ? trim((string) $sx->Content) : '',
        'PicUrl' => $get('PicUrl'),
        'MediaId' => $get('MediaId'),
        'Format' => $get('Format'),
        'Recognition' => isset($sx->Recognition) ? trim((string) $sx->Recognition) : '',
        'MsgId' => $get('MsgId'),
        'Event' => $get('Event'),
        'Encrypt' => $get('Encrypt'),
    );
}

function wxp_cb_reply_text($to, $from, $text)
{
    return Wxp::textReplyXml($to, $from, $text);
}

function wxp_cb_help_text($bound)
{
    if (!$bound) {
        return "请先绑定管理员：\n在网站后台「管理 → 微信发布」获取 6 位绑定码，然后给公众号发送：\n绑定 123456";
    }
    return "微信发文章用法：\n"
        . "1. 发送「开始 标题」创建文章\n"
        . "2. 连续发送文字、图片或语音，自动追加到正文（图片后台上传到图床，稍等几秒再发布）\n"
        . "3. 发送「标题 新标题」可修改标题\n"
        . "4. 发送「发布」直接发布到网站\n"
        . "5. 发送「取消」放弃当前文章\n\n"
        . "单篇快捷：发送「发布 标题 | 正文」\n"
        . "发送「帮助」查看本说明。";
}

/** 识别单独发送的抖音 / 哔哩哔哩 / 网易云链接或分享文案 */
function wxp_cb_media_link_info($content)
{
    $text = trim((string) $content);
    if ($text === '') {
        return null;
    }

    $hasBili = (bool) preg_match('#(?:https?:)?//(?:(?:www|m)\.)?bilibili\.com/video/(?:BV[0-9A-Za-z]+|av\d+)|(?:https?:)?//(?:b23\.tv|bili2233\.cn)/[0-9A-Za-z]+#i', $text);
    $hasDouyin = (bool) preg_match('#(?:https?:)?//(?:v\.douyin\.com/[A-Za-z0-9_-]+|(?:www\.)?douyin\.com/(?:video|note)/\d+|(?:www\.)?iesdouyin\.com/share/(?:video|note)/\d+)#i', $text);
    $hasNetease = (bool) preg_match('#https?://[^\s<>"\']*(?:music\.163\.com|163cn\.tv)[^\s<>"\']*#i', $text);

    if (((int) $hasBili + (int) $hasDouyin + (int) $hasNetease) !== 1) {
        return null;
    }

    if ($hasBili && class_exists('\\TypechoPlugin\\BilibiliPlayer\\Plugin')) {
        $info = \TypechoPlugin\BilibiliPlayer\Plugin::linkInfo($text);
        if ($info) {
            return array('platform' => '哔哩哔哩', 'title' => $info['title'], 'url' => $info['url']);
        }
    }

    if ($hasDouyin && class_exists('\\TypechoPlugin\\DouyinPlayer\\Plugin')) {
        $info = \TypechoPlugin\DouyinPlayer\Plugin::linkInfo($text);
        if ($info) {
            return array('platform' => '抖音', 'title' => $info['title'], 'url' => $info['url']);
        }
    }

    if ($hasNetease && class_exists('\\TypechoPlugin\\SleekMusic\\Plugin')) {
        $info = \TypechoPlugin\SleekMusic\Plugin::linkInfo($text);
        if ($info) {
            return array('platform' => '网易云音乐', 'title' => $info['title'], 'url' => '');
        }
    }

    return null;
}

function wxp_cb_build_markdown($session)
{
    $parts = array();
    $blocks = isset($session['blocks']) && is_array($session['blocks']) ? $session['blocks'] : array();
    foreach ($blocks as $b) {
        if (!is_array($b)) {
            continue;
        }
        if (($b['type'] ?? '') === 'text') {
            $text = trim((string) ($b['value'] ?? ''));
            if ($text !== '') {
                $parts[] = $text;
            }
        } elseif (($b['type'] ?? '') === 'image') {
            $url = trim((string) ($b['url'] ?? ''));
            if ($url !== '') {
                $parts[] = '![图片](' . $url . ')';
            }
        } elseif (($b['type'] ?? '') === 'voice') {
            $url = trim((string) ($b['url'] ?? ''));
            if ($url !== '') {
                $rec = trim((string) ($b['recognition'] ?? ''));
                $block = '<div class="wx-voice-card">'
                    . '<span class="wx-voice-label"><svg class="wx-voice-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 14a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v5a3 3 0 0 0 3 3Zm5-3a5 5 0 0 1-10 0H5a7 7 0 0 0 6 6.92V21h2v-3.08A7 7 0 0 0 19 11h-2Z"/></svg><span>语音消息</span></span>'
                    . '<audio controls preload="metadata" src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></audio>';
                if ($rec !== '') {
                    $block .= '<span class="wx-voice-text">' . htmlspecialchars($rec, ENT_QUOTES, 'UTF-8') . '</span>';
                }
                $block .= '</div>';
                $parts[] = $block;
            }
        }
    }
    return implode("\n\n", $parts);
}

function wxp_cb_session_image_state($session)
{
    $pending = 0;
    $errors = array();
    $count = 0;
    $blocks = isset($session['blocks']) && is_array($session['blocks']) ? $session['blocks'] : array();
    foreach ($blocks as $b) {
        if (!is_array($b)) {
            continue;
        }
        $t = (string) ($b['type'] ?? '');
        if ($t === 'pending_image') {
            $pending++;
        } elseif ($t === 'image_error') {
            $errors[] = trim((string) ($b['error'] ?? '')) !== '' ? (string) $b['error'] : '未知错误';
        } elseif ($t === 'text' || $t === 'image' || $t === 'voice') {
            $count++;
        }
    }
    return array('pending' => $pending, 'errors' => $errors, 'count' => $count);
}

/** 发布前最多等待几秒让后台上传的图片落定，避免图片还没上传完就发布导致漏图 */
function wxp_cb_wait_session_images($openid, $maxWait = 2.8)
{
    $deadline = microtime(true) + $maxWait;
    while (true) {
        $st = Wxp::stateRead();
        $sess = isset($st['sessions'][$openid]) && is_array($st['sessions'][$openid]) ? $st['sessions'][$openid] : array();
        $info = wxp_cb_session_image_state($sess);
        if ($info['pending'] === 0 || microtime(true) >= $deadline) {
            return $info;
        }
        usleep(180000);
    }
}

function wxp_cb_handle_message($msg, $cfg)
{
    $openid = (string) ($msg['FromUserName'] ?? '');
    $type = strtolower((string) ($msg['MsgType'] ?? ''));
    $content = trim((string) ($msg['Content'] ?? ''));
    if ($openid === '') {
        return '无法识别用户身份';
    }

    $msgKeyRaw = (string) ($msg['MsgId'] ?? '');
    if ($msgKeyRaw === '') {
        $msgKeyRaw = $openid . '|' . ($msg['CreateTime'] ?? '') . '|' . $type;
    }
    $msgKey = sha1($msgKeyRaw);

    $state = Wxp::stateRead();
    if (!empty($state['processed'][$msgKey])) {
        $proc = $state['processed'][$msgKey];
        if (!empty($proc['reply'])) {
            return (string) $proc['reply'];
        }
        if (time() - (int) ($proc['time'] ?? 0) < 30) {
            return '正在处理中，请稍候…';
        }
    }

    // 先占位，重复投递时避免重复发文章
    Wxp::stateMutate(function ($s) use ($msgKey) {
        $s['processed'][$msgKey] = array('time' => time(), 'reply' => '');
        if (count($s['processed']) > 300) {
            uasort($s['processed'], function ($a, $b) {
                return (int) ($b['time'] ?? 0) <=> (int) ($a['time'] ?? 0);
            });
            $s['processed'] = array_slice($s['processed'], 0, 300, true);
        }
        return $s;
    });

    $reply = wxp_cb_process_real($msg, $cfg, $openid, $type, $content, $msgKey);

    Wxp::stateMutate(function ($s) use ($msgKey, $reply) {
        $s['processed'][$msgKey] = array('time' => time(), 'reply' => $reply);
        return $s;
    });

    return $reply;
}

function wxp_cb_process_real($msg, $cfg, $openid, $type, $content, $msgKey = '')
{
    $state = Wxp::stateRead();
    $openids = isset($state['openids']) && is_array($state['openids']) ? $state['openids'] : array();
    $isBound = in_array($openid, $openids, true);

    // 绑定管理员
    if (preg_match('/^绑定\s*(\d{6})$/u', $content, $m)) {
        $code = isset($state['bind_code']) ? (string) $state['bind_code'] : '';
        if ($code !== '' && hash_equals($code, $m[1])) {
            Wxp::stateMutate(function ($s) use ($openid) {
                if (!in_array($openid, $s['openids'], true)) {
                    $s['openids'][] = $openid;
                }
                return $s;
            });
            return "绑定成功。\n" . wxp_cb_help_text(true);
        }
        return '绑定码不正确，请到网站后台「管理 → 微信发布」核对后重试。';
    }

    if (!$isBound) {
        return "你还没有绑定管理员。\n在网站后台「管理 → 微信发布」获取 6 位绑定码，然后发送：\n绑定 123456";
    }

    if ($type === 'event') {
        $event = strtolower((string) ($msg['Event'] ?? ''));
        if ($event === 'subscribe') {
            return "欢迎关注。\n" . wxp_cb_help_text(true);
        }
        return '收到事件：' . ($msg['Event'] ?? '');
    }

    if ($type === 'text') {
        if ($content === '' || preg_match('/^(帮助|help|\?|？)$/iu', $content)) {
            return wxp_cb_help_text(true);
        }

        // 直接发送公众号文章链接：自动解析标题、账号与封面并发布卡片
        $hasOpenSession = isset($state['sessions'][$openid]) && is_array($state['sessions'][$openid]);
        if (!$hasOpenSession && Wxp::isWechatArticleUrl(trim($content))) {
            $link = trim($content);
            $data = Wxp::getWechatArticle($link);
            if (empty($data['ok'])) {
                return '公众号链接解析失败：' . ($data['error'] ?? '未知错误') . "\n可以先发送「开始 标题」，再发送链接和「发布」。";
            }
            $res = Wxp::createPost((string) $data['title'], $link, array('markdown' => true));
            if (empty($res['ok'])) {
                return '发布失败：' . ($res['error'] ?? '未知错误');
            }
            return '已解析公众号「' . ($data['account'] ?? '') . "」并发布到网站：\n《" . $res['title'] . "》\n" . $res['url'];
        }

        // 直接发送抖音 / 哔哩哔哩 / 网易云链接或分享文案：自动解析并发布
        if (!$hasOpenSession) {
            $mediaInfo = wxp_cb_media_link_info($content);
            if ($mediaInfo !== null) {
                $res = Wxp::createPost((string) $mediaInfo['title'], $content, array('markdown' => true));
                if (empty($res['ok'])) {
                    return '发布失败：' . ($res['error'] ?? '未知错误');
                }
                return '已解析' . $mediaInfo['platform'] . "并发布到网站：\n《" . $res['title'] . "》\n" . $res['url'];
            }
        }

        // 单篇快捷发布：发布 标题 | 正文
        if (preg_match('/^发布[ \t]+([^\r\n|｜]+)[|｜]([\s\S]+)$/u', $content, $m)) {
            $title = trim($m[1]);
            $body = trim($m[2]);
            if ($title === '' || $body === '') {
                return '格式：发布 标题 | 正文';
            }
            $res = Wxp::createPost($title, $body, array('markdown' => true));
            if (empty($res['ok'])) {
                return '发布失败：' . ($res['error'] ?? '未知错误');
            }
            return "已发布到网站：\n《" . $res['title'] . "》\n" . $res['url'];
        }

        // 开始编辑
        if (preg_match('/^开始(?:\s+([\s\S]+))?$/u', $content, $m)) {
            $title = isset($m[1]) ? trim($m[1]) : ('微信文章 ' . date('n月j日 H:i'));
            if ($title === '') {
                $title = '微信文章 ' . date('n月j日 H:i');
            }
            Wxp::stateMutate(function ($s) use ($openid, $title) {
                $s['sessions'][$openid] = array(
                    'title' => $title,
                    'blocks' => array(),
                    'updated' => time(),
                );
                return $s;
            });
            return "已开始编辑《{$title}》。\n继续发送文字、图片或语音追加到正文，发送「发布」直接发布，发送「取消」放弃。";
        }

        $session = isset($state['sessions'][$openid]) && is_array($state['sessions'][$openid]) ? $state['sessions'][$openid] : null;

        if ($session) {
            if ($content === '取消') {
                Wxp::stateMutate(function ($s) use ($openid) {
                    unset($s['sessions'][$openid]);
                    return $s;
                });
                return '已取消当前文章，没有发布。';
            }
            if (preg_match('/^标题\s+([\s\S]+)$/u', $content, $m)) {
                $newTitle = trim($m[1]);
                Wxp::stateMutate(function ($s) use ($openid, $newTitle) {
                    if (!empty($s['sessions'][$openid])) {
                        $s['sessions'][$openid]['title'] = $newTitle;
                        $s['sessions'][$openid]['updated'] = time();
                    }
                    return $s;
                });
                return '标题已改为《' . $newTitle . '》。发送「发布」即可发布。';
            }
            if ($content === '发布' || $content === '发布全文') {
                // 如果还有图片在后台上传，最多等待 2.8 秒；仍然没完成就先提示稍后再发布，绝不漏图
                $info = wxp_cb_wait_session_images($openid, 2.8);
                if ($info['pending'] > 0) {
                    return "图片正在上传到图床，目前还有 {$info['pending']} 张未完成。\n请稍等几秒后再发送「发布」，图片不会丢失。";
                }
                if (!empty($info['errors'])) {
                    return "有图片上传失败：" . implode('；', $info['errors']) . "\n请重新发送图片后再发布，或发送「取消」放弃当前文章。";
                }
                $fresh = Wxp::stateRead();
                $sessionNow = isset($fresh['sessions'][$openid]) && is_array($fresh['sessions'][$openid]) ? $fresh['sessions'][$openid] : null;
                if (!$sessionNow) {
                    return '当前没有正在编辑的文章。';
                }
                $body = wxp_cb_build_markdown($sessionNow);
                $title = trim((string) ($sessionNow['title'] ?? ''));
                if ($title === '') {
                    $title = '微信文章 ' . date('n月j日 H:i');
                }
                if ($body === '') {
                    return '正文还是空的，请先发送文字、图片或语音，再发送「发布」。';
                }
                $res = Wxp::createPost($title, $body, array('markdown' => true));
                if (empty($res['ok'])) {
                    return '发布失败：' . ($res['error'] ?? '未知错误');
                }
                Wxp::stateMutate(function ($s) use ($openid) {
                    unset($s['sessions'][$openid]);
                    return $s;
                });
                return "已发布到网站：\n《" . $res['title'] . "》\n" . $res['url'];
            }

            Wxp::stateMutate(function ($s) use ($openid, $content) {
                if (empty($s['sessions'][$openid])) {
                    $s['sessions'][$openid] = array('title' => '微信文章 ' . date('n月j日 H:i'), 'blocks' => array(), 'updated' => time());
                }
                $s['sessions'][$openid]['blocks'][] = array('type' => 'text', 'value' => $content);
                $s['sessions'][$openid]['updated'] = time();
                return $s;
            });
            $state2 = Wxp::stateRead();
            $sess2 = isset($state2['sessions'][$openid]) && is_array($state2['sessions'][$openid]) ? $state2['sessions'][$openid] : array();
            $info = wxp_cb_session_image_state($sess2);
            $count = $info['count'];
            $tail = '';
            if ($info['pending'] > 0) {
                $tail = "（还有 {$info['pending']} 张图片正在上传到图床，请稍等几秒后再发送「发布」）";
            }
            return "已追加文字（共 {$count} 段）。继续发送，或发送「发布」发布。{$tail}";
        }

        return "当前没有正在编辑的文章。\n发送「开始 标题」新建文章，或发送「发布 标题 | 正文」直接发布。\n发送「帮助」查看完整用法。";
    }

    if ($type === 'image') {
        $job = Wxp::createImageJob($openid, (string) $msgKey, (string) ($msg['MediaId'] ?? ''), (string) ($msg['PicUrl'] ?? ''));
        if (empty($job['id'])) {
            return '图片任务创建失败，请稍后重试。';
        }
        $jobId = (string) $job['id'];
        $autoStarted = false;
        Wxp::stateMutate(function ($s) use ($openid, $jobId, &$autoStarted) {
            if (empty($s['sessions'][$openid]) || !is_array($s['sessions'][$openid])) {
                $s['sessions'][$openid] = array(
                    'title' => '微信文章 ' . date('n月j日 H:i'),
                    'blocks' => array(),
                    'updated' => time(),
                );
                $autoStarted = true;
            }
            $blocks = isset($s['sessions'][$openid]['blocks']) && is_array($s['sessions'][$openid]['blocks']) ? $s['sessions'][$openid]['blocks'] : array();
            $kept = array();
            foreach ($blocks as $b) {
                // 重新发图时清掉之前的失败占位
                if (is_array($b) && ($b['type'] ?? '') === 'image_error') {
                    continue;
                }
                $kept[] = $b;
            }
            $kept[] = array('type' => 'pending_image', 'pendingId' => $jobId, 'created' => time());
            $s['sessions'][$openid]['blocks'] = $kept;
            $s['sessions'][$openid]['updated'] = time();
            return $s;
        });

        if (!Wxp::spawnImageWorker($jobId)) {
            // 后台进程不可用时退回同步处理，保证图片仍能上传
            Wxp::runImageJob($jobId);
            $st = Wxp::stateRead();
            $sess = isset($st['sessions'][$openid]) && is_array($st['sessions'][$openid]) ? $st['sessions'][$openid] : array();
            $info = wxp_cb_session_image_state($sess);
            if (!empty($info['errors'])) {
                return '图片上传失败：' . implode('；', $info['errors']);
            }
            if ($autoStarted) {
                return "已自动新建文章《" . ($sess['title'] ?? '') . "》并添加图片（共 {$info['count']} 段）。\n继续发送文字、图片或语音，发送「发布」直接发布，发送「标题 新标题」可改标题。";
            }
            return "图片已添加（共 {$info['count']} 段）。继续发送，或发送「发布」发布。";
        }

        return "图片已收到，正在上传到图床…\n上传完成后会自动加入正文，请稍等几秒后再发送「发布」。\n（如果提示仍在上传，稍后再发一次「发布」即可，图片不会丢失）";
    }

    if ($type === 'voice') {
        $saved = Wxp::getChatVoice(
            (string) ($msg['MediaId'] ?? ''),
            (string) ($msg['Format'] ?? ''),
            (string) ($msg['Recognition'] ?? '')
        );
        if (empty($saved['ok'])) {
            return '语音保存失败：' . ($saved['error'] ?? '未知错误');
        }
        $block = array(
            'type' => 'voice',
            'url' => $saved['url'],
            'recognition' => (string) ($saved['recognition'] ?? ''),
        );
        $session = isset($state['sessions'][$openid]) && is_array($state['sessions'][$openid]) ? $state['sessions'][$openid] : null;
        $autoStarted = false;
        if (!$session) {
            $autoStarted = true;
            $defaultTitle = '微信语音 ' . date('n月j日 H:i');
            Wxp::stateMutate(function ($s) use ($openid, $defaultTitle, $block) {
                if (empty($s['sessions'][$openid])) {
                    $s['sessions'][$openid] = array('title' => $defaultTitle, 'blocks' => array(), 'updated' => time());
                }
                $s['sessions'][$openid]['blocks'][] = $block;
                $s['sessions'][$openid]['updated'] = time();
                return $s;
            });
        } else {
            Wxp::stateMutate(function ($s) use ($openid, $block) {
                if (!empty($s['sessions'][$openid])) {
                    $s['sessions'][$openid]['blocks'][] = $block;
                    $s['sessions'][$openid]['updated'] = time();
                }
                return $s;
            });
        }
        $state2 = Wxp::stateRead();
        $sess = $state2['sessions'][$openid] ?? array();
        $count = isset($sess['blocks']) ? count($sess['blocks']) : 0;
        if ($autoStarted) {
            return "已自动新建文章《" . ($sess['title'] ?? '') . "》并添加语音（共 {$count} 段）。\n继续发送文字、图片或语音，发送「发布」直接发布，发送「标题 新标题」可改标题。";
        }
        return "语音已添加（共 {$count} 段）。继续发送，或发送「发布」发布。";
    }

    return "目前支持文字、图片和语音消息，发送「帮助」查看用法。";
}

/* ---------------- 入口 ---------------- */
$cfg = Wxp::config();
$token = trim((string) $cfg['token']);
$aesKey = trim((string) $cfg['encodingAesKey']);
$appId = trim((string) $cfg['appId']);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
    $timestamp = (string) ($_GET['timestamp'] ?? '');
    $nonce = (string) ($_GET['nonce'] ?? '');
    $echostr = (string) ($_GET['echostr'] ?? '');
    $signature = (string) ($_GET['signature'] ?? '');
    $msgSignature = (string) ($_GET['msg_signature'] ?? '');
    $encryptType = strtolower((string) ($_GET['encrypt_type'] ?? ''));

    if ($token === '') {
        http_response_code(500);
        exit('token not configured');
    }

    // 安全模式/兼容模式的 URL 验证：echostr 为密文
    if ($msgSignature !== '' && $aesKey !== '' && ($encryptType === 'aes' || $msgSignature !== $signature)) {
        if (!Wxp::checkSignature($token, $timestamp, $nonce, $msgSignature, $echostr)) {
            http_response_code(403);
            exit('invalid signature');
        }
        $dec = Wxp::decryptWechat($echostr, $aesKey, $appId);
        if (empty($dec['ok'])) {
            http_response_code(403);
            exit('decrypt failed');
        }
        echo $dec['xml'];
        exit;
    }

    if (!Wxp::checkSignature($token, $timestamp, $nonce, $signature)) {
        http_response_code(403);
        exit('invalid signature');
    }
    echo $echostr;
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    exit('method not allowed');
}

$raw = file_get_contents('php://input');
$outer = wxp_cb_parse_xml($raw);
$timestamp = (string) ($_GET['timestamp'] ?? '');
$nonce = (string) ($_GET['nonce'] ?? '');
$msgSignature = (string) ($_GET['msg_signature'] ?? '');
$signature = (string) ($_GET['signature'] ?? '');
$encryptedRequest = !empty($outer['Encrypt']);
$innerXml = $raw;

if ($token === '') {
    http_response_code(500);
    exit('token not configured');
}

if ($encryptedRequest) {
    if ($aesKey === '') {
        http_response_code(403);
        exit('encodingAesKey not configured');
    }
    $sig = $msgSignature !== '' ? $msgSignature : $signature;
    if (!Wxp::checkSignature($token, $timestamp, $nonce, $sig, $outer['Encrypt'])) {
        http_response_code(403);
        exit('invalid signature');
    }
    $dec = Wxp::decryptWechat($outer['Encrypt'], $aesKey, $appId);
    if (empty($dec['ok'])) {
        http_response_code(403);
        exit('decrypt failed');
    }
    $innerXml = $dec['xml'];
} else {
    if (!Wxp::checkSignature($token, $timestamp, $nonce, $signature)) {
        http_response_code(403);
        exit('invalid signature');
    }
}

$msg = wxp_cb_parse_xml($innerXml);
if (empty($msg) || empty($msg['FromUserName'])) {
    http_response_code(400);
    exit('invalid message');
}

try {
    $replyText = wxp_cb_handle_message($msg, $cfg);
} catch (\Throwable $e) {
    Wxp::log('callback error: ' . $e->getMessage(), array('type' => $msg['MsgType'] ?? ''));
    $replyText = '处理失败：' . $e->getMessage();
}

$replyXml = wxp_cb_reply_text($msg['FromUserName'], $msg['ToUserName'] ?? '', $replyText);

if ($encryptedRequest) {
    $ts = (string) time();
    $replyNonce = Wxp::randomHex(5);
    $enc = Wxp::encryptWechat($replyXml, $aesKey, $appId, $token, $ts, $replyNonce);
    if (!empty($enc['ok'])) {
        header('Content-Type: application/xml; charset=utf-8');
        echo $enc['xml'];
        exit;
    }
}

header('Content-Type: application/xml; charset=utf-8');
echo $replyXml;