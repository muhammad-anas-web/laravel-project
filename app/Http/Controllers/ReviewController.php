<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $searchByName = $request->searchbyname;
        $searchByStar = $request->searchbystars;

        $reviews = DB::table('reviews');

        if ($searchByName) {
            $reviews = $reviews->where('ClientName', 'like', '%' . $searchByName . '%');
        }

        if ($searchByStar) {
            $reviews = $reviews->where('Stars', 'like', '%' . $searchByStar . '%');
        }

        $reviews = $reviews->get();



        return view('reviews.index',compact('reviews'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('reviews.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ClientName' => 'required',
            'Designation' => 'required',
            'Review' => 'required',
            'Stars' => 'required|numeric',
        ]);

        if (!empty($request->Image)) {
            $ImageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/reviews/'), $ImageName);
        } else {
            $ImageName = 'Null';
        }


        $data = [
            'ClientName' => $request->ClientName,
            'Designation' => $request->Designation,
            'Review' => $request->Review,
            'Stars' => $request->Stars,
            'Image' => $ImageName,
        ];

        DB::table('reviews')->insert($data);

        return redirect()->route('review.index')
            ->with('success', 'Review Added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show( $review)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $review = DB::table('reviews')->where('ReviewID',$id)->first();

        return view('reviews.edit',compact('review'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'ClientName' => 'required',
            'Designation' => 'required',
            'Review' => 'required',
            'Stars' => 'required',
        ]);

        $review = DB::table('reviews')->where('ReviewID', $id)->first();

        if (!empty($request->Image)) {
            $ImageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/reviews/'), $ImageName);
        } else {
            $ImageName = $review->Image;
        }

        DB::table('reviews')
            ->where('ReviewID', $id)
            ->update([
                'ClientName' => $request->input('ClientName'),
                'Designation' => $request->input('Designation'),
                'Review' => $request->input('Review'),
                'Stars' => $request->input('Stars'),
                'Image' => $ImageName,
            ]);


        return redirect()->route('review.index')
            ->with('success', 'Review data updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::table('reviews')->where('ReviewID',$id)->delete();

        return redirect()->route('review.index');
    }
}
