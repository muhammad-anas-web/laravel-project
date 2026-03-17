<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\Service;
use App\Models\SiteInfo;
use App\Services\NotificationService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('notificationservice', function ($app) {
            return new NotificationService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $queries = DB::table('contactus')->count();
        $subscriptions = DB::table('subscribe')->count();
        $quotations = DB::table('r_quotations')->count();
        $basicInfo = SiteInfo::first();
        $recentPosts = Post::limit(3)->get();


        $mservices = Service::all();

        View::share([
            'queriesCount' => $queries,
            'basicInfo' => $basicInfo,
            'mservices' => $mservices,
            'subscriptions' => $subscriptions,
            'quotationCount' => $quotations,
            'recentPosts' => $recentPosts,
        ]);
    }
}
