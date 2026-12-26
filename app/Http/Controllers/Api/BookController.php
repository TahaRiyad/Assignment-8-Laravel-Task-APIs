<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $books = Book::query()
            ->with('category')
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search));
                $query->where('title', 'like', "%{$escaped}%");
            })
            ->when(
                $validated['category_id'] ?? null,
                fn ($query, int $categoryId) => $query->where('category_id', $categoryId)
            )
            ->latest()
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Books retrieved successfully.',
            'data' => BookResource::collection($books->items()),
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
            'links' => [
                'first' => $books->url(1),
                'last' => $books->url($books->lastPage()),
                'prev' => $books->previousPageUrl(),
                'next' => $books->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $book = Book::create($this->validateBook($request))->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Book created successfully.',
            'data' => new BookResource($book),
        ], 201);
    }

    public function show(Book $book): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Book retrieved successfully.',
            'data' => new BookResource($book->load('category')),
        ]);
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $book->update($this->validateBook($request));

        return response()->json([
            'success' => true,
            'message' => 'Book updated successfully.',
            'data' => new BookResource($book->fresh()->load('category')),
        ]);
    }

    public function destroy(Book $book): JsonResponse
    {
        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Book deleted successfully.',
            'data' => null,
        ]);
    }

    private function validateBook(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'author' => ['required', 'string', 'min:2', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ]);

        $validated['title'] = trim($validated['title']);
        $validated['author'] = trim($validated['author']);
        $validated['price'] = round((float) $validated['price'], 2);

        return $validated;
    }
}
