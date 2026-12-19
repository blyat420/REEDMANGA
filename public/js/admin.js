/* ==========================================================================
   REED. admin behaviour (vanilla JS, no dependencies)
   Every check here is a convenience; the server validates everything again.
   ========================================================================== */
(function () {
  'use strict';

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function el(tag, attrs, kids) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') n.textContent = attrs[k]; else if (k === 'class') n.className = attrs[k]; else n.setAttribute(k, attrs[k]);
    });
    (kids || []).forEach(function (c) { if (c) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  var IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
  function mb(bytes) { return (bytes / 1048576).toFixed(1) + ' MB'; }

  /* ---------- toast ---------- */
  var region = $('#toasts');
  function toast(msg, type) {
    if (!region || !msg) return;
    var t = el('div', { class: 'toast' + (type ? ' is-' + type : ''), text: msg });
    region.appendChild(t);
    setTimeout(function () { t.remove(); }, type === 'error' ? 7000 : 4000);
  }

  /* ---------- sidebar on small screens ---------- */
  var toggle = $('[data-menu-toggle]');
  if (toggle) {
    var setMenu = function (open) {
      document.body.classList.toggle('menu-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { var a = $('#sidebar a'); if (a) a.focus(); }
    };
    toggle.addEventListener('click', function () { setMenu(!document.body.classList.contains('menu-open')); });
    document.addEventListener('click', function (e) {
      if (document.body.classList.contains('menu-open') && !e.target.closest('#sidebar') && !e.target.closest('[data-menu-toggle]')) setMenu(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && document.body.classList.contains('menu-open')) { setMenu(false); toggle.focus(); }
    });
  }

  /* ---------- small helpers ---------- */
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    $$('details[open]').forEach(function (d) { if (d.querySelector('form')) d.open = false; });
  });

  $$('[data-reveal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-reveal'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  $$('[data-counter]').forEach(function (f) {
    var max = parseInt(f.getAttribute('data-counter'), 10), out = $('[data-counter-for="' + f.id + '"]');
    if (!out) return;
    var sync = function () { var left = max - f.value.length; out.textContent = left + ' left'; out.classList.toggle('is-over', left < 0); };
    f.addEventListener('input', sync); f.form && f.form.addEventListener('reset', function () { setTimeout(sync); }); sync();
  });

  // Confirmation before destructive actions.
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); e.stopImmediatePropagation(); }
  }, true);

  // Loading state on the submit button, and no double submits.
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var btn = e.submitter || $('[type="submit"]', e.target);
    if (btn && (btn.hasAttribute('data-loading') || e.target.hasAttribute('data-submit-once'))) {
      btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true');
    }
  });

  $$('form[data-autosubmit] select').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  // Permanent delete: the button unlocks only when the exact title is typed.
  $$('[data-confirm-match]').forEach(function (input) {
    var btn = $('[data-confirm-submit]', input.form);
    input.addEventListener('input', function () { btn.disabled = input.value.trim() !== input.getAttribute('data-confirm-match'); });
  });

  /* ---------- slug preview ---------- */
  function slugify(s) {
    return s.normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 200);
  }
  var slugSource = $('[data-slug-source]'), slugTarget = $('[data-slug-target]'), slugPreview = $('[data-slug-preview]');
  if (slugSource && slugTarget && slugPreview) {
    var syncSlug = function () { slugPreview.textContent = slugTarget.value.trim() || slugify(slugSource.value) || '…'; };
    slugSource.addEventListener('input', syncSlug); slugTarget.addEventListener('input', syncSlug);
  }

  /* ---------- image inputs with preview and checks ---------- */
  $$('[data-image-input]').forEach(function (input) {
    var box = $('[data-preview-for="' + input.name + '"]'), err = $('[data-image-error]', input.closest('.controls') || input.parentNode);
    var maxKb = parseInt(input.getAttribute('data-max-kb'), 10) || 4096;
    var original = box ? Array.prototype.slice.call(box.childNodes).map(function (n) { return n.cloneNode(true); }) : [];
    var url = null;
    function restore() { if (!box) return; box.textContent = ''; original.forEach(function (n) { box.appendChild(n.cloneNode(true)); }); }
    input.addEventListener('change', function () {
      if (url) { URL.revokeObjectURL(url); url = null; }
      if (err) err.hidden = true;
      var f = input.files[0];
      if (!f) { restore(); return; }
      var problem = IMAGE_TYPES.indexOf(f.type) === -1 ? 'Choose a JPG, PNG or WebP image.' : (f.size > maxKb * 1024 ? 'This file is ' + mb(f.size) + '. The limit is ' + mb(maxKb * 1024) + '.' : null);
      if (problem) { if (err) { err.textContent = problem; err.hidden = false; } input.value = ''; restore(); input.dispatchEvent(new Event('input', { bubbles: true })); return; }
      if (box) { url = URL.createObjectURL(f); box.textContent = ''; box.appendChild(el('img', { src: url, alt: 'Preview of the new image' })); }
    });
    if (input.form) input.form.addEventListener('reset', function () { setTimeout(function () { if (url) URL.revokeObjectURL(url); url = null; if (err) err.hidden = true; restore(); }); });
  });

  /* ---------- unsaved-changes tracking ---------- */
  $$('form[data-dirty-form]').forEach(function (form) {
    var cancel = $('[data-cancel]', form), note = $('[data-dirty-note]', form);
    function snapshot() {
      return $$('input, select, textarea', form).filter(function (x) { return x.name && x.type !== 'hidden'; }).map(function (x) {
        if (x.type === 'checkbox' || x.type === 'radio') return x.checked ? '1' : '0';
        if (x.type === 'file') return Array.prototype.map.call(x.files, function (f) { return f.name; }).join('|');
        return x.value;
      }).join('\u0001');
    }
    var start = snapshot(), submitting = false;
    function dirty() { return snapshot() !== start; }
    function sync() { var d = dirty(); if (cancel) cancel.disabled = !d; if (note) note.hidden = !d; }
    form.addEventListener('input', sync); form.addEventListener('change', sync);
    form.addEventListener('reset', function () { setTimeout(sync); });
    form.addEventListener('submit', function (e) { if (!e.defaultPrevented) submitting = true; });
    window.addEventListener('beforeunload', function (e) { if (!submitting && dirty()) { e.preventDefault(); e.returnValue = ''; } });
    sync();
  });

  /* ---------- reorderable lists (chapter pages and homepage entries) ---------- */
  function makeReorderable(list, itemSel, idAttr, onChange) {
    var original = $$(itemSel, list).map(function (li) { return li.getAttribute(idAttr); });
    function order() { return $$(itemSel, list).map(function (li) { return li.getAttribute(idAttr); }); }
    function changed() { return order().join(',') !== original.join(','); }
    function update(moved) {
      $$(itemSel, list).forEach(function (li, i) {
        var n = $('[data-page-num]', li); if (n) n.textContent = String(i + 1);
        li.classList.toggle('is-moved', li.getAttribute(idAttr) !== original[i]);
      });
      onChange(changed(), order());
      if (moved) { var b = $('[data-move="' + moved.dir + '"]', moved.item); if (b && !b.disabled) b.focus(); }
    }
    list.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-move]');
      if (!btn) return;
      var item = btn.closest(itemSel), dir = parseInt(btn.getAttribute('data-move'), 10);
      if (dir < 0 && item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
      else if (dir > 0 && item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
      update({ item: item, dir: String(dir) });
    });
    // Mouse drag and drop (keyboard users have the arrow buttons).
    var dragging = null;
    list.addEventListener('dragstart', function (e) {
      dragging = e.target.closest(itemSel);
      if (!dragging) return;
      dragging.classList.add('is-dragging');
      e.dataTransfer.effectAllowed = 'move';
      try { e.dataTransfer.setData('text/plain', dragging.getAttribute(idAttr)); } catch (x) { /* old browsers */ }
    });
    list.addEventListener('dragover', function (e) {
      if (!dragging) return;
      e.preventDefault();
      var over = e.target.closest(itemSel);
      $$('.is-drop-target', list).forEach(function (x) { x.classList.remove('is-drop-target'); });
      if (over && over !== dragging) over.classList.add('is-drop-target');
    });
    list.addEventListener('drop', function (e) {
      if (!dragging) return;
      e.preventDefault();
      var over = e.target.closest(itemSel);
      if (over && over !== dragging) {
        var items = $$(itemSel, list);
        list.insertBefore(dragging, items.indexOf(dragging) < items.indexOf(over) ? over.nextElementSibling : over);
      }
      update();
    });
    list.addEventListener('dragend', function () {
      if (dragging) dragging.classList.remove('is-dragging');
      $$('.is-drop-target', list).forEach(function (x) { x.classList.remove('is-drop-target'); });
      dragging = null;
    });
    return {
      order: order,
      reset: function () {
        var byId = {}; $$(itemSel, list).forEach(function (li) { byId[li.getAttribute(idAttr)] = li; });
        original.forEach(function (id) { list.appendChild(byId[id]); });
        update();
      }
    };
  }

  function fillOrder(form, ids) {
    $$('input[name="order[]"]', form).forEach(function (i) { i.remove(); });
    ids.forEach(function (id) { form.appendChild(el('input', { type: 'hidden', name: 'order[]', value: id })); });
  }

  var pageGrid = $('[data-page-grid]'), reorderForm = $('[data-reorder-form]');
  if (pageGrid && reorderForm) {
    var bar = $('[data-reorder-bar]', reorderForm);
    var pages = makeReorderable(pageGrid, '.page-card', 'data-page-id', function (isChanged, ids) { bar.hidden = !isChanged; fillOrder(reorderForm, ids); });
    $('[data-reorder-reset]', reorderForm).addEventListener('click', pages.reset);
    window.addEventListener('beforeunload', function (e) { if (!bar.hidden && !reorderForm.dataset.sending) { e.preventDefault(); e.returnValue = ''; } });
    reorderForm.addEventListener('submit', function () { reorderForm.dataset.sending = '1'; fillOrder(reorderForm, pages.order()); });
  }

  $$('[data-sortable]').forEach(function (list) {
    var form = $('[data-sort-form="' + list.getAttribute('data-section') + '"]');
    if (!form) return;
    var sorter = makeReorderable(list, 'li', 'data-id', function (isChanged, ids) { form.hidden = !isChanged; fillOrder(form, ids); });
    $('[data-sort-reset]', form).addEventListener('click', sorter.reset);
  });

  /* ---------- chapter page uploader ---------- */
  var uploader = $('[data-page-uploader]');
  if (uploader) {
    var input = $('[data-pages-input]', uploader), zone = $('[data-dropzone]', uploader), queueEl = $('[data-queue]', uploader);
    var actions = $('[data-upload-actions]', uploader), submit = $('[data-upload-submit]', uploader), label = $('[data-upload-label]', uploader);
    var bar = $('[data-progress]', uploader), barFill = $('span', bar), barText = $('[data-progress-text]', uploader);
    var maxKb = parseInt(uploader.getAttribute('data-max-kb'), 10);
    var perRequest = parseInt(uploader.getAttribute('data-max-files'), 10) || 20;
    var maxPost = parseInt(uploader.getAttribute('data-max-post'), 10) || 8 * 1048576;
    var queue = [], busy = false;
    var collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });

    function addFiles(list) {
      Array.prototype.forEach.call(list, function (f) {
        if (queue.some(function (q) { return q.file.name === f.name && q.file.size === f.size; })) return;
        var problem = IMAGE_TYPES.indexOf(f.type) === -1 ? 'Not a JPG, PNG or WebP image' : (f.size > maxKb * 1024 ? 'Too large (' + mb(f.size) + ')' : null);
        queue.push({ file: f, problem: problem, url: problem ? null : URL.createObjectURL(f) });
      });
      queue.sort(function (a, b) { return collator.compare(a.file.name, b.file.name); });
      render();
    }
    function render() {
      queueEl.textContent = '';
      queue.forEach(function (q) {
        queueEl.appendChild(el('div', { class: 'queue-item' + (q.problem ? ' is-bad' : '') }, [
          q.url ? el('img', { src: q.url, alt: '' }) : null,
          el('p', { text: q.problem ? q.file.name + ': ' + q.problem : q.file.name, title: q.file.name })
        ]));
      });
      var good = queue.filter(function (q) { return !q.problem; }).length, bad = queue.length - good;
      actions.hidden = queue.length === 0;
      submit.disabled = good === 0 || busy;
      label.textContent = good ? 'Upload ' + good + (good === 1 ? ' page' : ' pages') : 'Upload pages';
      barText.hidden = !bad;
      if (bad) barText.textContent = bad + (bad === 1 ? ' file' : ' files') + ' will be skipped (shown in red).';
    }
    function clearQueue() { queue.forEach(function (q) { if (q.url) URL.revokeObjectURL(q.url); }); queue = []; input.value = ''; render(); }

    input.addEventListener('change', function () { addFiles(input.files); input.value = ''; });
    ['dragenter', 'dragover'].forEach(function (t) { zone.addEventListener(t, function (e) { e.preventDefault(); zone.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { zone.addEventListener(t, function () { zone.classList.remove('is-over'); }); });
    zone.addEventListener('drop', function (e) { e.preventDefault(); if (e.dataTransfer && e.dataTransfer.files.length) addFiles(e.dataTransfer.files); });
    $('[data-upload-clear]', uploader).addEventListener('click', clearQueue);

    // Split into requests that respect PHP's max_file_uploads and post_max_size.
    function batches(files) {
      var out = [], cur = [], size = 0;
      files.forEach(function (f) {
        if (cur.length && (cur.length >= perRequest || size + f.size > maxPost)) { out.push(cur); cur = []; size = 0; }
        cur.push(f); size += f.size;
      });
      if (cur.length) out.push(cur);
      return out;
    }
    function send(files, onProgress) {
      return new Promise(function (resolve, reject) {
        var fd = new FormData();
        fd.append('_token', $('input[name="_token"]', uploader).value);
        files.forEach(function (f) { fd.append('pages[]', f, f.name); });
        var xhr = new XMLHttpRequest();
        xhr.open('POST', uploader.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.addEventListener('progress', function (e) { if (e.lengthComputable) onProgress(e.loaded / e.total); });
        xhr.onload = function () {
          var json = null; try { json = JSON.parse(xhr.responseText); } catch (x) { /* not JSON */ }
          if (xhr.status >= 200 && xhr.status < 300 && json) return resolve(json);
          var msg = xhr.status === 413 ? 'The upload is larger than the server accepts. Upload fewer or smaller pages at a time.'
            : xhr.status === 419 ? 'Your session expired. Reload the page and try again.'
            : json && json.errors ? Object.keys(json.errors).map(function (k) { return json.errors[k][0]; }).filter(function (v, i, a) { return a.indexOf(v) === i; }).join(' ')
            : (json && json.message) || 'The upload failed (error ' + xhr.status + '). Nothing from this batch was saved.';
          reject(new Error(msg));
        };
        xhr.onerror = function () { reject(new Error('The connection was lost during the upload. Check your connection and try again.')); };
        xhr.send(fd);
      });
    }

    uploader.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) return;
      var files = queue.filter(function (q) { return !q.problem; }).map(function (q) { return q.file; });
      if (!files.length) return;
      var groups = batches(files), total = files.reduce(function (s, f) { return s + f.size; }, 0), doneBytes = 0, uploaded = 0, i = 0;
      busy = true; submit.disabled = true; submit.classList.add('is-loading'); bar.hidden = false; barText.hidden = false;
      function next() {
        if (i >= groups.length) {
          barText.textContent = uploaded + ' pages uploaded. Refreshing…';
          location.reload();
          return;
        }
        var group = groups[i], groupBytes = group.reduce(function (s, f) { return s + f.size; }, 0);
        send(group, function (p) {
          var pct = Math.round((doneBytes + groupBytes * p) / total * 100);
          barFill.style.width = pct + '%';
          barText.textContent = 'Uploading ' + (uploaded + 1) + '–' + (uploaded + group.length) + ' of ' + files.length + ' (' + pct + '%)';
        }).then(function () {
          doneBytes += groupBytes; uploaded += group.length; i++; next();
        }).catch(function (err) {
          busy = false; submit.classList.remove('is-loading'); render();
          barText.hidden = false;
          barText.textContent = (uploaded ? uploaded + ' pages were saved before the error. ' : '') + err.message;
          toast(err.message, 'error');
          if (uploaded) { queue = queue.filter(function (q) { return q.problem || files.indexOf(q.file) >= uploaded; }); render(); }
        });
      }
      next();
    });
  }
})();
