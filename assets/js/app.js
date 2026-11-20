/* ========== Nakama Bridge — interaksi ========== */
(function () {
  "use strict";

  /* ---- Toggle tampil/sembunyikan sandi ---- */
  document.querySelectorAll(".pass-toggle").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var input = btn.parentElement.querySelector("input");
      if (!input) return;
      var show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.textContent = show ? "Sembunyi" : "Lihat";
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

  /* ---- Validasi form profil/sandi (sederhana) ---- */
  document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (ev) {
      if (!confirm(f.dataset.confirm)) ev.preventDefault();
    });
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

  /* ---- Sidebar mobile: tutup saat klik di luar ---- */
  window.toggleSidebar = function (btn) {
    var sb = document.getElementById("sidebar");
    if (!sb) return;
    var open = sb.classList.toggle("open");
    if (btn) btn.setAttribute("aria-expanded", open ? "true" : "false");
  };
  document.addEventListener("click", function (ev) {
    var sb = document.getElementById("sidebar");
    if (!sb || !sb.classList.contains("open")) return;
    if (sb.contains(ev.target)) return;
    if (ev.target.closest && ev.target.closest(".menu-toggle")) return;
    sb.classList.remove("open");
    var mt = document.querySelector(".menu-toggle");
    if (mt) mt.setAttribute("aria-expanded", "false");
  });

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

})();
