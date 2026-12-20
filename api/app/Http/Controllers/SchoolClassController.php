<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SchoolClassController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'teacher' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
        // The browser sends an ISO time with an offset; store it in the app's timezone.
        $data['starts_at'] = Carbon::parse($data['starts_at'])->setTimezone(config('app.timezone'));

        return response()->json(SchoolClass::create($data), 201);
    }
}
