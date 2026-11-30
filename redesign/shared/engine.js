/* Queen Dor's redesign: shared prototype engine.
   Handles data, cart, wishlist, filters, search, routing and form validation.
   Each concept supplies its own templates and styling through QD.mount().
   PROTOTYPE ONLY: cart lives in this browser, no payment is taken, no order is sent. */
(function () {
  const D = window.QD_DATA;
  const QD = (window.QD = { data: D });
  const byId = new Map(D.products.map(p => [p.id, p]));
  const bySlug = new Map(D.products.map(p => [p.slug, p]));
  QD.product = s => bySlug.get(s) || byId.get(+s);
  QD.catName = slug => (D.categories.find(c => c.slug === slug) || {}).name || slug;

  /* ---------- helpers ---------- */
  const esc = s => String(s == null ? "" : s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  QD.esc = esc;
  QD.money = n => "₵" + Number(n).toLocaleString("en-GH", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  QD.imgBase = "../assets/img/";
  /* Responsive image: WebP at 480 and 960 wide, explicit width/height so the browser reserves space (CLS). */
  QD.img = (p, opts = {}) => {
    const { sizes = "(min-width: 900px) 33vw, 50vw", eager = false, cls = "", alt, pos } = opts;
    const w = 960, h = Math.round(960 / p.ratio);
    const a = alt != null ? alt : `${p.name}, ${p.material.toLowerCase()}`;
    return `<img class="${cls}" src="${QD.imgBase}${p.img}-960.webp" srcset="${QD.imgBase}${p.img}-480.webp 480w, ${QD.imgBase}${p.img}-960.webp 960w" sizes="${sizes}" width="${w}" height="${h}" alt="${esc(a)}" ${eager ? 'fetchpriority="high"' : 'loading="lazy"'} decoding="async"${pos ? ` style="object-position:${pos}"` : ""}>`;
  };
  QD.badge = p => (p.isNew ? "New" : p.featured ? "Featured" : p.cat === "sets" ? "Gift set" : "");

  /* ---------- storage (per concept, never required) ---------- */
  let ns = "qd";
  const load = (k, d) => { try { const v = localStorage.getItem(ns + ":" + k); return v ? JSON.parse(v) : d; } catch (e) { return d; } };
  const save = (k, v) => { try { localStorage.setItem(ns + ":" + k, JSON.stringify(v)); } catch (e) {} };

  /* ---------- cart ---------- */
  const listeners = [];
  const cart = (QD.cart = {
    lines: [],
    key: l => l.id + "|" + (l.size || ""),
    add(id, size, qty = 1) {
      const k = id + "|" + (size || "");
      const l = this.lines.find(x => this.key(x) === k);
      if (l) l.qty = Math.min(10, l.qty + qty); else this.lines.push({ id, size: size || "", qty });
      this.commit();
    },
    setQty(k, q) { const l = this.lines.find(x => this.key(x) === k); if (!l) return; l.qty = Math.max(1, Math.min(10, q)); this.commit(); },
    remove(k) { this.lines = this.lines.filter(x => this.key(x) !== k); this.commit(); },
    clear() { this.lines = []; this.commit(); },
    count() { return this.lines.reduce((a, l) => a + l.qty, 0); },
    items() { return this.lines.map(l => ({ ...l, key: this.key(l), p: byId.get(l.id) })).filter(x => x.p); },
    subtotal() { return this.items().reduce((a, l) => a + l.p.price * l.qty, 0); },
    discount: null,
    discountAmount() { return this.discount ? Math.round(this.subtotal() * this.discount.pct) / 100 : 0; },
    commit() { save("cart", this.lines); save("disc", this.discount); listeners.forEach(f => f(this)); }
  });
  QD.onCart = f => listeners.push(f);
  /* Prototype-only code so the promo field can be exercised. Not a real offer. */
  QD.applyCode = code => {
    const c = String(code || "").trim().toUpperCase();
    if (!c) return { ok: false, msg: "Enter a code." };
    if (c === "DEMO10") { cart.discount = { code: c, pct: 10 }; cart.commit(); return { ok: true, msg: "DEMO10 applied: 10% off (prototype code)." }; }
    return { ok: false, msg: `“${c}” isn't a valid code. Try DEMO10 in this prototype.` };
  };

  /* ---------- wishlist & recently viewed ---------- */
  QD.wish = new Set();
  QD.toggleWish = id => { QD.wish.has(id) ? QD.wish.delete(id) : QD.wish.add(id); save("wish", [...QD.wish]); return QD.wish.has(id); };
  QD.recent = [];
  QD.markViewed = id => { QD.recent = [id, ...QD.recent.filter(x => x !== id)].slice(0, 6); save("recent", QD.recent); };

  /* ---------- filtering ---------- */
  QD.filters = { cat: "", symbol: [], material: [], price: "", sort: "featured", tag: "" };
  QD.priceBands = [
    { id: "u150", label: "Under ₵150", test: p => p.price < 150 },
    { id: "150-300", label: "₵150 – ₵300", test: p => p.price >= 150 && p.price <= 300 },
    { id: "o300", label: "Over ₵300", test: p => p.price > 300 }
  ];
  QD.allSymbols = [...new Set(D.products.flatMap(p => p.symbols))];
  QD.allMaterials = [...new Set(D.products.map(p => p.material))];
  QD.filtered = (f = QD.filters) => {
    let r = D.products.filter(p =>
      (!f.cat || p.cat === f.cat) &&
      (!f.tag || p.tags.includes(f.tag)) &&
      (!f.symbol.length || p.symbols.some(s => f.symbol.includes(s))) &&
      (!f.material.length || f.material.includes(p.material)) &&
      (!f.price || QD.priceBands.find(b => b.id === f.price).test(p)));
    const s = f.sort;
    if (s === "price-asc") r.sort((a, b) => a.price - b.price);
    else if (s === "price-desc") r.sort((a, b) => b.price - a.price);
    else if (s === "new") r.sort((a, b) => (b.isNew | 0) - (a.isNew | 0) || b.id - a.id);
    else r.sort((a, b) => (b.featured | 0) - (a.featured | 0));
    return r;
  };
  QD.activeFilterCount = () => QD.filters.symbol.length + QD.filters.material.length + (QD.filters.price ? 1 : 0) + (QD.filters.tag ? 1 : 0);
  QD.resetFilters = () => Object.assign(QD.filters, { symbol: [], material: [], price: "", tag: "" });

  /* ---------- search: names, categories, symbols and what they mean ---------- */
  QD.search = q => {
    q = q.trim().toLowerCase();
    if (q.length < 2) return [];
    return D.products.map(p => {
      const sym = p.symbols.map(s => (s + " " + (D.symbols[s] ? D.symbols[s].means + " " + D.symbols[s].words : ""))).join(" ").toLowerCase();
      let score = 0;
      if (p.name.toLowerCase().includes(q)) score += 3;
      if (sym.includes(q)) score += 2;
      if ((QD.catName(p.cat) + " " + p.material + " " + p.tags.join(" ")).toLowerCase().includes(q)) score += 1;
      return { p, score };
    }).filter(x => x.score).sort((a, b) => b.score - a.score).slice(0, 6).map(x => x.p);
  };
  QD.suggestions = ["Sankofa", "Gift sets", "Rings", "patience", "faith"];

  /* ---------- routing: #home, #shop, #shop-rings, #product-<slug>, #cart, #checkout, #done ---------- */
  QD.route = () => {
    const h = (location.hash || "#home").slice(1);
    if (h.startsWith("product-")) return { view: "product", arg: h.slice(8) };
    if (h.startsWith("shop")) return { view: "shop", arg: h.slice(5) };
    if (["cart", "checkout", "done", "wishlist", "system"].includes(h)) return { view: h };
    return { view: "home" };
  };
  QD.go = h => { if (location.hash === "#" + h) render(); else location.hash = h; };

  let cfg;
  function render() {
    const r = QD.route();
    const main = document.getElementById("main");
    if (r.view === "shop") { QD.filters.cat = D.categories.some(c => c.slug === r.arg) ? r.arg : ""; }
    if (r.view === "product") { const p = QD.product(r.arg); if (!p) { QD.go("shop"); return; } QD.markViewed(p.id); }
    const view = cfg.views[r.view] || cfg.views.home;
    main.innerHTML = view(r);
    document.title = (main.querySelector("h1") ? main.querySelector("h1").textContent.trim() + " · " : "") + cfg.title;
    document.body.dataset.view = r.view;
    if (cfg.after) cfg.after(r);
    if (!render.first) { const h1 = main.querySelector("h1"); if (h1) { h1.tabIndex = -1; h1.focus({ preventScroll: true }); } window.scrollTo(0, 0); }
    render.first = false;
    closeAllPanels();
  }
  render.first = true;
  QD.render = render;
  QD.renderGrid = () => {
    const g = document.querySelector("[data-grid]");
    if (!g || !cfg.grid) return;
    g.classList.add("is-updating");
    const list = QD.filtered();
    g.innerHTML = cfg.grid(list);
    const n = document.querySelector("[data-count]");
    if (n) n.textContent = list.length + (list.length === 1 ? " piece" : " pieces");
    requestAnimationFrame(() => g.classList.remove("is-updating"));
    if (cfg.afterGrid) cfg.afterGrid(list);
  };

  QD.announce = msg => { const l = document.getElementById("live"); if (l) { l.textContent = ""; setTimeout(() => (l.textContent = msg), 30); } };

  /* ---------- panels: drawers, modals, menus with focus trap + Esc ---------- */
  let openPanel = null, lastFocus = null;
  QD.open = id => {
    const el = document.getElementById(id);
    if (!el) return;
    closeAllPanels();
    lastFocus = document.activeElement;
    el.hidden = false;
    requestAnimationFrame(() => el.classList.add("is-open"));
    document.documentElement.classList.add("panel-open");
    openPanel = el;
    document.querySelectorAll(`[aria-controls="${id}"]`).forEach(b => b.setAttribute("aria-expanded", "true"));
    const f = el.querySelector("[autofocus]") || el.querySelector("input, button, a[href]");
    if (f) setTimeout(() => f.focus(), 50);
  };
  QD.close = () => {
    if (!openPanel) return;
    const el = openPanel;
    el.classList.remove("is-open");
    document.querySelectorAll(`[aria-controls="${el.id}"]`).forEach(b => b.setAttribute("aria-expanded", "false"));
    const done = () => { if (!el.classList.contains("is-open")) el.hidden = true; };
    const rm = matchMedia("(prefers-reduced-motion: reduce)").matches;
    rm ? done() : setTimeout(done, 320);
    document.documentElement.classList.remove("panel-open");
    openPanel = null;
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  };
  function closeAllPanels() { if (openPanel) QD.close(); }
  document.addEventListener("keydown", e => {
    if (e.key === "Escape" && openPanel) { QD.close(); }
    if (e.key === "Tab" && openPanel) {
      const f = [...openPanel.querySelectorAll('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])')].filter(x => x.offsetParent !== null);
      if (!f.length) return;
      const first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  /* ---------- delegated actions ---------- */
  document.addEventListener("click", e => {
    const t = e.target.closest("[data-act]");
    if (!t) { if (e.target.matches("[data-backdrop]")) QD.close(); return; }
    const act = t.dataset.act, id = +t.dataset.id;
    if (act === "open") { e.preventDefault(); QD.open(t.getAttribute("aria-controls")); }
    else if (act === "close") { e.preventDefault(); QD.close(); }
    else if (act === "add") {
      e.preventDefault();
      const p = byId.get(id);
      const scope = t.closest("[data-buy]") || document;
      let size = "";
      if (p.sizes) {
        const chosen = scope.querySelector(`input[name="size-${id}"]:checked`);
        const err = scope.querySelector(`[data-size-err="${id}"]`);
        if (!chosen) {
          if (err) { err.hidden = false; err.textContent = "Choose a ring size first."; }
          const first = scope.querySelector(`input[name="size-${id}"]`);
          if (first) first.focus(); else QD.go("product-" + p.slug);
          return;
        }
        if (err) err.hidden = true;
        size = chosen.value;
      }
      const qi = scope.querySelector(`[data-qty-input="${id}"]`);
      cart.add(id, size, qi ? Math.max(1, +qi.value || 1) : 1);
      QD.announce(`${p.name}${size ? ", size " + size : ""} added to your bag.`);
      if (cfg.onAdded) cfg.onAdded(p, t, size);
    }
    else if (act === "inc" || act === "dec") {
      const l = cart.lines.find(x => cart.key(x) === t.dataset.key);
      if (l) cart.setQty(t.dataset.key, l.qty + (act === "inc" ? 1 : -1));
    }
    else if (act === "remove") {
      const it = cart.items().find(x => x.key === t.dataset.key);
      cart.remove(t.dataset.key);
      if (it) QD.announce(`${it.p.name} removed from your bag.`);
    }
    else if (act === "wish") {
      const on = QD.toggleWish(id);
      t.setAttribute("aria-pressed", on);
      QD.announce(on ? "Saved to your wishlist." : "Removed from your wishlist.");
    }
    else if (act === "pqty") {
      const i = document.querySelector(`[data-qty-input="${id}"]`);
      if (i) i.value = Math.max(1, Math.min(10, (+i.value || 1) + (+t.dataset.step)));
    }
    else if (act === "reset-filters") { QD.resetFilters(); syncFilterInputs(); QD.renderGrid(); }
    else if (act === "remove-filter") {
      const [k, v] = t.dataset.f.split(":");
      if (Array.isArray(QD.filters[k])) QD.filters[k] = QD.filters[k].filter(x => x !== v); else QD.filters[k] = "";
      syncFilterInputs(); QD.renderGrid();
    }
    else if (act === "thumb") {
      const g = t.closest("[data-gallery]");
      g.querySelectorAll("[data-act=thumb]").forEach(b => b.setAttribute("aria-current", b === t ? "true" : "false"));
      const big = g.querySelector("[data-zoom] img");
      big.style.objectPosition = t.dataset.pos;
      big.style.transform = t.dataset.scale ? `scale(${t.dataset.scale})` : "";
    }
    else if (act === "apply-code") {
      const i = document.getElementById("promo");
      const r = QD.applyCode(i ? i.value : "");
      const m = document.querySelector("[data-promo-msg]");
      if (m) { m.textContent = r.msg; m.dataset.ok = r.ok; }
    }
    else if (act === "go") { e.preventDefault(); QD.go(t.dataset.to); }
  });

  /* Filters: any form[data-filters] with inputs named symbol / material / price / tag and select sort */
  document.addEventListener("change", e => {
    const f = e.target.closest("[data-filters]");
    if (f) {
      const fd = new FormData(f);
      QD.filters.symbol = fd.getAll("symbol");
      QD.filters.material = fd.getAll("material");
      QD.filters.price = fd.get("price") || "";
      if (f.querySelector("[name=tag]")) QD.filters.tag = fd.get("tag") || "";
      if (f.querySelector("[name=sort]")) QD.filters.sort = fd.get("sort") || "featured";
      syncFilterInputs(f);
      QD.renderGrid();
    }
    if (e.target.matches("[data-sort]")) { QD.filters.sort = e.target.value; syncFilterInputs(); QD.renderGrid(); }
    if (e.target.matches("input[name^=size-]")) { const err = document.querySelector(`[data-size-err="${e.target.name.slice(5)}"]`); if (err) err.hidden = true; }
  });
  function syncFilterInputs(except) {
    document.querySelectorAll("[data-filters]").forEach(f => {
      if (f === except) return;
      f.querySelectorAll("input").forEach(i => {
        const v = QD.filters[i.name];
        if (i.type === "checkbox") i.checked = Array.isArray(v) && v.includes(i.value);
        else if (i.type === "radio") i.checked = (v || "") === i.value;
      });
      const s = f.querySelector("[name=sort]"); if (s) s.value = QD.filters.sort;
    });
    document.querySelectorAll("[data-sort]").forEach(s => (s.value = QD.filters.sort));
  }
  QD.syncFilters = syncFilterInputs;

  /* ---------- predictive search (combobox pattern) ---------- */
  document.addEventListener("input", e => {
    const i = e.target.closest("[data-search]");
    if (!i) return;
    const box = document.getElementById(i.getAttribute("aria-controls"));
    const q = i.value;
    const res = QD.search(q);
    i.dataset.active = "-1";
    if (q.trim().length < 2) { box.innerHTML = cfg.searchEmpty ? cfg.searchEmpty() : ""; i.setAttribute("aria-expanded", box.innerHTML ? "true" : "false"); return; }
    box.innerHTML = res.length
      ? res.map((p, n) => cfg.searchItem(p, n, q)).join("")
      : `<li class="search-none" role="presentation">Nothing for “${esc(q)}”. Try a symbol, like Sankofa, or a meaning, like patience.</li>`;
    i.setAttribute("aria-expanded", "true");
  });
  document.addEventListener("keydown", e => {
    const i = e.target.closest("[data-search]");
    if (!i) return;
    const box = document.getElementById(i.getAttribute("aria-controls"));
    const opts = [...box.querySelectorAll("[role=option]")];
    let n = +i.dataset.active;
    if (e.key === "ArrowDown" || e.key === "ArrowUp") {
      e.preventDefault();
      if (!opts.length) return;
      n = e.key === "ArrowDown" ? (n + 1) % opts.length : (n - 1 + opts.length) % opts.length;
      opts.forEach((o, k) => o.setAttribute("aria-selected", k === n));
      i.setAttribute("aria-activedescendant", opts[n].id);
      i.dataset.active = n;
    } else if (e.key === "Enter") {
      e.preventDefault();
      if (n >= 0 && opts[n]) opts[n].click();
      else if (opts[0]) opts[0].click();
    }
  });
  QD.searchFocus = i => { const box = document.getElementById(i.getAttribute("aria-controls")); if (!i.value && cfg.searchEmpty) { box.innerHTML = cfg.searchEmpty(); i.setAttribute("aria-expanded", "true"); } };
  document.addEventListener("focusin", e => { const i = e.target.closest("[data-search]"); if (i) QD.searchFocus(i); });

  /* ---------- hover zoom on product image (pointer only, off for reduced motion) ---------- */
  document.addEventListener("pointermove", e => {
    const z = e.target.closest("[data-zoom]");
    if (!z || e.pointerType !== "mouse" || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const r = z.getBoundingClientRect(), img = z.querySelector("img");
    img.style.transformOrigin = `${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`;
    z.classList.add("is-zoomed");
  });
  document.addEventListener("pointerout", e => { const z = e.target.closest("[data-zoom]"); if (z && !z.contains(e.relatedTarget)) z.classList.remove("is-zoomed"); });

  /* ---------- form validation (newsletter + checkout) ---------- */
  const rules = {
    required: v => v.trim() ? "" : "This is required.",
    email: v => !v.trim() || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? "" : "Enter an email like ama@example.com.",
    phone: v => !v.trim() || /^(\+?233|0)[235]\d{8}$/.test(v.replace(/[\s-]/g, "")) ? "" : "Enter a Ghana number, like 054 636 9625.",
    choice: (v, el, form) => form.querySelector(`[name="${el.name}"]:checked`) ? "" : "Choose one."
  };
  QD.validate = form => {
    const errs = [];
    const seen = new Set();
    form.querySelectorAll("[data-rules]").forEach(el => {
      if (el.closest("[hidden]") || seen.has(el.name)) return;
      seen.add(el.name);
      const msg = el.dataset.rules.split(" ").filter(Boolean).map(r => rules[r](el.value || "", el, form)).find(Boolean) || "";
      const out = form.querySelector(`[data-err-for="${el.name}"]`);
      const group = el.closest("[role=radiogroup]") || el;
      group.setAttribute("aria-invalid", msg ? "true" : "false");
      if (out) { out.textContent = msg; out.hidden = !msg; }
      if (msg) errs.push({ el, msg, label: el.dataset.label || el.name });
    });
    const sum = form.querySelector("[data-err-summary]");
    if (sum) {
      sum.hidden = !errs.length;
      sum.innerHTML = errs.length ? `<p><strong>Please fix ${errs.length} ${errs.length === 1 ? "thing" : "things"}:</strong></p><ul>${errs.map(x => `<li><a href="#${x.el.id}">${esc(x.label)}: ${esc(x.msg)}</a></li>`).join("")}</ul>` : "";
      if (errs.length) sum.focus();
    }
    return !errs.length;
  };
  document.addEventListener("click", e => {
    const a = e.target.closest("[data-err-summary] a");
    if (a) { e.preventDefault(); const el = document.getElementById(a.getAttribute("href").slice(1)); if (el) el.focus(); }
  });
  document.addEventListener("submit", e => {
    const f = e.target;
    if (f.matches("[data-newsletter]")) {
      e.preventDefault();
      const ok = QD.validate(f);
      const m = f.querySelector("[data-form-msg]");
      if (ok && m) { m.hidden = false; m.textContent = "Thank you. In the live site this would subscribe you through MailPoet; nothing was sent from this prototype."; f.reset(); }
    }
    if (f.matches("[data-checkout]")) {
      e.preventDefault();
      if (!cart.count()) { QD.go("shop"); return; }
      if (!QD.validate(f)) return;
      const fd = new FormData(f);
      const ship = D.shipping.find(s => s.id === fd.get("ship"));
      QD.lastOrder = {
        ref: "QD-DEMO-" + String(Date.now()).slice(-5),
        name: fd.get("first"), email: fd.get("email"), ship, pay: fd.get("pay"),
        items: cart.items(), subtotal: cart.subtotal(), discount: cart.discountAmount(), total: QD.total(ship)
      };
      cart.discount = null; cart.clear();
      QD.go("done");
    }
  });
  document.addEventListener("focusout", e => {
    const el = e.target;
    if (el.matches && el.matches("[data-rules]") && el.value) {
      const f = el.closest("form"); const out = f && f.querySelector(`[data-err-for="${el.name}"]`);
      const msg = el.dataset.rules.split(" ").filter(r => r && r !== "choice").map(r => rules[r](el.value, el, f)).find(Boolean) || "";
      el.setAttribute("aria-invalid", msg ? "true" : "false");
      if (out) { out.textContent = msg; out.hidden = !msg; }
    }
  });
  document.addEventListener("change", e => {
    if (e.target.name === "ship") { const s = document.querySelector("[data-ship-total]"); if (s) s.innerHTML = QD.totalsHTML(D.shipping.find(x => x.id === e.target.value)); }
  });
  QD.total = ship => cart.subtotal() - cart.discountAmount() + (ship ? ship.cost : 0);
  QD.totalsHTML = ship => `
    <div class="tot-row"><span>Subtotal</span><span>${QD.money(cart.subtotal())}</span></div>
    ${cart.discount ? `<div class="tot-row"><span>Discount (${esc(cart.discount.code)})</span><span>−${QD.money(cart.discountAmount())}</span></div>` : ""}
    <div class="tot-row"><span>Delivery</span><span>${ship ? (ship.cost ? QD.money(ship.cost) : "Free") : "Choose at checkout"}</span></div>
    <div class="tot-row tot-grand"><span>Total</span><span>${QD.money(QD.total(ship))}</span></div>`;

  /* ---------- shared form fragments ---------- */
  QD.field = (id, label, rulesStr, attrs = "", hint = "") => `
    <div class="field">
      <label for="${id}">${label}${/required/.test(rulesStr) ? "" : ' <span class="opt">(optional)</span>'}</label>
      ${hint ? `<p class="hint" id="${id}-hint">${hint}</p>` : ""}
      <input id="${id}" name="${id}" data-rules="${rulesStr}" data-label="${label}" aria-describedby="${id}-err${hint ? " " + id + "-hint" : ""}" ${attrs}>
      <p class="err" id="${id}-err" data-err-for="${id}" hidden></p>
    </div>`;
  QD.sizePicker = p => p.sizes ? `
    <fieldset class="sizes">
      <legend>Ring size (UK) <a href="#size-guide" class="size-guide-link" data-act="open" aria-controls="size-guide">Size guide</a></legend>
      <div class="size-opts">${p.sizes.map(s => `<label class="size"><input type="radio" name="size-${p.id}" value="${s}"><span>${s}</span></label>`).join("")}</div>
      <p class="err" data-size-err="${p.id}" role="alert" hidden></p>
      <p class="hint">Between sizes? Size up. Other sizes made to order.</p>
    </fieldset>` : "";
  QD.sizeGuideRows = [["L", "51.8"], ["N", "54.4"], ["P", "56.9"], ["R", "59.5"], ["T", "62.1"], ["V", "64.6"]];
  QD.related = (p, n = 4) => D.products.filter(x => x.id !== p.id && (x.symbols.some(s => p.symbols.includes(s)) || x.cat === p.cat)).slice(0, n);
  QD.pairWith = p => {
    const map = { 1464: 1467, 1467: 1464, 1465: 9572, 1466: 1464, 1468: 1469, 1469: 1468, 1463: 1467, 1462: 1463, 1461: 1466, 1470: 1467 };
    return byId.get(map[p.id]) || D.products.find(x => x.cat !== p.cat && x.price <= 220);
  };
  /* Gallery "views": the store has one photo per product, so the prototype shows crops of it.
     Production needs 3–5 real photos per piece (on-body, detail, packaging). */
  QD.views = [{ pos: "50% 50%", scale: "", label: "Full view" }, { pos: "50% 30%", scale: "1.8", label: "Detail, top" }, { pos: "50% 75%", scale: "1.8", label: "Detail, lower" }];

  /* ---------- boot ---------- */
  QD.mount = c => {
    cfg = c;
    ns = "qd-" + c.key;
    cart.lines = load("cart", []);
    cart.discount = load("disc", null);
    QD.wish = new Set(load("wish", []));
    QD.recent = load("recent", []);
    if (c.onCart) QD.onCart(c.onCart);
    window.addEventListener("hashchange", render);
    render();
    if (c.onCart) c.onCart(cart);
  };
})();
