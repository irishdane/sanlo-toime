<?php

namespace App\Http\Controllers;

use App\Support\DtrSummary;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $month = $request->query('month', now()->format('Y-m'));
        if ($month !== 'all' && ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $entries = $user->dtrEntries()
            ->when($month !== 'all', fn ($q) => $q->where('date', 'like', $month.'%'))
            ->orderBy('date')
            ->get();

        return view('dashboard', [
            'month' => $month,
            'entries' => $entries,
            'summary' => DtrSummary::from($entries),
            'uploads' => $user->dtrUploads()->withCount('entries')->latest()->take(10)->get(),
        ]);
    }
}
