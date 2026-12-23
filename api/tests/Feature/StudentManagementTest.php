<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_detail_includes_classes_and_only_their_loans(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Member::create(['name' => 'Student', 'email' => 'student@example.com', 'notes' => 'Ask for large print', 'joined_on' => '2026-01-01']);
        $other = Member::create(['name' => 'Other', 'joined_on' => '2026-01-01']);
        $class = SchoolClass::create(['name' => 'Reading']);
        $class->members()->attach($student);
        $book = Book::create(['title' => 'A book', 'author' => 'Author']);
        $returned = Loan::create([
            'book_id' => $book->id, 'member_id' => $student->id,
            'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15', 'returned_at' => '2026-01-10 10:00:00',
        ]);
        $active = Loan::create([
            'book_id' => $book->id, 'member_id' => $student->id,
            'borrowed_at' => '2026-02-01 10:00:00', 'due_on' => '2026-02-15',
        ]);
        Loan::create([
            'book_id' => $book->id, 'member_id' => $other->id,
            'borrowed_at' => '2026-03-01 10:00:00', 'due_on' => '2026-03-15',
        ]);

        $this->getJson("/api/members/{$student->id}")
            ->assertOk()
            ->assertJsonPath('email', 'student@example.com')
            ->assertJsonPath('notes', 'Ask for large print')
            ->assertJsonPath('joinedOn', '2026-01-01')
            ->assertJsonPath('classes.0.name', 'Reading')
            ->assertJsonCount(2, 'loans')
            ->assertJsonPath('loans.0.id', $active->id)
            ->assertJsonPath('loans.0.returnedAt', null)
            ->assertJsonPath('loans.1.id', $returned->id)
            ->assertJsonPath('loans.1.title', 'A book')
            ->assertJsonPath('loans.1.dueOn', '2026-01-15');
    }

    public function test_student_can_be_edited_and_validation_preserves_existing_data(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Member::create(['name' => 'Before', 'email' => 'before@example.com', 'notes' => 'Old note', 'joined_on' => '2026-01-01']);
        Member::create(['name' => 'Other', 'email' => 'other@example.com', 'joined_on' => '2026-01-01']);

        $this->putJson("/api/members/{$student->id}", [
            'name' => 'After', 'email' => 'before@example.com', 'phone' => '123', 'notes' => 'Needs a large-print copy',
        ])->assertOk()->assertJsonPath('name', 'After')->assertJsonPath('phone', '123')->assertJsonPath('notes', 'Needs a large-print copy');
        $this->putJson("/api/members/{$student->id}", [
            'name' => '', 'email' => 'other@example.com',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);
        $this->assertDatabaseHas('members', ['id' => $student->id, 'name' => 'After', 'phone' => '123', 'notes' => 'Needs a large-print copy']);
    }

    public function test_student_can_be_created_with_notes(): void
    {
        $this->actingAs(User::factory()->create());
        $class = SchoolClass::create(['name' => 'Reading']);

        $this->postJson('/api/members', [
            'name' => 'New Student',
            'notes' => 'Prefers audiobooks',
            'class_ids' => [$class->id],
        ])->assertCreated();

        $this->assertDatabaseHas('members', [
            'name' => 'New Student',
            'notes' => 'Prefers audiobooks',
        ]);
    }

    public function test_student_cannot_be_created_with_a_book_already_on_loan(): void
    {
        $this->actingAs(User::factory()->create());
        $class = SchoolClass::create(['name' => 'Reading']);
        $borrowed = Book::create(['title' => 'Unavailable']);
        Loan::create([
            'book_id' => $borrowed->id,
            'member_id' => null,
            'borrowed_at' => '2026-01-01 10:00:00',
            'due_on' => '2026-01-15',
        ]);

        $this->postJson('/api/members', [
            'name' => 'New Student',
            'class_ids' => [$class->id],
            'book_ids' => [$borrowed->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('book_ids');

        $this->assertDatabaseMissing('members', ['name' => 'New Student']);
        $this->assertDatabaseCount('loans', 1);
    }

    public function test_student_list_counts_only_current_loans(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Member::create(['name' => 'Student', 'joined_on' => '2026-01-01']);
        $other = Member::create(['name' => 'Other', 'joined_on' => '2026-01-01']);
        $class = SchoolClass::create(['name' => 'Reading']);
        $class->members()->attach([$student->id, $other->id]);
        $book = Book::create(['title' => 'A book']);
        foreach ([null, null, '2026-01-10 10:00:00'] as $returnedAt) {
            Loan::create([
                'book_id' => $book->id, 'member_id' => $student->id,
                'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15', 'returned_at' => $returnedAt,
            ]);
        }

        $this->getJson("/api/classes/{$class->id}/students")
            ->assertOk()
            ->assertJsonFragment(['id' => $student->id, 'name' => 'Student', 'onLoan' => 2])
            ->assertJsonFragment(['id' => $other->id, 'name' => 'Other', 'onLoan' => 0]);
    }

    public function test_all_students_includes_unassigned_and_multiclass_students_once(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Member::create(['name' => 'Zoe', 'joined_on' => '2026-01-01']);
        $unassigned = Member::create(['name' => 'Amy', 'joined_on' => '2026-01-01']);
        $first = SchoolClass::create(['name' => 'Reading']);
        $second = SchoolClass::create(['name' => 'Writing']);
        $first->members()->attach($student);
        $second->members()->attach($student);
        $book = Book::create(['title' => 'A book']);
        foreach ([null, '2026-01-10 10:00:00'] as $returnedAt) {
            Loan::create([
                'book_id' => $book->id, 'member_id' => $student->id,
                'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15', 'returned_at' => $returnedAt,
            ]);
        }

        $this->getJson('/api/members')
            ->assertOk()
            ->assertExactJson([
                ['id' => $unassigned->id, 'name' => 'Amy', 'onLoan' => 0],
                ['id' => $student->id, 'name' => 'Zoe', 'onLoan' => 1],
            ]);
    }

    public function test_delete_requires_exact_name_and_anonymizes_loans(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Member::create(['name' => 'Student', 'joined_on' => '2026-01-01']);
        $class = SchoolClass::create(['name' => 'Reading']);
        $class->members()->attach($student);
        $book = Book::create(['title' => 'A book']);
        $loan = Loan::create([
            'book_id' => $book->id, 'member_id' => $student->id,
            'borrowed_at' => '2026-01-01 10:00:00', 'due_on' => '2026-01-15',
        ]);

        $this->deleteJson("/api/members/{$student->id}", ['name' => 'student'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'member_id' => $student->id]);
        $this->deleteJson("/api/members/{$student->id}", ['name' => 'Student'])->assertNoContent();
        $this->assertDatabaseMissing('members', ['id' => $student->id]);
        $this->assertDatabaseMissing('class_enrollments', ['member_id' => $student->id]);
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'member_id' => null, 'returned_at' => null]);
    }

    public function test_student_management_requires_authentication(): void
    {
        $student = Member::create(['name' => 'Student', 'joined_on' => '2026-01-01']);
        $this->getJson('/api/members')->assertUnauthorized();
        $this->getJson("/api/members/{$student->id}")->assertUnauthorized();
        $this->putJson("/api/members/{$student->id}", ['name' => 'Changed'])->assertUnauthorized();
        $this->deleteJson("/api/members/{$student->id}", ['name' => 'Student'])->assertUnauthorized();
    }
}
