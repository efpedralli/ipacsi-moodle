(function() {
    'use strict';

    function normalizeUrl(url) {
        if (!url) {
            return '';
        }
        return String(url).split('#')[0].trim();
    }

    function getVideoSource(video) {
        var source = video.currentSrc || video.src || '';

        if (!source) {
            var child = video.querySelector('source[src]');
            source = child ? child.getAttribute('src') : '';
        }

        return normalizeUrl(source);
    }

    function getContextIds() {
        var body = document.body || {};
        var courseId = 0;
        var cmid = 0;

        if (window.M && M.cfg && M.cfg.courseId) {
            courseId = parseInt(M.cfg.courseId, 10) || 0;
        }

        if (body.getAttribute) {
            cmid = parseInt(body.getAttribute('data-cmid'), 10) || 0;

            if (!courseId) {
                courseId = parseInt(body.getAttribute('data-courseid'), 10) || 0;
            }
        }

        return {
            courseid: courseId,
            cmid: cmid
        };
    }

    function makeAjaxUrl(action) {
        if (!window.M || !M.cfg || !M.cfg.wwwroot || !M.cfg.sesskey) {
            return '';
        }

        return M.cfg.wwwroot + '/local/videoprogress/ajax.php?action=' + encodeURIComponent(action) +
            '&sesskey=' + encodeURIComponent(M.cfg.sesskey);
    }

    async function post(action, payload) {
        var url = makeAjaxUrl(action);

        if (!url) {
            return {ok: false};
        }

        var response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload || {})
        });

        if (!response.ok) {
            return {ok: false};
        }

        return response.json();
    }

    function canRestore(video, savedTime) {
        if (!savedTime || savedTime <= 5) {
            return false;
        }

        if (!isFinite(video.duration) || video.duration <= 0) {
            return true;
        }

        return savedTime < (video.duration - 2);
    }

    function attach(video, pageUrl, contextIds, sourceUrl) {
        if (!sourceUrl) {
            return false;
        }

        if (video.dataset && video.dataset.videoprogressAttached === '1') {
            return true;
        }

        var lastSentMs = 0;
        var inFlight = false;

        if (video.dataset) {
            video.dataset.videoprogressAttached = '1';
        }

        function payload(completed) {
            return {
                pageurl: pageUrl,
                sourceurl: sourceUrl,
                currenttime: Number(video.currentTime || 0),
                duration: Number(video.duration || 0),
                completed: !!completed,
                courseid: contextIds.courseid || 0,
                cmid: contextIds.cmid || 0
            };
        }

        async function save(completed, force) {
            var now = Date.now();

            if (!force && (now - lastSentMs < 5000)) {
                return;
            }

            if (inFlight) {
                return;
            }

            inFlight = true;

            try {
                await post('save_progress', payload(completed));
                lastSentMs = now;
            } catch (e) {
                // Tracking não deve quebrar o player.
            } finally {
                inFlight = false;
            }
        }

        video.addEventListener('timeupdate', function() {
            save(false, false);
        });

        video.addEventListener('pause', function() {
            save(false, true);
        });

        video.addEventListener('seeked', function() {
            save(false, true);
        });

        video.addEventListener('ended', function() {
            save(true, true);
        });

        window.addEventListener('beforeunload', function() {
            save(false, true);
        });

        return true;
    }

    async function restore(videos, pageUrl) {
        var sources = videos.map(getVideoSource).filter(Boolean);

        if (!sources.length) {
            return;
        }

        var data;

        try {
            data = await post('get_page_progress', {
                pageurl: pageUrl,
                sources: sources
            });
        } catch (e) {
            return;
        }

        if (!data || !data.ok || !data.items) {
            return;
        }

        videos.forEach(function(video) {
            var sourceUrl = getVideoSource(video);

            if (!sourceUrl || !data.items[sourceUrl]) {
                return;
            }

            var saved = Number(data.items[sourceUrl].currenttime || 0);

            var apply = function() {
                if (canRestore(video, saved)) {
                    video.currentTime = saved;
                }
            };

            if (video.readyState >= 1) {
                apply();
            } else {
                video.addEventListener('loadedmetadata', apply, {once: true});
            }
        });
    }

    function isInsideCollapsedSection(video) {
        return !!video.closest('.course-content-item-content.collapse:not(.show), .collapse:not(.show)');
    }

    function preventCollapsedVideoPreload() {
        document.querySelectorAll('video').forEach(function(video) {
            if (!isInsideCollapsedSection(video)) {
                return;
            }

            if (!video.dataset.lazyControlled) {
                video.dataset.lazyControlled = '1';
            }

            video.setAttribute('preload', 'none');

            try {
                video.pause();
            } catch (e) {
                // Ignora.
            }
        });
    }

    function enableVideoLoad(video) {
        if (!video) {
            return;
        }

        video.setAttribute('preload', 'auto');

        try {
            video.load();
        } catch (e) {
            // Ignora erro de load.
        }
    }

    function attachVideoProgress(video, pageUrl, contextIds) {
        var tryAttach = function() {
            var sourceUrl = getVideoSource(video);

            if (!sourceUrl) {
                return;
            }

            restore([video], pageUrl).finally(function() {
                attach(video, pageUrl, contextIds, sourceUrl);
            });

            video.removeEventListener('loadedmetadata', tryAttach);
            video.removeEventListener('canplay', tryAttach);
            video.removeEventListener('play', tryAttach);
        };

        video.addEventListener('loadedmetadata', tryAttach);
        video.addEventListener('canplay', tryAttach);
        video.addEventListener('play', tryAttach);

        tryAttach();
    }

    function loadVideosInSection(section, pageUrl, contextIds) {
        if (!section) {
            return;
        }

        section.querySelectorAll('video').forEach(function(video) {
            enableVideoLoad(video);
            attachVideoProgress(video, pageUrl, contextIds);
        });
    }

    function init() {
        if (!window.M || !M.cfg || !M.cfg.sesskey || !M.cfg.wwwroot) {
            return;
        }

        var pageUrl = normalizeUrl(window.location.origin + window.location.pathname + window.location.search);
        var contextIds = getContextIds();

        preventCollapsedVideoPreload();

        var visibleVideos = Array.prototype.slice.call(document.querySelectorAll('video')).filter(function(video) {
            return !isInsideCollapsedSection(video);
        });

        if (visibleVideos.length) {
            restore(visibleVideos, pageUrl).finally(function() {
                visibleVideos.forEach(function(video) {
                    attachVideoProgress(video, pageUrl, contextIds);
                });
            });
        }

        document.addEventListener('shown.bs.collapse', function(event) {
            loadVideosInSection(event.target, pageUrl, contextIds);
        });

        document.addEventListener('hidden.bs.collapse', function() {
            preventCollapsedVideoPreload();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
