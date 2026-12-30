<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Review status; only Published is served, imported ones start there, and TranslatableInterface lets EasyAdmin translate it
enum ReviewStatus: string implements TranslatableInterface
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('label.review_status_' . $this->value, [], 'ui', $locale);
    }

    // Status badge, given as case name, value or case depending on the caller; unknown ones fall back to Pending, not a 500
    public static function badgeFor(mixed $value): string
    {
        if ($value instanceof self) {
            return $value->badge();
        }

        $name = \is_scalar($value) ? (string) $value : '';
        foreach (self::cases() as $case) {
            if ($case->value === $name || $case->name === $name) {
                return $case->badge();
            }
        }

        return self::Pending->badge();
    }

    // The bootstrap badge the moderation screen paints the status in - what is waiting has to be the one that catches the eye
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Published => 'success',
            self::Rejected => 'secondary',
        };
    }
}
