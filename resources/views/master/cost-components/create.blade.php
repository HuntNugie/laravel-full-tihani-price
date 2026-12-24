@extends('layouts.app')

@section('title', 'Tambah Komponen Biaya')

@section('content')
    <x-page-header
        title="Tambah Komponen Biaya"
        subtitle="Tambahkan jenis komponen biaya pengadaan atau operasional ke Master Data."
    >
        <x-slot:actions>
            <a href="{{ route('master.cost-components.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.cost-components.store') }}" novalidate>
            @csrf
            @include('master.cost-components._form', ['submitLabel' => 'Simpan Komponen'])
        </form>
    </div>
@endsection
