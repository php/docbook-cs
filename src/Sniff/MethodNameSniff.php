<?php

declare(strict_types=1);

namespace DocbookCS\Sniff;

use DocbookCS\Fix\Fixer\MethodNameFixer;
use DocbookCS\Source\File;

/**
 * Detects method references wrapped in <function> that should use
 * <methodname> instead.
 *
 * DocBook provides <methodname> specifically for "the name of a method."
 * When a <function> element's text content looks like Class::method,
 * this sniff flags it.
 */
final class MethodNameSniff extends AbstractSniff implements Fixable
{
    private const string ELEMENT_NAME = 'function';
    private const string REPORTING_MESSAGE = '"%s" is wrapped in <function> but should use <methodname>.';
    private const string FUNCTION_PATTERN = '/<function\b[^>]*>([^<]*)<\/function>/';

    public static function getCode(): string
    {
        return 'DocbookCS.MethodName';
    }

    public static function getFixerClassName(): string
    {
        return MethodNameFixer::class;
    }

    /**
     * @throws \InvalidArgumentException if a generated source range is inconsistent
     * @throws \LogicException
     * @throws \OutOfBoundsException if a matched tag offset lies outside the source
     */
    public function process(\DOMDocument $document, File $file): array
    {
        $violations = [];
        $sourceMatchIndex = 0;

        $functions = $document->getElementsByTagName('function');
        if ($functions->length === 0) {
            return [];
        }

        $sourceMatches = $this->sourceMatches($file);

        /** @var \DOMElement $node */
        foreach ($functions as $node) {
            if (!$this->isSourceBacked($node)) {
                continue;
            }

            $text = trim($node->textContent);
            $match = $sourceMatches[$sourceMatchIndex] ?? null;
            $sourceMatchIndex++;

            if (!self::looksLikeMethod($text)) {
                continue;
            }

            if ($match === null || $match['text'] !== $text) {
                throw new \LogicException('Could not map function violation to source content.');
            }

            $affectedRanges = $this->elementNameRanges(
                $file,
                $match['beginOffset'],
                $match['closingOffset'],
                self::ELEMENT_NAME,
            );

            $violations[] = $this->createViolation(
                $file->path,
                sprintf(self::REPORTING_MESSAGE, $text),
                $affectedRanges,
            );
        }

        return $violations;
    }

    public static function looksLikeMethod(string $text): bool
    {
        return preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*::[A-Za-z_][A-Za-z0-9_]*$/', $text) === 1;
    }

    /**
     * @return list<array{
     *     beginOffset: int,
     *     text: string,
     *     closingOffset: int
     * }>
     */
    private function sourceMatches(File $file): array
    {
        preg_match_all(
            self::FUNCTION_PATTERN,
            $file->contentWithNonElementMarkupMasked(),
            $matches,
            PREG_OFFSET_CAPTURE,
        );

        $sourceMatches = [];
        foreach ($matches[0] as $i => [$fullMatch, $offset]) {
            $offset = (int) $offset;
            $closingOffset = $offset + (int) strrpos($fullMatch, '</function>');
            $sourceMatches[] = [
                'beginOffset' => $offset,
                'text' => trim($matches[1][$i][0]),
                'closingOffset' => $closingOffset,
            ];
        }

        return $sourceMatches;
    }
}
