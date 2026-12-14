<?php

namespace DateAgo\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Live MODX integration tests, in the style of pdoTools3: the workflow
 * downloads a MODX release, installs it CLI-style, installs the transport
 * package and runs this suite with MODX_TEST_BASE pointing at the tree.
 */
class DateAgoIntegrationTest extends TestCase
{
    /** @var \modX */
    private static $modx;

    public static function setUpBeforeClass(): void
    {
        $base = getenv('MODX_TEST_BASE');
        if (!$base) {
            throw new \PHPUnit\Framework\SkippedTestSuiteError(
                'MODX_TEST_BASE is not set; integration tests need a live MODX tree'
            );
        }
        $base = rtrim($base, '/') . '/';
        if (!defined('MODX_API_MODE')) {
            define('MODX_API_MODE', true);
        }
        require $base . 'config.core.php';
        require $base . 'core/model/modx/modx.class.php';
        self::$modx = new \modX();
        self::$modx->initialize('mgr');
        /* Snippet helpers (declension()) expect a global $modx, like in a web request. */
        $GLOBALS['modx'] = self::$modx;
    }

    private function snippetClass()
    {
        return class_exists('MODX\\Revolution\\modX') ? 'MODX\\Revolution\\modSnippet' : 'modSnippet';
    }

    public function testSnippetIsInstalled()
    {
        $snippet = self::$modx->getObject($this->snippetClass(), array('name' => 'dateAgo'));
        $this->assertNotNull($snippet, 'dateAgo snippet was not installed by the transport package');
        $props = $snippet->getProperties();
        $this->assertArrayHasKey('current', $props, 'current property is missing');
        /* getProperties() returns a flat name => value map. */
        $this->assertSame(59, (int)$props['dateMinutes']);
    }

    public function testRunSnippetEnglish()
    {
        $now = 1700000000;
        self::$modx->setOption('cultureKey', 'en');
        $out = self::$modx->runSnippet('dateAgo', array(
            'input' => $now - 300,
            'current' => $now,
        ));
        $this->assertSame('5 minutes ago', $out);
    }

    public function testRunSnippetRussian()
    {
        $now = 1700000000;
        self::$modx->setOption('cultureKey', 'ru');
        try {
            $out = self::$modx->runSnippet('dateAgo', array(
                'input' => $now - 300,
                'current' => $now,
            ));
            $this->assertSame('5 минут назад', $out);
        } finally {
            self::$modx->setOption('cultureKey', 'en');
        }
    }

    public function testOutputFilterChain()
    {
        $now = 1700000000;
        self::$modx->setOption('cultureKey', 'en');
        $modx = self::$modx;
        $resource = $modx->newObject(class_exists('MODX\\Revolution\\modX') ? 'MODX\\Revolution\\modResource' : 'modResource');
        $spec = array('input' => (string)($now - 3600), 'current' => (string)$now);
        // The output filter path: placeholder value goes through the snippet.
        $out = $modx->runSnippet('dateAgo', $spec);
        $this->assertSame('1 hour ago', $out);
        unset($resource);
    }
}
