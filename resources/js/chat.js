import { ambil } from './ambil';

/**
 * Tampilan chat "Buat laporan". Alur dan jawaban asisten ditentukan server (AsistenLaporan.php).
 * Semua teks dipasang lewat textContent supaya aman dari XSS.
 */
export function mulaiChat(akar) {
    const $ = (s, el = akar) => el.querySelector(s);
    const aplikasi = JSON.parse(akar.dataset.aplikasi);
    const semua = `Lihat semua ${aplikasi.length} aplikasi`;

    const kotak = $('[data-pesan]');
    const form = $('[data-tulis]');
    const tulis = form.elements.pesan;
    const tombolKirim = form.querySelector('[type=submit]');
    const salah = form.querySelector('[data-salah]');

    let percakapan = null;
    let sibuk = false;

    const buat = (nama) => $(`template[data-t=${nama}]`).content.cloneNode(true).firstElementChild;
    const gulir = () => (kotak.scrollTop = kotak.scrollHeight);
    const aturKirim = () => (tombolKirim.disabled = sibuk || !percakapan || !tulis.value.trim());
    const pesanSalah = (teks = '') => {
        salah.hidden = !teks;
        $('span', salah).textContent = teks;
    };

    function aturIsi(isi) {
        const kunci = ['pelapor', 'aplikasi', 'permasalahan'];
        kunci.forEach((k) => {
            const li = $(`[data-isi=${k}]`);
            li.toggleAttribute('data-terisi', !!isi[k]);
            $('[data-nilai]', li).textContent = isi[k] || 'Belum ada';
        });
        $('[data-hitungan]').textContent = `${kunci.filter((k) => isi[k]).length} dari 3 sudah terisi`;
    }

    function gelembungUser(teks) {
        const el = buat('user');
        const p = $('[data-teks]', el);
        p.textContent = teks;
        p.hidden = !teks;
        return el;
    }

    /** Tombol dan kartu hanya aktif pada pesan terakhir. */
    function gelembungAi(m, terakhir) {
        const el = buat('ai');
        $('[data-teks]', el).textContent = m.teks;
        const badan = $('[data-badan]', el);
        if (m.kartu === 'terkirim') badan.append(kartuTerkirim(m.isi));
        else if (terakhir && m.kartu === 'periksa') badan.append(kartuPeriksa(m.isi));
        else if (terakhir && (m.pilihan?.length || m.semua)) badan.append(pilihan([...(m.pilihan ?? []), ...(m.semua ? [semua] : [])]));
        return el;
    }

    function tampilkan(data) {
        percakapan = data.percakapan;
        kotak.replaceChildren(...data.pesan.map((m, i) => (m.role === 'user' ? gelembungUser(m.teks) : gelembungAi(m, i === data.pesan.length - 1))));
        aturIsi(data.isi);
        tulis.placeholder = data.tahap === 'periksa' ? 'Tulis jika ada yang perlu diubah' : 'Tulis pesan';
        tulis.disabled = data.tahap === 'terkirim';
        gulir();
        if (data.pesan.length === 1) kotak.scrollTop = 0;
    }

    function pilihan(daftar) {
        const el = buat('pilihan');
        daftar.forEach((teks) => {
            const b = buat('tombol');
            b.textContent = teks;
            b.addEventListener('click', () => (teks === semua ? el.replaceWith(daftarAplikasi()) : kirimPesan(teks)));
            el.append(b);
        });
        return el;
    }

    function daftarAplikasi() {
        const el = buat('daftar');
        const ul = $('ul', el);
        const isiDaftar = (kata = '') =>
            ul.replaceChildren(
                ...aplikasi
                    .filter((a) => `${a.nama} ${a.kepanjangan ?? ''}`.toLowerCase().includes(kata.trim().toLowerCase()))
                    .map((a) => {
                        const li = buat('butir');
                        $('b', li).textContent = a.nama;
                        $('span', li).textContent = a.kepanjangan ?? '';
                        $('button', li).addEventListener('click', () => kirimPesan(a.nama));
                        return li;
                    }),
            );
        isiDaftar();
        $('input', el).addEventListener('input', (e) => isiDaftar(e.target.value));
        setTimeout(() => {
            $('input', el).focus();
            gulir();
        });
        return el;
    }

    function kartu(nama, isi) {
        const el = buat(nama);
        el.querySelectorAll('[data-k]').forEach((x) => (x.textContent = isi[x.dataset.k] ?? ''));
        return el;
    }

    function kartuPeriksa(isi) {
        const el = kartu('periksa', isi);
        $('[data-kirim]', el).addEventListener('click', () => minta(akar.dataset.kirimUrl, {}, gelembungUser('Kirim laporan')));
        $('[data-ubah]', el).addEventListener('click', () => tulis.focus());
        return el;
    }

    function kartuTerkirim(isi) {
        const el = kartu('terkirim', isi);
        $('[data-lihat]', el).href = isi.url;
        $('[data-ulang]', el).addEventListener('click', () => mulai(true));
        return el;
    }

    /** Mengirim ke server. Jika gagal, tampilan kembali seperti semula supaya tulisan tidak hilang. */
    async function minta(url, isi, sementara) {
        if (sibuk) return false;
        sibuk = true;
        aturKirim();
        pesanSalah();
        const semula = [...kotak.childNodes];
        kotak.querySelectorAll('[data-sekali]').forEach((el) => (el.inert = true));
        if (sementara) kotak.append(sementara);
        kotak.append(buat('menunggu'));
        gulir();

        const data = new FormData();
        Object.entries({ percakapan, ...isi }).forEach(([k, v]) => v !== null && v !== undefined && data.append(k, v));
        const hasil = await ambil(url, data);
        sibuk = false;
        if (hasil.ok) tampilkan(hasil.data);
        else {
            kotak.replaceChildren(...semula);
            kotak.querySelectorAll('[data-sekali]').forEach((el) => (el.inert = false));
            pesanSalah(hasil.galat ? Object.values(hasil.galat)[0][0] : hasil.pesan);
        }
        aturKirim();
        return !!hasil.ok;
    }

    const kirimPesan = (teks) => minta(akar.dataset.pesanUrl, { pesan: teks }, gelembungUser(teks));

    async function mulai(baru = false) {
        kotak.replaceChildren();
        tulis.value = '';
        await minta(akar.dataset.mulai, { baru: baru ? 1 : 0 });
    }

    tulis.addEventListener('input', aturKirim);
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (tombolKirim.disabled) return;
        const teks = tulis.value.trim();
        tulis.value = '';
        if (!(await kirimPesan(teks))) {
            tulis.value = teks;
        }
        tulis.focus();
    });
    $('header [data-ulang]').addEventListener('click', () => mulai(true));
    mulai();
}
