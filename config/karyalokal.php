<?php

return [
    'ongkir' => 15000,
    'metode_kirim' => 'Pengiriman diatur langsung bersama penjual via WhatsApp setelah pembayaran terverifikasi.',
    'batas_bayar_jam' => 8,

    // GANTI dengan rekening resmi Anda. Nilai di bawah hanya contoh.
    'rekening' => 'Bank Contoh 000-000-0000 a.n. KaryaLokal',
    // Simpan gambar QRIS di public/uploads/qris.png
    'qris' => 'uploads/qris.png',

    // Keys match nama_toko after trimming and case normalization.
    'whatsapp_pengiriman' => [
        'floristby.ayye' => env('WA_PENGIRIMAN_FLORISTBY_AYYE'),
    ],
];
