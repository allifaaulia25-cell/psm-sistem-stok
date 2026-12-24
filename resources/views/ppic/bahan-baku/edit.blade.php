@extends('layouts.app')
@section('title', 'Edit Bahan Baku')

@section('content')
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-gray-50 px-6 py-4">
            <h1 class="text-lg font-semibold text-gray-900">Edit Bahan Baku</h1>
        </div>

        <form method="POST" action="{{ route('ppic.bahan-baku.update', $bahan) }}" class="space-y-5 p-6">
            @csrf
            @method('PUT')
            @include('ppic.bahan-baku.form')
        </form>
    </div>
@endsection