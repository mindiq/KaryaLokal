<?php

namespace App\Http\Controllers\Klien;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class TokoController extends Controller
{
    private function kompresLogo(Request $request): ?string
    {
        $file = $request->file('logo');
        if (! $file) {
            return null;
        }

        $ukuran = @getimagesize($file->getRealPath());
        if (! $ukuran || $ukuran[0] < 1 || $ukuran[1] < 1) {
            throw ValidationException::withMessages([
                'logo' => 'File logo bukan gambar JPEG atau PNG yang valid.',
            ]);
        }

        $sumber = str_starts_with((string) $file->getMimeType(), 'image/png')
            ? @imagecreatefrompng($file->getRealPath())
            : @imagecreatefromjpeg($file->getRealPath());

        if (! $sumber) {
            throw ValidationException::withMessages([
                'logo' => 'File logo tidak dapat diproses.',
            ]);
        }

        $lebar = (int) $ukuran[0];
        $tinggi = (int) $ukuran[1];
        $skala = min(1, 512 / max($lebar, $tinggi));
        $lebarBaru = max(1, (int) round($lebar * $skala));
        $tinggiBaru = max(1, (int) round($tinggi * $skala));

        $tujuan = imagecreatetruecolor($lebarBaru, $tinggiBaru);
        $putih = imagecolorallocate($tujuan, 255, 255, 255);
        imagefill($tujuan, 0, 0, $putih);
        imagecopyresampled($tujuan, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebar, $tinggi);

        ob_start();
        imagejpeg($tujuan, null, 82);
        $isi = ob_get_clean();

        imagedestroy($sumber);
        imagedestroy($tujuan);

        if (! is_string($isi) || $isi === '') {
            throw ValidationException::withMessages([
                'logo' => 'Logo tidak dapat dikompres.',
            ]);
        }

        return 'data:image/jpeg;base64,'.base64_encode($isi);
    }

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

        unset($data['logo']);
        $klien = $this->klien();

        $logoGagal = false;
        if ($request->hasFile('logo')) {
            try {
                $data['logo_toko'] = $this->kompresLogo($request);
            } catch (\Throwable $exception) {
                unset($data['logo_toko']);
                $logoGagal = true;
            }
        }

        try {
            $klien->update($data);
        } catch (QueryException $exception) {
            unset($data['logo_toko']);
            $logoGagal = true;
            $klien->update($data);
        }

        return $logoGagal
            ? back()->with('gagal', 'Data profil berhasil disimpan, tetapi logo belum dapat disimpan pada server saat ini.')
            : back()->with('sukses', 'Profil toko disimpan.');
    }
}
