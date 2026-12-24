<div class="mb-3">
    <label for="name" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
    <input
        id="name"
        name="name"
        type="text"
        value="{{ old('name', $category->name ?? '') }}"
        class="form-control @error('name') is-invalid @enderror"
        placeholder="Contoh: Perabot Kelas, Alat Tulis"
        maxlength="120"
        required
        autofocus
    >
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <label for="description" class="form-label">Keterangan <span class="text-muted fw-normal">(Opsional)</span></label>
    <textarea
        id="description"
        name="description"
        rows="3"
        class="form-control @error('description') is-invalid @enderror"
        placeholder="Deskripsi singkat kategori produk"
        maxlength="500"
    >{{ old('description', $category->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex flex-wrap gap-2 pt-2 border-top">
    <button type="submit" class="btn tp-btn-mustard">{{ $submitLabel }}</button>
    <a href="{{ route('master.categories.index') }}" class="btn tp-btn-outline-navy">Batal</a>
</div>
