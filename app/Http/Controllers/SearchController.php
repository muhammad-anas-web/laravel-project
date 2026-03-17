<?php

// app/Http/Controllers/SearchController.php
namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Post;
use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\Team;

// Import other models as needed

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->input('query');

        $services = Service::where('ServiceTitle', 'LIKE', "%{$query}%")
            ->orWhere('Description', 'LIKE', "%{$query}%")
            ->get();

        $portfolio = Portfolio::where('Title', 'LIKE', "%{$query}%")
            ->orWhere('Description', 'LIKE', "%{$query}%")
            ->get();

        $blog = Post::where('PostTitle', 'LIKE', "%{$query}%")
            ->orWhere('Description', 'LIKE', "%{$query}%")
            ->get();


        $results = collect();

        foreach ($services as $service) {
            $results->push([
                'title' => $service->ServiceTitle,
                'description' => $service->Description,
                'url' => route('service.show', $service->ServiceID)
            ]);
        }

        foreach ($portfolio as $item) {
            $results->push([
                'title' => $item->Title,
                'description' => $item->Description,
                'url' => route('web.portfoliodetail', $item->PortfolioID)
            ]);
        }

        foreach ($blog as $item) {
            $results->push([
                'title' => $item->PostTitle,
                'description' => $item->Description,
                'url' => route('web.blogdetail', $item->PostID)
            ]);
        }

        $results = $results->shuffle();


        return view('website.search', compact('results'));
    }
}
