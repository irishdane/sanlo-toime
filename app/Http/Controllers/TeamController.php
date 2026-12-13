<?php

namespace App\Http\Controllers;

use App\Models\DtrEntry;
use App\Models\Section;
use App\Models\User;
use App\Support\DtrSummary;
use Illuminate\Http\Request;

/** Head librarians (their sections) and the coordinator (all sections): view only. */
class TeamController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $month = DashboardController::month($request->query('month'));
        if ($month === 'all') {
            $month = now()->format('Y-m');
        }

        $sections = $me->isCoordinator() ? Section::orderBy('name')->get() : $me->headSections()->get();
        $sectionId = (int) $request->query('section');
        if (! $sections->contains('id', $sectionId)) {
            $sectionId = 0; // 0 = all of my sections
        }

        $scholars = $me->managedScholars()
            ->with('section')
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->orderBy('name')
            ->get();

        $pending = $scholars->whereNull('section_confirmed_at')->values();
        $confirmed = $scholars->whereNotNull('section_confirmed_at')->values();

        // One query for everyone's month, then a summary per scholar.
        $entries = DtrEntry::whereIn('user_id', $confirmed->pluck('id'))
            ->whereBetween('date', DashboardController::range($month))
            ->get()
            ->groupBy('user_id');
        $rows = $confirmed->map(fn (User $s) => [
            'scholar' => $s,
            'summary' => DtrSummary::from($entries->get($s->id, collect())),
            'last' => $entries->get($s->id)?->max('date'),
        ]);

        // Coordinator only: archived accounts, to restore or delete.
        $archived = $me->isCoordinator()
            ? User::where('role', User::ROLE_SCHOLAR)->whereNotNull('archived_at')->with('section')
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->orderBy('name')->get()
            : collect();

        return view('team.index', compact('month', 'sections', 'sectionId', 'pending', 'rows', 'archived'));
    }

    public function show(Request $request, User $scholar)
    {
        abort_unless($request->user()->canViewScholar($scholar), 403);

        return view('dashboard', DashboardController::viewData($scholar->load('section'), $request->query('month'), readOnly: true) + [
            'sections' => $request->user()->isCoordinator() ? Section::orderBy('name')->get() : collect(),
        ]);
    }

    public function confirm(Request $request, User $scholar)
    {
        abort_unless($request->user()->canManageScholar($scholar), 403);

        $scholar->section_confirmed_at = now();
        $scholar->save();

        return back()->with('status', "{$scholar->name} is confirmed in {$scholar->section->name}.");
    }

    /** "Not in my section": the scholar is asked to choose their section again. */
    public function decline(Request $request, User $scholar)
    {
        abort_unless($request->user()->canManageScholar($scholar), 403);

        $section = $scholar->section->name;
        $scholar->section_id = null;
        $scholar->section_confirmed_at = null;
        $scholar->save();

        return back()->with('status', "{$scholar->name} was removed from {$section}. They'll be asked to choose their section again.");
    }
}
