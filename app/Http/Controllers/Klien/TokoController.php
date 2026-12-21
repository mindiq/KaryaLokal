<?php

namespace App\Http\Controllers\Klien;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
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
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($file = $request->file('logo')) {
            $direktori = public_path('uploads/logo');
            try {
                if (! is_dir($direktori)) {
                    if (! mkdir($direktori, 0755, true) && ! is_dir($direktori)) {
                        throw new \RuntimeException('Folder penyimpanan logo tidak dapat dibuat.');
                    }
                }

                if (! is_writable($direktori)) {
                    throw new \RuntimeException('Folder penyimpanan logo tidak dapat ditulis.');
                }

                $nama = $file->hashName();
                $file->move($direktori, $nama);
                $data['logo_toko'] = "/uploads/logo/$nama";
            } catch (\Throwable $exception) {
                throw ValidationException::withMessages([
                    'logo' => 'Logo tidak dapat disimpan pada server saat ini. Coba simpan profil tanpa mengganti logo.',
                ]);
            }
        }
        unset($data['logo']);
        $klien = $this->klien();
        $logoLama = $klien->logo_toko;
        $klien->update($data);

        if (isset($data['logo_toko']) && $logoLama && $logoLama !== $data['logo_toko']) {
            $namaLogo = basename($logoLama);
            $pathLogo = public_path('uploads/logo/'.$namaLogo);
            if (is_file($pathLogo)) {
                @unlink($pathLogo);
            }
        }

        return back()->with('sukses', 'Profil toko disimpan.');
    }
}
