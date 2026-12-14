<?php
/**
 * Check that _build/build.config.php, composer.json and the changelog name
 * the same version, and print the package signature for $GITHUB_OUTPUT.
 *
 * Usage: php _build/ci/version.php [tag]
 *
 * With a tag (a release), the tag must be vX.Y.Z or vX.Y.Z-<release> for
 * that version, and the changelog must have a "## [X.Y.Z]" section.
 */

$root = dirname(__DIR__, 2) . '/';
$config = (string)file_get_contents($root . '_build/build.config.php');
$errors = array();

$readConst = static function ($name) use ($config) {
    return preg_match("/const {$name} = '([^']+)'/", $config, $m) ? $m[1] : null;
};
$version = $readConst('PKG_VERSION');
$release = $readConst('PKG_RELEASE');
$nameLower = $readConst('PKG_NAME_LOWER');

if ($version === null || $release === null || $nameLower === null) {
    $errors[] = '_build/build.config.php must define PKG_VERSION, PKG_RELEASE and PKG_NAME_LOWER.';
    $version = $version ?: '';
    $release = $release ?: '';
    $nameLower = $nameLower ?: '';
}
$signature = $nameLower . '-' . $version . '-' . $release;

$composerPath = $root . 'composer.json';
if (is_file($composerPath)) {
    $composer = json_decode((string)file_get_contents($composerPath), true);
    if (!isset($composer['version']) || $composer['version'] !== $version) {
        $found = isset($composer['version']) ? $composer['version'] : 'nothing';
        $errors[] = "composer.json says {$found}, _build/build.config.php says {$version}.";
    }
}

$tag = isset($argv[1]) ? trim($argv[1]) : '';
if ($tag !== '') {
    if ($tag !== 'v' . $version && $tag !== 'v' . $version . '-' . $release) {
        $errors[] = "The tag {$tag} does not name version {$version}: use v{$version}.";
    }

    $changelog = (string)file_get_contents($root . 'core/components/dateago/docs/changelog.txt');
    if (strpos($changelog, '## [' . $version . ']') === false) {
        $errors[] = "core/components/dateago/docs/changelog.txt has no section for [{$version}].";
    }
}

if ($errors) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}

echo "version={$version}\n";
echo "signature={$signature}\n";
