<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($id, Request $request)
    {
        $searchByTitle = $request->searchbytitle;
        $searchByDesc = $request->searchbydescription;

        $data = DB::table('services');

        if ($searchByTitle) {
            $data = $data->where('ServiceTitle', 'like', '%' . $searchByTitle . '%');
        }

        if ($searchByDesc) {
            $data = $data->where('Description', 'like', '%' . $searchByDesc . '%');
        }

        $data = $data->where('ParentID', $id)->get();

        return view('service.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($id)
    {
        $service = Service::where('ServiceID', $id)->first();

        return view('service.create', compact('service'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'ServiceTitle' => 'required|string|max:255',
            'Description' => 'nullable|string|max:10000',
            'ParentID' => 'required|int',
            'Image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'QuestionTitle' => 'array|required',
            'Answer' => 'array|required',
        ]);

        if ($request->hasFile('Image')) {
            $imageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/service'), $imageName);
            $validatedData['Image'] = $imageName;
        } else {
            $validatedData['Image'] = null;
        }

        if ($request->hasFile('Broucher')) {
            $Broucherfile = time() . '.' . $request->Broucher->extension();
            $request->Broucher->move(public_path('file/service'), $Broucherfile);
            $validatedData['Broucher'] = $Broucherfile;
        } else {
            $validatedData['Broucher'] = null;
        }

        $serviceID = DB::table('services')->insertGetId([
            'ServiceTitle' => $validatedData['ServiceTitle'],
            'Description' => $request->input('content'),
            'ParentID' => $validatedData['ParentID'],
            'Image' => $validatedData['Image'],
            'Broucher' => $validatedData['Broucher'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($request->QuestionTitle as $key => $title) {
            $questionData = [
                'ServiceID' => $serviceID,
                'QuestionTitle' => $title,
                'Answer' => $request->Answer[$key],
                'created_at' => now(),
                'updated_at' => now(),
            ];
            DB::table('services_questions')->insert($questionData);
        }

        return redirect()->route('service.index', $request->ParentID)->with('success', 'Service added successfully!');
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = Service::where('ParentID', $id)->get();

        return view('service.show', compact('data', 'id'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id, $parentid)
    {
        $data = Service::find($id);
        $parentservice = Service::find($parentid);

        return view('service.edit', compact('data', 'parentservice'));
    }


    public function update(Request $request, $id)
    {

        $validatedData = $request->validate([
            'ServiceTitle' => 'required|string|max:255',
            'Description' => 'nullable|string|max:10000',
            'ParentID' => 'required|int',
            'Image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);


        $service = DB::table('services')->where('ServiceID', $id)->first();

        if (!$service) {
            return redirect()->route('service.index')->with('error', 'Service not found.');
        }


        $imageName = $service->Image;
        if ($request->hasFile('Image')) {
            if ($service->Image && file_exists(public_path('images/service/' . $service->Image))) {
                unlink(public_path('images/service/' . $service->Image));
            }

            $imageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/service'), $imageName);
        }


        $broucherName = $service->Broucher;
        if ($request->hasFile('Broucher')) {
            if ($service->Broucher && file_exists(public_path('file/service/' . $service->Broucher))) {
                unlink(public_path('file/service/' . $service->Broucher));
            }

            $broucherName = time() . '.' . $request->Broucher->extension();
            $request->Broucher->move(public_path('file/service'), $broucherName);
        }

        DB::table('services')->where('ServiceID', $id)->update([
            'ServiceTitle' => $validatedData['ServiceTitle'],
            'Description' => $request->input('content'),
            'ParentID' => $validatedData['ParentID'],
            'Image' => $imageName,
            'Broucher' => $broucherName,
            'updated_at' => now(),
        ]);

        return redirect()->route('service.index', $request->ParentID)->with('success', 'Service updated successfully!');
    }


    public function destroy($id, $parentid)
    {
        DB::table('services')->where('ServiceID', $id)->delete();

        // return redirect()->route('service.index', $id)->with('success', 'Service deleted successfully!');
        return redirect()->back()->with('success', 'Service deleted successfully!');
    }
}
