<?php

namespace Database\Seeders;

use App\Models\Aplikasi;
use Illuminate\Database\Seeder;

/** 24 aplikasi Direktorat Jenderal Bina Marga. Aman dijalankan ulang. */
class AplikasiSeeder extends Seeder
{
    public const DAFTAR = [
        'AJT' => 'Arsip Jembatan dan Terowongan',
        'KKJTJ' => 'Komisi Keamanan Jembatan dan Terowongan Jalan',
        'APK' => 'Aplikasi Pengawasan Konstruksi',
        'BIM' => 'Common Data Environment (CDE) BIM Ditjen Bina Marga',
        'BIMA' => 'Chatbot Interaktif',
        'ELEGAN' => 'Elektronik Ledger Jalan',
        'E-Monitoring' => 'Integrated Electronic Monitoring',
        'INSLOPE' => 'Sistem Manajemen Lereng Jalan',
        'Dashboard BM' => 'Dashboard Bina Marga',
        'INVIJ' => 'Inspeksi Visual Jembatan',
        'IRMS V3' => 'Indonesian Road Management System',
        'KIBIMA' => 'Kepatuhan Intern Bina Marga',
        'LINI' => 'Aplikasi LINI',
        'OKSip' => 'One Klik Sistem Integrasi Perizinan',
        'PKRMS' => 'Desktop PKRMS',
        'POK Online' => 'Petunjuk Operasional Kegiatan',
        'Jalan Kita' => 'Aplikasi pusat aduan dan layanan aspirasi masyarakat',
        'SIDAKO-POK' => 'Sidako',
        'SIPP' => 'Sistem Informasi Pemantauan Proyek',
        'SIKUMIS' => 'Sistem Informasi Dokumen Teknis Direktorat Jenderal Bina Marga',
        'SIPAKAR' => 'Sistem Informasi Padat Karya',
        'SITIA' => 'Sinergitas Transparansi Integrasi Akuntabel',
        'SMD' => 'Sistem Masukan Data',
        'SiSari' => 'Sistem Informasi pemanfaatan Sisa Anggaran sumber dana Rupiah murni',
    ];

    private const NAMA_LAIN = ['E-Monitoring' => 'emon, monev', 'IRMS V3' => 'IRMS', 'Dashboard BM' => 'dashboard', 'SIDAKO-POK' => 'sidako'];

    public function run(): void
    {
        foreach (self::DAFTAR as $nama => $kepanjangan) {
            $a = Aplikasi::firstOrNew(['aplikasi' => $nama]);
            $a->kepanjangan ??= $kepanjangan;
            $a->nama_lain ??= self::NAMA_LAIN[$nama] ?? null;
            $a->save();
        }
    }
}
