<?php

declare(strict_types=1);

namespace Yiisoft\Validator\Tests\Support\Data;

use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\RulesProviderInterface;

final class ObjectWithSinglePropertyRule implements RulesProviderInterface
{
    #[Required]
    public string $name = '';

    public function getRules(): iterable
    {
        return [
            'name' => new Required(),
        ];
    }
}
