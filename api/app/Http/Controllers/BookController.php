<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    /** Every title, with how many loans are currently active. */
    public function index(): JsonResponse
    {
        $books = Book::withCount(['loans as on_loan' => fn ($q) => $q->active()])
            ->with(['loans' => fn ($query) => $query->active()->with('member:id,name')])
            ->orderBy('title')
            ->get()
            ->map(fn (Book $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->author,
                'onLoan' => $b->on_loan,
                'loanedTo' => $b->loans->first()?->member?->name,
            ]);

        return response()->json($books);
    }

    public function show(Book $book): JsonResponse
    {
        $book->load([
            'loans' => fn ($query) => $query->with('member:id,name')->orderByDesc('borrowed_at')->orderByDesc('id'),
        ]);
        $activeLoan = $book->loans->firstWhere('returned_at', null);

        return response()->json([
            'id' => $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'onLoan' => $book->loans->whereNull('returned_at')->count(),
            'loanedTo' => $activeLoan?->member?->name,
            'loans' => $book->loans->map(fn (Loan $loan) => [
                'id' => $loan->id,
                'student' => $loan->member?->name,
                'borrowedAt' => $loan->borrowed_at->toIso8601String(),
                'dueOn' => $loan->due_on->toDateString(),
                'returnedAt' => $loan->returned_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(Book::create($data), 201);
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
        ]);

        $book->update($data);

        return response()->json($book);
    }

    public function destroy(Request $request, Book $book): JsonResponse
    {
        DB::transaction(function () use ($request, $book): void {
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $request->validate([
                'title' => ['required', 'string', Rule::in([$book->title])],
            ]);

            if ($book->loans()->exists()) {
                throw ValidationException::withMessages([
                    'book' => ['Books with loan history cannot be deleted.'],
                ]);
            }

            $book->delete();
        });

        return response()->json(null, 204);
    }

    public function returnLoan(Book $book, Loan $loan): JsonResponse
    {
        DB::transaction(function () use ($book, $loan): void {
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $loan = Loan::whereKey($loan->id)
                ->where('book_id', $book->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->returned_at !== null) {
                throw ValidationException::withMessages([
                    'loan' => ['This book has already been returned.'],
                ]);
            }

            $loan->update(['returned_at' => now()]);
        });

        return $this->show($book);
    }
}
