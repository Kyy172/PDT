<?php

namespace App\Domain\Distribusi;

use InvalidArgumentException;

class DataLocator
{
    public function connectionFor(string $entity): string
    {
        $map = config('distribution.entities', []);

        if (! array_key_exists($entity, $map)) {
            throw new InvalidArgumentException("Entitas [{$entity}] tidak terdaftar di config/distribution.php.");
        }

        return $map[$entity];
    }

    public function allNodes(): array
    {
        return array_keys(config('distribution.nodes', []));
    }

    public function nodeMeta(string $node): array
    {
        $nodes = config('distribution.nodes', []);

        if (! array_key_exists($node, $nodes)) {
            throw new InvalidArgumentException("Node [{$node}] tidak dikenal.");
        }

        return $nodes[$node];
    }

    public function entitiesForNode(string $node): array
    {
        return array_keys(array_filter(
            config('distribution.entities', []),
            fn (string $conn) => $conn === $node
        ));
    }
}
