<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            [
                'email' => 'admin@luckyforge.local',
                'employee_code' => 'ADV-EMP-001',
                'first_name' => 'Aarav',
                'last_name' => 'Sharma',
                'department' => 'Administration',
                'department_code' => 'ADM',
                'designation' => 'System Admin',
                'designation_code' => 'SYS-ADMIN',
            ],
            [
                'email' => 'rohan.verma@luckyforge.local',
                'employee_code' => 'ADV-EMP-002',
                'first_name' => 'Rohan',
                'last_name' => 'Verma',
                'department' => 'Projects',
                'department_code' => 'PROJ',
                'designation' => 'Project Manager',
                'designation_code' => 'PROJ-MGR',
            ],
            [
                'email' => 'pooja.patel@luckyforge.local',
                'employee_code' => 'ADV-EMP-003',
                'first_name' => 'Pooja',
                'last_name' => 'Patel',
                'department' => 'Sales',
                'department_code' => 'SALES',
                'designation' => 'Sales Lead',
                'designation_code' => 'SALES-LEAD',
            ],
            [
                'email' => 'vikram.malhotra@luckyforge.local',
                'employee_code' => 'ADV-EMP-004',
                'first_name' => 'Vikram',
                'last_name' => 'Malhotra',
                'department' => 'Quality Assurance',
                'department_code' => 'QA',
                'designation' => 'Quality Inspector',
                'designation_code' => 'QC-INSP',
            ],
            [
                'email' => 'sneha.kulkarni@luckyforge.local',
                'employee_code' => 'ADV-EMP-005',
                'first_name' => 'Sneha',
                'last_name' => 'Kulkarni',
                'department' => 'Human Resources',
                'department_code' => 'HR',
                'designation' => 'HR Manager',
                'designation_code' => 'HR-MGR',
            ],
            [
                'email' => 'amit.tiwari@luckyforge.local',
                'employee_code' => 'ADV-EMP-006',
                'first_name' => 'Amit',
                'last_name' => 'Tiwari',
                'department' => 'Warehouse',
                'department_code' => 'WH',
                'designation' => 'Warehouse Officer',
                'designation_code' => 'WH-OFF',
            ],
            [
                'email' => 'rajesh.deshmukh@luckyforge.local',
                'employee_code' => 'ADV-EMP-007',
                'first_name' => 'Rajesh',
                'last_name' => 'Deshmukh',
                'department' => 'Production',
                'department_code' => 'PROD',
                'designation' => 'Production Lead',
                'designation_code' => 'PROD-LEAD',
            ],
        ];

        $adminEmployee = null;

        foreach ($employees as $attributes) {
            $user = User::where('email', $attributes['email'])->firstOrFail();
            $department = Department::updateOrCreate(
                ['code' => $attributes['department_code']],
                ['name' => $attributes['department'], 'is_active' => true]
            );
            $designation = Designation::updateOrCreate(
                ['department_id' => $department->id, 'code' => $attributes['designation_code']],
                ['name' => $attributes['designation'], 'is_active' => true]
            );

            $employee = Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_code' => $attributes['employee_code'],
                    'first_name' => $attributes['first_name'],
                    'last_name' => $attributes['last_name'],
                    'email' => $user->email,
                    'department_id' => $department->id,
                    'designation_id' => $designation->id,
                    'reporting_manager_id' => $adminEmployee?->id,
                    'date_of_joining' => now()->toDateString(),
                    'employment_type' => 'full_time',
                    'status' => 'active',
                ]
            );

            if ($attributes['email'] === 'admin@luckyforge.local') {
                $adminEmployee = $employee;
            }
        }
    }
}
