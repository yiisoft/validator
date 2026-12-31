<?php

declare(strict_types=1);

namespace Yiisoft\Validator\Rule;

use Yiisoft\Validator\Exception\UnexpectedRuleException;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\RuleHandlerInterface;
use Yiisoft\Validator\RuleInterface;
use Yiisoft\Validator\ValidationContext;

use function is_string;
use function str_ends_with;
use function strlen;

/**
 * Validates that the value is a valid HTTP or HTTPS URL.
 *
 * @see Url
 */
final class UrlHandler implements RuleHandlerInterface
{
    public function validate(mixed $value, RuleInterface $rule, ValidationContext $context): Result
    {
        if (!$rule instanceof Url) {
            throw new UnexpectedRuleException(Url::class, $rule);
        }

        $result = new Result();
        if (!is_string($value)) {
            $result->addError($rule->getIncorrectInputMessage(), [
                'property' => $context->getTranslatedProperty(),
                'Property' => $context->getCapitalizedTranslatedProperty(),
                'type' => get_debug_type($value),
            ]);

            return $result;
        }

        /**
         * Make sure the length is limited to avoid DOS attacks.
         *
         * A trailing newline is rejected because `$` in the pattern also matches right before it (the pattern has no
         * `D` modifier, so it can be reused on the client side).
         */
        if (strlen($value) < 2000 && !str_ends_with($value, "\n")) {
            if ($rule->isIdnEnabled()) {
                $value = $this->convertIdn($value);
            }

            if (preg_match($rule->getPattern(), $value)) {
                return $result;
            }
        }

        $result->addError($rule->getMessage(), [
            'property' => $context->getTranslatedProperty(),
            'Property' => $context->getCapitalizedTranslatedProperty(),
            'value' => $value,
        ]);

        return $result;
    }

    /**
     * Encodes IDN domain name into its ASCII representation.
     *
     * @param string $idn IDN to convert.
     *
     * @return string Resulting ASCII string.
     *
     * @see idn_to_ascii()
     */
    private function idnToAscii(string $idn): string
    {
        if (empty($idn)) {
            return '';
        }

        $result = idn_to_ascii($idn);

        return $result === false ? '' : $result;
    }

    /**
     * Encodes either standalone IDN domain name or a domain name in a URL
     * into its ASCII representation.
     *
     * @param string $value IDN or URL to convert.
     *
     * @return string Resulting ASCII string.
     */
    private function convertIdn(string $value): string
    {
        if (!str_contains($value, '://')) {
            return $this->idnToAscii($value);
        }

        /**
         * @var string We use correct regular expression, so `preg_replace_callback()` never returns `null`.
         */
        return preg_replace_callback(
            '/:\/\/([^\/]+)/',
            fn($matches): string => '://' . $this->idnToAscii($matches[1]),
            $value,
        );
    }
}
