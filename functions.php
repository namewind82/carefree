<?php
/**
 * Carefree 主题函数库
 *
 * @package Carefree
 */

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

require_once __DIR__ . '/inc-heatmap.php';
require_once __DIR__ . '/inc-publish.php';

/* -------------------------------------------------------------------------
 * 后台主题设置
 * ---------------------------------------------------------------------- */

/**
 * 兼容 Typecho 1.1 / 1.2 的表单元素类名
 */
function sleek_element_class($type)
{
    $namespaced = '\\Typecho\\Widget\\Helper\\Form\\Element\\' . $type;

    return class_exists($namespaced) ? $namespaced : 'Typecho_Widget_Helper_Form_Element_' . $type;
}

function themeConfig($form)
{
    $text = sleek_element_class('Text');
    $textarea = sleek_element_class('Textarea');
    $select = sleek_element_class('Select');
    $radio = sleek_element_class('Radio');

    $form->addInput(new $select(
        'navLayout',
        array(
            'top' => _t('顶部导航栏（默认）'),
            'sidebar' => _t('侧边栏导航'),
        ),
        'top',
        _t('导航栏位置'),
        _t('选择站点主导航的位置：顶部横向导航栏，或左侧固定侧边栏；侧边栏布局在小于 1200px 的屏幕上自动回退为顶部导航。')
    ));

    $form->addInput(new $text(
        'weatherCity',
        null,
        '遵义',
        _t('天气城市'),
        _t('侧栏当地天气默认显示的城市，填写城市名，例如「遵义」。填写 auto 则按访客 IP 自动定位；由于定位依据网络出口 IP，部分运营商、代理或内嵌浏览器可能定位到其他城市。')
    ));

    $form->addInput(new $text(
        'headerImage',
        null,
        sleek_theme_url('assets/img/header-default.jpg'),
        _t('顶部封面图'),
        _t('填写图片地址，例如 https://example.com/cover.jpg；留空则使用深色渐变背景。建议 1600×400 以上。')
    ));

    $form->addInput(new $text(
        'headerSignature',
        null,
        '',
        _t('顶部签名'),
        _t('显示在站名下方。留空则使用站点描述。')
    ));

    $form->addInput(new $select(
        'cardAuthorMode',
        array(
            'user' => _t('作者头像'),
            'site' => _t('站点头像'),
        ),
        'user',
        _t('说说卡片头像'),
        _t('作者名固定显示为「站点名@昵称」。这里只选择头像：作者头像使用上方设置的头像或邮箱头像，站点头像使用站点图标。')
    ));

    $form->addInput(new $text(
        'userAvatarUrl',
        null,
        '',
        _t('登录用户头像地址'),
        _t('登录后使用此头像；留空则自动使用登录邮箱的 Gravatar。')
    ));

    $form->addInput(new $text(
        'avatarUrl',
        null,
        '',
        _t('站点头像地址'),
        _t('未登录访客看到的头像，也用于评论博主头像；留空使用主题自带头像。')
    ));

    $form->addInput(new $text(
        'gravatarMirror',
        null,
        'https://cravatar.cn/avatar/',
        _t('评论头像服务'),
        _t('默认使用 Cravatar 镜像，国内访问更快；也可换成 Gravatar 或自建地址。')
    ));

    $form->addInput(new $select(
        'colorMode',
        array(
            'auto' => _t('跟随系统'),
            'light' => _t('浅色'),
            'dark' => _t('深色'),
        ),
        'auto',
        _t('默认配色'),
        _t('访客仍可通过右上角按钮手动切换，选择会被记住。')
    ));

    $form->addInput(new $select(
        'headerStyle',
        array(
            'classic' => _t('经典封面（默认）'),
            'wechat' => _t('微信样式'),
        ),
        'classic',
        _t('顶部样式'),
        _t('经典封面保留当前头像叠在封面上的样式；微信样式将头像与资料移到封面下方。')
    ));

    $form->addInput(new $radio(
        'themeColor',
        array(
            'default' => _t('澄蓝（默认）'),
            'pine' => _t('松绿'),
            'amber' => _t('琥珀'),
            'crimson' => _t('朱砂'),
            'indigo' => _t('黛蓝'),
            'simplecatch' => _t('简灰'),
        ),
        'default',
        _t('主题配色'),
        _t('澄蓝为默认，另有松绿、琥珀、朱砂、黛蓝四种低饱和配色；简灰保留原有灰度纸墨风格。')
    ));

    $form->addInput(new $select(
        'musicGradient',
        array(
            'rose-lime' => _t('玫瑰青柠'),
            'melon-lavender' => _t('蜜瓜薰衣草'),
            'sprout-sky' => _t('新芽晴空'),
            'mist-blush' => _t('雾蓝樱粉'),
            'peach-mint' => _t('蜜桃薄荷'),
        ),
        'rose-lime',
        _t('播放器渐变'),
        _t('选择音乐播放器的底色渐变；播放控件使用渐变的第一种颜色。')
    ));

    $form->addInput(new $text(
        'excerptLength',
        null,
        '220',
        _t('摘要字数'),
        _t('首页与列表页的说说长度，单位为字。默认 220。')
    ));

    $form->addInput(new $select(
        'showCatBar',
        array(
            '1' => _t('显示'),
            '0' => _t('隐藏'),
        ),
        '1',
        _t('首页分类筛选'),
        _t('是否在首页显示分类标签栏。')
    ));

    $form->addInput(new $text(
        'startYear',
        null,
        '',
        _t('建站年份'),
        _t('页脚版权年份的起始值，例如 2018；留空则只显示当前年份。')
    ));

    $form->addInput(new $text(
        'footerText',
        null,
        '',
        _t('页脚附加信息'),
        _t('支持 HTML，例如备案号、公安备案等。')
    ));
    $form->addInput(new $text(
        'qqNumber',
        null,
        '',
        _t('QQ 号码'),
        _t('显示在侧栏顶部 QQ 图标；可填写 QQ 号码（点击打开 QQ 临时会话）或完整链接；留空时点击图标会提示未填写。')
    ));

    $form->addInput(new $text(
        'githubUrl',
        null,
        '',
        _t('GitHub 地址'),
        _t('显示在侧栏顶部 GitHub 图标；可填写用户名或完整地址，例如 https://github.com/yourname。')
    ));


    $form->addInput(new $textarea(
        'customCss',
        null,
        '',
        _t('自定义 CSS'),
        _t('会追加在主题样式之后，便于微调。')
    ));

    $adminCss = sleek_theme_url('assets/admin/theme-settings.css?v=2');
    $adminJs = sleek_theme_url('assets/admin/theme-settings.js?v=3');
    echo '<link rel="stylesheet" id="carefree-theme-settings-css" href="' . htmlspecialchars($adminCss, ENT_QUOTES, 'UTF-8') . '">' . "\n";
    echo '<script id="carefree-theme-settings-js" src="' . htmlspecialchars($adminJs, ENT_QUOTES, 'UTF-8') . '"></script>' . "\n";
}

/**
 * 当前导航栏布局：top（顶部）| sidebar（侧边栏）
 */
function sleek_nav_layout()
{
    $layout = strtolower(trim((string) sleek_option('navLayout', 'top')));

    return $layout === 'sidebar' ? 'sidebar' : 'top';
}

/**
 * 给文章编辑器增加封面字段
 */
function themeFields($layout)
{
    $text = sleek_element_class('Text');
    $textarea = sleek_element_class('Textarea');
    $isPage = $layout instanceof \Widget\Contents\Page\Edit;
    $isPost = $layout instanceof \Widget\Contents\Post\Edit;

    // 文章：仅需要封面字段
    $summaryField = new $textarea(
        'sleek_summary',
        null,
        '',
        _t('首页摘要'),
        _t('可选。只填写后才会显示在首页长文卡片上方，建议 40—100 字。')
    );
    $summaryField->input->setAttribute('rows', '7');
    $summaryField->input->setAttribute('placeholder', '用一两句话概括这篇文章……');
    $summaryField->input->setAttribute(
        'style',
        'width:100%;min-height:150px;padding:12px 14px;border-radius:8px;line-height:1.75;resize:vertical;box-sizing:border-box;'
    );
    $layout->addItem($summaryField);

    if ($isPost || (!$isPage && !$isPost)) {
        $layout->addItem(new $text(
            'cover',
            null,
            '',
            _t('封面图地址'),
            _t('可选。填写后优先用作列表缩略图，留空则自动取文章内第一张图片。')
        ));
    }
}

/* -------------------------------------------------------------------------
 * 基础工具
 * ---------------------------------------------------------------------- */

function sleek_options()
{
    return Helper::options();
}

/**
 * 读取主题设置，空值回退到默认值
 */
function sleek_option($key, $default = '')
{
    $options = sleek_options();
    $value = $options->{$key};

    return ($value === null || $value === '' || $value === false) ? $default : $value;
}

function sleek_theme_url($path = '')
{
    $base = rtrim(sleek_options()->themeUrl, '/');

    return $path === '' ? $base : $base . '/' . ltrim($path, '/');
}

function sleek_avatar_url()
{
    $url = trim((string) sleek_option('avatarUrl', ''));

    if ($url === '') {
        return sleek_theme_url('assets/img/avatar.svg');
    }

    $path = parse_url($url, PHP_URL_PATH);
    $host = parse_url($url, PHP_URL_HOST);
    $siteHost = parse_url((string) sleek_options()->siteUrl, PHP_URL_HOST);

    if ($path && ($host === null || $host === '' || $host === $siteHost)) {
        $file = __TYPECHO_ROOT_DIR__ . $path;

        if (is_file($file)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . 'v=' . filemtime($file);
        }
    }

    return $url;
}

/**
 * 当前登录用户；未登录或调用失败时返回 null
 */
function sleek_current_user()
{
    static $resolved = false;
    static $user = null;

    if ($resolved) {
        return $user;
    }

    $resolved = true;

    try {
        if (class_exists('\Widget\User')) {
            $user = \Widget\User::alloc();
        }
    } catch (Throwable $e) {
        $user = null;
    }

    return $user;
}

/**
 * 站点登录账号（Typecho 安装时的 uid=1）
 */
function sleek_owner_account()
{
    static $owner = null;

    if ($owner !== null) {
        return $owner;
    }

    $owner = array();

    try {
        $db = sleek_db();
        $row = $db->fetchRow(
            $db->select('uid', 'name', 'screenName', 'mail')
                ->from('table.users')
                ->where('uid = ?', 1)
        );

        if (is_array($row)) {
            $owner = $row;
        }
    } catch (\Throwable $e) {
        $owner = array();
    }

    return $owner;
}

/**
 * 说说卡片与评论使用的作者身份：站点名 @ 登录账号
 */
function sleek_post_author($post)
{
    static $cache = array();

    $uid = isset($post->uid) ? (int) $post->uid : 0;

    if ($uid > 0 && isset($cache[$uid])) {
        return $cache[$uid];
    }

    $owner = sleek_owner_account();
    $ownerUid = isset($owner['uid']) ? (int) $owner['uid'] : 0;

    $nick = '';
    $account = '';
    $mail = '';

    if (isset($post->author) && $post->author) {
        $nick = trim((string) $post->author->screenName);
        $account = trim((string) $post->author->name);
        $mail = trim((string) $post->author->mail);
    }

    if ($account === '') {
        $account = $nick;
    }

    if ($nick === '') {
        $nick = $account;
    }

    $avatar = $uid > 0 ? sleek_comment_avatar_url($uid, 0, $mail, 96) : '';

    $data = array(
        'uid' => $uid,
        'label' => $nick !== '' ? $nick : $account,
        'handle' => $account,
        'avatar' => $avatar,
        'isOwner' => $ownerUid > 0 ? $uid === $ownerUid : true,
    );

    if ($uid > 0) {
        $cache[$uid] = $data;
    }

    return $data;
}

function sleek_identity()
{
    static $identity = null;

    if ($identity !== null) {
        return $identity;
    }

    $options = sleek_options();
    $siteName = trim((string) $options->title);
    $siteDescription = trim((string) $options->description);
    $siteSignature = trim((string) sleek_option('headerSignature', ''));
    $owner = sleek_owner_account();

    if ($siteSignature === '') {
        $siteSignature = $siteDescription;
    }

    $ownerNick = isset($owner['screenName']) ? trim((string) $owner['screenName']) : '';
    $ownerAccount = isset($owner['name']) ? trim((string) $owner['name']) : '';

    if ($ownerAccount === '') {
        $ownerAccount = $ownerNick;
    }

    if ($ownerNick === '') {
        $ownerNick = $ownerAccount;
    }

    if ($ownerAccount === '') {
        $user = sleek_current_user();

        if ($user && $user->hasLogin()) {
            $ownerNick = trim((string) $user->screenName);
            $ownerAccount = trim((string) $user->name);

            if ($ownerAccount === '') {
                $ownerAccount = $ownerNick;
            }

            if ($ownerNick === '') {
                $ownerNick = $ownerAccount;
            }
        }
    }

    $handle = $ownerAccount;
    $authorLabel = $siteName;
    $displayName = $siteName;

    if ($ownerNick !== '' || $ownerAccount !== '') {
        $authorLabel = $ownerNick !== '' ? $ownerNick : $ownerAccount;
        $displayName = $ownerAccount !== ''
            ? $authorLabel . '@' . $ownerAccount
            : $authorLabel;
    }

    $mode = trim((string) sleek_option('cardAuthorMode', 'user'));

    if ($mode === 'site') {
        $authorLabel = $siteName;
        $handle = '';
        $displayName = $siteName;
    }
    $avatar = '';

    if ($mode !== 'site') {
        $avatar = trim((string) sleek_option('userAvatarUrl', ''));

        if ($avatar !== '') {
            $avatar = sleek_abs_url($avatar);
        }

        $ownerMail = isset($owner['mail']) ? trim((string) $owner['mail']) : '';
        $ownerUid = isset($owner['uid']) ? (int) $owner['uid'] : 0;

        if ($avatar === '' && $ownerMail !== '' && $ownerUid > 0) {
            $avatar = sleek_comment_avatar_url($ownerUid, 0, $ownerMail, 96);
        }

        if ($avatar === '') {
            $user = sleek_current_user();

            if ($user && $user->hasLogin() && trim((string) $user->mail) !== '') {
                $avatar = sleek_comment_avatar_url((int) $user->uid, 0, (string) $user->mail, 96);
            }
        }
    }

    if ($avatar === '') {
        $avatar = sleek_avatar_url();
    }

    $signature = trim((string) sleek_option('userSignature', ''));

    if ($signature === '') {
        $signature = $siteSignature;
    }

    $identity = array(
        'name' => $displayName,
        'siteName' => $authorLabel,
        'handle' => $handle,
        'avatar' => $avatar,
        'signature' => $signature,
        'isUser' => $mode !== 'site',
    );

    return $identity;
}

function sleek_theme_palettes()
{
    return array(
        'default' => array(
            'label' => _t('澄蓝（默认）'),
            'accent' => '#4a90e2',
            'strong' => '#3b7fd1',
            'soft' => '#eaf3ff',
            'rgb' => '74,144,226',
            'bg' => '#f5f6f7',
        ),
        'pine' => array(
            'label' => _t('松绿'),
            'accent' => '#6f8368',
            'strong' => '#4f6548',
            'soft' => '#edf2e8',
            'rgb' => '111,131,104',
            'bg' => '#f3f5f0',
        ),
        'amber' => array(
            'label' => _t('琥珀'),
            'accent' => '#a87d2b',
            'strong' => '#7d5a14',
            'soft' => '#f6efe0',
            'rgb' => '168,125,43',
            'bg' => '#f6f3ec',
        ),
        'crimson' => array(
            'label' => _t('朱砂'),
            'accent' => '#b93a32',
            'strong' => '#8f241e',
            'soft' => '#fbedeb',
            'rgb' => '185,58,50',
            'bg' => '#f6f4f1',
        ),
        'indigo' => array(
            'label' => _t('黛蓝'),
            'accent' => '#4f46e5',
            'strong' => '#3730a3',
            'soft' => '#eef0ff',
            'rgb' => '79,70,229',
            'bg' => '#f5f7fb',
        ),
        'simplecatch' => array(
            'label' => _t('简灰'),
            'accent' => '#333333',
            'strong' => '#1f1f1f',
            'soft' => '#ededed',
            'rgb' => '51,51,51',
            'bg' => '#f0f0f0',
        ),
    );
}

function sleek_theme_color()
{
    $color = trim((string) sleek_option('themeColor', 'default'));

    return array_key_exists($color, sleek_theme_palettes()) ? $color : 'default';
}

function sleek_theme_palette()
{
    $palettes = sleek_theme_palettes();

    return $palettes[sleek_theme_color()];
}

function sleek_music_gradients()
{
    return array(
        'rose-lime' => array(
            'label' => _t('玫瑰青柠'),
            'start' => '#D89CA6',
            'end' => '#3FFC5C',
        ),
        'melon-lavender' => array(
            'label' => _t('蜜瓜薰衣草'),
            'start' => '#DDFFC2',
            'end' => '#EEE1FF',
        ),
        'sprout-sky' => array(
            'label' => _t('新芽晴空'),
            'start' => '#CFFFBD',
            'end' => '#B9DFFF',
        ),
        'mist-blush' => array(
            'label' => _t('雾蓝樱粉'),
            'start' => '#DBDDFF',
            'end' => '#FFD0D0',
        ),
        'peach-mint' => array(
            'label' => _t('蜜桃薄荷'),
            'start' => '#FFEAE1',
            'end' => '#B6FAFF',
        ),
    );
}

function sleek_music_gradient()
{
    $key = trim((string) sleek_option('musicGradient', 'rose-lime'));
    $gradients = sleek_music_gradients();

    if (!array_key_exists($key, $gradients)) {
        $key = 'rose-lime';
    }

    return $gradients[$key];
}

function sleek_accent()
{
    $palette = sleek_theme_palette();

    return $palette['accent'];
}

/**
 * 状态机器人图标（无脚本时的静态回退）
 */
function sleek_status_icon($name)
{
    $name = preg_replace('/[^a-z0-9-]/', '', strtolower((string) $name));

    return '<svg class="status-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">'
        . '<rect x="1.2" y="4.6" width="21.6" height="14.8" rx="6.8" fill="#2f3a46" />'
        . '<rect x="2.5" y="5.9" width="19" height="12.2" rx="5.7" fill="#9fb6c6" />'
        . '<rect x="3.5" y="6.9" width="17" height="10.2" rx="4.9" fill="#17222e" />'
        . '<rect x="4.5" y="7.9" width="15" height="8.2" rx="4.0" fill="#241710" />'
        . '<path d="M4.7 13.2c2.6-.9 4.8-.9 7.3 0s4.8.9 7.3 0v2.9H4.7z" fill="#1a414a" />'
        . '<rect x="7.8" y="10.2" width="2.1" height="3.0" rx="0.7" fill="#62d6ff" />'
        . '<rect x="14.1" y="10.2" width="2.1" height="3.0" rx="0.7" fill="#62d6ff" />'
        . '<path d="M10.7 14.7c.8.7 1.8.7 2.6 0" stroke="#62d6ff" stroke-width="1" stroke-linecap="round" />'
        . '</svg>';
}

/**
 * 当前站点状态
 */
function sleek_status()
{
    static $status = null;

    if ($status !== null) {
        return $status;
    }

    $status = array(
        'icon' => 'leaf',
        'text' => '自在',
        'updated' => 0,
    );

    try {
        $db = sleek_db();
        $row = $db->fetchRow(
            $db->select('value')->from('table.options')->where('name = ?', 'carefree_status')
        );

        if ($row) {
            $data = json_decode((string) $row['value'], true);

            if (is_array($data)) {
                $text = trim((string) ($data['text'] ?? ''));
                $icon = trim((string) ($data['icon'] ?? ''));
                $legacyEmoji = trim((string) ($data['emoji'] ?? ''));
                $emojiMap = array(
                    '🌿' => 'leaf',
                    '🙂' => 'smile',
                    '🤯' => 'bomb',
                    '🐟' => 'fish',
                    '☀️' => 'sun',
                    '😮‍💨' => 'battery-low',
                    '😶' => 'hourglass',
                    '🏃' => 'zap',
                    '🌧️' => 'cloud-rain',
                    '💭' => 'brain',
                    '✨' => 'sparkles',
                    '🤖' => 'bot',
                    '🧱' => 'brick-wall',
                    '📚' => 'book-open',
                    '💼' => 'briefcase-business',
                    '✈️' => 'plane',
                    '🏠' => 'house',
                    '🌙' => 'moon',
                    '🎉' => 'party-popper',
                    '✍️' => 'pencil',
                );
                if ($icon === '' && $legacyEmoji !== '' && isset($emojiMap[$legacyEmoji])) {
                    $icon = $emojiMap[$legacyEmoji];
                }
                $status['text'] = $text;
                $status['icon'] = $text !== '' ? ($icon !== '' ? $icon : 'leaf') : '';
                $status['updated'] = (int) ($data['updated'] ?? 0);
            }
        }
    } catch (\Throwable $e) {
        // 使用默认状态
    }

    return $status;
}

/**
 * 状态编辑令牌（仅管理员页面输出）
 */
function sleek_status_token()
{
    static $token = null;

    if ($token !== null) {
        return $token;
    }

    $token = '';

    try {
        $db = sleek_db();
        $row = $db->fetchRow(
            $db->select('value')->from('table.options')->where('name = ?', 'carefree_status_token')
        );

        if ($row) {
            $token = trim((string) $row['value']);
        }

        if ($token === '') {
            $token = bin2hex(random_bytes(16));

            if ($row) {
                $db->query(
                    $db->update('table.options')
                        ->rows(array('value' => $token))
                        ->where('name = ?', 'carefree_status_token')
                );
            } else {
                $db->query(
                    $db->insert('table.options')
                        ->rows(array(
                            'name' => 'carefree_status_token',
                            'user' => 0,
                            'value' => $token,
                        ))
                );
            }
        }
    } catch (\Throwable $e) {
        $token = '';
    }

    return $token;
}

function sleek_color_mode()
{
    $mode = sleek_option('colorMode', 'auto');

    return in_array($mode, array('auto', 'light', 'dark'), true) ? $mode : 'auto';
}

/**
 * 兼容新旧版本获取数据库对象
 */
function sleek_db()
{
    if (class_exists('\Typecho\Db')) {
        return \Typecho\Db::get();
    }

    return Typecho_Db::get();
}

/**
 * 生成任意路由地址
 */
function sleek_router_url($name, array $params)
{
    $options = sleek_options();

    if (class_exists('\Typecho\Router')) {
        return \Typecho\Router::url($name, $params, $options->index);
    }

    return Typecho_Router::url($name, $params, $options->index);
}

function sleek_post_url($cid, $slug)
{
    return sleek_router_url('post', array('cid' => $cid, 'slug' => $slug));
}

function sleek_abs_url($url)
{
    $url = trim((string) $url);

    if ($url === '' || strpos($url, 'data:') === 0) {
        return $url;
    }

    if (preg_match('#^(?:https?:)?//#i', $url)) {
        return $url;
    }

    return rtrim(sleek_options()->siteUrl, '/') . '/' . ltrim($url, '/');
}

function sleek_icon($name, $class = 'icon')
{
    echo '<svg class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true" focusable="false"><use href="#i-' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"></use></svg>';
}

function sleek_nav_icon($slug, $title = '')
{
    $slug = strtolower((string) $slug);
    $map = array(
        'about' => 'user',
        'about-me' => 'user',
        'me' => 'user',
        'links' => 'link',
        'link' => 'link',
        'friends' => 'link',
        'friend' => 'link',
        'photos' => 'photo',
        'photo' => 'photo',
        'gallery' => 'photo',
        'messages' => 'chat',
        'message' => 'chat',
        'guestbook' => 'chat',
        'talk' => 'chat',
        'archive' => 'archive',
        'archives' => 'archive',
        'timeline' => 'archive',
        'circle' => 'circle',
        'tags' => 'tag',
        'tag' => 'tag',
        'douban' => 'douban',
        'movie' => 'douban',
        'movies' => 'douban',
        'book' => 'douban',
        'books' => 'douban',
    );

    if (isset($map[$slug])) {
        return $map[$slug];
    }

    $title = (string) $title;

    if (strpos($title, '豆瓣') !== false) {
        return 'douban';
    }
    if (strpos($title, '友') !== false || strpos($title, '链') !== false) {
        return 'link';
    }
    if (strpos($title, '相') !== false || strpos($title, '图') !== false) {
        return 'photo';
    }
    if (strpos($title, '留') !== false || strpos($title, '说') !== false) {
        return 'chat';
    }
    if (strpos($title, '档') !== false || strpos($title, '归') !== false) {
        return 'archive';
    }
    if (strpos($title, '关') !== false || strpos($title, '我') !== false) {
        return 'user';
    }

    return 'file';
}

/**
 * 全站标签
 */
function sleek_tags()
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $cache = array();

    try {
        $class = class_exists('\Widget\Metas\Tag\Cloud')
            ? '\Widget\Metas\Tag\Cloud'
            : 'Widget_Metas_Tag_Cloud';

        $class::alloc('sort=count&desc=1&limit=200')->to($tags);

        while ($tags->next()) {
            $name = trim((string) $tags->name);
            $slug = trim((string) $tags->slug);

            if ($name === '' || $slug === '' || (int) $tags->count <= 0) {
                continue;
            }

            $permalink = trim((string) $tags->permalink);

            if ($permalink === '') {
                $permalink = rtrim((string) sleek_options()->siteUrl, '/') . '/tag/' . rawurlencode($slug) . '/';
            }

            $cache[] = array(
                'name' => $name,
                'slug' => $slug,
                'count' => (int) $tags->count,
                'permalink' => $permalink,
            );
        }
    } catch (\Throwable $e) {
        $cache = array();
    }

    if (empty($cache)) {
        try {
            $db = sleek_db();
            $rows = $db->fetchAll(
                $db->select('name', 'slug', 'count')
                    ->from('table.metas')
                    ->where('type = ?', 'tag')
                    ->order('count', \Typecho\Db::SORT_DESC)
            );

            foreach ($rows as $row) {
                $name = trim((string) $row['name']);
                $slug = trim((string) $row['slug']);

                if ($name === '' || $slug === '' || (int) $row['count'] <= 0) {
                    continue;
                }

                $cache[] = array(
                    'name' => $name,
                    'slug' => $slug,
                    'count' => (int) $row['count'],
                    'permalink' => rtrim((string) sleek_options()->siteUrl, '/') . '/tag/' . rawurlencode($slug) . '/',
                );
            }
        } catch (\Throwable $e) {
            $cache = array();
        }
    }

    return $cache;
}

/**
 * Links 插件友链
 */
function sleek_links_items($limit = 0)
{
    static $cache = null;

    if ($cache !== null) {
        return $limit > 0 ? array_slice($cache, 0, $limit) : $cache;
    }

    $cache = array();

    try {
        $options = \Helper::options();

        if (!isset($options->plugins['activated']['Links'])) {
            return $cache;
        }

        $db = \Typecho\Db::get();
        $prefix = $db->getPrefix();
        $rows = $db->fetchAll(
            $db->select()
                ->from('table.links')
                ->where('state = ?', 1)
                ->order($prefix . 'links.order', \Typecho\Db::SORT_ASC)
        );

        foreach ($rows as $row) {
            $name = trim((string) $row['name']);
            $url = trim((string) $row['url']);

            if ($name === '' || $url === '') {
                continue;
            }

            $cache[] = array(
                'name' => $name,
                'url' => $url,
                'desc' => trim((string) $row['description']),
                'avatar' => trim((string) $row['image']),
                'sort' => trim((string) $row['sort']),
            );
        }
    } catch (\Throwable $e) {
        $cache = array();
    }

    return $limit > 0 ? array_slice($cache, 0, $limit) : $cache;
}

/**
 * 友圈页待审核友链申请数量（所有访客可见）
 */
function sleek_links_pending_count($cid)
{
    static $cache = array();
    $cid = (int) $cid;

    if ($cid <= 0) {
        return 0;
    }
    if (array_key_exists($cid, $cache)) {
        return $cache[$cid];
    }

    $cache[$cid] = 0;

    try {
        $db = sleek_db();
        $row = $db->fetchRow(
            $db->select('COUNT(*) AS total')
                ->from('table.comments')
                ->where('cid = ?', $cid)
                ->where('type = ?', 'comment')
                ->where('status = ?', 'waiting')
        );
        if ($row && isset($row['total'])) {
            $cache[$cid] = (int) $row['total'];
        }
    } catch (\Throwable $e) {
        $cache[$cid] = 0;
    }

    return $cache[$cid];
}

/**
 * 主导航项目（首页 + 所有独立页面）
 */
function sleek_nav_items($archive)
{
    $options = sleek_options();
    $items = array(
        array(
            'label' => _t('首页'),
            'url' => $options->siteUrl,
            'icon' => 'home',
            'active' => $archive->is('index'),
            'badge' => 0,
        ),
    );

    $class = class_exists('\Widget\Contents\Page\Rows')
        ? '\Widget\Contents\Page\Rows'
        : 'Widget_Contents_Page_List';

    $class::alloc()->to($pages);

    while ($pages->next()) {
        // 发布页仅通过右下角悬浮入口打开，不显示在顶部/抽屉导航中。
        if ($pages->slug === 'publish') {
            continue;
        }

        $isLinksPage = $pages->slug === 'links';
        $navLabel = $isLinksPage ? '友圈' : $pages->title;
        $items[] = array(
            'label' => $navLabel,
            'url' => $pages->permalink,
            'icon' => sleek_nav_icon($pages->slug, $pages->title),
            'active' => $archive->is('page', $pages->slug),
            'badge' => $isLinksPage ? sleek_links_pending_count((int) $pages->cid) : 0,
        );
    }

    return $items;
}

/**
 * 首页分类标签栏
 */
function sleek_category_bar($activeSlug = '')
{
    $class = class_exists('\Widget\Metas\Category\Rows')
        ? '\Widget\Metas\Category\Rows'
        : 'Widget_Metas_Category_List';

    $class::alloc()->to($categories);

    $items = array();
    while ($categories->next()) {
        $items[] = array(
            'name' => $categories->name,
            'slug' => $categories->slug,
            'permalink' => $categories->permalink,
            'count' => (int) $categories->count,
        );
    }

    if (empty($items)) {
        return;
    }

    echo '<div class="cat-bar" role="navigation" aria-label="分类">';
    echo '<a class="chip' . ($activeSlug === '' ? ' current' : '') . '" href="' . htmlspecialchars(sleek_options()->siteUrl, ENT_QUOTES, 'UTF-8') . '">全部</a>';

    foreach ($items as $item) {
        $chipClass = 'chip' . ($activeSlug === $item['slug'] ? ' current' : '');
        echo '<a class="' . $chipClass . '" href="' . htmlspecialchars($item['permalink'], ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') . '</a>';
    }

    echo '</div>';
}

/* -------------------------------------------------------------------------
 * 内容处理
 * ---------------------------------------------------------------------- */

function sleek_time_ago($timestamp)
{
    $diff = time() - (int) $timestamp;

    if ($diff < 60) {
        return _t('刚刚');
    }
    if ($diff < 3600) {
        return sprintf(_t('%d 分钟前'), floor($diff / 60));
    }
    if ($diff < 86400) {
        return sprintf(_t('%d 小时前'), floor($diff / 3600));
    }
    if ($diff < 2592000) {
        return sprintf(_t('%d 天前'), floor($diff / 86400));
    }
    if ($diff < 31536000) {
        return sprintf(_t('%d 个月前'), floor($diff / 2592000));
    }

    return sprintf(_t('%d 年前'), floor($diff / 31536000));
}

/**
 * 卡片日期：刚刚 / N 分钟前 / N 小时前 / 昨天 21:40 / N 天前（最多 3 天），
 * 超过 3 天直接显示具体日期。
 * 用站点时区的自然日算天数，避免跨零点时显示成“1 小时前”。
 */
/**
 * 实况动态若发布时未写标题，旧数据里会带“月-日 时:分”的自动时间，展示时统一还原为纯标题。
 */
function sleek_normalize_live_title(string $title): string
{
    $title = trim($title);
    if (preg_match('/^实况动态\s+\d{1,2}-\d{1,2}\s+\d{1,2}:\d{2}$/u', $title)) {
        return '实况动态';
    }
    return $title;
}

function sleek_relative_date($post)
{
    $timestamp = (int) $post->created;
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return _t('刚刚');
    }

    $now = time();
    $localWall = strtotime($post->date->format('Y-m-d H:i:s'));
    $offset = $localWall === false ? 0 : $localWall - $timestamp;
    $dayDiff = (int) floor(($now + $offset) / 86400) - (int) floor(($timestamp + $offset) / 86400);

    if ($dayDiff <= 0) {
        if ($diff < 3600) {
            return sprintf(_t('%d分钟前'), (int) floor($diff / 60));
        }

        return sprintf(_t('%d小时前'), (int) floor($diff / 3600));
    }

    if ($dayDiff === 1) {
        return sprintf(_t('昨天 %s'), $post->date->format('H:i'));
    }

    if ($dayDiff <= 3) {
        return sprintf(_t('%d天前'), $dayDiff);
    }

    return $post->date->format(_t('Y年n月j日'));
}

function sleek_reading_time($content)
{
    $text = trim(preg_replace('/\s+/u', '', strip_tags((string) $content)));
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);

    return max(1, (int) ceil($length / 400));
}

/**
 * 提取纯文本摘要
 */
function sleek_excerpt($post, $length = 120, $content = null, &$truncated = null)
{
    $truncated = false;
    $html = null === $content ? (string) $post->content : (string) $content;

    // 摘要会 strip_tags，先用占位符保住正文表情短码，截断后再还原。
    $html = preg_replace_callback('/:e(\d{2}):/', function ($matches) {
        $index = (int) $matches[1];
        return ($index >= 1 && $index <= sleek_comment_emoji_count())
            ? '@@SLEEK_EMOJI_' . $matches[1] . '@@'
            : $matches[0];
    }, $html);

    $html = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', '', $html);
    $html = preg_replace('/<div\b[^>]*class="[^"]*\b(?:wx-live-card|wx-voice-card|wx-share-card)\b[^"]*"[^>]*>.*?<\/div>/is', ' ', $html);
    $html = preg_replace('/<(p|div|br|li|h[1-6]|blockquote|pre|tr)[^>]*>/i', ' ', $html);
    $text = strip_tags($html);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    $text = trim($text);

    $length = (int) $length;
    if ($length <= 0) {
        $length = 120;
    }

    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $length) {
        $text = mb_substr($text, 0, $length, 'UTF-8') . '…';
        $truncated = true;
    } elseif (strlen($text) > $length * 3) {
        $text = substr($text, 0, $length * 3) . '…';
        $truncated = true;
    }

    // 截断可能把占位符切成一半，先清掉残片，再还原成 :eNN:。
    $text = preg_replace('/@@SLEEK_EMOJI_(?:\d{0,2}(?:@@)?)?…?$/', '…', $text);
    $text = preg_replace('/@@SLEEK_EMOJI_(\d{2})@@/', ':e$1:', $text);

    return $text;
}

/**
 * 转义纯文本后渲染评论表情，用于首页摘要/说说正文。
 */
function sleek_format_plain_text_with_emoji($text, $useNl2br = false)
{
    $html = htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');

    if ($useNl2br) {
        $html = nl2br($html);
    }

    return sleek_render_content_emoji_html($html);
}

/**
 * 提取文章中的视频
 */
function sleek_videos($html, $limit = 1)
{
    $videos = array();

    if (!preg_match_all('/<video\b([^>]*)>(.*?)<\/video>/is', (string) $html, $matches, PREG_SET_ORDER)) {
        return $videos;
    }

    foreach ($matches as $match) {
        $attrs = $match[1];
        $inner = $match[2];
        $src = '';
        $poster = '';

        if (preg_match('/\bclass\s*=\s*["\'][^"\']*\bwx-live-video\b/i', $attrs)) {
            continue;
        }

        if (preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $attrs, $m)) {
            $src = $m[1];
        } elseif (preg_match('/<source\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']/i', $inner, $m)) {
            $src = $m[1];
        }

        if (preg_match('/\bposter\s*=\s*["\']([^"\']+)["\']/i', $attrs, $m)) {
            $poster = $m[1];
        }

        $src = sleek_abs_url(html_entity_decode(trim($src), ENT_QUOTES, 'UTF-8'));
        $poster = sleek_abs_url(html_entity_decode(trim($poster), ENT_QUOTES, 'UTF-8'));

        if ($src === '' || !preg_match('#^https?://#i', $src)) {
            continue;
        }

        $videos[] = array(
            'src' => $src,
            'poster' => $poster,
        );

        if (count($videos) >= (int) $limit) {
            break;
        }
    }

    return $videos;
}

/**
 * 首页短文：保留 Markdown 渲染后的正文结构
 */
/** B 站卡片没有封面时，用文章封面顶上（替换掉默认图） */
function sleek_bili_card_cover($html, $cover)
{
    $cover = trim((string) $cover);
    if ($cover === '' || false === strpos($html, 'bili-card is-plain')) {
        return $html;
    }

    return str_replace(
        '<div class="bili-card is-plain"',
        '<div class="bili-card" data-bili-cover="' . htmlspecialchars($cover, ENT_QUOTES, 'UTF-8') . '"',
        $html
    );
}

function sleek_home_rich_html($post, $source = null)
{
    $html = null === $source ? (string) $post->content : (string) $source;

    if (trim($html) === '') {
        return '';
    }

    $html = preg_replace('/<!--SLEEK_MUSIC_START-->.*?<!--SLEEK_MUSIC_END-->/is', '', $html);
    $html = preg_replace('/\[music\b[^\]]*\]/i', '', $html);
    $html = preg_replace('/\[163\b[^\]]*\]/i', '', $html);
    $html = sleek_render_content_emoji_html($html);
    $voiceBlocks = array();
    $html = preg_replace_callback('/<div\b[^>]*class="[^"]*\bwx-voice-card\b[^"]*"[^>]*>.*?<\/div>/is', function ($m) use (&$voiceBlocks) {
        $key = 'WXVOICEPLACEHOLDER' . count($voiceBlocks) . 'END';
        $voiceBlocks[$key] = $m[0];
        return $key;
    }, $html);
    $liveBlocks = array();
    $html = preg_replace_callback('/<div\b[^>]*class="[^"]*\bwx-live-card\b[^"]*"[^>]*>.*?<\/div>/is', function ($m) use (&$liveBlocks) {
        $key = 'WXLIVEPLACEHOLDER' . count($liveBlocks) . 'END';
        $liveBlocks[$key] = $m[0];
        return $key;
    }, $html);
    $html = preg_replace('/!\[[^\]]*\]\([^)]*\)/i', '', $html);
    $html = preg_replace('/!\[[^\]]*\]\[[^\]]*\]/i', '', $html);
    /* B 站 / 抖音卡片和正文表情保留，其余图片不进文本 */
    $html = preg_replace('/<img\b(?![^>]*\b(?:bili-card-img|douyin-cover|douyin-avatar|comment-emoji|content-emoji|wx-card-cover)\b)[^>]*>/i', '', $html);
    $html = preg_replace('/<span\b[^>]*\bclass="[^"]*\bbili-player\b[^"]*"[^>]*>.*?<\/span>\s*<\/span>/is', '', $html);
    $html = preg_replace('/<(audio|video|iframe|figure)\b[^>]*>.*?<\/\1>/is', '', $html);
    $html = preg_replace('/<p>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>/i', '', $html);
    $html = preg_replace('/<!--more-->/i', '', $html);
    foreach ($voiceBlocks as $key => $block) {
        $html = str_replace($key, $block, $html);
    }
    foreach ($liveBlocks as $key => $block) {
        $html = str_replace($key, $block, $html);
    }
    $html = trim($html);

    if ($html === '') {
        return '';
    }

    $text = trim(strip_tags($html));

    if ($text === '' && !preg_match('/<(ul|ol|blockquote|pre|table|hr|audio)\b/i', $html) && !preg_match('/\b(?:wx-live-card|wx-share-card)\b/i', $html)) {
        return '';
    }

    return $html;
}

/**
 * 提取文章中的图片地址
 */
function sleek_images($html, $limit = 9)
{
    $images = array();

    /* B 站 / 抖音卡片内的图片不算正文图片 */
    if (preg_match_all('/<img\b(?![^>]*\b(?:bili-card-img|douyin-cover|douyin-avatar)\b)[^>]*>/i', (string) $html, $matches)) {
        foreach ($matches[0] as $tag) {
        $src = '';

        if (preg_match('/\bdata-(?:src|original|actual)\s*=\s*["\']([^"\']+)["\']/i', $tag, $m)) {
            $src = $m[1];
        } elseif (preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $m)) {
            $src = $m[1];
        }

        $src = trim($src);

        if ($src === '' || stripos($src, 'data:') === 0) {
            continue;
        }

        if (preg_match('#(emoji|loading\.(?:svg|gif)|/avatar/|gravatar|cravatar)#i', $src)) {
            continue;
        }

        $images[] = sleek_abs_url($src);

            if (count($images) >= (int) $limit) {
                break;
            }
        }
    }

    foreach (sleek_markdown_images($html) as $src) {
        $src = trim((string) $src);

        if ($src === '' || stripos($src, 'data:') === 0) {
            continue;
        }

        if (preg_match('#(emoji|loading\.(?:svg|gif)|/avatar/|gravatar|cravatar)#i', $src)) {
            continue;
        }

        $images[] = sleek_abs_url($src);

        if (count($images) >= (int) $limit) {
            break;
        }
    }

    return array_slice(array_values(array_unique($images)), 0, (int) $limit);
}

/**
 * 封面图：自定义字段 cover 优先，其次正文第一张图
 */
function sleek_cover($post, $content = null)
{
    $cover = trim((string) $post->fields->cover);

    if ($cover !== '') {
        return sleek_abs_url($cover);
    }

    $images = sleek_images(null === $content ? $post->content : $content, 1);

    return empty($images) ? '' : $images[0];
}

/**
 * 评论头像：博主使用站点头像，访客使用镜像头像服务
 */
function sleek_gravatar($comments, $size = 38)
{
    $size = (int) $size;
    $local = sleek_theme_url('assets/img/avatar.svg');
    $name = (string) $comments->author;
    $src = $local;

    if (!empty($comments->authorId) && $comments->authorId == $comments->ownerId) {
        $src = sleek_identity()['avatar'];
    } else {
        $mail = strtolower(trim((string) $comments->mail));

        if ($mail !== '') {
            $mirror = trim((string) sleek_option('gravatarMirror', 'https://cravatar.cn/avatar/'));

            if ($mirror === '') {
                $mirror = 'https://cravatar.cn/avatar/';
            }

            $src = rtrim($mirror, '/') . '/' . md5($mail) . '?d=mp&s=' . ($size * 2);
        }
    }

    $fallback = htmlspecialchars($local, ENT_QUOTES, 'UTF-8');

    echo '<img class="avatar" src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"'
        . ' alt="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"'
        . ' width="' . $size . '" height="' . $size . '" loading="lazy" referrerpolicy="no-referrer"'
        . ' onerror="this.onerror=null;this.src=\'' . $fallback . '\';">';
}

/**
 * 评论头像地址（用于卡片上的最新回复）
 */
function sleek_comment_avatar_url($authorId, $ownerId, $mail, $size = 24)
{
    if (!empty($authorId) && $authorId == $ownerId) {
        return sleek_identity()['avatar'];
    }

    $mail = strtolower(trim((string) $mail));

    if ($mail === '') {
        return sleek_theme_url('assets/img/avatar.svg');
    }

    $mirror = trim((string) sleek_option('gravatarMirror', 'https://cravatar.cn/avatar/'));

    if ($mirror === '') {
        $mirror = 'https://cravatar.cn/avatar/';
    }

    return rtrim($mirror, '/') . '/' . md5($mail) . '?d=mp&s=' . ((int) $size * 2);
}

/**
 * 评论纯文本摘要，去掉 HTML / Markdown 图片链接
 */
function sleek_comment_excerpt($text, $length = 80)
{
    $text = (string) $text;
    $text = preg_replace('/<!--.*?-->/s', '', $text);
    $text = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', '', $text);
    $text = preg_replace('/<br\b[^>]*>/i', ' ', $text);
    $text = preg_replace('/<\/(p|div|li|blockquote)>/i', ' ', $text);
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', ' [图片] ', $text);
    $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $text);
    $text = preg_replace('/[*_~`]{1,3}/u', '', $text);
    $text = preg_replace('/\s+/u', ' ', $text);
    $text = trim($text);

    $len = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);

    if ($len > $length) {
        $text = function_exists('mb_substr')
            ? mb_substr($text, 0, $length, 'UTF-8')
            : substr($text, 0, $length);
        $text = preg_replace('/:e\d{0,2}:?$/', '', $text);
        $text = preg_replace('/[，、；：,;:\s]+$/u', '', $text);
        $text .= '…';
    }

    return $text;
}

function sleek_comment_emoji_count()
{
    return 45;
}

function sleek_comment_emoji_url($index)
{
    $index = max(1, min(sleek_comment_emoji_count(), (int) $index));

    return sleek_theme_url('assets/img/comment-emojis/e' . str_pad((string) $index, 2, '0', STR_PAD_LEFT) . '.png') . '?v=2';
}

function sleek_comment_emoji_token($index)
{
    return ':e' . str_pad((string) $index, 2, '0', STR_PAD_LEFT) . ':';
}

function sleek_comment_emoji_panel_html()
{
    $html = '<div class="comment-emoji-grid" role="group" aria-label="评论表情">';

    for ($i = 1; $i <= sleek_comment_emoji_count(); $i++) {
        $token = sleek_comment_emoji_token($i);
        $url = sleek_comment_emoji_url($i);
        $label = '表情 ' . $i;
        $html .= '<button type="button" class="emoji-item comment-emoji-item" data-emoji="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '" title="' . $label . '" aria-label="' . $label . '">'
            . '<img src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="" width="26" height="26" loading="lazy" decoding="async">'
            . '</button>';
    }

    $html .= '</div>';

    return $html;
}

function sleek_render_comment_emoji_html($html)
{
    return preg_replace_callback('/:e(\d{2}):/', function ($matches) {
        $index = (int) $matches[1];

        if ($index < 1 || $index > sleek_comment_emoji_count()) {
            return $matches[0];
        }

        $url = sleek_comment_emoji_url($index);
        $label = '表情 ' . $index;

        return '<img class="comment-emoji" src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="' . $label . '" width="22" height="22" loading="lazy" decoding="async">';
    }, (string) $html);
}

function sleek_format_comment_plain($text)
{
    return sleek_render_comment_emoji_html(
        htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8')
    );
}

/**
 * 正文里的 :e01: - :e45: 直接渲染为表情图片。
 * 仅处理文本节点，跳过代码块、脚本、样式和 HTML 标签属性。
 */
function sleek_render_content_emoji_html($html)
{
    $html = (string) $html;

    if ($html === '' || strpos($html, ':e') === false) {
        return $html;
    }

    return preg_replace_callback(
        '/(<(pre|code|script|style|textarea)\b[^>]*>.*?<\/\2>)|(<[^>]+>)|:e(\d{2}):/is',
        function ($matches) {
            if (!empty($matches[1]) || !empty($matches[3])) {
                return $matches[0];
            }

            $index = isset($matches[4]) ? (int) $matches[4] : 0;

            if ($index < 1 || $index > sleek_comment_emoji_count()) {
                return $matches[0];
            }

            $url = sleek_comment_emoji_url($index);
            $label = '表情 ' . $index;

            return '<img class="comment-emoji content-emoji" src="'
                . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
                . '" alt="' . $label . '" width="26" height="26" loading="lazy" decoding="async">';
        },
        $html
    );
}

function sleek_register_content_emoji_filter()
{
    if (!class_exists('Typecho\\Plugin')) {
        return;
    }

    $callback = function ($content, $widget = null, $last = null) {
        $html = null !== $last ? $last : $content;

        return is_string($html) ? sleek_render_content_emoji_html($html) : $html;
    };

    \Typecho\Plugin::factory('Widget\\Base\\Contents')->contentEx = $callback;
}
sleek_register_content_emoji_filter();

/**
 * 每篇文章最新的一条已审核回复（parent > 0）
 */
function sleek_latest_reply($cid)
{
    static $cache = array();

    $cid = (int) $cid;

    if ($cid <= 0) {
        return null;
    }

    if (array_key_exists($cid, $cache)) {
        return $cache[$cid];
    }

    $cache[$cid] = null;

    try {
        $db = sleek_db();
        $row = $db->fetchRow(
            $db->select('coid', 'author', 'authorId', 'ownerId', 'mail', 'parent', 'text', 'created')
                ->from('table.comments')
                ->where('cid = ?', $cid)
                ->where('parent > ?', 0)
                ->where('status = ?', 'approved')
                ->order('created', 'DESC')
                ->order('coid', 'DESC')
                ->limit(1)
        );
    } catch (Exception $e) {
        return null;
    }

    if (!$row) {
        return null;
    }

    $parentAuthor = '';

    if (!empty($row['parent'])) {
        try {
            $parent = $db->fetchRow(
                $db->select('author')->from('table.comments')
                    ->where('coid = ?', (int) $row['parent'])
                    ->limit(1)
            );

            if ($parent) {
                $parentAuthor = (string) $parent['author'];
            }
        } catch (Exception $e) {
            $parentAuthor = '';
        }
    }

    $cache[$cid] = array(
        'coid' => (int) $row['coid'],
        'author' => (string) $row['author'],
        'authorId' => (int) $row['authorId'],
        'ownerId' => (int) $row['ownerId'],
        'mail' => (string) $row['mail'],
        'parentAuthor' => $parentAuthor,
        'text' => sleek_comment_excerpt($row['text'], 80),
        'created' => (int) $row['created'],
    );

    return $cache[$cid];
}

/* -------------------------------------------------------------------------
 * 阅读量
 * ---------------------------------------------------------------------- */

function sleek_views($cid, $increment = false)
{
    $cid = (int) $cid;

    if ($cid <= 0) {
        return 0;
    }

    $cookie = 'sleek_viewed_' . $cid;
    $viewed = isset($_COOKIE[$cookie]);

    try {
        $db = sleek_db();
        $row = $db->fetchRow(
            $db->select('int_value')->from('table.fields')
                ->where('cid = ?', $cid)
                ->where('name = ?', 'sleek_views')
        );

        $views = $row ? (int) $row['int_value'] : 0;

        if (!$increment || $viewed) {
            return $views;
        }

        $views++;

        if ($row) {
            $db->query(
                $db->update('table.fields')
                    ->rows(array('int_value' => $views))
                    ->where('cid = ?', $cid)
                    ->where('name = ?', 'sleek_views')
            );
        } else {
            $db->query(
                $db->insert('table.fields')->rows(array(
                    'cid' => $cid,
                    'name' => 'sleek_views',
                    'type' => 'int',
                    'str_value' => '',
                    'int_value' => 1,
                    'float_value' => 0,
                ))
            );
        }

        if (!headers_sent()) {
            setcookie($cookie, '1', time() + 3600, '/');
        }

        return $views;
    } catch (Throwable $e) {
        return 0;
    }
}

/* -------------------------------------------------------------------------
 * 点赞
 * ---------------------------------------------------------------------- */

function sleek_like_fingerprint($cid, $client = '')
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    $salt = defined('AUTH_KEY') ? (string) AUTH_KEY : 'sleek-likes';
    $client = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $client), 0, 64);

    if ($client !== '') {
        $identity = 'client|' . $client;
    } else {
        $identity = 'ip|' . $ip . '|' . $ua;
    }

    return substr(hash('sha256', $cid . '|' . $identity . '|' . $salt), 0, 32);
}

function sleek_reactions()
{
    $reactions = array(
        'like'    => array('label' => '爱心眼', 'img' => 'blob/like.gif'),
        'smile'   => array('label' => '微笑',   'img' => 'blob/smile.gif'),
        'gentle'  => array('label' => '浅笑',   'img' => 'blob/gentle.gif'),
        'shock'   => array('label' => '吃惊',   'img' => 'blob/shock.gif'),
        'cry'     => array('label' => '大哭',   'img' => 'blob/cry.gif'),
        'sad'     => array('label' => '难过',   'img' => 'blob/sad.gif'),
        'sleepy'  => array('label' => '犯困',   'img' => 'blob/sleepy.gif'),
        'wave'    => array('label' => '打招呼', 'img' => 'blob/wave.gif'),
        'flushed' => array('label' => '脸红',   'img' => 'blob/flushed.gif'),
        'kiss'    => array('label' => '亲亲',   'img' => 'blob/kiss.gif'),
        'cool'    => array('label' => '酷',     'img' => 'blob/cool.gif'),
        'playful' => array('label' => '俏皮',   'img' => 'blob/playful.gif'),
        'grin'    => array('label' => '大笑',   'img' => 'blob/grin.gif'),
    );

    return $reactions;
}

/**
 * 取某个表情的图片地址。
 */
function sleek_reaction_src($key)
{
    $all = sleek_reactions();

    if (!isset($all[$key])) {
        return '';
    }

    return sleek_theme_url('assets/img/reactions/' . $all[$key]['img']) . '?v=12';
}

function sleek_reaction_key($key)
{
    $all = sleek_reactions();
    $key = is_string($key) ? strtolower(trim($key)) : '';

    /* Older likes were stored with the previous palette; keep them readable. */
    $legacy = array(
        // 更早版本的反应键
        'heart' => 'like', 'love' => 'kiss', 'haha' => 'grin', 'wow' => 'shock',
        'thumb' => 'like', 'flirt' => 'kiss', 'cool' => 'cool', 'yes' => 'smile',
        'no' => 'gentle', 'sigh' => 'sad', 'wry' => 'shock', 'muyu' => 'sleepy',
        'happy' => 'grin', 'bow' => 'smile', 'zen' => 'sleepy', 'gourd' => 'gentle',
        'sorry' => 'shock', 'whisk' => 'gentle', 'music' => 'cool', 'free' => 'sleepy',
        'awkward' => 'shock', 'tea' => 'kiss', 'sleep' => 'sleepy', 'think' => 'cool',
        'run' => 'shock',

        // 24 个旧版 BLOB 映射去重后的归并关系
        'badsmile' => 'playful', 'tongue' => 'playful', 'tonguebig' => 'grin',
        'drool' => 'gentle', 'sideeye' => 'cool', 'wink' => 'playful',
        'smug' => 'cool', 'sleazy' => 'kiss', 'fakesmile' => 'gentle',
        'biglaugh' => 'grin', 'laughcry' => 'cry', 'sob' => 'cry',
        'angry' => 'flushed', 'roar' => 'flushed', 'disdain' => 'gentle',
        'coldsweat' => 'shock', 'sweat' => 'shock', 'weary' => 'sad', 'daze' => 'shock',
    );

    if (isset($legacy[$key])) {
        $key = $legacy[$key];
    }

    return isset($all[$key]) ? $key : '';
}

/**
 * 表情点赞独立存表，避免内部计数作为自定义字段出现在文章编辑页，
 * 也避免编辑文章保存时把表情记录覆盖为纯数字。
 */
function sleek_likes_create_table($db)
{
    $table = str_replace('`', '', $db->getPrefix() . 'sleek_likes');

    try {
        $db->query(
            'CREATE TABLE IF NOT EXISTS `' . $table . '` ('
            . '`cid` int(10) unsigned NOT NULL,'
            . '`ledger` longtext NOT NULL,'
            . '`updated` int(10) unsigned NOT NULL DEFAULT 0,'
            . 'PRIMARY KEY (`cid`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    } catch (Throwable $e) {
        // 建表失败时由外层回退为空记录，不打断页面输出。
    }
}

/**
 * 读/写某篇说说的表情点赞。
 * $mode: '' 只读、'like' 点赞、'unlike' 取消；$reaction: heart|haha|thumb|love|wow
 */
function sleek_likes($cid, $mode = '', $client = '', $reaction = 'heart')
{
    $cid = (int) $cid;

    if ($cid <= 0) {
        return array('count' => 0, 'liked' => false, 'mine' => '', 'breakdown' => array());
    }

    $reaction = sleek_reaction_key($reaction);

    if ($reaction === '') {
        $reaction = 'like';
    }

    /* The browser keeps a stable client id; mirror it through a cookie so the
       server-rendered state already knows which reaction this visitor picked. */
    if ($client === '' && !empty($_COOKIE['sleek_client'])) {
        $client = (string) $_COOKIE['sleek_client'];
    }

    $cookie = 'sleek_liked_' . $cid;
    $fingerprint = sleek_like_fingerprint($cid, $client);
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    try {
        $db = sleek_db();

        try {
            $row = $db->fetchRow(
                $db->select('ledger')->from('table.sleek_likes')
                    ->where('cid = ?', $cid)
            );
        } catch (Throwable $e) {
            sleek_likes_create_table($db);
            $row = $db->fetchRow(
                $db->select('ledger')->from('table.sleek_likes')
                    ->where('cid = ?', $cid)
            );
        }

        $ledger = array();

        if ($row && !empty($row['ledger'])) {
            $decoded = json_decode((string) $row['ledger'], true);

            if (is_array($decoded)) {
                $ledger = $decoded;
            }
        }

        /* 老数据里存的是时间戳，一律视作「喜欢」 */
        $normalised = array();

        foreach ($ledger as $fp => $value) {
            $key = is_string($value) ? sleek_reaction_key($value) : '';
            $normalised[$fp] = $key !== '' ? $key : 'like';
        }

        $ledger = $normalised;

        if ($client !== '') {
            $legacyFingerprint = sleek_like_fingerprint($cid, '');

            if (!isset($ledger[$fingerprint]) && isset($ledger[$legacyFingerprint])) {
                $ledger[$fingerprint] = $ledger[$legacyFingerprint];
                unset($ledger[$legacyFingerprint]);
            }
        }

        $mine = isset($ledger[$fingerprint]) ? $ledger[$fingerprint] : '';
        $liked = $mine !== '' || isset($_COOKIE[$cookie]);

        $makeLike = $mode === true || $mode === 'like';
        $makeUnlike = $mode === 'unlike';

        if ($makeLike) {
            $ledger[$fingerprint] = $reaction;
            $mine = $reaction;
            $liked = true;
        } elseif ($makeUnlike && $mine !== '') {
            unset($ledger[$fingerprint]);
            $mine = '';
            $liked = false;
        }

        $breakdown = array();

        foreach (sleek_reactions() as $key => $meta) {
            $breakdown[$key] = 0;
        }

        foreach ($ledger as $value) {
            $bucket = isset($breakdown[$value]) ? $value : 'like';
            $breakdown[$bucket]++;
        }

        $count = count($ledger);

        if ($makeLike || $makeUnlike) {
            if (count($ledger) > 500) {
                $ledger = array_slice($ledger, -500, null, true);
            }

            $encoded = json_encode($ledger, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($row) {
                $db->query(
                    $db->update('table.sleek_likes')
                        ->rows(array(
                            'ledger' => $encoded,
                            'updated' => time(),
                        ))
                        ->where('cid = ?', $cid)
                );
            } else {
                $db->query(
                    $db->insert('table.sleek_likes')->rows(array(
                        'cid' => $cid,
                        'ledger' => $encoded,
                        'updated' => time(),
                    ))
                );
            }

            if (!headers_sent()) {
                if ($liked) {
                    setcookie($cookie, '1', array(
                        'expires' => time() + 31536000,
                        'path' => '/',
                        'secure' => $secure,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ));
                } else {
                    setcookie($cookie, '', array(
                        'expires' => time() - 3600,
                        'path' => '/',
                        'secure' => $secure,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ));
                    unset($_COOKIE[$cookie]);
                }
            }
        }

        return array(
            'count' => $count,
            'liked' => $liked,
            'mine' => $mine,
            'breakdown' => $breakdown,
        );
    } catch (Throwable $e) {
        return array(
            'count' => 0,
            'liked' => isset($_COOKIE[$cookie]),
            'mine' => '',
            'breakdown' => array(),
        );
    }
}
function sleek_like_button($cid, $class = '', $label = true)
{
    $cid = (int) $cid;
    $data = sleek_likes($cid);
    $classes = 'shuo-act like-stat';

    if ($class !== '') {
        $classes .= ' ' . $class;
    }

    /* The heart only reports the total; liking happens through the reaction bar. */
    ?>
    <span class="<?php echo htmlspecialchars($classes, ENT_QUOTES, 'UTF-8'); ?>"
          data-like-cid="<?php echo $cid; ?>"
          aria-label="点赞总数">
        <span class="like-heart" aria-hidden="true"><img class="like-heart-img" src="<?php echo htmlspecialchars(sleek_reaction_src('like'), ENT_QUOTES, 'UTF-8'); ?>" alt="" width="18" height="18" decoding="async"></span>
        <span class="like-count"><?php echo (int) $data['count']; ?></span>
    </span>
    <?php
}

/**
 * 表情点赞条：展示每种表情的票数，点「+」展开表情选择。
 */
function sleek_reaction_bar($cid, $data)
{
    $cid = (int) $cid;
    $reactions = sleek_reactions();
    $breakdown = isset($data['breakdown']) && is_array($data['breakdown']) ? $data['breakdown'] : array();
    $mine = isset($data['mine']) ? (string) $data['mine'] : '';
    $total = isset($data['count']) ? (int) $data['count'] : 0;
    /* 用同源相对地址，避免从无 www 或 http 入口打开时被跨域拦截 */
    $url = '/?sleek_like=' . $cid;
    ?>
    <div class="reaction-bar<?php echo $total > 0 ? ' has-reactions' : ''; ?>"
         data-reaction-cid="<?php echo $cid; ?>"
         data-reaction-url="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"
         data-reaction-mine="<?php echo htmlspecialchars($mine, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="reaction-chips"><?php
            foreach ($reactions as $key => $meta) {
                $n = isset($breakdown[$key]) ? (int) $breakdown[$key] : 0;

                if ($n < 1) {
                    continue;
                }

                printf(
                    '<button type="button" class="reaction-chip%s" data-reaction="%s" title="%s" aria-label="%s"><img class="reaction-emoji" src="%s" alt="" width="26" height="26" decoding="async"><span class="reaction-num">%d</span></button>',
                    $mine === $key ? ' is-mine' : '',
                    htmlspecialchars($key, ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars(sleek_reaction_src($key), ENT_QUOTES, 'UTF-8'),
                    $n
                );
            }

        ?></div>
        <span class="reaction-hint"<?php echo $total > 0 ? ' hidden' : ''; ?>>喜欢就留个赞吧</span>
        <button type="button" class="reaction-add" aria-label="选择表情" aria-haspopup="true" aria-expanded="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        </button>
        <div class="reaction-picker" hidden><?php
            foreach ($reactions as $key => $meta) {
                printf(
                    '<button type="button" class="reaction-option" data-reaction="%s" title="%s" aria-label="%s"><img src="%s" alt="" width="36" height="36" decoding="async"></button>',
                    htmlspecialchars($key, ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars(sleek_reaction_src($key), ENT_QUOTES, 'UTF-8')
                );
            }
        ?></div>
    </div>
    <?php
}
function sleek_like_endpoint()
{
    if (!isset($_GET['sleek_like'])) {
        return;
    }

    $cid = (int) $_GET['sleek_like'];

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    if ($cid <= 0) {
        http_response_code(400);
        echo json_encode(array('ok' => false, 'message' => 'Invalid post.'));
        exit;
    }

    try {
        $db = sleek_db();
        $exists = $db->fetchRow(
            $db->select('cid')->from('table.contents')
                ->where('cid = ?', $cid)
                ->where('type = ?', 'post')
                ->where('status = ?', 'publish')
                ->limit(1)
        );

        if (!$exists) {
            http_response_code(404);
            echo json_encode(array('ok' => false, 'message' => 'Post not found.'));
            exit;
        }

        $action = isset($_GET['action']) && $_GET['action'] === 'unlike' ? 'unlike' : 'like';
        $client = isset($_GET['client']) ? (string) $_GET['client'] : '';
        $reaction = isset($_GET['reaction']) ? (string) $_GET['reaction'] : 'heart';
        $data = sleek_likes($cid, $action, $client, $reaction);
        echo json_encode(array(
            'ok' => true,
            'count' => (int) $data['count'],
            'liked' => (bool) $data['liked'],
            'mine' => (string) $data['mine'],
            'breakdown' => $data['breakdown'],
        ));
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(array('ok' => false, 'message' => 'Like failed.'));
    }

    exit;
}

sleek_like_endpoint();

/**
 * 评论头像加载失败时的首字头像
 */
function sleek_initial_avatar($name)
{
    $name = trim((string) $name);
    $initial = $name !== ''
        ? (function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1))
        : '?';
    $hue = abs((int) crc32($name)) % 360;
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 60 60">'
        . '<rect width="60" height="60" rx="30" fill="hsl(' . $hue . ',52%,58%)"/>'
        . '<text x="30" y="31" text-anchor="middle" dominant-baseline="central" '
        . 'font-family="Arial,Helvetica,sans-serif" font-size="26" font-weight="600" fill="#fff">'
        . htmlspecialchars($initial, ENT_QUOTES | ENT_XML1, 'UTF-8')
        . '</text></svg>';

    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

/**
 * 已审核评论总数
 */
function sleek_comment_total($cid)
{
    $cid = (int) $cid;

    if ($cid <= 0) {
        return 0;
    }

    try {
        $db = sleek_db();
        $row = $db->fetchRow(
            $db->select('COUNT(*) AS total')->from('table.comments')
                ->where('cid = ?', $cid)
                ->where('status = ?', 'approved')
        );

        return $row ? (int) $row['total'] : 0;
    } catch (Throwable $e) {
        return 0;
    }
}

function sleek_comment_site_url($url)
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (strpos($url, '//') === 0) {
        $url = 'https:' . $url;
    }
    if (!preg_match('~^https?://~i', $url)) {
        return '';
    }
    $parts = parse_url($url);
    if (empty($parts['host'])) {
        return '';
    }
    return $url;
}

function sleek_comment_author_link($author, $url, $class = '')
{
    $name = htmlspecialchars((string) $author, ENT_QUOTES, 'UTF-8');
    $class = trim((string) $class);
    $classes = $class !== '' ? $class : '';
    $safeUrl = sleek_comment_site_url($url);
    if ($safeUrl === '') {
        return '<span class="' . htmlspecialchars($classes, ENT_QUOTES, 'UTF-8') . '">' . $name . '</span>';
    }
    $host = parse_url($safeUrl, PHP_URL_HOST);
    $host = strtolower((string) $host);
    $host = preg_replace('/^www\./i', '', $host);
    $linkClass = trim($classes . ' comment-site-link');
    return '<a class="' . htmlspecialchars($linkClass, ENT_QUOTES, 'UTF-8') . '"'
        . ' href="' . htmlspecialchars($safeUrl, ENT_QUOTES, 'UTF-8') . '"'
        . ' target="_blank" rel="nofollow ugc noopener noreferrer"'
        . ' data-site-jump="1" data-site-host="' . htmlspecialchars((string) $host, ENT_QUOTES, 'UTF-8') . '">'
        . $name . '</a>';
}

/**
 * 首页评论：友链好友匹配
 * 依据 Links 插件中已启用的友链，按站点域名或好友名称匹配。
 */
function sleek_home_friend_name_key($name)
{
    $name = html_entity_decode(strip_tags((string) $name), ENT_QUOTES, 'UTF-8');
    $name = preg_replace('/\s+/u', ' ', trim($name));
    if ($name === '') {
        return '';
    }
    return function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
}

function sleek_home_friend_map()
{
    static $map = null;
    if (is_array($map)) {
        return $map;
    }
    $map = array('hosts' => array(), 'names' => array());
    $ownHost = '';
    try {
        $siteHost = parse_url((string) Helper::options()->siteUrl, PHP_URL_HOST);
        $ownHost = preg_replace('/^www\./i', '', strtolower((string) $siteHost));
    } catch (Throwable $e) {
        $ownHost = '';
    }
    try {
        $db = sleek_db();
        $rows = $db->fetchAll(
            $db->select('name', 'url')
                ->from('table.links')
                ->where('state = ?', 1)
        );
    } catch (Throwable $e) {
        $rows = array();
    }
    foreach ($rows as $row) {
        $url = isset($row['url']) ? trim((string) $row['url']) : '';
        if ($url !== '' && strpos($url, '//') === 0) {
            $url = 'https:' . $url;
        }
        $host = $url !== '' ? parse_url($url, PHP_URL_HOST) : '';
        $host = preg_replace('/^www\./i', '', strtolower((string) $host));
        // 自己站点不算友链好友
        if ($host !== '' && $host === $ownHost) {
            continue;
        }
        if ($host !== '') {
            $map['hosts'][$host] = true;
        }
        $nameKey = sleek_home_friend_name_key(isset($row['name']) ? $row['name'] : '');
        if ($nameKey !== '') {
            $map['names'][$nameKey] = true;
        }
    }
    return $map;
}

function sleek_home_is_friend($author, $url, $map = null)
{
    if (!is_array($map)) {
        $map = sleek_home_friend_map();
    }
    $safeUrl = sleek_comment_site_url($url);
    if ($safeUrl !== '') {
        $host = parse_url($safeUrl, PHP_URL_HOST);
        $host = preg_replace('/^www\./i', '', strtolower((string) $host));
        if ($host !== '' && !empty($map['hosts'][$host])) {
            return true;
        }
    }
    $nameKey = sleek_home_friend_name_key($author);
    return $nameKey !== '' && !empty($map['names'][$nameKey]);
}

/**
 * 首页说说下方直接展开的评论楼层
 */
function sleek_home_comments($post, $likes)
{
    $cid = (int) $post->cid;
    $ownerId = (int) $post->authorId;
    $canComment = $post->allow('comment');
    $commentUrl = (string) $post->commentUrl;
    $permalink = (string) $post->permalink;
    $options = Helper::options();
    $requireMail = (int) $options->commentsRequireMail;
    $requireUrl = (int) $options->commentsRequireUrl;
    $currentUser = sleek_current_user();
    $loggedIn = $currentUser && $currentUser->hasLogin();
    $userName = $loggedIn ? trim((string) $currentUser->screenName) : '';
    $userMail = $loggedIn ? trim((string) $currentUser->mail) : '';
    $userUrl = $loggedIn ? trim((string) $currentUser->url) : '';
    if ($loggedIn && $userName === '') {
        $userName = trim((string) $currentUser->name);
    }
    $rows = array();

    try {
        $db = sleek_db();
        $rows = $db->fetchAll(
            $db->select('coid', 'author', 'authorId', 'ownerId', 'mail', 'url', 'text', 'created', 'parent')
                ->from('table.comments')
                ->where('cid = ?', $cid)
                ->where('status = ?', 'approved')
                ->order('created', 'ASC')
                ->order('coid', 'ASC')
        );
    } catch (Throwable $e) {
        $rows = array();
    }

    $count = count($rows);

    $children = array();
    $authors = array();

    foreach ($rows as $row) {
        $parent = (int) $row['parent'];
        $coid = (int) $row['coid'];
        $children[$parent][] = $row;
        $authors[$coid] = array(
            'name' => (string) $row['author'],
            'url' => isset($row['url']) ? trim((string) $row['url']) : '',
            'authorId' => isset($row['authorId']) ? (int) $row['authorId'] : 0,
        );
    }

    $friendMap = sleek_home_friend_map();

    $renderComment = function ($row, $depth) use (&$renderComment, $children, $authors, $ownerId, $friendMap) {
        $coid = (int) $row['coid'];
        $parent = (int) $row['parent'];
        $author = (string) $row['author'];
        $text = sleek_comment_excerpt($row['text'], 1000000);
        $textLength = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
        $isLongComment = $textLength > 240;
        $avatar = sleek_comment_avatar_url($row['authorId'], $row['ownerId'], $row['mail'], 30);
        $fallbackAvatar = sleek_initial_avatar($author);
        $authorUrl = isset($row['url']) ? trim((string) $row['url']) : '';
        $replyTarget = $parent > 0 && isset($authors[$parent]) ? $authors[$parent] : null;
        $replyName = $replyTarget ? (string) $replyTarget['name'] : '';
        $replyUrl = $replyTarget ? (string) $replyTarget['url'] : '';
        $isOwner = !empty($row['authorId']) && $row['authorId'] == $ownerId;
        $isFriend = !$isOwner && sleek_home_is_friend($author, $authorUrl, $friendMap);
        $isVisitorNoSite = !$isOwner && !$isFriend && sleek_comment_site_url($authorUrl) === '';
        $replyIsOwner = $replyTarget && !empty($replyTarget['authorId']) && $replyTarget['authorId'] == $ownerId;
        $replyIsFriend = $replyName !== '' && !$replyIsOwner && sleek_home_is_friend($replyName, $replyUrl, $friendMap);
        $replyIsVisitorNoSite = $replyName !== '' && !$replyIsOwner && !$replyIsFriend && sleek_comment_site_url($replyUrl) === '';
        $classes = 'qzone-comment' . ($depth > 0 ? ' is-reply' : '');
        ?>
        <div class="<?php echo $classes; ?>" id="home-comment-<?php echo $coid; ?>" data-coid="<?php echo $coid; ?>" data-parent="<?php echo $parent; ?>">
            <img class="qzone-avatar"
                 src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="" width="<?php echo $depth > 0 ? 26 : 30; ?>" height="<?php echo $depth > 0 ? 26 : 30; ?>"
                 loading="lazy" referrerpolicy="no-referrer"
                 style="background-image:url('<?php echo htmlspecialchars($fallbackAvatar, ENT_QUOTES, 'UTF-8'); ?>');background-position:center;background-size:cover;background-repeat:no-repeat;"
                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($fallbackAvatar, ENT_QUOTES, 'UTF-8'); ?>'">
            <div class="qzone-body">
                <div class="qzone-head">
                    <?php echo sleek_comment_author_link($author, $authorUrl, 'qzone-name'); ?>
                    <?php if ($isFriend): ?>
                        <span class="qzone-friend" title="友链好友"><?php _e('好友'); ?></span>
                    <?php elseif (!$isOwner): ?>
                        <?php if ($isVisitorNoSite): ?>
                            <span class="qzone-guest is-visitor" title="访客"><?php _e('访客'); ?></span>
                        <?php else: ?>
                            <span class="qzone-guest" title="新朋友"><?php _e('新朋友'); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($isOwner): ?>
                        <span class="qzone-owner"><?php _e('博主'); ?></span>
                    <?php endif; ?>
                </div>
                <div class="qzone-text">
                    <span class="qzone-text-main<?php echo $isLongComment ? ' is-clamped' : ''; ?>">
                    <?php if ($replyName !== ''): ?>
                        <span class="qzone-reply-to"><?php _e('回复'); ?> <span class="qzone-reply-person"><b><?php echo sleek_comment_author_link($replyName, $replyUrl, 'qzone-reply-author'); ?></b><?php if ($replyIsFriend): ?><span class="qzone-friend" title="友链好友"><?php _e('好友'); ?></span><?php elseif (!$replyIsOwner): ?><?php if ($replyIsVisitorNoSite): ?><span class="qzone-guest is-visitor" title="访客"><?php _e('访客'); ?></span><?php else: ?><span class="qzone-guest" title="新朋友"><?php _e('新朋友'); ?></span><?php endif; ?><?php endif; ?>：</span></span>
                    <?php endif; ?>
                    <?php echo sleek_format_comment_plain($text !== '' ? $text : '（无文字内容）'); ?>
                    </span>
                </div>
                <?php if ($isLongComment): ?>
                    <button type="button" class="qzone-expand" data-comment-expand aria-expanded="false"><span class="qzone-expand-text"><?php _e('显示全部'); ?></span></button>
                <?php endif; ?>
                <div class="qzone-foot">
                    <time class="qzone-time" datetime="<?php echo date('c', (int) $row['created']); ?>"><?php echo date('n月j日 H:i', (int) $row['created']); ?></time>
                    <button type="button" class="qzone-reply"
                        data-reply-to="<?php echo $coid; ?>"
                        data-reply-name="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>"
                        data-reply-url="<?php echo htmlspecialchars(sleek_comment_site_url($authorUrl), ENT_QUOTES, 'UTF-8'); ?>"
                        data-reply-tag="<?php echo $isOwner ? 'owner' : ($isFriend ? 'friend' : 'guest'); ?>"><?php _e('回复'); ?></button>
                </div>
            </div>
        </div>
        <?php
        if (isset($children[$coid])) {
            foreach ($children[$coid] as $child) {
                $renderComment($child, min($depth + 1, 2));
            }
        }
    };

    $topLevel = isset($children[0]) ? $children[0] : array();

    foreach ($rows as $row) {
        $parent = (int) $row['parent'];
        if ($parent > 0 && !isset($authors[$parent])) {
            $topLevel[] = $row;
        }
    }

    $commentToken = '';
    try {
        if (class_exists('\Widget\Security')) {
            $commentToken = (string) \Widget\Security::alloc()->getToken($permalink);
        }
    } catch (Throwable $e) {
        $commentToken = '';
    }
    $userIsOwner = $loggedIn && isset($currentUser->uid) && (int) $currentUser->uid === $ownerId;
    $userAvatar = $loggedIn ? sleek_comment_avatar_url((int) $currentUser->uid, $ownerId, $userMail, 30) : '';
    $gravatarMirror = trim((string) sleek_option('gravatarMirror', 'https://cravatar.cn/avatar/'));
    if ($gravatarMirror === '') {
        $gravatarMirror = 'https://cravatar.cn/avatar/';
    }
    $friendHostsJson = (string) json_encode(array_keys($friendMap['hosts']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $friendNamesJson = (string) json_encode(array_keys($friendMap['names']), JSON_UNESCAPED_UNICODE);
    ?>
    <div class="home-comments qzone-comments<?php echo ($likes['count'] > 0 || !empty($topLevel)) ? '' : ' is-empty'; ?>"
         id="home-comments-<?php echo $cid; ?>"
         data-cid="<?php echo $cid; ?>"
         data-permalink="<?php echo htmlspecialchars($permalink, ENT_QUOTES, 'UTF-8'); ?>"
         data-comment-url="<?php echo htmlspecialchars($commentUrl, ENT_QUOTES, 'UTF-8'); ?>"
         data-require-mail="<?php echo $requireMail; ?>"
         data-require-url="<?php echo $requireUrl; ?>"
         data-default-avatar="<?php echo htmlspecialchars(sleek_theme_url('assets/img/avatar.svg'), ENT_QUOTES, 'UTF-8'); ?>"
         data-gravatar-mirror="<?php echo htmlspecialchars($gravatarMirror, ENT_QUOTES, 'UTF-8'); ?>"
         data-friend-hosts="<?php echo htmlspecialchars($friendHostsJson, ENT_QUOTES, 'UTF-8'); ?>"
         data-friend-names="<?php echo htmlspecialchars($friendNamesJson, ENT_QUOTES, 'UTF-8'); ?>"
         data-loaded="1"
         data-count="<?php echo $count; ?>"
         data-parent="0"
         aria-label="<?php _e('评论'); ?>">
        <div class="home-comments-inner">
            <div class="home-social<?php echo ($likes['count'] > 0 || !empty($topLevel)) ? ' has-activity' : ''; ?>">
            <?php sleek_reaction_bar($cid, $likes); ?>

            <?php if ($topLevel): ?>
                <div class="qzone-comment-list">
                    <?php foreach ($topLevel as $row): ?>
                        <?php $renderComment($row, 0); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            </div>

            <?php if ($canComment): ?>
                <form class="home-comment-form qzone-form"
                      method="post"
                      action="<?php echo htmlspecialchars($commentUrl, ENT_QUOTES, 'UTF-8'); ?>"
                      data-cid="<?php echo $cid; ?>"
                      data-logged-in="<?php echo $loggedIn ? '1' : '0'; ?>"
                      data-user-name="<?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>"
                      data-user-mail="<?php echo htmlspecialchars($userMail, ENT_QUOTES, 'UTF-8'); ?>"
                      data-user-url="<?php echo htmlspecialchars($userUrl, ENT_QUOTES, 'UTF-8'); ?>"
                      data-user-owner="<?php echo $userIsOwner ? '1' : '0'; ?>"
                      data-user-avatar="<?php echo htmlspecialchars($userAvatar, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="_" value="<?php echo htmlspecialchars($commentToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="reply-hint" hidden>
                        <span class="reply-hint-text"></span>
                        <button type="button" class="reply-cancel"><?php _e('取消回复'); ?></button>
                    </div>
                    <?php if ($loggedIn): ?>
                        <p class="qzone-logged-in">
                            <span><?php _e('登录身份'); ?>：<a href="<?php echo htmlspecialchars((string) $options->profileUrl(), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></a></span>
                            <a class="qzone-logout" href="<?php echo htmlspecialchars((string) $options->logoutUrl(), ENT_QUOTES, 'UTF-8'); ?>"><?php _e('退出'); ?></a>
                        </p>
                    <?php endif; ?>
                    <div class="qzone-compose">
                        <input type="text" name="text" placeholder="<?php echo htmlspecialchars($count > 0 ? '我也说一句' : '还没有评论，来坐个沙发。', ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                        <button type="button" class="qzone-emoji" data-emoji-toggle aria-label="<?php _e('表情'); ?>" aria-expanded="false"><?php sleek_icon('smile'); ?></button>
                        <button type="submit" class="qzone-send submit-btn" aria-label="<?php _e('发送评论'); ?>">
                            <?php sleek_icon('send'); ?>
                        </button>
                    </div>
                    <?php if (!$loggedIn): ?>
                        <div class="qzone-fields">
                            <label class="qzone-field">
                                <span><?php _e('称呼'); ?></span>
                                <input type="text" name="author" placeholder="<?php _e('怎么称呼你'); ?>" autocomplete="nickname">
                            </label>
                            <label class="qzone-field">
                                <span><?php _e('邮箱'); ?><?php echo $requireMail ? ' *' : ''; ?></span>
                                <input type="email" name="mail" placeholder="name@example.com" autocomplete="email">
                            </label>
                            <label class="qzone-field">
                                <span><?php _e('网站'); ?><?php echo $requireUrl ? ' *' : ''; ?></span>
                                <input type="url" name="url" placeholder="https://" autocomplete="url">
                            </label>
                        </div>
                    <?php endif; ?>
                    <p class="comment-notice" hidden></p>
                </form>
            <?php else: ?>
                <p class="qzone-closed"><?php _e('评论已关闭。'); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/* -------------------------------------------------------------------------
 * 列表卡片
 * ---------------------------------------------------------------------- */

function sleek_post_origin($post): string
{
    $source = '';
    try {
        if (isset($post->fields) && isset($post->fields->sleek_source)) {
            $source = trim((string) $post->fields->sleek_source);
        }
    } catch (Throwable $e) {
        $source = '';
    }

    if ($source === 'wechat') {
        $label = '发布自微信';
        $svg = '<svg class="shuo-origin-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M9.4 4.2C4.9 4.2 1.3 7.2 1.3 10.8c0 2 1.1 3.8 2.8 5l-.7 2.2 2.5-1.3c1 .3 2 .5 3.1.5.3 0 .6 0 .9-.1-.2-.6-.3-1.2-.3-1.8 0-3.7 3.6-6.7 8.1-6.7.3 0 .6 0 .9.1-.8-2.7-4.1-4.5-9.2-4.5zm-2.8 3.8a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm5.6 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/><path fill="currentColor" d="M22.7 15.2c0-3-3-5.4-6.7-5.4s-6.7 2.4-6.7 5.4 3 5.4 6.7 5.4c.8 0 1.5-.1 2.2-.3l2.1 1.1-.6-1.8c1.8-1 3-2.6 3-4.4zm-8.9-1.7a.8.8 0 1 1 0 1.6.8.8 0 0 1 0-1.6zm4.4 0a.8.8 0 1 1 0 1.6.8.8 0 0 1 0-1.6z"/></svg>';
    } elseif ($source === 'mobile') {
        $label = '发布自手机端';
        $svg = '<svg class="shuo-origin-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="6.5" y="2.5" width="11" height="19" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M10.2 18.2h3.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>';
    } else {
        return '';
    }

    return '<span class="shuo-origin shuo-origin-' . htmlspecialchars($source, ENT_QUOTES, 'UTF-8') . '">' . $svg . '<span>' . $label . '</span></span>';
}

function sleek_post_wx_meta($post): ?array
{
    $raw = isset($post->content) ? (string) $post->content : '';
    if (strpos($raw, 'wx-share-card') === false) {
        return null;
    }
    $account = '';
    if (preg_match('/<div\b[^>]*class="[^"]*\bwx-share-card\b[^"]*"[^>]*>/i', $raw, $tag)
        && preg_match('/\bdata-wx-account="([^"]*)"/i', $tag[0], $m)) {
        $account = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
    }

    return array('account' => $account);
}

function sleek_wx_source_html($account): string
{
    $account = trim((string) $account);
    $svg = '<svg class="shuo-wx-source-icon" viewBox="0 0 300 300" aria-hidden="true" focusable="false"><path fill="currentColor" d="M224.25,37.44C232.03,44.62,237.83,52.8,243,62c-3.15,1.57-6.01,.08-9.25-.81c-35.6-9.22-70.22-3.67-101.84,14.6C101.68,94.4,82.43,123.92,74,158c-.65,2.34-1.32,4.67-2,7c-14.3-13-24.1-36.01-25.12-55.3c-.77-24.95,4.27-47.04,21.56-65.89c1.84-1.95,3.7-3.88,5.56-5.81c.65-.72,1.29-1.44,1.96-2.18C115.79-7.31,183.69,2.29,224.25,37.44Z"/><path fill="currentColor" d="M202.31,80.69c1.1,0,2.19,.01,3.31,.01c24.05,.36,47.39,9.32,64.6,26.37c20.77,21.51,27.37,47.23,27.05,76.56c-.75,29.2-15.35,53.45-35.51,73.61C251.28,267.1,236.29,276.08,222,279c-.99-.33-1.98-.66-3-1c.62-.74,1.23-1.48,1.87-2.25C232.06,261.98,239.2,247.04,244,230c.34-1.15,.68-2.3,1.03-3.48c7.23-29.07,.85-60.98-14.03-86.52c-14.49-23.37-34.75-39.48-60.14-49.77C168,89,168,89,165,87c1.91-.64,3.83-1.26,5.75-1.87c1.07-.35,2.13-.7,3.23-1.06c9.31-2.67,18.69-3.44,28.33-3.38Z"/><path fill="currentColor" d="M20,120c.66,.33,1.32,.66,2,1c.64,2.52,1.18,5.01,1.69,7.56C27.92,147.89,37.88,166.28,51,181c.71,.84,1.42,1.68,2.14,2.54c6.73,7.82,14.4,14.55,22.99,20.27c3.16,2.41,3.8,3.45,4.87,7.19c-.14,2.66-.14,2.66-.69,5.5c-.19,1.05-.39,2.09-.6,3.17c-.72,3.38-1.52,6.73-2.33,10.08C76.2,234.68,75.7,238.95,76,244c2.04,.77,2.04,.77,5,1c2.63-1.33,4.89-2.67,7.31-4.31c1.42-.92,2.83-1.85,4.25-2.77c.36-.24,.36-.24,2.2-1.45c3.67-2.41,7.39-4.72,11.12-7.03c.68-.43,1.36-.86,2.07-1.3c7.29-4.57,12.11-4.76,20.46-3.15c6.92,1.18,13.7,1.35,20.72,1.32c1.27,0,2.54-.01,3.85-.01c24.95-.31,45.63-7.92,67.02-20.3c1.15,14.12-5.35,27.01-12,39c-.26,.49-.26,.49-1.58,2.96c-12.01,20.73-33.82,33.77-56.33,40.23c-30.49,7.97-66.29,3.72-93.65-12.25C30.19,259.87,12.1,233.53,4.78,203.8C-1.35,173.83,4.65,147.69,19,121c.33-.33,.66-.66,1-1Z"/></svg>';
    $html = '<span class="shuo-wx-source">' . $svg . '<span class="shuo-wx-source-kind">公众号</span>';
    if ($account !== '') {
        $html .= '<span class="shuo-wx-dot"> · </span><span class="shuo-wx-source-account">' . htmlspecialchars($account, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    return $html . '</span>';
}

/** 识别正文里来自抖音或哔哩哔哩的内容 */
function sleek_post_platform($post): ?string
{
    $content = isset($post->content) ? (string) $post->content : '';
    if ($content === '') {
        return null;
    }

    $douyinPos = null;
    if (preg_match('#douyin-card|data-douyin-url|(?:https?:)?//(?:[^\s<>"\']*\.)?douyin\.com|iesdouyin\.com#i', $content, $m, PREG_OFFSET_CAPTURE)) {
        $douyinPos = $m[0][1];
    }

    $biliPos = null;
    if (preg_match('#bili-player|bili-card|data-bili-|(?:https?:)?//(?:[^\s<>"\']*\.)?bilibili\.com/video|b23\.tv|bili2233\.cn#i', $content, $m, PREG_OFFSET_CAPTURE)) {
        $biliPos = $m[0][1];
    }

    if ($douyinPos !== null && ($biliPos === null || $douyinPos <= $biliPos)) {
        return 'douyin';
    }

    if ($biliPos !== null) {
        return 'bilibili';
    }

    return null;
}

/** 来源行：平台图标 + 平台名 */
function sleek_platform_source_html($platform): string
{
    if ($platform === 'douyin') {
        $svg = '<svg class="shuo-platform-source-icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.7 3.4c.5 2.2 2 3.7 4.3 4v2.6c-1.6 0-3-.4-4.3-1.2v5.4c0 3.1-2.2 5.1-5.1 5.1-2.7 0-5-2-5-4.7s2.2-4.7 5-4.7c.3 0 .6 0 .9.1v2.8c-.3-.1-.6-.2-.9-.2-1.3 0-2.2.8-2.2 2s.9 2 2.2 2c1.4 0 2.3-.9 2.3-2.7V3.4h2.8Z"/></svg>';
        $name = '抖音';
        $class = 'shuo-platform-douyin';
    } elseif ($platform === 'bilibili') {
        $svg = '<svg class="shuo-platform-source-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6.6" width="18" height="12.4" rx="3"/><path d="M7.2 3.6 10 6.5M16.8 3.6 14 6.5M8.6 11.6v2.2M15.4 11.6v2.2"/></svg>';
        $name = '哔哩哔哩';
        $class = 'shuo-platform-bilibili';
    } else {
        return '';
    }

    return '<span class="shuo-platform-source ' . $class . '">' . $svg
        . '<span class="shuo-platform-source-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</span></span>';
}

function sleek_post_card($post)
{
    $rawContent = (string) $post->content;
    $musicHTML = '';
    $excerptSource = $rawContent;

    if (preg_match('/<!--\s*SLEEK_MUSIC_START\s*-->(.*?)<!--\s*SLEEK_MUSIC_END\s*-->/is', $rawContent, $musicMatch)) {
        $musicHTML = $musicMatch[1];
        $excerptSource = preg_replace('/<!--\s*SLEEK_MUSIC_START\s*-->.*?<!--\s*SLEEK_MUSIC_END\s*-->/is', '', $rawContent);
    } elseif (class_exists('\TypechoPlugin\SleekMusic\Plugin')) {
        $musicHTML = \TypechoPlugin\SleekMusic\Plugin::renderFromContent($rawContent);
        $excerptSource = \TypechoPlugin\SleekMusic\Plugin::stripShortcodes($rawContent);
    } else {
        $excerptSource = preg_replace('/\[music\b[^\]]*\]/i', '', $rawContent);
    }

    $excerptSource = preg_replace('/\[music\b[^\]]*\]/i', '', $excerptSource);

    if ($musicHTML === '' && class_exists('\TypechoPlugin\SleekMusic\Plugin')) {
        $sleekNeteaseId = \TypechoPlugin\SleekMusic\Plugin::neteaseId($excerptSource);

        if ($sleekNeteaseId !== '') {
            $musicHTML = \TypechoPlugin\SleekMusic\Plugin::neteasePlayer($sleekNeteaseId);
        }
    }

    $excerptLength = (int) sleek_option('excerptLength', 220);
    $excerptTruncated = false;
    $excerpt = sleek_excerpt($post, max(80, $excerptLength), $excerptSource, $excerptTruncated);
    $summaryText = isset($post->fields) && isset($post->fields->sleek_summary)
        ? trim(strip_tags((string) $post->fields->sleek_summary))
        : '';

    $gallerySource = preg_replace('/<div\b[^>]*class="[^"]*\bwx-live-card\b[^"]*"[^>]*>.*?<\/div>/is', '', $excerptSource);
    $hasLiveCard = $gallerySource !== $excerptSource;
    $gallerySourceNoShare = preg_replace('/<div\b[^>]*class="[^"]*\bwx-share-card\b[^"]*"[^>]*>.*?<\/div>/is', '', $gallerySource);
    $hasShareCard = $gallerySourceNoShare !== $gallerySource;
    $gallerySource = $gallerySourceNoShare;
    $images = sleek_images($gallerySource, 50);
    $cover = sleek_cover($post, $excerptSource);
    /* B 站卡片取不到封面时，用文章封面顶上（替换掉默认图） */
    $rawContent = sleek_bili_card_cover($rawContent, $cover);
    $excerptSource = sleek_bili_card_cover($excerptSource, $cover);

    if ($cover !== '' && !$hasLiveCard && !$hasShareCard && !in_array($cover, $images, true)) {
        array_unshift($images, $cover);
    }

    $images = array_slice(array_values(array_unique($images)), 0, 50);
    $imageCount = count($images);
    $sleekVideos = sleek_videos($gallerySource, 1);
    $sleekVideo = !empty($sleekVideos) ? $sleekVideos[0] : null;
    $sleekBiliHTML = '';

    if (preg_match('/<span\b[^>]*class="[^"]*\bbili-player\b[^"]*"[^>]*>.*?<(?:iframe|video)\b.*?<\/(?:iframe|video)>.*?<\/span>\s*<\/span>/is', $rawContent, $sleekBiliMatch)) {
        $sleekBiliHTML = $sleekBiliMatch[0];
    }

    $permalink = $post->permalink;
    $likes = sleek_likes($post->cid);
    $comments = sleek_comment_total($post->cid);
    $canComment = $post->allow('comment');
    $commentUrl = $post->commentUrl;
    $sleekOptions = Helper::options();
    $sleekIdentity = sleek_identity();
    $sleekAuthor = sleek_post_author($post);
    $authorName = $sleekAuthor['label'];
    $authorAvatar = $sleekAuthor['avatar'] !== '' ? $sleekAuthor['avatar'] : $sleekIdentity['avatar'];
    $authorSite = $sleekAuthor['label'];
    $authorHandle = $sleekAuthor['handle'];
    $authorIsOwner = !empty($sleekAuthor['isOwner']);
    $requireMail = (int) $sleekOptions->commentsRequireMail;
    $requireUrl = (int) $sleekOptions->commentsRequireUrl;
    $siteTitle = (string) $sleekOptions->title;
    $siteUrl = (string) $sleekOptions->siteUrl;
    $iso = date('c', (int) $post->created);
    $fullTime = $post->date->format('Y-m-d H:i');
    $dateText = sleek_relative_date($post);
    $category = !empty($post->categories) ? $post->categories[0] : null;
    $categoryName = $category ? (string) $category['name'] : $siteTitle;
    $categoryUrl = $category ? (string) $category['permalink'] : '';
    $postTitle = sleek_normalize_live_title(trim((string) $post->title));
    $sleekOrigin = sleek_post_origin($post);
    $sleekWxMeta = sleek_post_wx_meta($post);
    $sleekPlatform = $sleekWxMeta === null ? sleek_post_platform($post) : null;
    ?>
    <article class="feed-item shuo-item" id="post-<?php echo (int) $post->cid; ?>">
<?php if (sleek_is_sticky($post->cid)): ?>
<span class="shuo-sticky-badge" role="img" aria-label="<?php _e('置顶'); ?>" title="<?php _e('置顶'); ?>">
            <svg class="sticky-stamp" viewBox="0 0 76 76" aria-hidden="true" focusable="false">
                <defs>
                    <path id="carefree-stamp-top" d="M 13 40 A 25 25 0 0 1 63 40" fill="none" />
                </defs>
                <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="38" cy="38" r="34" stroke-width="2.4" stroke-dasharray="1.8 2.2" />
                    <circle cx="38" cy="38" r="31.5" stroke-width="1.1" />
                    <circle cx="38" cy="38" r="27.5" stroke-width="0.7" opacity="0.65" />
                    <path d="M 14 31 H 62" stroke-width="1.4" />
                    <path d="M 14 47 H 62" stroke-width="1.4" />
                </g>
                <text fill="currentColor" class="sticky-stamp-arc">
                    <textPath href="#carefree-stamp-top" startOffset="50%" text-anchor="middle">PINNED POST</textPath>
                </text>
                <text x="38" y="45" text-anchor="middle" fill="currentColor" class="sticky-stamp-title">置顶</text>
            </svg>
        </span>
<?php endif; ?>
        <a class="shuo-avatar" href="<?php echo htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8'); ?>">
            <img src="<?php echo htmlspecialchars($authorAvatar, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8'); ?>" width="48" height="48" decoding="async">
        </a>
        <div class="shuo-main">
            <div class="shuo-head">
                <div class="shuo-head-main">
                <a class="shuo-author" href="<?php echo htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="shuo-author-name"><span class="shuo-author-site"><?php echo htmlspecialchars($authorSite, ENT_QUOTES, 'UTF-8'); ?></span><?php if ($authorHandle !== ''): ?><span class="shuo-author-at">@</span><span class="shuo-author-handle"><?php echo htmlspecialchars($authorHandle, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?></span>
                </a>
                <?php if ($authorIsOwner): ?><span class="shuo-author-badge"><?php _e('博主'); ?></span><?php endif; ?>
                </div>
                <div class="shuo-date-row">
                    <time class="shuo-date" datetime="<?php echo htmlspecialchars($iso, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($fullTime, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($dateText, ENT_QUOTES, 'UTF-8'); ?></time>
                    <?php if ($sleekOrigin !== ''): ?><?php echo $sleekOrigin; ?><?php endif; ?>
                    <?php if ($excerptTruncated && !sleek_is_sticky($post->cid)): ?>
                        <span class="shuo-long-badge" title="<?php _e('长图文'); ?>"><span><?php _e('图文'); ?></span></span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($excerptTruncated): ?>
                <?php if ($summaryText !== ''): ?>
                    <p class="shuo-text shuo-summary"><?php echo sleek_format_plain_text_with_emoji($summaryText, true); ?></p>
                <?php endif; ?>
                <?php $linkThumb = $cover !== '' ? $cover : sleek_theme_url('assets/img/article-default.png'); ?>
                <a class="shuo-link-card" href="<?php echo htmlspecialchars($permalink, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php _e('继续阅读'); ?>：<?php echo htmlspecialchars($postTitle, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="shuo-link-thumb<?php echo $cover === '' ? ' is-default' : ''; ?>" aria-hidden="true">
                        <img src="<?php echo htmlspecialchars($linkThumb, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(sleek_theme_url('assets/img/article-default.png'), ENT_QUOTES, 'UTF-8'); ?>'">
                    </span>
                    <span class="shuo-link-main">
                        <span class="shuo-link-excerpt"><?php echo sleek_format_plain_text_with_emoji($excerpt); ?></span>
                        <span class="shuo-link-more"><?php _e('继续阅读'); ?><?php sleek_icon('arrow-right'); ?></span>
                    </span>
                </a>
            <?php endif; ?>

            <?php if (!$excerptTruncated): ?>
                <?php $sleekRichHtml = sleek_home_rich_html($post, $excerptSource); ?>
                <?php if ($sleekRichHtml !== ''): ?>
                    <div class="shuo-text is-rich"><?php echo $sleekRichHtml; ?></div>
                <?php elseif ($excerpt !== ''): ?>
                    <div class="shuo-text"><?php echo sleek_format_plain_text_with_emoji($excerpt); ?></div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($musicHTML !== ''): ?>
                <div class="shuo-music"><?php echo $musicHTML; ?></div>
            <?php endif; ?>

            <?php if ($sleekBiliHTML !== ''): ?>
<div class="shuo-bili"><?php echo $sleekBiliHTML; ?></div>
<?php endif; ?>

<?php if ($sleekVideo !== null): ?>
                <div class="shuo-video">
                    <video controls playsinline preload="metadata"<?php echo $sleekVideo['poster'] !== '' ? ' poster="' . htmlspecialchars($sleekVideo['poster'], ENT_QUOTES, 'UTF-8') . '"' : ''; ?>>
                        <source src="<?php echo htmlspecialchars($sleekVideo['src'], ENT_QUOTES, 'UTF-8'); ?>" type="video/mp4">
                        <a href="<?php echo htmlspecialchars($sleekVideo['src'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php _e('打开视频'); ?></a>
                    </video>
                </div>
            <?php endif; ?>

            <?php if (!$excerptTruncated && $imageCount > 0): ?>
                <?php $photoVisible = $imageCount > 1 ? 3 : 1; $photoCarousel = $imageCount > 1; ?>
                <?php if ($photoCarousel): ?><div class="shuo-gallery"><?php endif; ?>
                <div class="shuo-photos count-<?php echo (int) $photoVisible; ?><?php echo $photoCarousel ? ' is-carousel' : ''; ?><?php echo $musicHTML !== '' ? ' has-player' : ''; ?>"<?php if ($photoCarousel): ?> data-photo-carousel tabindex="0" role="group" aria-label="<?php _e('图片，可左右滑动查看'); ?>"<?php endif; ?>>
                    <?php foreach ($images as $index => $src): ?>
                        <button type="button" class="shuo-photo gallery-item"
                                data-src="<?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?>"
                                data-alt="<?php echo htmlspecialchars($post->title, ENT_QUOTES, 'UTF-8'); ?>"
                                aria-label="<?php echo htmlspecialchars(sprintf(_t('查看大图：%s'), $post->title), ENT_QUOTES, 'UTF-8'); ?>">
                            <img src="<?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?>"
                                 alt="<?php echo htmlspecialchars($post->title, ENT_QUOTES, 'UTF-8'); ?>"
                                 loading="lazy" decoding="async">
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php if ($photoCarousel): ?>
                    <button type="button" class="shuo-gallery-arrow prev" data-gallery-prev aria-label="<?php _e('上一张图片'); ?>" title="<?php _e('上一张图片'); ?>" disabled><?php sleek_icon('chevron-left'); ?></button>
                    <button type="button" class="shuo-gallery-arrow next" data-gallery-next aria-label="<?php _e('下一张图片'); ?>" title="<?php _e('下一张图片'); ?>"><?php sleek_icon('chevron-right'); ?></button>
                    <span class="shuo-gallery-more" title="<?php printf(_t('共 %d 张图片'), $imageCount); ?>"><?php echo (int) $imageCount; ?> 张</span>
                    <div class="shuo-gallery-dots" data-gallery-dots role="tablist" aria-label="<?php _e('图片位置'); ?>"></div>
                </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="shuo-meta">
                <div class="shuo-meta-info">
                <?php if ($postTitle !== '' && $sleekWxMeta === null): ?>
                    <a class="shuo-title" href="<?php echo htmlspecialchars($permalink, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($postTitle, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($postTitle, ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endif; ?>
                <span class="shuo-source"><?php _e('来自'); ?>
                    <?php if ($sleekWxMeta !== null): ?>
                        <?php echo sleek_wx_source_html(''); ?>
                    <?php elseif ($sleekPlatform !== null): ?>
                        <?php echo sleek_platform_source_html($sleekPlatform); ?>
                    <?php elseif ($categoryUrl !== ''): ?>
                        <a href="<?php echo htmlspecialchars($categoryUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php else: ?>
                        <?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>
                    <?php endif; ?>
                </span>
                </div>
                <div class="shuo-bar">
                    <?php sleek_like_button($post->cid); ?>
                    <a class="shuo-act stat-comments"
                       href="#home-comments-<?php echo (int) $post->cid; ?>"
                       title="<?php echo (int) $comments; ?> 条评论"
                       aria-label="<?php echo (int) $comments; ?> 条评论"
                       <?php if ($canComment): ?>
                       data-comment-toggle
                       data-cid="<?php echo (int) $post->cid; ?>"
                       data-permalink="<?php echo htmlspecialchars($permalink, ENT_QUOTES, 'UTF-8'); ?>"
                       data-comment-url="<?php echo htmlspecialchars($commentUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       data-require-mail="<?php echo $requireMail; ?>"
                       data-require-url="<?php echo $requireUrl; ?>"
                       aria-expanded="true"
                       aria-controls="home-comments-<?php echo (int) $post->cid; ?>"
                       <?php endif; ?>>
                        <?php sleek_icon('comment'); ?><span class="stat-count"><?php echo $comments; ?></span>
                    </a>
                </div>
            </div>

            <?php sleek_home_comments($post, $likes); ?>
        </div>
    </article>
    <?php
}

/* -------------------------------------------------------------------------
 * 归档数据
 * ---------------------------------------------------------------------- */

function sleek_all_posts()
{
    $db = sleek_db();

    return $db->fetchAll(
        $db->select('cid', 'title', 'slug', 'created')->from('table.contents')
            ->where('type = ?', 'post')
            ->where('status = ?', 'publish')
            ->order('created', 'DESC')
    );
}

/**
 * 置顶文章 CID 列表
 */
function sleek_sticky_ids()
{
    static $ids = null;

    if ($ids !== null) {
        return $ids;
    }

    $ids = array();

    try {
        $db = sleek_db();
        $rows = $db->fetchAll(
            $db->select('cid')->from('table.contents')
                ->where('type = ?', 'post')
                ->where('status = ?', 'publish')
                ->where('order > ?', 0)
        );

        foreach ($rows as $row) {
            $ids[] = (int) $row['cid'];
        }
    } catch (\Throwable $e) {
        $ids = array();
    }

    return $ids;
}

function sleek_is_sticky($cid)
{
    return in_array((int) $cid, sleek_sticky_ids(), true);
}

/**
 * Markdown 图片地址
 */
function sleek_markdown_images($text)
{
    $text = (string) $text;
    $images = array();
    $defs = array();

    if (preg_match_all('/^[ \t]*\[([^\]]+)\]:[ \t]*<?([^\s>]+)>?/mi', $text, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $key = strtolower(trim((string) $match[1]));
            $url = trim((string) $match[2]);

            if ($key !== '' && $url !== '') {
                $defs[$key] = $url;
            }
        }
    }

    if (preg_match_all('/!\[([^\]]*)\]\(\s*<?([^\s)>]+)>?(?:\s+[\'"][^\'"]*[\'"])?\s*\)/i', $text, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $url = trim((string) $match[2]);

            if ($url !== '') {
                $images[] = $url;
            }
        }
    }

    if (preg_match_all('/!\[([^\]]*)\]\[([^\]]*)\]/i', $text, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $key = strtolower(trim((string) $match[2]));

            if ($key === '') {
                $key = strtolower(trim((string) $match[1]));
            }

            if ($key !== '' && isset($defs[$key])) {
                $images[] = $defs[$key];
            }
        }
    }

    return $images;
}

/**
 * 所有文章中的图片（相册页）
 */
function sleek_album_images()
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $cache = array();
    $db = sleek_db();
    $rows = $db->fetchAll(
        $db->select('cid', 'title', 'slug', 'created', 'text')->from('table.contents')
            ->where('type = ?', 'post')
            ->where('status = ?', 'publish')
            ->order('created', 'DESC')
    );

    $seen = array();

    foreach ($rows as $row) {
        $text = (string) $row['text'];
        $images = array_merge(
            sleek_images($text, 50),
            sleek_markdown_images($text)
        );

        if (empty($images)) {
            continue;
        }

        $postUrl = sleek_post_url($row['cid'], $row['slug']);
        $postTitle = sleek_normalize_live_title(trim((string) $row['title']));

        foreach ($images as $image) {
            $image = trim((string) $image);

            if ($image === '' || stripos($image, 'data:') === 0) {
                continue;
            }

            $image = sleek_abs_url($image);

            if (!preg_match('#^(?:https?:)?//#i', $image)) {
                continue;
            }

            $key = md5($image);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $cache[] = array(
                'src' => $image,
                'title' => $postTitle,
                'url' => $postUrl,
                'created' => (int) $row['created'],
            );
        }
    }

    return $cache;
}

/**
 * 取列表页下一页地址，供滚动加载使用（前台不再输出分页条）。
 */
function sleek_feed_next_url($archive)
{
    if (!is_object($archive) || !method_exists($archive, 'pageNav')) {
        return '';
    }

    ob_start();
    $archive->pageNav('上一页', '下一页');
    $nav = ob_get_clean();

    if (preg_match('/<li[^>]*class=["\'][^"\']*\bnext\b[^"\']*["\'][^>]*>\s*<a[^>]*href=["\']([^"\']+)["\']/i', $nav, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    return '';
}
