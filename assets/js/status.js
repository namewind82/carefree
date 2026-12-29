/*!
 * Carefree status dialog
 * The "设个状态" sheet, including the squishy mood picker.
 */
(function () {
    'use strict';

    var modal = document.getElementById('status-modal');

    if (!modal) {
        return;
    }

    var statusUrl = modal.getAttribute('data-status-url') || '';
    var statusToken = modal.getAttribute('data-status-token') || '';
    var grid = modal.querySelector('.status-grid');
    var form = modal.querySelector('[data-status-form]');
    var input = form ? form.querySelector('input[name="statusText"]') : null;
    var error = modal.querySelector('[data-status-error]');
    var closeButtons = modal.querySelectorAll('[data-status-close]');
    var clearButton = modal.querySelector('[data-status-clear]');
    var openButton = document.querySelector('[data-status-open]');
    var moodRoot = modal.querySelector('[data-status-mood]');
    var moodCanvas = modal.querySelector('[data-status-mood-canvas]');
    var moodRail = modal.querySelector('[data-status-mood-rail]');
    var moodName = modal.querySelector('[data-status-mood-name]');
    var currentIcon = (moodRoot ? moodRoot.getAttribute('data-status-current-icon') : '') || modal.getAttribute('data-status-current-icon') || '';
    var currentText = (moodRoot ? moodRoot.getAttribute('data-status-current-text') : '') || modal.getAttribute('data-status-current-text') || '';
    var hasAvatar = !!(window.CarefreeAvatar && moodCanvas && moodRail);
    var allOptions = [];
    var moodKeys = [];
    var moodLabels = {};
    var stage = null;
    var railReady = false;
    var setWidth = 0;
    var baseMood = 'calm';
    var baseName = '平静';
    var previewKey = '';
    var normalizing = false;
    var programmaticUntil = 0;
    var scrollPreviewTimer = 0;
    var lastFocus = null;

    function setError(message) {
        if (error) {
            error.textContent = message || '';
        }
    }

    function iconHtml(icon) {
        var source = grid
            ? grid.querySelector('[data-status-icon="' + String(icon).replace(/"/g, '') + '"] .status-option-icon')
            : null;

        if (!source) {
            return '';
        }

        var clone = source.cloneNode(true);
        Array.prototype.forEach.call(clone.querySelectorAll('canvas'), function (canvas) {
            canvas.remove();
        });

        return clone.innerHTML;
    }

    function fallbackIcon(icon) {
        if (String(icon).indexOf('mood-') === 0) {
            return iconHtml('smile');
        }

        return iconHtml(icon || 'leaf') || iconHtml('leaf');
    }

    function moodLabel(key) {
        return moodLabels[key] || (window.CarefreeAvatar ? CarefreeAvatar.moodLabel(key) : '平静');
    }

    function isMoodIcon(icon) {
        return String(icon || '').indexOf('mood-') === 0;
    }

    function moodKeyFromIcon(icon) {
        if (isMoodIcon(icon)) {
            return String(icon).slice(5);
        }

        return window.CarefreeAvatar ? CarefreeAvatar.moodFromIcon(icon) : 'calm';
    }

    /* ------------------------------------------------------------------ *
     * Header pill
     * ------------------------------------------------------------------ */

    function updateStatusLabel(icon, text) {
        var buttons = document.querySelectorAll('[data-status-open]');
        var fallback = fallbackIcon(icon || 'leaf');

        Array.prototype.forEach.call(buttons, function (button) {
            button.classList.toggle('is-empty', !text);
            button.innerHTML = '';

            if (text) {
                var iconNode = document.createElement('span');
                iconNode.className = 'hero-status-icon';
                iconNode.setAttribute('data-status-avatar', '');
                iconNode.setAttribute('data-status-icon', icon || 'leaf');
                iconNode.innerHTML = fallback;

                var textNode = document.createElement('span');
                textNode.className = 'hero-status-text';
                textNode.textContent = text;

                var caret = document.createElement('span');
                caret.className = 'hero-status-caret';
                caret.setAttribute('aria-hidden', 'true');
                caret.textContent = '⌄';

                button.appendChild(iconNode);
                button.appendChild(textNode);
                button.appendChild(caret);

                if (window.CarefreeAvatar) {
                    CarefreeAvatar.attach(iconNode);
                }
            } else {
                var plus = document.createElement('span');
                plus.className = 'hero-status-plus';
                plus.textContent = '+';

                var label = document.createElement('span');
                label.textContent = '状态';

                button.appendChild(plus);
                button.appendChild(label);
            }
        });

        if (input) {
            input.value = text || '';
        }
    }

    /* ------------------------------------------------------------------ *
     * Active states
     * ------------------------------------------------------------------ */

    function markGridActive(icon, text) {
        if (!grid) {
            return;
        }

        Array.prototype.forEach.call(grid.querySelectorAll('.status-option'), function (option) {
            option.classList.toggle(
                'is-active',
                option.getAttribute('data-status-icon') === icon &&
                option.getAttribute('data-status-text') === text
            );
        });
    }

    function paintMoodKey(key) {
        var i;

        for (i = 0; i < allOptions.length; i += 1) {
            var option = allOptions[i];
            var on = option.getAttribute('data-mood') === key;

            option.classList.toggle('is-active', on);
            option.setAttribute('aria-selected', on ? 'true' : 'false');
        }

        if (moodRail) {
            if (key) {
                moodRail.setAttribute('aria-activedescendant', 'status-mood-' + key);
            } else {
                moodRail.removeAttribute('aria-activedescendant');
            }
        }
    }

    function paintBaseMood() {
        paintMoodKey(moodKeyFromIcon(currentIcon));
    }

    /* ------------------------------------------------------------------ *
     * Mood stage and rail
     * ------------------------------------------------------------------ */

    function buildRail() {
        if (!hasAvatar || railReady) {
            return;
        }

        var originals = Array.prototype.slice.call(moodRail.querySelectorAll('.status-mood-option'));
        var copy;
        var i;

        originals.forEach(function (option) {
            var key = option.getAttribute('data-mood') || 'calm';
            var text = option.getAttribute('data-status-text') || '';
            moodKeys.push(key);
            moodLabels[key] = text || (window.CarefreeAvatar ? CarefreeAvatar.moodLabel(key) : key);
        });

        for (copy = 0; copy < 2; copy += 1) {
            originals.forEach(function (option) {
                var clone = option.cloneNode(true);

                clone.removeAttribute('id');
                clone.setAttribute('aria-hidden', 'true');
                clone.setAttribute('tabindex', '-1');
                clone.setAttribute('aria-selected', 'false');
                moodRail.appendChild(clone);
            });
        }

        allOptions = Array.prototype.slice.call(moodRail.querySelectorAll('.status-mood-option'));

        stage = CarefreeAvatar.create(moodCanvas, {
            mood: baseMood,
            followPointer: true,
            seed: 0.37
        });

        allOptions.forEach(function (option) {
            var thumb = option.querySelector('canvas');
            var key = option.getAttribute('data-mood') || 'calm';
            var index = moodKeys.indexOf(key);

            if (thumb) {
                CarefreeAvatar.create(thumb, {
                    mood: key,
                    size: 42,
                    seed: 0.18 + (index < 0 ? 0 : index) * 0.077
                });
            }
        });

        railReady = true;
    }

    function measureRail() {
        if (!allOptions.length) {
            return;
        }

        var first = allOptions[0];
        var copyStart = allOptions[moodKeys.length] || null;

        if (copyStart) {
            setWidth = copyStart.getBoundingClientRect().left - first.getBoundingClientRect().left;
        }
    }

    function nearestOption(key) {
        var railRect = moodRail.getBoundingClientRect();
        var centre = railRect.left + railRect.width / 2;
        var best = null;
        var bestDistance = Infinity;
        var i;

        for (i = 0; i < allOptions.length; i += 1) {
            var option = allOptions[i];

            if (option.getAttribute('data-mood') !== key) {
                continue;
            }

            var rect = option.getBoundingClientRect();
            var distance = Math.abs(rect.left + rect.width / 2 - centre);

            if (distance < bestDistance) {
                best = option;
                bestDistance = distance;
            }
        }

        return best;
    }

    function nearestCentreOption() {
        var railRect = moodRail.getBoundingClientRect();
        var centre = railRect.left + railRect.width / 2;
        var best = null;
        var bestDistance = Infinity;
        var i;

        for (i = 0; i < allOptions.length; i += 1) {
            var rect = allOptions[i].getBoundingClientRect();
            var distance = Math.abs(rect.left + rect.width / 2 - centre);

            if (distance < bestDistance) {
                best = allOptions[i];
                bestDistance = distance;
            }
        }

        return best;
    }

    function centreOn(key, smooth) {
        var option = nearestOption(key);

        if (!option) {
            return;
        }

        var railRect = moodRail.getBoundingClientRect();
        var optionRect = option.getBoundingClientRect();
        var delta = (optionRect.left + optionRect.width / 2) - (railRect.left + railRect.width / 2);
        var behavior = smooth && !CarefreeAvatar.isReduced() ? 'smooth' : 'auto';

        if (behavior === 'smooth') {
            programmaticUntil = Date.now() + 420;
        }

        moodRail.scrollTo({
            left: moodRail.scrollLeft + delta,
            behavior: behavior
        });
    }

    function normalizeRail() {
        if (!setWidth || normalizing) {
            return;
        }

        normalizing = true;

        if (moodRail.scrollLeft < setWidth * 0.5) {
            moodRail.scrollLeft += setWidth;
        } else if (moodRail.scrollLeft > setWidth * 1.5) {
            moodRail.scrollLeft -= setWidth;
        }

        window.requestAnimationFrame(function () {
            normalizing = false;
        });
    }

    function applyPreview(key) {
        var label = moodLabel(key);

        previewKey = key;

        if (stage) {
            stage.setMood(key);
        }

        if (moodName) {
            moodName.textContent = label;
        }

        paintMoodKey(key);

        if (CarefreeAvatar.isReduced()) {
            CarefreeAvatar.refresh();
        }
    }

    function restoreBase() {
        if (!hasAvatar) {
            return;
        }

        previewKey = baseMood;
        applyBaseState();
    }

    function applyBaseState() {
        if (stage) {
            stage.setMood(baseMood);
        }

        if (moodName) {
            moodName.textContent = baseName;
        }

        paintBaseMood();
    }

    function setBaseFromCurrent() {
        baseMood = moodKeyFromIcon(currentIcon);
        baseName = moodLabel(baseMood);
        previewKey = baseMood;
        applyBaseState();
    }

    /* ------------------------------------------------------------------ *
     * Save
     * ------------------------------------------------------------------ */

    function save(icon, text) {
        if (!statusUrl) {
            setError('保存地址无效');
            return;
        }

        setError('');
        modal.classList.add('is-saving');

        var data = new FormData();
        data.append('icon', icon || '');
        data.append('text', text || '');
        data.append('token', statusToken);

        fetch(statusUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: data
        }).then(function (response) {
            return response.json().then(function (json) {
                if (!response.ok || !json.ok) {
                    throw new Error(json.error || '保存失败');
                }

                return json;
            });
        }).then(function (json) {
            var status = json.status || {};

            currentIcon = status.icon || '';
            currentText = status.text || '';
            baseMood = moodKeyFromIcon(currentIcon);
            baseName = moodLabel(baseMood);

            updateStatusLabel(currentIcon, currentText);
            markGridActive(currentIcon, currentText);
            paintBaseMood();
            modal.classList.remove('is-saving');
            close();
        }).catch(function (err) {
            modal.classList.remove('is-saving');
            setError(err.message || '保存失败');
        });
    }

    /* ------------------------------------------------------------------ *
     * Open / close
     * ------------------------------------------------------------------ */

    function close() {
        modal.hidden = true;
        document.body.classList.remove('status-open');
        document.body.style.paddingRight = '';
        setError('');

        if (lastFocus && typeof lastFocus.focus === 'function') {
            try {
                lastFocus.focus({ preventScroll: true });
            } catch (e) {
                lastFocus.focus();
            }
        }

        lastFocus = null;
    }

    function open() {
        var scrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth);

        lastFocus = document.activeElement;
        document.body.style.paddingRight = scrollbarWidth > 0 ? scrollbarWidth + 'px' : '';
        modal.hidden = false;
        document.body.classList.add('status-open');
        setError('');

        var dialog = modal.querySelector('.status-dialog');

        if (dialog) {
            dialog.scrollTop = 0;
        }

        buildRail();
        setBaseFromCurrent();

        window.requestAnimationFrame(function () {
            if (hasAvatar) {
                measureRail();

                if (setWidth) {
                    moodRail.scrollLeft = setWidth;
                }

                centreOn(baseMood, false);
            }

            if (window.CarefreeAvatar) {
                CarefreeAvatar.attachAll(modal);
                CarefreeAvatar.refresh();
            }

            var focusTarget = hasAvatar ? moodRail : modal.querySelector('.status-option');

            if (focusTarget) {
                setTimeout(function () {
                    try {
                        focusTarget.focus({ preventScroll: true });
                    } catch (e) {
                        focusTarget.focus();
                    }

                    if (focusTarget === input) {
                        input.select();
                    }
                }, 40);
            }
        });
    }

    /* ------------------------------------------------------------------ *
     * Events
     * ------------------------------------------------------------------ */

    Array.prototype.forEach.call(closeButtons, function (button) {
        button.addEventListener('click', close);
    });

    if (openButton) {
        openButton.addEventListener('click', open);
    }

    if (grid) {
        grid.addEventListener('click', function (event) {
            var option = event.target.closest('.status-option');

            if (!option) {
                return;
            }

            save(
                option.getAttribute('data-status-icon') || '',
                option.getAttribute('data-status-text') || ''
            );
        });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            var text = input ? input.value.trim() : '';

            event.preventDefault();

            if (text === '') {
                setError('请输入状态内容');
                return;
            }

            save(isMoodIcon(currentIcon) ? currentIcon : 'pencil', text);
        });
    }

    if (clearButton) {
        clearButton.addEventListener('click', function () {
            save('', '');
        });
    }

    if (hasAvatar) {
        moodRail.addEventListener('click', function (event) {
            var option = event.target.closest('.status-mood-option');

            if (!option) {
                return;
            }

            save(
                option.getAttribute('data-status-icon') || 'mood-calm',
                option.getAttribute('data-status-text') || '平静'
            );
        });

        moodRail.addEventListener('mouseover', function (event) {
            var option = event.target.closest('.status-mood-option');

            if (option) {
                applyPreview(option.getAttribute('data-mood') || 'calm');
            }
        });

        moodRail.addEventListener('mouseleave', function () {
            restoreBase();
        });

        moodRail.addEventListener('focus', function () {
            if (!previewKey) {
                applyPreview(baseMood);
            }
        });

        moodRail.addEventListener('focusout', function (event) {
            if (!moodRail.contains(event.relatedTarget)) {
                restoreBase();
            }
        });

        moodRail.addEventListener('keydown', function (event) {
            var key = previewKey || baseMood;
            var index = moodKeys.indexOf(key);
            var next = index;
            var handled = true;

            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                next = (index + 1 + moodKeys.length) % moodKeys.length;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                next = (index - 1 + moodKeys.length) % moodKeys.length;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = moodKeys.length - 1;
            } else if (event.key === 'Enter' || event.key === ' ') {
                save('mood-' + key, moodLabel(key));
            } else {
                handled = false;
            }

            if (!handled) {
                return;
            }

            event.preventDefault();

            if (next === index && event.key !== 'Home' && event.key !== 'End') {
                return;
            }

            var nextKey = moodKeys[next];

            applyPreview(nextKey);
            centreOn(nextKey, true);
        });

        moodRail.addEventListener('wheel', function (event) {
            if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) {
                return;
            }

            event.preventDefault();
            moodRail.scrollLeft += event.deltaY;
        }, { passive: false });

        moodRail.addEventListener('scroll', function () {
            if (!railReady) {
                return;
            }

            normalizeRail();

            if (Date.now() < programmaticUntil) {
                return;
            }

            window.clearTimeout(scrollPreviewTimer);
            scrollPreviewTimer = window.setTimeout(function () {
                var option = nearestCentreOption();

                if (option) {
                    applyPreview(option.getAttribute('data-mood') || 'calm');
                }
            }, 90);
        }, { passive: true });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            close();
        }
    });

    window.addEventListener('resize', function () {
        if (!modal.hidden && railReady) {
            measureRail();
        }
    });
}());
