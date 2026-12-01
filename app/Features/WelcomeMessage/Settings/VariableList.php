<?php

namespace App\Features\WelcomeMessage\Settings;

class VariableList
{
    /**
     * @return list<array{name: string, url: ?string}>
     */
    public static function normalize(mixed $variables): array
    {
        if (!is_array($variables)) {
            return [];
        }

        $normalized = [];

        foreach ($variables as $variable) {
            if (!is_array($variable) || !is_string($variable['name'] ?? null)) {
                continue;
            }

            $url = $variable['url'] ?? null;
            $normalized[] = ['name' => $variable['name'], 'url' => is_string($url) ? $url : null];
        }

        return $normalized;
    }

    /** @param array<int|string, mixed> $variables */
    public static function hasDuplicateNames(array $variables): bool
    {
        $names = [];

        foreach ($variables as $variable) {
            $name = is_array($variable) ? $variable['name'] ?? null : null;

            if (is_string($name)) {
                $names[] = $name;
            }
        }

        return count($names) !== count(array_unique($names));
    }
}
