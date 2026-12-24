@extends('layouts.app')

@section('title', 'Edit / Hitung Ulang Perhitungan')

@section('content')
    <x-page-header
        title="Edit / Hitung Ulang"
        :subtitle="'Perbarui perhitungan aktif untuk ' . ($calculation->product?->name ?? 'produk terpilih') . ' tanpa membuat duplikasi versi.'"
    >
        <x-slot:actions>
            <a href="{{ route('calculations.show', $calculation) }}" class="btn tp-btn-outline-navy">Kembali ke Detail</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <form method="POST" action="{{ route('calculations.update', $calculation) }}" novalidate>
        @csrf
        @method('PUT')
        @include('calculations._form', ['calculation' => $calculation, 'submitLabel' => 'Simpan Perubahan'])
    </form>
@endsection
