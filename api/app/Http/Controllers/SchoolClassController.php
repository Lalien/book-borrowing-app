<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolClassController extends Controller
{
    /**
     * All class sessions: today's and upcoming ones first (soonest first), then
     * ones without a time yet, then past ones (most recent first).
     */
    public function index(): JsonResponse
    {
        $today = today();
        $classes = SchoolClass::withCount('members')->orderBy('name')->get();

        $upcoming = $classes->filter(fn ($c) => $c->starts_at?->gte($today))->sortBy('starts_at');
        $unscheduled = $classes->whereNull('starts_at');
        $past = $classes->filter(fn ($c) => $c->starts_at?->lt($today))->sortByDesc('starts_at');

        return response()->json(
            $upcoming->concat($unscheduled)->concat($past)->values()->map(fn (SchoolClass $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'description' => $c->description,
                'teacher' => $c->teacher,
                'startsAt' => $c->starts_at?->toIso8601String(),
                'students' => $c->members_count,
            ])
        );
    }

    /** Students (members) enrolled in one class, by name. */
    public function students(SchoolClass $schoolClass): JsonResponse
    {
        return response()->json(
            $schoolClass->members()->select(['members.id', 'members.name'])
                ->withCount(['loans as on_loan' => fn ($query) => $query->active()])
                ->orderBy('name')->get()
                ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'onLoan' => $m->on_loan])
        );
    }

    public function store(Request $request): JsonResponse
    {
        // Only name and description come from the add form; the rest stay at their
        // column defaults (teacher and starts_at null, 60 minutes, capacity 15).
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json(SchoolClass::create($data), 201);
    }

    public function update(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $schoolClass->update($data);

        return response()->json($schoolClass);
    }

    public function destroy(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', Rule::in([$schoolClass->name])],
        ]);

        $schoolClass->delete();

        return response()->json(null, 204);
    }
}
