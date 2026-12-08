<?php

use App\Events\TestBroadcastEvent;
use App\Http\Controllers\Api\AIChatController;
use App\Http\Controllers\Api\AIGenerationStatusController;
use App\Http\Controllers\Api\AIImageEditController;
use App\Http\Controllers\Api\AIImageGenerationController;
use App\Http\Controllers\Api\AIImageToVideoController;
use App\Http\Controllers\Api\AIModelApiController;
use App\Http\Controllers\Api\AITemplateGenerationController;
use App\Http\Controllers\Api\AstrologyProfileController;
use App\Http\Controllers\Api\Auth\SocialAuthController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerGenerationController;
use App\Http\Controllers\Api\CustomerNotificationController;
use App\Http\Controllers\Api\HomePageController;
use App\Http\Controllers\Api\HtutCentralAuthController;
use App\Http\Controllers\Api\LandingPageController;
use App\Http\Controllers\Api\PaymentPackageController;
use App\Http\Controllers\Api\PointCostController;
use App\Http\Controllers\Api\S2STemplateController;
use App\Http\Controllers\Api\SliderController;
use App\Http\Controllers\Api\TemplateCategoryController;
use App\Http\Controllers\Api\TemplateController;
use App\Http\Middleware\VerifyEcosystemS2S;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| The shared API used by the mobile app and the admin dashboard.
|
| Auth model:
|  - Customers (mobile app) authenticate with Sanctum Bearer tokens.
|  - Admins (dashboard) authenticate with the session cookie via
|    Sanctum's stateful handling — the face-swap endpoint accepts both.
|
*/

// All Customer Authentication is handled exclusively via HTUT Central Auth SSO

// ── Mobile SDK Social Login (Direct mobile access with verified id_token, synced to Central Auth) ──
Route::post('/auth/{provider}/login', [SocialAuthController::class, 'login'])->middleware('throttle:30,1');

// HTUT Central Auth SSO & S2S Webhook
Route::prefix('v1')->group(function () {
    // ── Mobile SDK Social Login (Direct mobile access with verified id_token, synced to Central Auth) ──
    Route::post('auth/{provider}/login', [SocialAuthController::class, 'login'])->middleware('throttle:30,1');

    Route::get('auth/htut/redirect', [HtutCentralAuthController::class, 'redirect'])->name('api.v1.auth.htut.redirect');
    Route::get('auth/htut/callback', [HtutCentralAuthController::class, 'callback'])->name('api.v1.auth.htut.callback');
    Route::post('auth/htut/callback', [HtutCentralAuthController::class, 'mobileCallback'])->name('api.v1.auth.htut.mobile-callback');
    Route::post('htut/customer/sync', [HtutCentralAuthController::class, 'syncCustomerWebhook'])->name('api.v1.htut.customer.sync');
    Route::post('htut/packages/cache-clear', [HtutCentralAuthController::class, 'clearPackageCache'])->name('api.v1.htut.packages.cache-clear');

    // Ecosystem Server-to-Server (S2S) Template & Generation API (BalloneStar, Nayla, Tatlan, StarChannel)
    Route::prefix('s2s')->name('api.v1.s2s.')->group(function () {
        Route::middleware([VerifyEcosystemS2S::class.':app', 'throttle:120,1'])->group(function () {
            Route::get('templates', [S2STemplateController::class, 'templates'])->name('templates.index');
            Route::get('template-categories', [S2STemplateController::class, 'categories'])->name('template-categories.index');
            Route::get('templates/{slug}', [S2STemplateController::class, 'showTemplate'])->name('templates.show');
        });

        Route::middleware([VerifyEcosystemS2S::class.':user', 'throttle:60,1'])->group(function () {
            Route::post('templates/{slug}/generate', [S2STemplateController::class, 'generate'])->name('templates.generate');
            Route::get('generations', [S2STemplateController::class, 'generations'])->name('generations.index');
            Route::get('generations/{generation}', [S2STemplateController::class, 'showGeneration'])->name('generations.show');
            Route::delete('generations/{generation}', [S2STemplateController::class, 'destroyGeneration'])->name('generations.destroy');
        });
    });
});

Route::prefix('v1')->group(function () {
    Route::get('sliders', [SliderController::class, 'index']);
    Route::get('templates', [TemplateController::class, 'index']);
    Route::get('templates/{slug}', [TemplateController::class, 'show']);
    Route::get('template-categories', [TemplateCategoryController::class, 'index']);
    Route::get('point-costs', [PointCostController::class, 'index']);
    Route::get('ai-models', [AIModelApiController::class, 'index']);
    Route::get('chat/models', [AIChatController::class, 'models']);

    // Home Page Dynamic Content & Ecosystem Project Landings
    Route::get('landing-pages', [LandingPageController::class, 'index']);
    Route::get('landing-pages/{slug}', [LandingPageController::class, 'show']);
    Route::get('ecosystem-page', [HomePageController::class, 'ecosystemPage']);
    Route::get('project-landings', [HomePageController::class, 'projectLandings']);
    Route::get('project-landings/{identifier}', [HomePageController::class, 'projectLandingDetail']);
    Route::get('home-heroes', [HomePageController::class, 'heroes']);
    Route::get('home-showcases', [HomePageController::class, 'showcases']);
    Route::get('home-features', [HomePageController::class, 'features']);
    Route::get('partners', [HomePageController::class, 'partners']);
    Route::get('packages', [PaymentPackageController::class, 'index']);
    Route::get('settings/footer', [HomePageController::class, 'footerSettings']);

    // Local Dev Testing Routes (WebSockets & SSE Streaming) — disabled in production
    if (! app()->isProduction()) {
        Route::get('test/broadcast', function () {
            broadcast(new TestBroadcastEvent(
                message: 'Hello from Laravel Reverb! WebSocket real-time broadcast is active 🚀',
                meta: ['triggered_by' => 'web_tester', 'sent_at' => now()->toIso8601String()]
            ));

            return response()->json([
                'status' => 'success',
                'message' => 'Event broadcasted to Reverb on channel [test-channel]!',
                'timestamp' => now()->toIso8601String(),
            ]);
        });

        Route::match(['GET', 'POST'], 'test/stream-chat', function (Request $request) {
            $prompt = $request->input('prompt', 'Why is HTUT AI so fast?');

            return response()->stream(function () use ($prompt) {
                $words = [
                    '✨', 'Hello!', 'This', 'is', 'a', 'live', 'SSE', '(Server-Sent', 'Events)', 'stream', 'from', 'HTUT', 'AI.',
                    "\n\n",
                    'You', 'asked:', '"'.htmlspecialchars($prompt).'"',
                    "\n\n",
                    '⚡', 'Real-time', 'tokens', 'stream', 'directly', 'from', 'our', 'backend',
                    'to', 'your', 'client', 'without', 'waiting', 'for', 'the', 'entire', 'response', 'to', 'finish.',
                    "\n\n",
                    '🚀', 'Laravel', 'Reverb', 'handles', 'the', 'WebSockets,', 'and', 'PHP', 'SSE', 'handles', 'the', 'conversational', 'streaming!',
                    "\n\n",
                    'Everything', 'is', 'working', 'perfectly! ✅',
                ];

                foreach ($words as $word) {
                    if (connection_aborted()) {
                        break;
                    }
                    $payload = json_encode([
                        'type' => 'chunk',
                        'content' => $word.' ',
                    ]);
                    echo "data: {$payload}\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    usleep(80000); // 80ms delay per word to simulate AI generation
                }

                echo "data: [DONE]\n\n";
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }, 200, [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
                'X-Accel-Buffering' => 'no',
            ]);
        });
    }

    Route::get('chat/categories', [AIChatController::class, 'categories']);
});

Route::prefix('v1')->middleware(['auth:sanctum', 'customer.not-banned'])->group(function () {
    Route::post('auth/logout', [CustomerAuthController::class, 'logout']);
    Route::get('auth/me', [CustomerAuthController::class, 'me']);
    Route::post('auth/set-password', [CustomerAuthController::class, 'setPassword'])->middleware('throttle:10,1');
    Route::post('auth/change-password', [CustomerAuthController::class, 'changePassword'])->middleware('throttle:10,1');
    Route::post('customer/avatar', [CustomerAuthController::class, 'updateAvatar']);
    Route::post('customer/fcm-token', [CustomerNotificationController::class, 'storeFcmToken']);

    // Customer Notifications & History
    Route::get('notifications', [CustomerNotificationController::class, 'index']);
    Route::get('notifications/unread-count', [CustomerNotificationController::class, 'unreadCount']);
    Route::post('notifications/read-all', [CustomerNotificationController::class, 'markAllAsRead']);
    Route::post('notifications/{notification}/read', [CustomerNotificationController::class, 'markAsRead']);
    Route::delete('notifications', [CustomerNotificationController::class, 'destroyAll']);
    Route::delete('notifications/{notification}', [CustomerNotificationController::class, 'destroy']);

    Route::post('packages/checkout', [PaymentPackageController::class, 'checkout']);

    // Customer Chat Conversations & Messages
    Route::get('chat/conversations', [AIChatController::class, 'index']);
    Route::get('chat/conversations/{conversation}', [AIChatController::class, 'show']);
    Route::post('chat/conversations/{conversation}/pin', [AIChatController::class, 'togglePin']);
    Route::delete('chat/conversations/{conversation}', [AIChatController::class, 'destroy']);
    // Customer AI Chat Question (Requires Bearer token authentication & sufficient points)
    Route::post('chat/send', [AIChatController::class, 'send'])->middleware('throttle:30,1');

    // Customer Astrology Profile (Requires Bearer token authentication)
    Route::get('astrology/profile', [AstrologyProfileController::class, 'show']);
    Route::post('astrology/profile', [AstrologyProfileController::class, 'store']);

    Route::post('templates/{slug}/generate', [AITemplateGenerationController::class, 'store'])->middleware('throttle:20,1');
    Route::post('ai/template-generate', [AITemplateGenerationController::class, 'store'])->middleware('throttle:20,1');
    Route::post('ai/images', [AIImageGenerationController::class, 'store'])->middleware('throttle:20,1');
    Route::post('ai/image-to-video', [AIImageToVideoController::class, 'store'])->middleware('throttle:10,1');
    Route::post('ai/image-edit', [AIImageEditController::class, 'store'])->middleware('throttle:20,1');
    Route::get('ai/generations/{generation}', [AIGenerationStatusController::class, 'show']);
    Route::get('ai/generations/{generation}/download', [AIGenerationStatusController::class, 'download']);
    Route::delete('ai/generations/{generation}', [AIGenerationStatusController::class, 'destroy']);
    Route::get('customer/generations', [CustomerGenerationController::class, 'index']);
});
