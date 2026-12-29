(function () {
    'use strict';

    var mq = window.matchMedia ? window.matchMedia('(max-width: 768px)') : null;
    var timer = null;
    var lastY = 0;
    var hidden = false;
    var root = document.documentElement;

    function isMobile() {
        return !!(mq && mq.matches);
    }

    function setHidden(on) {
        if (on === hidden) return;
        hidden = on;
        document.body.classList.toggle('mui-scrolling', on);
    }

    function busyWithOverlay() {
        return document.body.classList.contains('nav-open') ||
            document.body.classList.contains('overlay-open') ||
            document.body.classList.contains('lightbox-open') ||
            document.body.classList.contains('status-open') ||
            root.classList.contains('mvf-open');
    }

    function onScroll() {
        if (!isMobile()) {
            setHidden(false);
            return;
        }
        var y = window.pageYOffset || root.scrollTop || 0;
        var dy = y - lastY;
        lastY = y;
        if (Math.abs(dy) < 3 || busyWithOverlay()) return;

        setHidden(true);
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            if (isMobile()) setHidden(false);
        }, 520);
    }

    function reveal() {
        window.clearTimeout(timer);
        lastY = window.pageYOffset || root.scrollTop || 0;
        setHidden(false);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('pageshow', reveal);
    window.addEventListener('resize', function () {
        if (!isMobile()) reveal();
    });
    document.addEventListener('sleek:pjax', reveal);
    if (mq) {
        if (mq.addEventListener) mq.addEventListener('change', reveal);
        else if (mq.addListener) mq.addListener(reveal);
    }
})();