<?php

declare(strict_types=1);

namespace DocbookCS\Tests\Unit\Fix;

use DocbookCS\Fix\Fix;
use DocbookCS\Fix\FixApplier;
use DocbookCS\Fix\FixPlan;
use DocbookCS\Fix\Fixer\MethodNameFixer;
use DocbookCS\Fix\FixResult;
use DocbookCS\Runner\EntityExpansionMarker;
use DocbookCS\Sniff\MethodNameSniff;
use DocbookCS\Source\File;
use DocbookCS\Source\Line;
use DocbookCS\Violation\SourceRange;
use DocbookCS\Violation\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[
    CoversClass(MethodNameFixer::class),
    CoversClass(MethodNameSniff::class),
    CoversClass(Fix::class),
    CoversClass(FixApplier::class),
    CoversClass(FixResult::class),
    CoversClass(Violation::class),
    //
    UsesClass(EntityExpansionMarker::class),
    UsesClass(File::class),
    UsesClass(FixPlan::class),
    UsesClass(Line::class),
    UsesClass(SourceRange::class),
]
final class MethodNameFixerTest extends TestCase
{
    #[Test]
    public function itReplacesFunctionTagsOfMethodsOnly(): void
    {
        $content = '<root><function>strlen</function><function>Foo\Bar::baz</function></root>';
        $document = new \DOMDocument();
        $document->loadXML($content);
        $source = new File('file.xml', $content);

        $violations = new MethodNameSniff()->process($document, $source);

        self::assertCount(1, $violations);

        $fix = new MethodNameFixer()->process($violations[0]);
        $result = new FixApplier()->apply($source, [$fix]);

        self::assertSame(
            '<root><function>strlen</function><methodname>Foo\Bar::baz</methodname></root>',
            $result->file->content,
        );
        self::assertSame(1, $result->applied);
    }

    #[Test]
    public function itPreservesAttributes(): void
    {
        $content = '<root><function linkend="x">Foo::bar</function></root>';
        $document = new \DOMDocument();
        $document->loadXML($content);
        $source = new File('file.xml', $content);

        $violations = new MethodNameSniff()->process($document, $source);
        $fix = new MethodNameFixer()->process($violations[0]);
        $result = new FixApplier()->apply($source, [$fix]);

        self::assertSame('<root><methodname linkend="x">Foo::bar</methodname></root>', $result->file->content);
    }
}
