import { Link } from '@inertiajs/react';
import {
    Activity,
    Bell,
    BookOpen,
    Code2,
    Cpu,
    FolderKanban,
    Handshake,
    KeyRound,
    Layers,
    LayoutGrid,
    LayoutTemplate,
    MessageSquare,
    MonitorPlay,
    ScrollText,
    Server,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    TerminalSquare,
    UserCheck,
    Users,
    Video,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavGroup, NavItem } from '@/types';

const topNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
        permission: 'dashboard.view',
    },
    {
        title: 'Queue Monitor',
        href: '/admin/queue',
        icon: Activity,
        permission: 'queue.view',
    },
];

const navGroups: NavGroup[] = [
    {
        title: 'AI & Chat',
        icon: Sparkles,
        defaultOpen: true,
        items: [
            {
                title: 'AI Generation',
                href: '/admin/ai',
                icon: Sparkles,
                permission: 'ai.view',
            },
            {
                title: 'AI Chat',
                href: '/admin/ai-chat',
                icon: MessageSquare,
                permission: 'ai_chat.view',
            },
            {
                title: 'Chat Categories',
                href: '/admin/chat-categories',
                icon: MessageSquare,
                permission: 'chat_categories.view',
            },
            {
                title: 'Chat Sub-Categories',
                href: '/admin/chat-sub-categories',
                icon: Layers,
                permission: 'chat_sub_categories.view',
            },
            {
                title: 'AI Models',
                href: '/admin/ai-models',
                icon: Cpu,
                permission: 'ai_models.view',
            },
            {
                title: 'Generation Types',
                href: '/admin/generation-types',
                icon: Sparkles,
                permission: 'generation_types.view',
            },
            {
                title: 'Providers',
                href: '/admin/providers',
                icon: Server,
                permission: 'providers.view',
            },
        ],
    },
    {
        title: 'Content & Media',
        icon: FolderKanban,
        items: [
            {
                title: 'Templates',
                href: '/admin/templates',
                icon: LayoutTemplate,
                permission: 'templates.view',
            },
            {
                title: 'Video Uploads',
                href: '/admin/video-uploads',
                icon: Video,
                permission: 'video_uploads.view',
            },
            {
                title: 'Sliders',
                href: '/admin/sliders',
                icon: SlidersHorizontal,
                permission: 'sliders.view',
            },
            {
                title: 'Landing Pages',
                href: '/admin/landing-pages',
                icon: Sparkles,
                permission: 'home_content.view',
            },
            {
                title: 'Home Page',
                href: '/admin/home-showcases',
                icon: MonitorPlay,
                permission: 'home_content.view',
            },
            {
                title: 'Partners',
                href: '/admin/partners',
                icon: Handshake,
                permission: 'partners.view',
            },
        ],
    },
    {
        title: 'Users & Access',
        icon: Users,
        items: [
            {
                title: 'Customers',
                href: '/admin/customers',
                icon: UserCheck,
                permission: 'customers.view',
            },
            {
                title: 'Users',
                href: '/admin/users',
                icon: Users,
                permission: 'users.view',
            },
            {
                title: 'Roles & Permissions',
                href: '/admin/roles',
                icon: ShieldCheck,
                permission: 'roles.view',
            },
            {
                title: 'Notifications',
                href: '/admin/notifications',
                icon: Bell,
                permission: 'notifications.view',
            },
        ],
    },
    {
        title: 'API & Developer',
        icon: Code2,
        items: [
            {
                title: 'API Playground',
                href: '/admin/api-playground',
                icon: TerminalSquare,
                permission: 'api.playground',
            },
            {
                title: 'API Logs',
                href: '/admin/api-logs',
                icon: ScrollText,
                permission: 'api.logs.view',
            },
            {
                title: 'API Docs Access',
                href: '/admin/settings/api-docs',
                icon: KeyRound,
                permission: 'api.docs.view',
            },
        ],
    },
    {
        title: 'System',
        icon: Settings,
        items: [
            {
                title: 'Settings',
                href: '/admin/settings',
                icon: Settings,
                permission: 'settings.view',
            },
        ],
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'API Documentation',
        href: '/docs/api',
        icon: BookOpen,
        permission: 'api.docs.view',
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={topNavItems} groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
