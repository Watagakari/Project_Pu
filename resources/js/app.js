import { mulaiChat } from './chat';
import { ambil } from './ambil';

const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

/* ---------- Isian ---------- */

const emailSah = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
const syaratSandi = (v) => ({ panjang: v.length >= 8, huruf: /[a-z]/.test(v) && /[A-Z]/.test(v), angka: /\d/.test(v) });
const sandiSah = (v) => Object.values(syaratSandi(v)).every(Boolean);

/** Tampilkan pesan salah di bawah isian; kosongkan `pesan` untuk menghapusnya. */
function tandai(input, pesan = '') {
    const p = $('[data-salah]', input.closest('[data-isian]'));
    input.removeAttribute('aria-invalid');
    if (pesan) input.setAttribute('aria-invalid', 'true');
    if (p) {
        p.hidden = !pesan;
        $('span', p).textContent = pesan;
    }
    return !pesan;
}

function periksaDasar(form) {
    const hasil = $$('input[required]', form).map((i) => {
        if (!i.value.trim()) return tandai(i, 'Wajib diisi.');
        if (i.type === 'email' && !emailSah(i.value)) return tandai(i, 'Alamat email belum lengkap.');
        return tandai(i);
    });
    $('[aria-invalid="true"]', form)?.focus();
    return hasil.every(Boolean);
}

document.addEventListener('input', (e) => {
    // Formulir ganti sandi memeriksa isiannya sendiri setiap kali diketik.
    if (e.target.getAttribute('aria-invalid') && e.target.closest('[data-isian]') && !e.target.closest('[data-ganti-sandi]')) tandai(e.target);
});

$$('[data-lihat-sandi]').forEach((tombol) =>
    tombol.addEventListener('click', () => {
        const input = $('input', tombol.parentElement);
        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        $$('svg', tombol).forEach((s, i) => s.toggleAttribute('hidden', (i === 0) === tampil));
    }),
);

/* ---------- Pemberitahuan singkat ---------- */

function beriTahu(teks) {
    $('[data-kabar]')?.remove();
    const p = document.createElement('p');
    p.dataset.kabar = '';
    p.setAttribute('role', 'status');
    p.className = 'fixed bottom-6 left-1/2 z-50 w-max max-w-[calc(100%-32px)] -translate-x-1/2 rounded-kecil bg-midnight px-5 py-3.5 font-medium text-white';
    p.textContent = teks;
    // Dialog modal menutupi isi halaman, jadi pesan ditaruh di dalam dialog yang sedang terbuka.
    ($('dialog[open]') ?? document.body).append(p);
    setTimeout(() => p.remove(), 5000);
}
if (document.body.dataset.kabarAwal) beriTahu(document.body.dataset.kabarAwal);

/* ---------- Formulir yang dikirim lewat fetch ---------- */

/** Isian yang gagal ditandai di tempatnya, dan tulisan pengguna tidak hilang. */
function tampilkanGalat(form, galat) {
    let tersisa = null;
    Object.entries(galat).forEach(([nama, [pesan]]) => {
        const kunci = nama.split('.')[0];
        const input = $(`[data-untuk-isian="${kunci}"]`, form) ?? $(`[name="${kunci}"]:not([type=hidden], [type=radio]), [name="${kunci}[]"]:not([type=hidden])`, form);
        if (input?.closest('[data-isian]')) tandai(input, pesan);
        else tersisa ??= pesan;
    });
    $('[aria-invalid="true"]', form)?.focus();
    if (tersisa) beriTahu(tersisa);
}

$$('form[data-ajax]').forEach((form) =>
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (form.ariaBusy === 'true' || !periksaDasar(form)) return;
        const tombol = $('[type=submit]', form);
        const terkunci = tombol.disabled;
        form.ariaBusy = 'true';
        tombol.disabled = true;
        const hasil = await ambil(form.action, new FormData(form));
        if (hasil.ok) {
            // Alamat yang sama dengan tanda # tidak memuat ulang sendiri.
            if (hasil.data.ke.split('#')[0] === location.href.split('#')[0]) location.reload();
            else location.href = hasil.data.ke;
            return;
        }
        form.ariaBusy = 'false';
        tombol.disabled = terkunci;
        if (hasil.galat) tampilkanGalat(form, hasil.galat);
        else beriTahu(hasil.pesan);
    }),
);

/* ---------- Masuk dan daftar ---------- */

const formMasuk = $('[data-form-masuk]');
if (formMasuk) {
    const nama = { user: 'User', pic: 'PIC', admin: 'Admin' };
    const terapkan = () => {
        const peran = formMasuk.elements.peran.value;
        $('[data-nama-peran]').textContent = nama[peran];
        $$('[data-untuk]').forEach((el) => (el.hidden = el.dataset.untuk !== peran));
    };
    $$('[name=peran]', formMasuk).forEach((r) => r.addEventListener('change', terapkan));
    terapkan();
}
$$('[data-form-masuk], [data-periksa]').forEach((f) => f.addEventListener('submit', (e) => !periksaDasar(f) && e.preventDefault()));

$$('[data-form-daftar]').forEach((form) =>
    form.addEventListener('submit', (e) => {
        const { password, password_confirmation: ulang } = form.elements;
        let sah = periksaDasar(form);
        if (password.value && !sandiSah(password.value)) sah = tandai(password, 'Sandi belum memenuhi syarat.');
        if (ulang.value && ulang.value !== password.value) sah = tandai(ulang, 'Sandi belum sama.');
        if (!sah) e.preventDefault();
    }),
);

/* ---------- Menu di layar kecil ---------- */

const menu = $('#menu');
const tombolMenu = $('[data-buka-menu]');
if (menu && tombolMenu) {
    const atur = (buka) => {
        menu.toggleAttribute('data-buka', buka);
        tombolMenu.setAttribute('aria-expanded', buka);
    };
    tombolMenu.addEventListener('click', (e) => {
        e.stopPropagation();
        atur(!menu.hasAttribute('data-buka'));
    });
    document.addEventListener('click', (e) => !menu.contains(e.target) && atur(false));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && atur(false));
}

/* ---------- Pencarian dan pilihan waktu ---------- */

$$('[data-form-cari]').forEach((form) => {
    const input = $('[name=cari]', form);
    // Tombol silang di kotak cari langsung menampilkan semua data lagi.
    input.addEventListener('search', () => !input.value && new URLSearchParams(location.search).get('cari') && form.submit());
});
$$('[data-kirim-otomatis]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

/* ---------- Pilih banyak aplikasi ---------- */

const pemilih = $('[data-pilih-aplikasi]');
let aturAplikasi = () => {};
if (pemilih) {
    const aplikasi = JSON.parse(pemilih.dataset.aplikasi);
    const input = $('[data-untuk-isian]', pemilih);
    const hasil = $('[data-hasil]', pemilih);
    const form = pemilih.closest('form');
    let terpilih = [];

    const cari = () => {
        const kata = input.value.trim().toLowerCase();
        hasil.replaceChildren(
            ...aplikasi
                .filter((a) => !terpilih.includes(a.id) && a.nama.toLowerCase().includes(kata))
                .map((a) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = a.nama;
                    b.className = 'block w-full px-4 py-2.5 text-left font-medium hover:bg-latar focus:bg-latar';
                    b.addEventListener('click', () => {
                        aturAplikasi([...terpilih, a.id]);
                        input.focus();
                    });
                    return b;
                }),
        );
        hasil.hidden = !hasil.children.length;
    };
    aturAplikasi = (daftar) => {
        terpilih = daftar;
        input.value = '';
        hasil.hidden = true;
        tandai(input);
        $('[data-terpilih]', pemilih).replaceChildren(
            ...daftar.map((id) => {
                const { nama } = aplikasi.find((a) => a.id === id);
                const el = $('template', pemilih).content.cloneNode(true).firstElementChild;
                $('span', el).textContent = nama;
                $('input', el).value = id;
                const b = $('button', el);
                b.setAttribute('aria-label', `Hapus ${nama}`);
                b.addEventListener('click', () => aturAplikasi(terpilih.filter((x) => x !== id)));
                return el;
            }),
        );
        keteranganPengganti();
    };
    const keteranganPengganti = () => {
        const tipe = form.elements.tipe_pic.value;
        const nama = form.elements.nama.value.trim() || 'akun ini';
        const pindah = aplikasi.filter((a) => terpilih.includes(a.id) && a[tipe] && String(a[tipe].id_user) !== form.dataset.id);
        const p = $('[data-pengganti]', pemilih);
        p.hidden = !pindah.length;
        p.textContent = pindah.map((a) => `${a.nama} saat ini ditangani ${a[tipe].nama}. Setelah disimpan, PIC ${tipe} ${a.nama} berganti menjadi ${nama}.`).join(' ');
    };
    input.addEventListener('focus', cari);
    input.addEventListener('input', cari);
    // Enter di kotak cari memilih hasil pertama, bukan mengirim formulir.
    input.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        if (input.value.trim()) $('button', hasil)?.click();
    });
    form.elements.nama.addEventListener('input', keteranganPengganti);
    $$('[name=tipe_pic]', form).forEach((r) => r.addEventListener('change', keteranganPengganti));
    pemilih.addEventListener('focusout', (e) => !pemilih.contains(e.relatedTarget) && (hasil.hidden = true));
    // Tombol hasil tidak mengambil fokus saat ditekan (Safari), jadi cegah focusout lebih dulu.
    hasil.addEventListener('mousedown', (e) => e.preventDefault());
}

/* ---------- Laci tambah/ubah dan dialog ---------- */

const formAkun = $('#akun-laci form');
let akunDibuka = null;
const aturPeranAkun = () => {
    const pic = formAkun.elements.peran.value === 'pic' && akunDibuka?.peran !== 'user';
    pemilih.hidden = !pic;
    $('[data-hanya-pic]', formAkun).hidden = !pic;
};

function isiLaciAkun(isi) {
    akunDibuka = isi;
    formAkun.dataset.id = isi?.id ?? '';
    const isianPeran = $('[data-peran-akun]', formAkun);
    isianPeran.hidden = isi?.peran === 'user';
    // Sesuai desain: Peran di atas Nama saat menambah, di bawah Email saat mengubah.
    if (isi) formAkun.elements.email.closest('[data-isian]').after(isianPeran);
    else formAkun.elements.nama.closest('[data-isian]').before(isianPeran);
    aturPeranAkun();
    aturAplikasi(isi?.aplikasi ?? []);
    if (!isi) return;

    const perluPengganti = isi.aktif && isi.aplikasi.length > 0;
    $('[data-judul-status]', formAkun).textContent = isi.aktif ? 'Nonaktifkan akun' : 'Aktifkan akun';
    $('[data-ket-status]', formAkun).textContent = isi.sendiri
        ? 'Akun yang sedang Anda pakai tidak dapat dinonaktifkan.'
        : !isi.aktif
          ? 'Akun ini sedang nonaktif dan tidak bisa masuk.'
          : perluPengganti
            ? 'PIC masih memegang aplikasi. Pilih PIC pengganti terlebih dahulu.'
            : 'Pemilik akun tidak bisa masuk lagi. Riwayatnya tetap tersimpan.';
    const tombol = $('[data-aksi=status]', formAkun);
    tombol.textContent = !isi.aktif ? 'Aktifkan' : perluPengganti ? 'Pilih pengganti' : 'Nonaktifkan';
    tombol.disabled = isi.sendiri;
    $('[data-aksi=sandi]', formAkun).disabled = !isi.aktif;

    const blok = $('[data-blok-pengganti]', formAkun);
    const pilih = $('#pengganti');
    blok.hidden = true;
    pilih.value = '';
    tandai(pilih);
    $$('option[data-tipe]', pilih).forEach((o) => (o.hidden = o.disabled = o.dataset.tipe !== isi.tipe_pic || o.value === String(isi.id)));
}

if (formAkun) {
    $$('[name=peran]', formAkun).forEach((r) => r.addEventListener('change', aturPeranAkun));

    const aksi = async (tombol, url, isi) => {
        tombol.disabled = true;
        const data = new FormData();
        Object.entries(isi).forEach(([k, v]) => data.append(k, v));
        const hasil = await ambil(url, data);
        if (hasil.ok) return location.reload();
        tombol.disabled = false;
        if (hasil.galat?.pengganti) tandai($('#pengganti'), hasil.galat.pengganti[0]);
        else beriTahu(hasil.galat ? Object.values(hasil.galat)[0][0] : hasil.pesan);
    };
    $('[data-aksi=sandi]', formAkun).addEventListener('click', (e) => aksi(e.currentTarget, akunDibuka.urlSandi, {}));
    $('[data-aksi=status]', formAkun).addEventListener('click', (e) => {
        const blok = $('[data-blok-pengganti]', formAkun);
        if (akunDibuka.aktif && akunDibuka.aplikasi.length && blok.hidden) {
            blok.hidden = false;
            e.currentTarget.textContent = 'Nonaktifkan';
            $('#pengganti').focus();
            return;
        }
        aksi(e.currentTarget, akunDibuka.urlStatus, { aktif: akunDibuka.aktif ? 0 : 1, pengganti: $('#pengganti').value });
    });
}

$$('[data-buka]').forEach((tombol) =>
    tombol.addEventListener('click', () => {
        const laci = document.getElementById(tombol.dataset.buka);
        const form = $('form', laci);
        const isi = tombol.dataset.isi ? JSON.parse(tombol.dataset.isi) : null;
        const benda = form === formAkun ? 'akun' : 'aplikasi';

        form.reset();
        $$('[aria-invalid]', form).forEach((i) => tandai(i));
        form.action = tombol.dataset.url;
        form.elements._method.value = isi ? 'PUT' : 'POST';
        $('h2', laci).textContent = `${isi ? 'Ubah' : 'Tambah'} ${benda}`;
        $('[type=submit]', form).textContent = isi ? 'Simpan perubahan' : `Simpan ${benda}`;
        $$('[data-saat]', form).forEach((el) => (el.hidden = (el.dataset.saat === 'ubah') !== !!isi));
        Object.entries(isi ?? {}).forEach(([k, v]) => {
            if (typeof v !== 'object' && form.elements[k] && 'value' in form.elements[k]) form.elements[k].value = v;
        });
        if (benda === 'akun') isiLaciAkun(isi);
        laci.showModal();
    }),
);

$$('dialog').forEach((d) =>
    d.addEventListener('click', (e) => {
        if (e.target === d || e.target.closest('[data-tutup]')) d.close();
    }),
);

/* ---------- Tanggapan PIC ---------- */

const formTanggapan = $('[data-tulis-tanggapan]');
if (formTanggapan) {
    const isi = formTanggapan.elements.isi;
    const sesuaikan = () => {
        const tolak = formTanggapan.elements.status.value === 'ditolak';
        $('[data-label]', formTanggapan).textContent = tolak ? 'Alasan penolakan' : 'Tanggapan';
        // Sesuai desain: saat menolak, pilihan status berada di atas alasan.
        $('[data-blok-isi]', formTanggapan).classList.toggle('order-1', tolak);
        tandai(isi);
    };
    $$('[name=status]', formTanggapan).forEach((r) => r.addEventListener('change', sesuaikan));
    sesuaikan();

    const berkas = $('[type=file]', formTanggapan);
    const nama = $('[data-nama-berkas]', formTanggapan);
    const petunjuk = nama.textContent;
    berkas.addEventListener('change', () => {
        const daftar = [...berkas.files];
        const pesan =
            daftar.length > 5
                ? 'Maksimal 5 berkas.'
                : daftar.some((f) => !/\.(jpe?g|png|pdf)$/i.test(f.name))
                  ? 'Berkas harus JPG, PNG, atau PDF.'
                  : daftar.some((f) => f.size > 5 * 1024 ** 2)
                    ? 'Berkas lebih dari 5 MB.'
                    : '';
        if (pesan) berkas.value = '';
        nama.textContent = !pesan && daftar.length ? daftar.map((f) => f.name).join(', ') : petunjuk;
        tandai(berkas, pesan);
    });
}

$$('[data-tanggapan]').forEach((art) => {
    const [baca, edit] = [$('[data-baca]', art), $('[data-edit]', art)];
    const atur = (ubah) => {
        baca.hidden = ubah;
        edit.hidden = !ubah;
    };
    $('[data-ubah-tanggapan]', art).addEventListener('click', () => {
        atur(true);
        edit.elements.isi.focus();
    });
    $('[data-batal]', art).addEventListener('click', () => {
        edit.reset();
        tandai(edit.elements.isi);
        atur(false);
    });
    $('[data-hapus]', art).addEventListener('click', (e) => {
        const { hapus, url } = e.currentTarget.dataset;
        $('#hapus [data-waktu]').textContent = hapus;
        $('#hapus form').action = url;
        $('#hapus').showModal();
    });
});

/* ---------- Profil ---------- */

const formSandi = $('[data-ganti-sandi]');
formSandi?.addEventListener('input', (e) => {
    const { sandi_sekarang: lama, sandi_baru: baru, sandi_baru_confirmation: ulang } = formSandi.elements;
    Object.entries(syaratSandi(baru.value)).forEach(([k, ok]) => $(`[data-syarat=${k}]`).toggleAttribute('data-terpenuhi', ok));
    if (e.target === lama) tandai(lama);
    tandai(baru, baru.value && baru.value === lama.value ? 'Tidak boleh sama dengan sandi sekarang.' : '');
    tandai(ulang, ulang.value && ulang.value !== baru.value ? 'Sandi belum sama.' : '');
    $('[type=submit]', formSandi).disabled = !(lama.value && sandiSah(baru.value) && baru.value === ulang.value && baru.value !== lama.value);
});

const foto = $('[data-foto]');
if (foto) {
    const form = foto.closest('form');
    const [input, img, hapus] = [$('input', foto), $('img[alt="Foto profil baru"]', foto), $('[data-hapus-foto]', foto)];
    const bulat = $('.size-28', foto);
    const atur = (berkas) => {
        if (img.src) URL.revokeObjectURL(img.src);
        img.hidden = hapus.hidden = !berkas;
        if (berkas) img.src = URL.createObjectURL(berkas);
        else img.removeAttribute('src');
    };
    input.addEventListener('change', () => {
        const [berkas] = input.files;
        if (!berkas) return;
        const pesan = !['image/jpeg', 'image/png'].includes(berkas.type) ? 'Foto harus JPG atau PNG.' : berkas.size > 2 * 1024 ** 2 ? 'Ukuran foto lebih dari 2 MB.' : '';
        tandai(input, pesan);
        if (pesan) return (input.value = '');
        form.elements.hapus_foto.value = 0;
        atur(berkas);
    });
    hapus.addEventListener('click', () => {
        input.value = '';
        form.elements.hapus_foto.value = 1;
        bulat.textContent = foto.dataset.inisial;
        atur(null);
    });
}

/* ---------- Lain-lain ---------- */

// "Unduh PDF" membuka dialog cetak browser; pilih "Simpan sebagai PDF".
$$('[data-cetak]').forEach((b) => b.addEventListener('click', () => window.print()));

const chat = $('[data-chat]');
if (chat) mulaiChat(chat);
