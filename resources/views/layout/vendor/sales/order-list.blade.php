@extends('layout.auth.master')
@section('contents')

@include('paritials.vendorauth.header')?>

<!-- page-wrapper Start-->
@include('paritials.vendorauth.topmenu');
<!-- Page Header Ends -->

<style>
    /* ── Modern Order Custom Tabs: Symmetrical 2-Column Grid on Mobile, Pills on Desktop ── */
    .order-custom-tabs {
        border-bottom: none !important;
        margin-bottom: 20px !important;
        background-color: #f1f5f9 !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 14px !important;
        box-sizing: border-box !important;
    }
    .order-custom-tabs .nav-item {
        margin-bottom: 0 !important;
    }
    .order-custom-tabs .nav-link {
        color: #475569 !important;
        font-weight: 600 !important;
        border: 1px solid transparent !important;
        border-radius: 9px !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        background-color: transparent !important;
        text-align: center !important;
        white-space: nowrap !important;
    }
    .order-custom-tabs .nav-link:hover {
        color: #1e293b !important;
        background-color: rgba(255, 255, 255, 0.6) !important;
    }
    .order-custom-tabs .nav-link.active, 
    .order-custom-tabs .nav-item.show .nav-link {
        color: #0d6efd !important;
        background-color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(13, 110, 253, 0.12), 0 1px 3px rgba(0, 0, 0, 0.06) !important;
        border-color: rgba(13, 110, 253, 0.15) !important;
        font-weight: 700 !important;
    }

    /* Mobile: 2 Equal Columns Grid (No scrollbar, perfectly balanced) */
    @media (max-width: 767.98px) {
        .order-custom-tabs {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            width: 100% !important;
            gap: 6px !important;
            padding: 6px !important;
        }
        .order-custom-tabs .nav-item {
            width: 100% !important;
            display: flex !important;
        }
        .order-custom-tabs .nav-link {
            width: 100% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 9px 8px !important;
            font-size: 12.5px !important;
            line-height: 1.2 !important;
            box-sizing: border-box !important;
        }
    }

    /* Desktop: Horizontal Pill Bar */
    @media (min-width: 768px) {
        .order-custom-tabs {
            display: inline-flex !important;
            flex-wrap: wrap !important;
            gap: 6px !important;
            padding: 6px 8px !important;
        }
        .order-custom-tabs .nav-link {
            padding: 8px 18px !important;
            font-size: 0.95rem !important;
        }
    }
    
    /* SweetAlert2 font size adjustment for visual consistency */
    .swal2-popup {
        font-size: 1.6rem !important;
    }

    @media (min-width: 992px) {
        .page-wrapper .page-body-wrapper .page-header {
            margin: 20px 0 10px 0 !important;
            padding: 0 !important;
            border-bottom: none !important;
        }
    }
    @media (max-width: 991px) {
        .page-wrapper .page-body-wrapper .page-header {
            margin: 15px 0 10px 0 !important;
            padding: 0 !important;
            border-bottom: none !important;
        }
    }
</style>

<!-- Page Body Start-->
<div class="page-body-wrapper">

<!-- Page Sidebar Start-->
@include('paritials.vendorauth.sidemenu');
<!-- Page Sidebar Ends-->

<!-- Right sidebar Start-->

<!-- Right sidebar Ends-->

<div class="page-body">

    <!-- Container-fluid starts-->
    <div class="container-fluid">
        <div class="page-header">
            <div class="row">
                <div class="col-12">
                        <ol class="breadcrumb" style="float: left !important; margin-bottom: 0; padding-left: 0;">
                            <li class="breadcrumb-item"><a href="{{ route('vendordashboard', session()->get('login_id') ?? (auth()->check() ? auth()->user()->login_id : 1)) }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item active">Order List</li>
                        </ol>
                    </div>
                </div>
            </div>
    </div>
    <!-- Container-fluid Ends-->

    <!-- Container-fluid starts-->
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card tab2-card">

                    <div class="card-body">


                        <ul class="nav nav-tabs order-custom-tabs" id="myTab" role="tablist">
                            <li class="nav-item"><a class="nav-link active show" id="new-tabs" data-bs-toggle="tab" href="#new" role="tab" aria-controls="new" aria-selected="false" data-original-title="" title=""><span class="fw-bold">New ({{$new_product_count}})</span> </a></li>
                            <li class="nav-item"><a class="nav-link" id="general-tab" data-bs-toggle="tab" href="#general" role="tab" aria-controls="general" aria-selected="true" data-original-title="" title=""><span class="fw-bold">Accepted ({{$acc_product_count}})</span> </a></li>

                            <li class="nav-item"><a class="nav-link" id="dispatch-tab" data-bs-toggle="tab" href="#dispatch" role="tab" aria-controls="dispatch" aria-selected="true" data-original-title="" title=""><span class="fw-bold">Dispatch ({{$dis_product_count}})</span> </a></li>
                            <li class="nav-item"><a class="nav-link" id="delivery-tab" data-bs-toggle="tab" href="#delivery" role="tab" aria-controls="delivery" aria-selected="true" data-original-title="" title=""><span class="fw-bold">Delivered ({{$del_product_count}})</span></a></li>
                            <li class="nav-item"><a class="nav-link" id="usage-tab" data-bs-toggle="tab" href="#usage" role="tab" aria-controls="usage" aria-selected="false" data-original-title="" title=""><span class="fw-bold">Return ({{$ret_product_count}})</span> </a></li>
                            
                            <li class="nav-item"><a class="nav-link" id="cancel-tab" data-bs-toggle="tab" href="#cancel" role="tab" aria-controls="cancel" aria-selected="false" data-original-title="" title=""><span class="fw-bold">Cancel ({{$can_product_count}})</span></a></li>
                            
                        </ul>

                        <div class="tab-content" id="myTabContent">

                            <div class="tab-pane fade active show" id="new" role="tabpanel" aria-labelledby="new-tabs">
                                {{-- <form class="needs-validation" novalidate=""> --}}
        
                                    <div class="row">

                                        <div class="datatable-dashv1-list custom-datatable-overright" >
                                            <div id="toolbar-vendor-new" class="d-flex align-items-center gap-2">
                                                <button type="button" class="btn border border-success text-success accept" onclick="edit()">Accept</button> 
                                                <a href="{{ route('vendororder.export') }}" class="btn btn-success" style="background-color: #28a745; border-color: #28a745; color: #fff;">Export Excel</a>
                                            </div>

                                            <table class="table fcolor" id="table" data-click-to-select="true" data-mobile-responsive="true" data-toggle="table" data-show-columns="true" data-sort="true" data-pagination="true" data-page-size="100" data-search="true" data-show-refresh="false" data-key-events="true" data-resizable="true" data-cookie="true" data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar-vendor-new" >
                                                <thead>
                                                    <tr>
                                                        <th><input type="checkbox" id="master"></th>
                                                        <th data-field="orderid" data-sortable="true">ORDER ID</th>
                                                        <th data-field="date" data-sortable="true">ORDER DATE</th>
                                                        <th data-field="image" data-sortable="true">IMAGE</th>
                                                        <th data-field="productname" data-sortable="true">PRODUCT NAME</th>
                                                        <th data-field="orderqty" data-sortable="true">ORDER QTY</th>
                                                        <th data-field="paymentmode" data-sortable="true">PAYMENT MODE</th>
                                                        <th data-field="action" data-sortable="true">ACTION</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                
                                                    @foreach ($ordersproduct as $attribute)
                                                    <tr>
                                                        <td><input type="checkbox" class="sub_chk sub_check" data-id="{{$attribute->id}}"></td>
                                                        <td>{{ $attribute->order_id }}</td>
                                                        <td>{{ Carbon\Carbon::parse($attribute->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                                                        <td>       
                                                            <img src="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                                    class="img-fluid img-30 me-2 blur-up lazyloaded" onerror="this.onerror=null;this.src='/website_assets/images/icons/no_product.png';" alt="">
                                                        </td>
                                                        <td>{{ $attribute->product_name }}</td>
                                                        <td>{{ $attribute->product_quantity }}</td>
                                                        <td>                                          
                                                            @if(stripos($attribute->payment_type, 'Cash') !== false || $attribute->payment_type == 'COD')
                                                                <span class="badge badge-warning text-dark">COD</span>
                                                            @else
                                                                <span class="badge badge-success">Online</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="d-inline-flex align-items-center" style="gap: 6px; white-space: nowrap;"> 
                                                                <a href="#" class="btn btn-info btn-sm view-product-details text-white" 
                                                                    data-id="{{ $attribute->product_id }}"
                                                                    data-name="{{ $attribute->product_name }}"
                                                                    data-image="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                    data-size="{{ $attribute->product_size }}"
                                                                    data-price="{{ $attribute->product_price }}"
                                                                    data-qty="{{ $attribute->product_quantity }}"
                                                                    data-total="{{ $attribute->total_price }}"
                                                                    data-bs-toggle="modal" data-bs-target="#viewDetailsModal"
                                                                    data-toggle="tooltip" data-placement="top" title="View Details">
                                                                    <i class="fa fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('vendor.order.slip', $attribute->id) }}" target="_blank" class="btn btn-success btn-sm text-white ms-1" title="Download Parcel Slip">
                                                                    <i class="fa fa-print"></i> Slip
                                                                </a>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                                </tbody>
                                            </table>
                                            
                                            <!-- The Modal -->
                                        <div class="modal" id="New">
                                        <div class="modal-dialog  modal-dialog-centered">
                                            <div class="modal-content">

                                            <!-- Modal Header -->
                                            <div class="modal-header">
                                                <h4 class="modal-title">Status</h4>
                                                <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" style="background: none; border: none; font-size: 24px; font-weight: bold; line-height: 1; opacity: 0.7;"><span aria-hidden="true">&times;</span></button>
                                            </div>

                                            <!-- Modal body -->
                                                    {{-- <form action="{{ route('orderstatusupdate',$ordersproduct[0]->id) }}" method="POST" enctype="multipart/form-data"> --}}
                                                        {{-- {{ method_field('PUT') }} --}}
                                                        {{-- {{ csrf_field() }} --}}
                                                        <div class="modal-body">
                                                                        <div class="container-fluid">
                                                                            <div class="row">
                                                                            
                                                                                    <div class="col-md-3">Change Status	</div>
                                                                                            <div class="col-md-6">
                                                                                                        <select class="form-control" name="status"  id="o_status" required="">
                                                                                                                <option selected disabled>--Select--</option>
                                                                                                                <option value="Accept">Accept</option>
                                                                                                                <option value="Dispatch">Dispatch</option>
                                                                                                                <option value="Delivered">Delivered</option>
                                                                                                                <option value="Return">Return</option>
                                                                                                                <option value="Cancel">Cancel</option>
                                                                                                                                                
                                                                                                            </select>
                                                                                            </div>
                                                                                            
                                                                            </div>  
                                                                        </div>
                                                        </div>

                                                        <!-- Modal footer -->
                                                        <div class="modal-footer">
                                                            <button type="submit" class="btn btn-primary">SUBMIT</button> <button type="button" class="btn btn-success btn-export-excel ms-2" style="background-color: #28a745; border-color: #28a745; color: #fff;">Export Excel</button>
                                                            <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                                                        </div>
                                                    {{-- </form>	 --}}
                                                    </div>
                                                
                                        </div>
                                        </div>
                                        </div>

                                    </div>
                                {{-- </form> --}}
                            </div>


                            <div class="tab-pane fade" id="general" role="tabpanel" aria-labelledby="general-tab">
                                <div id="toolbar_dispatch">
                                    <button class="btn border border-primary text-primary dispatch">Dispatch</button>
                                </div>
                                
                                <div class="row">

                                    <div class="datatable-dashv1-list custom-datatable-overright" >


                                        <table class="table fcolor" id="table" data-click-to-select="true" data-mobile-responsive="true" data-toggle="table" data-show-columns="true" data-sort="true" data-pagination="true" data-page-size="100" data-search="true" data-show-refresh="false" data-key-events="true" data-resizable="true" data-cookie="true" data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar_dispatch" >
                                            <thead>
                                                    <tr>
                                                        <th><input type="checkbox" id="dismaster"></th>
                                                        <th data-field="orderid" data-sortable="true">ORDER ID</th>
                                                        <th data-field="date" data-sortable="true">ORDER DATE</th>
                                                        <th data-field="image" data-sortable="true">IMAGE</th>
                                                        <th data-field="productname" data-sortable="true">PRODUCT NAME</th>
                                                        <th data-field="orderqty" data-sortable="true">ORDER QTY</th>
                                                        <th data-field="paymentmode" data-sortable="true">PAYMENT MODE</th>
                                                        <th data-field="action" data-sortable="true">ACTION</th>
                                                    </tr>
                                                </thead>
                                            <tbody>
                                            <?php
                                            //  use App\Models\order\Orders;
                                            //  use App\Models\order\ordersproduct;

                                            
                                                // $ordersproduct1 = orders::join('ordersproducts',"ordersproducts.order_id","=","orders.orders_id")->get();
                                                //dd($ordersproductaccept);
                                                ?>
                                                @foreach ($ordersproductaccept as $attribute)
                                                    <tr>
                                                        <td><input type="checkbox" class="sub_chk sub_check" data-id="{{$attribute->id}}"></td>
                                                        <td>{{ $attribute->order_id }}</td>
                                                        <td>{{ Carbon\Carbon::parse($attribute->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                                                        <td>       
                                                            <img src="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                                    class="img-fluid img-30 me-2 blur-up lazyloaded" onerror="this.onerror=null;this.src='/website_assets/images/icons/no_product.png';" alt="">
                                                        </td>
                                                        <td>{{ $attribute->product_name }}</td>
                                                        <td>{{ $attribute->product_quantity }}</td>
                                                        <td>                                          
                                                            @if(stripos($attribute->payment_type, 'Cash') !== false || $attribute->payment_type == 'COD')
                                                                <span class="badge badge-warning text-dark">COD</span>
                                                            @else
                                                                <span class="badge badge-success">Online</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="d-inline-flex align-items-center" style="gap: 6px; white-space: nowrap;"> 
                                                                <a href="#" class="btn btn-info btn-sm view-product-details text-white" 
                                                                    data-id="{{ $attribute->product_id }}"
                                                                    data-name="{{ $attribute->product_name }}"
                                                                    data-image="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                    data-size="{{ $attribute->product_size }}"
                                                                    data-price="{{ $attribute->product_price }}"
                                                                    data-qty="{{ $attribute->product_quantity }}"
                                                                    data-total="{{ $attribute->total_price }}"
                                                                    data-bs-toggle="modal" data-bs-target="#viewDetailsModal"
                                                                    data-toggle="tooltip" data-placement="top" title="View Details">
                                                                    <i class="fa fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('vendor.order.slip', $attribute->id) }}" target="_blank" class="btn btn-success btn-sm text-white ms-1" title="Download Parcel Slip">
                                                                    <i class="fa fa-print"></i> Slip
                                                                </a>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                            </tbody>
                                        </table>
                                        
                                        <!-- The Modal -->
                                    <div class="modal" id="accept">
                                    <div class="modal-dialog  modal-dialog-centered">
                                        <div class="modal-content">

                                        <!-- Modal Header -->
                                        <div class="modal-header">
                                            <h4 class="modal-title">Status</h4>
                                            <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" style="background: none; border: none; font-size: 24px; font-weight: bold; line-height: 1; opacity: 0.7;"><span aria-hidden="true">&times;</span></button>
                                        </div>

                                        <!-- Modal body -->
                                                {{-- <form action="{{ route('orderstatusupdate',$ordersproduct[0]->id) }}" method="POST" enctype="multipart/form-data"> --}}
                                                    {{-- {{ method_field('PUT') }} --}}
                                                    {{-- {{ csrf_field() }} --}}
                                                    <div class="modal-body">
                                                                    <div class="container-fluid">
                                                                        <div class="row">
                                                                        
                                                                                <div class="col-md-3">Change Status	</div>
                                                                                        <div class="col-md-6">
                                                                                                    <select class="form-control" name="status" id ="a_status" required="">
                                                                                                            <option selected disabled>--Select--</option>
                                                                                                            <option value="Accept">Accept</option>
                                                                                                            <option value="Dispatch">Dispatch</option>
                                                                                                            <option value="Delivered">Delivered</option>
                                                                                                            <option value="Return">Return</option>
                                                                                                            <option value="Cancel">Cancel</option>
                                                                                                                                            
                                                                                                        </select>
                                                                                        </div>
                                                                                        
                                                                        </div>  
                                                                    </div>
                                                    </div>

                                                    <!-- Modal footer -->
                                                    <div class="modal-footer">
                                                        <button type="submit" class="btn btn-primary">SUBMIT</button>
                                                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                {{-- </form>	 --}}
                                                </div>
                                            
                                    </div>
                                    </div>
                                    </div>

                                </div>
                            </div>
                
                            <div class="tab-pane fade" id="dispatch" role="tabpanel" aria-labelledby="dispatch-tabs">
                    <div id="toolbar_delivered">
                        <button class="btn border border-success text-success delivered">Delivered</button>
                    </div>
                            
                    
                    <div class="row">

                        <div class="datatable-dashv1-list custom-datatable-overright" >


                            <table class="table fcolor" id="table" data-click-to-select="true" data-mobile-responsive="true" data-toggle="table" data-show-columns="true" data-sort="true" data-pagination="true" data-page-size="100" data-search="true" data-show-refresh="false" data-key-events="true" data-resizable="true" data-cookie="true" data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar_delivered" >
                                <thead>
                                                    <tr>
                                                        <th><input type="checkbox" id="dismaster"></th>
                                                        <th data-field="orderid" data-sortable="true">ORDER ID</th>
                                                        <th data-field="date" data-sortable="true">ORDER DATE</th>
                                                        <th data-field="image" data-sortable="true">IMAGE</th>
                                                        <th data-field="productname" data-sortable="true">PRODUCT NAME</th>
                                                        <th data-field="orderqty" data-sortable="true">ORDER QTY</th>
                                                        <th data-field="paymentmode" data-sortable="true">PAYMENT MODE</th>
                                                        <th data-field="action" data-sortable="true">ACTION</th>
                                                    </tr>
                                                </thead>
                                <tbody>
                                <?php
                                //  use App\Models\order\Orders;
                                //  use App\Models\order\ordersproduct;

                                
                                    // $ordersproduct1 = orders::join('ordersproducts',"ordersproducts.order_id","=","orders.orders_id")->get();
                                    //  dd($ordersproductaccept);
                                    ?>
                                    @foreach ($ordersproductdispatch as $attribute)
                                                    <tr>
                                                        <td><input type="checkbox" class="sub_chk sub_check" data-id="{{$attribute->id}}"></td>
                                                        <td>{{ $attribute->order_id }}</td>
                                                        <td>{{ Carbon\Carbon::parse($attribute->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                                                        <td>       
                                                            <img src="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                                    class="img-fluid img-30 me-2 blur-up lazyloaded" onerror="this.onerror=null;this.src='/website_assets/images/icons/no_product.png';" alt="">
                                                        </td>
                                                        <td>{{ $attribute->product_name }}</td>
                                                        <td>{{ $attribute->product_quantity }}</td>
                                                        <td>                                          
                                                            @if(stripos($attribute->payment_type, 'Cash') !== false || $attribute->payment_type == 'COD')
                                                                <span class="badge badge-warning text-dark">COD</span>
                                                            @else
                                                                <span class="badge badge-success">Online</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="d-inline-flex align-items-center" style="gap: 6px; white-space: nowrap;"> 
                                                                <a href="#" class="btn btn-info btn-sm view-product-details text-white" 
                                                                    data-id="{{ $attribute->product_id }}"
                                                                    data-name="{{ $attribute->product_name }}"
                                                                    data-image="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                    data-size="{{ $attribute->product_size }}"
                                                                    data-price="{{ $attribute->product_price }}"
                                                                    data-qty="{{ $attribute->product_quantity }}"
                                                                    data-total="{{ $attribute->total_price }}"
                                                                    data-bs-toggle="modal" data-bs-target="#viewDetailsModal"
                                                                    data-toggle="tooltip" data-placement="top" title="View Details">
                                                                    <i class="fa fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('vendor.order.slip', $attribute->id) }}" target="_blank" class="btn btn-success btn-sm text-white ms-1" title="Download Parcel Slip">
                                                                    <i class="fa fa-print"></i> Slip
                                                                </a>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                </tbody>
                            </table>
                            
                            <!-- The Modal -->
                        <div class="modal" id="Dispatch">
                        <div class="modal-dialog  modal-dialog-centered">
                            <div class="modal-content">

                            <!-- Modal Header -->
                            <div class="modal-header">
                                <h4 class="modal-title">Status</h4>
                                <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" style="background: none; border: none; font-size: 24px; font-weight: bold; line-height: 1; opacity: 0.7;"><span aria-hidden="true">&times;</span></button>
                            </div>

                            <!-- Modal body -->
                                    {{-- <form action="{{ route('orderstatusupdate',$ordersproduct[0]->id) }}" method="POST" enctype="multipart/form-data"> --}}
                                        {{-- {{ method_field('PUT') }} --}}
                                        {{-- {{ csrf_field() }} --}}
                                        <div class="modal-body">
                                                        <div class="container-fluid">
                                                            <div class="row">
                                                            
                                                                    <div class="col-md-3">Change Status	</div>
                                                                            <div class="col-md-6">
                                                                                        <select class="form-control" name="status"  id="d_status" required="">
                                                                                                <option selected disabled>--Select--</option>
                                                                                                <option value="Accept">Accept</option>
                                                                                                <option value="Dispatch">Dispatch</option>
                                                                                                <option value="Delivered">Delivered</option>
                                                                                                <option value="Return">Return</option>
                                                                                                <option value="Cancel">Cancel</option>
                                                                                                                                
                                                                                            </select>
                                                                            </div>
                                                                            
                                                            </div>  
                                                        </div>
                                        </div>

                                        <!-- Modal footer -->
                                        <div class="modal-footer">
                                            <button type="submit" class="btn btn-primary">SUBMIT</button>
                                            <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    {{-- </form>	 --}}
                                    </div>
                                
                        </div>
                        </div>
                        </div>

                    </div>
                    
                    

                            </div>

                            <div class="tab-pane fade" id="delivery" role="tabpanel" aria-labelledby="delivery-tabs">
                                
                                


                                <div class="row">

                                    <div class="datatable-dashv1-list custom-datatable-overright" >
        
        
                                        <table class="table fcolor" id="table" data-click-to-select="true" data-mobile-responsive="true" data-toggle="table" data-show-columns="true" data-sort="true" data-pagination="true" data-page-size="100" data-search="true" data-show-refresh="false" data-key-events="true" data-resizable="true" data-cookie="true" data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar" >
                                            <thead>
                                                    <tr>
                                                        <th><input type="checkbox" id="delmaster"></th>
                                                        <th data-field="orderid" data-sortable="true">ORDER ID</th>
                                                        <th data-field="date" data-sortable="true">ORDER DATE</th>
                                                        <th data-field="image" data-sortable="true">IMAGE</th>
                                                        <th data-field="productname" data-sortable="true">PRODUCT NAME</th>
                                                        <th data-field="orderqty" data-sortable="true">ORDER QTY</th>
                                                        <th data-field="paymentmode" data-sortable="true">PAYMENT MODE</th>
                                                        <th data-field="action" data-sortable="true">ACTION</th>
                                                    </tr>
                                                </thead>
                                            <tbody>
                                            <?php
                                            //  use App\Models\order\Orders;
                                            //  use App\Models\order\ordersproduct;
        
                                            
                                                // $ordersproduct1 = orders::join('ordersproducts',"ordersproducts.order_id","=","orders.orders_id")->get();
                                                //  dd($ordersproductaccept);
                                                ?>
                                                @foreach ($ordersproductdelivered as $attribute)
                                                    <tr>
                                                        <td><input type="checkbox" class="sub_chk sub_check" data-id="{{$attribute->id}}"></td>
                                                        <td>{{ $attribute->order_id }}</td>
                                                        <td>{{ Carbon\Carbon::parse($attribute->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                                                        <td>       
                                                            <img src="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                                    class="img-fluid img-30 me-2 blur-up lazyloaded" onerror="this.onerror=null;this.src='/website_assets/images/icons/no_product.png';" alt="">
                                                        </td>
                                                        <td>{{ $attribute->product_name }}</td>
                                                        <td>{{ $attribute->product_quantity }}</td>
                                                        <td>                                          
                                                            @if(stripos($attribute->payment_type, 'Cash') !== false || $attribute->payment_type == 'COD')
                                                                <span class="badge badge-warning text-dark">COD</span>
                                                            @else
                                                                <span class="badge badge-success">Online</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="d-inline-flex align-items-center" style="gap: 6px; white-space: nowrap;"> 
                                                                <a href="#" class="btn btn-info btn-sm view-product-details text-white" 
                                                                    data-id="{{ $attribute->product_id }}"
                                                                    data-name="{{ $attribute->product_name }}"
                                                                    data-image="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                    data-size="{{ $attribute->product_size }}"
                                                                    data-price="{{ $attribute->product_price }}"
                                                                    data-qty="{{ $attribute->product_quantity }}"
                                                                    data-total="{{ $attribute->total_price }}"
                                                                    data-bs-toggle="modal" data-bs-target="#viewDetailsModal"
                                                                    data-toggle="tooltip" data-placement="top" title="View Details">
                                                                    <i class="fa fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('vendor.order.slip', $attribute->id) }}" target="_blank" class="btn btn-success btn-sm text-white ms-1" title="Download Parcel Slip">
                                                                    <i class="fa fa-print"></i> Slip
                                                                </a>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
        
                                            </tbody>
                                        </table>
                                        
                                        <!-- The Modal -->
                                    <div class="modal" id="delivere">
                                    <div class="modal-dialog  modal-dialog-centered">
                                        <div class="modal-content">
        
                                        <!-- Modal Header -->
                                        <div class="modal-header">
                                            <h4 class="modal-title">Status</h4>
                                            <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" style="background: none; border: none; font-size: 24px; font-weight: bold; line-height: 1; opacity: 0.7;"><span aria-hidden="true">&times;</span></button>
                                        </div>
        
                                        <!-- Modal body -->
                                                {{-- <form action="{{ route('orderstatusupdate',$ordersproduct[0]->id) }}" method="POST" enctype="multipart/form-data"> --}}
                                                    {{-- {{ method_field('PUT') }} --}}
                                                    {{-- {{ csrf_field() }} --}}
                                                    <div class="modal-body">
                                                                    <div class="container-fluid">
                                                                        <div class="row">
                                                                        
                                                                                <div class="col-md-3">Change Status	</div>
                                                                                        <div class="col-md-6">
                                                                                                    <select class="form-control" name="status" id="deli_status" required="">
                                                                                                            <option selected disabled>--Select--</option>
                                                                                                            <option value="Accept">Accept</option>
                                                                                                            <option value="Dispatch">Dispatch</option>
                                                                                                            <option value="Delivered">Delivered</option>
                                                                                                            <option value="Return">Return</option>
                                                                                                            <option value="Cancel">Cancel</option>
                                                                                                                                            
                                                                                                        </select>
                                                                                        </div>
                                                                                        
                                                                        </div>  
                                                                    </div>
                                                    </div>
        
                                                    <!-- Modal footer -->
                                                    <div class="modal-footer">
                                                        <button type="submit" class="btn btn-primary">SUBMIT</button>
                                                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </form>	
                                                </div>
                                            
                                    </div>
                                    </div>
                                    </div>
        
                                </div>

                                
                            </div>




                            <div class="tab-pane fade" id="usage" role="tabpanel" aria-labelledby="usage-tab">
                                
                                
                                <div class="row">

                                    <div class="datatable-dashv1-list custom-datatable-overright" >
        
        
                                        <table class="table fcolor" id="table" data-click-to-select="true" data-mobile-responsive="true" data-toggle="table" data-show-columns="true" data-sort="true" data-pagination="true" data-page-size="100" data-search="true" data-show-refresh="false" data-key-events="true" data-resizable="true" data-cookie="true" data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar" >
                                            <thead>
                                                    <tr>
                                                        <th><input type="checkbox" id="delmaster"></th>
                                                        <th data-field="orderid" data-sortable="true">ORDER ID</th>
                                                        <th data-field="date" data-sortable="true">ORDER DATE</th>
                                                        <th data-field="image" data-sortable="true">IMAGE</th>
                                                        <th data-field="productname" data-sortable="true">PRODUCT NAME</th>
                                                        <th data-field="orderqty" data-sortable="true">ORDER QTY</th>
                                                        <th data-field="paymentmode" data-sortable="true">PAYMENT MODE</th>
                                                        <th data-field="action" data-sortable="true">ACTION</th>
                                                    </tr>
                                                </thead>
                                            <tbody>
                                            <?php
                                            //  use App\Models\order\Orders;
                                            //  use App\Models\order\ordersproduct;
        
                                            
                                                // $ordersproduct1 = orders::join('ordersproducts',"ordersproducts.order_id","=","orders.orders_id")->get();
                                                //  dd($ordersproductaccept);
                                                ?>
                                                @foreach ($ordersproductreturn as $attribute)
                                                    <tr>
                                                        <td><input type="checkbox" class="sub_chk sub_check" data-id="{{$attribute->id}}"></td>
                                                        <td>{{ $attribute->order_id }}</td>
                                                        <td>{{ Carbon\Carbon::parse($attribute->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                                                        <td>       
                                                            <img src="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                                    class="img-fluid img-30 me-2 blur-up lazyloaded" onerror="this.onerror=null;this.src='/website_assets/images/icons/no_product.png';" alt="">
                                                        </td>
                                                        <td>{{ $attribute->product_name }}</td>
                                                        <td>{{ $attribute->product_quantity }}</td>
                                                        <td>                                          
                                                            @if(stripos($attribute->payment_type, 'Cash') !== false || $attribute->payment_type == 'COD')
                                                                <span class="badge badge-warning text-dark">COD</span>
                                                            @else
                                                                <span class="badge badge-success">Online</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="d-inline-flex align-items-center" style="gap: 6px; white-space: nowrap;"> 
                                                                <a href="#" class="btn btn-info btn-sm view-product-details text-white" 
                                                                    data-id="{{ $attribute->product_id }}"
                                                                    data-name="{{ $attribute->product_name }}"
                                                                    data-image="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                    data-size="{{ $attribute->product_size }}"
                                                                    data-price="{{ $attribute->product_price }}"
                                                                    data-qty="{{ $attribute->product_quantity }}"
                                                                    data-total="{{ $attribute->total_price }}"
                                                                    data-bs-toggle="modal" data-bs-target="#viewDetailsModal"
                                                                    data-toggle="tooltip" data-placement="top" title="View Details">
                                                                    <i class="fa fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('vendor.order.slip', $attribute->id) }}" target="_blank" class="btn btn-success btn-sm text-white ms-1" title="Download Parcel Slip">
                                                                    <i class="fa fa-print"></i> Slip
                                                                </a>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
        
                                            </tbody>
                                        </table>
                                        
                                        <!-- The Modal -->
                                    <div class="modal" id="return">
                                    <div class="modal-dialog  modal-dialog-centered">
                                        <div class="modal-content">
        
                                        <!-- Modal Header -->
                                        <div class="modal-header">
                                            <h4 class="modal-title">Status</h4>
                                            <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" style="background: none; border: none; font-size: 24px; font-weight: bold; line-height: 1; opacity: 0.7;"><span aria-hidden="true">&times;</span></button>
                                        </div>
        
                                        <!-- Modal body -->
                                                {{-- <form action="{{ route('orderstatusupdate',$ordersproduct[0]->id) }}" method="POST" enctype="multipart/form-data"> --}}
                                                    {{-- {{ method_field('PUT') }} --}}
                                                    {{-- {{ csrf_field() }} --}}
                                                    <div class="modal-body">
                                                                    <div class="container-fluid">
                                                                        <div class="row">
                                                                        
                                                                                <div class="col-md-3">Change Status	</div>
                                                                                        <div class="col-md-6">
                                                                                                    <select class="form-control" name="status" id="return_status" required="">
                                                                                                            <option selected disabled>--Select--</option>
                                                                                                            <option value="Accept">Accept</option>
                                                                                                            <option value="Dispatch">Dispatch</option>
                                                                                                            <option value="Delivered">Delivered</option>
                                                                                                            <option value="Return">Return</option>
                                                                                                            <option value="Cancel">Cancel</option>
                                                                                                                                            
                                                                                                        </select>
                                                                                        </div>
                                                                                        
                                                                        </div>  
                                                                    </div>
                                                    </div>
        
                                                    <!-- Modal footer -->
                                                    <div class="modal-footer">
                                                        <button type="submit" class="btn btn-primary">SUBMIT</button>
                                                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </form>	
                                                </div>
                                            
                                    </div>
                                    </div>
                                    </div>
        
                                </div>
                                
                                


                            </div>
                            
                        <div class="tab-pane fade" id="cancel" role="tabpanel" aria-labelledby="cancel-tabs">	
                                
                            <div class="row">

                                <div class="datatable-dashv1-list custom-datatable-overright" >
    
    
                                    <table class="table fcolor" id="table" data-click-to-select="true" data-mobile-responsive="true" data-toggle="table" data-show-columns="true" data-sort="true" data-pagination="true" data-page-size="100" data-search="true" data-show-refresh="false" data-key-events="true" data-resizable="true" data-cookie="true" data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar" >
                                        <thead>
                                                    <tr>
                                                        <th><input type="checkbox" id="delmaster"></th>
                                                        <th data-field="orderid" data-sortable="true">ORDER ID</th>
                                                        <th data-field="date" data-sortable="true">ORDER DATE</th>
                                                        <th data-field="image" data-sortable="true">IMAGE</th>
                                                        <th data-field="productname" data-sortable="true">PRODUCT NAME</th>
                                                        <th data-field="orderqty" data-sortable="true">ORDER QTY</th>
                                                        <th data-field="paymentmode" data-sortable="true">PAYMENT MODE</th>
                                                        <th data-field="action" data-sortable="true">ACTION</th>
                                                    </tr>
                                                </thead>
                                        <tbody>
                                        <?php
                                        //  use App\Models\order\Orders;
                                        //  use App\Models\order\ordersproduct;
    
                                        
                                            // $ordersproduct1 = orders::join('ordersproducts',"ordersproducts.order_id","=","orders.orders_id")->get();
                                            //  dd($ordersproductaccept);
                                            ?>
                                            @foreach ($ordersproductcancel as $attribute)
                                                    <tr>
                                                        <td><input type="checkbox" class="sub_chk sub_check" data-id="{{$attribute->id}}"></td>
                                                        <td>{{ $attribute->order_id }}</td>
                                                        <td>{{ Carbon\Carbon::parse($attribute->order_date, 'UTC')->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                                                        <td>       
                                                            <img src="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                                    class="img-fluid img-30 me-2 blur-up lazyloaded" onerror="this.onerror=null;this.src='/website_assets/images/icons/no_product.png';" alt="">
                                                        </td>
                                                        <td>{{ $attribute->product_name }}</td>
                                                        <td>{{ $attribute->product_quantity }}</td>
                                                        <td>                                          
                                                            @if(stripos($attribute->payment_type, 'Cash') !== false || $attribute->payment_type == 'COD')
                                                                <span class="badge badge-warning text-dark">COD</span>
                                                            @else
                                                                <span class="badge badge-success">Online</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="d-inline-flex align-items-center" style="gap: 6px; white-space: nowrap;"> 
                                                                <a href="#" class="btn btn-info btn-sm view-product-details text-white" 
                                                                    data-id="{{ $attribute->product_id }}"
                                                                    data-name="{{ $attribute->product_name }}"
                                                                    data-image="{{ asset('assets/images/products/detail') . '/' . $attribute->product_image }}"
                                                                    data-size="{{ $attribute->product_size }}"
                                                                    data-price="{{ $attribute->product_price }}"
                                                                    data-qty="{{ $attribute->product_quantity }}"
                                                                    data-total="{{ $attribute->total_price }}"
                                                                    data-bs-toggle="modal" data-bs-target="#viewDetailsModal"
                                                                    data-toggle="tooltip" data-placement="top" title="View Details">
                                                                    <i class="fa fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('vendor.order.slip', $attribute->id) }}" target="_blank" class="btn btn-success btn-sm text-white ms-1" title="Download Parcel Slip">
                                                                    <i class="fa fa-print"></i> Slip
                                                                </a>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
    
                                        </tbody>
                                    </table>
                                    
                                    <!-- The Modal -->
                                <div class="modal" id="can">
                                <div class="modal-dialog  modal-dialog-centered">
                                    <div class="modal-content">
    
                                    <!-- Modal Header -->
                                    <div class="modal-header">
                                        <h4 class="modal-title">Status</h4>
                                        <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" style="background: none; border: none; font-size: 24px; font-weight: bold; line-height: 1; opacity: 0.7;"><span aria-hidden="true">&times;</span></button>
                                    </div>
    
                                    <!-- Modal body -->
                                            {{-- <form action="{{ route('orderstatusupdate',$ordersproduct[0]->id) }}" method="POST" enctype="multipart/form-data"> --}}
                                                {{-- {{ method_field('PUT') }} --}}
                                                {{-- {{ csrf_field() }} --}}
                                                <div class="modal-body">
                                                                <div class="container-fluid">
                                                                    <div class="row">
                                                                    
                                                                            <div class="col-md-3">Change Status	</div>
                                                                                    <div class="col-md-6">
                                                                                                <select class="form-control" name="status" id="can_status" required="">
                                                                                                        <option selected disabled>--Select--</option>
                                                                                                        <option value="Accept">Accept</option>
                                                                                                        <option value="Dispatch">Dispatch</option>
                                                                                                        <option value="Delivered">Delivered</option>
                                                                                                        <option value="Return">Return</option>
                                                                                                        <option value="Cancel">Cancel</option>
                                                                                                                                        
                                                                                                    </select>
                                                                                    </div>
                                                                                    
                                                                    </div>  
                                                                </div>
                                                </div>
    
                                                <!-- Modal footer -->
                                                <div class="modal-footer">
                                                    <button type="submit" class="btn btn-primary">SUBMIT</button>
                                                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            {{-- </form>	 --}}
                                            </div>
                                        
                                </div>
                                </div>
                                </div>
    
                            </div>
                            
                            
                        </div>
                    </div>



                </div>
            </div>
        </div>
    </div>
</div>
<!-- Container-fluid Ends-->

</div>



<div id="quickview_product" class="modal fade" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-lg">

    <!-- Modal content-->
    <div class="modal-content">
            <div class="modal-header">
                
                <h3 class="modal-title" id="product_title">HTML5 is a markup language</h3>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="modalproduct_info">
                
            </div>
       
      <div class="modal-footer">
        <button type="button" class="btn btn-default close" >Close</button>
      </div>
    </div>

  </div>
</div>


<script>
    var siteurl = "{{ url('/') }}";
function showproduct(id)
{
    $.ajax({

url: "{{ url('vendor/quickview_product') }}/"+id, 
type: "GET",
data: {
    "_token": "{{ csrf_token() }}"
   
},

dataType: "json",
success: function (data) {
    let productImages = [];
    productImages = JSON.parse(data.productdetails.product_detail_image);
    $('#product_title').html(data.product.product_name);
    if(data.productdetails.product_detail_image)
    {
        var image='/assets/images/products/detail/'+productImages[0];
    }
    else
    {
        var image='/assets/images/products/'+data.product.product_image;
    }
    var details=`<div class="row">
                    <div class="col-md-6 product_img">
                        <img src="`+siteurl+image+`" alt="Product" width="300" height="338" />
                    </div>
                    <div class="col-md-6 product_content">
                        <h4>Product Id: <span>`+data.productdetails.id+`</span></h4>
                        
                        <h4>Stock Quantity : `+data.productdetails.quantity+`</h4>
                         <h5>`+data.productdetails.attributename1+` : `+data.productdetails.attributevalue1+`</h5>
                         <h5>`+data.productdetails.attributename2+` : `+data.productdetails.attributevalue2+`</h5>
                         <h5>`+data.productdetails.attributename3+` : `+data.productdetails.attributevalue3+`</h5>
                         
                        <h4>Offer : `+data.product.offers+`</h4>
                        <h5>Collection : `+data.product.collection+`</h5>
                        <h4 > Selling Price : Rs.`+data.productdetails.selling_price+`</h4>
                         <h5 >Retails Price : Rs. `+data.productdetails.retail_price+`</h5>
                         <p> Description : `+data.product.description+`</p>
                        <div class="space-ten"></div>
                       
                    </div>
                </div>`;
                $('#modalproduct_info').html(details);
},
error: function (data) {
    console.log('Error:', data);
}
}); 
$('#quickview_product').modal('show');
}
$(".close").click(function(e) {
    $('#quickview_product').modal('hide');
});

    $(document).ready(function() {
    
    function setStatusValue(selectId, statusValue) {
        var $select = $('#' + selectId);
        if ($select.find('option[value="' + statusValue + '"]').length) {
            $select.val(statusValue);
        } else {
            $select.prop('selectedIndex', 0);
        }
    }

    $(".btnnew").click(function(e) {
    e.preventDefault();
    
    var btnnew = $(this).val();
    var currentStatus = ($(this).data('status') || '').toString();
    //alert(btnnew);
    // alert(btnaccess);
    setStatusValue('o_status', currentStatus || 'Pending');
    var newmodal = $('#New').modal('show');
    $('#New .btn-primary').off('click').on('click', function(e) {
    var sts = $('#o_status').val();   
//  alert(sts);
    var currentDate = new Date();
    var year = currentDate.getFullYear();
    var month = currentDate.getMonth() + 1; // Months are zero-based, so we add 1
    var day = currentDate.getDate();
    var day = currentDate.getDate();
    var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);


    $.ajax({

    url: "{{ url('vendor/orderstatusupdate') }}/"+btnnew, 
    type: "POST",
    data: {
        "_token": "{{ csrf_token() }}",
        "sts": sts, "formattedDate":formattedDate
        

    },

    dataType: "json",
    success: function (data) {
        alert(data);
        $('#New').modal('hide');
        location.reload();
        
    },
    error: function (data) {
        console.log('Error:', data);
    }
    });


    });
    });
    
    
    
    
    
    /*Accept*/

$(".btnaccess").click(function(e) {
    e.preventDefault();
    
    var btnaccess = $(this).val();
    var currentStatus = ($(this).data('status') || '').toString();
    
    // alert(btnaccess);
    setStatusValue('a_status', currentStatus || 'Accept');
    var newmodal = $('#accept').modal('show');
    $('#accept .btn-primary').off('click').on('click', function(e) {
    var sts = $('#a_status').val();   
// alert(sts);
    var currentDate = new Date();
    var year = currentDate.getFullYear();
    var month = currentDate.getMonth() + 1; // Months are zero-based, so we add 1
    var day = currentDate.getDate();
    var day = currentDate.getDate();
    var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);


    $.ajax({

    url: "{{ url('vendor/orderstatusupdate') }}/"+btnaccess, 
    type: "POST",
    data: {
        "_token": "{{ csrf_token() }}",
        "sts": sts, "formattedDate":formattedDate

    },

    dataType: "json",
    success: function (data) {
        //alert(data);
        $('#accept').modal('hide');
        location.reload();
    },
    error: function (data) {
        console.log('Error:', data);
    }
    });


    });
    });

    //Dispatch
    $(".btndispatch").click(function(e) {
    e.preventDefault();
    
    var btndispatch = $(this).val();
    var currentStatus = ($(this).data('status') || '').toString();
    
    // alert(btnaccess);
    setStatusValue('d_status', currentStatus || 'Dispatch');
    $('#Dispatch').modal('show');
    $('#Dispatch .btn-primary').off('click').on('click', function(e) {
    var sts = $('#d_status').val();   
// alert(sts);
    var currentDate = new Date();
    var year = currentDate.getFullYear();
    var month = currentDate.getMonth() + 1; // Months are zero-based, so we add 1
    var day = currentDate.getDate();
    var day = currentDate.getDate();
    var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);


    $.ajax({

    url: "{{ url('vendor/orderstatusupdate') }}/"+btndispatch, 
    type: "POST",
    data: {
        "_token": "{{ csrf_token() }}",
        "sts": sts,"formattedDate":formattedDate

    },

    dataType: "json",
    success: function (data) {
        // alert(data);
        $('#Dispatch').modal('hide');
        location.reload();
    },
    error: function (data) {
        console.log('Error:', data);
    }
    });


    });
    });

//diuspatchend
/*delivered start*/
$(".btndelivered").click(function(e) {
    e.preventDefault();
    
    var btndelivered = $(this).val();
    var currentStatus = ($(this).data('status') || '').toString();
    
    // alert(btnaccess);
    setStatusValue('deli_status', currentStatus || 'Delivered');
    $('#delivere').modal('show');
    $('#delivere .btn-primary').off('click').on('click', function(e) {
    var sts = $('#deli_status').val();   
// alert(sts);


    $.ajax({

    url: "{{ url('vendor/orderstatusupdate') }}/"+btndelivered, 
    type: "POST",
    data: {
        "_token": "{{ csrf_token() }}",
        "sts": sts

    },

    dataType: "json",
    success: function (data) {
        // alert(data);
        $('#delivere').modal('hide');
        location.reload();
    },
    error: function (data) {
        console.log('Error:', data);
    }
    });


    });
    });

/*delivered end*/
/*return start*/
$(".btnreturn").click(function(e) {
    e.preventDefault();
    
    var btnreturn = $(this).val();
    var currentStatus = ($(this).data('status') || '').toString();
    
    // alert(btnaccess);
    setStatusValue('return_status', currentStatus || 'Return');
    $('#return').modal('show');
    $('#return .btn-primary').off('click').on('click', function(e) {
    var sts = $('#return_status').val();   
// alert(sts);
            var currentDate = new Date();
            var year = currentDate.getFullYear();
            var month = currentDate.getMonth() + 1; // Months are zero-based, so we add 1
            var day = currentDate.getDate();
            var day = currentDate.getDate();
            var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);
            

    $.ajax({

    url: "{{ url('vendor/orderstatusupdate') }}/"+btnreturn, 
    type: "POST",
    data: {
        "_token": "{{ csrf_token() }}",
        "sts": sts,"formattedDate":formattedDate

    },

    dataType: "json",
    success: function (data) {
        // alert(data);
        $('#return').modal('hide');
        location.reload();
    },
    error: function (data) {
        console.log('Error:', data);
    }
    });


    });
    });

/*return end*/


    /*cancel start*/
    $(".btncancel").click(function(e) {
    e.preventDefault();
    
    var btncancel = $(this).val();
    var currentStatus = ($(this).data('status') || '').toString();
    
    // alert(btnaccess);
    setStatusValue('can_status', currentStatus || 'Cancel');
    $('#can').modal('show');
    $('#can .btn-primary').off('click').on('click', function(e) {
    var sts = $('#can_status').val();   
// alert(sts);
            var currentDate = new Date();
            var year = currentDate.getFullYear();
            var month = currentDate.getMonth() + 1; // Months are zero-based, so we add 1
            var day = currentDate.getDate();
            var day = currentDate.getDate();
            var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);
            

    $.ajax({

    url: "{{ url('vendor/orderstatusupdate') }}/"+btncancel, 
    type: "POST",
    data: {
        "_token": "{{ csrf_token() }}",
        "sts": sts,"formattedDate":formattedDate

    },

    dataType: "json",
    success: function (data) {
        // alert(data);
        $('#can').modal('hide');
        location.reload();
    },
    error: function (data) {
        console.log('Error:', data);
    }
    });


    });
    });

/*cancel end*/
});
</script>

<script>
    var chk = document.querySelectorAll("input[type=checkbox]");

function checkall(checkbox)
{
    if(checkbox.checked==true)
        {
            chk.forEach(function(checkbox){
                checkbox.checked == true;
            });
        }
        else{

            chk.forEach(function(checkbox){
                checkbox.checked == false;
            });
        }

}
    //   alert(chk);

//     function testChecked() {
//   let arr = $("#testdiv").data("town").split(",");

//   for (let i = 0; i < arr.length; i++) {
//     if (!$("input[value=" + arr[i] + "]").is(":checked")) return false;
//   }

//   return true;
// }

// console.log(testChecked());
</script>



<script type="text/javascript">
$(document).ready(function () {

    $('#master').on('click', function(e) {
        $("#new .sub_chk, #new .sub_check, .sub_chk").prop('checked', $(this).is(':checked'));  
    });

    $('.accept').on('click', function(e) {
        var allVals = [];  
        $("#new .sub_chk:checked, #new .sub_check:checked, .sub_chk:checked").each(function() {  
            allVals.push($(this).attr('data-id'));
        });  
        if(allVals.length <= 0)  
        {  
            Swal.fire({
                icon: 'info',
                title: 'Notification',
                text: 'Please select row.'
            });
            return;
        }  else {  
            var currentDate = new Date();
            var year = currentDate.getFullYear();
            var month = currentDate.getMonth() + 1;
            var day = currentDate.getDate();
            var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);
            
            Swal.fire({
                title: 'Confirm Accept',
                text: 'Are you sure you want to accept the selected order(s)?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Accept'
            }).then((result) => {
                if (result.isConfirmed) {
                    var join_selected_values = allVals.join(","); 
                    $.ajax({
                        url: "{{ route('vendor.orderbulkstatusupdate') }}", 
                        type: "POST",
                        data: {
                            "_token": "{{ csrf_token() }}",
                            "ids": join_selected_values,
                            "sts": "Accept",
                            "formattedDate": formattedDate
                        },
                        dataType: "json",
                        success: function (data) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated!',
                                text: 'Orders accepted successfully.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            setTimeout(function() {
                                location.reload();
                            }, 1000);
                        },
                        error: function (data) {
                            console.log('Error:', data);
                            Swal.fire('Error', 'Could not update orders.', 'error');
                        }
                    });
                }
            });
        }  
    });
    
});
</script>



<script type="text/javascript">
$(document).ready(function () {
    $('#dismaster').on('click', function(e) {
        $("#general .sub_chk, #general .sub_check").prop('checked', $(this).is(':checked'));  
    });

    $('.dispatch').on('click', function(e) {
        var allVals = [];  
        $("#general .sub_chk:checked, #general .sub_check:checked, .sub_check:checked, .sub_chk:checked").each(function() {  
            allVals.push($(this).attr('data-id'));
        });  
        if(allVals.length <= 0) {  
            Swal.fire({
                icon: 'info',
                title: 'Notification',
                text: 'Please select row.'
            });
            return;
        }
        if(allVals.length > 1) {
            Swal.fire({
                icon: 'warning',
                title: 'One Order at a Time',
                text: 'Please select only one order at a time to dispatch.'
            });
            return;
        }

        var currentDate = new Date();
        var year = currentDate.getFullYear();
        var month = currentDate.getMonth() + 1;
        var day = currentDate.getDate();
        var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);
        
        Swal.fire({
            title: 'Confirm Dispatch',
            html:
                '<p class="mb-2" style="font-size:14px;">Upload packed product / parcel image for the selected <strong>' + allVals.length + '</strong> order(s):</p>' +
                '<input type="file" id="dispatchParcelImage" accept="image/*" class="form-control mb-2">' +
                '<img id="dispatchParcelPreview" src="" style="display:none;max-width:160px;max-height:140px;margin:8px auto 0;border-radius:6px;border:1px solid #ddd;object-fit:cover;">',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, Dispatch',
            didOpen: function() {
                $('#dispatchParcelImage').on('change', function() {
                    var file = this.files && this.files[0];
                    if (file) {
                        var reader = new FileReader();
                        reader.onload = function(ev) {
                            $('#dispatchParcelPreview').attr('src', ev.target.result).show();
                        };
                        reader.readAsDataURL(file);
                    } else {
                        $('#dispatchParcelPreview').hide();
                    }
                });
            },
            preConfirm: function() {
                var input = document.getElementById('dispatchParcelImage');
                if (!input || !input.files || !input.files[0]) {
                    Swal.showValidationMessage('Please upload the product/parcel image before dispatching.');
                    return false;
                }
                return input.files[0];
            }
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                var join_selected_values = allVals.join(",");
                var formData = new FormData();
                formData.append('_token', "{{ csrf_token() }}");
                formData.append('ids', join_selected_values);
                formData.append('sts', 'Dispatch');
                formData.append('formattedDate', formattedDate);
                formData.append('dispatch_image', result.value);

                $.ajax({
                    url: "{{ route('vendor.orderbulkstatusupdate') }}",
                    type: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: "json",
                    success: function (data) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: 'Orders status changed to Dispatch.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Could not update orders.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });
});
</script>



<script type="text/javascript">
$(document).ready(function () {
    $('#delmaster').on('click', function(e) {
        $("#dispatch .sub_chk, #dispatch .sub_check").prop('checked', $(this).is(':checked'));  
    });

    $('.delivered').on('click', function(e) {
        var allVals = [];  
        $("#dispatch .sub_chk:checked, #dispatch .sub_check:checked").each(function() {  
            allVals.push($(this).attr('data-id'));
        });  
        if(allVals.length <= 0) {  
            Swal.fire({
                icon: 'info',
                title: 'Notification',
                text: 'Please select row.'
            });
            return;
        }
        if(allVals.length > 1) {
            Swal.fire({
                icon: 'warning',
                title: 'One Order at a Time',
                text: 'Please select only one order at a time to dispatch.'
            });
            return;
        }

        var currentDate = new Date();
        var year = currentDate.getFullYear();
        var month = currentDate.getMonth() + 1;
        var day = currentDate.getDate();
        var formattedDate = year + '-' + (month < 10 ? '0' + month : month) + '-' + (day < 10 ? '0' + day : day);
        
        Swal.fire({
            title: 'Confirm Delivery',
            text: 'Are you sure you want to mark the selected ' + allVals.length + ' order(s) as Delivered?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, Delivered'
        }).then((result) => {
            if (result.isConfirmed) {
                var join_selected_values = allVals.join(","); 
                $.ajax({
                    url: "{{ route('vendor.orderbulkstatusupdate') }}", 
                    type: "POST",
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "ids": join_selected_values,
                        "sts": "Delivered",
                        "formattedDate": formattedDate
                    },
                    dataType: "json",
                    success: function (data) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: 'Orders marked as Delivered.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    },
                    error: function (data) {
                        console.log('Error:', data);
                        Swal.fire('Error', 'Could not update orders.', 'error');
                    }
                });
            }
        });
    });
});
</script>

<!-- View Details Modal -->
<div class="modal fade" id="viewDetailsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Product Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="background: none; border: none; font-size: 24px; font-weight: bold; line-height: 1; opacity: 0.7; color: #000;"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <img id="modal-product-image" src="" alt="Product Image" style="max-height: 100px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                </div>
                <table class="table table-bordered table-striped mt-3">
                    <tbody>
                        <tr>
                            <th width="40%">Product ID</th>
                            <td id="modal-product-id" class="fw-bold"></td>
                        </tr>
                        <tr>
                            <th>Name</th>
                            <td id="modal-product-name"></td>
                        </tr>
                        <tr>
                            <th>Size</th>
                            <td id="modal-product-size"></td>
                        </tr>
                        <tr>
                            <th>Price</th>
                            <td id="modal-product-price" class="text-success fw-bold"></td>
                        </tr>
                        <tr>
                            <th>Quantity</th>
                            <td id="modal-product-qty"></td>
                        </tr>
                        <tr>
                            <th>Total Price</th>
                            <td id="modal-product-total" class="text-danger fw-bold"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    .swal2-popup {
        font-size: 1.6rem !important;
    }
</style>
<script>
    $(document).ready(function() {
        // Handle view details modal data population using event delegation
        $(document).on('click', '.view-product-details', function() {
            $('#modal-product-id').text($(this).data('id'));
            $('#modal-product-name').text($(this).data('name'));
            $('#modal-product-size').text($(this).data('size') || 'N/A');
            $('#modal-product-price').text('₹' + $(this).data('price'));
            $('#modal-product-qty').text($(this).data('qty'));
            $('#modal-product-total').text('₹' + $(this).data('total'));
            $('#modal-product-image').attr('src', $(this).data('image'));
        });
    });
</script>

@endsection
