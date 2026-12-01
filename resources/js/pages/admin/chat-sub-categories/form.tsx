import { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { AnimatedCard } from '@/components/animated/AnimatedCard';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';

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
    resolved_point_costs: PointCosts;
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
    system_prompt_short: string | null;
    system_prompt_normal: string | null;
    system_prompt_long: string | null;
    point_cost_short: number | null;
    point_cost_normal: number | null;
    point_cost_long: number | null;
    sort_order: number;
    is_active: boolean;
    is_coming_soon: boolean;
};

type Props = {
    subCategory: ChatSubCategory | null;
    categories: ParentCategory[];
    defaultCategoryId: number | null;
};

type PromptTier = 'short' | 'normal' | 'long';

export default function Form({ subCategory, categories, defaultCategoryId }: Props) {
    const isEdit = Boolean(subCategory);
    const [activePromptTab, setActivePromptTab] = useState<PromptTier>('short');

    const form = useForm({
        chat_category_id: subCategory?.chat_category_id ?? defaultCategoryId ?? categories[0]?.id ?? 0,
        key: subCategory?.key ?? '',
        label_en: subCategory?.label_en ?? '',
        label_my: subCategory?.label_my ?? '',
        description_en: subCategory?.description_en ?? '',
        description_my: subCategory?.description_my ?? '',
        icon: subCategory?.icon ?? '',
        system_prompt_short: subCategory?.system_prompt_short ?? '',
        system_prompt_normal: subCategory?.system_prompt_normal ?? '',
        system_prompt_long: subCategory?.system_prompt_long ?? '',
        point_cost_short: subCategory?.point_cost_short ?? ('' as string | number),
        point_cost_normal: subCategory?.point_cost_normal ?? ('' as string | number),
        point_cost_long: subCategory?.point_cost_long ?? ('' as string | number),
        sort_order: subCategory?.sort_order ?? 0,
        is_active: subCategory?.is_active ?? true,
        is_coming_soon: subCategory?.is_coming_soon ?? false,
    });

    const selectedParent = categories.find((c) => c.id === Number(form.data.chat_category_id));

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        form.transform((data) => ({
            ...data,
            chat_category_id: Number(data.chat_category_id),
            sort_order: Number(data.sort_order),
            point_cost_short: data.point_cost_short === '' ? null : Number(data.point_cost_short),
            point_cost_normal: data.point_cost_normal === '' ? null : Number(data.point_cost_normal),
            point_cost_long: data.point_cost_long === '' ? null : Number(data.point_cost_long),
        }));

        if (isEdit && subCategory) {
            form.put(`/admin/chat-sub-categories/${subCategory.id}`);
        } else {
            form.post('/admin/chat-sub-categories');
        }
    };

    const promptFieldMap: Record<PromptTier, 'system_prompt_short' | 'system_prompt_normal' | 'system_prompt_long'> = {
        short: 'system_prompt_short',
        normal: 'system_prompt_normal',
        long: 'system_prompt_long',
    };

    const activePromptField = promptFieldMap[activePromptTab];

    return (
        <>
            <Head title={isEdit ? `Edit ${subCategory?.label_en}` : 'Create Chat Sub-Category'} />

            <div className="space-y-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title={isEdit ? `Edit Sub-Category: ${subCategory?.label_my}` : 'Create Chat Sub-Category'}
                        description="Configure display metadata, Short/Normal/Long point overrides, Coming Soon state, and tier-specific System Prompts."
                    />
                    <Button variant="outline" asChild>
                        <Link href="/admin/chat-sub-categories">
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Back to List
                        </Link>
                    </Button>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* Basic Metadata */}
                    <AnimatedCard>
                        <CardHeader>
                            <CardTitle>General Information</CardTitle>
                            <CardDescription>
                                Assign a parent Chat Category, unique slug key, display labels, icon, and sort order.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="space-y-2">
                                    <Label>Parent Category</Label>
                                    <Select
                                        value={String(form.data.chat_category_id)}
                                        onValueChange={(val) => form.setData('chat_category_id', Number(val))}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Select category" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {categories.map((cat) => (
                                                <SelectItem key={cat.id} value={String(cat.id)}>
                                                    {cat.label_my} ({cat.label_en})
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {form.errors.chat_category_id && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.chat_category_id}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="sub-key">Key (slug)</Label>
                                    <Input
                                        id="sub-key"
                                        value={form.data.key}
                                        onChange={(e) => form.setData('key', e.target.value)}
                                        placeholder="e.g. business, love, baby-naming"
                                        required
                                    />
                                    {form.errors.key && (
                                        <p className="text-sm text-destructive">{form.errors.key}</p>
                                    )}
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="space-y-2">
                                        <Label htmlFor="sub-icon">Icon / Emoji</Label>
                                        <Input
                                            id="sub-icon"
                                            value={form.data.icon}
                                            onChange={(e) => form.setData('icon', e.target.value)}
                                            placeholder="💼"
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="sub-sort">Order</Label>
                                        <Input
                                            id="sub-sort"
                                            type="number"
                                            min={0}
                                            max={999}
                                            value={form.data.sort_order}
                                            onChange={(e) =>
                                                form.setData('sort_order', Number(e.target.value))
                                            }
                                            required
                                        />
                                    </div>
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="sub-label-my">Myanmar Label</Label>
                                    <Input
                                        id="sub-label-my"
                                        value={form.data.label_my}
                                        onChange={(e) => form.setData('label_my', e.target.value)}
                                        placeholder="e.g. စီးပွားရေး"
                                        required
                                    />
                                    {form.errors.label_my && (
                                        <p className="text-sm text-destructive">{form.errors.label_my}</p>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="sub-label-en">English Label</Label>
                                    <Input
                                        id="sub-label-en"
                                        value={form.data.label_en}
                                        onChange={(e) => form.setData('label_en', e.target.value)}
                                        placeholder="e.g. Business & Career"
                                        required
                                    />
                                    {form.errors.label_en && (
                                        <p className="text-sm text-destructive">{form.errors.label_en}</p>
                                    )}
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="sub-desc-my">Myanmar Description (optional)</Label>
                                    <Textarea
                                        id="sub-desc-my"
                                        rows={2}
                                        value={form.data.description_my}
                                        onChange={(e) => form.setData('description_my', e.target.value)}
                                        placeholder="Short Burmese subtitle shown in Chat UI..."
                                    />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="sub-desc-en">English Description (optional)</Label>
                                    <Textarea
                                        id="sub-desc-en"
                                        rows={2}
                                        value={form.data.description_en}
                                        onChange={(e) => form.setData('description_en', e.target.value)}
                                        placeholder="Short English subtitle shown in Chat UI..."
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="flex items-center justify-between rounded-lg border p-3">
                                    <div className="space-y-0.5">
                                        <Label htmlFor="sub-active">Active</Label>
                                        <p className="text-xs text-muted-foreground">
                                            Show this sub-category in Chat API & UI.
                                        </p>
                                    </div>
                                    <Switch
                                        id="sub-active"
                                        checked={form.data.is_active}
                                        onCheckedChange={(checked) => form.setData('is_active', checked)}
                                    />
                                </div>

                                <div className="flex items-center justify-between rounded-lg border p-3">
                                    <div className="space-y-0.5">
                                        <Label htmlFor="sub-coming-soon">Coming Soon</Label>
                                        <p className="text-xs text-muted-foreground">
                                            Display with a Coming Soon badge and block sending until ready.
                                        </p>
                                    </div>
                                    <Switch
                                        id="sub-coming-soon"
                                        checked={form.data.is_coming_soon}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_coming_soon', checked)
                                        }
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </AnimatedCard>

                    {/* Tier Point Cost Overrides */}
                    <AnimatedCard>
                        <CardHeader>
                            <CardTitle>Tier Point Costs (Optional Override)</CardTitle>
                            <CardDescription>
                                Leave any field blank to automatically inherit the parent category&apos;s point cost
                                {selectedParent
                                    ? ` (${selectedParent.label_en}: Short ${selectedParent.resolved_point_costs.short} / Normal ${selectedParent.resolved_point_costs.normal} / Long ${selectedParent.resolved_point_costs.long} pts)`
                                    : ''}.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="space-y-2">
                                    <Label htmlFor="sub-cost-short">Short Tier (pts)</Label>
                                    <Input
                                        id="sub-cost-short"
                                        type="number"
                                        min={0}
                                        max={100000}
                                        value={form.data.point_cost_short}
                                        onChange={(e) => form.setData('point_cost_short', e.target.value)}
                                        placeholder={
                                            selectedParent
                                                ? `Inherit (${selectedParent.resolved_point_costs.short})`
                                                : 'Inherit'
                                        }
                                    />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="sub-cost-normal">Normal Tier (pts)</Label>
                                    <Input
                                        id="sub-cost-normal"
                                        type="number"
                                        min={0}
                                        max={100000}
                                        value={form.data.point_cost_normal}
                                        onChange={(e) => form.setData('point_cost_normal', e.target.value)}
                                        placeholder={
                                            selectedParent
                                                ? `Inherit (${selectedParent.resolved_point_costs.normal})`
                                                : 'Inherit'
                                        }
                                    />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="sub-cost-long">Long Tier (pts)</Label>
                                    <Input
                                        id="sub-cost-long"
                                        type="number"
                                        min={0}
                                        max={100000}
                                        value={form.data.point_cost_long}
                                        onChange={(e) => form.setData('point_cost_long', e.target.value)}
                                        placeholder={
                                            selectedParent
                                                ? `Inherit (${selectedParent.resolved_point_costs.long})`
                                                : 'Inherit'
                                        }
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </AnimatedCard>

                    {/* System Prompts (Short / Normal / Long) */}
                    <AnimatedCard>
                        <CardHeader>
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <CardTitle>System Prompts (Short / Normal / Long)</CardTitle>
                                    <CardDescription>
                                        Configure specialized system instructions for each response tier. Leave blank to fall back to the parent category default prompt.
                                    </CardDescription>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    {(['short', 'normal', 'long'] as PromptTier[]).map((tier) => {
                                        const val = form.data[promptFieldMap[tier]];
                                        const hasContent = val.trim().length > 0;
                                        return (
                                            <Button
                                                key={tier}
                                                type="button"
                                                size="sm"
                                                variant={activePromptTab === tier ? 'default' : 'outline'}
                                                onClick={() => setActivePromptTab(tier)}
                                                className="capitalize"
                                            >
                                                {tier}
                                                {hasContent && (
                                                    <Badge
                                                        variant="secondary"
                                                        className="ml-1.5 h-4 px-1 text-[10px]"
                                                    >
                                                        ✓
                                                    </Badge>
                                                )}
                                            </Button>
                                        );
                                    })}
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            <div className="flex items-center justify-between">
                                <Label htmlFor="sub-system-prompt" className="capitalize">
                                    {activePromptTab} Tier System Prompt
                                </Label>
                                <span className="text-xs text-muted-foreground">
                                    {form.data[activePromptField].length} characters
                                </span>
                            </div>
                            <Textarea
                                id="sub-system-prompt"
                                rows={14}
                                className="font-mono text-sm leading-relaxed"
                                value={form.data[activePromptField]}
                                onChange={(e) => form.setData(activePromptField, e.target.value)}
                                placeholder={`Enter specialized ${activePromptTab} system prompt for this sub-category...`}
                            />
                            {form.errors[activePromptField] && (
                                <p className="text-sm text-destructive">
                                    {form.errors[activePromptField]}
                                </p>
                            )}
                        </CardContent>
                    </AnimatedCard>

                    <div className="flex items-center justify-end gap-3">
                        <Button variant="outline" type="button" asChild>
                            <Link href="/admin/chat-sub-categories">Cancel</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            <Save className="mr-2 h-4 w-4" />
                            {isEdit ? 'Save Changes' : 'Create Sub-Category'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

Form.layout = {
    breadcrumbs: [
        { title: 'Chat Categories', href: '/admin/chat-categories' },
        { title: 'Sub-Categories', href: '/admin/chat-sub-categories' },
    ],
};
