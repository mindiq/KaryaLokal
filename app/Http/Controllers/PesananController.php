<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Ulasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    private function dipilih()
    {
        return auth('pembeli')->user()->keranjang()->where('dipilih', 1)->with('produk.klien')->get();
    }

    private function milikSaya(Pesanan $pesanan): void
    {
        abort_unless($pesanan->pembeli_id === auth('pembeli')->id(), 403);
    }

    public function checkout()
    {
        $items = $this->dipilih();
        if ($items->isEmpty() || $items->contains(fn ($i) => ! $i->tersedia())) {
            return redirect()->route('keranjang')->with('gagal', 'Pilih produk yang masih tersedia.');
        }

        return view('pembeli.checkout', ['items' => $items, 'pembeli' => auth('pembeli')->user()]);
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
            'metode_bayar' => 'required|in:Transfer Bank,QRIS',
        ]);

        $items = $this->dipilih();
        if ($items->isEmpty() || $items->contains(fn ($i) => ! $i->tersedia())) {
            return redirect()->route('keranjang')->with('gagal', 'Pilih produk yang masih tersedia.');
        }

        $pembeli = auth('pembeli')->user();
        $ongkir = config('karyalokal.ongkir');

        // Satu pesanan = satu produk (sesuai ERD)
        DB::transaction(function () use ($items, $data, $pembeli, $ongkir) {
            foreach ($items as $item) {
                $pesanan = Pesanan::create([
                    ...collect($data)->except('metode_bayar')->all(),
                    'kode_pesanan' => Pesanan::kodeBaru(),
                    'pembeli_id' => $pembeli->id_pembeli,
                    'product_id' => $item->produk_id,
                    'tgl_pesanan' => now(),
                    'nama_pembeli' => $pembeli->nama_pembeli,
                    'nama_produk' => $item->produk->nama_produk,
                    'jumlah' => $item->jumlah,
                    'harga_satuan' => $item->produk->harga,
                    'ongkir' => $ongkir,
                    'total_harga' => $item->produk->harga * $item->jumlah + $ongkir,
                    'status_pesanan' => 'Menunggu Pembayaran',
                    'metode_kirim' => config('karyalokal.metode_kirim'),
                    'batas_bayar' => now()->addHours(config('karyalokal.batas_bayar_jam')),
                ]);
                $pesanan->pembayaran()->create(['metode_bayar' => $data['metode_bayar']]);
                $item->delete();
            }
        }, 3);

        return redirect()->route('pesanan')->with('sukses', 'Pesanan dibuat. Silakan unggah bukti pembayaran.');
    }

    public function index()
    {
        return view('pembeli.pesanan', [
            'pesanan' => auth('pembeli')->user()->pesanan()->with('pembayaran')->latest('tgl_pesanan')->paginate(10),
        ]);
    }

    public function detail(Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);

        return view('pembeli.detail', ['pesanan' => $pesanan->load('pembayaran', 'ulasan', 'produk.klien')]);
    }

    public function unggahBukti(Request $request, Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);
        $bayar = $pesanan->pembayaran;
        abort_unless(in_array($bayar->status_bayar, ['Belum Dibayar', 'Bukti Ditolak']), 403);

        $request->validate(['bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120']);

        $bayar->update([
            // disimpan privat di storage/app/private/bukti
            'bukti_transfer' => $request->file('bukti')->store('bukti', 'local'),
            'status_bayar' => 'Menunggu Verifikasi',
            'waktu_bayar' => now(),
            'alasan_tolak' => null, 'verified_by' => null, 'waktu_verifikasi' => null,
            'nominal_bukti' => null, 'cek_nominal' => null, 'cek_referensi' => null, 'cek_terbaca' => null,
        ]);

        return back()->with('sukses', 'Bukti terkirim, menunggu verifikasi admin.');
    }

    public function diterima(Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);
        abort_unless($pesanan->status_pesanan === 'Diproses', 403);
        $pesanan->update(['status_pesanan' => 'Selesai', 'waktu_diterima' => now()]);

        return back()->with('sukses', 'Terima kasih. Anda sekarang bisa memberi ulasan.');
    }

    public function ulas(Request $request, Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);
        abort_unless($pesanan->status_pesanan === 'Selesai' && ! $pesanan->ulasan, 403);

        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'komentar' => 'required|string|min:10|max:500',
        ]);

        Ulasan::create($data + [
            'order_id' => $pesanan->id_pesanan,
            'product_id' => $pesanan->product_id,
            'pembeli_id' => $pesanan->pembeli_id,
            'nama_pembeli' => $pesanan->nama_pembeli,
        ]);

        return back()->with('sukses', 'Ulasan tersimpan.');
    }
}
