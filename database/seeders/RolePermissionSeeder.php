<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the default roles and granular per-page CRUD permissions.
     */
    public function run(): void
    {
        $permissions = [
            // Dashboard
            'dashboard.view',

            // AI Studio & Generations
            'ai.view',
            'ai.generate',
            'ai.delete',

            // Admin AI Chat Desk
            'ai_chat.view',
            'ai_chat.create',
            'ai_chat.delete',

            // Queue Monitor
            'queue.view',
            'queue.retry',

            // Video Uploads
            'video_uploads.view',
            'video_uploads.create',
            'video_uploads.delete',

            // Templates
            'templates.view',
            'templates.create',
            'templates.edit',
            'templates.delete',

            // Template Categories
            'template_categories.view',
            'template_categories.create',
            'template_categories.edit',
            'template_categories.delete',

            // Template Tags
            'template_tags.view',
            'template_tags.create',
            'template_tags.edit',
            'template_tags.delete',

            // Sliders
            'sliders.view',
            'sliders.create',
            'sliders.edit',
            'sliders.delete',

            // AI Models
            'ai_models.view',
            'ai_models.create',
            'ai_models.edit',
            'ai_models.delete',

            // Generation Types
            'generation_types.view',
            'generation_types.create',
            'generation_types.edit',
            'generation_types.delete',

            // Chat Categories
            'chat_categories.view',
            'chat_categories.create',
            'chat_categories.edit',
            'chat_categories.delete',

            // Chat Sub-Categories
            'chat_sub_categories.view',
            'chat_sub_categories.create',
            'chat_sub_categories.edit',
            'chat_sub_categories.delete',

            // Push Notifications
            'notifications.view',
            'notifications.create',
            'notifications.edit',
            'notifications.send',
            'notifications.delete',

            // Home Page Content (Heroes, Showcases, Features)
            'home_content.view',
            'home_content.create',
            'home_content.edit',
            'home_content.delete',

            // Partners
            'partners.view',
            'partners.create',
            'partners.edit',
            'partners.delete',

            // AI Providers
            'providers.view',
            'providers.edit',

            // Customers
            'customers.view',
            'customers.edit',
            'customers.delete',

            // Admin Users
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Roles & Permissions
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            // API Docs, Playground & Logs
            'api.docs.view',
            'api.docs.edit',
            'api.playground',
            'api.logs.view',

            // Settings (including Astrology Prompts)
            'settings.view',
            'settings.edit',
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission],
                [
                    'name' => ucwords(str_replace(['.', '_'], [' ', ' '], $permission)),
                    'description' => 'Allows '.str_replace(['.', '_'], [' ', ' '], $permission),
                ]
            );
        }

        // Rename legacy `developer` role to `mobile-developer` (preserving existing user assignments)
        $legacyDev = Role::where('slug', 'developer')->first();
        if ($legacyDev && ! Role::where('slug', 'mobile-developer')->exists()) {
            $legacyDev->update([
                'slug' => 'mobile-developer',
                'name' => 'Mobile Developer',
                'description' => 'Mobile Developer — API documentation, playground & API logs access only',
            ]);
        }

        $roles = [
            'super-admin' => [
                'name' => 'Super Admin',
                'description' => 'Full unrestricted access to every admin module',
                'permissions' => $permissions,
            ],
            'admin' => [
                'name' => 'Admin',
                'description' => 'Full operational access to admin dashboard',
                'permissions' => $permissions,
            ],
            'mobile-developer' => [
                'name' => 'Mobile Developer',
                'description' => 'Mobile Developer — API documentation, playground & API logs access only',
                'permissions' => [
                    'api.docs.view',
                    'api.playground',
                    'api.logs.view',
                ],
            ],
            'ai-manager' => [
                'name' => 'AI Manager',
                'description' => 'Manage AI templates, models, prompts, chat & generation queues',
                'permissions' => [
                    'dashboard.view',
                    'ai.view',
                    'ai.generate',
                    'ai.delete',
                    'ai_chat.view',
                    'ai_chat.create',
                    'ai_chat.delete',
                    'queue.view',
                    'queue.retry',
                    'video_uploads.view',
                    'video_uploads.create',
                    'video_uploads.delete',
                    'templates.view',
                    'templates.create',
                    'templates.edit',
                    'templates.delete',
                    'template_categories.view',
                    'template_categories.create',
                    'template_categories.edit',
                    'template_categories.delete',
                    'template_tags.view',
                    'template_tags.create',
                    'template_tags.edit',
                    'template_tags.delete',
                    'ai_models.view',
                    'ai_models.create',
                    'ai_models.edit',
                    'ai_models.delete',
                    'generation_types.view',
                    'generation_types.create',
                    'generation_types.edit',
                    'generation_types.delete',
                    'chat_categories.view',
                    'chat_categories.create',
                    'chat_categories.edit',
                    'chat_categories.delete',
                    'chat_sub_categories.view',
                    'chat_sub_categories.create',
                    'chat_sub_categories.edit',
                    'chat_sub_categories.delete',
                    'sliders.view',
                    'sliders.create',
                    'sliders.edit',
                    'sliders.delete',
                    'providers.view',
                    'settings.view',
                    'settings.edit',
                ],
            ],
            'support' => [
                'name' => 'Support',
                'description' => 'View & assist customers, monitor queue and send notifications',
                'permissions' => [
                    'dashboard.view',
                    'ai.view',
                    'ai_chat.view',
                    'queue.view',
                    'customers.view',
                    'customers.edit',
                    'notifications.view',
                    'notifications.create',
                    'notifications.send',
                    'users.view',
                ],
            ],
            'viewer' => [
                'name' => 'Viewer',
                'description' => 'Read-only access across key dashboard pages',
                'permissions' => [
                    'dashboard.view',
                    'ai.view',
                    'queue.view',
                    'providers.view',
                    'templates.view',
                    'customers.view',
                ],
            ],
        ];

        foreach ($roles as $slug => $role) {
            $roleModel = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $role['name'],
                    'description' => $role['description'],
                ]
            );

            $roleModel->permissions()->sync(
                Permission::whereIn('slug', $role['permissions'])->pluck('id'),
            );
        }

        // Remove obsolete coarse `*.manage` permissions once all roles are synced to granular CRUD
        Permission::whereIn('slug', [
            'providers.manage',
            'users.manage',
            'roles.manage',
            'settings.manage',
            'templates.manage',
            'customers.manage',
        ])->delete();
    }
}
