<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DtrSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('dashboard', self::viewData($request->user(), $request->query('month')));
    }

    /** "2026-12", "all", or anything else → this month. */
    public static function month(?string $month): string
    {
        $month ??= now()->format('Y-m');

        return $month === 'all' || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : now()->format('Y-m');
    }

    /** [first day, last day] of a "Y-m" month. Works the same on SQLite and MySQL/MariaDB. */
    public static function range(string $month): array
    {
        $first = Carbon::createFromFormat('Y-m-d', $month.'-01');

        return [$first->toDateString(), $first->endOfMonth()->toDateString()];
    }

    /** Everything the summary page needs for one scholar. Also used read-only by heads. */
    public static function viewData(User $scholar, ?string $month, bool $readOnly = false): array
    {
        $month = self::month($month);
        $entries = $scholar->dtrEntries()
            ->when($month !== 'all', fn ($q) => $q->whereBetween('date', self::range($month)))
            ->orderBy('date')->orderBy('shift')
            ->get();

        return [
            'scholar' => $scholar,
            'readOnly' => $readOnly,
            'month' => $month,
            'entries' => $entries,
            'summary' => DtrSummary::from($entries),
            'uploads' => $scholar->dtrUploads()->withCount('entries')->latest()->take(10)->get(),
        ];
    }
}
