<?php

declare(strict_types=1);

namespace Yiisoft\Validator\Rule;

use Yiisoft\Arrays\ArrayHelper;
use Yiisoft\Validator\EmptyCondition\WhenEmpty;
use Yiisoft\Validator\Exception\UnexpectedRuleException;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Rule\Trait\TranslatedPropertiesHandlerTrait;
use Yiisoft\Validator\RuleHandlerInterface;
use Yiisoft\Validator\RuleHandlerResolver\SimpleRuleHandlerContainer;
use Yiisoft\Validator\RuleInterface;
use Yiisoft\Validator\ValidationContext;

use function is_array;
use function is_object;

/**
 * Validates that a minimum number of specified properties are filled.
 *
 * @see FilledAtLeast
 *
 * @psalm-import-type EmptyConditionType from FilledAtLeast
 */
final class FilledAtLeastHandler implements RuleHandlerInterface
{
    use TranslatedPropertiesHandlerTrait;

    /**
     * @var callable An empty condition (either a callable or class implementing `__invoke()` method) used to
     * determine emptiness of the values of the properties. The signature must be like the following:
     *
     * ```php
     * function (mixed $value, bool $isPropertyMissing): bool
     * ```
     *
     * `$isPropertyMissing` is a flag defining whether the property is missing (not used / not passed at all).
     *
     * Used as a default when {@see FilledAtLeast::$emptyCondition} is not set. A customized handler can be added to
     * {@see SimpleRuleHandlerContainer::$instances} to be applied to all rules of this type without explicitly
     * specifying empty condition for each one of them.
     *
     * @psalm-var EmptyConditionType
     */
    private $defaultEmptyCondition;

    /**
     * @param callable|null $defaultEmptyCondition A default empty condition used to determine emptiness of the values
     * of the properties.
     *
     * @psalm-param EmptyConditionType|null $defaultEmptyCondition
     */
    public function __construct(
        ?callable $defaultEmptyCondition = null,
    ) {
        $this->defaultEmptyCondition = $defaultEmptyCondition ?? new WhenEmpty();
    }

    public function validate(mixed $value, RuleInterface $rule, ValidationContext $context): Result
    {
        if (!$rule instanceof FilledAtLeast) {
            throw new UnexpectedRuleException(FilledAtLeast::class, $rule);
        }

        /** @var mixed $value */
        $value = $context->getParameter(ValidationContext::PARAMETER_VALUE_AS_ARRAY) ?? $value;

        $result = new Result();

        if (!is_array($value) && !is_object($value)) {
            return $result->addError($rule->getIncorrectInputMessage(), [
                'property' => $context->getTranslatedProperty(),
                'Property' => $context->getCapitalizedTranslatedProperty(),
                'type' => get_debug_type($value),
            ]);
        }

        $emptyCondition = $rule->getEmptyCondition() ?? $this->defaultEmptyCondition;

        $filledCount = 0;
        foreach ($rule->getProperties() as $property) {
            if (!$emptyCondition(ArrayHelper::getValue($value, $property), $context->isPropertyMissing())) {
                $filledCount++;
            }
        }

        if ($filledCount < $rule->getMin()) {
            $result->addError($rule->getMessage(), [
                'property' => $context->getTranslatedProperty(),
                'Property' => $context->getCapitalizedTranslatedProperty(),
                'properties' => $this->getFormattedPropertiesString($rule->getProperties(), $context),
                'Properties' => $this->getCapitalizedPropertiesString($rule->getProperties(), $context),
                'min' => $rule->getMin(),
            ]);
        }

        return $result;
    }
}
