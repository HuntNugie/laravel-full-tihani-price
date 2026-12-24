@extends('layouts.app')

@section('title', 'Tambah Perhitungan')

@section('content')
    <x-page-header
        title="Tambah Perhitungan"
        subtitle="Pilih produk dari Master Produk dan masukkan parameter modal, biaya, serta target keuntungan."
    >
        <x-slot:actions>
            <a href="{{ route('calculations.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <form method="POST" action="{{ route('calculations.store') }}" novalidate>
        @csrf
        @include('calculations._form', ['submitLabel' => 'Simpan Perhitungan'])
    </form>
@endsection
