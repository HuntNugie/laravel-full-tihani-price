@extends('layouts.app')

@section('title', 'Edit Kategori Produk')

@section('content')
    <x-page-header
        title="Edit Kategori Produk"
        subtitle="Perbarui informasi kategori produk pada Master Data."
    >
        <x-slot:actions>
            <a href="{{ route('master.categories.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.categories.update', $category) }}" novalidate>
            @csrf
            @method('PUT')
            @include('master.categories._form', ['category' => $category, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
