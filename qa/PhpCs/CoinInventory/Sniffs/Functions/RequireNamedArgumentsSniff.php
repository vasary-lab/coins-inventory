<?php

declare(strict_types=1);

namespace CoinInventory\Sniffs\Functions;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * A call with two or more arguments names every argument:
 *
 *     new Money(amount: 100, currency: 'EUR'); // required
 *     #[Route(path: '/x', name: 'x')] // attributes too
 *     $this->repository->get($id); // allowed: a single argument
 *     sprintf('%s-%s', $a, $b); // allowed: PHP built-in function
 *     $this->handle(...$arguments); // allowed: argument unpacking
 *
 * Calls of a variable or an expression ($callback($a, $b)) are not checked: the callee is unknown.
 * Calls matching $ignoredCalls are not checked (configured in qa/phpcs.xml.dist): PHPUnit marks assert*()
 * as @no-named-arguments, so PHPStan rejects names there; Pest's test()/it()/describe() read as prose.
 * Calls matching $requiredCalls are checked even when they match $ignoredCalls: Symfony's WebTestCase assertions
 * (assertResponseHeaderSame(), …) start with "assert" too, but accept names. PHPCS cannot see the callee's class,
 * so the two families are told apart by name only.
 * PHPCS cannot see the callee's parameter names, so this is not auto-fixable; PHPStan verifies the names.
 */
final class RequireNamedArgumentsSniff implements Sniff
{
    private const array NAME_TOKENS = [\T_STRING, \T_NAME_QUALIFIED, \T_NAME_FULLY_QUALIFIED, \T_NAME_RELATIVE];

    public int $minArguments = 2;

    /**
     * @var list<string> function/method name patterns (fnmatch) that are not checked
     */
    public array $ignoredCalls = ['assert*'];

    /**
     * @var list<string> function/method name patterns (fnmatch) that are checked even if they match $ignoredCalls
     */
    public array $requiredCalls = [];

    /**
     * @return list<int|string>
     */
    public function register(): array
    {
        return [\T_OPEN_PARENTHESIS];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        if (isset($tokens[$stackPtr]['parenthesis_owner']) || !isset($tokens[$stackPtr]['parenthesis_closer'])) {
            return; // declaration, control structure, closure use(), ...
        }

        $callee = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $stackPtr - 1, exclude: true);

        if (false === $callee || !$this->isNamedCallee(phpcsFile: $phpcsFile, callee: $callee)) {
            return;
        }

        if ($this->isBuiltInFunctionCall(phpcsFile: $phpcsFile, callee: $callee)) {
            return;
        }

        if ($this->isIgnored($tokens[$callee]['content'])) {
            return;
        }

        $arguments = $this->arguments(
            phpcsFile: $phpcsFile,
            opener: $stackPtr,
            closer: $tokens[$stackPtr]['parenthesis_closer'],
        );

        if (\count($arguments) < $this->minArguments) {
            return;
        }

        foreach ($arguments as $argument) {
            if (\T_ELLIPSIS === $tokens[$argument]['code']) {
                return; // unpacking or first-class callable syntax: names are not possible
            }
        }

        $positional = \array_values(\array_filter(
            $arguments,
            static fn (int $argument): bool => \T_PARAM_NAME !== $tokens[$argument]['code'],
        ));

        if ([] === $positional) {
            return;
        }

        $phpcsFile->addError(
            error: 'Call with %s arguments must name every argument; %s positional',
            stackPtr: $positional[0],
            code: 'Positional',
            data: [\count($arguments), \count($positional)],
        );
    }

    private function isIgnored(string $name): bool
    {
        foreach ($this->requiredCalls as $pattern) {
            if (\fnmatch(pattern: $pattern, filename: $name)) {
                return false;
            }
        }

        foreach ($this->ignoredCalls as $pattern) {
            if (\fnmatch(pattern: $pattern, filename: $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * function(), Foo::bar(), $x->bar(), new Foo(), new self(), #[Foo()]
     */
    private function isNamedCallee(File $phpcsFile, int $callee): bool
    {
        $tokens = $phpcsFile->getTokens();

        if (\in_array($tokens[$callee]['code'], self::NAME_TOKENS, true)) {
            return true;
        }

        if (!\in_array($tokens[$callee]['code'], [\T_SELF, \T_STATIC, \T_PARENT], true)) {
            return false;
        }

        $before = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $callee - 1, exclude: true);

        return false !== $before && \T_NEW === $tokens[$before]['code'];
    }

    private function isBuiltInFunctionCall(File $phpcsFile, int $callee): bool
    {
        $tokens = $phpcsFile->getTokens();
        $before = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $callee - 1, exclude: true);
        $notAFunction = [\T_OBJECT_OPERATOR, \T_NULLSAFE_OBJECT_OPERATOR, \T_DOUBLE_COLON, \T_NEW, \T_ATTRIBUTE];

        if (false !== $before && \in_array($tokens[$before]['code'], $notAFunction, true)) {
            return false;
        }

        $name = \ltrim($tokens[$callee]['content'], '\\');

        if (!\function_exists($name)) {
            return false;
        }

        return (new \ReflectionFunction($name))->isInternal();
    }

    /**
     * @return list<int> first non-empty token of each argument
     */
    private function arguments(File $phpcsFile, int $opener, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $arguments = [];
        $expectArgument = true;

        for ($i = $opener + 1; $i < $closer; $i++) {
            if (isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                continue;
            }

            if ($expectArgument) {
                $arguments[] = $i;
                $expectArgument = false;
            }

            // Skip nested (), [], {} so their commas do not split this call's arguments.
            $nestedCloser = $tokens[$i]['parenthesis_closer']
                ?? $tokens[$i]['bracket_closer']
                ?? $tokens[$i]['scope_closer']
                ?? null;

            if (null !== $nestedCloser && $nestedCloser > $i) {
                $i = $nestedCloser;

                continue;
            }

            if (\T_COMMA !== $tokens[$i]['code']) {
                continue;
            }

            $expectArgument = true;
        }

        return $arguments;
    }
}
