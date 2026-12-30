<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Exchange;
use App\Services\CreditService;
use App\Services\MatchService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MatchService $matches, CreditService $credits)
    {
        $user = $request->user();

        $recommended = $matches->recommendedListings($user, 4);
        $myOfferings = $user->listings()->active()->offering()->with('skill')->get()->unique('skill_id')->values();
        $smartMatches = $matches->recommendedStudents($user, [], 3, false);
        $notifications = $user->unreadNotifications()->take(5)->get();

        return view('dashboard.index', [
            'stats' => [
                'known' => $user->listings()->offering()->distinct('skill_id')->count('skill_id'),
                'wanted' => $user->listings()->requesting()->distinct('skill_id')->count('skill_id'),
                'listings' => $user->listings()->active()->count(),
                'pending' => $user->receivedExchanges()->where('status', Exchange::PENDING)->count(),
                'active' => $user->exchanges()->where('status', Exchange::ACTIVE)->count(),
                'rating' => $user->averageRating(),
                'credits' => $credits->balance($user),
            ],
            'recommended' => $recommended,
            'smartMatches' => $smartMatches,
            'myOfferings' => $myOfferings,
            'notifications' => $notifications,
            'profileIncomplete' => blank($user->bio) || $user->listings()->doesntExist(),
        ]);
    }
}
