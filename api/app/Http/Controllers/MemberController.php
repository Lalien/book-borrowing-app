<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Members are shown as "students" in the app. */
class MemberController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Member::select(['id', 'name'])
                ->withCount(['loans as on_loan' => fn ($query) => $query->active()])
                ->orderBy('name')->orderBy('id')->get()
                ->map(fn ($member) => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'onLoan' => $member->on_loan,
                ])
        );
    }

    public function show(Member $member): JsonResponse
    {
        $member->load([
            'classes:id,name',
            'loans' => fn ($query) => $query->with('book:id,title,author')->orderByDesc('borrowed_at')->orderByDesc('id'),
        ]);

        return response()->json([
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'phone' => $member->phone,
            'notes' => $member->notes,
            'joinedOn' => $member->joined_on->toDateString(),
            'classes' => $member->classes->map(fn ($class) => ['id' => $class->id, 'name' => $class->name]),
            'loans' => $member->loans->map(fn (Loan $loan) => [
                'id' => $loan->id,
                'title' => $loan->book->title,
                'author' => $loan->book->author,
                'borrowedAt' => $loan->borrowed_at->toIso8601String(),
                'dueOn' => $loan->due_on->toDateString(),
                'returnedAt' => $loan->returned_at?->toIso8601String(),
            ]),
        ]);
    }

    public function update(Request $request, Member $member): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'class_ids' => ['sometimes', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'distinct', Rule::exists('classes', 'id')],
        ]);

        $classIds = $data['class_ids'] ?? null;
        unset($data['class_ids']);

        DB::transaction(function () use ($member, $data, $classIds): void {
            $member->update($data);
            if ($classIds !== null) {
                $member->classes()->sync($classIds);
            }
        });

        return $this->show($member);
    }

    public function assignBooks(Request $request, Member $member): JsonResponse
    {
        $data = $request->validate([
            'book_ids' => ['required', 'array', 'min:1'],
            'book_ids.*' => ['integer', 'distinct', Rule::exists('books', 'id')],
        ]);
        $bookIds = $data['book_ids'];

        DB::transaction(function () use ($member, $bookIds): void {
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $unavailable = Loan::active()
                ->whereIn('book_id', $bookIds)
                ->lockForUpdate()
                ->distinct()
                ->pluck('book_id')
                ->all();

            if ($unavailable) {
                $titles = Book::whereIn('id', $unavailable)->pluck('title')->all();
                throw ValidationException::withMessages([
                    'book_ids' => ['These books are already on loan: '.implode(', ', $titles)],
                ]);
            }

            $borrowedAt = now();
            $dueOn = $borrowedAt->copy()->addDays(14)->toDateString();

            foreach ($bookIds as $bookId) {
                Loan::create([
                    'book_id' => $bookId,
                    'member_id' => $member->id,
                    'borrowed_at' => $borrowedAt,
                    'due_on' => $dueOn,
                ]);
            }
        });

        return $this->show($member);
    }

    public function destroy(Request $request, Member $member): JsonResponse
    {
        DB::transaction(function () use ($request, $member): void {
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $request->validate([
                'name' => ['required', 'string', Rule::in([$member->name])],
            ]);

            $member->loans()->update(['member_id' => null]);
            $member->delete();
        });

        return response()->json(null, 204);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:members,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'joined_on' => ['nullable', 'date'],
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'distinct', Rule::exists('classes', 'id')],
            'book_ids' => ['nullable', 'array'],
            'book_ids.*' => ['integer', 'distinct', Rule::exists('books', 'id')],
        ]);
        $data['joined_on'] ??= today();
        $classIds = $data['class_ids'];
        $bookIds = $data['book_ids'] ?? [];
        unset($data['class_ids']);
        unset($data['book_ids']);

        $member = DB::transaction(function () use ($data, $classIds, $bookIds): Member {
            $member = Member::create($data);
            $member->classes()->attach($classIds);

            if ($bookIds) {
                $books = Book::whereIn('id', $bookIds)->lockForUpdate()->get()->keyBy('id');
                $unavailable = Loan::active()
                    ->whereIn('book_id', $bookIds)
                    ->lockForUpdate()
                    ->distinct()
                    ->pluck('book_id')
                    ->all();

                if ($unavailable) {
                    $titles = Book::whereIn('id', $unavailable)->pluck('title')->all();
                    throw ValidationException::withMessages([
                        'book_ids' => ['These books are already on loan: '.implode(', ', $titles)],
                    ]);
                }

                $borrowedAt = now();
                $dueOn = $borrowedAt->copy()->addDays(14)->toDateString();

                foreach ($bookIds as $bookId) {
                    $book = $books->get($bookId);
                    Loan::create([
                        'book_id' => $book->id,
                        'member_id' => $member->id,
                        'borrowed_at' => $borrowedAt,
                        'due_on' => $dueOn,
                    ]);
                }
            }

            return $member->load(['classes', 'loans']);
        });

        return response()->json($member, 201);
    }
}
