<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class SubscribeController extends Controller
{
    public function index(Request $request)
{
    $query = $request->input('query');

    $sub = DB::table('subscribe')
        ->when($query, function ($queryBuilder, $query) {
            return $queryBuilder->where(function ($subQuery) use ($query) {
                $subQuery->where('SubscribeEmail', 'like', '%' . $query . '%')
                         ->orWhere('SubscribeID', 'like', '%' . $query . '%');
            });
        })
        ->get();

    return view('subscribe.index', compact('sub'));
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
        // Validate the email
        $request->validate([
            'SubscribeEmail' => 'required|email',
        ]);

        DB::table('subscribe')->insert([
            'SubscribeEmail' => $request->SubscribeEmail,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('subsuccess', 'Thank you for subscribing!');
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
        DB::table('subscribe')->where('SubscribeID',$id)->delete();

        return redirect()->route('subscribe.index');
    }
}
