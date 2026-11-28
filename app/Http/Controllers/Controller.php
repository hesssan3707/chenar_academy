<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Currency;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Morilog\Jalali\CalendarUtils;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function productValidationMessages(): array
    {
        return [
            'required' => 'فیلد :attribute الزامی است.',
            'required_with' => 'فیلد :attribute الزامی است.',
            'integer' => 'فیلد :attribute باید عدد صحیح باشد.',
            'numeric' => 'فیلد :attribute باید عدد باشد.',
            'min' => ['numeric' => 'مقدار :attribute نباید کمتر از :min باشد.', 'file' => 'حجم :attribute نباید کمتر از :min کیلوبایت باشد.', 'string' => ':attribute باید دست‌کم :min نویسه باشد.', 'array' => ':attribute باید دست‌کم :min مورد داشته باشد.'],
            'max' => ['numeric' => 'مقدار :attribute نباید بیشتر از :max باشد.', 'file' => 'حجم :attribute نباید بیشتر از :max کیلوبایت باشد.', 'string' => ':attribute نباید بیشتر از :max نویسه باشد.', 'array' => ':attribute نباید بیشتر از :max مورد داشته باشد.'],
            'string' => ':attribute باید متن باشد.',
            'file' => ':attribute باید فایل باشد.',
            'uploaded' => 'بارگذاری :attribute انجام نشد؛ حجم فایل یا تنظیمات سرور را بررسی کنید.',
            'image' => ':attribute باید تصویر باشد.',
            'mimes' => 'فرمت فایل :attribute باید یکی از این موارد باشد: :values.',
            'url' => 'لینک واردشده برای :attribute معتبر نیست.',
            'exists' => 'مورد انتخاب‌شده برای :attribute معتبر نیست.',
            'in' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
            'array' => ':attribute باید فهرست معتبری باشد.',
            'prohibits' => 'هم‌زمان نمی‌توان :attribute و :other را وارد کرد.',
        ];
    }

    protected function productValidationAttributes(): array
    {
        return [
            'title' => 'عنوان', 'institution_category_id' => 'نوع دانشگاه', 'category_id' => 'دسته‌بندی',
            'description' => 'توضیحات', 'excerpt' => 'خلاصه', 'base_price' => 'قیمت', 'sale_price' => 'قیمت فروش',
            'discount_type' => 'نوع تخفیف', 'discount_value' => 'مقدار تخفیف', 'published_at' => 'زمان انتشار',
            'cover_image' => 'تصویر کاور', 'video_url' => 'لینک ویدیو', 'video_file' => 'فایل ویدیو',
            'preview_video' => 'ویدیوی پیش‌نمایش', 'booklet_file' => 'فایل PDF جزوه', 'sample_pdf' => 'PDF نمونه',
            'preview_images' => 'تصاویر پیش‌نمایش', 'lessons' => 'درس‌های دوره', 'lessons.*.title' => 'عنوان درس',
            'lessons.*.video_url' => 'لینک ویدیوی درس', 'lessons.*.file' => 'فایل ویدیوی درس',
        ];
    }

    protected function passwordPolicyRegex(): string
    {
        return '/^(?=.*[A-Za-z])(?=.*\\d)[A-Za-z\\d]{6,120}$/';
    }

    protected function passwordPolicyRules(bool $confirmed = true): array
    {
        $rules = [
            'required',
            'string',
            'min:6',
            'max:120',
            'regex:'.$this->passwordPolicyRegex(),
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }

    protected function parseDateTimeOrFail(string $field, mixed $value): ?Carbon
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        $raw = strtr($raw, [
            '۰' => '0',
            '۱' => '1',
            '۲' => '2',
            '۳' => '3',
            '۴' => '4',
            '۵' => '5',
            '۶' => '6',
            '۷' => '7',
            '۸' => '8',
            '۹' => '9',
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',
        ]);

        try {
            if (preg_match(
                '/^(?<y>\\d{4})[\\/\\-](?<m>\\d{1,2})[\\/\\-](?<d>\\d{1,2})(?:\\s+(?<hh>\\d{1,2}):(?<ii>\\d{1,2})(?::(?<ss>\\d{1,2}))?)?$/',
                $raw,
                $matches
            ) === 1) {
                $year = (int) $matches['y'];
                if ($year >= 1300 && $year <= 1500) {
                    $month = (int) $matches['m'];
                    $day = (int) $matches['d'];

                    $hour = isset($matches['hh']) && $matches['hh'] !== '' ? (int) $matches['hh'] : 0;
                    $minute = isset($matches['ii']) && $matches['ii'] !== '' ? (int) $matches['ii'] : 0;
                    $second = isset($matches['ss']) && $matches['ss'] !== '' ? (int) $matches['ss'] : 0;

                    if (! CalendarUtils::isValidateJalaliDate($year, $month, $day)) {
                        throw ValidationException::withMessages([
                            $field => ['فرمت تاریخ نامعتبر است.'],
                        ]);
                    }

                    $timestamp = sprintf('%04d/%02d/%02d', $year, $month, $day);
                    $format = 'Y/m/d';

                    if (isset($matches['hh']) && $matches['hh'] !== '') {
                        $timestamp .= sprintf(' %02d:%02d', $hour, $minute);
                        $format .= ' H:i';

                        if (isset($matches['ss']) && $matches['ss'] !== '') {
                            $timestamp .= sprintf(':%02d', $second);
                            $format .= ':s';
                        }
                    }

                    $carbon = CalendarUtils::createCarbonFromFormat($format, $timestamp, config('app.timezone'));

                    return Carbon::instance($carbon);
                }
            }

            return Carbon::parse($raw, config('app.timezone'));
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $field => ['فرمت تاریخ نامعتبر است.'],
            ]);
        }
    }

    protected function settingString(string $key, string $default = ''): string
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $setting = Setting::query()->where('key', $key)->first();
        if (! $setting) {
            return $default;
        }

        $value = $setting->value;
        if ($value === null) {
            return $default;
        }

        if (is_string($value)) {
            $normalized = trim($value);

            return $normalized !== '' ? $normalized : $default;
        }

        if (is_numeric($value)) {
            return (string) $value;
        }

        return $default;
    }

    protected function commerceCurrency(): string
    {
        return Currency::current();
    }

    protected function commerceTaxPercent(): int
    {
        $raw = $this->settingString('commerce.tax_percent', '0');
        if (! is_numeric($raw)) {
            return 0;
        }

        return min(100, max(0, (int) $raw));
    }
}
