<?php

namespace App\Http\Controllers\Admin;

use PDF;
use App\Models\Member;
use App\Models\User;
use App\Models\Khedmot;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ProgramType;

class ReportController extends Controller
{
    public function kolyanReport(Request $request)
    {
        $this->authorizeKolyanReport();
        $filters = $this->kolyanReportFilters($request);
        $members = $this->kolyanReportQuery($filters['year'], $filters['search'])
            ->paginate(50)
            ->withQueryString();
        $rows = $this->buildKolyanReportRows($members->getCollection());
        $months = $this->kolyanReportMonths();

        return view('admin.reports.kolyan-report', compact('filters', 'members', 'months', 'rows'));
    }

    public function kolyanReportPdf(Request $request)
    {
        $this->authorizeKolyanReport();
        $filters = $this->kolyanReportFilters($request);
        $members = $this->kolyanReportQuery($filters['year'], $filters['search'])->get();
        $rows = $this->buildKolyanReportRows($members);
        $months = $this->kolyanReportMonths();
        $pdf = PDF::loadView(
            'admin.reports.kolyan-report-pdf',
            compact('filters', 'months', 'rows'),
            [],
            ['format' => 'A4-L']
        );

        return $pdf->stream('kolyan-report-'.$filters['year'].'.pdf');
    }

    public function index()
    {
        $users = User::where('status', 1)->get();
        $programs = ProgramType::where('status', 1)->get();
        return view('admin.reports.user-wise-report', compact('users', 'programs'));
    }
    public function userWiseReport(Request $request)
    {
        $userID = $request->userId ?? $request->userid;
        $programID = $request->programId ?? $request->programID ?? null;
        $date = $request->date ?? null;
        $name = $request->name ?? null;

        // Find program (if provided)
        $program = null;
        if (!empty($programID)) {
            $program = ProgramType::where('status', 1)->where('id', $programID)->first();
        }

        // Find user (if provided)
        $user = null;
        if (!empty($userID)) {
            $user = User::where('status', 1)->where('id', $userID)->first();
        }

        $khedmots = Khedmot::with('member','user','program')
            ->filterBy($date, $name)
            ->when($program, fn ($query) => $query->where('program_id', $program->id))
            ->visibleTo(auth()->user(), $userID)
            ->orderBy('date','desc')
            ->get();

        // Generate PDF and return download
        $pdf = PDF::loadView('admin.reports.user-report', compact('khedmots','user'));
        return $pdf->stream('user-wise-report.pdf');
    }

    /**
     * AJAX endpoint to fetch khedmots as JSON for preview
     */
    public function fetchKhedmot(Request $request)
    {
        $userID = $request->userid ?? $request->userId;
        $programID = $request->programId ?? $request->programID ?? null;
        $date = $request->date ?? null;
        $name = $request->name ?? null;

        $program = null;
        if (!empty($programID)) {
            $program = ProgramType::where('status', 1)->where('id', $programID)->first();
        }

        $khedmots = Khedmot::with('member','user','program')
            ->filterBy($date, $name)
            ->when($program, fn ($query) => $query->where('program_id', $program->id))
            ->visibleTo(auth()->user(), $userID)
            ->orderBy('date','desc')
            ->get();

        // return under both keys to be compatible with existing JS
        return response()->json(['khedmots' => $khedmots]);
    }

    private function authorizeKolyanReport(): void
    {
        abort_unless(auth()->user()->can('view kollyan'), 403);
    }

    private function kolyanReportFilters(Request $request): array
    {
        $validated = $request->validate([
            'member' => 'nullable|string|max:255',
            'year' => 'nullable|integer|min:1|max:9999',
        ]);

        return [
            'search' => trim($validated['member'] ?? ''),
            'year' => (int) ($validated['year'] ?? now()->year),
        ];
    }

    private function kolyanReportQuery(int $year, string $search)
    {
        $firstMonth = sprintf('%04d-01', $year);
        $lastMonth = sprintf('%04d-12', $year);
        $user = auth()->user();
        $collectionsForYear = function ($query) use ($firstMonth, $lastMonth, $user) {
            $query->where('type', 'kalyan')
                ->whereBetween('month', [$firstMonth, $lastMonth])
                ->visibleTo($user);
        };

        return Member::query()
            ->whereHas('khedmots', $collectionsForYear)
            ->with(['khedmots' => $collectionsForYear])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($memberQuery) use ($search) {
                    $memberQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nickName', 'like', '%'.$search.'%')
                        ->orWhere('kollan_id', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name');
    }

    private function buildKolyanReportRows($members)
    {
        return $members->map(function (Member $member) {
            $monthlyAmounts = array_fill(1, 12, null);

            foreach ($member->khedmots as $khedmot) {
                $monthNumber = (int) substr($khedmot->month, 5, 2);
                if ($monthNumber < 1 || $monthNumber > 12) {
                    continue;
                }

                $monthlyAmounts[$monthNumber] = ($monthlyAmounts[$monthNumber] ?? 0)
                    + (float) $khedmot->kalyan_amount;
            }

            return [
                'member' => $member,
                'monthlyAmounts' => $monthlyAmounts,
                'total' => array_sum($monthlyAmounts),
            ];
        });
    }

    private function kolyanReportMonths(): array
    {
        return [
            1 => 'জানুয়ারি',
            2 => 'ফেব্রুয়ারি',
            3 => 'মার্চ',
            4 => 'এপ্রিল',
            5 => 'মে',
            6 => 'জুন',
            7 => 'জুলাই',
            8 => 'আগস্ট',
            9 => 'সেপ্টেম্বর',
            10 => 'অক্টোবর',
            11 => 'নভেম্বর',
            12 => 'ডিসেম্বর',
        ];
    }

}
