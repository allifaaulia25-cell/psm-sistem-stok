@php
    $user = auth()->user();
    $role = $user?->role ?? 'guest';

    $roleLabels = [
        'guest' => 'Tamu',
        'admin' => 'Admin',
        'owner' => 'Owner',
        'ppic_bahanbaku' => 'PPIC Bahan Baku',
    ];

    $menu = [];

    // Menu untuk semua (guest, admin, owner, PPIC)
    $menu[] = ['Dashboard', 'dashboard', 'dashboard'];

    // Menu khusus PPIC Bahan Baku, Admin, Owner
    if (in_array($role, ['ppic_bahanbaku', 'admin', 'owner'])) {
        $menu[] = ['Supplier', 'ppic.supplier.index', 'ppic.supplier.*'];
        $menu[] = ['Kualitas', 'ppic.kualitas.index', 'ppic.kualitas.*'];
        $menu[] = ['Bahan Baku', 'ppic.bahan-baku.index', 'ppic.bahan-baku.*'];
        $menu[] = ['Voucher', 'ppic.voucher.index', 'ppic.voucher.*'];
    }

    // Menu khusus Admin dan Owner
    if (in_array($role, ['admin', 'owner'])) {
    }

    // Menu khusus Owner
    if ($role === 'owner') {
        $menu[] = ['Kelola Akun', 'owner.akun.index', 'owner.akun.*'];
        $menu[] = ['Log Aktivitas', 'owner.log.index', 'owner.log.*'];
    }
@endphp


<div x-show="open" x-cloak @click="open = false"
     class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

{{-- Sidebar --}}
<aside x-cloak
       :class="open ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-40 w-64 bg-white shadow-lg flex flex-col transition-transform duration-200">

    <div class="h-14 flex items-center justify-between px-4 border-b">
        <span class="font-bold text-gray-900">Sistem Stok</span>
        <button @click="open = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none"
                aria-label="Tutup sidebar">&times;</button>
    </div>

    <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
        @foreach ($menu as [$judul, $route, $pola])
            <a href="{{ Route::has($route) ? route($route) : '#' }}"
               class="block rounded-lg px-3 py-2 text-sm
                      {{ request()->routeIs($pola) ? 'bg-black text-white font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                {{ $judul }}
            </a>
        @endforeach
    </nav>

    <div class="p-3 border-t">
        @auth
            <a href="{{ Route::has('profil.edit') ? route('profil.edit') : '#' }}"
                class="mb-2 block rounded-lg px-3 py-2 {{ request()->routeIs('profil.*') ? 'bg-gray-100' : 'hover:bg-gray-100' }}">
                <p class="truncate text-sm font-medium text-gray-900">{{ $user->name }}</p>
                <p class="text-xs text-gray-400">{{ $roleLabels[$role] ?? $role }}</p>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full text-left rounded-lg px-3 py-2 text-sm text-red-600 hover:bg-red-50">Keluar</button>
            </form>
        @else
            <a href="{{ route('login') }}"
               class="block rounded-lg bg-black px-3 py-2 text-center text-sm font-medium text-white hover:bg-gray-800">
                Masuk
            </a>
        @endauth
    </div>
</aside>