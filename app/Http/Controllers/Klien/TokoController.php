<?php

namespace App\Http\Controllers\Klien;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class TokoController extends Controller
{
    private function klien()
    {
        return auth('klien')->user();
    }

    private function pesananToko()
    {
        return Pesanan::whereHas('produk', fn ($q) => $q->withTrashed()->where('client_id', $this->klien()->id_client));
    }

    public function dashboard()
    {
        return view('klien.dashboard', [
            'klien' => $this->klien(),
            'produk' => $this->klien()->produk()->latest()->get(),
            'pesananDiproses' => $this->pesananToko()->where('status_pesanan', 'Diproses')->count(),
        ]);
    }

    public function pesanan()
    {
        return view('klien.pesanan', [
            'pesanan' => $this->pesananToko()->with('pembayaran')->latest('tgl_pesanan')->paginate(15),
        ]);
    }

    public function profil()
    {
        return view('klien.profil', ['klien' => $this->klien()]);
    }

    public function simpanProfil(Request $request)
    {
        $data = $request->validate([
            'nama_pemilik' => 'required|string|max:120',
            'nama_toko' => 'required|string|max:120',
            'no_hp' => 'required|string|max:20',
            'deskripsi_usaha' => 'nullable|string|max:2000',
            'alamat_usaha' => 'nullable|string|max:255',
            'kota' => 'nullable|string|max:80',
            'provinsi' => 'nullable|string|max:80',
            'tahun_berdiri' => 'nullable|integer|between:1900,'.now()->year,
            'hari_operasional' => 'nullable|string|max:60',
            'jam_buka' => 'nullable|date_format:H:i',
            'jam_tutup' => 'nullable|date_format:H:i',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|extensions:jpg,jpeg,png|max:1024',
        ]);

        if ($file = $request->file('logo')) {
            $mime = $file->getMimeType();
            $mime = $mime === 'image/jpeg' ? 'image/jpeg' : 'image/png';
            $data['logo_toko'] = 'data:'.$mime.';base64,'.base64_encode(
                file_get_contents($file->getRealPath())
            );
        }
        unset($data['logo']);
        $klien = $this->klien();
        try {
            $klien->update($data);
        } catch (QueryException $exception) {
            if ($request->hasFile('logo')) {
                throw ValidationException::withMessages([
                    'logo' => 'Logo belum dapat disimpan. Silakan coba gambar JPG/PNG yang lebih kecil dari 1 MB.',
                ]);
            }

            throw $exception;
        }

        return back()->with('sukses', 'Profil toko disimpan.');
    }
}
