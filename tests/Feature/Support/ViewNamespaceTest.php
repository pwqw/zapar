<?php

namespace Tests\Feature\Support;

use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewNamespaceTest extends TestCase
{
    #[Test]
    public function everyRegisteredViewNamespacePointsToAnExistingDirectory(): void
    {
        $finder = View::getFinder();
        $this->assertInstanceOf(FileViewFinder::class, $finder);

        foreach ($finder->getHints() as $namespace => $paths) {
            foreach ($paths as $path) {
                $this->assertDirectoryExists($path, sprintf(
                    'View namespace [%s] points to a missing directory.',
                    $namespace,
                ));
            }
        }
    }
}
