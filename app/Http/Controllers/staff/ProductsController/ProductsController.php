<?php
namespace App\Http\Controllers\staff\ProductsController;
use App\Exports\ProductList;
use App\Exports\ProductTemplateExport;
use App\Imports\ImportProduct;
use App\Helper\ImageUploadHelper\ImageUploadHelper;
use App\Http\Controllers\Controller;

use App\Models\Category\Category;
use App\Models\Category\CategoryMain;
use App\Models\Category\CategorySub;
use App\Models\Master\Attribute\Attribute;
use App\Models\Master\GST\GST;
use App\Models\Master\Specification\Specification;
use App\Models\Offer\Offer;
use App\Models\Products\productcollection;
use App\Models\Products\Products;
use App\Models\Products\productsAttri;
use App\Models\Products\ProductsDetails;
use App\Models\Products\ProductSpecs;
use App\Models\Products\ProductsSpecs;
use App\Models\vendor\Products\productcollection as vendorproductcollection;; 
use App\Models\vendor\Products\Products as vendorproducts;
use App\Models\vendor\Products\ProductsDetails as vendorProductsDetails;
use App\Models\vendor\vendorcreate;
use App\Models\Master\Colors\ProductColor;
use App\Models\Master\Attribute\AttributeGroup;
use App\Models\Master\Specification\SpecificationGroup;
use Flasher\Prime\FlasherInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Intervention\Image\ImageManagerStatic as Image;
use Maatwebsite\Excel\Facades\Excel;
use session;


class ProductsController extends Controller
{
     private $image_path1 = "assets/images/products";

    private $main_image_path = "assets/images/products";
    private $detail_image_path = "assets/images/products/detail";
    /**
     * Display a listing of the resource.
     *
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {  
        $category_main_data = CategoryMain::where('status', 1)->get();
        $category_data_all = Category::join('category_main', 'category.main_category_id', '=', 'category_main.id')
            ->where('category.status', 1)
            ->where('category_main.status', 1)
            ->select(
                'category.id',
                'category.main_category_id',
                'category.category_name',
                'category_main.category_main_name'
            )
            ->orderBy('category_main.category_main_name')
            ->orderBy('category.category_name')
            ->get();
        $vendorlist = vendorcreate::All();
        $gst = GST::where('status', 1)->get();
           $login_id = session()->get('login_id');
        $attribute = Attribute::where('status', 1)->get();
        $specification = Specification::where('status', 49)->get();
        $productcollection = productcollection::select('name', DB::raw('GROUP_CONCAT(id) as ids'))
        ->where('status', 1)
        ->groupBy('name')
        ->get();

        //dd($productcollection);
        $offer = Offer::where('status', 1)
            
        //     select('type', DB::raw('GROUP_CONCAT(id) as ids'))
        
        // ->groupBy('type')
        ->get();
        
        
     
        //dd($login_id);
        return view('layout.staff.products.add-product')
            ->with([
                "category_main_data" => $category_main_data,
                "category_data_all" => $category_data_all,
                "gst" => $gst,
                "attribute" => $attribute,
                "productcollection" => $productcollection,
                "specification" => $specification,
                "offers" => $offer,
                "vendorlist"=>$vendorlist
            ]);
    }
    public function addinfo(Request $request)
    { 
        $category_main_data = CategoryMain::where('status', 1)->get();
        $category_data_all = Category::join('category_main', 'category.main_category_id', '=', 'category_main.id')
            ->where('category.status', 1)
            ->where('category_main.status', 1)
            ->select(
                'category.id',
                'category.main_category_id',
                'category.category_name',
                'category_main.category_main_name'
            )
            ->orderBy('category_main.category_main_name')
            ->orderBy('category.category_name')
            ->get();
        $vendorlist = vendorcreate::All(); 
        $selected_main_category_id = $request->category_main;
        if (empty($selected_main_category_id) && !empty($request->category)) {
            $selected_main_category_id = Category::where('id', $request->category)->value('main_category_id');
        }
        $category_data = Category::where('main_category_id', $selected_main_category_id)->get();
        $category_sub_data = CategorySub::where('category_id', $request->category)->get();
        $category_sub = CategorySub::where('id', $request->category_sub)->first();
        $gst = GST::where('status', 1)->get();
        $productcollection = productcollection::select('name', DB::raw('GROUP_CONCAT(id) as ids'))
        ->where('status', 1)
        ->groupBy('name')
        ->get();
        $colors = ProductColor::all();
        //dd($colors);
        $offer = Offer::where('status', 1)
        ->get();
        if($category_sub && $category_sub->category_sub_attributes!='')
        {
        $attbutesdata=explode(',',$category_sub->category_sub_attributes);        
        $specdata=explode(',',$category_sub->category_sub_specifications);
        $attbutesdata = array_values(array_filter(array_map('intval', $attbutesdata)));
        $specdata = array_values(array_filter(array_map('intval', $specdata)));
        $vendorId = (int) $request->vendorlist;

        $mapping = DB::table('sub_category_mapping')->where('sub_category_id', $request->category_sub)->first();
        if ($mapping) {
            $mappedAttributes = $mapping->category_sub_attribute_ids
                ? array_values(array_filter(array_map('intval', json_decode($mapping->category_sub_attribute_ids, true) ?: [])))
                : [];
            $mappedSpecifications = $mapping->category_sub_specification_ids
                ? array_values(array_filter(array_map('intval', json_decode($mapping->category_sub_specification_ids, true) ?: [])))
                : [];

            $attbutesdata = array_values(array_unique(array_merge($attbutesdata, $mappedAttributes)));
            $specdata = array_values(array_unique(array_merge($specdata, $mappedSpecifications)));
        }

        $attributeQuery = AttributeGroup::query()->whereIn('id', $attbutesdata);
        if ($vendorId > 0) {
            $attributeQuery->whereIn('created_byid', [1, $vendorId]);
        }
        $attribute = $attributeQuery->get();

        $specQuery = SpecificationGroup::query()->whereIn('id', $specdata);
        if ($vendorId > 0) {
            $specQuery->whereIn('created_byid', [1, $vendorId]);
        }
        $specification = $specQuery->get();

        $selectedAttributeId = (int) ($request->selected_attribute_id ?? 0);

        if ($selectedAttributeId > 0 && $attribute->isNotEmpty()) {
            $attribute = $attribute->where('id', $selectedAttributeId)->values();
        } elseif ($attribute->count() === 1) {
            $selectedAttributeId = (int) ($attribute->first()->id ?? 0);
        }

       
        //dd($login_id);
        return view('layout.staff.products.add-product')
            ->with([
                "category_main_data" => $category_main_data,
                "category_data_all" => $category_data_all,
                "gst" => $gst,
                "colors" => $colors,
                "attribute" => $attribute,
                "productcollection" => $productcollection,
                "specification" => $specification,
                "offers" => $offer,
                "addinformation"=>"Add",
                "maincategoryid"=>$selected_main_category_id,                
                "categoryid"=>$request->category,                
                "subcategoryid"=>$request->category_sub,                             
                "selectedAttributeId" => $selectedAttributeId,
                "is_color" => $request->is_color,
                "nproduct"=>$request->nproduct ?? 1,
                "vendorid"=>$vendorId,
                "category_data"=>$category_data,
                "category_sub_data"=>$category_sub_data,
                "vendorlist"=>$vendorlist
            ]);
        }
        else
        {
            
        $specification = collect();
        return view('layout.staff.products.add-product')
            ->with([
                "category_main_data" => $category_main_data,
                "category_data_all" => $category_data_all,
                "category_data"=>$category_data,
                "category_sub_data"=>$category_sub_data,
                "maincategoryid"=>$selected_main_category_id,                
                "categoryid"=>$request->category,                
                "subcategoryid"=>$request->category_sub,                             
                "nproduct"=>$request->nproduct,
                "is_color" => $request->is_color,
                 "attribute" => collect(),
                 "productcollection" => $productcollection,
                 "specification" => $specification,
                "vendorlist"=>$vendorlist,
                "error"=>"Attributes & Specifications Not Assign in this Sub Category.",
            ]);
        }
    }
    public function getSubCategoryAttributes(Request $request)
    {
        $subCategoryId = (int) ($request->sub_category_id ?? 0);
        $vendorId = (int) ($request->vendor_id ?? 0);

        if ($subCategoryId <= 0) {
            return response()->json([]);
        }

        $category_sub = CategorySub::find($subCategoryId);
        if (!$category_sub) {
            return response()->json([]);
        }

        $attbutesdata = $category_sub->category_sub_attributes != '' ? explode(',', $category_sub->category_sub_attributes) : [];        
        $attbutesdata = array_values(array_filter(array_map('intval', $attbutesdata)));

        $mappingQuery = DB::table('sub_category_mapping')->where('sub_category_id', $subCategoryId);
        if ($vendorId > 0) {
            $mappingQuery->where('vendor_id', $vendorId);
        }
        $mapping = $mappingQuery->first();
        
        if (!$mapping && $vendorId > 0) {
             $mapping = DB::table('sub_category_mapping')->where('sub_category_id', $subCategoryId)->first();
        }

        if ($mapping) {
            $mappedAttributes = $mapping->category_sub_attribute_ids
                ? array_values(array_filter(array_map('intval', json_decode($mapping->category_sub_attribute_ids, true) ?: [])))
                : [];
            $attbutesdata = array_values(array_unique(array_merge($attbutesdata, $mappedAttributes)));
        }

        $attributeQuery = AttributeGroup::query()->whereIn('id', $attbutesdata);
        if ($vendorId > 0) {
            $attributeQuery->whereIn('created_byid', [1, $vendorId]);
        }
        
        $attributes = $attributeQuery->orderBy('attribute_group_name', 'asc')->get(['id', 'attribute_group_name', 'attribute_group_refname']);

        return response()->json($attributes);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */


    //  public function store(Request $request, FlasherInterface $flasher)
    //  {
    //     $products = new Products();

    //     // print_r($products);
    //     $file = $request->mainImage;
    //     // $file1 = $request->galleryImages;

    //     if ($file !== null) $filename = ImageUploadHelper::storeImage($file, $this->image_path1);
    //     // if ($file1 !== null) $filename1 = ImageUploadHelper::storeImage($file1, $this->image_path1);

    //     $statement = DB::select("SHOW TABLE STATUS LIKE 'products'");
    //     $next_product_id = $statement[0]->Auto_increment;
    //     //   print_r($next_product_id);exit();
    //    try {
            
    //         $products->product_id = $next_product_id;
	// 		$products->category = $request->category;
    //         $products->category_main = $request->category_main;
    //         $products->category_sub = $request->category_sub;
    //         $products->product_name = $request->product_name;
    //         $products->tax_id = $request->tax_id;
    //         $products->gst_id = $request->gst_id;

    //         $products->product_image = $filename ?? "-";
    //         // $products->product_gallery_image = $filename1 ?? "-";
    //         $products->description = $request->description;
    //         $products->weight = $request->weight;
    //         $products->length = $request->length;
    //         $products->width = $request->width;
    //         $products->height = $request->height;

    //         $products->offers = $request->offer;
    //         $products->collection = $request->collection;
    //         $products->flag = 0;
    //         $products->status = $request->status ?? 1;
    //         $products->created_by = "1";
    //         // echo $query;exit();
    //         if( $products->save()){
    //             $np = count($request->nproducts);
    //             echo $np;exit();
                
    //             for ($key = 0; $key < $np; $key++) {
    //             $products_details = new ProductsDetails();
    //             $products_details->products_id = $next_product_id;
    //              $products_details->retail_price = $request->retail_price[$key];
    //             $products_details->save();
    //             // dd($products_details);
    //             exit();
    //             // echo($query1);exit();
    //             }
                

    //         //    echo $products_details->products_id = $request->retail_price;

    //         }


    //         $flasher->addSuccess('New Product Added successfully!');
    //         return redirect()->route('staffproducts.crud.listing');
    //    } catch (\Throwable $th) {
    
    //         $flasher->addError('Something Error!!');
    //         return redirect()->route('staffproducts.crud.index');
    //    }

    
    //  }

     
    public function store(Request $request, FlasherInterface $flasher)
    {
        $request->validate([
            'category' => 'required',
            'category_main' => 'required',
            'category_sub' => 'required',
            'product_name' => 'required|string|max:255',
            'tax_id' => 'required',
            'gst_id' => 'required',
            'description' => 'required',
            'mainImage' => 'required|image|mimes:jpeg,png,jpg|max:4096',
            'retail_price.*' => 'required|numeric|min:0.01',
            'selling_price.*' => 'required|numeric|min:0',
        ]);

         $products = new Products();
        // print_r($products);
        $login_id = session()->get('login_id');//Auth::user()->id; // 
        //dd($login_id);
        $statement = DB::select("SHOW TABLE STATUS LIKE 'products'");
        $next_product_id = $statement[0]->Auto_increment;
        // // dd($request->specification);

        $products = new Products();
        $filename = '';
       
        if ($request->file('mainImage')) {   
            $main_image = $request->file('mainImage');
            
            $image = $next_product_id . "_image." . $main_image->getClientOriginalExtension();
            
            $img = Image::make($main_image->getRealPath());
            $image_path = "assets/images/products/";
            $img->fit(800, 900)->save($image_path . '/' . $image);
            
            $filename = $image;
        }
         
            $products->login_id   =  $login_id; 
           
            $products->product_id = $next_product_id;
            $products->vendor_id   = $request->vendorid;
			$products->category = $request->category;
            $products->category_main = $request->category_main;
            $products->category_sub = $request->category_sub;
            $products->product_name = $request->product_name;
            $products->tax_id = $request->tax_id;
            $products->gst_id = $request->gst_id;
            $products->hsncode = $request->hsncode;
            $products->product_image = $filename ?? "-";
            $products->description = $request->description;
            $products->weight = $request->weight;
            $products->length = $request->length;
            $products->width = $request->width;
            $products->height = $request->height;
            $products->specification= $request->specification;

            $products->offers = $request->offers;
            $products->collection = $request->collection;
            $products->flag = 1;
            $products->status = $request->status ?? 1;
			
			$products->logintype = "Admin";
            $products->created_by =$login_id;
            //dd($products);
            $products->save();
            $next_product_id = $products->id;
            if ((int) $products->product_id !== (int) $products->id) {
                $products->product_id = $products->id;
                $products->save();
            }
            //
                
                  
            $selectedAttrId = $request->input('selected_attribute_id') ?: $request->input('selected_attribute_id1');
            $attrGroupName = 'Size';
            if ($selectedAttrId) {
                $attrGroup = AttributeGroup::find($selectedAttrId);
                if ($attrGroup) {
                    $attrGroupName = $attrGroup->attribute_group_refname ?? $attrGroup->attribute_group_name ?? 'Size';
                }
            }

            $np = count($request->retail_price ?? []);
            $lastValidImages = [];

            for ($key = 0; $key < $np; $key++) {
                $arr = [];
                $image_path = public_path("assets/images/products/detail/");
                if (!file_exists($image_path)) {
                    mkdir($image_path, 0755, true);
                }

                $products_details_file  = isset($request->mainimg[$key]) ? $request->mainimg[$key] : null;
                $products_details_file1 = isset($request->subimg1[$key]) ? $request->subimg1[$key] : null;
                $products_details_file2 = isset($request->subimg2[$key]) ? $request->subimg2[$key] : null;
                $products_details_file3 = isset($request->subimg3[$key]) ? $request->subimg3[$key] : null;

                if ($products_details_file instanceof \Illuminate\Http\UploadedFile && $products_details_file->isValid()) {
                    $newName = $next_product_id . '_p' . $key . '_' . time() . '_0.' . ($products_details_file->getClientOriginalExtension() ?: 'jpg');
                    $img = Image::make($products_details_file->getRealPath());
                    $img->fit(800, 900)->save($image_path . '/' . $newName);
                    $arr[] = $newName;
                } else {
                    $arr[] = "";
                }
                
                if ($products_details_file1 instanceof \Illuminate\Http\UploadedFile && $products_details_file1->isValid()) {
                    $newName1 = $next_product_id . '_p' . $key . '_' . time() . '_1.' . ($products_details_file1->getClientOriginalExtension() ?: 'jpg');
                    $img = Image::make($products_details_file1->getRealPath());
                    $img->fit(800, 900)->save($image_path . '/' . $newName1);
                    $arr[] = $newName1;
                } else {
                    $arr[] = "";
                }

                if ($products_details_file2 instanceof \Illuminate\Http\UploadedFile && $products_details_file2->isValid()) {
                    $newName2 = $next_product_id . '_p' . $key . '_' . time() . '_2.' . ($products_details_file2->getClientOriginalExtension() ?: 'jpg');
                    $img = Image::make($products_details_file2->getRealPath());
                    $img->fit(800, 900)->save($image_path . '/' . $newName2);
                    $arr[] = $newName2;
                } else {
                    $arr[] = "";
                }

                if ($products_details_file3 instanceof \Illuminate\Http\UploadedFile && $products_details_file3->isValid()) {
                    $newName3 = $next_product_id . '_p' . $key . '_' . time() . '_3.' . ($products_details_file3->getClientOriginalExtension() ?: 'jpg');
                    $img = Image::make($products_details_file3->getRealPath());
                    $img->fit(800, 900)->save($image_path . '/' . $newName3);
                    $arr[] = $newName3;
                } else {
                    $arr[] = "";
                }

                // Sibling size rows inherit variant images when no new images uploaded
                $hasAnyImage = !empty($arr[0]) || !empty($arr[1]) || !empty($arr[2]) || !empty($arr[3]);
                if ($hasAnyImage) {
                    $lastValidImages = $arr;
                } elseif (!empty($lastValidImages)) {
                    $arr = $lastValidImages;
                }

                $products_details = new ProductsDetails();       
                $products_details->products_id = $next_product_id;
                $products_details->common_product = $key + 1;
                $products_details->product_detail_image = json_encode($arr) ?? "-";
                $products_details->sku = is_array($request->sku) ? ($request->sku[$key] ?? 'SKU') : ($request->sku ?? 'SKU');
                $products_details->return_replace = is_array($request->return_replace) ? ($request->return_replace[$key] ?? 'Return') : ($request->return_replace ?? 'Return');
                $products_details->r_days = is_array($request->r_days) ? ($request->r_days[$key] ?? 0) : ($request->r_days ?? 0);
                
                $isColorNo = ($request->is_color === 'no' || $request->is_color_summary === 'no');
                $rowColorVal = (!$isColorNo && isset($request->attrcolor[$key]) && trim((string) $request->attrcolor[$key]) !== '')
                    ? trim((string) $request->attrcolor[$key])
                    : null;

                $products_details->color = $rowColorVal;
                $products_details->size = isset($request->attrsize[$key]) ? $request->attrsize[$key] : NULL;
                
                $products_details->attributevalue1 = $rowColorVal ?? '';
                $products_details->attributename1 = $rowColorVal !== null ? 'Color' : '';
                $products_details->attributevalue2 = $request->attrsize[$key] ?? '';
                $products_details->attributename2 = $attrGroupName;
                
                $products_details->quantity = $request->quantity[$key] ?? 0;
                $products_details->retail_price = $request->retail_price[$key] ?? 0;
                $products_details->selling_price = $request->selling_price[$key] ?? 0;
                $products_details->low_stock_limit = $request->low_stock_limit[$key] ?? 0;
                $products_details->threshold = "";
                $products_details->save();
            }
           
           
                
                 if(isset($request->spec_id)){

            
                    foreach($request->spec_id as $key => $value) {
                        $specifyVal = $request->specify_value[$value] ?? null;
                        if ($specifyVal === null || trim((string)$specifyVal) === '') {
                            continue;
                        }

                        $products_spec = new ProductSpecs();
        
                        $products_spec->products_id = $next_product_id;
                        $products_spec->category_sub_id = $request->category_sub;
                        $products_spec->spec_id = $value;
                        $products_spec->specify_attribute = (string) ($request->specify_attribute[$value] ?? '');
                        $products_spec->specify_value = (string) $specifyVal;
                        $products_spec->save();
                    }	
               
                }
                
            $flasher->addSuccess('New Product Added successfully!');
            return redirect()->route('staffproducts.crud.listing');
        // } catch (\Throwable $th) {
        // print_r($th);exit();
            $flasher->addError('Something Error!!');
            return redirect()->route('staffproducts.crud.index');
        // }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //echo "test";
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id, $category_sub, FlasherInterface $flasher)
    {
        try{
        //return'adminedit';
        //  echo $id;exit();
        $products = Products::find($id);
        // print_r($productInfo);
        $category = Category::get();
        $category_main_data = CategoryMain::get();
        $CategorySub = CategorySub::get();
        
        $gst = GST::get();
        $offer = offer::get();

        $subCategoryId = (int) ($products->category_sub ?? $category_sub);
        $mapping = DB::table('sub_category_mapping')->where('sub_category_id', $subCategoryId)->first();
        $attributeIds = [];
        $specificationIds = [];

        if ($mapping) {
            $attributeIds = $mapping->category_sub_attribute_ids
                ? (json_decode($mapping->category_sub_attribute_ids, true) ?: [])
                : [];
            $specificationIds = $mapping->category_sub_specification_ids
                ? (json_decode($mapping->category_sub_specification_ids, true) ?: [])
                : [];
        } else {
            $subCategory = CategorySub::find($subCategoryId);
            if ($subCategory) {
                if (!empty($subCategory->category_sub_attributes)) {
                    $attributeIds = explode(',', $subCategory->category_sub_attributes);
                }
                if (!empty($subCategory->category_sub_specifications)) {
                    $specificationIds = explode(',', $subCategory->category_sub_specifications);
                }
            }
        }

        $attributeIds = array_values(array_filter(array_map('intval', $attributeIds)));
        $specificationIds = array_values(array_filter(array_map('intval', $specificationIds)));

        $attribute = !empty($attributeIds)
            ? AttributeGroup::whereIn('id', $attributeIds)->get()
            : collect();

        $specification = !empty($specificationIds)
            ? SpecificationGroup::whereIn('id', $specificationIds)->get()
            : collect();

        $productdetails = ProductsDetails::where('products_id', $id)->get();
        if ($productdetails->isEmpty() && !empty($products->product_id) && (string) $products->product_id !== (string) $id) {
            $productdetails = ProductsDetails::where('products_id', $products->product_id)->get();
        }
        $productspecs = ProductSpecs::where('products_id', $id)->get();
        $productsAttri = productsAttri::where('products_id', $id)->get();
        //print_r($productsAttri);exit();
        //print_r($specifi[0]->value);exit();
        // $res['list']= JSON_decode($specifi[0]->value);
        // //print_r($res);exit();
        // foreach ($specifi as $key => $value) { 

        //     //echo $key;
        //      //print_r(JSON_decode($value));
        //     // echo $value['id'].','.$value['category_sub_id'].','.$value['name'].','.$value['value'];


        //     //print_r(JSON_decode($value['value']));
        //     $val = JSON_decode($value['value']);
        //     foreach($val as $k =>$v)
        //     {
        //        // echo $k;
        //         echo $v;
        //     }
        //     // exit();
        // }
        // exit();
        // $staff = Staffcreates::where('employee_id',$employee_id)->get();
        //  //print_r($staff[0]['employee_id']);exit();
        //   $employee_id = $staff[0]['employee_id'];
        // //print_r($productdetails);

            $productcollection = productcollection::get();

       $cate = Products::join('category', 'category.id', '=', 'products.category')
       ->join('category_main','category_main.id','=','products.category_main')
       ->join('category_sub','category_sub.id','=','products.category_sub')
       ->where('products.id', $id)
       ->get();
     // dd($products); 
     //  print_r($cate);exit();



    //    $products1 = DB::table('products as pt')->where('pt.id', '=', $id)
	// ->join('products_details as pd', 'pd.products_id', '=', 'pt.product_id')
	// ->join('products_specs as ps', function($join)
	//  {
	// 	 $join->on('pt.id', '=', 'pt.product_id')->where('ps.products_id', '=', 'pt.id');
	//  })
	// ->select('pt.*',)
	// ->get();
    // print_r($products1);





    //    'products.category as category','products.category-main as category-main','products.category-sub as category-sub','products.product_name as product_name','products.tax-id','products.gst_id','products.product_image','products.description','products.weight','products.lenght','products.width','products.height','products.offers','products.collection'
    //    print_r($product);
              		
    //    ->join('zonals', 'zonals.id', '=', 'routes.zonal_id')
    //           		->get(['pincode.id','routes.name as routename', 'zonals.name as zonalname','pincode.name', 'pincode.area','pincode.post_region']);

        $colors = ProductColor::all();
        return view('layout.staff.products.EditProduct')
            ->with([
                "product" =>$products,
                "category_main_data" => $category_main_data,
                "category" => $category,
                "categorysub" => $CategorySub,
                "gst" => $gst,
                "offers" => $offer,
                "attribute" => $attribute,
                "specification" => $specification,
                "productspecs"=> $productspecs,
                "productdetailss"=>$productdetails,
                "cates" =>$cate,
                "productsAttri"=> $productsAttri,
                "productcollection" => $productcollection,
                "colors" => $colors
            ]);
    
        } catch(\Throwable $th) {
            $flasher->addError('Something Error!');
            return redirect()->route('staffproducts.crud.listing');
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id, FlasherInterface $flasher)
    {      
        $request->validate([
            'category' => 'required',
            'category_main' => 'required',
            'category_sub' => 'required',
            'product_name' => 'required|string|max:255',
            'tax_id' => 'required',
            'gst_id' => 'required',
            'description' => 'required',
            'mainImage' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
            'mainimg.*' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
            'subimg1.*' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
            'subimg2.*' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
            'subimg3.*' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
        ]);

        try{
        //
        $login_id = session()->get('login_id');
         $Products = Products::find($id);
         
         $filename = '';
    
            if(isset($request->mainImage))
            {
                $file = $request->mainImage;
                if ($file !== null) {
                $filename = ImageUploadHelper::storeImage($file, $this->main_image_path);
                }
            }else{
                $filename = $request->oldmainImage;
            }
        $Products->login_id = $login_id ;
        $Products->category = $request->input('category');
        $Products->category_main = $request->input('category_main');
       
        $Products->category_sub = $request->input('category_sub');
        $Products->product_name = $request->input('product_name');
        $Products->tax_id = $request->input('tax_id');
        $Products->gst_id = $request->input('gst_id');
        $Products->hsncode = $request->input('hsncode');
        $Products->product_image = $filename ?? "-";

        $Products->description = $request->input('description');
        $Products->weight = $request->input('weight');
        $Products->length = $request->input('length');
        $Products->width = $request->input('width');
        $Products->height = $request->input('height');
        $Products->offers = $request->input('offer');
        $Products->collection = $request->input('collection');
        $Products->flag = 1;
        $Products->status = 1;
        $Products->created_by = 1;
        $Products->save();

        $filename1 = '';
    
       
        $attrColors = $request->input('attrcolor') ?: [];
        $attrSizes = $request->input('attrsize') ?: [];
        $selectedAttrId = $request->input('selected_attribute_id1');
        $attrGroupName = 'Size';
        if ($selectedAttrId) {
            $attrGroup = AttributeGroup::find($selectedAttrId);
            if ($attrGroup) {
                $attrGroupName = $attrGroup->attribute_group_refname ?? $attrGroup->attribute_group_name ?? 'Size';
            }
        }
        $product_details_id = $request->product_details_id ?: [];
        $np = count($product_details_id);
       
        if($np > 0){
            $mainimgs = $request->file('mainimg') ?: [];
            $subimg1s = $request->file('subimg1') ?: [];
            $subimg2s = $request->file('subimg2') ?: [];
            $subimg3s = $request->file('subimg3') ?: [];
            
            $oldMainImgs = $request->input('old_mainimg') ?: [];
            $oldSubImg1s = $request->input('old_subimg1') ?: [];
            $oldSubImg2s = $request->input('old_subimg2') ?: [];
            $oldSubImg3s = $request->input('old_subimg3') ?: [];

            $quantities = $request->input('quantity') ?: [];
            $retailPrices = $request->input('retail_price') ?: [];
            $sellingPrices = $request->input('selling_price') ?: [];
            $skus = $request->input('sku') ?: [];
            $returnReplaces = $request->input('return_replace') ?: [];
            $rDays = $request->input('r_days') ?: [];
            $lowStockLimits = $request->input('low_stock_limit') ?: [];

            $maxCommonProduct = (int) ProductsDetails::where('products_id', $id)->max('common_product');
            if ($maxCommonProduct < 1) {
                $maxCommonProduct = 0;
            }

            $colorCommonMap = [];
            $colorImageMap = [];
            $existingDetails = ProductsDetails::where('products_id', $id)->get();
            foreach ($existingDetails as $ed) {
                $c = trim($ed->color ?? ($ed->attributevalue1 ?? ''));
                if ($c !== '' && !empty($ed->common_product) && !isset($colorCommonMap[$c])) {
                    $colorCommonMap[$c] = (int) $ed->common_product;
                }
                if ($c !== '' && !empty($ed->product_detail_image) && !isset($colorImageMap[$c])) {
                    $colorImageMap[$c] = json_decode($ed->product_detail_image, true) ?: [];
                }
            }

            for ($key = 0; $key < $np; $key++) {
                $details_id = $product_details_id[$key] ?? null;
                $products_details = (!empty($details_id)) ? ProductsDetails::where('id', $details_id)->first() : null;
                $isNew = false;
                if (!$products_details) {
                    $products_details = new ProductsDetails();
                    $products_details->products_id = $id;
                    $isNew = true;
                }

                $rowColor = trim($attrColors[$key] ?? '');

                // Resolve common_product
                if (!$isNew && !empty($products_details->common_product)) {
                    // Keep existing common_product
                } elseif ($rowColor !== '' && isset($colorCommonMap[$rowColor])) {
                    $products_details->common_product = $colorCommonMap[$rowColor];
                } else {
                    $maxCommonProduct++;
                    $products_details->common_product = $maxCommonProduct;
                    if ($rowColor !== '') {
                        $colorCommonMap[$rowColor] = $maxCommonProduct;
                    }
                }
                if (empty($products_details->common_product)) {
                    $products_details->common_product = max(1, $key + 1);
                }

                // Process Images
                $filePrefix = (!empty($details_id) ? $details_id : ($id . '_p' . $key));

                // Image 0 (mainimg)
                $file = $mainimgs[$key] ?? null;
                if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                    $fname = $filePrefix . '.' . time() . '_0.' . ($file->getClientOriginalExtension() ?: 'jpg');
                    Image::make($file->getRealPath())->resize(500, 300, function ($c) {
                        $c->aspectRatio();
                    })->save(public_path('assets/images/products/detail') . '/' . $fname);
                    $img0 = $fname;
                } elseif (!empty($oldMainImgs[$key])) {
                    $img0 = $oldMainImgs[$key];
                } elseif (!$isNew && !empty($products_details->product_detail_image)) {
                    $exImgs = json_decode($products_details->product_detail_image, true) ?: [];
                    $img0 = $exImgs[0] ?? '';
                } elseif ($rowColor !== '' && isset($colorImageMap[$rowColor][0])) {
                    $img0 = $colorImageMap[$rowColor][0];
                } else {
                    $img0 = '';
                }

                // Image 1 (subimg1)
                $file1 = $subimg1s[$key] ?? null;
                if ($file1 instanceof \Illuminate\Http\UploadedFile && $file1->isValid()) {
                    $fname1 = $filePrefix . '.' . time() . '_1.' . ($file1->getClientOriginalExtension() ?: 'jpg');
                    Image::make($file1->getRealPath())->resize(500, 300, function ($c) {
                        $c->aspectRatio();
                    })->save(public_path('assets/images/products/detail') . '/' . $fname1);
                    $img1 = $fname1;
                } elseif (!empty($oldSubImg1s[$key])) {
                    $img1 = $oldSubImg1s[$key];
                } elseif (!$isNew && !empty($products_details->product_detail_image)) {
                    $exImgs = json_decode($products_details->product_detail_image, true) ?: [];
                    $img1 = $exImgs[1] ?? '';
                } elseif ($rowColor !== '' && isset($colorImageMap[$rowColor][1])) {
                    $img1 = $colorImageMap[$rowColor][1];
                } else {
                    $img1 = '';
                }

                // Image 2 (subimg2)
                $file2 = $subimg2s[$key] ?? null;
                if ($file2 instanceof \Illuminate\Http\UploadedFile && $file2->isValid()) {
                    $fname2 = $filePrefix . '.' . time() . '_2.' . ($file2->getClientOriginalExtension() ?: 'jpg');
                    Image::make($file2->getRealPath())->resize(500, 300, function ($c) {
                        $c->aspectRatio();
                    })->save(public_path('assets/images/products/detail') . '/' . $fname2);
                    $img2 = $fname2;
                } elseif (!empty($oldSubImg2s[$key])) {
                    $img2 = $oldSubImg2s[$key];
                } elseif (!$isNew && !empty($products_details->product_detail_image)) {
                    $exImgs = json_decode($products_details->product_detail_image, true) ?: [];
                    $img2 = $exImgs[2] ?? '';
                } elseif ($rowColor !== '' && isset($colorImageMap[$rowColor][2])) {
                    $img2 = $colorImageMap[$rowColor][2];
                } else {
                    $img2 = '';
                }

                // Image 3 (subimg3)
                $file3 = $subimg3s[$key] ?? null;
                if ($file3 instanceof \Illuminate\Http\UploadedFile && $file3->isValid()) {
                    $fname3 = $filePrefix . '.' . time() . '_3.' . ($file3->getClientOriginalExtension() ?: 'jpg');
                    Image::make($file3->getRealPath())->resize(500, 300, function ($c) {
                        $c->aspectRatio();
                    })->save(public_path('assets/images/products/detail') . '/' . $fname3);
                    $img3 = $fname3;
                } elseif (!empty($oldSubImg3s[$key])) {
                    $img3 = $oldSubImg3s[$key];
                } elseif (!$isNew && !empty($products_details->product_detail_image)) {
                    $exImgs = json_decode($products_details->product_detail_image, true) ?: [];
                    $img3 = $exImgs[3] ?? '';
                } elseif ($rowColor !== '' && isset($colorImageMap[$rowColor][3])) {
                    $img3 = $colorImageMap[$rowColor][3];
                } else {
                    $img3 = '';
                }

                $prarr = [$img0, $img1, $img2, $img3];
                $products_details->product_detail_image = json_encode($prarr);

                // Cache in colorImageMap so sibling rows of same color inherit
                if ($rowColor !== '' && (!empty($img0) || !empty($img1) || !empty($img2) || !empty($img3))) {
                    $colorImageMap[$rowColor] = $prarr;
                }

                $products_details->color = $attrColors[$key] ?? null;
                $products_details->size = $attrSizes[$key] ?? null;
                $products_details->attributevalue1 = $attrColors[$key] ?? null;
                $products_details->attributename1 = 'Color';
                $products_details->attributevalue2 = $attrSizes[$key] ?? null;
                if (!empty($products_details->attributevalue2)) {
                    $products_details->attributename2 = $attrGroupName;
                }
                $products_details->quantity = $quantities[$key] ?? 0;
                $products_details->retail_price = $retailPrices[$key] ?? 0;
                $products_details->selling_price = $sellingPrices[$key] ?? 0;
                $products_details->sku = is_array($skus) ? ($skus[$key] ?? '') : ($request->input('sku') ?? '');
                $products_details->return_replace = is_array($returnReplaces) ? ($returnReplaces[$key] ?? 'Return') : ($request->input('return_replace') ?? 'Return');
                $products_details->r_days = is_array($rDays) ? ($rDays[$key] ?? 0) : ($request->input('r_days') ?? 0);
                $products_details->low_stock_limit = $lowStockLimits[$key] ?? 0;
                $products_details->threshold = "";
                $products_details->save();
            }
        }


            if(isset($request->spec_id)){
             
                $ischanged= false;
                
                 foreach ($request->spec_id as $key => $value)                
                {  
                    
                    if($request->spec_id){
                        
                       $ischanged= true;
                        $products_spec = ProductSpecs::where('products_id',$id)->delete();
                        foreach ($request->spec_id as $key => $value)  {  
                            $val = $request->specify_value[$value] ?? null;
                            if ($val === null || trim((string)$val) === '' || str_starts_with(trim((string)$val), '--')) {
                                continue;
                            }
                            $products_spec = new ProductSpecs();
                            $products_spec->products_id = $id;
                            $products_spec->spec_id = $value;
                            $products_spec->category_sub_id = $request->category_sub;
                            $products_spec->specify_attribute = (string)($request->specify_attribute[$value] ?? '');
                            $products_spec->specify_value = (string)$val;
                            $products_spec->save();
                        }
                    }
               

               	
                
             }
        
            // if(isset($request->speci_value)){
             
            //     $ischanged= false;
                
            //      foreach ($request->speci_value as $key => $value)               
            //     {  
            //         if(!is_null($request->speci_value[$key])){
                        
            //             $ischanged= true;
                       
            //         }
            //         if($ischanged){
            //             $ischanged= true;
            //             $products_spec = new ProductSpecs();
        
            //             $products_spec->products_id = $id;
            //             $products_spec->category_sub_id = $request->category_sub;
                       
            //           $products_spec->specify_attribute = $request->speci_value[$key];
            //           $products_spec->specify_value = $request->speci_value[$key];
            //             $products_spec->update();
                      
            //         }                   
            //     }	
                
              }
           // print_r($request->specify_attri);exit();
             if(isset($request->specify_attri)){
                
            //  dd($request->all());
            
                $ischange= false;
              
               foreach ($request->specify_attri as $k => $v)
              // for ($k = 0; $k < $res; $k++) 
                {
                     if(!is_null($request->specify_attri)){
                        $ischange= true;
                        $productsAttri = new productsAttri();
    
                        $productsAttri->products_id = $id;
                        $productsAttri->category_sub_id = $request->category_sub;
                        $productsAttri->spec_attribute = $request->specify_attri[$k];
                        $productsAttri->spec_value = $request->atttibute_value[$k];
                        
                         $productsAttri->save();
                    }
                    if($ischange){
                       // $productsAttri->products_id = $id;
                         $productsAttri = productsAttri::where('products_id',$id)->delete();
                         foreach ($request->specify_attri as $ke => $va)
                          {
                            
                            $productsAttri = new productsAttri();
    
                            $productsAttri->products_id = $id;
                            $productsAttri->category_sub_id = $request->category_sub;
                            $productsAttri->spec_attribute = $request->specify_attri[$ke];
                            $productsAttri->spec_value = $request->atttibute_value[$ke];
                            $productsAttri->flag = 1;
                            $productsAttri->status = 1;
                            $productsAttri->created_by = "1";
                        
                            $productsAttri->save();
                        }
                    }
               }
            }

            $flasher->addSuccess('Product Updated successfully!');
            return redirect()->route('staffproducts.crud.listing');
           
        } catch(\Throwable $th) {
            $flasher->addError('Something Error!');
            return redirect()->route('staffproducts.crud.listing');
        }
        // print_r($category);exit;

        //    print_r($input);exit();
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
            $image = Products::find($id);
           // print_r($image);exit();
            $file = $this->image_path1 . "/" . $image->product_image;
            
            if (file_exists($file)) unlink($file);

            Products::where("id", $id)->delete();

         ProductsDetails::where("products_id", $id)->delete();
         ProductSpecs::where("products_id", $id)->delete();
            $flasher->addsuccess('Product Removed!');
            return redirect()->route('staffproducts.crud.listing');
        } catch(Throwable $th) {
            $flasher->addError('Something Error!');
            return redirect()->route('staffproducts.crud.listing');
        }
		
    }



    public function v_p_destroy($id, FlasherInterface $flasher)
    {
        $Products = vendorProducts::find($id);
        $vendor_id = $Products->user_id;
		try {
            $image = vendorProducts::find($id);
           // print_r($image);exit();
            $file = $this->image_path1 . "/" . $image->product_image;
            
            if (file_exists($file)) unlink($file);

            vendorProducts::where("id", $id)->delete();

        // $productsdetails = new ProductsDetails();
        $productsdetails = vendorProductsDetails::where('products_id',$id)->get();
        $productsdetails_id = $productsdetails[0]['products_id'];
    //    print_r($productsdetails_id);exit();
        
        if($productsdetails_id){
            vendorProductsDetails::where("products_id", $productsdetails_id)->delete();
        }

        $productsspecs = ProductSpecs::where('products_id',$id)->get();
        // print_r($productsspecs);
        $productsspecs_id = $productsspecs[0]['products_id'];
       // print_r($productsspecs_id);exit();
        if($productsspecs_id){
            ProductSpecs::where("products_id", $id)->delete();
        }

            $flasher->addsuccess('Product Removed!');
            return redirect()->route('staffvendor_products.crud.listing', $vendor_id);
        } catch(Throwable $th) {
            $flasher->addError('Something Error!');
            return redirect()->route('staffvendor_products.crud.listing', $vendor_id);
        }
		
    }



    public function listing()
    {
        //return'rgdrf';
        $username = session()->get('username');
        $login_id = session()->get('login_id');
        $staff = \App\Models\Staffcreates::where('employee_id', $login_id)->first();
        $staff_id = $staff ? $staff->id : null;

        $vendor_user_ids = \App\Models\vendor\vendorcreate::where(function($q) use ($username, $staff_id) {
            $q->where('created_by', $username);
            if ($staff_id) {
                $q->orWhere('staff_id', $staff_id);
            }
        })->pluck('user_id')->toArray();

        $products_list = Products::where('flag', 1)
            ->whereIn('login_id', $vendor_user_ids)
            ->get();

        $categorySub = CategorySub::where('status',1)->get();
        $products_details = ProductsDetails::get();
        // $offer = offer::get();
        $offer = offer::where('status',1)->get();

        $productDetailsCount = Products::select(DB::raw('COUNT(products.id) as product_details_cnt'))
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
            ->where('products.flag', 1)
            ->whereIn('products.login_id', $vendor_user_ids)
            ->groupBy('products.id')
            ->get();


            $product_price = Products::leftJoin('products_details', function($join) {
                $join->on('products.id', '=', 'products_details.products_id');
              })
            //   ->whereNull('products_details.products_id')
              ->first();







        $products_list_arr = array();

        foreach ($products_list as $key => $value) {
            $a = json_decode($products_list[$key]);
            
            $b = json_decode($productDetailsCount[$key]);
            
            $arr = (object)array_merge((array)$a, (array)$b);
            
            //  print_r($arr);exit();
            
            
             
            array_push($products_list_arr, $arr);
        }
        // foreach( $categorySub as $k => $v){
        //  $c=json_decode($categorySub[$k]);
        //  $ar = (object)(array($c));
        // }
        // print_r($ar);exit();



        return view("layout.staff.products.product-listing")->with(
            [
                "products_list"=> $products_list_arr,
                "offers" => $offer,
                "categorysub" =>$categorySub,
                "product_price" =>$product_price
            ]
        );
    }


    public function vendorlisting()
    {
       //return'rgdrf';
        $products_list = Products::where('logintype', "Vendor")->where('flag',1)->get();
        
         $categorySub = CategorySub::where('status',1)->get();
         
         $products_details = ProductsDetails::get();
         
        // $offer = offer::get();
        $offer = offer::where('status',1)->get();
		
        $productDetailsCount = Products::select(DB::raw('COUNT(products.id) as vendor_product_details_cnt'))
            ->leftJoin('products_details', 'products.id', '=', 'products_details.products_id')
			->where('products.logintype', "Vendor")
		    ->where('products.flag',1)
            ->groupBy('products.id')
            ->get();


            $product_price = Products::leftJoin('products_details', function($join) {
                $join->on('products.id', '=', 'products_details.products_id');
              })
            //   ->whereNull('products_details.products_id')
              ->first();







        $products_list_arr = array();

        foreach ($products_list as $key => $value) {
            $a = json_decode($products_list[$key]);
            
            $b = json_decode($productDetailsCount[$key]);
            
            $arr = (object)array_merge((array)$a, (array)$b);
            
            //  print_r($arr);exit();
            
            
             
            array_push($products_list_arr, $arr);
        }
        // foreach( $categorySub as $k => $v){
        //  $c=json_decode($categorySub[$k]);
        //  $ar = (object)(array($c));
        // }
        // print_r($ar);exit();

        // dd($products_list_arr);

        return view("layout.staff.products.vendor_product-listing")->with(
            [
                "products_list"=> $products_list_arr,
                "offers" => $offer,
                "categorysub" =>$categorySub,
                "product_price" =>$product_price,
				"vendorid"  => 0
            ]
        );

        
    }

    public function getProductDetails(Request $request)
    {
        $productDetails = ProductsDetails::where("products_id", "=", $request->product_id)->get();
        return response()->json($productDetails);
    }

    public function updateProductDetails(Request $request, FlasherInterface $flasher)
    {

       
        try {
            $productIds = $request->input('prodt_id');
    $quantities = $request->input('quantity');
    $lowStockLimits = $request->input('low_stock_limit');
    $retailPrices = $request->input('retail_price');
    $sellingPrices = $request->input('selling_price');
    $productId = $request->input('product_id');

    // Loop through each product and update
    foreach ($productIds as $index => $id) {
        ProductsDetails::where('id', $id)->update([
            'quantity' => $quantities[$index],
            'retail_price' => $retailPrices[$index],
            'selling_price' => $sellingPrices[$index],
            'low_stock_limit' => $lowStockLimits[$index],
            'updated_at' => now(), // Assuming you want to update the timestamp
        ]);
    }
            $flasher->addSuccess('Product Details Updated successfully!');
            return redirect()->route('staffproducts.crud.listing');
        } 
        catch (\Throwable $th) {
            $flasher->addError('Something Error!!');
            return redirect()->route('staffproducts.crud.listing');
        }
    }
    public function getsubproductdetails(Request $request){

        $spec_ProductSpecs = ProductSpecs::where('category_sub_id', $request->sub_category_id)->get();
        //    // print_r($spec_data);exit();
             return response()->json($spec_ProductSpecs);
    }
    


    public function view($id)
    {

       
        $products = Products::find($id);
        // print_r($productInfo);
        $category = Category::get();
        $category_main_data = CategoryMain::get();
        $CategorySub = CategorySub::get();
        
        $gst = GST::get();
        $attribute = Attribute::get();
        $offer = offer::get();
        $specification = Specification::where('category_sub_id', $id)->get();
        $specifi = Specification::get();
        $productdetails = ProductsDetails::where('products_id', $id)->get();
        
        $productspecs = ProductSpecs::where('products_id', $id)->get();
        $productsAttri = productsAttri::where('products_id', $id)->get();
    
       $cate = Products::join('category', 'category.id', '=', 'products.category')
       ->join('category_main','category_main.id','=','products.category_main')
        ->join('category_sub','category_sub.id','=','products.category_sub')
        ->where('products.id', $id)
       ->get();
     
        return view('layout.staff.products.ViewProduct')
            ->with([
                "product" =>$products,
                "category_main_data" => $category_main_data,
                "category" => $category,
                "categorysub" => $CategorySub,
                "gst" => $gst,
                "offers" => $offer,
                "attribute" => $attribute,
                "specification" => $specification,
                "specifi" => $specifi,
                "productspecs"=> $productspecs,
                "productdetailss"=>$productdetails,
                "cates" =>$cate,
                "productsAttri"=> $productsAttri
            ]);
    }

    public function v_p_view($id, $category_sub)
    {

       
        $products = Products::find($id);
        // print_r($productInfo);
        $category = Category::get();
        $category_main_data = CategoryMain::get();
        $CategorySub = CategorySub::get();
        
        $gst = GST::get();
        $attribute = Attribute::where('category_sub_id', $category_sub)->get();
       // print_r($attribute);exit();
        $offer = offer::get();
        $specification = Specification::where('category_sub_id', $id)->get();
        $specifi = Specification::get();
        $productdetails = ProductsDetails::where('products_id', $id)->get();
        
        $productspecs = ProductSpecs::where('products_id', $id)->get();
        $productsAttri = productsAttri::where('products_id', $id)->get();
        //print_r($productsAttri);exit();
        //print_r($specifi[0]->value);exit();
        // $res['list']= JSON_decode($specifi[0]->value);
        // //print_r($res);exit();
        // foreach ($specifi as $key => $value) {

        //     //echo $key;
        //      //print_r(JSON_decode($value));
        //     // echo $value['id'].','.$value['category_sub_id'].','.$value['name'].','.$value['value'];


        //     //print_r(JSON_decode($value['value']));
        //     $val = JSON_decode($value['value']);
        //     foreach($val as $k =>$v)
        //     {
        //        // echo $k;
        //         echo $v;
        //     }
        //     // exit();
        // }
        // exit();
        // $staff = Staffcreates::where('employee_id',$employee_id)->get();
        //  //print_r($staff[0]['employee_id']);exit();
        //   $employee_id = $staff[0]['employee_id'];
        // //print_r($productdetails);



       $cate = Products::join('category', 'category.id', '=', 'products.category')
       ->join('category_main','category_main.id','=','products.category_main')
        ->join('category_sub','category_sub.id','=','products.category_sub')
        ->where('products.id', $id)
       ->get();
     // dd($products); 
     //  print_r($cate);exit();



    //    $products1 = DB::table('products as pt')->where('pt.id', '=', $id)
	// ->join('products_details as pd', 'pd.products_id', '=', 'pt.product_id')
	// ->join('products_specs as ps', function($join)
	//  {
	// 	 $join->on('pt.id', '=', 'pt.product_id')->where('ps.products_id', '=', 'pt.id');
	//  })
	// ->select('pt.*',)
	// ->get();
    // print_r($products1);


          $productcollection  =  vendorproductcollection::get();


    //    'products.category as category','products.category-main as category-main','products.category-sub as category-sub','products.product_name as product_name','products.tax-id','products.gst_id','products.product_image','products.description','products.weight','products.lenght','products.width','products.height','products.offers','products.collection'
    //    print_r($product);
              		
    //    ->join('zonals', 'zonals.id', '=', 'routes.zonal_id')
    //           		->get(['pincode.id','routes.name as routename', 'zonals.name as zonalname','pincode.name', 'pincode.area','pincode.post_region']);

        return view('layout.staff.products.EditProduct')
            ->with([
                //"vendorid" => $vendor_id,
                "product" =>$products,
                "category_main_data" => $category_main_data,
                "category" => $category,
                "categorysub" => $CategorySub,
                "gst" => $gst,
                "offers" => $offer,
                "attribute" => $attribute,
                "specification" => $specification,
                "specifi" => $specifi,
                "productspecs"=> $productspecs,
                "productdetailss"=>$productdetails,
                "cates" =>$cate,
                "productsAttri"=> $productsAttri,
                "productcollection" => $productcollection 
            ]);
    }

    public function productsdetailsdelete(Request $request, $id)  
    {
        // dd($request->id);
        
        ProductsDetails::find($id)->delete();
        //echo 'test';
        return response()->json('msg:success');
       //return redirect()->back();
    }
    
    /*Export Product report*/
    public function get_Product_data()
    {
        $vendor_id = request('vendor_id');
        return Excel::download(new ProductList($vendor_id), 'productreport.xlsx');
    }
    /*End*/
    
    /* Product bulk Delete */
    public function productbulkdelete(Request $request)
    {

        // dd($request->all());

    //   echo 'test';   
      $sts = $request->sts;

          $ids = $request->ids;
          $id = explode(",",$ids);
         // print_r( $id );
    //   $sts = $request->sts;
    foreach($id as $idr)
    {
        Products::where('id',$idr)->update(['flag'=>$sts,'status'=>$sts]);
        // ProductsDetails::where('id',$id)->update(['status'=>$sts]);
    //   DB::table("ordersproduct")->whereIn('id',$idr)->update(['order_status'=>$sts]);
    }
    
      return response()->json(['success'=>"Products Updated successfully."]);

    }

    /* Active Product */

    /* Product bulk active */
    public function productbulkactive(Request $request)
    {

        // dd($request->all());

    //   echo 'test';   
      $sts = $request->sts;

          $ids = $request->ids;
          $id = explode(",",$ids);
         // print_r( $id );
    //   $sts = $request->sts;
    foreach($id as $idr)
    {
        Products::where('id',$idr)->update(['status'=>$sts]);
        // ProductsDetails::where('id',$id)->update(['status'=>$sts]);
    //   DB::table("ordersproduct")->whereIn('id',$idr)->update(['order_status'=>$sts]);
    }
    
      return response()->json(['success'=>"Products Updated successfully."]);

    }
    /*End*/

    /* Product bulk deactive */
    public function productbulkdeactive(Request $request)
    {

        // dd($request->all());

    //   echo 'test';   
      $sts = $request->sts;

          $ids = $request->ids;
          $id = explode(",",$ids);
         // print_r( $id );
    //   $sts = $request->sts;
    foreach($id as $idr)
    {
        Products::where('id',$idr)->update(['status'=>$sts]);
        // ProductsDetails::where('id',$id)->update(['status'=>$sts]);
    //   DB::table("ordersproduct")->whereIn('id',$idr)->update(['order_status'=>$sts]);
    }
    
      return response()->json(['success'=>"Products Updated successfully."]);

    }
    /*End*/
    
    /*Vendar*/
    /* Product bulk Delete */
    public function vendorproductbulkdelete(Request $request)
    {

        // dd($request->all());

    //   echo 'test';   
      $sts = $request->sts;

          $ids = $request->ids;
          $id = explode(",",$ids);
         // print_r( $id );
    //   $sts = $request->sts;
    foreach($id as $idr)
    {
        Products::where('id',$idr)->update(['flag'=>$sts,'status'=>$sts,'logintype'=>'Vendor']);
        // ProductsDetails::where('id',$id)->update(['status'=>$sts]);
    //   DB::table("ordersproduct")->whereIn('id',$idr)->update(['order_status'=>$sts]);
    }
    
      return response()->json(['success'=>"Products Updated successfully."]);

    }

    /* Active Product */

    /* Product bulk active */
    public function vendorproductbulkactive(Request $request)
    {

        // dd($request->all());

    //   echo 'test';   
      $sts = $request->sts;

          $ids = $request->ids;
          $id = explode(",",$ids);
         // print_r( $id );
    //   $sts = $request->sts;
    foreach($id as $idr)
    {
        Products::where('id',$idr)->update(['status'=>$sts,'logintype'=>'Vendor']);
        // ProductsDetails::where('id',$id)->update(['status'=>$sts]);
    //   DB::table("ordersproduct")->whereIn('id',$idr)->update(['order_status'=>$sts]);
    }
    
      return response()->json(['success'=>"Products Updated successfully."]);

    }
    /*End*/

    /* Product bulk deactive */
    public function vendorproductbulkdeactive(Request $request)
    {

        // dd($request->all());

    //   echo 'test';   
      $sts = $request->sts;

          $ids = $request->ids;
          $id = explode(",",$ids);
         // print_r( $id );
    //   $sts = $request->sts;
    foreach($id as $idr)
    {
        Products::where('id',$idr)->update(['status'=>$sts,'logintype'=>'Vendor']);
        // ProductsDetails::where('id',$id)->update(['status'=>$sts]);
    //   DB::table("ordersproduct")->whereIn('id',$idr)->update(['order_status'=>$sts]);
    }
    
      return response()->json(['success'=>"Products Updated successfully."]);

    }
    /*End*/

    /**
     * Import products from Excel/CSV file
     */
    public function import_products(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240',
        ]);

        try {
            Excel::import(new ImportProduct, $request->file('file')->store('files'));
            flash()->success('Products imported successfully!');
        } catch (\Exception $e) {
            flash()->error('Import failed: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Download sample import template
     */
    public function download_import_template()
    {
        try {
            return Excel::download(new ProductTemplateExport, 'sample_product_upload.xlsx');
        } catch (\Exception $e) {
            return response()->download(public_path('Bulk_Upload1.xlsx'), 'sample_upload.xlsx');
        }
    }
}
