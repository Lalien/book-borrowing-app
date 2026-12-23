<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Members are shown as "students" in the app. */
class MemberController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:members,email'],
            'phone' => ['nullable', 'string', 'max:50'],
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
