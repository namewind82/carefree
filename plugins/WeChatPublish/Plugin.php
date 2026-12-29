<?php
/**
 * 微信发布：在微信公众号聊天窗口发内容自动发到 Typecho，并支持同步公众号草稿。
 *
 * @package WeChatPublish
 * @author 心斋
 * @version 1.0.0
 * @link https://www.xinzhai.work/
 */

namespace TypechoPlugin\WeChatPublish;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Radio;
use Typecho\Widget\Helper\Form\Element\Select;
use Typecho\Widget\Helper\Form\Element\Text;
use Utils\Helper;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

require_once __DIR__ . '/lib.php';

class Plugin implements PluginInterface
{
    public static function activate()
    {
        // 先移除同文件旧面板，避免重复启用/升级时在「管理」菜单里留下多个「微信发布」。
        Helper::removePanel(3, 'WeChatPublish/admin.php');
        Helper::addPanel(3, 'WeChatPublish/admin.php', _t('微信发布'), _t('通过微信公众号发布和同步文章'), 'administrator');
        \Typecho\Plugin::factory('Widget\Contents\Post\Edit')->finishPublish = __CLASS__ . '::adminFinishPublish';
        \Typecho\Plugin::factory('Widget\Contents\Post\Edit')->finishSave = __CLASS__ . '::adminFinishSave';
        \Wxp::dataDir();
        return _t('微信发布已启用。请进入「管理 → 微信发布」查看回调地址和绑定码，并在插件设置中填写公众号 AppID/AppSecret。');
    }

    public static function deactivate()
    {
        Helper::removePanel(3, 'WeChatPublish/admin.php');
        return _t('微信发布已停用，已发布文章不受影响。');
    }

    public static function adminFinishPublish($contents, $edit)
    {
        self::processAdminWechatContent($contents, $edit);
    }

    public static function adminFinishSave($contents, $edit)
    {
        self::processAdminWechatContent($contents, $edit);
    }

    protected static function processAdminWechatContent($contents, $edit)
    {
        if (!is_array($contents) || empty($contents['text'])) {
            return;
        }
        $text = (string) $contents['text'];
        if (strpos($text, 'mp.weixin.qq.com/s') === false) {
            return;
        }
        if (!class_exists('\Wxp')) {
            require_once __DIR__ . '/lib.php';
        }
        try {
            $res = \Wxp::transformWechatUrls($text);
            if (empty($res['changed'])) {
                return;
            }
            $cid = isset($edit->cid) ? (int) $edit->cid : 0;
            if ($cid < 1) {
                return;
            }
            $rows = array('text' => (string) $res['content']);
            $title = isset($contents['title']) ? trim((string) $contents['title']) : '';
            if (!empty($res['first']) && (!empty($res['only_url']) || $title === '' || $title === '未命名文档' || preg_match('#^https?://#i', $title))) {
                $rows['title'] = (string) $res['first']['title'];
            }
            $db = \Typecho\Db::get();
            $db->query($db->update('table.contents')->rows($rows)->where('cid = ?', $cid));
        } catch (\Throwable $e) {
            \Wxp::log('admin wechat card transform failed', array('error' => $e->getMessage()));
        }
    }

    public static function config(Form $form)
    {
        $cfg = \Wxp::config();
        $tokenDefault = $cfg['token'] !== '' ? $cfg['token'] : \Wxp::generateToken();

        $appId = new Text(
            'appId',
            null,
            $cfg['appId'],
            _t('公众号 AppID'),
            _t('微信公众号后台 → 设置与开发 → 基本配置中的开发者 ID（AppID）。')
        );
        $form->addInput($appId);

        $appSecret = new Text(
            'appSecret',
            null,
            $cfg['appSecret'],
            _t('公众号 AppSecret'),
            _t('公众号后台生成/重置的开发者密码（AppSecret），只保存在本站数据库，请勿泄露。')
        );
        $form->addInput($appSecret);

        $token = new Text(
            'token',
            null,
            $tokenDefault,
            _t('服务器配置 Token'),
            _t('填写到公众号后台「服务器配置 → Token」，必须与这里的值完全一致（3–32 位英文或数字）。')
        );
        $form->addInput($token);

        $aes = new Text(
            'encodingAesKey',
            null,
            $cfg['encodingAesKey'],
            _t('EncodingAESKey（可选）'),
            _t('公众号后台使用「明文模式」时留空；使用「安全模式/兼容模式」时填写公众号后台生成的 43 位 EncodingAESKey。')
        );
        $form->addInput($aes);

        $catOptions = array('0' => _t('不分类'));
        $userOptions = array();
        try {
            $db = \Typecho\Db::get();
            $cats = $db->fetchAll($db->select('mid', 'name', 'parent')->from('table.metas')->where('type = ?', 'category')->order('mid', \Typecho\Db::SORT_ASC));
            foreach ($cats as $c) {
                $catOptions[(string) $c['mid']] = $c['name'] . ' (#' . $c['mid'] . ')';
            }
            $users = $db->fetchAll($db->select('uid', 'name')->from('table.users')->order('uid', \Typecho\Db::SORT_ASC));
            foreach ($users as $u) {
                $userOptions[(string) $u['uid']] = $u['name'] . ' (#' . $u['uid'] . ')';
            }
        } catch (\Throwable $e) {
            // 使用空列表兜底
        }
        if (empty($userOptions)) {
            $userOptions = array('1' => 'admin (#1)');
        }

        $category = new Select(
            'categoryId',
            $catOptions,
            (string) $cfg['categoryId'],
            _t('默认分类'),
            _t('微信发布的文章自动归入此分类。')
        );
        $form->addInput($category);

        $author = new Select(
            'authorId',
            $userOptions,
            (string) $cfg['authorId'],
            _t('文章作者'),
            _t('微信发布的文章使用此管理员账号作为作者。')
        );
        $form->addInput($author);

        $comments = new Radio(
            'allowComments',
            array('1' => _t('允许评论'), '0' => _t('禁止评论')),
            $cfg['allowComments'],
            _t('评论开关'),
            _t('微信发布的文章是否允许读者评论。')
        );
        $form->addInput($comments);
    }

    public static function personalConfig(Form $form)
    {
    }
}