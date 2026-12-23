<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_can_be_edited_and_description_is_returned_in_list(): void
    {
        $this->actingAs(User::factory()->create());
        $class = SchoolClass::create(['name' => 'Original', 'description' => 'Before']);

        $this->putJson("/api/classes/{$class->id}", [
            'name' => 'Updated',
            'description' => 'After',
        ])->assertOk();

        $this->getJson('/api/classes')->assertOk()->assertJsonFragment([
            'id' => $class->id,
            'name' => 'Updated',
            'description' => 'After',
        ]);
        $this->putJson("/api/classes/{$class->id}", ['name' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseHas('classes', ['id' => $class->id, 'name' => 'Updated']);
    }

    public function test_delete_requires_the_class_name_and_keeps_students(): void
    {
        $this->actingAs(User::factory()->create());
        $class = SchoolClass::create(['name' => 'Reading']);
        $member = Member::create(['name' => 'Student', 'joined_on' => '2026-01-01']);
        $class->members()->attach($member);

        $this->deleteJson("/api/classes/{$class->id}", ['name' => 'Wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseHas('classes', ['id' => $class->id]);

        $this->deleteJson("/api/classes/{$class->id}", ['name' => 'Reading'])->assertNoContent();
        $this->assertDatabaseMissing('classes', ['id' => $class->id]);
        $this->assertDatabaseMissing('class_enrollments', ['class_id' => $class->id]);
        $this->assertDatabaseHas('members', ['id' => $member->id]);
    }

    public function test_class_management_requires_authentication(): void
    {
        $class = SchoolClass::create(['name' => 'Reading']);

        $this->putJson("/api/classes/{$class->id}", ['name' => 'Changed'])->assertUnauthorized();
        $this->deleteJson("/api/classes/{$class->id}", ['name' => 'Reading'])->assertUnauthorized();
    }
}
