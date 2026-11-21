/* ========== Nakama Bridge - interaksi ========== */
(function () {
  "use strict";

  /* ---- Toggle tampil/sembunyikan sandi (ikon mata SVG) ---- */
  var EYE_OPEN = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"/><path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.8 21.8 0 0 1-3.17 4.26"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

  document.querySelectorAll(".pass-toggle").forEach(function (btn) {
    btn.setAttribute("tabindex", "-1");
    btn.setAttribute("aria-pressed", "false");
    btn.setAttribute("aria-label", "Tampilkan kata sandi");
    btn.innerHTML = EYE_OPEN;
    btn.addEventListener("click", function () {
      var input = btn.parentElement.querySelector("input");
      if (!input) return;
      var show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.innerHTML = show ? EYE_OFF : EYE_OPEN;
      btn.setAttribute("aria-pressed", show ? "true" : "false");
      btn.setAttribute("aria-label", show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
      input.focus();
    });
  });

  /* ---- Tabs login: navigasi via link (server-side), tak perlu JS ---- */

  /* ---- Timer napas 4-7-8 ---- */
  var breathBtn = document.getElementById("breathStart");
  if (breathBtn) {
    var phases = [
      { name: "Tarik Napas", sec: 4, cls: "inhale" },
      { name: "Tahan", sec: 7, cls: "inhale" },
      { name: "Hembuskan", sec: 8, cls: "exhale" }
    ];
    var ring = document.getElementById("breathRing");
    var num = document.getElementById("breathNum");
    var phase = document.getElementById("breathPhase");
    var timer = null;
    var running = false;

    breathBtn.addEventListener("click", function () {
      if (running) {
        clearInterval(timer);
        running = false;
        breathBtn.textContent = "Mulai Latihan Napas";
        ring.classList.remove("inhale", "exhale");
        return;
      }
      running = true;
      breathBtn.textContent = "Berhenti";
      var i = 0, left = phases[0].sec;
      num.textContent = left;
      phase.textContent = phases[0].name;
      ring.classList.remove("inhale", "exhale");
      ring.classList.add(phases[0].cls);
      timer = setInterval(function () {
        left--;
        if (left < 0) {
          i = (i + 1) % phases.length;
          left = phases[i].sec;
          phase.textContent = phases[i].name;
          ring.classList.remove("inhale", "exhale");
          ring.classList.add(phases[i].cls);
        }
        num.textContent = left;
      }, 1000);
    });
  }

  /* ---- Radar chart (canvas) ---- */
  window.drawRadar = function (canvas, labels, values, max) {
    if (!canvas) return;
    var ctx = canvas.getContext("2d");
    var W = canvas.width, H = canvas.height;
    var cx = W / 2, cy = H / 2;
    var r = Math.min(cx, cy) - 62;
    var n = labels.length;
    var ang = function (i) { return (Math.PI * 2 * i) / n - Math.PI / 2; };

    ctx.clearRect(0, 0, W, H);

    ctx.strokeStyle = "#d8e4dd";
    for (var ring = 1; ring <= 4; ring++) {
      ctx.beginPath();
      var rr = (r * ring) / 4;
      for (var i = 0; i <= n; i++) {
        var a = ang(i % n);
        var x = cx + rr * Math.cos(a), y = cy + rr * Math.sin(a);
        if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
      }
      ctx.stroke();
    }

    ctx.strokeStyle = "#e2e8e2";
    for (var k = 0; k < n; k++) {
      var ak = ang(k);
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.lineTo(cx + r * Math.cos(ak), cy + r * Math.sin(ak));
      ctx.stroke();
    }

    ctx.beginPath();
    ctx.fillStyle = "rgba(24,87,66,.28)";
    ctx.strokeStyle = "#0f5132";
    ctx.lineWidth = 2;
    values.forEach(function (v, i) {
      var a = ang(i);
      var rr = (r * Math.max(0, Math.min(v, max))) / max;
      var x = cx + rr * Math.cos(a), y = cy + rr * Math.sin(a);
      if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
    });
    ctx.closePath();
    ctx.fill();
    ctx.stroke();

    // Label: wrap ke 2 baris bila panjang, jaga tetap di dalam kanvas.
    ctx.fillStyle = "#0f2417";
    ctx.font = "600 11px 'Plus Jakarta Sans', sans-serif";
    ctx.textBaseline = "middle";
    function wrap(text, maxW) {
      var words = text.split(" "), lines = [], cur = "";
      words.forEach(function (wd) {
        var test = cur ? cur + " " + wd : wd;
        if (ctx.measureText(test).width > maxW && cur) { lines.push(cur); cur = wd; }
        else { cur = test; }
      });
      if (cur) lines.push(cur);
      return lines;
    }
    labels.forEach(function (label, i) {
      var a = ang(i);
      var lx = cx + (r + 18) * Math.cos(a), ly = cy + (r + 18) * Math.sin(a);
      var maxW = 78;
      var lines = wrap(label, maxW);
      lines.forEach(function (ln, li) {
        var w = ctx.measureText(ln).width;
        var px = lx - w / 2;
        px = Math.max(2, Math.min(px, W - w - 2));
        var py = ly + (li - (lines.length - 1) / 2) * 13;
        ctx.fillText(ln, px, py);
      });
    });
  };

  /* ---- Modal ---- */
  window.openModal = function (id) {
    var m = document.getElementById(id);
    if (m) m.classList.add("open");
  };
  window.closeModal = function (id) {
    var m = document.getElementById(id);
    if (m) m.classList.remove("open");
  };

  /* ---- Konfirmasi form (delegasi agar tetap aktif setelah swap DOM) ---- */
  document.addEventListener("submit", function (ev) {
    var f = ev.target && ev.target.closest ? ev.target.closest("form[data-confirm]") : null;
    if (f && !confirm(f.dataset.confirm)) ev.preventDefault();
  });

  /* ---- Buku Panduan BK: pindah bagian (open/close di-handle di blok modal) ---- */
  window.showPanduan = function (key) {
    document.querySelectorAll(".panduan-sec").forEach(function (s) {
      s.classList.toggle("active", s.dataset.sec === key);
    });
    document.querySelectorAll(".panduan-toc-link").forEach(function (b) {
      b.classList.toggle("active", b.dataset.sec === key);
    });
  };
  document.addEventListener("click", function (ev) {
    var m = document.getElementById("panduanModal");
    if (m && ev.target === m && window.closePanduan) window.closePanduan();
  });

  /* ---- Sidebar mobile: morph ☰ <-> ×, backdrop, Esc, dan animasi tutup halus saat klik menu ---- */
  (function () {
    var sb = document.getElementById("sidebar");
    var bd = document.getElementById("sidebarBackdrop");
    var mt = document.getElementById("menuToggle") || document.querySelector(".menu-toggle");
    var reducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function setOpen(open) {
      if (!sb) return;
      sb.classList.toggle("open", open);
      if (bd) bd.classList.toggle("open", open);
      if (mt) {
        mt.classList.toggle("is-open", open);
        mt.setAttribute("aria-expanded", open ? "true" : "false");
        mt.setAttribute("aria-label", open ? "Tutup menu navigasi" : "Buka menu navigasi");
      }
      if (!document.querySelector(".modal.open")) {
        document.body.style.overflow = open ? "hidden" : "";
      }
    }

    window.toggleSidebar = function () {
      if (!sb) return;
      setOpen(!sb.classList.contains("open"));
    };
    window.closeSidebar = function () { setOpen(false); };

    if (bd) {
      bd.addEventListener("click", function () { setOpen(false); });
    }
    document.addEventListener("keydown", function (ev) {
      if (ev.key === "Escape" && sb && sb.classList.contains("open")) setOpen(false);
    });
    window.addEventListener("resize", function () {
      if (window.innerWidth > 860 && sb && sb.classList.contains("open")) setOpen(false);
    });

    if (sb) {
      sb.querySelectorAll(".nav-link").forEach(function (link) {
        link.addEventListener("click", function (ev) {
          if (window.innerWidth > 860 || !sb.classList.contains("open")) return;
          if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || ev.button !== 0) return;
          ev.preventDefault();
          var href = link.getAttribute("href");
          var alreadyActive = link.classList.contains("active");

          sb.querySelectorAll(".nav-link.active").forEach(function (a) { a.classList.remove("active"); });
          link.classList.add("active");
          setOpen(false);

          if (!alreadyActive && href) {
            setTimeout(function () { window.location.href = href; }, reducedMotion ? 0 : 230);
          }
        });
      });

      var helpBtn = sb.querySelector(".sidebar-help");
      if (helpBtn) {
        helpBtn.addEventListener("click", function () {
          if (window.innerWidth <= 860 && sb.classList.contains("open")) setOpen(false);
        });
      }
    }
  })();

  /* ---- Modal panduan: fokus & Esc ---- */
  (function () {
    var lastFocus = null;
    function open() {
      var m = document.getElementById("panduanModal");
      if (!m) return;
      lastFocus = document.activeElement;
      m.classList.add("open");
      var first = m.querySelector(".modal-close");
      if (first) first.focus();
    }
    function close() {
      var m = document.getElementById("panduanModal");
      if (!m) return;
      m.classList.remove("open");
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    window.openPanduan = open;
    window.closePanduan = close;
    document.addEventListener("keydown", function (ev) {
      var m = document.getElementById("panduanModal");
      if (ev.key === "Escape" && m && m.classList.contains("open")) close();
      if (ev.key === "Tab" && m && m.classList.contains("open")) {
        var f = m.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (!f.length) return;
        var first = f[0], last = f[f.length - 1];
        if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
        else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
      }
    });
  })();

  /* ---- Simulasi studi kasus (modul pertemanan) ---- */
  var simWrap = document.getElementById("simulasi");
  if (simWrap) {
    var kasus = [];
    try { kasus = JSON.parse(simWrap.getAttribute("data-kasus") || "[]"); } catch (e) { kasus = []; }
    var idx = 0, picked = null;
    var prog = document.getElementById("kasusProg");

    function renderSim() {
      if (!kasus.length) return;
      var k = kasus[idx];
      picked = null;
      if (prog) prog.textContent = "Kasus " + (idx + 1) + " dari " + kasus.length;
      var html = '<h4 style="margin-top:.8rem">' + k.title + '</h4>' +
        '<p style="font-size:.85rem;color:var(--teks-soft);background:#f8faf8;border:1px solid var(--garis);padding:.8rem;border-radius:10px;margin-top:.5rem">' + k.context + '</p>' +
        '<p style="font-size:.82rem;font-weight:700;margin-top:.8rem">Pilih respons yang dinilai paling tepat:</p>';
      k.options.forEach(function (o, i) {
        html += '<div class="simulasi-opt" data-i="' + i + '">' +
          '<span class="opt-type">' + o.type + '</span>' +
          '<div class="opt-text">' + o.text + '</div>' +
          '<div class="opt-feedback" style="display:none"></div>' +
          '</div>';
      });
      html += '<div class="simulasi-nav">' +
        '<button type="button" id="simPrev">&larr; Skenario Sebelumnya</button>' +
        '<button type="button" class="btn btn-sm" id="simNext">Skenario Berikutnya &rarr;</button>' +
        '</div>';
      simWrap.innerHTML = html;

      simWrap.querySelectorAll(".simulasi-opt").forEach(function (el) {
        el.addEventListener("click", function () {
          var i = parseInt(el.dataset.i, 10);
          var o = k.options[i];
          simWrap.querySelectorAll(".simulasi-opt").forEach(function (x) {
            x.classList.remove("correct", "wrong");
            var fb = x.querySelector(".opt-feedback");
            if (fb) fb.style.display = "none";
          });
          el.classList.add(o.best ? "correct" : "wrong");
          var fb = el.querySelector(".opt-feedback");
          if (fb) { fb.textContent = (o.best ? "✓ " : "! ") + "Catatan: " + o.feedback; fb.style.display = "block"; }
        });
      });
      document.getElementById("simPrev").addEventListener("click", function () {
        idx = (idx - 1 + kasus.length) % kasus.length; renderSim();
      });
      document.getElementById("simNext").addEventListener("click", function () {
        idx = (idx + 1) % kasus.length; renderSim();
      });
    }
    renderSim();
  }

  /* ---- Progres asesmen 16 butir ---- */
  (function () {
    var countEl = document.getElementById("asesmenCount");
    var barEl = document.getElementById("asesmenBar");
    var barWrap = document.getElementById("asesmenBarWrap");
    if (!countEl || !barEl) return;
    var total = 16;
    function update() {
      var done = 0;
      for (var i = 1; i <= total; i++) {
        if (document.querySelector('input[name="q[' + i + ']"]:checked')) done++;
      }
      countEl.textContent = done + " / " + total + " terjawab";
      barEl.style.width = Math.round((done / total) * 100) + "%";
      if (barWrap) barWrap.setAttribute("aria-valuenow", String(done));
    }
    document.addEventListener("change", function (ev) {
      if (ev.target && ev.target.name && ev.target.name.indexOf("q[") === 0) update();
    });
    update();
  })();

  /* ---- Validasi form inline Bahasa Indonesia (gaya Google Forms) ---- */
  (function () {
    var WARN_ICON = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
    var errSeq = 0;

    function errorAnchor(el) {
      if (el.type === "radio") {
        var likert = el.closest(".likert");
        return likert || el.parentElement;
      }
      var passWrap = el.closest(".input-pass");
      return passWrap || el;
    }

    function clearFieldError(el) {
      var anchor = errorAnchor(el);
      el.classList.remove("input-error");
      el.removeAttribute("aria-invalid");
      var oldId = el.getAttribute("data-err-id");
      if (oldId) {
        var oldNode = document.getElementById(oldId);
        if (oldNode) oldNode.remove();
        el.removeAttribute("data-err-id");
        if (el.getAttribute("aria-describedby") === oldId) el.removeAttribute("aria-describedby");
      } else if (anchor && anchor.nextElementSibling && anchor.nextElementSibling.classList.contains("field-error")) {
        anchor.nextElementSibling.remove();
      }
      var itemQ = el.closest(".item-q");
      if (itemQ) itemQ.classList.remove("item-q-error");
    }

    function showFieldError(el, msg) {
      clearFieldError(el);
      var anchor = errorAnchor(el);
      if (!anchor) return;
      var id = "ferr-" + (++errSeq);
      var div = document.createElement("div");
      div.className = "field-error";
      div.id = id;
      div.setAttribute("role", "alert");
      div.innerHTML = WARN_ICON + "<span>" + msg + "</span>";
      anchor.insertAdjacentElement("afterend", div);

      if (el.type === "radio") {
        var itemQ = el.closest(".item-q");
        if (itemQ) itemQ.classList.add("item-q-error");
      } else {
        el.classList.add("input-error");
        el.setAttribute("aria-invalid", "true");
        el.setAttribute("data-err-id", id);
        if (!el.getAttribute("aria-describedby")) el.setAttribute("aria-describedby", id);
      }
    }

    function getErrorMessage(el, form) {
      var v = el.validity;
      if (el.type === "radio") {
        if (el.required && !form.querySelector('input[type="radio"][name="' + CSS.escape(el.name) + '"]:checked')) {
          return "Pilih salah satu jawaban";
        }
        return "";
      }
      if (v.valueMissing) {
        return el.tagName === "SELECT" ? "Silakan pilih salah satu opsi" : "Bidang ini wajib diisi";
      }
      if (v.typeMismatch && el.type === "email") {
        return "Harus berupa alamat email yang valid";
      }
      if (v.tooShort) {
        return "Minimal " + el.minLength + " karakter";
      }
      if (v.rangeUnderflow) {
        return "Nilai minimal " + el.min;
      }
      if (v.rangeOverflow) {
        return "Nilai maksimal " + el.max;
      }
      if (v.patternMismatch) {
        return "Format isian tidak sesuai";
      }
      if (el.id === "password2") {
        var p1 = form.querySelector("#password");
        if (p1 && el.value !== p1.value) return "Konfirmasi kata sandi tidak cocok";
      }
      return "";
    }

    document.querySelectorAll("form").forEach(function (form) {
      var controls = form.querySelectorAll("input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea");
      var hasConstraint = false;
      controls.forEach(function (c) {
        if (c.required || c.type === "email" || c.minLength > 0 || c.id === "password2") hasConstraint = true;
      });
      if (!hasConstraint) return;

      form.setAttribute("novalidate", "");

      controls.forEach(function (el) {
        var touched = false;
        el.addEventListener("input", function () {
          touched = true;
          if (el.classList.contains("input-error") || el.getAttribute("data-err-id")) {
            var m = getErrorMessage(el, form);
            if (!m) clearFieldError(el); else showFieldError(el, m);
          }
          if (el.id === "password") {
            var p2 = form.querySelector("#password2");
            if (p2 && (p2.classList.contains("input-error") || p2.value !== "")) {
              var m2 = getErrorMessage(p2, form);
              if (!m2) clearFieldError(p2); else showFieldError(p2, m2);
            }
          }
        });
        el.addEventListener("change", function () {
          touched = true;
          var m = getErrorMessage(el, form);
          if (!m) clearFieldError(el); else showFieldError(el, m);
        });
        el.addEventListener("blur", function () {
          if (!touched) return;
          var m = getErrorMessage(el, form);
          if (m) showFieldError(el, m); else clearFieldError(el);
        });
      });

      form.addEventListener("submit", function (ev) {
        var firstBad = null;
        var seenRadios = {};
        controls.forEach(function (el) {
          if (el.disabled) return;
          if (el.type === "radio") {
            if (seenRadios[el.name]) return;
            seenRadios[el.name] = true;
          }
          var msg = getErrorMessage(el, form);
          if (msg) {
            showFieldError(el, msg);
            if (!firstBad) firstBad = el;
          } else {
            clearFieldError(el);
          }
        });

        if (firstBad) {
          ev.preventDefault();
          var target = firstBad.type === "radio" ? (firstBad.closest(".item-q") || firstBad) : firstBad;
          if (target.scrollIntoView) target.scrollIntoView({ behavior: "smooth", block: "center" });
          if (firstBad.type !== "radio" && firstBad.focus) firstBad.focus({ preventScroll: true });
        }
      });
    });
  })();

  /* ---- Popup Google OAuth (jendela pilih akun terpusat, fallback otomatis ke tab penuh) ---- */
  document.querySelectorAll("form.js-google-popup").forEach(function (form) {
    form.addEventListener("submit", function () {
      var popupInput = form.querySelector('input[name="popup"]');
      var w = 480, h = 640;
      var left = Math.max(0, Math.round((window.screenX || 0) + (window.outerWidth - w) / 2));
      var top  = Math.max(0, Math.round((window.screenY || 0) + (window.outerHeight - h) / 2));
      var win  = window.open("", "nakamaGoogleOAuth", "width=" + w + ",height=" + h + ",left=" + left + ",top=" + top + ",resizable=yes,scrollbars=yes");
      if (win) {
        if (popupInput) popupInput.value = "1";
        form.setAttribute("target", "nakamaGoogleOAuth");
        try { win.focus(); } catch (e) {}
      } else {
        if (popupInput) popupInput.value = "0";
        form.removeAttribute("target");
      }
    });
  });

  /* ---- Tutup notifikasi flash / floating toast (.alert-dismissible) ---- */
  document.querySelectorAll(".alert-dismissible").forEach(function (box) {
    var timer = null;
    function closeToast() {
      if (box.classList.contains("is-leaving")) return;
      if (timer) { clearTimeout(timer); timer = null; }
      box.classList.add("is-leaving");
      setTimeout(function () { box.remove(); }, 180);
    }
    var btn = box.querySelector(".alert-close");
    if (btn) btn.addEventListener("click", closeToast);

    if (box.classList.contains("toast-flash")) {
      var startTimer = function () {
        if (timer) clearTimeout(timer);
        timer = setTimeout(closeToast, 4500);
      };
      box.addEventListener("mouseenter", function () { if (timer) { clearTimeout(timer); timer = null; } });
      box.addEventListener("mouseleave", startTimer);
      box.addEventListener("focusin", function () { if (timer) { clearTimeout(timer); timer = null; } });
      box.addEventListener("focusout", startTimer);
      startTimer();
    }
  });

  /* ---- Modal form (buka via fetch tanpa reload + tutup instan via X / backdrop / Esc) ---- */
  (function () {
    var activeDismiss = null;

    function clearActiveRows() {
      document.querySelectorAll("tr.row-active").forEach(function (tr) {
        tr.classList.remove("row-active");
        tr.querySelectorAll(".table-action .btn").forEach(function (b) {
          b.classList.add("btn-ghost");
        });
      });
    }

    function bindFormModal(modal) {
      if (!modal) return;
      document.body.style.overflow = "hidden";

      function dismiss(ev) {
        if (ev) ev.preventDefault();
        modal.classList.remove("open");
        document.body.style.overflow = "";
        clearActiveRows();
        var cleanUrl = modal.getAttribute("data-close-url");
        if (cleanUrl && window.history && window.history.replaceState) {
          window.history.replaceState(null, "", cleanUrl);
        }
        activeDismiss = null;
        if (modal.getAttribute("data-dynamic") === "1") {
          modal.remove();
        }
      }

      activeDismiss = dismiss;
      modal.querySelectorAll("[data-close-modal]").forEach(function (el) {
        el.addEventListener("click", dismiss);
      });
      modal.addEventListener("click", function (ev) {
        if (ev.target === modal) dismiss(ev);
      });
    }

    document.addEventListener("keydown", function (ev) {
      if (ev.key === "Escape" && activeDismiss) activeDismiss(ev);
    });

    var initialModal = document.querySelector(".modal.open[data-close-url]");
    if (initialModal) bindFormModal(initialModal);

    document.querySelectorAll("a[data-open-modal]").forEach(function (link) {
      link.addEventListener("click", function (ev) {
        if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || ev.button !== 0) return;
        if (!window.fetch) return;
        ev.preventDefault();

        var href = link.getAttribute("href");
        var modalId = link.getAttribute("data-open-modal");
        var fetchUrl = href + (href.indexOf("?") >= 0 ? "&" : "?") + "partial=modal";
        link.classList.add("is-loading");

        fetch(fetchUrl, { credentials: "same-origin", headers: { "X-Requested-With": "fetch" } })
          .then(function (res) {
            if (!res.ok) throw new Error("HTTP " + res.status);
            return res.text();
          })
          .then(function (html) {
            var tmp = document.createElement("div");
            tmp.innerHTML = html.trim();
            var newModal = tmp.querySelector(".modal");
            if (!newModal) { window.location.href = href; return; }

            var old = document.getElementById(modalId);
            if (old) old.remove();
            clearActiveRows();

            var tr = link.closest("tr");
            if (tr) tr.classList.add("row-active");
            link.classList.remove("btn-ghost");

            newModal.setAttribute("data-dynamic", "1");
            document.body.appendChild(newModal);
            if (window.history && window.history.replaceState) {
              window.history.replaceState(null, "", href);
            }
            bindFormModal(newModal);
          })
          .catch(function () {
            window.location.href = href;
          })
          .finally(function () {
            link.classList.remove("is-loading");
          });
      });
    });
  })();

  /* ---- Ruang Materi: ganti modul, kategori, & pencarian tanpa reload (jaga posisi baca & materi aktif) ---- */
  (function () {
    var ws = document.getElementById("materiWorkspace");
    if (!ws || !window.fetch) return;

    var reqSeq = 0;
    var reducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function loadMateri(url, navType, focusSearch) {
      var seq = ++reqSeq;
      var oldList = ws.querySelector(".materi-list");
      var listScrollTop = oldList ? oldList.scrollTop : 0;
      ws.classList.add("is-loading");

      fetch(url, { credentials: "same-origin", headers: { "X-Requested-With": "fetch" } })
        .then(function (res) {
          if (!res.ok) throw new Error("HTTP " + res.status);
          return res.text();
        })
        .then(function (html) {
          if (seq !== reqSeq) return;
          var doc = new DOMParser().parseFromString(html, "text/html");
          var nextWs = doc.getElementById("materiWorkspace");
          if (!nextWs) { window.location.href = url; return; }

          if (navType === "cat" || navType === "search") {
            // Filter kategori & pencarian hanya memperbarui bar filter + daftar kiri; panel baca kanan tetap utuh
            var curFilter = ws.querySelector(".materi-filter");
            var nxtFilter = nextWs.querySelector(".materi-filter");
            var curList   = ws.querySelector(".materi-list");
            var nxtList   = nextWs.querySelector(".materi-list");
            if (curFilter && nxtFilter && curList && nxtList) {
              curFilter.innerHTML = nxtFilter.innerHTML;
              curList.innerHTML   = nxtList.innerHTML;
              // Sinkronkan input tersembunyi kategori & q pada form catatan refleksi di panel baca
              var reader = document.getElementById("materiReader");
              var nxtReader = doc.getElementById("materiReader");
              if (reader && nxtReader) {
                ["kategori", "q"].forEach(function (nm) {
                  var ci = reader.querySelector('form input[type="hidden"][name="' + nm + '"]');
                  var ni = nxtReader.querySelector('form input[type="hidden"][name="' + nm + '"]');
                  if (ci && ni) ci.value = ni.value;
                });
              }
            } else {
              ws.innerHTML = nextWs.innerHTML;
            }
          } else {
            ws.innerHTML = nextWs.innerHTML;
          }

          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, "", url);
          }

          var newList = ws.querySelector(".materi-list");
          if (newList && listScrollTop > 0) {
            newList.scrollTop = listScrollTop;
          }

          if (focusSearch) {
            var qInput = ws.querySelector('.materi-search input[name="q"]');
            if (qInput) {
              qInput.focus({ preventScroll: true });
              var len = qInput.value.length;
              try { qInput.setSelectionRange(len, len); } catch (e) {}
            }
          } else if (navType === "item") {
            var reader = document.getElementById("materiReader");
            if (reader) {
              var rect = reader.getBoundingClientRect();
              var isMobile = window.innerWidth <= 860;
              if (isMobile || rect.top < 64) {
                var targetTop = Math.max(0, rect.top + window.scrollY - (isMobile ? 68 : 72));
                window.scrollTo({ top: targetTop, behavior: reducedMotion ? "auto" : "smooth" });
              }
            }
          }
        })
        .catch(function () {
          if (seq === reqSeq) window.location.href = url;
        })
        .finally(function () {
          if (seq === reqSeq) ws.classList.remove("is-loading");
        });
    }

    ws.addEventListener("click", function (ev) {
      var link = ev.target && ev.target.closest ? ev.target.closest("a[data-materi-nav]") : null;
      if (!link) return;
      if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || ev.button !== 0) return;
      ev.preventDefault();
      loadMateri(link.getAttribute("href"), link.getAttribute("data-materi-nav"), false);
    });

    ws.addEventListener("submit", function (ev) {
      var form = ev.target && ev.target.closest ? ev.target.closest("form.materi-filter") : null;
      if (!form) return;
      ev.preventDefault();
      var params = new URLSearchParams(new FormData(form));
      if (!params.get("q")) params.delete("q");
      var action = form.getAttribute("action") || window.location.pathname;
      var qs = params.toString();
      loadMateri(action + (qs ? "?" + qs : ""), "search", true);
    });
  })();

  /* ---- Kartu Dukungan: toggle reaksi 1x/akun via fetch tanpa reload ---- */
  document.addEventListener("submit", function (ev) {
    var form = ev.target && ev.target.closest ? ev.target.closest("form.peer-react-form") : null;
    if (!form || !window.fetch) return;
    ev.preventDefault();

    var btn = form.querySelector("button[type='submit']");
    if (!btn || btn.classList.contains("is-loading")) return;
    btn.classList.add("is-loading");

    fetch(form.getAttribute("action") || window.location.href, {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-Requested-With": "fetch" },
      body: new FormData(form)
    })
      .then(function (res) {
        if (!res.ok) throw new Error("HTTP " + res.status);
        return res.json();
      })
      .then(function (data) {
        if (!data || !data.ok) { form.submit(); return; }
        var isOn = !!data.active;
        btn.classList.toggle("is-active", isOn);
        btn.setAttribute("aria-pressed", isOn ? "true" : "false");
        var lbl = btn.getAttribute("data-label") || "";
        if (lbl) btn.setAttribute("title", (isOn ? "Batalkan " : "Beri ") + lbl);
        var strong = btn.querySelector("strong");
        if (strong && typeof data.count === "number") strong.textContent = String(data.count);
      })
      .catch(function () {
        form.submit();
      })
      .finally(function () {
        btn.classList.remove("is-loading");
      });
  });

})();
