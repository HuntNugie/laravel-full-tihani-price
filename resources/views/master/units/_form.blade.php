<div class="mb-3">
    <label for="name" class="form-label">Nama Satuan <span class="text-danger">*</span></label>
    <input
        id="name"
        name="name"
        type="text"
        value="{{ old('name', $unit->name ?? '') }}"
        class="form-control @error('name') is-invalid @enderror"
        placeholder="Contoh: Unit, Pcs, Pack, Box, Set, Rim"
        maxlength="60"
        required
        autofocus
    >
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <label for="symbol" class="form-label">Simbol <span class="text-muted fw-normal">(Opsional)</span></label>
    <input
        id="symbol"
        name="symbol"
        type="text"
        value="{{ old('symbol', $unit->symbol ?? '') }}"
        class="form-control @error('symbol') is-invalid @enderror"
        placeholder="Contoh: pcs, unit, box, rim"
        maxlength="20"
    >
    @error('symbol')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex flex-wrap gap-2 pt-2 border-top">
    <button type="submit" class="btn tp-btn-mustard">{{ $submitLabel }}</button>
    <a href="{{ route('master.units.index') }}" class="btn tp-btn-outline-navy">Batal</a>
</div>
