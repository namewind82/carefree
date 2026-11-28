# carefree 主题 · 审查报告

远程站点：`https://www.xinzhai.work`（Typecho，LiteSpeed）
审查时间：2026-11-26
审查范围：`/public_html/usr/themes/carefree` 全目录，共 75 个文件 / 6.35 MB

---

## 一、结论

主题可运行、无语法错误、无致命冗余。本轮清理了 3 类历史残留，其余保持原样。

| 项目 | 状态 |
|---|---|
| PHP 语法 | 20 个文件 `php -l` 全部通过 |
| 页面渲染 | 首页 / 文章页 / 归档页 HTTP 200，卡片、评论、播放器、粒子背景正常 |
| 冗余文件 | 已删除根目录 `main.js`、`style.css` 与 10 个未引用的表情 `.svg` |
| 技术债 | `style.css` 单文件 382 KB、`spider-music.js` 含 6 段追加补丁、字体 4.36 MB |

---

## 二、发现的问题与处理

### 1. 根目录存在两份重复的静态资源（已删除）

| 文件 | 情况 | 处理 |
|---|---|---|
| `main.js`（134 KB） | 与 `assets/js/main.js` **MD5 完全相同**，且 `footer.php:85` 只引用 `assets/js/main.js` | 删除根副本 |
| `style.css`（362 KB） | 与 `assets/css/style.css`（382 KB）内容不同，属**旧版本残留**；`header.php:60` 只引用 `assets/css/style.css` | 删除根副本 |

> 风险提示：Typecho 不会自动加载主题根目录的 `style.css`，这两份纯属历史遗留，删除不影响站点。**已同步核对：服务器上保留原文件，仅本仓库删除。**

### 2. 表情素材存在两代文件（已删除旧代）

`assets/img/reactions/` 原有 20 个 `.png`（3D 渲染版，正在使用）+ 10 个 `.svg`（早期手绘版）。
代码中 `functions.php:1626` 起统一使用 `<key>-v2.png`，`.svg` 已无任何引用 → 删除 10 个 `.svg`。

### 3. `spider-music.js` 由 6 段 IIFE 叠加而成（保留，标记技术债）

历次改动以「追加一段 IIFE」的方式落在这份文件末尾，目前包含：

1. 播放器兜底（回复/点赞相关无关逻辑）
2. 封面光盘同步
3. 列表接管
4. 播放态同步（`is-playing`）
5. 收起态守卫（`hidden` 劫持 + MutationObserver）
6. 光盘点击只展开不播放

它们彼此独立、互不依赖，但可读性差。**建议**：后续合并为单一模块，用 `state` 对象统一管理。本轮不动，避免引入回归。

### 4. `style.css` 单文件 382 KB（保留，标记技术债）

主题把全部样式放在一个文件里，且历史上多次「追加到文件末尾」，存在同类规则覆盖（例如 `.shuo-meta-info .shuo-source` 出现过 3 次不同字号）。
**建议**：拆分为 `base / layout / components / pages / dark`，并用构建步骤合并。当前不拆，因为拆错会直接影响线上。

### 5. 字体 4.36 MB（保留）

`assets/fonts/HarmonyOS_Sans_SC_Regular.woff2` 占整个主题体积的 69%，且只用一个字重。
**建议**：如需减重可做子集化（仅保留 GB2312 常用字），预计能压到 1 MB 内。

### 6. 缓存头写在主题里（保留，说明原因）

`header.php` 顶部有一行：

```php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
```

这是调试期为了避免「改了看不到」加上的。**它会让全站 HTML 不被浏览器缓存**，对性能有负面影响。
**建议**：稳定后可移除，改用资源指纹（`?v=` 已在用）。

---

## 三、目录结构

```
carefree/
├── 404.php  archive.php  comments.php  footer.php  functions.php
├── header.php  inc-heatmap.php  index.php  status.php  post.php  page.php
├── page-about.php  page-albums.php  page-archive.php  page-douban.php
├── page-links.php  page-messages.php  page-photos.php  page-tags.php
├── LICENSE  README.md  screenshot.png
└── assets/
    ├── css/  disc.svg  spider-music.css  style.css
    ├── js/   avatar.js  main.js  particles.js  pjax.js  spider-music.js  status.js
    ├── fonts/ HarmonyOS_Sans_SC_Regular.woff2  LICENSE-HarmonyOS-Sans.txt
    └── img/  reactions/(20 png)  ui/  logo.svg  spider-*.svg  header-default.jpg …
```

---

## 四、安装

1. 将 `carefree/` 放入 `usr/themes/`
2. 后台 → 控制台 → 外观 → 启用 **carefree**
3. 需要以下插件配合（缺一不可，否则部分区块不显示）：
   - `SleekMusic`（音乐播放器）
   - 其余可选插件见主题设置页说明
4. 后台「外观 → 设置外观」可配置：配色、背景特效（粒子）、点赞、导航等

---

## 五、已知限制

- 粒子背景依赖 **WebGL2**，不支持的环境自动降级为纯色背景
- 播放器封面光盘依赖插件 `SleekMusic` 的播放列表 DOM，插件升级若改类名需同步调整
- 深色模式由 `html.dark` 控制，新增样式需同时给出深色分支
