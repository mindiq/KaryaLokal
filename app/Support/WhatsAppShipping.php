<?php

namespace App\Support;

use App\Models\Klien;
use App\Models\Pesanan;
use App\Models\Produk;

class WhatsAppShipping
{
    /**
     * @param  array<string, mixed>  $mapping
     */
    public static function findSellerWhatsAppNumber(Pesanan $order, array $mapping): ?string
    {
        $sellerNames = [
            $order->getAttribute('nama_toko'),
            $order->getAttribute('slug_toko'),
            $order->getAttribute('seller_slug'),
            $order->getAttribute('kode_toko'),
        ];

        $product = $order->relationLoaded('produk') ? $order->getRelation('produk') : null;
        if ($product instanceof Produk) {
            $seller = $product->relationLoaded('klien') ? $product->getRelation('klien') : null;
            if ($seller instanceof Klien) {
                $sellerNames = array_merge($sellerNames, [
                    $seller->getAttribute('nama_toko'),
                    $seller->getAttribute('slug'),
                    $seller->getAttribute('slug_toko'),
                    $seller->getAttribute('kode_toko'),
                ]);
            }
        }

        $normalizedNames = array_filter(array_map(
            static fn ($name): string => self::normalizeSellerKey((string) $name),
            $sellerNames,
        ));

        foreach ($mapping as $mappedName => $sellerWa) {
            if (! is_string($sellerWa) || trim($sellerWa) === '') {
                continue;
            }

            if (in_array(self::normalizeSellerKey((string) $mappedName), $normalizedNames, true)) {
                return $sellerWa;
            }
        }

        return null;
    }

    public static function buildWhatsAppShippingUrl(Pesanan $order, ?string $sellerWa): ?string
    {
        $phone = preg_replace('/\D+/', '', (string) $sellerWa);

        if ($phone === '') {
            return null;
        }

        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        if (! preg_match('/\A\d{8,15}\z/', $phone)) {
            return null;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode(self::buildWhatsAppShippingMessage($order));
    }

    public static function buildWhatsAppShippingMessage(Pesanan $order): string
    {
        $paymentStatus = $order->pembayaran?->status_bayar;
        $paymentSummary = $paymentStatus === 'Terverifikasi'
            ? 'Terverifikasi (lunas)'
            : ($paymentStatus ?? 'Belum terverifikasi');
        $address = implode(', ', array_filter([
            trim((string) $order->alamat),
            trim((string) $order->kota_kecamatan),
            trim((string) $order->kode_pos),
        ], static fn (string $part): bool => $part !== ''));

        $lines = [
            'Halo, saya ingin mengatur pengiriman pesanan KaryaLokal.',
            '',
            'ID Pesanan: '.$order->kode_pesanan,
            'Status pembayaran: '.$paymentSummary,
            'Produk: '.$order->nama_produk.' × '.$order->jumlah,
            'Ongkir: Rp'.number_format((float) $order->ongkir, 0, ',', '.'),
            'Total: Rp'.number_format((float) $order->total_harga, 0, ',', '.'),
            'Pembeli: '.$order->nama_pembeli,
            'Penerima: '.$order->nama_penerima,
            'No. HP pembeli/penerima: '.$order->no_hp_penerima,
            'Alamat pengiriman: '.$address,
            'Jadwal/catatan pengiriman: Mohon konfirmasi hari dan waktu pengiriman dengan pembeli sebelum dikirim.',
        ];

        if ($order->catatan_hadiah) {
            $lines[] = 'Catatan hadiah: '.$order->catatan_hadiah;
        }

        return implode("\n", $lines);
    }

    private static function normalizeSellerKey(string $value): string
    {
        return preg_replace('/[\s._-]+/u', '', mb_strtolower(trim($value))) ?? '';
    }
}
