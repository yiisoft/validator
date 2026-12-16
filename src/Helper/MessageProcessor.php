<?php

declare(strict_types=1);

namespace Yiisoft\Validator\Helper;

use UConverter;
use Yiisoft\Translator\MessageFormatterInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Error;

use function extension_loaded;
use function is_string;
use function mb_check_encoding;
use function mb_convert_encoding;

/**
 * @internal
 */
final class MessageProcessor
{
    /**
     * @param TranslatorInterface $translator A translator instance used for translations of error messages.
     * @param string $translationCategory A translation category.
     * @param MessageFormatterInterface $messageFormatter A message formatter instance used for formats of error
     * messages.
     * @param string $messageFormatterLocale Locale to use when error message requires format only.
     */
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly string $translationCategory,
        private readonly MessageFormatterInterface $messageFormatter,
        private readonly string $messageFormatterLocale,
    ) {}

    public function process(Error $error): string
    {
        $parameters = $this->sanitizeParameters($error->getParameters());

        return match ($error->getMessageProcessing()) {
            Error::MESSAGE_TRANSLATE => $this->translator->translate(
                $error->getMessage(),
                $parameters,
                $this->translationCategory,
            ),
            Error::MESSAGE_FORMAT => $this->messageFormatter->format(
                $error->getMessage(),
                $parameters,
                $this->messageFormatterLocale,
            ),
            default => $error->getMessage(),
        };
    }

    /**
     * Sanitizes invalid UTF-8 sequences in string parameters to make them safe for message formatters such as ICU,
     * which fail on malformed input.
     *
     * @param array $parameters Raw error message parameters.
     *
     * @psalm-param array<string, scalar|null> $parameters
     *
     * @return array Sanitized error message parameters.
     *
     * @psalm-return array<string, scalar|null>
     */
    private function sanitizeParameters(array $parameters): array
    {
        foreach ($parameters as $name => $value) {
            if (!is_string($value) || mb_check_encoding($value, 'UTF-8')) {
                continue;
            }

            $sanitized = extension_loaded('intl')
                ? UConverter::transcode($value, 'UTF-8', 'UTF-8')
                : null;
            $parameters[$name] = is_string($sanitized)
                ? $sanitized
                : mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }

        return $parameters;
    }
}
