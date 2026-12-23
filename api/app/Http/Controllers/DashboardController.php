<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Figures for the home dashboard tiles. */
class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $today = today();
        $weekStart = $today->copy()->subDays(6);           // last 7 days, including today
        $prevWeekStart = $weekStart->copy()->subDays(7);

        return response()->json([
            'today' => $this->today($today),
            'week' => $this->week($weekStart, $prevWeekStart),
            'books' => $this->books(),
        ]);
    }

    private function today(Carbon $today): array
    {
        $topBookId = Loan::whereDate('borrowed_at', $today)
            ->select('book_id', DB::raw('count(*) as count'))
            ->groupBy('book_id')
            ->orderByDesc('count')
            ->value('book_id');

        return [
            'booksBorrowed' => Loan::whereDate('borrowed_at', $today)->count(),
            'booksReturned' => Loan::whereDate('returned_at', $today)->count(),
            'classes' => SchoolClass::whereDate('starts_at', $today)->count(),
            'classesUpcoming' => SchoolClass::whereDate('starts_at', $today)->where('starts_at', '>', now())->count(),
            'nextClass' => $this->classSummary(
                SchoolClass::whereDate('starts_at', $today)->where('starts_at', '>', now())->orderBy('starts_at')->first()
            ),
            'topBook' => $topBookId ? Book::find($topBookId)?->title : null,
        ];
    }

    private function week(Carbon $weekStart, Carbon $prevWeekStart): array
    {
        $borrowed = Loan::where('borrowed_at', '>=', $weekStart)->count();
        $prevBorrowed = Loan::where('borrowed_at', '>=', $prevWeekStart)->where('borrowed_at', '<', $weekStart)->count();

        $attendance = DB::table('class_enrollments')
            ->join('classes', 'classes.id', '=', 'class_enrollments.class_id')
            ->where('classes.starts_at', '>=', $weekStart)
            ->whereNotNull('class_enrollments.attended')
            ->selectRaw('count(*) as enrolled, sum(attended) as attended')
            ->first();

        return [
            'booksBorrowed' => $borrowed,
            'changePct' => $prevBorrowed > 0 ? (int) round(($borrowed - $prevBorrowed) / $prevBorrowed * 100) : null,
            'classes' => SchoolClass::where('starts_at', '>=', $weekStart)->where('starts_at', '<=', now())->count(),
            'attendancePct' => $attendance->enrolled > 0
                ? (int) round($attendance->attended / $attendance->enrolled * 100)
                : null,
        ];
    }

    private function books(): array
    {
        $onLoan = Loan::active()->count();

        return [
            'titles' => Book::count(),
            'onLoan' => $onLoan,
        ];
    }

    private function classSummary(?SchoolClass $class): ?array
    {
        return $class ? [
            'name' => $class->name,
            'teacher' => $class->teacher,
            'startsAt' => $class->starts_at->toIso8601String(),
        ] : null;
    }
}
