(function () {
    'use strict';

    const settings = window.samassStorefrontSettings;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character];
        });
    }

    function imageUrl(path) {
        if (typeof path !== 'string' || !path.trim()) {
            return settings.placeholder;
        }

        const segments = path.replace(/^\/+/, '').split('/');
        if (segments.some(segment => segment === '..' || segment === '.') || /[\\\u0000-\u001f]/.test(path)) {
            return settings.placeholder;
        }

        return settings.storage.replace(/\/$/, '') + '/' + segments.map(encodeURIComponent).join('/');
    }

    function useFallback(image) {
        if (image.matches('img[data-storefront-image]') && image.src !== settings.placeholder) {
            image.src = settings.placeholder;
        }
    }

    document.addEventListener('error', function (event) {
        if (event.target instanceof HTMLImageElement) {
            useFallback(event.target);
        }
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('img[data-storefront-image]').forEach(function (image) {
            if (image.complete && image.naturalWidth === 0) {
                useFallback(image);
            }
        });
    });

    window.SamassStorefront = Object.freeze({escapeHtml, imageUrl});
}());
