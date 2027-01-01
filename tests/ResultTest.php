<?php

declare(strict_types=1);

namespace Yiisoft\Validator\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiisoft\Validator\Error;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Rule\Callback;
use Yiisoft\Validator\Rule\Nested;
use Yiisoft\Validator\Tests\Support\StringableObject;
use Yiisoft\Validator\Validator;

class ResultTest extends TestCase
{
    public function testDefaults(): void
    {
        $result = new Result();
        $this->assertTrue($result->isValid());
        $this->assertEmpty($result->getErrorMessages());
    }

    public function testAddError(): void
    {
        $result = new Result();
        $this->assertTrue($result->isValid());

        $result
            ->addError('Error 1')
            ->addError(new StringableObject('Error 2'))
            ->addErrorWithFormatOnly('Error 3')
            ->addErrorWithFormatOnly(new StringableObject('Error 4'))
            ->addErrorWithoutPostProcessing('Error 5')
            ->addErrorWithoutPostProcessing(new StringableObject('Error 6'));

        $this->assertFalse($result->isValid());
        $this->assertEquals(
            [
                new Error('Error 1', messageProcessing: Error::MESSAGE_TRANSLATE),
                new Error('Error 2', messageProcessing: Error::MESSAGE_TRANSLATE),
                new Error('Error 3', messageProcessing: Error::MESSAGE_FORMAT),
                new Error('Error 4', messageProcessing: Error::MESSAGE_FORMAT),
                new Error('Error 5', messageProcessing: Error::MESSAGE_NONE),
                new Error('Error 6', messageProcessing: Error::MESSAGE_NONE),
            ],
            $result->getErrors(),
        );
    }

    public function testAddErrorSame(): void
    {
        $result = new Result();
        $result
            ->addError('Error 1')
            ->addError('Error 1');

        $this->assertEquals([new Error('Error 1'), new Error('Error 1')], $result->getErrors());
    }

    public function testGetErrors(): void
    {
        $this->assertEquals(
            [new Error('error1'), new Error('error2', [], ['path', 2])],
            $this->createErrorResult()->getErrors(),
        );
    }

    public function testGetErrorMessages(): void
    {
        $this->assertSame(['error1', 'error2'], $this->createErrorResult()->getErrorMessages());
    }

    public function testGetErrorMessagesIndexedByPath(): void
    {
        $this->assertEquals(
            [
                'attribute2' => ['error2.1', 'error2.2'],
                'attribute2.nested' => ['error2.3', 'error2.4'],
                '' => ['error3.1', 'error3.2'],
                'attribute4.subattribute4\.1.subattribute4*2' => ['error4.1'],
                'attribute4.subattribute4\.3.subattribute4*4' => ['error4.2'],
            ],
            $this->createAttributeErrorResult()->getErrorMessagesIndexedByPath(),
        );
    }

    public function testGetFirstErrorMessagesIndexedByPath(): void
    {
        $this->assertSame(
            [
                'attribute2' => 'error2.1',
                'attribute2.nested' => 'error2.3',
                '' => 'error3.1',
                'attribute4.subattribute4\.1.subattribute4*2' => 'error4.1',
                'attribute4.subattribute4\.3.subattribute4*4' => 'error4.2',
            ],
            $this->createAttributeErrorResult()->getFirstErrorMessagesIndexedByPath(),
        );
    }

    public function testIsAttributeValid(): void
    {
        $result = $this->createAttributeErrorResult();

        $this->assertTrue($result->isPropertyValid('attribute1'));
        $this->assertFalse($result->isPropertyValid('attribute2'));
        $this->assertFalse($result->isPropertyValid('attribute4'));
    }

    public function testGetErrorMessagesIndexedByAttribute(): void
    {
        $this->assertEquals(
            [
                'attribute2' => ['error2.1', 'error2.2', 'error2.3', 'error2.4'],
                '' => ['error3.1', 'error3.2'],
                'attribute4' => ['error4.1', 'error4.2'],
            ],
            $this->createAttributeErrorResult()->getErrorMessagesIndexedByProperty(),
        );
    }

    public function testGetErrorMessagesIndexedByPropertyWithIncorrectType(): void
    {
        $result = (new Result())->addError('error1', [], [1]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Top level properties can only have string type.');
        $result->getErrorMessagesIndexedByProperty();
    }

    public function testGetFirstErrorMessagesIndexedByAttribute(): void
    {
        $this->assertSame(
            [
                'attribute2' => 'error2.1',
                '' => 'error3.1',
                'attribute4' => 'error4.1',
            ],
            $this->createAttributeErrorResult()->getFirstErrorMessagesIndexedByProperty(),
        );
    }

    public function testGetFirstErrorMessagesIndexedByPropertyWithIncorrectType(): void
    {
        $result = (new Result())->addError('error1', [], [1]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Top level properties can only have string type.');
        $result->getFirstErrorMessagesIndexedByProperty();
    }

    public function testGetAttributeErrors(): void
    {
        $result = $this->createAttributeErrorResult();

        $this->assertEquals([], $result->getPropertyErrors('attribute1'));
        $this->assertEquals(
            [
                new Error('error2.1', [], ['attribute2']),
                new Error('error2.2', [], ['attribute2']),
                new Error('error2.3', [], ['attribute2', 'nested']),
                new Error('error2.4', [], ['attribute2', 'nested']),
            ],
            $result->getPropertyErrors('attribute2'),
        );
        $this->assertEquals([new Error('error3.1'), new Error('error3.2')], $result->getPropertyErrors(''));
        $this->assertEquals(
            [
                new Error('error4.1', [], ['attribute4', 'subattribute4.1', 'subattribute4*2']),
                new Error('error4.2', [], ['attribute4', 'subattribute4.3', 'subattribute4*4']),
            ],
            $result->getPropertyErrors('attribute4'),
        );
    }

    public function testGetAttributeErrorMessages(): void
    {
        $result = $this->createAttributeErrorResult();

        $this->assertEquals([], $result->getPropertyErrorMessages('attribute1'));
        $this->assertEquals(
            ['error2.1', 'error2.2', 'error2.3', 'error2.4'],
            $result->getPropertyErrorMessages('attribute2'),
        );
        $this->assertEquals(['error3.1', 'error3.2'], $result->getPropertyErrorMessages(''));
        $this->assertEquals(['error4.1', 'error4.2'], $result->getPropertyErrorMessages('attribute4'));
    }

    public function testGetPropertyErrorMessagesByPath(): void
    {
        $result = (new Result())
            ->addError('e1', valuePath: ['age'])
            ->addError('e2', valuePath: ['person'])
            ->addError('e3', valuePath: ['person', 'first_name'])
            ->addError('e4', valuePath: ['person', 'first_name'])
            ->addError('e5', valuePath: ['person', 'last_name'])
            ->addError('e6');

        $this->assertSame(['e1', 'e2', 'e3', 'e4', 'e5', 'e6'], $result->getPropertyErrorMessagesByPath([]));
        $this->assertSame([], $result->getPropertyErrorMessagesByPath(['non-exists']));
        $this->assertSame(['e1'], $result->getPropertyErrorMessagesByPath(['age']));
        $this->assertSame(['e2', 'e3', 'e4', 'e5'], $result->getPropertyErrorMessagesByPath(['person']));
        $this->assertSame(['e3', 'e4'], $result->getPropertyErrorMessagesByPath(['person', 'first_name']));
    }

    public function testGetAttributeErrorMessagesIndexedByPath(): void
    {
        $result = $this->createAttributeErrorResult();

        $this->assertEquals([], $result->getPropertyErrorMessagesIndexedByPath('attribute1'));
        $this->assertEquals(
            ['' => ['error2.1', 'error2.2'], 'nested' => ['error2.3', 'error2.4']],
            $result->getPropertyErrorMessagesIndexedByPath('attribute2'),
        );
        $this->assertEquals(['' => ['error3.1', 'error3.2']], $result->getPropertyErrorMessagesIndexedByPath(''));
        $this->assertEquals([
            'subattribute4\.1.subattribute4*2' => ['error4.1'],
            'subattribute4\.3.subattribute4*4' => ['error4.2'],
        ], $result->getPropertyErrorMessagesIndexedByPath('attribute4'));
    }

    public function testGetCommonErrorMessages(): void
    {
        $this->assertEquals(['error3.1', 'error3.2'], $this->createAttributeErrorResult()->getCommonErrorMessages());
    }

    /**
     * @see https://github.com/yiisoft/validator/issues/610
     */
    public function testDataKeysWithDots(): void
    {
        $result = (new Validator())->validate(
            [
                'user.age' => 17,
                'meta' => [
                    'tag' => 'hi',
                ],
            ],
            [
                'user.age' => static fn(): Result => (new Result())->addError('Too young.'),
                'meta' => new Nested([
                    'tag' => new Callback(static fn(): Result => (new Result())->addError('Too short.')),
                ]),
            ],
        );

        $this->assertSame(
            [
                'user\.age' => ['Too young.'],
                'meta.tag' => ['Too short.'],
            ],
            $result->getErrorMessagesIndexedByPath(),
        );
    }

    public function testEscapeInGetErrorMessagesIndexedByPath(): void
    {
        $result = (new Result())->addError('e1', valuePath: ['user', 'meta.the-age']);

        $this->assertSame(
            [
                'user.meta.the\-age' => ['e1'],
            ],
            $result->getErrorMessagesIndexedByPath(escape: '-'),
        );
    }

    public function testEscapeInGetAttributeErrorMessagesIndexedByPath(): void
    {
        $result = (new Result())->addError('e1', valuePath: ['user', 'data', 'meta.the-age']);

        $this->assertSame(
            [
                'data.meta.the\-age' => ['e1'],
            ],
            $result->getPropertyErrorMessagesIndexedByPath('user', escape: '-'),
        );
    }

    public static function dataAdd(): array
    {
        return [
            'base' => [
                (new Result())
                    ->addError('error1', valuePath: ['attribute1'])
                    ->addError('error2', valuePath: ['attribute2']),
                [
                    (new Result())
                        ->addError('error3', valuePath: ['attribute3'])
                        ->addError('error4', valuePath: ['attribute4']),
                    (new Result())
                        ->addError('error5', valuePath: ['attribute5'])
                        ->addError('error6', valuePath: ['attribute6']),
                ],
                (new Result())
                    ->addError('error1', valuePath: ['attribute1'])
                    ->addError('error2', valuePath: ['attribute2'])
                    ->addError('error3', valuePath: ['attribute3'])
                    ->addError('error4', valuePath: ['attribute4'])
                    ->addError('error5', valuePath: ['attribute5'])
                    ->addError('error6', valuePath: ['attribute6']),
            ],
            'same errors in added results' => [
                (new Result())->addError('error1', valuePath: ['attribute1']),
                [
                    (new Result())->addError('error1', valuePath: ['attribute1']),
                ],
                (new Result())
                    ->addError('error1', valuePath: ['attribute1'])
                    ->addError('error1', valuePath: ['attribute1']),
            ],
        ];
    }

    #[DataProvider('dataAdd')]
    public function testAdd(Result $baseResult, array $addedResults, Result $expectedResult): void
    {
        $this->assertEquals($expectedResult, $baseResult->add(...$addedResults));
    }

    private function createErrorResult(): Result
    {
        $result = new Result();
        $result
            ->addError('error1')
            ->addError('error2', valuePath: ['path', 2]);

        return $result;
    }

    private function createAttributeErrorResult(): Result
    {
        $result = new Result();
        $result
            ->addError('error2.1', valuePath: ['attribute2'])
            ->addError('error2.2', valuePath: ['attribute2'])
            ->addError('error2.3', valuePath: ['attribute2', 'nested'])
            ->addError('error2.4', valuePath: ['attribute2', 'nested'])
            ->addError('error3.1')
            ->addError('error3.2')
            ->addError('error4.1', valuePath: ['attribute4', 'subattribute4.1', 'subattribute4*2'])
            ->addError('error4.2', valuePath: ['attribute4', 'subattribute4.3', 'subattribute4*4']);

        return $result;
    }
}
