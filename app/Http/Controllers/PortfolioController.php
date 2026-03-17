<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $searchByName = $request->searchbyname;
        $searchByTitle = $request->searchbytitle;


        $portfolios = Portfolio::query();

        if ($searchByName) {
            $portfolios = $portfolios->where('ClientName', 'like', '%' . $searchByName . '%');
        }

        if ($searchByTitle) {
            $portfolios = $portfolios->where('Title', 'like', '%' . $searchByTitle . '%');
        }

        $portfolios = $portfolios->get();

        return view('portfolio.index', compact('portfolios'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data = DB::table('portfolio_categories')->get();
        return view('portfolio.create',compact('data'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ClientName' => 'required',
            'Title' => 'required',
            'Date' => 'required',
            'WebLink' => 'required',
            'Image' => 'required',
        ]);

        if (!empty($request->Image)) {
            $ImageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/portfolios/'), $ImageName);
        } else {
            $ImageName = 'Null';
        }


        $data = [
            'ClientName' => $request->ClientName,
            'Title' => $request->Title,
            'Date' => $request->Date,
            'WebLink' => $request->WebLink,
            'Description' => $request->input('content'),
            'Image' => $ImageName,
        ];

        DB::table('portfolio')->insert($data);

        return redirect()->route('portfolio.index')
            ->with('success', 'Portfolio Added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Portfolio $portfolio)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $portfolio = Portfolio::find($id);

        return view('portfolio.edit', compact('portfolio'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate(
            [
                'ClientName' => 'required',
                'Title' => 'required',
                'Date' => 'required',
                'WebLink' => 'required',
            ]
        );

        $portfolio = DB::table('portfolio')->where('PortfolioID', $id)->first();

        if (!empty($request->Image)) {
            $ImageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/portfolios/'), $ImageName);
        } else {
            $ImageName = $portfolio->Image;
        }

        DB::table('portfolio')
            ->where('PortfolioID', $id)
            ->update([
                'ClientName' => $request->input('ClientName'),
                'Title' => $request->input('Title'),
                'Date' => $request->input('Date'),
                'WebLink' => $request->input('WebLink'),
                'Description' => $request->input('content'),
                'Image' => $ImageName,
            ]);


        return redirect()->route('portfolio.index')
            ->with('success', 'Portfolio data updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::table('portfolio')->where('PortfolioID', $id)->delete();

        return redirect()->route('portfolio.index')->with('success', 'Portfolio deleted successfully.');
    }

    public function getPortfolios(Request $request)
    {
        $portfolios = DB::table('portfolio')->get();

        return response()->json($portfolios);
    }
    public function insertPortfolio(Request $request)
    {
        try {
            $validated = $request->validate([
                'Title' => 'required',
                'Description' => 'required',
            ]);

            $data = $request->all();

            DB::table('portfolio')->insert($data);

            return response()->json(['message' => 'Data inserted successfully'], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to insert data'], 500);
        }
    }
}
