<?php

use App\Http\Controllers\Website\Home\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\user\addtocartController;
use App\Http\Controllers\user\getproduct\AjaxGetProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\user\userlogin\UserloginController;
use App\Http\Controllers\user\buynow\buynowController;
use App\Http\Controllers\user\PhonePecontroller;
use App\Http\Controllers\Website\CartController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\NewCode\FrontendController;
use App\Http\Controllers\NewCode\IndexController;
use App\Http\Controllers\wishlistcontroller;
use App\Http\Controllers\Website\AuctionController as AuctionWebController;
use Laravel\Telescope\Http\Controllers\HomeController as ControllersHomeController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/register', [AuthController::class, 'register']);
Route::get('/new', function () {
    return view('front_end.site.index');
});

Route::get('/product-default', function () {
    return view('front_end.site.productDefault');
});

Route::get('/myAccount', function () {
    return view('front_end.site.myAccount');
});


Route::get('userlogin', function () {
    $viewBag['error'] = '';     
    return view('auth.userlogin');
})->name('userlogin');

Route::get('/landing', function () {
    return view('front_end.site.landing');
});

//Route::post('login', [AuthController::class, 'userlogin'])->name('userlogin');

// Route::get('home', [HomeController::class, 'index'])->name('home');

Route::get('authhome/{id}', [HomeController::class, 'userlogin1'])->name('authhome');


Route::post('checkPincode', [HomeController::class, 'checkPincode'])->name('checkPincode');

Route::get('Subcategoryproductshow/{id}', [HomeController::class, 'subcategoryshow'])->name('Subcategoryproductshow');
Route::get('Categoryproductshow/{id}', [HomeController::class, 'categoryshow'])->name('Categoryproductshow');
Route::get('MainCatergoryproductshow/{id}', [HomeController::class, 'maincategoryshow'])->name('MainCatergoryproductshow');
Route::get('getmainfilterproduct/', [HomeController::class, 'getmainfilterproduct'])->name('getmainfilterproduct');
Route::get('getcatefilterproduct/', [HomeController::class, 'getcatefilterproduct'])->name('getcatefilterproduct');
Route::get('getsubfilterproduct/', [HomeController::class, 'getsubfilterproduct'])->name('getsubfilterproduct');
Route::get('getfilterproduct/', [HomeController::class, 'getfilterproduct'])->name('getfilterproduct');
Route::get('ViewProduct_information/{productdetail_id}', [HomeController::class, 'getProduct'])->name('getProduct');
Route::get('getvendorsubfilterproduct/', [HomeController::class, 'getvendorsubfilterproduct'])->name('getvendorsubfilterproduct');

Route::get('/ajax-search', [HomeController::class, 'ajaxSearch'])->name('ajax.search');
Route::get('/ajax-vendor-search', [FrontendController::class, 'ajaxVendorSearch'])->name('ajax.vendor.search');
Route::get('/getCategoryByMainId', [HomeController::class, 'getCategoryByMainId'])->name('getCategoryByMainId');
Route::get('/categoryWiseListProduct/{id}', [HomeController::class, 'categoryWiseListProduct'])->name('categoryWiseListProduct');


/** NEW CODE START */

Route::get('/getSideCart', [FrontendController::class, 'getSideCart'])->name('getSideCart');
Route::get('/getProduct/{id}/{name?}', [IndexController::class, 'getProduct'])->name('getProduct');
Route::get('/removeCart/{id?}', [IndexController::class, 'removeCart'])->name('removeCart');
Route::get('/getProducts/{id?}', [IndexController::class, 'getProducts'])->name('getProducts');
Route::get('/shopping-cart', [FrontendController::class, 'showCarts'])->name('shopping-cart');
Route::get('/viewcart', [FrontendController::class, 'showCarts'])->name('viewcart');
Route::get('/getItemCart', [IndexController::class, 'getItemCart'])->name('getItemCart');
Route::post('/updateQty', [IndexController::class, 'updateQty'])->name('updateQty');
Route::post('/customCart', [FrontendController::class, 'customCart'])->name('customCart');
Route::get('shops',[FrontendController::class,'shops'])->name('shops');
Route::get('vendorDokenStore',[FrontendController::class,'vendorDokenStore'])->name('vendorDokenStore');
Route::get('shop/{slug}', [FrontendController::class, 'vendorDetailsBySlug'])->name('shop.show');

Route::get('shop-details/{id}', function($id) {
    $vendor = \DB::table('vendor_details')
        ->where('id', $id)
        ->where('status', 1)
        ->where(function ($q) {
            $q->whereNull('expired_date')
              ->orWhereDate('expired_date', '>=', now()->toDateString());
        })
        ->first();
    if ($vendor && $vendor->slug) {
        return redirect()->route('shop.show', $vendor->slug, 301);
    }
    return redirect('home');
})->name('shop-details');
Route::get('home',[FrontendController::class,'home'])->name('home');
Route::get('products/{slug}',[FrontendController::class,'productBySlug'])->name('product.show');
// Legacy URL redirect: /productVar/123 → /products/slug (SEO redirect)
Route::get('productVar/{id?}', function($id = '') {
    $product = \DB::table('products')->where('id', $id)->first();
    
    if (!$product) {
        $detail = \DB::table('products_details')->where('id', $id)->first();
        if ($detail) {
            $product = \DB::table('products')->where('id', $detail->products_id)->first();
        }
    }

    if ($product && $product->slug) {
        return redirect()->route('product.show', $product->slug, 301);
    }
    return redirect('home');
})->name('productVar');
Route::get('getSpecificProduct/{id?}',[FrontendController::class,'getProduct'])->name('getSpecificProduct');
Route::get('getAllProduct/{id?}',[FrontendController::class,'getSpecificProduct'])->name('getAllProduct');
Route::get('quickView/{id?}',[FrontendController::class,'quickView'])->name('quickView');
Route::post('/review/vote', [FrontendController::class, 'vote'])->name('review.vote');
// Route::get('/categoryShop', [FrontendController::class, 'categoryShop'])->name('categoryShop');
Route::get('/checkoutPage', [FrontendController::class, 'checkoutPage'])->name('checkoutPage');
Route::post('/checkout/store', [FrontendController::class, 'checkout_store'])->name('checkout_store');
Route::get('/invoice-pdf/{id}', [FrontendController::class, 'downloadInvoice'])->name('invoice-pdf');
Route::get('/order/{id}/resend-email', [FrontendController::class, 'resendOrderEmail'])->name('order.resend-email');

Route::post('/rating/store',[FrontendController::class,'storeRating'])->name('rating.store');

Route::get('/main-category/{slug}', [FrontendController::class, 'mainCategoryShopBySlug'])->name('mainCategoryShop.slug');
Route::get('/category/{category_slug}/{sub_category_slug?}', [FrontendController::class, 'categoryShopBySlug'])->name('categoryShop.slug');

Route::get('/categories', function() {
    $categorymain = \App\Models\Category\CategoryMain::where('status', 1)
        ->with(['submenu' => function($q) {
            $q->where('status', 1)->orderBy('category_sortorder', 'asc');
        }])
        ->orderBy('category_main_sortorder', 'asc')
        ->get();
    
    $order = ['men', 'women', 'kids', 'living'];
    $categorymain = $categorymain->sortBy(function($item) use ($order) {
        $slug = strtolower($item->slug);
        $exactIndex = array_search($slug, $order);
        if ($exactIndex !== false) {
            return $exactIndex;
        }
        foreach ($order as $index => $term) {
            if ($term === 'men' && str_contains($slug, 'women')) {
                continue;
            }
            if (str_contains($slug, $term)) {
                return $index;
            }
        }
        return 99;
    });

    return view('website.front-end.categories', compact('categorymain'));
})->name('allCategories');

Route::get('/mainCategoryShop/{id}', function($id) {
    $cat = \DB::table('category_main')->where('id', $id)->first();
    if ($cat && $cat->slug) {
        return redirect()->route('mainCategoryShop.slug', $cat->slug, 301);
    }
    return redirect('home');
})->name('mainCategoryShop');

Route::get('categoryShop/{category_id}/{sub_category_id?}', function($category_id, $sub_category_id = null) {
    $cat = \DB::table('category')->where('id', $category_id)->first();
    if ($cat && $cat->slug) {
        $subSlug = null;
        if ($sub_category_id) {
            $sub = \DB::table('category_sub')->where('id', $sub_category_id)->first();
            $subSlug = $sub ? $sub->slug : null;
        }
        return redirect()->route('categoryShop.slug', ['category_slug' => $cat->slug, 'sub_category_slug' => $subSlug], 301);
    }
    return redirect('home');
})->name('categoryShop');
Route::get('get-filter-product/', [FrontendController::class, 'getFilterProducts'])->name('get-filter-product');
Route::get('/myAccount', [FrontendController::class, 'myAccount'])->name('myAccount');
Route::get('/myWallet', [FrontendController::class, 'myWallet'])->name('myWallet');
Route::get('/myWishlist', [FrontendController::class, 'myWishlist'])->name('myWishlist');
Route::get('/add-wishlist', [FrontendController::class,'addWishlist'])->name('add-wishlist');
Route::get('/get-wishlist-count', [FrontendController::class,'getWishlistCount'])->name('get-wishlist-count');
Route::get('/offers', [FrontendController::class, 'offers'])->name('offers');
Route::get('/offer-products/{id}', [FrontendController::class, 'vendor_offer_products'])->name('offer-products');
Route::get('/vendor-offer-products/{id}', [FrontendController::class, 'vendor_offer_products'])->name('vendor-offer-products');

Route::get('/customer-logout', [FrontendController::class, 'customer_logout'])->name('customer-logout');

Route::post('/save-shipping-address', [FrontendController::class, 'saveShippingAddress'])->name('save-shipping-address');
Route::post('/delete-shipping-address', [FrontendController::class, 'deleteShippingAddress'])->name('delete-shipping-address');
Route::post('/set-default-shipping-address', [FrontendController::class, 'setDefaultShippingAddress'])->name('set-default-shipping-address');


Route::post('/change-customer-password', [FrontendController::class,'changeCustomerPassword'])->name('change-customer-password');
Route::post('/my-account/invoice/{invoiceId}/cancel', [FrontendController::class, 'cancelInvoice'])->name('my-account.invoice.cancel');
Route::post('/my-account/invoice/{invoiceId}/return', [FrontendController::class, 'returnInvoice'])->name('my-account.invoice.return');
/** NEW CODE END  */
Route::get('/', [FrontendController::class, 'home']);


// Route::resource('/', HomeController::class, ['names' => 'home']);
// Route::get('home', [HomeController::class, 'index'])->name('home');
Route::get('index', [HomeController::class, 'menu'])->name('homeindex');
Route::get('productshow/{id?}', [HomeController::class, 'show'])->name('productallshow');
// Route::get('productshow/{id?}', [HomeController::class, 'productshow'])->name('productallshow');

Route::get('allproductshow', [HomeController::class, 'allproductshow'])->name('allproductshow');
Route::get('allvendors', [HomeController::class, 'allvendors'])->name('allvendors');
Route::get('alloffers', [HomeController::class, 'alloffers'])->name('alloffers');

Route::get('productsearchdetails', [HomeController::class, 'productsearchdetails_new'])->name('productsearchdetails');
Route::get('productsearchdetails-legacy', [HomeController::class, 'productsearchdetails'])->name('productsearchdetails.legacy');

Route::POST('filterproduct', [HomeController::class, 'filterproduct'])->name('filterproduct');
Route::POST('subfilterproducts', [HomeController::class, 'subfilterproducts'])->name('subfilterproducts');

Route::get('categorymainshow/{id}', [HomeController::class, 'categorymainshow'])->name('categorymainshow');
// Route::resource('addtocart', addtocartController::class, ['names' => 'addtocart']);
Route::get('addtocart/{productdetail_id}', [addtocartController::class, 'productshow'])->name('addtocart');
Route::resource('usersignin', UserloginController::class, ['names' => 'usersignin']);
Route::post('login', [AuthController::class, 'userlogin'])->name('userlogin');

Route::get('login', [AuthController::class, 'userlogin'])->name('userlogin');

Route::get('UserSettings', [UserloginController::class, 'show'])->name('UserSettings');

Route::post('UpdateUserProfile', [UserloginController::class, 'update'])->name('UpdateUserProfile');
Route::get('userlogout', [AuthController::class, 'userlogout'])->name('userlogout');
// Route::post('ajaxAdd', [AjaxGetProductController::class, 'ajaxAdd'])->name('ajaxAdd');

Route::post('buynow', [buynowController::class, 'buynow'])->name('buynow');


//Route::post('/updatecart', [AjaxGetProductController::class,'updatecart'])->name('updatecart');;
//Route::get('getcart', [AjaxGetProductController::class, 'getcart'])->name('getcart');
//Route::get('viewcart', [AjaxGetProductController::class, 'viewcart'])->name('viewcart');
//Route::get('checkout', [AjaxGetProductController::class, 'checkout'])->name('checkout');
Route::get('checklogin', [AjaxGetProductController::class, 'checklogin'])->name('checklogin');
//Route::post('placeorder', [AjaxGetProductController::class, 'placeorder'])->name('placeorder');

Route::get('order_success/{orders_id}', [AjaxGetProductController::class, 'order_success'])->name('order_success');

Route::get('track-order', [AjaxGetProductController::class, 'track_order_page'])->name('track_order_page');
Route::post('track-order', [AjaxGetProductController::class, 'track_order_search'])->name('track_order_search');

Route::get('order_tracking/{orders_id}', [AjaxGetProductController::class, 'order_tracking'])->name('order_tracking');

Route::get('ordersdetails', [AjaxGetProductController::class, 'ordersdetails'])->name('ordersdetails');



Route::get('ordersreturn/{ordid}', [AjaxGetProductController::class, 'ordersreturn'])->name('ordersreturn');
Route::get('orderscancel/{ordid}', [AjaxGetProductController::class, 'orderscancel'])->name('orderscancel');

Route::post('rating', [AjaxGetProductController::class, 'rating'])->name('rating');

Route::get('auction', [AjaxGetProductController::class, 'auction'])->name('auction');
Route::get('auction/{id}/detail', [AuctionWebController::class, 'show'])->name('auction.detail');
Route::post('auction/bid', [AuctionWebController::class, 'placeBid'])->name('auction.bid');
Route::get('auction/{id}/bids', [AuctionWebController::class, 'getBids'])->name('auction.bids');
Route::post('auction/{id}/settle', [AuctionWebController::class, 'settleAjax'])->name('auction.settle');
Route::post('auction/{id}/resend-email', [AuctionWebController::class, 'resendWinnerEmailAjax'])->name('auction.resend-email');

/*Vendor all product*/

Route::get('Vendor_information/{id}', [HomeController::class, 'Vendor_information'])->name('Vendor_information');
Route::get('Vendor_AlllProduct/{productdetail_id}', [HomeController::class, 'vendorallproduct'])->name('vendorallproduct');
Route::post('productsearchdetails', [HomeController::class, 'productsearchdetails_new'])->name('productsearchdetails');

Route::get('Categoryproductshow/{id}', [HomeController::class, 'categoryshow'])->name('vendorCategoryproductshow');
Route::get('vendorMainCatergoryproductshow/{id}', [HomeController::class, 'vendormaincategoryshow'])->name('vendorMainCatergoryproductshow');
Route::get('Subcategoryproductshow/{id}', [HomeController::class, 'subcategoryshow'])->name('vendorSubcategoryproductshow');
Route::get('VendorSubcategoryproductshow/{cid}/{vid}', [HomeController::class, 'vendorsubcategoryshow'])->name('VendorSubcategoryproductshow');


Route::get('discountoffere', [AjaxGetProductController::class, 'discountoffere'])->name('discountoffere');

Route::get('cartdelete-legacy', [AjaxGetProductController::class, 'delete'])->name('cartdelete.legacy');

Route::get('View_Product/{productdetail_id}', [addtocartController::class, 'productshow'])->name('View_Product');

Route::get('colorsize/{id}', [addtocartController::class, 'colorsize'])->name('colorsize');

Route::get('sizedetails/{size}', [addtocartController::class, 'sizedetails'])->name('sizedetails');

Route::get('colorvalue/{colorvalue}', [addtocartController::class, 'colorvalue'])->name('colorvalue');
Route::post('bidamt', [addtocartController::class, 'bidamount'])->name('bidamt');


Route::get('phonepe',[PhonePeController::class,'phonePe'])->name('phonepe');
Route::post('phonepe-response',[PhonePeController::class,'response'])->name('response');
// Front End Cart Ajax
Route::match(['GET', 'POST'], 'ajaxadd', [CartController::class,'ajaxAdd'])->name('ajaxAdd');
Route::get('getcart', [CartController::class,'getcart'])->name('getcart');

Route::get('getcart1', [CartController::class,'getcart'])->name('getcart1');
Route::get('cartdelete', [CartController::class,'delete'])->name('cartdelete');
Route::get('updatecart', [CartController::class,'updatecart'])->name('updatecart');
Route::get('clear_cart', [CartController::class, 'clear_cart'])->name('clear_cart');
Route::get('getOfferProducts', [CartController::class, 'getOfferProducts'])->name('getOfferProducts');
Route::get('AjaxPincode', [CartController::class,'GetCity']);

Route::get('/Cuslogin', [CustomerController::class,'loginverify']);
Route::get('/Forget_password', [CustomerController::class,'forgetmail']);
Route::post('/check-email-exists', [CustomerController::class,'checkEmailExists'])->name('check.email.exists');
Route::post('/verify-forgot-otp', [CustomerController::class,'verifyForgotOtp'])->name('verify.forgot.otp');
Route::post('/reset-password-by-email', [CustomerController::class,'resetPasswordByEmail'])->name('reset.password.email');
// Route::get('/CusLogout', [CustomerController::class,'logout']);
Route::get('/CheckoutLogout', [CustomerController::class,'checkoutlogout']);
Route::get('/CusRegister', [CustomerController::class,'register']);
Route::post('/updateaddress', [CustomerController::class,'updateaddress']);

Route::post('/changepassword', [CustomerController::class,'changepassword']);

Route::get('/Checkout', function () {
    return view('website.front-end.checkout');
})->name('checkout');
Route::post('/placeorder', [CartController::class,'placeorder'])->name('placeorder');

Route::get('/OrderSuccess', [CustomerController::class, 'ordersuccess']);

Route::get('/Accounts/Myaccount', [CustomerController::class,'myaccount']);

Route::get('/Accounts/MyProfile', [CustomerController::class,'myprofile']);
Route::get('/Accounts/MyOrders', [CustomerController::class,'myorders']);
Route::get('/Accounts/Usersettings', [CustomerController::class,'usersettings']);

Route::get('/Accounts/myorder/{id}', [CustomerController::class, 'myorder']);
Route::get('/404', function () {
    return view('front_end.site.404');
});
Route::get('/Addwishlist', [wishlistcontroller::class,'store'])->name('Addwishlist');

Route::get('/View_wishlist', [wishlistcontroller::class,'show']);

Route::get('/View_AuctionProducts', [HomeController::class,'auctionlist']);
Route::get('/delete_wishlist/{id}', [wishlistcontroller::class,'destroy']);


Route::get('/privacy-policy', function () {
    return view('frontend.privacy-policy');
})->name('privacy.policy');

Route::get('Informations/{id}', [HomeController::class, 'pageinfo']);

// Play Store Account Deletion Routes
Route::get('/account-deletion', [FrontendController::class, 'showAccountDeletionPage'])->name('account.deletion');
Route::post('/account-deletion', [FrontendController::class, 'processAccountDeletion'])->name('account.deletion.process');
Route::get('/delete-account', function() { return redirect()->route('account.deletion'); });
Route::get('/account/delete', function() { return redirect()->route('account.deletion'); });


