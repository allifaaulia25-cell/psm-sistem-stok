@extends('layouts.app')
@section('title', 'Edit Kualitas')

@section('content')
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-gray-50 px-6 py-4">
            <h1 class="text-lg font-semibold text-gray-900">Edit Kualitas</h1>
        </div>

        <form method="POST" action="{{ route('ppic.kualitas.update', $kualitas) }}" class="space-y-5 p-6">
            @csrf
            @method('PUT')
            @include('ppic.kualitas.form')
        </form>
    </div>
@endsection