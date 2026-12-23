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
        // [title, author]
        ['The Hobbit', 'J.R.R. Tolkien'],
        ['Pride and Prejudice', 'Jane Austen'],
        ['To Kill a Mockingbird', 'Harper Lee'],
        ['1984', 'George Orwell'],
        ['The Great Gatsby', 'F. Scott Fitzgerald'],
        ['Jane Eyre', 'Charlotte Brontë'],
        ['Things Fall Apart', 'Chinua Achebe'],
        ['One Hundred Years of Solitude', 'Gabriel García Márquez'],
        ['The Remains of the Day', 'Kazuo Ishiguro'],
        ['Beloved', 'Toni Morrison'],
        ['A Brief History of Time', 'Stephen Hawking'],
        ['The Selfish Gene', 'Richard Dawkins'],
        ['Cosmos', 'Carl Sagan'],
        ['The Gene', 'Siddhartha Mukherjee'],
        ['Silent Spring', 'Rachel Carson'],
        ['The Origin of Species', 'Charles Darwin'],
        ['Sapiens', 'Yuval Noah Harari'],
        ['Guns, Germs, and Steel', 'Jared Diamond'],
        ['The Diary of a Young Girl', 'Anne Frank'],
        ['SPQR', 'Mary Beard'],
        ['Leaves of Grass', 'Walt Whitman'],
        ['The Collected Poems', 'Sylvia Plath'],
        ['Milk and Honey', 'Rupi Kaur'],
        ['Ariel', 'Sylvia Plath'],
        ['The Very Hungry Caterpillar', 'Eric Carle'],
        ['Where the Wild Things Are', 'Maurice Sendak'],
        ['Charlotte\'s Web', 'E.B. White'],
        ['Matilda', 'Roald Dahl'],
        ['The Gruffalo', 'Julia Donaldson'],
        ['Atomic Habits', 'James Clear'],
        ['Thinking, Fast and Slow', 'Daniel Kahneman'],
        ['Quiet', 'Susan Cain'],
        ['Educated', 'Tara Westover'],
        ['Long Walk to Freedom', 'Nelson Mandela'],
        ['Steve Jobs', 'Walter Isaacson'],
        // Recent arrivals (shown as "new titles" on the dashboard).
        ['Tomorrow, and Tomorrow, and Tomorrow', 'Gabrielle Zevin'],
        ['Lessons in Chemistry', 'Bonnie Garmus'],
        ['The Song of Achilles', 'Madeline Miller'],
        ['Braiding Sweetgrass', 'Robin Wall Kimmerer'],
        ['The Sun and Her Flowers', 'Rupi Kaur'],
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

            $book = new Book(['title' => $b[0], 'author' => $b[1]]);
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
        // Oldest first so copy availability is tracked over time.
        $borrowDates = collect(range(1, 320))
            ->map(fn () => $this->randomBorrowDate())
            ->sort()
            ->values();

        foreach ($borrowDates as $borrowedAt) {
            $book = $this->pickBook($books);
            $dueOn = $borrowedAt->copy()->addDays(self::LOAN_DAYS)->startOfDay();
            $returnedAt = $this->randomReturn($borrowedAt, $dueOn, $today);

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
