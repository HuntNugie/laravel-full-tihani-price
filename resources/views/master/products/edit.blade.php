@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')
    <x-page-header
        title="Edit Produk"
        subtitle="Perbarui identitas master Produk tanpa mengubah nilai perhitungan aktif."
    >
        <x-slot:actions>
            <a href="{{ route('master.products.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.products.update', $product) }}" novalidate>
            @csrf
            @method('PUT')
            @include('master.products._form', ['product' => $product, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
