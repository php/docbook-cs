<?php

declare(strict_types=1);

namespace DocbookCS\Tests\Unit\Sniff;

use DocbookCS\Runner\EntityExpansionMarker;
use DocbookCS\Sniff\MethodNameSniff;
use DocbookCS\Source\File;
use DocbookCS\Source\Line;
use DocbookCS\Violation\SourceRange;
use DocbookCS\Violation\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[
    CoversClass(MethodNameSniff::class),
    CoversClass(Violation::class),
    //
    UsesClass(EntityExpansionMarker::class),
    UsesClass(File::class),
    UsesClass(Line::class),
    UsesClass(SourceRange::class),
]
final class MethodNameSniffTest extends TestCase
{
    /** @return list<Violation> */
    private function process(string $content): array
    {
        $doc = new \DOMDocument();
        $doc->loadXML($content);

        return new MethodNameSniff()->process($doc, new File('file.xml', $content));
    }

    #[Test]
    public function itReturnsEmptyWhenNoFunctionNodes(): void
    {
        self::assertSame([], $this->process('<root></root>'));
    }

    #[Test]
    #[DataProvider('provideNonMethods')]
    public function itDoesNotFlagPlainFunctions(string $text): void
    {
        self::assertSame([], $this->process('<root><function>' . $text . '</function></root>'));
    }

    /** @return iterable<string, array{string}> */
    public static function provideNonMethods(): iterable
    {
        yield 'plain function' => ['strlen'];
        yield 'namespaced function' => ['Foo\bar'];
        yield 'empty' => ['  '];
        yield 'with parentheses' => ['Foo::bar()'];
        yield 'static property' => ['Foo::$bar'];
    }

    #[Test]
    #[DataProvider('provideMethods')]
    public function itFlagsMethodReferences(string $text): void
    {
        $violations = $this->process('<root><function>' . $text . '</function></root>');

        self::assertCount(1, $violations);
        self::assertSame('function', $violations[0]->rangeOne()->content);
        self::assertSame('function', $violations[0]->rangeTwo()->content);
        self::assertStringContainsString($text, $violations[0]->message);
    }

    /** @return iterable<string, array{string}> */
    public static function provideMethods(): iterable
    {
        yield 'simple' => ['ReflectionParameter::getType'];
        yield 'namespaced' => ['Random\Randomizer::nextFloat'];
        yield 'leading backslash' => ['\Foo\Bar::baz'];
    }

    #[Test]
    public function itFlagsOnlyMethodsAmongSeveralFunctions(): void
    {
        $content = '<root><function>strlen</function><function>Foo::bar</function><function>count</function></root>';

        $violations = $this->process($content);

        self::assertCount(1, $violations);
        self::assertStringContainsString('Foo::bar', $violations[0]->message);
    }
}
