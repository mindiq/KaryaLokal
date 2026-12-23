@php($ada = $b?->exists ?? false)
@php($idForm = $ada ? (string) $b->id_banner : 'baru')
@php($formDikirim = (string) old('_banner_id', '') === $idForm)
<form method="post" enctype="multipart/form-data" action="{{ $ada ? route('admin.banner.update', $b) : route('admin.banner.store') }}">
    @csrf
    @if ($ada)
        @method('put')
    @endif
    <input type="hidden" name="_banner_id" value="{{ $idForm }}">
    <label>Judul
        <input name="judul" value="{{ $formDikirim ? old('judul') : ($b?->judul ?? '') }}" required>
    </label>
    <label>Subjudul
        <textarea name="subjudul" required>{{ $formDikirim ? old('subjudul') : ($b?->subjudul ?? '') }}</textarea>
    </label>
    <label>Teks tombol
        <input name="teks_tombol" value="{{ $formDikirim ? old('teks_tombol') : ($b?->teks_tombol ?? '') }}" required>
    </label>
    <label>Tautan tombol
        <input name="tautan_tombol" value="{{ $formDikirim ? old('tautan_tombol') : ($b?->tautan_tombol ?? '/katalog') }}" required>
    </label>
    @if ($ada)
        <p>Gambar saat ini</p>
        <x-foto class="banner-admin-pratinjau" :path="$b->gambar" :alt="$b->judul" />
        <small>Kosongkan untuk mempertahankan gambar saat ini.</small>
    @endif
    <label>Gambar
        <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @required(! $ada)>
        <small>JPG, PNG, atau WebP. Gambar dikompres sebelum diunggah (kurang dari 4 MB).</small>
    </label>
    @unless ($schemaBannerLegacy)
        <label>Urutan
            <input type="number" name="urutan" min="0" value="{{ $formDikirim ? old('urutan') : ($b?->urutan ?? 0) }}" required>
        </label>
    @endunless
    <label>Status
        <select name="aktif" required>
            <option value="1" @selected((string) ($formDikirim ? old('aktif', 0) : ($b?->aktif ? 1 : 0)) === '1')>Aktif</option>
            <option value="0" @selected((string) ($formDikirim ? old('aktif', 0) : ($b?->aktif ? 1 : 0)) === '0')>Disembunyikan</option>
        </select>
    </label>
    @unless ($schemaBannerLegacy)
        <label>Tanggal mulai (opsional)
            <input type="datetime-local" name="tanggal_mulai" value="{{ $formDikirim ? old('tanggal_mulai') : ($b?->tanggal_mulai?->format('Y-m-d\TH:i') ?? '') }}">
        </label>
        <label>Tanggal selesai (opsional)
            <input type="datetime-local" name="tanggal_selesai" value="{{ $formDikirim ? old('tanggal_selesai') : ($b?->tanggal_selesai?->format('Y-m-d\TH:i') ?? '') }}">
        </label>
    @endunless
    <button class="tombol" type="submit">Simpan</button>
</form>
