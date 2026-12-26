<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LibraryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_login_view_profile_and_logout(): void
    {
        $register = $this->postJson('/api/register', [
            'name' => 'Library User',
            'email' => 'user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $register->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'user@example.com')
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);

        $token = $register->json('data.token');

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.email', 'user@example.com');

        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $login = $this->postJson('/api/login', [
            'email' => 'USER@example.com',
            'password' => 'password123',
        ])->assertOk();

        $loginToken = $login->json('data.token');

        $this->withToken($loginToken)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->app['auth']->forgetGuards();

        $this->withToken($loginToken)
            ->getJson('/api/profile')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_registration_validation_and_duplicate_email_are_rejected(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', [
            'name' => 'A',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_books_and_categories_require_authentication(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->getJson('/api/books')->assertUnauthorized();
        $this->postJson('/api/categories', ['name' => 'Programming'])->assertUnauthorized();
        $this->postJson('/api/books', [])->assertUnauthorized();
    }

    public function test_category_crud_and_delete_block_when_it_has_books(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $created = $this->postJson('/api/categories', [
            'name' => 'Programming',
            'description' => 'Software development books.',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Programming')
            ->assertJsonPath('data.books_count', 0);

        $categoryId = $created->json('data.id');

        $this->postJson('/api/categories', ['name' => 'Programming'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.books_count', 0);

        $this->getJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('data.books', []);

        $this->putJson("/api/categories/{$categoryId}", [
            'name' => 'Software Development',
            'description' => 'Updated description.',
        ])->assertOk()->assertJsonPath('data.name', 'Software Development');

        Book::factory()->create(['category_id' => $categoryId]);

        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('categories', ['id' => $categoryId]);

        Book::query()->delete();

        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('message', 'Category deleted successfully.');

        $this->getJson("/api/categories/{$categoryId}")->assertNotFound();
    }

    public function test_book_crud_validation_search_filter_and_pagination(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $programming = Category::factory()->create(['name' => 'Programming']);
        $history = Category::factory()->create(['name' => 'History']);

        $created = $this->postJson('/api/books', [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'price' => 450,
            'category_id' => $programming->id,
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Clean Code')
            ->assertJsonPath('data.category.name', 'Programming');

        $bookId = $created->json('data.id');

        $this->postJson('/api/books', [
            'title' => '',
            'author' => '',
            'price' => -10,
            'category_id' => 999999,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'author', 'price', 'category_id']);

        Book::factory()->create([
            'title' => 'Clean Architecture',
            'category_id' => $programming->id,
        ]);
        Book::factory()->create([
            'title' => 'Sapiens',
            'category_id' => $history->id,
        ]);

        $this->getJson('/api/books?search=Clean')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/books?category_id={$history->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Sapiens');

        $this->getJson('/api/books?search=Clean&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/books?category_id=999999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->getJson("/api/books/{$bookId}")
            ->assertOk()
            ->assertJsonPath('data.author', 'Robert C. Martin');

        $this->patchJson("/api/books/{$bookId}", [
            'title' => 'Clean Code Handbook',
            'author' => 'Robert C. Martin',
            'price' => 475.50,
            'category_id' => $programming->id,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Clean Code Handbook')
            ->assertJsonPath('data.price', 475.5);

        $this->deleteJson("/api/books/{$bookId}")
            ->assertOk()
            ->assertJsonPath('message', 'Book deleted successfully.');

        $this->getJson("/api/books/{$bookId}")->assertNotFound();
    }

    public function test_unknown_api_endpoint_returns_json_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/unknown-endpoint')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }
}
