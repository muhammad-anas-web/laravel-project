<?php

namespace App\Http\Controllers;

use App\Models\CompanyHistory;
use App\Models\Download;
use App\Models\Portfolio;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use App\Models\Team;
use App\Models\Training;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    public function index()
    {
        $teamMembers = Team::all();
        $reviews = DB::table('reviews')
            ->get();

        $blogs = DB::table('blogs')
            ->leftJoin('users', 'users.id', '=', 'blogs.userID')
            ->get();

        $services = Service::limit(3)->get();
        $portfolio = Portfolio::all();


        return view('website.index', compact('teamMembers', 'reviews', 'blogs', 'services', 'portfolio'));
    }

    public function aboutPage()
    {
        $teams = Team::all();
        $histories = CompanyHistory::all();
        $reviews = DB::table('reviews')
        ->get();

        return view('website.about', compact('histories','teams','reviews'));
    }

    public function contactPage()
    {
        return view('website.contact');
    }

    public function servicesPage()
    {
        $reviews = DB::table('reviews')
            ->get();
        $services = Service::all();


        return view('website.services', compact('reviews', 'services'));
    }

    public function portfolioPage()
    {

        $portfolios = Portfolio::all();


        return view('website.portfolio', compact('portfolios'));
    }

    public function servicesDetailPage($id)
    {

        $service = Service::find($id);
        $services = Service::all();

        return view('website.servicedetail', compact('service','services'));
    }

    public function portfolioDetailPage($id)
    {

        $portfolio = Portfolio::find($id);

        return view('website.portfoliodetail', compact('portfolio'));
    }

    public function blogPage()
    {
        $blogs = DB::table('blogs')
            ->leftJoin('users', 'users.id', '=', 'blogs.userID')
            ->get();
        return view('website.blog', compact('blogs'));
    }

    public function blogDetailPage($id)
    {
        $blog = DB::table('blogs')
            ->leftJoin('users', 'users.id', '=', 'blogs.userID')
            ->where('PostID', $id)->first();

        $services = Service::where('ParentID', 0)->get();

        foreach ($services as $service) {
            $service['count'] = Service::where('ParentID', $service->ServiceID)->count();
        }

        $latestPosts = DB::table('blogs')
            ->leftJoin('users', 'users.id', '=', 'blogs.userID')
            ->orderBy('blogs.created_at', 'desc')
            ->limit(4)
            ->get();


        return view('website.blogdetail', compact('blog', 'services', 'latestPosts'));
    }

    public function faqsPage()
    {

        return view('website.faqs');
    }

    public function demoPage()
    {

        return view('website.demo');
    }
}
