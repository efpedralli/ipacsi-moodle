(function() {
    'use strict';

    var SKIP_SECONDS = 10;
    var MAX_ATTEMPTS = 50;
    var RETRY_MS = 200;
    var pending = [];
    var timer = null;

    function isEmbed(el) {
        var sources = [];
        var video;
        var nodes;
        var i;

        sources.push(el.getAttribute('data-setup-lazy') || '');
        video = el.querySelector('video');
        if (video) {
            sources.push(video.getAttribute('data-setup-lazy') || '');
            sources.push(video.currentSrc || '');
            sources.push(video.getAttribute('src') || '');
            nodes = video.querySelectorAll('source[src]');
            for (i = 0; i < nodes.length; i++) {
                sources.push(nodes[i].getAttribute('src') || '');
            }
        }

        return /youtube|youtu\.be|y2u\.be|vimeo/i.test(sources.join(' '));
    }

    function child(component, name) {
        if (!component || typeof component.getChild !== 'function') {
            return null;
        }
        return component.getChild(name) || component.getChild(name.toLowerCase()) || null;
    }

    function enableButton(bar, name, className, labelKey) {
        var button = child(bar, name);
        var label;

        if (!button || !button.el()) {
            return false;
        }

        button.skipTime = SKIP_SECONDS;
        button.el().classList.add(className);
        button.show();

        if (typeof button.localize === 'function' && typeof button.controlText === 'function') {
            label = button.localize(labelKey, [SKIP_SECONDS]);
            button.controlText(label);
        }

        return true;
    }

    function mark(el, value) {
        if (el.dataset) {
            el.dataset.ipacsiSkip = value;
        }
    }

    function tryArm(entry) {
        var el = entry.el;
        var player;
        var bar;
        var video;

        if (!el || !el.isConnected) {
            return 'drop';
        }

        if (el.dataset && el.dataset.ipacsiSkip) {
            return 'done';
        }

        if (isEmbed(el)) {
            mark(el, 'embed');
            return 'done';
        }

        if (el.querySelector('audio') && !el.querySelector('video')) {
            mark(el, 'audio');
            return 'done';
        }

        video = el.querySelector('video');
        player = el.player;
        if (!video || !player) {
            return 'wait';
        }

        bar = child(player, 'ControlBar');
        if (!bar) {
            return 'wait';
        }

        if (!enableButton(bar, 'SkipBackward', 'vjs-skip-backward-10', 'Skip backward {1} seconds')) {
            return 'wait';
        }
        if (!enableButton(bar, 'SkipForward', 'vjs-skip-forward-10', 'Skip forward {1} seconds')) {
            return 'wait';
        }

        mark(el, '1');
        return 'done';
    }

    function flush() {
        var still = [];
        var i;
        var result;

        for (i = 0; i < pending.length; i++) {
            pending[i].attempts += 1;
            result = tryArm(pending[i]);
            if (result === 'wait' && pending[i].attempts < MAX_ATTEMPTS) {
                still.push(pending[i]);
            }
        }

        pending = still;
        if (!pending.length && timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    function schedule() {
        if (timer) {
            return;
        }
        timer = setInterval(flush, RETRY_MS);
        flush();
    }

    function watch(el) {
        var i;

        if (!el || !el.classList || !el.classList.contains('video-js')) {
            return;
        }

        if (el.dataset && el.dataset.ipacsiSkip) {
            return;
        }

        for (i = 0; i < pending.length; i++) {
            if (pending[i].el === el) {
                return;
            }
        }

        pending.push({el: el, attempts: 0});
        schedule();
    }

    function scan(root) {
        var players;
        var i;

        if (!root || root.nodeType !== 1) {
            return;
        }

        if (root.matches && root.matches('.video-js')) {
            watch(root);
        }

        if (!root.querySelectorAll) {
            return;
        }

        players = root.querySelectorAll('.video-js');
        for (i = 0; i < players.length; i++) {
            watch(players[i]);
        }
    }

    function boot() {
        var observer;

        scan(document.body || document.documentElement);

        observer = new MutationObserver(function(mutations) {
            var i;
            var j;
            var nodes;

            for (i = 0; i < mutations.length; i++) {
                nodes = mutations[i].addedNodes;
                for (j = 0; j < nodes.length; j++) {
                    scan(nodes[j]);
                }
            }
        });

        observer.observe(document.documentElement, {childList: true, subtree: true});
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
