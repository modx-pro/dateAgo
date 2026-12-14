<?php
function getSnippetContent($filename)
{
    $o = trim(file_get_contents($filename));
    preg_match('#\<\?php(.*)#is', $o, $data);

    return rtrim(rtrim(trim($data[1]), '?>'));
}
