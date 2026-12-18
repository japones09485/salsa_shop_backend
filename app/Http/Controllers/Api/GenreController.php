<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GenreResource;
use App\Models\Genre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class GenreController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return GenreResource::collection(Genre::orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $genre = Genre::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
        ]);

        return (new GenreResource($genre))->response()->setStatusCode(201);
    }

    public function update(Request $request, Genre $genre): GenreResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $genre->update([
            'name' => $data['name'],
            'slug' => $data['name'] === $genre->name ? $genre->slug : $this->uniqueSlug($data['name'], $genre->id),
        ]);

        return new GenreResource($genre);
    }

    public function destroy(Genre $genre): JsonResponse
    {
        $genre->delete();

        return response()->json(null, 204);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Genre::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
