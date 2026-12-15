<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shipping Slip - {{ $order->order_id }}</title>
    <style>
        @page { margin: 10px; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9px;
            color: #111;
            line-height: 1.35;
        }
        .label-wrap {
            border: 2px solid #111;
            width: 100%;
        }
        /* Top Brand Strip */
        .top-bar {
            background: #111;
            color: #fff;
            padding: 7px 10px;
            display: table;
            width: 100%;
        }
        .top-bar-left {
            display: table-cell;
            vertical-align: middle;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .top-bar-right {
            display: table-cell;
            vertical-align: middle;
            text-align: right;
            font-size: 8px;
            color: #e5e7eb;
        }
        /* Order & Pincode Row */
        .order-row {
            display: table;
            width: 100%;
            border-bottom: 1.5px solid #111;
        }
        .order-cell {
            display: table-cell;
            padding: 7px 10px;
            vertical-align: middle;
        }
        .pincode-cell {
            display: table-cell;
            width: 82px;
            border-left: 1.5px solid #111;
            text-align: center;
            vertical-align: middle;
            padding: 5px 6px;
            background: #f8f9fa;
        }
        .pincode-label {
            font-size: 7px;
            text-transform: uppercase;
            color: #555;
            font-weight: bold;
        }
        .pincode-val {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-top: 1px;
        }
        .meta-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #555;
            font-weight: bold;
            letter-spacing: 0.4px;
        }
        .order-id-val {
            font-size: 10.5px;
            font-weight: bold;
            margin-top: 2px;
        }
        /* Deliver To */
        .deliver-box {
            padding: 8px 10px;
            border-bottom: 1.5px solid #111;
        }
        .customer-name {
            font-size: 11.5px;
            font-weight: bold;
            margin: 2px 0 3px;
        }
        .address-line {
            font-size: 9px;
            color: #222;
        }
        .phone-line {
            margin-top: 3px;
            font-size: 9px;
            font-weight: bold;
        }
        /* Payment Banner */
        .payment-banner {
            padding: 6px 10px;
            text-align: center;
            font-weight: bold;
            font-size: 10.5px;
            letter-spacing: 0.4px;
            border-bottom: 1.5px solid #111;
        }
        .payment-cod {
            background: #111;
            color: #fff;
        }
        .payment-prepaid {
            background: #f3f4f6;
            color: #111;
        }
        /* Items Table */
        .items-box {
            padding: 7px 10px;
            border-bottom: 1.5px dashed #555;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.items th, table.items td {
            border: 1px solid #333;
            padding: 4px 5px;
            font-size: 8.5px;
            text-align: left;
        }
        table.items th {
            background: #f1f3f5;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7.5px;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .total-row td {
            font-weight: bold;
            background: #f8f9fa;
        }
        /* Return / Seller Box */
        .seller-box {
            padding: 7px 10px;
            background: #fafafa;
            font-size: 8.2px;
            color: #333;
        }
        .seller-name {
            font-weight: bold;
            color: #111;
            font-size: 9px;
            margin-top: 2px;
        }
        .cut-footer {
            border-top: 1px solid #ccc;
            padding: 4px 10px;
            text-align: center;
            font-size: 7.5px;
            color: #666;
        }
    </style>
</head>
<body>
    @php
        $isCod = stripos((string) $order->payment_type, 'Cash') !== false || strtoupper((string) $order->payment_type) === 'COD';
        $totalAmount = number_format((float) ($order->total_price ?? 0), 2);
    @endphp
    <div class="label-wrap">
        <div class="top-bar">
            <div class="top-bar-left">TrymeNow</div>
            <div class="top-bar-right">
                SHIPPING LABEL<br>
                {{ \Carbon\Carbon::parse($order->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}
            </div>
        </div>

        <div class="order-row">
            <div class="order-cell">
                <div class="meta-label">Order ID</div>
                <div class="order-id-val">{{ $order->order_id }}</div>
            </div>
            <div class="pincode-cell">
                <div class="pincode-label">Pincode</div>
                <div class="pincode-val">{{ $order->customer_pincode ?: '-' }}</div>
            </div>
        </div>

        <div class="deliver-box">
            <div class="meta-label">Deliver To</div>
            <div class="customer-name">{{ trim(($order->customer_firstname ?? '') . ' ' . ($order->customer_lastname ?? '')) ?: 'Customer' }}</div>
            <div class="address-line">{{ $order->customer_address }}</div>
            @if(!empty($order->customer_city) || !empty($order->customer_state) || !empty($order->customer_pincode))
                <div class="address-line">
                    {{ $order->customer_city }}{{ !empty($order->customer_state) ? ', ' . $order->customer_state : '' }}{{ !empty($order->customer_pincode) ? ' - ' . $order->customer_pincode : '' }}
                </div>
            @endif
            @if(!empty($order->customer_mobileno))
                <div class="phone-line">Ph: {{ $order->customer_mobileno }}</div>
            @endif
        </div>

        <div class="payment-banner {{ $isCod ? 'payment-cod' : 'payment-prepaid' }}">
            @if($isCod)
                CASH ON DELIVERY — COLLECT Rs. {{ $totalAmount }}
            @else
                PREPAID ORDER — DO NOT COLLECT CASH
            @endif
        </div>

        <div class="items-box">
            <div class="meta-label">Order Summary</div>
            <table class="items">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Size</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $order->product_name }}</td>
                        <td class="text-center">{{ $order->product_size ?: '-' }}</td>
                        <td class="text-center">{{ $order->product_quantity }}</td>
                        <td class="text-right">Rs. {{ $totalAmount }}</td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3" class="text-right">Total</td>
                        <td class="text-right">Rs. {{ $totalAmount }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="seller-box">
            <div class="meta-label">If Undelivered, Return To (Seller)</div>
            <div class="seller-name">{{ $vendor->shop_name ?? 'Seller' }}</div>
            @if(!empty($vendor->address))
                <div>{{ $vendor->address }}{{ !empty($vendor->city) ? ', ' . $vendor->city : '' }}{{ !empty($vendor->state) ? ', ' . $vendor->state : '' }}{{ !empty($vendor->pincode) ? ' - ' . $vendor->pincode : '' }}</div>
            @endif
            @if(!empty($vendor->mobile_number1))
                <div>Ph: {{ $vendor->mobile_number1 }}</div>
            @endif
        </div>

        <div class="cut-footer">
            Handle with care • Paste on outer parcel • TrymeNow
        </div>
    </div>
</body>
</html>
