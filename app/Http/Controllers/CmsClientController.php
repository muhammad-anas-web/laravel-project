<?php

namespace App\Http\Controllers;

use App\Models\CmsClient;

use Illuminate\Http\Request;

class CmsClientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $client = CmsClient::all();
        return view('cms.client.index', compact('client'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('cms.client.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'Name' => 'required|string|max:255',
            'Email' => 'required|email|unique:cms_clients,Email',
            'Phone' => 'required|string|max:15',
            'Address' => 'nullable|string|max:500',
            'CompanyName' => 'nullable|string|max:255',
        ]);

        CmsClient::create($request->all());

        return redirect()->route('client.index')->with('success', 'Client created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $client = CmsClient::findOrFail($id);
        return view('cms.client.edit', compact('client'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'Name' => 'required|string|max:255',
            'Email' => 'required|email|unique:cms_clients,Email,' . $id . ',ClientID',
            'Phone' => 'required|string|max:15',
            'Address' => 'nullable|string|max:500',
            'CompanyName' => 'nullable|string|max:255',
        ]);

        $client = CmsClient::findOrFail($id);
        $client->update($request->all());

        return redirect()->route('client.index')->with('success', 'Client updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $client = CmsClient::findOrFail($id);
        $client->delete();

        return redirect()->route('client.index')->with('success', 'Client deleted successfully.');
    }
}
