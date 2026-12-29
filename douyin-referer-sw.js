/* 抖音视频跨域请求去 Referer：避免防盗链 403，视频仍直连 CDN，不走站内代理。
 * 本地音乐的电脑端兼容处理在 SleekMusic 插件中完成：桌面 Chromium 会直接请求
 * /music-stream.php（PHP 流式输出、支持 Range），不再由本 Service Worker 处理。 */
(function () {
    'use strict';

    var VIDEO_HOST = /(?:^|\.)douyinvod\.com$/i;

    self.addEventListener('install', function () {
        self.skipWaiting();
    });

    self.addEventListener('activate', function (event) {
        event.waitUntil(self.clients.claim());
    });

    self.addEventListener('fetch', function (event) {
        var req = event.request;
        var url;

        try {
            url = new URL(req.url);
        } catch (e) {
            return;
        }

        if (!VIDEO_HOST.test(url.hostname)) {
            return;
        }

        var fresh;

        try {
            fresh = new Request(req, {
                referrer: '',
                referrerPolicy: 'no-referrer'
            });
        } catch (e) {
            try {
                fresh = new Request(req.url, {
                    method: req.method,
                    headers: req.headers,
                    mode: req.mode,
                    credentials: req.credentials,
                    cache: req.cache,
                    redirect: req.redirect,
                    referrer: '',
                    referrerPolicy: 'no-referrer'
                });
            } catch (e2) {
                return;
            }
        }

        event.respondWith(fetch(fresh));
    });
})();
