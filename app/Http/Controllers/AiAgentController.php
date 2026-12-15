<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\MdbbAiAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AiAgentController extends Controller
{
    public function __construct(protected MdbbAiAssistantService $aiService) {}

    /**
     * List the authenticated user's conversations grouped by date.
     */
    public function index(Request $request): JsonResponse
    {
        $conversations = AiConversation::where('user_id', auth()->id())
            ->latest()
            ->get()
            ->groupBy(fn ($conversation) => $conversation->created_at->format('Y-m-d'))
            ->map(fn ($group, $date) => [
                'date' => $date,
                'conversations' => $group->map(fn ($c) => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'created_at' => $c->created_at->toISOString(),
                    'updated_at' => $c->updated_at->toISOString(),
                ])->values(),
            ])
            ->values();

        return response()->json(['data' => $conversations]);
    }

    /**
     * Create a new conversation for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $conversation = AiConversation::create([
            'user_id' => auth()->id(),
            'title' => 'Perbualan Baharu',
        ]);

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'created_at' => $conversation->created_at->toISOString(),
            ],
        ], 201);
    }

    /**
     * Get a single conversation with its messages.
     */
    public function show(AiConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        $conversation->load(['messages' => fn ($q) => $q->orderBy('created_at')]);

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'created_at' => $conversation->created_at->toISOString(),
                'updated_at' => $conversation->updated_at->toISOString(),
                'messages' => $conversation->messages->map(fn ($m) => [
                    'id' => $m->id,
                    'role' => $m->role,
                    'content' => $m->content,
                    'created_at' => $m->created_at->toISOString(),
                ]),
            ],
        ]);
    }

    /**
     * Update the title of a conversation.
     */
    public function update(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
        ]);

        $conversation->update(['title' => $validated['title']]);

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'updated_at' => $conversation->updated_at->toISOString(),
            ],
        ]);
    }

    /**
     * Delete a conversation and its messages.
     */
    public function destroy(AiConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        $conversation->delete();

        return response()->json(['message' => 'Perbualan telah dipadam.']);
    }

    /**
     * Send a message to the AI and persist both the user message and the AI response.
     */
    public function sendMessage(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        // Rate limit: max 30 messages per minute per user
        $rateLimitKey = 'ai-message:'.auth()->id();
        if (RateLimiter::tooManyAttempts($rateLimitKey, 30)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return response()->json([
                'message' => "Terlalu banyak permintaan. Sila cuba lagi dalam {$seconds} saat.",
            ], 429);
        }

        RateLimiter::hit($rateLimitKey, 60);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $userMessage = trim($validated['message']);

        // 1. Save user message
        AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $userMessage,
        ]);

        // 2. Build history from last 10 messages (excluding the one we just saved)
        $history = $conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn ($m) => [
                'role' => $m->role,
                'content' => $m->content,
            ])
            ->toArray();

        // 3. Call the AI service
        /** @var User $user */
        $user = auth()->user();
        $aiResponse = $this->aiService->ask($user, $userMessage, $history);

        // 4. Save AI response
        $assistantMessage = AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $aiResponse,
        ]);

        // 5. Auto-generate title if still the default and this is first exchange
        if ($conversation->title === 'Perbualan Baharu') {
            $messageCount = $conversation->messages()->count();
            if ($messageCount <= 2) {
                $newTitle = $this->buildTitleFromMessage($userMessage);
                $conversation->update(['title' => $newTitle]);
            }
        }

        $conversation->refresh();

        return response()->json([
            'data' => [
                'response' => $aiResponse,
                'title' => $conversation->title,
                'user_message_at' => now()->toISOString(),
                'assistant_message_at' => $assistantMessage->created_at->toISOString(),
            ],
        ]);
    }

    /**
     * Search the authenticated user's conversations by title or message content.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:200'],
        ]);

        $query = $validated['q'];

        $conversations = AiConversation::where('user_id', auth()->id())
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', '%'.$query.'%')
                    ->orWhereHas('messages', fn ($mq) => $mq->where('content', 'like', '%'.$query.'%'));
            })
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'created_at' => $c->created_at->toISOString(),
            ]);

        return response()->json(['data' => $conversations]);
    }

    /**
     * Generate a short Malay title from the first user message in a conversation.
     */
    public function generateTitle(AiConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        $firstMessage = $conversation->messages()
            ->where('role', 'user')
            ->orderBy('created_at')
            ->first();

        if (! $firstMessage) {
            return response()->json(['data' => ['title' => 'Perbualan Baharu']]);
        }

        $title = $this->buildTitleFromMessage($firstMessage->content);
        $conversation->update(['title' => $title]);

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
            ],
        ]);
    }

    /**
     * Abort with 403 if the conversation does not belong to the authenticated user.
     */
    private function authorizeConversation(AiConversation $conversation): void
    {
        if ($conversation->user_id !== auth()->id()) {
            abort(403, 'Anda tidak mempunyai akses kepada perbualan ini.');
        }
    }

    /**
     * Build a short title (max 50 chars) from a message string.
     */
    private function buildTitleFromMessage(string $message): string
    {
        $cleaned = preg_replace('/\s+/', ' ', trim($message)) ?? $message;
        $title = mb_substr($cleaned, 0, 50);

        if (mb_strlen($cleaned) > 50) {
            $lastSpace = mb_strrpos($title, ' ');
            if ($lastSpace !== false && $lastSpace > 20) {
                $title = mb_substr($title, 0, $lastSpace);
            }

            $title .= '...';
        }

        return $title ?: 'Perbualan Baharu';
    }
}
