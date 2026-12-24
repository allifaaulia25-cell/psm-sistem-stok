@extends('layouts.app')
@section('title', 'Tambah Supplier')

@section('content')
    <div class="mx-auto max-w-xl">
        <h1 class="mb-4 text-xl font-semibold text-gray-900">Tambah Supplier</h1>

        <form method="POST" action="{{ route('ppic.supplier.store') }}" class="space-y-3 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            @include('ppic.supplier.form')
        </form>
    </div>
@endsection