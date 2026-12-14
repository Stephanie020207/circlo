<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    public function test_invalid_profile_fields_are_returned_to_the_form_with_field_errors(): void
    {
        $student = User::factory()->make([
            'name' => 'Alya Putri',
            'email' => 'alya@example.test',
        ]);
        $student->forceFill([
            'role' => 'admin',
            'student_id' => '5026241010',
            'phone_number' => '0812-3456-7890',
            'campus_pickup_point' => 'ITS Library, main entrance',
        ]);

        $response = $this->actingAs($student)
            ->from(route('profile.edit'))
            ->followingRedirects()
            ->put(route('profile.update'), [
                'name' => '',
                'email' => '',
                'phone_number' => '',
                'campus_pickup_point' => $student->campus_pickup_point,
                'about' => '',
            ]);

        $response
            ->assertOk()
            ->assertSee('Enter your full name.')
            ->assertSee('Enter a phone number so borrowers can reach you.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('border-[#e34d43]', false);
    }
}
