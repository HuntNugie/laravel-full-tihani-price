@if ($categories->isEmpty() || $units->isEmpty())
    <div class="alert tp-alert mb-4" role="alert">
        <div class="fw-semibold mb-1">Data referensi master belum lengkap</div>
        <div class="small text-muted">
            Pastikan Anda telah menambahkan minimal satu
            <a href="{{ route('master.categories.create') }}" class="fw-semibold">Kategori Produk</a>
            dan satu
            <a href="{{ route('master.units.create') }}" class="fw-semibold">Satuan Produk</a>
            sebelum menyimpan produk.
        </div>
    </div>
@endif

<div class="mb-3">
    <label for="code_preview" class="form-label">Kode Produk <span class="text-muted fw-normal">(Otomatis)</span></label>
    <input
        id="code_preview"
        type="text"
        value="{{ isset($product) ? ($product->code ?: 'Akan digenerate otomatis') : ($nextCodePreview ?? 'PRD-0001') }}"
        class="form-control tp-num bg-light text-muted"
        readonly
        tabindex="-1"
    >
    <div class="form-text">
        {{ isset($product) ? 'Kode produk dibuat otomatis oleh sistem dan tidak dapat diubah.' : 'Kode produk akan digenerate otomatis oleh sistem saat data disimpan.' }}
    </div>
</div>

<div class="mb-3">
    <label for="name" class="form-label">Nama Produk <span class="text-danger">*</span></label>
    <input
        id="name"
        name="name"
        type="text"
        value="{{ old('name', $product->name ?? '') }}"
        class="form-control @error('name') is-invalid @enderror"
        placeholder="Contoh: Meja Siswa SD, Kursi Guru, Papan Tulis Whiteboard"
        maxlength="180"
        required
        autofocus
    >
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6">
        <label for="category_id" class="form-label">Kategori Produk <span class="text-danger">*</span></label>
        <select
            id="category_id"
            name="category_id"
            class="form-select @error('category_id') is-invalid @enderror"
            required
        >
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-sm-6">
        <label for="unit_id" class="form-label">Satuan Produk <span class="text-danger">*</span></label>
        <select
            id="unit_id"
            name="unit_id"
            class="form-select @error('unit_id') is-invalid @enderror"
            required
        >
            <option value="">-- Pilih Satuan --</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected((string) old('unit_id', $product->unit_id ?? '') === (string) $unit->id)>
                    {{ $unit->name }}@if ($unit->symbol) ({{ $unit->symbol }})@endif
                </option>
            @endforeach
        </select>
        @error('unit_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<p class="small text-muted mb-4">
    Master Produk hanya menyimpan identitas produk. Harga modal pembelian, kuantitas, biaya, keuntungan, harga jual dasar, dan estimasi PPN dikelola pada menu Perhitungan.
</p>

<div class="d-flex flex-wrap gap-2 pt-2 border-top">
    <button type="submit" class="btn tp-btn-mustard">{{ $submitLabel }}</button>
    <a href="{{ route('master.products.index') }}" class="btn tp-btn-outline-navy">Batal</a>
</div>
