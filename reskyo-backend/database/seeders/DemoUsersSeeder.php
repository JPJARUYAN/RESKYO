<?php

namespace Database\Seeders;

use App\Models\Resident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $cdrrmo = User::firstOrCreate(
            ['email' => 'admin@reskyo.test'],
            [
                'name' => 'CDRRMO Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CDRRMO,
            ]
        );
        $cdrrmo->update(['role' => User::ROLE_CDRRMO, 'is_active' => true]);

        $resident = User::firstOrCreate(
            ['email' => 'resident@reskyo.test'],
            [
                'name' => 'Demo Resident',
                'password' => Hash::make('password'),
                'role' => User::ROLE_RESIDENT,
            ]
        );
        $resident->update(['role' => User::ROLE_RESIDENT]);

        Resident::firstOrCreate(
            ['user_id' => $resident->id],
            ['phone' => '09171234567', 'address' => 'Digos City']
        );

        $responder = User::firstOrCreate(
            ['email' => 'responder@reskyo.test'],
            [
                'name' => 'Demo Responder',
                'password' => Hash::make('password'),
                'role' => User::ROLE_VOLUNTEER_RESPONDER,
            ]
        );
        $responder->update(['role' => User::ROLE_VOLUNTEER_RESPONDER, 'is_active' => true]);

        $responderProfile = VolunteerResponder::firstOrCreate(
            ['user_id' => $responder->id],
            [
                'phone' => '09179876543',
                'skills' => ['first aid', 'search and rescue'],
                'availability_status' => 'available',
                'current_latitude' => 6.1064,
                'current_longitude' => 125.3576,
            ]
        );
        $responderProfile->update([
            'is_approved' => true,
            'approved_at' => now(),
            'current_latitude' => 6.1064,
            'current_longitude' => 125.3576,
        ]);
    }
}
