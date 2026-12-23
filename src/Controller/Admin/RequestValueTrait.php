<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Controller\Admin;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Reads single values of a request body, anything of the wrong type is answered with HTTP 400.
 */
trait RequestValueTrait
{
    /**
     * @param array<string, mixed> $data
     */
    private function readBoolean(array $data, string $field): bool
    {
        $value = \filter_var($data[$field], \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE);

        if (null === $value) {
            throw new BadRequestHttpException(\sprintf('"%s" must be a boolean.', $field));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function readString(array $data, string $field, ?int $maxLength = null): ?string
    {
        $value = $data[$field];

        if (null !== $value && !\is_string($value)) {
            throw new BadRequestHttpException(\sprintf('"%s" must be a string.', $field));
        }

        if (null !== $value && null !== $maxLength && mb_strlen($value) > $maxLength) {
            throw new BadRequestHttpException(\sprintf('"%s" must not be longer than %d characters.', $field, $maxLength));
        }

        return $value;
    }
}
