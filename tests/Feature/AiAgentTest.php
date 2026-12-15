<?php

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\MdbbAiAssistantService;

// ───────────────────────────────────────────────────────────────────────────
// AUTHENTICATION
// ───────────────────────────────────────────────────────────────────────────

test('unauthenticated user cannot access ai assistant page', function () {
    $this->get(route('ai.assistant'))->assertRedirect(route('login'));
});

test('unauthenticated user cannot access conversation api', function () {
    $this->getJson(route('ai.conversations.index'))->assertStatus(401);
});

// ───────────────────────────────────────────────────────────────────────────
// AI PAGE
// ───────────────────────────────────────────────────────────────────────────

test('ai assistant page loads successfully for authenticated staff', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $this->actingAs($staff)->get(route('ai.assistant'))->assertStatus(200);
});

test('ai assistant page loads successfully for authenticated admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('ai.assistant'))->assertStatus(200);
});

// ───────────────────────────────────────────────────────────────────────────
// CONVERSATIONS — LIST
// ───────────────────────────────────────────────────────────────────────────

test('staff can list their conversations', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    AiConversation::factory()->for($staff)->count(3)->create();

    $response = $this->actingAs($staff)->getJson(route('ai.conversations.index'));

    $response->assertStatus(200)
        ->assertJsonStructure(['data']);
});

test('listing conversations only returns the authenticated user conversations', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $other = User::factory()->create(['role' => 'staff']);

    AiConversation::factory()->for($staff)->count(2)->create();
    AiConversation::factory()->for($other)->count(5)->create();

    $response = $this->actingAs($staff)->getJson(route('ai.conversations.index'));
    $response->assertStatus(200);

    // The response is grouped by date; check none belong to $other
    $data = $response->json('data');
    $allIds = collect($data)
        ->flatMap(fn ($group) => $group['conversations'])
        ->pluck('id')
        ->all();

    $staffIds = AiConversation::where('user_id', $staff->id)->pluck('id')->all();
    expect($allIds)->each(fn ($id) => $id->toBeIn($staffIds));
});

// ───────────────────────────────────────────────────────────────────────────
// CONVERSATIONS — CREATE
// ───────────────────────────────────────────────────────────────────────────

test('staff can create new conversation', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $response = $this->actingAs($staff)->postJson(route('ai.conversations.store'));

    $response->assertStatus(201)
        ->assertJsonStructure(['data' => ['id', 'title', 'created_at']])
        ->assertJsonPath('data.title', 'Perbualan Baharu');

    $this->assertDatabaseHas('ai_conversations', [
        'user_id' => $staff->id,
        'title'   => 'Perbualan Baharu',
    ]);
});

// ───────────────────────────────────────────────────────────────────────────
// CONVERSATIONS — SHOW
// ───────────────────────────────────────────────────────────────────────────

test('staff can load a specific conversation with messages', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();
    AiMessage::factory()->for($conversation, 'conversation')->create(['role' => 'user', 'content' => 'Test']);
    AiMessage::factory()->for($conversation, 'conversation')->create(['role' => 'assistant', 'content' => 'Reply']);

    $response = $this->actingAs($staff)->getJson(route('ai.conversations.show', $conversation));

    $response->assertStatus(200)
        ->assertJsonStructure(['data' => ['id', 'title', 'messages']])
        ->assertJsonCount(2, 'data.messages');
});

test('staff cannot access another user conversation', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $other = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($other)->create();

    $this->actingAs($staff)->getJson(route('ai.conversations.show', $conversation))->assertStatus(403);
});

// ───────────────────────────────────────────────────────────────────────────
// CONVERSATIONS — UPDATE (RENAME)
// ───────────────────────────────────────────────────────────────────────────

test('staff can rename their conversation', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create(['title' => 'Lama']);

    $response = $this->actingAs($staff)->putJson(
        route('ai.conversations.update', $conversation),
        ['title' => 'Tajuk Baharu']
    );

    $response->assertStatus(200)
        ->assertJsonPath('data.title', 'Tajuk Baharu');

    $this->assertDatabaseHas('ai_conversations', [
        'id'    => $conversation->id,
        'title' => 'Tajuk Baharu',
    ]);
});

test('staff cannot rename another user conversation', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $other = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($other)->create();

    $this->actingAs($staff)->putJson(
        route('ai.conversations.update', $conversation),
        ['title' => 'Hacked']
    )->assertStatus(403);
});

test('renaming a conversation requires a title', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($staff)->putJson(
        route('ai.conversations.update', $conversation),
        ['title' => '']
    )->assertStatus(422);
});

test('renaming a conversation title cannot exceed 100 characters', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($staff)->putJson(
        route('ai.conversations.update', $conversation),
        ['title' => str_repeat('a', 101)]
    )->assertStatus(422);
});

// ───────────────────────────────────────────────────────────────────────────
// CONVERSATIONS — DELETE
// ───────────────────────────────────────────────────────────────────────────

test('staff can delete their conversation', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($staff)->deleteJson(route('ai.conversations.destroy', $conversation))
        ->assertStatus(200);

    $this->assertDatabaseMissing('ai_conversations', ['id' => $conversation->id]);
});

test('staff cannot delete another user conversation', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $other = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($other)->create();

    $this->actingAs($staff)->deleteJson(route('ai.conversations.destroy', $conversation))
        ->assertStatus(403);

    $this->assertDatabaseHas('ai_conversations', ['id' => $conversation->id]);
});

// ───────────────────────────────────────────────────────────────────────────
// MESSAGES
// ───────────────────────────────────────────────────────────────────────────

test('staff can send message to conversation', function () {
    $this->mock(MdbbAiAssistantService::class, function ($mock) {
        $mock->shouldReceive('ask')->once()->andReturn('Jawapan ujian daripada AI.');
    });

    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $response = $this->actingAs($staff)->postJson(
        route('ai.conversations.message', $conversation),
        ['message' => 'Hai, boleh tolong saya?']
    );

    $response->assertStatus(200)
        ->assertJsonStructure(['data' => ['response', 'title']]);
});

test('sending message saves user and assistant messages to database', function () {
    $this->mock(MdbbAiAssistantService::class, function ($mock) {
        $mock->shouldReceive('ask')->once()->andReturn('Ini balasan AI.');
    });

    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($staff)->postJson(
        route('ai.conversations.message', $conversation),
        ['message' => 'Soalan ujian']
    )->assertStatus(200);

    $this->assertDatabaseHas('ai_messages', [
        'conversation_id' => $conversation->id,
        'role'            => 'user',
        'content'         => 'Soalan ujian',
    ]);

    $this->assertDatabaseHas('ai_messages', [
        'conversation_id' => $conversation->id,
        'role'            => 'assistant',
        'content'         => 'Ini balasan AI.',
    ]);
});

test('staff cannot send message to another user conversation', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $other = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($other)->create();

    $this->actingAs($staff)->postJson(
        route('ai.conversations.message', $conversation),
        ['message' => 'Hello']
    )->assertStatus(403);
});

test('empty message is rejected', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($staff)->postJson(
        route('ai.conversations.message', $conversation),
        ['message' => '']
    )->assertStatus(422);
});

test('message over 2000 characters is rejected', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($staff)->postJson(
        route('ai.conversations.message', $conversation),
        ['message' => str_repeat('a', 2001)]
    )->assertStatus(422);
});

// ───────────────────────────────────────────────────────────────────────────
// SEARCH
// ───────────────────────────────────────────────────────────────────────────

test('staff can search their own conversations', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    AiConversation::factory()->for($staff)->create(['title' => 'Pertanyaan Cuti Tahunan']);
    AiConversation::factory()->for($staff)->create(['title' => 'Soal Gaji']);

    $response = $this->actingAs($staff)->getJson(
        route('ai.conversations.search', ['q' => 'Cuti'])
    );

    $response->assertStatus(200)
        ->assertJsonStructure(['data'])
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.title'))->toContain('Cuti');
});

test('search does not return other user conversations', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $other = User::factory()->create(['role' => 'staff']);
    AiConversation::factory()->for($other)->create(['title' => 'Cuti Tahunan Orang Lain']);

    $response = $this->actingAs($staff)->getJson(
        route('ai.conversations.search', ['q' => 'Cuti'])
    );

    $response->assertStatus(200)->assertJsonCount(0, 'data');
});

test('search requires a query string', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $this->actingAs($staff)->getJson(route('ai.conversations.search'))
        ->assertStatus(422);
});

// ───────────────────────────────────────────────────────────────────────────
// SECURITY — ADMIN CROSS-USER ACCESS
// ───────────────────────────────────────────────────────────────────────────

test('admin cannot access another user conversation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($admin)->getJson(route('ai.conversations.show', $conversation))->assertStatus(403);
});

test('admin cannot delete another user conversation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($admin)->deleteJson(route('ai.conversations.destroy', $conversation))->assertStatus(403);
});

test('admin cannot rename another user conversation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff']);
    $conversation = AiConversation::factory()->for($staff)->create();

    $this->actingAs($admin)->putJson(
        route('ai.conversations.update', $conversation),
        ['title' => 'Admin Override']
    )->assertStatus(403);
});
