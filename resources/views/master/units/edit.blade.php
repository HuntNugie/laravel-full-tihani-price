@extends('layouts.app')

@section('title', 'Edit Satuan Produk')

@section('content')
    <x-page-header
        title="Edit Satuan Produk"
        subtitle="Perbarui informasi satuan produk pada Master Data."
    >
        <x-slot:actions>
            <a href="{{ route('master.units.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.units.update', $unit) }}" novalidate>
            @csrf
            @method('PUT')
            @include('master.units._form', ['unit' => $unit, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
