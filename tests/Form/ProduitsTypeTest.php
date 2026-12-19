<?php

namespace App\Tests\Form;

use App\Form\ProduitsType;
use App\Service\ProductImageProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

final class ProduitsTypeTest extends TestCase
{
    public function testImageIsOptionalOnEditButStillValidated(): void
    {
        $options = $this->buildImageFieldOptions(true);

        self::assertFalse($options['required']);
        self::assertCount(1, $options['constraints']);
        self::assertInstanceOf(File::class, $options['constraints'][0]);
        self::assertSame(['create', 'update'], $options['constraints'][0]->groups);
        self::assertSame(ProductImageProcessor::SUPPORTED_MIME_TYPES, $options['constraints'][0]->mimeTypes);
        self::assertSame(2000000, $options['constraints'][0]->maxSize);
    }

    public function testImageIsRequiredOnlyOnCreation(): void
    {
        $options = $this->buildImageFieldOptions(false);

        self::assertTrue($options['required']);
        self::assertCount(2, $options['constraints']);
        self::assertInstanceOf(NotBlank::class, $options['constraints'][0]);
        self::assertSame(['create'], $options['constraints'][0]->groups);
        self::assertInstanceOf(File::class, $options['constraints'][1]);
        self::assertSame(['create', 'update'], $options['constraints'][1]->groups);
    }

    private function buildImageFieldOptions(bool $isEdit): array
    {
        $fields = [];
        $builder = $this->createMock(FormBuilderInterface::class);
        $builder->method('add')->willReturnCallback(
            static function ($name, $type = null, array $options = []) use (&$fields, $builder): FormBuilderInterface {
                $fields[$name] = $options;

                return $builder;
            },
        );

        (new ProduitsType())->buildForm($builder, ['is_edit' => $isEdit]);

        return $fields['imageFile'];
    }
}
