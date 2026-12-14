<?php

namespace App\Listeners;

use TightenCo\Jigsaw\Jigsaw;
use TightenCo\Jigsaw\Parsers\FrontMatterParser;
use TightenCo\Jigsaw\SiteBuilder;

class TranslateContent
{
    private Jigsaw $jigsaw;

    public function handle(Jigsaw $jigsaw): void
    {
        $this->jigsaw = $jigsaw;
        $this->cleanupGeneratedArtifacts();
        $this->registerTranslateContentHandler();
        $this->addTranslateFunction();
        $this->addPrepareTranslationFilesHandler();
        $this->addNewTranslationHandler();
        $this->addAfterBuild();
        $this->addEmergencyCleanupOnShutdown();
    }

    private function addPrepareTranslationFilesHandler(): void
    {
        $prepareTranslationFiles = new PrepareTranslationFiles();
        $prepareTranslationFiles->handle($this->jigsaw);
    }

    private function addNewTranslationHandler(): void
    {
        $addNewTranslation = new AddNewTranslation();
        $addNewTranslation->handle($this->jigsaw);
    }

    private function addTranslateFunction(): void
    {
        $this->jigsaw->getSiteData()->page->set('t', function ($page, string $text, array $parameters = [], ?string $current_locale = null): string {
            $current_locale = $current_locale ?? \App\Support\Translation\FragmentLocale::forPage($page);
            $page::addNewTranslation($current_locale, $text);
            if ($translated = __($page, $text, $current_locale)) {
                $text = $translated;
            }
            try {
                return vsprintf($text, $parameters);
            } catch (\Throwable $th) {
                return $text;
            }
        });
    }

    private function addAfterBuild(): void
    {
        $this->jigsaw->app->events->afterBuild([
            PersistExtractedStrings::class,
        ]);
    }

    private function addEmergencyCleanupOnShutdown(): void
    {
        $jigsaw = $this->jigsaw;

        register_shutdown_function(static function () use ($jigsaw): void {
            (new RemoveTranslationFiles())->handle($jigsaw);
        });
    }

    private function cleanupGeneratedArtifacts(): void
    {
        (new RemoveTranslationFiles())->handle($this->jigsaw);
    }

    private function getSiteBuilder(): SiteBuilder
    {
        $reflection = new \ReflectionClass($this->jigsaw);
        $reflectionProperty = $reflection->getProperty('siteBuilder');
        $reflectionProperty->setAccessible(true);
        return $reflectionProperty->getValue($this->jigsaw);
    }

    private function registerTranslateContentHandler(): void
    {
        $siteBuilder = $this->getSiteBuilder();

        $reflection = new \ReflectionClass($siteBuilder);
        $reflectionProperty = $reflection->getProperty('handlers');
        $reflectionProperty->setAccessible(true);
        $handlers = $reflectionProperty->getValue($siteBuilder);

        $TranslateContentHandler = new TranslateContentHandler(
            $this->jigsaw->app->make(FrontMatterParser::class),
            $handlers,
        );

        $reflectionProperty->setValue($siteBuilder, [
            $TranslateContentHandler,
        ]);
    }
}
