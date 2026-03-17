<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class QuotationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = $request->input('query');

        $data = DB::table('r_quotations')
            ->when($query, function ($queryBuilder, $query) {
                return $queryBuilder->where(function ($subQuery) use ($query) {
                    $subQuery->where('RQID', 'like', '%' . $query . '%')
                        ->orWhere('FirstName', 'like', '%' . $query . '%')
                        ->orWhere('LastName', 'like', '%' . $query . '%')
                        ->orWhere('Email', 'like', '%' . $query . '%')
                        ->orWhere('Company', 'like', '%' . $query . '%')
                        ->orWhere('Message', 'like', '%' . $query . '%')
                        ->orWhere('Website', 'like', '%' . $query . '%');
                });
            })
            ->get();

        return view('quotation.index', compact('data'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate the request data
        $validatedData = $request->validate([
            'FirstName' => 'required|string|max:255',
            'LastName' => 'required|string|max:255',
            'Number' => 'required|string|max:255', // Keep as string to accommodate any formatting
            'Company' => 'required|string|max:255',
            'Website' => 'required|url', // Use 'url' validation for proper URL format
            'Message' => 'nullable|string|max:500', // Adjust max length if needed
            'Email' => 'required|email|max:255',
            'JoinEmailList' => 'required|int',
            'services' => 'required|array', // Validate that 'services' is required and is an array
            'services.*' => 'integer|exists:services,ServiceID', // Each item in the services array must be an integer and exist in the services table
        ]);

        // Insert the main quotation data
        $RQID = DB::table('r_quotations')->insertGetId([
            'FirstName' => $validatedData['FirstName'],
            'LastName' => $validatedData['LastName'],
            'Number' => $validatedData['Number'],
            'Company' => $validatedData['Company'],
            'Website' => $validatedData['Website'],
            'Message' => $validatedData['Message'],
            'Email' => $validatedData['Email'],
            'JoinEmailList' => $validatedData['JoinEmailList'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($validatedData['JoinEmailList'] == 1) {
            DB::table('subscribe')->insert([
                'SubscribeEmail' => $validatedData['Email'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Insert each selected service into the 'r_quotation_services' table
        foreach ($request->services as $serviceID) {
            DB::table('r_quotation_services')->insert([
                'RQID' => $RQID,
                'ServiceID' => $serviceID,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Redirect back with success message
        return redirect()->back()->with('success', 'Quotation received successfully!');
    }



    /**
     * Display the specified resource.
     */

    public function show(string $id)
    {
        // Fetch the quotation
        $quotation = DB::table('r_quotations')
            ->where('RQID', $id)
            ->first();

        // Fetch associated services for the quotation
        $services = DB::table('r_quotation_services')
            ->leftJoin('services', 'r_quotation_services.ServiceID', '=', 'services.ServiceID')
            ->where('r_quotation_services.RQID', $id)
            ->select('services.ServiceID', 'services.ServiceTitle', 'services.Description')
            ->get();


        return view('quotation.show', compact('quotation', 'services'));
    }




    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::table('r_quotations')->where('RQID', $id)->delete();

        return redirect()->route('quotation.index');
    }
}
