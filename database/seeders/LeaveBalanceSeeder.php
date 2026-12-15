<?php

namespace Database\Seeders;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Database\Seeder;

class LeaveBalanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $year = (int) date('Y');
        $users = User::all();
        $leaveTypes = LeaveType::all();

        foreach ($users as $user) {
            foreach ($leaveTypes as $type) {
                // Determine approved used days for this type in current year
                $usedDays = LeaveRequest::where('user_id', $user->id)
                    ->where(function ($q) use ($type) {
                        $q->where('leave_type_id', $type->id)
                            ->orWhere('leave_type', $type->name);
                    })
                    ->where('status', 'approved')
                    ->whereYear('start_date', $year)
                    ->sum('total_days');

                $broughtForward = 0;
                if ($type->code === 'CR') {
                    // Seed realistic brought forward from old paper leave book record
                    $broughtForward = ($user->id % 2 === 0) ? 4 : 2;
                }

                LeaveBalance::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'leave_type_id' => $type->id,
                        'year' => $year,
                    ],
                    [
                        'entitlement' => $type->days_allowed,
                        'brought_forward' => $broughtForward,
                        'used' => $usedDays,
                        'notes' => 'Disahkan daripada Rekod Buku Perkhidmatan & Cuti MDBB.',
                    ]
                );
            }
        }
    }
}
