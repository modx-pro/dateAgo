<?php
function getSnippetContent($filename)
{
    $o = trim(file_get_contents($filename));
    if (!preg_match('#\<\?php(.*)#is', $o, $data) || !isset($data[1])) {
        return '';
    }
    $content = rtrim(trim($data[1]));
    if (substr($content, -2) === '?>') {
        $content = rtrim(substr($content, 0, -2));
    }

    return $content;
}
