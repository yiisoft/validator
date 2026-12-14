<?php

declare(strict_types=1);

namespace Yiisoft\Validator;

/**
 * An extended version of {@see RuleInterface} which allows exporting a rule options and name customization. It's useful
 * for passing to frontend for further identification and implementing client-side validation. If you don't need that
 * (for example for REST API), use {@see RuleInterface} instead.
 */
interface DumpedRuleInterface extends RuleInterface
{
    /**
     * Returns the name of a rule used during conversion to array. It's used for identification on the frontend with
     * further implementing of client-side validation.
     *
     * @return string A rule name.
     */
    public function getName(): string;

    /**
     * Gets a rule options as associative array. It's used for identification on the frontend with further implementing
     * of client-side validation. Usually it's just a mapping between rule property names and values.
     *
     * For a example, for this rule:
     *
     * ```php
     * new SomeRule(property1: 'value1', property2: 'value2');
     * ```
     *
     * the options will be:
     *
     * ```php
     * [
     *     'property1' => $this->>property1,
     *     'property2' => $this->>property2,
     *     // ...
     * ];
     * ```
     *
     * For messages the value is a nested array with the following structure (below is a result of the method call):
     *
     * ```php
     * 'message' => [ // Array is used with no parameters either.
     *     'template => 'A message without parameters.',
     *     'parameters' => [], // Explicitly specified even for empty parameters.
     * ],
     * 'anotherMessage' => [
     *     'template' => 'A message with {parameter}.', // Handler dependent parameters
     *     'parameters' => ['property4' => $this->property4], // Property dependent parameters
     * ],
     * 'doNotUseThisMessage' => 'Do not use this message.' // This is wrong. Use example above for consistent structure.
     * ```
     *
     * Note that the values that can't be serialized to frontend such as callable must be excluded because they will be
     * useless on frontend. No exceptions are thrown in such cases.
     *
     * @return array<int|string, mixed> A rule options.
     */
    public function getOptions(): array;
}
