<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Achievement;
use App\Models\EmissionFactor;
use App\Models\HistoryClaim;
use App\Models\Reward;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        //count semua table yang ada di dashboard admin
        $usersCount = User::count();
        //achievement count
        $achievementsCount = Achievement::count();
        //emisi count
        $emisiCount = EmissionFactor::count();
        //history claims count
        $historyClaimsCount = HistoryClaim::count();
        //reward count
        $rewardsCount = Reward::count();
        //total points dari semua user
        $totalPoints = User::sum('points');



        // Data untuk grafik total history claim per bulan (kompatibel MySQL, PostgreSQL, SQLite)
        $historyClaimData = HistoryClaim::select('created_at')
            ->whereNotNull('created_at')
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn ($claim) => $claim->created_at->format('Y-m'))
            ->map(fn ($group) => $group->count());

        $historyClaimMonths = $historyClaimData->keys()->values();
        $historyClaimCounts = $historyClaimData->values();

        return view('admin.dashboard',
            compact(
                'usersCount',
                'achievementsCount',
                'emisiCount',
                'historyClaimsCount',
                'rewardsCount',
                'totalPoints',
                'historyClaimMonths',
                'historyClaimCounts'
            )
        );
    }
}
