<?php

namespace App\Http\Controllers\vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\User;


use App\Models\vendor\packages;
use App\Models\vendor\vendorcreate;
use App\Models\Route;
use App\Models\Zonal;
use App\Models\Staffcreates;

use App\Models\State;
use App\Models\City;
use App\Helper\ImageUploadHelper\ImageUploadHelper;
use Flasher\Prime\FlasherInterface;
use DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB as FacadesDB;
use App\Models\PinCode\PinCode;
use App\Models\Category\CategorySub;
use App\Models\Category\Category;
use App\Models\Category\CategoryMain;
use App\Models\ActivityTracker;
use App\Models\Master\Attribute\AttributeGroup;
use App\Models\Master\Specification\SpecificationGroup;

class VendorcreateController extends Controller
{

    private $PROFILE_IMAGE_PATH = "assets/images/vendor/profile";
    private $GST_IMAGE_PATH = "assets/images/vendor/gst";
    private $OTHER_IMAGE_PATH = "assets/images/vendor/other";

    private function sanitizeGstNumber(?string $gstNumber): ?string
    {
        $gstNumber = strtoupper(trim((string) $gstNumber));
        $gstNumber = preg_replace('/[^A-Z0-9]/', '', $gstNumber);
        return !empty($gstNumber) ? substr($gstNumber, 0, 15) : null;
    }

    private function ensureGstColumnCapacity()
    {
        try {
            $col = FacadesDB::select("SHOW COLUMNS FROM vendor_details WHERE Field = 'gst_number'");
            if (!empty($col)) {
                $type = strtolower($col[0]->Type ?? '');
                if (preg_match('/varchar\((\d+)\)/', $type, $matches)) {
                    $length = (int) $matches[1];
                    if ($length < 20) {
                        FacadesDB::statement("ALTER TABLE `vendor_details` MODIFY `gst_number` VARCHAR(50) NULL");
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore if alter is not permitted
        }
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (session()->get('log_type') === 'Staff' || (auth()->check() && (int) auth()->user()->status === 3)) {
            return redirect()->route('staffvendorcreate.index');
        }

        $package = packages::All();
        $route = Route::all();
        $Zonal = Zonal::all();
        $State = State::all();
        $City = City::all();
        $CategoryMain = CategoryMain::where('status', 1)->select('id', 'category_main_name')->get();
        $Category = Category::where('status', 1)->select('id', 'main_category_id', 'category_name')->get();
        $CategorySub = DB::table('category_sub as t1')
            ->join('category as t2', 't1.category_id', '=', 't2.id')
            ->join('category_main as t3', 't1.category_main_id', '=', 't3.id')
            ->select('t1.id', 't1.category_main_id', 't1.category_id', 't1.category_sub_name', 't2.category_name', 't3.category_main_name')
            ->where('t1.status', 1)
            ->get();
        $staffs = Staffcreates::where('flag', 1)->get();
        return view('layout.admin.vendor.vendor-create')->with(
            [
                "package",
                $package,
                "route" => $route,
                "zone" => $Zonal,
                "State" => $State,
                "City" => $City,
                "CategoryMain" => $CategoryMain,
                "Category" => $Category,
                "CategorySub" => $CategorySub,
                "staffs" => $staffs
            ]
        );
    }
    public function create() {
        if (session()->get('log_type') === 'Staff' || (auth()->check() && (int) auth()->user()->status === 3)) {
            return redirect()->route('staffvendorcreate.index');
        }
    }
    public function list()
    {
        if (session()->get('log_type') === 'Staff' || (auth()->check() && (int) auth()->user()->status === 3)) {
            return redirect()->route('staffvendor-list');
        }

        $vendorlist = vendorcreate::where('id', '!=', 22)->get();
        $zoneMap = Zonal::pluck('name', 'id');
        // dd($vendorlist);
        //    return view('layout.admin.vendor.list')->with("vendorlist");
        return view('layout.admin.vendor.vendor-list', [
            'vendorlist' => $vendorlist,
            'zoneMap' => $zoneMap,
        ]);
    }
    public function Ajaxpackage(Request $request)
    {

        // return "jhgf";

        $package = $request->id;
        $getpackage = packages::where('id', $package)->first();

        $count = packages::where('id', $package)->count();


        if ($count > 0) {

            $days = $getpackage->days;
            $wallet = $getpackage->wallet;
            $commission = $getpackage->commission;
            $validity = $getpackage->validity;
            $description = $getpackage->description;
            //dd($days);
            return response()->json(['days' => $days, 'wallet' => $wallet, 'commission' => $commission, 'validity' => $validity, 'description' => $description, 'msg' => 'Success'], 200);
        } else {
            return response()->json(['msg' => 'Failed'], 200);
        }
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request, FlasherInterface $flasher)
    {
        $gst_clean = strtoupper(trim((string)$request->gst_number));
        if ($gst_clean && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gst_clean)) {
            $flasher->addError('Please enter a valid 15-digit GST number (e.g. 22AAAAA0000A1Z5)');
            return redirect()->back()->withInput()->with('error', 'Please enter a valid 15-digit GST number (e.g. 22AAAAA0000A1Z5)');
        }

        if (User::where('username', $request->username)->exists() || vendorcreate::where('username', $request->username)->exists()) {
            $flasher->addError('Username already exists!');
            return redirect()->back()->withInput()->with('error', 'Username already exists!');
        }

        $password = (string) $request->pass;
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $flasher->addError('Password must be at least 8 characters long and contain at least 1 capital letter and 1 number.');
            return redirect()->back()->withInput()->with('error', 'Password must be at least 8 characters long and contain at least 1 capital letter and 1 number.');
        }

        if ($request->pass !== $request->pass1) {
            $flasher->addError('Password and Confirm Password do not match.');
            return redirect()->back()->withInput()->with('error', 'Password and Confirm Password do not match.');
        }

        $vendor = new vendorcreate();
        $statement = FacadesDB::select("SHOW TABLE STATUS LIKE 'vendor_details'");
        $stmt = FacadesDB::select("SHOW TABLE STATUS LIKE 'users'");

        // echo $statement;
        $user_id = $statement[0]->Auto_increment;
        $id = $stmt[0]->Auto_increment;
        //   dd($user_id);
        // exit();



        $profile_file = $request->profile_image;
        if ($profile_file !== null) {
            $profilename = ImageUploadHelper::storeImage($profile_file, $this->PROFILE_IMAGE_PATH);
        } else {
            $profilename = "";
        }

        $gst_file = $request->gst;
        if ($gst_file !== null) {
            $gst_file_name = ImageUploadHelper::storeImage($gst_file, $this->GST_IMAGE_PATH);
        } else {
            $gst_file_name = "";
        }

        $other_file = $request->other_documents;
        if ($other_file !== null) {
            $othername = ImageUploadHelper::storeImage($other_file, $this->OTHER_IMAGE_PATH);
        } else {
            $othername = "";
        }

        try {
            /// $vendor->shop_name = $request->shop_name;
            //$vendor->id = $user_id;
            $ven = $vendor->user_id = $user_id;
            $vendor->created_by = $request->created_by;
            $vendor->username = $request->username;
            $vendor->pass = $request->pass;
            if ($request->pass == $request->pass1) {
                $vendor->pass1 = $request->pass1;
            }

            $vendor->shop_name = $request->shop_name;
            $vendor->owner_name = $request->owner_name;
            $vendor->business_category = $request->business_category;
            $vendor->email = $request->email;
            $vendor->mobile_number1 = $request->mobile_number1;
            $vendor->mobile_number2 = $request->mobile_number2;
            $vendor->address = $request->address1;
            $vendor->address1 = $request->address2;
            $vendor->state = $request->state;
            $vendor->city = $request->city;
            $vendor->pincode = $request->pincode;
            $vendor->zone = $request->zone;
            $maxZoneVendorId = vendorcreate::where('zone', $request->zone)->max('vendor_id') ?? 0;
            $vendor->vendor_id = $maxZoneVendorId + 1;
            $vendor->route = $request->route;
            $vendor->location_map = $request->location_map;
            $vendor->latitude = $request->latitude;
            $vendor->longitude = $request->longitude;
            $vendor->aadhar_no = $request->aadhar_no;
            $vendor->gst_number = $this->sanitizeGstNumber($request->gst_number);
            $vendor->uin = $request->uin ? trim($request->uin) : null;
            $vendor->staff_id = $request->staff_id;


            $vendor->profile_image = $profilename;
            $vendor->gst = $gst_file_name;
            $vendor->other_documents = $othername;


            $vendor->package_id = $request->package;
            // $vendor->package_name=$request->package_name;
            $vendor->purchase_date  = $request->purchase_date;
            $vendor->expired_date = $request->expired_date;
            $vendor->next_renewal_date = $request->next_renewal_date;
            $selectedSubCategoryIds = $request->input('sub_category_ids', []);
            if (empty($selectedSubCategoryIds) && $request->filled('sub_category_ids_csv')) {
                $selectedSubCategoryIds = explode(',', (string) $request->sub_category_ids_csv);
            }
            $selectedSubCategoryIds = array_values(array_unique(array_filter($selectedSubCategoryIds)));
            $vendor->sub_category_ids = !empty($selectedSubCategoryIds) ? implode(',', $selectedSubCategoryIds) : '';
            $vendor->wallet = $request->wallet;
            $vendor->commission = $request->commission;
            $vendor->description = $request->description;
            $vendor->grace_days = $request->grace_days;
            $vendor->validity = $request->validity;
            $vendor->status = 1;
            $vendor->payment_status = 'paid';
            $vendor->flag = 1;


            $vendor->bank_name = $request->bank_name;
            $cleanAcNo = $request->ac_no ? substr(preg_replace('/\D/', '', $request->ac_no), 0, 16) : null;
            $cleanAcNo1 = $request->ac_no1 ? substr(preg_replace('/\D/', '', $request->ac_no1), 0, 16) : null;
            $vendor->ac_no = $cleanAcNo;
            if ($cleanAcNo && $cleanAcNo == $cleanAcNo1) {
                $vendor->ac_no1 = $cleanAcNo1;
            }
            $vendor->ifsc = $request->ifsc;
            $vendor->upi = $request->upi;
            $vendor->option1 = $request->option1;
            $vendor->option2 = $request->option2;
            $vendor->comments = $request->comments;
            $vendor->instagram_link = $request->instagram_link;
            $vendor->facebook_link = $request->facebook_link;
            $vendor->whatsapp_number = $request->whatsapp_number;
            $vendor->store_time_sunday = $request->store_time_sunday;
            $vendor->store_time_monday = $request->store_time_monday;
            $vendor->store_time_tuesday = $request->store_time_tuesday;
            $vendor->store_time_wednesday = $request->store_time_wednesday;
            $vendor->store_time_thursday = $request->store_time_thursday;
            $vendor->store_time_friday = $request->store_time_friday;
            $vendor->store_time_saturday = $request->store_time_saturday;

            // Save vendor with self-healing column capacity check
            $this->ensureGstColumnCapacity();
            try {
                $vedorregisterd = $vendor->save();
            } catch (\PDOException $pdoEx) {
                if ($pdoEx->getCode() == '22001' || str_contains($pdoEx->getMessage(), 'gst_number')) {
                    try {
                        FacadesDB::statement("ALTER TABLE `vendor_details` MODIFY `gst_number` VARCHAR(50) NULL");
                        $vedorregisterd = $vendor->save();
                    } catch (\Throwable $fallbackEx) {
                        $col = FacadesDB::select("SHOW COLUMNS FROM vendor_details WHERE Field = 'gst_number'");
                        $maxLen = 10;
                        if (!empty($col) && preg_match('/varchar\((\d+)\)/', strtolower($col[0]->Type ?? ''), $m)) {
                            $maxLen = (int) $m[1];
                        }
                        $vendor->gst_number = $vendor->gst_number ? substr($vendor->gst_number, 0, $maxLen) : null;
                        $vedorregisterd = $vendor->save();
                    }
                } else {
                    throw $pdoEx;
                }
            }

            // VENDOR REGISTER
            if ($vedorregisterd) {
                $user = new User();
                $pass   =  Hash::make($request->pass1);
                //$user->id = $id;
                //$user->admin_id = 0;
                $user->login_id = $ven;
                $user->name     = $request->created_by;
                $user->firstName = $request->shop_name;
                $user->lastName =  $request->owner_name;
                $user->email =   $request->email;
                $user->username = $request->username;
                $user->password = $pass;
                $user->level = 0;
                $user->status = 2;
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'first_login')) {
                    $user->first_login = 1;
                }
                $user->save();

                // Seed sub_category_mapping for the new vendor from admin attribute/specification group assignments
                $newVendorId = $vendor->id;
                if (!empty($selectedSubCategoryIds)) {
                    $adminAttrGroups = AttributeGroup::where('created_by', 'Admin')->get();
                    $adminSpecGroups = SpecificationGroup::where('created_by', 'Admin')->get();

                    foreach ($selectedSubCategoryIds as $subCatId) {
                        $subCatId = (int) $subCatId;

                        // Find admin attribute groups that include this sub-category
                        $attrIds = [];
                        foreach ($adminAttrGroups as $ag) {
                            $agSubIds = array_map('intval', array_filter(explode(',', $ag->sub_category_ids ?? '')));
                            if (in_array($subCatId, $agSubIds)) {
                                $attrIds[] = $ag->id;
                            }
                        }

                        // Find admin specification groups that include this sub-category
                        $specIds = [];
                        foreach ($adminSpecGroups as $sg) {
                            $sgSubIds = array_map('intval', array_filter(explode(',', $sg->sub_category_ids ?? '')));
                            if (in_array($subCatId, $sgSubIds)) {
                                $specIds[] = $sg->id;
                            }
                        }

                        FacadesDB::table('sub_category_mapping')->updateOrInsert(
                            ['sub_category_id' => $subCatId, 'vendor_id' => $newVendorId],
                            [
                                'category_sub_attribute_ids' => json_encode(array_values(array_unique($attrIds))),
                                'category_sub_specification_ids' => json_encode(array_values(array_unique($specIds))),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            } else {
                return 'failed';
            }

            $package = \App\Models\vendor\packages::find($vendor->package_id);
            $price = $package ? (float) $package->price : 0;

            if ($price > 0) {
                $keyId = config('services.razorpay.key');
                $keySecret = config('services.razorpay.secret');

                if ($keyId && $keySecret) {
                    try {
                        $api = new \Razorpay\Api\Api($keyId, $keySecret);
                        $paymentLink = $api->paymentLink->create([
                            'amount' => (int) ($price * 100),
                            'currency' => 'INR',
                            'accept_partial' => false,
                            'description' => 'Registration payment for ' . $vendor->shop_name,
                            'customer' => [
                                'name' => $vendor->owner_name ?? 'Vendor Owner',
                                'email' => $vendor->email ?? 'vendor@example.com',
                                'contact' => $vendor->whatsapp_number ?: ($vendor->mobile_number1 ?: '')
                            ],
                            'notify' => [
                                'sms' => false,
                                'email' => false
                            ],
                            'reminder_enable' => true,
                            'notes' => [
                                'vendor_id' => $vendor->id,
                                'package_id' => $package->id,
                                'type' => 'first_time_payment'
                            ],
                            'callback_url' => url('/payment-callback'),
                            'callback_method' => 'get'
                        ]);

                        $vendor->payment_status = 'pending';
                        $vendor->payment_link_id = $paymentLink->id;
                        $vendor->payment_link_url = $paymentLink->short_url;
                        $vendor->save();

                        $whatsappNumber = $vendor->whatsapp_number ?: $vendor->mobile_number1;
                        $whatsappNumber = preg_replace('/[^0-9]/', '', $whatsappNumber);
                        if (strlen($whatsappNumber) === 10) {
                            $whatsappNumber = '91' . $whatsappNumber;
                        }

                        $message = "Dear " . $vendor->owner_name . ", please complete your payment of Rs. " . $price . " for your shop '" . $vendor->shop_name . "' using this link: " . $paymentLink->short_url;
                        $whatsappLink = "https://api.whatsapp.com/send?phone=" . $whatsappNumber . "&text=" . urlencode($message);

                        session()->flash('payment_link', $paymentLink->short_url);
                        session()->flash('whatsapp_link', $whatsappLink);
                        session()->flash('new_vendor_id', $vendor->id);

                        $flasher->addSuccess('Vendor created! Payment link generated.');
                        return redirect()->route('payment.pending');
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Razorpay link generation failed in admin vendor create: ' . $e->getMessage());
                        $vendor->payment_status = 'paid';
                        $vendor->save();
                        \App\Helper\EmailHelper::sendSellerCredentials($vendor, $request->pass);
                    }
                } else {
                    $vendor->payment_status = 'paid';
                    $vendor->save();
                    \App\Helper\EmailHelper::sendSellerCredentials($vendor, $request->pass);
                }
            } else {
                $vendor->payment_status = 'paid';
                $vendor->save();
                \App\Helper\EmailHelper::sendSellerCredentials($vendor, $request->pass);
            }

            $flasher->addSuccess('vendor Information has been saved successfully!');
            return redirect()->to(url('admin/vendor/list'));
        } catch (\Throwable $th) {
            $flasher->addError('Something Error!! =>' . $th->getMessage());
            return redirect()->back()->withInput();
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $tracker = ActivityTracker::findOrFail($id);
        $package = packages::All();
        $route = Route::all();
        $Zonal = Zonal::all();
        $State = State::all();
        $City = City::all();
        $CategoryMain = CategoryMain::where('status', 1)->select('id', 'category_main_name')->get();
        $Category = Category::where('status', 1)->select('id', 'main_category_id', 'category_name')->get();
        $CategorySub = DB::table('category_sub as t1')
            ->join('category as t2', 't1.category_id', '=', 't2.id')
            ->join('category_main as t3', 't1.category_main_id', '=', 't3.id')
            ->select('t1.id', 't1.category_main_id', 't1.category_id', 't1.category_sub_name', 't2.category_name', 't3.category_main_name')
            ->where('t1.status', 1)
            ->get();
        $staffs = Staffcreates::where('flag', 1)->get();
        return view('layout.admin.vendor.vendor-create')->with(
            [
                "package",
                $package,
                "route" => $route,
                "zone" => $Zonal,
                "CategoryMain" => $CategoryMain,
                "Category" => $Category,
                "CategorySub" => $CategorySub,
                "tracker" => $tracker,
                'State' => $State,
                'City' => $City,
                'staffs' => $staffs
            ]
        );
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (session()->get('log_type') === 'Staff' || (auth()->check() && (int) auth()->user()->status === 3)) {
            return redirect()->route('staffvendorcreate.edit', $id);
        }

        $vendorcreate = vendorcreate::find($id);

        $package = packages::all();
        $route = Route::all();
        $Zonal = Zonal::all();
        $CategoryMain = CategoryMain::where('status', 1)->select('id', 'category_main_name')->get();
        $Category = Category::where('status', 1)->select('id', 'main_category_id', 'category_name')->get();
        $CategorySub = DB::table('category_sub as t1')
            ->join('category as t2', 't1.category_id', '=', 't2.id')
            ->join('category_main as t3', 't1.category_main_id', '=', 't3.id')
            ->select('t1.id', 't1.category_main_id', 't1.category_id', 't1.category_sub_name', 't2.category_name', 't3.category_main_name')
            ->where('t1.status', 1)
            ->get();
        $staffs = Staffcreates::all();
        return view('layout.admin.vendor.vendor-edit')
            ->with([
                "vendorcreate" => $vendorcreate,
                "package" => $package,
                "route" => $route,
                "zone" => $Zonal,
                "CategoryMain" => $CategoryMain,
                "Category" => $Category,
                "CategorySub" => $CategorySub,
                "staffs" => $staffs
            ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id,  FlasherInterface $flasher)
    {
        $gst_clean = strtoupper(trim((string)$request->gst_number));
        if ($gst_clean && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gst_clean)) {
            $flasher->addError('Please enter a valid 15-digit GST number (e.g. 22AAAAA0000A1Z5)');
            return redirect()->back()->withInput()->with('error', 'Please enter a valid 15-digit GST number (e.g. 22AAAAA0000A1Z5)');
        }
       
        //    $vendorupdate = vendorcreate::find($id);

        //    $vendor = $request->all();
        //    $vendorupdate->update($vendor);
        //   return "gyjgyj";



        $vendor = vendorcreate::find($id);
        $statement = FacadesDB::select("SHOW TABLE STATUS LIKE 'vendor_details'");
        // echo $statement;

        //   dd($user_id);
        // exit();

        //$user_id = $statement[0]-> Auto_increment;
        $profile_image = '';
        $gst = '';
        $other_documents = '';

        if (isset($request->profile_image)) {

            $file = $request->profile_image;
            if ($file !== null) {
                $profile_image = ImageUploadHelper::storeImage($file, $this->PROFILE_IMAGE_PATH);
            }
        } else {

            $profile_image = $request->oldprofile_image;
        }
        if (isset($request->gst)) {

            $file = $request->gst;
            if ($file !== null) {
                $gst = ImageUploadHelper::storeImage($file, $this->GST_IMAGE_PATH);
            }
        } else {

            $gst = $request->oldprofile_image;
        }
        if (isset($request->other_documents)) {

            $file = $request->other_documents;
            if ($file !== null) {
                $other_documents = ImageUploadHelper::storeImage($file, $this->OTHER_IMAGE_PATH);
            }
        } else {

            $other_documents = $request->oldprofile_image;
        }
        // $profile_file = $request->profile_image;
        // $profilename = ImageUploadHelper::storeImage($profile_file, $this->PROFILE_IMAGE_PATH);

        // $gst_file = $request->gst;
        // $gst_file_name = ImageUploadHelper::storeImage($gst_file, $this->GST_IMAGE_PATH);

        // $other_file = $request->other_documents;
        // $othername = ImageUploadHelper::storeImage($other_file, $this->OTHER_IMAGE_PATH);

        try {
            /// $vendor->shop_name = $request->shop_name;

            //$vendor->user_id = $user_id;
            $vendor->created_by = $request->created_by;
            $vendor->username = $request->username;
            $vendor->pass = $request->pass;
            if ($request->pass == $request->pass1) {
                $vendor->pass1 = $request->pass1;
            }

            $vendor->shop_name = $request->shop_name;
            $vendor->owner_name = $request->owner_name;
            $vendor->business_category = $request->business_category;
            $vendor->email = $request->email;
            $vendor->mobile_number1 = $request->mobile_number1;
            $vendor->mobile_number2 = $request->mobile_number2;
            $vendor->address = $request->address1;
            $vendor->address1 = $request->address2;
            $vendor->state = $request->state;
            $vendor->city = $request->city;
            $vendor->pincode = $request->pincode;
            $oldZone = $vendor->zone;
            $vendor->zone = $request->zone;
            if ($oldZone != $request->zone || empty($vendor->vendor_id)) {
                $maxZoneVendorId = vendorcreate::where('zone', $request->zone)->where('id', '!=', $id)->max('vendor_id') ?? 0;
                $vendor->vendor_id = $maxZoneVendorId + 1;
            }
            $vendor->route = $request->route;
            $vendor->location_map = $request->location_map;
            $vendor->latitude = $request->latitude;
            $vendor->longitude = $request->longitude;
            $vendor->aadhar_no = $request->aadhar_no;
            $vendor->gst_number = $this->sanitizeGstNumber($request->gst_number);
            $vendor->uin = $request->uin ? trim($request->uin) : null;
            $vendor->staff_id = $request->staff_id;

            $selectedSubCategoryIds = $request->input('sub_category_ids', []);
            if (empty($selectedSubCategoryIds) && $request->filled('sub_category_ids_csv')) {
                $selectedSubCategoryIds = explode(',', (string) $request->sub_category_ids_csv);
            }
            $selectedSubCategoryIds = array_values(array_unique(array_filter($selectedSubCategoryIds)));
            $vendor->sub_category_ids = !empty($selectedSubCategoryIds) ? implode(',', $selectedSubCategoryIds) : '';

            $vendor->profile_image = $profile_image;
            $vendor->gst = $gst;
            $vendor->other_documents = $other_documents;


            $oldPackageId = $vendor->package_id;
            $vendor->package_id = $request->package;
            // $vendor->package_name=$request->package_name;
            $vendor->purchase_date  = $request->purchase_date;
            $vendor->expired_date = $request->expired_date;
            $vendor->next_renewal_date = $request->next_renewal_date;

            $vendor->wallet = $request->wallet;
            $vendor->commission = $request->commission;
            $vendor->description = $request->description;
            $vendor->grace_days = $request->grace_days;
            $vendor->validity = $request->validity;
            $vendor->status = 1;
            $vendor->flag = 1;


            $vendor->bank_name = $request->bank_name;
            $cleanAcNo = $request->ac_no ? substr(preg_replace('/\D/', '', $request->ac_no), 0, 16) : null;
            $cleanAcNo1 = $request->ac_no1 ? substr(preg_replace('/\D/', '', $request->ac_no1), 0, 16) : null;
            $vendor->ac_no = $cleanAcNo;
            if ($cleanAcNo && $cleanAcNo == $cleanAcNo1) {
                $vendor->ac_no1 = $cleanAcNo1;
            }
            $vendor->ifsc = $request->ifsc;
            $vendor->upi = $request->upi;
            $vendor->option1 = $request->option1;
            $vendor->option2 = $request->option2;
            $vendor->comments = $request->comments;
            $vendor->instagram_link = $request->instagram_link;
            $vendor->facebook_link = $request->facebook_link;
            $vendor->whatsapp_number = $request->whatsapp_number;
            $vendor->store_time_sunday = $request->store_time_sunday;
            $vendor->store_time_monday = $request->store_time_monday;
            $vendor->store_time_tuesday = $request->store_time_tuesday;
            $vendor->store_time_wednesday = $request->store_time_wednesday;
            $vendor->store_time_thursday = $request->store_time_thursday;
            $vendor->store_time_friday = $request->store_time_friday;
            $vendor->store_time_saturday = $request->store_time_saturday;

            // Save vendor with self-healing column capacity check
            $this->ensureGstColumnCapacity();
            try {
                $vedorregisterd = $vendor->save();
            } catch (\PDOException $pdoEx) {
                if ($pdoEx->getCode() == '22001' || str_contains($pdoEx->getMessage(), 'gst_number')) {
                    try {
                        FacadesDB::statement("ALTER TABLE `vendor_details` MODIFY `gst_number` VARCHAR(50) NULL");
                        $vedorregisterd = $vendor->save();
                    } catch (\Throwable $fallbackEx) {
                        $col = FacadesDB::select("SHOW COLUMNS FROM vendor_details WHERE Field = 'gst_number'");
                        $maxLen = 10;
                        if (!empty($col) && preg_match('/varchar\((\d+)\)/', strtolower($col[0]->Type ?? ''), $m)) {
                            $maxLen = (int) $m[1];
                        }
                        $vendor->gst_number = $vendor->gst_number ? substr($vendor->gst_number, 0, $maxLen) : null;
                        $vedorregisterd = $vendor->save();
                    }
                } else {
                    throw $pdoEx;
                }
            }

            if ($vedorregisterd) {
                $user = User::where('login_id', $id)->first();
                // $user = User::find($id);
                if (!$user) {
                    $flasher->addError('User not found!');
                    return redirect()->route('vendorcreate.edit', $id);
                }
                //$user = new User();
                //$user->id = $id;
                //$user->admin_id = 0;
                //$user->login_id = $ven;
                $user->name     = $request->created_by;
                $user->firstName = $request->shop_name;
                $user->lastName =  $request->owner_name;
                $user->email =   $request->email;
                $user->username = $request->username;
                if ($request->filled('pass1')) {
                    $user->password = Hash::make($request->pass1);
                }
                $user->level = 0;
                $user->status = 2;
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'first_login')) {
                    $user->first_login = 1;
                }
                $user->save();

                // Seed sub_category_mapping for the vendor from admin attribute/specification group assignments
                // Clean up old mappings that are no longer assigned to this vendor
                if (!empty($selectedSubCategoryIds)) {
                    FacadesDB::table('sub_category_mapping')
                        ->where('vendor_id', $id)
                        ->whereNotIn('sub_category_id', $selectedSubCategoryIds)
                        ->delete();

                    $adminAttrGroups = AttributeGroup::where('created_by', 'Admin')->get();
                    $adminSpecGroups = SpecificationGroup::where('created_by', 'Admin')->get();

                    foreach ($selectedSubCategoryIds as $subCatId) {
                        $subCatId = (int) $subCatId;

                        // Find admin attribute groups that include this sub-category
                        $attrIds = [];
                        foreach ($adminAttrGroups as $ag) {
                            $agSubIds = array_map('intval', array_filter(explode(',', $ag->sub_category_ids ?? '')));
                            if (in_array($subCatId, $agSubIds)) {
                                $attrIds[] = $ag->id;
                            }
                        }

                        // Find admin specification groups that include this sub-category
                        $specIds = [];
                        foreach ($adminSpecGroups as $sg) {
                            $sgSubIds = array_map('intval', array_filter(explode(',', $sg->sub_category_ids ?? '')));
                            if (in_array($subCatId, $sgSubIds)) {
                                $specIds[] = $sg->id;
                            }
                        }

                        FacadesDB::table('sub_category_mapping')->updateOrInsert(
                            ['sub_category_id' => $subCatId, 'vendor_id' => $id],
                            [
                                'category_sub_attribute_ids' => json_encode(array_values(array_unique($attrIds))),
                                'category_sub_specification_ids' => json_encode(array_values(array_unique($specIds))),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                } else {
                    FacadesDB::table('sub_category_mapping')
                        ->where('vendor_id', $id)
                        ->delete();
                }
            } else {
                $flasher->addError('Something Error!! =>');
                //return 'failde'   ;

            }


            if ($oldPackageId != $vendor->package_id) {
                $package = \App\Models\vendor\packages::find($vendor->package_id);
                $price = $package ? (float) $package->price : 0;

                if ($price > 0) {
                    $keyId = config('services.razorpay.key');
                    $keySecret = config('services.razorpay.secret');

                    if ($keyId && $keySecret) {
                        try {
                            $api = new \Razorpay\Api\Api($keyId, $keySecret);
                            $paymentLink = $api->paymentLink->create([
                                'amount' => (int) ($price * 100),
                                'currency' => 'INR',
                                'accept_partial' => false,
                                'description' => 'Package change payment for ' . $vendor->shop_name,
                                'customer' => [
                                    'name' => $vendor->owner_name ?? 'Vendor Owner',
                                    'email' => $vendor->email ?? 'vendor@example.com',
                                    'contact' => $vendor->whatsapp_number ?: ($vendor->mobile_number1 ?: '')
                                ],
                                'notify' => [
                                    'sms' => false,
                                    'email' => false
                                ],
                                'reminder_enable' => true,
                                'notes' => [
                                    'vendor_id' => $vendor->id,
                                    'package_id' => $package->id,
                                    'type' => 'package_change_payment'
                                ],
                                'callback_url' => url('/payment-callback'),
                                'callback_method' => 'get'
                            ]);

                            $vendor->payment_status = 'pending';
                            $vendor->payment_link_id = $paymentLink->id;
                            $vendor->payment_link_url = $paymentLink->short_url;
                            $vendor->save();

                            $whatsappNumber = $vendor->whatsapp_number ?: $vendor->mobile_number1;
                            $whatsappNumber = preg_replace('/[^0-9]/', '', $whatsappNumber);
                            if (strlen($whatsappNumber) === 10) {
                                $whatsappNumber = '91' . $whatsappNumber;
                            }

                            $message = "Dear " . $vendor->owner_name . ", please complete your payment of Rs. " . $price . " for your shop '" . $vendor->shop_name . "' using this link: " . $paymentLink->short_url;
                            $whatsappLink = "https://api.whatsapp.com/send?phone=" . $whatsappNumber . "&text=" . urlencode($message);

                            session()->flash('payment_link', $paymentLink->short_url);
                            session()->flash('whatsapp_link', $whatsappLink);
                            session()->flash('new_vendor_id', $vendor->id);

                            $flasher->addSuccess('Package updated! Payment link generated.');
                            return redirect()->route('payment.pending');
                        } catch (\Exception $e) {
                            $flasher->addError('Failed to generate payment link: ' . $e->getMessage());
                        }
                    }
                } else {
                    $vendor->payment_status = 'paid';
                    $vendor->save();
                }
            }

            $flasher->addSuccess('vendor Information has been updated successfully!');
            return redirect()->route('vendor-list');
        } catch (\Throwable $th) {
            //$flasher->addError('Something Error!!');
            $flasher->addError('Something Error!! =>' . $th);
            return redirect()->route('vendorcreate.edit', $id);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id, FlasherInterface $flasher)
    {

        try {
            $vendor_image = vendorcreate::find($id);

            if ($vendor_image) {
                if (!empty($vendor_image->profile_image)) {
                    $profile_image = $this->PROFILE_IMAGE_PATH . "/" . $vendor_image->profile_image;
                    if (is_file($profile_image)) @unlink($profile_image);
                }
                if (!empty($vendor_image->gst)) {
                    $gst = $this->GST_IMAGE_PATH . "/" . $vendor_image->gst;
                    if (is_file($gst)) @unlink($gst);
                }
                if (!empty($vendor_image->other_documents)) {
                    $other_documents = $this->OTHER_IMAGE_PATH . "/" . $vendor_image->other_documents;
                    if (is_file($other_documents)) @unlink($other_documents);
                }

                vendorcreate::where("id", $id)->delete();
                $flasher->addsuccess('Vendor Removed!');
            }
            return redirect()->route('vendor-list');
        } catch (\Throwable $th) {
            $flasher->addError('Something Error!');
            return redirect()->route('vendor-list');
        }
    }

    /*Picode details and zonal data and area received*/

    public function picodedetailsreceived(Request $request)
    {
        $pincode = $request->pincode;

        $ppincode = PinCode::select('pincode.*', 'zonals.*')
            ->join('zonals', 'pincode.zonal_id', '=', 'zonals.id')
            ->where('pincode.name', $pincode)->get();

        // dd($ppincode);
        return response()->json($ppincode);
    }
    /*End*/

    public function checkUsername(Request $request)
    {
        $username = $request->username;
        $exists = User::where('username', $username)->exists() || vendorcreate::where('username', $username)->exists() || Staffcreates::where('username', $username)->exists();
        return response()->json(['exists' => $exists]);
    }
}
