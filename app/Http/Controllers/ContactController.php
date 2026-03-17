<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class ContactController extends Controller
{
    public function index(Request $request)
    {
        $searchByEmail = $request->searchbyemail;
        $searchByPhone = $request->searchbyphone;

        $contacts = DB::table('contactus');

        if ($searchByEmail) {
            $contacts = $contacts->where('Name', 'like', '%' . $searchByEmail . '%');
        }

        if ($searchByPhone) {
            $contacts = $contacts->where('Phone', 'like', '%' . $searchByPhone . '%');
        }

        $contacts = $contacts->get();

        return view('contactus.index', compact('contacts'));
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
        $validated = $request->validate(
            [
                'Name' => 'required',
                'Email' => 'required|email',
                'Phone' => 'required',
                'Subject' => 'required',
                'Description' => 'required',
            ]
        );

        DB::table('contactus')->insert([
            'Name' => $request->input('Name'),
            'Email' => $request->input('Email'),
            'Phone' => $request->input('Phone'),
            'Subject' => $request->input('Subject'),
            'Description' => $request->input('Description'),
        ]);

        return redirect()->route('web.contactus')->with('success', 'Message sent successfully , you will be contacted soon..!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = DB::table('contactus')->where('ContactID' , $id)
        ->first();
        return view('contactus.show',compact('data'));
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
        DB::table('contactus')->where('ContactID', $id)->delete();

        return redirect()->route('contactus.index')->with('success', 'Message Deleted Successfully!');
    }

    public function getMessageFromWebsite(Request $request)
    {
        $validated = $request->validate(
            [
                'Name' => 'required',
                'Email' => 'required|email',
                'Phone' => 'required',
                'Subject' => 'required',
                'Description' => 'required',
            ]
        );


        DB::table('contactus')->insert([
            'Name' => $request->input('Name'),
            'Email' => $request->input('Email'),
            'Phone' => $request->input('Phone'),
            'Subject' => $request->input('Subject'),
            'Description' => $request->input('Description'),
        ]);


        return redirect()->back()
            ->with('success', 'Message recieved successfully! I will back to you soon.');
    }



    public function getContacts()
    {
        $contacts = DB::table('contactus')->get();

        return response()->json($contacts);
    }
}
