<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Members are shown as "students" in the app. */
class MemberController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:members,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'joined_on' => ['nullable', 'date'],
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'distinct', Rule::exists('classes', 'id')],
        ]);
        $data['joined_on'] ??= today();
        $classIds = $data['class_ids'];
        unset($data['class_ids']);

        $member = DB::transaction(function () use ($data, $classIds): Member {
            $member = Member::create($data);
            $member->classes()->attach($classIds);

            return $member->load('classes');
        });

        return response()->json($member, 201);
    }
}
