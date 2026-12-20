<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\SchoolClass;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample library data. All dates are relative to "now" so the dashboard
 * always has activity for today and this week.
 */
class LibrarySeeder extends Seeder
{
    private const LOAN_DAYS = 14;

    private const BOOKS = [
        // [title, author, genre, copies]
        ['The Hobbit', 'J.R.R. Tolkien', 'Fiction', 4],
        ['Pride and Prejudice', 'Jane Austen', 'Fiction', 3],
        ['To Kill a Mockingbird', 'Harper Lee', 'Fiction', 3],
        ['1984', 'George Orwell', 'Fiction', 3],
        ['The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 2],
        ['Jane Eyre', 'Charlotte Brontë', 'Fiction', 2],
        ['Things Fall Apart', 'Chinua Achebe', 'Fiction', 2],
        ['One Hundred Years of Solitude', 'Gabriel García Márquez', 'Fiction', 2],
        ['The Remains of the Day', 'Kazuo Ishiguro', 'Fiction', 2],
        ['Beloved', 'Toni Morrison', 'Fiction', 2],
        ['A Brief History of Time', 'Stephen Hawking', 'Science', 3],
        ['The Selfish Gene', 'Richard Dawkins', 'Science', 2],
        ['Cosmos', 'Carl Sagan', 'Science', 3],
        ['The Gene', 'Siddhartha Mukherjee', 'Science', 2],
        ['Silent Spring', 'Rachel Carson', 'Science', 2],
        ['The Origin of Species', 'Charles Darwin', 'Science', 1],
        ['Sapiens', 'Yuval Noah Harari', 'History', 4],
        ['Guns, Germs, and Steel', 'Jared Diamond', 'History', 2],
        ['The Diary of a Young Girl', 'Anne Frank', 'History', 3],
        ['SPQR', 'Mary Beard', 'History', 2],
        ['Leaves of Grass', 'Walt Whitman', 'Poetry', 2],
        ['The Collected Poems', 'Sylvia Plath', 'Poetry', 1],
        ['Milk and Honey', 'Rupi Kaur', 'Poetry', 3],
        ['Ariel', 'Sylvia Plath', 'Poetry', 1],
        ['The Very Hungry Caterpillar', 'Eric Carle', 'Children', 5],
        ['Where the Wild Things Are', 'Maurice Sendak', 'Children', 4],
        ['Charlotte\'s Web', 'E.B. White', 'Children', 4],
        ['Matilda', 'Roald Dahl', 'Children', 4],
        ['The Gruffalo', 'Julia Donaldson', 'Children', 3],
        ['Atomic Habits', 'James Clear', 'Self-help', 4],
        ['Thinking, Fast and Slow', 'Daniel Kahneman', 'Self-help', 2],
        ['Quiet', 'Susan Cain', 'Self-help', 2],
        ['Educated', 'Tara Westover', 'Biography', 3],
        ['Long Walk to Freedom', 'Nelson Mandela', 'Biography', 2],
        ['Steve Jobs', 'Walter Isaacson', 'Biography', 2],
        // Recent arrivals (shown as "new titles" on the dashboard).
        ['Tomorrow, and Tomorrow, and Tomorrow', 'Gabrielle Zevin', 'Fiction', 2],
        ['Lessons in Chemistry', 'Bonnie Garmus', 'Fiction', 2],
        ['The Song of Achilles', 'Madeline Miller', 'Fiction', 2],
        ['Braiding Sweetgrass', 'Robin Wall Kimmerer', 'Science', 2],
        ['The Sun and Her Flowers', 'Rupi Kaur', 'Poetry', 2],
    ];

    private const NEW_ARRIVALS = 5;

    private const CLASSES = [
        // [name, teacher, minutes, capacity]
        ['Creative Writing', 'Ms. Okafor', 90, 12],
        ['Poetry Circle', 'Mr. Lindqvist', 60, 10],
        ['Story Time for Kids', 'Ms. Patel', 45, 20],
        ['Book Club: Fiction', 'Mr. Reyes', 60, 15],
        ['Research Skills 101', 'Dr. Chen', 75, 12],
        ['Coding for Beginners', 'Mr. Adeyemi', 90, 10],
        ['Local History Talk', 'Mrs. Novak', 60, 25],
        ['Reading Buddies', 'Ms. Haddad', 45, 16],
    ];

    public function run(): void
    {
        fake()->seed(2026);
        mt_srand(2026);

        $books = $this->seedBooks();
        $members = $this->seedMembers();
        $this->seedLoans($books, $members);
        $this->seedClasses($members);
    }

    /** @return \Illuminate\Support\Collection<int, Book> */
    private function seedBooks()
    {
        $count = count(self::BOOKS);

        return collect(self::BOOKS)->map(function (array $b, int $i) use ($count) {
            $isNew = $i >= $count - self::NEW_ARRIVALS;
            $addedAt = $isNew ? now()->subDays(mt_rand(0, 5)) : now()->subMonths(mt_rand(3, 18));

            $book = new Book(['title' => $b[0], 'author' => $b[1], 'genre' => $b[2], 'total_copies' => $b[3]]);
            $book->created_at = $addedAt;
            $book->updated_at = $addedAt;
            $book->save();

            return $book;
        });
    }

    /** @return \Illuminate\Support\Collection<int, Member> */
    private function seedMembers()
    {
        return collect(range(1, 60))->map(function (int $i) {
            // About a third joined this month, the rest over the past two years.
            $joined = $i <= 20
                ? now()->startOfMonth()->addDays(mt_rand(0, max(0, now()->day - 1)))
                : now()->subDays(mt_rand(30, 730));

            return Member::create([
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
                'phone' => fake()->phoneNumber(),
                'joined_on' => $joined->toDateString(),
            ]);
        });
    }

    private function seedLoans($books, $members): void
    {
        $today = today();
        $openLoans = []; // book_id => number of copies currently out

        // Oldest first so copy availability is tracked over time.
        $borrowDates = collect(range(1, 320))
            ->map(fn () => $this->randomBorrowDate())
            ->sort()
            ->values();

        foreach ($borrowDates as $borrowedAt) {
            $book = $this->pickBook($books);
            $out = $openLoans[$book->id] ?? 0;
            if ($out >= $book->total_copies) {
                continue; // no copy on the shelf
            }

            $dueOn = $borrowedAt->copy()->addDays(self::LOAN_DAYS)->startOfDay();
            $returnedAt = $this->randomReturn($borrowedAt, $dueOn, $today);

            if ($returnedAt === null) {
                $openLoans[$book->id] = $out + 1;
            }

            Loan::create([
                'book_id' => $book->id,
                'member_id' => $members->random()->id,
                'borrowed_at' => $borrowedAt,
                'due_on' => $dueOn->toDateString(),
                'returned_at' => $returnedAt,
            ]);
        }
    }

    /** Borrow dates over the past 60 days; busier on Saturdays. */
    private function randomBorrowDate(): Carbon
    {
        do {
            $date = today()->subDays(mt_rand(0, 59));
        } while (! $date->isSaturday() && mt_rand(1, 100) <= 25);

        $date->setTime(mt_rand(9, 18), mt_rand(0, 59));

        // Keep today's loans in the past so they're not "from the future".
        return $date->isFuture() ? now()->subMinutes(mt_rand(1, 120)) : $date;
    }

    /** Some titles are much more popular than others. */
    private function pickBook($books): Book
    {
        $popular = ['The Hobbit', 'Sapiens', 'Atomic Habits', 'Matilda', 'The Very Hungry Caterpillar'];

        return mt_rand(1, 100) <= 30
            ? $books->firstWhere('title', $popular[array_rand($popular)])
            : $books->random();
    }

    private function randomReturn(Carbon $borrowedAt, Carbon $dueOn, Carbon $today): ?Carbon
    {
        if ($dueOn->lt($today)) {
            // Past due date: most came back, about 1 in 25 is overdue.
            if (mt_rand(1, 100) <= 4) {
                return null;
            }
            $returned = $borrowedAt->copy()->addDays(mt_rand(2, self::LOAN_DAYS + 4));
        } else {
            // Not yet due: about a third already returned.
            if (mt_rand(1, 100) > 35) {
                return null;
            }
            $returned = $borrowedAt->copy()->addDays(mt_rand(1, max(1, $borrowedAt->diffInDays($today))));
        }

        $returned->setTime(mt_rand(9, 18), mt_rand(0, 59));

        return $returned->isFuture() ? now()->subMinutes(mt_rand(1, 60)) : $returned;
    }

    private function seedClasses($members): void
    {
        $slots = [10, 14, 16, 18];

        // Sessions from two weeks ago to two weeks ahead.
        for ($offset = -14; $offset <= 14; $offset++) {
            $day = today()->addDays($offset);

            // Today always has three classes, spread around the current time.
            $perDay = $offset === 0 ? 3 : (mt_rand(1, 100) <= 70 ? 1 : 0);
            $hours = $offset === 0
                ? [max(9, now()->hour - 3), min(19, now()->hour + 2), min(20, now()->hour + 4)]
                : collect($slots)->random($perDay)->all();

            foreach (array_slice((array) $hours, 0, $perDay) as $hour) {
                [$name, $teacher, $minutes, $capacity] = self::CLASSES[array_rand(self::CLASSES)];

                $class = SchoolClass::create([
                    'name' => $name,
                    'teacher' => $teacher,
                    'starts_at' => $day->copy()->setTime($hour, 0),
                    'duration_minutes' => $minutes,
                    'capacity' => $capacity,
                ]);

                $isPast = $class->starts_at->isPast();
                $enrolled = $members->random(mt_rand(4, $capacity));

                $class->members()->attach(
                    $enrolled->mapWithKeys(fn (Member $m) => [
                        $m->id => ['attended' => $isPast ? mt_rand(1, 100) <= 88 : null],
                    ])->all()
                );
            }
        }
    }
}
