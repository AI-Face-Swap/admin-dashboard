<?php

namespace App\Http\Controllers\Api;

use App\Actions\CalendarAction;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AstrologyProfileController extends Controller
{
    public function show(Request $request, CalendarAction $calendarAction): JsonResponse
    {
        /** @var Customer|null $customer */
        $customer = $request->user('sanctum') ?? $request->user();

        if (! $customer instanceof Customer) {
            return response()->json([
                'message' => 'Unauthenticated. Please log in to use Astrology.',
                'redirect_url' => '/login',
            ], 401);
        }

        if ($customer->isBanned()) {
            return response()->json([
                'message' => 'Your account is suspended.',
            ], 403);
        }

        $info = $customer->info;

        if (! $info || ! $info->birthday) {
            return response()->json([
                'data' => null,
            ]);
        }

        return response()->json([
            'data' => $this->formatCustomerInfo($info, $calendarAction),
        ]);
    }

    public function store(Request $request, CalendarAction $calendarAction): JsonResponse
    {
        /** @var Customer|null $customer */
        $customer = $request->user('sanctum') ?? $request->user();

        if (! $customer instanceof Customer) {
            return response()->json([
                'message' => 'Unauthenticated. Please log in to use Astrology.',
                'redirect_url' => '/login',
            ], 401);
        }

        if ($customer->isBanned()) {
            return response()->json([
                'message' => 'Your account is suspended.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:255'],
            'birthday' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:male,female'],
            'birthtime' => ['nullable', 'string', 'max:20'],
            'birthplace' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'ကျေးဇူးပြု၍ နာမည်အမှန် ဖြည့်ပေးပါ',
            'birthday.required' => 'ကျေးဇူးပြု၍ မွေးသက္ကရာဇ် ရွေးချယ်ပေးပါ',
            'gender.required' => 'ကျေးဇူးပြု၍ ကျား/မ ရွေးချယ်ပေးပါ',
        ]);

        $normalizedBirthTime = null;
        if (! empty($validated['birthtime']) && trim($validated['birthtime']) !== '') {
            try {
                $normalizedBirthTime = Carbon::parse(trim($validated['birthtime']))->format('H:i:s');
            } catch (\Throwable) {
                $normalizedBirthTime = null;
            }
        }
        $normalizedBirthPlace = ! empty($validated['birthplace']) && trim($validated['birthplace']) !== ''
            ? trim($validated['birthplace'])
            : null;

        $dob = date('Y-m-d', strtotime($validated['birthday']));
        $calendar = $calendarAction->handle($dob, $dob);
        $calendarData = json_decode(json_encode($calendar));
        $calInfo = $calendarData->info[0] ?? null;

        $dayName = $calInfo->formatted->weekday_my ?? null;
        $astroDetail = $calInfo->detail ?? null;
        $myanmarBirthday = $calInfo
            ? ($calInfo->formatted->year_my.', '.$calInfo->formatted->month_my.' '.$calInfo->formatted->day_my.' '.$calInfo->formatted->date_my)
            : null;

        $attributes = [
            'name' => trim($validated['name']),
            'birthday' => $dob,
            'birthtime' => $normalizedBirthTime,
            'birthplace' => $normalizedBirthPlace,
            'day' => $dayName,
            'gender' => $validated['gender'],
            'zodiac' => $astroDetail->zodiac ?? null,
            'mahabote' => $astroDetail->mahabote ?? null,
            'nakhat' => $astroDetail->nakhat ?? null,
            'san_yat_natkhat' => $astroDetail->san_yat_natkhat ?? null,
            'myanmar_birthday' => $myanmarBirthday,
        ];

        $customerInfo = $customer->info()->updateOrCreate(
            ['customer_id' => $customer->id],
            $attributes
        );

        return response()->json([
            'data' => $this->formatCustomerInfo($customerInfo, $calendarAction),
            'message' => 'Profile updated successfully',
        ]);
    }

    protected function formatCustomerInfo(CustomerInfo $info, CalendarAction $calendarAction): array
    {
        $dob = $info->birthday ? Carbon::parse($info->birthday)->format('Y-m-d') : null;
        $myanmarBirthday = $info->myanmar_birthday;
        $nakhat = $info->nakhat;
        $sanYatNatkhat = $info->san_yat_natkhat;
        $day = $info->day;
        $zodiac = $info->zodiac;
        $mahabote = $info->mahabote;

        if ($dob) {
            $calendar = $calendarAction->handle($dob, $dob);
            $calendarData = json_decode(json_encode($calendar));
            $calInfo = $calendarData->info[0] ?? null;
            if ($calInfo) {
                $myanmarBirthday = $calInfo->formatted->year_my.', '.$calInfo->formatted->month_my.' '.$calInfo->formatted->day_my.' '.$calInfo->formatted->date_my;
                $nakhat = $calInfo->detail->nakhat ?? $nakhat;
                $sanYatNatkhat = $calInfo->detail->san_yat_natkhat ?? $sanYatNatkhat;
                $day = $calInfo->formatted->weekday_my ?? $day;
                $zodiac = $calInfo->detail->zodiac ?? $zodiac;
                $mahabote = $calInfo->detail->mahabote ?? $mahabote;

                if (
                    $info->myanmar_birthday !== $myanmarBirthday ||
                    $info->nakhat !== $nakhat ||
                    $info->san_yat_natkhat !== $sanYatNatkhat ||
                    $info->day !== $day ||
                    $info->zodiac !== $zodiac ||
                    $info->mahabote !== $mahabote
                ) {
                    $info->update([
                        'myanmar_birthday' => $myanmarBirthday,
                        'nakhat' => $nakhat,
                        'san_yat_natkhat' => $sanYatNatkhat,
                        'day' => $day,
                        'zodiac' => $zodiac,
                        'mahabote' => $mahabote,
                    ]);
                }
            }
        }

        $astroDetails = [
            'myanmar_birthday' => $myanmarBirthday,
            'day' => $day,
            'zodiac' => $zodiac,
            'mahabote' => $mahabote,
            'nakhat' => $nakhat,
            'san_yat_natkhat' => $sanYatNatkhat,
        ];

        $loadingMy = self::buildLoadingMessages($info->name, 'my', $astroDetails);
        $loadingEn = self::buildLoadingMessages($info->name, 'en', $astroDetails);

        $birthTimeRaw = $info->birthtime ? trim((string) $info->birthtime) : null;
        $birthTimeHm = null;
        $birthTimeFormatted = null;
        if ($birthTimeRaw) {
            try {
                $parsedTime = Carbon::parse($birthTimeRaw);
                $birthTimeHm = $parsedTime->format('H:i');
                $birthTimeFormatted = $parsedTime->format('g:i A');
            } catch (\Throwable) {
                $birthTimeHm = $birthTimeRaw;
                $birthTimeFormatted = $birthTimeRaw;
            }
        }

        return [
            'id' => $info->id,
            'customer_id' => $info->customer_id,
            'name' => $info->name,
            'gender' => $info->gender,
            'birthday' => $dob,
            'birthtime' => $birthTimeHm,
            'birthtime_formatted' => $birthTimeFormatted,
            'birthplace' => $info->birthplace ?: null,
            'loading_steps' => $loadingMy['loading_steps'],
            'fallback_steps' => $loadingMy['fallback_steps'],
            'loading_messages' => [
                'my' => $loadingMy,
                'en' => $loadingEn,
            ],
            'info' => [
                'birthday' => [
                    'date' => [
                        'en' => $info->birthday ? $calendarAction->changeNumber($info->birthday->format('j-m-Y')) : null,
                        'my' => $myanmarBirthday,
                    ],
                    'day' => $day,
                    'zodiac' => $zodiac,
                    'mahabote' => $mahabote,
                    'nakhat' => $nakhat,
                    'san_yat_natkhat' => $sanYatNatkhat,
                ],
            ],
        ];
    }

    /**
     * Personalized astrology calculation status steps for Web & Mobile typewriter loaders.
     *
     * @param  array<string, mixed>  $details
     * @return array{loading_steps: list<string>, fallback_steps: list<string>}
     */
    public static function buildLoadingMessages(?string $name, string $language = 'my', array $details = []): array
    {
        $trimmed = trim((string) $name);
        $myanmarBirthday = trim((string) ($details['myanmar_birthday'] ?? ''));
        $day = trim((string) ($details['day'] ?? ''));
        $zodiac = trim((string) ($details['zodiac'] ?? ''));
        $mahabote = trim((string) ($details['mahabote'] ?? ''));
        $nakhat = trim((string) ($details['nakhat'] ?? ''));
        $sanYatNatkhat = trim((string) ($details['san_yat_natkhat'] ?? ''));

        if ($language === 'en') {
            $label = $trimmed !== '' ? $trimmed : 'You';
            $prefix = $trimmed !== '' ? "{$trimmed}'s" : 'Your';

            $steps = ["Calculating {$prefix} birth date..."];
            if ($myanmarBirthday !== '' || $day !== '') {
                $dobDetail = trim($myanmarBirthday.($day !== '' ? " ({$day})" : ''));
                $steps[] = "{$prefix} Myanmar birth date is {$dobDetail}.";
            }

            $steps[] = "Analyzing {$prefix} zodiac sign...";
            if ($zodiac !== '') {
                $steps[] = "{$label} is {$zodiac}.";
            }

            $steps[] = "Checking {$prefix} Mahabote birth chart...";
            if ($mahabote !== '') {
                $steps[] = "{$label} is {$mahabote}.";
            }

            $steps[] = "Reading {$prefix} Nakhat alignment...";
            if ($nakhat !== '') {
                $nakhatDetail = $sanYatNatkhat !== '' ? "{$nakhat} ({$sanYatNatkhat})" : $nakhat;
                $steps[] = "{$prefix} Nakhat is {$nakhatDetail}.";
            }

            $steps[] = "Calculating {$prefix} Thet Yauk cycle...";
            $steps[] = "Preparing {$prefix} astrology reading...";

            return [
                'loading_steps' => $steps,
                'fallback_steps' => [
                    'Finalizing your astrology reading...',
                    'Please wait a moment...',
                ],
            ];
        }

        $displayName = $trimmed !== '' ? $trimmed : 'မိတ်ဆွေ';

        $steps = ["{$displayName} ၏ မွေးနေ့ တွက်ချက်နေပါသည်..."];
        if ($myanmarBirthday !== '' || $day !== '') {
            $dobDetail = trim($myanmarBirthday.($day !== '' ? " ({$day})" : ''));
            $steps[] = "{$displayName} ၏ မြန်မာမွေးနေ့မှာ {$dobDetail} ဖြစ်ပါသည်။";
        }

        $steps[] = "{$displayName} ၏ ရာသီခွင် တွက်ချက်နေပါသည်...";
        if ($zodiac !== '') {
            $steps[] = "{$displayName} သည် {$zodiac} ဖြစ်ပါသည်။";
        }

        $steps[] = "{$displayName} ၏ ရာသီဖွား တွက်ချက်နေပါသည်...";
        if ($mahabote !== '') {
            $steps[] = "{$displayName} သည် {$mahabote} ဖြစ်ပါသည်။";
        }

        $steps[] = "{$displayName} ၏ နက္ခတ် တွက်ချက်နေပါသည်...";
        if ($nakhat !== '') {
            $nakhatDetail = $sanYatNatkhat !== '' ? "{$nakhat} ({$sanYatNatkhat})" : $nakhat;
            $steps[] = "{$displayName} ၏ နက္ခတ်မှာ {$nakhatDetail} ဖြစ်ပါသည်။";
        }

        $steps[] = "{$displayName} ၏ သက်ရောက် တွက်ချက်နေပါသည်...";
        $steps[] = "{$displayName} ၏ ဟောစာတမ်း တွက်ချက်နေပါသည်...";

        return [
            'loading_steps' => $steps,
            'fallback_steps' => [
                'ဟောစာတမ်း တွက်ချက်နေပါပြီ...',
                'ခဏလေး စောင့်ပေးပါ...',
            ],
        ];
    }
}
