<?php

namespace Tests\Feature;

use App\Models\Klien;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Tests\TestCase;

class OrderShippingWhatsAppTest extends TestCase
{
    public function test_verified_order_shows_whatsapp_shipping_link_for_mapped_seller(): void
    {
        $view = $this->renderOrderDetail('Terverifikasi', [
            ' FLORIST BY_AYYE ' => '0812-3456-7890',
        ]);

        $view->assertSee('href="https://wa.me/6281234567890?text=', false)
            ->assertSee('target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('Pop-up diblokir browser.')
            ->assertSee('Atur Pengiriman via WhatsApp')
            ->assertSee('Pesanan sudah diterima');
    }

    public function test_unverified_order_keeps_whatsapp_shipping_button_disabled(): void
    {
        $view = $this->renderOrderDetail('Menunggu Verifikasi', [
            'floristby.ayye' => '0812-3456-7890',
        ]);

        $view->assertSee('Atur Pengiriman via WhatsApp')
            ->assertSee('<button type="button" class="tombol garis" disabled>', false)
            ->assertSee('Pembayaran belum terverifikasi. Tombol pengiriman WhatsApp baru aktif setelah pembayaran berhasil.')
            ->assertDontSee('href="https://wa.me/', false);
    }

    public function test_verified_order_without_seller_mapping_keeps_whatsapp_button_disabled(): void
    {
        $view = $this->renderOrderDetail('Terverifikasi', []);

        $view->assertSee('Atur Pengiriman via WhatsApp')
            ->assertSee('<button type="button" class="tombol garis" disabled>', false)
            ->assertSee('Nomor WhatsApp penjual belum tersedia atau formatnya tidak valid.')
            ->assertSee('Salin Ringkasan Pesanan')
            ->assertSee('Ringkasan pesanan tersalin.');
    }

    public function test_raw_seller_names_are_shown_only_in_local_development(): void
    {
        app()->detectEnvironment(static fn (): string => 'local');
        $localView = $this->renderOrderDetail('Terverifikasi', []);
        $localView->assertSee('Diagnostik WA:')
            ->assertSee('produk.klien.nama_toko="floristby.ayye"', false);
    }

    public function test_raw_seller_diagnostics_are_hidden_outside_local_development(): void
    {
        $view = $this->renderOrderDetail('Terverifikasi', []);

        $view->assertDontSee('Diagnostik WA:');
    }

    public function test_escapes_untrusted_text_in_the_whatsapp_summary(): void
    {
        $view = $this->renderOrderDetail('Terverifikasi', [], [
            'nama_produk' => "<script>alert('xss')</script>",
            'catatan_hadiah' => '<img src=x onerror=alert(1)>',
        ]);

        $view->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    private function renderOrderDetail(
        string $paymentStatus,
        array $whatsappMapping,
        array $orderOverrides = [],
    ): \Illuminate\Testing\TestView
    {
        config()->set('karyalokal.whatsapp_pengiriman', $whatsappMapping);

        $order = new Pesanan(array_merge([
            'id_pesanan' => 99,
            'kode_pesanan' => 'KL-261228-002',
            'status_pesanan' => 'Diproses',
            'nama_produk' => 'Bucket bunga mawar',
            'jumlah' => 2,
            'harga_satuan' => 100000,
            'ongkir' => 15000,
            'total_harga' => 215000,
            'nama_pembeli' => 'Nadia Amalia',
            'nama_penerima' => 'Nadia Amalia',
            'no_hp_penerima' => '0812-3456-7890',
            'alamat' => 'Jl. Melati No. 10',
            'kota_kecamatan' => 'Bandung',
            'kode_pos' => '40111',
        ], $orderOverrides));

        $order->setRelation('pembayaran', new Pembayaran([
            'metode_bayar' => 'Transfer Bank',
            'jenis_pembayaran' => 'Transfer Bank',
            'status_bayar' => $paymentStatus,
        ]));
        $order->setRelation('ulasan', null);

        $product = new Produk;
        $product->setRelation('klien', new Klien(['nama_toko' => 'floristby.ayye']));
        $order->setRelation('produk', $product);

        $this->withViewErrors([]);

        return $this->view('pembeli.detail', ['pesanan' => $order]);
    }
}
