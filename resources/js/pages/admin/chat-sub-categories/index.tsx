import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Clock, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { AnimatedButton } from '@/components/animated/AnimatedButton';
import { AnimatedCard } from '@/components/animated/AnimatedCard';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { usePermissions } from '@/hooks/use-permissions';

type PointCosts = {
    short: number;
    normal: number;
    long: number;
};

type ParentCategory = {
    id: number;
    key: string;
    label_en: string;
    label_my: string;
    resolved_point_costs?: PointCosts;
};

type ChatSubCategory = {
    id: number;
    chat_category_id: number;
    key: string;
    label_en: string;
    label_my: string;
    description_en: string | null;
    description_my: string | null;
    icon: string | null;
    point_cost_short: number | null;
    point_cost_normal: number | null;
    point_cost_long: number | null;
    resolved_point_costs: PointCosts;
    has_prompts: {
        short: boolean;
        normal: boolean;
        long: boolean;
    };
    sort_order: number;
    is_active: boolean;
    is_coming_soon: boolean;
    chat_category?: ParentCategory;
};

type Props = {
    subCategories: ChatSubCategory[];
    categories: ParentCategory[];
    filters: {
        chat_category_id: number | null;
        search: string;
    };
};

export default function Index({ subCategories, categories, filters }: Props) {
    const { can } = usePermissions();
    const canCreate = can('chat_sub_categories.create');
    const canEdit = can('chat_sub_categories.edit');
    const canDelete = can('chat_sub_categories.delete');

    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilter = (categoryId: number | null, searchValue = search) => {
        router.get(
            '/admin/chat-sub-categories',
            {
                ...(categoryId ? { chat_category_id: categoryId } : {}),
                ...(searchValue.trim() ? { search: searchValue.trim() } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const handleSearchSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        applyFilter(filters.chat_category_id, search);
    };

    const handleToggleActive = (sub: ChatSubCategory) => {
        router.patch(
            `/admin/chat-sub-categories/${sub.id}/toggle`,
            {},
            { preserveScroll: true },
        );
    };

    const handleToggleComingSoon = (sub: ChatSubCategory) => {
        router.patch(
            `/admin/chat-sub-categories/${sub.id}/toggle-coming-soon`,
            {},
            { preserveScroll: true },
        );
    };

    const handleDelete = (sub: ChatSubCategory) => {
        if (!confirm(`Delete sub-category "${sub.label_my}" (${sub.key})?`)) {
            return;
        }
        router.delete(`/admin/chat-sub-categories/${sub.id}`, {
            preserveScroll: true,
        });
    };

    const createUrl = filters.chat_category_id
        ? `/admin/chat-sub-categories/create?chat_category_id=${filters.chat_category_id}`
        : '/admin/chat-sub-categories/create';

    return (
        <>
            <Head title="Chat Sub-Categories" />

            <div className="space-y-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Chat Sub-Categories"
                        description="Manage specialized chat sub-categories (e.g. Astrology domains), Short/Normal/Long system prompts, point costs, and Coming Soon flags."
                    />
                    {canCreate && (
                        <AnimatedButton asChild>
                            <Link href={createUrl}>
                                <Plus className="mr-2 h-4 w-4" />
                                Add Sub-Category
                            </Link>
                        </AnimatedButton>
                    )}
                </div>

                {/* Filters */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            variant={filters.chat_category_id === null ? 'default' : 'outline'}
                            size="sm"
                            onClick={() => applyFilter(null)}
                        >
                            All Categories
                        </Button>
                        {categories.map((cat) => (
                            <Button
                                key={cat.id}
                                variant={filters.chat_category_id === cat.id ? 'default' : 'outline'}
                                size="sm"
                                onClick={() => applyFilter(cat.id)}
                            >
                                {cat.label_my} ({cat.label_en})
                            </Button>
                        ))}
                    </div>

                    <form onSubmit={handleSearchSubmit} className="flex items-center gap-2">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search sub-categories..."
                                className="w-56 pl-8"
                            />
                        </div>
                        <Button type="submit" variant="secondary" size="sm">
                            Filter
                        </Button>
                    </form>
                </div>

                <AnimatedCard>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">Order</TableHead>
                                    <TableHead>Sub-Category</TableHead>
                                    <TableHead>Parent</TableHead>
                                    <TableHead>Prompts (S/N/L)</TableHead>
                                    <TableHead>Points (S/N/L)</TableHead>
                                    <TableHead>Coming Soon</TableHead>
                                    <TableHead>Active</TableHead>
                                    <TableHead className="text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {subCategories.length === 0 ? (
                                    <TableRow>
                                        <TableCell
                                            colSpan={8}
                                            className="py-10 text-center text-muted-foreground"
                                        >
                                            No chat sub-categories found.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    subCategories.map((sub) => (
                                        <TableRow key={sub.id}>
                                            <TableCell className="font-mono text-sm">
                                                {sub.sort_order}
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-2">
                                                    {sub.icon && (
                                                        <span className="text-lg leading-none">
                                                            {sub.icon}
                                                        </span>
                                                    )}
                                                    <div>
                                                        <div className="font-medium">
                                                            {sub.label_my}
                                                        </div>
                                                        <div className="text-xs text-muted-foreground">
                                                            {sub.label_en} ·{' '}
                                                            <span className="font-mono">{sub.key}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">
                                                    {sub.chat_category?.label_my ?? '—'}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-1">
                                                    <Badge
                                                        variant={sub.has_prompts.short ? 'default' : 'outline'}
                                                        className="px-1.5 text-[11px]"
                                                    >
                                                        S
                                                    </Badge>
                                                    <Badge
                                                        variant={sub.has_prompts.normal ? 'default' : 'outline'}
                                                        className="px-1.5 text-[11px]"
                                                    >
                                                        N
                                                    </Badge>
                                                    <Badge
                                                        variant={sub.has_prompts.long ? 'default' : 'outline'}
                                                        className="px-1.5 text-[11px]"
                                                    >
                                                        L
                                                    </Badge>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-mono text-xs">
                                                    {sub.resolved_point_costs.short} /{' '}
                                                    {sub.resolved_point_costs.normal} /{' '}
                                                    {sub.resolved_point_costs.long}
                                                </div>
                                                {(sub.point_cost_short !== null ||
                                                    sub.point_cost_normal !== null ||
                                                    sub.point_cost_long !== null) && (
                                                    <span className="text-[10px] text-amber-600 dark:text-amber-400">
                                                        Custom override
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-2">
                                                    <Switch
                                                        checked={sub.is_coming_soon}
                                                        disabled={!canEdit}
                                                        onCheckedChange={() =>
                                                            handleToggleComingSoon(sub)
                                                        }
                                                    />
                                                    {sub.is_coming_soon && (
                                                        <Badge
                                                            variant="outline"
                                                            className="border-amber-500/50 text-amber-600 dark:text-amber-400"
                                                        >
                                                            <Clock className="mr-1 h-3 w-3" />
                                                            Soon
                                                        </Badge>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <Switch
                                                    checked={sub.is_active}
                                                    disabled={!canEdit}
                                                    onCheckedChange={() =>
                                                        handleToggleActive(sub)
                                                    }
                                                />
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="inline-flex items-center gap-2">
                                                    {canEdit && (
                                                        <Button variant="outline" size="sm" asChild>
                                                            <Link href={`/admin/chat-sub-categories/${sub.id}/edit`}>
                                                                <Pencil className="h-4 w-4" />
                                                            </Link>
                                                        </Button>
                                                    )}
                                                    {canDelete && (
                                                        <Button
                                                            variant="destructive"
                                                            size="sm"
                                                            onClick={() => handleDelete(sub)}
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </AnimatedCard>
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        { title: 'Chat Categories', href: '/admin/chat-categories' },
        { title: 'Sub-Categories', href: '/admin/chat-sub-categories' },
    ],
};
