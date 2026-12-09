<?php

declare(strict_types=1);

namespace Yiisoft\Validator\EmptyCondition;

use function is_string;
use function preg_replace;
use function trim;

/**
 * Empty condition is a callable returning `true` if a value must be considered empty.
 *
 * With `WhenEmpty`, a value is considered empty only when it is either:
 *
 * - Not passed at all.
 * - `null`.
 * - An empty string (not trimmed by default).
 * - An empty iterable.
 *
 * With regard to validation process, a corresponding rule is skipped only if this condition is met and `WhenEmpty` is
 * set:
 *
 * - At a rule level via `$skipOnEmpty` property, but only for rules implementing {@see SkipOnEmptyTrait} / including
 * {@see SkipOnEmptyTrait}.
 * - At validator level ({@see Validator::$defaultSkipOnEmptyCondition}).
 *
 * A shortcut for `new WhenEmpty()` is `true` (string is not trimmed). If you want a string to be trimmed before
 * checking, use `new WhenEmpty(trimString: false)`.
 */
final class WhenEmpty
{
    /**
     * Characters stripped by `mb_trim()` by default.
     */
    private const MULTIBYTE_WHITESPACE = '\x00\t\n\x0B\f\r \x{85}\x{A0}\x{1680}\x{180E}\x{2000}-\x{200A}\x{2028}'
        . '\x{2029}\x{202F}\x{205F}\x{3000}';

    public function __construct(
        /*
         * @var bool Whether to trim string (both from the start and from the end) before checking. Defaults to `false`
         * meaning no trimming is done.
         */
        private readonly bool $trimString = false,
        /*
         * @var bool Whether to use multibyte-aware trimming when `$trimString` is enabled. In this mode, Unicode
         * whitespace characters, such as `U+00A0` (no-break space) or `U+3000` (ideographic space), are stripped as
         * well. The set of characters is the same as the default one of `mb_trim()`. Defaults to `false`.
         */
        private readonly bool $multibyte = false,
    ) {}

    /**
     * @param mixed $value The validated value.
     * @param bool $isPropertyMissing A flag defining whether the property is missing (not used / not passed at all).
     *
     * @return bool Whether the validated value is considered empty.
     */
    public function __invoke(mixed $value, bool $isPropertyMissing = false): bool
    {
        if ($isPropertyMissing || $value === null) {
            return true;
        }

        if (is_string($value)) {
            if ($this->trimString) {
                $value = $this->multibyte ? $this->multibyteTrim($value) : trim($value);
            }

            return $value === '';
        }

        if (is_iterable($value)) {
            foreach ($value as $_item) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * Polyfill-free equivalent of `mb_trim($value)` for UTF-8, as `mb_trim()` is available since PHP 8.4 only.
     * An invalid UTF-8 string is trimmed with {@see trim()}.
     */
    private function multibyteTrim(string $value): string
    {
        $characters = self::MULTIBYTE_WHITESPACE;

        return preg_replace("/^[$characters]+|[$characters]+$/uD", '', $value) ?? trim($value);
    }
}
