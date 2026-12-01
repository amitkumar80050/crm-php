<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\Stage;
use App\Models\Team;
use App\Models\TeamChannel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@crm.local'],
            [
                'user_id' => 'USR-ADMIN-001',
                'name' => 'Admin User',
                'password' => Hash::make('Admin@123'),
                'role' => 'admin',
                'phone' => '9999999999',
                'department' => 'Management',
                'is_active' => true,
                'status' => 'active',
                'email_verified' => true,
                'email_verified_at' => now(),
            ]
        );

        $manager = User::updateOrCreate(
            ['email' => 'manager@crm.local'],
            [
                'user_id' => 'USR-MGR-001',
                'name' => 'Manager User',
                'password' => Hash::make('Manager@123'),
                'role' => 'manager',
                'phone' => '9999999998',
                'department' => 'Sales',
                'is_active' => true,
                'status' => 'active',
                'email_verified' => true,
                'email_verified_at' => now(),
                'created_by' => $admin->id,
            ]
        );

        $telecaller = User::updateOrCreate(
            ['email' => 'telecaller@crm.local'],
            [
                'user_id' => 'USR-TEL-001',
                'name' => 'Telecaller User',
                'password' => Hash::make('User@123'),
                'role' => 'telecaller',
                'phone' => '9999999997',
                'department' => 'Sales',
                'is_active' => true,
                'status' => 'active',
                'email_verified' => true,
                'email_verified_at' => now(),
                'created_by' => $admin->id,
            ]
        );

        $team = Team::updateOrCreate(
            ['code' => 'TEAM-ALPHA'],
            [
                'name' => 'Alpha Sales Team',
                'name_key' => 'alpha-sales-team',
                'department' => 'Sales',
                'description' => 'Primary construction sales team',
                'team_lead_id' => $manager->id,
                'status' => 'active',
                'created_by' => $admin->id,
            ]
        );

        $team->members()->syncWithoutDetaching([$manager->id, $telecaller->id]);

        TeamChannel::firstOrCreate(
            ['team_id' => $team->id, 'name' => 'general'],
            ['created_by' => $admin->id]
        );

        $stages = [
            ['name' => 'New Lead', 'order' => 1, 'color' => '#3b82f6'],
            ['name' => 'Contacted', 'order' => 2, 'color' => '#8b5cf6'],
            ['name' => 'Site Visit Scheduled', 'order' => 3, 'color' => '#f59e0b'],
            ['name' => 'Proposal Sent', 'order' => 4, 'color' => '#06b6d4'],
            ['name' => 'Negotiation', 'order' => 5, 'color' => '#ec4899'],
            ['name' => 'Closed Won', 'order' => 6, 'color' => '#10b981'],
            ['name' => 'Closed Lost', 'order' => 7, 'color' => '#ef4444'],
        ];

        $firstStage = null;
        foreach ($stages as $s) {
            $stage = Stage::updateOrCreate(
                ['name' => $s['name']],
                ['order' => $s['order'], 'color' => $s['color'], 'is_active' => true]
            );
            $firstStage ??= $stage;
        }

        Lead::updateOrCreate(
            ['lead_code' => 'LD-1001'],
            [
                'name' => 'Apex Builders',
                'company' => 'Apex Constructions Pvt Ltd',
                'email' => 'contact@apexbuilders.example',
                'phone' => '9876543210',
                'address_city' => 'Mumbai',
                'address_state' => 'MH',
                'address_country' => 'India',
                'source' => 'website',
                'status' => 'new',
                'assigned_to' => $telecaller->id,
                'created_by' => $admin->id,
                'current_stage_id' => $firstStage->id,
                'team_id' => $team->id,
                'project_value' => 2500000,
                'pipeline_stage' => 'New Lead',
            ]
        );
    }
}
