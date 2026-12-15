<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Parcel Slip - {{ $order->order_id }}</title>
    <style>
        @page { margin: 8px; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5px;
            color: #111;
            line-height: 1.35;
        }
        .slip-box {
            border: 1.5px solid #000;
            padding: 8px;
        }
        .header {
            border-bottom: 1.5px solid #000;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .header-top {
            display: table;
            width: 100%;
        }
        .header-left {
            display: table-cell;
            vertical-align: middle;
            font-weight: bold;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        .header-right {
            display: table-cell;
            vertical-align: middle;
            text-align: right;
            font-size: 8.5px;
        }
        .order-id {
            font-size: 10.5px;
            font-weight: bold;
            margin-top: 3px;
        }
        .section {
            border-bottom: 1px dashed #444;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .section-title {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #444;
            margin-bottom: 2px;
        }
        .customer-name {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .payment-box {
            border: 1.5px solid #000;
            padding: 5px 7px;
            margin-bottom: 6px;
            text-align: center;
            font-weight: bold;
            font-size: 10.5px;
            background: #f3f3f3;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3px;
        }
        table.items th, table.items td {
            border: 1px solid #000;
            padding: 4px 5px;
            text-align: left;
            font-size: 8.5px;
        }
        table.items th {
            background: #eee;
            font-weight: bold;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .footer {
            margin-top: 6px;
            text-align: center;
            font-size: 8px;
            color: #444;
        }
    </style>
</head>
<body>
    <div class="slip-box">
        <div class="header">
            <div class="header-top">
                <div class="header-left">PARCEL / SHIPPING SLIP</div>
                <div class="header-right">
                    {{ \Carbon\Carbon::parse($order->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}
                </div>
            </div>
            <div class="order-id">Order ID: {{ $order->order_id }}</div>
        </div>

        <div class="section">
            <div class="section-title">Deliver To (Customer):</div>
            <div class="customer-name">{{ trim(($order->customer_firstname ?? '') . ' ' . ($order->customer_lastname ?? '')) ?: 'Customer' }}</div>
            <div>{{ $order->customer_address }}</div>
            @if(!empty($order->customer_city) || !empty($order->customer_state) || !empty($order->customer_pincode))
                <div>
                    {{ $order->customer_city }}{{ !empty($order->customer_state) ? ', ' . $order->customer_state : '' }}{{ !empty($order->customer_pincode) ? ' - ' . $order->customer_pincode : '' }}
                </div>
            @endif
            @if(!empty($order->customer_mobileno))
                <div><strong>Phone:</strong> {{ $order->customer_mobileno }}</div>
            @endif
        </div>

        <div class="payment-box">
            @php
                $isCod = stripos((string) $order->payment_type, 'Cash') !== false || strtoupper((string) $order->payment_type) === 'COD';
            @endphp
            @if($isCod)
                COD — COLLECT Rs. {{ number_format((float) ($order->total_price ?? 0), 2) }}
            @else
                PREPAID (ONLINE) — DO NOT COLLECT CASH
            @endif
        </div>

        <div class="section">
            <div class="section-title">Sold By / Return Address (Vendor):</div>
            <div><strong>{{ $vendor->shop_name ?? 'Seller' }}</strong></div>
            @if(!empty($vendor->address))
                <div>{{ $vendor->address }}{{ !empty($vendor->city) ? ', ' . $vendor->city : '' }}{{ !empty($vendor->state) ? ', ' . $vendor->state : '' }}{{ !empty($vendor->pincode) ? ' - ' . $vendor->pincode : '' }}</div>
            @endif
            @if(!empty($vendor->mobile_number1))
                <div><strong>Phone:</strong> {{ $vendor->mobile_number1 }}</div>
            @endif
        </div>

        <div>
            <div class="section-title">Item Details:</div>
            <table class="items">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-center">Size</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $order->product_name }}</td>
                        <td class="text-center">{{ $order->product_size ?: '-' }}</td>
                        <td class="text-center">{{ $order->product_quantity }}</td>
                        <td class="text-right">Rs. {{ number_format((float) ($order->total_price ?? 0), 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="footer">
            Paste this slip on the outer parcel • TrymeNow
        </div>
    </div>
</body>
</html>
