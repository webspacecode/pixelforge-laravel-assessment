<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use App\Models\User;
use App\Services\PixelforgeClient;
use App\Services\PixelforgePricing;
use Inertia\Inertia;

class AdminReportController extends Controller
{
    public function index(PixelforgeClient $client)
    {
        abort_unless(auth()->user()->email === config('services.admin_email'), 403);
        $end = now()->utc()->toDateString();
        $start = now()->utc()->subDays(29)->toDateString();
        $usage = $client->usage($start, $end);

        $groups = Generation::query()
            ->whereNotNull('provider_completed_at')
            ->where('settled', true)
            ->with('user:id,name,email')
            ->get()
            ->groupBy(fn (Generation $generation) => $generation->provider_completed_at->utc()->toDateString().'|'.$generation->user_id);

        $rows = $groups->map(function ($generations, $key) {
            [$date, $userId] = explode('|', $key);
            $user = $generations->first()->user;
            $provider = $generations->sum('actual_provider_cost_nanos');
            $charged = $generations->sum('actual_user_cost_nanos');
            return [
                'date' => $date,
                'user' => $user?->email,
                'name' => $user?->name,
                'provider_cost' => PixelforgePricing::formatNanos((int) $provider),
                'charged' => PixelforgePricing::formatNanos((int) $charged),
                'profit' => PixelforgePricing::formatNanos((int) $charged - (int) $provider),
            ];
        })->sortByDesc('date')->values();

        return Inertia::render('Admin/Report', [
            'rows' => $rows,
            'usage' => $usage,
        ]);
    }
}
