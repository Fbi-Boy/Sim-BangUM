// Dipakai semua halaman belajar: lokasi kode di VS Code, tur foto, pencarian, dan penanda kemajuan.
(function () {
    var semua = function (q, a) { return Array.prototype.slice.call((a || document).querySelectorAll(q)); };
    var simpan = function (k, v) { try { localStorage.setItem('belajar.' + k, JSON.stringify(v)); } catch (e) {} };
    var ambil = function (k, d) { try { return JSON.parse(localStorage.getItem('belajar.' + k)) || d; } catch (e) { return d; } };
    var tenang = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---------- Lokasi kode membuka VS Code ----------
    var akar = decodeURIComponent(location.pathname).split('/docs/belajar/')[0].replace(/^\/([A-Za-z]:)/, '$1');
    var pola = /^((?:app|routes|resources|database|public|config)\/[\w./-]+\.(?:php|js))(?:, baris (\d+).*)?$/;
    if (location.protocol === 'file:') semua('.lokasi, code').forEach(function (el) {
        if (el.closest('pre, a, summary') || el.querySelector('*')) return;
        var m = el.textContent.trim().match(pola);
        if (!m) return;
        var sesudah = el.nextSibling && el.nextSibling.nodeType === 3 ? el.nextSibling.textContent.match(/^\s*baris (\d+)/) : null;
        var a = document.createElement('a');
        a.href = 'vscode://file/' + encodeURI(akar + '/' + m[1]) + ':' + (m[2] || (sesudah && sesudah[1]) || 1);
        a.className = 'buka'; a.title = 'Buka di VS Code';
        while (el.firstChild) a.appendChild(el.firstChild);
        el.appendChild(a);
    });

    // ---------- Tur foto: satu nomor per langkah, foto mendekat ke nomornya ----------
    var modeSemua = ambil('semua', false), daftarTur = [];
    function tombol(teks, kelas, aksi) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = kelas; b.textContent = teks; b.addEventListener('click', aksi);
        return b;
    }
    function buatTur(el, nomorTur) {
        var bingkai = el.querySelector('.bingkai'), kanvas = el.querySelector('.kanvas'), isi = el.querySelector('.tur-isi'), gambar = kanvas.querySelector('img');
        var tanda = semua('.tur-isi > .tanda', el), bidang = tanda.map(function (t) { return kanvas.querySelector('[href="#' + t.id + '"]'); });
        if (!tanda.length) return null;
        var kini = 0, skala = 1, gerak = 0, t = { el: el, tanda: tanda };

        var kendali = document.createElement('div'), hitung = document.createElement('span');
        kendali.className = 'kendali'; hitung.className = 'hitung'; hitung.setAttribute('aria-live', 'polite');
        var mundur = tombol('Sebelumnya', 'mundur', function () { t.buka(kini - 1, true); });
        var maju = tombol('Berikutnya', 'maju', function () {
            if (kini < tanda.length - 1) return t.buka(kini + 1, true);
            var lanjut = daftarTur[daftarTur.indexOf(t) + 1];
            (lanjut ? lanjut.el.previousElementSibling && lanjut.judul() || lanjut.el : document.querySelector('#kode, #sesudah, #role, #belajar')).scrollIntoView({ behavior: tenang ? 'auto' : 'smooth' });
        });
        var pilihSemua = tombol('', 'semua', function () { modeSemua = !modeSemua; simpan('semua', modeSemua); daftarTur.forEach(function (x) { x.gambar(); }); });
        kendali.append(mundur, hitung, maju, pilihSemua);
        isi.insertBefore(kendali, isi.firstChild);

        var utuh = tombol('Perbesar foto', 'utuh', function () { dekati(skala > 1.01 ? -1 : kini); });
        kendali.insertBefore(utuh, pilihSemua);

        function atur(s, x, y) { kanvas.style.width = s * 100 + '%'; bingkai.scrollLeft = x; bingkai.scrollTop = y; }
        function dekati(i, langsung) {
            cancelAnimationFrame(gerak);
            var L = bingkai.clientWidth, dasar = L * gambar.height0 / gambar.width0, T0 = bingkai.clientHeight, b = i < 0 ? null : bidang[i];
            var s = 1, x = 0, y = bingkai.scrollTop / skala;
            if (b) {
                var p = function (k) { return parseFloat(b.style[k]) / 100; };
                s = Math.max(1, Math.min(0.72 / p('width'), 0.6 * T0 / (p('height') * dasar), 2.1));
                if (s < 1.15) s = 1;
                x = (p('left') + p('width') / 2) * L * s - L / 2;
                y = (p('top') + p('height') / 2) * dasar * s - T0 / 2;
                if (p('height') * dasar * s > T0) y = p('top') * dasar * s - 24;
            }
            x = Math.max(0, Math.min(x, L * s - L)); y = Math.max(0, Math.min(y, Math.max(0, dasar * s - T0)));
            var s0 = skala, x0 = bingkai.scrollLeft, y0 = bingkai.scrollTop, mulai = null;
            skala = s; utuh.textContent = s > 1.01 ? 'Lihat foto utuh' : 'Perbesar foto';
            if (tenang || langsung) return atur(s, x, y);
            gerak = requestAnimationFrame(function langkah(w) {
                mulai = mulai || w;
                var f = Math.min(1, (w - mulai) / 420), e = 1 - Math.pow(1 - f, 3);
                atur(s0 + (s - s0) * e, x0 + (x - x0) * e, y0 + (y - y0) * e);
                if (f < 1) gerak = requestAnimationFrame(langkah);
            });
        }
        t.gambar = function () {
            el.classList.toggle('semuanya', modeSemua);
            tanda.forEach(function (x, i) { x.hidden = !modeSemua && i !== kini; });
            bidang.forEach(function (b, i) { if (b) { b.classList.toggle('kini', i === kini); if (i === kini) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); } });
            hitung.textContent = modeSemua ? tanda.length + ' penjelasan' : (kini + 1) + ' dari ' + tanda.length;
            mundur.hidden = maju.hidden = modeSemua; mundur.disabled = kini === 0; if (tanda.length === 1) mundur.hidden = hitung.hidden = true;
            maju.textContent = kini < tanda.length - 1 ? 'Berikutnya' : daftarTur.indexOf(t) < daftarTur.length - 1 ? 'Layar berikutnya' : 'Lanjut membaca';
            pilihSemua.textContent = modeSemua ? 'Satu per satu' : 'Tampilkan semua';
        };
        t.judul = function () { var x = el.previousElementSibling; while (x && !/^H[23]$/.test(x.tagName)) x = x.previousElementSibling; return x; };
        t.buka = function (i, fokus) {
            if (i < 0 || i >= tanda.length) return;
            kini = i; t.gambar(); dekati(i);
            if (modeSemua) { tanda[i].scrollIntoView({ behavior: tenang ? 'auto' : 'smooth', block: 'center' }); return; }
            // Penjelasan yang panjang digulir kembali ke atas supaya foto dan teksnya sejajar
            if (fokus && isi.getBoundingClientRect().top < 40) el.scrollIntoView({ behavior: tenang ? 'auto' : 'smooth' });
        };
        gambar.width0 = +gambar.getAttribute('width'); gambar.height0 = +gambar.getAttribute('height');
        bidang.forEach(function (b, i) {
            if (b) b.addEventListener('click', function (e) { e.preventDefault(); t.buka(i, true); try { history.replaceState(null, '', '#' + tanda[i].id); } catch (x) {} });
        });
        semua('.tanda > h4 .nomor', isi).forEach(function (n, i) { n.addEventListener('click', function (e) { e.preventDefault(); dekati(i); el.scrollIntoView({ block: 'nearest' }); }); });
        return t;
    }
    semua('.tur').forEach(function (el, i) { var t = buatTur(el, i); if (t) { el.classList.add('hidup'); daftarTur.push(t); } });
    daftarTur.forEach(function (t) { t.gambar(); });
    document.addEventListener('keydown', function (e) {
        if (modeSemua || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') || e.altKey || e.ctrlKey || e.metaKey || /INPUT|SELECT|TEXTAREA|PRE/.test(e.target.tagName)) return;
        var tengah = innerHeight / 2, t = daftarTur.filter(function (x) { var r = x.el.getBoundingClientRect(); return r.top < tengah && r.bottom > tengah; })[0];
        if (t) { e.preventDefault(); t.el.querySelector(e.key === 'ArrowRight' ? '.maju' : '.mundur').click(); }
    });

    // ---------- Tautan ke bagian yang terlipat atau nomor yang sedang disembunyikan ----------
    function bukaLipatan() {
        var el = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)));
        if (!el) return;
        for (var d = el.closest('details'); d; d = d.parentElement.closest('details')) d.open = true;
        var tanda = el.closest('.tur-isi > .tanda');
        daftarTur.forEach(function (t) { var i = t.tanda.indexOf(tanda); if (i >= 0) t.buka(i); });
        (tanda === el && !modeSemua ? el.closest('.tur') : el).scrollIntoView();
    }
    window.addEventListener('hashchange', bukaLipatan);
    bukaLipatan();

    // ---------- Bilah isi halaman menandai bagian yang sedang dibaca ----------
    var bilah = semua('.bilah a[href^="#"]').map(function (a) { return [a, document.getElementById((a.getAttribute('href') || '').slice(1))]; }).filter(function (x) { return x[1]; });
    function sorot() {
        var kini = null;
        bilah.forEach(function (x) { if (x[1].getBoundingClientRect().top < 140) kini = x[0]; });
        if (kini && !kini.classList.contains('kini')) { var w = kini.parentElement; w.scrollLeft = kini.offsetLeft - w.offsetLeft - w.clientWidth / 2 + kini.offsetWidth / 2; }
        bilah.forEach(function (x) { x[0].classList.toggle('kini', x[0] === kini); });
    }
    if (bilah.length) { var tunda = 0; addEventListener('scroll', function () { if (!tunda) tunda = requestAnimationFrame(function () { tunda = 0; sorot(); }); }, { passive: true }); sorot(); }

    // ---------- Kemajuan belajar, disimpan di browser ini ----------
    var selesai = ambil('selesai', []), halaman = (location.pathname.match(/(web|alur)\/([\w-]+)\.html$/) || [])[0];
    if (halaman) simpan('terakhir', { url: halaman, judul: (document.querySelector('h1') || {}).textContent });
    semua('.tandai').forEach(function (b) {
        function tulis() { var ya = selesai.indexOf(b.dataset.slug) >= 0; b.setAttribute('aria-pressed', ya); b.textContent = ya ? 'Sudah dipelajari' : 'Tandai sudah dipelajari'; }
        b.hidden = false; tulis();
        b.addEventListener('click', function () {
            var i = selesai.indexOf(b.dataset.slug);
            if (i < 0) selesai.push(b.dataset.slug); else selesai.splice(i, 1);
            simpan('selesai', selesai); tulis();
        });
    });

    // ---------- Halaman depan ----------
    var cari = document.getElementById('cari');
    if (!cari) return;
    var kartu = semua('.kartu[data-slug]'), role = '', tombolRole = semua('.pilih-role button');
    function saring() {
        var kata = cari.value.trim().toLowerCase().split(/\s+/).filter(Boolean), menu = 0, total = 0;
        kartu.forEach(function (k) {
            var cocok = kata.every(function (x) { return k.dataset.cari.indexOf(x) >= 0; }) && (!role || !k.dataset.role || k.dataset.role.split(' ').indexOf(role) >= 0);
            k.hidden = !cocok; if (cocok) { total++; if (k.dataset.role) menu++; }
        });
        semua('.grup, .kelompok').forEach(function (g) { g.hidden = !g.querySelector('.kartu:not([hidden])'); });
        document.getElementById('jumlah-menu').textContent = menu + ' menu';
        document.getElementById('tidak-ada').hidden = total > 0;
    }
    function kemajuan() {
        selesai = ambil('selesai', []);
        var n = 0;
        kartu.forEach(function (k) { var ya = selesai.indexOf(k.dataset.slug) >= 0; k.classList.toggle('selesai', ya); if (ya) n++; });
        document.getElementById('kemajuan').textContent = n ? n + ' dari ' + kartu.length + ' halaman sudah dipelajari' : kartu.length + ' halaman, bebas mulai dari mana saja';
        var akhir = ambil('terakhir', null), a = document.getElementById('lanjut');
        if (akhir && /^(web|alur)\/[\w-]+\.html$/.test(akhir.url)) { a.href = akhir.url; a.textContent = 'Lanjutkan: ' + akhir.judul; }
    }
    cari.addEventListener('input', saring);
    cari.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var k = kartu.filter(function (x) { return !x.hidden; })[0]; if (k && cari.value.trim()) k.click(); } });
    tombolRole.forEach(function (b) { b.addEventListener('click', function () { role = b.dataset.role; tombolRole.forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); saring(); }); });
    addEventListener('pageshow', kemajuan);
    saring(); kemajuan();
})();

// Video tutorial: teks narasi dibuat dari data di halaman, karena berkas .vtt tidak bisa dimuat lewat file://
(function () {
    document.querySelectorAll('video[data-teks]').forEach(function (v) {
        try {
            var t = v.addTextTrack('captions', 'Indonesia', 'id');
            JSON.parse(v.dataset.teks).forEach(function (c) { t.addCue(new VTTCue(c[0], c[1], c[2])); });
            t.mode = 'showing';
        } catch (e) { /* browser tanpa VTTCue: video tetap jalan tanpa teks */ }
    });
})();
