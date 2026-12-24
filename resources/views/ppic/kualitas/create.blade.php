@extends('layouts.app')
@section('title', 'Tambah Kualitas')

@section('content')
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-gray-50 px-6 py-4">
            <h1 class="text-lg font-semibold text-gray-900">Tambah Kualitas</h1>
        </div>

        <form method="POST" action="{{ route('ppic.kualitas.store') }}" class="space-y-5 p-6">
            @csrf
            @include('ppic.kualitas.form')
        </form>
    </div>
@endsection