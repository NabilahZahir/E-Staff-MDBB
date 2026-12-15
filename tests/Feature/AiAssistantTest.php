<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\MdbbAiAssistantService;
use Carbon\Carbon;
use Livewire\Volt\Volt;

// ───────────────────────────────────────────────────────────────────────────
// ACCESS CONTROL
// ───────────────────────────────────────────────────────────────────────────

test('unauthenticated user cannot access ai assistant page', function () {
    $this->get(route('ai.assistant'))->assertRedirect(route('login'));
});

test('authenticated staff can access ai assistant page', function () {
    $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
    $response = $this->actingAs($staff)->get(route('ai.assistant'));
    $response->assertStatus(200);
    $response->assertSee('Pembantu Pintar MDBB');
    $response->assertSee('Assalamualaikum');
});

test('authenticated admin can access ai assistant page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $response = $this->actingAs($admin)->get(route('ai.assistant'));
    $response->assertStatus(200);
    $response->assertSee('Pembantu Pintar MDBB');
});

test('ai assistant page has no emojis', function () {
    $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
    $content = $this->actingAs($staff)->get(route('ai.assistant'))->getContent();
    $emojiPattern = '/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{1F600}-\x{1F64F}\x{1F680}-\x{1F6FF}]/u';
    expect(preg_match($emojiPattern, $content))->toBe(0);
});

// ───────────────────────────────────────────────────────────────────────────
// SERVICE: LEAVE BALANCE
// ───────────────────────────────────────────────────────────────────────────

test('service returns leave balance from leave_balances table', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $type = LeaveType::factory()->create(['name' => 'Cuti Rehat', 'code' => 'CR']);

    LeaveBalance::factory()->create([
        'user_id' => $user->id,
        'leave_type_id' => $type->id,
        'year' => now()->year,
        'entitlement' => 20,
        'brought_forward' => 2,
        'used' => 5,
    ]);

    $service = new MdbbAiAssistantService();
    $result = $service->getMyLeaveBalance($user);

    expect($result['total_remaining'])->toBe(17)
        ->and($result['total_used'])->toBe(5);
});

test('service returns fallback balance when no leave_balance records exist', function () {
    $user = User::factory()->create(['role' => 'staff', 'leave_balance' => 18]);

    $service = new MdbbAiAssistantService();
    $result = $service->getMyLeaveBalance($user);

    expect($result['total_remaining_days'])->toBe(18);
});

// ───────────────────────────────────────────────────────────────────────────
// SERVICE: LEAVE USAGE
// ───────────────────────────────────────────────────────────────────────────

test('service calculates approved leave usage for authenticated user only', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $otherUser = User::factory()->create(['role' => 'staff']);

    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => 'approved',
        'total_days' => 3,
        'start_date' => now()->startOfYear()->addDays(5),
        'end_date' => now()->startOfYear()->addDays(7),
    ]);

    // Another user's leave — should NOT be counted
    LeaveRequest::factory()->create([
        'user_id' => $otherUser->id,
        'status' => 'approved',
        'total_days' => 10,
        'start_date' => now()->startOfYear()->addDays(5),
        'end_date' => now()->startOfYear()->addDays(14),
    ]);

    $service = new MdbbAiAssistantService();
    $result = $service->getMyLeaveUsage($user);

    expect($result['total_used_days'])->toBeGreaterThanOrEqual(3)
        ->and($result['approved_requests_count'])->toBe(1);
});

// ───────────────────────────────────────────────────────────────────────────
// SERVICE: APPLICATION STATUS
// ───────────────────────────────────────────────────────────────────────────

test('service returns latest application status for authenticated user', function () {
    $user = User::factory()->create(['role' => 'staff']);

    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'leave_type' => 'Cuti Rehat',
        'status' => 'pending',
        'total_days' => 2,
        'start_date' => now()->addWeek(),
        'end_date' => now()->addWeek()->addDay(),
    ]);

    $service = new MdbbAiAssistantService();
    $result = $service->getMyApplicationStatus($user);

    expect($result['has_applications'])->toBeTrue()
        ->and($result['latest_application']['raw_status'])->toBe('pending')
        ->and($result['latest_application']['status'])->toBe('Menunggu Kelulusan');
});

test('service returns no applications message when user has none', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $service = new MdbbAiAssistantService();
    $result = $service->getMyApplicationStatus($user);

    expect($result['has_applications'])->toBeFalse();
});

// ───────────────────────────────────────────────────────────────────────────
// SERVICE: PUBLIC HOLIDAYS
// ───────────────────────────────────────────────────────────────────────────

test('service returns upcoming public holidays with correct structure', function () {
    $service = new MdbbAiAssistantService();
    $result = $service->getUpcomingPublicHolidays(3);

    expect($result)->toHaveKeys(['total_upcoming', 'nearest', 'holidays']);
    expect($result['holidays'])->toBeArray();

    if (! empty($result['holidays'])) {
        $h = $result['holidays'][0];
        expect($h)->toHaveKeys(['date', 'name', 'type', 'days_remaining']);
    }
});

test('upcoming holidays are sorted in ascending date order', function () {
    $service = new MdbbAiAssistantService();
    $holidays = $service->getUpcomingPublicHolidays(10)['holidays'];

    for ($i = 0; $i < count($holidays) - 1; $i++) {
        expect($holidays[$i]['iso_date'] <= $holidays[$i + 1]['iso_date'])->toBeTrue();
    }
});

// ───────────────────────────────────────────────────────────────────────────
// SERVICE: LEAVE TYPES
// ───────────────────────────────────────────────────────────────────────────

test('service returns active leave types from database', function () {
    LeaveType::factory()->create(['name' => 'Cuti Sakit', 'is_active' => true]);
    LeaveType::factory()->create(['name' => 'Cuti Kuarantin', 'is_active' => false]);

    $service = new MdbbAiAssistantService();
    $result = $service->getAvailableLeaveTypes();

    $names = array_column($result['types'], 'name');
    expect($names)->toContain('Cuti Sakit')
        ->not->toContain('Cuti Kuarantin');
});

// ───────────────────────────────────────────────────────────────────────────
// SERVICE: ADMIN STATISTICS
// ───────────────────────────────────────────────────────────────────────────

test('admin statistics are blocked for staff users', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $service = new MdbbAiAssistantService();
    $result = $service->getAdminLeaveStatistics($staff);

    expect($result)->toHaveKey('error')
        ->and($result['error'])->toContain('Akses Ditolak');
});

test('admin statistics are returned for admin users', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $service = new MdbbAiAssistantService();
    $result = $service->getAdminLeaveStatistics($admin);

    expect($result)->toHaveKeys(['year', 'total_applications', 'pending_applications', 'approved_applications']);
});

// ───────────────────────────────────────────────────────────────────────────
// INTENT ENGINE (LOCAL MALAY PARSER)
// ───────────────────────────────────────────────────────────────────────────

test('intent engine answers leave balance question in bahasa melayu', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $type = LeaveType::factory()->create(['name' => 'Cuti Rehat', 'code' => 'CR']);
    LeaveBalance::factory()->create([
        'user_id' => $user->id, 'leave_type_id' => $type->id,
        'year' => now()->year, 'entitlement' => 20, 'brought_forward' => 0, 'used' => 3,
    ]);

    $service = new MdbbAiAssistantService();
    $reply = $service->ask($user, 'Berapa baki cuti rehat saya?');

    expect($reply)->toContain('17')
        ->and($reply)->not->toMatch('/[\x{1F300}-\x{1F9FF}\x{1F600}-\x{1F64F}]/u');
});

test('intent engine blocks staff from accessing admin statistics', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $service = new MdbbAiAssistantService();
    $reply = $service->ask($staff, 'Tunjukkan statistik keseluruhan semua permohonan staf');

    expect(str_contains($reply, 'pentadbir') || str_contains($reply, 'Pentadbir') || str_contains($reply, 'kebenaran'))->toBeTrue();
});

test('intent engine answers public holiday question', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $service = new MdbbAiAssistantService();
    $reply = $service->ask($user, 'Cuti umum terdekat bila?');

    expect(str_contains($reply, 'cuti umum') || str_contains($reply, 'Cuti umum') || str_contains($reply, 'kalendar') || str_contains($reply, 'Tahun') || str_contains($reply, 'Hari'))->toBeTrue();
});

test('intent engine returns guidance for how to apply leave', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $service = new MdbbAiAssistantService();
    $reply = $service->ask($user, 'Bagaimana cara memohon cuti?');

    expect(str_contains($reply, 'Mohon Cuti') || str_contains($reply, 'langkah') || str_contains($reply, 'Log masuk'))->toBeTrue();
});

test('intent engine returns leave types from database', function () {
    $user = User::factory()->create(['role' => 'staff']);
    LeaveType::factory()->create(['name' => 'Cuti Bersalin', 'code' => 'CB', 'is_active' => true]);

    $service = new MdbbAiAssistantService();
    $reply = $service->ask($user, 'Apakah jenis cuti yang disediakan?');

    expect($reply)->toContain('Cuti Bersalin');
});

test('intent engine handles unknown questions gracefully', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $service = new MdbbAiAssistantService();
    $reply = $service->ask($user, 'Siapakah presiden Amerika?');

    expect(str_contains($reply, 'tidak memahami') || str_contains($reply, 'Maaf') || str_contains($reply, 'Sila'))->toBeTrue();
});

test('intent engine rejects empty message', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $service = new MdbbAiAssistantService();
    $reply = $service->ask($user, '   ');

    expect($reply)->toContain('Sila masukkan');
});

test('no emojis are present in any ai service response', function () {
    $user = User::factory()->create(['role' => 'staff', 'leave_balance' => 15]);
    $emojiPattern = '/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{1F600}-\x{1F64F}\x{1F680}-\x{1F6FF}]/u';

    $service = new MdbbAiAssistantService();

    $questions = [
        'Berapa baki cuti saya?',
        'Cuti umum terdekat bila?',
        'Apakah jenis cuti yang disediakan?',
        'Bagaimana cara memohon cuti?',
        'Assalamualaikum',
    ];

    foreach ($questions as $q) {
        $reply = $service->ask($user, $q);
        expect(preg_match($emojiPattern, $reply))->toBe(0, "Emoji found in reply to: {$q}");
    }
});

// ───────────────────────────────────────────────────────────────────────────
// LIVEWIRE VOLT COMPONENT
// ───────────────────────────────────────────────────────────────────────────

test('volt ai assistant component renders welcome message on mount', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $this->actingAs($user);

    Volt::test('ai-assistant')
        ->assertSee('Assalamualaikum dan selamat datang ke Pembantu Pintar MDBB');
});

test('volt ai assistant sends a message and receives a response', function () {
    $user = User::factory()->create(['role' => 'staff', 'leave_balance' => 20]);
    $this->actingAs($user);

    $component = Volt::test('ai-assistant')
        ->set('inputMessage', 'Assalamualaikum')
        ->call('sendMessage');

    expect($component->get('messages'))->toHaveCount(3); // welcome + user + AI reply
});

test('volt ai assistant reset conversation clears to only welcome message', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $this->actingAs($user);

    $component = Volt::test('ai-assistant')
        ->set('inputMessage', 'Hai')
        ->call('sendMessage')
        ->call('resetConversation');

    expect($component->get('messages'))->toHaveCount(1);
    expect($component->get('messages')[0]['role'])->toBe('assistant');
});

test('volt ai assistant ignores empty message submission', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $this->actingAs($user);

    $component = Volt::test('ai-assistant')
        ->set('inputMessage', '')
        ->call('sendMessage');

    expect($component->get('messages'))->toHaveCount(1); // only welcome message unchanged
});

test('admin suggested questions differ from staff suggested questions', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($staff);
    $staffComponent = Volt::test('ai-assistant');
    $staffSuggestions = $staffComponent->instance()->getSuggestedQuestions();

    $this->actingAs($admin);
    $adminComponent = Volt::test('ai-assistant');
    $adminSuggestions = $adminComponent->instance()->getSuggestedQuestions();

    $adminHasStatistik = in_array(true, array_map(
        fn ($s) => str_contains($s, 'statistik'),
        $adminSuggestions
    ));

    expect($adminHasStatistik)->toBeTrue();
    expect(count($staffSuggestions))->toBeGreaterThan(0);
});
