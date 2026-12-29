<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
    </main>

    <footer class="site-footer">
        <div class="footer-card">
            <p class="footer-copy">
                &copy;
                <?php
                $sleekYear = (int) date('Y');
                $sleekStart = (int) sleek_option('startYear', '');
                if ($sleekStart > 1970 && $sleekStart < $sleekYear) {
                    echo $sleekStart . '–' . $sleekYear;
                } else {
                    echo $sleekYear;
                }
                ?>
                <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>
            </p>
            <?php $sleekFooterText = trim((string) sleek_option('footerText', '')); ?>
            <?php if ($sleekFooterText !== ''): ?>
                <p class="footer-extra"><?php echo $sleekFooterText; ?></p>
            <?php endif; ?>
            <p class="footer-meta">
                <a href="<?php $this->options->feedUrl(); ?>" title="RSS"><?php sleek_icon('rss'); ?> RSS</a>
                <span class="dot">·</span>
                Powered by <a href="https://typecho.org" target="_blank" rel="noopener nofollow">Typecho</a>
                <span class="dot">·</span>
                Theme <a class="theme-name" href="https://github.com/namewind82/carefree" target="_blank" rel="noopener" title="Carefree 主题 GitHub 仓库">Carefree</a>
            </p>
        </div>
    </footer>
</div><!-- .page-shell -->

<div class="lightbox" id="lightbox" aria-hidden="true" role="dialog" aria-label="<?php _e('图片预览'); ?>">
    <div class="lb-top">
        <span class="lb-count" id="lb-count" aria-live="polite"></span>
    <button type="button" class="lb-btn lb-close" id="lb-close" aria-label="<?php _e('关闭'); ?>"><?php sleek_icon('close'); ?></button>
    </div>
    <button type="button" class="lb-btn lb-prev" id="lb-prev" aria-label="<?php _e('上一张'); ?>"><?php sleek_icon('chevron-left'); ?></button>
    <figure class="lb-figure">
        <img id="lb-image" src="" alt="" draggable="false">
        <figcaption id="lb-caption"></figcaption>
    </figure>
    <button type="button" class="lb-btn lb-next" id="lb-next" aria-label="<?php _e('下一张'); ?>"><?php sleek_icon('chevron-right'); ?></button>
</div>

<div class="overlay" id="search-overlay" aria-hidden="true">
    <form class="search-panel" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
        <div class="search-row">
            <?php sleek_icon('search', 'icon search-icon'); ?>
            <input type="search" name="s" id="search-input" placeholder="<?php _e('搜索文章、标签…'); ?>" autocomplete="off" required>
            <button type="submit" class="search-submit" aria-label="<?php _e('搜索'); ?>"><?php sleek_icon('arrow-right'); ?></button>
        </div>
        <p class="search-hint"><kbd>Enter</kbd> <?php _e('搜索'); ?> <span>·</span> <kbd>Esc</kbd> <?php _e('关闭'); ?></p>
    </form>
</div>

<a class="forever-wormhole" href="https://www.foreverblog.cn/go.html" target="_blank" rel="noopener nofollow" title="<?php _e('虫洞 · 随机访问十年之约成员博客'); ?>" aria-label="<?php _e('虫洞 · 随机访问十年之约成员博客'); ?>">
    <img src="<?php echo sleek_theme_url('assets/img/foreverblog-wormhole-dark.webp'); ?>" alt="<?php _e('十年之约虫洞'); ?>" width="82" height="32" decoding="async">
</a>

<div class="floating-actions" aria-label="<?php _e('页面工具'); ?>">
    <button type="button" class="to-top" id="to-top" aria-label="<?php _e('回到顶部'); ?>" title="<?php _e('回到顶部'); ?>">
        <?php sleek_icon('arrow-up'); ?>
    </button>
    <button type="button" class="footer-theme floating-theme" id="footer-theme" aria-label="<?php _e('切换配色'); ?>" title="<?php _e('切换配色'); ?>">
        <?php sleek_icon('moon', 'icon icon-moon'); ?>
        <?php sleek_icon('sun', 'icon icon-sun'); ?>
    </button>
    <?php
    $spCanPublishFloat = false;
    try {
        $spFloatUser = \Widget\User::alloc();
        $spCanPublishFloat = $spFloatUser->hasLogin() && $spFloatUser->pass('administrator', true);
    } catch (Throwable $e) {
        $spCanPublishFloat = false;
    }
    if ($spCanPublishFloat):
    ?>
        <a class="floating-publish" data-sp-publish-open="1" href="<?php echo htmlspecialchars(sleek_publish_url(), ENT_QUOTES, 'UTF-8'); ?>" aria-label="发布动态" title="发布动态">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M4.2 8.8A2.3 2.3 0 0 1 6.5 6.5h1.1l1-1.6a1.1 1.1 0 0 1 .9-.5h5a1.1 1.1 0 0 1 .9.5l1 1.6h1.1a2.3 2.3 0 0 1 2.3 2.3v7.4a2.3 2.3 0 0 1-2.3 2.3h-11a2.3 2.3 0 0 1-2.3-2.3Z"/>
                <path d="M12 9.4v5.2M9.4 12h5.2"/>
            </svg>
        </a>
    <?php endif; ?>
</div>

<?php
$spAutoOpen = !empty($spPublishAutoOpen);
require_once __DIR__ . '/publish-modal.php';
?>

<script src="<?php echo sleek_theme_url('assets/js/avatar.js'); ?>?v=3.5.8"></script>
<script src="<?php echo sleek_theme_url('assets/js/status.js'); ?>?v=3.5.2"></script>
<script src="<?php echo sleek_theme_url('assets/js/main.js'); ?>?v=3.4.185"></script>
<script src="<?php echo sleek_theme_url('assets/js/live-photo.js'); ?>?v=1.0.1"></script>
<script src="<?php echo sleek_theme_url('assets/js/mini-player.js'); ?>?v=1.4.2"></script>
<script src="<?php echo sleek_theme_url('assets/js/mobile-video.js'); ?>?v=1.3.2"></script>
<script src="<?php echo sleek_theme_url('assets/js/mobile-ui.js'); ?>?v=1.0.0"></script>
<script src="<?php echo sleek_theme_url('assets/js/pjax.js'); ?>?v=3.3.95"></script>
<?php $this->footer(); ?>
<script src="<?php echo sleek_theme_url('assets/js/spider-music.js'); ?>?v=3.4.47"></script>
<?php if (sleek_nav_layout() === 'sidebar'): ?>
<script>
window.__carefreeSidebar = <?php echo json_encode(array(
    'qq' => (string) sleek_option('qqNumber', ''),
    'github' => (string) sleek_option('githubUrl', ''),
    'weatherCity' => (string) sleek_option('weatherCity', '遵义'),
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="<?php echo sleek_theme_url('assets/js/sidebar-nav.js'); ?>?v=1.0.18"></script>
<?php endif; ?>
</body>
</html>
