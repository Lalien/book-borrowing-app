<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Only name and description come from the add form; the rest stay at their
        // column defaults (teacher and starts_at null, 60 minutes, capacity 15).
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json(SchoolClass::create($data), 201);
    }
}
