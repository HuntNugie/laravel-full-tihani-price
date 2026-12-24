@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
    <x-page-header
        title="Tambah Produk"
        subtitle="Daftarkan identitas produk baru ke Master Data."
    >
        <x-slot:actions>
            <a href="{{ route('master.products.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.products.store') }}" novalidate>
            @csrf
            @include('master.products._form', ['submitLabel' => 'Simpan Produk'])
        </form>
    </div>
@endsection
