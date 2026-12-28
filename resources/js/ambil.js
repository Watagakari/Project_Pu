const umum = {
    401: 'Sesi Anda sudah berakhir. Muat ulang halaman, lalu masuk lagi.',
    404: 'Data tidak ditemukan. Muat ulang halaman.',
    413: 'Berkas terlalu besar.',
    419: 'Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.',
    429: 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.',
};

/** POST ke Laravel. Hasil: { ok, data } atau { galat } (validasi) atau { pesan }. */
export async function ambil(url, data) {
    try {
        const r = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: data,
        });
        const isi = await r.json().catch(() => ({}));
        if (r.ok) return { ok: true, data: isi };
        if (r.status === 422 && isi.errors) return { galat: isi.errors };
        return { pesan: umum[r.status] ?? (r.status < 500 && isi.message ? isi.message : 'Terjadi gangguan. Coba lagi beberapa saat.') };
    } catch {
        return { pesan: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.' };
    }
}
