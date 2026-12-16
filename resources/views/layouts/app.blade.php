<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Toko Sinar Mart - Sistem Manajemen')</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen flex flex-col">

    <!-- Navbar -->
    <nav class="bg-blue-700 text-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <div class="font-bold text-lg">
                Toko Sinar Mart
            </div>

            @auth
            @php
                $peran = Auth::user()->peran ?? '';
            @endphp
            <div class="flex flex-wrap gap-4 text-sm">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-200 {{ request()->routeIs('dashboard') ? 'underline font-semibold' : '' }}">
                    Dashboard
                </a>

                {{-- Menu Pemilik & Admin Gudang --}}
                @if(in_array($peran, ['pemilik', 'admin_gudang', 'gudang']))
                    <a href="{{ route('barang.index') }}" class="hover:text-blue-200 {{ request()->routeIs('barang.*') ? 'underline font-semibold' : '' }}">
                        Data Barang
                    </a>
                    <a href="{{ route('penerimaan.index') }}" class="hover:text-blue-200 {{ request()->routeIs('penerimaan.*') ? 'underline font-semibold' : '' }}">
                        Penerimaan
                    </a>
                @endif

                {{-- Menu Pemasok --}}
                @if($peran === 'pemasok')
                    <a href="{{ route('penerimaan.index') }}" class="hover:text-blue-200 {{ request()->routeIs('penerimaan.*') ? 'underline font-semibold' : '' }}">
                        Pengiriman / Penerimaan
                    </a>
                @endif

                {{-- Menu Pemilik & Kasir --}}
                @if(in_array($peran, ['pemilik', 'kasir']))
                    <a href="{{ route('transaksi.index') }}" class="hover:text-blue-200 {{ request()->routeIs('transaksi.*') ? 'underline font-semibold' : '' }}">
                        Transaksi
                    </a>
                    <a href="{{ route('shift.index') }}" class="hover:text-blue-200 {{ request()->routeIs('shift.*') ? 'underline font-semibold' : '' }}">
                        Shift
                    </a>
                @endif

                {{-- Menu Retur --}}
                @if(in_array($peran, ['pemilik', 'admin_gudang', 'gudang', 'kasir']))
                    <a href="{{ route('retur.index') }}" class="hover:text-blue-200 {{ request()->routeIs('retur.*') ? 'underline font-semibold' : '' }}">
                        Retur
                    </a>
                @endif
            </div>

            <div class="flex items-center gap-3 text-sm">
                <span>{{ Auth::user()->nama ?? Auth::user()->name }} ({{ $peran }})</span>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-white text-xs">
                        Logout
                    </button>
                </form>
            </div>
            @endauth
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="max-w-7xl w-full mx-auto px-4 py-6 flex-1">
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

</body>
</html>
