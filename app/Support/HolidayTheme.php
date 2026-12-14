<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class HolidayTheme
{
    /**
     * @return array{key: string, greeting: string}|null
     */
    public static function forSite(bool $holidayLogosEnabled, bool $winterDecorEnabled): ?array
    {
        if (! $holidayLogosEnabled) {
            return null;
        }

        return self::current() ?? ($winterDecorEnabled
            ? self::theme('first-day-winter', 'Полтавський обласний молодіжний центр — зимове оформлення')
            : null);
    }

    /**
     * @return array{key: string, greeting: string}|null
     */
    public static function preview(string $key): ?array
    {
        return match ($key) {
            'new-year' => self::theme('new-year', 'Полтавський обласний молодіжний центр вітає вас з Новим роком!'),
            'christmas' => self::theme('christmas', 'Полтавський обласний молодіжний центр вітає вас з Різдвом Христовим!'),
            'easter' => self::theme('easter', 'Полтавський обласний молодіжний центр вітає вас зі світлим святом Великодня!'),
            'vyshyvanka' => self::theme('vyshyvanka', 'Полтавський обласний молодіжний центр вітає вас із Днем вишиванки!'),
            'independence' => self::theme('independence', 'Полтавський обласний молодіжний центр вітає вас із Днем Державного Прапора та Днем Незалежності України!'),
            'youth' => self::theme('youth', 'Полтавський обласний молодіжний центр вітає вас із Днем молоді!'),
            'st-nicholas' => self::theme('st-nicholas', 'Полтавський обласний молодіжний центр вітає вас із Днем Святого Миколая!'),
            'valentines' => self::theme('valentines', 'Полтавський обласний молодіжний центр вітає вас із Днем святого Валентина!'),
            'first-day-spring' => self::theme('first-day-spring', 'Полтавський обласний молодіжний центр вітає вас із першим днем весни!'),
            'first-day-summer' => self::theme('first-day-summer', 'Полтавський обласний молодіжний центр вітає вас із першим днем літа!'),
            'first-day-autumn' => self::theme('first-day-autumn', 'Полтавський обласний молодіжний центр вітає вас із першим днем осені!'),
            'first-day-winter' => self::theme('first-day-winter', 'Полтавський обласний молодіжний центр вітає вас із першим днем зими!'),
            default => null,
        };
    }

    /**
     * @return array{key: string, greeting: string}|null
     */
    public static function current(?CarbonInterface $moment = null): ?array
    {
        $timezone = config('app.timezone', 'Europe/Kyiv');
        $date = $moment
            ? CarbonImmutable::instance($moment)->setTimezone($timezone)->startOfDay()
            : CarbonImmutable::now($timezone)->startOfDay();

        $monthDay = $date->format('m-d');

        if ($monthDay >= '12-28' || $monthDay <= '01-02') {
            return self::preview('new-year');
        }

        if ($monthDay >= '12-23' && $monthDay <= '12-27') {
            return self::preview('christmas');
        }

        $fixedTheme = match ($monthDay) {
            '02-14' => 'valentines',
            '03-01' => 'first-day-spring',
            '06-01' => 'first-day-summer',
            '09-01' => 'first-day-autumn',
            '12-01' => 'first-day-winter',
            '12-06' => 'st-nicholas',
            default => null,
        };

        if ($fixedTheme) {
            return self::preview($fixedTheme);
        }

        $easter = self::orthodoxEaster($date->year);
        if ($date->betweenIncluded($easter->subDay(), $easter->addDay())) {
            return self::preview('easter');
        }

        if ($date->isSameDay(self::vyshyvankaDay($date->year))) {
            return self::preview('vyshyvanka');
        }

        if ($monthDay >= '08-23' && $monthDay <= '08-24') {
            return self::preview('independence');
        }

        if ($monthDay >= '08-11' && $monthDay <= '08-12') {
            return self::preview('youth');
        }

        return null;
    }

    private static function theme(string $key, string $greeting): array
    {
        return compact('key', 'greeting');
    }

    private static function vyshyvankaDay(int $year): CarbonImmutable
    {
        $date = CarbonImmutable::create($year, 5, 1, 0, 0, 0, config('app.timezone'));
        $firstThursday = $date->dayOfWeek === CarbonInterface::THURSDAY
            ? $date
            : $date->next(CarbonInterface::THURSDAY);

        return $firstThursday->addWeeks(2);
    }

    private static function orthodoxEaster(int $year): CarbonImmutable
    {
        $a = $year % 4;
        $b = $year % 7;
        $c = $year % 19;
        $d = (19 * $c + 15) % 30;
        $e = (2 * $a + 4 * $b - $d + 34) % 7;
        $month = intdiv($d + $e + 114, 31);
        $day = (($d + $e + 114) % 31) + 1;

        // Julian calendar differs from Gregorian by 13 days in 1900–2099.
        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, config('app.timezone'))
            ->addDays(13);
    }
}
