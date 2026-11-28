<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); ?>
<?php
$sleekMode = sleek_color_mode();
$sleekThemeColor = sleek_theme_color();
$sleekPalette = sleek_theme_palette();
$sleekAccent = $sleekPalette['accent'];
$sleekMusicGradient = sleek_music_gradient();
$sleekNav = sleek_nav_items($this);
$sleekCss = trim((string) sleek_option('customCss', ''));
$sleekHeaderStyle = trim((string) sleek_option('headerStyle', 'classic'));
if (!in_array($sleekHeaderStyle, array('classic', 'wechat'), true)) {
    $sleekHeaderStyle = 'classic';
}
$sleekNavCurrentLabel = _t('瀵艰埅');
foreach ($sleekNav as $sleekNavItem) {
    if (!empty($sleekNavItem['active'])) {
        $sleekNavCurrentLabel = $sleekNavItem['label'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN" class="no-js" data-color="<?php echo htmlspecialchars($sleekThemeColor, ENT_QUOTES, 'UTF-8'); ?>">
<head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="<?php echo htmlspecialchars($sleekPalette['bg'], ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="renderer" content="webkit">
    <title><?php $this->archiveTitle(array(
            'category' => _t('鍒嗙被 %s 涓嬬殑鏂囩珷'),
            'search' => _t('鍖呭惈鍏抽敭瀛?%s 鐨勬枃绔?),
            'tag' => _t('鏍囩 %s 涓嬬殑鏂囩珷'),
            'author' => _t('%s 鍙戝竷鐨勬枃绔?),
        ), '', ' 路 '); ?><?php $this->options->title(); ?></title>
    <script>
        (function () {
            var mode;
            try {
                mode = localStorage.getItem('sleek-mode') || '<?php echo $sleekMode; ?>';
            } catch (e) {
                mode = '<?php echo $sleekMode; ?>';
            }
            var systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isDark = mode === 'dark' || (mode === 'auto' && systemDark);
            var root = document.documentElement;
            root.className = root.className.replace('no-js', 'js');
            root.setAttribute('data-mode', mode);
            if (isDark) {
                root.classList.add('dark');
                root.style.colorScheme = 'dark';
            }
        })();
    </script>
    <?php if ($this->is('index')): ?>
    <?php endif; ?>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon-180.png">
    <link rel="stylesheet" href="<?php echo sleek_theme_url('assets/css/style.css'); ?>?v=3.4.93">
<link rel="stylesheet" href="<?php echo sleek_theme_url('assets/css/spider-music.css'); ?>?v=3.3.91">
    <style>
        :root {
            --accent: <?php echo $sleekPalette['accent']; ?>;
            --accent-strong: <?php echo $sleekPalette['strong']; ?>;
            --accent-soft: rgba(<?php echo $sleekPalette['rgb']; ?>, 0.14);
            --accent-rgb: <?php echo $sleekPalette['rgb']; ?>;
            --accent-soft-solid: <?php echo $sleekPalette['soft']; ?>;
            --music-bg-start: <?php echo htmlspecialchars($sleekMusicGradient['start'], ENT_QUOTES, 'UTF-8'); ?>;
            --music-bg-end: <?php echo htmlspecialchars($sleekMusicGradient['end'], ENT_QUOTES, 'UTF-8'); ?>;
        }
    </style>
    <?php if ($sleekCss !== ''): ?>
        <style><?php echo $sleekCss; ?></style>
    <?php endif; ?>
    <?php $this->header(); ?>
</head>
<body class="<?php
    if ($this->is('index')) {
        echo 'is-home';
    } elseif ($this->is('post')) {
        echo 'is-post';
    } elseif ($this->is('page')) {
        echo 'is-page';
    } else {
        echo 'is-archive';
    }
?>">

<?php if (sleek_option('bgEffect', 'particles') === 'particles'): ?>
<div class="particles-layer" data-particles aria-hidden="true"></div>
<?php endif; ?>

<nav class="top-nav" id="top-nav" aria-label="<?php _e('涓诲鑸?); ?>" data-compact="0">
    <div class="top-nav-inner">
        <a class="top-nav-logo<?php if ($this->is('index')): ?> is-current<?php endif; ?>"
           href="<?php $this->options->siteUrl(); ?>" aria-label="<?php _e('杩斿洖棣栭〉'); ?>">
            <img src="<?php echo sleek_theme_url('assets/img/logo.svg?v=4'); ?>" alt="" width="32" height="32">
        </a>
        <div class="top-nav-links">
            <?php foreach ($sleekNav as $item): ?>
                <a class="top-nav-link<?php echo $item['active'] ? ' is-current' : ''; ?>"
                   href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>"
                   title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                   <?php if ($item['active']): ?>aria-current="page"<?php endif; ?>>
                    <span class="top-nav-icon" aria-hidden="true"><?php sleek_icon($item['icon']); ?></span>
                    <span class="top-nav-label"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <span class="top-nav-lyric" id="top-nav-lyric" aria-hidden="true" hidden>
            <svg class="tl-note" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                <path d="M9 18V6l10-2v12" />
                <circle cx="6.5" cy="18" r="2.5" />
                <circle cx="16.5" cy="16" r="2.5" />
            </svg>
            <span class="tl-text" id="top-nav-lyric-text"></span>
        </span>
        <button type="button" class="top-nav-search" id="top-nav-search" aria-label="<?php _e('鎼滅储'); ?>" title="<?php _e('鎼滅储'); ?>">
            <?php sleek_icon('search'); ?>
        </button>
        <?php if ($this->user->hasLogin()): ?>
            <a class="top-nav-account" href="<?php $this->options->adminUrl(); ?>" aria-label="<?php _e('杩涘叆鍚庡彴'); ?>" title="<?php _e('杩涘叆鍚庡彴'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <rect x="3.5" y="3.5" width="7" height="7" rx="2" />
                    <rect x="13.5" y="3.5" width="7" height="7" rx="2" />
                    <rect x="3.5" y="13.5" width="7" height="7" rx="2" />
                    <rect x="13.5" y="13.5" width="7" height="7" rx="2" />
                </svg>
            </a>
        <?php else: ?>
            <a class="top-nav-account" href="<?php $this->options->loginUrl(); ?>" aria-label="<?php _e('鐧诲綍'); ?>" title="<?php _e('鐧诲綍'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M14.5 3.6h3.4A2 2 0 0 1 20 5.6v12.8a2 2 0 0 1-2 2h-3.4" />
                    <path d="m9.3 8.3 3.7 3.7-3.7 3.7" />
                    <path d="M12.9 12H3.7" />
                </svg>
            </a>
        <?php endif; ?>
    </div>
</nav>

<svg class="svg-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 9.8 12 3l9 6.8V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1Z"/></symbol>
    <symbol id="i-archive" viewBox="0 0 24 24"><path d="M3 8h18M5 8v12h14V8M9 12h6M4 4h16v4H4z"/></symbol>
    <symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.6L3.5 21l1.9-5.1A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8.5 10.5h7M8.5 14h4.5"/></symbol>
    <symbol id="i-photo" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2.5"/><circle cx="8.4" cy="8.4" r="1.6"/><path d="m21 15.2-4.7-4.7L5 21"/></symbol>
    <symbol id="i-link" viewBox="0 0 24 24"><path d="M10.2 13.8a5 5 0 0 0 7.1 0l2.4-2.4a5 5 0 0 0-7.1-7.1l-1.4 1.4"/><path d="M13.8 10.2a5 5 0 0 0-7.1 0l-2.4 2.4a5 5 0 0 0 7.1 7.1l1.4-1.4"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><path d="M20 21v-1.8a4.2 4.2 0 0 0-4.2-4.2H8.2A4.2 4.2 0 0 0 4 19.2V21"/><circle cx="12" cy="7.5" r="4"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="7.3"/><path d="m21 21-4.4-4.4"/></symbol>
    <symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 12.9A8.6 8.6 0 1 1 11.1 3a6.7 6.7 0 0 0 9.9 9.9Z"/></symbol>
    <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2"/><path d="M12 2v2.2M12 19.8V22M4.2 4.2l1.6 1.6M18.2 18.2l1.6 1.6M2 12h2.2M19.8 12H22M4.2 19.8l1.6-1.6M18.2 5.8l1.6-1.6"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="2.8"/></symbol>
    <symbol id="i-comment" viewBox="0 0 1024 1024"><path d="M891.578182 924.625455H133.352727a51.432727 51.432727 0 0 1-51.432727-51.432728V366.545455c0-28.392727 23.04-51.432727 51.432727-51.432728h336.523637c12.8 0 23.272727 10.472727 23.272727 23.272728s-10.472727 23.272727-23.272727 23.272727H133.352727c-2.56 0-4.887273 2.094545-4.887272 4.887273v506.647272c0 2.56 2.094545 4.887273 4.887272 4.887273h758.458182c2.56 0 4.887273-2.094545 4.887273-4.887273V366.545455c0-2.56-2.094545-4.887273-4.887273-4.887273h-152.669091c-12.8 0-23.272727-10.472727-23.272727-23.272727s10.472727-23.272727 23.272727-23.272728h152.669091c28.392727 0 51.432727 23.04 51.432727 51.432728v506.647272c-0.232727 28.392727-23.272727 51.432727-51.665454 51.432728z"/><path d="M303.243636 760.552727c-5.585455 0-11.170909-2.094545-15.592727-6.050909a23.109818 23.109818 0 0 1-4.887273-28.16l83.781819-157.090909c0.930909-1.629091 1.861818-3.025455 3.025454-4.421818L834.094545 40.96c4.421818-4.887273 10.705455-7.912727 17.454546-7.912727s13.032727 2.792727 17.454545 7.912727l55.621819 62.603636c7.912727 8.843636 7.912727 22.109091 0 30.952728L459.869091 658.385455c-1.396364 1.396364-2.792727 2.792727-4.421818 3.956363l-139.403637 94.254546a23.04 23.04 0 0 1-12.8 3.956363z m102.865455-166.865454l-38.167273 71.68 59.112727-40.029091L875.985455 119.156364l-24.436364-27.694546-445.44 502.225455z"/></symbol>
    <symbol id="i-emotion" viewBox="0 0 1024 1024"><path d="M512 86.016C278.528 86.016 86.016 278.528 86.016 512c0 233.472 192.512 425.984 425.984 425.984 233.472 0 425.984-192.512 425.984-425.984C937.984 278.528 745.472 86.016 512 86.016zM512 897.024c-212.992 0-385.024-172.032-385.024-385.024s172.032-385.024 385.024-385.024 385.024 172.032 385.024 385.024S724.992 897.024 512 897.024z" p-id="16932"><path d="M700.416 614.4c-45.056 57.344-114.688 94.208-188.416 94.208-73.728 0-139.264-32.768-188.416-90.112-8.192-8.192-20.48-12.288-28.672-4.096C286.72 618.496 286.72 634.88 294.912 643.072c53.248 69.632 131.072 106.496 217.088 106.496 86.016 0 167.936-40.96 221.184-106.496 8.192-8.192 4.096-20.48-4.096-28.672C716.8 606.208 704.512 606.208 700.416 614.4z" p-id="16933"><path d="M331.776 491.52c16.384 0 28.672-12.288 28.672-28.672l0-32.768c0-16.384-12.288-28.672-28.672-28.672S299.008 409.6 299.008 425.984l0 32.768C299.008 475.136 311.296 491.52 331.776 491.52z" p-id="16934"><path d="M688.128 491.52c16.384 0 28.672-12.288 28.672-28.672l0-32.768c0-16.384-12.288-28.672-28.672-28.672-16.384 0-28.672 12.288-28.672 28.672l0 32.768C659.456 475.136 671.744 491.52 688.128 491.52z" p-id="16935"></symbol>
    <symbol id="i-thumb" viewBox="0 0 24 24"><path d="M7 10v11H4.5A1.5 1.5 0 0 1 3 19.5v-8A1.5 1.5 0 0 1 4.5 10H7Z"/><path d="M7 10.5 11.6 2a2.6 2.6 0 0 1 2.5 3.3L13.3 9h4.4a2.8 2.8 0 0 1 2.7 3.5l-1.6 6A2.8 2.8 0 0 1 16.1 21H7"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z"/></symbol>
    <symbol id="i-arrow-right" viewBox="0 0 24 24"><path d="M4.5 12h14M12.5 5.5 19 12l-6.5 6.5"/></symbol>
    <symbol id="i-arrow-left" viewBox="0 0 24 24"><path d="M19.5 12h-14M11.5 5.5 5 12l6.5 6.5"/></symbol>
    <symbol id="i-arrow-up" viewBox="0 0 24 24"><path d="M12 19.5v-14M5.5 11.5 12 5l6.5 6.5"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.7"/><path d="M12 7.3V12l3.2 2"/></symbol>
    <symbol id="i-folder" viewBox="0 0 24 24"><path d="M21.5 18.5a2 2 0 0 1-2 2h-15a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2h4.6l2 3h8.4a2 2 0 0 1 2 2Z"/></symbol>
    <symbol id="i-tag" viewBox="0 0 24 24"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.2"/></symbol>
        <symbol id="i-douban" viewBox="0 0 24 24"><path d="M12 6.5C10.2 5 8.1 4.5 3.5 5v13c4.6-.5 6.7 0 8.5 1.5 1.8-1.5 3.9-2 8.5-1.5V5c-4.6-.5-6.7 0-8.5 1.5Z"/><path d="M12 6.5v13"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="16" rx="2.5"/><path d="M8 3v4M16 3v4M3.5 10h17"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24"><path d="m18 6-12 12M6 6l12 12"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-copy" viewBox="0 0 24 24"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="m4.5 12.5 5 5 10-11"/></symbol>
    <symbol id="i-smile" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 14.2s1.4 2 4 2 4-2 4-2M9 9.5h.01M15 9.5h.01"/></symbol>
    <symbol id="i-send" viewBox="0 0 24 24"><path d="M21.5 2.5 11 13M21.5 2.5l-6.7 19-3.8-8.5-8.5-3.8Z"/></symbol>
    <symbol id="i-mail" viewBox="0 0 24 24"><rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="m3 6 9 7 9-7"/></symbol>
    <symbol id="i-external" viewBox="0 0 24 24"><path d="M18 13.5V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5.5"/><path d="M15 3h6v6M10.5 13.5 21 3"/></symbol>
    <symbol id="i-rss" viewBox="0 0 24 24"><path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1.4" fill="currentColor" stroke="none"/></symbol>
    <symbol id="i-circle" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12h8M12 8v8"/></symbol>
    <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 3H6.5A1.5 1.5 0 0 0 5 4.5v15A1.5 1.5 0 0 0 6.5 21h11a1.5 1.5 0 0 0 1.5-1.5V8Z"/><path d="M14 3v5h5"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4.5" y="10" width="15" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></symbol>
    <symbol id="i-chevron-left" viewBox="0 0 24 24"><path d="M15 5 8 12l7 7"/></symbol>
    <symbol id="i-chevron-right" viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></symbol>
</svg>

<div class="bg-decor" aria-hidden="true">
    <span class="blob blob-a"></span>
    <span class="blob blob-b"></span>
</div>

<aside class="nav-drawer" id="nav-drawer" aria-label="<?php _e('绉诲姩绔鑸?); ?>" aria-hidden="true">
    <a class="drawer-brand" href="<?php $this->options->siteUrl(); ?>" title="<?php $this->options->title(); ?>">
        <img src="<?php echo htmlspecialchars(sleek_avatar_url(), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php $this->options->title(); ?>" onerror="this.remove()">
    </a>
    <nav class="drawer-nav">
        <?php foreach ($sleekNav as $item): ?>
            <a class="drawer-link<?php echo $item['active'] ? ' current' : ''; ?>"
               href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>"
               title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php sleek_icon($item['icon']); ?>
                <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="drawer-foot">
        <button type="button" class="drawer-btn" id="drawer-theme" aria-label="<?php _e('鍒囨崲閰嶈壊'); ?>">
            <?php sleek_icon('moon', 'icon icon-moon'); ?>
            <?php sleek_icon('sun', 'icon icon-sun'); ?>
        </button>
        <button type="button" class="drawer-btn" id="drawer-search" aria-label="<?php _e('鎼滅储'); ?>">
            <?php sleek_icon('search'); ?>
        </button>
        <?php if ($this->user->hasLogin()): ?>
            <a class="drawer-btn" href="<?php $this->options->adminUrl(); ?>" aria-label="<?php _e('杩涘叆鍚庡彴'); ?>" title="<?php _e('杩涘叆鍚庡彴'); ?>">
                <?php sleek_icon('user'); ?>
            </a>
        <?php else: ?>
            <a class="drawer-btn" href="<?php $this->options->loginUrl(); ?>" aria-label="<?php _e('鐧诲綍'); ?>" title="<?php _e('鐧诲綍'); ?>">
                <?php sleek_icon('user'); ?>
            </a>
        <?php endif; ?>
    </div>
</aside>
<button type="button" class="drawer-mask" id="drawer-mask" tabindex="-1" aria-label="<?php _e('鍏抽棴鑿滃崟'); ?>"></button>

<?php
$heroImage = trim((string) sleek_option('headerImage', sleek_theme_url('assets/img/header-default.jpg')));
$heroName = (string) $this->options->title;
$heroBio = trim((string) sleek_option('headerSignature', ''));

if ($heroBio === '') {
    $heroBio = trim((string) $this->options->description);
}

if ($heroImage !== '') {
    $heroImage = sleek_abs_url($heroImage);
    $heroIsVideo = (bool) preg_match('/\.(mp4|webm|ogv|m4v|mov)(\?|#|$)/i', $heroImage);
}

$sleekStatus = sleek_status();
$sleekCanEditStatus = false;

try {
    $sleekCanEditStatus = $this->user->hasLogin() && $this->user->pass('administrator', true);
} catch (\Throwable $e) {
    $sleekCanEditStatus = false;
}

$sleekStatusToken = $sleekCanEditStatus ? sleek_status_token() : '';

$sleekStatusPresets = array(
    array('leaf', '鑷湪'),
    array('smile', '缇庢粙婊?),
    array('bomb', '瑁傚紑'),
    array('fish', '姹傞敠椴?),
    array('sun', '绛夊ぉ鏅?),
    array('battery-low', '鐤叉儷'),
    array('hourglass', '鍙戝憜'),
    array('zap', '鍐?),
    array('cloud-rain', 'emo'),
    array('brain', '鑳℃€濅贡鎯?),
    array('sparkles', '鍏冩皵婊℃弧'),
    array('bot', 'bot'),
    array('brick-wall', '鎼爾'),
    array('book-open', '娌夎糠瀛︿範'),
    array('briefcase-business', '蹇?),
    array('fish', '鎽搁奔'),
    array('plane', '鍑哄樊'),
    array('house', '椋炲鍥炲'),
    array('moon', '鍕挎壈妯″紡'),
    array('party-popper', '娲诲姩'),
    array('pencil', '鑷畾涔?)
);

$sleekStatusMoods = array(
    array('calm', '骞抽潤'),
    array('happy', '寮€蹇?),
    array('curious', '濂藉'),
    array('sleepy', '鍥板€?),
    array('focused', '涓撴敞'),
    array('surprised', '鎯婅'),
    array('sad', '闅捐繃'),
    array('angry', '鐢熸皵'),
    array('thinking', '鎬濊€?)
);
$sleekStatusMoodKey = '';

if (strpos($sleekStatus['icon'], 'mood-') === 0) {
    $candidateMood = substr($sleekStatus['icon'], 5);

    foreach ($sleekStatusMoods as $moodOption) {
        if ($moodOption[0] === $candidateMood) {
            $sleekStatusMoodKey = $candidateMood;
            break;
        }
    }
}

$sleekStatusIsMood = strpos($sleekStatus['icon'], 'mood-') === 0;
$sleekStatusIconFallback = $sleekStatusIsMood ? 'smile' : ($sleekStatus['icon'] !== '' ? $sleekStatus['icon'] : 'leaf');
$sleekStatusMoodName = $sleekStatusMoodKey !== '' && $sleekStatus['text'] !== '' ? $sleekStatus['text'] : '骞抽潤';
?>
<header class="site-hero" id="site-header" data-scrolled="0" data-header-style="<?php echo htmlspecialchars($sleekHeaderStyle, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="hero-head">
    <div class="hero-cover">
        <?php if ($heroImage !== ''): ?>
            <?php if ($heroIsVideo): ?>
            <video class="hero-image" src="<?php echo htmlspecialchars($heroImage, ENT_QUOTES, 'UTF-8'); ?>" autoplay muted loop playsinline preload="metadata"></video>
            <?php else: ?>
            <img class="hero-image" src="<?php echo htmlspecialchars($heroImage, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="eager" fetchpriority="high" onerror="this.onerror=null;this.style.opacity='0'">
            <?php endif; ?>
        <?php endif; ?>
        <span class="hero-shade" aria-hidden="true"></span>

    </div>

        <div class="hero-profile">
            <a class="hero-avatar" href="<?php $this->options->siteUrl(); ?>" title="<?php echo htmlspecialchars($heroName, ENT_QUOTES, 'UTF-8'); ?>">
                <img src="<?php echo htmlspecialchars(sleek_avatar_url(), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($heroName, ENT_QUOTES, 'UTF-8'); ?>" width="54" height="54" onerror="this.parentNode.style.display='none';this.remove()">
            </a>
            <div class="hero-info">
                <div class="hero-name-row">
                    <a class="hero-name" href="<?php $this->options->siteUrl(); ?>"><?php echo htmlspecialchars($heroName, ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php if ($sleekStatus['text'] !== ''): ?>
                        <?php if ($sleekCanEditStatus): ?>
                            <button type="button" class="hero-status is-editable" data-status-open aria-haspopup="dialog" title="<?php _e('璁剧疆鐘舵€?); ?>">
                                <span class="hero-status-icon" data-status-avatar data-status-icon="<?php echo htmlspecialchars($sleekStatus['icon'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo sleek_status_icon($sleekStatusIconFallback); ?></span>
                                <span class="hero-status-text"><?php echo htmlspecialchars($sleekStatus['text'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="hero-status-caret" aria-hidden="true">鈱?/span>
                            </button>
                        <?php else: ?>
                            <span class="hero-status">
                                <span class="hero-status-icon" data-status-avatar data-status-icon="<?php echo htmlspecialchars($sleekStatus['icon'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo sleek_status_icon($sleekStatusIconFallback); ?></span>
                                <span class="hero-status-text"><?php echo htmlspecialchars($sleekStatus['text'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </span>
                        <?php endif; ?>
                    <?php elseif ($sleekCanEditStatus): ?>
                        <button type="button" class="hero-status is-empty is-editable" data-status-open aria-haspopup="dialog" title="<?php _e('璁剧疆鐘舵€?); ?>">
                            <span class="hero-status-plus">+</span>
                            <span>鐘舵€?/span>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if ($heroBio !== ''): ?>
                    <p class="hero-bio"><?php echo htmlspecialchars($heroBio, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="hero-nav">
        <div class="hero-nav-inner">
            <div class="wechat-nav-dropdown" data-wechat-nav>
                <button type="button" class="wechat-nav-toggle" aria-expanded="false" aria-controls="wechat-nav-panel">
                    <span class="wechat-nav-toggle-icon" aria-hidden="true"><?php sleek_icon('menu'); ?></span>
                    <span class="wechat-nav-toggle-label"><?php echo htmlspecialchars($sleekNavCurrentLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="wechat-nav-chevron" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
                    </span>
                </button>
                <div class="wechat-nav-panel" id="wechat-nav-panel" hidden>
                    <?php foreach ($sleekNav as $item): ?>
                        <a class="wechat-nav-item<?php echo $item['active'] ? ' is-current' : ''; ?>"
                           href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>"
                           <?php if ($item['active']): ?>aria-current="page"<?php endif; ?>>
                            <span class="wechat-nav-item-icon" aria-hidden="true"><?php sleek_icon($item['icon']); ?></span>
                            <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <nav class="header-nav" aria-label="<?php _e('涓诲鑸?); ?>">
                <?php foreach ($sleekNav as $item): ?>
                    <a class="nav-link<?php echo $item['active'] ? ' current' : ''; ?>"
                       href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>"
                       title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                       aria-label="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                       <?php if ($item['active']): ?>aria-current="page"<?php endif; ?>>
                        <span class="nav-link-icon" aria-hidden="true"><?php sleek_icon($item['icon']); ?></span>
                        <span class="nav-link-label"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="hero-actions">
                <button type="button" class="icon-btn" id="search-toggle" aria-label="<?php _e('鎼滅储'); ?>" title="<?php _e('鎼滅储'); ?>">
                    <?php sleek_icon('search'); ?>
                </button>
                <button type="button" class="menu-toggle" id="menu-toggle" aria-label="<?php _e('鎵撳紑鑿滃崟'); ?>" aria-expanded="false">
                    <?php sleek_icon('menu'); ?>
                </button>
            </div>
        </div>
    </div>
</header>

<?php if ($sleekCanEditStatus): ?>
<div class="status-modal" id="status-modal" hidden data-status-url="<?php echo htmlspecialchars(sleek_theme_url('status.php'), ENT_QUOTES, 'UTF-8'); ?>" data-status-token="<?php echo htmlspecialchars($sleekStatusToken, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="status-modal-backdrop" data-status-close></div>
    <section class="status-dialog" role="dialog" aria-modal="true" aria-labelledby="status-dialog-title">
        <header class="status-dialog-head">
            <span class="status-dialog-icon" aria-hidden="true"><?php echo sleek_status_icon('sparkles'); ?></span>
            <div class="status-dialog-copy">
                <h2 class="status-dialog-title" id="status-dialog-title"><?php _e('璁句釜鐘舵€?); ?></h2>
                <p class="status-dialog-sub"><?php _e('灞曠ず鍦ㄧ珯鐐瑰悕绉版梺锛岃瀹㈠彲瑙?); ?></p>
            </div>
            <button type="button" class="status-dialog-close" data-status-close aria-label="<?php _e('鍏抽棴'); ?>">脳</button>
        </header>

        <div class="status-mood" data-status-mood
             data-status-current-icon="<?php echo htmlspecialchars($sleekStatus['icon'], ENT_QUOTES, 'UTF-8'); ?>"
             data-status-current-text="<?php echo htmlspecialchars($sleekStatus['text'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="status-mood-stage">
                <div class="status-mood-portrait">
                    <span class="status-mood-aura" aria-hidden="true"></span>
                    <canvas class="status-mood-canvas" data-status-mood-canvas width="264" height="264" aria-hidden="true"></canvas>
                </div>
                <p class="status-mood-name" data-status-mood-name aria-live="polite"><?php echo htmlspecialchars($sleekStatusMoodName, ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="status-mood-hint"><?php _e('婊氬姩棰勮 路 鐐瑰嚮閫夋嫨 路 鈫?鈫?鍒囨崲'); ?></p>
            </div>
            <div class="status-mood-rail" data-status-mood-rail role="listbox" aria-label="<?php _e('閫夋嫨琛ㄦ儏'); ?>" tabindex="0"<?php if ($sleekStatusMoodKey !== ''): ?> aria-activedescendant="status-mood-<?php echo htmlspecialchars($sleekStatusMoodKey, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
                <?php foreach ($sleekStatusMoods as $moodOption): ?>
                    <?php $moodActive = $sleekStatusMoodKey === $moodOption[0]; ?>
                    <button type="button" class="status-mood-option<?php echo $moodActive ? ' is-active' : ''; ?>"
                            role="option"
                            id="status-mood-<?php echo htmlspecialchars($moodOption[0], ENT_QUOTES, 'UTF-8'); ?>"
                            aria-selected="<?php echo $moodActive ? 'true' : 'false'; ?>"
                            tabindex="-1"
                            data-mood="<?php echo htmlspecialchars($moodOption[0], ENT_QUOTES, 'UTF-8'); ?>"
                            data-status-icon="mood-<?php echo htmlspecialchars($moodOption[0], ENT_QUOTES, 'UTF-8'); ?>"
                            data-status-text="<?php echo htmlspecialchars($moodOption[1], ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="status-mood-thumb" aria-hidden="true"><canvas width="84" height="84"></canvas></span>
                        <span class="status-mood-label"><?php echo htmlspecialchars($moodOption[1], ENT_QUOTES, 'UTF-8'); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="status-section-label"><?php _e('蹇嵎鐘舵€?); ?></p>
        <div class="status-grid">
            <?php foreach ($sleekStatusPresets as $preset): ?>
                <?php $selected = $sleekStatus['icon'] === $preset[0] && $sleekStatus['text'] === $preset[1]; ?>
                <button type="button" class="status-option<?php echo $selected ? ' is-active' : ''; ?>" data-status-icon="<?php echo htmlspecialchars($preset[0], ENT_QUOTES, 'UTF-8'); ?>" data-status-text="<?php echo htmlspecialchars($preset[1], ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="status-option-icon"><?php echo sleek_status_icon($preset[0]); ?></span>
                    <span class="status-option-text"><?php echo htmlspecialchars($preset[1], ENT_QUOTES, 'UTF-8'); ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <p class="status-section-label"><?php _e('鑷畾涔?); ?></p>
        <form class="status-custom" data-status-form>
            <input type="text" name="statusText" maxlength="16" value="<?php echo htmlspecialchars($sleekStatus['text'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php _e('鑷畾涔夌姸鎬?); ?>" autocomplete="off">
            <button type="submit"><?php _e('淇濆瓨'); ?></button>
        </form>

        <div class="status-dialog-foot">
            <button type="button" class="status-clear" data-status-clear><?php _e('娓呴櫎鐘舵€?); ?></button>
            <span class="status-error" data-status-error></span>
        </div>
    </section>
</div>
<?php endif; ?>

<div class="page-shell" id="page-shell">
    <main class="site-main" id="main">
