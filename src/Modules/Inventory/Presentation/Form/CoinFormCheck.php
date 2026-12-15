<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Form;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Everything wrong with a submitted coin form, as messages ready to show: a stale form, numbers that are not numbers,
 * and the rules of CoinInput.
 */
final readonly class CoinFormCheck
{
    public const string CSRF_ID = 'coin';

    public const string FORM = '_form';

    public function __construct(
        private CsrfTokenManagerInterface $csrf,
        private ValidatorInterface $validator,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return array<string, string> field (or "_form") => message
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     */
    public function errors(Request $request, CoinForm $form): array
    {
        if (!$this->csrf->isTokenValid(new CsrfToken(id: self::CSRF_ID, value: $request->request->getString('_csrf_token')))) {
            return [self::FORM => $this->translator->trans(id: 'form.error.stale', domain: 'inventory')];
        }

        $errors = \array_map(
            fn (string $key): string => $this->translator->trans(id: $key, domain: 'inventory'),
            $form->unreadable(),
        );

        // The rules run on every field at once; a field that is not even a number keeps that message.
        foreach ($this->validator->validate($form->input()) as $violation) {
            $errors[$violation->getPropertyPath()] ??= (string)$violation->getMessage();
        }

        return $errors;
    }
}
