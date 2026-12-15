<?php

namespace App\Http\Controllers\vendor;
use App\Http\Controllers\Controller;
use App\Models\order\Orders;
use App\Models\order\ordersproduct;
use GrahamCampbell\ResultType\Success;
use App\Models\Products\Products;
use App\Models\Products\ProductsDetails;
use Illuminate\Http\Request;
use App\Models\Ecom_Orders;
use App\Models\Ecom_Order_product;
use App\Models\Ecom_Customer_info;
use App\Models\vendor\vendorcreate;
// use Illuminate\Support\Facades\DB;
use DB;
use session;
class SalesController extends Controller
{
    private function syncOrderInfoStatus(string $orderId, ?string $fallbackStatus = null): void
    {
        $products = DB::table('ecom_order_product')->where('order_id', $orderId)->get();
        $targetStatus = 'Pending';

        if ($products->isNotEmpty()) {
            $statuses = $products->pluck('order_status')->map(fn($s) => strtolower(trim((string)$s)))->values();

            if ($statuses->every(fn($s) => in_array($s, ['cancel', 'cancelled', 'return', 'returned'], true))) {
                $targetStatus = 'Cancel';
            } elseif ($statuses->every(fn($s) => in_array($s, ['delivered', 'delivery'], true))) {
                $targetStatus = 'Delivered';
            } elseif ($statuses->contains(fn($s) => in_array($s, ['dispatch', 'dispatched', 'shipped'], true))) {
                $targetStatus = 'Dispatch';
            } elseif ($statuses->contains(fn($s) => in_array($s, ['accept', 'accepted'], true))) {
                $targetStatus = 'Accept';
            } else {
                $targetStatus = 'Pending';
            }
        } elseif ($fallbackStatus) {
            $targetStatus = $fallbackStatus;
        }

        $existingOrder = DB::table('ecom_order_info')->where('order_id', $orderId)->first();
        $updateData = ['order_status' => $targetStatus, 'updated_at' => now()];

        $targetLower = strtolower($targetStatus);
        if (in_array($targetLower, ['accept', 'accepted'], true)) {
            if (!$existingOrder || empty($existingOrder->confirmed_date)) {
                $updateData['confirmed_date'] = now();
            }
        } elseif (in_array($targetLower, ['dispatch', 'dispatched', 'shipped'], true)) {
            if (!$existingOrder || empty($existingOrder->confirmed_date)) {
                $updateData['confirmed_date'] = now();
            }
            if (!$existingOrder || empty($existingOrder->shipped_date)) {
                $updateData['shipped_date'] = now();
            }
        } elseif (in_array($targetLower, ['delivered', 'delivery'], true)) {
            if (!$existingOrder || empty($existingOrder->confirmed_date)) {
                $updateData['confirmed_date'] = now();
            }
            if (!$existingOrder || empty($existingOrder->shipped_date)) {
                $updateData['shipped_date'] = now();
            }
            if (!$existingOrder || empty($existingOrder->delivery_date)) {
                $updateData['delivery_date'] = now();
            }
        }

        DB::table('ecom_order_info')->where('order_id', $orderId)->update($updateData);

        $ecomOrderUpdate = [];
        if (isset($updateData['confirmed_date'])) {
            $ecomOrderUpdate['confirmed_date'] = $updateData['confirmed_date'];
        }
        if (isset($updateData['shipped_date'])) {
            $ecomOrderUpdate['shipped_date'] = $updateData['shipped_date'];
        }
        if (!empty($ecomOrderUpdate)) {
            DB::table('ecom_order')->where('order_id', $orderId)->update($ecomOrderUpdate);
        }
    }

    private function updateNewOrderStatusesByInvoiceIds(array $invoiceIds): void
    {
        $invoiceIds = array_values(array_unique(array_filter($invoiceIds)));
        if (empty($invoiceIds)) {
            return;
        }

        $orders = DB::table('ecom_order')
            ->where(function ($query) use ($invoiceIds) {
                foreach ($invoiceIds as $invoiceId) {
                    $query->orWhereRaw('FIND_IN_SET(?, invoice_ids)', [$invoiceId]);
                }
            })
            ->get();

        foreach ($orders as $order) {
            $orderInvoiceIds = collect(explode(',', (string) ($order->invoice_ids ?? '')))
                ->map(fn($val) => trim($val))
                ->filter()
                ->values()
                ->all();

            if (empty($orderInvoiceIds)) {
                continue;
            }

            $statuses = DB::table('ecom_invoice')
                ->whereIn('invoice_id', $orderInvoiceIds)
                ->pluck('status')
                ->map(fn($s) => strtolower((string) $s))
                ->values();

            if ($statuses->isEmpty()) {
                continue;
            }

            $targetStatus = null;
            if ($statuses->every(fn($s) => in_array($s, ['cancel', 'return'], true))) {
                $targetStatus = 'Closed';
            } elseif ($statuses->contains('pending')) {
                $targetStatus = 'Pending';
            } elseif ($statuses->contains(fn($s) => in_array($s, ['accept', 'accepted'], true))) {
                $targetStatus = 'Accept';
            } elseif ($statuses->contains(fn($s) => in_array($s, ['dispatch', 'dispatched'], true))) {
                $targetStatus = 'Dispatch';
            } elseif ($statuses->every(fn($s) => in_array($s, ['delivery', 'delivered'], true))) {
                $targetStatus = 'Delivered';
            }

            if ($targetStatus) {
                DB::table('ecom_order')->where('id', $order->id)->update(['status' => $targetStatus, 'updated_at' => now()]);
                $this->syncOrderInfoStatus($order->order_id, $targetStatus);
            }
        }
    }

    private function vendorOrderProductsQuery($vendor_id)
    {
        return Ecom_Order_product::select(
                'ecom_order_product.*',
                'ecom_order_info.order_date',
                'ecom_order_info.payment_type',
                'ecom_order_info.payment_status'
            )
            ->join('ecom_order_info', 'ecom_order_product.order_id', '=', 'ecom_order_info.order_id')
            ->join('products_details', 'products_details.id', '=', 'ecom_order_product.product_id')
            ->join('products', 'products.product_id', '=', 'products_details.products_id')
            ->where('products.logintype', '=', 'Vendor')
            ->where('products.created_by', '=', $vendor_id)
            ->whereColumn('ecom_order_product.created_at', '>=', 'products.created_at')
            ->orderBy('ecom_order_product.id', 'desc');
    }

    private function vendorOwnedOrderProductQuery($vendor_id, $orderProductId)
    {
        return Ecom_Order_product::select('ecom_order_product.*')
            ->join('products_details', 'products_details.id', '=', 'ecom_order_product.product_id')
            ->join('products', 'products.product_id', '=', 'products_details.products_id')
            ->where('products.logintype', '=', 'Vendor')
            ->where('products.created_by', '=', $vendor_id)
            ->where('ecom_order_product.id', '=', $orderProductId)
            ->whereColumn('ecom_order_product.created_at', '>=', 'products.created_at');
    }

    public function order()
    {
        
        $vendor_id = session()->get('login_id');
        $orders = Ecom_Orders::
              join('ecom_order_product','ecom_order_product.order_id','=','ecom_order_info.order_id')
               ->join('products_details', 'products_details.id', '=', 'ecom_order_product.product_id')
              ->join('products', 'products.product_id', '=', 'products_details.products_id')
              ->where('products.logintype', '=', 'Vendor')
	         ->where('products.created_by', '=', $vendor_id)
             ->whereColumn('ecom_order_product.created_at', '>=', 'products.created_at')
           ->get();
         
           
        
        $ordersproduct = $this->vendorOrderProductsQuery($vendor_id)
            ->where('ecom_order_product.order_status', '=', 'Pending')
            ->get();
            //   dd($ordersproduct);
        $product = Products::get();
	
      $new = Ecom_Orders::
                //   join('ecom_order_product',"ecom_order_product.order_id","=","ecom_order_info.order_id")
      
                  join('ecom_order_product','ecom_order_product.order_id','=','ecom_order_info.order_id')
                 ->join('products_details', 'products_details.products_id', '=', 'ecom_order_product.product_id')
                 ->join('products', 'products.product_id', '=', 'products_details.products_id')
                 ->where('ecom_order_product.order_status', '=', 'Pending')->count();
       
        // $accept = Ecom_Orders::join('ecom_order_product',"ecom_order_product.order_id","=","ecom_order_info.order_id")
        // ->where('ecom_order_product.order_status', '=', 'Accept')->count();
        // $dispatch = Ecom_Orders::join('ecom_order_product',"ecom_order_product.order_id","=","ecom_order_info.order_id")
        // ->where('ecom_order_product.order_status', '=', 'Dispatch')->count();

        // $delivered = Ecom_Orders::join('ecom_order_product',"ecom_order_product.order_id","=","ecom_order_info.order_id")
        // ->where('ecom_order_product.order_status', '=', 'Delivered')->count();
        // $Return = Ecom_Orders::join('ecom_order_product',"ecom_order_product.order_id","=","ecom_order_info.order_id")
        // ->where('ecom_order_product.order_status', '=', 'Return')->count();
        // $cancel = Ecom_Orders::join('ecom_order_product',"ecom_order_product.order_id","=","ecom_order_info.order_id")
        // ->where('ecom_order_product.order_status', '=', 'Cancel')->count();
         // dd($vendor_id);

    //     $ordersproduct =  DB::table('orders')
    //     ->select('ecom_order_product.id','ecom_order_product.order_id','ecom_order_product.product_id','ecom_order_product.product_name','ecom_order_product.product_image','ecom_order_product.product_gstin','ecom_order_product.product_size','ecom_order_product.product_quantity','ecom_order_product.product_price','ecom_order_product.total_price','ecom_order_product.order_status','ecom_order_info.order_date','ecom_order_info.payment_status')
    //               ->join('ecom_order_product','ecom_order_product.order_id','=','ecom_order_info.order_id')
    //               ->join('products_details', 'products_details.products_id', '=', 'ecom_order_product.product_id')
    //               ->join('products', 'products.product_id', '=', 'products_details.products_id')
    //               ->where('ecom_order_product.order_status', '=', 'New')
    //               ->where('products.logintype', '=', 'Vendor')
				//  ->where('products.created_by', '=', $vendor_id)
    //               ->get();
                   
    //               dd($ordersproduct);
                   
        //   $ordersproductaccept = DB::table('orders')
        // ->select('ecom_order_product.id','ecom_order_product.order_id','ecom_order_product.product_id','ecom_order_product.product_name','ecom_order_product.product_image','ecom_order_product.product_gstin','ecom_order_product.product_size','ecom_order_product.product_quantity','ecom_order_product.product_price','ecom_order_product.total_price','ecom_order_product.order_status','ecom_order_info.order_date','ecom_order_info.payment_status')
        //           ->join('ecom_order_product','ecom_order_product.order_id','=','ecom_order_info.order_id')
        //           ->join('products_details', 'products_details.products_id', '=', 'ecom_order_product.product_id')
        //           ->join('products', 'products.product_id', '=', 'products_details.products_id')
        //           ->where('ecom_order_product.order_status', '=', 'Accept')
        //           ->where('products.logintype', '=', 'Vendor')
				    //->where('products.created_by', '=', $vendor_id)
        //           ->get
                  
                   $ordersproductaccept = $this->vendorOrderProductsQuery($vendor_id)
                       ->where('ecom_order_product.order_status', '=', 'Accept')
                       ->get();
                         
                 //  dd($ordersproductaccept);
                   
          
                   $ordersproductdispatch = $this->vendorOrderProductsQuery($vendor_id)
                       ->where('ecom_order_product.order_status', '=', 'Dispatch')
                       ->get();
                   
          $ordersproductdelivered = $this->vendorOrderProductsQuery($vendor_id)
              ->where('ecom_order_product.order_status', '=', 'Delivered')
              ->get();
                   
                   
                   
                //   dd($ordersproductdelivered);
                   
                   
          $ordersproductreturn = $this->vendorOrderProductsQuery($vendor_id)
              ->where('ecom_order_product.order_status', '=', 'Return')
              ->get();
                   
          $ordersproductcancel = $this->vendorOrderProductsQuery($vendor_id)
              ->where('ecom_order_product.order_status', '=', 'Cancel')
              ->get();



            /*product*/
             $new_product_count = $this->vendorOrderProductsQuery($vendor_id)
                 ->where('ecom_order_product.order_status', '=', 'Pending')
                 ->count();
                          
                          
             $acc_product_count = $this->vendorOrderProductsQuery($vendor_id)
                 ->where('ecom_order_product.order_status', '=', 'Accept')
                 ->count();
                          
                          
             $dis_product_count = $this->vendorOrderProductsQuery($vendor_id)
                 ->where('ecom_order_product.order_status', '=', 'Dispatch')
                 ->count();
                          
                          
             $del_product_count = $this->vendorOrderProductsQuery($vendor_id)
                 ->where('ecom_order_product.order_status', '=', 'Delivered')
                 ->count();
                        
                        
             $ret_product_count = $this->vendorOrderProductsQuery($vendor_id)
                 ->where('ecom_order_product.order_status', '=', 'Return')
                 ->count();
                          
                          
             $can_product_count = $this->vendorOrderProductsQuery($vendor_id)
                 ->where('ecom_order_product.order_status', '=', 'Cancel')
                 ->count();
                    
            /*end*/


        return view('layout.vendor.sales.order-list')
        ->with(
            [
                // "orders" => $orders,
                // "ordersproduct" =>$ordersproduct
                
                "new_product_count" => $new_product_count,
                "acc_product_count" => $acc_product_count,
                "dis_product_count" => $dis_product_count,
                "del_product_count" => $del_product_count,
                "ret_product_count" => $ret_product_count,
                "can_product_count" => $can_product_count,


                "ordersproduct" =>$ordersproduct,
                "ordersproductaccept" =>$ordersproductaccept,
                "ordersproductdispatch" =>$ordersproductdispatch,
                "ordersproductdelivered" =>$ordersproductdelivered,
                "ordersproductreturn" =>$ordersproductreturn,
                "ordersproductcancel" =>$ordersproductcancel
                
            ]
        );

    }
    
    public function print_invoice(Request $request, $id)
    {
        
        $vendor_id = session()->get('login_id');
        $orderdetails = $this->vendorOwnedOrderProductQuery($vendor_id, $id)
            ->select('ecom_order_product.*')
            ->first();
        if (!$orderdetails) {
            abort(403, 'Unauthorized order access.');
        }
        //dd($orderdetails);
        $order = Ecom_Orders::where('order_id',$orderdetails->order_id)->first();
        $product = ProductsDetails::where('id',$orderdetails->product_id)->first();
        $vendorcreate = vendorcreate::where('id',$vendor_id)->first();
        // return view('layout.admin.sales.order-list');
        
        return view('layout.vendor.sales.print_invoice')
        ->with(
            [
                "order" =>$order,
                "order_product"=>$orderdetails,
                "vendorinfo"=>$vendorcreate,
                "product"=>$product,
        ]);
    
    }
    public function quickview_product(Request $request, $id)
    {
        
        $vendor_id = session()->get('login_id');
        $productdetails = ProductsDetails::join('products', 'products.product_id', '=', 'products_details.products_id')
            ->where('products.logintype', '=', 'Vendor')
            ->where('products.created_by', '=', $vendor_id)
            ->where('products_details.id', '=', $id)
            ->select('products_details.*')
            ->first();
        if (!$productdetails) {
            return response()->json([
                'status' => 'Failed',
                'message' => 'Unauthorized product access.',
            ], 403);
        }
        $product = Products::where('id',$productdetails->products_id)->first();
      
        
        return response()->json([
            'status'=>'Success',
            'productdetails'=>$productdetails,
            'product'=>$product,
        ]);
    
    }
    public function orderstatusupdate(Request $request, $id)
    {
        // echo 'test';
       $status = $request->sts;
       $vendor_id = session()->get('login_id');
       $allowedStatuses = ['Pending', 'Accept', 'Dispatch', 'Delivered', 'Return', 'Cancel'];
       if (!in_array($status, $allowedStatuses, true)) {
            return response()->json([
                'Success' => 'Failed',
                'message' => 'Invalid order status.',
            ], 422);
       }
        // echo $status;
        // echo $id;
        // exit;
        // $status = $request->input('status');
       $orderProduct = $this->vendorOwnedOrderProductQuery($vendor_id, $id)->first();
        if (!$orderProduct) {
            return response()->json([
                'Success' => 'Failed',
                'message' => 'Unauthorized order access.',
            ], 403);
        }

          $dd = Ecom_Order_product::where('id', $orderProduct->id)->update(['order_status' => $status]);
          $this->syncOrderInfoStatus($orderProduct->order_id, $status);
    
        $detailId = (int) ($orderProduct->product_id ?? 0);
        if ($detailId > 0) {
              $invoiceUpdate = ['status' => $status, 'updated_at' => now()];
              if (in_array($status, ['Delivered', 'delivery', 'delivered'], true)) {
                  $invoiceUpdate['delivered_at'] = now();
              } else {
                  $invoiceUpdate['delivered_at'] = null;
              }
              DB::table('ecom_invoice')
                  ->where('vendor_id', $vendor_id)
                  ->whereRaw('FIND_IN_SET(?, product_detail_ids)', [$detailId])
                  ->update($invoiceUpdate);

            $invoiceIds = DB::table('ecom_invoice')
                ->where('vendor_id', $vendor_id)
                ->whereRaw('FIND_IN_SET(?, product_detail_ids)', [$detailId])
                ->pluck('invoice_id')
                ->toArray();

            $this->updateNewOrderStatusesByInvoiceIds($invoiceIds);
        }

        // return view('layout.admin.sales.order-list');
        
        return response()->json([
            'Success'=>'Success'
             //$zone_data
        ]);
    
    }
    public function orderbulkstatusupdate(Request $request)
    {
        //   echo 'test';   
          $sts = $request->sts;
          $vendor_id = session()->get('login_id');
          $allowedStatuses = ['Pending', 'Accept', 'Dispatch', 'Delivered', 'Return', 'Cancel'];
          if (!in_array($sts, $allowedStatuses, true)) {
              return response()->json(['success' => "Invalid status."], 422);
          }

          $dispatchImageName = null;
          if ($sts === 'Dispatch') {
              if (!$request->hasFile('dispatch_image') || !$request->file('dispatch_image')->isValid()) {
                  return response()->json(['message' => 'Please upload the product/parcel image before dispatching.'], 422);
              }
              $file = $request->file('dispatch_image');
              $destDir = public_path('assets/images/orders/dispatch');
              if (!is_dir($destDir)) {
                  @mkdir($destDir, 0755, true);
              }
              $dispatchImageName = 'dispatch_' . time() . '_' . uniqid() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
              $file->move($destDir, $dispatchImageName);
          }
           // dd($sts);
              $ids = $request->ids;
              $id = array_values(array_filter(explode(",", (string) $ids)));
              if ($sts === 'Dispatch' && count($id) > 1) {
                  return response()->json(['message' => 'Only one order can be dispatched at a time.'], 422);
              }
             // print_r( $id );
        //   $sts = $request->sts;
        $invoiceIds = [];
        $affectedOrderIds = [];
        foreach($id as $idr)
        {
            $orderProduct = $this->vendorOwnedOrderProductQuery($vendor_id, $idr)->first();
            if (!$orderProduct) {
                continue;
            }

            $updateData = ['order_status' => $sts];
            if ($dispatchImageName !== null) {
                $updateData['dispatch_image'] = $dispatchImageName;
            }
            Ecom_Order_product::where('id', $orderProduct->id)->update($updateData);
            $affectedOrderIds[] = $orderProduct->order_id;
            $detailId = (int) ($orderProduct->product_id ?? 0);
            if ($detailId > 0) {
                  $invoiceUpdate = ['status' => $sts, 'updated_at' => now()];
                  if (in_array($sts, ['Delivered', 'delivery', 'delivered'], true)) {
                      $invoiceUpdate['delivered_at'] = now();
                  } else {
                      $invoiceUpdate['delivered_at'] = null;
                  }
                  DB::table('ecom_invoice')
                      ->where('vendor_id', $vendor_id)
                      ->whereRaw('FIND_IN_SET(?, product_detail_ids)', [$detailId])
                      ->update($invoiceUpdate);

                $matched = DB::table('ecom_invoice')
                    ->where('vendor_id', $vendor_id)
                    ->whereRaw('FIND_IN_SET(?, product_detail_ids)', [$detailId])
                    ->pluck('invoice_id')
                    ->toArray();
                $invoiceIds = array_merge($invoiceIds, $matched);
            }
        //   DB::table("ordersproduct")->whereIn('id',$idr)->update(['order_status'=>$sts]);
        }

        $affectedOrderIds = array_values(array_unique(array_filter($affectedOrderIds)));
        foreach ($affectedOrderIds as $ordId) {
            $this->syncOrderInfoStatus($ordId, $sts);
        }

        $this->updateNewOrderStatusesByInvoiceIds($invoiceIds);
        
          return response()->json(['success'=>"Products Updated successfully."]);

    }


    public function downloadParcelSlip($id)
    {
        $vendorId = session()->get('login_id');
        $order = DB::table('ecom_order_product as op')
            ->join('ecom_order_info as oi', 'oi.order_id', '=', 'op.order_id')
            ->leftJoin('products as p', 'p.id', '=', 'op.product_id')
            ->where('op.id', $id)
            ->when($vendorId, function ($q) use ($vendorId) {
                $q->where('p.created_by', $vendorId);
            })
            ->select(
                'op.*',
                'p.vendor_id as product_vendor_id',
                'oi.order_date',
                'oi.payment_type',
                'oi.customer_firstname',
                'oi.customer_lastname',
                'oi.customer_address',
                'oi.customer_city',
                'oi.customer_state',
                'oi.customer_pincode',
                'oi.customer_mobileno'
            )
            ->first();

        if (!$order) {
            return redirect()->back()->with('error', 'Order not found.');
        }

        $vendor = DB::table('vendor_details')->where('id', $order->product_vendor_id ?: $vendorId)->first();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('layout.vendor.sales.parcel-slip', compact('order', 'vendor'))
            ->setPaper([0, 0, 288, 432], 'portrait');

        return $pdf->download('parcel-slip-' . $order->order_id . '.pdf');
    }

    public function transaction()
    {
        return view('layout.vendor.sales.order-transaction');
    }

    public function returns()
    {
        $vendorId = session()->get('login_id');
        $returns = DB::table('ecom_return_requests')
            ->join('ecom_invoice', DB::raw('ecom_invoice.invoice_id COLLATE utf8mb4_unicode_ci'), '=', DB::raw('ecom_return_requests.invoice_id COLLATE utf8mb4_unicode_ci'))
            ->leftJoin('ecom_customer_info', DB::raw('ecom_customer_info.customer_id COLLATE utf8mb4_unicode_ci'), '=', DB::raw('ecom_return_requests.customer_id COLLATE utf8mb4_unicode_ci'))
            ->where('ecom_invoice.vendor_id', $vendorId)
            ->select(
                'ecom_return_requests.*',
                'ecom_customer_info.customer_firstname',
                'ecom_customer_info.customer_lastname',
                'ecom_customer_info.customer_mobileno',
                'ecom_customer_info.customer_email',
                'ecom_invoice.product_detail_ids',
                'ecom_invoice.line_qty',
                'ecom_invoice.total_amount'
            )
            ->orderBy('ecom_return_requests.id', 'desc')
            ->get();

        foreach ($returns as $item) {
            $detailIds = collect(explode(',', (string) ($item->product_detail_ids ?? '')))
                ->map(fn($val) => (int) trim($val))
                ->filter()
                ->values();

            $item->products = $detailIds->isNotEmpty()
                ? DB::table('products_details')
                    ->join('products', 'products.product_id', '=', 'products_details.products_id')
                    ->whereIn('products_details.id', $detailIds->all())
                    ->select('products.product_name', 'products.product_image')
                    ->get()
                : collect();
        }

        return view('layout.vendor.sales.returns', compact('returns'));
    }

    public function updateReturnStatus(Request $request, $id)
    {
        $status = $request->input('status');
        $allowedStatuses = ['Pending', 'Approved', 'Rejected'];
        if (!in_array($status, $allowedStatuses, true)) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $vendorId = session()->get('login_id');
        $returnRequest = DB::table('ecom_return_requests')
            ->join('ecom_invoice', DB::raw('ecom_invoice.invoice_id COLLATE utf8mb4_unicode_ci'), '=', DB::raw('ecom_return_requests.invoice_id COLLATE utf8mb4_unicode_ci'))
            ->where('ecom_invoice.vendor_id', $vendorId)
            ->where('ecom_return_requests.id', $id)
            ->select('ecom_return_requests.*')
            ->first();

        if (!$returnRequest) {
            return redirect()->back()->with('error', 'Request not found or unauthorized.');
        }

        DB::table('ecom_return_requests')->where('id', $id)->update([
            'status' => $status,
            'updated_at' => now(),
        ]);

        if ($status === 'Rejected') {
            DB::table('ecom_invoice')
                ->where('invoice_id', $returnRequest->invoice_id)
                ->update([
                    'status' => 'Delivered',
                    'updated_at' => now(),
                ]);

            $invoice = DB::table('ecom_invoice')
                ->where('invoice_id', $returnRequest->invoice_id)
                ->first();

            if ($invoice) {
                $detailIds = collect(explode(',', (string) ($invoice->product_detail_ids ?? '')))
                    ->map(fn($val) => (int) trim($val))
                    ->filter()
                    ->values();

                $orderRow = DB::table('ecom_order')
                    ->whereRaw("FIND_IN_SET(?, invoice_ids)", [$returnRequest->invoice_id])
                    ->first();

                if ($orderRow && $detailIds->isNotEmpty()) {
                    DB::table('ecom_order_product')
                        ->where('order_id', $orderRow->order_id)
                        ->whereIn('product_id', $detailIds->all())
                        ->update(['order_status' => 'Delivered']);

                    DB::table('ecom_order_info')
                        ->where('order_id', $orderRow->order_id)
                        ->update(['order_status' => 'Delivered']);
                }
            }
        } elseif ($status === 'Approved') {
            $newInvoiceStatus = ($returnRequest->request_type === 'Replacement') ? 'Replacement' : 'Return';
            DB::table('ecom_invoice')
                ->where('invoice_id', $returnRequest->invoice_id)
                ->update([
                    'status' => $newInvoiceStatus,
                    'updated_at' => now(),
                ]);

            $invoice = DB::table('ecom_invoice')
                ->where('invoice_id', $returnRequest->invoice_id)
                ->first();

            if ($invoice) {
                $detailIds = collect(explode(',', (string) ($invoice->product_detail_ids ?? '')))
                    ->map(fn($val) => (int) trim($val))
                    ->filter()
                    ->values();

                $orderRow = DB::table('ecom_order')
                    ->whereRaw("FIND_IN_SET(?, invoice_ids)", [$returnRequest->invoice_id])
                    ->first();

                if ($orderRow && $detailIds->isNotEmpty()) {
                    DB::table('ecom_order_product')
                        ->where('order_id', $orderRow->order_id)
                        ->whereIn('product_id', $detailIds->all())
                        ->update(['order_status' => $newInvoiceStatus]);

                    DB::table('ecom_order_info')
                        ->where('order_id', $orderRow->order_id)
                        ->update(['order_status' => $newInvoiceStatus]);
                }
            }
        }

        return redirect()->back()->with('success', 'Return status updated to ' . $status);
    }
}
