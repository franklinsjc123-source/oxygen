@extends('layout.auth.master')
@section('contents')

   

<!-- page-wrapper Start-->
@include('paritials.auth.topmenu');
<!-- Page Header Ends -->

<!-- Page Body Start-->
<div class="page-body-wrapper">
	
	<!-- Page Sidebar Start-->
	@include('paritials.auth.sidemenu');
	<!-- Page Sidebar Ends-->
	
	<!-- Right sidebar Start-->
	
	<!-- Right sidebar Ends-->

            <div class="page-body">

            <!-- Container-fluid starts-->
            <div class="container-fluid fcolor">
                <div class="page-header">
                    <div class="row">
                        <div class="col-12">
                        <ol class="breadcrumb" style="float: left !important; margin-bottom: 0; padding-left: 0;">
                            <li class="breadcrumb-item"><a href="{{ url('admin/dashboard') }}"><i data-feather="home"></i></a></li>
                                <li class="breadcrumb-item active">Transactions</li>
                        </ol>
                    </div>
                </div>
            </div>
            </div>
            <!-- Container-fluid Ends-->

            <!-- Container-fluid starts-->
            <div class="container-fluid fcolor">
                <div class="row">
                    <div class="col-sm-12">
                         <div class="card tab2-card">
                           
                            <div class="card-body">
                                <form class="needs-validation" novalidate="">
                                   
                                    <div class="row">
                                       <div id="toolbar" class="d-flex align-items-center">
                                           <button type="button" class="btn btn-success btn-export-excel" style="background-color: #73b400; border-color: #73b400; color: #fff;"><i class="fa fa-file-excel-o me-1"></i> EXPORT EXCEL</button>
                                       </div>
<div class="datatable-dashv1-list custom-datatable-overright">

                            
                                    <table class="table fcolor" id="table"  data-click-to-select="true"  data-sort-name="id" data-show-columns="true" data-sort-order="desc" data-mobile-responsive="true" data-toggle="table" data-sort="true" data-pagination="true" data-page-size="100" data-search="true"  data-show-refresh="false" data-key-events="true"  data-resizable="true" data-cookie="true"
                                         data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar">
                                        
                                    <thead>
                                    <tr>
                                       <th data-field="id" data-sortable="true">ORDER ID</th> 
                                        <th data-field="date" data-sortable="true">ORDER DATE</th>
										<th data-field="qty" data-sortable="true">ORDER QTY</th>
                                        <th data-field="sellername" data-sortable="true">SELLER NAME</th>
										<th data-field="deliver" data-sortable="true">DELIVERED ON</th>
                                        <th data-field="amount" data-sortable="true">ORDER AMT</th>
                                       
									   <th data-field="pmode" data-sortable="true">PAYMENT MODE</th>
                                        <th data-field="payment" data-sortable="true">STATUS</th>
                                        <th data-field="servicecharge" data-sortable="true">TRANSFERRED</th>
                                        <th data-field="remainingamount" data-sortable="true">INVOICE NO</th>
                                        <th data-field="paymentstaus" data-sortable="true">TRANSFER AMT</th>
                                        <th data-field="action">ACTION</th>
                                       
                                    </tr>
                                    </thead>
                                    <tbody class="">
                                        
                                         <?php
                                          
                                                $orderspro = DB::table('ecom_order_product')
                                                    ->join('ecom_order_info', 'ecom_order_product.order_id', '=', 'ecom_order_info.order_id')
                                                    ->leftJoin('products_details', 'products_details.id', '=', 'ecom_order_product.product_id')
                                                    ->leftJoin('products', 'products.id', '=', 'products_details.products_id')
                                                    ->leftJoin('vendor_details', function($join) {
                                                        $join->on('vendor_details.id', '=', 'products.login_id')
                                                             ->where('products.logintype', '=', 'Vendor');
                                                    })
                                                    ->leftJoin('ecom_seller_payouts', function($join) {
                                                        $join->on(DB::raw('ecom_seller_payouts.order_id COLLATE utf8mb4_unicode_ci'), '=', DB::raw('ecom_order_product.order_id COLLATE utf8mb4_unicode_ci'));
                                                    })
                                                    ->select(
                                                        'ecom_order_product.*',
                                                        'ecom_order_info.order_date',
                                                        'ecom_order_info.customer_firstname',
                                                        'ecom_order_info.customer_lastname',
                                                        'ecom_order_info.customer_id',
                                                        'ecom_order_info.delivery_date',
                                                        'ecom_order_info.grand_total',
                                                        'ecom_order_info.payment_status',
                                                        'ecom_order_info.payment_type',
                                                        'vendor_details.id as vendor_id',
                                                        'vendor_details.shop_name as seller_shop_name',
                                                        'vendor_details.commission as vendor_commission',
                                                        'ecom_seller_payouts.status as payout_status',
                                                        'ecom_seller_payouts.payment_mode as payout_payment_mode',
                                                        'ecom_seller_payouts.transfer_amount as payout_transfer_amount',
                                                        'ecom_seller_payouts.reference_no as payout_reference_no',
                                                        'ecom_seller_payouts.transferred_at as payout_transferred_at'
                                                    )
                                                    ->orderBy('ecom_order_product.id', 'desc')
                                                    ->get();
                                                  

                                        ?>
                                   
                                   @foreach ($orderspro as $attribute)

                                        <tr>

                                       <td>{{ $attribute->order_id }}</td>
                                       <td>{{ $attribute->order_date }}</td>
									   <td>{{ $attribute->product_quantity }}</td>
                                       <td> <span class="text-primary">{{ $attribute->seller_shop_name ?: 'Seller' }}</span> <br> <span>{{$attribute->customer_id}} </span> </td>
                                       <td>{{$attribute->delivery_date}}</td>
                                      <td>{{$attribute->grand_total}}</td>
                                      
                                       <td>{{ $attribute->payout_payment_mode ?? ($attribute->payment_type ?: '-') }}</td>
                                       @php
                                           $orderAmt = (float) ($attribute->grand_total ?? 0);
                                           $commPct = (float) ($attribute->vendor_commission ?? 0);
                                           $commAmt = round($orderAmt * $commPct / 100, 2);
                                           $netTransferAmt = $attribute->payout_transfer_amount ?? round($orderAmt - $commAmt, 2);
                                           $isTransferred = ($attribute->payout_status === 'Transferred' || $attribute->payout_status === 'Fully Transferred');
                                       @endphp
									   <td>
                                           @if($isTransferred)
                                               <span style="color: #fff;" class="badge badge-success px-2">Transferred</span>
                                           @else
                                               <span style="color: #fff;" class="badge badge-warning px-2">Pending</span>
                                           @endif
                                       </td>
									   <td>{{ $attribute->payout_transferred_at ? \Carbon\Carbon::parse($attribute->payout_transferred_at)->format('d/M/Y') : '-' }}</td>
                                       <td>{{ $attribute->payout_reference_no ?? '-' }}</td>
                                       <td>{{ number_format((float)$netTransferAmt, 2) }}</td>
                                       <td style="white-space: nowrap;">
                                           <div style="display: flex; align-items: center; gap: 6px;">
                                               @if(!$isTransferred)
                                                   <button type="button" class="btn btn-xs btn-primary" title="Pay Seller"
                                                       onclick="openTransferModal('{{ $attribute->order_id }}', '{{ $attribute->vendor_id ?? '' }}', '{{ $orderAmt }}', '{{ $commPct }}', '{{ $commAmt }}', '{{ $netTransferAmt }}')">
                                                       <i class="fa fa-inr"></i>
                                                   </button>
                                               @else
                                                   <span class="text-success" style="font-size: 12px; font-weight: 600;">Settled</span>
                                               @endif
                                           </div>
                                       </td>
                                       
										
                                     </tr>
                                                                    
                                    @endforeach
                                
                                  
                                    </tbody>
                                </table> </div>
                              
                                    </div>
                                </form>
                            </div>
						 
						
								
								
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Container-fluid Ends-->

        </div>

<!-- Record Seller Payout Modal -->
<div class="modal fade" id="transferModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route('transaction.transfer') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Record Seller Payout</h5>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" onclick="$('#transferModal').modal('hide')" aria-label="Close"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_id" id="tr_order_id">
                    <input type="hidden" name="vendor_id" id="tr_vendor_id">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Order Amount (₹)</label>
                            <input type="number" step="0.01" name="order_amount" id="tr_order_amount" class="form-control" readonly>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Commission (%)</label>
                            <input type="number" step="0.01" name="commission_percent" id="tr_comm_pct" class="form-control" readonly>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Commission Amount (₹)</label>
                            <input type="number" step="0.01" name="commission_amount" id="tr_comm_amt" class="form-control" readonly>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Net Transfer Amount (₹)</label>
                            <input type="number" step="0.01" name="transfer_amount" id="tr_transfer_amt" class="form-control" readonly required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Payment Mode <span class="text-danger">*</span></label>
                            <select name="payment_mode" class="form-control" required>
                                <option value="">-- Select Payment Mode --</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="UPI">UPI</option>
                                <option value="Cash">Cash</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Reference / Invoice No.</label>
                            <input type="text" name="reference_no" class="form-control" placeholder="UTR / Transaction Ref">
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="$('#transferModal').modal('hide')">Close</button>
                    <button type="submit" class="btn btn-primary">Mark as Transferred</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Payout History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Payout History - <span id="hist_order_id"></span></h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" onclick="$('#historyModal').modal('hide')" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Amount (₹)</th>
                                <th>Mode</th>
                                <th>Reference No.</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody id="hist_tbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="$('#historyModal').modal('hide')">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function openTransferModal(orderId, vendorId, orderAmt, commPct, commAmt, netAmt) {
    document.getElementById('tr_order_id').value = orderId;
    document.getElementById('tr_vendor_id').value = vendorId;
    document.getElementById('tr_order_amount').value = orderAmt;
    document.getElementById('tr_comm_pct').value = commPct;
    document.getElementById('tr_comm_amt').value = commAmt;
    document.getElementById('tr_transfer_amt').value = netAmt;
    $('#transferModal').modal('show');
}

function viewPayoutHistory(orderId) {
    document.getElementById('hist_order_id').textContent = orderId;
    var tbody = document.getElementById('hist_tbody');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center">Loading...</td></tr>';
    $('#historyModal').modal('show');

    fetch("{{ url('admin/transaction/history') }}/" + encodeURIComponent(orderId))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.history || data.history.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No payments recorded yet.</td></tr>';
                return;
            }
            tbody.innerHTML = data.history.map(function(row, idx) {
                return '<tr>' +
                    '<td>' + (idx + 1) + '</td>' +
                    '<td>' + (row.paid_at || '-') + '</td>' +
                    '<td><strong>₹' + parseFloat(row.paid_amount).toFixed(2) + '</strong></td>' +
                    '<td>' + (row.payment_mode || '-') + '</td>' +
                    '<td>' + (row.reference_no || '-') + '</td>' +
                    '<td>' + (row.notes || '-') + '</td>' +
                '</tr>';
            }).join('');
        })
        .catch(function() {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Failed to load history.</td></tr>';
        });
}
</script>

@endsection
