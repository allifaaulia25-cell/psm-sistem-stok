@extends('layouts.app')
@section('title', 'Edit Supplier')

@section('content')
    <h1 class="mb-4 text-xl font-semibold text-gray-900">Edit Supplier</h1>

    <form method="POST" action="{{ route('ppic.supplier.update', $supplier) }}" class="max-w-xl space-y-3 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')
        @include('ppic.supplier.form')
    </form>
@endsection