<?php

namespace Tests\Unit;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Support\WhatsAppShipping;
use PHPUnit\Framework\TestCase;

class WhatsAppShippingTest extends TestCase
{
    public function test_builds_encoded_shipping_message_and_normalizes_local_seller_number(): void
    {
        $order = new Pesanan([
            'kode_pesanan' => 'KL-261228-002',
            'nama_produk' => 'Bucket bunga mawar',
            'jumlah' => 2,
            'ongkir' => 15000,
            'total_harga' => 215000,
            'nama_pembeli' => 'Nadia Amalia',
            'nama_penerima' => 'Nadia Amalia',
            'no_hp_penerima' => '0812-3456-7890',
            'alamat' => 'Jl. Melati No. 10',
            'kota_kecamatan' => 'Bandung',
            'kode_pos' => '40111',
            'catatan_hadiah' => 'Semoga lekas sembuh',
        ]);
        $order->setRelation('pembayaran', new Pembayaran(['status_bayar' => 'Terverifikasi']));

        $url = WhatsAppShipping::buildWhatsAppShippingUrl($order, '0812-3456 7890');

        $this->assertSame(
            'https://wa.me/6281234567890?text='.rawurlencode(implode("\n", [
                'Halo, saya ingin mengatur pengiriman pesanan KaryaLokal.',
                '',
                'ID Pesanan: KL-261228-002',
                'Status pembayaran: Terverifikasi (lunas)',
                'Produk: Bucket bunga mawar × 2',
                'Ongkir: Rp15.000',
                'Total: Rp215.000',
                'Pembeli: Nadia Amalia',
                'Penerima: Nadia Amalia',
                'No. HP pembeli/penerima: 0812-3456-7890',
                'Alamat pengiriman: Jl. Melati No. 10, Bandung, 40111',
                'Jadwal/catatan pengiriman: Mohon konfirmasi hari dan waktu pengiriman dengan pembeli sebelum dikirim.',
                'Catatan hadiah: Semoga lekas sembuh',
            ])),
            $url,
        );
    }

    public function test_returns_null_when_seller_number_is_missing_or_invalid(): void
    {
        $order = new Pesanan;

        $this->assertNull(WhatsAppShipping::buildWhatsAppShippingUrl($order, null));
        $this->assertNull(WhatsAppShipping::buildWhatsAppShippingUrl($order, 'nomor tidak valid'));
    }

    public function test_matches_seller_names_despite_case_and_separator_variations(): void
    {
        $order = new Pesanan;
        $product = new \App\Models\Produk;
        $product->setRelation('klien', new \App\Models\Klien(['nama_toko' => 'Florist By_Ayye']));
        $order->setRelation('produk', $product);

        foreach ([' floristby.ayye ', 'FLORIST BY-AYYE', 'Florist_By.Ayye'] as $mappingKey) {
            $this->assertSame(
                '6281234567890',
                WhatsAppShipping::findSellerWhatsAppNumber($order, [$mappingKey => '6281234567890']),
            );
        }
    }

    public function test_falls_back_to_seller_slug_stored_on_order(): void
    {
        $order = new Pesanan(['seller_slug' => 'Florist By_Ayye']);

        $this->assertSame(
            '6281234567890',
            WhatsAppShipping::findSellerWhatsAppNumber($order, ['floristby.ayye' => '6281234567890']),
        );
    }
}
