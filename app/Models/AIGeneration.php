<?php

namespace App\Models;

use Database\Factories\AIGenerationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** @property int $id */
/** @property int|null $user_id */
/** @property int|null $customer_id */
/** @property int $provider_id */
/** @property int|null $template_id */
/** @property string $operation */
/** @property string $status */
/** @property string|null $request_id */
/** @property string|null $cost */
/** @property string|null $currency */
/** @property int|null $duration_ms */
/** @property array<int|string, mixed>|null $input_metadata */
/** @property array<int|string, mixed>|null $output_metadata */
/** @property array<string, mixed>|null $output */
/** @property array<string, mixed>|null $raw_response */
/** @property string|null $error */
/** @property string|null $client_idempotency_token */
/** @property Carbon|null $created_at */
/** @property Carbon|null $updated_at */
/** @property Customer|null $customer */
/** @property Template|null $template */
#[Fillable([
    'user_id',
    'customer_id',
    'provider_id',
    'template_id',
    'operation',
    'status',
    'request_id',
    'cost',
    'currency',
    'coins_spent',
    'points_spent',
    'duration_ms',
    'input_metadata',
    'output_metadata',
    'thumbnail_path',
    'raw_response',
    'error',
    'client_idempotency_token',
    'submission_state',
    'submitted_at',
    'reconciliation_attempted',
    'points_refunded',
    'refunded_at',
])]
class AIGeneration extends Model
{
    /** @use HasFactory<AIGenerationFactory> */
    use HasFactory;

    /** The table associated with the model. */
    protected $table = 'ai_generations';

    protected $appends = [
        'points_spent',
    ];

    public function getPointsSpentAttribute(): ?int
    {
        return $this->coins_spent;
    }

    public function setPointsSpentAttribute(?int $value): void
    {
        $this->attributes['coins_spent'] = $value;
    }

    public const CLIENT_IDEMPOTENCY_TOKEN_MAX_LENGTH = 255;

    public const OPERATION_IMAGE = 'image-generation';

    public const OPERATION_FACE_SWAP = 'face-swap';

    public const OPERATION_VIDEO_FACE_SWAP = 'video-face-swap';

    public const OPERATION_IMAGE_TO_VIDEO = 'image-to-video';

    public const OPERATION_IMAGE_EDIT = 'image-editing';

    public const OPERATION_CHAT = 'chat';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const SUBMISSION_SUBMITTING = 'submitting';
    public const SUBMISSION_SUBMITTED = 'submitted';
    public const SUBMISSION_UNRECONCILED = 'unreconciled';

    /** Image/video generations stuck in queued/processing for longer than this are considered abandoned. */
    public const TIMEOUT_MINUTES = 90;

    /** Live HTTP chat streams stuck in processing (e.g. due to server restart/disconnect) time out quickly. */
    public const CHAT_TIMEOUT_MINUTES = 3;

    /** The provider that served this generation. */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(AIProvider::class);
    }

    /** The template used for this generation (face swaps). */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    /** The admin user who requested this generation, if any. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The customer who requested this generation, if any. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Accessor: alias output_metadata as output for frontend consumption. */
    public function getOutputAttribute(): ?array
    {
        return $this->output_metadata;
    }

    /**
     * Atomically and durably refund points if they have been spent and not already refunded.
     * Guarantees exact-once refund behavior.
     */
    public function refundPointsOnce(string $reason = 'AI Generation failed'): bool
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($reason) {
            $locked = self::where('id', $this->id)->lockForUpdate()->first();
            if (! $locked) {
                return false;
            }

            $spent = (int) ($locked->coins_spent ?? 0);
            $alreadyRefunded = (int) ($locked->points_refunded ?? 0);

            if ($spent <= 0 || $alreadyRefunded > 0 || $locked->refunded_at !== null) {
                return false;
            }

            $customer = $locked->customer_id ? Customer::find($locked->customer_id) : null;
            if (! $customer || empty($customer->central_auth_uuid)) {
                return false;
            }

            $refundRef = "gen_{$locked->id}_refund";
            $res = \App\Services\CentralAuthPointService::addPoints(
                $customer->central_auth_uuid,
                $spent,
                $reason,
                $refundRef,
                ['generation_id' => $locked->id, 'operation' => $locked->operation]
            );

            if ($res['success'] ?? false) {
                $locked->update([
                    'points_refunded' => $spent,
                    'refunded_at' => now(),
                ]);

                $this->points_refunded = $spent;
                $this->refunded_at = $locked->refunded_at;

                return true;
            }

            return false;
        });
    }

    /** Scope: find generations stuck in queued/processing for too long. */
    public function scopeStuck(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_QUEUED, self::STATUS_PROCESSING])
            ->where(function (Builder $q) {
                $q->where(function (Builder $chat) {
                    $chat->where('operation', self::OPERATION_CHAT)
                        ->where('created_at', '<', now()->subMinutes(self::CHAT_TIMEOUT_MINUTES));
                })->orWhere(function (Builder $other) {
                    $other->where('operation', '!=', self::OPERATION_CHAT)
                        ->where('created_at', '<', now()->subMinutes(self::TIMEOUT_MINUTES));
                });
            });
    }

    /** Mark stuck generations as failed without affecting image/video 90-minute timeout. */
    public static function failStuck(): int
    {
        $chatCount = static::whereIn('status', [self::STATUS_QUEUED, self::STATUS_PROCESSING])
            ->where('operation', self::OPERATION_CHAT)
            ->where('created_at', '<', now()->subMinutes(self::CHAT_TIMEOUT_MINUTES))
            ->update([
                'status' => self::STATUS_FAILED,
                'coins_spent' => 0,
                'error' => 'Chat stream interrupted — server restarted or connection dropped (no points deducted).',
            ]);

        $otherCount = static::whereIn('status', [self::STATUS_QUEUED, self::STATUS_PROCESSING])
            ->where('operation', '!=', self::OPERATION_CHAT)
            ->where('created_at', '<', now()->subMinutes(self::TIMEOUT_MINUTES))
            ->update([
                'status' => self::STATUS_FAILED,
                'error' => 'Generation timed out — request abandoned or server disconnected.',
            ]);

        return $chatCount + $otherCount;
    }

    /** Get the attributes that should be cast. */
    protected function casts(): array
    {
        return [
            'cost' => 'decimal:4',
            'coins_spent' => 'integer',
            'points_refunded' => 'integer',
            'input_metadata' => 'array',
            'output_metadata' => 'array',
            'raw_response' => 'array',
            'submitted_at' => 'datetime',
            'refunded_at' => 'datetime',
            'reconciliation_attempted' => 'boolean',
        ];
    }

    public function getOutputUrlAttribute(): ?string
    {
        $meta = $this->output_metadata;
        if (! is_array($meta) || $meta === []) {
            return null;
        }

        if (isset($meta[0]) && is_string($meta[0]) && $meta[0] !== '') {
            return $meta[0];
        }

        foreach (['video_url', 'url', 'image_url'] as $key) {
            if (! empty($meta[$key]) && is_string($meta[$key])) {
                return $meta[$key];
            }
        }

        return null;
    }

    public function isVideoOperation(): bool
    {
        return in_array($this->operation, [
            self::OPERATION_VIDEO_FACE_SWAP,
            self::OPERATION_IMAGE_TO_VIDEO,
        ], true);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (! empty($this->thumbnail_path)) {
            if (str_starts_with($this->thumbnail_path, 'http')) {
                return $this->thumbnail_path;
            }

            return \Illuminate\Support\Facades\Storage::disk('spaces')->url($this->thumbnail_path);
        }

        if (! $this->isVideoOperation() && $this->output_url) {
            return $this->output_url;
        }

        if ($this->relationLoaded('template') && $this->template?->thumbnail_url) {
            return $this->template->thumbnail_url;
        }

        return null;
    }

    protected static function booted(): void
    {
        static::updated(function (self $generation): void {
            if (! $generation->wasChanged('status') || ! $generation->customer_id) {
                return;
            }

            if (! in_array($generation->status, [self::STATUS_COMPLETED, self::STATUS_FAILED], true)) {
                return;
            }

            $isSuccess = $generation->status === self::STATUS_COMPLETED;

            if ($isSuccess && $generation->isVideoOperation() && empty($generation->thumbnail_path)) {
                app(\App\Services\VideoThumbnailService::class)->generateForGeneration($generation);
            }

            $customer = Customer::find($generation->customer_id);
            if (! $customer) {
                return;
            }

            $templateName = null;
            if ($generation->template_id) {
                $templateName = Template::query()
                    ->whereKey($generation->template_id)
                    ->value('name');
            }

            $type = $isSuccess
                ? CustomerNotification::TYPE_GENERATION_SUCCESS
                : CustomerNotification::TYPE_GENERATION_FAILED;

            $isChat = $generation->operation === self::OPERATION_CHAT;
            $inputMeta = is_array($generation->input_metadata) ? $generation->input_metadata : [];
            $conversationId = isset($inputMeta['conversation_id']) ? (int) $inputMeta['conversation_id'] : null;

            if ($isChat) {
                $rawQuestion = trim((string) ($inputMeta['display_prompt'] ?? ''));
                if ($rawQuestion === '' && ! empty($inputMeta['prompt'])) {
                    $cleaned = preg_replace('/^(\[[^\]]+\]\s*\n?)+/u', '', (string) $inputMeta['prompt']);
                    $rawQuestion = trim((string) $cleaned);
                }
                $questionPreview = $rawQuestion !== ''
                    ? \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $rawQuestion) ?? $rawQuestion, 55)
                    : 'HTUT AI';

                $title = $questionPreview;
                $body = $isSuccess
                    ? 'သင့်မေးခွန်းအတွက် အဖြေအဆင်သင့်ဖြစ်ပါပြီ'
                    : 'ချိတ်ဆက်မှု ပြတ်တောက်သွားပါသည် — ပြန်လည်ကြိုးစားနိုင်ပါသည်';
                $targetUrl = $conversationId ? "/chat/{$conversationId}" : '/chat';
            } else {
                $label = $templateName ?: 'HTUT AI';
                $title = $label;
                $body = $isSuccess
                    ? ($templateName
                        ? "{$templateName} ဖန်တီးမှု ပြီးစီးပါပြီ!"
                        : 'သင့် AI ဖန်တီးမှု ပြီးစီးပါပြီ!')
                    : ($generation->error
                        ? "{$label} မအောင်မြင်ပါ: {$generation->error}"
                        : "{$label} ဖန်တီးမှု မအောင်မြင်ပါ။ ထပ်မံကြိုးစားပါ။");
                $targetUrl = "/generations/{$generation->id}";
            }

            try {
                app(\App\Services\FcmNotificationService::class)->notifyCustomer(
                    customer: $customer,
                    type: $type,
                    title: $title,
                    body: $body,
                    data: array_filter([
                        'generation_id' => $generation->id,
                        'conversation_id' => $conversationId,
                        'template_id' => $generation->template_id,
                        'template_name' => $templateName,
                        'operation' => $generation->operation,
                        'status' => $generation->status,
                        'output_url' => $generation->output_url,
                    ], fn ($v) => $v !== null),
                    imageUrl: $isSuccess && is_string($generation->thumbnail_url) && str_starts_with($generation->thumbnail_url, 'http')
                        ? $generation->thumbnail_url
                        : null,
                    webUrl: $targetUrl,
                    mobileUrl: $targetUrl,
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to send generation notification: '.$e->getMessage());
            }
        });
    }
}