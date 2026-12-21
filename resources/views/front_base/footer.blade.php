   <!-- Start of Footer -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
   <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>

   <style>
       .footer {
           background-color: #172337;
           color: #FFFFFF !important;
       }

       @media (max-width: 767px) {

            .footer-top .row {
                display: flex;
                flex-wrap: nowrap;
                overflow: hidden;
                /* NO SCROLL */
            }

            .footer-top .col-lg-3 {
                flex: 0 0 25% !important;
                max-width: 25% !important;
                padding: 0 5px !important;
            }

            /* Reduce title size */
            .main-footer .widget-title {
                font-size: 9px;
                margin-bottom: 6px;
            }

            /* Reduce link size */
            .main-footer .widget-body li a {
                font-size: 10px;
                /* line-height: 1.4; */
            }

            /* Reduce spacing */
            .widget-body li {
                margin-bottom: 1px;
            }

            /* About section text */
            .widget-about-desc,
            .widget-about-title,
            .widget-about-call {
                font-size: 10px;
                line-height: 1.4;
            }

            /* Hide long text if needed */
            .widget-about-desc {
                display: none;
            }

            /* Smaller social icons */
            .social-icons a {
                width: 25px;
                height: 25px;
                font-size: 10px;
                margin-right: 4px;
            }

            /* Footer bottom */
            .footer-bottom {
                flex-direction: column;
                text-align: center;
                gap: 6px;
            }

            .footer-bottom p {
                font-size: 10px;
            }

            .footer .widget-about .widget-about-call {
                display: block;
                color: white;
                font-size: 0.9rem;
                font-weight: 600;
                line-height: 1;
                margin-bottom: 0.8rem;
            }

            

            .footer-top .widget-body li {
                line-height: 1.2;
                margin-bottom: 0.5rem;
            }

            .footer-top .widget {
                margin-bottom: 0rem;
            }
        }

        @media (max-width: 400px) {
            /* Very small phones: single column */
            .footer-top .col-lg-3 {
                flex: 0 0 100%;
                max-width: 100%;
            }
        }
   </style>
   <footer class="footer main-footer appear-animate">



       <?php
       
       use App\Models\Category\CategoryMain;
       use App\Models\Category\Category;
       use App\Models\Category\CategorySub;
       use App\Models\CMSPage;
       use Darryldecode\Cart\Facades\CartFacade as Cart;
       
       $categorymain = \Illuminate\Support\Facades\Cache::remember('front_category_main_tree', 3600, function() {
           return CategoryMain::with(['submenu.childmenu'])->orderBy('category_main_sortorder', 'asc')->get();
       });
       $count = Cart::getContent()->count();
       $cmspages = \Illuminate\Support\Facades\Cache::remember('front_cmspages', 3600, function() {
           return CMSPage::where('status', '1')->get();
       });
       ?>

       <div class="container">
           <div class="footer-top">
               <div class="row">
                   <div class="col-lg-3 col-md-6 col-12">
                       <div class="widget widget-about">
                           <a href="demo1.html">
                               <img class="shop-footer" src="<?= asset('frontend') ?>/images/header-logo.png" alt="logo-footer"
                                   width="144" height="45" loading="lazy" decoding="async" />
                           </a>
                           <div class="widget-body">
                               <p class="widget-about-title">Got Question? Call us 24/7</p>
                               <a href="tel:18005707777" class="widget-about-call">+91 98845 88797</a>
                               <p class="widget-about-desc">Register now to get updates on pronot get up icons
                                   & coupons ster now toon.
                               </p>

                               <div class="social-icons social-icons-colored">
                                   <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                   <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                   <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                   <a href="#" class="social-icon social-youtube w-icon-youtube"></a>
                               </div>
                           </div>
                       </div>
                   </div>

                   <div class="col-lg-3 col-md-6 col-12">
                       <div class="widget">
                           <h3 class="widget-title">SHOP</h3>
                           <ul class="widget-body">
                               @foreach ($cmspages as $page)
                                   <li><a href="{{ url('Informations/' . str_replace(' ', '-', $page->page_name)) }}">{{ $page->page_name }}</a></li>
                               @endforeach
                           </ul>
                       </div>
                   </div>

                   <div class="col-lg-3 col-md-6 col-12">
                       <div class="widget">
                           <h4 class="widget-title">My Account</h4>
                           <ul class="widget-body">
                                @if(session('customer_id'))
                                    <li><a href="{{ url('track-order') }}">Track My Order</a></li>
                                @else
                                    <li><a href="javascript:void(0)" onclick="showLoginPopup('{{ url('track-order') }}')">Track My Order</a></li>
                                @endif
                               <li><a href="{{ url('shopping-cart') }}">View Cart</a></li>
                               <li><a style="cursor:pointer" onclick="showLoginPopup()">Sign In</a></li>
                               <li><a href="#">Help</a></li>
                               <?php  if(session('customer_id')){ ?>
                               <li><a href="{{ url('myWishlist') }}">My Wishlist</a></li>
                               <?php } ?>
                           </ul>
                       </div>
                   </div>

                   <div class="col-lg-3 col-md-6 col-12">
                       <div class="widget">
                           <h4 class="widget-title">Categories</h4>
                           <ul class="widget-body">
                               @foreach ($categorymain as $categoriesmain)
                                   <li><a href="{{ url('main-category/' . ($categoriesmain->slug ?? $categoriesmain->id)) }}">
                                           {{ $categoriesmain->category_main_name }}</a></li>
                               @endforeach
                           </ul>
                       </div>
                   </div>
                   
               </div>
           </div>

           {{-- <div class="footer-bottom"> --}}



           {{-- <div class="footer-right">
                   <span class="payment-label mr-lg-8">We're using safe payment for</span>
                   <figure class="payment">
                       <img src="<?= asset('frontend') ?>/images/payment.png" alt="payment" width="159" height="25" />
                   </figure>
               </div> --}}

           {{-- </div> --}}
           <center>
               <p class="mt-3">Copyright © 2026 TRYMENOW</p>
           </center><br>
           {{-- <br> --}}
       </div>
   </footer>
   <!-- End of Footer -->
   </div>
   <!-- End of Page Wrapper -->
    <!-- Custom Sticky Footer Styling -->
     <style>
         .mfp-bg {
             z-index: 999999 !important;
         }
         .mfp-wrap {
             z-index: 1000000 !important;
         }
           .sticky-footer.fix-bottom {
             background-color: #ffffff !important;
             box-shadow: 0 -3px 12px rgba(0, 0, 0, 0.08) !important;
             border-top: 1px solid rgba(0, 0, 0, 0.05) !important;
             padding: 12px 0 !important;
             height: auto !important;
             display: flex !important;
             justify-content: space-around !important;
             align-items: center !important;
             position: fixed !important;
             bottom: 0 !important;
             left: 0 !important;
             right: 0 !important;
             z-index: 9999 !important;
             transform: none !important;
             visibility: visible !important;
             opacity: 1 !important;
         }
         @media (min-width: 768px) {
             .sticky-footer.fix-bottom {
                 display: none !important;
             }
         }
         .sticky-footer .sticky-link {
             flex: 1 !important;
             display: flex !important;
             flex-direction: column !important;
             align-items: center !important;
             justify-content: center !important;
             color: #666666 !important;
             text-decoration: none !important;
             transition: all 0.25s ease !important;
             gap: 2px !important;
             margin: 0 !important;
         }
         .sticky-footer .sticky-link i {
             font-size: 23px !important;
             color: #555555 !important;
             transition: all 0.25s ease !important;
         }
         .sticky-footer .sticky-link p {
             font-size: 11px !important;
             font-weight: 700 !important;
             text-transform: uppercase !important;
             letter-spacing: 0.5px !important;
             margin: 0 !important;
             color: #777777 !important;
             transition: all 0.25s ease !important;
         }
         
         /* Active & Hover States */
         .sticky-footer .sticky-link:hover i,
         .sticky-footer .sticky-link.active i {
             color: #0088dd !important;
             transform: translateY(-2px) !important;
         }
         .sticky-footer .sticky-link:hover p,
         .sticky-footer .sticky-link.active p {
             color: #0088dd !important;
             font-weight: 800 !important;
         }
     </style>

    <!-- Start of Sticky Footer -->
    <div class="sticky-footer sticky-content fix-bottom">
       <a href="{{ url('home') }}" class="sticky-link {{ request()->is('/') || request()->is('home') ? 'active' : '' }}">
           <i class="w-icon-home" style="margin-bottom: 5px;"></i>
           <p style="font-size: 9px; margin: 4px 0 0 0; line-height: 1;">Home</p>
       </a>
       <a href="{{ url('offers') }}" class="sticky-link {{ request()->is('offers') || request()->is('offers/*') ? 'active' : '' }}">
           <i class="w-icon-sale" style="margin-bottom: 5px;"></i>
           <p style="font-size: 9px; margin: 4px 0 0 0; line-height: 1;">Offer</p>
       </a>
       <a href="{{ url('categories') }}" class="sticky-link {{ request()->is('categories') ? 'active' : '' }}">
           <i class="w-icon-grid" style="margin-bottom: 5px;"></i>
           <p style="font-size: 9px; margin: 4px 0 0 0; line-height: 1;">Category</p>
       </a>
       <a href="{{ url('shops') }}" class="sticky-link {{ request()->is('shops') || request()->is('shops/*') ? 'active' : '' }}">
           <i class="w-icon-vendor-store" style="margin-bottom: 5px;"></i>
           <p style="font-size: 9px; margin: 4px 0 0 0; line-height: 1;">Shops</p>
       </a>

       <?php  
           if(session('customer_id')){ 
               $customerName = session('customer_name') ?? optional(\App\Models\Ecom_Customer_info::where('customer_id', session('customer_id'))->first())->customer_firstname;
               $displayName = $customerName ? $customerName : 'My Account';
       ?>
       <a href="{{ route('myAccount') }}" class="sticky-link {{ request()->is('myAccount') || request()->is('myAccount/*') || request()->is('customer/*') ? 'active' : '' }}">
           <i class="w-icon-account" style="margin-bottom: 5px;"></i>
           <p style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 65px; margin: 4px auto 0; font-size: 9px; line-height: 1;">{{ $displayName }}</p>
       </a>
       <?php  }else{ ?>
       <a onclick="showLoginPopup()" class="sticky-link login-btn-trigger" data-is-login="true">
           <i class="w-icon-account" style="margin-bottom: 5px;"></i>
           <p style="font-size: 9px; margin: 4px 0 0 0; line-height: 1;">Login</p>
       </a>
       <?php } ?>
    </div>
   <!-- End of Sticky Footer -->

   <!-- Start of Scroll Top -->
   <a id="scroll-top" class="scroll-top" href="#top" title="Top" role="button"> <i class="w-icon-angle-up"></i>
       <svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 70 70">
           <circle id="progress-indicator" fill="transparent" stroke="#000000" stroke-miterlimit="10" cx="35"
               cy="35" r="34" style="stroke-dasharray: 16.4198, 400;"></circle>
       </svg> </a>
   <!-- End of Scroll Top -->

    <style>
        /* Modern Mobile Menu Header & Close Button */
        .mobile-menu-wrapper > .mobile-menu-close {
            display: none !important;
        }

        .mobile-menu-container {
            padding-top: 1.4rem !important;
        }

        .mobile-menu-header {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            padding-bottom: 12px !important;
            margin-bottom: 12px !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
        }

        .mobile-menu-header-title {
            font-size: 13px !important;
            font-weight: 700 !important;
            color: #ffffff !important;
            letter-spacing: 0.8px !important;
            text-transform: uppercase !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            user-select: none !important;
        }

        .mobile-menu-container .mobile-menu-close {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 30px !important;
            height: 30px !important;
            min-width: 30px !important;
            min-height: 30px !important;
            max-width: 30px !important;
            max-height: 30px !important;
            border-radius: 50% !important;
            background: rgba(255, 255, 255, 0.12) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: #ffffff !important;
            position: static !important;
            opacity: 1 !important;
            padding: 0 !important;
            margin: 0 !important;
            cursor: pointer !important;
            text-decoration: none !important;
            transition: all 0.2s ease-in-out !important;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.25) !important;
            -webkit-tap-highlight-color: transparent !important;
        }

        .mobile-menu-container .mobile-menu-close:hover,
        .mobile-menu-container .mobile-menu-close:active {
            background: rgba(255, 255, 255, 0.25) !important;
            border-color: rgba(255, 255, 255, 0.35) !important;
            color: #ffffff !important;
            transform: scale(1.06) rotate(90deg) !important;
        }

        .mobile-menu-container .mobile-menu-close svg {
            width: 13px !important;
            height: 13px !important;
            stroke: #ffffff !important;
            stroke-width: 2.4 !important;
            display: block !important;
            pointer-events: none !important;
        }

        .mobile-menu-container .mobile-menu-close i {
            font-size: 13px !important;
            line-height: 1 !important;
            color: #ffffff !important;
        }
    </style>

   <!-- Start of Mobile Menu -->
   <div class="mobile-menu-wrapper">
       <div class="mobile-menu-overlay"></div>
       <!-- End of .mobile-menu-overlay -->

       <div class="mobile-menu-container scrollable">
           <div class="mobile-menu-header">
               <span class="mobile-menu-header-title">Menu</span>
               <a href="#" class="mobile-menu-close" aria-label="Close menu">
                   <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                       <line x1="18" y1="6" x2="6" y2="18"></line>
                       <line x1="6" y1="6" x2="18" y2="18"></line>
                   </svg>
               </a>
           </div>
           <!-- Search Form Removed -->
           <div class="tab">
               <ul class="nav nav-tabs" role="tablist">
                   <li class="nav-item">
                       <a href="#main-menu" class="nav-link active">Main Menu</a>
                   </li>
                   <li class="nav-item">
                       <a href="#categories" class="nav-link"> Categories</a>
                   </li>
               </ul>
           </div>
           <div class="tab-content">
                 <div class="tab-pane active" id="main-menu">
                    <ul class="mobile-menu">
                            <li><a href="{{ url('home') }}">Home</a></li>
                            <li><a href="{{ url('shops') }}">Shops</a></li>
                            <li><a href="{{ url('offers') }}">Offer Products</a></li>
                             <li><a href="{{ url('auction') }}">B&W Deals</a></li>
                            @if(session('customer_id'))
                                <li><a href="{{ url('track-order') }}">Track Order</a></li>
                            @else
                                <li><a href="javascript:void(0)" onclick="showLoginPopup()">Track Order</a></li>
                            @endif
                    </ul>
                </div>
               <div class="tab-pane" id="categories">
                   <ul class="mobile-menu">
                       @foreach ($categorymain as $categoriesmain)
                           @if (count($categoriesmain->submenu) > 0)
                               <li>
                                   <a href="{{ url('main-category/' . ($categoriesmain->slug ?? $categoriesmain->id)) }}">
                                       {{ $categoriesmain->category_main_name }}
                                   </a>
                                   <ul>
                                       @foreach ($categoriesmain->submenu as $submenus)
                                           @if (count($submenus->childmenu) > 0)
                                               <li>
                                                   <a
                                                       href="{{ url('category/' . ($submenus->slug ?? $submenus->id)) }}">{{ $submenus->category_name }}</a>
                                                   <ul>
                                                       @foreach ($submenus->childmenu as $childmenus)
                                                           <li><a
                                                                   href="{{ url('category/' . ($submenus->slug ?? $submenus->id) . '/' . ($childmenus->slug ?? $childmenus->id)) }}">{{ $childmenus->category_sub_name }}
                                                               </a>
                                                           </li>
                                                       @endforeach

                                                   </ul>
                                               </li>
                                           @else
                                               <li><a
                                                       href="{{ url('Categoryproductshow/' . $submenus->id) }}">{{ $submenus->category_name }}</a>
                                               </li>
                                           @endif
                                       @endforeach
                                   </ul>
                               </li>
                           @else
                               <li><a
                                       href="{{ url('MainCatergoryproductshow/' . $categoriesmain->id) }}">{{ $categoriesmain->category_main_name }}</a>
                               </li>
                           @endif
                       @endforeach

                   </ul>
               </div>
           </div>
       </div>
   </div>




   <!-- Start of Quick View -->

   <!-- End of Quick view -->
   <!-- End of Mobile Menu -->
   {{-- 
   <div class="newsletter-popup mfp-hide">
       <div class="newsletter-content">
           <h2 style="color:#0088dd" >Please Check Pincode</h2>
           <form id="pincodeForm" class="">
               <div class="row ">
                   <div class="col-md-12">
                       <div class="form-group ">
                           <h6> <label for="pincode"></label></h6>
                           <input type="text" style="border-radius: 10px" class="form-control" id="pincode"
                               name="pincode"
                               placeholder="Enter pincode" value="{{ session('pincode') }}"
                               required pattern="^\d{6}$" maxlength="6">
                          <center>
                            <p id="pincodeHelp" class="form-text mt-2">Enter your pin code to check for delivery availability, nearby by merchant and more  offers!!!</p>
                            </center> 
                       </div>
                   </div>
                   <div class="col-md-12 mt-2">
                    <center>

                        <button type="submit"   style="border-radius: 20px" class="btn btn-primary ">Check
                           Delivery Area</button>
                    </center>
                        
                   </div>
               </div>
               <div id="pincodeResponse" class="mt-3"></div>
           </form>
       </div>
   </div> --}}

        <div class="newsletter-popup mfp-hide">
        <div class="pincode-modal-container">
            <!-- Close Button with SVG Cross -->
            <button type="button" class="pincode-modal-close mfp-close" title="Close (Esc)" aria-label="Close">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2582e7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="pointer-events: none;">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>

            <!-- Brand Logo -->
            <div class="pincode-modal-logo text-center">
                <img src="{{ asset('frontend/images/header-logo.png') }}" alt="TryNew" class="pincode-logo-img" loading="lazy" decoding="async">
            </div>

            <!-- Location Badge Icon -->
            <div class="pincode-location-badge text-center">
                <div class="pincode-location-icon-wrap">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="#2582e7" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                    </svg>
                </div>
            </div>

            <!-- Title & Subtitle -->
            <h3 class="pincode-modal-title">Where should we deliver?</h3>
            <p class="pincode-modal-subtitle" id="pincodeModalSubtitle">Enter your pincode to check delivery availability</p>

            <!-- Form with Pill Input -->
            <form id="pincodeForm" class="pincode-form" novalidate data-no-validate="true">
                <div class="pincode-input-pill">
                    <div class="pincode-input-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="#2582e7" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                        </svg>
                    </div>
                    <input type="text" class="pincode-input-field"
                        oninput="this.value = this.value.replace(/[^0-9]/g, ''); $('#pincodeResponse').html('');" id="pincode" name="pincode"
                        placeholder="Enter 6 digit pincode" value="{{ session('pincode') }}" maxlength="6" data-no-validate="true">
                    <button type="submit" class="pincode-submit-btn">Check</button>
                </div>
                <!-- Response / Error Message Container (BELOW the input pill container) -->
                <div id="pincodeResponse" class="pincode-response-msg text-center"></div>
            </form>

            <!-- Subtext (App & Deals with Shield and Heart icons) -->
            <div class="pincode-app-subtext">
                <svg class="pincode-shield-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2582e7" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <path d="M9 12l2 2 4-4"/>
                </svg>
                <span>Download mobile app &amp; unlock more deals</span>
                <svg class="pincode-heart-icon" width="15" height="15" viewBox="0 0 24 24" fill="#2582e7">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </div>

            <!-- Feature Badges Grid -->
            <div class="pincode-features-row">
                <!-- Feature 1 -->
                <div class="pincode-feature-col">
                    <div class="pincode-feature-icon-box">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#2582e7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="1" y="3" width="15" height="13"></rect>
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                            <circle cx="5.5" cy="18.5" r="2.5"></circle>
                            <circle cx="18.5" cy="18.5" r="2.5"></circle>
                        </svg>
                    </div>
                    <div class="pincode-feature-title">Fast Delivery</div>
                    <div class="pincode-feature-desc">Quick &amp; reliable</div>
                </div>

                <!-- Feature 2 -->
                <div class="pincode-feature-col">
                    <div class="pincode-feature-icon-box">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#2582e7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2a2 2 0 0 0-2 2c0 .6.3 1.1.7 1.5L5 9.5v1.5h14V9.5L13.3 5.5c.4-.4.7-.9.7-1.5a2 2 0 0 0-2-2z"/>
                            <path d="M7 11l-1.5 10h13L17 11"/>
                            <path d="M9.5 15c1.5 1 3.5 1 5 0"/>
                        </svg>
                    </div>
                    <div class="pincode-feature-title">Trendy Styles</div>
                    <div class="pincode-feature-desc">For every you</div>
                </div>

                <!-- Feature 3 -->
                <div class="pincode-feature-col">
                    <div class="pincode-feature-icon-box">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#2582e7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 8l8-4 8 4v8l-8 4-8-4V8z"/>
                            <path d="M4 8l8 4 8-4"/>
                            <path d="M12 12v8"/>
                            <path d="M9.5 15l-2.5-2.5 2.5-2.5"/>
                            <path d="M7 12.5h4.5a2.5 2.5 0 0 1 2.5 2.5v.5"/>
                        </svg>
                    </div>
                    <div class="pincode-feature-title">Easy Returns</div>
                    <div class="pincode-feature-desc">Hassle free</div>
                </div>
            </div>

            <!-- Google Play Store Badge -->
            <div class="pincode-playstore-wrap text-center">
                <a href="javascript:void(0);">
                    <img src="{{ asset('frontend/images/google_play.png') }}" alt="GET IT ON Google Play" class="pincode-playstore-img">
                </a>
            </div>
        </div>
    </div>

    <style>
        /* Base Popup Overlay */
        .mfp-newsletter.mfp-bg {
            background: rgba(15, 23, 42, 0.45) !important;
            backdrop-filter: blur(6px) !important;
            -webkit-backdrop-filter: blur(6px) !important;
            opacity: 1 !important;
        }

        .mfp-newsletter .mfp-container {
            padding: 16px 10px !important;
            text-align: center !important;
        }

        .mfp-newsletter .mfp-content {
            max-width: 440px !important;
            width: calc(100% - 24px) !important;
            border-radius: 28px !important;
            box-shadow: none !important;
            background: transparent !important;
            margin: 0 auto !important;
            text-align: center !important;
            display: inline-block !important;
            vertical-align: middle !important;
            float: none !important;
        }

        .newsletter-popup {
            background-image: url("{{ asset('frontend/images/pincode_bg.png') }}?v=6") !important;
            background-size: 100% 100% !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
            background-color: #dbeeff !important;
            border-radius: 28px !important;
            padding: 0 !important;
            max-width: 440px !important;
            width: 100% !important;
            margin: 0 auto !important;
            box-shadow: 0 20px 50px rgba(0, 50, 120, 0.25) !important;
            overflow: hidden !important;
            position: relative !important;
            text-align: center !important;
            box-sizing: border-box !important;
        }

        .pincode-modal-container {
            padding: 28px 24px 24px !important;
            position: relative !important;
            background: transparent !important;
            border-radius: 28px !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .newsletter-popup .pincode-modal-close.mfp-close {
            position: absolute !important;
            top: 14px !important;
            right: 14px !important;
            width: 32px !important;
            height: 32px !important;
            line-height: 1 !important;
            border-radius: 50% !important;
            background: #ffffff !important;
            border: 1.5px solid #bfdbfe !important;
            color: #2582e7 !important;
            opacity: 1 !important;
            text-align: center !important;
            padding: 0 !important;
            margin: 0 !important;
            cursor: pointer !important;
            box-shadow: 0 2px 8px rgba(37, 130, 231, 0.15) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            z-index: 20 !important;
            text-indent: 0 !important;
        }

        .newsletter-popup .pincode-modal-close.mfp-close:hover {
            background: #2582e7 !important;
            border-color: #2582e7 !important;
            transform: scale(1.06) !important;
        }

        .newsletter-popup .pincode-modal-close.mfp-close:hover svg {
            stroke: #ffffff !important;
        }

        .pincode-modal-logo {
            margin-bottom: 6px !important;
        }

        .pincode-logo-img {
            height: 44px !important;
            width: auto !important;
            object-fit: contain !important;
            display: inline-block !important;
            filter: brightness(0) saturate(100%) invert(39%) sepia(88%) saturate(1637%) hue-rotate(196deg) brightness(96%) contrast(92%) drop-shadow(0px 2px 4px rgba(37, 130, 231, 0.2)) !important;
        }

        .pincode-location-badge {
            margin: 8px 0 12px !important;
        }

        .pincode-location-icon-wrap {
            width: 52px !important;
            height: 52px !important;
            background: #ffffff !important;
            border-radius: 18px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 6px 18px rgba(37, 130, 231, 0.15) !important;
            border: 1.5px solid #dbeafe !important;
        }

        .pincode-modal-title {
            font-size: 22px !important;
            font-weight: 800 !important;
            color: #0b3056 !important;
            margin: 0 0 4px 0 !important;
            text-align: center !important;
            font-family: inherit !important;
            letter-spacing: -0.3px !important;
        }

        .pincode-modal-subtitle {
            font-size: 13px !important;
            color: #475569 !important;
            text-align: center !important;
            margin: 0 0 16px 0 !important;
            font-weight: 500 !important;
        }

        .pincode-form {
            width: 100% !important;
        }

        .pincode-input-pill {
            background: #ffffff !important;
            border-radius: 35px !important;
            padding: 4px 4px 4px 16px !important;
            display: flex !important;
            align-items: center !important;
            border: 1.5px solid #bfdbfe !important;
            box-shadow: 0 4px 16px rgba(37, 130, 231, 0.12) !important;
            transition: all 0.2s ease !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .pincode-input-pill:focus-within {
            border-color: #2582e7 !important;
            box-shadow: 0 4px 20px rgba(37, 130, 231, 0.22) !important;
        }

        .pincode-input-icon {
            display: flex !important;
            align-items: center !important;
            margin-right: 10px !important;
            flex-shrink: 0 !important;
        }

        .pincode-input-field,
        .pincode-input-field.fv-invalid,
        .pincode-input-field:invalid,
        .pincode-input-field:focus {
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
            flex: 1 !important;
            font-size: 14px !important;
            color: #1e293b !important;
            font-weight: 500 !important;
            padding: 10px 0 !important;
            height: auto !important;
            min-width: 0 !important;
        }

        .pincode-input-pill .fv-error,
        .pincode-input-pill label.error,
        .pincode-input-pill span.error,
        .pincode-input-pill .error {
            display: none !important;
        }

        .pincode-input-field::placeholder {
            color: #94a3b8 !important;
            font-weight: 400 !important;
        }

        .pincode-submit-btn {
            background: #2582e7 !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 25px !important;
            padding: 10px 26px !important;
            font-size: 14px !important;
            font-weight: 700 !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
            white-space: nowrap !important;
            box-shadow: 0 4px 12px rgba(37, 130, 231, 0.25) !important;
            flex-shrink: 0 !important;
        }

        .pincode-submit-btn:hover {
            background: #1d6ed6 !important;
            box-shadow: 0 6px 16px rgba(37, 130, 231, 0.35) !important;
        }

        .pincode-app-subtext {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            color: #1e3a8a !important;
            margin: 18px 0 !important;
            text-align: center !important;
            flex-wrap: wrap !important;
        }

        .pincode-features-row {
            display: flex !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
            margin: 20px 0 6px !important;
            padding-top: 2px !important;
            width: 100% !important;
        }

        .pincode-feature-col {
            flex: 1 !important;
            text-align: center !important;
            padding: 0 4px !important;
            position: relative !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            min-width: 0 !important;
        }

        .pincode-feature-col:not(:last-child)::after {
            content: '' !important;
            position: absolute !important;
            right: 0 !important;
            top: 5px !important;
            height: 52px !important;
            width: 1px !important;
            background: #bfdbfe !important;
        }

        .pincode-feature-icon-box {
            width: 48px !important;
            height: 48px !important;
            border-radius: 50% !important;
            background: #dbeafe !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin-bottom: 8px !important;
            box-shadow: 0 2px 8px rgba(37, 130, 231, 0.12) !important;
        }

        .pincode-feature-title {
            font-size: 11.5px !important;
            font-weight: 700 !important;
            color: #1e293b !important;
            line-height: 1.2 !important;
            margin-bottom: 2px !important;
            white-space: normal !important;
            text-align: center !important;
        }

        .pincode-feature-desc {
            font-size: 10.5px !important;
            color: #64748b !important;
            line-height: 1.2 !important;
            white-space: normal !important;
            text-align: center !important;
        }

        .pincode-playstore-wrap {
            margin-top: 14px !important;
            width: 100% !important;
        }

        .pincode-playstore-img {
            height: 42px !important;
            width: auto !important;
            object-fit: contain !important;
            transition: transform 0.2s ease !important;
            display: inline-block !important;
        }

        .pincode-playstore-img:hover {
            transform: translateY(-1px) !important;
        }

        /* Mobile View Sizing and Responsiveness */
        @media (max-width: 767px) {
            .mfp-newsletter .mfp-container {
                padding: 12px 8px !important;
            }

            .mfp-newsletter .mfp-content {
                width: calc(100% - 16px) !important;
                max-width: 420px !important;
                margin: 0 auto !important;
                text-align: center !important;
            }

            .newsletter-popup {
                border-radius: 24px !important;
            }

            .pincode-modal-container {
                padding: 24px 18px 20px !important;
            }

            .pincode-modal-title {
                font-size: 21px !important;
                margin-bottom: 4px !important;
            }

            .pincode-modal-subtitle {
                font-size: 13px !important;
                margin-bottom: 15px !important;
            }

            .pincode-input-pill {
                padding: 4px 4px 4px 14px !important;
            }

            .pincode-input-field {
                font-size: 14px !important;
            }

            .pincode-submit-btn {
                padding: 10px 22px !important;
                font-size: 14px !important;
            }

            .pincode-app-subtext {
                font-size: 12px !important;
                gap: 5px !important;
                margin: 15px 0 !important;
            }

            .pincode-feature-title {
                font-size: 11.5px !important;
            }

            .pincode-feature-desc {
                font-size: 10.5px !important;
            }

            .pincode-feature-icon-box {
                width: 46px !important;
                height: 46px !important;
                margin-bottom: 6px !important;
            }

            .pincode-playstore-img {
                height: 40px !important;
            }
        }
    </style>

    <style>
        .mfp-content:not(.mfp-newsletter .mfp-content) {
            width: 60% !important;
        }

       .center-toast {
           position: fixed;
           top: 50%;
           left: 50%;
           transform: translate(-50%, -50%);
           z-index: 99999;
           min-width: 220px;
           max-width: 90vw;
           padding: 12px 18px;
           color: #fff;
           border-radius: 10px;
           text-align: center;
           font-weight: 600;
           box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
           opacity: 0;
           pointer-events: none;
           transition: opacity .2s ease;
       }

       .center-toast.show {
           opacity: 1;
       }

       .center-toast.success {
           background: #1c9c53;
       }

       .center-toast.error {
           background: #d13434;
       }
   </style>
   <div id="centerToast" class="center-toast" aria-live="polite"></div>

   <!-- Order Placed Successfully Modal Popup -->
   <div id="orderSuccessModal" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.65); z-index: 9999999; align-items: center; justify-content: center; backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);">
       <div style="background: #ffffff; border-radius: 20px; max-width: 440px; width: 90%; padding: 36px 26px; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); position: relative; animation: orderModalPop 0.25s ease-out;">
           <div style="width: 76px; height: 76px; background: #ecfdf5; border: 2px solid #a7f3d0; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; color: #10b981;">
               <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                   <polyline points="20 6 9 17 4 12"></polyline>
               </svg>
           </div>
           <h3 style="font-size: 1.45rem; font-weight: 700; color: #1e293b; margin-bottom: 12px; font-family: inherit;">
               Order Placed Successfully!
           </h3>
           <p id="orderSuccessModalMsg" style="font-size: 0.98rem; color: #64748b; line-height: 1.6; margin-bottom: 24px;">
               Your order has been placed successfully!
           </p>
           <button type="button" id="orderSuccessModalOkBtn" style="background: linear-gradient(90deg, #ffa801 0%, #ff5e57 100%); color: #ffffff; font-weight: 700; border-radius: 12px; padding: 12px 42px; border: none; font-size: 1rem; cursor: pointer; box-shadow: 0 4px 15px rgba(255, 168, 1, 0.35); min-width: 140px; transition: transform 0.15s ease, box-shadow 0.15s ease;" onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 6px 20px rgba(255, 168, 1, 0.45)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(255, 168, 1, 0.35)';">
               OK
           </button>
       </div>
   </div>
   <style>
       @keyframes orderModalPop {
           0% { opacity: 0; transform: scale(0.88); }
           100% { opacity: 1; transform: scale(1); }
       }
   </style>

   <!-- Start of Quick View -->
    <style>
        /* Premium Login Modal UI Redesign */
        .login-register-popup {
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            max-width: 480px;
            margin: 0 auto;
            position: relative;
            padding: 0;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .login-register-popup.forgot-active .nav-tabs,
        .login-register-popup.forgot-active .tab-content {
            display: none !important;
        }

        .login-register-popup .row {
            margin: 0;
        }

        .login-register-popup .col-md-6 {
            padding: 0;
        }

        .login-register-popup .custom-login-inner {
            padding: 30px 45px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: transparent !important;
            box-shadow: none !important;
            border-radius: 24px !important;
            border: none !important;
        }

        .login-register-popup .tab-nav-underline {
            border-bottom: 2px solid #f1f5f9;
            margin-bottom: 35px;
        }

        .login-register-popup .nav-tabs {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            width: 100% !important;
            border-bottom: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .login-register-popup .nav-tabs .nav-item {
            margin-bottom: -2px;
            flex: 1;
            text-align: center;
        }

        .login-register-popup .nav-tabs .nav-link {
            font-weight: 800;
            font-size: 1.15rem;
            color: #94a3b8;
            padding: 14px 24px;
            border: none;
            background: transparent;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            width: 100%;
            display: block;
        }

        .login-register-popup .nav-tabs .nav-link:hover {
            color: #64748b;
        }

        .login-register-popup .nav-tabs .nav-link.active {
            color: #0088dd;
            border-bottom: 3px solid #0088dd;
        }

        /* Form Styles */
        .login-register-popup .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .login-register-popup .form-group label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #475569;
            margin-bottom: 8px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .login-register-popup .form-control {
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            padding: 14px 18px;
            font-size: 1.05rem;
            color: #1e293b;
            background-color: #f8fafc;
            transition: all 0.3s ease;
            width: 100%;
        }

        .login-register-popup .form-control:focus {
            border-color: #0088dd;
            background-color: #fff;
            box-shadow: 0 0 0 4px rgba(0, 136, 221, 0.1);
            outline: none;
        }

        .login-register-popup .toggle-password,
        .login-register-popup .toggle-password-1,
        .login-register-popup .toggle-password-2 {
            color: #94a3b8;
            font-size: 1.2rem;
            transition: color 0.2s;
            position: absolute;
            right: 18px !important;
            top: 43px !important;
            bottom: auto !important;
            margin-top: 0 !important;
            cursor: pointer;
        }

        .login-register-popup .toggle-password:hover,
        .login-register-popup .toggle-password-1:hover,
        .login-register-popup .toggle-password-2:hover {
            color: #0088dd;
        }

        .login-register-popup .form-checkbox {
            margin-bottom: 28px;
            font-size: 0.95rem;
        }

        .login-register-popup .form-checkbox label {
            color: #64748b;
            font-weight: 500;
            cursor: pointer;
            margin-left: 8px;
        }

        .login-register-popup .form-checkbox a {
            color: #0088dd;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
        }

        .login-register-popup .form-checkbox a:hover {
            color: #006bb3;
            text-decoration: underline;
        }

        .login-register-popup .btn {
            width: 100%;
            padding: 16px;
            font-size: 1.15rem;
            font-weight: 800;
            border-radius: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border: none;
        }

        .login-register-popup .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.25);
        }

        .login-register-popup .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.35);
        }

        .login-register-popup .btn-primary {
            background: linear-gradient(135deg, #0088dd 0%, #006bb3 100%);
            color: #fff;
            box-shadow: 0 6px 15px rgba(0, 136, 221, 0.25);
        }

        .login-register-popup .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 136, 221, 0.35);
        }

        .login-register-popup .image-wrapper {
            height: 100%;
            min-height: 550px;
            background: linear-gradient(135deg, #f0f7ff 0%, #e0f2fe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            position: relative;
        }

        .login-register-popup .image-wrapper::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('{{ asset('website_assets/images/icons/login.jpg') }}') center center / cover no-repeat;
            opacity: 0.9;
            mix-blend-mode: multiply;
        }
        
        .login-register-popup .image-wrapper img {
            display: none;
        }

        /* Force proper scroll inside Magnific Popup */
        .mfp-wrap {
            overflow-y: scroll !important;
        }

        @media (max-width: 767px) {
            .login-register-popup .custom-login-inner {
                padding: 30px 15px !important;
            }
            .login-register-popup .image-wrapper {
                display: none;
            }
            .login-register-popup {
                width: 90vw !important;
                max-width: 400px !important;
                border-radius: 16px !important;
                margin: 0 auto !important;
                display: block !important;
                float: none !important;
            }
            .login-register-popup.mfp-hide {
                display: none !important;
            }
            .login-register-popup.forgot-active .nav-tabs,
            .login-register-popup.forgot-active .tab-content {
                display: none !important;
            }
            .login-register-popup .nav-tabs .nav-link {
                padding: 12px 5px !important;
                font-size: 1.05rem !important;
                white-space: nowrap !important;
            }
            .mfp-container {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                padding-left: 15px !important;
                padding-right: 15px !important;
                text-align: center !important;
            }
            .mfp-content:not(.mfp-newsletter .mfp-content) {
                display: block !important;
                text-align: left !important;
                float: none !important;
                margin: 0 auto !important;
                width: 100% !important;
            }
        }
    </style>
    <div class="login-register-popup mfp-hide">
        <div class="row w-100 m-0">
            <div class="col-md-12 mb-0 p-0">
                <div class="custom-login-inner" style="position: relative;">
                   <button type="button" onclick="$.magnificPopup.close()" style="position: absolute; top: 12px; right: 16px; font-size: 28px; font-weight: 400; line-height: 1; color: #7cb8eb; background: transparent; border: none; cursor: pointer; transition: color 0.2s; z-index: 1045; padding: 0;" onmouseover="this.style.color='#0088dd'" onmouseout="this.style.color='#7cb8eb'" title="Close">&times;</button>
                   <div class="tab tab-nav-boxed tab-nav-center tab-nav-underline">
                       <ul class="nav nav-tabs text-uppercase" role="tablist">
                           <li class="nav-item">
                               <a href="#sign-in" class="nav-link active">Sign In</a>
                           </li>
                           <li class="nav-item">
                               <a href="#sign-up" class="nav-link">Sign Up</a>
                           </li>
                       </ul>
                       <div class="tab-content">

                           <div class="tab-pane active" id="sign-in">
                               <form id="login-form" class="ebb-form" autocomplete="Off" novalidate>
                                   <div id="login-error-alert" class="text-center mb-3" style="display:none; font-weight:500; color: #ef4444 !important; font-size: 1.1rem;"></div>
                                   <div class="form-group">
                                       <label>Mobile Number *</label>
                                       <input type="text" class="form-control" name="username"
                                           id="login_username" placeholder="Enter your mobile number" 
                                           value="{{ request()->cookie('remember_customer_username') ?? Cookie::get('remember_customer_username') ?? '' }}"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="10">
                                   </div>
                                   <div class="form-group mb-0 position-relative">
                                       <label>Password *</label>
                                       <input type="password" class="form-control" name="password"
                                           id="login_password" placeholder="Enter your password"
                                           value="{{ request()->cookie('remember_customer_password') ?? Cookie::get('remember_customer_password') ?? '' }}">

                                       <i class="fa-solid fa-eye toggle-password" onclick="togglePassword()"></i>
                                   </div>
                                   <div class="form-checkbox d-flex align-items-center justify-content-between mt-3 mb-3">
                                       <div class="d-flex align-items-center m-0" style="gap: 8px;">
                                           <input type="checkbox" id="remember_customer" name="remember" value="1"
                                               {{ (request()->hasCookie('remember_customer_check') || Cookie::has('remember_customer_check') || request()->hasCookie('remember_customer_username') || Cookie::has('remember_customer_username')) ? 'checked' : '' }}
                                               style="cursor: pointer; width: 17px; height: 17px; accent-color: #0088dd; margin: 0;">
                                           <label for="remember_customer" style="cursor: pointer; font-size: 0.95rem; color: #555; user-select: none; margin: 0; font-weight: 500;">Remember me</label>
                                       </div>
                                       <a href="javascript:void(0)" onclick="showForgotPasswordPanel()" style="font-size: 0.95rem; color: #0088dd; font-weight: 500;">Lost your password?</a>
                                   </div>

                                   <button type="button" class="btn btn-success" onclick="cuslogin()"
                                       id="cus_login"> Login</button>
                               </form>
                           </div>

                             <div class="tab-pane" id="sign-up">
                                <div id="register-success-panel" style="display: none; text-align: center; padding: 30px 20px;">
                                    <i class="fas fa-check-circle" style="font-size: 60px; color: #43a047; margin-bottom: 20px;"></i>
                                    <h4 style="font-weight: 700; color: #333; margin-bottom: 10px; font-size: 1.8rem;">Registration Successful!</h4>
                                    <p style="color: #666; font-size: 1.3rem; margin-bottom: 25px;">Your account has been created successfully.</p>
                                    <button type="button" class="btn btn-primary" onclick="showLoginTab()" style="border-radius: 20px; text-transform: uppercase;">Login Now</button>
                                </div>
                                <form id="register-form" class="ebb-form" autocomplete="off" novalidate>
                                    <div id="register-error-alert" class="text-center mb-3" style="display:none; font-weight:500; color: #ef4444 !important; font-size: 1.1rem;"></div>
                                   <div class="form-group">
                                       <label>Customer Name *</label>
                                       <input type="text" class="form-control" name="email_1"
                                           id="register_username" placeholder="E.g. John Doe" style="text-transform:uppercase"
                                           autocomplete="new-username">
                                   </div>
                                   <div class="form-group">
                                       <label>Email Address *</label>
                                       <input type="text" class="form-control" name="email_1" id="register_email"
                                           onblur="isEmail(this.value)" placeholder="E.g. john@example.com">
                                   </div>
                                   <div class="form-group">
                                       <label>Phone Number *</label>
                                       <input type="text" class="form-control" name="phone-number"
                                           id="register_mobile" onblur="verify_mobile(this.value)"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="10"
                                           placeholder="E.g. 9876543210">
                                   </div>
                                   <div class="form-group mb-4 position-relative">
                                       <label>Password *</label>
                                       <input type="password" class="form-control" name="password_1"
                                           id="register_password" onblur="pass_verify(this.value)"
                                           placeholder="Create a strong password" autocomplete="new-pass">
                                       <i class="fa-solid fa-eye toggle-password-1"
                                           onclick="togglePasswordRegister('register_password', this)"
                                           style="position:absolute; right:10px; margin-top:-30px; cursor:pointer;">
                                       </i>
                                   </div>
                                   <div class="form-group mb-4 position-relative">
                                       <label>Confirm Password *</label>
                                       <input type="password" class="form-control" name="password_1"
                                           id="register_cpassword" onblur="cpass_verify(this.value)"
                                           placeholder="Re-enter password" autocomplete="off">
                                       <i class="fa-solid fa-eye toggle-password-2"
                                           onclick="togglePasswordRegister('register_cpassword', this)"
                                           style="position:absolute; right:10px; margin-top:-30px; cursor:pointer;">
                                       </i>
                                   </div>

                                   <div class="form-checkbox d-flex align-items-center justify-content-between mb-4">
                                        <div>
                                            <input type="checkbox" class="custom-checkbox" id="remember" name="remember" required>
                                            <label for="remember" class="font-size-md mb-0">I agree to the <a href="{{ url('/privacy-policy') }}" target="_blank" onclick="event.stopPropagation();" class="text-primary font-size-md">Privacy Policy</a></label>
                                            <div id="policy-error" class="text-danger" style="display:none; font-size: 8px; margin-top: 5px; font-weight: 500;">Please agree to the Privacy Policy to register.</div>
                                        </div>
                                    </div>
                                   <button type="button" id="cus_register" onclick="cusregister()"
                                       class="btn btn-primary">Create Account</button>

                               </form>
                           </div>
                        </div>

                        {{-- Forgot Password Panel --}}
                        <div id="forgot-password-panel" style="display: none;">
                            {{-- Step 1: Email --}}
                            <div id="forgot-step-email">
                                <h5 style="font-weight: 700; color: #333; margin-bottom: 6px; font-size: 1.6rem;">Forgot Password</h5>
                                <p style="color: #888; font-size: 1.2rem; margin-bottom: 20px;">Enter your registered email to receive an OTP.</p>
                                <div id="forgot-error-alert" class="text-center mb-3" style="display:none; font-weight:500; font-size: 1.1rem;"></div>
                                <div class="form-group">
                                    <label>Email Address *</label>
                                    <input type="email" class="form-control" id="forgot_email" placeholder="E.g. john@example.com">
                                </div>
                                <button type="button" class="btn btn-success" onclick="sendForgotOtp()" id="btn-send-otp">Send OTP</button>
                                <div class="text-center mt-3">
                                    <a href="javascript:void(0)" onclick="hideForgotPasswordPanel()" style="color: #0088dd; font-size: 1.2rem;"><i class="fas fa-arrow-left" style="margin-right: 5px;"></i>Back to Sign In</a>
                                </div>
                            </div>

                            {{-- Step 2: OTP Verification --}}
                            <div id="forgot-step-otp" style="display: none;">
                                <h5 style="font-weight: 700; color: #333; margin-bottom: 6px; font-size: 1.6rem;">Verify OTP</h5>
                                <p style="color: #888; font-size: 1.2rem; margin-bottom: 5px;">We've sent a 6-digit OTP to your email.</p>
                                <p id="forgot-otp-email-hint" style="color: #0088dd; font-size: 1.2rem; font-weight: 600; margin-bottom: 20px;"></p>
                                <div id="otp-error-alert" class="text-center mb-3" style="display:none; font-weight:500; font-size: 1.1rem;"></div>
                                <div class="form-group">
                                    <label>Enter OTP *</label>
                                    <div style="display: flex; gap: 8px; justify-content: center;">
                                        <input type="text" class="form-control otp-input" id="otp_1" maxlength="1" oninput="this.value=this.value.replace(/[^0-9]/g,''); otpAutoFocus(this, 'otp_2')" style="width: 48px; height: 52px; text-align: center; font-size: 22px; font-weight: 700; border-radius: 10px; border: 2px solid #ddd; padding: 0;">
                                        <input type="text" class="form-control otp-input" id="otp_2" maxlength="1" oninput="this.value=this.value.replace(/[^0-9]/g,''); otpAutoFocus(this, 'otp_3')" onkeydown="otpBackspace(event, 'otp_1')" style="width: 48px; height: 52px; text-align: center; font-size: 22px; font-weight: 700; border-radius: 10px; border: 2px solid #ddd; padding: 0;">
                                        <input type="text" class="form-control otp-input" id="otp_3" maxlength="1" oninput="this.value=this.value.replace(/[^0-9]/g,''); otpAutoFocus(this, 'otp_4')" onkeydown="otpBackspace(event, 'otp_2')" style="width: 48px; height: 52px; text-align: center; font-size: 22px; font-weight: 700; border-radius: 10px; border: 2px solid #ddd; padding: 0;">
                                        <input type="text" class="form-control otp-input" id="otp_4" maxlength="1" oninput="this.value=this.value.replace(/[^0-9]/g,''); otpAutoFocus(this, 'otp_5')" onkeydown="otpBackspace(event, 'otp_3')" style="width: 48px; height: 52px; text-align: center; font-size: 22px; font-weight: 700; border-radius: 10px; border: 2px solid #ddd; padding: 0;">
                                        <input type="text" class="form-control otp-input" id="otp_5" maxlength="1" oninput="this.value=this.value.replace(/[^0-9]/g,''); otpAutoFocus(this, 'otp_6')" onkeydown="otpBackspace(event, 'otp_4')" style="width: 48px; height: 52px; text-align: center; font-size: 22px; font-weight: 700; border-radius: 10px; border: 2px solid #ddd; padding: 0;">
                                        <input type="text" class="form-control otp-input" id="otp_6" maxlength="1" oninput="this.value=this.value.replace(/[^0-9]/g,'');" onkeydown="otpBackspace(event, 'otp_5')" style="width: 48px; height: 52px; text-align: center; font-size: 22px; font-weight: 700; border-radius: 10px; border: 2px solid #ddd; padding: 0;">
                                    </div>
                                </div>
                                <button type="button" class="btn btn-success" onclick="verifyForgotOtp()" id="btn-verify-otp">Verify OTP</button>
                                <div class="text-center mt-3" style="display: flex; justify-content: space-between; align-items: center;">
                                    <a href="javascript:void(0)" onclick="showForgotStepEmail()" style="color: #0088dd; font-size: 1.2rem;"><i class="fas fa-arrow-left" style="margin-right: 5px;"></i>Back</a>
                                    <a href="javascript:void(0)" onclick="resendForgotOtp()" id="resend-otp-link" style="color: #888; font-size: 1.2rem;">Resend OTP</a>
                                </div>
                            </div>

                            {{-- Step 3: New Password --}}
                            <div id="forgot-step-password" style="display: none;">
                                <h5 style="font-weight: 700; color: #333; margin-bottom: 6px; font-size: 1.6rem;">Set New Password</h5>
                                <p style="color: #888; font-size: 1.2rem; margin-bottom: 20px;">Create a new password for your account.</p>
                                <div id="reset-error-alert" class="text-center mb-3" style="display:none; font-weight:500; font-size: 1.1rem;"></div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" class="form-control" id="forgot_email_display" readonly style="background: #f5f5f5; color: #888;">
                                </div>
                                <div class="form-group mb-4 position-relative">
                                    <label>New Password *</label>
                                    <input type="password" class="form-control" id="forgot_new_password" placeholder="Minimum 8 characters">
                                    <i class="fa-solid fa-eye toggle-password-1" onclick="togglePasswordRegister('forgot_new_password', this)" style="position:absolute; right:10px; margin-top:-30px; cursor:pointer;"></i>
                                </div>
                                <div class="form-group mb-4 position-relative">
                                    <label>Confirm Password *</label>
                                    <input type="password" class="form-control" id="forgot_confirm_password" placeholder="Re-enter password">
                                    <i class="fa-solid fa-eye toggle-password-2" onclick="togglePasswordRegister('forgot_confirm_password', this)" style="position:absolute; right:10px; margin-top:-30px; cursor:pointer;"></i>
                                </div>
                                <button type="button" class="btn btn-success" onclick="resetForgotPassword()" id="btn-reset-password">Reset Password</button>
                            </div>
                        </div>

                   </div>
               </div>
           </div>
           </div>
       </div>
   </div>

   <script>
       const isCustomerLoggedIn = <?= session()->has('customer_id') ? 'true' : 'false' ?>;

       window.safeSwal = function(title, text, icon) {
           if (typeof swal === 'function') {
               try {
                   swal(title, text, icon);
               } catch (e) {
                   try {
                       new swal(title, text, icon);
                   } catch (err) {
                       alert(text || title);
                   }
               }
           } else {
               alert(text || title);
           }
       };

       window.showCenterMessage = function(message, type = 'success') {
           const toast = document.getElementById('centerToast');
           if (!toast) return;
           toast.classList.remove('success', 'error', 'show');
           toast.classList.add(type === 'error' ? 'error' : 'success');
           toast.textContent = message || '';
           toast.classList.add('show');
           clearTimeout(window.centerToastTimer);
           window.centerToastTimer = setTimeout(function() {
               toast.classList.remove('show');
           }, 2200);
       };

       window.showOrderSuccessPopup = function(message, orderId) {
           var modal = document.getElementById('orderSuccessModal');
           if (!modal) return;
           var msgEl = document.getElementById('orderSuccessModalMsg');
           if (msgEl) {
               var displayMsg = message || 'Your order has been placed successfully!';
               if (orderId && !displayMsg.includes(orderId)) {
                   displayMsg = 'Your order has been placed successfully!<br><span style="font-weight: 600; color: #334155;">Order ID: ' + orderId + '</span>';
               } else if (displayMsg.includes('Order ID:')) {
                   displayMsg = displayMsg.replace(/(Order ID:\s*[^\s<]+)/i, '<br><span style="font-weight: 600; color: #334155;">$1</span>');
               }
               msgEl.innerHTML = displayMsg;
           }
           modal.style.display = 'flex';
           document.body.style.overflow = 'hidden';
       };

       window.closeOrderSuccessPopup = function() {
           var modal = document.getElementById('orderSuccessModal');
           if (modal) {
               modal.style.display = 'none';
               document.body.style.overflow = '';
           }
       };

       $(document).on('click', '#orderSuccessModalOkBtn', function() {
           window.closeOrderSuccessPopup();
       });

       $(document).on('click', '#orderSuccessModal', function(e) {
           if (e.target === this) {
               window.closeOrderSuccessPopup();
           }
       });

       window.syncCartCount = function(count) {
           const safeCount = Math.max(0, parseInt(count || 0, 10) || 0);
           $('.cart-count').html(safeCount);
           if (!isCustomerLoggedIn) {
               localStorage.setItem('oxy_cart_count', String(safeCount));
           } else {
               localStorage.removeItem('oxy_cart_count');
           }
       };

       function applyInitialCartCount() {
           if (!isCustomerLoggedIn) {
               const stored = parseInt(localStorage.getItem('oxy_cart_count') || '0', 10) || 0;
               $('.cart-count').html(stored);
           }
       }

       function addwishlist(pid, el) {

            var user_id = '<?= session()->get('customer_id') ?>';
 
            if (user_id == 0 || user_id == '') {
                var event = window.event || arguments.callee.caller.arguments[0];
                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (event.stopImmediatePropagation) {
                        event.stopImmediatePropagation();
                    }
                }
                showLoginPopup();
                return false;
            }

           var product_id = pid;
           var url = '<?= route('add-wishlist') ?>';
           $.ajax({
               url: url,
               type: "GET",
               data: {
                   "_token": "{{ csrf_token() }}",
                   "product_id": product_id
               },
               dataType: "json",
               success: function(data) {
                   safeSwal("Success!", "Wishlist Added Successfully", "success");
                   $('.wishcount').html(data.wishcount);
                   if (el) {
                       $(el).removeClass('w-icon-heart').addClass('w-icon-heart-full').css('color', '#ef4444');
                   }
               },
               error: function(data) {
                   console.log('Error:', data);
               }
           });


       }
   </script>

   <!-- Non-Critical CSS (Loaded after page paint) -->
   <link rel="stylesheet" type="text/css" href="<?= asset('frontend') ?>/vendor/fontawesome-free/css/all.min.css" media="print" onload="this.media='all'">
   <noscript><link rel="stylesheet" type="text/css" href="<?= asset('frontend') ?>/vendor/fontawesome-free/css/all.min.css"></noscript>
   <link rel="stylesheet" type="text/css" href="<?= asset('frontend') ?>/vendor/animate/animate.min.css" media="print" onload="this.media='all'">
   <link rel="stylesheet" type="text/css" href="<?= asset('frontend') ?>/vendor/magnific-popup/magnific-popup.min.css" media="print" onload="this.media='all'">

   <!-- Plugin JS File -->

   <script src="<?= asset('frontend') ?>/vendor/photoswipe/photoswipe.min.js" defer></script>
   <script src="<?= asset('frontend') ?>/vendor/photoswipe/photoswipe-ui-default.min.js" defer></script>
   <script src="<?= asset('frontend') ?>/vendor/parallax/parallax.min.js" defer></script>
   <script src="<?= asset('frontend') ?>/vendor/jquery.plugin/jquery.plugin.min.js"></script>
   <script src="<?= asset('frontend') ?>/vendor/swiper/swiper-bundle.min.js"></script>
   <script src="<?= asset('frontend') ?>/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
   <script src="<?= asset('frontend') ?>/vendor/skrollr/skrollr.min.js" defer></script>
   <script src="<?= asset('frontend') ?>/vendor/magnific-popup/jquery.magnific-popup.min.js" defer></script>
   <script src="<?= asset('frontend') ?>/vendor/zoom/jquery.zoom.js" defer></script>
   <script src="<?= asset('frontend') ?>/vendor/jquery.countdown/jquery.countdown.min.js" defer></script>
   <!-- Main JS -->
   <script src="<?= asset('frontend') ?>/js/main.min.js"></script>
   <script src="<?= asset('frontend') ?>/js/notify.min.js" defer></script>
   <script>
       function togglePassword() {
           var input = document.getElementById("login_password");
           var icon = document.querySelector(".toggle-password");

           if (input.type === "password") {
               input.type = "text";
               icon.classList.remove("fa-eye");
               icon.classList.add("fa-eye-slash");
           } else {
               input.type = "password";
               icon.classList.remove("fa-eye-slash");
               icon.classList.add("fa-eye");
           }
       }





       function togglePasswordRegister(inputId, icon) {
           let input = document.getElementById(inputId);

           if (input.type === "password") {
               input.type = "text";
               icon.classList.remove("fa-eye");
               icon.classList.add("fa-eye-slash");
           } else {
               input.type = "password";
               icon.classList.remove("fa-eye-slash");
               icon.classList.add("fa-eye");
           }
       }



       function togglePasswordAccount(inputId, icon) {
           let input = document.getElementById(inputId);

           if (input.type === "password") {
               input.type = "text";
               icon.classList.remove("fa-eye");
               icon.classList.add("fa-eye-slash");
           } else {
               input.type = "password";
               icon.classList.remove("fa-eye-slash");
               icon.classList.add("fa-eye");
           }
       }



        function showLoginPopup(redirectUrl = null, prefillMobile = null) {
            var currentPincode = '{{ session()->get('pincode') ?? 0 }}';
            if (currentPincode == 0) {
                sessionStorage.setItem('pincode_for_login', 'true');
                if (redirectUrl) {
                    sessionStorage.setItem('post_login_redirect', redirectUrl);
                }
                if (prefillMobile) {
                    sessionStorage.setItem('prefill_login_mobile', prefillMobile);
                }
                showPicodePopup('login');
                return;
            }

            if (redirectUrl) {
                sessionStorage.setItem('post_login_redirect', redirectUrl);
            } else {
                sessionStorage.removeItem('post_login_redirect');
            }

            if (prefillMobile) {
                sessionStorage.setItem('prefill_login_mobile', prefillMobile);
            }
            //    Wolmart.popup({
            //        items: {
            //            src: ".login-register-popup"
            //        },
           //        type: "inline",
           //        closeBtnInside: true,                      
           //        callbacks: {
           //            close: function() {},
           //        },
           //    })
            Wolmart.popup({
                items: {
                   src: ".login-register-popup"
                },
                type: "inline",
                closeBtnInside: true
            });

            var storedMobile = prefillMobile || sessionStorage.getItem('prefill_login_mobile');
            var savedUser = localStorage.getItem('oxy_remember_customer_user') || @json(request()->cookie('remember_customer_username') ?? Cookie::get('remember_customer_username') ?? '');
            var savedPass = localStorage.getItem('oxy_remember_customer_pass') || @json(request()->cookie('remember_customer_password') ?? Cookie::get('remember_customer_password') ?? '');
            var savedCheck = localStorage.getItem('oxy_remember_customer_check') || @json((request()->hasCookie('remember_customer_check') || Cookie::has('remember_customer_check') || request()->hasCookie('remember_customer_username') || Cookie::has('remember_customer_username')) ? '1' : '');

            setTimeout(function() {
                if (savedCheck === '1') {
                    $('#remember_customer').prop('checked', true);
                    if (!$('#login_username').val() && savedUser) {
                        $('#login_username').val(savedUser);
                    }
                    if (!$('#login_password').val() && savedPass) {
                        $('#login_password').val(savedPass);
                    }
                }
                if (storedMobile) {
                    $('#login_username').val(storedMobile);
                }
            }, 80);
        }

        document.addEventListener('DOMContentLoaded', function() {
            var serverLoginMobile = @json(session('login_mobile'));
            var serverLoginRedirect = @json(session('login_redirect'));
            if (serverLoginMobile || serverLoginRedirect) {
                showLoginPopup(serverLoginRedirect || null, serverLoginMobile || null);
            }
            if (sessionStorage.getItem('open_login_after_pincode') === 'true') {
                sessionStorage.removeItem('open_login_after_pincode');
                setTimeout(function() {
                    showLoginPopup();
                }, 400);
            }
        });

       $('#pincodeForm').on('submit', function(e) {
           e.preventDefault();
           var pincode = ($('#pincode').val() || '').trim();
           if (!pincode || pincode.length !== 6 || !/^\d{6}$/.test(pincode)) {
               $('#pincodeResponse').html('<p style="color: #e11d48; font-weight: 600; margin-top: 6px; font-size: 13px;">Please enter a valid 6-digit pincode</p>');
               return false;
           }
           $('#pincodeResponse').html('<p style="color: #2582e7; font-weight: 600; margin-top: 6px; font-size: 13px;">Checking availability...</p>');
           var siteurl = "{{ url('/') }}";
           $.ajax({
               url: "{{ route('checkPincode') }}",
               type: 'POST',
               data: {
                   _token: '{{ csrf_token() }}',
                   pincode: pincode
               },
                success: function(response) {
                    if (response.status === 'success') {
                        $('#pincodeResponse').html('<p style="color: #16a34a; font-weight: 600; margin-top: 6px; font-size: 13px;">' + response.message + '</p>');
                        if (window._pincodeClickHandler) {
                            document.removeEventListener('click', window._pincodeClickHandler, true);
                            window._pincodeClickHandler = null;
                        }

                        var isForLogin = sessionStorage.getItem('pincode_for_login') === 'true';
                        sessionStorage.removeItem('pincode_for_login');

                        if (isForLogin) {
                            sessionStorage.setItem('open_login_after_pincode', 'true');
                            location.reload();
                            return;
                        }

                        var targetUrl = sessionStorage.getItem('pincode_redirect_url');
                        if (targetUrl) {
                            sessionStorage.removeItem('pincode_redirect_url');
                            window.location.href = targetUrl;
                        } else {
                            location.reload();
                        }
                    } else {
                        $('#pincodeResponse').html('<p style="color: #e11d48; font-weight: 600; margin-top: 6px; font-size: 13px;">' + response.message + '</p>');
                    }
                },
               error: function(xhr, status, error) {
                   if (xhr.status === 419) {
                       location.reload();
                       return;
                   }
                   var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'An error occurred. Please try again.';
                   $('#pincodeResponse').html(
                       '<p style="color: #e11d48; font-weight: 600; margin-top: 6px; font-size: 13px;">' + msg + '</p>'
                   );
               }
           });
       });




       function showQuickView(id) {

           var url = '<?= url('quickView') ?>/' + id;
           $.get(url, function(html) {
               Wolmart.popup({
                       items: {
                           src: $(html)
                       },
                       callbacks: {
                           open: function() {},
                           close: function() {
                               // $(".mfp-product .swiper-container")
                               //   .data("slider")
                               //   .destroy();

                           },
                       },
                   },
                   "quickview"
               );
           })
       }


       $(document).ready(function() {



             // prevent duplicate listeners
            if (window.popupListenerStarted) return;
            window.popupListenerStarted = true;

            var pincode = '{{ session()->get('pincode') ?? 0 }}';
            var popupShown = sessionStorage.getItem('pincode_popup_shown');

            if (pincode == 0) {
                window._pincodeClickHandler = function(e) {
                    // Skip if click was inside the popup
                    if (e.target.closest('.newsletter-popup') || e.target.closest('.mfp-wrap') || e.target.closest('.mfp-bg')) {
                        return;
                    }

                    // Check if clicked element is a login trigger
                    var loginTarget = e.target.closest('[onclick*="showLoginPopup"], [data-is-login="true"], .login, .sign-in, .register, a[href*="login"], .login-btn-trigger, .sticky-link[onclick*="showLoginPopup"]');
                    if (!loginTarget) {
                        var linkEl = e.target.closest('a, button, div, span');
                        if (linkEl) {
                            var text = (linkEl.innerText || '').trim().toLowerCase();
                            if (text === 'login' || text === 'sign in' || text === 'sign in / register' || text === 'register') {
                                loginTarget = linkEl;
                            }
                        }
                    }

                    if (loginTarget) {
                        sessionStorage.setItem('pincode_for_login', 'true');
                        sessionStorage.removeItem('pincode_redirect_url');
                    } else {
                        sessionStorage.removeItem('pincode_for_login');
                        // Capture redirect destination URL if they clicked on a link
                        var link = e.target.closest('a');
                        if (link && link.getAttribute('href') && !link.getAttribute('href').startsWith('javascript:') && link.getAttribute('href') !== '#') {
                            sessionStorage.setItem('pincode_redirect_url', link.href);
                        } else {
                            sessionStorage.removeItem('pincode_redirect_url');
                        }
                    }

                    e.preventDefault();
                    e.stopPropagation();

                    // Temporarily remove listener (will be re-added on popup close)
                    document.removeEventListener('click', window._pincodeClickHandler, true);

                    // Close active megamenu dropdowns
                    $('.megamenu').hide();
                    setTimeout(function() {
                        $('.megamenu').css('display', '');
                    }, 500);

                    showPicodePopup(loginTarget ? 'login' : null);
                };
                document.addEventListener('click', window._pincodeClickHandler, true);
            }
       });

       // popup function
       function showPicodePopup(mode = null) {
           var isLogin = (mode === 'login') || (sessionStorage.getItem('pincode_for_login') === 'true');
           var subtitleText = isLogin ? 'Enter pincode and then continue login' : 'Enter your pincode to check delivery availability';

           $('#pincodeModalSubtitle, .pincode-modal-subtitle').text(subtitleText);

           Wolmart.popup({
               items: {
                   src: ".newsletter-popup"
               },
               type: "inline",
               mainClass: "mfp-newsletter mfp-fadein-popup",
               callbacks: {
                   open: function() {
                       // LOCK scroll
                       $('html, body').css({
                           overflow: 'hidden',
                           height: '100%'
                       });
                       // Ensure text inside open popup is updated
                       $('#pincodeModalSubtitle, .pincode-modal-subtitle').text(subtitleText);
                   },
                   close: function() {
                       // UNLOCK scroll
                       $('html, body').css({
                           overflow: '',
                           height: ''
                       });

                       // Reset login state and message back to default on close
                       sessionStorage.removeItem('pincode_for_login');
                       $('#pincodeModalSubtitle, .pincode-modal-subtitle').text('Enter your pincode to check delivery availability');

                       // Re-attach the click listener so popup shows again on next click
                       // (only if pincode is still not set)
                       if (window._pincodeClickHandler) {
                           setTimeout(function() {
                               document.addEventListener('click', window._pincodeClickHandler, true);
                           }, 300);
                       }
                   }
               }
           });
       }


       // function getproduct(id)
       // {
       //     var url = '<?= url('quickView') ?>/'+id;
       //     $.get(url,function(html){
       //         return html;
       //     })        
       // }


        function removeCart(id, confirmRequired = false) {
            var url = '<?= route('removeCart') ?>/' + encodeURIComponent(id);

            var performDelete = function() {
                $.get(url, function(data) {
                    if (data.removed == 1) {
                        window.showCenterMessage(data.message, "success");
                        window.syncCartCount(data.count || 0);
                        showSideCart();
                        if (window.location.pathname.includes('/cart') || window.location.pathname.includes('/checkout')) {
                            location.reload();
                        }
                    }
                });
            };

            if (confirmRequired) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: "Are you sure?",
                        text: "Once deleted, you will not be able to recover this cart item!",
                        icon: "warning",
                        showCancelButton: true,
                        confirmButtonColor: '#0088dd',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, delete it!',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            performDelete();
                        }
                    });
                } else if (typeof swal === 'function') {
                    swal({
                        title: "Are you sure?",
                        text: "Once deleted, you will not be able to recover this cart item!",
                        icon: "warning",
                        buttons: true,
                        dangerMode: true,
                    }).then((willDelete) => {
                        if (willDelete) {
                            performDelete();
                        }
                    });
                } else {
                    if (confirm("Once deleted, you will not be able to recover this cart item!")) {
                        performDelete();
                    }
                }
            } else {
                performDelete();
            }
        }




       function showSideCart() {
           var url = '<?= route('getSideCart') ?>';
           $.get(url, function(data) {
               $('.sideCart').html(data);
               var currentCount = $('.sideCart .product.product-cart').length;
               window.syncCartCount(currentCount);
           });
       }


       function updateQty(id, type, domId) {
           var input = null;
           if (domId) {
               input = document.getElementById(domId);
           } else {
               input = document.querySelector('input[data-item-id="' + String(id).replace(/"/g, '\\"') + '"]');
           }
           var qty = parseInt((input ? input.value : '1') || '1', 10);
           var nextQty = (type == 'Add') ? qty + 1 : ((type == 'Minus' && qty > 1) ? qty - 1 : qty);

           if (id) {
               var url = '<?= route('updateQty') ?>';
               $.post(url, {
                   id: id,
                   'qty': nextQty,
                   '_token': '<?= csrf_token() ?>',
                   'type': type,
               }, function(data) {
                   if (data.status === 'error') {
                       if (input) {
                           input.value = data.quantity || qty;
                       }
                       window.showCenterMessage(data.message || 'Unable to update quantity.', 'error');
                       return;
                   }

                   if (input) {
                       input.value = data.quantity || nextQty;
                   }
                   getCart();
                   window.syncCartCount(data.count || 0);
                   window.showCenterMessage(data.message, "success");

               })
           }
       }

       function getCart() {
           var url = '<?= route('getItemCart') ?>';
           var scrollTop = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
           $.get(url, function(data) {
               $('#cartView').html(data);
               showSideCart();
               window.scrollTo(0, scrollTop);
           });
       }

       $(document).ready(function() {
           applyInitialCartCount();
           showSideCart();

           // Load wishlist count on page load
           <?php if(session('customer_id')): ?>
           $.get('<?= route('get-wishlist-count') ?>', function(data) {
               if (data && typeof data.wishcount !== 'undefined') {
                   $('.wishcount').html(data.wishcount);
               }
           });
           <?php endif; ?>

           @if(session('order_placed_success') || (session('success') && (str_contains(session('success'), 'Order placed') || str_contains(session('success'), 'Order ID'))))
           window.showOrderSuccessPopup(@json(session('order_placed_message') ?? session('success')), @json(session('order_placed_id') ?? ''));
           @elseif(session('success'))
           window.showCenterMessage(@json(session('success')), 'success');
           @endif
           @if(session('error'))
           window.showCenterMessage(@json(session('error')), 'error');
           @endif
       });

        function showFieldError(inputId, message) {
            var input = $('#' + inputId);
            input.css('border-color', '#ef4444');
            if (input.siblings('.inline-error-msg').length == 0) {
                input.after('<small class="inline-error-msg mt-1 d-block" style="color: #ef4444 !important; font-weight: 500; font-size: 0.85rem; text-transform: none; position: absolute; bottom: -22px; left: 0;">' + message + '</small>');
            } else {
                input.siblings('.inline-error-msg').text(message);
            }
        }

        function clearFieldError(inputId) {
            var input = $('#' + inputId);
            input.css('border-color', '');
            input.siblings('.inline-error-msg').remove();
        }

        $(document).ready(function() {
            $('.form-control').on('input focus', function() {
                clearFieldError($(this).attr('id'));
            });
        });

        function cuslogin() {
            var username = $('#login_username').val();
            var password = $('#login_password').val();
            var remember = $('#remember_customer').is(':checked') ? 1 : 0;
            var url = '<?= url('Cuslogin') ?>';
            
            clearFieldError('login_username');
            clearFieldError('login_password');
            $('#login-error-alert').hide();

            var hasError = false;

            if (username == '') {
                showFieldError('login_username', 'Please enter your mobile number.');
                hasError = true;
            }
            if (password == '') {
                showFieldError('login_password', 'Please enter your password.');
                hasError = true;
            }

            if (!hasError) {

                $.ajax({

                    url: url,
                    type: "GET",
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "username": username,
                        "password": password,
                        "remember": remember
                    },

                    dataType: "json",
                    success: function(data) {
                        console.log(data);
                        if (data.msg == 'Success') {
                            if (remember) {
                                localStorage.setItem('oxy_remember_customer_user', username);
                                localStorage.setItem('oxy_remember_customer_pass', password);
                                localStorage.setItem('oxy_remember_customer_check', '1');
                            } else {
                                localStorage.removeItem('oxy_remember_customer_user');
                                localStorage.removeItem('oxy_remember_customer_pass');
                                localStorage.removeItem('oxy_remember_customer_check');
                            }
                            var redirectUrl = sessionStorage.getItem('post_login_redirect') || "{{ route('home') }}";
                            sessionStorage.removeItem('post_login_redirect');
                            sessionStorage.removeItem('prefill_login_mobile');
                            window.location.href = redirectUrl;
                        } else {
                            $('#login-error-alert').text('Invalid username or password.').show();
                        }


                    },
                    error: function(data) {
                        console.log('Error:', data);
                    }
                });
            }
        }

        // ======== Forgot Password Flow ========
        var forgotEmail = '';

        function showForgotPasswordPanel() {
            $('.login-register-popup').addClass('forgot-active');
            $('.login-register-popup .nav-tabs').hide();
            $('.login-register-popup .tab-content').hide();
            $('#forgot-password-panel').show();
            $('#forgot-step-email').show();
            $('#forgot-step-otp').hide();
            $('#forgot-step-password').hide();
            $('#forgot-error-alert').hide();
            $('#otp-error-alert').hide();
            $('#reset-error-alert').hide();
            $('#forgot_email').val('');
            clearOtpInputs();
            $('#forgot_new_password').val('');
            $('#forgot_confirm_password').val('');
            forgotEmail = '';
        }

        function hideForgotPasswordPanel() {
            $('.login-register-popup').removeClass('forgot-active');
            $('.login-register-popup .nav-tabs').show();
            $('.login-register-popup .tab-content').show();
            $('#forgot-password-panel').hide();
            $('#forgot-step-email').show();
            $('#forgot-step-otp').hide();
            $('#forgot-step-password').hide();
        }

        function showForgotStepEmail() {
            $('#forgot-step-otp').hide();
            $('#forgot-step-password').hide();
            $('#forgot-step-email').show();
            $('#forgot-error-alert').hide();
        }

        // OTP input helpers
        function otpAutoFocus(current, nextId) {
            if (current.value.length === 1) {
                var next = document.getElementById(nextId);
                if (next) next.focus();
            }
        }

        function otpBackspace(e, prevId) {
            if (e.key === 'Backspace' && e.target.value === '') {
                var prev = document.getElementById(prevId);
                if (prev) { prev.focus(); prev.value = ''; }
            }
        }

        function getOtpValue() {
            return $('#otp_1').val() + $('#otp_2').val() + $('#otp_3').val() + $('#otp_4').val() + $('#otp_5').val() + $('#otp_6').val();
        }

        function clearOtpInputs() {
            for (var i = 1; i <= 6; i++) { $('#otp_' + i).val(''); }
        }

        // Step 1: Send OTP
        function sendForgotOtp() {
            var email = $('#forgot_email').val().trim();
            $('#forgot-error-alert').hide();

            if (email === '') {
                $('#forgot-error-alert').html('Please enter your email address.').css('color', '#ef4444').show();
                return;
            }

            $('#btn-send-otp').prop('disabled', true).text('Sending OTP...');

            $.ajax({
                url: '<?= route("check.email.exists") ?>',
                type: 'POST',
                data: {
                    '_token': '{{ csrf_token() }}',
                    'email': email
                },
                dataType: 'json',
                success: function(data) {
                    $('#btn-send-otp').prop('disabled', false).text('Send OTP');
                    if (data.status === 'success') {
                        forgotEmail = email;
                        // Mask email for display
                        var parts = email.split('@');
                        var masked = parts[0].substring(0, 2) + '****@' + parts[1];
                        $('#forgot-otp-email-hint').text(masked);
                        // Show OTP step
                        $('#forgot-step-email').hide();
                        $('#forgot-step-otp').show();
                        clearOtpInputs();
                        $('#otp-error-alert').hide();
                        setTimeout(function() { $('#otp_1').focus(); }, 100);
                        showCenterMessage('OTP sent to your email!', 'success');
                    } else {
                        $('#forgot-error-alert').html(data.msg).css('color', '#ef4444').show();
                    }
                },
                error: function() {
                    $('#btn-send-otp').prop('disabled', false).text('Send OTP');
                    $('#forgot-error-alert').html('Something went wrong. Please try again.').css('color', '#ef4444').show();
                }
            });
        }

        // Resend OTP
        function resendForgotOtp() {
            if (!forgotEmail) return;
            $('#otp-error-alert').hide();
            clearOtpInputs();

            $('#resend-otp-link').css('pointer-events', 'none').text('Sending...');

            $.ajax({
                url: '<?= route("check.email.exists") ?>',
                type: 'POST',
                data: {
                    '_token': '{{ csrf_token() }}',
                    'email': forgotEmail
                },
                dataType: 'json',
                success: function(data) {
                    $('#resend-otp-link').css('pointer-events', 'auto').text('Resend OTP');
                    if (data.status === 'success') {
                        showCenterMessage('New OTP sent to your email!', 'success');
                    } else {
                        $('#otp-error-alert').html(data.msg).css('color', '#ef4444').show();
                    }
                },
                error: function() {
                    $('#resend-otp-link').css('pointer-events', 'auto').text('Resend OTP');
                    $('#otp-error-alert').html('Failed to resend OTP.').css('color', '#ef4444').show();
                }
            });
        }

        // Step 2: Verify OTP
        function verifyForgotOtp() {
            var otp = getOtpValue();
            $('#otp-error-alert').hide();

            if (otp.length !== 6) {
                $('#otp-error-alert').html('Please enter the complete 6-digit OTP.').css('color', '#ef4444').show();
                return;
            }

            $('#btn-verify-otp').prop('disabled', true).text('Verifying...');

            $.ajax({
                url: '<?= route("verify.forgot.otp") ?>',
                type: 'POST',
                data: {
                    '_token': '{{ csrf_token() }}',
                    'email': forgotEmail,
                    'otp': otp
                },
                dataType: 'json',
                success: function(data) {
                    $('#btn-verify-otp').prop('disabled', false).text('Verify OTP');
                    if (data.status === 'success') {
                        // Show password step
                        $('#forgot-step-otp').hide();
                        $('#forgot-step-password').show();
                        $('#forgot_email_display').val(forgotEmail);
                        showCenterMessage('OTP verified!', 'success');
                    } else {
                        $('#otp-error-alert').html(data.msg).css('color', '#ef4444').show();
                    }
                },
                error: function() {
                    $('#btn-verify-otp').prop('disabled', false).text('Verify OTP');
                    $('#otp-error-alert').html('Something went wrong. Please try again.').css('color', '#ef4444').show();
                }
            });
        }

        // Step 3: Reset Password
        function resetForgotPassword() {
            var email = $('#forgot_email_display').val().trim();
            var newPassword = $('#forgot_new_password').val();
            var confirmPassword = $('#forgot_confirm_password').val();
            $('#reset-error-alert').hide();

            if (newPassword === '') {
                $('#reset-error-alert').html('Please enter a new password.').css('color', '#ef4444').show();
                return;
            }
            if (newPassword.length < 8) {
                $('#reset-error-alert').html('Password must be at least 8 characters.').css('color', '#ef4444').show();
                return;
            }
            if (newPassword !== confirmPassword) {
                $('#reset-error-alert').html('Passwords do not match.').css('color', '#ef4444').show();
                return;
            }

            $('#btn-reset-password').prop('disabled', true).text('Resetting...');

            $.ajax({
                url: '<?= route("reset.password.email") ?>',
                type: 'POST',
                data: {
                    '_token': '{{ csrf_token() }}',
                    'email': email,
                    'new_password': newPassword,
                    'confirm_password': confirmPassword
                },
                dataType: 'json',
                success: function(data) {
                    $('#btn-reset-password').prop('disabled', false).text('Reset Password');
                    if (data.status === 'success') {
                        var resetAndHide = function() {
                            hideForgotPasswordPanel();
                            $('#forgot_email').val('');
                            $('#forgot_new_password').val('');
                            $('#forgot_confirm_password').val('');
                            clearOtpInputs();
                            forgotEmail = '';
                        };
                        if (typeof swal === 'function') {
                            try {
                                var s = swal('Success!', data.msg, 'success');
                                if (s && typeof s.then === 'function') {
                                    s.then(resetAndHide);
                                }
                            } catch(e) {
                                console.error(e);
                            }
                            setTimeout(resetAndHide, 1500);
                        } else {
                            resetAndHide();
                        }
                    } else {
                        $('#reset-error-alert').html(data.msg).css('color', '#ef4444').show();
                    }
                },
                error: function() {
                    $('#btn-reset-password').prop('disabled', false).text('Reset Password');
                    $('#reset-error-alert').html('Something went wrong. Please try again.').css('color', '#ef4444').show();
                }
            });
        }

       $('#forget-mail').click(function() {

           var email = $('#lost_email').val();
           if (email != '') {

               $.ajax({

                   url: url + '/Forget_password',
                   type: "GET",
                   data: {
                       "_token": "{{ csrf_token() }}",
                       "email": email
                   },

                   dataType: "json",
                   success: function(data) {
                       console.log(data);
                       if (data.msg == 'Success') {
                           swal("Success!", "Password Send Your Mail Id", "success");

                       } else {

                           swal("Warning!", data.msg, "error");
                       }


                   },
                   error: function(data) {
                       console.log('Error:', data);
                   }
               });
           } else {

               swal("Warning!", "Fill All Form Details", "warning");

           }

       });

        function cusregister() {
            var customer_name = $('#register_username').val();
            var customer_mobileno = $('#register_mobile').val();
            var customer_email = $('#register_email').val();
            var customer_password = $('#register_password').val();
            var customer_cpassword = $('#register_cpassword').val();
            var url = '<?= url('CusRegister') ?>';

            clearFieldError('register_username');
            clearFieldError('register_mobile');
            clearFieldError('register_email');
            clearFieldError('register_password');
            clearFieldError('register_cpassword');
            $('#register-error-alert').hide();
            $('#policy-error').hide();

            var hasError = false;

            if (customer_name == '') { showFieldError('register_username', 'Please enter your name'); hasError = true; }
            if (customer_mobileno == '') { showFieldError('register_mobile', 'Please enter your mobile number'); hasError = true; }
            if (customer_email == '') { showFieldError('register_email', 'Please enter your email address'); hasError = true; }
            if (customer_password == '') { showFieldError('register_password', 'Please enter a password'); hasError = true; }
            if (customer_password != '' && customer_password.length < 8) { showFieldError('register_password', 'Password must be at least 8 characters'); hasError = true; }
            if (customer_password != '' && customer_password != customer_cpassword) { showFieldError('register_cpassword', 'Passwords do not match'); hasError = true; }
             if (!$('#remember').is(':checked')) {
                 $('#policy-error').show();
                 hasError = true;
             }

            if (!hasError) {
                $('#reg-btn1').show();
                $('#reg-btn2').hide();
                $.ajax({
                    url: url,
                    type: "GET",
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "customer_name": customer_name,
                        "customer_mobileno": customer_mobileno,
                        "customer_email": customer_email,
                        "customer_password": customer_password
                    },

                    dataType: "json",
                    success: function(data) {
                        console.log(data);
                        if (data.msg == 'Success') {
                            $('#register-form').hide();
                            $('#register-success-panel').show();
                            setTimeout(function() {
                                location.reload();
                            }, 1000);
                        } else {
                            $('#register-error-alert').text('Mobile Number Already Registered').show();
                        }
                        $('#reg-btn1').hide();
                        $('#reg-btn2').show();

                    },
                    error: function(data) {
                        console.log('Error:', data);
                        $('#reg-btn1').hide();
                        $('#reg-btn2').show();
                    }
                });
            }
        }

        $(document).on('change', '#remember', function() {
            if ($(this).is(':checked')) {
                $('#policy-error').hide();
            }
        });

        function showLoginTab() {
            // Restore register form state
            $('#register-form').show();
            $('#register-success-panel').hide();
            
            // Clear inputs
            $('#register_username').val('');
            $('#register_mobile').val('');
            $('#register_email').val('');
            $('#register_password').val('');
            $('#register_cpassword').val('');
            
            // Switch to login tab
            $('.login-register-popup .nav-tabs a[href="#sign-in"]').trigger('click');
        }

        function pass_verify(pass) {
            clearFieldError('register_password');
            if (pass.length > 0 && pass.length < 8) {
                showFieldError('register_password', 'Password must be at least 8 characters');
            }
        }

        function cpass_verify(cpass) {
            clearFieldError('register_cpassword');
            var pass = $('#register_password').val();
            if (cpass.length > 0 && pass != cpass) {
                showFieldError('register_cpassword', 'Passwords do not match');
            }
        }

        function opass_verify(cpass) {
            var pass = $('#cpd').val();
            if (pass != cpass) {
                swal("Warning!", "Old Password Miss Matched", "warning");
                $('#customer_opassword').val('');
            }
        }

        function isEmail(email) {
            clearFieldError('register_email');
            var regex = /^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{2,4})+$/;
            if (email != '' && regex.test(email) == false) {
                showFieldError('register_email', 'Please enter a valid email address');
            }
        }

        function verify_mobile(id) {
            clearFieldError('register_mobile');
            var mobile = id;
            var reg = /(6|7|8|9)\d{9}/;
            if (mobile != '' && reg.test(mobile) == false) {
                showFieldError('register_mobile', 'Please enter a valid 10-digit mobile number');
            }
        }

       function setImage(e) {
           var img = $(e).attr('data-image');
           $('#firstImg').attr('src', img);
       }
   </script>

   <script>
       document.addEventListener("DOMContentLoaded", function() {

           let stars = document.querySelectorAll('#user-rating a');
           let ratingInput = document.getElementById('rating');
           let reviewForm = document.querySelector('form.review-form');

           let existingRating = {{ $myRating->star_rating ?? 0 }};

           if (ratingInput && existingRating > 0) {
               ratingInput.value = existingRating;
               for (let i = 0; i < existingRating && i < stars.length; i++) {
                   stars[i].classList.add('active');
               }
           }

           stars.forEach((star) => {
               star.addEventListener('click', function(e) {
                   e.preventDefault();
                   if (!ratingInput) return;

                   let value = this.dataset.val;
                   ratingInput.value = value;

                   stars.forEach(s => s.classList.remove('active'));
                   for (let i = 0; i < value && i < stars.length; i++) {
                       stars[i].classList.add('active');
                   }
               });
           });

           if (reviewForm) {
               reviewForm.addEventListener('submit', function(e) {
                   if (!ratingInput || !ratingInput.value) {
                       e.preventDefault();
                       swal('Please select a rating', 'warning');
                   }
               });
           }
       });
   </script>

   <style>
       .fv-invalid {
           border: 1px solid #dc3545 !important;
           box-shadow: 0 0 0 0.12rem rgba(220, 53, 69, 0.25) !important;
       }

       .fv-error {
           color: #dc3545;
           font-size: 12px;
           margin-top: 4px;
       }
   </style>
   <script>
       (function() {
           if (window.__stableHeaderDropdownInit) return;
           window.__stableHeaderDropdownInit = true;

           if (!document.getElementById('stable-frontbase-dropdown-style')) {
               var style = document.createElement('style');
               style.id = 'stable-frontbase-dropdown-style';
               style.textContent = '.header-dropdown > li.onhover-dropdown{padding-bottom:10px;margin-bottom:-10px;}\
                   .header-dropdown > li.onhover-dropdown > .onhover-show-div{top:calc(100% + 2px)!important;}\
                   .header-dropdown li.onhover-dropdown.manual-open > .onhover-show-div{opacity:1!important;visibility:visible!important;transform:translateY(0)!important;}';
               document.head.appendChild(style);
           }

           document.addEventListener('DOMContentLoaded', function() {
               var drops = document.querySelectorAll('.header-dropdown > li.onhover-dropdown');
               drops.forEach(function(drop) {
                   var hasLogout = drop.querySelector('a[href*="logout"], a[href*="customer-logout"], a[href*="userlogout"]');
                   if (!hasLogout) return;
                   var toggle = drop.querySelector(':scope > i, :scope > a, :scope > div');
                   if (!toggle) return;
                   toggle.style.cursor = 'pointer';
                   toggle.addEventListener('click', function(e) {
                       e.preventDefault();
                       e.stopPropagation();
                       drops.forEach(function(other) {
                           if (other !== drop) other.classList.remove('manual-open');
                       });
                       drop.classList.toggle('manual-open');
                   });
               });

               document.addEventListener('click', function(e) {
                   if (!e.target.closest('.header-dropdown > li.onhover-dropdown.manual-open')) {
                       drops.forEach(function(drop) {
                           drop.classList.remove('manual-open');
                       });
                   }
               });
           });
       })();
   </script>
   <script>
       (function() {
           if (window.__globalFrontendValidationInitialized) return;
           window.__globalFrontendValidationInitialized = true;

           function markInvalid(el, msg) {
               if (!el) return;
               el.classList.add('fv-invalid');
               var next = el.nextElementSibling;
               if (!next || !next.classList || !next.classList.contains('fv-error')) {
                   next = document.createElement('div');
                   next.className = 'fv-error';
                   el.insertAdjacentElement('afterend', next);
               }
               next.textContent = msg || 'This field is required.';
           }

           function clearInvalid(el) {
               if (!el) return;
               el.classList.remove('fv-invalid');
               var next = el.nextElementSibling;
               if (next && next.classList && next.classList.contains('fv-error')) {
                   next.remove();
               }
           }

           function isEmail(val) {
               return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
           }

           function validateField(el) {
               if (!el || el.disabled || el.type === 'hidden' || el.dataset.noValidate !== undefined) {
                   return true;
               }

               var value = (el.value || '').trim();
               var required = el.hasAttribute('required');
               var type = (el.type || '').toLowerCase();

               if (required) {
                   if (type === 'checkbox' || type === 'radio') {
                       var form = el.form || document;
                       var selector = 'input[name="' + el.name + '"]:checked';
                       if (!form.querySelector(selector)) {
                           markInvalid(el, 'Please select an option.');
                           return false;
                       }
                   } else if (value === '') {
                       markInvalid(el, 'This field is required.');
                       return false;
                   }
               }

               if (type === 'email' && value !== '' && !isEmail(value)) {
                   markInvalid(el, 'Enter a valid email.');
                   return false;
               }

               if (el.hasAttribute('pattern') && value !== '') {
                   try {
                       var re = new RegExp('^(?:' + el.getAttribute('pattern') + ')$');
                       if (!re.test(value)) {
                           markInvalid(el, 'Invalid format.');
                           return false;
                       }
                   } catch (e) {}
               }

               clearInvalid(el);
               return true;
           }

           function validateForm(form) {
               if (!form || form.noValidate || form.dataset.noValidate !== undefined) return true;

               var fields = form.querySelectorAll('input, select, textarea');
               var firstInvalid = null;
               var ok = true;

               fields.forEach(function(el) {
                   if (!validateField(el)) {
                       ok = false;
                       if (!firstInvalid) firstInvalid = el;
                   }
               });

               if (!ok && firstInvalid) firstInvalid.focus();
               return ok;
           }

           document.addEventListener('submit', function(e) {
               var form = e.target;
               if (form && form.tagName === 'FORM' && !validateForm(form)) {
                   e.preventDefault();
                   e.stopPropagation();
               }
           }, true);

           document.addEventListener('input', function(e) {
               var el = e.target;
               if (el && (el.matches('input') || el.matches('textarea'))) {
                   validateField(el);
               }
           }, true);

           document.addEventListener('change', function(e) {
               var el = e.target;
               if (el && (el.matches('select') || el.matches('input[type="checkbox"]') || el.matches(
                       'input[type="radio"]'))) {
                   validateField(el);
               }
           }, true);
       })();
   </script>
   <script>
       (function() {
           if (window.__globalSingleSubmitInitialized) return;
           window.__globalSingleSubmitInitialized = true;

           document.addEventListener('submit', function(e) {
               var form = e.target;
               if (!form || form.tagName !== 'FORM') return;
               if (e.defaultPrevented) return;

               if (form.dataset.submitting === '1') {
                   e.preventDefault();
                   return;
               }

               form.dataset.submitting = '1';
               var buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
               buttons.forEach(function(btn) {
                   btn.disabled = true;
                   btn.classList.add('disabled');
               });

               setTimeout(function() {
                   if (document.body.contains(form)) {
                       form.dataset.submitting = '0';
                       buttons.forEach(function(btn) {
                           btn.disabled = false;
                           btn.classList.remove('disabled');
                       });
                   }
               }, 15000);
           }, false);
       })();
   </script>



    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script>
        (function() {
            // Inject global SweetAlert2 styling for size consistency
            const style = document.createElement('style');
            style.innerHTML = `
                .swal2-popup {
                    font-size: 1.6rem !important;
                }
            `;
            document.head.appendChild(style);

            // Override native alert
            window.alert = function(message) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Notification',
                        text: message,
                        icon: 'info',
                        confirmButtonColor: '#0088dd',
                        confirmButtonText: 'OK'
                    });
                } else {
                    console.log("Native Alert:", message);
                }
            };

            // Override native confirm
            const nativeConfirm = window.confirm;
            window.confirm = function(message) {
                const event = window.event;
                if (!event) {
                    return nativeConfirm(message);
                }

                const target = event.currentTarget || event.target || event.srcElement;
                if (target && target.dataset && target.dataset.swalConfirmed === 'true') {
                    delete target.dataset.swalConfirmed;
                    return true;
                }

                event.preventDefault();
                event.stopPropagation();
                if (event.stopImmediatePropagation) {
                    event.stopImmediatePropagation();
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Are you sure?',
                        text: message,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#0088dd',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            if (target) {
                                target.dataset.swalConfirmed = 'true';
                                if (target.tagName === 'FORM') {
                                    target.submit();
                                } else {
                                    target.click();
                                }
                            }
                        }
                    });
                } else {
                    return nativeConfirm(message);
                }

                return false;
            };
        })();
    </script>
   </body>

   </html>
