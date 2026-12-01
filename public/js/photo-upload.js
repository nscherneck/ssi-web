/*
 * Photo uploads: shrink big photos in the browser before they are sent.
 *
 * Any <input type="file" data-shrink-photo="3000"> inside a form: on submit, an image larger
 * than that many pixels on its long side (or bigger than 2 MB) is redrawn upright (EXIF
 * orientation applied) at most that size and sent as a JPEG instead. Phone photos go from
 * 5-15 MB to well under 2 MB, so the upload is quick and the server has little work to do.
 *
 * The submit button shows "Uploading..." and is disabled so the form isn't sent twice.
 * If the browser can't shrink the photo (very old browser, unreadable file), the original
 * file is sent and the server shrinks it.
 */
(function () {
    'use strict';

    var MAX_BYTES = 2 * 1024 * 1024;

    function canShrink() {
        return !!(window.createImageBitmap && window.DataTransfer && HTMLCanvasElement.prototype.toBlob);
    }

    function shrink(file, maxEdge) {
        return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bitmap) {
            var scale = Math.min(1, maxEdge / Math.max(bitmap.width, bitmap.height));
            if (scale === 1 && file.size <= MAX_BYTES && /jpe?g$/i.test(file.type)) {
                if (bitmap.close) { bitmap.close(); }
                return null; // already small enough: send as is
            }
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(bitmap.width * scale);
            canvas.height = Math.round(bitmap.height * scale);
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff'; // PNGs with transparency get a white background in the JPEG
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            if (bitmap.close) { bitmap.close(); }
            return new Promise(function (resolve) {
                canvas.toBlob(function (blob) {
                    if (!blob) { resolve(null); return; }
                    var name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                    resolve(new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() }));
                }, 'image/jpeg', 0.88);
            });
        });
    }

    function busy(form, on) {
        var button = form.querySelector('button[type="submit"]');
        if (!button) { return; }
        if (on) {
            button.setAttribute('data-label', button.innerHTML);
            button.disabled = true;
            button.innerHTML = '<span class="loading loading-spinner loading-xs"></span> Uploading...';
        } else if (button.hasAttribute('data-label')) {
            button.disabled = false;
            button.innerHTML = button.getAttribute('data-label');
        }
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.getAttribute('data-photo-ready') === '1') { return; }
        var input = form.querySelector('input[type="file"][data-shrink-photo]');
        if (!input) { return; }
        if (!input.files || !input.files[0] || !canShrink() || !/^image\//.test(input.files[0].type)) {
            busy(form, true);
            return; // nothing to shrink: let the form submit normally
        }

        e.preventDefault();
        busy(form, true);
        var maxEdge = parseInt(input.getAttribute('data-shrink-photo'), 10) || 3000;

        shrink(input.files[0], maxEdge)
            .then(function (smaller) {
                if (smaller) {
                    var list = new DataTransfer();
                    list.items.add(smaller);
                    input.files = list.files;
                }
            })
            .catch(function () { /* send the original */ })
            .then(function () {
                form.setAttribute('data-photo-ready', '1');
                form.submit();
            });
    });
})();
