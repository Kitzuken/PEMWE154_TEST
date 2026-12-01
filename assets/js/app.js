// Lembar — interaksi kecil di sisi klien (tanpa library)
document.addEventListener('DOMContentLoaded', () => {
    // Toggle menu (navbar mobile & dropdown pengguna)
    document.querySelectorAll('[data-toggle]').forEach(btn => {
        btn.addEventListener('click', e => {
            e.stopPropagation();
            document.querySelector(btn.dataset.toggle)?.classList.toggle('open');
        });
    });
    document.addEventListener('click', e => {
        document.querySelectorAll('.dropdown-menu.open').forEach(m => {
            if (!m.contains(e.target)) m.classList.remove('open');
        });
    });

    // Tutup pesan flash
    document.querySelectorAll('.flash-close').forEach(b => b.addEventListener('click', () => b.parentElement.remove()));

    // Konfirmasi sebelum aksi berbahaya (hapus)
    document.querySelectorAll('form[data-confirm]').forEach(f => {
        f.addEventListener('submit', e => {
            if (!confirm(f.dataset.confirm)) e.preventDefault();
        });
    });

    // Input rating bintang dengan dukungan setengah bintang
    document.querySelectorAll('.star-input').forEach(box => {
        const input = box.querySelector('input[type=hidden]');
        const stars = [...box.querySelectorAll('.star')];
        const paint = v => stars.forEach((s, i) => {
            s.classList.toggle('full', v >= i + 1);
            s.classList.toggle('half', v === i + 0.5);
        });
        const valueFrom = (star, ev) => {
            const r = star.getBoundingClientRect();
            const i = Number(star.dataset.i);
            return ev.clientX - r.left < r.width / 2 ? i - 0.5 : i;
        };
        paint(parseFloat(input.value) || 0);
        stars.forEach(star => {
            star.addEventListener('mousemove', ev => paint(valueFrom(star, ev)));
            star.addEventListener('click', ev => {
                input.value = valueFrom(star, ev).toFixed(1);
                paint(parseFloat(input.value));
                // Memberi rating otomatis memilih status "Sudah dibaca"
                const read = box.closest('form')?.querySelector('input[name=status][value=read]');
                if (read) read.checked = true;
            });
        });
        box.addEventListener('mouseleave', () => paint(parseFloat(input.value) || 0));
        box.querySelector('.star-clear')?.addEventListener('click', () => { input.value = ''; paint(0); });
    });

    // Sembunyikan kolom rating/tanggal saat status "Ingin dibaca"
    document.querySelectorAll('.log-form').forEach(form => {
        const show = (sel, visible) => {
            const label = form.querySelector(sel)?.closest('label');
            if (label) label.style.display = visible ? '' : 'none';
        };
        const update = () => {
            const status = form.querySelector('input[name=status]:checked')?.value;
            show('.star-input', status !== 'want');          // "ingin dibaca" tidak bisa dinilai
            show('input[name=is_favorite]', status !== 'want');
            show('input[name=read_date]', status === 'read'); // tanggal selesai hanya untuk "sudah dibaca"
        };
        form.querySelectorAll('input[name=status]').forEach(r => r.addEventListener('change', update));
        update();
    });

    // Like ulasan tanpa memuat ulang halaman (AJAX / fetch)
    document.querySelectorAll('form[data-ajax=like]').forEach(form => {
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const btn = form.querySelector('button');
            btn.disabled = true;
            try {
                const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (res.ok) {
                    btn.classList.toggle('liked', data.liked);
                    btn.querySelector('.like-count').textContent = data.count;
                }
            } catch { form.submit(); }
            btn.disabled = false;
        });
    });
});
