<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_detail_includes_its_loans_and_anonymous_students(): void
    {
        $this->actingAs(User::factory()->create());
        $book = Book::create(['title' => 'A book', 'author' => 'Author']);
        $otherBook = Book::create(['title' => 'Another book']);
        $student = Member::create(['name' => 'Student', 'joined_on' => '2026-01-01']);
        $returned = Loan::create([
            'book_id' => $book->id, 'member_id' => $student->id,
            'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15', 'returned_at' => '2026-01-10 10:00:00',
        ]);
        $active = Loan::create([
            'book_id' => $book->id, 'member_id' => null,
            'borrowed_at' => '2026-02-01 10:00:00', 'due_on' => '2026-02-15',
        ]);
        Loan::create([
            'book_id' => $otherBook->id, 'member_id' => $student->id,
            'borrowed_at' => '2026-03-01 10:00:00', 'due_on' => '2026-03-15',
        ]);

        $this->getJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('title', 'A book')
            ->assertJsonPath('author', 'Author')
            ->assertJsonPath('onLoan', 1)
            ->assertJsonCount(2, 'loans')
            ->assertJsonPath('loans.0.id', $active->id)
            ->assertJsonPath('loans.0.student', null)
            ->assertJsonPath('loans.0.returnedAt', null)
            ->assertJsonPath('loans.1.id', $returned->id)
            ->assertJsonPath('loans.1.student', 'Student')
            ->assertJsonPath('loans.1.dueOn', '2026-01-15')
            ->assertJsonPath('loans.1.returnedAt', '2026-01-10T10:00:00+00:00');
    }

    public function test_book_without_loans_is_available_and_missing_book_is_not_found(): void
    {
        $this->actingAs(User::factory()->create());
        $book = Book::create(['title' => 'Available']);

        $this->getJson("/api/books/{$book->id}")
            ->assertOk()->assertJsonPath('onLoan', 0)->assertJsonCount(0, 'loans');
        $this->getJson('/api/books/999999')->assertNotFound();
    }

    public function test_book_list_shows_the_active_loan_recipient(): void
    {
        $this->actingAs(User::factory()->create());
        $borrowed = Book::create(['title' => 'Borrowed']);
        $available = Book::create(['title' => 'Available']);
        $student = Member::create(['name' => 'Alex Reader', 'joined_on' => '2026-01-01']);
        Loan::create([
            'book_id' => $borrowed->id, 'member_id' => $student->id,
            'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15',
        ]);

        $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $borrowed->id,
                'title' => 'Borrowed',
                'onLoan' => 1,
                'loanedTo' => 'Alex Reader',
            ])
            ->assertJsonFragment([
                'id' => $available->id,
                'title' => 'Available',
                'onLoan' => 0,
                'loanedTo' => null,
            ]);
    }

    public function test_book_can_be_edited_and_deleted_only_without_loan_history(): void
    {
        $this->actingAs(User::factory()->create());
        $book = Book::create(['title' => 'Old title', 'author' => 'Old author']);

        $this->putJson("/api/books/{$book->id}", ['title' => 'New title', 'author' => null])
            ->assertOk()
            ->assertJsonPath('title', 'New title')
            ->assertJsonPath('author', null);

        $this->deleteJson("/api/books/{$book->id}", ['title' => 'new title'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
        $this->deleteJson("/api/books/{$book->id}", ['title' => 'New title'])->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_book_with_loan_history_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $book = Book::create(['title' => 'Borrowed book']);
        Loan::create([
            'book_id' => $book->id, 'member_id' => null,
            'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15',
        ]);

        $this->deleteJson("/api/books/{$book->id}", ['title' => $book->title])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('book');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_active_loan_can_be_marked_returned(): void
    {
        $this->actingAs(User::factory()->create());
        $book = Book::create(['title' => 'Returned book']);
        $student = Member::create(['name' => 'Alex Reader', 'joined_on' => '2026-01-01']);
        $loan = Loan::create([
            'book_id' => $book->id, 'member_id' => $student->id,
            'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15',
        ]);

        $response = $this->postJson("/api/books/{$book->id}/loans/{$loan->id}/return")
            ->assertOk()
            ->assertJsonPath('onLoan', 0)
            ->assertJsonPath('loanedTo', null)
            ->assertJsonPath('loans.0.student', 'Alex Reader');

        $this->assertNotNull($response->json('loans.0.returnedAt'));
        $this->assertNotNull($loan->fresh()->returned_at);
        $this->postJson("/api/books/{$book->id}/loans/{$loan->id}/return")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('loan');
    }

    public function test_book_detail_requires_authentication(): void
    {
        $book = Book::create(['title' => 'A book']);

        $this->getJson("/api/books/{$book->id}")->assertUnauthorized();
        $this->putJson("/api/books/{$book->id}", ['title' => 'Changed'])->assertUnauthorized();
        $this->deleteJson("/api/books/{$book->id}", ['title' => 'A book'])->assertUnauthorized();
        $loan = Loan::create([
            'book_id' => $book->id, 'member_id' => null,
            'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15',
        ]);
        $this->postJson("/api/books/{$book->id}/loans/{$loan->id}/return")->assertUnauthorized();
    }
}
