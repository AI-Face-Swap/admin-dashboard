<?php

namespace App\Http\Controllers\Api;

use App\Actions\CalendarAction;
use App\AI\Services\AIChatService;
use App\AI\Skills\AstrologySkill;
use App\AI\Skills\ChatSkillFactory;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendChatMessageRequest;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AIChatController extends Controller
{
    /**
     * List all chat conversations for the authenticated customer.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Customer|null $customer */
        $customer = $request->user('sanctum') ?? $request->user();

        if (! $customer instanceof Customer) {
            return response()->json([
                'message' => 'Unauthenticated. Please log in to chat with HTUT AI.',
                'redirect_url' => '/login',
            ], 401);
        }

        $conversations = ChatConversation::query()
            ->where('customer_id', $customer->id)
            ->with(['messages' => fn ($q) => $q->orderBy('id', 'asc')])
            ->orderBy('is_pinned', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(fn (ChatConversation $conv) => $this->formatConversation($conv));

        return response()->json([
            'conversations' => $conversations,
            'categories' => ChatSkillFactory::all(),
            'category_defaults' => AIChatService::CATEGORY_DEFAULT_MODELS,
        ]);
    }

    /**
     * List active AI chat categories.
     */
    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => ChatSkillFactory::all(),
        ]);
    }

    /**
     * List all available AI chat models and category-based default model mappings.
     */
    public function models(AIChatService $chatService): JsonResponse
    {
        $info = $chatService->availableModels();

        return response()->json([
            'data' => $info['models'],
            'models' => $info['models'],
            'category_defaults' => $info['category_defaults'],
        ]);
    }

    /**
     * Get a specific conversation with all messages.
     */
    public function show(Request $request, ChatConversation $conversation): JsonResponse
    {
        /** @var Customer|null $customer */
        $customer = $request->user('sanctum') ?? $request->user();

        if (! $customer instanceof Customer) {
            return response()->json([
                'message' => 'Unauthenticated. Please log in to chat with HTUT AI.',
                'redirect_url' => '/login',
            ], 401);
        }

        if ($conversation->customer_id !== $customer->id) {
            return response()->json(['message' => 'Unauthorized conversation access.'], 403);
        }

        $conversation->load(['messages' => fn ($q) => $q->orderBy('id', 'asc')]);

        return response()->json([
            'conversation' => $this->formatConversation($conversation),
        ]);
    }

    /**
     * Send a question to HTUT AI, invoke Segmind with the selected skill, and deduct points.
     */
    public function send(SendChatMessageRequest $request, AIChatService $chatService): JsonResponse|StreamedResponse
    {
        /** @var Customer|null $customer */
        $customer = $request->user('sanctum') ?? $request->user();

        if (! $customer instanceof Customer) {
            return response()->json([
                'message' => $request->input('category') === 'astrology'
                    ? 'Unauthenticated. Please log in to use Astrology.'
                    : 'Unauthenticated. Please log in to chat with HTUT AI.',
                'redirect_url' => '/login',
            ], 401);
        }

        if ($customer->isBanned()) {
            return response()->json(['message' => 'Your account is suspended.'], 403);
        }

        $prompt = trim($request->input('prompt'));
        $category = (string) $request->input('category', 'general');
        $rawSubCategory = $request->input('sub_category');
        $subCategory = is_string($rawSubCategory) && trim($rawSubCategory) !== ''
            ? strtolower(trim($rawSubCategory))
            : null;
        $responseType = $category === 'astrology'
            ? AstrologySkill::normalizeResponseType($request->input('response_type'))
            : ($request->filled('response_type') ? AstrologySkill::normalizeResponseType($request->input('response_type')) : null);
        $language = (string) $request->input('language', 'my');
        $model = $request->input('model');
        $conversationId = $request->input('conversation_id');

        if ($subCategory !== null) {
            $subCategoryModel = $chatService->findSubCategory($category, $subCategory);
            if (! $subCategoryModel || ! $subCategoryModel->is_active) {
                return response()->json([
                    'message' => 'Selected chat sub-category is not available.',
                ], 422);
            }
            if ($subCategoryModel->is_coming_soon) {
                return response()->json([
                    'message' => $language === 'my'
                        ? "{$subCategoryModel->label_my} ကဏ္ဍသည် မကြာမီ ရရှိတော့မည် ဖြစ်ပါသည်။"
                        : "{$subCategoryModel->label_en} is coming soon.",
                    'coming_soon' => true,
                ], 422);
            }
        }

        $pointCost = $chatService->resolvePointCost($category, $responseType, $subCategory);

        if (! $customer->hasEnoughPoints($pointCost)) {
            return response()->json([
                'message' => 'Insufficient points. Please top up your points to continue chatting with HTUT AI.',
                'required_points' => $pointCost,
                'current_points' => $customer->points,
            ], 402);
        }

        // Handle uploaded image or direct image URL
        $imageUrl = null;
        if ($request->hasFile('image')) {
            $disk = config('ai.providers.segmind.storage_disk', 'spaces');
            if (! in_array($disk, array_keys(config('filesystems.disks', [])))) {
                $disk = 'public';
            }
            /** @var UploadedFile $imageFile */
            $imageFile = $request->file('image');
            $filename = Str::uuid().'.'.$imageFile->getClientOriginalExtension();
            $path = $imageFile->storeAs('chat/images', $filename, $disk);
            $imageUrl = Storage::disk($disk)->url($path);
        } elseif ($request->filled('image_url')) {
            $imageUrl = $request->input('image_url');
        }

        // Resolve model based on category, explicit request, or attached image
        $model = $chatService->resolveModel($category, $model, $imageUrl);

        // Authenticated Customer mode with DB persistence and Point deduction
        if ($conversationId) {
            $conversation = ChatConversation::where('id', $conversationId)
                ->where('customer_id', $customer->id)
                ->firstOrFail();

            if ($subCategory === null && ! empty($conversation->sub_category)) {
                $subCategory = $conversation->sub_category;
            }
        } else {
            $shortTitle = Str::limit($prompt, 55, '...');
            $conversation = ChatConversation::create([
                'customer_id' => $customer->id,
                'title_en' => $shortTitle,
                'title_my' => $shortTitle,
                'category' => $category,
                'sub_category' => $subCategory,
            ]);
        }

        // Save User Message
        $userMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $prompt,
            'image_url' => $imageUrl,
            'category' => $category,
            'sub_category' => $subCategory,
        ]);

        // Load recent history context (up to last 6 messages excluding this new one)
        $history = ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('id', '<', $userMessage->id)
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get()
            ->reverse()
            ->map(fn (ChatMessage $m) => [
                'role' => $m->role,
                'content' => $m->content,
            ])
            ->values()
            ->toArray();

        $shouldStream = $request->boolean('stream')
            || $request->accepts('text/event-stream')
            || str_contains((string) $request->header('Accept', ''), 'text/event-stream');

        $promptForAi = $prompt;
        if ($category === 'astrology') {
            $contextPrefix = $this->buildCurrentMyanmarDateTimeContext();

            if ($customer->info && $customer->info->birthday) {
                $info = $customer->info;
                $dobStr = $info->birthday->format('Y-m-d');
                $profileParts = [
                    "Name={$info->name}",
                    "Gender={$info->gender}",
                    "Birthday={$dobStr}",
                ];

                if (! empty($info->birthtime)) {
                    try {
                        $parsedBt = Carbon::parse((string) $info->birthtime);
                        $profileParts[] = 'BirthTime='.$parsedBt->format('g:i A').' ('.$parsedBt->format('H:i').')';
                    } catch (\Throwable) {
                        $profileParts[] = "BirthTime={$info->birthtime}";
                    }
                }
                if (! empty($info->birthplace)) {
                    $profileParts[] = "BirthPlace={$info->birthplace}";
                }

                $profileParts[] = "Myanmar Birthday={$info->myanmar_birthday}";
                $profileParts[] = "Day={$info->day}";
                $profileParts[] = "Zodiac={$info->zodiac}";
                $profileParts[] = "Mahabote={$info->mahabote}";
                $profileParts[] = "Nakhat={$info->nakhat}";
                $profileParts[] = "San-Yand-Nakhat={$info->san_yat_natkhat}";

                $contextPrefix .= '[User Astrology Profile: '.implode(', ', $profileParts)."]\n";
            }

            $promptForAi = $contextPrefix.$prompt;
        }

        if ($shouldStream) {
            return response()->stream(function () use (
                $chatService,
                $prompt,
                $promptForAi,
                $category,
                $subCategory,
                $responseType,
                $history,
                $language,
                $customer,
                $model,
                $imageUrl,
                $conversation,
                $userMessage,
                $pointCost
            ) {
                @ignore_user_abort(true);
                @ini_set('zlib.output_compression', '0');
                @ini_set('implicit_flush', '1');

                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();

                $startPayload = [
                    'type' => 'start',
                    'conversation_id' => $conversation->id,
                    'user_message' => $this->formatMessage($userMessage),
                ];

                if ($category === 'astrology') {
                    $loadingMsgs = AstrologyProfileController::buildLoadingMessages(
                        $customer->info?->name ?? $customer->name,
                        $language,
                        [
                            'myanmar_birthday' => $customer->info?->myanmar_birthday,
                            'day' => $customer->info?->day,
                            'zodiac' => $customer->info?->zodiac,
                            'mahabote' => $customer->info?->mahabote,
                            'nakhat' => $customer->info?->nakhat,
                            'san_yat_natkhat' => $customer->info?->san_yat_natkhat,
                        ],
                    );
                    $startPayload['loading_steps'] = $loadingMsgs['loading_steps'];
                    $startPayload['fallback_steps'] = $loadingMsgs['fallback_steps'];
                }

                echo 'data: '.json_encode($startPayload)."\n\n";
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();

                try {
                    $aiResult = $chatService->streamChat(
                        message: $promptForAi,
                        category: $category,
                        history: $history,
                        language: $language,
                        requester: $customer,
                        model: $model,
                        onChunk: function (string $chunk) {
                            if (connection_aborted()) {
                                return;
                            }
                            echo 'data: '.json_encode([
                                'type' => 'chunk',
                                'content' => $chunk,
                            ])."\n\n";
                            if (ob_get_level() > 0) {
                                @ob_flush();
                            }
                            flush();
                        },
                        imageUrl: $imageUrl,
                        responseType: $responseType,
                        conversationId: $conversation->id,
                        displayPrompt: $prompt,
                        subCategory: $subCategory,
                    );

                    $assistantMessage = ChatMessage::create([
                        'conversation_id' => $conversation->id,
                        'role' => 'assistant',
                        'content' => $aiResult['content'],
                        'category' => $category,
                        'sub_category' => $subCategory,
                        'structured' => $aiResult['structured'],
                        'tokens_used' => $aiResult['tokens_used'],
                        'cost' => $aiResult['cost'],
                    ]);

                    $conversation->touch();

                    $isNoCharge = (bool) ($aiResult['no_charge'] ?? false);
                    $pointsDeducted = 0;

                    if (! $isNoCharge) {
                        $customer->spendPoints(
                            cost: $pointCost,
                            description: $responseType ? "HTUT AI Chat ({$category} - {$responseType})" : "HTUT AI Chat ({$category})",
                            referenceId: "chat_msg_{$assistantMessage->id}",
                            metadata: [
                                'conversation_id' => $conversation->id,
                                'model' => $aiResult['model'],
                                'response_type' => $responseType,
                            ],
                        );
                        $pointsDeducted = $pointCost;
                    }

                    echo 'data: '.json_encode([
                        'type' => 'done',
                        'conversation_id' => $conversation->id,
                        'conversation_title_en' => $conversation->title_en,
                        'conversation_title_my' => $conversation->title_my,
                        'assistant_message' => $this->formatMessage($assistantMessage),
                        'response_type' => $responseType,
                        'no_charge' => $isNoCharge,
                        'points_deducted' => $pointsDeducted,
                        'points_remaining' => $customer->fresh()->points,
                    ])."\n\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();

                    echo "data: [DONE]\n\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                } catch (\Throwable $e) {
                    echo 'data: '.json_encode([
                        'type' => 'error',
                        'message' => $e->getMessage(),
                    ])."\n\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                }
            }, 200, [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache, no-store, no-transform, must-revalidate',
                'Connection' => 'keep-alive',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        // Call Segmind via AIChatService
        $aiResult = $chatService->chat(
            message: $promptForAi,
            category: $category,
            history: $history,
            language: $language,
            requester: $customer,
            model: $model,
            imageUrl: $imageUrl,
            responseType: $responseType,
            conversationId: $conversation->id,
            displayPrompt: $prompt,
            subCategory: $subCategory,
        );

        // Save Assistant Message
        $assistantMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $aiResult['content'],
            'category' => $category,
            'sub_category' => $subCategory,
            'structured' => $aiResult['structured'],
            'tokens_used' => $aiResult['tokens_used'],
            'cost' => $aiResult['cost'],
        ]);

        // Update conversation metadata
        $conversation->touch();

        // Deduct points from Customer via Central Auth (skip when [NO_CHARGE] guardrail triggered)
        $isNoCharge = (bool) ($aiResult['no_charge'] ?? false);
        $pointsDeducted = 0;
        $spendResult = null;

        if (! $isNoCharge) {
            $spendResult = $customer->spendPoints(
                cost: $pointCost,
                description: $responseType ? "HTUT AI Chat ({$category} - {$responseType})" : "HTUT AI Chat ({$category})",
                referenceId: (string) $assistantMessage->id,
                metadata: [
                    'conversation_id' => $conversation->id,
                    'model' => $aiResult['model'],
                    'response_type' => $responseType,
                    'tokens_used' => $aiResult['tokens_used'],
                    'cost_usd' => $aiResult['cost'],
                ],
            );
            $pointsDeducted = $pointCost;
        }

        return response()->json([
            'conversation_id' => $conversation->id,
            'conversation_title_en' => $conversation->title_en,
            'conversation_title_my' => $conversation->title_my,
            'user_message' => $this->formatMessage($userMessage),
            'assistant_message' => $this->formatMessage($assistantMessage),
            'response_type' => $responseType,
            'no_charge' => $isNoCharge,
            'points_deducted' => $pointsDeducted,
            'points_remaining' => $customer->fresh()->points,
            'spend_result' => $spendResult,
        ]);
    }

    /**
     * Toggle pin status on a conversation.
     */
    public function togglePin(Request $request, ChatConversation $conversation): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();

        if ($conversation->customer_id !== $customer->id) {
            return response()->json(['message' => 'Unauthorized conversation access.'], 403);
        }

        $conversation->is_pinned = ! (bool) $conversation->is_pinned;
        $conversation->save();

        return response()->json([
            'success' => true,
            'is_pinned' => (bool) $conversation->is_pinned,
            'conversation' => $this->formatConversation($conversation),
        ]);
    }

    /**
     * Delete a conversation.
     */
    public function destroy(Request $request, ChatConversation $conversation): JsonResponse
    {
        /** @var Customer|null $customer */
        $customer = $request->user('sanctum') ?? $request->user();

        if (! $customer instanceof Customer) {
            return response()->json([
                'message' => 'Unauthenticated. Please log in to chat with HTUT AI.',
                'redirect_url' => '/login',
            ], 401);
        }

        if ($conversation->customer_id !== $customer->id) {
            return response()->json(['message' => 'Unauthorized conversation delete.'], 403);
        }

        $conversation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Conversation deleted successfully.',
        ]);
    }

    /**
     * Format a conversation matching frontend expectations.
     *
     * @return array<string, mixed>
     */
    protected function formatConversation(ChatConversation $conv): array
    {
        $updated = $conv->updated_at ?? now();

        return [
            'id' => (string) $conv->id,
            'title_en' => $conv->title_en,
            'title_my' => $conv->title_my,
            'titleEn' => $conv->title_en,
            'titleMy' => $conv->title_my,
            'category' => $conv->category,
            'sub_category' => $conv->sub_category,
            'is_pinned' => (bool) $conv->is_pinned,
            'isPinned' => (bool) $conv->is_pinned,
            'dateEn' => $this->formatDateEn($updated),
            'dateMy' => $this->formatDateMy($updated),
            'updated_at' => $updated->toIso8601String(),
            'messages' => $conv->messages->map(fn (ChatMessage $m) => $this->formatMessage($m))->values(),
        ];
    }

    /**
     * Format an individual chat message.
     *
     * @return array<string, mixed>
     */
    protected function formatMessage(ChatMessage $message): array
    {
        $created = $message->created_at ?? now();

        return [
            'id' => (string) $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'image_url' => $message->image_url,
            'category' => $message->category,
            'sub_category' => $message->sub_category,
            'timestamp' => $created->format('g:i A'),
            'structured' => $message->structured,
            'tokens_used' => $message->tokens_used,
            'created_at' => $created->toIso8601String(),
        ];
    }

    protected function formatDateEn(\DateTimeInterface $date): string
    {
        $carbon = Carbon::instance($date);
        if ($carbon->isToday()) {
            return 'Today • '.$carbon->format('g:i A');
        }
        if ($carbon->isYesterday()) {
            return 'Yesterday • '.$carbon->format('M d, Y');
        }

        return $carbon->format('M d, Y');
    }

    protected function formatDateMy(\DateTimeInterface $date): string
    {
        $carbon = Carbon::instance($date);
        if ($carbon->isToday()) {
            return 'ယနေ့ • '.$carbon->format('g:i A');
        }
        if ($carbon->isYesterday()) {
            return 'မနေ့က • '.$carbon->format('M d, Y');
        }

        return $carbon->format('M d, Y');
    }

    protected function buildCurrentMyanmarDateTimeContext(): string
    {
        $now = Carbon::now('Asia/Yangon');
        $todayStr = $now->format('Y-m-d');
        $dateTimeStr = $now->format('Y-m-d H:i:s');

        $myanmarDate = null;
        $myanmarYear = null;
        $weekdayMy = null;

        try {
            $calendar = app(CalendarAction::class)->handle($todayStr, $todayStr);
            $calendarData = json_decode(json_encode($calendar));
            $calInfo = $calendarData->info[0] ?? null;

            if ($calInfo && isset($calInfo->formatted)) {
                $myanmarYear = $calInfo->formatted->year_my ?? null;
                $weekdayMy = $calInfo->formatted->weekday_my ?? null;
                $myanmarDate = trim(implode(' ', array_filter([
                    $calInfo->formatted->year_my ? $calInfo->formatted->year_my.',' : null,
                    $calInfo->formatted->month_my ?? null,
                    $calInfo->formatted->day_my ?? null,
                    $calInfo->formatted->date_my ?? null,
                ])));
            }
        } catch (\Throwable) {
            // Fall back to Gregorian Asia/Yangon datetime only
        }

        $parts = ["DateTime={$dateTimeStr} (Asia/Yangon)"];
        if ($myanmarYear) {
            $parts[] = "Myanmar Year={$myanmarYear}";
        }
        if ($myanmarDate) {
            $parts[] = "Myanmar Date={$myanmarDate}";
        }
        if ($weekdayMy) {
            $parts[] = "Day={$weekdayMy}";
        }

        return '[Current DateTime: '.implode(', ', $parts)."]\n";
    }
}
