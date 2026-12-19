<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $order->order_number }}</title>
    <style>
        @page {
            size: {{ $paper === '80' ? '80mm' : '58mm' }} auto;
            margin: {{ $paper === '80' ? '3mm' : '2mm' }};
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ $paper === '80' ? '12px' : '11px' }};
            line-height: 1.35;
            color: #000;
            background: #f1f5f9;
            margin: 0;
            padding: 16px 8px;
        }

        .no-print {
            max-width: {{ $paper === '80' ? '80mm' : '58mm' }};
            margin: 0 auto 12px auto;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
        }

        .btn {
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
        }

        .btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
        }

        .receipt {
            width: {{ $paper === '80' ? '74mm' : '54mm' }};
            margin: 0 auto;
            background: #fff;
            padding: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 4px;
        }

        .row > span:last-child {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .item {
            margin-bottom: 5px;
        }

        .item-name {
            font-weight: bold;
            word-break: break-word;
        }

        .small {
            font-size: {{ $paper === '80' ? '11px' : '10px' }};
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .receipt {
                width: {{ $paper === '80' ? '74mm' : '54mm' }};
                max-width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    @php
        $paymentLabels = [
            'unpaid'  => 'BELUM BAYAR',
            'partial' => 'DP / SEBAGIAN',
            'paid'    => 'LUNAS',
        ];
    @endphp

    <div class="no-print">
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak Nota</button>
        <a href="{{ route('orders.receipt', ['order' => $order, 'paper' => $paper === '80' ? '58' : '80']) }}" class="btn">
            Mode {{ $paper === '80' ? '58mm' : '80mm' }}
        </a>
        <a href="{{ route('orders.show', $order) }}" class="btn">Kembali</a>
    </div>

    <div class="receipt">
        <div class="center">
            <div class="bold" style="font-size: 13px;">LAUNDRY PRO</div>
            <div class="bold">{{ $order->branch?->name ?? 'Cabang' }} ({{ $order->branch?->code }})</div>
            @if ($order->branch?->address)
                <div class="small">{{ $order->branch->address }}</div>
            @endif
            @if ($order->branch?->phone)
                <div class="small">Telp: {{ $order->branch->phone }}</div>
            @endif
        </div>

        <div class="divider"></div>

        <div class="small">
            <div class="row">
                <span>No. Nota</span>
                <span class="bold">{{ $order->order_number }}</span>
            </div>
            <div class="row">
                <span>Masuk</span>
                <span>{{ $order->received_at?->format('d/m/Y H:i') }}</span>
            </div>
            <div class="row">
                <span>Estimasi</span>
                <span>{{ $order->estimated_completion_at?->format('d/m/Y H:i') }}</span>
            </div>
            <div class="row">
                <span>Kasir</span>
                <span>{{ $order->creator?->name ?? '-' }}</span>
            </div>
            <div class="row">
                <span>Pelanggan</span>
                <span class="bold">{{ $order->customer?->name ?? '-' }}</span>
            </div>
            @if ($order->customer?->phone)
                <div class="row">
                    <span>No. HP</span>
                    <span>{{ $order->customer->phone }}</span>
                </div>
            @endif
        </div>

        <div class="divider"></div>

        @foreach ($order->items as $item)
            <div class="item">
                <div class="item-name">{{ $item->service_name_snapshot }}</div>
                <div class="row small">
                    <span>
                        {{ rtrim(rtrim((string) $item->quantity, '0'), '.') }} {{ $item->unit_snapshot }}
                        x {{ number_format($item->unit_price, 0, ',', '.') }}
                    </span>
                    <span class="bold">{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
                @if ($item->item_notes)
                    <div class="small">* {{ $item->item_notes }}</div>
                @endif
            </div>
        @endforeach

        <div class="divider"></div>

        <div class="small">
            <div class="row">
                <span>Subtotal</span>
                <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
            </div>
            @if ($order->discount_amount > 0)
                <div class="row">
                    <span>Diskon</span>
                    <span>-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                </div>
            @endif
            @if ($order->additional_fee > 0)
                <div class="row">
                    <span>Biaya Tambahan</span>
                    <span>+Rp {{ number_format($order->additional_fee, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="row bold" style="font-size: 12px; margin-top: 3px;">
                <span>TOTAL</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="row">
                <span>Status Bayar</span>
                <span class="bold">{{ $paymentLabels[$order->payment_status] ?? strtoupper($order->payment_status) }}</span>
            </div>
            <div class="row">
                <span>Dibayar</span>
                <span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="row">
                <span>Sisa</span>
                <span>Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}</span>
            </div>
        </div>

        @if ($order->notes)
            <div class="divider"></div>
            <div class="small">Catatan: {{ $order->notes }}</div>
        @endif

        @if ($order->isCancelled())
            <div class="divider"></div>
            <div class="center bold">*** ORDER DIBATALKAN ***</div>
        @endif

        <div class="divider"></div>

        <div class="center small">
            <div>Terima kasih atas kepercayaan Anda!</div>
            <div>Barang yang tidak diambil &gt; 30 hari</div>
            <div>di luar tanggung jawab kami.</div>
        </div>
    </div>
</body>
</html>
