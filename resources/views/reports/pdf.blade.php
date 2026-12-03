<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan — {{ $group->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111214; margin: 24px; }
        .header { border-bottom: 2px solid #111214; padding-bottom: 12px; margin-bottom: 16px; }
        .brand { font-size: 18px; font-weight: bold; }
        .badge { display: inline-block; background: #D4F542; color: #111214; padding: 2px 8px; border-radius: 99px; font-size: 9px; font-weight: bold; }
        .meta { color: #555; font-size: 10px; margin-top: 4px; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .kpi-table td { border: 1px solid #d1d5db; padding: 10px; width: 25%; }
        .kpi-label { font-size: 9px; color: #6b7280; text-transform: uppercase; }
        .kpi-val { font-size: 13px; font-weight: bold; margin-top: 4px; }
        h2 { font-size: 13px; margin: 16px 0 8px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #111214; color: #ffffff; padding: 7px 8px; text-align: left; font-size: 10px; }
        table.data td { border-bottom: 1px solid #e5e7eb; padding: 7px 8px; font-size: 10px; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SpendWise — Laporan Keuangan Grup <span class="badge">{{ $group->type->label() }}</span></div>
        <div class="meta">
            <strong>{{ $group->name }}</strong> ({{ $group->financial_mode->label() }}) · Pemilik: {{ $group->owner->name }}<br>
            Periode: {{ $fromDate ?: 'Awal' }} s/d {{ $toDate ?: 'Sekarang' }} · Dicetak: {{ $generatedAt->format('d M Y H:i') }}
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Total Pemasukan</div>
                <div class="kpi-val">{{ \App\Support\Money::format($report['totalIncome'], $group->currency) }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Pengeluaran</div>
                <div class="kpi-val">{{ \App\Support\Money::format($report['totalExpense'], $group->currency) }}</div>
            </td>
            <td>
                <div class="kpi-label">Saldo Kas Aktual</div>
                <div class="kpi-val">{{ \App\Support\Money::format($report['cashBalance'], $group->currency) }}</div>
            </td>
            <td>
                <div class="kpi-label">Kewajiban Reimburse</div>
                <div class="kpi-val">{{ \App\Support\Money::format($report['unpaidReimbursementTotal'], $group->currency) }}</div>
            </td>
        </tr>
    </table>

    <h2>Rincian Pengeluaran Valid</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Ref</th>
                <th>Judul</th>
                <th>Kategori</th>
                <th>Sumber Dana</th>
                <th>Status</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['countableExpenses'] as $txn)
                <tr>
                    <td>{{ $txn->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $txn->reference_code }}</td>
                    <td>{{ $txn->title }}</td>
                    <td>{{ $txn->category?->name ?? '-' }}</td>
                    <td>{{ $txn->funding_source->label() }}</td>
                    <td>{{ $txn->status->label() }}</td>
                    <td class="right">{{ \App\Support\Money::format($txn->amount, $group->currency) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; color:#6b7280;">Tidak ada pengeluaran pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
