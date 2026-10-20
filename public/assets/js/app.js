/* =====================================================================
   Douyin Downloader — frontend behavior
   ===================================================================== */
(function () {
    'use strict';

    const THEME_KEY = 'dd-theme';

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        const icon = document.querySelector('#theme-toggle i');
        if (icon) icon.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
    }

    function initTheme() {
        const saved = localStorage.getItem(THEME_KEY);
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        applyTheme(saved || (prefersDark ? 'dark' : 'light'));
    }

    function bindThemeToggle() {
        const btn = document.getElementById('theme-toggle');
        if (!btn) return;
        btn.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            localStorage.setItem(THEME_KEY, next);
            applyTheme(next);
        });
    }

    function bindPaste() {
        const btn = document.getElementById('btn-paste');
        const input = document.getElementById('url-input');
        if (!btn || !input) return;

        btn.addEventListener('click', async function () {
            try {
                const text = await navigator.clipboard.readText();
                if (text) { input.value = text.trim(); input.focus(); }
            } catch (err) {
                showToast('Please paste your Douyin link manually.');
                input.focus();
            }
        });
    }

    function bindClear() {
        const btn = document.getElementById('btn-clear');
        const input = document.getElementById('url-input');
        const result = document.getElementById('result-area');
        if (!btn || !input) return;

        btn.addEventListener('click', function () {
            input.value = '';
            input.focus();
            if (result) {
                result.classList.remove('visible');
                const body = result.querySelector('.result-body');
                if (body) body.innerHTML = '';
            }
        });
    }

    function bindForm() {
        const form = document.getElementById('downloader-form');
        if (!form) return;

        const input      = document.getElementById('url-input');
        const submitBtn  = form.querySelector('button[type="submit"]');
        const resultArea = document.getElementById('result-area');
        const resultBody = resultArea ? resultArea.querySelector('.result-body') : null;

        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const url = (input && input.value ? input.value : '').trim();
            if (!url) {
                showToast('Please paste a Douyin link first.');
                if (input) input.focus();
                return;
            }

            if (resultArea) resultArea.classList.add('visible');
            if (resultBody) resultBody.innerHTML = renderLoading('Checking your link…');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalHtml = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-inline"></span> Processing…';
            }

            try {
                const response = await fetch('/resolve', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrf(),
                    },
                    body: JSON.stringify({ url }),
                });

                const data = await response.json();

                if (!data.ok) {
                    if (resultBody) resultBody.innerHTML = renderError(data.message || 'Something went wrong.', data.code || '');
                    return;
                }

                if (resultBody) resultBody.innerHTML = renderResult(data);

            } catch (err) {
                if (resultBody) resultBody.innerHTML = renderError('Network error. Please check your connection and try again.', 'NETWORK');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    if (submitBtn.dataset.originalHtml) {
                        submitBtn.innerHTML = submitBtn.dataset.originalHtml;
                    }
                }
            }
        });

        document.addEventListener('click', function (e) {
            const retry = e.target.closest('.retry-btn');
            if (retry) {
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        });
    }

    function renderLoading(text) {
        return '<div class="result-loading">' +
                   '<span class="spinner"></span>' +
                   '<p>' + escapeHtml(text) + '</p>' +
               '</div>';
    }

    function renderError(message, code) {
        return '<div class="result-error">' +
                   '<div class="error-icon"><i class="bi bi-exclamation-triangle"></i></div>' +
                   '<h3>We couldn\'t resolve that link</h3>' +
                   '<p>' + escapeHtml(message) + '</p>' +
                   (code ? '<p class="error-code">Error code: ' + escapeHtml(code) + '</p>' : '') +
                   '<button type="button" class="btn btn-primary retry-btn">' +
                       '<i class="bi bi-arrow-clockwise"></i> Try again' +
                   '</button>' +
               '</div>';
    }

    function renderResult(data) {
        const v = data.video;

        const thumb = v.thumbnail
            ? '<img class="result-thumb" src="' + escapeHtml(v.thumbnail) + '" alt="" loading="lazy" referrerpolicy="no-referrer">'
            : '<div class="result-thumb result-thumb-empty"><i class="bi bi-film"></i></div>';

        const title  = v.title  ? escapeHtml(v.title)  : 'Untitled video';
        const author = v.author ? escapeHtml(v.author) : 'Unknown author';

        const metaBits = [];
        if (v.duration) metaBits.push(formatDuration(v.duration));
        if (v.type)     metaBits.push(escapeHtml(v.type));

        let warning = '';
        if (!v.has_watermark_free) {
            warning = '<div class="result-warning">' +
                          '<i class="bi bi-info-circle"></i>' +
                          '<span>Watermark-free source is not available for this video.</span>' +
                      '</div>';
        }

        let sourceButtons = '';
        v.sources.forEach(function (src) {
            const wmBadge = src.watermark
                ? '<span class="src-badge wm">Watermarked</span>'
                : '<span class="src-badge clean">No watermark</span>';

            const size = src.estimated_size ? '<span class="src-size">' + formatBytes(src.estimated_size) + '</span>' : '';
            const dims = (src.width && src.height) ? '<span class="src-dims">' + src.width + '×' + src.height + '</span>' : '';

            const href = '/download/' + encodeURIComponent(src.token);

            sourceButtons +=
                '<a class="source-btn" href="' + href + '">' +
                    '<div class="src-left">' +
                        '<span class="src-label">' + escapeHtml(src.quality_label) + '</span>' +
                        '<div class="src-tags">' + wmBadge + dims + '</div>' +
                    '</div>' +
                    '<div class="src-right">' +
                        size +
                        '<i class="bi bi-download"></i>' +
                    '</div>' +
                '</a>';
        });

        return '<div class="result-content">' +
                   '<div class="result-header">' +
                       thumb +
                       '<div class="result-meta">' +
                           '<h3 class="result-title">' + title + '</h3>' +
                           '<p class="result-author"><i class="bi bi-person-circle"></i> ' + author + '</p>' +
                           '<p class="result-stats">' + metaBits.join(' · ') + '</p>' +
                       '</div>' +
                   '</div>' +
                   warning +
                   '<div class="result-sources">' +
                       '<h4>Choose quality</h4>' +
                       '<div class="source-list">' + sourceButtons + '</div>' +
                   '</div>' +
               '</div>';
    }

    function getCsrf() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function formatDuration(seconds) {
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        return (m > 0 ? m + 'm ' : '') + s + 's';
    }

    function formatBytes(bytes) {
        if (!bytes) return '';
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = 0;
        while (bytes >= 1024 && i < units.length - 1) { bytes /= 1024; i++; }
        return bytes.toFixed(bytes < 10 ? 1 : 0) + ' ' + units[i];
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function showToast(message) {
        const el = document.createElement('div');
        el.textContent = message;
        el.style.cssText = [
            'position: fixed', 'bottom: 24px', 'left: 50%',
            'transform: translateX(-50%)', 'background: var(--surface)',
            'color: var(--text)', 'border: 1px solid var(--border)',
            'border-radius: 12px', 'padding: 12px 20px',
            'box-shadow: var(--shadow-lg)', 'z-index: 9999',
            'font-size: 0.92rem', 'max-width: 90vw', 'text-align: center'
        ].join(';');
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 2600);
    }

    initTheme();
    document.addEventListener('DOMContentLoaded', function () {
        bindThemeToggle();
        bindPaste();
        bindClear();
        bindForm();
    });
})();