<?php

declare(strict_types=1);

namespace Yiisoft\Validator;

/**
 * Provides data validation rules.
 *
 * @phpstan-import-type RawRulesMap from ValidatorInterface
 */
interface RulesProviderInterface
{
    /**
     * @return RawRulesMap A set of validation rules.
     */
    public function getRules(): iterable;
}
