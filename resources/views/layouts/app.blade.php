<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko Sinar Mart - Sistem Manajemen</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">

    <!-- Navbar -->
    <nav class="bg-blue-900 text-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap justify-between items-center gap-4">
            <div class="flex items-center space-x-6">
                <a href="{{ route('dashboard') }}" class="font-bold text-lg tracking-wide">🛒 SINAR MART</a>
                <div class="flex flex-wrap gap-4 text-sm">
                    <a href="{{ route('dashboard') }}" class="hover:text-blue-200 {{ request()->routeIs('dashboard') ? 'underline font-semibold' : '' }}">Dashboard</a>

                    @if(in_array(auth()->user()->peran, ['pemilik', 'admin_gudang']))
                        <a href="{{ route('barang.index') }}" class="hover:text-blue-200 {{ request()->routeIs('barang.*') ? 'underline font-semibold' : '' }}">Barang & Stok</a>
                        <a href="{{ route('penerimaan.index') }}" class="hover:text-blue-200 {{ request()->routeIs('penerimaan.*') ? 'underline font-semibold' : '' }}">Penerimaan</a>
                    @endif

                    @if(auth()->user()->peran === 'pemilik')
                        <a href="{{ route('transaksi.index') }}" class="hover:text-blue-200 {{ request()->routeIs('transaksi.*') ? 'underline font-semibold' : '' }}">Transaksi</a>
                        <a href="{{ route('retur.index') }}" class="hover:text-blue-200 {{ request()->routeIs('retur.*') ? 'underline font-semibold' : '' }}">Retur</a>
                        <a href="{{ route('shift.index') }}" class="hover:text-blue-200 {{ request()->routeIs('shift.*') ? 'underline font-semibold' : '' }}">Tutup Shift</a>
                    @endif
                </div>
            </div>

            <div class="flex items-center space-x-4 text-sm">
                <span class="bg-blue-800 px-3 py-1 rounded-full">
                    {{ auth()->user()->nama }} ({{ strtoupper(str_replace('_', ' ', auth()->user()->peran)) }})
                </span>
                <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-white font-medium">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="max-w-7xl w-full mx-auto px-4 py-6 flex-1">
        @if(session('success'))
            <div class="mb-4 p-4 bg-emerald-100 border border-emerald-400 text-emerald-800 rounded">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-800 rounded">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

</body>
</html>
