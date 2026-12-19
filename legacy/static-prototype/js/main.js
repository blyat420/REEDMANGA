/* ============================================================
   REED. — shared behaviour across all pages
   ============================================================ */

/* ---------- tiny state helpers (localStorage) ---------- */
const REED = {
  authKey: "reed_auth",
  bookmarkKey: "reed_bookmarks",

  getUser(){
    try{ return JSON.parse(localStorage.getItem(this.authKey)); }
    catch(e){ return null; }
  },
  login(name){
    localStorage.setItem(this.authKey, JSON.stringify({ name }));
  },
  logout(){
    localStorage.removeItem(this.authKey);
  },
  getBookmarks(){
    try{ return JSON.parse(localStorage.getItem(this.bookmarkKey)) || []; }
    catch(e){ return []; }
  },
  isBookmarked(id){ return this.getBookmarks().includes(id); },
  toggleBookmark(id){
    let list = this.getBookmarks();
    if(list.includes(id)) list = list.filter(x => x !== id);
    else list.push(id);
    localStorage.setItem(this.bookmarkKey, JSON.stringify(list));
    return list.includes(id);
  }
};

/* ---------- header / nav wiring (runs on every page) ---------- */
function initHeader(){
  const toggle = document.getElementById("navToggle");
  const nav = document.getElementById("mainNav");
  if(toggle && nav){
    toggle.addEventListener("click", () => nav.classList.toggle("open"));
    nav.querySelectorAll("a").forEach(a => a.addEventListener("click", () => nav.classList.remove("open")));
  }

  const acct = document.getElementById("accountLink");
  if(acct){
    const user = REED.getUser();
    if(user){
      acct.setAttribute("href", "profile.html");
      acct.setAttribute("title", user.name);
      acct.innerHTML = avatarSVG();
    } else {
      acct.setAttribute("href", "login.html");
      acct.setAttribute("title", "Log in");
      acct.innerHTML = personIconSVG();
    }
  }

  // search -> manga list with query
  const searchForm = document.getElementById("searchForm");
  if(searchForm){
    searchForm.addEventListener("submit", e => {
      e.preventDefault();
      const q = searchForm.querySelector("input").value.trim();
      window.location.href = "manga-list.html" + (q ? ("?q=" + encodeURIComponent(q)) : "");
    });
  }
}

function personIconSVG(){
  return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20c1.4-4 4.2-6 7.5-6s6.1 2 7.5 6"/></svg>`;
}
function avatarSVG(){
  return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20c1.4-4 4.2-6 7.5-6s6.1 2 7.5 6"/></svg>`;
}

/* ---------- render helpers ---------- */
function starRow(rating){
  const full = Math.round(parseFloat(rating));
  let s = "";
  for(let i=0;i<5;i++) s += i < full ? "★" : "☆";
  return s;
}

function coverDiv(m, extraClass){
  return `<div class="cover ${extraClass||''}" style="background:${m.gradient}">
      <span class="cover-mark">${m.title}</span>
    </div>`;
}

function mangaCard(m, opts){
  opts = opts || {};
  const bookmarked = REED.isBookmarked(m.id);
  return `
  <a class="manga-card" href="manga-detail.html?id=${m.id}">
    ${opts.rank ? `<span class="rank-badge">${opts.rank}</span>` : ""}
    ${coverDiv(m)}
    ${opts.views ? `<span class="views-badge">${opts.views} views</span>` : ""}
    <div class="card-body">
      <h4>${m.title}</h4>
      <p class="desc">${m.synopsis}</p>
      <ul class="chapter-mini-list">
        <li><span><b>CHAPTER 101</b></span><span>2 hours ago</span></li>
        <li><span><b>CHAPTER 101</b></span><span>2 hours ago</span></li>
        <li><span><b>CHAPTER 101</b></span><span>2 hours ago</span></li>
      </ul>
    </div>
  </a>`;
}

function renderGrid(containerId, list, opts){
  const el = document.getElementById(containerId);
  if(!el) return;
  el.innerHTML = list.map((m,i) => mangaCard(m, opts && opts.ranked ? {...opts, rank: i+1, views: (277021 - i*8210).toLocaleString()} : opts)).join("");
}

function renderTrending(containerId){
  const el = document.getElementById(containerId);
  if(!el) return;
  el.innerHTML = TRENDING.map(m => `
    <li><a href="${MANGA.includes(m) ? 'manga-detail.html?id='+m.id : '#'}">
      <span class="trend-icon" style="background:${m.gradient}"></span>
      <span>${m.title}</span>
    </a></li>`).join("");
}

function renderGenreGrid(containerId, rows){
  const el = document.getElementById(containerId);
  if(!el) return;
  let html = "";
  for(let r=0;r<(rows||7);r++){
    GENRES.forEach(g => { html += `<a class="genre-tag link" href="genre.html?g=${encodeURIComponent(g)}">${g}</a>`; });
  }
  el.innerHTML = html;
}

function buildPagination(containerId, current, total){
  const el = document.getElementById(containerId);
  if(!el) return;
  function pageBtn(n){
    return `<button class="${n===current?'active':''}" data-page="${n}">${n}</button>`;
  }
  let html = `<button class="arrow" data-page="first">«</button><button class="arrow" data-page="prev">‹</button>`;
  html += pageBtn(1);
  if(current > 3) html += `<span class="dots">…</span>`;
  for(let n = Math.max(2,current-1); n <= Math.min(total-1,current+1); n++){
    if(n===1) continue;
    html += pageBtn(n);
  }
  if(current < total-2) html += `<span class="dots">…</span>`;
  if(total>1) html += pageBtn(total);
  html += `<button class="arrow" data-page="next">›</button><button class="arrow" data-page="last">»</button>`;
  el.innerHTML = html;
  el.querySelectorAll("button[data-page]").forEach(b => {
    b.addEventListener("click", () => {
      // prototype only: pagination is illustrative, keep user on page 1 data-set
      el.querySelectorAll("button").forEach(x=>x.classList.remove("active"));
      const target = b.dataset.page;
      if(!isNaN(target)) b.classList.add("active");
      window.scrollTo({top:0, behavior:"smooth"});
    });
  });
}

/* ---------- toast ---------- */
function showToast(msg, type){
  const t = document.createElement("div");
  t.className = "toast" + (type==="error" ? " error" : "");
  t.innerHTML = `${msg}<button class="close" aria-label="Dismiss">✕</button>`;
  document.body.appendChild(t);
  t.querySelector(".close").addEventListener("click", () => t.remove());
  setTimeout(() => t.remove(), 4000);
}

/* ---------- query params ---------- */
function qparam(name){
  return new URLSearchParams(window.location.search).get(name);
}

/* ---------- shared header / footer markup ---------- */
const NAV_ITEMS = [
  { href: "index.html", label: "HOME" },
  { href: "manga-list.html", label: "MANGA LIST" },
  { href: "popular.html", label: "POPULAR" },
  { href: "community.html", label: "COMMUNITY" }
];

function renderChrome(activeHref){
  const headerEl = document.getElementById("header");
  if(headerEl){
    headerEl.innerHTML = `
    <div class="container">
      <a href="index.html" class="logo">REED.</a>
      <form class="search" id="searchForm">
        <input type="text" placeholder="Start exploring" aria-label="Search manga" />
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
      </form>
      <nav class="main-nav" id="mainNav">
        ${NAV_ITEMS.map(n => `<a href="${n.href}" class="${n.href===activeHref?'active':''}">${n.label}</a>`).join("")}
      </nav>
      <a href="login.html" class="account-link" id="accountLink" aria-label="Account"></a>
      <button class="nav-toggle" id="navToggle" aria-label="Toggle menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>`;
  }

  const footerEl = document.getElementById("footer");
  if(footerEl){
    footerEl.innerHTML = `
    <div class="container">
      <div class="footer-grid">
        <div class="footer-about">
          <h3>REED.</h3>
          <p>Lorem ipsum dolor sit amet consectetur adipiscing elit. Quisque faucibus ex sapien vitae pellentesque sem placerat. Tempus leo eu aenean sed diam urna tempor. Pulvinar vivamus fringilla lacus nec metus bibendum egestas. Iaculis massa nisl malesuada lacinia integer nunc posuere. Ut hendrerit semper vel class</p>
        </div>
        <div class="footer-col">
          <h4>Quick Links</h4>
          <ul>
            <li><a href="index.html">Home</a></li>
            <li><a href="premium.html">Product</a></li>
            <li><a href="premium.html">Voucher</a></li>
            <li><a href="community.html">Review</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Contact Information</h4>
          <ul class="footer-contact">
            <li><span class="icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/></svg></span> @mr_jamaaal</li>
            <li><span class="icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span> rizalzmlps1@gmail.com</li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span>© 2025, REED. - All rights reserved.</span>
        <span class="links">
          <a href="#">Terms &amp; Conditions</a>
          <a href="#">Privacy Policy</a>
          <a href="#">Refund Policy</a>
        </span>
      </div>
    </div>`;
  }

  initHeader();
}

document.addEventListener("DOMContentLoaded", () => {
  if(!document.getElementById("header")) initHeader();
});
