<?php

namespace App\Http\Controllers\NewCode;

use App\Http\Controllers\Controller;
use App\Models\order\ordersproduct;
use App\Models\Banners\mainslider;
use App\Models\Category\CategoryMain;
use App\Models\Category\Category;
use App\Models\Category\CategorySub;
use App\Models\Master\Colors\ProductColor;
use App\Models\Products\Products;
use App\Models\Products\ProductsDetails;
use App\Models\Products\ProductSpecs;
use App\Models\Vendor;
use App\Models\Offer\Offer;
use Illuminate\Support\Str;
use App\Models\vendor\vendorcreate;
use Darryldecode\Cart\Facades\CartFacade as Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\City;
use App\Models\Rating;
use App\Models\ReviewVote;
use App\Models\ReviewImage;
use App\Models\Ecom_Customer_info;
use App\Models\Ecom_Customer_Shipping;
use App\Models\Order\Orders;
use App\Models\Ecom_Orders;
use App\Models\Ecom_Order_product;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use App\Models\PinCode\PinCode;
use App\Models\wishlist;
use App\Models\Banners\oxygen_adv;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use NumberFormatter;
use App\Mail\OrderMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Str;

class FrontendController extends Controller
{
    use \App\Traits\CartHelperTrait;

    /**
     * Resolve the correct offer image filename.
     * Falls back to offer type, handling Fixed Discount Percentage distinction.
     */
    private function resolveOfferImage($offerLogo, $offerType, $discountType = null)
    {
        if (!empty($offerLogo)) {
            return $offerLogo;
        }
        if (empty($offerType)) {
            return null;
        }
        if ($offerType == 'Fixed Discount' && $discountType == 'Percentage') {
            return 'Fixed Discount Percentage.png';
        }
        return $offerType . '.jpeg';
    }

    private function resolveCartKey(Request $request): array
    {
        $key = (string) ($request->cookie('oxy_cart_key') ?? '');
        if ($key !== '') {
            return [$key, null];
        }

        $key = (string) Str::uuid();
        $cookie = cookie('oxy_cart_key', $key, 60 * 24 * 30);

        return [$key, $cookie];
    }

    private function cartSession(Request $request): array
    {
        [$key, $cookie] = $this->resolveCartKey($request);
        $cart = Cart::session($key);
        $this->hydrateCartFromCookie($request, $cart);
        $this->pruneInactiveCartItems($cart);

        return [$cart, $cookie];
    }

    private function hydrateCartFromCookie(Request $request, $cart): void
    {
        if ($cart->getContent()->count() > 0) {
            return;
        }

        $payload = (string) ($request->cookie('oxy_cart_payload') ?? '');
        if ($payload === '') {
            return;
        }

        $items = json_decode($payload, true);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }

            $cart->add([
                'id' => $item['id'],
                'name' => $item['name'] ?? '',
                'price' => $item['price'] ?? 0,
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'attributes' => $item['attributes'] ?? [],
            ]);
        }
    }

    private function attachCartCookies($response, $cookie, $cart)
    {
        if ($cookie) {
            $response->withCookie($cookie);
        }

        $items = $cart->getContent()->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'price' => $item->price,
                'quantity' => $item->quantity,
                'attributes' => $item->attributes ? $item->attributes->toArray() : [],
            ];
        })->values()->toJson();

        return $response->withCookie(cookie('oxy_cart_payload', $items, 60 * 24 * 30));
    }

    private function pruneInactiveCartItems($cart): void
    {
        $items = $cart->getContent();
        if ($items->isEmpty()) {
            return;
        }

        $productIds = $items->pluck('id')->map(fn($id) => (int) $id)->unique()->values()->all();
        if (empty($productIds)) {
            return;
        }

        $activeIds = Products::from('products as p')
            ->join('vendor_details as v', 'v.id', '=', 'p.vendor_id')
            ->whereIn('p.id', $productIds)
            ->where('p.status', 1)
            ->where('v.status', 1)
            ->where(function ($q) {
                $q->whereNull('v.expired_date')
                  ->orWhereDate('v.expired_date', '>=', now()->toDateString());
            })
            ->pluck('p.id')
            ->map(fn($id) => (int) $id)
            ->all();

        $activeLookup = array_flip($activeIds);
        foreach ($productIds as $productId) {
            if (!isset($activeLookup[$productId])) {
                $cart->remove($productId);
            }
        }
    }


    public function customer_logout()
    {
        Session::forget('customer_id');
        return redirect('/home');
    }


    public function shops(Request $request)
    {
        $keyword = trim((string) ($request->input('keywords') ?? $request->input('vendor') ?? ''));
        $vendorcreate = vendorcreate::active();
        if ($keyword !== '') {
            $vendorcreate->where('shop_name', 'LIKE', '%' . $keyword . '%');
        }
        $vendorcreate = $vendorcreate->get();
        return view('frontend/vendor_doken_store_grid', compact('vendorcreate', 'keyword'));
    }

    public function ajaxVendorSearch(Request $request)
    {
        $term = trim((string) ($request->input('q') ?? $request->input('vendor') ?? ''));
        if (strlen($term) < 1) {
            return response()->json(['suggestions' => []]);
        }

        $vendors = vendorcreate::active()
            ->where('shop_name', 'LIKE', '%' . $term . '%')
            ->orderBy('shop_name', 'asc')
            ->limit(10)
            ->get(['id', 'slug', 'shop_name', 'profile_image']);

        $suggestions = $vendors->map(function ($vendor) {
            return [
                'value' => $vendor->shop_name,
                'type' => 'shop',
                'image' => !empty($vendor->profile_image) ? asset('assets/images/vendor/profile/' . $vendor->profile_image) : null,
                'url' => url('/shop/' . ($vendor->slug ?? $vendor->id)),
            ];
        })->values();

        return response()->json(['suggestions' => $suggestions]);
    }


    public function myAccount()
    {
        $customer_id = Session::get('customer_id');

        if ($customer_id) {
            $customer = Ecom_Customer_info::where('customer_id', $customer_id)->first();
            $shipping_address = Ecom_Customer_Shipping::where('customer_id', $customer_id)->get();

            $wishlist = wishlist::select('ecom_wishlist.*', 'pr.product_name', 'pr.slug', 'pr.product_image', 'pd.product_detail_image', 'pd.retail_price', 'pd.selling_price')
                ->leftJoin('products_details as pd', 'pd.id', '=', 'ecom_wishlist.ecom_product_id')
                ->leftJoin('products as pr', 'pd.products_id', '=', 'pr.product_id')
                ->where('ecom_wishlist.customer_id', '=', $customer_id)
                ->where('pr.status', 1)
                ->get();
            $wishCount = count($wishlist);

            $orderdata = $this->getCustomerOrderSummaries($customer_id);

            $walletTransactions = collect();
            $walletBalance = 0.0;
            $pendingCashback = 0.0;
            try {
                $this->syncCustomerWalletCashbacks($customer_id);

                $walletTransactions = DB::table('ecom_customer_wallet_transactions')
                    ->where('customer_id', $customer_id)
                    ->orderByDesc('id')
                    ->get();

                $walletBalance = (float) $walletTransactions->sum(function ($transaction) {
                    $amount = (float) ($transaction->amount ?? 0);
                    $type = strtolower((string) ($transaction->type ?? ''));
                    $status = strtolower((string) ($transaction->status ?? ''));
                    if (!in_array($status, ['credited', 'completed', 'success'], true)) {
                        return 0.0;
                    }
                    return in_array($type, ['cashback_credit', 'credit'], true) ? $amount : ($amount * -1);
                });

                $pendingCashback = (float) $walletTransactions->sum(function ($transaction) {
                    $amount = (float) ($transaction->amount ?? 0);
                    $type = strtolower((string) ($transaction->type ?? ''));
                    $status = strtolower((string) ($transaction->status ?? ''));
                    return (in_array($type, ['cashback_credit', 'credit'], true) && in_array($status, ['pending', 'processing'], true)) ? $amount : 0.0;
                });
            } catch (\Throwable $e) {
                \Log::warning('Error loading wallet in myAccount: ' . $e->getMessage());
            }

            return view('frontend/my_account', compact('customer', 'wishlist', 'wishCount', 'shipping_address', 'orderdata', 'walletBalance', 'pendingCashback', 'walletTransactions'));
        } else {

            return redirect('/home');
        }
    }

    /**
     * Sync and update cashback transaction statuses based on order delivery & return/replace completion.
     */
    public function syncCustomerWalletCashbacks($customerId): void
    {
        try {
            $transactions = DB::table('ecom_customer_wallet_transactions')
                ->where('customer_id', $customerId)
                ->where('type', 'cashback_credit')
                ->get();

            foreach ($transactions as $tx) {
                if (empty($tx->order_id)) {
                    continue;
                }

                $order = DB::table('ecom_order')
                    ->where('order_id', $tx->order_id)
                    ->where('customer_id', $customerId)
                    ->first();

                if (!$order) {
                    continue;
                }

                $orderStatus = strtolower(trim((string) ($order->order_status ?? 'pending')));

                // 1. If order was cancelled or returned
                if (in_array($orderStatus, ['cancel', 'canceled', 'cancelled', 'return', 'returned'], true)) {
                    if (strtolower((string) $tx->status) !== 'cancelled') {
                        DB::table('ecom_customer_wallet_transactions')
                            ->where('id', $tx->id)
                            ->update([
                                'status' => 'cancelled',
                                'remarks' => 'Cashback cancelled due to order cancellation/return',
                                'updated_at' => now(),
                            ]);
                    }
                    continue;
                }

                // 2. If order is NOT delivered yet
                $isDelivered = in_array($orderStatus, ['delivery', 'delivered'], true);
                if (!$isDelivered) {
                    if (strtolower((string) $tx->status) !== 'pending') {
                        DB::table('ecom_customer_wallet_transactions')
                            ->where('id', $tx->id)
                            ->update([
                                'status' => 'pending',
                                'remarks' => 'Cashback pending until delivery & return/replace period completes',
                                'updated_at' => now(),
                            ]);
                    }
                    continue;
                }

                // 3. Order is delivered -> check return window
                $maxReturnDays = 0;
                if (!empty($tx->product_detail_id)) {
                    $detail = DB::table('products_details')->where('id', $tx->product_detail_id)->first();
                    if ($detail) {
                        $rr = (int) ($detail->return_replace ?? 0);
                        if (!in_array($rr, [0, 4], true)) {
                            $maxReturnDays = (int) ($detail->r_days ?? 0);
                        }
                    }
                }

                $deliveryDate = !empty($order->delivered_at) ? Carbon::parse($order->delivered_at) : Carbon::parse($order->updated_at ?? $order->created_at);
                $returnDeadline = $deliveryDate->copy()->addDays($maxReturnDays)->endOfDay();

                if (now()->greaterThan($returnDeadline)) {
                    // Return period completed! Eligible for credit!
                    if (strtolower((string) $tx->status) !== 'credited') {
                        DB::table('ecom_customer_wallet_transactions')
                            ->where('id', $tx->id)
                            ->update([
                                'status' => 'credited',
                                'remarks' => 'Cashback credited (return/replace period completed)',
                                'updated_at' => now(),
                            ]);
                    }
                } else {
                    // Still within return window!
                    if (strtolower((string) $tx->status) !== 'pending') {
                        DB::table('ecom_customer_wallet_transactions')
                            ->where('id', $tx->id)
                            ->update([
                                'status' => 'pending',
                                'remarks' => 'Cashback pending until ' . $returnDeadline->format('d M Y') . ' (return/replace period)',
                                'updated_at' => now(),
                            ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Error syncing customer wallet cashbacks: ' . $e->getMessage());
        }
    }



    public function changeCustomerPassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required',
            'confirm_password' => 'required',
        ]);

        $customer_id = Session::get('customer_id');

        $customer = Ecom_Customer_info::where('customer_id', $customer_id)->first();

        if (!$customer) {
            return redirect('/myAccount#account-details')->with('error', 'Customer not found.');
        }

        $dbPassword = base64_decode(base64_decode($customer->customer_password));

        if ($request->current_password !== $dbPassword) {
            return redirect('/myAccount#account-details')->with('error', 'Old password is incorrect.');
        }


        if ($request->new_password !== $request->confirm_password) {
            return redirect('/myAccount#account-details')->with('error', 'New password and confirm password not matched .');
        }

        Ecom_Customer_info::where('customer_id', $customer_id)->update(
            ['customer_password' => base64_encode(base64_encode($request->new_password))]
        );

        return redirect('/myAccount#account-details')->with('success', 'Password Updated Successfully.');
    }



    // public function changeCustomerPassword(Request $request)
    // {

    //     $customer_id = Session::get('customer_id');
    //     Ecom_Customer_info::where('customer_id', $customer_id)->update(
    //         ['customer_password' => base64_encode(base64_encode($request->new_password))]
    //     );
    //     session()->flash('success', 'Password Updated Successfully.');
    //     return redirect('/myAccount');
    // }



    public function saveShippingAddress(Request $request)
    {
        $customerId = Session::get('customer_id');

        $mobileno = $request->customer_mobileno ? substr(preg_replace('/\D/', '', $request->customer_mobileno), 0, 10) : null;

        if ($customerId && $request->customer_pincode) {
            Ecom_Customer_info::where('customer_id', $customerId)
                ->update(['customer_pincode' => $request->customer_pincode]);
        }

        if ($request->address_id) {

            Ecom_Customer_Shipping::where('id', $request->address_id)
                ->update([
                    'customer_firstname' => $request->customer_firstname,
                    'customer_mobileno' => $mobileno,
                    'customer_email' => $request->customer_email,
                    'customer_address' => $request->customer_address,
                    'customer_city' => $request->customer_city ?? null,
                    'customer_state' => $request->customer_state,
                    'customer_pincode' => $request->customer_pincode,
                ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Address updated successfully']);
            }
            return redirect('/myAccount#account-addresses')->with('success', 'Address updated successfully');
        } else {
            // ADD NEW
            $newAddr = Ecom_Customer_Shipping::create([
                'customer_id' => $customerId,
                'customer_firstname' => $request->customer_firstname,
                'customer_mobileno' => $mobileno,
                'customer_email' => $request->customer_email,
                'customer_address' => $request->customer_address,
                'customer_city' => $request->customer_city ?? null,
                'customer_state' => $request->customer_state,
                'customer_pincode' => $request->customer_pincode,
                'is_default' => Ecom_Customer_Shipping::where('customer_id', $customerId)->count() === 0 ? 1 : 0,
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Address saved successfully', 'address' => $newAddr]);
            }
            return redirect('/myAccount#account-addresses')->with('success', 'Address saved successfully');
        }
    }

    public function deleteShippingAddress(Request $request)
    {
        $customerId = Session::get('customer_id');
        $address = Ecom_Customer_Shipping::where('id', $request->address_id)
            ->where('customer_id', $customerId)
            ->first();

        if (!$address) {
            return response()->json(['success' => false, 'message' => 'Address not found.']);
        }

        if ($address->is_default) {
            return response()->json([
                'success' => false,
                'message' => 'Default address cannot be deleted. Please set another address as default first.'
            ]);
        }

        $address->delete();

        return response()->json(['success' => true]);
    }

    public function setDefaultShippingAddress(Request $request)
    {
        $customerId = Session::get('customer_id');

        Ecom_Customer_Shipping::where('customer_id', $customerId)
            ->update(['is_default' => 0]);

        Ecom_Customer_Shipping::where('id', $request->address_id)
            ->where('customer_id', $customerId)
            ->update(['is_default' => 1]);

        return response()->json(['success' => true]);
    }

    public function getProductImageList($id)
    {
        $productId = null;

        if (Products::where('id', $id)->exists()) {
            $productId = (int) $id;
        } else {
            $detail = ProductsDetails::where('id', $id)->first();
            if ($detail) {
                $productId = (int) $detail->products_id;
            }
        }

        if (!$productId) {
            return [];
        }

        $imageList = ProductsDetails::from('products_details as pd')
            ->where('products_id', $productId)
            ->get(['product_detail_image']);

        $images = [];

        // Main product image excluded per user request


        foreach ($imageList as $val) {
            $decoded = json_decode($val->product_detail_image, true);
            if (is_array($decoded)) {
                foreach ($decoded as $img) {
                    if (!empty($img)) {
                        if (file_exists(public_path('assets/images/products/detail/' . $img))) {
                            $images[] = 'assets/images/products/detail/' . $img;
                        }
                    }
                }
            }
        }

        return array_values(array_unique($images));
    }

    public function vendorDetailsBySlug($slug)
    {
        $vendor = \DB::table('vendor_details')
            ->where('slug', $slug)
            ->where('status', 1)
            ->where(function ($q) {
                $q->whereNull('expired_date')
                  ->orWhereDate('expired_date', '>=', now()->toDateString());
            })
            ->first();
        if (!$vendor) {
            $vendor = \DB::table('vendor_details')
                ->where('id', $slug)
                ->where('status', 1)
                ->where(function ($q) {
                    $q->whereNull('expired_date')
                      ->orWhereDate('expired_date', '>=', now()->toDateString());
                })
                ->first();
            if ($vendor && !empty($vendor->slug)) {
                return redirect()->route('shop.show', $vendor->slug, 301);
            }
        }
        if (!$vendor) return redirect('home');
        return $this->vendorDetails($vendor->id);
    }

    public function vendorDetails($id)
    {

        $products = DB::table('products')
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'products.offers')
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo as offer_image',
                'o.type as offer_type',
                'o.discount_type',
                'products.offers as offer_id',
                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price'),
                DB::raw('SUM(products_details.quantity) as stock_qty'),
                DB::raw('MIN(products_details.low_stock_limit) as low_stock_limit')
            )
            ->where('products.vendor_id', $id)
            ->where('products.status', 1)
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo', 'o.type', 'o.discount_type', 'products.offers'
            )
            ->get();
        $oneMonthAgo = Carbon::now()->subDays(30);

        $featuredProducts = DB::table('products')
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'products.offers')
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo as offer_image',
                'o.type as offer_type',
                'o.discount_type',
                'products.offers as offer_id',
                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price'),
                DB::raw('SUM(products_details.quantity) as stock_qty'),
                DB::raw('MIN(products_details.low_stock_limit) as low_stock_limit')
            )
            ->where('products.vendor_id', $id)
            ->where('products.status', 1)
            ->where(function ($query) use ($oneMonthAgo) {
                $query->where('products.created_at', '<', $oneMonthAgo)
                    ->orWhereNull('products.created_at')
                    ->orWhere('products.collection', '4');
            })
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo', 'o.type', 'o.discount_type', 'products.offers'
            )
            ->orderBy('products.id', 'desc')
            ->get();

        $collectionProducts = DB::table('products')
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'products.offers')
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo as offer_image',
                'o.type as offer_type',
                'o.discount_type',
                'products.offers as offer_id',
                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price'),
                DB::raw('SUM(products_details.quantity) as stock_qty'),
                DB::raw('MIN(products_details.low_stock_limit) as low_stock_limit')
            )
            ->where('products.vendor_id', $id)
            ->where('products.status', 1)
            ->where(function ($query) use ($oneMonthAgo) {
                $query->where('products.created_at', '>=', $oneMonthAgo)
                    ->orWhere('products.collection', '5');
            })
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo', 'o.type', 'o.discount_type', 'products.offers'
            )
            ->orderBy('products.id', 'desc')
            ->get();

        $offerList = $this->getProductByVendorOffers($id, $offer_id = '');

        // print_r(  $prouctsList);exit;



        $topCollection = DB::table('products')
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'products.offers')
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo as offer_image',
                'o.type as offer_type',
                'o.discount_type',
                'products.offers as offer_id',
                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price'),
                DB::raw('SUM(products_details.quantity) as stock_qty'),
                DB::raw('MIN(products_details.low_stock_limit) as low_stock_limit')
            )
            ->where('products.vendor_id', $id)
            ->where('products.status', 1)
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo', 'o.type', 'o.discount_type', 'products.offers'
            )
            ->get();

        $vendorcreate = vendorcreate::where('id', $id)->active()->first();
        if (!$vendorcreate) {
            $vendorcreate = vendorcreate::where('user_id', $id)->active()->first();
        }

        if (!$vendorcreate) {
            return redirect()->route('shops')->with('error', 'Vendor details not found or store has expired.');
        }

        // Increment view count
        // Increment view count if not already viewed in this session
        $viewedVendors = session()->get('viewed_vendors', []);
        if (!in_array($vendorcreate->id, $viewedVendors)) {
            DB::table('vendor_details')->where('id', $vendorcreate->id)->increment('view_count');
            session()->push('viewed_vendors', $vendorcreate->id);
        }

        $subid = array_filter(explode(',', (string) $vendorcreate->sub_category_ids));
        $Categorysub = count($subid) > 0 ? CategorySub::whereIn('id', $subid)->get() : collect();
        $attachRatingsObj = function ($items) {
            foreach ($items as $item) {
                $avg = \App\Models\Rating::where('products_id', $item->id)->avg('star_rating');
                $item->rating_percent = $avg ? ($avg / 5) * 100 : 0;
                $item->review_count = \App\Models\Rating::where('products_id', $item->id)->count();
            }
        };

        $attachRatingsArr = function (&$items) {
            foreach ($items as &$item) {
                $avg = \App\Models\Rating::where('products_id', $item['id'])->avg('star_rating');
                $item['rating_percent'] = $avg ? ($avg / 5) * 100 : 0;
                $item['review_count'] = \App\Models\Rating::where('products_id', $item['id'])->count();
            }
        };

        $attachRatingsObj($products);
        $attachRatingsObj($topCollection);
        $attachRatingsObj($collectionProducts);
        $attachRatingsObj($featuredProducts);
        $attachRatingsArr($offerList);

        return view('frontend/vendor_doken_store')
            ->with([
                "products" => $products,
                "topCollection" => $topCollection,
                "newCollection" => $collectionProducts,
                "featuredProducts" => $featuredProducts,
                "offerList" => $offerList,
                "Categorysub" => $Categorysub,
                "vendordetails" => $vendorcreate,
            ]);
    }

    public function vendorDokenStore()
    {
        return view('frontend/vendor_doken_store');
    }

    public function getSpecificProduct($id = '', $limit = null)
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->where('p.status', 1)
            ->where('p.flag', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            });
        if ($id != '') {
            $productsData = $productsData->where('p.id', $id);
        } else {
            if ($limit) {
                $limitedIds = Products::from('products as p')
                    ->join('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
                    ->where('p.status', 1)
                    ->where('p.flag', 1)
                    ->where('vp.status', 1)
                    ->where(function ($q) {
                        $q->whereNull('vp.expired_date')
                          ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
                    })
                    ->inRandomOrder()
                    ->limit($limit)
                    ->pluck('p.id')
                    ->toArray();
                $productsData = $productsData->whereIn('p.id', !empty($limitedIds) ? $limitedIds : [-1]);
            } else {
                $productsData = $productsData->inRandomOrder();
            }
        }
        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'p.description',
            'p.specification',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.mobile_number1',
            'vp.profile_image',
            'vp.facebook_link',
            'vp.instagram_link',
            'vp.whatsapp_number',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->get();
        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId])) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'description' => $val->description,
                    'specification' => $val->specification,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'mobile_number1' => $val->mobile_number1,
                    'profile_image' => $val->profile_image,
                    'facebook_link' => $val->facebook_link,
                    'instagram_link' => $val->instagram_link,
                    'whatsapp_number' => $val->whatsapp_number,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_id' => $val->offer_id,
                ];
            }
        }

        return $resultArr;
    }






    public function getProduct($id = '')
    {

        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->where('p.status', 1)
            ->where('p.flag', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            });
        if ($id != '') {
            $productsData = $productsData->where('p.id', $id);
        }
        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.product_name',
            'p.description',
            'p.specification',
            'p.product_image',
            'pd.selling_price',
            'pd.retail_price',
            'pd.id as product_detail_id',
            'pd.quantity as stock_quantity',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.retail_price as retail_amount',
            'pd.selling_price as selling_amount',
            'pd.product_detail_image',
            'pd.common_product',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->get();
        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            $normalizedColorName = strtolower(trim((string) ($val->color ?? '')));
            $isMulticolor = $normalizedColorName === 'multicolor';
            $previewImage = $this->resolveVariantPreviewImage($val->product_detail_image, $val->product_image);

            if (!isset($resultArr[$productId])) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'product_name' => $val->product_name,
                    'description' => $val->description,
                    'specification' => $val->specification,
                    'product_image' => $val->product_image,
                    'selling_price' => $val->selling_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'retail_price' => $val->retail_price,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_id' => $val->offer_id,
                    'colors' => [],
                    'size' => [],
                    'images' => [],
                    'retail_amount' => [],
                    'selling_amount' => [],
                    'color_options' => [],
                    'variants' => [],
                ];
            }

            $rawColor = trim((string)($val->color ?? ''));
            // If color is empty or just a dash, treat it as "As Shown"
            $displayColorName = ($rawColor === '' || $rawColor === '-') ? 'As Shown' : $rawColor;
            
            $dbColor = ProductColor::where('color_name', $displayColorName)->first();
            $colorCode = $dbColor ? $dbColor->color_code : null;
            
            // If it's explicitly "multicolor" OR we have no color code in the DB, treat it as imaging-based
            $isMulticolorVariant = ($isMulticolor || empty($colorCode));

            if (!in_array($displayColorName, $resultArr[$productId]['colors'])) {
                $resultArr[$productId]['colors'][] = $displayColorName;
            }

            $colorExists = false;
            foreach ($resultArr[$productId]['color_options'] as $opt) {
                if (($opt['name'] ?? '') === $displayColorName) {
                    // For multicolor/imaging variants, treat rows with the same common_product OR same preview image as one swatch
                    if (
                        !$isMulticolorVariant
                        || (!empty($val->common_product) && (string) ($opt['common_product'] ?? '') === (string) $val->common_product)
                        || ($opt['image'] ?? '') === $previewImage
                    ) {
                        $colorExists = true;
                        break;
                    }
                }
            }
            
            if (!$colorExists) {
                $resultArr[$productId]['color_options'][] = [
                    'name' => $displayColorName,
                    'code' => $colorCode,
                    'is_multicolor' => $isMulticolorVariant,
                    'image' => $previewImage,
                    'common_product' => $val->common_product,
                ];
            }

            if (!in_array($val->retail_amount, $resultArr[$productId]['retail_amount'])) {
                $resultArr[$productId]['retail_amount'][] = $val->retail_amount;
            }

            if (!in_array($val->selling_amount, $resultArr[$productId]['selling_amount'])) {
                $resultArr[$productId]['selling_amount'][] = $val->selling_amount;
            }

            if (!in_array($val->size, $resultArr[$productId]['size'])) {
                $resultArr[$productId]['size'][] = $val->size;
            }

            if (!in_array($val->product_detail_image, $resultArr[$productId]['images'])) {
                $resultArr[$productId]['images'][] = $val->product_detail_image;
            }

            if (!empty($val->size)) {
                $resultArr[$productId]['variants'][] = [
                    'detail_id' => (int) ($val->product_detail_id ?? 0),
                    'color_name' => $displayColorName,
                    'color_code' => $colorCode,
                    'is_multicolor' => $isMulticolorVariant,
                    'preview_image' => $previewImage,
                    'common_product' => $val->common_product,
                    'size' => $val->size,
                    'selling_amount' => (float) ($val->selling_amount ?? 0),
                    'retail_amount' => (float) ($val->retail_amount ?? 0),
                    'stock_quantity' => (int) ($val->stock_quantity ?? 0),
                ];
            }
        }
        if ($id != '') {
            return $resultArr[$id] ?? [];
        } else {
            return $resultArr;
        }
    }

    private function resolveVariantPreviewImage($productDetailImage, $fallbackImage = null): ?string
    {
        $decoded = json_decode($productDetailImage, true);

        if (is_array($decoded)) {
            foreach ($decoded as $image) {
                if (!empty($image)) {
                    return $image;
                }
            }
        }

        if (!empty($productDetailImage) && is_string($productDetailImage) && $productDetailImage !== '-') {
            return $productDetailImage;
        }

        return !empty($fallbackImage) ? $fallbackImage : null;
    }




    public function getMensProduct()
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->limit(12)
            ->where('cm.id', 1)
            ->where('p.status', 1)
            ->where('p.flag', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->inRandomOrder();

        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'p.description',
            'p.specification',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->get();
        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId])) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'description' => $val->description,
                    'specification' => $val->specification,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_id' => $val->offer_id,
                ];
            }
        }

        return $resultArr;
    }



    public function getWomensProduct()
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->limit(12)
            ->where('cm.id', 3)
            ->where('p.status', 1)
            ->where('p.flag', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->inRandomOrder();

        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'p.description',
            'p.specification',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->get();
        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId])) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'description' => $val->description,
                    'specification' => $val->specification,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_id' => $val->offer_id,
                ];
            }
        }

        return $resultArr;
    }


    public function getKidsProduct()
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->limit(12)
            ->where('cm.id', 2)
            ->where('p.status', 1)
            ->where('p.flag', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->inRandomOrder();

        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'p.description',
            'p.specification',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->get();
        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId])) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'description' => $val->description,
                    'specification' => $val->specification,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_id' => $val->offer_id,
                ];
            }
        }

        return $resultArr;
    }

    public function getOfferProductsHome()
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->limit(12)
            ->whereNotNull('p.offers')
            ->where('p.status', 1)
            ->where('p.flag', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->inRandomOrder();

        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'p.description',
            'p.specification',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->get();
        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId])) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'description' => $val->description,
                    'specification' => $val->specification,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_id' => $val->offer_id,
                ];
            }
        }

        return $resultArr;
    }

    public function home()
    {
        $mainslider = mainslider::where('status', 1)->orderBy('sort', 'asc')->get();

        $topRatedProducts = $this->getSpecificProduct('', 6);
        $offerProducts = array_slice($this->getOfferProductsHome(), 0, 6);
        $mensProducts = array_slice($this->getMensProduct(), 0, 6);
        $womensProducts = array_slice($this->getWomensProduct(), 0, 6);
        $kidsProducts = array_slice($this->getKidsProduct(), 0, 6);

        // Bulk load ratings for all homepage product sections
        $allProductIds = array_unique(array_filter(array_merge(
            array_column($mensProducts, 'id'),
            array_column($womensProducts, 'id'),
            array_column($kidsProducts, 'id'),
            array_column($topRatedProducts, 'id'),
            array_column($offerProducts, 'id')
        )));

        $ratingsMap = !empty($allProductIds) ? Rating::whereIn('products_id', $allProductIds)
            ->selectRaw('products_id, AVG(star_rating) as avg_rating, COUNT(*) as review_count')
            ->groupBy('products_id')
            ->get()
            ->keyBy('products_id') : collect();

        $attachRatings = function (&$products) use ($ratingsMap) {
            foreach ($products as &$product) {
                $r = $ratingsMap->get($product['id']);
                $avg = $r ? (float) $r->avg_rating : 0;
                $product['rating_percent'] = $avg ? ($avg / 5) * 100 : 0;
                $product['review_count'] = $r ? (int) $r->review_count : 0;
            }
        };

        $attachRatings($mensProducts);
        $attachRatings($womensProducts);
        $attachRatings($kidsProducts);
        $attachRatings($topRatedProducts);
        $attachRatings($offerProducts);

        $vendorcreate = vendorcreate::active()
            ->select('vendor_details.*')
            ->selectSub(function ($query) {
                $query->from('products')
                    ->join('ratings', 'ratings.products_id', '=', 'products.id')
                    ->whereColumn('products.vendor_id', 'vendor_details.id')
                    ->selectRaw('COALESCE(AVG(ratings.star_rating), 0)');
            }, 'avg_rating')
            ->orderByDesc('avg_rating')
            ->get();

        $auctionProducts = DB::table('auctions')
            ->leftJoin('products', 'products.id', '=', 'auctions.product_id')
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('vendor_details', 'vendor_details.id', '=', 'products.vendor_id')
            ->where('vendor_details.status', 1)
            ->where(function ($q) {
                $q->whereNull('vendor_details.expired_date')
                  ->orWhereDate('vendor_details.expired_date', '>=', now()->toDateString());
            })
            ->select(
                'auctions.id as auction_id',
                'auctions.bid_price as selling_price',
                'auctions.start_price as retail_price',
                'auctions.end_date as end_date',
                'products.id as id',
                'products.slug',
                'products.product_name', 
                'products.product_image',
                'products.vendor_id',
                'vendor_details.shop_name',
                'vendor_details.slug as vendor_slug'
            )
            ->where('auctions.status', 1)
            ->whereRaw("REPLACE(auctions.end_date, 'T', ' ') >= ?", [now('Asia/Kolkata')->format('Y-m-d H:i:s')])
            ->groupBy('auctions.id', 'products.id', 'products.slug', 'products.product_name', 'products.product_image', 'products.vendor_id', 'vendor_details.shop_name',
                'vendor_details.slug', 'auctions.bid_price', 'auctions.start_price', 'auctions.end_date')
            ->inRandomOrder()
            ->limit(6)
            ->get();

        $auctionProductIds = $auctionProducts->pluck('id')->filter()->unique()->toArray();
        $auctionRatingsMap = !empty($auctionProductIds) ? Rating::whereIn('products_id', $auctionProductIds)
            ->selectRaw('products_id, AVG(star_rating) as avg_rating, COUNT(*) as review_count')
            ->groupBy('products_id')
            ->get()
            ->keyBy('products_id') : collect();

        $auctionIds = $auctionProducts->pluck('auction_id')->filter()->unique()->toArray();
        $auctionMaxBids = !empty($auctionIds) ? DB::table('auction_bids')
            ->whereIn('auction_id', $auctionIds)
            ->selectRaw('auction_id, MAX(bid_amount) as max_bid')
            ->groupBy('auction_id')
            ->get()
            ->keyBy('auction_id') : collect();

        foreach ($auctionProducts as $auction) {
            $mb = $auctionMaxBids->get($auction->auction_id);
            if ($mb && $mb->max_bid > 0) {
                $auction->selling_price = $mb->max_bid;
            }
            $r = $auctionRatingsMap->get($auction->id);
            $avg = $r ? (float) $r->avg_rating : 0;
            $auction->rating_percent = $avg ? ($avg / 5) * 100 : 0;
            $auction->review_count = $r ? (int) $r->review_count : 0;
        }

        $pincode = session('pincode');

        if ($pincode) {
            $zonal_id = PinCode::where('name', $pincode)->value('zonal_id');

            $locations = PinCode::where('zonal_id', $zonal_id)
                ->select('area')
                ->get();
        } else {
            $locations = PinCode::select('area')
                ->inRandomOrder()
                ->limit(8)
                ->get();
        }

        // Get offer IDs that are actually associated with active products & vendors OR created by active vendors
        $activeOffersFromProducts = DB::table('products as p')
            ->join('master_offers as o', 'o.id', '=', 'p.offers')
            ->join('vendor_details as vd', 'vd.id', '=', 'p.vendor_id')
            ->where('o.status', 1)
            ->where('p.status', 1)
            ->where('vd.status', 1)
            ->where(function ($q) {
                $q->whereNull('vd.expired_date')
                  ->orWhereDate('vd.expired_date', '>=', now()->toDateString());
            })
            ->pluck('o.id');

        $activeOffersFromCreators = DB::table('vendor_details as vd')
            ->join('master_offers as o', 'o.created_by_id', '=', 'vd.user_id')
            ->where('o.status', 1)
            ->where('vd.status', 1)
            ->where(function ($q) {
                $q->whereNull('vd.expired_date')
                  ->orWhereDate('vd.expired_date', '>=', now()->toDateString());
            })
            ->pluck('o.id');

        $activeOfferIds = $activeOffersFromProducts->merge($activeOffersFromCreators)->unique()->values()->toArray();

        // Fetch active offers that have active vendors and group them for the homepage slider in a random order
        $allOffers = \App\Models\Offer\Offer::where('status', 1)
            ->whereIn('id', $activeOfferIds)
            ->inRandomOrder()
            ->get();
        $offerGroupMap = [];
        $groupLabels = [];
        $groupLogos = [];

        foreach ($allOffers as $o) {
            $groupKey = '';
            $label = '';

            switch ($o->type) {
                case 'Cashback Offer':
                    $groupKey = 'cashback_' . strtolower($o->cashbacktype) . '_' . $o->cashbackvalue;
                    if ($o->cashbacktype == 'Percentage') {
                        $label = 'Cashback ' . $o->cashbackvalue . '% Off';
                    } else {
                        $label = 'Cashback ₹' . $o->cashbackvalue . ' Off';
                    }
                    break;

                case 'Buy X Get Y Free':
                    $groupKey = 'buyxgety_' . $o->buy . '_' . $o->getoffer;
                    $label = 'Buy ' . $o->buy . ' Get ' . $o->getoffer . ' Free';
                    break;

                case 'Buy X @ Y':
                    $groupKey = 'buyxaty_' . $o->buyproduct . '_' . $o->getamt;
                    $label = 'Buy ' . $o->buyproduct . ' @ ₹' . number_format($o->getamt) . '/-';
                    break;

                case 'Fixed Discount':
                    if ($o->discount_type == 'Percentage') {
                        $groupKey = 'fixed_percent_' . $o->value;
                        $label = 'Flat ' . $o->value . '% Off';
                    } else {
                        $groupKey = 'fixed_amount_' . $o->value;
                        $label = 'Flat ₹' . number_format($o->value) . ' Off';
                    }
                    break;

                default:
                    $groupKey = 'other_' . $o->id;
                    $label = $o->title;
                    break;
            }

            $offerGroupMap[$o->id] = $groupKey;
            $groupLabels[$groupKey] = $label;
            if (!isset($groupLogos[$groupKey]) && $o->offer_logo) {
                $groupLogos[$groupKey] = $o->offer_logo;
            }
        }

        $sliderOffers = [];
        $seenGroups = [];
        foreach ($allOffers as $o) {
            $gk = $offerGroupMap[$o->id] ?? null;
            if ($gk && !isset($seenGroups[$gk])) {
                $seenGroups[$gk] = true;
                
                $resolvedLogo = $groupLogos[$gk] ?? $o->offer_logo;
                if (empty($resolvedLogo)) {
                    $resolvedLogo = ($o->type == 'Fixed Discount' && $o->discount_type == 'Percentage') 
                        ? 'Fixed Discount Percentage.png' 
                        : $o->type . '.jpeg';
                }

                $sliderOffers[] = (object)[
                    'id'         => $o->id,
                    'title'      => $groupLabels[$gk],
                    'offer_logo' => $resolvedLogo,
                    'db_logo'    => $o->offer_logo,
                    'type'       => $o->type,
                    'offer_type' => ($o->type == 'Fixed Discount' && $o->discount_type == 'Percentage') ? 'Fixed Discount Percentage' : $o->type,
                    'group_key'  => $gk,
                    'buy'        => $o->buy,
                    'getoffer'   => $o->getoffer,
                    'buyproduct' => $o->buyproduct,
                    'getamt'     => $o->getamt,
                    'value'      => $o->value,
                    'discount_type' => $o->discount_type,
                    'cashbackvalue' => $o->cashbackvalue,
                    'cashbacktype'  => $o->cashbacktype,
                ];
            }
        }

        $oxygen_adv = oxygen_adv::where('status', 1)->orderBy('sort', 'asc')->get();
        $paidAdvBanners = \App\Models\Banners\paid_adv::where('status', 1)->orderBy('sort', 'asc')->get();
        $paidAddSlip = $paidAdvBanners->first();

        // Approved active vendor Trymenow Promo banners
        $vendorPromoBanners = \App\Models\vendor\Marketting\oxygen::where('is_subscribed', 1)
            ->where('approval_status', 'Approved')
            ->where('status', 1)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>=', now())
            ->whereNotNull('banner_image')
            ->get();

        $vendorAdvBanners = $vendorPromoBanners->filter(function($b) {
            return $b->banner_type === 'adv_banner';
        });

        $vendorCategoryBanners = $vendorPromoBanners->filter(function($b) {
            return $b->banner_type !== 'adv_banner';
        });

        return view('frontend/demo_eight', compact(
            'mainslider',
            'topRatedProducts',
            'offerProducts',
            'mensProducts',
            'womensProducts',
            'kidsProducts',
            'vendorcreate',
            'locations',
            'auctionProducts',
            'sliderOffers',
            'oxygen_adv',
            'paidAddSlip',
            'paidAdvBanners',
            'vendorPromoBanners',
            'vendorAdvBanners',
            'vendorCategoryBanners'
        ));
    }



    // public function vendorProducts($vendor_id)
    // {

    //     $products = DB::table('products')
    //         ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
    //         ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
    //         ->select(
    //             'products.id',
    //             'products.product_name',
    //             'products.product_image',
    //             'category_sub.category_sub_name',
    //             DB::raw('MIN(products_details.retail_price) as retail_price'),
    //             DB::raw('MIN(products_details.selling_price) as selling_price')
    //         )
    //         ->where('products.vendor_id', $vendor_id)
    //         ->where('products.status', 1)
    //         ->groupBy(
    //             'products.id',
    //             'products.product_name',
    //             'products.product_image',
    //             'category_sub.category_sub_name'
    //         )
    //         ->inRandomOrder()
    //         ->limit('4')
    //         ->get();

    //     return  $products;
    // }
    public function vendorProducts($vendor_id)
    {
        $products = DB::table('products')
            ->leftJoin('products_details', 'products.product_id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'products.offers')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->leftJoin('ratings', function ($join) {
                $join->on('ratings.products_id', '=', 'products.id')
                    ->where('ratings.status', 1);
            })
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo as offer_image',
                'o.type as offer_type',
                'o.discount_type',
                'products.offers as offer_id',

                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price'),

                DB::raw('AVG(ratings.star_rating) as avg_rating'),
                DB::raw('COUNT(DISTINCT ratings.id) as review_count')
            )
            ->where('products.vendor_id', $vendor_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo', 'o.type', 'o.discount_type', 'products.offers'
            )
            ->limit('4')
            ->inRandomOrder()
            ->get();
            
        foreach($products as $product) {
            $product->offer_image = $this->resolveOfferImage($product->offer_image, $product->offer_type ?? null, $product->discount_type ?? null);
        }
        
        return $products;
    }




    public function vendorProducts2($vendor_id)
    {
        $products = DB::table('products')
            ->leftJoin('products_details', 'products.product_id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'products.offers')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->leftJoin('ratings', function ($join) {
                $join->on('ratings.products_id', '=', 'products.id')
                    ->where('ratings.status', 1);
            })
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo as offer_image',
                'o.type as offer_type',
                'o.discount_type',
                'products.offers as offer_id',

                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price'),

                DB::raw('AVG(ratings.star_rating) as avg_rating'),
                DB::raw('COUNT(DISTINCT ratings.id) as review_count')
            )
            ->where('products.vendor_id', $vendor_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'o.offer_logo', 'o.type', 'o.discount_type', 'products.offers'
            )
            ->limit('4')
            ->inRandomOrder()
            ->get();

        foreach($products as $product) {
            $product->offer_image = $this->resolveOfferImage($product->offer_image, $product->offer_type ?? null, $product->discount_type ?? null);
        }

        return $products;
    }




    public function offerProducts($vendor_id, $offer_id)
    {

        $products = DB::table('products')
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('master_offers', 'master_offers.id', '=', 'products.offers')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->leftJoin('ratings', function ($join) {
                $join->on('ratings.products_id', '=', 'products.id')
                    ->where('ratings.status', 1);
            })
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'master_offers.offer_logo as offer_image',
                'master_offers.type as offer_type',
                'master_offers.discount_type as discount_type',
                'products.offers as offer_id',
                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price'),
                DB::raw('AVG(ratings.star_rating) as avg_rating'),
                DB::raw('COUNT(DISTINCT ratings.id) as review_count')
            )
            ->where('products.vendor_id', $vendor_id)
            ->where('products.offers', $offer_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                'master_offers.offer_logo', 'master_offers.type', 'master_offers.discount_type', 'products.offers'
            )
            ->inRandomOrder()
            ->limit('6')
            ->get();

        foreach($products as $product) {
            $product->offer_image = $this->resolveOfferImage($product->offer_image, $product->offer_type ?? null, $product->discount_type ?? null);
        }

        return $products;
    }



    public function relatedProducts($category_sub)
    {

        $products = DB::table('products')
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('category_sub', 'products.category_sub', '=', 'category_sub.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->select(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name',
                DB::raw('MIN(products_details.retail_price) as retail_price'),
                DB::raw('MIN(products_details.selling_price) as selling_price')
            )
            ->where('products.category_sub', $category_sub)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->groupBy(
                'products.id',
                'products.slug',
                'products.product_name',
                'products.product_image',
                'category_sub.category_sub_name'
            )
            ->inRandomOrder()
            ->limit('6')
            ->get();

        return $products;
    }


    /**
     * SEO-friendly product page using slug URL.
     * Resolves slug to product ID and delegates to productVar().
     */
    public function productBySlug($slug)
    {
        $product = \DB::table('products')->where('slug', $slug)->first();

        if (!$product) {
            return redirect('home');
        }

        $targetId = $product->id;
        if (!ProductsDetails::where('products_id', $targetId)->exists() && !empty($product->product_id)) {
            $targetId = $product->product_id;
        }

        return $this->productVar($targetId);
    }

    public function productVar($id = '')
    {
        // Prioritize checking if the ID passed is a main product ID
        // This avoids collisions where a variant ID matches a different product's ID
        $getSpecificProduct = ProductsDetails::with('product', 'product.CategoryChild')
            ->where('products_id', $id)
            ->first();

        if (!$getSpecificProduct) {
            // If not found as product_id, try as a specific variant ID
            $getSpecificProduct = ProductsDetails::with('product', 'product.CategoryChild')
                ->where('id', $id)
                ->first();
        }

        if (!$getSpecificProduct) {
            return redirect('home');
        }

        if ($getSpecificProduct && $getSpecificProduct->product) {
            // Check if vendor is active and not expired
            $vendorActive = DB::table('vendor_details')
                ->where('id', $getSpecificProduct->product->vendor_id)
                ->where('status', 1)
                ->where(function ($q) {
                    $q->whereNull('expired_date')
                      ->orWhereDate('expired_date', '>=', now()->toDateString());
                })
                ->exists();
            if (!$vendorActive) {
                return redirect('home');
            }
        }

        $mainProductId = $getSpecificProduct->products_id;

        // Increment view count
        // Increment view count if not already viewed in this session
        $viewedProducts = session()->get('viewed_products', []);
        if (!in_array($mainProductId, $viewedProducts)) {
            DB::table('products')->where('id', $mainProductId)->increment('view_count');
            session()->push('viewed_products', $mainProductId);
        }

        $ratings = Rating::withCount([
            'helpfulVotes',
            'unhelpfulVotes'
        ])
            ->where('ratings.products_id', $mainProductId)
            ->where('ratings.status', 1)
            ->orderBy('ratings.id', 'desc')
            ->select('ratings.*')
            ->selectSub(function ($q) {
                $q->from('review_images')
                    ->whereColumn('review_images.rating_id', 'ratings.id')
                    ->selectRaw('GROUP_CONCAT(review_images.image_path)');
            }, 'images')
            ->get();

        $prouctsList = $this->getProduct($mainProductId);
        $imageList = $this->getProductImageList($mainProductId);

        // Build a mapping of common_product -> images for color-based gallery filtering
        $colorImageMap = [];
        $allDetails = ProductsDetails::where('products_id', $mainProductId)->get();
        $productModel = Products::find($mainProductId);
        $mainImageRelative = null;
        if ($productModel && !empty($productModel->product_image)) {
            if (file_exists(public_path('assets/images/products/' . $productModel->product_image))) {
                $mainImageRelative = 'assets/images/products/' . $productModel->product_image;
            }
        }

        foreach ($allDetails as $detail) {
            $cp = $detail->common_product ?? 0;
            if (!isset($colorImageMap[$cp])) {
                $decoded = json_decode($detail->product_detail_image, true);
                if (is_array($decoded)) {
                    $detailImages = [];
                    foreach ($decoded as $img) {
                        if (!empty($img)) {
                            if (file_exists(public_path('assets/images/products/detail/' . $img))) {
                                $detailImages[] = 'assets/images/products/detail/' . $img;
                            }
                        }
                    }
                    $colorImageMap[$cp] = array_values(array_unique($detailImages));
                }
            }
        }

        $getProduct = Products::where('id', $mainProductId)->where('status', 1)->first();
        if (!$getProduct) {
            return redirect('home');
        }

        $ProductSpecs = ProductSpecs::where('products_id', $getProduct->id)->get();

        $vendor_name = Vendor::where('id', $getProduct->vendor_id)->value('shop_name');
        $vendorProducts = $this->vendorProducts($getProduct->vendor_id);
        $vendorProducts2 = $this->vendorProducts2($getProduct->vendor_id);

        $relatedProducts = $this->relatedProducts($getProduct->category_sub);
        
        $offerProducts = collect([]);
        $offerDetails = null;
        if ($getProduct->offers) {
            $offerProducts = $this->offerProducts($getProduct->vendor_id, $getProduct->offers);
            $offerDetails = \DB::table('master_offers')->where('id', $getProduct->offers)->first();
        }

        $vendor_details = vendorcreate::where('id', $getProduct->vendor_id)->first() ?? new vendorcreate();

        $prouctdata = $getProduct;

        // ⭐ rating logic
        $canRate = false;
        $myRating = null;

        if (session()->has('customer_id')) {

            $customer_id = session('customer_id');
            $customerInfo = Ecom_Customer_info::where('customer_id', $customer_id)->first();
            $customerName = trim((string) (($customerInfo?->customer_firstname ?? session('customer_name', '')) . ' ' . ($customerInfo?->customer_lastname ?? '')));
            if ($customerName === '') {
                $customerName = (string) session('customer_name', $customer_id);
            }

            // delivered order check
            $hasPurchased = DB::table('ecom_order_product')
                ->join('ecom_order_info', 'ecom_order_info.order_id', '=', 'ecom_order_product.order_id')
                ->where('ecom_order_info.customer_id', $customer_id)
                ->where(function($q) use ($id, $mainProductId) {
                    $q->where('ecom_order_product.product_id', $id)
                      ->orWhere('ecom_order_product.product_id', $mainProductId);
                })
                ->where('ecom_order_product.order_status', 'Delivered')
                ->exists();

            // already rated check
            $myRating = Rating::where('products_id', $mainProductId)
                ->where('customer_name', $customerName)
                ->first();

            // only if purchased AND not rated
            if ($hasPurchased && !$myRating) {
                $canRate = true;
            }
        }

        // ⭐ rating summary
        $avg = Rating::where('products_id', $mainProductId)->avg('star_rating');
        $percent = $avg > 0 ? ($avg / 5) * 100 : 0;

        $reviewCount = Rating::where('products_id', $mainProductId)->count();

        // ⭐ MOST HELPFUL POSITIVE
        $mostHelpfulPositive = Rating::withCount(['helpfulVotes'])->where('ratings.products_id', $mainProductId)->where('ratings.status', 1)
            ->orderByDesc('helpful_votes_count')->limit(3)->get();

        // ⭐ MOST HELPFUL NEGATIVE
        $mostHelpfulNegative = Rating::withCount(['unhelpfulVotes'])->where('ratings.products_id', $mainProductId)->where('ratings.status', 1)
            ->orderByDesc('unhelpful_votes_count')->limit(3)->get();

        // ⭐ HIGHEST RATING
        $highestRatingList = Rating::where('ratings.products_id', $mainProductId)->where('ratings.status', 1)
            ->orderByDesc('star_rating')->limit(5)->get();

        // ⭐ LOWEST RATING
        $lowestRatingList = Rating::where('ratings.products_id', $mainProductId)->where('ratings.status', 1)
            ->orderBy('star_rating')->limit(5)->get();

        [$cart, $cartCookie] = $this->cartSession(request());
        $inCartKeys = [];
        $targetProductId = (int) ($prouctsList['id'] ?? $mainProductId);
        foreach ($cart->getContent() as $item) {
            $itemProductId = (int) ($item->attributes['product_id'] ?? 0);
            if ($itemProductId === $targetProductId) {
                $inCartKeys[] = [
                    'id' => $targetProductId,
                    'size' => (string) ($item->attributes['size'] ?? ''),
                    'color' => (string) ($item->attributes['color'] ?? '')
                ];
            }
        }
        $isProductInCart = !empty($inCartKeys);

        $view = view('frontend/product', compact('id', 'getProduct', 'vendor_details', 'prouctsList', 'imageList', 'colorImageMap', 'getSpecificProduct', 'ProductSpecs', 'vendorProducts', 'offerProducts', 'vendorProducts2', 'relatedProducts', 'percent', 'reviewCount', 'canRate', 'myRating', 'ratings', 'avg', 'mostHelpfulPositive', 'mostHelpfulNegative', 'highestRatingList', 'lowestRatingList', 'offerDetails', 'isProductInCart', 'inCartKeys'));

        return $cartCookie ? response($view)->withCookie($cartCookie) : $view;
    }

    public function quickView($id)
    {
        $prouctsList = $this->getSpecificProduct($id);
        $imageList = $this->getProductImageList($id);

        $avg = Rating::where('products_id', $id)->avg('star_rating');
        $percent = $avg > 0 ? ($avg / 5) * 100 : 0;

        $reviewCount = Rating::where('products_id', $id)->count();

        $offerDetails = null;
        if (isset($prouctsList[$id]['offer_id']) && $prouctsList[$id]['offer_id']) {
            $offerDetails = \DB::table('master_offers')->where('id', $prouctsList[$id]['offer_id'])->first();
        }

        return view('frontend/quick_view', compact('id', 'prouctsList', 'imageList', 'percent', 'reviewCount', 'offerDetails'));
    }

    public function customCart(Request $request)
    {
        $input = $request->all();
        $size = $input['size'];
        $color = $input['color'];
        $id = $input['id'];
        $qty = max(1, (int) ($input['qty'] ?? 1));
        $variantKey = $id . '|' . $size . '|' . $color;
        [$cart, $cookie] = $this->cartSession($request);
        $stockQty = $this->getAvailableStock((int) $id, $size, $color);
        $existingQty = (int) optional($cart->get($variantKey))->quantity;

        if ($stockQty <= 0) {
            $response = response()->json([
                'status' => 'error',
                'message' => 'Out of stock for selected variant.',
                'count' => $cart->getContent()->count(),
            ]);
            return $this->attachCartCookies($response, $cookie, $cart);
        }

        if (($existingQty + $qty) > $stockQty) {
            $response = response()->json([
                'status' => 'error',
                'message' => 'Out of stock. Only ' . $stockQty . ' item(s) available.',
                'count' => $cart->getContent()->count(),
            ]);
            return $this->attachCartCookies($response, $cookie, $cart);
        }

        $is_free_offer = (int) $request->input('is_free_offer', 0);
        $variantKey = $id . '|' . $size . '|' . $color;
        if ($is_free_offer == 1) {
            $variantKey = 'FREE_' . $variantKey;
        }

        $prouctsList = $this->getProduct($id);
        
        $finalPrice = ($is_free_offer == 1) ? 0 : (float)$prouctsList['selling_price'];
        $finalImage = isset($prouctsList['product_image']) ? $prouctsList['product_image'] : '';
        $finalName = $prouctsList['product_name'];
        if ($is_free_offer == 1) {
            $finalName = 'FREE: ' . $finalName;
        }
        
        if (isset($prouctsList['variants'])) {
            foreach ($prouctsList['variants'] as $v) {
                if ($v['size'] == $size && (string)$v['color_name'] == (string)$color) {
                    if ($is_free_offer != 1) {
                        $finalPrice = (float)$v['selling_amount'];
                    }
                    break;
                }
            }
        }

        $cartArray = array(
            'id' => $variantKey,
            'name' => $finalName,
            'price' => $finalPrice,
            'quantity' => $qty,
            'attributes' => array(
                'product_id' => $id,
                'image' => $finalImage,
                'size' => $size,
                'color' => $color,
                'offer_id' => $prouctsList['offer_id'] ?? null,
                'is_free_offer' => $is_free_offer,
            )
        );
        $cart->add($cartArray);
        $count = $cart->getContent()->count();
        $response = response()->json([
            'status' => 'success',
            'message' => 'Item added to cart successfully.',
            'count' => $count,
            'cart' => $cart->getContent()
        ]);

        return $this->attachCartCookies($response, $cookie, $cart);
    }

    private function getAvailableStock(int $productId, $size = null, $color = null): int
    {
        $query = ProductsDetails::where('products_id', $productId);

        if (!empty($size)) {
            $query->where('attributevalue2', $size);
        }

        if (!empty($color)) {
            $query->where('attributevalue1', $color);
        }

        $detail = $query->orderBy('id')->first();
        if (!$detail) {
            return 0;
        }

        return max(0, (int) ($detail->quantity ?? 0));
    }



    public function getProductByCategory($category_id = '', $sub_category_id = '')
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers');

        if ($category_id != '') {
            $productsData = $productsData->where('p.category', $category_id);
        }

        if ($sub_category_id != '') {
            $productsData = $productsData->where('p.category_sub', $sub_category_id);
        }

        $productsData = $productsData->where('p.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            });

        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->get();
        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId]) || $val->selling_price < $resultArr[$productId]['selling_price']) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_id' => $val->offer_id,
                ];
            }
        }

        return $resultArr;
    }






    public function getProductByVendorOffers($vendor_id = '', $offer_id = '')
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers');

        if ($vendor_id != '') {
            $productsData = $productsData->where('p.vendor_id', $vendor_id);
        }
        if ($offer_id != '') {
            $productsData = $productsData->where('p.offers', $offer_id);
        } else {
            $productsData = $productsData->whereNotNull('p.offers');
        }

        $productsData = $productsData->where('p.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            });

        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            \DB::raw('MIN(pd.selling_price) as selling_price'),
            \DB::raw('MIN(pd.retail_price) as retail_price'),
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            \DB::raw('SUM(pd.quantity) as stock_qty'),
            \DB::raw('MIN(pd.low_stock_limit) as low_stock_limit'),
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'p.offers as offer_id'
        )->groupBy(
            'p.id',
            'p.slug',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug',
            'vp.profile_image',
            'o.offer_logo',
            'o.type',
            'o.discount_type',
            'p.offers'
        )->get();

        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            $resultArr[$productId] = [
                'id' => $val->id,
                'slug' => $val->slug,
                'vendor_id' => $val->vendor_id,
                'product_name' => $val->product_name,
                'product_image' => $val->product_image,
                'selling_price' => $val->selling_price,
                'retail_price' => $val->retail_price,
                'category_name' => $val->category_name,
                'category_sub_name' => $val->category_sub_name,
                'category_main_name' => $val->category_main_name,
                'shop_name' => $val->shop_name,
                'vendor_slug' => $val->vendor_slug,
                'profile_image' => $val->profile_image,
                'stock_qty' => (int) ($val->stock_qty ?? 0),
                'low_stock_limit' => isset($val->low_stock_limit) ? (int) $val->low_stock_limit : null,
                'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                'offer_id' => $val->offer_id,
            ];
        }

        return $resultArr;
    }





    public function getProductByMainCategory($main_category_id = '')
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers');

        if ($main_category_id != '') {
            $productsData = $productsData->where('p.category_main', $main_category_id);
        }

        $productsData = $productsData->where('p.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            });

        $productsData = $productsData->select(
            'p.id',
            'p.slug',
            'p.category_main',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'o.title as offer_title',
            'o.buy as offer_buy',
            'o.getoffer as offer_getoffer',
            'o.cashbacktype as offer_cashbacktype',
            'o.cashbackvalue as offer_cashbackvalue',
            'o.value as offer_value',
            'o.buyproduct as offer_buyproduct',
            'o.getamt as offer_getamt',
            DB::raw('(SELECT COALESCE(AVG(star_rating), 0) FROM ratings WHERE ratings.products_id = p.id) as avg_rating'),
            DB::raw('(SELECT COUNT(id) FROM ratings WHERE ratings.products_id = p.id) as review_count')
        )->get();


        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId]) || $val->selling_price < $resultArr[$productId]['selling_price']) {
                $offerText = '';
                if ($val->offer_type) {
                    if ($val->offer_type == "Buy X Get Y Free") {
                        $offerText = 'Buy ' . ($val->offer_buy ?: '1') . ' Get ' . ($val->offer_getoffer ?: '1') . ' Free';
                    } elseif ($val->offer_type == "Cashback" || $val->offer_type == "Cashback Offer") {
                        if (strtolower($val->offer_cashbacktype) == 'percentage') {
                            $offerText = "Cash Back {$val->offer_cashbackvalue}% Off";
                        } else {
                            $offerText = "Cashback ₹{$val->offer_cashbackvalue} Off";
                        }
                    } elseif ($val->offer_type == "Fixed Discount") {
                        if (strtolower($val->discount_type) == 'percentage') {
                            $offerText = "Flat {$val->offer_value}% Off";
                        } else {
                            $offerText = "Flat ₹{$val->offer_value} Off";
                        }
                    } elseif (str_contains($val->offer_type, '@')) {
                        $amt = $val->offer_getamt ? "₹{$val->offer_getamt}/-" : "{$val->offer_value}%";
                        $buyQty = $val->offer_buy ?: ($val->offer_buyproduct ?: "1"); $offerText = "Buy {$buyQty} @ {$amt}";
                    } else {
                        $offerText = $val->offer_title ?: $val->offer_type;
                    }
                }

                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'category_id' => $val->category_main,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_text' => $offerText,
                    'avg_rating' => $val->avg_rating,
                    'review_count' => $val->review_count,
                ];
            }
        }


        return $resultArr;
    }


    public function mainCategoryShopBySlug($slug)
    {
        $cat = \DB::table('category_main')->where('slug', $slug)->first();
        if (!$cat) return redirect('home');
        return $this->mainCategoryShop($cat->id);
    }

    public function categoryShopBySlug($category_slug, $sub_category_slug = '')
    {
        $cat = \DB::table('category')->where('slug', $category_slug)->first();
        if (!$cat) return redirect('home');
        
        $subCatId = '';
        if ($sub_category_slug) {
            $subCat = \DB::table('category_sub')->where('slug', $sub_category_slug)->first();
            if ($subCat) {
                $subCatId = $subCat->id;
            }
        }
        
        return $this->categoryShop($cat->id, $subCatId);
    }

    public function mainCategoryShop($main_category_id)
    {

        $prouctsList = $this->getProductByMainCategory($main_category_id);

        $categories = Category::where('main_category_id', $main_category_id)->orderBy('category_sortorder', 'asc')->get();

        $main_category = CategoryMain::where('id', $main_category_id)->first();


        $colours = DB::table('products_details')
            ->leftJoin('products', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->where('products.category_main', $main_category_id)
            ->whereNotNull('products_details.attributevalue1')
            ->where('products_details.attributevalue1', '!=', '')
            ->select('products_details.attributevalue1 as color', DB::raw('COUNT(DISTINCT products.id) as count'))
            ->groupBy('products_details.attributevalue1')
            ->orderBy('count', 'desc')
            ->get();

        // Sub-categories for filter
        $sub_categories = DB::table('category_sub')
            ->leftJoin('category', 'category.id', '=', 'category_sub.category_id')
            ->where('category.main_category_id', $main_category_id)
            ->where('category_sub.status', 1)
            ->select('category_sub.id', 'category_sub.category_sub_name')
            ->orderBy('category_sub.category_sub_name', 'asc')
            ->get();

        // Sizes available in this main category
        $sizes = DB::table('products_details')
            ->leftJoin('products', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->where('products.category_main', $main_category_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->whereNotNull('products_details.attributevalue2')
            ->where('products_details.attributevalue2', '!=', '')
            ->select(DB::raw('DISTINCT(products_details.attributevalue2) as size'))
            ->pluck('size')
            ->toArray();

        // Product collections
        $collections = DB::table('master_product_collection')
            ->where('status', 1)
            ->select('id', 'name')
            ->get();

        // Offer types for filter
        $offerTypes = DB::table('products')
            ->join('master_offers', 'master_offers.id', '=', 'products.offers')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->where('products.category_main', $main_category_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->where('master_offers.status', 1)
            ->whereNotNull('products.offers')
            ->where('products.offers', '!=', '')
            ->select('master_offers.*')
            ->distinct()
            ->get();

        return view('frontend/main_category', compact('prouctsList', 'categories', 'colours', 'main_category', 'sub_categories', 'sizes', 'collections', 'offerTypes'));
    }


    public function categoryShop($category_id, $sub_category_id = '')
    {

        $category = Category::where('id', $category_id)->first();
        $main_category = CategoryMain::where('id', $category->main_category_id)->first();
        $sub_category = CategorySub::where('id', $sub_category_id)->first();


        $product = Products::where('status', 1)
            ->where('category', $category_id);

        if ($sub_category_id > 0) {
            $product->where('category_sub', $sub_category_id);
        }
        $product->get();

        $sub_categories_menu = CategorySub::where('category_id', $category_id)->orderBy('category_sub_sortorder', 'asc')->where('status', 1)->get();

        $prouctsList = $this->getProductByCategory($category_id, $sub_category_id);



        // Colours
        $colorsQuery = DB::table('products_details')
            ->leftJoin('products', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->select('products_details.attributevalue1 as color', DB::raw('COUNT(DISTINCT products.id) as count'))
            ->where('products.category', $category_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->whereNotNull('products_details.attributevalue1')
            ->where('products_details.attributevalue1', '!=', '')
            ->groupBy('products_details.attributevalue1')
            ->orderBy('count', 'desc');
            
        if ($sub_category_id > 0) {
            $colorsQuery->where('products.category_sub', $sub_category_id);
        }
        $colours = $colorsQuery->get();

        // Sizes
        $sizesQuery = DB::table('products_details')
            ->leftJoin('products', 'products.id', '=', 'products_details.products_id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->where('products.category', $category_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->whereNotNull('products_details.attributevalue2')
            ->where('products_details.attributevalue2', '!=', '')
            ->select(DB::raw('DISTINCT(products_details.attributevalue2) as size'));
            
        if ($sub_category_id > 0) {
            $sizesQuery->where('products.category_sub', $sub_category_id);
        }
        $sizes = $sizesQuery->pluck('size')->toArray();

        // Collections
        $collections = DB::table('master_product_collection')->where('status', 1)->get(['id', 'name']);

        // Offer Types
        $offerQuery = DB::table('products')
            ->join('master_offers', 'products.offers', '=', 'master_offers.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'products.vendor_id')
            ->where('products.category', $category_id)
            ->where('products.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->whereNotNull('products.offers')
            ->where('products.offers', '!=', 0)
            ->select('master_offers.id', 'master_offers.type', 'master_offers.title', 'master_offers.buy', 'master_offers.getoffer', 'master_offers.cashbacktype', 'master_offers.cashbackvalue', 'master_offers.value', 'master_offers.buyproduct', 'master_offers.getamt', 'master_offers.discount_type')
            ->distinct();
            
        if ($sub_category_id > 0) {
            $offerQuery->where('products.category_sub', $sub_category_id);
        }
        $offerTypes = $offerQuery->get();

        return view('frontend/category', compact('product', 'sub_categories_menu', 'prouctsList', 'main_category', 'category', 'sub_category', 'colours', 'sizes', 'collections', 'offerTypes'));
    }


    public function offers()
    {
        $offer_id = isset($_GET['id']) ? $_GET['id'] : 0;
        if ($offer_id != '') {
            $offer_name = Offer::where('id', $offer_id)->value('title');
        } else {
            $offer_name = '';
        }

        // Get offer IDs that are actually associated with active products & vendors OR created by active vendors
        $activeOffersFromProducts = DB::table('products as p')
            ->join('master_offers as o', 'o.id', '=', 'p.offers')
            ->join('vendor_details as vd', 'vd.id', '=', 'p.vendor_id')
            ->where('o.status', 1)
            ->where('p.status', 1)
            ->where('vd.status', 1)
            ->where(function ($q) {
                $q->whereNull('vd.expired_date')
                  ->orWhereDate('vd.expired_date', '>=', now()->toDateString());
            })
            ->pluck('o.id');

        $activeOffersFromCreators = DB::table('vendor_details as vd')
            ->join('master_offers as o', 'o.created_by_id', '=', 'vd.user_id')
            ->where('o.status', 1)
            ->where('vd.status', 1)
            ->where(function ($q) {
                $q->whereNull('vd.expired_date')
                  ->orWhereDate('vd.expired_date', '>=', now()->toDateString());
            })
            ->pluck('o.id');

        $activeOfferIds = $activeOffersFromProducts->merge($activeOffersFromCreators)->unique()->values()->toArray();

        // Get only active master_offers that have active vendors/products attached
        $allOffers = Offer::where('status', 1)
            ->whereIn('id', $activeOfferIds)
            ->get();

        // Build a group key for each offer based on type + value
        $offerGroupMap = []; // offer_id => group_key
        $groupLabels = [];   // group_key => display label
        $groupLogos = [];    // group_key => first logo found

        foreach ($allOffers as $o) {
            $groupKey = '';
            $label = '';

            switch ($o->type) {
                case 'Cashback Offer':
                    $groupKey = 'cashback_' . strtolower($o->cashbacktype) . '_' . $o->cashbackvalue;
                    if ($o->cashbacktype == 'Percentage') {
                        $label = 'Cashback ' . $o->cashbackvalue . '% Off';
                    } else {
                        $label = 'Cashback ₹' . $o->cashbackvalue . ' Off';
                    }
                    break;

                case 'Buy X Get Y Free':
                    $groupKey = 'buyxgety_' . $o->buy . '_' . $o->getoffer;
                    $label = 'Buy ' . $o->buy . ' Get ' . $o->getoffer . ' Free';
                    break;

                case 'Buy X @ Y':
                    $groupKey = 'buyxaty_' . $o->buyproduct . '_' . $o->getamt;
                    $label = 'Buy ' . $o->buyproduct . ' @ ₹' . number_format($o->getamt) . '/-';
                    break;

                case 'Fixed Discount':
                    if ($o->discount_type == 'Percentage') {
                        $groupKey = 'fixed_percent_' . $o->value;
                        $label = 'Flat ' . $o->value . '% Off';
                    } else {
                        $groupKey = 'fixed_amount_' . $o->value;
                        $label = 'Flat ₹' . number_format($o->value) . ' Off';
                    }
                    break;

                default:
                    $groupKey = 'other_' . $o->id;
                    $label = $o->title;
                    break;
            }

            $offerGroupMap[$o->id] = $groupKey;
            $groupLabels[$groupKey] = $label;
            if (!isset($groupLogos[$groupKey]) && $o->offer_logo) {
                $groupLogos[$groupKey] = $o->offer_logo;
            }
        }

        // Build unique offer list for the slider (one per group)
        $sliderOffers = [];
        $seenGroups = [];
        foreach ($allOffers as $o) {
            $gk = $offerGroupMap[$o->id] ?? null;
            if ($gk && !isset($seenGroups[$gk])) {
                $seenGroups[$gk] = true;
                
                $resolvedLogo = $groupLogos[$gk] ?? $o->offer_logo;
                if (empty($resolvedLogo)) {
                    $resolvedLogo = ($o->type == 'Fixed Discount' && $o->discount_type == 'Percentage') 
                        ? 'Fixed Discount Percentage.png' 
                        : $o->type . '.jpeg';
                }

                $sliderOffers[] = (object)[
                    'id'         => $o->id,
                    'title'      => $groupLabels[$gk],
                    'offer_logo' => $resolvedLogo,
                    'type'       => $o->type,
                    'offer_type' => ($o->type == 'Fixed Discount' && $o->discount_type == 'Percentage') ? 'Fixed Discount Percentage' : $o->type,
                    'group_key'  => $gk,
                ];
            }
        }

        // Determine which group key is selected
        $selectedGroupKey = '';
        if ($offer_id && isset($offerGroupMap[$offer_id])) {
            $selectedGroupKey = $offerGroupMap[$offer_id];
        }

        // Get offer IDs for the selected group (all offers matching the same type+value)
        $filterOfferIds = [];
        if ($selectedGroupKey) {
            $filterOfferIds = array_keys(array_filter($offerGroupMap, fn($gk) => $gk === $selectedGroupKey));
        }

        // Query vendors who have active products with these offers OR created these offers
        $query1 = DB::table('products as p')
            ->join('master_offers as o', 'o.id', '=', 'p.offers')
            ->join('vendor_details as vd', 'vd.id', '=', 'p.vendor_id')
            ->select(
                'vd.id',
                'vd.shop_name',
                'vd.owner_name',
                'vd.mobile_number1',
                'vd.address',
                'vd.city',
                'vd.profile_image',
                'vd.state',
                'vd.pincode',
                'o.id as oid',
                'o.type as offer_type',
                'o.discount_type',
                'o.value as offer_value',
                'o.cashbacktype',
                'o.cashbackvalue',
                'o.buy',
                'o.getoffer',
                'o.buyproduct',
                'o.getamt'
            )
            ->where('o.status', 1)
            ->where('p.status', 1)
            ->where('vd.status', 1)
            ->where(function ($q) {
                $q->whereNull('vd.expired_date')
                  ->orWhereDate('vd.expired_date', '>=', now()->toDateString());
            });

        $query2 = DB::table('vendor_details as vd')
            ->join('master_offers as o', 'o.created_by_id', '=', 'vd.user_id')
            ->select(
                'vd.id',
                'vd.shop_name',
                'vd.owner_name',
                'vd.mobile_number1',
                'vd.address',
                'vd.city',
                'vd.profile_image',
                'vd.state',
                'vd.pincode',
                'o.id as oid',
                'o.type as offer_type',
                'o.discount_type',
                'o.value as offer_value',
                'o.cashbacktype',
                'o.cashbackvalue',
                'o.buy',
                'o.getoffer',
                'o.buyproduct',
                'o.getamt'
            )
            ->where('o.status', 1)
            ->where('vd.status', 1)
            ->where(function ($q) {
                $q->whereNull('vd.expired_date')
                  ->orWhereDate('vd.expired_date', '>=', now()->toDateString());
            });

        if (!empty($filterOfferIds)) {
            $query1->whereIn('o.id', $filterOfferIds);
            $query2->whereIn('o.id', $filterOfferIds);
        }

        $results = $query1->union($query2)->get();

        // Group the results by group key
        $groupedOffers = [];
        $seenVendorsInGroup = [];
        foreach ($results as $row) {
            $gk = $offerGroupMap[$row->oid] ?? 'other_' . $row->oid;
            $vendorKey = $gk . '_' . $row->id;
            if (isset($seenVendorsInGroup[$vendorKey])) {
                continue; // skip duplicate vendor in same group
            }
            $seenVendorsInGroup[$vendorKey] = true;
            $groupedOffers[$gk][] = $row;
        }

        // Build a map of group_key => comma-separated offer IDs
        $groupOfferIds = [];
        foreach ($offerGroupMap as $oid => $gk) {
            $groupOfferIds[$gk][] = $oid;
        }
        foreach ($groupOfferIds as $gk => $ids) {
            $groupOfferIds[$gk] = implode(',', $ids);
        }

        return view('frontend/offers', [
            'offer'          => $sliderOffers,
            'groupedOffers'  => $groupedOffers,
            'groupLabels'    => $groupLabels,
            'groupOfferIds'  => $groupOfferIds,
            'offer_id'       => $offer_id,
            'offer_name'     => $offer_name,
            'selectedGroupKey' => $selectedGroupKey,
            'offerGroupMap'  => $offerGroupMap,
        ]);
    }



    public function vendor_offer_products($vendor_id)
    {
        $vendor = vendorcreate::active()->find($vendor_id);
        if (!$vendor) {
            abort(404);
        }

        $offer = Offer::get();

        // Accept comma-separated offer IDs (e.g. ?ids=8,13)
        $offer_ids_param = isset($_GET['ids']) ? $_GET['ids'] : '';
        $offer_id = isset($_GET['id']) ? $_GET['id'] : '';

        $offer_name = '';
        if ($offer_ids_param != '') {
            $offerIds = array_filter(explode(',', $offer_ids_param));
            $offerObj = Offer::whereIn('id', $offerIds)->first();
        } elseif ($offer_id != '') {
            $offerIds = [$offer_id];
            $offerObj = Offer::where('id', $offer_id)->first();
        } else {
            $offerIds = [];
            $offerObj = null;
        }

        if ($offerObj) {
            if ($offerObj->type == "Buy X Get Y Free") {
                $offer_name = 'Buy ' . $offerObj->buy . ' get ' . $offerObj->getoffer . ' free';
            } elseif ($offerObj->type == "Buy X @ Y") {
                $offer_name = 'Buy ' . $offerObj->buyproduct . ' @ amount ' . $offerObj->getamt;
            } else {
                $offer_name = $offerObj->title ?: $offerObj->type;
            }
        }

        // Get products for this vendor matching any of the offer IDs
        if (!empty($offerIds)) {
            $prouctsList = $this->getProductByVendorMultipleOffers($vendor_id, $offerIds);
        } else {
            $prouctsList = $this->getProductByVendorOffers($vendor_id, '');
        }

        $attachRatings = function (&$products) {
            foreach ($products as &$product) {
                $avg = Rating::where('products_id', $product['id'])->avg('star_rating');
                $product['rating_percent'] = $avg ? ($avg / 5) * 100 : 0;
                $product['review_count'] = Rating::where('products_id', $product['id'])->count();
            }
        };

        $attachRatings($prouctsList);

        return view('frontend/vendor-offers-products', compact('offer', 'prouctsList', 'offer_id', 'vendor_id', 'offer_name'));
    }

    /**
     * Get products for a vendor matching multiple offer IDs.
     */
    private function getProductByVendorMultipleOffers($vendor_id, array $offerIds)
    {
        $productsData = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->where('p.vendor_id', $vendor_id)
            ->where(function($q) use ($offerIds) {
                $q->whereIn('p.offers', $offerIds);
                foreach ($offerIds as $id) {
                    $q->orWhereRaw("FIND_IN_SET(?, p.offers)", [$id]);
                }
            })
            ->where('p.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            })
            ->select(
                'p.id',
            'p.slug',
            'p.vendor_id',
                'p.product_name',
                'p.product_image',
                'pd.selling_price',
                'pd.retail_price',
                'c.category_name',
                'cs.category_sub_name',
                'cm.category_main_name',
                'vp.shop_name',
            'vp.slug as vendor_slug',
                'vp.profile_image',
                'pd.attributevalue2 as size',
                'pd.attributevalue1 as color',
                'pd.product_detail_image',
                'pd.quantity as stock_qty',
                'pd.low_stock_limit as low_stock_limit',
                'o.offer_logo'
            )->get();

        $resultArr = [];
        foreach ($productsData as $val) {
            $productId = $val->id;
            if (!isset($resultArr[$productId])) {
                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'stock_qty' => (int) ($val->stock_qty ?? 0),
                    'low_stock_limit' => isset($val->low_stock_limit) ? (int) $val->low_stock_limit : null,
                    'offer_image' => $val->offer_logo,
                ];
            } else {
                $resultArr[$productId]['stock_qty'] += (int) ($val->stock_qty ?? 0);
            }
        }

        return $resultArr;
    }




    // public function subCategoryShop($sub_category_id)
    // {

    //     $product = Products::where('status', 1)->where('category_sub', $sub_category_id)->get();
    //     $category_id = Category::where('id', $sub_category_id)->value('id');
    //     $sub_categories = CategorySub::where('category_id',$category_id)->where('status', 1)->get();


    //     return view('frontend/sub_category',compact('product','sub_categories'));

    // }




    public function getSideCart(Request $request)
    {
        [$cart, $cookie] = $this->cartSession($request);
        $count = $cart->getContent()->count();
        $summary = $this->buildCheckoutSummary($cart->getContent());
        $records = $summary['lines'];
        $total = $summary['items_total'];
        $response = response()->view('frontend.side_cart', compact('count', 'records', 'total', 'summary'));
        return $this->attachCartCookies($response, $cookie, $cart);
    }


    public function showCarts(Request $request)
    {
        [$cart, $cookie] = $this->cartSession($request);
        $count = $cart->getContent()->count();
        $summary = $this->buildCheckoutSummary($cart->getContent());
        $records = $summary['lines'];
        $total = $summary['items_total'];
        $response = response()->view('frontend.view_cart', compact('count', 'records', 'total', 'summary'));
        return $this->attachCartCookies($response, $cookie, $cart);
    }


    public function checkoutPage(Request $request)
    {


        [$cart, $cookie] = $this->cartSession($request);
        $count = $cart->getContent()->count();
        $records = $cart->getContent();
        $total = $cart->getTotal();
        $checkoutSummary = $this->buildCheckoutSummary($records, true);

        $customer = null;
        $shipping_addresses = collect();
        $customer_id = Session::get('customer_id');
        if ($customer_id) {
            $customer = Ecom_Customer_info::where('customer_id', $customer_id)->first();
            $shipping_addresses = Ecom_Customer_Shipping::where('customer_id', $customer_id)
                ->orderBy('is_default', 'desc')
                ->orderBy('id', 'desc')
                ->get();
        }

        $response = response()->view('frontend.checkout', compact('count', 'records', 'total', 'customer', 'checkoutSummary', 'shipping_addresses'));
        return $this->attachCartCookies($response, $cookie, $cart);
    }

    // public function checkout_store(Request $request)
    // {
    //     $request->validate([
    //         'billing_first_name' => 'required',
    //         'billing_last_name'  => 'required',
    //         'billing_phone'      => 'required',
    //         'billing_email'      => 'required|email',
    //         'billing_address'    => 'required',
    //         'billing_city'       => 'required',
    //         'billing_state'      => 'required',
    //         'billing_country'    => 'required',
    //         'billing_postcode'   => 'required',
    //     ]);

    //     /* ===============================
    //     USER / CUSTOMER LOGIC
    //     =============================== */

    //     if (auth()->check()) {

    //         // Logged in user
    //         $userId = auth()->id();

    //     } else {

    //         // Check customer already exists by mobile or email
    //         $customer = Ecom_Customer_info::where('customer_mobileno', $request->billing_phone)
    //             ->orWhere('customer_email', $request->billing_email)
    //             ->first();

    //         if (!$customer) {

    //             $customerCode = 'OXY-C' . str_pad(Ecom_Customer_info::max('id') + 1, 5, '0', STR_PAD_LEFT);

    //             $customer = Ecom_Customer_info::create([
    //                 'customer_id'        => $customerCode,
    //                 'customer_firstname' => $request->billing_first_name,
    //                 'customer_lastname'  => $request->billing_last_name,
    //                 'customer_email'     => $request->billing_email,
    //                 'customer_mobileno'  => $request->billing_phone,
    //                 'customer_password'  => base64_encode('welcome@123'), // default password
    //                 'customer_address'   => $request->billing_address,
    //                 'customer_address1'  => $request->billing_address,
    //                 'customer_city'      => $request->billing_city,
    //                 'customer_state'     => $request->billing_state,
    //                 'customer_pincode'   => $request->billing_postcode,
    //                 'customer_type'      => 'Customer',
    //             ]);
    //         }

    //         // Use customer table ID or customer_id
    //         $userId = $customer->customer_id; // OR $customer->id
    //     }

    //     /* ===============================
    //     SHIPPING LOGIC
    //     =============================== */

    //     if ($request->has('ship_to_different')) {
    //         $shipping_address = $request->shipping_address;
    //         $shipping_city    = $request->shipping_city;
    //         $shipping_state   = $request->shipping_state;
    //         $shipping_country = $request->shipping_country;
    //         $shipping_postcode= $request->shipping_postcode;

    //            ...intha edathula.. Ecom_Customer_Shipping:: model insert
    //     } else {
    //         $shipping_address = $request->billing_address;
    //         $shipping_city    = $request->billing_city;
    //         $shipping_state   = $request->billing_state;
    //         $shipping_country = $request->billing_country;
    //         $shipping_postcode= $request->billing_postcode;
    //     }

    //     /* ===============================
    //     ORDER INSERT
    //     =============================== */
    //         ...intha edathula.. ordersproduct::... ithulayum insert.. ok va
    //     Orders::create([
    //         'User_id'        => $userId,
    //         'orders_id'      => 'ORD-' . strtoupper(Str::random(8)),

    //         'firstname'      => $request->billing_first_name,
    //         'lastname'       => $request->billing_last_name,
    //         'phone'          => $request->billing_phone,
    //         'email'          => $request->billing_email,

    //         'address'        => $shipping_address,
    //         'town'           => $shipping_city,
    //         'state'          => $shipping_state,
    //         'country'        => $shipping_country,
    //         'postelcode'     => $shipping_postcode,

    //         'value'          => 100,
    //         'shipping'       => $request->shipping_method ?? 'free',
    //         'total'          => 100,
    //         'grandtotal'     => 100,

    //         'order_status'   => 'Pending',
    //         'payment_status' => 'Pending',
    //         'order_notes'    => $request->order_notes,
    //         'order_date'     => now(),
    //         'status'         => 1,
    //     ]);

    //     return redirect()->back()->with('success', 'Order placed successfully!');
    // }

    // OLD checkout logic (Ecom_Orders + Ecom_Order_product) intentionally disabled.
    // New logic stores:
    // 1) customer data in ecom_customer_info
    // 2) product-wise invoice rows in ecom_invoice (one invoice per cart line)
    // 3) one order row in ecom_order with invoice_ids (comma separated)
    public function checkout_store(Request $request)
    {
        $request->validate([
            'billing_first_name' => 'required',
            'billing_last_name' => 'nullable',
            'billing_phone' => 'required',
            'billing_email' => 'required|email',
            'billing_address' => 'required',
            'billing_city' => 'nullable',
            'billing_state' => 'required',
            'billing_country' => 'nullable',
            'billing_postcode' => 'required',
        ]);

        [$cart, $cookie] = $this->cartSession($request);
        $cartItems = $cart->getContent();
        if ($cartItems->count() === 0) {
            $response = redirect()->back()->with('error', 'Cart is empty.');
            return $this->attachCartCookies($response, $cookie, $cart);
        }

        $checkoutSummary = $this->buildCheckoutSummary($cartItems, true);
        if (empty($checkoutSummary['lines'])) {
            $response = redirect()->back()->with('error', 'No valid items found in cart.');
            return $this->attachCartCookies($response, $cookie, $cart);
        }

        $sessionCustomerId = Session::get('customer_id');
        if (!$sessionCustomerId) {
            $existingCustomer = Ecom_Customer_info::where('customer_mobileno', $request->billing_phone)->first();
            if ($existingCustomer) {
                $response = redirect('/')
                    ->with('login_mobile', $request->billing_phone)
                    ->with('login_redirect', url('/myAccount#account-orders'))
                    ->with('error', 'Please login to place your order.');
                return $this->attachCartCookies($response, $cookie, $cart);
            }
        }

        DB::beginTransaction();
        try {
            $customer = null;
            $isNewCustomer = false;

            if ($sessionCustomerId) {
                $customer = Ecom_Customer_info::where('customer_id', $sessionCustomerId)->first();
            }

            if (!$customer && $request->filled('billing_phone')) {
                $customer = Ecom_Customer_info::where('customer_mobileno', $request->billing_phone)->first();
            }

            if (!$customer && $request->filled('billing_email')) {
                $customer = Ecom_Customer_info::where('customer_email', $request->billing_email)->first();
            }

            $resolvedEmail = trim((string) (
                $request->input('billing_email')
                ?: ($request->input('email')
                ?: ($request->input('customer_email')
                ?: ($customer->customer_email ?? '')))
            ));

            $customerPayload = [
                'customer_firstname' => $request->billing_first_name ?: ($customer->customer_firstname ?? 'Customer'),
                'customer_lastname' => $request->billing_last_name ?: ($customer->customer_lastname ?? ''),
                'customer_mobileno' => $request->billing_phone ?: ($customer->customer_mobileno ?? ''),
                'customer_address' => $request->billing_address ?: ($customer->customer_address ?? ''),
                'customer_address1' => $request->input('street-address-2', $request->billing_address) ?: ($customer->customer_address1 ?? ''),
                'customer_city' => $request->billing_city ?: ($customer->customer_city ?? ($request->billing_state ?: 'Tamil Nadu')),
                'customer_state' => $request->billing_state ?: ($customer->customer_state ?? 'Tamil Nadu'),
                'customer_pincode' => $request->billing_postcode ?: ($customer->customer_pincode ?? ''),
            ];

            if (!empty($resolvedEmail)) {
                $customerPayload['customer_email'] = $resolvedEmail;
            }

            if (!$customer) {
                $customerCode = 'OXY-C' . str_pad(((int) Ecom_Customer_info::max('id')) + 1, 5, '0', STR_PAD_LEFT);
                $isNewCustomer = true;
                $customerPayload['customer_id'] = $customerCode;
                $customerPayload['customer_password'] = base64_encode(base64_encode('welcome@123'));
                $customerPayload['customer_type'] = 'Customer';
                if (empty($customerPayload['customer_email'])) {
                    $customerPayload['customer_email'] = $resolvedEmail;
                }

                $customer = Ecom_Customer_info::create($customerPayload);
            } else {
                $customer->update($customerPayload);
            }

            $customerCode = $customer->customer_id;
            Session::put('customer_id', $customerCode);
            Session::put('customer_name', (string) ($customer->customer_firstname ?? 'Customer'));

            $productIds = collect($checkoutSummary['lines'])->pluck('product_id')->map(fn($id) => (int) $id)->unique()->values()->all();
            $productMeta = DB::table('products as p')
                ->leftJoin('vendor_details as vd', 'vd.id', '=', 'p.vendor_id')
                ->whereIn('p.id', $productIds)
                ->select('p.id as product_id', 'p.vendor_id', 'vd.shop_name')
                ->get()
                ->keyBy('product_id');

            $productInvoices = [];
            $grandTotal = (float) ($checkoutSummary['grand_total'] ?? 0);
            $stockMoves = [];
            $walletCredits = [];

            foreach ($checkoutSummary['lines'] as $line) {
                $productId = (int) $line['product_id'];
                $meta = $productMeta->get($productId);
                if (!$meta || empty($meta->vendor_id)) {
                    throw new \RuntimeException('Vendor not found for product ID ' . $productId);
                }

                $vendorId = (int) $meta->vendor_id;
                $shopName = (string) ($meta->shop_name ?? 'GEN');
                $detailId = (int) ($line['detail_id'] ?? 0);
                $qty = (int) ($line['qty'] ?? 0);
                if (empty($detailId)) {
                    throw new \RuntimeException('Product variant not found for product ID ' . $productId);
                }
                if ($qty <= 0) {
                    throw new \RuntimeException('Invalid quantity for product ID ' . $productId);
                }
                $lineTotal = (float) ($line['line_total'] ?? 0);
                $lineSubtotal = (float) ($line['line_subtotal'] ?? 0);
                $taxAmount = (float) ($line['tax_amount'] ?? 0);
                $taxRate = (float) ($line['tax_rate'] ?? 0);
                $taxType = (string) ($line['tax_type'] ?? 'NA');
                $lineDiscount = (float) ($line['discount_amount'] ?? 0);
                $freeQty = (int) ($line['free_qty'] ?? 0);
                $cashbackAmount = (float) ($line['cashback_amount'] ?? 0);

                $productInvoices[] = [
                    'vendor_id' => $vendorId,
                    'shop_name' => $shopName,
                    'product_detail_ids' => !empty($detailId) ? [(int) $detailId] : [],
                    'line_qty' => $qty,
                    'free_qty' => $freeQty,
                    'line_subtotal' => $lineSubtotal,
                    'line_discount' => $lineDiscount,
                    'tax_rate' => $taxRate,
                    'tax_type' => $taxType,
                    'tax_amount' => $taxAmount,
                    'line_total' => $lineTotal,
                    'offer_id' => (int) ($line['offer_id'] ?? 0),
                    'offer_title' => (string) ($line['offer_title'] ?? ''),
                    'offer_type' => (string) ($line['offer_type'] ?? ''),
                    'cashback_amount' => $cashbackAmount,
                ];
                $stockMoves[] = [
                    'detail_id' => (int) $detailId,
                    'qty' => (int) ($line['stock_reduction_qty'] ?? $qty),
                ];

                if ($cashbackAmount > 0) {
                    $walletCredits[] = [
                        'customer_id' => $customerCode,
                        'product_id' => $productId,
                        'detail_id' => $detailId,
                        'offer_id' => (int) ($line['offer_id'] ?? 0),
                        'offer_title' => (string) ($line['offer_title'] ?? ''),
                        'amount' => round($cashbackAmount, 2),
                    ];
                }
            }

            $stockByDetail = [];
            foreach ($stockMoves as $move) {
                $detailId = (int) $move['detail_id'];
                $stockByDetail[$detailId] = ($stockByDetail[$detailId] ?? 0) + (int) $move['qty'];
            }

            foreach ($stockByDetail as $detailId => $qtyToReduce) {
                $detail = ProductsDetails::where('id', $detailId)->lockForUpdate()->first();
                if (!$detail) {
                    throw new \RuntimeException('Stock detail not found for variant ID ' . $detailId);
                }

                $availableQty = (int) $detail->quantity;
                if ($availableQty < (int) $qtyToReduce) {
                    throw new \RuntimeException('Insufficient stock for product variant. Available: ' . $availableQty . ', Requested: ' . (int) $qtyToReduce);
                }

                $detail->decrement('quantity', (int) $qtyToReduce);
            }

            $invoiceIds = [];
            $vendorIds = [];

            foreach ($productInvoices as $lineInvoice) {
                $invoiceId = $this->generateUniqueInvoiceId($lineInvoice['shop_name']);
                $invoiceIds[] = $invoiceId;
                $vendorIds[] = (int) $lineInvoice['vendor_id'];

                DB::table('ecom_invoice')->insert([
                    'invoice_id' => $invoiceId,
                    'customer_id' => $customerCode,
                    'vendor_id' => (int) $lineInvoice['vendor_id'],
                    'product_detail_ids' => implode(',', array_unique($lineInvoice['product_detail_ids'])),
                    'status' => 'Pending',
                    'line_discount' => (float) ($lineInvoice['line_discount'] ?? 0),
                    'line_qty' => (int) ($lineInvoice['line_qty'] ?? 1),
                    'free_qty' => (int) ($lineInvoice['free_qty'] ?? 0),
                    'line_subtotal' => (float) ($lineInvoice['line_subtotal'] ?? 0),
                    'tax_rate' => (float) ($lineInvoice['tax_rate'] ?? 0),
                    'tax_type' => (string) ($lineInvoice['tax_type'] ?? 'NA'),
                    'tax_amount' => (float) ($lineInvoice['tax_amount'] ?? 0),
                    'offer_id' => !empty($lineInvoice['offer_id']) ? (int) $lineInvoice['offer_id'] : null,
                    'offer_title' => (string) ($lineInvoice['offer_title'] ?? ''),
                    'offer_type' => (string) ($lineInvoice['offer_type'] ?? ''),
                    'cashback_amount' => (float) ($lineInvoice['cashback_amount'] ?? 0),
                    'total_amount' => $lineInvoice['line_total'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $orderId = $this->generateUniqueOrderId();

            DB::table('ecom_order')->insert([
                'order_id' => $orderId,
                'customer_id' => $customerCode,
                'invoice_ids' => implode(',', $invoiceIds),
                'vendor_ids' => implode(',', array_unique($vendorIds)),
                'status' => 'Pending',
                'payment_type' => $request->payment_method ?? 'Cash On Delivery',
                'total_discount' => (float) ($checkoutSummary['discount_total'] ?? 0),
                'sub_total' => (float) ($checkoutSummary['subtotal'] ?? 0),
                'tax_amount' => (float) ($checkoutSummary['tax_total'] ?? 0),
                'delivery_charge' => (float) ($checkoutSummary['delivery_charge'] ?? 0),
                'total_amount' => $grandTotal,
                'order_notes' => $request->input('order_notes', $request->input('order-notes')),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $legacyOrder = new Ecom_Orders();
            $legacyOrder->order_id = $orderId;
            $legacyOrder->delivery_type = 'Normal';
            $legacyOrder->customer_id = $customerCode;
            $legacyOrder->customer_firstname = $request->billing_first_name ?: ($customer->customer_firstname ?? 'Customer');
            $legacyOrder->customer_lastname = $request->billing_last_name ?: ($customer->customer_lastname ?? '');
            $legacyOrder->customer_company_name = $request->input('billing_company', '');
            $legacyOrder->customer_email = !empty($resolvedEmail) ? $resolvedEmail : ($customer->customer_email ?? null);
            $legacyOrder->customer_mobileno = $request->billing_phone ?: ($customer->customer_mobileno ?? '');
            $legacyOrder->customer_address = $request->billing_address ?: ($customer->customer_address ?? '');
            $legacyOrder->customer_address1 = $request->input('street-address-2', $request->billing_address) ?: ($customer->customer_address1 ?? '');
            $legacyOrder->customer_city = $request->billing_city ?: ($customer->customer_city ?? ($request->billing_state ?: 'Tamil Nadu'));
            $legacyOrder->customer_state = $request->billing_state ?: ($customer->customer_state ?? 'Tamil Nadu');
            $legacyOrder->customer_pincode = $request->billing_postcode ?: ($customer->customer_pincode ?? '');
            $legacyOrder->payment_type = $request->payment_method ?? 'Cash On Delivery';
            $legacyOrder->discount_amount = (float) ($checkoutSummary['discount_total'] ?? 0);
            $legacyOrder->shipping_charge = (float) ($checkoutSummary['delivery_charge'] ?? 0);
            $legacyOrder->gst_charge = (float) ($checkoutSummary['tax_total'] ?? 0);
            $legacyOrder->total_amount = (float) ($checkoutSummary['subtotal'] ?? 0);
            $legacyOrder->grand_total = (float) $grandTotal;
            $legacyOrder->coupon_code = $request->input('coupon_code', '');
            $legacyOrder->order_status = 'Pending';
            $legacyOrder->payment_status = 'Pending';
            $legacyOrder->order_date = now();
            $legacyOrder->save();

            if ($request->payment_method === 'onlinepayment' && $request->has('razorpay_payment_id') && !empty($request->razorpay_payment_id)) {
                $payment = new \App\Models\Payment();
                $payment->order_id = $orderId;
                $payment->razorpay_payment_id = $request->razorpay_payment_id;
                $payment->razorpay_signature = $request->razorpay_signature;
                $payment->amount = $grandTotal;
                $payment->status = 'Captured';
                $payment->payment_data = json_encode($request->all());
                $payment->save();

                $legacyOrder->payment_status = 'Completed';
                $legacyOrder->order_status = 'Processing';
                $legacyOrder->save();

                DB::table('ecom_order')->where('order_id', $orderId)->update([
                    'status' => 'Processing'
                ]);
            }

            foreach ($checkoutSummary['lines'] as $line) {
                $productId = (int) ($line['product_id'] ?? 0);
                $detailId = (int) ($line['detail_id'] ?? 0);
                $qty = (int) ($line['qty'] ?? 0);
                $unitPrice = (float) ($line['unit_price'] ?? 0);
                $lineTotal = (float) ($line['line_total'] ?? 0);

                if ($detailId <= 0 || $qty <= 0) {
                    continue;
                }

                $detail = ProductsDetails::where('id', $detailId)->first();
                $product = Products::where('id', $productId)->first();

                $image = '';
                if ($detail && !empty($detail->product_detail_image)) {
                    $decoded = json_decode($detail->product_detail_image, true);
                    if (is_array($decoded) && !empty($decoded[0])) {
                        $image = (string) $decoded[0];
                    }
                }
                if ($image === '' && $product && !empty($product->product_image)) {
                    $image = (string) $product->product_image;
                }

                $orderProduct = new Ecom_Order_product();
                $orderProduct->product_gstin = $product ? $product->gst_id : null;
                $orderProduct->order_id = $orderId;
                $orderProduct->product_id = $detailId;
                $orderProduct->product_name = (string) ($line['name'] ?? 'Product');
                $orderProduct->product_image = $image;
                $orderProduct->product_size = $detail ? (string) ($detail->attributevalue2 ?? '') : '';
                $orderProduct->product_quantity = $qty;
                $orderProduct->product_price = $unitPrice;
                $orderProduct->total_price = $lineTotal;
                $orderProduct->order_status = 'Pending';
                $orderProduct->save();
            }

            foreach ($walletCredits as $walletCredit) {
                DB::table('ecom_customer_wallet_transactions')->insert([
                    'customer_id' => $walletCredit['customer_id'],
                    'order_id' => $orderId,
                    'product_id' => $walletCredit['product_id'],
                    'product_detail_id' => $walletCredit['detail_id'],
                    'offer_id' => $walletCredit['offer_id'] ?: null,
                    'offer_title' => $walletCredit['offer_title'],
                    'type' => 'cashback_credit',
                    'amount' => $walletCredit['amount'],
                    'status' => 'pending',
                    'remarks' => 'Cashback pending (credited after delivery and return/replace period completes)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
            [$cart, $cookie] = $this->cartSession($request);
            $cart->clear();

            // Send order confirmation email
            $recipientEmail = !empty($resolvedEmail) ? $resolvedEmail : ($customer->customer_email ?? ($legacyOrder->customer_email ?? null));
            $this->sendOrderConfirmationEmail($orderId, $recipientEmail);

            $message = 'Order placed successfully! Order ID: ' . $orderId;
            if ($isNewCustomer) {
                $message .= ' Account created. Default password: welcome@123';
            }

            $response = redirect()->to(route('myAccount') . '#account-orders')
                ->with('success', $message)
                ->with('order_placed_success', true)
                ->with('order_placed_id', $orderId)
                ->with('order_placed_message', $message);
            return $this->attachCartCookies($response, $cookie, $cart);
        } catch (\Throwable $e) {
            DB::rollBack();
            $response = redirect()->back()->with('error', 'Checkout failed: ' . $e->getMessage());
            return $this->attachCartCookies($response, $cookie ?? null, $cart ?? Cart::session('default'));
        }
    }


    private function generateUniqueInvoiceId(string $shopName): string
    {
        $letters = preg_replace('/[^A-Za-z]/', '', strtoupper($shopName));
        $shopCode = substr($letters, 0, 3);
        $shopCode = str_pad($shopCode, 3, 'X');

        do {
            $invoiceId = 'INV' . $shopCode . now()->format('ymdHis') . strtoupper(Str::random(4));
        } while (DB::table('ecom_invoice')->where('invoice_id', $invoiceId)->exists());

        return $invoiceId;
    }

    private function generateUniqueOrderId(): string
    {
        do {
            $orderId = 'ORD' . now()->format('ymdHis') . strtoupper(Str::random(4));
        } while (DB::table('ecom_order')->where('order_id', $orderId)->exists());

        return $orderId;
    }

    public function downloadInvoice($id)
    {
        $customerId = Session::get('customer_id');
        if (!$customerId) {
            return redirect('/home');
        }

        $newOrder = DB::table('ecom_order')
            ->where(function($q) use ($id) {
                $q->where('id', $id)->orWhere('order_id', $id);
            })
            ->where('customer_id', $customerId)
            ->first();

        if ($newOrder) {
            $invoiceIds = collect(explode(',', (string) $newOrder->invoice_ids))
                ->map(fn($val) => trim($val))
                ->filter()
                ->values();

            $invoiceRows = $invoiceIds->isNotEmpty()
                ? DB::table('ecom_invoice')->whereIn('invoice_id', $invoiceIds)->get()
                : collect();

            $productDetailIds = $invoiceRows->flatMap(function ($invoice) {
                return collect(explode(',', (string) $invoice->product_detail_ids))
                    ->map(fn($val) => (int) trim($val))
                    ->filter();
            })->unique()->values();

            $detailRows = $productDetailIds->isNotEmpty()
                ? DB::table('products_details as pd')
                    ->leftJoin('products as p', 'p.id', '=', 'pd.products_id')
                    ->whereIn('pd.id', $productDetailIds)
                    ->select(
                        'pd.id as detail_id',
                        'p.product_name',
                        'pd.selling_price',
                        'pd.attributevalue2 as product_size'
                    )
                    ->get()
                    ->keyBy('detail_id')
                : collect();

            $mappedItems = [];
            foreach ($invoiceRows as $invoiceRow) {
                $lineDetails = collect(explode(',', (string) $invoiceRow->product_detail_ids))
                    ->map(fn($val) => (int) trim($val))
                    ->filter()
                    ->values();
                $lineQty = max(1, (int) ($invoiceRow->line_qty ?? 1));
                $lineSubtotal = (float) ($invoiceRow->line_subtotal ?? $invoiceRow->total_amount ?? 0);
                $lineTaxAmount = (float) ($invoiceRow->tax_amount ?? 0);
                $lineTaxRate = (float) ($invoiceRow->tax_rate ?? 0);
                $lineTaxType = (string) ($invoiceRow->tax_type ?? 'NA');
                $lineTotal = (float) ($invoiceRow->total_amount ?? 0);

                if ($lineDetails->isEmpty()) {
                    $mappedItems[] = [
                        'name' => 'Order Item',
                        'hsn' => '-',
                        'price' => $lineQty > 0 ? ($lineTotal / $lineQty) : $lineTotal,
                        'qty' => $lineQty,
                        'net' => $lineSubtotal,
                        'tax_rate' => $lineTaxRate,
                        'tax_type' => $lineTaxType,
                        'tax_amt' => $lineTaxAmount,
                        'total' => $lineTotal,
                    ];
                    continue;
                }

                foreach ($lineDetails as $detailId) {
                    $product = $detailRows->get($detailId);
                    $amount = $lineQty > 0 ? ($lineTotal / $lineQty) : (float) ($product->selling_price ?? $lineTotal);
                    $name = (string) ($product->product_name ?? 'Order Item');
                    $size = (string) ($product->product_size ?? '');

                    if ($size !== '') {
                        $name .= ' (' . $size . ')';
                    }

                    $mappedItems[] = [
                        'name' => $name,
                        'hsn' => '-',
                        'price' => $amount,
                        'qty' => $lineQty,
                        'net' => $lineSubtotal,
                        'tax_rate' => $lineTaxRate,
                        'tax_type' => $lineTaxType,
                        'tax_amt' => $lineTaxAmount,
                        'total' => $lineTotal,
                    ];
                }
            }

            $customer = Ecom_Customer_info::where('customer_id', $customerId)->first();
            $orderDate = $newOrder->created_at ? Carbon::parse($newOrder->created_at) : now();
            $grandTotal = (float) $newOrder->total_amount;
            $taxTotal = (float) $invoiceRows->sum('tax_amount');

            $data = [
                'seller' => [
                    'name' => 'Trymenow',
                    'address' => 'India',
                    'pan' => '-',
                    'gst' => '-',
                ],
                'invoice' => [
                    'order_no' => $newOrder->order_id,
                    'invoice_no' => $invoiceIds->first() ?? $newOrder->order_id,
                    'order_date' => $orderDate->format('d-m-Y'),
                    'invoice_date' => now()->format('d-m-Y'),
                ],
                'billing' => [
                    'name' => trim((string) (($customer->customer_firstname ?? '') . ' ' . ($customer->customer_lastname ?? ''))),
                    'address' => (string) ($customer->customer_address ?? ''),
                    'city' => (string) ($customer->customer_city ?? ''),
                    'pincode' => (string) ($customer->customer_pincode ?? ''),
                    'state_code' => (string) ($customer->customer_state ?? ''),
                ],
                'shipping' => [
                    'name' => trim((string) (($customer->customer_firstname ?? '') . ' ' . ($customer->customer_lastname ?? ''))),
                    'address' => (string) ($customer->customer_address1 ?? $customer->customer_address ?? ''),
                    'city' => (string) ($customer->customer_city ?? ''),
                    'pincode' => (string) ($customer->customer_pincode ?? ''),
                    'state_code' => (string) ($customer->customer_state ?? ''),
                ],
                'items' => $mappedItems,
                'summary' => [
                    'tax' => $taxTotal,
                    'grand' => $grandTotal,
                    'words' => $this->amountInWords($grandTotal),
                ],
            ];

            $pdf = Pdf::loadView('frontend.invoice', $data);
            return $pdf->download('invoice-' . $newOrder->order_id . '.pdf');
        }

        $order = Ecom_Orders::where(function($q) use ($id) {
                $q->where('id', $id)->orWhere('order_id', $id);
            })
            ->where('customer_id', $customerId)
            ->first();

        if (!$order) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        $customer = Ecom_Customer_info::where('customer_id', $order->customer_id)->first();
        $items = Ecom_Order_product::where('order_id', $order->order_id)->get();

        $mappedItems = $items->map(function ($item) {
            $net = (float) $item->product_price * (int) $item->product_quantity;

            return [
                'name' => $item->product_name,
                'hsn' => $item->product_gstin ?? '-',
                'price' => (float) $item->product_price,
                'qty' => (int) $item->product_quantity,
                'net' => $net,
                'tax_rate' => 0,
                'tax_type' => 'NA',
                'tax_amt' => 0,
                'total' => $net,
            ];
        });

        $grandTotal = (float) $mappedItems->sum('total');
        $data = [
            'seller' => [
                'name' => 'Trymenow',
                'address' => 'India',
                'pan' => '-',
                'gst' => '-',
            ],
            'invoice' => [
                'order_no' => $order->order_id,
                'invoice_no' => $order->order_id,
                'order_date' => Carbon::parse($order->order_date)->format('d-m-Y'),
                'invoice_date' => now()->format('d-m-Y'),
            ],
            'billing' => [
                'name' => trim((string) (($customer->customer_firstname ?? '') . ' ' . ($customer->customer_lastname ?? ''))),
                'address' => (string) ($order->customer_address ?? ''),
                'city' => (string) ($order->customer_city ?? ''),
                'pincode' => (string) ($order->customer_pincode ?? ''),
                'state_code' => (string) ($order->customer_state ?? ''),
            ],
            'shipping' => [
                'name' => trim((string) (($order->customer_firstname ?? '') . ' ' . ($order->customer_lastname ?? ''))),
                'address' => (string) ($order->customer_address1 ?? ''),
                'city' => (string) ($order->customer_city ?? ''),
                'pincode' => (string) ($order->customer_pincode ?? ''),
                'state_code' => (string) ($order->customer_state ?? ''),
            ],
            'items' => $mappedItems,
            'summary' => [
                'tax' => 0,
                'grand' => $grandTotal,
                'words' => $this->amountInWords($grandTotal),
            ],
        ];

        $pdf = Pdf::loadView('frontend.invoice', $data);
        return $pdf->download('invoice-' . $order->order_id . '.pdf');
    }

    public function sendOrderConfirmationEmail($orderId, $customerEmail = null)
    {
        try {
            $order = DB::table('ecom_order')->where('order_id', $orderId)->first();
            $legacyOrder = Ecom_Orders::where('order_id', $orderId)->first();
            $customer = null;

            $customerId = $order->customer_id ?? ($legacyOrder->customer_id ?? null);
            if ($customerId) {
                $customer = Ecom_Customer_info::where('customer_id', $customerId)->first();
            }

            $email = trim((string) ($customerEmail ?: ($legacyOrder->customer_email ?? ($customer->customer_email ?? ''))));
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Log::warning("Order confirmation email skipped for order {$orderId}: invalid or empty email '{$email}'");
                return false;
            }

            Log::info("Attempting to send order confirmation email for order {$orderId} to {$email}");

            $orderProducts = Ecom_Order_product::where('order_id', $orderId)->get();
            $productList = [];
            foreach ($orderProducts as $item) {
                $productList[] = [
                    'name' => (string) ($item->product_name ?? 'Product'),
                    'size' => (string) ($item->product_size ?? ''),
                    'qty' => (int) ($item->product_quantity ?? 1),
                    'price' => (float) ($item->product_price ?? 0),
                    'total' => (float) ($item->total_price ?? 0),
                ];
            }

            if (empty($productList) && $order && !empty($order->invoice_ids)) {
                $invoiceIds = array_filter(array_map('trim', explode(',', $order->invoice_ids)));
                if (!empty($invoiceIds)) {
                    $invoices = DB::table('ecom_invoice')->whereIn('invoice_id', $invoiceIds)->get();
                    foreach ($invoices as $inv) {
                        $productList[] = [
                            'name' => 'Order Item (' . $inv->invoice_id . ')',
                            'size' => '',
                            'qty' => (int) ($inv->line_qty ?? 1),
                            'price' => (float) ($inv->line_subtotal ?? $inv->total_amount),
                            'total' => (float) ($inv->total_amount ?? 0),
                        ];
                    }
                }
            }

            $orderDate = $order ? $order->created_at : ($legacyOrder ? $legacyOrder->order_date : now());
            $customerName = trim((string) (($legacyOrder->customer_firstname ?? $customer->customer_firstname ?? '') . ' ' . ($legacyOrder->customer_lastname ?? $customer->customer_lastname ?? '')));
            if ($customerName === '') {
                $customerName = 'Customer';
            }

            $orderData = [
                'order_id' => $orderId,
                'order_date' => $orderDate ?: now(),
                'customer_name' => $customerName,
                'mobile' => $legacyOrder->customer_mobileno ?? ($customer->customer_mobileno ?? ''),
                'address' => $legacyOrder->customer_address ?? ($customer->customer_address ?? ''),
                'address1' => $legacyOrder->customer_address1 ?? ($customer->customer_address1 ?? ''),
                'city' => $legacyOrder->customer_city ?? ($customer->customer_city ?? ''),
                'state' => $legacyOrder->customer_state ?? ($customer->customer_state ?? ''),
                'pincode' => $legacyOrder->customer_pincode ?? ($customer->customer_pincode ?? ''),
                'payment_type' => $order->payment_type ?? ($legacyOrder->payment_type ?? 'Cash On Delivery'),
                'total_amount' => (float) ($order->sub_total ?? ($legacyOrder->total_amount ?? 0)),
                'discount_amount' => (float) ($order->total_discount ?? ($legacyOrder->discount_amount ?? 0)),
                'shipping_charge' => (float) ($order->delivery_charge ?? ($legacyOrder->shipping_charge ?? 0)),
                'gst_charge' => (float) ($order->tax_amount ?? ($legacyOrder->gst_charge ?? 0)),
                'grand_total' => (float) ($order->total_amount ?? ($legacyOrder->grand_total ?? 0)),
                'products' => $productList,
            ];

            Mail::to($email)->send(new OrderMail($orderData));
            Log::info("Order confirmation email successfully sent for order {$orderId} to {$email}");
            return true;
        } catch (\Throwable $e) {
            Log::error('Order confirmation email failed for order ' . $orderId . ': ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return false;
        }
    }

    public function resendOrderEmail($id)
    {
        $customerId = Session::get('customer_id');
        if (!$customerId) {
            return redirect('/home');
        }

        $order = DB::table('ecom_order')
            ->where(function($q) use ($id) {
                $q->where('id', $id)->orWhere('order_id', $id);
            })
            ->where('customer_id', $customerId)
            ->first();

        if (!$order) {
            $legacyOrder = Ecom_Orders::where(function($q) use ($id) {
                $q->where('id', $id)->orWhere('order_id', $id);
            })
            ->where('customer_id', $customerId)
            ->first();
            $orderId = $legacyOrder ? $legacyOrder->order_id : null;
        } else {
            $orderId = $order->order_id;
        }

        if (!$orderId) {
            return redirect()->back()->with('error', 'Order not found.');
        }

        $sent = $this->sendOrderConfirmationEmail($orderId);
        if ($sent) {
            return redirect()->back()->with('success', 'Confirmation email sent successfully for order #' . $orderId . '!');
        } else {
            return redirect()->back()->with('error', 'Unable to send email. Please check server mail settings.');
        }
    }

    public function cancelInvoice(Request $request, string $invoiceId)
    {
        $customerId = Session::get('customer_id');
        if (!$customerId) {
            return redirect('/home');
        }

        $invoice = DB::table('ecom_invoice')
            ->where('invoice_id', $invoiceId)
            ->where('customer_id', $customerId)
            ->first();

        if (!$invoice) {
            return redirect()->back()->with('error', 'Order invoice not found.');
        }

        $status = strtolower((string) ($invoice->status ?? 'pending'));
        $orderRow = DB::table('ecom_order')
            ->where('customer_id', $customerId)
            ->whereRaw("FIND_IN_SET(?, invoice_ids)", [$invoiceId])
            ->first();
        $orderStatus = strtolower(trim((string) ($orderRow->status ?? '')));
        $disallowedStatuses = ['dispatch', 'dispatched', 'shipped', 'shipping', 'ship', 'delivery', 'delivered', 'cancel', 'canceled', 'cancelled', 'return', 'returned', 'closed', 'completed'];

        if (!in_array($status, ['pending', 'accept', 'accepted'], true)
            || in_array($status, $disallowedStatuses, true)
            || in_array($orderStatus, $disallowedStatuses, true)) {
            return redirect()->back()->with('error', 'Dispatched or delivered orders cannot be cancelled.');
        }

        DB::table('ecom_invoice')
            ->where('invoice_id', $invoiceId)
            ->update([
                'status' => 'Cancel',
                'updated_at' => now(),
            ]);

        $detailIds = collect(explode(',', (string) ($invoice->product_detail_ids ?? '')))
            ->map(fn($val) => (int) trim($val))
            ->filter()
            ->values();

        $orderRow = DB::table('ecom_order')
            ->where('customer_id', $customerId)
            ->whereRaw("FIND_IN_SET(?, invoice_ids)", [$invoiceId])
            ->first();

        if ($orderRow && $detailIds->isNotEmpty()) {
            DB::table('ecom_order_product')
                ->where('order_id', $orderRow->order_id)
                ->whereIn('product_id', $detailIds->all())
                ->update(['order_status' => 'Cancel']);

            DB::table('ecom_order_info')
                ->where('order_id', $orderRow->order_id)
                ->update(['order_status' => 'Cancel']);
        }

        $this->syncOrderStatusByInvoice($customerId, $invoiceId);
        return redirect()->to(route('myAccount') . '#account-orders')->with('success', 'Order cancelled successfully.');
    }

    public function returnInvoice(Request $request, string $invoiceId)
    {
        $customerId = Session::get('customer_id');
        if (!$customerId) {
            return redirect('/home');
        }

        $invoice = DB::table('ecom_invoice')
            ->where('invoice_id', $invoiceId)
            ->where('customer_id', $customerId)
            ->first();

        if (!$invoice) {
            return redirect()->back()->with('error', 'Order invoice not found.');
        }

        $status = strtolower((string) ($invoice->status ?? 'pending'));
        if (!in_array($status, ['delivery', 'delivered'], true)) {
            return redirect()->back()->with('error', 'Return is available only after delivery.');
        }

        $detailIds = collect(explode(',', (string) ($invoice->product_detail_ids ?? '')))
            ->map(fn($val) => (int) trim($val))
            ->filter()
            ->values();

        $detailRows = $detailIds->isNotEmpty()
            ? DB::table('products_details')->whereIn('id', $detailIds)->select('return_replace', 'r_days')->get()
            : collect();

        $maxReturnDays = 0;
        foreach ($detailRows as $row) {
            $rr = (int) ($row->return_replace ?? 0);
            $days = (int) ($row->r_days ?? 0);
            if (!in_array($rr, [0, 4], true) && $days > $maxReturnDays) {
                $maxReturnDays = $days;
            }
        }

        if ($maxReturnDays <= 0) {
            return redirect()->back()->with('error', 'Return is not available for this product.');
        }

        $deliveredAt = $invoice->updated_at ? Carbon::parse($invoice->updated_at) : null;
        if (!$deliveredAt || now()->greaterThan($deliveredAt->copy()->addDays($maxReturnDays)->endOfDay())) {
            return redirect()->back()->with('error', 'Return window has expired.');
        }

        $requestType = $request->input('request_type', 'Return');
        $reason = $request->input('reason', '');
        $newStatus = ($requestType === 'Replacement') ? 'Replacement' : 'Return';

        DB::table('ecom_invoice')
            ->where('invoice_id', $invoiceId)
            ->update([
                'status' => $newStatus,
                'updated_at' => now(),
            ]);

        DB::table('ecom_return_requests')->insert([
            'invoice_id' => $invoiceId,
            'customer_id' => $customerId,
            'request_type' => $requestType,
            'reason' => $reason,
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $detailIds = collect(explode(',', (string) ($invoice->product_detail_ids ?? '')))
            ->map(fn($val) => (int) trim($val))
            ->filter()
            ->values();

        $orderRow = DB::table('ecom_order')
            ->where('customer_id', $customerId)
            ->whereRaw("FIND_IN_SET(?, invoice_ids)", [$invoiceId])
            ->first();

        if ($orderRow && $detailIds->isNotEmpty()) {
            DB::table('ecom_order_product')
                ->where('order_id', $orderRow->order_id)
                ->whereIn('product_id', $detailIds->all())
                ->update(['order_status' => $newStatus]);

            DB::table('ecom_order_info')
                ->where('order_id', $orderRow->order_id)
                ->update(['order_status' => $newStatus]);
        }

        $this->syncOrderStatusByInvoice($customerId, $invoiceId);
        return redirect()->to(route('myAccount') . '#account-orders')->with('success', $requestType . ' request submitted successfully.');
    }

    private function syncOrderStatusByInvoice(string $customerId, string $invoiceId): void
    {
        $order = DB::table('ecom_order')
            ->where('customer_id', $customerId)
            ->whereRaw("FIND_IN_SET(?, invoice_ids)", [$invoiceId])
            ->first();

        if (!$order) {
            return;
        }

        $invoiceIds = collect(explode(',', (string) ($order->invoice_ids ?? '')))
            ->map(fn($val) => trim($val))
            ->filter()
            ->values();

        if ($invoiceIds->isEmpty()) {
            return;
        }

        $statuses = DB::table('ecom_invoice')
            ->whereIn('invoice_id', $invoiceIds)
            ->pluck('status')
            ->map(fn($s) => strtolower((string) $s))
            ->values();

        if ($statuses->every(fn($s) => in_array($s, ['cancel', 'return'], true))) {
            DB::table('ecom_order')->where('id', $order->id)->update(['status' => 'Closed', 'updated_at' => now()]);
            return;
        }

        if ($statuses->contains('pending')) {
            DB::table('ecom_order')->where('id', $order->id)->update(['status' => 'Pending', 'updated_at' => now()]);
            return;
        }

        if ($statuses->contains(fn($s) => in_array($s, ['accept', 'accepted'], true))) {
            DB::table('ecom_order')->where('id', $order->id)->update(['status' => 'Accept', 'updated_at' => now()]);
            return;
        }

        if ($statuses->contains(fn($s) => in_array($s, ['dispatch', 'dispatched'], true))) {
            DB::table('ecom_order')->where('id', $order->id)->update(['status' => 'Dispatch', 'updated_at' => now()]);
            return;
        }

        if ($statuses->every(fn($s) => in_array($s, ['delivery', 'delivered'], true))) {
            DB::table('ecom_order')->where('id', $order->id)->update(['status' => 'Delivered', 'updated_at' => now()]);
        }
    }

    private function getCustomerOrderSummaries(string $customerId)
    {
        $newOrders = DB::table('ecom_order')
            ->where('customer_id', $customerId)
            ->orderByDesc('id')
            ->get();

        if ($newOrders->isNotEmpty()) {
            $allInvoiceIds = $newOrders->flatMap(function ($order) {
                return collect(explode(',', (string) $order->invoice_ids))
                    ->map(fn($val) => trim($val))
                    ->filter();
            })->unique()->values();

            $invoiceRows = $allInvoiceIds->isNotEmpty()
                ? DB::table('ecom_invoice')
                    ->whereIn('invoice_id', $allInvoiceIds)
                    ->get()
                    ->keyBy('invoice_id')
                : collect();

            $allProductDetailIds = $invoiceRows->flatMap(function ($invoice) {
                return collect(explode(',', (string) $invoice->product_detail_ids))
                    ->map(fn($val) => (int) trim($val))
                    ->filter();
            })->unique()->values();

            $productDetails = $allProductDetailIds->isNotEmpty()
                ? DB::table('products_details as pd')
                    ->leftJoin('products as p', 'p.id', '=', 'pd.products_id')
                    ->whereIn('pd.id', $allProductDetailIds)
                    ->select(
                        'pd.id as detail_id',
                        'p.product_name',
                        'p.product_image as main_product_image',
                        'pd.product_detail_image',
                        'pd.selling_price',
                        'pd.attributevalue1 as product_color',
                        'pd.attributevalue2 as product_size',
                        'pd.return_replace',
                        'pd.r_days'
                    )
                    ->get()
                    ->keyBy('detail_id')
                : collect();

            $legacyOrderProducts = DB::table('ecom_order_product')
                ->whereIn('order_id', $newOrders->pluck('order_id')->filter()->values())
                ->whereIn('product_id', $allProductDetailIds)
                ->select('order_id', 'product_id', 'order_status')
                ->get()
                ->groupBy('order_id');

            return $newOrders->map(function ($order) use ($invoiceRows, $productDetails, $legacyOrderProducts) {
                $invoiceIds = collect(explode(',', (string) $order->invoice_ids))
                    ->map(fn($val) => trim($val))
                    ->filter()
                    ->values();

                $invoiceDetails = [];
                foreach ($invoiceIds as $invoiceId) {
                    $invoice = $invoiceRows->get($invoiceId);
                    if (!$invoice) {
                        continue;
                    }

                    $normalizeReturnReplace = function ($value): int {
                        $raw = is_null($value) ? '' : (string) $value;
                        if (is_numeric($raw)) {
                            return (int) $raw;
                        }
                        $normalized = strtolower(trim($raw));
                        if ($normalized === 'return') {
                            return 2;
                        }
                        if ($normalized === 'replacement') {
                            return 3;
                        }
                        if (in_array($normalized, ['return/replacement', 'return & replacement', 'return and replacement'], true)) {
                            return 1;
                        }
                        if (in_array($normalized, ['na', 'n/a', 'none'], true)) {
                            return 4;
                        }
                        return 1;
                    };

                    $lineProducts = collect(explode(',', (string) $invoice->product_detail_ids))
                        ->map(fn($val) => (int) trim($val))
                        ->filter()
                        ->map(function ($detailId) use ($productDetails, $normalizeReturnReplace) {
                            $detail = $productDetails->get($detailId);
                            if (!$detail) {
                                return null;
                            }
                            $productImage = '';
                            $rawImage = $detail->product_detail_image ?? '';
                            if (is_string($rawImage) && $rawImage !== '') {
                                $decodedImage = json_decode($rawImage, true);
                                if (is_array($decodedImage)) {
                                    $productImage = (string) (collect($decodedImage)->first() ?? '');
                                } else {
                                    $productImage = trim((string) $rawImage, '[]"\'' . " \t\n\r\0\x0B");
                                }
                            }

                            if (empty($productImage) && !empty($detail->main_product_image)) {
                                $productImage = (string) $detail->main_product_image;
                            }

                            return (object) [
                                'detail_id' => (int) $detailId,
                                'product_name' => (string) ($detail->product_name ?? 'Product'),
                                'product_image' => $productImage,
                                'product_color' => (string) ($detail->product_color ?? ''),
                                'product_size' => (string) ($detail->product_size ?? ''),
                                'product_price' => (float) ($detail->selling_price ?? 0),
                                'return_replace' => $normalizeReturnReplace($detail->return_replace ?? 0),
                                'return_days' => (int) ($detail->r_days ?? 0),
                            ];
                        })
                        ->filter()
                        ->values();

                    $status = (string) ($invoice->status ?? 'Pending');
                    $normalizedStatus = strtolower(trim($status));
                    $lineQty = max(1, (int) ($invoice->line_qty ?? 1));
                    $lineTax = (float) ($invoice->tax_amount ?? 0);
                    $lineTaxRate = (float) ($invoice->tax_rate ?? 0);
                    $lineTaxType = (string) ($invoice->tax_type ?? 'NA');

                    $legacyStatuses = collect();
                    $legacyRows = $legacyOrderProducts->get($order->order_id, collect());
                    if ($legacyRows->isNotEmpty()) {
                        $legacyStatuses = $legacyRows
                            ->whereIn('product_id', $lineProducts->pluck('detail_id')->all())
                            ->pluck('order_status')
                            ->map(fn($s) => strtolower((string) $s))
                            ->values();
                    }

                    if ($legacyStatuses->isNotEmpty()) {
                        $derivedStatus = $normalizedStatus;
                        if ($legacyStatuses->every(fn($s) => in_array($s, ['cancel', 'return'], true))) {
                            $derivedStatus = $legacyStatuses->contains('return') ? 'return' : 'cancel';
                        } elseif ($legacyStatuses->contains('pending')) {
                            $derivedStatus = 'pending';
                        } elseif ($legacyStatuses->contains(fn($s) => in_array($s, ['accept', 'accepted'], true))) {
                            $derivedStatus = 'accept';
                        } elseif ($legacyStatuses->contains(fn($s) => in_array($s, ['dispatch', 'dispatched'], true))) {
                            $derivedStatus = 'dispatch';
                        } elseif ($legacyStatuses->every(fn($s) => in_array($s, ['delivery', 'delivered'], true))) {
                            $derivedStatus = 'delivered';
                        } elseif ($legacyStatuses->contains('return')) {
                            $derivedStatus = 'return';
                        } elseif ($legacyStatuses->contains('cancel')) {
                            $derivedStatus = 'cancel';
                        }

                        if ($derivedStatus !== $normalizedStatus) {
                            $statusMap = [
                                'pending' => 'Pending',
                                'accept' => 'Accept',
                                'dispatch' => 'Dispatch',
                                'delivered' => 'Delivered',
                                'return' => 'Return',
                                'cancel' => 'Cancel',
                            ];
                            $status = $statusMap[$derivedStatus] ?? $status;
                            $normalizedStatus = strtolower(trim($status));
                            DB::table('ecom_invoice')
                                ->where('invoice_id', $invoice->invoice_id)
                                ->update(['status' => $status, 'updated_at' => now()]);
                        }
                    }

                    $rawOrderStatus = strtolower(trim((string) ($order->status ?? '')));
                    $disallowedStatuses = ['dispatch', 'dispatched', 'shipped', 'shipping', 'ship', 'delivery', 'delivered', 'cancel', 'canceled', 'cancelled', 'return', 'returned', 'closed', 'completed'];
                    $isCancelAllowed = in_array($normalizedStatus, ['pending', 'accept', 'accepted'], true)
                        && !in_array($normalizedStatus, $disallowedStatuses, true)
                        && !in_array($rawOrderStatus, $disallowedStatuses, true);
                    $isDelivered = in_array($normalizedStatus, ['delivery', 'delivered'], true);

                    $maxReturnDays = 0;
                    foreach ($lineProducts as $lineProduct) {
                        $rr = (int) ($lineProduct->return_replace ?? 0);
                        $days = (int) ($lineProduct->return_days ?? 0);
                        $returnEnabled = !in_array($rr, [0, 4], true);
                        if ($returnEnabled && $days > $maxReturnDays) {
                            $maxReturnDays = $days;
                        }
                    }

                    $deliveryDate = null;
                    if ($isDelivered) {
                        if (!empty($invoice->delivered_at)) {
                            $deliveryDate = Carbon::parse($invoice->delivered_at);
                        } elseif (!empty($invoice->updated_at)) {
                            $deliveryDate = Carbon::parse($invoice->updated_at);
                        }
                    }
                    $returnDeadline = null;
                    $isReturnAllowed = false;
                    if ($isDelivered && $maxReturnDays > 0 && $deliveryDate) {
                        $returnDeadline = $deliveryDate->copy()->addDays($maxReturnDays)->endOfDay();
                        $isReturnAllowed = now()->lessThanOrEqualTo($returnDeadline);
                    }

                    $invoiceDetails[] = (object) [
                        'invoice_id' => (string) $invoice->invoice_id,
                        'status' => $status,
                        'line_qty' => $lineQty,
                        'tax_amount' => $lineTax,
                        'tax_rate' => $lineTaxRate,
                        'tax_type' => $lineTaxType,
                        'can_cancel' => $isCancelAllowed,
                        'can_return' => $isReturnAllowed,
                        'return_deadline' => $returnDeadline ? $returnDeadline->format('d M Y') : null,
                        'line_amount' => (float) ($invoice->total_amount ?? 0),
                        'products' => $lineProducts,
                    ];
                }

                $invoiceStatuses = collect($invoiceDetails)
                    ->pluck('status')
                    ->map(fn($s) => strtolower((string) $s))
                    ->values();

                $derivedOrderStatus = (string) ($order->status ?? 'Pending');
                if ($invoiceStatuses->isNotEmpty()) {
                    if ($invoiceStatuses->every(fn($s) => in_array($s, ['cancel', 'return'], true))) {
                        $derivedOrderStatus = 'Closed';
                    } elseif ($invoiceStatuses->contains('pending')) {
                        $derivedOrderStatus = 'Pending';
                    } elseif ($invoiceStatuses->contains(fn($s) => in_array($s, ['accept', 'accepted'], true))) {
                        $derivedOrderStatus = 'Accept';
                    } elseif ($invoiceStatuses->contains(fn($s) => in_array($s, ['dispatch', 'dispatched'], true))) {
                        $derivedOrderStatus = 'Dispatch';
                    } elseif ($invoiceStatuses->every(fn($s) => in_array($s, ['delivery', 'delivered'], true))) {
                        $derivedOrderStatus = 'Delivered';
                    }
                }

                return (object) [
                    'id' => (int) $order->id,
                    'order_id' => (string) $order->order_id,
                    'order_date' => $order->created_at,
                    'order_status' => $derivedOrderStatus,
                    'payment_type' => (string) ($order->payment_type ?? 'Cash On Delivery'),
                    'grand_total' => (float) ($order->total_amount ?? 0),
                    'invoice_details' => collect($invoiceDetails),
                ];
            });
        }

        $oldOrders = Ecom_orders::where('customer_id', $customerId)
            ->orderBy('id', 'desc')
            ->get();

        if ($oldOrders->isEmpty()) {
            return collect();
        }

        $orderIds = $oldOrders->pluck('order_id')->filter()->values();
        $productsByOrder = Ecom_Order_product::whereIn('order_id', $orderIds)->get()->groupBy('order_id');

        return $oldOrders->map(function ($order) use ($productsByOrder) {
            $products = $productsByOrder->get($order->order_id, collect())->map(function ($item) {
                return (object) [
                    'product_name' => (string) ($item->product_name ?? 'Product'),
                    'product_image' => (string) ($item->product_image ?? ''),
                    'product_color' => '',
                    'product_size' => (string) ($item->product_size ?? ''),
                    'product_price' => (float) ($item->product_price ?? 0),
                ];
            })->values();

            return (object) [
                'id' => (int) $order->id,
                'order_id' => (string) $order->order_id,
                'order_date' => $order->order_date,
                'order_status' => (string) ($order->order_status ?? 'Pending'),
                'grand_total' => (float) ($order->grand_total ?? 0),
                'invoice_details' => collect([
                    (object) [
                        'invoice_id' => (string) $order->order_id,
                        'status' => (string) ($order->order_status ?? 'Pending'),
                        'line_qty' => 1,
                        'tax_amount' => 0,
                        'tax_rate' => 0,
                        'tax_type' => 'NA',
                        'can_cancel' => false,
                        'can_return' => false,
                        'return_deadline' => null,
                        'line_amount' => (float) ($order->grand_total ?? 0),
                        'products' => $products,
                    ],
                ]),
            ];
        });
    }

    private function amountInWords($amount)
    {
        if (class_exists(\NumberFormatter::class)) {
            try {
                $fmt = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
                return ucwords($fmt->format((float) $amount)) . ' Only';
            } catch (\Throwable $e) {
                // Fall back to numeric text below.
            }
        }

        return 'Rs ' . number_format((float) $amount, 2) . ' Only';
    }



    public function getFilterProducts(Request $request)
    {
        $main_category_id = $request->main_category_id;
        $category_id = $request->category_id;
        $sub_category_id = $request->sub_category_id;
        $minprice = $request->minprice;
        $maxprice = $request->maxprice;
        $orderby = $request->orderby;

        $keyword = trim((string) ($request->keyword ?? $request->keywords ?? ''));

        $productsQuery = Products::from('products as p')
            ->leftJoin('category as c', 'c.id', '=', 'p.category')
            ->leftJoin('category_sub as cs', 'cs.id', '=', 'p.category_sub')
            ->leftJoin('category_main as cm', 'cm.id', '=', 'p.category_main')
            ->leftJoin('products_details as pd', 'pd.products_id', '=', 'p.id')
            ->leftJoin('vendor_details as vp', 'vp.id', '=', 'p.vendor_id')
            ->leftJoin('master_offers as o', 'o.id', '=', 'p.offers')
            ->where('p.status', 1)
            ->where('vp.status', 1)
            ->where(function ($q) {
                $q->whereNull('vp.expired_date')
                  ->orWhereDate('vp.expired_date', '>=', now()->toDateString());
            });

        if (!empty($keyword)) {
                                                                                                                                                                                                                                                                                                                            $rawTokens = preg_split('/\s+/', strtolower($keyword), -1, PREG_SPLIT_NO_EMPTY);
            $stopWords = ['for', 'with', 'and', 'the', 'a', 'an', 'of', 'to', 'in', 'on'];
            $tokens = array_values(array_filter($rawTokens, function ($token) use ($stopWords) {
                return !in_array($token, $stopWords, true) && strlen($token) > 1;
            }));
            if (empty($tokens)) {
                $tokens = [strtolower($keyword)];
            }

            // Get all known color values from the database (cached for 10 minutes)
            $allColors = \Illuminate\Support\Facades\Cache::remember('filter_all_colors', 600, function() {
                return DB::table('products_details')
                    ->whereNotNull('attributevalue1')
                    ->where('attributevalue1', '!=', '')
                    ->distinct()
                    ->pluck('attributevalue1')
                    ->map(function ($c) { return strtolower(trim((string) $c)); })
                    ->unique()
                    ->values()
                    ->toArray();
            });

            // Separate tokens into color tokens and non-color (search) tokens
            $colorTokens = [];
            $searchTokens = [];
            foreach ($tokens as $token) {
                $isColor = false;
                foreach ($allColors as $colorName) {
                    if (stripos($colorName, $token) !== false || stripos($token, $colorName) !== false) {
                        $isColor = true;
                        break;
                    }
                }
                if ($isColor) {
                    $colorTokens[] = $token;
                } else {
                    $searchTokens[] = $token;
                }
            }

            // Find exact matched color names for color tokens
            $matchedColorNames = [];
            if (!empty($colorTokens)) {
                foreach ($allColors as $colorName) {
                    foreach ($colorTokens as $ct) {
                        if (stripos($colorName, $ct) !== false) {
                            $matchedColorNames[] = $colorName;
                            break;
                        }
                    }
                }
                $matchedColorNames = array_unique($matchedColorNames);
            }

            // Apply color filter as a strict AND condition
            if (!empty($matchedColorNames)) {
                $productsQuery->whereIn(DB::raw('LOWER(pd.attributevalue1)'), $matchedColorNames);
            }

            // Apply non-color search tokens to match product name/category/brand/color
            if (!empty($searchTokens)) {
                $productsQuery->where(function ($query) use ($searchTokens) {
                    foreach ($searchTokens as $token) {
                        $query->where(function ($tokenQuery) use ($token) {
                            $tokenQuery->where('p.product_name', 'LIKE', '%' . $token . '%')
                                ->orWhere('cm.category_main_name', 'LIKE', '%' . $token . '%')
                                ->orWhere('c.category_name', 'LIKE', '%' . $token . '%')
                                ->orWhere('cs.category_sub_name', 'LIKE', '%' . $token . '%')
                                ->orWhere('pd.attributevalue1', 'LIKE', '%' . $token . '%')
                                ->orWhere('pd.attributevalue2', 'LIKE', '%' . $token . '%')
                                ->orWhere('pd.attributevalue3', 'LIKE', '%' . $token . '%')
                                ->orWhereExists(function ($brandTokenQuery) use ($token) {
                                    $brandTokenQuery->select(DB::raw(1))
                                        ->from('products_specs as ps')
                                        ->whereColumn('ps.products_id', 'p.id')
                                        ->whereRaw('LOWER(ps.specify_attribute) = ?', ['brand'])
                                        ->where('ps.specify_value', 'LIKE', '%' . $token . '%');
                                });
                        });
                    }
                });
            }
        }

        if (!empty($main_category_id)) {
            $productsQuery->where('p.category_main', $main_category_id);
        }

        if (!empty($category_id)) {
            $productsQuery->where('p.category', $category_id);
        }

        if (!empty($sub_category_id)) {
            if (is_array($sub_category_id)) {
                $productsQuery->whereIn('p.category_sub', $sub_category_id);
            } else {
                $productsQuery->where('p.category_sub', $sub_category_id);
            }
        }

        if (!empty($minprice)) {
            $productsQuery->where('pd.selling_price', '>=', $minprice);
        }

        if (!empty($maxprice) && $maxprice < 5000) {
            $productsQuery->where('pd.selling_price', '<=', $maxprice);
        }

        if (!empty($request->color)) {
            $productsQuery->whereIn('pd.attributevalue1', $request->color);
        }

        if (!empty($request->size)) {
            $productsQuery->whereIn('pd.attributevalue2', $request->size);
        }

        if (!empty($request->collection)) {
            $productsQuery->where('p.collection', $request->collection);
        }

        if (!empty($request->offer_id)) {
            $productsQuery->whereIn('p.offers', $request->offer_id);
        }

        if (!empty($request->discount)) {
            if (is_array($request->discount)) {
                $discountVal = min(array_map('intval', $request->discount));
            } else {
                $discountVal = (int) $request->discount;
            }
            $productsQuery->whereRaw('ROUND(((pd.retail_price - pd.selling_price) / pd.retail_price) * 10, 0) * 10 >= ?', [$discountVal]);
        }

        if (!empty($request->rating)) {
            $ratingVal = (int) $request->rating;
            if ($ratingVal == 5) {
                $productsQuery->whereRaw('(SELECT COALESCE(AVG(star_rating), 0) FROM ratings WHERE ratings.products_id = p.id) = 5');
            } else {
                $productsQuery->whereRaw('(SELECT COALESCE(AVG(star_rating), 0) FROM ratings WHERE ratings.products_id = p.id) >= ?', [$ratingVal])
                              ->whereRaw('(SELECT COALESCE(AVG(star_rating), 0) FROM ratings WHERE ratings.products_id = p.id) < ?', [$ratingVal + 1]);
            }
        }

        switch ($orderby) {
            case 'new-collections':
                $productsQuery->orderByRaw("CASE WHEN p.collection = 'New Arrivals' THEN 0 ELSE 1 END ASC")
                              ->orderBy('p.created_at', 'desc');
                break;
            case 'best-sellers':
                $productsQuery->orderByRaw("CASE WHEN p.collection = 'Best Seller' THEN 0 ELSE 1 END ASC")
                              ->orderBy('p.id', 'desc');
                break;
            case 'top-rated':
                $productsQuery->orderBy(DB::raw('(SELECT COALESCE(AVG(star_rating), 0) FROM ratings WHERE ratings.products_id = p.id)'), 'desc');
                break;
            case 'price-low':
                $productsQuery->orderBy('pd.selling_price', 'asc');
                break;
            case 'price-high':
                $productsQuery->orderBy('pd.selling_price', 'desc');
                break;
        }

        $products = $productsQuery->select(
            'p.id',
            'p.slug',
            'p.category_main',
            'p.vendor_id',
            'p.product_name',
            'p.product_image',
            'pd.selling_price',
            'pd.retail_price',
            'c.category_name',
            'cs.category_sub_name',
            'cm.category_main_name',
            'vp.shop_name',
            'vp.slug as vendor_slug',
            'vp.profile_image',
            'pd.attributevalue2 as size',
            'pd.attributevalue1 as color',
            'pd.product_detail_image',
            'o.offer_logo',
            'o.type as offer_type',
            'o.discount_type',
            'o.title as offer_title',
            'o.buy as offer_buy',
            'o.getoffer as offer_getoffer',
            'o.cashbacktype as offer_cashbacktype',
            'o.cashbackvalue as offer_cashbackvalue',
            'o.value as offer_value',
            'o.buyproduct as offer_buyproduct',
            'o.getamt as offer_getamt',
            DB::raw('(SELECT COALESCE(AVG(star_rating), 0) FROM ratings WHERE ratings.products_id = p.id) as avg_rating'),
            DB::raw('(SELECT COUNT(id) FROM ratings WHERE ratings.products_id = p.id) as review_count')
        )->get();

        $resultArr = [];
        $discount_percentage = 0;
        foreach ($products as $val) {
            $productId = $val->id;


            if ($val->retail_price > 0) {
                $discount_percentage = round((($val->retail_price - $val->selling_price) / $val->retail_price) * 100);
            }
            if (!isset($resultArr[$productId]) || $val->selling_price < $resultArr[$productId]['selling_price']) {
                $offerText = '';
                if ($val->offer_type) {
                    if ($val->offer_type == "Buy X Get Y Free") {
                        $offerText = 'Buy ' . ($val->offer_buy ?: '1') . ' Get ' . ($val->offer_getoffer ?: '1') . ' Free';
                    } elseif ($val->offer_type == "Cashback" || $val->offer_type == "Cashback Offer") {
                        if (strtolower($val->offer_cashbacktype) == 'percentage') {
                            $offerText = "Cash Back {$val->offer_cashbackvalue}% Off";
                        } else {
                            $offerText = "Cashback ₹{$val->offer_cashbackvalue} Off";
                        }
                    } elseif ($val->offer_type == "Fixed Discount") {
                        if (strtolower($val->discount_type) == 'percentage') {
                            $offerText = "Flat {$val->offer_value}% Off";
                        } else {
                            $offerText = "Flat ₹{$val->offer_value} Off";
                        }
                    } elseif (str_contains($val->offer_type, '@')) {
                        $amt = $val->offer_getamt ? "₹{$val->offer_getamt}/-" : "{$val->offer_value}%";
                        $buyQty = $val->offer_buy ?: ($val->offer_buyproduct ?: "1"); $offerText = "Buy {$buyQty} @ {$amt}";
                    } else {
                        $offerText = $val->offer_title ?: $val->offer_type;
                    }
                }

                $resultArr[$productId] = [
                    'id' => $val->id,
                    'slug' => $val->slug,
                    'category_id' => $val->category_main,
                    'vendor_id' => $val->vendor_id,
                    'product_name' => $val->product_name,
                    'product_image' => $val->product_image,
                    'selling_price' => $val->selling_price,
                    'retail_price' => $val->retail_price,
                    'category_name' => $val->category_name,
                    'category_sub_name' => $val->category_sub_name,
                    'category_main_name' => $val->category_main_name,
                    'shop_name' => $val->shop_name,
                    'vendor_slug' => $val->vendor_slug,
                    'profile_image' => $val->profile_image,
                    'size' => $val->size,
                    'color' => $val->color,
                    'product_detail_image' => $val->product_detail_image,
                    'discount' => $discount_percentage,
                    'offer_image' => $this->resolveOfferImage($val->offer_logo, $val->offer_type, $val->discount_type ?? null),
                    'offer_text' => $offerText,
                    'avg_rating' => $val->avg_rating,
                    'review_count' => $val->review_count,
                ];
            }
        }

        $resultList = array_values($resultArr);

        if ($orderby === 'price-low') {
            usort($resultList, function ($a, $b) {
                $priceA = (float) ($a['selling_price'] ?? 0);
                $priceB = (float) ($b['selling_price'] ?? 0);
                if ($priceA <= 0 && $priceB <= 0) return 0;
                if ($priceA <= 0) return 1;
                if ($priceB <= 0) return -1;
                return $priceA <=> $priceB;
            });
        } elseif ($orderby === 'price-high') {
            usort($resultList, function ($a, $b) {
                $priceA = (float) ($a['selling_price'] ?? 0);
                $priceB = (float) ($b['selling_price'] ?? 0);
                if ($priceA <= 0 && $priceB <= 0) return 0;
                if ($priceA <= 0) return 1;
                if ($priceB <= 0) return -1;
                return $priceB <=> $priceA;
            });
        }

        return response()->json(['products' => $resultList]);
    }



    public function myWallet(Request $request)
    {
        $customer_id = Session::get('customer_id');

        if (!$customer_id) {
            return redirect('/home');
        }

        $this->syncCustomerWalletCashbacks($customer_id);

        $transactions = DB::table('ecom_customer_wallet_transactions')
            ->where('customer_id', $customer_id)
            ->orderByDesc('id')
            ->get();

        $walletBalance = (float) $transactions->sum(function ($transaction) {
            $amount = (float) ($transaction->amount ?? 0);
            $type = strtolower((string) ($transaction->type ?? ''));
            $status = strtolower((string) ($transaction->status ?? ''));
            if (!in_array($status, ['credited', 'completed', 'success'], true)) {
                return 0.0;
            }
            return in_array($type, ['cashback_credit', 'credit'], true) ? $amount : ($amount * -1);
        });

        $pendingCashback = (float) $transactions->sum(function ($transaction) {
            $amount = (float) ($transaction->amount ?? 0);
            $type = strtolower((string) ($transaction->type ?? ''));
            $status = strtolower((string) ($transaction->status ?? ''));
            return (in_array($type, ['cashback_credit', 'credit'], true) && in_array($status, ['pending', 'processing'], true)) ? $amount : 0.0;
        });

        $walletTransactions = $transactions;

        return view('frontend.wallet', compact('transactions', 'walletTransactions', 'walletBalance', 'pendingCashback'));
    }

    public function myWishlist(Request $request)
    {
        $customer_id = Session::get('customer_id');

        $wishlist = wishlist::select('ecom_wishlist.*', 'pr.product_name', 'pr.product_image', 'pr.slug', 'pr.offers', 'pd.product_detail_image', 'pd.retail_price', 'pd.selling_price')
            ->leftJoin('products_details as pd', 'pd.id', '=', 'ecom_wishlist.ecom_product_id')
            ->leftJoin('products as pr', 'pd.products_id', '=', 'pr.product_id')
            ->where('ecom_wishlist.customer_id', '=', $customer_id)
            ->where('pr.status', 1)
            ->get();
        $wishCount = count($wishlist);
        return view('frontend.wishlist', compact('wishlist', 'wishCount'));
    }



    public function addWishlist(Request $request)
    {
        $customer_id = Session::get('customer_id');
        $id = $request->product_id;
        $ip = $request->ip();

        // Resolve the variant (products_details)
        $products = ProductsDetails::where('products_id', $id)->first();
        if (!$products) {
            $products = ProductsDetails::where('id', $id)->first();
        }

        if (!$products) {
            return response()->json(['msg' => 'Failed', 'error' => 'Product details not found'], 400);
        }

        $variantId = $products->id;

        $wishlist = wishlist::where('customer_id', $customer_id)->where('ecom_product_id', $variantId)->get();
        $wishCount = count($wishlist);

        $productview = Products::where('id', '=', $products->products_id)->first();

        if ($wishCount == 0) {
            $wishlist = new wishlist;
            $wishlist->ecom_wishlist_ipaddress = $ip;
            $wishlist->ecom_product_id = $variantId;
            $wishlist->customer_id = $customer_id;
            $wishlist->ecom_product_name = $productview->product_name;
            $wishlist->save();
        }

        $wishlist = wishlist::where('customer_id', $customer_id)->get();
        $wishCount = count($wishlist);
        return response()->json(['msg' => 'Success', 'wishcount' => $wishCount], 200);
    }

    public function getWishlistCount(Request $request)
    {
        $customer_id = Session::get('customer_id');
        $wishCount = 0;
        if ($customer_id) {
            $wishCount = wishlist::where('customer_id', $customer_id)->count();
        }
        return response()->json(['wishcount' => $wishCount], 200);
    }

    public function storeRating(Request $request)
    {
        if (!session()->has('customer_id')) {
            return back()->with('error', 'Login first');
        }

        // $request->validate([
        //     'product_id'  => 'required',
        //     'star_rating' => 'required|between:1,5',
        //     'comment'     => 'required',
        //     'review_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048'
        // ]);

        $customerId = session('customer_id');
        $customerInfo = Ecom_Customer_info::where('customer_id', $customerId)->first();
        $customerName = trim((string) (($customerInfo->customer_firstname ?? session('customer_name', '')) . ' ' . ($customerInfo->customer_lastname ?? '')));
        if ($customerName === '') {
            $customerName = (string) session('customer_name', $customerId);
        }

        // 🔒 already rated check
        $alreadyRated = Rating::where('products_id', $request->product_id)
            ->where('customer_name', $customerName)
            ->exists();

        if ($alreadyRated) {
            return back()->with('error', 'You already reviewed this product');
        }

        $rating = Rating::create([
            'products_id' => $request->product_id,
            'customer_name' => $customerName,
            'star_rating' => $request->star_rating,
            'comments' => $request->comment,
            'status' => 1
        ]);

        // 🖼️ multiple images
        if ($request->hasFile('review_images')) {
            foreach ($request->file('review_images') as $img) {
                $path = $img->store('review_images', 'public');

                ReviewImage::create([
                    'rating_id' => $rating->id,
                    'image_path' => $path
                ]);
            }
        }

        return back()->with('success', 'Rating submitted successfully');
    }

    public function vote(Request $request)
    {
        $customer_id = session('customer_id');

        if (!$customer_id) {
            return response()->json(['error' => 'Login required'], 401);
        }

        // 🔥 ADD THIS
        $request->validate([
            'rating_id' => 'required|exists:ratings,id',
            'type' => 'required|in:helpful,unhelpful'
        ]);

        ReviewVote::updateOrCreate(
            [
                'rating_id' => $request->rating_id,
                'customer_id' => $customer_id,
            ],
            [
                'type' => $request->type
            ]
        );

        // 🔥 fresh count fetch
        $rating = Rating::where('id', $request->rating_id)
            ->withCount(['helpfulVotes', 'unhelpfulVotes'])
            ->first();

        return response()->json([
            'helpful' => $rating->helpful_votes_count,
            'unhelpful' => $rating->unhelpful_votes_count
        ]);
    }

    /**
     * Display Play Store Account Deletion Request Page
     */
    public function showAccountDeletionPage()
    {
        return view('frontend.account-deletion');
    }

    /**
     * Process Account Deletion Request by Mobile Number
     */
    public function processAccountDeletion(Request $request)
    {
        $request->validate([
            'customer_mobileno' => 'required|string'
        ]);

        $rawMobile = trim($request->customer_mobileno);
        // Clean mobile number (keep only digits)
        $mobile = preg_replace('/[^0-9]/', '', $rawMobile);
        if (strlen($mobile) > 10) {
            $mobile = substr($mobile, -10);
        }

        if (empty($mobile) || strlen($mobile) < 10) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Please enter a valid 10-digit mobile number.'
                ], 422);
            }
            return redirect()->back()->with('error', 'Please enter a valid 10-digit mobile number.');
        }

        // Search in ecom_customer_info table
        $customers = Ecom_Customer_info::where('customer_mobileno', $mobile)
            ->orWhere('customer_mobileno', 'LIKE', '%' . $mobile)
            ->get();

        if ($customers->isEmpty()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No registered account found with mobile number (' . $mobile . '). Please verify your registered number.'
                ], 404);
            }
            return redirect()->back()->with('error', 'No registered account found with mobile number (' . $mobile . ').');
        }

        $deletedCount = 0;
        foreach ($customers as $customer) {
            $customerId = $customer->customer_id ?: $customer->id;

            // Delete customer shipping info
            if ($customer->customer_id) {
                Ecom_Customer_Shipping::where('customer_id', $customer->customer_id)->delete();
                wishlist::where('customer_id', $customer->customer_id)->delete();
            }

            // Clear session if active
            if (Session::get('customer_id') == $customer->customer_id || Session::get('customer_id') == $customer->id) {
                Session::forget('customer_id');
                Session::forget('customer_name');
                Session::forget('customer_email');
                Session::forget('customer_mobileno');
            }

            // Also remove matching user record in users table if exists
            if (!empty($customer->customer_email)) {
                DB::table('users')->where('email', $customer->customer_email)->delete();
            }
            DB::table('users')->where('username', $mobile)->delete();

            // Delete main customer record
            $customer->delete();
            $deletedCount++;
        }

        $successMsg = 'Account associated with mobile number (' . $mobile . ') and all associated personal data have been permanently deleted successfully.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $successMsg
            ]);
        }

        return redirect()->back()->with('success', $successMsg);
    }
}

