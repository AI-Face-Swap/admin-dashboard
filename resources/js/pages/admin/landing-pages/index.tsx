import { Head, router, usePage } from '@inertiajs/react';
import {
    Image as ImageIcon,
    Loader2,
    Moon,
    Plus,
    Save,
    Trash2,
    Upload,
    Video,
} from 'lucide-react';
import { useState, type ChangeEvent } from 'react';
import { AnimatedButton } from '@/components/animated/AnimatedButton';
import { AnimatedCard } from '@/components/animated/AnimatedCard';
import Heading from '@/components/heading';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { usePermissions } from '@/hooks/use-permissions';

type LandingSlug = 'ai-baydin' | 'ai-video' | 'ai-image';

type LandingPageRecord = {
    id: number;
    slug: LandingSlug;
    name: string;
    is_active: boolean;
    content: Record<string, any>;
    updated_at?: string | null;
};

type Props = {
    pages: LandingPageRecord[];
};

const TAB_META: Record<
    LandingSlug,
    { label: string; routeHint: string; icon: typeof Moon }
> = {
    'ai-baydin': {
        label: 'AI Baydin',
        routeHint: '/landing-ai-baydin',
        icon: Moon,
    },
    'ai-video': {
        label: 'AI Video',
        routeHint: '/landing-ai-video',
        icon: Video,
    },
    'ai-image': {
        label: 'AI Image',
        routeHint: '/landing-ai-image',
        icon: ImageIcon,
    },
};

function getCsrfToken(): string {
    const meta = document.querySelector<HTMLMetaElement>(
        'meta[name="csrf-token"]',
    );
    if (meta?.content) return meta.content;
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export default function Index({ pages }: Props) {
    const { can } = usePermissions();
    const flash = usePage().props.flash as { success?: string } | undefined;

    const [activeSlug, setActiveSlug] = useState<LandingSlug>('ai-baydin');
    const [drafts, setDrafts] = useState<Record<string, LandingPageRecord>>(
        () =>
            Object.fromEntries(
                pages.map((p) => [
                    p.slug,
                    { ...p, content: structuredClone(p.content ?? {}) },
                ]),
            ),
    );
    const [saving, setSaving] = useState(false);
    const [uploadingKey, setUploadingKey] = useState<string | null>(null);
    const [uploadError, setUploadError] = useState<string | null>(null);

    const activePage = drafts[activeSlug];
    const content = activePage?.content ?? {};
    const canEdit = can('home_content.edit');

    const updateContentField = (field: string, value: any) => {
        setDrafts((prev) => ({
            ...prev,
            [activeSlug]: {
                ...prev[activeSlug],
                content: {
                    ...prev[activeSlug].content,
                    [field]: value,
                },
            },
        }));
    };

    const updateNestedField = (parent: string, field: string, value: any) => {
        setDrafts((prev) => ({
            ...prev,
            [activeSlug]: {
                ...prev[activeSlug],
                content: {
                    ...prev[activeSlug].content,
                    [parent]: {
                        ...(prev[activeSlug].content[parent] ?? {}),
                        [field]: value,
                    },
                },
            },
        }));
    };

    const updateArrayItem = (
        arrayField: string,
        index: number,
        itemField: string,
        value: any,
    ) => {
        setDrafts((prev) => {
            const list = [...(prev[activeSlug].content[arrayField] ?? [])];
            list[index] = { ...list[index], [itemField]: value };
            return {
                ...prev,
                [activeSlug]: {
                    ...prev[activeSlug],
                    content: {
                        ...prev[activeSlug].content,
                        [arrayField]: list,
                    },
                },
            };
        });
    };

    const updateStringArrayItem = (
        arrayField: string,
        index: number,
        value: string,
    ) => {
        setDrafts((prev) => {
            const list = [...(prev[activeSlug].content[arrayField] ?? [])];
            list[index] = value;
            return {
                ...prev,
                [activeSlug]: {
                    ...prev[activeSlug],
                    content: {
                        ...prev[activeSlug].content,
                        [arrayField]: list,
                    },
                },
            };
        });
    };

    const getWorkflowsList = () => {
        const list = content.workflows;
        if (Array.isArray(list) && list.length > 0) return list;
        if (content.workflow) return [content.workflow];
        return [];
    };

    const addVideoWorkflow = () => {
        setDrafts((prev) => {
            const currentContent = prev['ai-video']?.content ?? {};
            const existing =
                Array.isArray(currentContent.workflows) &&
                currentContent.workflows.length > 0
                    ? [...currentContent.workflows]
                    : currentContent.workflow
                      ? [currentContent.workflow]
                      : [];
            const newWorkflow = {
                portrait_label: 'PORTRAIT',
                portrait_filename: 'photo.png',
                portrait_image_url: '/robot-mascot-gold.png',
                portrait_image_2_url: '',
                enhance_title: 'HTUT AI Enhance',
                enhance_image_url: '/robot-mascot-gold.png',
                enhance_image_2_url: '',
                enhance_status: 'done · 4s',
                motion_label: 'MOTION',
                motion_prompt: 'Cinematic...',
                motion_title: 'AI Motion',
                motion_status: 'done · 2s',
                video_title: 'HTUT Video',
                video_badge: 'HD',
                video_url: '/login-showcase.mp4',
                video_status: 'done',
                video_filename: 'output.mp4',
            };
            const next = [...existing, newWorkflow];
            return {
                ...prev,
                'ai-video': {
                    ...prev['ai-video'],
                    content: {
                        ...currentContent,
                        workflow: next[0],
                        workflows: next,
                    },
                },
            };
        });
    };

    const updateVideoWorkflowField = (
        index: number,
        field: string,
        value: string,
    ) => {
        setDrafts((prev) => {
            const currentContent = prev['ai-video']?.content ?? {};
            const existing =
                Array.isArray(currentContent.workflows) &&
                currentContent.workflows.length > 0
                    ? [...currentContent.workflows]
                    : currentContent.workflow
                      ? [currentContent.workflow]
                      : [];
            existing[index] = { ...existing[index], [field]: value };
            return {
                ...prev,
                'ai-video': {
                    ...prev['ai-video'],
                    content: {
                        ...currentContent,
                        workflow: existing[0],
                        workflows: existing,
                    },
                },
            };
        });
    };

    const removeVideoWorkflow = (index: number) => {
        setDrafts((prev) => {
            const currentContent = prev['ai-video']?.content ?? {};
            const existing =
                Array.isArray(currentContent.workflows) &&
                currentContent.workflows.length > 0
                    ? [...currentContent.workflows]
                    : [];
            if (existing.length <= 1) return prev;
            existing.splice(index, 1);
            return {
                ...prev,
                'ai-video': {
                    ...prev['ai-video'],
                    content: {
                        ...currentContent,
                        workflow: existing[0],
                        workflows: existing,
                    },
                },
            };
        });
    };

    const handleMediaUpload = async (
        e: ChangeEvent<HTMLInputElement>,
        type: 'image' | 'video',
        uploadId: string,
        onUploaded: (url: string) => void,
    ) => {
        const file = e.target.files?.[0];
        if (!file) return;

        setUploadError(null);
        setUploadingKey(uploadId);

        try {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('type', type);

            const res = await fetch('/admin/landing-pages/upload-media', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-XSRF-TOKEN': getCsrfToken(),
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: formData,
            });

            const json = await res.json();
            if (!res.ok || !json.url) {
                throw new Error(json.message || 'Upload failed');
            }

            onUploaded(json.url);
        } catch (err: any) {
            setUploadError(err?.message || 'Failed to upload media');
        } finally {
            setUploadingKey(null);
            e.target.value = '';
        }
    };

    const handleSave = () => {
        if (!activePage) return;
        setSaving(true);
        router.put(
            `/admin/landing-pages/${activeSlug}`,
            {
                name: activePage.name,
                is_active: activePage.is_active,
                content: activePage.content,
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <>
            <Head title="Landing Pages CMS" />

            <div className="space-y-6 p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Landing Pages"
                        description="Manage all texts (Myanmar & English), images, and videos for /landing-ai-baydin, /landing-ai-video, and /landing-ai-image."
                    />

                    {canEdit && (
                        <AnimatedButton
                            type="button"
                            onClick={handleSave}
                            disabled={saving || Boolean(uploadingKey)}
                            className="inline-flex items-center gap-2"
                        >
                            {saving ? (
                                <Loader2 className="h-4 w-4 animate-spin" />
                            ) : (
                                <Save className="h-4 w-4" />
                            )}
                            <span>
                                {saving
                                    ? 'Saving...'
                                    : `Save ${TAB_META[activeSlug].label}`}
                            </span>
                        </AnimatedButton>
                    )}
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-300">
                        {flash.success}
                    </div>
                )}

                {uploadError && (
                    <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                        {uploadError}
                    </div>
                )}

                {/* Landing Page Switcher Tabs */}
                <div className="flex flex-wrap gap-2">
                    {(['ai-baydin', 'ai-video', 'ai-image'] as LandingSlug[]).map(
                        (slug) => {
                            const meta = TAB_META[slug];
                            const Icon = meta.icon;
                            const isActive = activeSlug === slug;
                            return (
                                <button
                                    key={slug}
                                    type="button"
                                    onClick={() => setActiveSlug(slug)}
                                    className={`inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-medium transition-all cursor-pointer ${
                                        isActive
                                            ? 'border-primary bg-primary text-primary-foreground shadow-sm'
                                            : 'border-border bg-card text-muted-foreground hover:border-primary/40 hover:text-foreground'
                                    }`}
                                >
                                    <Icon className="h-4 w-4" />
                                    <span>{meta.label}</span>
                                    <span className="text-xs opacity-75">
                                        {meta.routeHint}
                                    </span>
                                </button>
                            );
                        },
                    )}
                </div>

                {/* Common Hero & Brand Content */}
                <AnimatedCard>
                    <CardContent className="space-y-5 p-6">
                        <h3 className="text-base font-semibold">
                            Brand &amp; Hero Section
                        </h3>

                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="space-y-2">
                                <Label>Brand Title</Label>
                                <Input
                                    value={content.brand_title ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'brand_title',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Logo URL (or upload)</Label>
                                <div className="flex gap-2">
                                    <Input
                                        value={content.logo_url ?? ''}
                                        onChange={(e) =>
                                            updateContentField(
                                                'logo_url',
                                                e.target.value,
                                            )
                                        }
                                        disabled={!canEdit}
                                    />
                                    {canEdit && (
                                        <label className="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-md border border-input bg-secondary px-3 text-xs font-medium hover:bg-secondary/80">
                                            {uploadingKey === 'logo_url' ? (
                                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                            ) : (
                                                <Upload className="h-3.5 w-3.5" />
                                            )}
                                            <span>Upload</span>
                                            <input
                                                type="file"
                                                accept="image/*"
                                                className="hidden"
                                                onChange={(e) =>
                                                    handleMediaUpload(
                                                        e,
                                                        'image',
                                                        'logo_url',
                                                        (url) =>
                                                            updateContentField(
                                                                'logo_url',
                                                                url,
                                                            ),
                                                    )
                                                }
                                            />
                                        </label>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label>Brand Subtitle (Myanmar)</Label>
                                <Input
                                    value={content.brand_subtitle_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'brand_subtitle_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Brand Subtitle (English)</Label>
                                <Input
                                    value={content.brand_subtitle_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'brand_subtitle_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label>Eyebrow Badge (Myanmar)</Label>
                                <Input
                                    value={content.eyebrow_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'eyebrow_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Eyebrow Badge (English)</Label>
                                <Input
                                    value={content.eyebrow_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'eyebrow_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label>Headline Line 1 (Myanmar)</Label>
                                <Input
                                    value={content.headline_line1_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'headline_line1_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Headline Line 1 (English)</Label>
                                <Input
                                    value={content.headline_line1_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'headline_line1_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label>Headline Highlight Gold (Myanmar)</Label>
                                <Input
                                    value={content.headline_highlight_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'headline_highlight_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Headline Highlight Gold (English)</Label>
                                <Input
                                    value={content.headline_highlight_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'headline_highlight_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label>Headline Suffix (Myanmar)</Label>
                                <Input
                                    value={content.headline_suffix_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'headline_suffix_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Headline Suffix (English)</Label>
                                <Input
                                    value={content.headline_suffix_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'headline_suffix_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label>Subtitle (Myanmar)</Label>
                                <Textarea
                                    rows={3}
                                    value={content.subtitle_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'subtitle_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Subtitle (English)</Label>
                                <Textarea
                                    rows={3}
                                    value={content.subtitle_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'subtitle_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label>CTA Button Label (Myanmar)</Label>
                                <Input
                                    value={content.cta_label_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'cta_label_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>CTA Button Label (English)</Label>
                                <Input
                                    value={content.cta_label_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'cta_label_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label>Footer Note (Myanmar)</Label>
                                <Input
                                    value={content.footer_note_my ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'footer_note_my',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Footer Note (English)</Label>
                                <Input
                                    value={content.footer_note_en ?? ''}
                                    onChange={(e) =>
                                        updateContentField(
                                            'footer_note_en',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                            </div>
                        </div>
                    </CardContent>
                </AnimatedCard>

                {/* AI BAYDIN SPECIFIC SECTIONS */}
                {activeSlug === 'ai-baydin' && (
                    <>
                        <AnimatedCard>
                            <CardContent className="space-y-4 p-6">
                                <h3 className="text-base font-semibold">
                                    Reading Styles &amp; 3-Step Guide
                                </h3>
                                <div className="grid gap-4 md:grid-cols-3">
                                    {(content.reading_styles ?? []).map(
                                        (style: any, idx: number) => (
                                            <div
                                                key={idx}
                                                className="space-y-2 rounded-xl border border-border p-3"
                                            >
                                                <Label>
                                                    Style #{idx + 1} Emoji
                                                </Label>
                                                <Input
                                                    value={style.emoji ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'reading_styles',
                                                            idx,
                                                            'emoji',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>Label (Myanmar)</Label>
                                                <Input
                                                    value={style.label_my ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'reading_styles',
                                                            idx,
                                                            'label_my',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>Label (English)</Label>
                                                <Input
                                                    value={style.label_en ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'reading_styles',
                                                            idx,
                                                            'label_en',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                            </div>
                                        ),
                                    )}
                                </div>

                                <div className="grid gap-4 pt-2 md:grid-cols-3">
                                    {(content.steps ?? []).map(
                                        (step: any, idx: number) => (
                                            <div
                                                key={idx}
                                                className="space-y-2 rounded-xl border border-border p-3"
                                            >
                                                <Label>
                                                    Step #{idx + 1} (Myanmar)
                                                </Label>
                                                <Input
                                                    value={step.label_my ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'steps',
                                                            idx,
                                                            'label_my',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>
                                                    Step #{idx + 1} (English)
                                                </Label>
                                                <Input
                                                    value={step.label_en ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'steps',
                                                            idx,
                                                            'label_en',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                            </div>
                                        ),
                                    )}
                                </div>
                            </CardContent>
                        </AnimatedCard>

                        <AnimatedCard>
                            <CardContent className="space-y-4 p-6">
                                <h3 className="text-base font-semibold">
                                    Astrology Topics (6 Cards)
                                </h3>
                                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                    {(content.topics ?? []).map(
                                        (topic: any, idx: number) => (
                                            <div
                                                key={topic.key ?? idx}
                                                className="space-y-2 rounded-xl border border-border p-4"
                                            >
                                                <p className="text-xs font-semibold uppercase text-muted-foreground">
                                                    Topic #{idx + 1} (
                                                    {topic.icon})
                                                </p>
                                                <Label>Title (Myanmar)</Label>
                                                <Input
                                                    value={topic.label_my ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'topics',
                                                            idx,
                                                            'label_my',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>Title (English)</Label>
                                                <Input
                                                    value={topic.label_en ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'topics',
                                                            idx,
                                                            'label_en',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>
                                                    Subtitle (Myanmar)
                                                </Label>
                                                <Input
                                                    value={topic.sub_my ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'topics',
                                                            idx,
                                                            'sub_my',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>
                                                    Subtitle (English)
                                                </Label>
                                                <Input
                                                    value={topic.sub_en ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'topics',
                                                            idx,
                                                            'sub_en',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                            </div>
                                        ),
                                    )}
                                </div>
                            </CardContent>
                        </AnimatedCard>
                    </>
                )}

                {/* AI VIDEO SPECIFIC SECTIONS */}
                {activeSlug === 'ai-video' && (
                    <>
                        <AnimatedCard>
                            <CardContent className="space-y-4 p-6">
                                <h3 className="text-base font-semibold">
                                    Left Feature Highlights &amp; Specs
                                </h3>
                                <div className="grid gap-4 md:grid-cols-3">
                                    {(content.highlights ?? []).map(
                                        (item: any, idx: number) => (
                                            <div
                                                key={item.key ?? idx}
                                                className="space-y-2 rounded-xl border border-border p-4"
                                            >
                                                <p className="text-xs font-semibold uppercase text-muted-foreground">
                                                    Highlight #{idx + 1}
                                                </p>
                                                <Label>Title (Myanmar)</Label>
                                                <Input
                                                    value={item.title_my ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'highlights',
                                                            idx,
                                                            'title_my',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>Title (English)</Label>
                                                <Input
                                                    value={item.title_en ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'highlights',
                                                            idx,
                                                            'title_en',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>
                                                    Description (Myanmar)
                                                </Label>
                                                <Textarea
                                                    rows={2}
                                                    value={item.desc_my ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'highlights',
                                                            idx,
                                                            'desc_my',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                <Label>
                                                    Description (English)
                                                </Label>
                                                <Textarea
                                                    rows={2}
                                                    value={item.desc_en ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'highlights',
                                                            idx,
                                                            'desc_en',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                            </div>
                                        ),
                                    )}
                                </div>

                                <div className="grid gap-4 pt-2 md:grid-cols-2">
                                    <div className="space-y-2">
                                        <Label>Specs (Myanmar)</Label>
                                        {(content.specs_my ?? []).map(
                                            (spec: string, idx: number) => (
                                                <Input
                                                    key={idx}
                                                    value={spec}
                                                    onChange={(e) =>
                                                        updateStringArrayItem(
                                                            'specs_my',
                                                            idx,
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                            ),
                                        )}
                                    </div>
                                    <div className="space-y-2">
                                        <Label>Specs (English)</Label>
                                        {(content.specs_en ?? []).map(
                                            (spec: string, idx: number) => (
                                                <Input
                                                    key={idx}
                                                    value={spec}
                                                    onChange={(e) =>
                                                        updateStringArrayItem(
                                                            'specs_en',
                                                            idx,
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                            ),
                                        )}
                                    </div>
                                </div>
                            </CardContent>
                        </AnimatedCard>

                        <AnimatedCard>
                            <CardContent className="space-y-6 p-6">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <h3 className="text-base font-semibold">
                                            Right Node-Graph Workflow Media &amp;
                                            Labels
                                        </h3>
                                        <p className="text-xs text-muted-foreground">
                                            Add multiple workflows (starts on a
                                            random item and auto-switches every
                                            10 seconds on /landing-ai-video).
                                        </p>
                                    </div>
                                    {canEdit && (
                                        <AnimatedButton
                                            type="button"
                                            variant="outline"
                                            onClick={addVideoWorkflow}
                                            className="inline-flex items-center gap-1.5 self-start sm:self-auto"
                                        >
                                            <Plus className="h-4 w-4" />
                                            <span>Add Workflow</span>
                                        </AnimatedButton>
                                    )}
                                </div>

                                <div className="space-y-6">
                                    {getWorkflowsList().map(
                                        (wf: any, wfIdx: number) => (
                                            <div
                                                key={wfIdx}
                                                className="space-y-4 rounded-2xl border border-border bg-muted/20 p-4"
                                            >
                                                <div className="flex items-center justify-between">
                                                    <span className="text-sm font-semibold">
                                                        Workflow #{wfIdx + 1}
                                                    </span>
                                                    {canEdit &&
                                                        getWorkflowsList()
                                                            .length > 1 && (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    removeVideoWorkflow(
                                                                        wfIdx,
                                                                    )
                                                                }
                                                                className="inline-flex items-center gap-1 rounded-md border border-destructive/30 bg-destructive/10 px-2.5 py-1 text-xs font-medium text-destructive hover:bg-destructive/20 cursor-pointer"
                                                            >
                                                                <Trash2 className="h-3.5 w-3.5" />
                                                                <span>
                                                                    Remove
                                                                </span>
                                                            </button>
                                                        )}
                                                </div>

                                                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                                                    {/* Node 1: Portrait */}
                                                    <div className="space-y-2.5 rounded-xl border border-border bg-card p-3.5">
                                                        <p className="text-xs font-semibold uppercase text-muted-foreground">
                                                            Node 1 — Portrait
                                                            (1 or 2 Images)
                                                        </p>
                                                        <div
                                                            className={`grid gap-1.5 ${
                                                                wf?.portrait_image_2_url
                                                                    ? 'grid-cols-2'
                                                                    : 'grid-cols-1'
                                                            }`}
                                                        >
                                                            {wf?.portrait_image_url && (
                                                                <img
                                                                    src={
                                                                        wf.portrait_image_url
                                                                    }
                                                                    alt="Portrait 1"
                                                                    className="h-28 w-full rounded-lg object-cover object-top"
                                                                />
                                                            )}
                                                            {wf?.portrait_image_2_url && (
                                                                <img
                                                                    src={
                                                                        wf.portrait_image_2_url
                                                                    }
                                                                    alt="Portrait 2"
                                                                    className="h-28 w-full rounded-lg object-cover object-top"
                                                                />
                                                            )}
                                                        </div>
                                                        <Label>Image 1 URL</Label>
                                                        <div className="flex gap-2">
                                                            <Input
                                                                value={
                                                                    wf?.portrait_image_url ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'portrait_image_url',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            {canEdit && (
                                                                <label className="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-md border border-input bg-secondary px-2.5 text-xs font-medium">
                                                                    {uploadingKey ===
                                                                    `wf_${wfIdx}_portrait` ? (
                                                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                                    ) : (
                                                                        <Upload className="h-3.5 w-3.5" />
                                                                    )}
                                                                    <input
                                                                        type="file"
                                                                        accept="image/*"
                                                                        className="hidden"
                                                                        onChange={(
                                                                            e,
                                                                        ) =>
                                                                            handleMediaUpload(
                                                                                e,
                                                                                'image',
                                                                                `wf_${wfIdx}_portrait`,
                                                                                (
                                                                                    url,
                                                                                ) =>
                                                                                    updateVideoWorkflowField(
                                                                                        wfIdx,
                                                                                        'portrait_image_url',
                                                                                        url,
                                                                                    ),
                                                                            )
                                                                        }
                                                                    />
                                                                </label>
                                                            )}
                                                        </div>
                                                        <Label>
                                                            Image 2 URL
                                                            (Optional)
                                                        </Label>
                                                        <div className="flex gap-2">
                                                            <Input
                                                                placeholder="Optional 2nd image..."
                                                                value={
                                                                    wf?.portrait_image_2_url ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'portrait_image_2_url',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            {canEdit && (
                                                                <label className="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-md border border-input bg-secondary px-2.5 text-xs font-medium">
                                                                    {uploadingKey ===
                                                                    `wf_${wfIdx}_portrait_2` ? (
                                                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                                    ) : (
                                                                        <Upload className="h-3.5 w-3.5" />
                                                                    )}
                                                                    <input
                                                                        type="file"
                                                                        accept="image/*"
                                                                        className="hidden"
                                                                        onChange={(
                                                                            e,
                                                                        ) =>
                                                                            handleMediaUpload(
                                                                                e,
                                                                                'image',
                                                                                `wf_${wfIdx}_portrait_2`,
                                                                                (
                                                                                    url,
                                                                                ) =>
                                                                                    updateVideoWorkflowField(
                                                                                        wfIdx,
                                                                                        'portrait_image_2_url',
                                                                                        url,
                                                                                    ),
                                                                            )
                                                                        }
                                                                    />
                                                                </label>
                                                            )}
                                                        </div>
                                                        <Label>
                                                            Label / Filename
                                                        </Label>
                                                        <div className="grid grid-cols-2 gap-2">
                                                            <Input
                                                                value={
                                                                    wf?.portrait_label ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'portrait_label',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            <Input
                                                                value={
                                                                    wf?.portrait_filename ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'portrait_filename',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                        </div>
                                                    </div>

                                                    {/* Node 2: Enhance */}
                                                    <div className="space-y-2.5 rounded-xl border border-border bg-card p-3.5">
                                                        <p className="text-xs font-semibold uppercase text-muted-foreground">
                                                            Node 2 — AI Enhance
                                                            (Alternates every 3s)
                                                        </p>
                                                        <div
                                                            className={`grid gap-1.5 ${
                                                                wf?.enhance_image_2_url
                                                                    ? 'grid-cols-2'
                                                                    : 'grid-cols-1'
                                                            }`}
                                                        >
                                                            {wf?.enhance_image_url && (
                                                                <img
                                                                    src={
                                                                        wf.enhance_image_url
                                                                    }
                                                                    alt="Enhance 1"
                                                                    className="h-28 w-full rounded-lg object-cover object-top"
                                                                />
                                                            )}
                                                            {wf?.enhance_image_2_url && (
                                                                <img
                                                                    src={
                                                                        wf.enhance_image_2_url
                                                                    }
                                                                    alt="Enhance 2"
                                                                    className="h-28 w-full rounded-lg object-cover object-top"
                                                                />
                                                            )}
                                                        </div>
                                                        <Label>Image 1 URL</Label>
                                                        <div className="flex gap-2">
                                                            <Input
                                                                value={
                                                                    wf?.enhance_image_url ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'enhance_image_url',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            {canEdit && (
                                                                <label className="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-md border border-input bg-secondary px-2.5 text-xs font-medium">
                                                                    {uploadingKey ===
                                                                    `wf_${wfIdx}_enhance` ? (
                                                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                                    ) : (
                                                                        <Upload className="h-3.5 w-3.5" />
                                                                    )}
                                                                    <input
                                                                        type="file"
                                                                        accept="image/*"
                                                                        className="hidden"
                                                                        onChange={(
                                                                            e,
                                                                        ) =>
                                                                            handleMediaUpload(
                                                                                e,
                                                                                'image',
                                                                                `wf_${wfIdx}_enhance`,
                                                                                (
                                                                                    url,
                                                                                ) =>
                                                                                    updateVideoWorkflowField(
                                                                                        wfIdx,
                                                                                        'enhance_image_url',
                                                                                        url,
                                                                                    ),
                                                                            )
                                                                        }
                                                                    />
                                                                </label>
                                                            )}
                                                        </div>
                                                        <Label>
                                                            Image 2 URL
                                                            (Optional)
                                                        </Label>
                                                        <div className="flex gap-2">
                                                            <Input
                                                                placeholder="Defaults to Portrait 2 if empty..."
                                                                value={
                                                                    wf?.enhance_image_2_url ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'enhance_image_2_url',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            {canEdit && (
                                                                <label className="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-md border border-input bg-secondary px-2.5 text-xs font-medium">
                                                                    {uploadingKey ===
                                                                    `wf_${wfIdx}_enhance_2` ? (
                                                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                                    ) : (
                                                                        <Upload className="h-3.5 w-3.5" />
                                                                    )}
                                                                    <input
                                                                        type="file"
                                                                        accept="image/*"
                                                                        className="hidden"
                                                                        onChange={(
                                                                            e,
                                                                        ) =>
                                                                            handleMediaUpload(
                                                                                e,
                                                                                'image',
                                                                                `wf_${wfIdx}_enhance_2`,
                                                                                (
                                                                                    url,
                                                                                ) =>
                                                                                    updateVideoWorkflowField(
                                                                                        wfIdx,
                                                                                        'enhance_image_2_url',
                                                                                        url,
                                                                                    ),
                                                                            )
                                                                        }
                                                                    />
                                                                </label>
                                                            )}
                                                        </div>
                                                        <Label>
                                                            Title / Status
                                                        </Label>
                                                        <div className="grid grid-cols-2 gap-2">
                                                            <Input
                                                                value={
                                                                    wf?.enhance_title ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'enhance_title',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            <Input
                                                                value={
                                                                    wf?.enhance_status ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'enhance_status',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                        </div>
                                                    </div>

                                                    {/* Node 3: Motion */}
                                                    <div className="space-y-2.5 rounded-xl border border-border bg-card p-3.5">
                                                        <p className="text-xs font-semibold uppercase text-muted-foreground">
                                                            Node 3 — Motion
                                                        </p>
                                                        <Label>
                                                            Motion Label
                                                        </Label>
                                                        <Input
                                                            value={
                                                                wf?.motion_label ??
                                                                ''
                                                            }
                                                            onChange={(e) =>
                                                                updateVideoWorkflowField(
                                                                    wfIdx,
                                                                    'motion_label',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            disabled={!canEdit}
                                                        />
                                                        <Label>
                                                            Motion Prompt
                                                        </Label>
                                                        <Input
                                                            value={
                                                                wf?.motion_prompt ??
                                                                ''
                                                            }
                                                            onChange={(e) =>
                                                                updateVideoWorkflowField(
                                                                    wfIdx,
                                                                    'motion_prompt',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            disabled={!canEdit}
                                                        />
                                                        <Label>
                                                            Title / Status
                                                        </Label>
                                                        <div className="grid grid-cols-2 gap-2">
                                                            <Input
                                                                value={
                                                                    wf?.motion_title ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'motion_title',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            <Input
                                                                value={
                                                                    wf?.motion_status ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'motion_status',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                        </div>
                                                    </div>

                                                    {/* Node 4: Output Video */}
                                                    <div className="space-y-2.5 rounded-xl border border-border bg-card p-3.5">
                                                        <p className="text-xs font-semibold uppercase text-muted-foreground">
                                                            Node 4 — Output
                                                            Video
                                                        </p>
                                                        {wf?.video_url && (
                                                            <video
                                                                key={
                                                                    wf.video_url
                                                                }
                                                                src={
                                                                    wf.video_url
                                                                }
                                                                muted
                                                                loop
                                                                autoPlay
                                                                playsInline
                                                                className="h-32 w-full rounded-lg object-cover"
                                                            />
                                                        )}
                                                        <Label>Video URL</Label>
                                                        <div className="flex gap-2">
                                                            <Input
                                                                value={
                                                                    wf?.video_url ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'video_url',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            {canEdit && (
                                                                <label className="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-md border border-input bg-secondary px-2.5 text-xs font-medium">
                                                                    {uploadingKey ===
                                                                    `wf_${wfIdx}_video` ? (
                                                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                                    ) : (
                                                                        <Upload className="h-3.5 w-3.5" />
                                                                    )}
                                                                    <input
                                                                        type="file"
                                                                        accept="video/mp4,video/webm,video/quicktime"
                                                                        className="hidden"
                                                                        onChange={(
                                                                            e,
                                                                        ) =>
                                                                            handleMediaUpload(
                                                                                e,
                                                                                'video',
                                                                                `wf_${wfIdx}_video`,
                                                                                (
                                                                                    url,
                                                                                ) =>
                                                                                    updateVideoWorkflowField(
                                                                                        wfIdx,
                                                                                        'video_url',
                                                                                        url,
                                                                                    ),
                                                                            )
                                                                        }
                                                                    />
                                                                </label>
                                                            )}
                                                        </div>
                                                        <Label>
                                                            Title / Badge
                                                        </Label>
                                                        <div className="grid grid-cols-2 gap-2">
                                                            <Input
                                                                value={
                                                                    wf?.video_title ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'video_title',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                            <Input
                                                                value={
                                                                    wf?.video_badge ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    updateVideoWorkflowField(
                                                                        wfIdx,
                                                                        'video_badge',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canEdit
                                                                }
                                                            />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        ),
                                    )}
                                </div>
                            </CardContent>
                        </AnimatedCard>
                    </>
                )}

                {/* AI IMAGE SPECIFIC SECTIONS */}
                {activeSlug === 'ai-image' && (
                    <AnimatedCard>
                        <CardContent className="space-y-5 p-6">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                                <h3 className="text-base font-semibold">
                                    Fanned Photo Wall (5 Cards — Center is #3)
                                </h3>
                                <div className="w-full space-y-1.5 sm:w-56">
                                    <Label>Featured Center Badge</Label>
                                    <Input
                                        value={content.featured_badge ?? ''}
                                        onChange={(e) =>
                                            updateContentField(
                                                'featured_badge',
                                                e.target.value,
                                            )
                                        }
                                        disabled={!canEdit}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                {(content.cards ?? []).map(
                                    (card: any, idx: number) => (
                                        <div
                                            key={idx}
                                            className="space-y-2.5 rounded-xl border border-border p-4"
                                        >
                                            <p className="text-xs font-semibold uppercase text-muted-foreground">
                                                Card #{idx + 1}{' '}
                                                {idx === 2 ? '(Center Hero)' : ''}
                                            </p>
                                            {card.image_url && (
                                                <img
                                                    src={card.image_url}
                                                    alt={card.title_en ?? ''}
                                                    className="h-36 w-full rounded-lg object-cover object-top"
                                                />
                                            )}
                                            <Label>Image URL</Label>
                                            <div className="flex gap-2">
                                                <Input
                                                    value={card.image_url ?? ''}
                                                    onChange={(e) =>
                                                        updateArrayItem(
                                                            'cards',
                                                            idx,
                                                            'image_url',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                />
                                                {canEdit && (
                                                    <label className="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-md border border-input bg-secondary px-2.5 text-xs font-medium">
                                                        {uploadingKey ===
                                                        `card_${idx}` ? (
                                                            <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                        ) : (
                                                            <Upload className="h-3.5 w-3.5" />
                                                        )}
                                                        <input
                                                            type="file"
                                                            accept="image/*"
                                                            className="hidden"
                                                            onChange={(e) =>
                                                                handleMediaUpload(
                                                                    e,
                                                                    'image',
                                                                    `card_${idx}`,
                                                                    (url) =>
                                                                        updateArrayItem(
                                                                            'cards',
                                                                            idx,
                                                                            'image_url',
                                                                            url,
                                                                        ),
                                                                )
                                                            }
                                                        />
                                                    </label>
                                                )}
                                            </div>
                                            <div className="grid grid-cols-2 gap-2">
                                                <div className="space-y-1">
                                                    <Label>Tag (MY)</Label>
                                                    <Input
                                                        value={card.tag_my ?? ''}
                                                        onChange={(e) =>
                                                            updateArrayItem(
                                                                'cards',
                                                                idx,
                                                                'tag_my',
                                                                e.target.value,
                                                            )
                                                        }
                                                        disabled={!canEdit}
                                                    />
                                                </div>
                                                <div className="space-y-1">
                                                    <Label>Tag (EN)</Label>
                                                    <Input
                                                        value={card.tag_en ?? ''}
                                                        onChange={(e) =>
                                                            updateArrayItem(
                                                                'cards',
                                                                idx,
                                                                'tag_en',
                                                                e.target.value,
                                                            )
                                                        }
                                                        disabled={!canEdit}
                                                    />
                                                </div>
                                            </div>
                                            <div className="grid grid-cols-2 gap-2">
                                                <div className="space-y-1">
                                                    <Label>Title (MY)</Label>
                                                    <Input
                                                        value={
                                                            card.title_my ?? ''
                                                        }
                                                        onChange={(e) =>
                                                            updateArrayItem(
                                                                'cards',
                                                                idx,
                                                                'title_my',
                                                                e.target.value,
                                                            )
                                                        }
                                                        disabled={!canEdit}
                                                    />
                                                </div>
                                                <div className="space-y-1">
                                                    <Label>Title (EN)</Label>
                                                    <Input
                                                        value={
                                                            card.title_en ?? ''
                                                        }
                                                        onChange={(e) =>
                                                            updateArrayItem(
                                                                'cards',
                                                                idx,
                                                                'title_en',
                                                                e.target.value,
                                                            )
                                                        }
                                                        disabled={!canEdit}
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    ),
                                )}
                            </div>
                        </CardContent>
                    </AnimatedCard>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [{ title: 'Landing Pages', href: '/admin/landing-pages' }],
};
