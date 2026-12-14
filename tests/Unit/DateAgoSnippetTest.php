<?php

namespace DateAgo\Tests\Unit;

use DateAgo\Tests\Support\StubModx;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the dateAgo snippet on a stub MODX (no database).
 *
 * "Golden master" cases pin the output of 1.0.4 for valid inputs, so the
 * PHP 7.4-8.5 / MODX 2+3 compatibility release provably does not change
 * existing behaviour. Regression cases cover the bugs from the audit
 * (issues #7-#19).
 */
class DateAgoSnippetTest extends TestCase
{
    const NOW = 1700000000; // 2023-11-14 22:13:20 UTC

    /** @var StubModx */
    private $modx;

    protected function setUp(): void
    {
        $this->modx = new StubModx('en');
        $GLOBALS['modx'] = $this->modx;
    }

    private function runSnippet($input, array $props = array(), $options = '')
    {
        $modx = $this->modx;
        $scriptProperties = $props;
        $snippet = dirname(__DIR__, 2) . '/core/components/dateago/elements/snippets/snippet.dateago.php';
        $result = include $snippet;

        return $result;
    }

    private function baseProps(array $extra = array())
    {
        return array_merge(array(
            'dateFormat' => 'd F Y, H:i',
            'dateNow' => 10,
            'dateDay' => 'day H:i',
            'dateMinutes' => 59,
            'dateHours' => 10,
            'current' => self::NOW,
        ), $extra);
    }

    public function testJustNow()
    {
        $this->assertSame('Just now', $this->runSnippet(self::NOW - 5, $this->baseProps()));
    }

    public function testLessThanMinute()
    {
        $this->assertSame('Less than a minute ago', $this->runSnippet(self::NOW - 20, $this->baseProps()));
    }

    /**
     * @dataProvider enRelativeProvider
     */
    public function testEnglishRelative($delta, $expected)
    {
        $this->assertSame($expected, $this->runSnippet(self::NOW - $delta, $this->baseProps()));
    }

    public function enRelativeProvider()
    {
        return array(
            '1 minute' => array(60, '1 minute ago'),
            '2 minutes' => array(120, '2 minutes ago'),
            '5 minutes' => array(300, '5 minutes ago'),
            '11 minutes' => array(660, '11 minutes ago'),
            '21 minutes' => array(1260, '21 minutes ago'),
            '1 hour' => array(3600, '1 hour ago'),
            '3 hours' => array(3 * 3600, '3 hours ago'),
            '5 hours' => array(5 * 3600, '5 hours ago'),
            'yesterday' => array(86400, 'Yesterday at 22:13'),
            '3 days ago falls back to full date' => array(3 * 86400, '11 november 2023, 22:13'),
            '40 days ago full date with month name' => array(40 * 86400, '05 october 2023, 22:13'),
        );
    }

    /**
     * @dataProvider ruRelativeProvider
     */
    public function testRussianRelative($delta, $expected)
    {
        $this->modx->setCulture('ru');
        $this->assertSame($expected, $this->runSnippet(self::NOW - $delta, $this->baseProps()));
    }

    public function ruRelativeProvider()
    {
        return array(
            '1 минута' => array(60, '1 минута назад'),
            '2 минуты' => array(120, '2 минуты назад'),
            '5 минут' => array(300, '5 минут назад'),
            '11 минут' => array(660, '11 минут назад'),
            '21 минута' => array(1260, '21 минута назад'),
            '1 час' => array(3600, '1 час назад'),
            '3 часа' => array(3 * 3600, '3 часа назад'),
            '5 часов' => array(5 * 3600, '5 часов назад'),
            'yesterday' => array(86400, 'Вчера в 22:13'),
            'full date' => array(3 * 86400, '11 ноября 2023, 22:13'),
        );
    }

    /**
     * @dataProvider localizedProvider
     */
    public function testLocalized($culture, $delta, $expected)
    {
        $this->modx->setCulture($culture);
        $this->assertSame($expected, $this->runSnippet(self::NOW - $delta, $this->baseProps()));
    }

    public function localizedProvider()
    {
        return array(
            'de 1 minute' => array('de', 60, 'vor 1 Minute'),
            'de 5 minutes' => array('de', 300, 'vor 5 Minuten'),
            'de yesterday' => array('de', 86400, 'gestern um 22:13'),
            'de full date' => array('de', 40 * 86400, '05 Oktober 2023, 22:13'),
            'kz 5 minutes' => array('kz', 300, '5 минутқа жетпей'),
            'kz yesterday' => array('kz', 86400, 'Кеше 22:13'),
        );
    }

    public function testStringDateInput()
    {
        $this->assertSame(
            '5 minutes ago',
            $this->runSnippet('2023-11-14 22:08:20', $this->baseProps())
        );
    }

    public function testTimestampStringInput()
    {
        $this->assertSame(
            '5 minutes ago',
            $this->runSnippet((string)(self::NOW - 300), $this->baseProps())
        );
    }

    /* --- Regression cases for audit bugs --- */

    public function testFutureTodayAndTomorrow()
    {
        // Issue #11: tomorrow branch was unreachable (required delta > 0).
        $this->assertSame('Today at 23:13', $this->runSnippet(self::NOW + 3600, $this->baseProps()));
        $this->assertSame('Tomorrow at 22:13', $this->runSnippet(self::NOW + 86400, $this->baseProps()));
    }

    public function testInvalidDateReturnsEmptyString()
    {
        // Issue #8: strtotime() === false used to render 1 january 1970.
        $this->assertSame('', $this->runSnippet('not-a-date', $this->baseProps()));
    }

    public function testEmptyAndNullInputReturnEmptyString()
    {
        $this->assertSame('', $this->runSnippet('', $this->baseProps()));
        $this->assertSame('', $this->runSnippet(null, $this->baseProps()));
    }

    public function testZeroTimestampIsNotEmpty()
    {
        // Issue #12: empty($input) swallowed '0'.
        $this->assertSame('01 january 1970, 00:00', $this->runSnippet('0', $this->baseProps()));
    }

    public function testArrayInputDoesNotFatal()
    {
        // Issue #7: preg_match on array was a TypeError on PHP 8.
        $this->assertSame('', $this->runSnippet(array('x'), $this->baseProps()));
    }

    public function testMissingPropertiesUseDefaults()
    {
        // Issue #9: undefined array keys + null deprecations.
        $this->assertSame(
            '5 minutes ago',
            $this->runSnippet(self::NOW - 300, array('current' => self::NOW))
        );
        $this->assertSame(
            '11 november 2023, 22:13',
            $this->runSnippet(self::NOW - 3 * 86400, array('current' => self::NOW))
        );
    }

    public function testScalarOptionsJsonIsIgnored()
    {
        // Issue #13: scalar JSON in &options broke array_merge.
        $this->assertSame(
            '5 minutes ago',
            $this->runSnippet(self::NOW - 300, $this->baseProps(), '123')
        );
        $this->assertSame(
            '5 minutes ago',
            $this->runSnippet(self::NOW - 300, $this->baseProps(), 'not-json')
        );
    }

    public function testObjectOptionsJsonIsApplied()
    {
        // Issue #13: options still override properties when valid.
        $this->assertSame(
            'Just now',
            $this->runSnippet(self::NOW - 3600, $this->baseProps(), '{"dateNow":7200}')
        );
    }

    public function testDateDayRespectsCurrent()
    {
        // Issue #14: today/yesterday must be computed from `current`, not real now.
        $current = strtotime('2023-11-14 00:30:00');
        $input = strtotime('2023-11-13 12:00:00');
        $this->assertSame(
            'Yesterday at 12:00',
            $this->runSnippet($input, $this->baseProps(array('current' => $current)))
        );
    }

    public function testGermanMonthWithUmlaut()
    {
        // Issue #16: März must survive date() format escaping.
        $this->modx->setCulture('de');
        $current = strtotime('2023-04-23 22:13:20');
        $input = strtotime('2023-03-14 22:13:20');
        $this->assertSame(
            '14 März 2023, 22:13',
            $this->runSnippet($input, $this->baseProps(array('current' => $current)))
        );
    }

    public function testDeclensionDirectly()
    {
        // Issue #17: pluralization rules + robustness on broken JSON.
        $ruForms = '["1 минута","2 минуты","5 минут"]';
        $this->assertSame('1 минута', declension(1, $ruForms, 'ru'));
        $this->assertSame('2 минуты', declension(2, $ruForms, 'ru'));
        $this->assertSame('5 минут', declension(5, $ruForms, 'ru'));
        $this->assertSame('5 минут', declension(11, $ruForms, 'ru'));
        $this->assertSame('1 минута', declension(21, $ruForms, 'ru'));

        $enForms = '["1 minute","2 minutes"]';
        $this->assertSame('1 minute', declension(1, $enForms, 'en'));
        $this->assertSame('2 minutes', declension(2, $enForms, 'en'));

        $this->assertSame('', declension(5, 'not-json', 'ru'));
    }

    public function testDeclensionWithoutGlobalModx()
    {
        // API/CLI embedding: no global $modx - json_decode fallback must work.
        $backup = isset($GLOBALS['modx']) ? $GLOBALS['modx'] : null;
        unset($GLOBALS['modx']);
        try {
            $ruForms = '["1 минута","2 минуты","5 минут"]';
            $this->assertSame('5 минут', declension(5, $ruForms, 'ru'));
            $this->assertSame('1 минута', declension(1, $ruForms, 'ru'));
        } finally {
            $GLOBALS['modx'] = $backup;
        }
    }
}
