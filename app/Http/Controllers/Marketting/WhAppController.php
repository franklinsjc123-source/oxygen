<?php

namespace App\Http\Controllers\Marketting;

use App\Models\Marketting\wh_app;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use Flasher\Prime\FlasherInterface;

use Intervention\Image\Facades\Image;
class WhAppController extends Controller
{

    private $main_image_path =  "assets/images/Marketting/Wh_app_template";
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $whapp = wh_app::all();
        return view('layout.admin.marketing.whatsapp')
        ->with([
            'whapp' => $whapp
        ]);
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
    public function store(Request $request, FlasherInterface $flasher)
    {
        $main_image_path = "assets/images/Marketting/Wh_app_template";   

        try {

            $wh = new wh_app();

           // if($request->file('image'))
       // {   
            $file = $request->file('image');
            $image = time().'.'.$file->getClientOriginalExtension();
            //$image = $file->getClientOriginalExtension();
            
            $img = Image::make($file->getRealPath());
            
            $img->resize(1920, 1920, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })->save($main_image_path.'/'.$image, 90);
           
            
            
            //$wh->image =  $image;
        // }
        // else
        // {
        //     $wh->image ="-";
        // }

            $wh->admin_id    =     session()->get('login_id') ?? 1;
            $wh->title       =     $request->title ?? '-';
            $wh->sub_title   =     $request->sub_title ?? '-';
            $wh->line1       =     $request->line1 ?? '-';
            $wh->line2       =     $request->line2 ?? '-';
            $wh->ph_no       =     $request->ph_no ?? '-';
            $wh->image       =     $image;
            $wh->status      =     $request->status ?? 1;


            $wh->save();

            $flasher->addSuccess('Template Information has been saved successfully!');
            return redirect()->route('whatsapp.index');
        } catch (\Throwable $th) {
            //$flasher->addError('Something Error!!');
            $flasher->addError('Something Error!! =>' . $th);
            return redirect()->route('whatsapp.index');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Marketting\wh_app  $wh_app
     * @return \Illuminate\Http\Response
     */
    public function show(wh_app $wh_app)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Marketting\wh_app  $wh_app
     * @return \Illuminate\Http\Response
     */
    public function edit(wh_app $wh_app, $id)
    {
        $wh = wh_app::find($id);

        if ($wh) {
            $dir = public_path($this->main_image_path);
            $studioFile = $dir . '/studio_' . $wh->id . '.json';
            $studioConfig = file_exists($studioFile) ? json_decode(file_get_contents($studioFile), true) : null;
            $rawMatches = glob($dir . '/raw_' . $wh->id . '.*');
            $rawImage = !empty($rawMatches) ? basename($rawMatches[0]) : null;

            return response()->json([
                'status' => 200,
                'whapp' => $wh,
                'studio_config' => $studioConfig,
                'raw_image' => $rawImage,
            ]);
        } else {
            return response()->json([
                'status' => 404,
                'message' => 'oxygen not found',
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Marketting\wh_app  $wh_app
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, wh_app $wh_app, FlasherInterface $flasher)
    {
        $main_image_path = "assets/images/Marketting/Wh_app_template";   

        try {

            $whid = $request->edit_id;

            $wh = wh_app::find($whid);

            if($request->file('editimage'))
            {   
                $file = $request->file('editimage');
                $image = time().'.'.$file->getClientOriginalExtension();
                //$image = $file->getClientOriginalExtension();
                
                $img = Image::make($file->getRealPath());
                
                $img->resize(1920, 1920, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })->save($main_image_path.'/'.$image, 90);
                $wh->image =  $image;
    
                $dltimage = wh_app::find($whid);
                // print_r($image);exit();
                 $dltfile = $this->main_image_path . "/" . $dltimage->image;             
                 if (file_exists($dltfile)) unlink($dltfile);
    
            }
            else
            {
                $wh->image = $request->oldimage;
            }

            $wh->admin_id    =     session()->get('login_id') ?? 1;
            $wh->title       =     $request->edittitle ?? ($wh->title ?? '-');
            $wh->sub_title   =     $request->editsub_title ?? ($wh->sub_title ?? '-');
            $wh->line1       =     $request->editline1 ?? ($wh->line1 ?? '-');
            $wh->line2       =     $request->editline2 ?? ($wh->line2 ?? '-');
            $wh->ph_no       =     $request->editph_no ?? ($wh->ph_no ?? '-');
            // $wh->image       =      $image    ;
            $wh->status      =     $request->editstatus ?? ($wh->status ?? 1);


            $wh->save();

            $flasher->addSuccess('Template Information has been Updated successfully!');
            return redirect()->route('whatsapp.index');
        } catch (\Throwable $th) {
            //$flasher->addError('Something Error!!');
            $flasher->addError('Something Error!! =>' . $th);
            return redirect()->route('whatsapp.index');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Marketting\wh_app  $wh_app
     * @return \Illuminate\Http\Response
     */
    public function destroy(wh_app $wh_app, $id, FlasherInterface $flasher)
    {
        try {
            $image = wh_app::find($id);
            if ($image) {
                $dir = public_path($this->main_image_path);
                if (!empty($image->image)) {
                    $file = $dir . "/" . $image->image;
                    if (file_exists($file)) @unlink($file);
                    \App\Models\vendor\Marketting\wh_app::where('image', $image->image)->delete();
                }
                foreach (glob($dir . '/raw_' . $image->id . '.*') as $rawFile) {
                    if (file_exists($rawFile)) @unlink($rawFile);
                }
                $studioFile = $dir . '/studio_' . $image->id . '.json';
                if (file_exists($studioFile)) @unlink($studioFile);

                $image->delete();
            }

            $flasher->addsuccess('Template Removed!');
            return redirect()->route('whatsapp.index');
        } catch(\Throwable $th) {
            $flasher->addError('Something Error!');
            return redirect()->route('whatsapp.index');
        }
    }
    public function changestatus(Request $request)
    {
        $wh = wh_app::find($request->id);
        $wh->status = $request->status;
        $wh->save();

        return response()->json(['success' => 'Status changed successfully.']);
    }

    public function savePoster(Request $request)
    {
        try {
            $wh = wh_app::find($request->id);
            if (!$wh) {
                return response()->json(['success' => false, 'message' => 'Template not found.'], 404);
            }

            $posterData = $request->input('poster_data');
            if (empty($posterData) || strpos($posterData, 'base64,') === false) {
                return response()->json(['success' => false, 'message' => 'Invalid poster image data.'], 422);
            }

            $parts = explode('base64,', $posterData, 2);
            $binary = base64_decode($parts[1]);
            if ($binary === false) {
                return response()->json(['success' => false, 'message' => 'Failed to decode poster image.'], 422);
            }

            $dir = public_path($this->main_image_path);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $oldImage = $wh->image;

            // Preserve original clean template image on first Poster Studio save so text can be re-edited cleanly
            $rawMatches = glob($dir . '/raw_' . $wh->id . '.*');
            if (empty($rawMatches) && !empty($oldImage) && file_exists($dir . '/' . $oldImage)) {
                $ext = pathinfo($oldImage, PATHINFO_EXTENSION) ?: 'png';
                @copy($dir . '/' . $oldImage, $dir . '/raw_' . $wh->id . '.' . $ext);
            }

            $filename = time() . '_' . $wh->id . '_poster.png';
            file_put_contents($dir . '/' . $filename, $binary);

            if ($request->filled('studio_config')) {
                file_put_contents($dir . '/studio_' . $wh->id . '.json', $request->input('studio_config'));
            }

            $wh->admin_id = session()->get('login_id') ?? 1;
            $wh->image    = $filename;
            if ($request->filled('title')) {
                $wh->title = $request->input('title');
            }
            if ($request->has('line1')) {
                $wh->line1 = $request->input('line1') ?: '-';
            }
            if ($request->has('line2')) {
                $wh->line2 = $request->input('line2') ?: '-';
            }
            if ($request->has('ph_no')) {
                $wh->ph_no = $request->input('ph_no') ?: '-';
            }
            $wh->status = 1;
            $wh->save();

            // Update existing vendor template copies referencing the old image so all vendors see the updated poster & values
            if (!empty($oldImage) && $oldImage !== $filename) {
                \App\Models\vendor\Marketting\wh_app::where('image', $oldImage)->update([
                    'image' => $filename,
                    'title' => $wh->title,
                    'line1' => $wh->line1,
                    'line2' => $wh->line2,
                    'ph_no' => $wh->ph_no,
                ]);
                $oldFile = $dir . '/' . $oldImage;
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Poster saved and shared with all vendors successfully!',
                'image'   => asset($this->main_image_path . '/' . $filename),
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save poster: ' . $th->getMessage(),
            ], 500);
        }
    }
}
