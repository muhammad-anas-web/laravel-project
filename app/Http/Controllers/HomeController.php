<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Post;
use App\Models\Service;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $service = Service::count();
        $team = Team::count();
        $post = Post::count();
        $portfolio = Portfolio::count();
        $contact = DB::table('contactus')->count();
        $contacts = DB::table('contactus')->get();
        $subs = DB::table('subscribe')->get();
        $quotations = DB::table('r_quotations')
        ->get();

        return view('home', compact('service', 'team', 'post', 'portfolio','contact','contacts','subs','quotations'));
    }
}
