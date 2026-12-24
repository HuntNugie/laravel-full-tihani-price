@extends('layouts.app')

@section('title', 'Tambah Kategori Produk')

@section('content')
    <x-page-header
        title="Tambah Kategori Produk"
        subtitle="Tambahkan kategori baru ke Master Data."
    >
        <x-slot:actions>
            <a href="{{ route('master.categories.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.categories.store') }}" novalidate>
            @csrf
            @include('master.categories._form', ['submitLabel' => 'Simpan Kategori'])
        </form>
    </div>
@endsection
