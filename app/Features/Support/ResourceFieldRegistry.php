<?php

namespace App\Features\Support;

/**
 * Fields a feature module adds to a shared API resource, without editing the resource.
 *
 * A resource opts in by spreading `featureFields()` into the array it returns; a module
 * registers a resolver for that resource class in its provider. Fields stay out of embed
 * payloads unless the registration opts in, which matches how the resources treat actions.
 */
final class ResourceFieldRegistry
{
    /** @var array<class-string, array<string, array{resolver: callable, inEmbeds: bool}>> */
    private array $fields = [];

    /**
     * @param callable(mixed, mixed): mixed $resolver Receives the model and the requesting user.
     */
    public function register(string $resourceClass, string $field, callable $resolver, bool $inEmbeds = false): void
    {
        $this->fields[$resourceClass][$field] = [
            'resolver' => $resolver,
            'inEmbeds' => $inEmbeds,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resolve(string $resourceClass, mixed $model, mixed $user, bool $embedding): array
    {
        $resolved = [];

        foreach ($this->fields[$resourceClass] ?? [] as $field => $definition) {
            if ($embedding && !$definition['inEmbeds']) {
                continue;
            }

            $resolved[$field] = $definition['resolver']($model, $user);
        }

        return $resolved;
    }
}
