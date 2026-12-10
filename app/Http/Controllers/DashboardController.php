<?php

namespace App\Http\Controllers;

use App\Support\DtrSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $month = $request->query('month', now()->format('Y-m'));
        if ($month !== 'all' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }

        $entries = $user->dtrEntries()
            // Works the same on SQLite (local) and MySQL/MariaDB (online).
            ->when($month !== 'all', fn ($q) => $q->whereBetween('date', [$month.'-01', Carbon::createFromFormat('Y-m-d', $month.'-01')->endOfMonth()->toDateString()]))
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
