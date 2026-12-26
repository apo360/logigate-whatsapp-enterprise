<?php

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ModuleBoundaryTest extends TestCase
{
    public function test_domain_is_independent_of_framework_and_outer_layers(): void
    {
        $files = $this->phpFiles('app/Domain');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $source = file_get_contents($file);
            foreach (['Illuminate\\', 'Livewire\\', 'App\\Infrastructure\\', 'App\\Application\\', 'App\\Http\\'] as $dependency) {
                $this->assertStringNotContainsString($dependency, $source, $file);
            }
        }
    }

    public function test_application_does_not_depend_on_infrastructure_or_entry_points(): void
    {
        $files = $this->phpFiles('app/Application');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $source = file_get_contents($file);
            foreach (['App\\Infrastructure\\', 'App\\Http\\', 'App\\Livewire\\'] as $dependency) {
                $this->assertStringNotContainsString($dependency, $source, $file);
            }
        }
    }

    public function test_runtime_has_no_erp_model_dependencies(): void
    {
        foreach ($this->phpFiles('app') as $file) {
            $source = file_get_contents($file);
            foreach (['App\\Models\\ClientePortal', 'App\\Models\\EmpresaIntegracao', 'App\\Models\\Customer', 'PortalAccessOtpService'] as $dependency) {
                $this->assertStringNotContainsString($dependency, $source, $file);
            }
        }
    }

    /** @return list<string> */
    private function phpFiles(string $directory): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/'.$directory));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
