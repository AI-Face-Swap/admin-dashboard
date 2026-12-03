<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPage extends Model
{
    public const SLUG_AI_BAYDIN = 'ai-baydin';

    public const SLUG_AI_VIDEO = 'ai-video';

    public const SLUG_AI_IMAGE = 'ai-image';

    public const ALLOWED_SLUGS = [
        self::SLUG_AI_BAYDIN,
        self::SLUG_AI_VIDEO,
        self::SLUG_AI_IMAGE,
    ];

    protected $fillable = [
        'slug',
        'name',
        'content',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Return content merged with defaults so frontend always receives a complete payload.
     *
     * @return array<string, mixed>
     */
    public function resolvedContent(): array
    {
        $defaults = self::defaultsFor($this->slug);
        $stored = is_array($this->content) ? $this->content : [];

        $merged = self::mergeRecursiveDistinct($defaults, $stored);

        // Backward compatibility: if ai-video has legacy single `workflow` but no `workflows` list
        if ($this->slug === self::SLUG_AI_VIDEO) {
            if (empty($stored['workflows']) && ! empty($stored['workflow']) && is_array($stored['workflow'])) {
                $merged['workflows'] = [
                    self::mergeRecursiveDistinct($defaults['workflow'], $stored['workflow']),
                ];
            }
            if (! empty($merged['workflows']) && is_array($merged['workflows'])) {
                $merged['workflow'] = $merged['workflows'][0];
            }
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private static function mergeRecursiveDistinct(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                // Sequential list (arrays of items like topics, cards, highlights): replace wholesale if non-empty
                if (array_is_list($value) || array_is_list($base[$key])) {
                    if ($value !== []) {
                        $base[$key] = $value;
                    }
                } else {
                    $base[$key] = self::mergeRecursiveDistinct($base[$key], $value);
                }
            } elseif ($value !== null && $value !== '') {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    public static function defaultNameFor(string $slug): string
    {
        return match ($slug) {
            self::SLUG_AI_BAYDIN => 'AI Baydin (/landing-ai-baydin)',
            self::SLUG_AI_VIDEO => 'AI Video (/landing-ai-video)',
            self::SLUG_AI_IMAGE => 'AI Image (/landing-ai-image)',
            default => ucfirst(str_replace('-', ' ', $slug)),
        };
    }

    /**
     * Default structured bilingual content + media URLs for each landing page.
     *
     * @return array<string, mixed>
     */
    public static function defaultsFor(string $slug): array
    {
        return match ($slug) {
            self::SLUG_AI_BAYDIN => [
                'logo_url' => '/Logo.webp',
                'brand_title' => 'HTUT AI',
                'brand_subtitle_my' => 'AI ဗေဒင် & ဟောစာတမ်း',
                'brand_subtitle_en' => 'AI Astrology',
                'eyebrow_my' => 'မြန်မာ့ရိုးရာ ဗေဒင်ပညာနှင့် ခေတ်မီ AI ပေါင်းစပ်မှု • ၂၄ နာရီ',
                'eyebrow_en' => 'Myanmar Astrology Powered by Modern AI • 24/7',
                'headline_line1_my' => 'သင့်မွေးနေ့ဇာတာအလိုက်',
                'headline_line1_en' => 'Discover Your Destiny with',
                'headline_highlight_my' => 'HTUT AI ဗေဒင်',
                'headline_highlight_en' => 'HTUT AI Astrology',
                'headline_suffix_my' => 'ချက်ချင်းမေးမြန်းပါ',
                'headline_suffix_en' => '',
                'subtitle_my' => 'မွေးသက္ကရာဇ်အတိအကျဖြင့် သင့်ဘဝအတွက် စီးပွားရေး၊ အချစ်ရေး၊ အိမ်ထောင်ရေး၊ ပညာရေးနှင့် ကျန်းမာရေး ကံဇာတာအဖြာဖြာကို ဆောင်ရန်၊ ရှောင်ရန်များနှင့်တကွ ချက်ချင်းသိရှိနိုင်ပါပြီ။',
                'subtitle_en' => "Get personalized Myanmar astrology forecasts for career, love, marriage, education, and health using your exact birth date — complete with lucky guidance and do's & don'ts.",
                'cta_label_my' => 'AI ဗေဒင် စတင်မေးမြန်းရန်',
                'cta_label_en' => 'Start AI Astrology Reading',
                'footer_note_my' => 'ဗေဒင်အပြင် ပညာရေး၊ ကျန်းမာရေးနှင့် အထွေထွေ AI Chat များလည်း ပါဝင်သည်',
                'footer_note_en' => 'Also includes Education, Health & General AI Chat',
                'reading_styles' => [
                    ['key' => 'short', 'emoji' => '⚡', 'label_my' => 'လိုရင်းတိုရှင်း', 'label_en' => 'Short Summary'],
                    ['key' => 'normal', 'emoji' => '✨', 'label_my' => 'အပြည့်အစုံ ဟောစာတမ်း', 'label_en' => 'Complete Reading'],
                    ['key' => 'long', 'emoji' => '📜', 'label_my' => 'အသေးစိတ် ခွဲခြမ်းစိတ်ဖြာချက်', 'label_en' => 'In-Depth Analysis'],
                ],
                'steps' => [
                    ['label_my' => '✦ ၁. မွေးနေ့ထည့်သွင်းပါ', 'label_en' => '✦ 1. Enter Birth Date'],
                    ['label_my' => '✦ ၂. သိလိုရာ ကဏ္ဍရွေးပါ', 'label_en' => '✦ 2. Choose Topic'],
                    ['label_my' => '✦ ၃. ဟောစာတမ်း ချက်ချင်းရယူပါ', 'label_en' => '✦ 3. Get Instant Reading'],
                ],
                'topics' => [
                    [
                        'key' => 'business',
                        'icon' => 'briefcase',
                        'label_my' => 'စီးပွားရေး / အလုပ်',
                        'label_en' => 'Career & Business',
                        'sub_my' => 'ငွေကြေးနှင့် လုပ်ငန်းကံ',
                        'sub_en' => 'Wealth & job growth',
                    ],
                    [
                        'key' => 'love',
                        'icon' => 'heart',
                        'label_my' => 'အချစ်ရေး / ဖူးစာ',
                        'label_en' => 'Love & Match',
                        'sub_my' => 'နေ့နံကိုက်ညီမှု ဟောစာတမ်း',
                        'sub_en' => 'Weekday compatibility',
                    ],
                    [
                        'key' => 'marriage',
                        'icon' => 'home',
                        'label_my' => 'အိမ်ထောင်ရေး',
                        'label_en' => 'Marriage & Family',
                        'sub_my' => 'မိသားစု သာယာမှုကံ',
                        'sub_en' => 'Harmony & prosperity',
                    ],
                    [
                        'key' => 'education',
                        'icon' => 'graduation-cap',
                        'label_my' => 'ပညာရေး / စာမေးပွဲ',
                        'label_en' => 'Education & Exams',
                        'sub_my' => 'စာမေးပွဲနှင့် ပညာရပ်ကံ',
                        'sub_en' => 'Study & exam luck',
                    ],
                    [
                        'key' => 'health',
                        'icon' => 'heart-pulse',
                        'label_my' => 'ကျန်းမာရေး ကံဇာတာ',
                        'label_en' => 'Health Outlook',
                        'sub_my' => 'ဂရုစိုက်ရမည့် အချက်များ',
                        'sub_en' => 'Wellness guidance',
                    ],
                    [
                        'key' => 'general',
                        'icon' => 'compass',
                        'label_my' => 'နေ့စဉ်ကံနှင့် ယတြာ',
                        'label_en' => 'Daily & Guidance',
                        'sub_my' => 'ကံကောင်းဂဏန်း / ဆောင်ရန်',
                        'sub_en' => 'Lucky numbers & tips',
                    ],
                ],
            ],

            self::SLUG_AI_VIDEO => [
                'logo_url' => '/Logo.webp',
                'brand_title' => 'HTUT AI',
                'brand_subtitle_my' => 'AI ဗီဒီယို စတူဒီယို',
                'brand_subtitle_en' => 'AI Video Studio',
                'eyebrow_my' => 'HTUT AI Video Studio • HD အရည်အသွေး',
                'eyebrow_en' => 'HTUT AI Video Studio • HD Quality',
                'headline_line1_my' => 'ဓာတ်ပုံတစ်ပုံတည်းနဲ့',
                'headline_line1_en' => 'Turn Any Photo Into',
                'headline_highlight_my' => 'AI Video အလန်းစား',
                'headline_highlight_en' => 'Cinematic AI Video',
                'headline_suffix_my' => 'ဖန်တီးပါ',
                'headline_suffix_en' => '',
                'subtitle_my' => 'Video Edit ပညာမလိုဘဲ ဓာတ်ပုံမှ ဗီဒီယိုပြောင်းခြင်း၊ ဗီဒီယို မျက်နှာလဲခြင်းနှင့် အသင့်သုံး AI Video Template များဖြင့် စက္ကန့်ပိုင်းအတွင်း ဖန်တီးနိုင်ပါပြီ။',
                'subtitle_en' => 'No editing skills required. Transform photos into lifelike HD videos, swap faces into trending scenes, and export ready-to-share clips in seconds.',
                'cta_label_my' => 'AI Video စတင်ဖန်တီးရန်',
                'cta_label_en' => 'Start Creating AI Video',
                'specs_my' => [
                    'စက္ကန့်ပိုင်းအတွင်း ထုတ်လုပ်နိုင်',
                    '480p & 720p HD',
                    'TikTok / Reels အသင့်သုံး',
                ],
                'specs_en' => [
                    'Fast generation',
                    '480p & 720p HD',
                    'TikTok & Reels Ready',
                ],
                'footer_note_my' => 'AI Video နှင့် ဓာတ်ပုံ ဖန်တီးမှု စတူဒီယို',
                'footer_note_en' => 'AI Video & Creative Generation Studio',
                'highlights' => [
                    [
                        'key' => 'image-to-video',
                        'icon' => 'film',
                        'title_my' => 'ဓာတ်ပုံမှ AI ဗီဒီယို (Image to Video)',
                        'title_en' => 'Image to Video',
                        'desc_my' => 'ရိုးရိုးဓာတ်ပုံတစ်ပုံကို လှုပ်ရှားမှုအသက်ဝင်တဲ့ HD ဗီဒီယိုအဖြစ် ပြောင်းလဲပါ',
                        'desc_en' => 'Bring any still photo to life with fluid cinematic motion',
                    ],
                    [
                        'key' => 'video-face-swap',
                        'icon' => 'sparkles',
                        'title_my' => 'ဗီဒီယို မျက်နှာလဲ (Video Face Swap)',
                        'title_en' => 'Video Face Swap',
                        'desc_my' => 'Trending ဗီဒီယို Template များထဲသို့ သင့်မျက်နှာကို သဘာဝကျကျ ထည့်သွင်းပါ',
                        'desc_en' => 'Seamlessly place your face into trending video scenes',
                    ],
                    [
                        'key' => 'templates',
                        'icon' => 'wand',
                        'title_my' => 'အသင့်သုံး Video Template များ',
                        'title_en' => 'Ready-Made Video Templates',
                        'desc_my' => 'Edit လုပ်စရာမလိုဘဲ တစ်ချက်နှိပ်ရုံဖြင့် TikTok / Reels ဗီဒီယို ထုတ်လုပ်ပါ',
                        'desc_en' => 'Create scroll-stopping TikTok & Reels clips with one click',
                    ],
                ],
                'workflow' => [
                    'portrait_label' => 'PORTRAIT',
                    'portrait_filename' => 'photo.png',
                    'portrait_image_url' => '/robot-mascot-gold.png',
                    'portrait_image_2_url' => '',
                    'enhance_title' => 'HTUT AI Enhance',
                    'enhance_image_url' => '/robot-mascot-gold.png',
                    'enhance_image_2_url' => '',
                    'enhance_status' => 'done · 4s',
                    'motion_label' => 'MOTION',
                    'motion_prompt' => 'Cinematic...',
                    'motion_title' => 'AI Motion',
                    'motion_status' => 'done · 2s',
                    'video_title' => 'HTUT Video',
                    'video_badge' => 'HD',
                    'video_url' => '/login-showcase.mp4',
                    'video_status' => 'done',
                    'video_filename' => 'output.mp4',
                ],
                'workflows' => [
                    [
                        'portrait_label' => 'PORTRAIT',
                        'portrait_filename' => 'photo.png',
                        'portrait_image_url' => '/robot-mascot-gold.png',
                        'portrait_image_2_url' => '',
                        'enhance_title' => 'HTUT AI Enhance',
                        'enhance_image_url' => '/robot-mascot-gold.png',
                        'enhance_image_2_url' => '',
                        'enhance_status' => 'done · 4s',
                        'motion_label' => 'MOTION',
                        'motion_prompt' => 'Cinematic...',
                        'motion_title' => 'AI Motion',
                        'motion_status' => 'done · 2s',
                        'video_title' => 'HTUT Video',
                        'video_badge' => 'HD',
                        'video_url' => '/login-showcase.mp4',
                        'video_status' => 'done',
                        'video_filename' => 'output.mp4',
                    ],
                ],
            ],

            self::SLUG_AI_IMAGE => [
                'logo_url' => '/Logo.webp',
                'brand_title' => 'HTUT AI',
                'brand_subtitle_my' => 'AI ဓာတ်ပုံ စတူဒီယို',
                'brand_subtitle_en' => 'AI Photo Studio',
                'eyebrow_my' => '✨ AI Portraits • Text to Image • Smart Photo Edit',
                'eyebrow_en' => '✨ AI Portraits • Text to Image • Smart Photo Edit',
                'headline_line1_my' => 'သင့်စိတ်ကူးနဲ့ ဓာတ်ပုံများကို',
                'headline_line1_en' => 'Turn Ideas & Selfies Into',
                'headline_highlight_my' => 'AI ဓာတ်ပုံ အလန်းစား',
                'headline_highlight_en' => 'Studio-Grade AI Photos',
                'headline_suffix_my' => 'ဖန်တီးပါ',
                'headline_suffix_en' => '',
                'subtitle_my' => 'Studio သွားစရာမလိုဘဲ အသင့်သုံး AI Photo Template ရာပေါင်းများစွာဖြင့် 4K အရည်အသွေး ဓာတ်ပုံများကို စက္ကန့်ပိုင်းအတွင်း ထုတ်လုပ်နိုင်ပါပြီ။',
                'subtitle_en' => 'Skip the photo studio. Generate ultra-sharp 4K AI portraits, creative face swaps, and stunning artwork in seconds from hundreds of templates.',
                'cta_label_my' => 'AI ဓာတ်ပုံ စတင်ဖန်တီးရန်',
                'cta_label_en' => 'Start Creating AI Photos',
                'featured_badge' => '4K ULTRA HD',
                'footer_note_my' => 'AI ဓာတ်ပုံ နှင့် ဖန်တီးမှု စတူဒီယို',
                'footer_note_en' => 'AI Photo & Creative Generation Studio',
                'cards' => [
                    [
                        'tag_my' => 'AI ART',
                        'tag_en' => 'AI ART',
                        'title_my' => 'Fantasy World',
                        'title_en' => 'Fantasy World',
                        'image_url' => '/ecosystem-bg.jpg',
                    ],
                    [
                        'tag_my' => 'FACE SWAP',
                        'tag_en' => 'FACE SWAP',
                        'title_my' => 'Myanmar Traditional',
                        'title_en' => 'Myanmar Traditional',
                        'image_url' => '/robot-mascot-gold.png',
                    ],
                    [
                        'tag_my' => 'FEATURED STUDIO',
                        'tag_en' => 'FEATURED STUDIO',
                        'title_my' => 'Luxury Gold Portrait',
                        'title_en' => 'Luxury Gold Portrait',
                        'image_url' => '/robot-mascot-gold.png',
                    ],
                    [
                        'tag_my' => 'PHOTO EDIT',
                        'tag_en' => 'PHOTO EDIT',
                        'title_my' => 'Outfit & Style Swap',
                        'title_en' => 'Outfit & Style Swap',
                        'image_url' => '/preview-chat-ui.png',
                    ],
                    [
                        'tag_my' => 'TEXT TO IMAGE',
                        'tag_en' => 'TEXT TO IMAGE',
                        'title_my' => 'Cinematic Lighting',
                        'title_en' => 'Cinematic Lighting',
                        'image_url' => '/ecosystem-bg.jpg',
                    ],
                ],
            ],

            default => [],
        };
    }
}
