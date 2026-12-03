<?php

use App\Http\Controllers\Admin\AdminAIChatController;
use App\Http\Controllers\Admin\AIController;
use App\Http\Controllers\Admin\AIModelController;
use App\Http\Controllers\Admin\ApiDocsSettingsController;
use App\Http\Controllers\Admin\APIPlaygroundController;
use App\Http\Controllers\Admin\APIRequestLogController;
use App\Http\Controllers\Admin\ChatCategoryController;
use App\Http\Controllers\Admin\ChatSubCategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GenerationTypeController;
use App\Http\Controllers\Admin\HomeFeatureController;
use App\Http\Controllers\Admin\HomeHeroController;
use App\Http\Controllers\Admin\HomeShowcaseController;
use App\Http\Controllers\Admin\LandingPageController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\QueueController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SliderController;
use App\Http\Controllers\Admin\TemplateCategoryController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\TemplateTagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoUploadController;
use App\Http\Controllers\Api\AIGenerationStatusController;
use App\Http\Controllers\Api\AIImageEditController;
use App\Http\Controllers\Api\AIImageGenerationController;
use App\Http\Controllers\Api\AIImageToVideoController;
use App\Http\Controllers\Api\AITemplateGenerationController;
use App\Http\Controllers\Api\Auth\SocialAuthController;
use App\Http\Controllers\Api\HtutCentralAuthController;
use App\Http\Controllers\ApiDocsAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// HTUT Central Auth SSO Web Aliases
Route::post('auth/{provider}/login', [SocialAuthController::class, 'login'])->middleware('throttle:30,1');
Route::post('v1/auth/{provider}/login', [SocialAuthController::class, 'login'])->middleware('throttle:30,1');
Route::get('v1/auth/htut/redirect', [HtutCentralAuthController::class, 'redirect']);
Route::get('v1/auth/htut/callback', [HtutCentralAuthController::class, 'callback']);
Route::post('v1/auth/htut/callback', [HtutCentralAuthController::class, 'mobileCallback']);
Route::post('v1/htut/customer/sync', [HtutCentralAuthController::class, 'syncCustomerWebhook']);

// Public Password-Protected API Docs Gate
Route::get('docs/api/unlock', [ApiDocsAuthController::class, 'showUnlock'])->name('api-docs.unlock');
Route::post('docs/api/unlock', [ApiDocsAuthController::class, 'unlock'])->middleware('throttle:10,1')->name('api-docs.unlock.submit');
Route::post('docs/api/lock', [ApiDocsAuthController::class, 'lock'])->name('api-docs.lock');
Route::post('v1/htut/packages/cache-clear', [HtutCentralAuthController::class, 'clearPackageCache']);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Placeholder sections — real pages land in later phases.
    Route::inertia('ai', 'coming-soon', ['title' => 'AI Generation'])->name('ai');
});

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    // Users
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->middleware('permission:users.create')->name('users.create');
    Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.edit')->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.edit')->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');

    // Roles & Permissions
    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->middleware('permission:roles.create')->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.create')->name('roles.store');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:roles.edit')->name('roles.edit');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.edit')->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.delete')->name('roles.destroy');

    Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:roles.view')->name('permissions.index');

    // AI Providers
    Route::get('providers', [ProviderController::class, 'index'])->middleware('permission:providers.view')->name('providers.index');
    Route::patch('providers/{provider}/toggle', [ProviderController::class, 'toggle'])->middleware('permission:providers.edit')->name('providers.toggle');

    // AI Studio & Generations
    Route::get('ai', [AIController::class, 'index'])->middleware('permission:ai.view')->name('ai.index');
    Route::post('ai/templates/{slug}/generate', [AITemplateGenerationController::class, 'store'])->middleware('permission:ai.generate')->name('ai.templates.generate');
    Route::post('ai/template-generate', [AITemplateGenerationController::class, 'store'])->middleware('permission:ai.generate')->name('ai.template-generate');
    Route::post('ai/images', [AIImageGenerationController::class, 'store'])->middleware('permission:ai.generate')->name('ai.images');
    Route::post('ai/image-to-video', [AIImageToVideoController::class, 'store'])->middleware('permission:ai.generate')->name('ai.image-to-video');
    Route::post('ai/image-edit', [AIImageEditController::class, 'store'])->middleware('permission:ai.generate')->name('ai.image-edit');
    Route::get('ai/generations/{generation}', [AIGenerationStatusController::class, 'show'])->middleware('permission:ai.view')->name('ai.generations.show');
    Route::delete('ai/generations/{generation}', [AIGenerationStatusController::class, 'destroy'])->middleware('permission:ai.delete')->name('ai.generations.destroy');
    Route::get('ai/generations/{generation}/download', [AIController::class, 'download'])->middleware('permission:ai.view')->name('ai.download');

    // Admin AI Chat Desk
    Route::prefix('ai-chat')->name('ai-chat.')->group(function () {
        Route::get('/', [AdminAIChatController::class, 'index'])->middleware('permission:ai_chat.view')->name('index');
        Route::post('/calculate-dob', [AdminAIChatController::class, 'calculateDob'])->middleware('permission:ai_chat.view')->name('calculate-dob');
        Route::get('/conversations/{conversation}', [AdminAIChatController::class, 'show'])->middleware('permission:ai_chat.view')->name('conversations.show');
        Route::post('/send', [AdminAIChatController::class, 'send'])->middleware('permission:ai_chat.create')->name('send');
        Route::delete('/conversations/{conversation}', [AdminAIChatController::class, 'destroy'])->middleware('permission:ai_chat.delete')->name('conversations.destroy');
    });

    // Queue Monitor
    Route::get('queue', [QueueController::class, 'index'])->middleware('permission:queue.view')->name('queue.index');
    Route::get('queue/metrics', [QueueController::class, 'metrics'])->middleware('permission:queue.view')->name('queue.metrics');
    Route::post('queue/{generation}/retry', [QueueController::class, 'retry'])->middleware('permission:queue.retry')->name('queue.retry');

    // Video Uploads
    Route::get('video-uploads', [VideoUploadController::class, 'index'])->middleware('permission:video_uploads.view')->name('video-uploads.index');
    Route::post('video-uploads', [VideoUploadController::class, 'store'])->middleware('permission:video_uploads.create')->name('video-uploads.store');
    Route::delete('video-uploads/{videoUpload}', [VideoUploadController::class, 'destroy'])->middleware('permission:video_uploads.delete')->name('video-uploads.destroy');

    // API Playground & API Logs
    Route::get('api-playground', [APIPlaygroundController::class, 'index'])->middleware('permission:api.playground')->name('api-playground.index');
    Route::get('api-logs', [APIRequestLogController::class, 'index'])->middleware('permission:api.logs.view')->name('api-logs.index');
    Route::get('api-logs/{log}', [APIRequestLogController::class, 'show'])->middleware('permission:api.logs.view')->name('api-logs.show');

    // Templates
    Route::get('templates', [TemplateController::class, 'index'])->middleware('permission:templates.view')->name('templates.index');
    Route::get('templates/create', [TemplateController::class, 'create'])->middleware('permission:templates.create')->name('templates.create');
    Route::post('templates', [TemplateController::class, 'store'])->middleware('permission:templates.create')->name('templates.store');
    Route::post('templates/reorder', [TemplateController::class, 'reorder'])->middleware('permission:templates.edit')->name('templates.reorder');
    Route::post('templates/from-generation/{generation}', [TemplateController::class, 'storeFromGeneration'])->middleware('permission:templates.create')->name('templates.from-generation');
    Route::get('templates/{template}/edit', [TemplateController::class, 'edit'])->middleware('permission:templates.edit')->name('templates.edit');
    Route::put('templates/{template}', [TemplateController::class, 'update'])->middleware('permission:templates.edit')->name('templates.update');
    Route::delete('templates/{template}', [TemplateController::class, 'destroy'])->middleware('permission:templates.delete')->name('templates.destroy');

    // Template Categories
    Route::get('template-categories', [TemplateCategoryController::class, 'index'])->middleware('permission:template_categories.view')->name('template-categories.index');
    Route::get('template-categories/create', [TemplateCategoryController::class, 'create'])->middleware('permission:template_categories.create')->name('template-categories.create');
    Route::post('template-categories', [TemplateCategoryController::class, 'store'])->middleware('permission:template_categories.create')->name('template-categories.store');
    Route::get('template-categories/{category}/edit', [TemplateCategoryController::class, 'edit'])->middleware('permission:template_categories.edit')->name('template-categories.edit');
    Route::put('template-categories/{category}', [TemplateCategoryController::class, 'update'])->middleware('permission:template_categories.edit')->name('template-categories.update');
    Route::delete('template-categories/{category}', [TemplateCategoryController::class, 'destroy'])->middleware('permission:template_categories.delete')->name('template-categories.destroy');

    // Template Tags
    Route::get('template-tags', [TemplateTagController::class, 'index'])->middleware('permission:template_tags.view')->name('template-tags.index');
    Route::get('template-tags/create', [TemplateTagController::class, 'create'])->middleware('permission:template_tags.create')->name('template-tags.create');
    Route::post('template-tags', [TemplateTagController::class, 'store'])->middleware('permission:template_tags.create')->name('template-tags.store');
    Route::get('template-tags/{tag}/edit', [TemplateTagController::class, 'edit'])->middleware('permission:template_tags.edit')->name('template-tags.edit');
    Route::put('template-tags/{tag}', [TemplateTagController::class, 'update'])->middleware('permission:template_tags.edit')->name('template-tags.update');
    Route::delete('template-tags/{tag}', [TemplateTagController::class, 'destroy'])->middleware('permission:template_tags.delete')->name('template-tags.destroy');

    // Customers
    Route::get('customers', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
    Route::get('customers/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('customers.show');
    Route::patch('customers/{customer}/ban', [CustomerController::class, 'ban'])->middleware('permission:customers.edit')->name('customers.ban');
    Route::patch('customers/{customer}/unban', [CustomerController::class, 'unban'])->middleware('permission:customers.edit')->name('customers.unban');
    Route::post('customers/{customer}/add-points', [CustomerController::class, 'addPoints'])->middleware('permission:customers.edit')->name('customers.add-points');
    Route::post('customers/{customer}/add-coins', [CustomerController::class, 'addPoints'])->middleware('permission:customers.edit')->name('customers.add-coins');
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('customers.destroy');

    // Landing Pages CMS (/landing-ai-baydin, /landing-ai-video, /landing-ai-image)
    Route::get('landing-pages', [LandingPageController::class, 'index'])->middleware('permission:home_content.view')->name('landing-pages.index');
    Route::put('landing-pages/{slug}', [LandingPageController::class, 'update'])->middleware('permission:home_content.edit')->name('landing-pages.update');
    Route::post('landing-pages/upload-media', [LandingPageController::class, 'uploadMedia'])->middleware('permission:home_content.edit')->name('landing-pages.upload-media');

    // Home Page Content (Heroes, Showcases, Features)
    foreach ([
        ['prefix' => 'home-heroes', 'param' => 'home_hero', 'controller' => HomeHeroController::class],
        ['prefix' => 'home-showcases', 'param' => 'home_showcase', 'controller' => HomeShowcaseController::class],
        ['prefix' => 'home-features', 'param' => 'home_feature', 'controller' => HomeFeatureController::class],
    ] as $homeRes) {
        Route::get($homeRes['prefix'], [$homeRes['controller'], 'index'])->middleware('permission:home_content.view')->name($homeRes['prefix'].'.index');
        Route::get($homeRes['prefix'].'/create', [$homeRes['controller'], 'create'])->middleware('permission:home_content.create')->name($homeRes['prefix'].'.create');
        Route::post($homeRes['prefix'], [$homeRes['controller'], 'store'])->middleware('permission:home_content.create')->name($homeRes['prefix'].'.store');
        Route::get($homeRes['prefix'].'/{'.$homeRes['param'].'}/edit', [$homeRes['controller'], 'edit'])->middleware('permission:home_content.edit')->name($homeRes['prefix'].'.edit');
        Route::put($homeRes['prefix'].'/{'.$homeRes['param'].'}', [$homeRes['controller'], 'update'])->middleware('permission:home_content.edit')->name($homeRes['prefix'].'.update');
        Route::patch($homeRes['prefix'].'/{'.$homeRes['param'].'}', [$homeRes['controller'], 'update'])->middleware('permission:home_content.edit');
        Route::delete($homeRes['prefix'].'/{'.$homeRes['param'].'}', [$homeRes['controller'], 'destroy'])->middleware('permission:home_content.delete')->name($homeRes['prefix'].'.destroy');
    }

    // Partners
    Route::get('partners', [PartnerController::class, 'index'])->middleware('permission:partners.view')->name('partners.index');
    Route::get('partners/create', [PartnerController::class, 'create'])->middleware('permission:partners.create')->name('partners.create');
    Route::post('partners', [PartnerController::class, 'store'])->middleware('permission:partners.create')->name('partners.store');
    Route::get('partners/{partner}/edit', [PartnerController::class, 'edit'])->middleware('permission:partners.edit')->name('partners.edit');
    Route::put('partners/{partner}', [PartnerController::class, 'update'])->middleware('permission:partners.edit')->name('partners.update');
    Route::patch('partners/{partner}', [PartnerController::class, 'update'])->middleware('permission:partners.edit');
    Route::delete('partners/{partner}', [PartnerController::class, 'destroy'])->middleware('permission:partners.delete')->name('partners.destroy');

    // Settings & API Docs Access
    Route::get('settings', [SettingController::class, 'index'])->middleware('permission:settings.view')->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->middleware('permission:settings.edit')->name('settings.update');
    Route::get('settings/api-docs', [ApiDocsSettingsController::class, 'index'])->middleware('permission:api.docs.view')->name('settings.api-docs.index');
    Route::put('settings/api-docs', [ApiDocsSettingsController::class, 'update'])->middleware('permission:api.docs.edit')->name('settings.api-docs.update');

    // Chat Categories
    Route::prefix('chat-categories')->name('chat-categories.')->group(function () {
        Route::get('/', [ChatCategoryController::class, 'index'])->middleware('permission:chat_categories.view')->name('index');
        Route::post('/', [ChatCategoryController::class, 'store'])->middleware('permission:chat_categories.create')->name('store');
        Route::put('{chatCategory}', [ChatCategoryController::class, 'update'])->middleware('permission:chat_categories.edit')->name('update');
        Route::patch('{chatCategory}/toggle', [ChatCategoryController::class, 'toggle'])->middleware('permission:chat_categories.edit')->name('toggle');
        Route::delete('{chatCategory}', [ChatCategoryController::class, 'destroy'])->middleware('permission:chat_categories.delete')->name('destroy');
    });

    // Chat Sub-Categories
    Route::prefix('chat-sub-categories')->name('chat-sub-categories.')->group(function () {
        Route::get('/', [ChatSubCategoryController::class, 'index'])->middleware('permission:chat_sub_categories.view')->name('index');
        Route::get('create', [ChatSubCategoryController::class, 'create'])->middleware('permission:chat_sub_categories.create')->name('create');
        Route::post('/', [ChatSubCategoryController::class, 'store'])->middleware('permission:chat_sub_categories.create')->name('store');
        Route::get('{chatSubCategory}/edit', [ChatSubCategoryController::class, 'edit'])->middleware('permission:chat_sub_categories.edit')->name('edit');
        Route::put('{chatSubCategory}', [ChatSubCategoryController::class, 'update'])->middleware('permission:chat_sub_categories.edit')->name('update');
        Route::patch('{chatSubCategory}/toggle', [ChatSubCategoryController::class, 'toggle'])->middleware('permission:chat_sub_categories.edit')->name('toggle');
        Route::patch('{chatSubCategory}/toggle-coming-soon', [ChatSubCategoryController::class, 'toggleComingSoon'])->middleware('permission:chat_sub_categories.edit')->name('toggle-coming-soon');
        Route::delete('{chatSubCategory}', [ChatSubCategoryController::class, 'destroy'])->middleware('permission:chat_sub_categories.delete')->name('destroy');
    });

    // Sliders
    Route::get('sliders', [SliderController::class, 'index'])->middleware('permission:sliders.view')->name('sliders.index');
    Route::get('sliders/create', [SliderController::class, 'create'])->middleware('permission:sliders.create')->name('sliders.create');
    Route::post('sliders', [SliderController::class, 'store'])->middleware('permission:sliders.create')->name('sliders.store');
    Route::get('sliders/{slider}/edit', [SliderController::class, 'edit'])->middleware('permission:sliders.edit')->name('sliders.edit');
    Route::put('sliders/{slider}', [SliderController::class, 'update'])->middleware('permission:sliders.edit')->name('sliders.update');
    Route::delete('sliders/{slider}', [SliderController::class, 'destroy'])->middleware('permission:sliders.delete')->name('sliders.destroy');

    // AI Models
    Route::get('ai-models', [AIModelController::class, 'index'])->middleware('permission:ai_models.view')->name('ai-models.index');
    Route::get('ai-models/create', [AIModelController::class, 'create'])->middleware('permission:ai_models.create')->name('ai-models.create');
    Route::post('ai-models', [AIModelController::class, 'store'])->middleware('permission:ai_models.create')->name('ai-models.store');
    Route::get('ai-models/{aiModel}/edit', [AIModelController::class, 'edit'])->middleware('permission:ai_models.edit')->name('ai-models.edit');
    Route::put('ai-models/{aiModel}', [AIModelController::class, 'update'])->middleware('permission:ai_models.edit')->name('ai-models.update');
    Route::delete('ai-models/{aiModel}', [AIModelController::class, 'destroy'])->middleware('permission:ai_models.delete')->name('ai-models.destroy');

    // Generation Types
    Route::get('generation-types', [GenerationTypeController::class, 'index'])->middleware('permission:generation_types.view')->name('generation-types.index');
    Route::get('generation-types/create', [GenerationTypeController::class, 'create'])->middleware('permission:generation_types.create')->name('generation-types.create');
    Route::post('generation-types', [GenerationTypeController::class, 'store'])->middleware('permission:generation_types.create')->name('generation-types.store');
    Route::get('generation-types/{generationType}/edit', [GenerationTypeController::class, 'edit'])->middleware('permission:generation_types.edit')->name('generation-types.edit');
    Route::put('generation-types/{generationType}', [GenerationTypeController::class, 'update'])->middleware('permission:generation_types.edit')->name('generation-types.update');
    Route::delete('generation-types/{generationType}', [GenerationTypeController::class, 'destroy'])->middleware('permission:generation_types.delete')->name('generation-types.destroy');

    // Push Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->middleware('permission:notifications.view')->name('index');
        Route::get('create', [NotificationController::class, 'create'])->middleware('permission:notifications.create')->name('create');
        Route::post('/', [NotificationController::class, 'store'])->middleware('permission:notifications.create')->name('store');
        Route::get('{notification}/edit', [NotificationController::class, 'edit'])->middleware('permission:notifications.edit')->name('edit');
        Route::put('{notification}', [NotificationController::class, 'update'])->middleware('permission:notifications.edit')->name('update');
        Route::post('{notification}/send', [NotificationController::class, 'send'])->middleware('permission:notifications.send')->name('send');
        Route::delete('{notification}', [NotificationController::class, 'destroy'])->middleware('permission:notifications.delete')->name('destroy');
    });
});

require __DIR__.'/settings.php';
