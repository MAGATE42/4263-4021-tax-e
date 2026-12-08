<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class TwigTemplatesTest extends TestCase
{
    public function testEveryTwigTemplateCompiles(): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/app/views';
        $twig = new Environment(new FilesystemLoader($viewsPath), ['cache' => false]);
        $count = 0;

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsPath));
        foreach ($files as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'twig') {
                continue;
            }
            $relativePath = substr($file->getPathname(), strlen($viewsPath) + 1);
            $twig->load(str_replace(DIRECTORY_SEPARATOR, '/', $relativePath));
            $count++;
        }

        self::assertGreaterThan(0, $count);
        $this->addToAssertionCount($count);
    }

    public function testEveryPostFormContainsCsrfToken(): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/app/views';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsPath));
        $forms = 0;

        foreach ($files as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'twig') {
                continue;
            }
            $contents = file_get_contents($file->getPathname());
            self::assertNotFalse($contents);
            preg_match_all('/<form\b[^>]*method=["\']post["\'][^>]*>(.*?)<\/form>/is', $contents, $matches);
            foreach ($matches[1] as $formBody) {
                $forms++;
                self::assertStringContainsString('name="csrf_token"', $formBody, $file->getFilename());
            }
        }

        self::assertGreaterThan(0, $forms);
        $this->addToAssertionCount($forms);
    }
}