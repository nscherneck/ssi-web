/*
 * Photo uploads: shrink big photos in the browser before they are sent.
 *
 * Any <input type="file" data-shrink-photo="3000"> inside a form: on submit, an image larger
 * than that many pixels on its long side (or bigger than 2 MB) is redrawn upright (EXIF
 * orientation applied) at most that size and sent as a JPEG instead. Phone photos go from
 * 5-15 MB to well under 2 MB, so the upload is quick and the server has little work to do.
 *
 * With a "multiple" input (name="image[]"), picking photos lists each one in [data-upload-list]
 * (a copy of <template data-upload-row>: thumbnail, file name and its own caption box) and hides
 * the shared caption box ([data-upload-shared-text]). The photos are then sent one at a time
 * (each shrunk first, one request each with its own caption, asking for JSON), so the button can
 * show "Uploading 2 of 5..." and a photo the server refuses is named in the dialog while the
 * rest are still added. data-max-files caps how many may be picked.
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

    function canSendOneByOne() {
        return !!(window.fetch && window.FormData && window.Promise);
    }

    function isImage(file) {
        return /^image\//.test(file.type);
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

    /** The file to send: a smaller copy when the browser can make one, else the original. */
    function shrunkOrOriginal(file, maxEdge) {
        if (!canShrink() || !isImage(file)) {
            return Promise.resolve(file);
        }
        return shrink(file, maxEdge)
            .then(function (smaller) { return smaller || file; })
            .catch(function () { return file; });
    }

    function button(form) {
        return form.querySelector('button[type="submit"]');
    }

    function busy(form, on, text) {
        var btn = button(form);
        if (!btn) { return; }
        if (on) {
            if (!btn.hasAttribute('data-label')) {
                btn.setAttribute('data-label', btn.innerHTML);
            }
            btn.disabled = true;
            btn.innerHTML = '<span class="loading loading-spinner loading-xs"></span> ' + (text || 'Uploading...');
        } else if (btn.hasAttribute('data-label')) {
            btn.disabled = false;
            btn.innerHTML = btn.getAttribute('data-label');
            btn.removeAttribute('data-label');
        }
    }

    function showErrors(form, lines) {
        var box = form.querySelector('[data-upload-errors]');
        if (!box) {
            if (lines.length) { window.alert(lines.join('\n')); }
            return;
        }
        box.innerHTML = '';
        var wrap = document.createElement('div'); // one cell: daisyUI alerts lay children out in columns
        lines.forEach(function (line) {
            var p = document.createElement('div');
            p.textContent = line;
            wrap.appendChild(p);
        });
        box.appendChild(wrap);
        box.hidden = lines.length === 0;
    }

    /** The server's reason a photo was refused, from a JSON validation reply. */
    function reasonFrom(response) {
        if (response.status === 413) {
            return Promise.resolve('That photo is too big to send.');
        }
        if (response.status === 419) {
            return Promise.resolve('Your session expired. Reload the page and try again.');
        }
        return response.json().then(function (body) {
            if (body && body.errors) {
                var all = [];
                Object.keys(body.errors).forEach(function (key) { all = all.concat(body.errors[key]); });
                if (all.length) { return all.join(' '); }
            }
            return (body && body.message) || 'The upload failed.';
        }).catch(function () { return 'The upload failed.'; });
    }

    /**
     * Send each picked photo in its own request, one after another. When all are in, open the
     * page the server names (the photos tab). If any were refused, keep the dialog open and list
     * them; closing it reloads the page so the photos that did go in show.
     */
    function sendOneByOne(form, input) {
        var files = Array.prototype.slice.call(input.files);
        var maxEdge = parseInt(input.getAttribute('data-shrink-photo'), 10) || 3000;
        var fieldName = input.name.replace(/\[\]$/, '');
        var token = form.querySelector('input[name="_token"]');
        var shared = form.querySelector('[data-upload-shared-text] textarea, [data-upload-shared-text] input');
        var rowCaptions = form.querySelectorAll('[data-upload-list] textarea');
        var others = [];
        Array.prototype.forEach.call(form.elements, function (el) {
            if (el.name && el !== input && el !== shared && el.name !== '_token' && el.name !== 'captions[]'
                && el.type !== 'file' && el.type !== 'submit' && el.type !== 'button') {
                others.push(el);
            }
        });

        // This file's own caption, or the shared one if it has none.
        function captionFor(i) {
            var own = rowCaptions[i] ? rowCaptions[i].value.trim() : '';
            return own || (shared ? shared.value : '');
        }

        var failed = [];
        var added = 0;
        var redirect = null;
        showErrors(form, []);

        var chain = Promise.resolve();
        files.forEach(function (file, i) {
            chain = chain.then(function () {
                busy(form, true, 'Uploading ' + (i + 1) + ' of ' + files.length + '...');
                return shrunkOrOriginal(file, maxEdge);
            }).then(function (toSend) {
                var data = new FormData();
                if (token) { data.append('_token', token.value); }
                others.forEach(function (el) { data.append(el.name, el.value); });
                if (shared) { data.append(shared.name, captionFor(i)); }
                data.append(fieldName, toSend, toSend.name);
                return fetch(form.action, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
            }).then(function (response) {
                if (response.ok && !response.redirected) {
                    added++;
                    return response.json().then(function (body) {
                        if (body && body.redirect) { redirect = body.redirect; }
                    }).catch(function () {});
                }
                if (response.redirected) {
                    failed.push(file.name + ': You were signed out. Sign in and try again.');
                    return;
                }
                return reasonFrom(response).then(function (reason) {
                    failed.push(file.name + ': ' + reason);
                });
            }).catch(function () {
                failed.push(file.name + ': The upload failed (no connection?).');
            });
        });

        chain.then(function () {
            if (!failed.length) {
                window.location.href = redirect || window.location.href;
                return;
            }
            busy(form, false);
            var head = added
                ? added + ' of ' + files.length + ' photos added. These could not be added:'
                : 'No photos were added.';
            showErrors(form, [head].concat(failed));
            if (added) {
                // The page behind is out of date: closing the dialog reloads it.
                var dialog = form.closest('dialog');
                if (dialog) {
                    dialog.addEventListener('close', function () {
                        window.location.href = redirect || window.location.href;
                    }, { once: true });
                }
            }
        });
    }

    /**
     * One row per picked file, each with its own caption box. Captions already typed for a file
     * of the same name are kept when the choice changes. With no files picked (or no list in the
     * dialog), the shared caption box shows instead.
     */
    function listFiles(form, input) {
        var list = form.querySelector('[data-upload-list]');
        var template = form.querySelector('template[data-upload-row]');
        var shared = form.querySelector('[data-upload-shared-text]');
        if (!list || !template || !canSendOneByOne()) { return; }

        var typed = {};
        Array.prototype.forEach.call(list.querySelectorAll('[data-upload-name]'), function (name) {
            var box = name.parentNode.querySelector('textarea');
            if (box && box.value) { typed[name.textContent] = box.value; }
        });
        Array.prototype.forEach.call(list.querySelectorAll('img[data-upload-thumb]'), function (img) {
            if (img.src) { URL.revokeObjectURL(img.src); }
        });
        list.innerHTML = '';

        var files = input.files ? Array.prototype.slice.call(input.files) : [];
        var sharedBox = shared ? shared.querySelector('textarea, input') : null;
        files.forEach(function (file) {
            var row = template.content.firstElementChild.cloneNode(true);
            var img = row.querySelector('img[data-upload-thumb]');
            if (img && isImage(file) && window.URL && URL.createObjectURL) {
                img.src = URL.createObjectURL(file);
            }
            row.querySelector('[data-upload-name]').textContent = file.name;
            var box = row.querySelector('textarea');
            box.value = typed[file.name] || (sharedBox ? sharedBox.value : '');
            list.appendChild(row);
        });

        list.hidden = files.length === 0;
        if (shared) { shared.hidden = files.length > 0; }
    }

    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input || input.type !== 'file') { return; }
        var form = input.form;
        // Too many picked: say so right away and clear the choice.
        var max = parseInt(input.getAttribute('data-max-files'), 10);
        if (max && input.files && input.files.length > max) {
            input.value = '';
            if (form) { showErrors(form, ['Pick at most ' + max + ' photos at a time.']); }
        } else if (form && input.hasAttribute('data-max-files')) {
            showErrors(form, []);
        }
        if (form && input.multiple) { listFiles(form, input); }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.getAttribute('data-photo-ready') === '1') { return; }
        var input = form.querySelector('input[type="file"][data-shrink-photo]');
        if (!input) { return; }

        if (input.multiple && input.files && input.files.length > 0 && canSendOneByOne()) {
            e.preventDefault();
            if (button(form) && button(form).disabled) { return; }
            sendOneByOne(form, input);
            return;
        }

        if (!input.files || !input.files[0] || !canShrink() || !isImage(input.files[0])) {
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
