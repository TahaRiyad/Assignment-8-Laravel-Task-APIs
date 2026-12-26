<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [
                'Programming' => 'Books about software development and programming languages.',
                'Science' => 'Popular science and scientific thinking.',
                'History' => 'Historical events, people and civilizations.',
                'Literature' => 'Novels, stories and classic literature.',
                'Business' => 'Management, marketing and entrepreneurship.',
            ];

            $categoryIds = [];
            foreach ($categories as $name => $description) {
                $categoryIds[$name] = Category::updateOrCreate(
                    ['name' => $name],
                    ['description' => $description]
                )->id;
            }

            $books = [
                ['Clean Code', 'Robert C. Martin', 450, 'Programming'],
                ['The Pragmatic Programmer', 'David Thomas and Andrew Hunt', 520, 'Programming'],
                ['Laravel Up & Running', 'Matt Stauffer', 480, 'Programming'],
                ['A Brief History of Time', 'Stephen Hawking', 320, 'Science'],
                ['Sapiens', 'Yuval Noah Harari', 390, 'History'],
                ['The Guns of August', 'Barbara W. Tuchman', 360, 'History'],
                ['Pride and Prejudice', 'Jane Austen', 220, 'Literature'],
                ['The Great Gatsby', 'F. Scott Fitzgerald', 200, 'Literature'],
                ['Crime and Punishment', 'Fyodor Dostoevsky', 340, 'Literature'],
                ['Atomic Habits', 'James Clear', 380, 'Business'],
                ['The Lean Startup', 'Eric Ries', 410, 'Business'],
                ['Thinking, Fast and Slow', 'Daniel Kahneman', 430, 'Science'],
            ];

            foreach ($books as $index => [$title, $author, $price, $category]) {
                $book = Book::updateOrCreate(
                    ['title' => $title, 'author' => $author],
                    ['price' => $price, 'category_id' => $categoryIds[$category]]
                );

                $book->created_at = now()->subDays(20 - $index)->setTime(10 + ($index % 6), 15);
                $book->updated_at = $book->created_at;
                $book->save();
            }
        });
    }
}
