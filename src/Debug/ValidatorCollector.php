<?php

declare(strict_types=1);

namespace Yiisoft\Validator\Debug;

use Traversable;
use Yiisoft\Validator\Error;
use Yiisoft\Validator\Result;
use Yiisoft\Yii\Debug\Collector\CollectorTrait;
use Yiisoft\Yii\Debug\Collector\SummaryCollectorInterface;

use function count;

final class ValidatorCollector implements SummaryCollectorInterface
{
    use CollectorTrait;

    /**
     * @var list<array{value: mixed, rules: mixed, result: bool, errors: list<Error>}> Collected validations.
     */
    private array $validations = [];

    /**
     * @return list<array{value: mixed, rules: mixed, result: bool, errors: list<Error>}> Collected validations.
     */
    public function getCollected(): array
    {
        return $this->validations;
    }

    /**
     * @param callable|iterable<mixed>|object|string|null $rules Rules to collect for debugging.
     */
    public function collect(mixed $value, Result $result, callable|iterable|object|string|null $rules = null): void
    {
        if (!$this->isActive()) {
            return;
        }

        if ($rules instanceof Traversable) {
            $rules = iterator_to_array($rules);
        }


        $this->validations[] = [
            'value' => $value,
            'rules' => $rules,
            'result' => $result->isValid(),
            'errors' => $result->getErrors(),
        ];
    }

    /**
     * @return array{}|array{total: int, valid: int, invalid: int} A summary of collected validations. Empty when the
     * collector is not active.
     */
    public function getSummary(): array
    {
        if (!$this->isActive()) {
            return [];
        }

        $count = count($this->validations);
        $countValid = count(array_filter($this->validations, fn(array $data): bool => (bool) $data['result']));
        $countInvalid = $count - $countValid;

        return [
            'total' => $count,
            'valid' => $countValid,
            'invalid' => $countInvalid,
        ];
    }

    private function reset(): void
    {
        $this->validations = [];
    }
}
