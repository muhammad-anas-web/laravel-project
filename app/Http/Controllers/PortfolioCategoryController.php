<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PortfolioCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = DB::table('portfolio_categories')->get();
        return view('portfoliocategory.index', compact('data'));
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
        $validated = $request->validate([
            'CategoryTitle' => 'required',
        ]);


        $data = [
            'CategoryTitle' => $request->CategoryTitle,
        ];

        DB::table('portfolio_categories')->insert($data);

        return redirect()->route('portfolio.create')
            ->with('success', 'Category Added successfully.');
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
        DB::table('portfolio_categories')->where('CategoryID', $id)->delete();

        return redirect()->route('portfoliocategory.index')->with('success', 'Category deleted successfully.');
    }
}
