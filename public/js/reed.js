/* ==========================================================================
   REED. public site behaviour (vanilla JS, no dependencies)
   - Never inserts user or API text as HTML: everything is built with
     createElement / textContent.
   - localStorage access goes through Store, which survives blocked or
     corrupted storage.
   ========================================================================== */
(function () {
  'use strict';

  var API = document.body.getAttribute('data-api') || '/api/v1';
  var SLUG_RE = /^[a-z0-9-]{1,220}$/;
  var CHAPTER_RE = /^\d{1,6}(\.\d{1,2})?$/;

  /* ---------------- DOM helpers ---------------- */
  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function el(tag, attrs, children) {
    var node = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        var v = attrs[k];
        if (v === null || v === undefined || v === false) return;
        if (k === 'text') node.textContent = v;
        else if (k === 'class') node.className = v;
        else if (k === 'style') node.setAttribute('style', v);
        else node.setAttribute(k, v === true ? '' : String(v));
      });
    }
    (children || []).forEach(function (c) { if (c) node.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return node;
  }
  var SVG_NS = 'http://www.w3.org/2000/svg';
  var ICONS = {
    bookmark: 'M6.5 3.5h11v17l-5.5-3.8-5.5 3.8z',
    book: 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5zM4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5',
    close: 'M6 6l12 12M18 6 6 18'
  };
  function icon(name, fill) {
    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('fill', 'none'); svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.8'); svg.setAttribute('stroke-linecap', 'round'); svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true'); svg.setAttribute('focusable', 'false');
    var p = document.createElementNS(SVG_NS, 'path'); p.setAttribute('d', ICONS[name] || '');
    if (fill) p.setAttribute('fill', 'currentColor');
    svg.appendChild(p);
    return svg;
  }
  function safeUrl(u) {
    // Only same-origin http(s) or root-relative URLs coming from the API are used in links/images.
    try { var url = new URL(u, location.origin); return (url.protocol === 'http:' || url.protocol === 'https:') ? url.href : null; } catch (e) { return null; }
  }

  /* ---------------- Storage ---------------- */
  var Store = {
    ok: (function () { try { var k = '__reed_test'; localStorage.setItem(k, '1'); localStorage.removeItem(k); return true; } catch (e) { return false; } })(),
    get: function (key, validate, fallback) {
      if (!this.ok) return fallback;
      try {
        var raw = localStorage.getItem(key);
        if (raw === null) return fallback;
        var val = JSON.parse(raw);
        return validate(val) ? val : fallback;
      } catch (e) { return fallback; }
    },
    set: function (key, value) {
      if (!this.ok) return false;
      try { localStorage.setItem(key, JSON.stringify(value)); return true; } catch (e) { return false; }
    },
    remove: function (key) { if (this.ok) try { localStorage.removeItem(key); } catch (e) { /* ignore */ } }
  };

  /* ---------------- Toasts ---------------- */
  var toastRegion = $('#toasts');
  function toast(message, type) {
    if (!toastRegion || !message) return;
    var close = el('button', { type: 'button', 'aria-label': 'Dismiss notification' }, [icon('close')]);
    var t = el('div', { class: 'toast' + (type ? ' is-' + type : '') }, [el('p', { text: String(message) }), close]);
    close.addEventListener('click', function () { t.remove(); });
    toastRegion.appendChild(t);
    setTimeout(function () { t.remove(); }, type === 'error' ? 7000 : 4500);
  }
  window.REED = { toast: toast };

  /* ---------------- Bookmarks ---------------- */
  var BM_KEY = 'reed.bookmarks.v1';
  var Bookmarks = {
    list: function () {
      var arr = Store.get(BM_KEY, function (v) { return Array.isArray(v); }, []);
      return arr.filter(function (s) { return typeof s === 'string' && SLUG_RE.test(s); }).slice(0, 500);
    },
    has: function (slug) { return this.list().indexOf(slug) !== -1; },
    toggle: function (slug) {
      var list = this.list(), i = list.indexOf(slug);
      if (i === -1) list.unshift(slug); else list.splice(i, 1);
      if (!Store.set(BM_KEY, list)) return null;
      return i === -1;
    }
  };

  function syncBookmarkButtons() {
    var saved = Bookmarks.list();
    $$('[data-bookmark]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', saved.indexOf(btn.getAttribute('data-bookmark')) !== -1 ? 'true' : 'false');
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-bookmark]');
    if (!btn) return;
    e.preventDefault();
    var slug = btn.getAttribute('data-bookmark');
    if (!SLUG_RE.test(slug)) return;
    if (!Store.ok) { toast('Bookmarks need browser storage, which is blocked in this browser.', 'error'); return; }
    var added = Bookmarks.toggle(slug);
    if (added === null) { toast('The bookmark could not be saved. Your browser storage may be full.', 'error'); return; }
    syncBookmarkButtons();
    var title = btn.getAttribute('data-title') || 'This series';
    toast(added ? title + ' added to your bookmarks.' : title + ' removed from your bookmarks.', added ? 'success' : null);
    if (document.querySelector('[data-bookmarks-page]') && !added) renderBookmarks();
  });

  window.addEventListener('storage', function (e) {
    if (e.key === BM_KEY) syncBookmarkButtons();
  });

  /* ---------------- Reading history ---------------- */
  var HIST_KEY = 'reed.history.v1';
  var History = {
    all: function () {
      var obj = Store.get(HIST_KEY, function (v) { return v && typeof v === 'object' && !Array.isArray(v); }, {});
      var clean = {};
      Object.keys(obj).forEach(function (slug) {
        var h = obj[slug];
        if (SLUG_RE.test(slug) && h && typeof h.n === 'string' && CHAPTER_RE.test(h.n) && typeof h.at === 'number') {
          clean[slug] = { n: h.n, at: h.at, t: typeof h.t === 'string' ? h.t.slice(0, 200) : '' };
        }
      });
      return clean;
    },
    recent: function (limit) {
      var all = this.all();
      return Object.keys(all).map(function (s) { return { slug: s, n: all[s].n, at: all[s].at, t: all[s].t }; })
        .sort(function (a, b) { return b.at - a.at; }).slice(0, limit || 50);
    },
    record: function (slug, number, title) {
      if (!SLUG_RE.test(slug) || !CHAPTER_RE.test(number)) return;
      var all = this.all();
      all[slug] = { n: number, at: Date.now(), t: title || '' };
      var keep = this.recent(50).map(function (h) { return h.slug; });
      if (keep.indexOf(slug) === -1) keep.unshift(slug);
      var trimmed = {};
      keep.slice(0, 50).forEach(function (s) { if (all[s]) trimmed[s] = all[s]; });
      trimmed[slug] = all[slug];
      Store.set(HIST_KEY, trimmed);
    },
    get: function (slug) { return this.all()[slug] || null; },
    clear: function () { Store.remove(HIST_KEY); }
  };

  /* ---------------- API ---------------- */
  function fetchManga(slugs) {
    var url = API + '/manga?per_page=48&slugs=' + encodeURIComponent(slugs.join(','));
    return fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (json) { return Array.isArray(json.data) ? json.data : []; });
  }

  function coverNode(m) {
    var wrap = el('div', { class: 'cover' });
    var src = m.images && m.images.card ? safeUrl(m.images.card) : null;
    if (src) {
      wrap.appendChild(el('img', { src: src, alt: '', loading: 'lazy', decoding: 'async', width: 300, height: 400 }));
    } else {
      var hue = m.fallback && Number.isFinite(m.fallback.hue) ? m.fallback.hue : 220;
      wrap.appendChild(el('div', { class: 'fallback-art', style: '--h: ' + Math.round(hue), 'aria-hidden': 'true' }, [
        el('span', { class: 'fa-initials', text: (m.fallback && m.fallback.initials) || '' }),
        el('span', null, [el('span', { class: 'fa-title', text: m.title || '' }), el('span', { class: 'fa-note', text: 'Artwork not added yet' })])
      ]));
    }
    return wrap;
  }

  function cardNode(m) {
    var status = (m.publication_status && m.publication_status.value) || 'unknown';
    var link = safeUrl(m.url) || '#';
    var bm = el('button', { type: 'button', class: 'icon-btn bookmark-btn', 'data-bookmark': m.slug, 'data-title': m.title, 'aria-pressed': 'false', 'aria-label': 'Bookmark ' + m.title });
    var off = icon('bookmark'); off.setAttribute('class', 'bm-off');
    var on = icon('bookmark', true); on.setAttribute('class', 'bm-on');
    bm.appendChild(off); bm.appendChild(on);
    var meta = el('div', { class: 'card-meta' }, [el('span', { class: 'badge badge-' + status.replace(/[^a-z]/g, ''), text: (m.publication_status && m.publication_status.label) || 'Unknown' })]);
    if (m.latest_chapter && m.latest_chapter.label) meta.appendChild(el('span', { class: 'chapter', text: m.latest_chapter.label }));
    var genres = Array.isArray(m.genres) ? m.genres.slice(0, 3).map(function (g) { return g.name; }).join(', ') : '';
    return el('article', { class: 'manga-card' }, [
      coverNode(m), bm,
      el('h3', { class: 'card-title' }, [el('a', { class: 'card-link', href: link, text: m.title })]),
      meta,
      genres ? el('p', { class: 'card-genres', text: genres }) : null
    ]);
  }

  function historyItem(h, m) {
    var href = m && m.slug ? safeUrl(m.url.replace(/\/?$/, '') + '/chapter/' + h.n) : null;
    var a = el('a', { class: 'continue-item', href: href || '#' }, [
      m ? coverNode(m) : el('div', { class: 'cover' }),
      el('span', null, [el('strong', { text: (m && m.title) || h.t || h.slug }), el('span', { text: 'Chapter ' + h.n + ' · ' + timeAgo(h.at) })])
    ]);
    return a;
  }

  function timeAgo(ts) {
    var s = Math.max(0, (Date.now() - ts) / 1000);
    if (s < 60) return 'just now';
    var m = s / 60; if (m < 60) return Math.floor(m) + ' min ago';
    var h = m / 60; if (h < 24) return Math.floor(h) + ' h ago';
    var d = h / 24; if (d < 30) return Math.floor(d) + (Math.floor(d) === 1 ? ' day ago' : ' days ago');
    return new Date(ts).toLocaleDateString();
  }

  /* ---------------- Bookmarks page ---------------- */
  function renderBookmarks() {
    var section = $('[data-bm-section]');
    if (!section) return;
    var grid = $('[data-bm-grid]'), empty = $('[data-bm-empty]'), err = $('[data-bm-error]'), missing = $('[data-bm-missing]');
    var slugs = Bookmarks.list();
    err.hidden = true; missing.hidden = true;
    if (!slugs.length) { grid.hidden = true; empty.hidden = false; section.setAttribute('aria-busy', 'false'); return; }
    fetchManga(slugs).then(function (items) {
      var bySlug = {}; items.forEach(function (m) { bySlug[m.slug] = m; });
      grid.textContent = '';
      var found = 0;
      slugs.forEach(function (s) { if (bySlug[s]) { grid.appendChild(cardNode(bySlug[s])); found++; } });
      grid.hidden = found === 0; empty.hidden = found !== 0;
      var gone = slugs.length - found;
      if (gone > 0) { missing.textContent = gone + (gone === 1 ? ' bookmarked series is' : ' bookmarked series are') + ' no longer available on REED.'; missing.hidden = false; }
      syncBookmarkButtons();
    }).catch(function () {
      grid.hidden = true; err.hidden = false;
    }).then(function () { section.setAttribute('aria-busy', 'false'); });
  }

  function renderHistory(listSel, emptySel, limit, sectionToReveal) {
    var list = $(listSel);
    if (!list) return;
    var items = History.recent(limit);
    var emptyEl = emptySel ? $(emptySel) : null;
    var clearBtn = $('[data-history-clear]');
    if (!items.length) { if (emptyEl) emptyEl.hidden = false; if (clearBtn) clearBtn.hidden = true; list.textContent = ''; return; }
    if (clearBtn) clearBtn.hidden = false;
    fetchManga(items.map(function (h) { return h.slug; })).then(function (manga) {
      var bySlug = {}; manga.forEach(function (m) { bySlug[m.slug] = m; });
      list.textContent = '';
      var shown = 0;
      items.forEach(function (h) { if (bySlug[h.slug]) { list.appendChild(historyItem(h, bySlug[h.slug])); shown++; } });
      if (sectionToReveal && shown) $(sectionToReveal).hidden = false;
      if (emptyEl) emptyEl.hidden = shown !== 0;
    }).catch(function () {
      if (emptyEl) { emptyEl.textContent = 'Your reading history could not be loaded right now.'; emptyEl.hidden = false; }
    });
  }

  /* ---------------- Mobile navigation ---------------- */
  function initNav() {
    var toggle = $('[data-nav-toggle]'), nav = $('#mainNav'), header = $('#siteHeader');
    if (!toggle || !nav) return;
    function setOpen(open) {
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      nav.classList.toggle('is-open', open);
      document.body.classList.toggle('nav-open', open);
      $('.nav-icon-open', toggle).hidden = open; $('.nav-icon-close', toggle).hidden = !open;
      if (header) document.documentElement.style.setProperty('--nav-top', header.getBoundingClientRect().bottom + 'px');
      if (open) { var first = $('a', nav); if (first) first.focus(); }
    }
    toggle.addEventListener('click', function () { setOpen(toggle.getAttribute('aria-expanded') !== 'true'); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && nav.classList.contains('is-open')) { setOpen(false); toggle.focus(); } });
    window.addEventListener('resize', function () { if (window.innerWidth > 900 && nav.classList.contains('is-open')) setOpen(false); });
  }

  /* ---------------- Hero carousel (manual, no autoplay) ---------------- */
  function initCarousel() {
    var root = $('[data-carousel]');
    if (!root) return;
    var slides = $$('[data-slide]', root), dots = $$('[data-dot]', root), current = 0;
    if (slides.length < 2) return;
    function show(i) {
      current = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) {
        var on = n === current;
        s.classList.toggle('is-active', on);
        if (on) { s.removeAttribute('aria-hidden'); s.removeAttribute('inert'); } else { s.setAttribute('aria-hidden', 'true'); s.setAttribute('inert', ''); }
      });
      dots.forEach(function (d, n) { if (n === current) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
      // Load the next slide's art lazily but ahead of time.
      var next = slides[(current + 1) % slides.length]; var img = next && $('img', next); if (img) img.loading = 'eager';
    }
    $('[data-prev]', root).addEventListener('click', function () { show(current - 1); });
    $('[data-next]', root).addEventListener('click', function () { show(current + 1); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(parseInt(d.getAttribute('data-dot'), 10)); }); });
    root.addEventListener('keydown', function (e) {
      if (e.target.closest('input,textarea,select')) return;
      if (e.key === 'ArrowLeft') { show(current - 1); } else if (e.key === 'ArrowRight') { show(current + 1); }
    });
    var startX = null;
    root.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (startX === null) return;
      var dx = e.changedTouches[0].clientX - startX; startX = null;
      if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
    }, { passive: true });
  }

  /* ---------------- Manga detail: last read ---------------- */
  function initDetail() {
    var root = $('[data-manga]:not([data-reader])');
    if (!root) return;
    var slug = root.getAttribute('data-manga');
    var h = History.get(slug);
    if (!h) return;
    var row = $('[data-chapter-row="' + h.n + '"]');
    if (row) {
      row.classList.add('is-last-read');
      var badge = $('[data-last-read-badge]', row); if (badge) badge.hidden = false;
      var link = $('[data-continue-link]');
      if (link) { link.href = row.href; $('[data-continue-label]', link).textContent = 'Continue Chapter ' + h.n; }
    }
    var note = $('[data-last-read]');
    if (note) { note.textContent = 'You last read Chapter ' + h.n + ', ' + timeAgo(h.at) + '.'; note.hidden = false; }
  }

  /* ---------------- Reader ---------------- */
  function initReader() {
    var root = $('[data-reader]');
    if (!root) return;
    var slug = root.getAttribute('data-manga'), number = root.getAttribute('data-chapter');
    History.record(slug, number, root.getAttribute('data-manga-title'));

    var pages = $$('.reader-page', root);
    pages.forEach(function (fig) {
      var img = $('img', fig), status = $('[data-page-status]', fig);
      function loaded() { fig.classList.add('is-loaded'); fig.classList.remove('is-error'); }
      function failed() {
        fig.classList.add('is-error');
        status.textContent = '';
        var retry = el('button', { type: 'button', class: 'btn btn-secondary btn-sm', text: 'Retry' });
        retry.addEventListener('click', function () {
          fig.classList.remove('is-error'); status.textContent = 'Loading page ' + fig.getAttribute('data-page') + '…';
          var src = img.getAttribute('src').split('?')[0]; img.src = src + '?retry=' + Date.now();
        });
        status.appendChild(el('span', { text: 'Page ' + fig.getAttribute('data-page') + " couldn't load." }));
        status.appendChild(retry);
      }
      if (img.complete && img.naturalWidth) loaded(); else if (img.complete) failed();
      img.addEventListener('load', loaded); img.addEventListener('error', failed);
    });

    var bar = $('[data-progress]'), fill = bar && $('span', bar), counter = $('[data-page-counter]');
    var ticking = false;
    function update() {
      ticking = false;
      var doc = document.documentElement, max = doc.scrollHeight - window.innerHeight;
      var pct = max > 0 ? Math.min(100, Math.round(window.scrollY / max * 100)) : 100;
      if (fill) { fill.style.width = pct + '%'; bar.setAttribute('aria-valuenow', String(pct)); }
      if (counter && pages.length) {
        var mid = window.innerHeight / 2, currentPage = 1;
        for (var i = 0; i < pages.length; i++) { if (pages[i].getBoundingClientRect().top < mid) currentPage = i + 1; }
        counter.textContent = 'Page ' + currentPage + ' of ' + pages.length;
      }
    }
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();

    var select = $('[data-chapter-select]');
    if (select) select.addEventListener('change', function () { var u = safeUrl(select.value); if (u) location.href = u; });

    document.addEventListener('keydown', function (e) {
      if (e.altKey || e.ctrlKey || e.metaKey || e.target.closest('input,textarea,select,[contenteditable]')) return;
      var url = e.key === 'ArrowLeft' ? root.getAttribute('data-prev-url') : e.key === 'ArrowRight' ? root.getAttribute('data-next-url') : null;
      if (url && safeUrl(url)) location.href = url;
    });
  }

  /* ---------------- Forms ---------------- */
  function initForms() {
    // Password show / hide
    $$('[data-reveal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var input = document.getElementById(btn.getAttribute('data-reveal'));
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        $('.reveal-show', btn).hidden = show; $('.reveal-hide', btn).hidden = !show;
      });
    });

    // Character counters
    $$('[data-counter]').forEach(function (field) {
      var max = parseInt(field.getAttribute('data-counter'), 10), out = $('[data-counter-for="' + field.id + '"]');
      if (!out) return;
      function sync() { var left = max - field.value.length; out.textContent = left + ' characters left'; out.classList.toggle('is-over', left < 0); }
      field.addEventListener('input', sync); sync();
    });

    // Client-side checks mirror the server rules; the server always validates again.
    $$('form[data-validate]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        var firstBad = null;
        $$('input[required], textarea[required], select[required]', form).forEach(function (f) {
          var field = f.closest('.field');
          var bad = f.type === 'checkbox' ? !f.checked : !f.value.trim() || (f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.value.trim())) || (f.minLength > 0 && f.value.trim().length < f.minLength);
          if (field) {
            field.classList.toggle('has-error', bad);
            var msg = $('.field-error[data-client]', field);
            if (bad && !msg && !$('.field-error', field)) { msg = el('p', { class: 'field-error', 'data-client': '' }); field.appendChild(msg); }
            if (msg) { msg.textContent = bad ? clientMessage(f) : ''; msg.hidden = !bad; }
          }
          f.setAttribute('aria-invalid', bad ? 'true' : 'false');
          if (bad && !firstBad) firstBad = f;
        });
        if (firstBad) { e.preventDefault(); firstBad.focus(); return; }
        var submit = $('[data-loading-text]', form);
        if (submit) { submit.classList.add('is-loading'); submit.setAttribute('aria-busy', 'true'); }
      });
      // Clear an error as soon as the field is edited.
      form.addEventListener('input', function (e) {
        var field = e.target.closest('.field');
        if (field && field.classList.contains('has-error')) { field.classList.remove('has-error'); e.target.removeAttribute('aria-invalid'); var m = $('.field-error[data-client]', field); if (m) m.hidden = true; }
      });
    });

    function clientMessage(f) {
      var label = f.closest('.field') && $('label', f.closest('.field'));
      var name = label ? label.textContent.trim().replace(/\s+/g, ' ') : 'This field';
      if (f.type === 'checkbox') return 'Tick this box to continue.';
      if (!f.value.trim()) return 'Enter your ' + name.toLowerCase() + '.';
      if (f.type === 'email') return 'Enter a valid email address, like name@example.com.';
      if (f.minLength > 0) return name + ' needs at least ' + f.minLength + ' characters.';
      return 'Check this field.';
    }

    // "Discard changes" is only enabled once something has changed.
    $$('form [data-cancel]').forEach(function (cancel) {
      var form = cancel.form;
      function state() { return $$('input, textarea, select', form).filter(function (x) { return x.name && x.name !== '_token' && x.name !== '_method'; }).map(function (x) { return x.type === 'file' ? (x.files.length ? x.files[0].name : '') : x.type === 'checkbox' ? x.checked : x.value; }).join('\u0001'); }
      var start = state();
      function sync() { cancel.disabled = state() === start; }
      form.addEventListener('input', sync); form.addEventListener('change', sync);
      form.addEventListener('reset', function () { setTimeout(function () { sync(); form.dispatchEvent(new Event('reed:reset')); }); });
      sync();
    });

    // Confirm destructive actions.
    document.addEventListener('submit', function (e) {
      var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
      if (msg && !window.confirm(msg)) e.preventDefault();
    }, true);

    // Filters apply as soon as a select changes.
    $$('[data-filter-form] select').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

    // Profile photo preview with type/size checks.
    var input = $('[data-avatar-input]'), preview = $('[data-avatar-preview]');
    if (input && preview) {
      var original = Array.prototype.slice.call(preview.childNodes).map(function (n) { return n.cloneNode(true); });
      var error = $('[data-avatar-error]'), maxKb = parseInt(input.getAttribute('data-max-kb'), 10) || 2048, objectUrl = null;
      function restore() { preview.textContent = ''; original.forEach(function (n) { preview.appendChild(n.cloneNode(true)); }); }
      input.addEventListener('change', function () {
        if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
        var f = input.files && input.files[0];
        error.hidden = true;
        if (!f) { restore(); return; }
        var okType = ['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) !== -1;
        if (!okType || f.size > maxKb * 1024) {
          error.textContent = !okType ? 'Choose a JPG, PNG or WebP image.' : 'This photo is ' + (f.size / 1048576).toFixed(1) + ' MB. Choose one that is ' + (maxKb / 1024) + ' MB or smaller.';
          error.hidden = false; input.value = ''; restore(); input.dispatchEvent(new Event('change-cancel')); return;
        }
        objectUrl = URL.createObjectURL(f);
        preview.textContent = '';
        preview.appendChild(el('img', { src: objectUrl, alt: 'Preview of your new profile photo', width: 160, height: 160 }));
        toast('Photo selected. Select Save profile to keep it.');
      });
      input.form.addEventListener('reed:reset', function () { if (objectUrl) URL.revokeObjectURL(objectUrl); objectUrl = null; error.hidden = true; restore(); });
    }
  }

  /* ---------------- Community: like / save without a page reload ---------------- */
  function initCommunity() {
    var token = $('meta[name="csrf-token"]');
    $$('form[data-toggle-form]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (!window.fetch || !token) return; // fall back to a normal form post
        e.preventDefault();
        var btn = $('button', form);
        btn.disabled = true;
        fetch(form.action, {
          method: 'POST', credentials: 'same-origin',
          headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token.getAttribute('content'), 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) {
          if (r.status === 401 || r.status === 419) { location.reload(); throw new Error('session'); }
          if (r.status === 429) throw new Error('Too many actions in a short time. Wait a moment and try again.');
          if (!r.ok) throw new Error('That didn\u2019t work. Try again.');
          return r.json();
        }).then(function (json) {
          btn.setAttribute('aria-pressed', json.active ? 'true' : 'false');
          if (form.getAttribute('data-toggle-form') === 'like' && typeof json.count === 'number') {
            $('[data-count]', btn).textContent = String(json.count);
            btn.setAttribute('aria-label', 'Like this post, ' + json.count + (json.count === 1 ? ' like' : ' likes'));
          } else {
            var label = $('[data-save-label]', btn); if (label) label.textContent = json.active ? 'Saved' : 'Save';
            toast(json.message, json.active ? 'success' : null);
          }
        }).catch(function (err) {
          if (err.message !== 'session') toast(err.message, 'error');
        }).then(function () { btn.disabled = false; });
      });
    });
    $$('[data-open-comments]').forEach(function (a) {
      a.addEventListener('click', function () { var d = document.getElementById('comments-' + a.getAttribute('data-open-comments')); if (d) { d.open = true; var t = $('textarea', d); if (t) setTimeout(function () { t.focus(); }, 50); } });
    });
    // Open the comments of a post linked with #post-123 (after commenting).
    if (/^#post-\d+$/.test(location.hash)) { var d = document.getElementById('comments-' + location.hash.slice(6)); if (d) d.open = true; }
  }

  /* ---------------- boot ---------------- */
  function boot() {
    initNav();
    initCarousel();
    initForms();
    initDetail();
    initReader();
    initCommunity();
    syncBookmarkButtons();

    if ($('[data-continue-list]')) renderHistory('[data-continue-list]', null, 4, '#continueReading');
    if ($('[data-bookmarks-page]')) {
      renderBookmarks();
      renderHistory('[data-history-list]', '[data-history-empty]', 50);
      var retry = $('[data-bm-retry]'); if (retry) retry.addEventListener('click', renderBookmarks);
      var clear = $('[data-history-clear]');
      if (clear) clear.addEventListener('click', function () {
        if (!window.confirm('Clear your reading history in this browser?')) return;
        History.clear(); renderHistory('[data-history-list]', '[data-history-empty]', 50); toast('Reading history cleared.');
      });
    }
    if (!Store.ok && ($('[data-bookmark]') || $('[data-bookmarks-page]'))) {
      toast('Your browser is blocking storage, so bookmarks and reading history can\u2019t be saved.', 'error');
    }

    if (toastRegion) {
      var flash = toastRegion.getAttribute('data-flash'), flashErr = toastRegion.getAttribute('data-flash-error');
      if (flash) toast(flash, 'success');
      if (flashErr) toast(flashErr, 'error');
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
