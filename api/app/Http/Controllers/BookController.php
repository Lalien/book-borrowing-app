<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    /** Every title, with how many copies are out right now. */
    public function index(): JsonResponse
    {
        $books = Book::withCount(['loans as on_loan' => fn ($q) => $q->active()])
            ->orderBy('title')
            ->get()
            ->map(fn (Book $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->author,
                'genre' => $b->genre,
                'copies' => $b->total_copies,
                'onLoan' => $b->on_loan,
            ]);

        return response()->json($books);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'genre' => ['required', 'string', 'max:255'],
            'total_copies' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        return response()->json(Book::create($data), 201);
    }
}
