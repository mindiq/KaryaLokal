<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Ulasan;
use App\Services\MidtransService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PesananController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    private function dipilih()
    {
        return auth('pembeli')->user()
            ->keranjang()
            ->where('dipilih', 1)
            ->with('produk.klien')
            ->get();
    }
    
    private function milikSaya(Pesanan $pesanan): void
    {
        abort_unless(
            $pesanan->pembeli_id === auth('pembeli')->id(),
            403
        );
    }

    public function checkout()
    {
        $items = $this->dipilih();

        if (
            $items->isEmpty()
            || $items->contains(fn ($i) => ! $i->tersedia())
        ) {
            return redirect()
                ->route('keranjang')
                ->with('gagal', 'Pilih produk yang masih tersedia.');
        }

        $pembeli = auth('pembeli')->user();
        $alamatUtama = $pembeli->alamatUtama();

        $alamatSebelumnya = Pesanan::where('pembeli_id', $pembeli->id_pembeli)
            ->select([
                'nama_penerima',
                'no_hp_penerima',
                'alamat',
                'kota_kecamatan',
                'kode_pos',
            ])
            ->selectRaw('MAX(tgl_pesanan) as tgl_terakhir')
            ->groupBy([
                'nama_penerima',
                'no_hp_penerima',
                'alamat',
                'kota_kecamatan',
                'kode_pos',
            ])
            ->orderByRaw('MAX(tgl_pesanan) desc')
            ->limit(8)
            ->get()
            ->filter(function ($alamat) use ($alamatUtama, $pembeli) {
                if (! $alamatUtama) {
                    return true;
                }

                return $alamat->nama_penerima !== $pembeli->nama_pembeli
                    || $alamat->no_hp_penerima !== $pembeli->no_hp
                    || $alamat->alamat !== $alamatUtama['alamat']
                    || $alamat->kota_kecamatan !== $alamatUtama['kota_kecamatan']
                    || $alamat->kode_pos !== $alamatUtama['kode_pos'];
            })
            ->take(4)
            ->values();

        return view('pembeli.checkout', [
            'items' => $items,
            'pembeli' => $pembeli,
            'alamatUtama' => $alamatUtama,
            'alamatSebelumnya' => $alamatSebelumnya,
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'nama_penerima' => 'required|string|max:120',
            'no_hp_penerima' => 'required|string|max:20',
            'alamat' => 'required|string|max:300',
            'kota_kecamatan' => 'required|string|max:120',
            'kode_pos' => 'required|digits:5',
            'catatan_hadiah' => 'nullable|string|max:250',
            'metode_bayar' => 'required|in:Midtrans,Transfer Bank,QRIS',
            'simpan_utama' => 'nullable|boolean',
        ]);

        $simpanUtama = $request->boolean('simpan_utama');
        unset($data['simpan_utama']);

        $pembeli = auth('pembeli')->user();
        $ongkir = config('karyalokal.ongkir');

        $berhasil = DB::transaction(function () use (
            $data,
            $pembeli,
            $ongkir
        ) {
            // Ambil dan kunci item keranjang yang dipilih.
            $items = $pembeli->keranjang()
                ->where('dipilih', 1)
                ->orderBy('id_keranjang')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                return false;
            }

            // Kunci seluruh produk agar pemeriksaan stok
            // tidak menggunakan data yang sudah berubah.
            $produkIds = $items->pluck('produk_id')
                ->unique()
                ->sort()
                ->values();

            $produks = Produk::withTrashed()
                ->with('klien')
                ->whereIn('id_produk', $produkIds)
                ->orderBy('id_produk')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_produk');

            // Periksa ulang seluruh produk sebelum membuat pesanan.
            foreach ($items as $item) {
                $produk = $produks->get($item->produk_id);

                if (
                    ! $produk
                    || $produk->trashed()
                    || $produk->status_produk !== 'Aktif'
                    || ! $produk->klien
                    || ! $produk->klien->aktif()
                    || $produk->stok < $item->jumlah
                ) {
                    return false;
                }
            }

            // Semua produk lolos pemeriksaan.
            // Sekarang pesanan dan pembayaran dapat dibuat.
            foreach ($items as $item) {
                $produk = $produks->get($item->produk_id);

                $pesanan = Pesanan::create([
                    ...collect($data)->except('metode_bayar')->all(),

                    'kode_pesanan' => Pesanan::kodeBaru(),
                    'pembeli_id' => $pembeli->id_pembeli,
                    'product_id' => $produk->id_produk,
                    'tgl_pesanan' => now(),

                    'nama_pembeli' => $pembeli->nama_pembeli,
                    'nama_produk' => $produk->nama_produk,

                    'jumlah' => $item->jumlah,
                    'harga_satuan' => $produk->harga,
                    'ongkir' => $ongkir,
                    'total_harga' => (
                        $produk->harga * $item->jumlah
                    ) + $ongkir,

                    'status_pesanan' => 'Menunggu Pembayaran',
                    'metode_kirim' => config('karyalokal.metode_kirim'),
                    'batas_bayar' => now()->addHours(
                        config('karyalokal.batas_bayar_jam')
                    ),
                ]);

                $pesanan->pembayaran()->create([
                    'metode_bayar' => $data['metode_bayar'],
                ]);

                $item->delete();
            }

            return true;
        }, 3);

        if (! $berhasil) {
            return redirect()
                ->route('keranjang')
                ->with(
                    'gagal',
                    'Produk tidak tersedia atau stok berubah. Silakan periksa keranjang kembali.'
                );
        }

        if ($simpanUtama) {
            $pembeli->simpanAlamatUtama([
                'alamat' => $data['alamat'],
                'kota_kecamatan' => $data['kota_kecamatan'],
                'kode_pos' => $data['kode_pos'],
            ]);
        }

        return redirect()
            ->route('pesanan')
            ->with(
                'sukses',
                $data['metode_bayar'] === 'Midtrans'
                    ? 'Pesanan dibuat. Silakan bayar melalui Midtrans.'
                    : 'Pesanan dibuat. Silakan unggah bukti pembayaran.'
            );
    }

    public function index(): View
    {
        $pesanan = auth('pembeli')->user()
            ->pesanan()
            ->with('pembayaran')
            ->latest('tgl_pesanan')
            ->orderByDesc('id_pesanan')
            ->paginate(10);
        $batasSinkronisasi = now()->subDays(2);

        foreach ($pesanan as $itemPesanan) {
            $bayar = $itemPesanan->pembayaran;
            if (
                $bayar
                && $bayar->metode_bayar === 'Midtrans'
                && $bayar->status_bayar === 'Belum Dibayar'
                && $bayar->midtrans_order_id
                && $itemPesanan->tgl_pesanan?->gte($batasSinkronisasi)
            ) {
                try {
                    $this->midtrans->sinkronkan($itemPesanan);
                } catch (Throwable $e) {
                    Log::error(
                        'Midtrans gagal menyinkronkan daftar pesanan',
                        ['kode_pesanan' => $itemPesanan->kode_pesanan] + $this->midtrans->exceptionContext($e)
                    );
                }
            }
        }

        $pesanan->load('pembayaran');

        return view('pembeli.pesanan', [
            'pesanan' => $pesanan,
        ]);
    }

    public function detail(Pesanan $pesanan): View
    {
        $this->milikSaya($pesanan);
        $bayar = $pesanan->pembayaran;

        if (
            $bayar
            && $bayar->metode_bayar === 'Midtrans'
            && $bayar->status_bayar === 'Belum Dibayar'
            && $bayar->midtrans_order_id
            && $pesanan->tgl_pesanan?->gte(now()->subDays(2))
        ) {
            try {
                $this->midtrans->sinkronkan($pesanan);
            } catch (Throwable $e) {
                Log::error(
                    'Midtrans gagal menyinkronkan detail pesanan',
                    ['kode_pesanan' => $pesanan->kode_pesanan] + $this->midtrans->exceptionContext($e)
                );
            }
        }

        return view('pembeli.detail', [
            'pesanan' => $pesanan->load(
                'pembayaran',
                'ulasan',
                'produk.klien'
            ),
        ]);
    }

    public function unggahBukti(Request $request, Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);

        $bayar = $pesanan->pembayaran;

        abort_unless(
            $bayar
            && in_array(
                $bayar->status_bayar,
                ['Belum Dibayar', 'Bukti Ditolak']
            ),
            403
        );

        $request->validate([
            'bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $bayar->update([
            'bukti_transfer' => $request->file('bukti')
                ->store('bukti', 'local'),

            'status_bayar' => 'Menunggu Verifikasi',
            'waktu_bayar' => now(),

            'alasan_tolak' => null,
            'verified_by' => null,
            'waktu_verifikasi' => null,
            'nominal_bukti' => null,
            'cek_nominal' => null,
            'cek_referensi' => null,
            'cek_terbaca' => null,
        ]);

        return back()->with(
            'sukses',
            'Bukti terkirim, menunggu verifikasi admin.'
        );
    }

    public function diterima(Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);

        DB::transaction(function () use ($pesanan) {
            $pesanan = Pesanan::whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $bayar = $pesanan->pembayaran;

            abort_unless(
                $pesanan->status_pesanan === 'Diproses'
                && $bayar
                && $bayar->status_bayar === 'Terverifikasi',
                403
            );

            $pesanan->update([
                'status_pesanan' => 'Selesai',
                'waktu_diterima' => now(),
            ]);
        });

        return back()->with(
            'sukses',
            'Terima kasih. Anda sekarang bisa memberi ulasan.'
        );
    }

    public function ulas(Request $request, Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);

        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'komentar' => 'required|string|min:10|max:500',
        ]);

        DB::transaction(function () use ($pesanan, $data) {
            $pesanan = Pesanan::whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $pesanan->pembeli_id === auth('pembeli')->id()
                && $pesanan->status_pesanan === 'Selesai'
                && ! $pesanan->ulasan()->exists(),
                403
            );

            Ulasan::create($data + [
                'order_id' => $pesanan->id_pesanan,
                'product_id' => $pesanan->product_id,
                'pembeli_id' => $pesanan->pembeli_id,
                'nama_pembeli' => $pesanan->nama_pembeli,
            ]);
        });

        return back()->with('sukses', 'Ulasan tersimpan.');
    }
}
?>