<?php

namespace DateAgo\Tests\Support;

/**
 * Minimal modX stub for unit tests: real lexicon files of the package,
 * no database. Mirrors the API surface the snippet uses:
 * lexicon->load(), lexicon(), fromJSON(), getOption().
 */
class StubModx
{
    /** @var FakeLexicon */
    public $lexicon;

    /** @var string */
    public $culture = 'en';

    /** @var string */
    public $corePath;

    /** @var mixed */
    public $context;

    /** @var array */
    private $langs = array();

    public function __construct($culture = 'en')
    {
        $this->culture = $culture;
        $this->corePath = dirname(__DIR__, 2) . '/core/';
        $this->lexicon = new FakeLexicon($this);
    }

    public function setCulture($culture)
    {
        $this->culture = $culture;
    }

    public function getOption($key, $options = null, $default = null)
    {
        if ($key === 'cultureKey') {
            return $this->culture;
        }
        if ($key === 'core_path') {
            return $this->corePath;
        }

        return $default;
    }

    public function fromJSON($json)
    {
        return json_decode((string)$json, true);
    }

    public function lexicon($key, $placeholders = array())
    {
        return $this->lexiconIn($key, $placeholders, $this->culture);
    }

    public function lexiconIn($key, $placeholders, $culture)
    {
        $lang = $this->loadLang($culture);
        if (!isset($lang[$key]) && $culture !== 'en') {
            $lang = $this->loadLang('en');
        }
        $value = isset($lang[$key]) ? $lang[$key] : $key;
        foreach ((array)$placeholders as $name => $replacement) {
            $value = str_replace('[[+' . $name . ']]', (string)$replacement, $value);
        }

        return $value;
    }

    private function loadLang($culture)
    {
        if (!isset($this->langs[$culture])) {
            $file = dirname(__DIR__, 2) . '/core/components/dateago/lexicon/' . $culture . '/default.inc.php';
            $_lang = array();
            if (is_file($file)) {
                include $file;
            }
            $this->langs[$culture] = $_lang;
        }

        return $this->langs[$culture];
    }
}

class FakeLexicon
{
    /** @var StubModx */
    private $owner;

    public function __construct($owner = null)
    {
        $this->owner = $owner;
    }

    public function load($topic)
    {
        return true;
    }

    /* Mirrors modLexicon::process($key, $params, $language) on MODX 2/3. */
    public function process($key, $params = array(), $language = '')
    {
        if (!$this->owner) {
            return $key;
        }

        return $this->owner->lexiconIn($key, $params, $language !== '' ? $language : $this->owner->culture);
    }
}
