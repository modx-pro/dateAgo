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

    /* --- Enhancement tests (1.2.0), opt-in flags keep 1.1.0 output by default --- */

    public function testDaysOptIn()
    {
        // #23: dateDays window renders "N days ago" instead of the full date.
        $props = $this->baseProps(array('dateDays' => 7));
        $this->assertSame('3 days ago', $this->runSnippet(self::NOW - 3 * 86400, $props));
        $this->assertSame('1 day ago', $this->runSnippet(self::NOW - 30 * 3600, $props));
        $this->assertSame('Less than a day ago', $this->runSnippet(self::NOW - 11 * 3600, $props));

        $this->modx->setCulture('ru');
        $this->assertSame('1 день назад', $this->runSnippet(self::NOW - 86400, $props));
        $this->assertSame('2 дня назад', $this->runSnippet(self::NOW - 2 * 86400, $props));
        $this->assertSame('5 дней назад', $this->runSnippet(self::NOW - 5 * 86400, $props));
    }

    public function testWeeksOptIn()
    {
        // #23: dateWeeks window renders "N weeks ago".
        $props = $this->baseProps(array('dateWeeks' => 4));
        $this->assertSame('2 weeks ago', $this->runSnippet(self::NOW - 14 * 86400, $props));
        $this->assertSame('Less than a week ago', $this->runSnippet(self::NOW - 3 * 86400, $props));
    }

    public function testFuturePhrasesOptIn()
    {
        // #24: future=1 renders symmetric phrases; default (0) keeps 1.1.0 output.
        $props = $this->baseProps(array('future' => 1));
        $this->assertSame('in 5 minutes', $this->runSnippet(self::NOW + 300, $props));
        $this->assertSame('in 1 hour', $this->runSnippet(self::NOW + 3600, $props));

        $this->modx->setCulture('ru');
        $this->assertSame('через 2 минуты', $this->runSnippet(self::NOW + 120, $props));
        $this->assertSame('через 5 минут', $this->runSnippet(self::NOW + 300, $props));
    }

    public function testTimezone()
    {
        // #25: absolute formats and day boundaries follow the given timezone.
        $props = $this->baseProps(array('timezone' => 'America/New_York'));
        // 2023-10-05 22:13 UTC is 18:13 EDT (UTC-4, DST still active).
        $this->assertSame('05 october 2023, 18:13', $this->runSnippet(self::NOW - 40 * 86400, $props));

        $props['timezone'] = 'Foo/Bar';
        $this->assertSame('05 october 2023, 22:13', $this->runSnippet(self::NOW - 40 * 86400, $props));
    }

    public function testWrapTime()
    {
        // #26: wrapTime=1 wraps the label in <time datetime="RFC3339">.
        $props = $this->baseProps(array('wrapTime' => 1));
        $this->assertSame(
            '<time datetime="2023-11-14T22:08:20+00:00">5 minutes ago</time>',
            $this->runSnippet(self::NOW - 300, $props)
        );
    }

    public function testIntlMonths()
    {
        // #27: intl=1 takes month names from IntlDateFormatter when available.
        if (!class_exists('IntlDateFormatter')) {
            $this->markTestSkipped('ext-intl is not available');
        }
        $this->modx->setCulture('ru');
        $props = $this->baseProps(array('intl' => 1));
        $this->assertSame('05 октября 2023, 22:13', $this->runSnippet(self::NOW - 40 * 86400, $props));
    }

    public function testSnakeCaseAliases()
    {
        // #29/#48: snake_case aliases work in an installed package too, where
        // MODX always injects DB defaults for the canonical names — an
        // explicitly passed alias therefore wins over the canonical key.
        $this->assertSame('Just now', $this->runSnippet(self::NOW - 300, array(
            'current' => self::NOW, 'dateNow' => 10, 'date_now' => 3600,
        )));
        $this->assertSame('Just now', $this->runSnippet(self::NOW - 300, array(
            'current' => self::NOW, 'date_now' => 3600,
        )));
    }

    public function testRegionalCultureKeyUsesBaseLanguage()
    {
        // #49: ru-RU / uk_UA phrase lookup falls back to the base language.
        $this->modx->setCulture('ru-RU');
        $this->assertSame('5 минут назад', $this->runSnippet(self::NOW - 300, $this->baseProps()));
        $this->assertSame('05 октября 2023, 22:13', $this->runSnippet(self::NOW - 40 * 86400, $this->baseProps()));

        $this->modx->setCulture('uk_UA');
        $this->assertSame('5 хвилин тому', $this->runSnippet(self::NOW - 300, $this->baseProps()));
    }

    public function testCurrentAsStringDate()
    {
        // #30: current accepts a strtotime()-parseable string.
        $this->assertSame('5 minutes ago', $this->runSnippet(self::NOW - 300, array(
            'current' => '2023-11-14 22:13:20',
        )));
    }

    public function testOnInvalidInput()
    {
        // #31: onInvalid=input returns the raw input for unparseable dates.
        $this->assertSame('hello', $this->runSnippet('hello', $this->baseProps(array('onInvalid' => 'input'))));
        $this->assertSame('', $this->runSnippet('hello', $this->baseProps()));
    }

    public function testUkrainianFrenchItalian()
    {
        // #18: new lexicons render relative phrases and localized months.
        $this->modx->setCulture('uk');
        $this->assertSame('5 хвилин тому', $this->runSnippet(self::NOW - 300, $this->baseProps()));
        $this->assertSame('05 жовтня 2023, 22:13', $this->runSnippet(self::NOW - 40 * 86400, $this->baseProps()));

        $this->modx->setCulture('fr');
        $this->assertSame('il y a 5 minutes', $this->runSnippet(self::NOW - 300, $this->baseProps()));

        $this->modx->setCulture('it');
        $this->assertSame('5 minuti fa', $this->runSnippet(self::NOW - 300, $this->baseProps()));
    }

    public function testDeclensionUkAndContextCulture()
    {
        // #18/#28: uk uses the three-form Slavic declension; context culture
        // is the fallback when the global cultureKey stays at the default.
        $ukForms = '["1 хвилина","2 хвилини","5 хвилин"]';
        $this->assertSame('1 хвилина', declension(1, $ukForms, 'uk'));
        $this->assertSame('2 хвилини', declension(2, $ukForms, 'uk'));
        $this->assertSame('5 хвилин', declension(5, $ukForms, 'uk'));

        $this->modx->context = new class {
            public function getOption($key, $options = null, $default = null)
            {
                return 'uk';
            }
        };
        try {
            $this->assertSame('5 хвилин', declension(5, $ukForms));
        } finally {
            $this->modx->context = null;
        }
    }

    /* --- Regression tests for review findings (#40-#47) --- */

    public function testIntlInvalidLocaleFallsBackToLexicon()
    {
        // #40: kz is not a valid ICU locale; intl must fall back, not throw.
        if (!class_exists('IntlDateFormatter')) {
            $this->markTestSkipped('ext-intl is not available');
        }
        $this->modx->setCulture('kz');
        $props = $this->baseProps(array('intl' => 1));
        $this->assertSame('05 қазан 2023, 22:13', $this->runSnippet(self::NOW - 40 * 86400, $props));
    }

    public function testDeclensionRegionalLocalesAndSparseForms()
    {
        // #41: ru-RU/uk_UA normalize to ru/uk; sparse forms never warn or null.
        $ruForms = '["1 минута","2 минуты","5 минут"]';
        $this->assertSame('5 минут', declension(5, $ruForms, 'ru-RU'));
        $this->assertSame('1 минута', declension(1, $ruForms, 'ru_RU'));
        $ukForms = '["1 хвилина","2 хвилини","5 хвилин"]';
        $this->assertSame('5 хвилин', declension(5, $ukForms, 'uk_UA'));

        $this->assertSame('b', declension(1, '{"1":"b"}', 'en'));
        $this->assertSame('b', declension(2, '{"1":"b"}', 'en'));
    }

    public function testSnippetUsesContextCulture()
    {
        // #42: context culture wins at snippet level (lexicon + declension).
        $this->modx->setCulture('en');
        $this->modx->context = new class {
            public function getOption($key, $options = null, $default = null)
            {
                return 'uk';
            }
        };
        try {
            $this->assertSame('5 хвилин тому', $this->runSnippet(self::NOW - 300, $this->baseProps()));
        } finally {
            $this->modx->context = null;
        }
    }

    public function testFutureLessThanPhrases()
    {
        // #43: symmetric less-than phrases for future minutes/hours/days/weeks.
        $props = $this->baseProps(array('future' => 1));
        $this->assertSame('in less than a minute', $this->runSnippet(self::NOW + 20, $props));
        $this->assertSame('in less than a day', $this->runSnippet(self::NOW + 11 * 3600, $this->baseProps(array('future' => 1, 'dateDays' => 7))));
        $this->assertSame('in less than a week', $this->runSnippet(self::NOW + 3 * 86400, $this->baseProps(array('future' => 1, 'dateWeeks' => 4))));

        $this->modx->setCulture('ru');
        $this->assertSame('меньше чем через минуту', $this->runSnippet(self::NOW + 20, $props));
    }

    public function testFutureTomorrowAndDays()
    {
        // #24/#45: future tomorrow (dateDay) and future days phrase.
        $this->assertSame('Tomorrow at 22:13', $this->runSnippet(self::NOW + 86400, $this->baseProps(array('future' => 1))));
        $this->assertSame('in 3 days', $this->runSnippet(self::NOW + 3 * 86400, $this->baseProps(array('future' => 1, 'dateDays' => 7))));
    }

    public function testMissingInputVariableDoesNotWarn()
    {
        // #44: no $input in scope (direct include outside MODX) — no warning.
        $modx = $this->modx;
        $scriptProperties = $this->baseProps();
        $options = '';
        $snippet = dirname(__DIR__, 2) . '/core/components/dateago/elements/snippets/snippet.dateago.php';
        $out = include $snippet;
        $this->assertSame('', $out);
    }

    public function testArrayTypedPropertiesFallBackToDefaults()
    {
        // #44: array properties from &options JSON must not warn or garbage.
        $props = $this->baseProps(array('dateFormat' => array('x'), 'dateDay' => array('y')));
        $this->assertSame('11 november 2023, 22:13', $this->runSnippet(self::NOW - 3 * 86400, $props));
    }

    public function testNegativeAndFloatTimestamps()
    {
        // #44: numeric strings are timestamps (negative/float truncated sanely).
        $this->assertSame('Just now', $this->runSnippet('-300', array(
            'dateFormat' => 'd F Y, H:i', 'dateNow' => 10, 'dateDay' => 'day H:i',
            'dateMinutes' => 59, 'dateHours' => 10, 'current' => '1969-12-31 23:55:00',
        )));
        $this->assertSame('Just now', $this->runSnippet('1700000000.5', $this->baseProps()));
    }

    public function testSnakeCaseAliasesEach()
    {
        // #29/#45: every documented alias works.
        $now = self::NOW;
        $this->assertSame('2023-10-05', $this->runSnippet($now - 40 * 86400, array('current' => $now, 'date_format' => 'Y-m-d')));
        $this->assertSame('Yesterday at', $this->runSnippet($now - 86400, array('current' => $now, 'date_day' => 'day')));
        $this->assertSame('60 minutes ago', $this->runSnippet($now - 3600, array('current' => $now, 'date_minutes' => 120)));
        $this->assertSame('30 hours ago', $this->runSnippet($now - 30 * 3600, array('current' => $now, 'date_hours' => 48)));
        $this->assertSame('3 days ago', $this->runSnippet($now - 3 * 86400, array('current' => $now, 'date_days' => 7)));
        $this->assertSame('2 weeks ago', $this->runSnippet($now - 14 * 86400, array('current' => $now, 'date_weeks' => 4)));
    }

    public function testWeeksRussianAndSingular()
    {
        // #23/#45: ru weeks 1/2/5 and en singular week.
        $props = $this->baseProps(array('dateWeeks' => 9));
        $this->assertSame('1 week ago', $this->runSnippet(self::NOW - 7 * 86400, $props));

        $this->modx->setCulture('ru');
        $this->assertSame('1 неделя назад', $this->runSnippet(self::NOW - 7 * 86400, $props));
        $this->assertSame('2 недели назад', $this->runSnippet(self::NOW - 14 * 86400, $props));
        $this->assertSame('5 недель назад', $this->runSnippet(self::NOW - 35 * 86400, $props));
    }

    public function testUnparseableCurrentFallsBackToNow()
    {
        // #30/#45: invalid current string is ignored (real now used).
        $this->assertSame(
            '14 november 2023, 22:08',
            $this->runSnippet(self::NOW - 300, array('current' => 'not-a-date'))
        );
    }

    public function testWrapTimeOnDayAndFullDatePaths()
    {
        // #26/#45: wrapTime applies to dateDay and full-date results too.
        $props = $this->baseProps(array('wrapTime' => 1));
        $this->assertSame(
            '<time datetime="2023-11-13T22:13:20+00:00">Yesterday at 22:13</time>',
            $this->runSnippet(self::NOW - 86400, $props)
        );
        $this->assertSame(
            '<time datetime="2023-10-05T22:13:20+00:00">05 october 2023, 22:13</time>',
            $this->runSnippet(self::NOW - 40 * 86400, $props)
        );
    }

    public function testLexiconParityAcrossLanguages()
    {
        // #45: all seven languages ship identical key sets with valid JSON.
        $langs = array('en', 'ru', 'uk', 'de', 'fr', 'it', 'kz');
        foreach (array('default', 'properties') as $kind) {
            $reference = null;
            foreach ($langs as $lang) {
                $_lang = array();
                include dirname(__DIR__, 2) . '/core/components/dateago/lexicon/' . $lang . '/' . $kind . '.inc.php';
                $keys = array_keys($_lang);
                sort($keys);
                if ($reference === null) {
                    $reference = $keys;
                }
                $this->assertSame($reference, $keys, $kind . ' keys differ for ' . $lang);

                if ($kind === 'default') {
                    $months = json_decode($_lang['da_months'], true);
                    $this->assertCount(12, $months, 'da_months broken for ' . $lang);
                    foreach (array('da_minutes', 'da_hours', 'da_days', 'da_weeks',
                                   'da_minutes_future', 'da_hours_future', 'da_days_future', 'da_weeks_future') as $key) {
                        $forms = json_decode($_lang[$key], true);
                        $this->assertCount(3, $forms, $key . ' must have 3 forms for ' . $lang);
                    }
                }
            }
        }
    }

    public function testZeroDeltaIsJustNow()
    {
        // #37: input == current falls inside the dateNow window.
        $this->assertSame('Just now', $this->runSnippet(self::NOW, $this->baseProps()));
        // With the window disabled, zero delta reads as "less than a minute".
        $this->assertSame(
            'Less than a minute ago',
            $this->runSnippet(self::NOW, $this->baseProps(array('dateNow' => 0)))
        );
    }

    public function testCurrentZeroIsValidEpoch()
    {
        // #38 (option 1): 0 and '0' are valid reference timestamps, not empty.
        $this->assertSame('Today at 00:05', $this->runSnippet(300, array('current' => 0)));
        $this->assertSame('Today at 00:05', $this->runSnippet(300, array('current' => '0')));
    }

    public function testArrayOptionsAreApplied()
    {
        // #39: Fenom-style array options merge like decoded JSON.
        $this->assertSame(
            'Just now',
            $this->runSnippet(self::NOW - 3600, $this->baseProps(), array('dateNow' => 7200))
        );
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
