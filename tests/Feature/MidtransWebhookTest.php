<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Pembeli;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\MidtransService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use RuntimeException;
use Throwable;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pembeli', function (Blueprint $table): void {
            $table->id('id_pembeli');
            $table->string('nama_pembeli');
            $table->string('password');
            $table->timestamps();
        });

        Schema::create('keranjang', function (Blueprint $table): void {
            $table->id('id_keranjang');
            $table->unsignedBigInteger('pembeli_id');
        });

        Schema::create('produk', function (Blueprint $table): void {
            $table->id('id_produk');
            $table->unsignedBigInteger('client_id')->default(1);
            $table->unsignedBigInteger('category_id')->default(1);
            $table->string('nama_produk');
            $table->text('deskripsi')->nullable();
            $table->integer('stok');
            $table->string('status_produk')->default('Aktif');
            $table->decimal('harga', 12, 0);
            $table->text('foto')->nullable();
            $table->timestamps();
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('pesanan', function (Blueprint $table): void {
            $table->id('id_pesanan');
            $table->string('kode_pesanan')->unique();
            $table->unsignedBigInteger('pembeli_id');
            $table->unsignedBigInteger('product_id');
            $table->string('nama_pembeli');
            $table->string('nama_produk');
            $table->string('nama_penerima')->nullable();
            $table->string('no_hp_penerima')->nullable();
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 12, 0);
            $table->decimal('ongkir', 12, 0)->default(0);
            $table->decimal('total_harga', 12, 0);
            $table->string('status_pesanan')->default('Menunggu Pembayaran');
            $table->timestamp('tgl_pesanan')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table): void {
            $table->id('id_pembayaran');
            $table->unsignedBigInteger('order_id');
            $table->string('metode_bayar');
            $table->string('status_bayar')->default('Belum Dibayar');
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->string('jenis_pembayaran')->nullable();
            $table->timestamp('waktu_bayar')->nullable();
            $table->timestamp('waktu_verifikasi')->nullable();
            $table->decimal('nominal_bukti', 12, 0)->nullable();
            $table->boolean('cek_nominal')->nullable();
            $table->boolean('cek_referensi')->nullable();
            $table->boolean('cek_terbaca')->nullable();
            $table->timestamps();
        });

        config()->set('midtrans.server_key', 'test-server-key');
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('pesanan');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('keranjang');
        Schema::dropIfExists('pembeli');
        parent::tearDown();
    }

    public function test_settlement_notification_marks_payment_verified_and_order_processed(): void
    {
        $produk = Produk::create([
            'nama_produk' => 'Tas Rotan',
            'stok' => 5,
            'status_produk' => 'Aktif',
            'harga' => 200000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-001',
            'pembeli_id' => 1,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Tas Rotan',
            'jumlah' => 1,
            'harga_satuan' => 200000,
            'ongkir' => 0,
            'total_harga' => 200000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-001-1797',
        ]);

        $payload = [
            'order_id' => $bayar->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => '200000',
            'payment_type' => 'bank_transfer',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key'
        );

        $this->gunakanMidtransPalsu([(object) $payload]);

        $this->postJson(route('midtrans.notifikasi'), $payload)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('Terverifikasi', $bayar->fresh()->status_bayar);
        $this->assertSame('Diproses', $pesanan->fresh()->status_pesanan);
        $this->assertSame('bank_transfer', $bayar->fresh()->jenis_pembayaran);
        $this->assertSame(200000, $bayar->fresh()->nominal_bukti);
        $this->assertSame(1, $bayar->fresh()->cek_nominal);
        $this->assertSame(1, $bayar->fresh()->cek_referensi);
        $this->assertSame(1, $bayar->fresh()->cek_terbaca);
        $this->assertNotNull($bayar->fresh()->waktu_bayar);
        $this->assertNotNull($bayar->fresh()->waktu_verifikasi);
        $this->assertSame(4, $produk->fresh()->stok);
    }

    public function test_old_midtrans_order_id_matches_payment_by_base_order_code_once(): void
    {
        $logHandler = new TestHandler();
        Log::swap(new Logger('midtrans-test', [$logHandler]));

        $produk = Produk::create([
            'nama_produk' => 'Bucket Mawar',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 110000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-001',
            'pembeli_id' => 1,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Bucket Mawar',
            'jumlah' => 1,
            'harga_satuan' => 110000,
            'ongkir' => 0,
            'total_harga' => 110000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-001-1797',
        ]);

        $payload = [
            'order_id' => 'KL-261221-001-111',
            'status_code' => '200',
            'gross_amount' => '110000',
            'payment_type' => 'bank_transfer',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key'
        );

        $this->gunakanMidtransPalsu([(object) $payload, (object) $payload]);

        $this->postJson(route('midtrans.notifikasi'), $payload)->assertOk();
        $this->postJson(route('midtrans.notifikasi'), $payload)->assertOk();

        $this->assertSame('Terverifikasi', $bayar->fresh()->status_bayar);
        $this->assertSame('KL-261221-001-111', $bayar->fresh()->midtrans_order_id);
        $this->assertSame('Diproses', $pesanan->fresh()->status_pesanan);
        $this->assertSame(1, $produk->fresh()->stok);
        $this->assertFalse($logHandler->hasWarningRecords());
    }

    public function test_second_settlement_for_verified_payment_does_not_change_stock(): void
    {
        $logHandler = new TestHandler();
        Log::swap(new Logger('midtrans-test', [$logHandler]));

        $produk = Produk::create([
            'nama_produk' => 'Hampers',
            'stok' => 3,
            'status_produk' => 'Aktif',
            'harga' => 200000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-002',
            'pembeli_id' => 1,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Hampers',
            'jumlah' => 1,
            'harga_satuan' => 200000,
            'ongkir' => 0,
            'total_harga' => 200000,
            'status_pesanan' => 'Diproses',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Terverifikasi',
            'midtrans_order_id' => 'KL-261221-002-1797',
        ]);

        $payload = [
            'order_id' => 'KL-261221-002-111',
            'status_code' => '200',
            'gross_amount' => '200000',
            'payment_type' => 'bank_transfer',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key'
        );

        $this->gunakanMidtransPalsu([(object) $payload]);

        $this->postJson(route('midtrans.notifikasi'), $payload)->assertOk();

        $this->assertSame('Terverifikasi', $bayar->fresh()->status_bayar);
        $this->assertSame('Diproses', $pesanan->fresh()->status_pesanan);
        $this->assertSame(3, $produk->fresh()->stok);
        $this->assertTrue($logHandler->hasWarning([
            'message' => 'Midtrans: pembayaran ganda, perlu refund',
            'context' => [
                'kode_pesanan' => 'KL-261221-002',
                'order_id' => 'KL-261221-002-111',
                'gross_amount' => '200000',
            ],
        ]));
    }

    public function test_settlement_with_wrong_amount_does_not_change_payment_order_or_stock(): void
    {
        $produk = Produk::create([
            'nama_produk' => 'Tas Rajut',
            'stok' => 4,
            'status_produk' => 'Aktif',
            'harga' => 150000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-003',
            'pembeli_id' => 1,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Tas Rajut',
            'jumlah' => 1,
            'harga_satuan' => 150000,
            'ongkir' => 0,
            'total_harga' => 150000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-003-222',
        ]);
        $statusMidtrans = (object) [
            'order_id' => 'KL-261221-003-222',
            'gross_amount' => '149999',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
        ];
        $payload = $this->payloadWebhook('KL-261221-003-222', '150000');

        $this->gunakanMidtransPalsu([$statusMidtrans]);

        $this->postJson(route('midtrans.notifikasi'), $payload)->assertOk();

        $this->assertSame('Belum Dibayar', $bayar->fresh()->status_bayar);
        $this->assertSame('Menunggu Pembayaran', $pesanan->fresh()->status_pesanan);
        $this->assertSame('KL-261221-003-222', $bayar->fresh()->midtrans_order_id);
        $this->assertSame(4, $produk->fresh()->stok);
    }

    public function test_webhook_uses_midtrans_status_instead_of_notification_status(): void
    {
        $produk = Produk::create([
            'nama_produk' => 'Vas Rotan',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 90000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-004',
            'pembeli_id' => 1,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Vas Rotan',
            'jumlah' => 1,
            'harga_satuan' => 90000,
            'ongkir' => 0,
            'total_harga' => 90000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-004-333',
        ]);
        $midtrans = $this->gunakanMidtransPalsu([(object) [
            'order_id' => 'KL-261221-004-333',
            'gross_amount' => '90000',
            'transaction_status' => 'settlement',
            'payment_type' => 'gopay',
        ]]);
        $payload = $this->payloadWebhook('KL-261221-004-333', '90000', [
            'transaction_status' => 'pending',
        ]);

        $this->postJson(route('midtrans.notifikasi'), $payload)->assertOk();

        $this->assertSame('Terverifikasi', $bayar->fresh()->status_bayar);
        $this->assertSame(['KL-261221-004-333'], $midtrans->requestedOrderIds);
        $this->assertSame(1, $produk->fresh()->stok);
    }

    public function test_capture_requires_fraud_status_accept_before_marking_payment_paid(): void
    {
        $produk = Produk::create([
            'nama_produk' => 'Vas Kecil',
            'stok' => 3,
            'status_produk' => 'Aktif',
            'harga' => 50000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-010',
            'pembeli_id' => 1,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Vas Kecil',
            'jumlah' => 1,
            'harga_satuan' => 50000,
            'ongkir' => 0,
            'total_harga' => 50000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-010-101',
        ]);
        $this->gunakanMidtransPalsu([(object) [
            'order_id' => 'KL-261221-010-101',
            'gross_amount' => '50000',
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]]);

        $this->postJson(
            route('midtrans.notifikasi'),
            $this->payloadWebhook('KL-261221-010-101', '50000')
        )->assertOk();

        $this->assertSame('Belum Dibayar', $bayar->fresh()->status_bayar);
        $this->assertSame('Menunggu Pembayaran', $pesanan->fresh()->status_pesanan);
        $this->assertSame(3, $produk->fresh()->stok);
    }

    public function test_status_endpoint_returns_midtrans_status_and_indonesian_message(): void
    {
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli',
            'password' => 'password',
        ]);
        $produk = Produk::create([
            'nama_produk' => 'Bunga Kering',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 75000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-005',
            'pembeli_id' => $pembeli->id_pembeli,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Bunga Kering',
            'jumlah' => 1,
            'harga_satuan' => 75000,
            'ongkir' => 0,
            'total_harga' => 75000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-005-444',
        ]);
        $this->gunakanMidtransPalsu([(object) [
            'order_id' => 'KL-261221-005-444',
            'gross_amount' => '75000',
            'transaction_status' => 'pending',
        ]]);

        $this->actingAs($pembeli, 'pembeli')
            ->postJson(route('pesanan.midtrans.cek', $pesanan))
            ->assertOk()
            ->assertExactJson([
                'status' => 'Belum Dibayar',
                'midtrans_status' => 'pending',
                'order_id' => 'KL-261221-005-444',
                'pesan' => 'Pembayaran belum selesai di Midtrans.',
            ]);
    }

    public function test_bayar_reuses_saved_snap_token_when_midtrans_transaction_is_pending(): void
    {
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli',
            'password' => 'password',
        ]);
        $produk = Produk::create([
            'nama_produk' => 'Lilin Aromaterapi',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 60000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-006',
            'pembeli_id' => $pembeli->id_pembeli,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Lilin Aromaterapi',
            'jumlah' => 1,
            'harga_satuan' => 60000,
            'ongkir' => 0,
            'total_harga' => 60000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-006-555',
            'snap_token' => 'saved-snap-token',
        ]);
        $midtrans = $this->gunakanMidtransPalsu([(object) [
            'order_id' => 'KL-261221-006-555',
            'transaction_status' => 'pending',
        ]]);

        $this->actingAs($pembeli, 'pembeli')
            ->postJson(route('pesanan.midtrans', $pesanan))
            ->assertOk()
            ->assertExactJson(['token' => 'saved-snap-token']);

        $this->assertSame(['KL-261221-006-555'], $midtrans->requestedOrderIds);
        $this->assertSame('KL-261221-006-555', $bayar->fresh()->midtrans_order_id);
    }

    public function test_bayar_is_forbidden_after_payment_is_verified(): void
    {
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli',
            'password' => 'password',
        ]);
        $produk = Produk::create([
            'nama_produk' => 'Dompet Kain',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 80000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-011',
            'pembeli_id' => $pembeli->id_pembeli,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Dompet Kain',
            'jumlah' => 1,
            'harga_satuan' => 80000,
            'ongkir' => 0,
            'total_harga' => 80000,
            'status_pesanan' => 'Diproses',
        ]);
        Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Terverifikasi',
            'midtrans_order_id' => 'KL-261221-011-111',
            'snap_token' => 'saved-snap-token',
        ]);
        $midtrans = $this->gunakanMidtransPalsu([]);

        $this->actingAs($pembeli, 'pembeli')
            ->postJson(route('pesanan.midtrans', $pesanan))
            ->assertForbidden();

        $this->assertSame([], $midtrans->requestedOrderIds);
    }

    public function test_webhook_acknowledges_unknown_order_without_calling_midtrans(): void
    {
        $logHandler = new TestHandler();
        Log::swap(new Logger('midtrans-test', [$logHandler]));
        $payload = $this->payloadWebhook('KL-261221-999-888', '100000');
        $midtrans = $this->gunakanMidtransPalsu([]);

        $this->postJson(route('midtrans.notifikasi'), $payload)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame([], $midtrans->requestedOrderIds);
        $this->assertTrue($logHandler->hasWarningThatContains('Midtrans pesanan tidak ditemukan'));
    }

    public function test_bayar_reuses_saved_snap_token_when_midtrans_returns_not_found(): void
    {
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli',
            'password' => 'password',
        ]);
        $produk = Produk::create([
            'nama_produk' => 'Gantungan Kunci',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 25000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-007',
            'pembeli_id' => $pembeli->id_pembeli,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Gantungan Kunci',
            'jumlah' => 1,
            'harga_satuan' => 25000,
            'ongkir' => 0,
            'total_harga' => 25000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-007-777',
            'snap_token' => 'saved-snap-token',
        ]);
        $midtrans = $this->gunakanMidtransPalsu([new RuntimeException('Not found', 404)]);

        $this->actingAs($pembeli, 'pembeli')
            ->postJson(route('pesanan.midtrans', $pesanan))
            ->assertOk()
            ->assertExactJson(['token' => 'saved-snap-token']);

        $this->assertSame(['KL-261221-007-777'], $midtrans->requestedOrderIds);
        $this->assertSame('KL-261221-007-777', $bayar->fresh()->midtrans_order_id);
    }

    public function test_bayar_creates_a_new_order_only_when_saved_transaction_expired(): void
    {
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli',
            'password' => 'password',
        ]);
        $produk = Produk::create([
            'nama_produk' => 'Kartu Ucapan',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 30000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-008',
            'pembeli_id' => $pembeli->id_pembeli,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Kartu Ucapan',
            'jumlah' => 1,
            'harga_satuan' => 30000,
            'ongkir' => 0,
            'total_harga' => 30000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-008-777',
            'snap_token' => 'expired-snap-token',
        ]);
        $midtrans = $this->gunakanMidtransPalsu([(object) [
            'order_id' => 'KL-261221-008-777',
            'transaction_status' => 'expire',
        ]]);

        $this->actingAs($pembeli, 'pembeli')
            ->postJson(route('pesanan.midtrans', $pesanan))
            ->assertOk()
            ->assertExactJson(['token' => 'new-snap-token']);

        $this->assertSame(['KL-261221-008-777'], $midtrans->requestedOrderIds);
        $this->assertNotSame('KL-261221-008-777', $bayar->fresh()->midtrans_order_id);
        $this->assertSame('new-snap-token', $bayar->fresh()->snap_token);
        $this->assertTrue(str_starts_with($bayar->fresh()->midtrans_order_id, 'KL-261221-008-'));
        $this->assertSame(1, count($midtrans->snapPayloads));
    }

    public function test_sinkron_midtrans_artisan_command_applies_payment_status(): void
    {
        $produk = Produk::create([
            'nama_produk' => 'Buket Mini',
            'stok' => 2,
            'status_produk' => 'Aktif',
            'harga' => 45000,
        ]);
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'KL-261221-009',
            'pembeli_id' => 1,
            'product_id' => $produk->id_produk,
            'nama_pembeli' => 'Pembeli',
            'nama_produk' => 'Buket Mini',
            'jumlah' => 1,
            'harga_satuan' => 45000,
            'ongkir' => 0,
            'total_harga' => 45000,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $bayar = Pembayaran::create([
            'order_id' => $pesanan->id_pesanan,
            'metode_bayar' => 'Midtrans',
            'status_bayar' => 'Belum Dibayar',
            'midtrans_order_id' => 'KL-261221-009-999',
        ]);
        $midtrans = $this->gunakanMidtransPalsu([(object) [
            'order_id' => 'KL-261221-009-999',
            'gross_amount' => '45000',
            'transaction_status' => 'settlement',
            'payment_type' => 'gopay',
        ]]);

        $this->assertSame(
            0,
            Artisan::call('karyalokal:sinkron-midtrans', ['kode_pesanan' => 'KL-261221-009'])
        );

        $this->assertSame('Terverifikasi', $bayar->fresh()->status_bayar);
        $this->assertSame('Diproses', $pesanan->fresh()->status_pesanan);
        $this->assertSame(1, $produk->fresh()->stok);
        $this->assertSame(['KL-261221-009-999'], $midtrans->requestedOrderIds);
    }

    public function test_order_list_syncs_only_recent_payments_on_the_current_page(): void
    {
        $this->freezeTime();
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli',
            'password' => 'password',
        ]);
        $produk = Produk::create([
            'nama_produk' => 'Buket Kecil',
            'stok' => 20,
            'status_produk' => 'Aktif',
            'harga' => 40000,
        ]);
        $now = now();
        $statuses = [];

        for ($nomor = 1; $nomor <= 11; $nomor++) {
            $kodePesanan = sprintf('KL-261221-%03d', $nomor);
            $orderId = $kodePesanan.'-1';
            $tglPesanan = $nomor <= 9
                ? $now->copy()->subMinutes($nomor)
                : $now->copy()->subDays($nomor - 7);
            $pesanan = Pesanan::create([
                'kode_pesanan' => $kodePesanan,
                'pembeli_id' => $pembeli->id_pembeli,
                'product_id' => $produk->id_produk,
                'nama_pembeli' => 'Pembeli',
                'nama_produk' => 'Buket Kecil',
                'jumlah' => 1,
                'harga_satuan' => 40000,
                'ongkir' => 0,
                'total_harga' => 40000,
                'status_pesanan' => 'Menunggu Pembayaran',
                'tgl_pesanan' => $tglPesanan,
            ]);
            Pembayaran::create([
                'order_id' => $pesanan->id_pesanan,
                'metode_bayar' => 'Midtrans',
                'status_bayar' => 'Belum Dibayar',
                'midtrans_order_id' => $orderId,
            ]);

            if ($nomor <= 9) {
                $statuses[] = (object) [
                    'order_id' => $orderId,
                    'transaction_status' => 'pending',
                ];
            }
        }

        $midtrans = $this->gunakanMidtransPalsu($statuses);

        $this->actingAs($pembeli, 'pembeli')
            ->get(route('pesanan'))
            ->assertOk()
            ->assertSee('Pembayaran: Midtrans');

        $this->assertSame(9, count($midtrans->requestedOrderIds));
    }

    private function gunakanMidtransPalsu(array $statuses): FakeMidtransService
    {
        $midtrans = new FakeMidtransService($statuses);
        $this->app->instance(MidtransService::class, $midtrans);

        return $midtrans;
    }

    private function payloadWebhook(string $orderId, string $grossAmount, array $overrides = []): array
    {
        $payload = array_merge([
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
        ], $overrides);
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key'
        );

        return $payload;
    }
}

class FakeMidtransService extends MidtransService
{
    public array $requestedOrderIds = [];
    public array $snapPayloads = [];

    public function __construct(private array $statuses)
    {
        parent::__construct();
    }

    public function status(string $orderId): object
    {
        $this->requestedOrderIds[] = $orderId;
        $status = array_shift($this->statuses);

        if ($status instanceof Throwable) {
            throw $status;
        }
        if ($status === null) {
            throw new RuntimeException('No fake Midtrans status configured.');
        }

        return (object) $status;
    }

    public function snapToken(array $payload): string
    {
        $this->snapPayloads[] = $payload;

        return 'new-snap-token';
    }
}
