<div class="mb-3">
    <label for="name" class="form-label">Nama Komponen Biaya <span class="text-danger">*</span></label>
    <input
        id="name"
        name="name"
        type="text"
        value="{{ old('name', $costComponent->name ?? '') }}"
        class="form-control @error('name') is-invalid @enderror"
        placeholder="Contoh: Ongkos Kirim, Packing, Parkir, Biaya Administrasi"
        maxlength="120"
        required
        autofocus
    >
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="type" class="form-label">Jenis Komponen Biaya <span class="text-danger">*</span></label>
    <select
        id="type"
        name="type"
        class="form-select @error('type') is-invalid @enderror"
        required
    >
        <option value="">-- Pilih Jenis Komponen Biaya --</option>
        @foreach ($typeLabels as $typeValue => $typeLabel)
            <option value="{{ $typeValue }}" @selected(old('type', $costComponent->type ?? '') === $typeValue)>
                {{ $typeLabel }}
            </option>
        @endforeach
    </select>
    @error('type')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <div class="form-text">
        Master ini hanya mendefinisikan jenis biaya; nominal biaya diinput pada menu Perhitungan.
    </div>
</div>

<div class="mb-4">
    <label for="description" class="form-label">Keterangan <span class="text-muted fw-normal">(Opsional)</span></label>
    <textarea
        id="description"
        name="description"
        rows="3"
        class="form-control @error('description') is-invalid @enderror"
        placeholder="Catatan penggunaan komponen biaya"
        maxlength="500"
    >{{ old('description', $costComponent->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex flex-wrap gap-2 pt-2 border-top">
    <button type="submit" class="btn tp-btn-mustard">{{ $submitLabel }}</button>
    <a href="{{ route('master.cost-components.index') }}" class="btn tp-btn-outline-navy">Batal</a>
</div>
