<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pemasok - Sinar Mart</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f5f7fa;
            color: #1f2937;
        }
        .topbar {
            background: #1e293b;
            color: #fff;
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .badge-role {
            background: #334155;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
        }
        .btn-logout {
            background: #dc2626;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }
        .container {
            max-width: 1120px;
            margin: 28px auto;
            padding: 0 20px;
        }
        h1 {
            margin: 0 0 20px;
            font-size: 24px;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .card {
            background: #fff;
            border-radius: 10px;
            padding: 18px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            border-left: 4px solid #2563eb;
        }
        .card-label {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 8px;
        }
        .card-value {
            font-size: 24px;
            font-weight: bold;
        }
        .panel {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        .panel h2 {
            margin: 0 0 16px;
            font-size: 18px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            font-size: 14px;
        }
        th {
            background: #f9fafb;
            color: #374151;
        }
        .status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-menunggu {
            background: #fef3c7;
            color: #92400e;
        }
        .status-terverifikasi {
            background: #dcfce7;
            color: #166534;
        }
        .empty-row {
            text-align: center;
            color: #6b7280;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div>
            <strong>SINAR MART</strong> &nbsp;·&nbsp; Dashboard Pemasok
        </div>
        <div class="topbar-right">
            <span class="badge-role">{{ auth()->user()->nama ?? auth()->user()->username }} (PEMASOK)</span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-logout">Keluar</button>
            </form>
        </div>
    </div>

    <div class="container">
        <h1>Dashboard Pemasok</h1>

        <div class="card">
        <div class="card-label">Faktur Tunai</div>
        <div class="card-value">{{ $fakturTunai ?? 0 }} Faktur</div>
        </div>
        <div class="cards">
            <div class="card">
                <div class="card-label">Total Pengiriman / Penerimaan</div>
                <div class="card-value">{{ $penerimaans->count() }} Faktur</div>
            </div>
            <div class="card">
                <div class="card-label">Menunggu Verifikasi</div>
                <div class="card-value">{{ $menungguVerifikasi ?? 0 }} Faktur</div>
            </div>
            <div class="card">
                <div class="card-label">Sudah Terverifikasi</div>
                <div class="card-value">{{ $terverifikasi ?? 0 }} Faktur</div>
            </div>
            <div class="card">
                <div class="card-label">Faktur Utang</div>
                <div class="card-value">{{ $fakturUtang ?? 0 }} Faktur</div>
            </div>
            <div class="card">
                <div class="card-label">Faktur Lunas</div>
                <div class="card-value">{{ $fakturLunas ?? 0 }} Faktur</div>
            </div>
        </div>

        <td>
        @php
            $statusBayar = strtolower((string) ($penerimaan->status_bayar ?? 'utang'));
        @endphp
        @if ($statusBayar === 'lunas')
            <span class="status status-terverifikasi">Lunas</span>
        @elseif ($statusBayar === 'tunai')
            <span class="status" style="background:#dbeafe;color:#1e40af;">Tunai</span>
        @else
            <span class="status status-menunggu">Utang</span>
        @endif
        </td>

        <div class="panel">
            <h2>Riwayat Penerimaan Barang</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID / No. Faktur</th>
                        <th>Tanggal</th>
                        <th>Status Verifikasi</th>
                        <th>Status Bayar</th>
                        <th>Rincian Barang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($penerimaans as $penerimaan)
                        <tr>
                            <td>{{ $penerimaan->no_faktur ?? ('#' . $penerimaan->id) }}</td>
                            <td>{{ $penerimaan->tanggal_terima ?? optional($penerimaan->created_at)->format('d-m-Y') }}</td>
                            <td>
                                @php $status = $penerimaan->status_verifikasi ?? 'menunggu'; @endphp
                                <span class="status {{ $status === 'terverifikasi' ? 'status-terverifikasi' : 'status-menunggu' }}">
                                    {{ ucfirst($status) }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $statusBayar = strtolower((string) ($penerimaan->status_bayar ?? 'utang'));
                                    $isLunas = $statusBayar === 'lunas';
                                @endphp
                                <span class="status {{ $isLunas ? 'status-terverifikasi' : 'status-menunggu' }}">
                                    {{ $isLunas ? 'Lunas' : 'Utang' }}
                                </span>
                            </td>
                            <td>
                                @if ($penerimaan->relationLoaded('details') && $penerimaan->details->isNotEmpty())
                                    @foreach ($penerimaan->details as $detail)
                                        @php $qty = $detail->jumlah ?? $detail->qty ?? $detail->kuantitas ?? ''; @endphp
                                        <div>
                                            {{ $detail->barang->nama ?? $detail->kode_barang }}
                                            @if ($qty !== '')
                                                ({{ $qty }})
                                            @endif
                                        </div>
                                    @endforeach
                                @else
                                    <span>-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-row">Belum ada data penerimaan untuk pemasok ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>