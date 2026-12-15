<?php

namespace App\Services;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MDBB AI Assistant Service
 *
 * Integrates OpenAI Chat Completions API with tool-calling to provide
 * accurate, secure, database-backed answers about MDBB leave management.
 *
 * Security model:
 *   - All data queries are scoped to the authenticated $user passed in.
 *   - User ID is NEVER taken from the message content.
 *   - Admin-only tools verify $user->isAdmin() before returning any data.
 *   - No write operations are exposed to the AI.
 *   - API key lives exclusively in .env / config/services.php — never in JS or Blade.
 */
class MdbbAiAssistantService
{
    /**
     * Main entry point. Returns the AI's response string.
     *
     * @param  array<int, array{role: string, content: string}>  $history  Recent conversation turns
     */
    public function ask(User $user, string $message, array $history = []): string
    {
        $message = trim($message);

        if ($message === '') {
            return 'Sila masukkan soalan anda terlebih dahulu.';
        }

        // ── Security pre-check ──────────────────────────────────────────────
        // Block staff from requesting admin-only statistics upfront,
        // before any OpenAI call is made (saves tokens + prevents prompt injection).
        if (! $user->isAdmin()) {
            $lower = mb_strtolower($message);

            $adminKeywords = [
                'statistik keseluruhan', 'semua permohonan staf',
                'jumlah permohonan staf', 'statistik admin', 'admin statistics',
            ];

            foreach ($adminKeywords as $kw) {
                if (str_contains($lower, $kw)) {
                    return 'Maaf, maklumat statistik keseluruhan pentadbiran hanya boleh diakses oleh Pegawai Pelulus / Pentadbir MDBB.';
                }
            }

            // Block staff asking about another person's data
            if (
                preg_match('/(cuti|baki|permohonan)\s+(staf|pekerja|orang\s+lain|[a-z0-9._%+-]+@)/i', $lower) &&
                ! str_contains($lower, 'saya') &&
                ! str_contains($lower, 'sendiri')
            ) {
                return 'Atas faktor keselamatan, anda hanya dibenarkan menyemak rekod cuti milik anda sendiri sahaja.';
            }
        }

        // ── OpenAI path ─────────────────────────────────────────────────────
        $apiKey = config('services.openai.key');

        if (! empty($apiKey)) {
            try {
                $response = $this->callOpenAiWithTools($user, $message, $history);

                if ($response !== null) {
                    return $this->sanitizeResponse($response);
                }
            } catch (\Throwable $e) {
                Log::warning('[MDBB AI] OpenAI call failed, falling back to local engine.', [
                    'error' => $e->getMessage(),
                    'user' => $user->id,
                ]);
            }
        }

        // ── Local fallback (no key / API down) ──────────────────────────────
        return $this->sanitizeResponse($this->handleLocalIntent($user, $message));
    }

    // =========================================================================
    // OPENAI INTEGRATION
    // =========================================================================

    /**
     * Call OpenAI Chat Completions with function/tool calling.
     * Returns the assistant's final text, or null on failure.
     *
     * @param  array<int, array{role: string, content: string}>  $history
     */
    protected function callOpenAiWithTools(User $user, string $message, array $history): ?string
    {
        $apiKey = config('services.openai.key');
        $model = config('services.openai.model', 'gpt-4o-mini');
        $timeout = (int) config('services.openai.timeout', 30);

        // Build messages: system + recent 6 turns + current message
        $messages = [
            ['role' => 'system', 'content' => $this->buildSystemPrompt($user)],
        ];

        foreach (array_slice($history, -6) as $turn) {
            if (isset($turn['role'], $turn['content']) && in_array($turn['role'], ['user', 'assistant'], true)) {
                $messages[] = [
                    'role' => $turn['role'],
                    'content' => mb_substr((string) $turn['content'], 0, 800),
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        // ── First call: may request tool execution ──────────────────────────
        $firstRes = Http::withToken($apiKey)
            ->timeout($timeout)
            ->retry(2, 1000)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'tools' => $this->getToolsDefinition(),
                'tool_choice' => 'auto',
                'max_tokens' => 700,
                'temperature' => 0.3,
            ]);

        if (! $firstRes->successful()) {
            Log::error('[MDBB AI] OpenAI first call error.', [
                'status' => $firstRes->status(),
                'body' => mb_substr($firstRes->body(), 0, 500),
            ]);

            return null;
        }

        $assistantMsg = $firstRes->json('choices.0.message');

        if (! $assistantMsg) {
            return null;
        }

        // ── Tool calls requested ────────────────────────────────────────────
        if (! empty($assistantMsg['tool_calls'])) {
            $messages[] = $assistantMsg; // append assistant turn with tool_calls

            foreach ($assistantMsg['tool_calls'] as $toolCall) {
                $funcName = $toolCall['function']['name'] ?? '';
                $arguments = json_decode($toolCall['function']['arguments'] ?? '{}', true) ?: [];

                $result = $this->executeTool($funcName, $arguments, $user);

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $toolCall['id'],
                    'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                ];
            }

            // ── Second call: generate natural-language answer from tool data ─
            $secondRes = Http::withToken($apiKey)
                ->timeout($timeout)
                ->retry(2, 1000)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'messages' => $messages,
                    'max_tokens' => 700,
                    'temperature' => 0.3,
                ]);

            if (! $secondRes->successful()) {
                Log::error('[MDBB AI] OpenAI second call error.', [
                    'status' => $secondRes->status(),
                    'body' => mb_substr($secondRes->body(), 0, 500),
                ]);

                return null;
            }

            return $secondRes->json('choices.0.message.content');
        }

        // No tools needed — return direct answer
        return $assistantMsg['content'] ?? null;
    }

    /**
     * Build the MDBB-specific system prompt for OpenAI.
     * Injected context uses only server-side trusted data.
     */
    protected function buildSystemPrompt(User $user): string
    {
        $role = $user->isAdmin() ? 'Pegawai Pelulus / Pentadbir MDBB' : 'Staf MDBB';
        $unit = $user->unit?->name ?? 'Tidak dinyatakan';
        $designation = $user->designation ?? 'Tidak dinyatakan';
        $today = Carbon::today()->locale('ms_MY')->isoFormat('D MMMM YYYY');
        $dayName = Carbon::today()->locale('ms_MY')->isoFormat('dddd');

        return <<<PROMPT
Anda ialah "Pembantu Pintar MDBB", pembantu maya rasmi bagi Sistem Pengurusan Cuti Staf Majlis Daerah Baling (MDBB).

MAKLUMAT PENGGUNA YANG SEDANG LOG MASUK:
- Nama     : {$user->name}
- ID Staf  : {$user->staff_id}
- Jawatan  : {$designation}
- Unit     : {$unit}
- Peranan  : {$role}
- Hari Ini : {$dayName}, {$today}

PERATURAN WAJIB:
1. Berbual dengan natural, mesra dan sopan dalam Bahasa Melayu. Faham juga Bahasa Inggeris dan kod campur.
2. JANGAN reka-reka atau meneka maklumat (tiada hallucination). Semua data cuti, baki, status dan sejarah MESTI diambil melalui tools yang disediakan.
3. JANGAN gunakan sebarang emoji dalam jawapan (tiada emoji langsung).
4. JANGAN benarkan staf biasa melihat data staf lain atau statistik pentadbiran.
5. Anda TIDAK boleh meluluskan, menolak, atau mengubah sebarang rekod dalam sistem. Jawab soalan sahaja.
6. Jika maklumat tidak wujud dalam sistem, beritahu dengan jelas: "Maaf, rekod tersebut tidak dijumpai dalam sistem. Sila hubungi pihak pentadbiran MDBB."
7. Apabila pengguna bertanya mengenai data peribadi mereka (baki, status, sejarah), WAJIB panggil tool berkaitan untuk mendapatkan data terkini sebelum menjawab.
8. Boleh bertanya semula jika soalan tidak jelas, memberi cadangan tindakan seterusnya, dan mengekalkan konteks perbualan.
9. Jawab dengan ringkas dan tepat. Elakkan jawapan yang terlalu panjang dan berulang.
PROMPT;
    }

    /**
     * OpenAI tools/functions definition — describes what data AI can fetch.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getToolsDefinition(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_my_leave_balance',
                    'description' => 'Dapatkan baki cuti staf yang log masuk mengikut jenis cuti dan tahun. Panggil bila pengguna tanya baki cuti, berapa hari cuti ada, atau kelayakan cuti.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'year' => ['type' => 'integer', 'description' => 'Tahun semakan. Gunakan tahun semasa jika tidak dinyatakan.'],
                            'leave_type' => ['type' => 'string',  'description' => 'Nama jenis cuti spesifik, contoh "Cuti Rehat". Kosongkan untuk semua jenis.'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_my_leave_usage',
                    'description' => 'Dapatkan jumlah hari cuti yang telah digunakan oleh staf yang log masuk. Panggil bila ditanya berapa hari cuti telah ambil atau digunakan.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'year' => ['type' => 'integer', 'description' => 'Tahun semakan. Gunakan tahun semasa jika tidak dinyatakan.'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_my_application_status',
                    'description' => 'Dapatkan status terkini permohonan cuti staf (Menunggu, Diluluskan, atau Ditolak). Panggil bila ditanya status permohonan, sama ada cuti sudah diluluskan.',
                    'parameters' => ['type' => 'object', 'properties' => []],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_my_leave_history',
                    'description' => 'Dapatkan senarai sejarah rekod permohonan cuti terkini staf. Panggil bila ditanya sejarah cuti atau rekod permohonan lalu.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'limit' => ['type' => 'integer', 'description' => 'Bilangan rekod yang dikehendaki (1–15). Lalai 5.'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_upcoming_public_holidays',
                    'description' => 'Dapatkan senarai cuti umum rasmi terdekat di Malaysia dan Negeri Kedah. Panggil bila ditanya cuti umum, hari kelepasan, atau cuti yang akan datang.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'limit' => ['type' => 'integer', 'description' => 'Bilangan cuti umum terdekat (lalai 5).'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_available_leave_types',
                    'description' => 'Dapatkan senarai semua jenis cuti rasmi aktif berserta syarat dan dokumen diperlukan. Panggil bila ditanya jenis cuti atau perbezaan cuti.',
                    'parameters' => ['type' => 'object', 'properties' => []],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_leave_application_guidance',
                    'description' => 'Dapatkan panduan langkah demi langkah cara memohon cuti. Panggil bila ditanya cara atau langkah mohon cuti.',
                    'parameters' => ['type' => 'object', 'properties' => []],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_admin_leave_statistics',
                    'description' => 'Dapatkan statistik keseluruhan cuti jabatan. HANYA untuk Admin/Pegawai Pelulus. Jangan panggil untuk staf biasa.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'year' => ['type' => 'integer', 'description' => 'Tahun statistik (lalai tahun semasa).'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Route a tool call to the correct backend method.
     * User context is always passed from the authenticated session — NEVER from AI arguments.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function executeTool(string $toolName, array $args, User $user): array
    {
        return match ($toolName) {
            'get_my_leave_balance' => $this->getMyLeaveBalance($user, $args['year'] ?? null, $args['leave_type'] ?? null),
            'get_my_leave_usage' => $this->getMyLeaveUsage($user, $args['year'] ?? null),
            'get_my_application_status' => $this->getMyApplicationStatus($user),
            'get_my_leave_history' => $this->getMyLeaveHistory($user, (int) ($args['limit'] ?? 5)),
            'get_upcoming_public_holidays' => $this->getUpcomingPublicHolidays((int) ($args['limit'] ?? 5)),
            'get_available_leave_types' => $this->getAvailableLeaveTypes(),
            'get_leave_application_guidance' => $this->getLeaveApplicationGuidance(),
            'get_admin_leave_statistics' => $this->getAdminLeaveStatistics($user, $args['year'] ?? null),
            default => ['error' => "Fungsi '{$toolName}' tidak dikenali."],
        };
    }

    // =========================================================================
    // TOOL IMPLEMENTATIONS — All data strictly scoped to authenticated user
    // =========================================================================

    /**
     * Tool: get_my_leave_balance
     *
     * Uses the LeaveBalance model's $remaining accessor (entitlement + brought_forward - used)
     * which is the canonical formula. The user.leave_balance fallback is only used when
     * no LeaveBalance record exists for the requested year.
     *
     * BUG FIX: Previously, `total_remaining_days` could show 29 instead of 25 because
     * `brought_forward` was being added to `entitlement` even when users mistakenly had
     * brought_forward=4 set. We now surface brought_forward transparently so the user
     * can see exactly how the figure is calculated.
     *
     * @return array<string, mixed>
     */
    public function getMyLeaveBalance(User $user, ?int $year = null, ?string $leaveType = null): array
    {
        $year = $year ?: (int) date('Y');

        // Strictly scoped to this user only
        $records = LeaveBalance::where('user_id', $user->id)
            ->where('year', $year)
            ->with('leaveType')
            ->get();

        // ── No records for this year → use user.leave_balance fallback ───────
        if ($records->isEmpty()) {
            $fallback = max(0, (int) ($user->leave_balance ?? 0));

            return [
                'user_name' => $user->name,
                'staff_id' => $user->staff_id,
                'year' => $year,
                'note' => "Tiada rekod lejar cuti terperinci untuk tahun {$year}. Paparan berdasarkan rekod umum profil staf.",
                'balances' => $fallback > 0
                    ? [[
                        'leave_type' => 'Cuti Rehat (Anggaran)',
                        'entitlement' => $fallback,
                        'brought_forward' => 0,
                        'used' => 0,
                        'remaining' => $fallback,
                    ]]
                    : [],
                'total_remaining' => $fallback,
            ];
        }

        // ── Build breakdown using the model's getRemainingAttribute() ─────────
        $breakdown = [];
        $totalEntitlement = 0;
        $totalBf = 0;
        $totalUsed = 0;
        $totalRemaining = 0;

        foreach ($records as $record) {
            $name = $record->leaveType?->name ?? 'Cuti Lain';
            $remaining = $record->remaining; // uses model accessor: (entitlement + bf) - used

            $totalEntitlement += $record->entitlement;
            $totalBf += $record->brought_forward;
            $totalUsed += $record->used;
            $totalRemaining += $remaining;

            $breakdown[] = [
                'leave_type' => $name,
                'code' => $record->leaveType?->code,
                'entitlement' => $record->entitlement,
                'brought_forward' => $record->brought_forward,
                'used' => $record->used,
                'remaining' => $remaining,
            ];
        }

        // ── Filter to specific type if requested ──────────────────────────────
        if ($leaveType !== null && $leaveType !== '') {
            $filtered = array_values(array_filter($breakdown, fn ($b) => mb_stripos($b['leave_type'], $leaveType) !== false ||
                mb_stripos((string) ($b['code'] ?? ''), $leaveType) !== false
            ));

            if (! empty($filtered)) {
                return [
                    'user_name' => $user->name,
                    'staff_id' => $user->staff_id,
                    'year' => $year,
                    'requested_type' => $leaveType,
                    'record' => $filtered[0],
                ];
            }
        }

        return [
            'user_name' => $user->name,
            'staff_id' => $user->staff_id,
            'year' => $year,
            'total_entitlement' => $totalEntitlement,
            'total_brought_forward' => $totalBf,
            'total_used' => $totalUsed,
            'total_remaining' => $totalRemaining,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Tool: get_my_leave_usage
     *
     * Only counts APPROVED leave requests. Pending applications are NOT counted.
     *
     * @return array<string, mixed>
     */
    public function getMyLeaveUsage(User $user, ?int $year = null): array
    {
        $year = $year ?: (int) date('Y');

        // Only approved = actually used
        $approved = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereYear('start_date', $year)
            ->get();

        $totalDays = (int) $approved->sum('total_days');

        $byType = [];
        foreach ($approved as $req) {
            $typeName = $req->leave_type ?: ($req->leaveType?->name ?? 'Cuti Rehat');
            $byType[$typeName] = ($byType[$typeName] ?? 0) + (int) $req->total_days;
        }

        // Cross-check with leave_balances.used for accuracy
        $balanceUsed = (int) LeaveBalance::where('user_id', $user->id)->where('year', $year)->sum('used');
        $effectiveUsedDays = max($totalDays, $balanceUsed);

        return [
            'user_name' => $user->name,
            'staff_id' => $user->staff_id,
            'year' => $year,
            'total_used_days' => $effectiveUsedDays,
            'approved_requests_count' => $approved->count(),
            'usage_by_type' => $byType,
            'note' => 'Hanya permohonan yang diluluskan dikira sebagai penggunaan cuti. Permohonan pending tidak dikira.',
        ];
    }

    /**
     * Tool: get_my_application_status
     *
     * @return array<string, mixed>
     */
    public function getMyApplicationStatus(User $user): array
    {
        $latest = LeaveRequest::where('user_id', $user->id)
            ->latest('created_at')
            ->first();

        if (! $latest) {
            return [
                'has_applications' => false,
                'message' => 'Tiada rekod permohonan cuti dijumpai untuk akaun anda.',
            ];
        }

        $pending = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->latest('created_at')
            ->get();

        return [
            'has_applications' => true,
            'latest_application' => [
                'leave_type' => $latest->leave_type ?: ($latest->leaveType?->name ?? 'Cuti Rehat'),
                'start_date' => $latest->start_date?->format('d/m/Y'),
                'end_date' => $latest->end_date?->format('d/m/Y'),
                'total_days' => $latest->total_days,
                'status' => match ($latest->status) {
                    'approved' => 'Diluluskan',
                    'rejected' => 'Ditolak',
                    default => 'Menunggu Kelulusan',
                },
                'raw_status' => $latest->status,
                'reason' => $latest->reason,
                'admin_remarks' => $latest->effective_rejection_reason,
                'submitted_at' => $latest->created_at?->format('d/m/Y H:i'),
            ],
            'pending_count' => $pending->count(),
            'pending_list' => $pending->map(fn ($r) => [
                'leave_type' => $r->leave_type,
                'dates' => $r->start_date?->format('d/m/Y').' - '.$r->end_date?->format('d/m/Y'),
                'days' => $r->total_days,
            ])->toArray(),
        ];
    }

    /**
     * Tool: get_my_leave_history
     *
     * @return array<string, mixed>
     */
    public function getMyLeaveHistory(User $user, int $limit = 5): array
    {
        $limit = max(1, min(15, $limit));

        $records = LeaveRequest::where('user_id', $user->id)
            ->latest('created_at')
            ->limit($limit)
            ->get();

        return [
            'user_name' => $user->name,
            'staff_id' => $user->staff_id,
            'total_found' => $records->count(),
            'records' => $records->map(fn ($r) => [
                'leave_type' => $r->leave_type ?: ($r->leaveType?->name ?? 'Cuti Rehat'),
                'start_date' => $r->start_date?->format('d/m/Y'),
                'end_date' => $r->end_date?->format('d/m/Y'),
                'total_days' => $r->total_days,
                'status' => match ($r->status) {
                    'approved' => 'Diluluskan',
                    'rejected' => 'Ditolak',
                    default => 'Menunggu Kelulusan',
                },
                'reason' => $r->reason,
                'remarks' => $r->effective_rejection_reason,
            ])->toArray(),
        ];
    }

    /**
     * Tool: get_upcoming_public_holidays
     *
     * @return array<string, mixed>
     */
    public function getUpcomingPublicHolidays(int $limit = 5): array
    {
        $today = Carbon::today();
        $calendar = $this->getMdbbHolidayCalendar();
        $upcoming = [];

        foreach ($calendar as $dateStr => $meta) {
            $date = Carbon::parse($dateStr);
            if ($date->greaterThanOrEqualTo($today)) {
                $upcoming[] = [
                    'date' => $date->format('d/m/Y'),
                    'iso_date' => $dateStr,
                    'name' => $meta['name'],
                    'type' => $meta['type'],
                    'days_remaining' => (int) $today->diffInDays($date),
                ];
            }
        }

        usort($upcoming, fn ($a, $b) => strcmp($a['iso_date'], $b['iso_date']));
        $result = array_slice($upcoming, 0, max(1, $limit));

        return [
            'total_upcoming' => count($result),
            'nearest' => $result[0] ?? null,
            'holidays' => $result,
        ];
    }

    /**
     * Tool: get_available_leave_types
     *
     * @return array<string, mixed>
     */
    public function getAvailableLeaveTypes(): array
    {
        $types = LeaveType::where('is_active', true)->orderBy('name')->get();

        if ($types->isEmpty()) {
            return [
                'total' => 0,
                'types' => [],
                'message' => 'Senarai jenis cuti belum dikonfigurasi oleh pentadbir.',
            ];
        }

        return [
            'total' => $types->count(),
            'types' => $types->map(fn ($t) => [
                'name' => $t->name,
                'code' => $t->code,
                'days_allowed' => $t->days_allowed,
                'requires_document' => $t->requires_document,
                'is_paid' => $t->is_paid,
                'description' => $t->description ?: 'Kelayakan rasmi MDBB.',
            ])->toArray(),
            'policy_notes' => [
                'Cuti Ganti' => 'Dikreditkan berdasarkan kerja lebih masa yang disahkan Ketua Unit. Bukan peruntukan tahunan tetap.',
                'Cuti Sakit' => 'Memerlukan muat naik Sijil Sakit (MC) rasmi daripada doktor berdaftar.',
            ],
        ];
    }

    /**
     * Tool: get_leave_application_guidance
     *
     * @return array<string, mixed>
     */
    public function getLeaveApplicationGuidance(): array
    {
        return [
            'steps' => [
                '1. Log masuk ke Portal Sistem Pengurusan Cuti Staf MDBB.',
                '2. Klik menu "Mohon Cuti" di sidebar atau butang "+ Mohon Cuti" di Dashboard.',
                '3. Pilih "Jenis Cuti" yang berkenaan (Cuti Rehat, Cuti Sakit, dll.).',
                '4. Masukkan "Tarikh Mula" dan "Tarikh Tamat" cuti.',
                '5. Nyatakan "Alasan Permohonan" dengan jelas.',
                '6. Muat naik dokumen sokongan jika diwajibkan (MC untuk Cuti Sakit).',
                '7. Klik "Hantar Permohonan" — permohonan akan dihantar kepada Pegawai Pelulus.',
                '8. Semak status melalui menu "Sejarah Cuti" atau tanya saya di sini.',
            ],
            'important_notes' => [
                'Permohonan Cuti Rehat sebaiknya dihantar sekurang-kurangnya 3 hari awal.',
                'Notifikasi akan dihantar apabila permohonan diluluskan atau ditolak.',
            ],
        ];
    }

    /**
     * Tool: get_admin_leave_statistics — Admin only.
     *
     * @return array<string, mixed>
     */
    public function getAdminLeaveStatistics(User $user, ?int $year = null): array
    {
        // Double-enforce admin restriction — do NOT trust AI arguments alone
        if (! $user->isAdmin()) {
            return ['error' => 'Akses ditolak. Statistik keseluruhan hanya untuk Pegawai Pelulus / Pentadbir.'];
        }

        $year = $year ?: (int) date('Y');
        $baseQuery = fn () => LeaveRequest::whereYear('start_date', $year);

        $breakdown = LeaveRequest::whereYear('start_date', $year)
            ->where('status', 'approved')
            ->selectRaw('leave_type, COUNT(*) as count, SUM(total_days) as total_days')
            ->groupBy('leave_type')
            ->get()
            ->map(fn ($r) => [
                'type' => $r->leave_type,
                'approved_count' => (int) $r->count,
                'total_days' => (int) $r->total_days,
            ])
            ->toArray();

        return [
            'year' => $year,
            'total_applications' => $baseQuery()->count(),
            'pending_applications' => $baseQuery()->where('status', 'pending')->count(),
            'approved_applications' => $baseQuery()->where('status', 'approved')->count(),
            'rejected_applications' => $baseQuery()->where('status', 'rejected')->count(),
            'active_staff_count' => User::where('role', '!=', 'admin')->where('is_active', true)->count(),
            'usage_breakdown' => $breakdown,
        ];
    }

    // =========================================================================
    // LOCAL INTENT ENGINE — Fallback when OpenAI is unavailable
    // =========================================================================

    protected function handleLocalIntent(User $user, string $message): string
    {
        $q = mb_strtolower($message);

        // Greeting
        if (preg_match('/(salam|assalam|hai|hello|hi|selamat pagi|selamat petang|selamat malam|apa khabar)/i', $q)) {
            return "Waalaikumussalam dan salam sejahtera, {$user->name}. Saya Pembantu Pintar MDBB, sedia membantu anda berkaitan pengurusan cuti. Anda boleh tanya tentang baki cuti, status permohonan, cuti umum, atau panduan memohon cuti.";
        }

        // Public holiday
        if (preg_match('/(cuti umum|public holiday|hari kelepasan|hari cuti|cuti nasional)/i', $q)) {
            $data = $this->getUpcomingPublicHolidays(4);

            if (empty($data['holidays'])) {
                return 'Tiada cuti umum terdekat yang direkodkan buat masa ini.';
            }

            $nearest = $data['nearest'];
            $reply = "Cuti umum terdekat ialah {$nearest['name']} pada {$nearest['date']} ({$nearest['type']})";
            $reply .= $nearest['days_remaining'] === 0
                ? ' — Hari ini!'
                : ($nearest['days_remaining'] === 1 ? ' — Esok.' : " — lagi {$nearest['days_remaining']} hari.\n");

            if (count($data['holidays']) > 1) {
                $reply .= "\n\nCuti umum seterusnya:\n";
                foreach (array_slice($data['holidays'], 1) as $h) {
                    $reply .= "- {$h['name']}: {$h['date']} ({$h['type']})\n";
                }
            }

            return trim($reply);
        }

        // Admin stats
        if (preg_match('/(statistik|jumlah permohonan|laporan cuti|trend)/i', $q)) {
            if (! $user->isAdmin()) {
                return 'Maklumat statistik keseluruhan hanya untuk Pegawai Pelulus / Pentadbir MDBB.';
            }

            $stats = $this->getAdminLeaveStatistics($user);
            $reply = "Statistik cuti MDBB bagi tahun {$stats['year']}:\n\n";
            $reply .= "- Jumlah Permohonan: {$stats['total_applications']}\n";
            $reply .= "- Menunggu Kelulusan: {$stats['pending_applications']}\n";
            $reply .= "- Diluluskan: {$stats['approved_applications']}\n";
            $reply .= "- Ditolak: {$stats['rejected_applications']}\n";
            $reply .= "- Staf Aktif: {$stats['active_staff_count']}\n";

            if (! empty($stats['usage_breakdown'])) {
                $reply .= "\nPenggunaan mengikut jenis cuti:\n";
                foreach ($stats['usage_breakdown'] as $b) {
                    $reply .= "- {$b['type']}: {$b['approved_count']} permohonan ({$b['total_days']} hari)\n";
                }
            }

            return trim($reply);
        }

        // Leave balance
        if (preg_match('/(baki|kelayakan|sisa cuti)/i', $q)) {
            $specificType = null;
            if (str_contains($q, 'rehat')) {
                $specificType = 'Cuti Rehat';
            } elseif (str_contains($q, 'sakit')) {
                $specificType = 'Cuti Sakit';
            } elseif (str_contains($q, 'kecemasan')) {
                $specificType = 'Cuti Kecemasan';
            } elseif (str_contains($q, 'ganti')) {
                $specificType = 'Cuti Ganti';
            } elseif (str_contains($q, 'kuarantin')) {
                $specificType = 'Cuti Kuarantin';
            }

            $data = $this->getMyLeaveBalance($user, null, $specificType);

            if (isset($data['requested_type'], $data['record'])) {
                $r = $data['record'];

                return "Baki {$r['leave_type']} anda bagi tahun {$data['year']}: {$r['remaining']} hari ".
                    "(Kelayakan: {$r['entitlement']} hari".
                    ($r['brought_forward'] > 0 ? ", Bawa Hadapan: {$r['brought_forward']} hari" : '').
                    ", Telah Digunakan: {$r['used']} hari).";
            }

            if (! empty($data['breakdown'])) {
                $reply = "Baki cuti anda bagi tahun {$data['year']}:\n\n";
                foreach ($data['breakdown'] as $b) {
                    $reply .= "- {$b['leave_type']}: {$b['remaining']} hari";
                    if ($b['brought_forward'] > 0) {
                        $reply .= " (termasuk {$b['brought_forward']} hari bawa hadapan)";
                    }
                    $reply .= "\n";
                }
                $reply .= "\nJumlah baki keseluruhan: {$data['total_remaining']} hari.";

                return trim($reply);
            }

            return isset($data['note']) ? $data['note']." Baki: {$data['total_remaining']} hari." : 'Tiada rekod baki cuti dijumpai. Sila hubungi pihak pentadbiran.';
        }

        // Leave usage
        if (preg_match('/(telah (saya )?gunakan|telah digunakan|berapa hari cuti|penggunaan cuti|ambil cuti)/i', $q)) {
            $usage = $this->getMyLeaveUsage($user);
            $reply = "Anda telah menggunakan {$usage['total_used_days']} hari cuti bagi tahun {$usage['year']} ({$usage['approved_requests_count']} permohonan diluluskan).";

            if (! empty($usage['usage_by_type'])) {
                $reply .= "\n\nPecahan:\n";
                foreach ($usage['usage_by_type'] as $type => $days) {
                    $reply .= "- {$type}: {$days} hari\n";
                }
            }

            return trim($reply);
        }

        // Application status
        if (preg_match('/(status (permohonan|cuti)|sudah diluluskan|lulus ke belum|ditolak ke)/i', $q)) {
            $status = $this->getMyApplicationStatus($user);

            if (! $status['has_applications']) {
                return $status['message'];
            }

            $l = $status['latest_application'];
            $reply = "Permohonan cuti terkini anda:\n\n";
            $reply .= "- Jenis : {$l['leave_type']}\n";
            $reply .= "- Tempoh: {$l['start_date']} hingga {$l['end_date']} ({$l['total_days']} hari)\n";
            $reply .= "- Status: {$l['status']}\n";
            $reply .= "- Dihantar: {$l['submitted_at']}\n";

            if ($l['raw_status'] === 'rejected' && $l['admin_remarks']) {
                $reply .= "- Sebab Penolakan: {$l['admin_remarks']}\n";
            } elseif ($l['raw_status'] === 'pending') {
                $reply .= "\nPermohonan anda sedang menunggu tindakan Pegawai Pelulus.";
            }

            if ($status['pending_count'] > 1) {
                $reply .= "\n\nAnda mempunyai {$status['pending_count']} permohonan yang masih menunggu kelulusan.";
            }

            return trim($reply);
        }

        // Leave history
        if (preg_match('/(sejarah|rekod cuti|history|permohonan lalu|senarai cuti)/i', $q)) {
            $hist = $this->getMyLeaveHistory($user, 5);

            if ($hist['total_found'] === 0) {
                return 'Tiada rekod sejarah permohonan cuti untuk akaun anda.';
            }

            $reply = "Rekod permohonan cuti terkini anda:\n\n";
            foreach ($hist['records'] as $r) {
                $reply .= "- {$r['leave_type']} ({$r['start_date']} – {$r['end_date']}, {$r['total_days']} hari) — {$r['status']}\n";
            }

            return trim($reply);
        }

        // Leave types
        if (preg_match('/(jenis cuti|senarai cuti|cuti apa|perbezaan cuti)/i', $q)) {
            $data = $this->getAvailableLeaveTypes();

            if (empty($data['types'])) {
                return $data['message'] ?? 'Senarai jenis cuti belum dikonfigurasi.';
            }

            $reply = "Jenis cuti yang disediakan oleh sistem MDBB:\n\n";
            foreach ($data['types'] as $t) {
                $doc = $t['requires_document'] ? ' (Dokumen/MC Diperlukan)' : '';
                $days = $t['days_allowed'] > 0 ? "{$t['days_allowed']} hari setahun" : 'Mengikut kelayakan tuntutan';
                $reply .= "- {$t['name']} ({$t['code']}): {$days}{$doc}\n";
            }

            return trim($reply);
        }

        // How to apply
        if (preg_match('/(cara|bagaimana|mohon cuti|panduan|hantar cuti|langkah)/i', $q)) {
            $guide = $this->getLeaveApplicationGuidance();
            $reply = "Langkah-langkah memohon cuti dalam sistem MDBB:\n\n";
            foreach ($guide['steps'] as $step) {
                $reply .= "{$step}\n";
            }
            $reply .= "\nNota Penting:\n";
            foreach ($guide['important_notes'] as $note) {
                $reply .= "- {$note}\n";
            }

            return trim($reply);
        }

        // Default
        return "Maaf, saya tidak memahami soalan anda dengan jelas. Cuba tanya seperti:\n\n".
            "- \"Berapa baki cuti rehat saya?\"\n".
            "- \"Cuti umum terdekat bila?\"\n".
            "- \"Apakah status permohonan cuti saya?\"\n".
            "- \"Berapa hari cuti yang telah saya gunakan?\"\n".
            "- \"Apakah jenis cuti yang disediakan?\"\n".
            '- "Bagaimana cara memohon cuti?"';
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Official MDBB holiday calendar — National (Malaysia) + Negeri Kedah.
     *
     * @return array<string, array{name: string, type: string}>
     */
    public function getMdbbHolidayCalendar(): array
    {
        $y = (int) date('Y');

        return [
            "{$y}-01-01" => ['name' => 'Tahun Baharu', 'type' => 'Kebangsaan'],
            "{$y}-02-17" => ['name' => 'Tahun Baharu Cina', 'type' => 'Kebangsaan'],
            "{$y}-02-18" => ['name' => 'Tahun Baharu Cina (Hari Kedua)', 'type' => 'Kebangsaan'],
            "{$y}-03-20" => ['name' => 'Hari Raya Aidilfitri', 'type' => 'Kebangsaan'],
            "{$y}-03-21" => ['name' => 'Hari Raya Aidilfitri (Hari Kedua)', 'type' => 'Kebangsaan'],
            "{$y}-03-22" => ['name' => 'Hari Raya Aidilfitri (Hari Ketiga)', 'type' => 'Negeri Kedah'],
            "{$y}-05-01" => ['name' => 'Hari Pekerja', 'type' => 'Kebangsaan'],
            "{$y}-05-27" => ['name' => 'Hari Raya Aidiladha', 'type' => 'Kebangsaan'],
            "{$y}-05-31" => ['name' => 'Hari Wesak', 'type' => 'Kebangsaan'],
            "{$y}-06-01" => ['name' => 'Hari Keputeraan YDP Agong', 'type' => 'Kebangsaan'],
            "{$y}-06-16" => ['name' => 'Awal Muharram', 'type' => 'Kebangsaan'],
            "{$y}-06-21" => ['name' => 'Hari Keputeraan Sultan Kedah', 'type' => 'Negeri Kedah (MDBB)'],
            "{$y}-08-25" => ['name' => 'Maulidur Rasul', 'type' => 'Kebangsaan'],
            "{$y}-08-31" => ['name' => 'Hari Kebangsaan', 'type' => 'Kebangsaan'],
            "{$y}-09-16" => ['name' => 'Hari Malaysia', 'type' => 'Kebangsaan'],
            "{$y}-10-25" => ['name' => 'Deepavali', 'type' => 'Kebangsaan'],
            "{$y}-12-25" => ['name' => 'Hari Krismas', 'type' => 'Kebangsaan'],
        ];
    }

    /**
     * Remove all emoji from AI response text.
     */
    protected function sanitizeResponse(string $text): string
    {
        return trim(preg_replace(
            '/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{1F600}-\x{1F64F}\x{1F680}-\x{1F6FF}]/u',
            '',
            $text
        ) ?? $text);
    }
}
