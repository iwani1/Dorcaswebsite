/* Queen Dor's theme script. No dependencies.
 * Panels (search, bag, menu, filters, size guide), Shop panel, predictive search,
 * bag via the WooCommerce Store API, live catalogue filters, ring-size buttons,
 * quantity steppers and the product gallery.
 * Everything degrades to plain links and forms without JavaScript. */
(function () {
	"use strict";
	var C = window.QD || {};
	var I = C.i18n || {};
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var reduced = window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;
	var esc = function (s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };
	var body = document.body;
	var isCartPage = body.classList.contains("woocommerce-cart") || body.classList.contains("woocommerce-checkout");

	/* ---------- toast ---------- */
	var toastT;
	function toast(msg, isErr) {
		var t = $("#qd-toast");
		if (!t) return;
		t.textContent = msg;
		t.classList.toggle("is-error", !!isErr);
		t.classList.add("show");
		clearTimeout(toastT);
		toastT = setTimeout(function () { t.classList.remove("show"); }, 2600);
	}

	/* ---------- panels ---------- */
	var openEl = null, lastFocus = null;
	function openPanel(id) {
		var el = document.getElementById(id);
		if (!el) return false;
		if (openEl) closePanel(true);
		closeMega();
		lastFocus = document.activeElement;
		el.hidden = false;
		requestAnimationFrame(function () { el.classList.add("is-open"); });
		document.documentElement.classList.add("qd-locked");
		openEl = el;
		$$('[aria-controls="' + id + '"]').forEach(function (b) { b.setAttribute("aria-expanded", "true"); });
		var f = el.querySelector("[autofocus]") || el.querySelector("input, button, a[href]");
		if (f) setTimeout(function () { f.focus(); }, 60);
		if (id === "bag") loadCart(true);
		return true;
	}
	function closePanel(silent) {
		if (!openEl) return;
		var el = openEl;
		el.classList.remove("is-open");
		$$('[aria-controls="' + el.id + '"]').forEach(function (b) { b.setAttribute("aria-expanded", "false"); });
		setTimeout(function () { if (!el.classList.contains("is-open")) el.hidden = true; }, reduced ? 0 : 380);
		document.documentElement.classList.remove("qd-locked");
		openEl = null;
		if (!silent && lastFocus && lastFocus.focus) lastFocus.focus();
	}
	document.addEventListener("click", function (e) {
		var o = e.target.closest("[data-qd-open]");
		if (o) {
			var id = o.getAttribute("data-qd-open");
			if (id === "bag" && isCartPage) return; // follow the link to the cart page
			if (openPanel(id)) e.preventDefault();
			return;
		}
		if (e.target.closest("[data-qd-close]")) { e.preventDefault(); closePanel(); }
	});
	document.addEventListener("keydown", function (e) {
		if (e.key === "Escape") { if (openEl) closePanel(); else closeMega(true); }
		if (e.key === "Tab" && openEl) {
			var f = $$('a[href], button:not([disabled]), input:not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])', openEl).filter(function (x) { return x.offsetParent !== null; });
			if (!f.length) return;
			var first = f[0], last = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}
	});

	/* ---------- Shop panel (mega) ---------- */
	var megaBtns = $$(".nav-panel-btn"), megaT;
	function closeMega(focusBtn) {
		megaBtns.forEach(function (b) {
			if (b.getAttribute("aria-expanded") !== "true") return;
			var m = document.getElementById(b.getAttribute("aria-controls"));
			b.setAttribute("aria-expanded", "false");
			if (m) { m.classList.remove("is-open"); setTimeout(function () { if (!m.classList.contains("is-open")) m.hidden = true; }, 250); }
			if (focusBtn) b.focus();
		});
	}
	function openMega(b) {
		clearTimeout(megaT);
		megaBtns.forEach(function (x) { if (x !== b && x.getAttribute("aria-expanded") === "true") { x.setAttribute("aria-expanded", "false"); var mm = document.getElementById(x.getAttribute("aria-controls")); if (mm) { mm.classList.remove("is-open"); mm.hidden = true; } } });
		var m = document.getElementById(b.getAttribute("aria-controls"));
		if (!m) return;
		m.hidden = false;
		requestAnimationFrame(function () { m.classList.add("is-open"); });
		b.setAttribute("aria-expanded", "true");
	}
	megaBtns.forEach(function (b) {
		b.addEventListener("click", function () { b.getAttribute("aria-expanded") === "true" ? closeMega() : openMega(b); });
		b.addEventListener("mouseenter", function () { if (matchMedia("(hover: hover)").matches) openMega(b); });
	});
	var hdr = $("#site-header");
	if (hdr) {
		hdr.addEventListener("mouseleave", function () { megaT = setTimeout(function () { closeMega(); }, 150); });
		hdr.addEventListener("mouseenter", function () { clearTimeout(megaT); });
	}
	document.addEventListener("click", function (e) { if (!e.target.closest("#site-header")) closeMega(); });

	/* ---------- predictive search ---------- */
	var q = $("[data-qd-search]"), res = $("#qd-q-res"), hint = $("[data-qd-search-hint]"), sT, sAbort, active = -1;
	function hl(text, term) {
		var i = text.toLowerCase().indexOf(term.toLowerCase());
		return i < 0 ? esc(text) : esc(text.slice(0, i)) + "<mark>" + esc(text.slice(i, i + term.length)) + "</mark>" + esc(text.slice(i + term.length));
	}
	function runSearch() {
		var term = q.value.trim();
		active = -1;
		q.removeAttribute("aria-activedescendant");
		if (term.length < 2) { res.innerHTML = ""; q.setAttribute("aria-expanded", "false"); if (hint) hint.hidden = false; return; }
		if (hint) hint.hidden = true;
		if (sAbort) sAbort.abort();
		sAbort = window.AbortController ? new AbortController() : null;
		fetch(C.search + (C.search.indexOf("?") < 0 ? "?" : "&") + "q=" + encodeURIComponent(term), { signal: sAbort ? sAbort.signal : undefined, credentials: "same-origin" })
			.then(function (r) { return r.json(); })
			.then(function (rows) {
				if (!Array.isArray(rows) || !rows.length) { res.innerHTML = '<li class="none" role="presentation">' + esc(I.noResults) + "</li>"; }
				else {
					res.innerHTML = rows.map(function (p, n) {
						return '<li role="option" id="qd-opt-' + n + '" aria-selected="false" data-url="' + esc(p.url) + '">' +
							(p.img ? '<img src="' + esc(p.img) + '" alt="" loading="lazy">' : "<span></span>") +
							'<span><span>' + hl(p.name, term) + '</span><span class="sub">' + esc(p.sub) + "</span></span><span>" + esc(p.price) + "</span></li>";
					}).join("");
				}
				q.setAttribute("aria-expanded", "true");
			})
			.catch(function () {});
	}
	if (q && res) {
		q.addEventListener("input", function () { clearTimeout(sT); sT = setTimeout(runSearch, 160); });
		q.addEventListener("keydown", function (e) {
			var opts = $$('[role="option"]', res);
			if (e.key === "ArrowDown" || e.key === "ArrowUp") {
				if (!opts.length) return;
				e.preventDefault();
				active = e.key === "ArrowDown" ? (active + 1) % opts.length : (active - 1 + opts.length) % opts.length;
				opts.forEach(function (o, k) { o.setAttribute("aria-selected", k === active ? "true" : "false"); });
				q.setAttribute("aria-activedescendant", opts[active].id);
				opts[active].scrollIntoView({ block: "nearest" });
			} else if (e.key === "Enter" && active >= 0 && opts[active]) {
				e.preventDefault();
				location.href = opts[active].getAttribute("data-url");
			}
		});
		res.addEventListener("click", function (e) { var o = e.target.closest('[role="option"]'); if (o) location.href = o.getAttribute("data-url"); });
		document.addEventListener("click", function (e) {
			var s = e.target.closest("[data-qd-suggest]");
			if (s) { q.value = s.getAttribute("data-qd-suggest"); q.focus(); runSearch(); }
		});
	}

	/* ---------- bag: WooCommerce Store API ---------- */
	var nonce = C.storeNonce || "", cart = null;
	function api(path, method, data) {
		return fetch(C.rest + "wc/store/v1/" + path, {
			method: method || "GET",
			credentials: "same-origin",
			headers: { "Content-Type": "application/json", Nonce: nonce },
			body: data ? JSON.stringify(data) : undefined
		}).then(function (r) {
			var n = r.headers.get("Nonce");
			if (n) nonce = n;
			return r.json().then(function (j) { if (!r.ok) { var err = new Error(j && j.message ? j.message.replace(/<[^>]+>/g, "") : I.error); err.data = j; throw err; } return j; });
		});
	}
	function money(minor, cur) {
		cur = cur || (cart && cart.totals) || {};
		var d = cur.currency_minor_unit != null ? cur.currency_minor_unit : 2;
		var n = (parseInt(minor, 10) || 0) / Math.pow(10, d);
		var s = n.toLocaleString("en-GH", { minimumFractionDigits: d, maximumFractionDigits: d });
		return (cur.currency_prefix != null ? cur.currency_prefix : (C.currency ? C.currency.symbol : "")) + s + (cur.currency_suffix || "");
	}
	function setCount(n, bump) {
		$$("[data-qd-count]").forEach(function (b) {
			b.textContent = n; b.hidden = !n;
			if (bump) { b.classList.remove("bump"); void b.offsetWidth; b.classList.add("bump"); }
		});
	}
	function renderCart(c) {
		cart = c;
		setCount(c.items_count);
		var lines = $("[data-qd-bag-lines]"), foot = $("[data-qd-bag-foot]");
		if (!lines) return;
		if (!c.items.length) {
			lines.innerHTML = '<div class="bag-empty"><p>' + esc(I.empty) + '</p><a class="btn ghost" href="' + esc(C.shopUrl) + '">' + "Shop the collection" + "</a></div>";
			foot.innerHTML = "";
			return;
		}
		lines.innerHTML = c.items.map(function (it) {
			var img = it.images && it.images[0] ? '<img src="' + esc(it.images[0].thumbnail) + '" alt="">' : "<span></span>";
			var vari = (it.variation || []).map(function (v) { return esc(v.attribute) + " " + esc(v.value); }).join(" · ");
			var min = it.quantity_limits ? it.quantity_limits.minimum : 1, max = it.quantity_limits ? it.quantity_limits.maximum : 99;
			var name = document.createElement("textarea"); name.innerHTML = it.name;
			return '<div class="line">' + img + '<div><a class="nm" href="' + esc(it.permalink) + '">' + esc(name.value) + "</a>" +
				(vari ? '<span class="meta">' + vari + "</span>" : "") +
				'<div class="stepper" role="group" aria-label="Quantity for ' + esc(name.value) + '"><button type="button" data-qd-qty="-1" data-key="' + esc(it.key) + '" aria-label="Decrease"' + (it.quantity <= min ? " disabled" : "") + '>−</button><output>' + it.quantity + '</output><button type="button" data-qd-qty="1" data-key="' + esc(it.key) + '" aria-label="Increase"' + (it.quantity >= max ? " disabled" : "") + ">+</button></div></div>" +
				'<div class="end"><span>' + money(it.totals.line_total, it.totals) + '</span><br><button type="button" class="rm" data-qd-remove="' + esc(it.key) + '">Remove</button></div></div>';
		}).join("");
		var t = c.totals;
		foot.innerHTML = '<div class="tot-row"><span>Subtotal</span><span>' + money(t.total_items, t) + "</span></div>" +
			(parseInt(t.total_discount, 10) ? '<div class="tot-row"><span>Discount</span><span>−' + money(t.total_discount, t) + "</span></div>" : "") +
			'<a class="btn block" href="' + esc(C.checkout) + '">Checkout</a><a class="btn ghost block" href="' + esc(C.cartUrl) + '">View bag</a>' +
			'<p class="hint">Delivery is added at checkout once you enter your region.</p>';
	}
	var loading = null;
	function loadCart(force) {
		if (!C.storeNonce) return;
		if (!force && document.cookie.indexOf("woocommerce_items_in_cart") < 0) { setCount(0); return; }
		if (loading) return loading;
		loading = api("cart").then(renderCart).catch(function () {}).then(function () { loading = null; });
		return loading;
	}
	loadCart(false);
	window.addEventListener("pageshow", function (e) { if (e.persisted) loadCart(false); });

	function addToBag(payload, btn, label) {
		if (btn) btn.classList.add("is-loading");
		return api("cart/add-item", "POST", payload).then(function (c) {
			renderCart(c);
			setCount(c.items_count, true);
			toast((label || "Piece") + " " + I.added);
			if (btn) { btn.classList.remove("is-loading"); btn.classList.add("is-added"); setTimeout(function () { btn.classList.remove("is-added"); }, 1500); }
			if (body.classList.contains("single-product") && !isCartPage) setTimeout(function () { openPanel("bag"); }, 200);
			return c;
		}).catch(function (err) {
			if (btn) btn.classList.remove("is-loading");
			toast(err.message || I.error, true);
			throw err;
		});
	}

	document.addEventListener("click", function (e) {
		var a = e.target.closest("[data-qd-add]");
		if (a && C.storeNonce) {
			e.preventDefault();
			addToBag({ id: parseInt(a.getAttribute("data-qd-add"), 10), quantity: 1 }, a, a.getAttribute("data-name")).catch(function () { location.href = a.href; });
			return;
		}
		var qb = e.target.closest("[data-qd-qty]");
		if (qb && cart) {
			var key = qb.getAttribute("data-key"), it = cart.items.filter(function (x) { return x.key === key; })[0];
			if (!it) return;
			qb.disabled = true;
			api("cart/update-item", "POST", { key: key, quantity: it.quantity + parseInt(qb.getAttribute("data-qd-qty"), 10) }).then(renderCart).catch(function (err) { toast(err.message, true); renderCart(cart); });
			return;
		}
		var rm = e.target.closest("[data-qd-remove]");
		if (rm && cart) {
			var k = rm.getAttribute("data-qd-remove"), item = cart.items.filter(function (x) { return x.key === k; })[0];
			api("cart/remove-item", "POST", { key: k }).then(function (c) { renderCart(c); if (item) toast(item.name.replace(/<[^>]+>/g, "") + " " + I.removed); }).catch(function (err) { toast(err.message, true); });
		}
	});

	/* Product page form: add without leaving the page. */
	$$("form.cart").forEach(function (form) {
		var isVar = form.classList.contains("variations_form");
		var btn = form.querySelector(".single_add_to_cart_button");
		if (!btn || form.classList.contains("grouped_form")) return;
		/* Before WooCommerce's own handler (which shows a browser alert), point at the missing size. */
		function missingSizes() {
			var missing = $$("[data-qd-radios]", form).filter(function (fs) { return !fs.querySelector("input:checked"); });
			missing.forEach(function (fs) { var er = fs.querySelector("[data-qd-size-err]"); if (er) { er.hidden = false; er.textContent = I.chooseSize; } });
			if (missing.length) { var first = missing[0].querySelector("input:not(:disabled)"); if (first) first.focus(); return missing.length; }
			/* Swatches plugin (or plain selects): nothing chosen yet means no variation id. */
			var vid = form.querySelector('input[name="variation_id"]');
			if (!$$("[data-qd-radios]", form).length && vid && !parseInt(vid.value, 10)) {
				var er = form.querySelector("[data-qd-variation-err]");
				if (er) { er.hidden = false; er.textContent = I.chooseSize; }
				var target = form.querySelector(".variable-item:not(.disabled), select[name^='attribute_']");
				if (target && target.focus) target.focus();
				return 1;
			}
			return 0;
		}
		var hideVarErr = function () { var er = form.querySelector("[data-qd-variation-err]"); if (er) er.hidden = true; };
		form.addEventListener("change", hideVarErr);
		/* WooCommerce and swatches plugins announce a chosen option through jQuery events, which native listeners don't hear. */
		if (window.jQuery) window.jQuery(form).on("found_variation woocommerce_variation_has_changed", hideVarErr);
		if (isVar) btn.addEventListener("click", function (e) { if (missingSizes()) { e.preventDefault(); e.stopPropagation(); } }, true);
		if (!C.storeNonce) return;
		form.addEventListener("submit", function (e) {
			var qty = parseFloat((form.querySelector("input.qty") || { value: 1 }).value) || 1;
			var payload, title = (document.querySelector(".product_title") || {}).textContent || "";
			if (isVar) {
				var missing = $$("[data-qd-radios]", form).filter(function (fs) { return !fs.querySelector("input:checked"); });
				if (missing.length) {
					e.preventDefault();
					missing.forEach(function (fs) { var er = fs.querySelector("[data-qd-size-err]"); if (er) { er.hidden = false; er.textContent = I.chooseSize; } });
					var first = missing[0].querySelector("input"); if (first) first.focus();
					return;
				}
				var vid = parseInt((form.querySelector('input[name="variation_id"]') || { value: 0 }).value, 10);
				if (!vid) return; // let WooCommerce show its own message
				payload = { id: vid, quantity: qty, variation: $$('select[name^="attribute_"]', form).map(function (s) { return { attribute: s.getAttribute("data-attribute_name") || s.name, value: s.value }; }) };
			} else {
				var pid = parseInt(btn.value || (form.querySelector('[name="add-to-cart"]') || {}).value, 10);
				if (!pid) return;
				payload = { id: pid, quantity: qty };
			}
			e.preventDefault();
			if (btn.classList.contains("disabled")) return;
			addToBag(payload, btn, title.trim()).catch(function () {});
		});
	});

	/* ---------- ring sizes: radios drive WooCommerce's select ---------- */
	$$("[data-qd-radios]").forEach(function (fs) {
		var name = fs.getAttribute("data-qd-radios");
		var form = fs.closest("form");
		var sel = form && form.querySelector('select[name="' + name + '"]');
		if (!sel) return;
		fs.addEventListener("change", function (e) {
			if (!e.target.matches('input[type="radio"]')) return;
			sel.value = e.target.value;
			sel.dispatchEvent(new Event("change", { bubbles: true }));
			var er = fs.querySelector("[data-qd-size-err]"); if (er) er.hidden = true;
		});
		function sync() {
			$$('input[type="radio"]', fs).forEach(function (r) {
				var opt = sel.querySelector('option[value="' + (window.CSS && CSS.escape ? CSS.escape(r.value) : r.value) + '"]');
				r.disabled = !opt || opt.disabled;
				r.checked = sel.value === r.value;
			});
		}
		sel.addEventListener("change", sync);
		if (window.jQuery) window.jQuery(form).on("woocommerce_update_variation_values reset_data", function () { setTimeout(sync, 0); });
	});

	/* ---------- quantity steppers ---------- */
	function steppers(root) {
		$$(".quantity", root).forEach(function (q) {
			var input = q.querySelector("input.qty");
			if (!input || input.type === "hidden" || q.querySelector(".qd-step")) return;
			var mk = function (d, label) { var b = document.createElement("button"); b.type = "button"; b.className = "qd-step"; b.textContent = d > 0 ? "+" : "−"; b.setAttribute("aria-label", label); b.addEventListener("click", function () {
				var step = parseFloat(input.step) || 1, min = input.min !== "" ? parseFloat(input.min) : 1, max = input.max !== "" ? parseFloat(input.max) : Infinity;
				var v = Math.min(max, Math.max(min, (parseFloat(input.value) || min) + d * step));
				input.value = v; input.dispatchEvent(new Event("change", { bubbles: true }));
			}); return b; };
			q.insertBefore(mk(-1, "Decrease quantity"), input);
			q.appendChild(mk(1, "Increase quantity"));
		});
	}
	steppers(document);

	/* ---------- gallery ---------- */
	$$("[data-qd-gallery]").forEach(function (g) {
		var zoom = g.querySelector("[data-qd-zoom]"), img = zoom && zoom.querySelector("img");
		g.addEventListener("click", function (e) {
			var t = e.target.closest(".thumbs button");
			if (!t || !img) return;
			$$(".thumbs button", g).forEach(function (b) { b.setAttribute("aria-current", b === t ? "true" : "false"); });
			img.src = t.getAttribute("data-full");
			if (t.getAttribute("data-srcset")) img.srcset = t.getAttribute("data-srcset");
			zoom.href = t.getAttribute("data-full");
		});
		if (!zoom || reduced) return;
		zoom.addEventListener("pointermove", function (e) {
			if (e.pointerType !== "mouse") return;
			var r = zoom.getBoundingClientRect();
			img.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + "% " + ((e.clientY - r.top) / r.height * 100) + "%";
			zoom.classList.add("is-zoomed");
		});
		zoom.addEventListener("pointerleave", function () { zoom.classList.remove("is-zoomed"); });
		zoom.addEventListener("click", function (e) { if (matchMedia("(hover: hover)").matches) e.preventDefault(); });
	});

	/* ---------- live catalogue filters ---------- */
	var results = $("[data-qd-results]");
	function urlFromForm(form) {
		var fd = new FormData(form), p = new URLSearchParams();
		fd.forEach(function (v, k) { if (v !== "") p.append(k, v); });
		var base = form.getAttribute("action");
		var s = p.toString();
		return base + (s ? (base.indexOf("?") < 0 ? "?" : "&") + s : "");
	}
	function swap(url, push) {
		if (!results) { location.href = url; return; }
		results.classList.add("is-updating");
		fetch(url, { credentials: "same-origin", headers: { "X-Requested-With": "qd-filters" } })
			.then(function (r) { return r.text(); })
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, "text/html");
				var nr = doc.querySelector("[data-qd-results]");
				if (!nr) { location.href = url; return; }
				results.innerHTML = nr.innerHTML;
				var side = $(".filters-side"), nside = doc.querySelector(".filters-side");
				if (side && nside && !side.contains(document.activeElement)) side.innerHTML = nside.innerHTML;
				var mob = $("#filters .drawer-bd"), nmob = doc.querySelector("#filters .drawer-bd");
				if (mob && nmob && !(openEl && openEl.id === "filters")) mob.innerHTML = nmob.innerHTML;
				var cnt = $("[data-qd-count-text]");
				var cb = $("[data-qd-count-btn]");
				if (cb && cnt) cb.textContent = "Show " + cnt.textContent;
				steppers(results);
				if (push) history.pushState({ qd: 1 }, "", url);
				results.classList.remove("is-updating");
			})
			.catch(function () { location.href = url; });
	}
	document.addEventListener("change", function (e) {
		var f = e.target.closest("[data-qd-filters]") || (e.target.matches("[data-qd-sort]") ? e.target.form : null);
		if (!f) return;
		swap(urlFromForm(f), true);
	});
	document.addEventListener("click", function (e) {
		var a = e.target.closest("[data-qd-results] .active-chips a, [data-qd-results] .woocommerce-pagination a");
		if (!a || !results) return;
		e.preventDefault();
		swap(a.href, true);
		if (a.closest(".woocommerce-pagination")) results.scrollIntoView({ behavior: reduced ? "auto" : "smooth" });
	});
	window.addEventListener("popstate", function () { if (results) swap(location.href, false); });
	var cb0 = $("[data-qd-count-btn]"), ct0 = $("[data-qd-count-text]");
	if (cb0 && ct0) cb0.textContent = "Show " + ct0.textContent;
})();
