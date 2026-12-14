<?php

declare(strict_types=1);

namespace Yiisoft\Validator\Helper;

use InvalidArgumentException;
use ReflectionException;
use Yiisoft\Validator\DataSetInterface;
use Yiisoft\Validator\RuleInterface;
use Yiisoft\Validator\RulesProvider\AttributesRulesProvider;
use Yiisoft\Validator\RulesProviderInterface;
use Yiisoft\Validator\SkipOnEmptyInterface;
use Yiisoft\Validator\Validator;
use Yiisoft\Validator\ValidatorInterface;

use function is_callable;
use function is_int;
use function is_string;
use function is_object;
use function sprintf;

/**
 * A helper class used to normalize different types of data to the iterable with rule instances ({@see RuleInterface}).
 * Can be applied to the rules grouped by properties with adding some default settings if needed.
 *
 * Note that when using {@see Validator}, normalization is performed automatically.
 *
 * @phpstan-import-type RawRules from ValidatorInterface
 * @phpstan-import-type RawRulesMap from ValidatorInterface
 *
 * @phpstan-type NormalizedRulesList = iterable<int, RuleInterface>
 * @phpstan-type NormalizedRulesMap = array<int|string, NormalizedRulesList>
 * @phpstan-import-type SkipOnEmptyCallable from SkipOnEmptyInterface
 */
final class RulesNormalizer
{
    /**
     * Normalizes different types of data to the iterable with rule instances ({@see RuleInterface}) maintaining the
     * grouping by properties and applying some default settings if needed.
     *
     * Based on rules source and additionally provided data this is what is done initially:
     *
     * - If rules' source is already an iterable, it will be left as is.
     * - If rules' source is not set (`null`) and validated data provided its own rules, they will be used instead.
     * - If rules' source is an object providing rules via separate method, they will be fetched and used.
     * - A single rule instance ({@see RuleInterface}) or a callable will be wrapped with array resulting in list with 1
     * item.
     * - If rules' source is a name of class providing rules via PHP attributes, they will be fetched and used.
     *
     * And then for every individual rule within a set by property:
     *
     * - A callable is wrapped with {@see Callback} rule.
     * - For any other type verifies that it's a valid rule instance.
     * - If default "skip on empty" condition is set, applies it if possible.
     *
     * For properties there is an additional internal validation for being integer / string.
     *
     * @param RawRules|null $rules Rules source. The following types are supported:
     *
     * - Iterable (can contain single rule instances and callables for individual property).
     * - `null`
     * - Object providing rules via separate method.
     * - Single rule instance / callable.
     * - Name of a class providing rules via PHP attributes.
     * @param mixed|null $data Validated data,
     * @param SkipOnEmptyCallable|null $defaultSkipOnEmptyCondition A default "skip on empty" condition
     * ({@see SkipOnEmptyInterface}), already normalized. Used to optimize setting the same value in all the rules.
     * Defaults to `null` meaning that it's not used.
     *
     * @throws InvalidArgumentException When property is neither an integer nor a string.
     * @throws ReflectionException When parsing rules from PHP attributes failed.
     *
     * @return NormalizedRulesMap Rules normalized as a whole and individually, ready to use for validation.
     */
    public static function normalize(
        callable|iterable|object|string|null $rules = null,
        mixed $data = null,
        ?callable $defaultSkipOnEmptyCondition = null,
    ): array {
        $rules = self::prepareRulesIterable($rules, $data);

        $normalizedRules = [];

        foreach ($rules as $property => $propertyRules) {
            if (!is_int($property) && !is_string($property)) {
                throw new InvalidArgumentException(
                    sprintf(
                        'A property can only have an integer or a string type. %s given.',
                        get_debug_type($property),
                    ),
                );
            }

            $normalizedRules[$property] = new RulesNormalizerIterator(
                is_iterable($propertyRules) ? $propertyRules : [$propertyRules],
                $defaultSkipOnEmptyCondition,
            );
        }

        return $normalizedRules;
    }

    /**
     * Normalizes a set of rules using {@see RulesNormalizerIterator}. This is done for every individual rule:
     *
     * - Wrapping a callable with {@see Callback} rule.
     * - Verifying that it's a valid rule instance.
     *
     * @param callable|iterable<int, callable|RuleInterface>|RuleInterface $rules A set of rules or a single rule for
     * normalization.
     *
     * @throws InvalidArgumentException When at least one of the rules is neither a callable nor a {@see RuleInterface}
     * implementation.
     *
     * @return NormalizedRulesList An iterable with every rule checked and normalized.
     */
    public static function normalizeList(iterable|callable|RuleInterface $rules): iterable
    {
        return new RulesNormalizerIterator(
            is_iterable($rules) ? $rules : [$rules],
        );
    }

    /**
     * Prepares rules' iterable based on provided rules' source and validated data:
     *
     * - If rules' source is already an iterable, it will be left as is.
     * - If rules' source is not set (`null`) and validated data provided its own rules, they will be used instead.
     * - If rules' source is an object providing rules via separate method, they will be fetched and used.
     * - A single rule instance ({@see RuleInterface}) or a callable will be wrapped with array resulting in list with 1
     * item.
     * - If rules' source is a name of class providing rules via PHP attributes, they will be fetched and used.
     *
     * Note that it only normalizes the type containing rules and not the rules themselves.
     *
     * @param RawRules|null $rules Rules source. The following types are supported:
     *
     * - Iterable.
     * - `null`
     * - Object providing rules via separate method.
     * - Single rule instance / callable.
     * - Name of a class providing rules via PHP attributes.
     * @param mixed $data Validated data.
     *
     * @throws ReflectionException When parsing rules from PHP attributes failed.
     *
     * @return RawRulesMap An iterable with rules for further individual rules' normalization.
     */
    private static function prepareRulesIterable(
        callable|iterable|object|string|null $rules,
        mixed $data,
    ): iterable {
        if (is_iterable($rules) && !is_callable($rules)) {
            /**
             * According to `$rules` documentation any iterable is a rules' map. Callables are excluded here as they are
             * handled separately below.
             *
             * @var RawRulesMap $rules
             */
            return $rules;
        }

        if ($rules === null) {
            if ($data instanceof RulesProviderInterface) {
                return $data->getRules();
            }
            if ($data instanceof DataSetInterface) {
                return [];
            }
            return is_object($data)
                ? (new AttributesRulesProvider($data))->getRules()
                : [];
        }

        if ($rules instanceof RulesProviderInterface) {
            return $rules->getRules();
        }

        if ($rules instanceof RuleInterface || is_callable($rules)) {
            return [$rules];
        }

        return (new AttributesRulesProvider($rules))->getRules();
    }
}
