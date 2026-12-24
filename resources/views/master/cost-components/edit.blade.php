@extends('layouts.app')

@section('title', 'Edit Komponen Biaya')

@section('content')
    <x-page-header
        title="Edit Komponen Biaya"
        subtitle="Perbarui definisi komponen biaya pada Master Data."
    >
        <x-slot:actions>
            <a href="{{ route('master.cost-components.index') }}" class="btn tp-btn-outline-navy">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    <div class="tp-form-canvas">
        <form method="POST" action="{{ route('master.cost-components.update', $costComponent) }}" novalidate>
            @csrf
            @method('PUT')
            @include('master.cost-components._form', ['costComponent' => $costComponent, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
