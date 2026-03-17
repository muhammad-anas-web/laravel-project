<?php

// app/Http/Controllers/AdminController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

// Import Models
use App\Models\Service;
use App\Models\Team;
use App\Models\Blog;
use App\Models\Review;
use App\Models\Portfolio;
use App\Models\Subscription;
use App\Models\Quotation;
use App\Models\Query;
use App\Models\CmsClient;
use App\Models\CmsProject;
use App\Models\CmsInvoice;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    /**
     * Authentication: Login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Invalid Credentials'], 401);
        }

        $user = Auth::user();
        $token = $user->createToken('admin-token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'Bearer',
        ], 200);
    }

    /**
     * Authentication: Logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully'], 200);
    }

    /**
     * Statistics: Get comprehensive statistics for all tables
     */
    public function getStatistics()
    {
        // General Counts
        $stats = [
            'total_services'       => Service::count(),
            'total_team_members'   => Team::count(),
            'total_blogs'          => Post::count(),
            'total_reviews'        => Review::count(),
            'total_portfolios'     => Portfolio::count(),
            'total_subscriptions'  => DB::table('subscribe')->count(),
            'total_quotations'     => DB::table('r_quotations')->count(),
            'total_queries'        => DB::table('contactus')->count(),
            'total_clients'        => CmsClient::count(),
            'total_projects'       => CmsProject::count(),
            'total_invoices'       => CmsInvoice::count(),
            'total_users'          => \App\Models\User::count(), // Assuming User model exists
        ];

        // Additional Statistics
        $invoiceStatuses = CmsInvoice::select('Status', DB::raw('count(*) as total'))
            ->groupBy('Status')
            ->get();

        // $revenue = CmsInvoice::where('Status', 'Paid')->sum('TotalPrice'); // Assuming 'TotalPrice' exists
        $revenue = 1000000; // Assuming 'TotalPrice' exists

        return response()->json([
            'general'   => $stats,
            'invoices'  => [
                'statuses' => $invoiceStatuses,
                'revenue'  => $revenue,
            ],
        ], 200);
    }

    /**
     * Services: List all services
     */
    public function getServices()
    {
        $services = Service::all();
        return response()->json($services, 200);
    }

    /**
     * Services: Get a single service by ID
     */
    public function getService($id)
    {
        $service = Service::find($id);
        if (!$service) {
            return response()->json(['message' => 'Service not found'], 404);
        }
        return response()->json($service, 200);
    }

    /**
     * Services: Create a new service
     */
    public function createService(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ServiceTitle' => 'required|string|max:255',
            'Description'  => 'required|string',
            'ParentID'     => 'nullable|integer|exists:services,ServiceID',
            'Broucher'     => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'Image'        => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle file uploads
        if ($request->hasFile('Broucher')) {
            $broucherPath = $request->file('Broucher')->store('brouchers', 'public');
        }

        if ($request->hasFile('Image')) {
            $imagePath = $request->file('Image')->store('service_images', 'public');
        }

        $service = Service::create([
            'ServiceTitle' => $request->ServiceTitle,
            'Description'  => $request->Description,
            'ParentID'     => $request->ParentID,
            'Broucher'     => $request->hasFile('Broucher') ? $broucherPath : null,
            'Image'        => $request->hasFile('Image') ? $imagePath : null,
        ]);

        return response()->json($service, 201);
    }

    /**
     * Services: Update an existing service
     */
    public function updateService(Request $request, $id)
    {
        $service = Service::find($id);
        if (!$service) {
            return response()->json(['message' => 'Service not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'ServiceTitle' => 'sometimes|required|string|max:255',
            'Description'  => 'sometimes|required|string',
            'ParentID'     => 'nullable|integer|exists:services,ServiceID',
            'Broucher'     => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'Image'        => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle file uploads
        if ($request->hasFile('Broucher')) {
            // Delete old broucher if exists
            if ($service->Broucher) {
                Storage::disk('public')->delete($service->Broucher);
            }
            $broucherPath = $request->file('Broucher')->store('brouchers', 'public');
            $service->Broucher = $broucherPath;
        }

        if ($request->hasFile('Image')) {
            // Delete old image if exists
            if ($service->Image) {
                Storage::disk('public')->delete($service->Image);
            }
            $imagePath = $request->file('Image')->store('service_images', 'public');
            $service->Image = $imagePath;
        }

        // Update other fields
        if ($request->has('ServiceTitle')) {
            $service->ServiceTitle = $request->ServiceTitle;
        }
        if ($request->has('Description')) {
            $service->Description = $request->Description;
        }
        if ($request->has('ParentID')) {
            $service->ParentID = $request->ParentID;
        }

        $service->save();

        return response()->json($service, 200);
    }

    /**
     * Services: Delete a service
     */
    public function deleteService($id)
    {
        $service = Service::find($id);
        if (!$service) {
            return response()->json(['message' => 'Service not found'], 404);
        }

        // Delete associated files
        if ($service->Broucher) {
            Storage::disk('public')->delete($service->Broucher);
        }
        if ($service->Image) {
            Storage::disk('public')->delete($service->Image);
        }

        $service->delete();

        return response()->json(['message' => 'Service deleted successfully'], 200);
    }

    /**
     * Team: List all team members
     */
    public function getTeam()
    {
        $team = Team::all();
        return response()->json($team, 200);
    }

    /**
     * Team: Get a single team member by ID
     */
    public function getTeamMember($id)
    {
        $member = Team::find($id);
        if (!$member) {
            return response()->json(['message' => 'Team member not found'], 404);
        }
        return response()->json($member, 200);
    }

    /**
     * Team: Create a new team member
     */
    public function createTeamMember(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'FullName'        => 'required|string|max:255',
            'Designation'     => 'required|string|max:255',
            'Image'           => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'Facebook_link'   => 'nullable|url',
            'X_link'          => 'nullable|url',
            'Linkedin_link'   => 'nullable|url',
            'Instagram_link'  => 'nullable|url',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            $imagePath = $request->file('Image')->store('team_images', 'public');
        }

        $member = Team::create([
            'FullName'        => $request->FullName,
            'Designation'     => $request->Designation,
            'Image'           => $request->hasFile('Image') ? $imagePath : null,
            'Facebook_link'   => $request->Facebook_link,
            'X_link'          => $request->X_link,
            'Linkedin_link'   => $request->Linkedin_link,
            'Instagram_link'  => $request->Instagram_link,
        ]);

        return response()->json($member, 201);
    }

    /**
     * Team: Update an existing team member
     */
    public function updateTeamMember(Request $request, $id)
    {
        $member = Team::find($id);
        if (!$member) {
            return response()->json(['message' => 'Team member not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'FullName'        => 'sometimes|required|string|max:255',
            'Designation'     => 'sometimes|required|string|max:255',
            'Image'           => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'Facebook_link'   => 'nullable|url',
            'X_link'          => 'nullable|url',
            'Linkedin_link'   => 'nullable|url',
            'Instagram_link'  => 'nullable|url',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            // Delete old image if exists
            if ($member->Image) {
                Storage::disk('public')->delete($member->Image);
            }
            $imagePath = $request->file('Image')->store('team_images', 'public');
            $member->Image = $imagePath;
        }

        // Update other fields
        if ($request->has('FullName')) {
            $member->FullName = $request->FullName;
        }
        if ($request->has('Designation')) {
            $member->Designation = $request->Designation;
        }
        if ($request->has('Facebook_link')) {
            $member->Facebook_link = $request->Facebook_link;
        }
        if ($request->has('X_link')) {
            $member->X_link = $request->X_link;
        }
        if ($request->has('Linkedin_link')) {
            $member->Linkedin_link = $request->Linkedin_link;
        }
        if ($request->has('Instagram_link')) {
            $member->Instagram_link = $request->Instagram_link;
        }

        $member->save();

        return response()->json($member, 200);
    }

    /**
     * Team: Delete a team member
     */
    public function deleteTeamMember($id)
    {
        $member = Team::find($id);
        if (!$member) {
            return response()->json(['message' => 'Team member not found'], 404);
        }

        // Delete image if exists
        if ($member->Image) {
            Storage::disk('public')->delete($member->Image);
        }

        $member->delete();

        return response()->json(['message' => 'Team member deleted successfully'], 200);
    }

    /**
     * Blogs: List all blogs
     */
    public function getBlogs()
    {
        $blogs = Post::all();
        return response()->json($blogs, 200);
    }

    /**
     * Blogs: Get a single blog by ID
     */
    public function getBlog($id)
    {
        $blog = Post::find($id);
        if (!$blog) {
            return response()->json(['message' => 'Blog not found'], 404);
        }
        return response()->json($blog, 200);
    }

    /**
     * Blogs: Create a new blog post
     */
    public function createBlog(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'PostTitle'    => 'required|string|max:1000',
            'Description'  => 'required|string|max:12000',
            'Date'         => 'required|date',
            'Image'        => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'UserID'       => 'required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            $imagePath = $request->file('Image')->store('blog_images', 'public');
        }

        $blog = Post::create([
            'PostTitle'   => $request->PostTitle,
            'Description' => $request->Description,
            'Date'        => $request->Date,
            'Image'       => $request->hasFile('Image') ? $imagePath : null,
            'UserID'      => $request->UserID,
        ]);

        return response()->json($blog, 201);
    }

    /**
     * Blogs: Update an existing blog post
     */
    public function updateBlog(Request $request, $id)
    {
        $blog = Post::find($id);
        if (!$blog) {
            return response()->json(['message' => 'Blog not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'PostTitle'    => 'sometimes|required|string|max:1000',
            'Description'  => 'sometimes|required|string|max:12000',
            'Date'         => 'sometimes|required|date',
            'Image'        => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'UserID'       => 'sometimes|required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            // Delete old image if exists
            if ($blog->Image) {
                Storage::disk('public')->delete($blog->Image);
            }
            $imagePath = $request->file('Image')->store('blog_images', 'public');
            $blog->Image = $imagePath;
        }

        // Update other fields
        if ($request->has('PostTitle')) {
            $blog->PostTitle = $request->PostTitle;
        }
        if ($request->has('Description')) {
            $blog->Description = $request->Description;
        }
        if ($request->has('Date')) {
            $blog->Date = $request->Date;
        }
        if ($request->has('UserID')) {
            $blog->UserID = $request->UserID;
        }

        $blog->save();

        return response()->json($blog, 200);
    }

    /**
     * Blogs: Delete a blog post
     */
    public function deleteBlog($id)
    {
        $blog = Post::find($id);
        if (!$blog) {
            return response()->json(['message' => 'Blog not found'], 404);
        }

        // Delete image if exists
        if ($blog->Image) {
            Storage::disk('public')->delete($blog->Image);
        }

        $blog->delete();

        return response()->json(['message' => 'Blog deleted successfully'], 200);
    }

    /**
     * Reviews: List all reviews
     */
    public function getReviews()
    {
        $reviews = Review::all();
        return response()->json($reviews, 200);
    }

    /**
     * Reviews: Get a single review by ID
     */
    public function getReview($id)
    {
        $review = Review::find($id);
        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }
        return response()->json($review, 200);
    }

    /**
     * Reviews: Create a new review
     */
    public function createReview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ClientName'  => 'required|string|max:255',
            'Designation' => 'required|string|max:255',
            'Review'      => 'required|string|max:255',
            'Stars'       => 'required|integer|min:1|max:5',
            'Image'       => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            $imagePath = $request->file('Image')->store('review_images', 'public');
        }

        $review = Review::create([
            'ClientName'  => $request->ClientName,
            'Designation' => $request->Designation,
            'Review'      => $request->Review,
            'Stars'       => $request->Stars,
            'Image'       => $request->hasFile('Image') ? $imagePath : null,
        ]);

        return response()->json($review, 201);
    }

    /**
     * Reviews: Update an existing review
     */
    public function updateReview(Request $request, $id)
    {
        $review = Review::find($id);
        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'ClientName'  => 'sometimes|required|string|max:255',
            'Designation' => 'sometimes|required|string|max:255',
            'Review'      => 'sometimes|required|string|max:255',
            'Stars'       => 'sometimes|required|integer|min:1|max:5',
            'Image'       => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            // Delete old image if exists
            if ($review->Image) {
                Storage::disk('public')->delete($review->Image);
            }
            $imagePath = $request->file('Image')->store('review_images', 'public');
            $review->Image = $imagePath;
        }

        // Update other fields
        if ($request->has('ClientName')) {
            $review->ClientName = $request->ClientName;
        }
        if ($request->has('Designation')) {
            $review->Designation = $request->Designation;
        }
        if ($request->has('Review')) {
            $review->Review = $request->Review;
        }
        if ($request->has('Stars')) {
            $review->Stars = $request->Stars;
        }

        $review->save();

        return response()->json($review, 200);
    }

    /**
     * Reviews: Delete a review
     */
    public function deleteReview($id)
    {
        $review = Review::find($id);
        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        // Delete image if exists
        if ($review->Image) {
            Storage::disk('public')->delete($review->Image);
        }

        $review->delete();

        return response()->json(['message' => 'Review deleted successfully'], 200);
    }

    /**
     * Portfolios: List all portfolios
     */
    public function getPortfolios()
    {
        $portfolios = Portfolio::all();
        return response()->json($portfolios, 200);
    }

    /**
     * Portfolios: Get a single portfolio by ID
     */
    public function getPortfolio($id)
    {
        $portfolio = Portfolio::find($id);
        if (!$portfolio) {
            return response()->json(['message' => 'Portfolio not found'], 404);
        }
        return response()->json($portfolio, 200);
    }

    /**
     * Portfolios: Create a new portfolio
     */
    public function createPortfolio(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ClientName'   => 'required|string|max:255',
            'Title'        => 'required|string|max:255',
            'Date'         => 'required|date',
            'WebLink'      => 'nullable|url',
            'Description'  => 'required|string|max:10000',
            'Image'        => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            $imagePath = $request->file('Image')->store('portfolio_images', 'public');
        }

        $portfolio = Portfolio::create([
            'ClientName'   => $request->ClientName,
            'Title'        => $request->Title,
            'Date'         => $request->Date,
            'WebLink'      => $request->WebLink,
            'Description'  => $request->Description,
            'Image'        => $request->hasFile('Image') ? $imagePath : null,
        ]);

        return response()->json($portfolio, 201);
    }

    /**
     * Portfolios: Update an existing portfolio
     */
    public function updatePortfolio(Request $request, $id)
    {
        $portfolio = Portfolio::find($id);
        if (!$portfolio) {
            return response()->json(['message' => 'Portfolio not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'ClientName'   => 'sometimes|required|string|max:255',
            'Title'        => 'sometimes|required|string|max:255',
            'Date'         => 'sometimes|required|date',
            'WebLink'      => 'nullable|url',
            'Description'  => 'sometimes|required|string|max:10000',
            'Image'        => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Handle image upload
        if ($request->hasFile('Image')) {
            // Delete old image if exists
            if ($portfolio->Image) {
                Storage::disk('public')->delete($portfolio->Image);
            }
            $imagePath = $request->file('Image')->store('portfolio_images', 'public');
            $portfolio->Image = $imagePath;
        }

        // Update other fields
        if ($request->has('ClientName')) {
            $portfolio->ClientName = $request->ClientName;
        }
        if ($request->has('Title')) {
            $portfolio->Title = $request->Title;
        }
        if ($request->has('Date')) {
            $portfolio->Date = $request->Date;
        }
        if ($request->has('WebLink')) {
            $portfolio->WebLink = $request->WebLink;
        }
        if ($request->has('Description')) {
            $portfolio->Description = $request->Description;
        }

        $portfolio->save();

        return response()->json($portfolio, 200);
    }

    /**
     * Portfolios: Delete a portfolio
     */
    public function deletePortfolio($id)
    {
        $portfolio = Portfolio::find($id);
        if (!$portfolio) {
            return response()->json(['message' => 'Portfolio not found'], 404);
        }

        // Delete image if exists
        if ($portfolio->Image) {
            Storage::disk('public')->delete($portfolio->Image);
        }

        $portfolio->delete();

        return response()->json(['message' => 'Portfolio deleted successfully'], 200);
    }

    /**
     * Subscriptions: List all subscriptions
     */
    public function getSubscriptions()
    {
        $subscriptions = DB::table('subscribe')->get();
        return response()->json($subscriptions, 200);
    }

    /**
     * Subscriptions: Get a single subscription by ID
     */
    public function getSubscription($id)
    {
        $subscription = DB::table('subscribe')->where('SubscribeID', $id)->first();
        if (!$subscription) {
            return response()->json(['message' => 'Subscription not found'], 404);
        }
        return response()->json($subscription, 200);
    }

    /**
     * Subscriptions: Create a new subscription
     */
    public function createSubscription(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'SubscribeEmail' => 'required|email|unique:subscribe,SubscribeEmail',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $subscription = DB::table('subscribe')->create([
            'SubscribeEmail' => $request->SubscribeEmail,
        ]);

        return response()->json($subscription, 201);
    }

    /**
     * Subscriptions: Update an existing subscription
     */
    public function updateSubscription(Request $request, $id)
    {
        $subscription = DB::table('subscribe')->where('SubscribeID', $id)->first();
        if (!$subscription) {
            return response()->json(['message' => 'Subscription not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'SubscribeEmail' => 'sometimes|required|email|unique:subscribe,SubscribeEmail,' . $id,
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($request->has('SubscribeEmail')) {
            $subscription->SubscribeEmail = $request->SubscribeEmail;
        }

        $subscription->save();

        return response()->json($subscription, 200);
    }

    /**
     * Subscriptions: Delete a subscription
     */
    public function deleteSubscription($id)
    {
        $subscription = DB::table('subscribe')->where('SubscribeID', $id)->first();
        if (!$subscription) {
            return response()->json(['message' => 'Subscription not found'], 404);
        }

        $subscription->delete();

        return response()->json(['message' => 'Subscription deleted successfully'], 200);
    }

    /**
     * Quotations: List all quotations
     */
    public function getQuotations()
    {
        $quotations = Quotation::all();
        return response()->json($quotations, 200);
    }

    /**
     * Quotations: Get a single quotation by ID
     */
    public function getQuotation($id)
    {
        $quotation = Quotation::find($id);
        if (!$quotation) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }
        return response()->json($quotation, 200);
    }

    /**
     * Quotations: Create a new quotation
     */
    public function createQuotation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'FirstName'      => 'required|string|max:255',
            'LastName'       => 'required|string|max:255',
            'Number'         => 'required|string|max:255',
            'Email'          => 'required|email|max:255',
            'Company'        => 'nullable|string|max:255',
            'Website'        => 'nullable|url|max:255',
            'Message'        => 'nullable|string|max:255',
            'JoinEmailList'  => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $quotation = Quotation::create([
            'FirstName'      => $request->FirstName,
            'LastName'       => $request->LastName,
            'Number'         => $request->Number,
            'Email'          => $request->Email,
            'Company'        => $request->Company,
            'Website'        => $request->Website,
            'Message'        => $request->Message,
            'JoinEmailList'  => $request->JoinEmailList,
        ]);

        return response()->json($quotation, 201);
    }

    /**
     * Quotations: Update an existing quotation
     */
    public function updateQuotation(Request $request, $id)
    {
        $quotation = Quotation::find($id);
        if (!$quotation) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'FirstName'      => 'sometimes|required|string|max:255',
            'LastName'       => 'sometimes|required|string|max:255',
            'Number'         => 'sometimes|required|string|max:255',
            'Email'          => 'sometimes|required|email|max:255',
            'Company'        => 'nullable|string|max:255',
            'Website'        => 'nullable|url|max:255',
            'Message'        => 'nullable|string|max:255',
            'JoinEmailList'  => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($request->has('FirstName')) {
            $quotation->FirstName = $request->FirstName;
        }
        if ($request->has('LastName')) {
            $quotation->LastName = $request->LastName;
        }
        if ($request->has('Number')) {
            $quotation->Number = $request->Number;
        }
        if ($request->has('Email')) {
            $quotation->Email = $request->Email;
        }
        if ($request->has('Company')) {
            $quotation->Company = $request->Company;
        }
        if ($request->has('Website')) {
            $quotation->Website = $request->Website;
        }
        if ($request->has('Message')) {
            $quotation->Message = $request->Message;
        }
        if ($request->has('JoinEmailList')) {
            $quotation->JoinEmailList = $request->JoinEmailList;
        }

        $quotation->save();

        return response()->json($quotation, 200);
    }

    /**
     * Quotations: Delete a quotation
     */
    public function deleteQuotation($id)
    {
        $quotation = Quotation::find($id);
        if (!$quotation) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }

        $quotation->delete();

        return response()->json(['message' => 'Quotation deleted successfully'], 200);
    }

    /**
     * Queries: List all queries
     */
    public function getQueries()
    {
        $queries = DB::table('contactus')->get();
        return response()->json($queries, 200);
    }

    /**
     * Queries: Get a single query by ID
     */
    public function getQuery($id)
    {
        $query = DB::table('contactus')->where('ContactID', $id)->first();
        if (!$query) {
            return response()->json(['message' => 'Query not found'], 404);
        }
        return response()->json($query, 200);
    }

    /**
     * Queries: Create a new query
     */
    public function createQuery(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'Name'        => 'required|string|max:255',
            'Email'       => 'required|email|max:255',
            'Subject'     => 'required|string|max:255',
            'Description' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $query = DB::table('contactus')->create([
            'Name'        => $request->Name,
            'Email'       => $request->Email,
            'Subject'     => $request->Subject,
            'Description' => $request->Description,
        ]);

        return response()->json($query, 201);
    }

    /**
     * Queries: Update an existing query
     */
    public function updateQuery(Request $request, $id)
    {
        $query = DB::table('contactus')->where('ContactID', $id)->first();
        if (!$query) {
            return response()->json(['message' => 'Query not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'Name'        => 'sometimes|required|string|max:255',
            'Email'       => 'sometimes|required|email|max:255',
            'Subject'     => 'sometimes|required|string|max:255',
            'Description' => 'sometimes|required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($request->has('Name')) {
            $query->Name = $request->Name;
        }
        if ($request->has('Email')) {
            $query->Email = $request->Email;
        }
        if ($request->has('Subject')) {
            $query->Subject = $request->Subject;
        }
        if ($request->has('Description')) {
            $query->Description = $request->Description;
        }

        $query->save();

        return response()->json($query, 200);
    }

    /**
     * Queries: Delete a query
     */
    public function deleteQuery($id)
    {
        $query = DB::table('contactus')->where('ContactID', $id)->first();
        if (!$query) {
            return response()->json(['message' => 'Query not found'], 404);
        }

        $query->delete();

        return response()->json(['message' => 'Query deleted successfully'], 200);
    }

    /**
     * Clients: List all clients
     */
    public function getClients()
    {
        $clients = CmsClient::all();
        return response()->json($clients, 200);
    }

    /**
     * Clients: Get a single client by ID
     */
    public function getClient($id)
    {
        $client = CmsClient::find($id);
        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }
        return response()->json($client, 200);
    }

    /**
     * Clients: Create a new client
     */
    public function createClient(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'Name'         => 'required|string|max:255',
            'Email'        => 'required|email|max:255|unique:cms_clients,Email',
            'Phone'        => 'required|string|max:255',
            'Address'      => 'required|string|max:255',
            'CompanyName'  => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $client = CmsClient::create([
            'Name'         => $request->Name,
            'Email'        => $request->Email,
            'Phone'        => $request->Phone,
            'Address'      => $request->Address,
            'CompanyName'  => $request->CompanyName,
        ]);

        return response()->json($client, 201);
    }

    /**
     * Clients: Update an existing client
     */
    public function updateClient(Request $request, $id)
    {
        $client = CmsClient::find($id);
        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'Name'         => 'sometimes|required|string|max:255',
            'Email'        => 'sometimes|required|email|max:255|unique:cms_clients,Email,' . $id . ',ClientID',
            'Phone'        => 'sometimes|required|string|max:255',
            'Address'      => 'sometimes|required|string|max:255',
            'CompanyName'  => 'sometimes|required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($request->has('Name')) {
            $client->Name = $request->Name;
        }
        if ($request->has('Email')) {
            $client->Email = $request->Email;
        }
        if ($request->has('Phone')) {
            $client->Phone = $request->Phone;
        }
        if ($request->has('Address')) {
            $client->Address = $request->Address;
        }
        if ($request->has('CompanyName')) {
            $client->CompanyName = $request->CompanyName;
        }

        $client->save();

        return response()->json($client, 200);
    }

    /**
     * Clients: Delete a client
     */
    public function deleteClient($id)
    {
        $client = CmsClient::find($id);
        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }

        $client->delete();

        return response()->json(['message' => 'Client deleted successfully'], 200);
    }

    /**
     * Projects: List all projects
     */
    public function getProjects()
    {
        $projects = CmsProject::all();
        return response()->json($projects, 200);
    }

    /**
     * Projects: Get a single project by ID
     */
    public function getProject($id)
    {
        $project = CmsProject::find($id);
        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }
        return response()->json($project, 200);
    }

    /**
     * Projects: Create a new project
     */
    public function createProject(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ClientID'     => 'required|integer|exists:cms_clients,ClientID',
            'ProjectName'  => 'required|string|max:255',
            'Description'  => 'required|string|max:255',
            'StartDate'    => 'required|date',
            'EndDate'      => 'required|date|after_or_equal:StartDate',
            'Status'       => 'required|in:Pending,In Progress,Completed',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $project = CmsProject::create([
            'ClientID'     => $request->ClientID,
            'ProjectName'  => $request->ProjectName,
            'Description'  => $request->Description,
            'StartDate'    => $request->StartDate,
            'EndDate'      => $request->EndDate,
            'Status'       => $request->Status,
        ]);

        return response()->json($project, 201);
    }

    /**
     * Projects: Update an existing project
     */
    public function updateProject(Request $request, $id)
    {
        $project = CmsProject::find($id);
        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'ClientID'     => 'sometimes|required|integer|exists:cms_clients,ClientID',
            'ProjectName'  => 'sometimes|required|string|max:255',
            'Description'  => 'sometimes|required|string|max:255',
            'StartDate'    => 'sometimes|required|date',
            'EndDate'      => 'sometimes|required|date|after_or_equal:StartDate',
            'Status'       => 'sometimes|required|in:Pending,In Progress,Completed',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($request->has('ClientID')) {
            $project->ClientID = $request->ClientID;
        }
        if ($request->has('ProjectName')) {
            $project->ProjectName = $request->ProjectName;
        }
        if ($request->has('Description')) {
            $project->Description = $request->Description;
        }
        if ($request->has('StartDate')) {
            $project->StartDate = $request->StartDate;
        }
        if ($request->has('EndDate')) {
            $project->EndDate = $request->EndDate;
        }
        if ($request->has('Status')) {
            $project->Status = $request->Status;
        }

        $project->save();

        return response()->json($project, 200);
    }

    /**
     * Projects: Delete a project
     */
    public function deleteProject($id)
    {
        $project = CmsProject::find($id);
        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        $project->delete();

        return response()->json(['message' => 'Project deleted successfully'], 200);
    }

    /**
     * Invoices: List all invoices
     */
    public function getInvoices()
    {
        $invoices = CmsInvoice::with('client', 'items')->get(); // Assuming relationships are defined
        return response()->json($invoices, 200);
    }

    /**
     * Invoices: Get a single invoice by ID
     */
    public function getInvoice($id)
    {
        $invoice = CmsInvoice::with('client', 'items')->find($id);
        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }
        return response()->json($invoice, 200);
    }

    /**
     * Invoices: Create a new invoice
     */
    public function createInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ClientID'    => 'required|integer|exists:cms_clients,ClientID',
            'InvoiceDate' => 'required|date',
            'DueDate'     => 'required|date|after_or_equal:InvoiceDate',
            'Status'      => 'required|in:Pending,Paid,Overdue',
            // Add other necessary fields and validation rules
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $invoice = CmsInvoice::create([
            'ClientID'    => $request->ClientID,
            'InvoiceDate' => $request->InvoiceDate,
            'DueDate'     => $request->DueDate,
            'Status'      => $request->Status,
            // Add other fields as necessary
        ]);

        return response()->json($invoice, 201);
    }

    /**
     * Invoices: Update an existing invoice
     */
    public function updateInvoice(Request $request, $id)
    {
        $invoice = CmsInvoice::find($id);
        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'ClientID'    => 'sometimes|required|integer|exists:cms_clients,ClientID',
            'InvoiceDate' => 'sometimes|required|date',
            'DueDate'     => 'sometimes|required|date|after_or_equal:InvoiceDate',
            'Status'      => 'sometimes|required|in:Pending,Paid,Overdue',
            // Add other necessary fields and validation rules
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($request->has('ClientID')) {
            $invoice->ClientID = $request->ClientID;
        }
        if ($request->has('InvoiceDate')) {
            $invoice->InvoiceDate = $request->InvoiceDate;
        }
        if ($request->has('DueDate')) {
            $invoice->DueDate = $request->DueDate;
        }
        if ($request->has('Status')) {
            $invoice->Status = $request->Status;
        }

        // Update other fields as necessary

        $invoice->save();

        return response()->json($invoice, 200);
    }

    /**
     * Invoices: Delete an invoice
     */
    public function deleteInvoice($id)
    {
        $invoice = CmsInvoice::find($id);
        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }

        $invoice->delete();

        return response()->json(['message' => 'Invoice deleted successfully'], 200);
    }
}
