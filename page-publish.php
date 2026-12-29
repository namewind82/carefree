<?php
/**
 * 前台发布页入口
 *
 * 博主访问时回到首页并唤起全站发布弹窗；游客显示登录提示。
 *
 * @package custom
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

if ($spCanPublish) {
    $spHome = rtrim((string) \Widget\Options::alloc()->siteUrl, '/') . '/#sp-publish';
    header('Location: ' . $spHome, true, 302);
    exit;
}

$this->need('header.php');
?>
<div class="sp-page">
    <div class="sp-login-card">
        <div class="sp-login-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
        </div>
        <h1>仅博主可发布</h1>
        <p>登录管理员账号后，即可发布文章、图片和视频。</p>
        <a class="sp-login-btn" href="<?php echo htmlspecialchars($this->options->loginUrl, ENT_QUOTES, 'UTF-8'); ?>">前往登录</a>
    </div>
</div>
<style>
.sp-page{width:min(100% - 28px,420px);margin:42px auto}
.sp-login-card{text-align:center;padding:44px 26px;background:var(--card,#fff);border:1px solid var(--line,#eee9df);border-radius:20px;box-shadow:var(--shadow,0 12px 36px rgba(38,32,24,.08))}
.sp-login-icon{width:58px;height:58px;border-radius:18px;display:grid;place-items:center;margin:0 auto 16px;background:#f1ede4;color:var(--text-2,#8a8378)}
.sp-login-icon svg{width:28px;height:28px}
.sp-login-card h1{margin:0 0 8px;font-size:20px;color:var(--text,#26221c)}
.sp-login-card p{margin:0 auto 22px;max-width:320px;color:var(--text-2,#8a8378);font-size:14px;line-height:1.75}
.sp-login-btn{display:inline-flex;min-height:42px;align-items:center;justify-content:center;padding:0 24px;border-radius:12px;background:#3d6b63;color:#fff;text-decoration:none;font-size:14px;font-weight:650}
html.dark .sp-login-icon{background:rgba(255,255,255,.08)}
</style>
<?php $this->need('footer.php'); ?>
