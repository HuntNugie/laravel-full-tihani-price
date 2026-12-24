@extends('layouts.app')

@section('title', 'Tambah Satuan Produk')

@section('content')
    <x-page-header
        title="Tambah Satuan Produk"
        subtitle="Tambahkan satuan produk baru ke Master Data."
    >
        <x-slot:actions>
            <a href="{{ route('master.units.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.units.store') }}" novalidate>
            @csrf
            @include('master.units._form', ['submitLabel' => 'Simpan Satuan'])
        </form>
    </div>
@endsection
