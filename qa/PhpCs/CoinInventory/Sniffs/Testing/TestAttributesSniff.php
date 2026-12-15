<?php

declare(strict_types=1);

namespace CoinInventory\Sniffs\Testing;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * PHPUnit test classes use attributes, not naming conventions or annotations:
 *
 *     #[Test]
 *     #[DataProvider('invalidIds')]
 *     public function rejectsInvalidValues(string $value): void
 *
 * - every public, non-static method of a test class (except setUp/tearDown & co.) has #[Test];
 * - test methods are not prefixed with "test" (the attribute already marks them) — $forbidTestPrefix;
 * - docblock annotations @test, @dataProvider, @depends, @group, @covers… are not allowed: use the attributes.
 *
 * A test class is a class whose name ends with "Test" and that extends another class.
 * Pest tests (functions, tests/Browser) are not classes and are not affected.
 */
final class TestAttributesSniff implements Sniff
{
    private const array LIFECYCLE = ['setup', 'teardown', 'setupbeforeclass', 'teardownafterclass'];

    private const array ANNOTATIONS = [
        '@test',
        '@dataprovider',
        '@depends',
        '@group',
        '@covers',
        '@coversnothing',
        '@uses',
        '@before',
        '@after',
        '@testwith',
    ];

    public bool $forbidTestPrefix = true;

    /**
     * @return list<int|string>
     */
    public function register(): array
    {
        return [\T_CLASS];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $className = (string)$phpcsFile->getDeclarationName($stackPtr);

        if (!\str_ends_with($className, 'Test') || false === $phpcsFile->findExtendedClassName($stackPtr)) {
            return;
        }

        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;

        if (null === $closer) {
            return;
        }

        $function = $stackPtr;

        while (false !== ($function = $phpcsFile->findNext(types: \T_FUNCTION, start: $function + 1, end: $closer))) {
            if ($tokens[$function]['level'] !== $tokens[$stackPtr]['level'] + 1) {
                continue; // closures and nested functions
            }

            $this->checkMethod(phpcsFile: $phpcsFile, function: $function);
        }
    }

    private function checkMethod(File $phpcsFile, int $function): void
    {
        $name = (string)$phpcsFile->getDeclarationName($function);
        $properties = $phpcsFile->getMethodProperties($function);
        $attributes = $this->attributeNames(phpcsFile: $phpcsFile, function: $function);

        $this->checkAnnotations(phpcsFile: $phpcsFile, function: $function);

        if ('public' !== $properties['scope']) {
            return; // helpers are private
        }

        // PHPUnit runs every public method named test* as a test — static data providers included.
        if ($this->forbidTestPrefix && 1 === \preg_match('/^test(?=[A-Z_])/', $name)) {
            $phpcsFile->addError(
                error: 'Method %s() must not start with "test"; #[Test] marks tests',
                stackPtr: $function,
                code: 'TestPrefix',
                data: [$name],
            );
        }

        if ($properties['is_static'] || \in_array(\strtolower($name), self::LIFECYCLE, true)) {
            return; // data providers are public static
        }

        if (\in_array('test', $attributes, true)) {
            return;
        }

        $phpcsFile->addError(
            error: 'Test method %s() must have the #[Test] attribute',
            stackPtr: $function,
            code: 'MissingTestAttribute',
            data: [$name],
        );
    }

    /**
     * @return list<string> short attribute names in lowercase, e.g. ["test", "dataprovider"]
     */
    private function attributeNames(File $phpcsFile, int $function): array
    {
        $tokens = $phpcsFile->getTokens();
        $names = [];
        $skip = Tokens::METHOD_MODIFIERS + Tokens::EMPTY_TOKENS;
        $ptr = $phpcsFile->findPrevious(types: $skip, start: $function - 1, exclude: true);

        while (false !== $ptr && \T_ATTRIBUTE_END === $tokens[$ptr]['code']) {
            $opener = $tokens[$ptr]['attribute_opener'];
            $nameStart = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $opener + 1, exclude: true);

            if (false !== $nameStart) {
                $parts = \explode('\\', $tokens[$nameStart]['content']);
                $names[] = \strtolower((string)\end($parts));
            }

            $ptr = $phpcsFile->findPrevious(types: $skip, start: $opener - 1, exclude: true);
        }

        return $names;
    }

    private function checkAnnotations(File $phpcsFile, int $function): void
    {
        $tokens = $phpcsFile->getTokens();
        $comment = $phpcsFile->findPrevious(
            types: [\T_DOC_COMMENT_CLOSE_TAG, \T_SEMICOLON, \T_CLOSE_CURLY_BRACKET, \T_OPEN_CURLY_BRACKET],
            start: $function - 1,
        );

        if (false === $comment || \T_DOC_COMMENT_CLOSE_TAG !== $tokens[$comment]['code']) {
            return;
        }

        foreach ($tokens[$tokens[$comment]['comment_opener']]['comment_tags'] as $tag) {
            if (!\in_array(\strtolower($tokens[$tag]['content']), self::ANNOTATIONS, true)) {
                continue;
            }

            $phpcsFile->addError(
                error: 'PHPUnit annotation %s is not supported; use the attribute (#[Test], #[DataProvider], …)',
                stackPtr: $tag,
                code: 'Annotation',
                data: [$tokens[$tag]['content']],
            );
        }
    }
}
