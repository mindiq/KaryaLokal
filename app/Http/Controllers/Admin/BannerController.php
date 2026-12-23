<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\LogAktivitas;
use App\Support\Unggah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BannerController extends Controller
{
    private const KOLOM_BANNER_BARU = [
        'id_banner',
        'judul',
        'subjudul',
        'teks_tombol',
        'tautan_tombol',
        'gambar',
        'urutan',
        'aktif',
        'tanggal_mulai',
        'tanggal_selesai',
        'admin_id',
        'created_at',
        'updated_at',
    ];

    private const KOLOM_BANNER_LAMA = [
        'id_banner',
        'judul',
        'teks',
        'teks_cta',
        'url_cta',
        'gambar',
        'status',
        'admin_id',
        'created_at',
        'updated_at',
    ];

    public function index(): View
    {
        $tableExists = Schema::hasTable('banner');
        $kolom = $tableExists ? Schema::getColumnListing('banner') : [];
        $schemaLengkap = $tableExists && $this->skemaBannerLengkap($kolom);
        $schemaLegacy = $tableExists && ! $schemaLengkap && $this->skemaBannerLama($kolom);

        if ($schemaLengkap) {
            $banner = Banner::orderBy('urutan')->orderBy('id_banner')->get();
        } elseif ($schemaLegacy) {
            $banner = Banner::orderBy('id_banner')->get()->map(function (Banner $item): Banner {
                $item->setAttribute('subjudul', $item->teks);
                $item->setAttribute('teks_tombol', $item->teks_cta);
                $item->setAttribute('tautan_tombol', $item->url_cta);
                $item->setAttribute('urutan', $item->id_banner);
                $item->setAttribute('aktif', $item->status === 'Dipublikasikan');
                $item->setAttribute('tanggal_mulai', null);
                $item->setAttribute('tanggal_selesai', null);

                return $item;
            });
        } elseif ($tableExists) {
            $missingColumns = array_values(array_diff(self::KOLOM_BANNER_BARU, $kolom));
            Log::warning('Admin banner page is read-only because the banner schema is incomplete.', [
                'missing_columns' => $missingColumns,
            ]);

            $banner = Banner::query()->get()->map(function (Banner $item) use ($kolom): Banner {
                $item->setAttribute('judul', $item->getAttribute('judul') ?? '');
                $item->setAttribute('subjudul', $item->getAttribute('subjudul') ?? $item->getAttribute('teks') ?? '');
                $item->setAttribute('teks_tombol', $item->getAttribute('teks_tombol') ?? $item->getAttribute('teks_cta') ?? '');
                $item->setAttribute('tautan_tombol', $item->getAttribute('tautan_tombol') ?? $item->getAttribute('url_cta') ?? '');
                $item->setAttribute('gambar', $item->getAttribute('gambar') ?? '');
                $item->setAttribute('urutan', (int) ($item->getAttribute('urutan') ?? 0));
                $item->setAttribute(
                    'aktif',
                    (bool) ($item->getAttribute('aktif') ?? ($item->getAttribute('status') === 'Dipublikasikan')),
                );
                $item->setAttribute('tanggal_mulai', $item->getAttribute('tanggal_mulai'));
                $item->setAttribute('tanggal_selesai', $item->getAttribute('tanggal_selesai'));

                return $item;
            });

            if (in_array('updated_at', $kolom, true)) {
                $banner = $banner->sortByDesc('updated_at')->values();
            }
        } else {
            $banner = collect();
            Log::warning('Admin banner page is read-only because the banner table does not exist.');
        }

        return view('admin.banner', [
            'banner' => $banner,
            'schemaBannerLengkap' => $schemaLengkap,
            'schemaBannerLegacy' => $schemaLegacy,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->simpan($request, new Banner);
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        return $this->simpan($request, $banner);
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        $kolom = $this->kolomBannerUntukPengelolaan();
        $schemaLengkap = $this->skemaBannerLengkap($kolom);
        $aktif = $schemaLengkap
            ? (bool) $banner->aktif
            : $banner->status === 'Dipublikasikan';

        if ($schemaLengkap) {
            $banner->aktif = ! $aktif;
        } else {
            $banner->status = $aktif ? 'Draft' : 'Dipublikasikan';
        }
        $banner->save();

        $aktif = ! $aktif;
        $aksi = $aktif ? 'banner.aktifkan' : 'banner.sembunyikan';
        $keterangan = $aktif ? 'Banner diaktifkan' : 'Banner disembunyikan';
        LogAktivitas::catat($aksi, 'banner', $banner->id_banner, $keterangan);

        return back()->with('sukses', $keterangan.'.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $gambar = $banner->gambar;
        $banner->delete();
        Unggah::hapus($gambar);
        LogAktivitas::catat('banner.hapus', 'banner', $banner->id_banner, 'Banner dihapus');

        return back()->with('sukses', 'Banner dihapus.');
    }

    private function simpan(Request $request, Banner $banner): RedirectResponse
    {
        $kolom = $this->kolomBannerUntukPengelolaan();
        $schemaLengkap = $this->skemaBannerLengkap($kolom);
        $aturan = [
            'judul' => ['required', 'string', 'max:160'],
            'subjudul' => ['required', 'string', 'max:300'],
            'teks_tombol' => ['required', 'string', 'max:60'],
            'tautan_tombol' => ['required', 'string', 'max:500', 'regex:#^(/(?!/)|https?://)#'],
            'aktif' => ['required', 'boolean'],
            'gambar' => [
                ($banner->exists ? 'nullable' : 'required'),
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4095',
            ],
        ];

        if ($schemaLengkap) {
            $aturan += [
                'urutan' => ['required', 'integer', 'min:0'],
                'tanggal_mulai' => ['nullable', 'date'],
                'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            ];
        }

        $data = $request->validate($aturan);

        $gambarLama = $banner->exists ? $banner->gambar : null;
        if ($file = $request->file('gambar')) {
            $data['gambar'] = Unggah::simpan($file, 'banner');
        }

        if ($schemaLengkap) {
            $banner->fill($data + ['admin_id' => auth('admin')->id()]);
        } else {
            $atributLegacy = [
                'judul' => $data['judul'],
                'teks' => $data['subjudul'],
                'teks_cta' => $data['teks_tombol'],
                'url_cta' => $data['tautan_tombol'],
                'status' => (bool) $data['aktif'] ? 'Dipublikasikan' : 'Draft',
                'admin_id' => auth('admin')->id(),
            ];

            if (isset($data['gambar'])) {
                $atributLegacy['gambar'] = $data['gambar'];
            }

            $banner->fill($atributLegacy);
        }

        $banner->save();
        if (isset($gambarLama) && $gambarLama) {
            Unggah::hapus($gambarLama);
        }
        $aksi = $banner->wasRecentlyCreated ? 'banner.tambah' : 'banner.ubah';
        $keterangan = $banner->wasRecentlyCreated ? 'Banner ditambahkan' : 'Banner diubah';
        LogAktivitas::catat($aksi, 'banner', $banner->id_banner, $keterangan);

        return back()->with('sukses', 'Banner disimpan.');
    }

    private function kolomBannerUntukPengelolaan(): array
    {
        abort_unless(Schema::hasTable('banner'), 503, 'Tabel banner belum tersedia.');

        $kolom = Schema::getColumnListing('banner');
        abort_unless(
            $this->skemaBannerLengkap($kolom) || $this->skemaBannerLama($kolom),
            503,
            'Skema banner belum kompatibel untuk dikelola.',
        );

        return $kolom;
    }

    private function skemaBannerLengkap(array $kolom): bool
    {
        return array_diff(self::KOLOM_BANNER_BARU, $kolom) === [];
    }

    private function skemaBannerLama(array $kolom): bool
    {
        return array_diff(self::KOLOM_BANNER_LAMA, $kolom) === [];
    }
}
