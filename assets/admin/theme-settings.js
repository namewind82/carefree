(function () {
  'use strict';

  var GROUPS = [
    {
      index: '01',
      title: '布局与导航',
      desc: '选择顶部或侧边栏导航，设置侧栏天气城市、页头样式、全站配色与首页筛选',
      fields: ['navLayout', 'weatherCity', 'headerStyle', 'showCatBar', 'themeColor', 'colorMode', 'musicGradient']
    },
    {
      index: '02',
      title: '头像与社交资料',
      desc: '个人头像、评论头像源，以及侧栏顶部的 QQ 与 GitHub 图标链接',
      fields: ['userAvatarUrl', 'avatarUrl', 'gravatarMirror', 'cardAuthorMode', 'qqNumber', 'githubUrl']
    },
    {
      index: '03',
      title: '头部与页脚',
      desc: '封面图、顶部签名、首页摘要长度、建站年份与页脚附加信息',
      fields: ['headerImage', 'headerSignature', 'excerptLength', 'startYear', 'footerText']
    },
    {
      index: '04',
      title: '自定义样式',
      desc: '需要精细微调时追加 CSS，会加载在主题样式之后',
      fields: ['customCss']
    }
  ];
  var WIDE_FIELDS = ['navLayout', 'headerImage', 'themeColor', 'footerText', 'customCss'];

  function enhanceLayoutPicker(option) {
    if (!option) return;
    var select = option.querySelector('select[name="navLayout"]');
    if (!select) return;

    var picker = document.createElement('div');
    picker.className = 'cf-layout-picker';
    picker.innerHTML =
      '<button type="button" class="cf-layout-card" data-layout="top">' +
        '<span class="cf-wire cf-wire-top" aria-hidden="true"></span>' +
        '<span><strong>顶部导航栏</strong><small>经典横向导航，贴合纸墨通栏布局</small></span>' +
      '</button>' +
      '<button type="button" class="cf-layout-card" data-layout="sidebar">' +
        '<span class="cf-wire cf-wire-side" aria-hidden="true"></span>' +
        '<span><strong>侧边栏导航</strong><small>左侧固定侧栏，含资料、歌单与歌词；小屏自动回退顶部</small></span>' +
      '</button>';

    var sync = function () {
      Array.prototype.forEach.call(picker.querySelectorAll('.cf-layout-card'), function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-layout') === select.value);
      });
    };

    picker.addEventListener('click', function (event) {
      var btn = event.target.closest ? event.target.closest('.cf-layout-card') : null;
      if (!btn) return;
      select.value = btn.getAttribute('data-layout');
      sync();
      select.dispatchEvent(new Event('change', { bubbles: true }));
    });
    select.addEventListener('change', sync);

    select.parentNode.insertBefore(picker, select);
    option.classList.add('cf-layout-option');
    select.classList.add('cf-hidden-select');
    sync();
  }

  function init() {
    var navSelect = document.querySelector('select[name="navLayout"]');
    if (!navSelect) return;
    var form = navSelect.closest('form');
    if (!form || form.dataset.cfStyled === '1') return;
    form.dataset.cfStyled = '1';
    form.classList.add('cf-settings');

    var options = Array.prototype.slice.call(form.querySelectorAll('.typecho-option'));
    var map = {};
    options.forEach(function (li) {
      var field = li.querySelector('[name]');
      if (field && field.getAttribute('name')) {
        map[field.getAttribute('name')] = li;
      }
    });
    if (!map.navLayout) return;

    var head = document.createElement('div');
    head.className = 'cf-admin-head';
    head.innerHTML =
      '<div class="cf-admin-mark" aria-hidden="true">斋</div>' +
      '<div><h1>Carefree 主题设置</h1>' +
      '<p>外观与信息已按模块整理。修改后点击底部「保存设置」，刷新前台即可查看效果。</p></div>';

    var groupsWrap = document.createElement('div');
    groupsWrap.className = 'cf-groups';

    form.insertBefore(groupsWrap, form.firstChild);
    form.insertBefore(head, groupsWrap);

    GROUPS.forEach(function (group) {
      var section = document.createElement('section');
      section.className = 'cf-group';
      var groupHead = document.createElement('div');
      groupHead.className = 'cf-group-head';
      groupHead.innerHTML =
        '<span class="cf-group-index" aria-hidden="true">' + group.index + '</span>' +
        '<div><h2>' + group.title + '</h2><p>' + group.desc + '</p></div>';
      var fieldsBox = document.createElement('div');
      fieldsBox.className = 'cf-fields';

      group.fields.forEach(function (name) {
        var li = map[name];
        if (!li) return;
        if (WIDE_FIELDS.indexOf(name) !== -1) li.classList.add('cf-wide');
        fieldsBox.appendChild(li);
        delete map[name];
      });

      if (fieldsBox.children.length) {
        section.appendChild(groupHead);
        section.appendChild(fieldsBox);
        groupsWrap.appendChild(section);
      }
    });

    var leftovers = Object.keys(map).map(function (key) { return map[key]; });
    if (leftovers.length) {
      var sec = document.createElement('section');
      sec.className = 'cf-group';
      sec.innerHTML = '<div class="cf-group-head"><span class="cf-group-index">··</span><div><h2>其他设置</h2><p>其他未归类的主题选项</p></div></div>';
      var box = document.createElement('div');
      box.className = 'cf-fields';
      leftovers.forEach(function (li) { box.appendChild(li); });
      sec.appendChild(box);
      groupsWrap.appendChild(sec);
    }

    /* 清理移动后变空的原生列表容器 */
    Array.prototype.slice.call(form.querySelectorAll('ul')).forEach(function (ul) {
      if (!ul.querySelector('.typecho-option') && !ul.children.length) ul.remove();
    });

    enhanceLayoutPicker(map.navLayout || document.getElementById('typecho-option-item-navLayout-1') || navSelect.closest('.typecho-option'));

    var submit = form.querySelector('.submit') || form.querySelector('button[type="submit"]');
    if (submit) {
      var submitWrap = submit.classList && submit.classList.contains('submit') ? submit : submit.closest('.submit') || submit.parentNode;
      if (submitWrap && submitWrap.classList) submitWrap.classList.add('cf-submit-row');
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
