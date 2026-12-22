<?php
/*
Copyright (c) 2022-2026 Arman Jussupgaliyev
*/
ini_set('error_reporting', E_ERROR);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('output_buffering', 0);

require_once("api_values.php");
require_once("config.php");

define("WINDOWS", stripos(PHP_OS, 'WIN') === 0);

const def = 1;
const API_VERSION = 13;
const MIN_LOGIN_API_VERSION = 13;
const MIN_API_VERSION = 12;

use danog\MadelineProto\Magic;
use function Amp\async;
use danog\MadelineProto\Tools;

// Setup error handler
function exceptions_error_handler($severity, $message, $filename, $lineno)
{
    throw new ErrorException($message, 0, $severity, $filename, $lineno);
}
set_error_handler('exceptions_error_handler');


function json($json, $headers = true): void
{
    if (defined("json")) return;
    global $PARAMS;
    $c = JSON_UNESCAPED_SLASHES | (isset($_SERVER['HTTP_X_MPGRAM_UNICODE']) || isset($PARAMS['utf']) ? JSON_UNESCAPED_UNICODE : 0);
    if (isset($PARAMS['pretty'])) {
        $c |= JSON_PRETTY_PRINT;
    }
    if ($headers) {
        $time = time();
        $sv = API_VERSION;
        header("X-Server-Time: $time");
        header("X-Server-Api-Version: $sv");
        if (defined('FILE_REWRITE') && FILE_REWRITE) header("X-file-rewrite-supported: 1");
        if (defined('CONVERT_VOICE_MESSAGES') && CONVERT_VOICE_MESSAGES) header("X-voice-conversion-supported: 1");
        if (defined('CONVERT_TGS_STICKERS') && CONVERT_TGS_STICKERS) header("X-tgs-supported: 1");
        header("Content-Type: application/json");
    }
    echo json_encode($json, $c);
    define("json", 1);
}

function removeEmoji(string|null $text): string|null
{
    if ($text === null) return null;
    if (isset($_SERVER['HTTP_X_MPGRAM_KEEP_EMOJI'])) return $text;
    /** @noinspection RegExpSingleCharAlternation */
    /** @noinspection RegExpRedundantEscape */
    return preg_replace('/\x{1F3F4}\x{E0067}\x{E0062}(?:\x{E0077}\x{E006C}\x{E0073}|\x{E0073}\x{E0063}\x{E0074}|\x{E0065}\x{E006E}\x{E0067})\x{E007F}|(?:\x{1F9D1}\x{1F3FF}\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D})?|\x{200D}(?:\x{1F48B}\x{200D})?)\x{1F9D1}|\x{1F469}\x{1F3FF}\x{200D}\x{1F91D}\x{200D}[\x{1F468}\x{1F469}]|\x{1FAF1}\x{1F3FF}\x{200D}\x{1FAF2})[\x{1F3FB}-\x{1F3FE}]|(?:\x{1F9D1}\x{1F3FE}\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D})?|\x{200D}(?:\x{1F48B}\x{200D})?)\x{1F9D1}|\x{1F469}\x{1F3FE}\x{200D}\x{1F91D}\x{200D}[\x{1F468}\x{1F469}]|\x{1FAF1}\x{1F3FE}\x{200D}\x{1FAF2})[\x{1F3FB}-\x{1F3FD}\x{1F3FF}]|(?:\x{1F9D1}\x{1F3FD}\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D})?|\x{200D}(?:\x{1F48B}\x{200D})?)\x{1F9D1}|\x{1F469}\x{1F3FD}\x{200D}\x{1F91D}\x{200D}[\x{1F468}\x{1F469}]|\x{1FAF1}\x{1F3FD}\x{200D}\x{1FAF2})[\x{1F3FB}\x{1F3FC}\x{1F3FE}\x{1F3FF}]|(?:\x{1F9D1}\x{1F3FC}\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D})?|\x{200D}(?:\x{1F48B}\x{200D})?)\x{1F9D1}|\x{1F469}\x{1F3FC}\x{200D}\x{1F91D}\x{200D}[\x{1F468}\x{1F469}]|\x{1FAF1}\x{1F3FC}\x{200D}\x{1FAF2})[\x{1F3FB}\x{1F3FD}-\x{1F3FF}]|(?:\x{1F9D1}\x{1F3FB}\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D})?|\x{200D}(?:\x{1F48B}\x{200D})?)\x{1F9D1}|\x{1F469}\x{1F3FB}\x{200D}\x{1F91D}\x{200D}[\x{1F468}\x{1F469}]|\x{1FAF1}\x{1F3FB}\x{200D}\x{1FAF2})[\x{1F3FC}-\x{1F3FF}]|\x{1F468}(?:\x{1F3FB}(?:\x{200D}(?:\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D}\x{1F468}[\x{1F3FB}-\x{1F3FF}]|\x{1F468}[\x{1F3FB}-\x{1F3FF}])|\x{200D}(?:\x{1F48B}\x{200D}\x{1F468}[\x{1F3FB}-\x{1F3FF}]|\x{1F468}[\x{1F3FB}-\x{1F3FF}]))|\x{1F91D}\x{200D}\x{1F468}[\x{1F3FC}-\x{1F3FF}]|[\x{2695}\x{2696}\x{2708}]\x{FE0F}|[\x{2695}\x{2696}\x{2708}]|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]))?|[\x{1F3FC}-\x{1F3FF}]\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D}\x{1F468}[\x{1F3FB}-\x{1F3FF}]|\x{1F468}[\x{1F3FB}-\x{1F3FF}])|\x{200D}(?:\x{1F48B}\x{200D}\x{1F468}[\x{1F3FB}-\x{1F3FF}]|\x{1F468}[\x{1F3FB}-\x{1F3FF}]))|\x{200D}(?:\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D})?|\x{200D}(?:\x{1F48B}\x{200D})?)\x{1F468}|[\x{1F468}\x{1F469}]\x{200D}(?:\x{1F466}\x{200D}\x{1F466}|\x{1F467}\x{200D}[\x{1F466}\x{1F467}])|\x{1F466}\x{200D}\x{1F466}|\x{1F467}\x{200D}[\x{1F466}\x{1F467}]|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F3FF}\x{200D}(?:\x{1F91D}\x{200D}\x{1F468}[\x{1F3FB}-\x{1F3FE}]|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F3FE}\x{200D}(?:\x{1F91D}\x{200D}\x{1F468}[\x{1F3FB}-\x{1F3FD}\x{1F3FF}]|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F3FD}\x{200D}(?:\x{1F91D}\x{200D}\x{1F468}[\x{1F3FB}\x{1F3FC}\x{1F3FE}\x{1F3FF}]|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F3FC}\x{200D}(?:\x{1F91D}\x{200D}\x{1F468}[\x{1F3FB}\x{1F3FD}-\x{1F3FF}]|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|(?:\x{1F3FF}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FE}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FD}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FC}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{200D}[\x{2695}\x{2696}\x{2708}])\x{FE0F}|\x{200D}(?:[\x{1F468}\x{1F469}]\x{200D}[\x{1F466}\x{1F467}]|[\x{1F466}\x{1F467}])|\x{1F3FF}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FE}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FD}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FC}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FF}|\x{1F3FE}|\x{1F3FD}|\x{1F3FC}|\x{200D}[\x{2695}\x{2696}\x{2708}])?|(?:\x{1F469}(?:\x{1F3FB}\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D}[\x{1F468}\x{1F469}]|[\x{1F468}\x{1F469}])|\x{200D}(?:\x{1F48B}\x{200D}[\x{1F468}\x{1F469}]|[\x{1F468}\x{1F469}]))|[\x{1F3FC}-\x{1F3FF}]\x{200D}\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D}[\x{1F468}\x{1F469}]|[\x{1F468}\x{1F469}])|\x{200D}(?:\x{1F48B}\x{200D}[\x{1F468}\x{1F469}]|[\x{1F468}\x{1F469}])))|\x{1F9D1}[\x{1F3FB}-\x{1F3FF}]\x{200D}\x{1F91D}\x{200D}\x{1F9D1})[\x{1F3FB}-\x{1F3FF}]|\x{1F469}\x{200D}\x{1F469}\x{200D}(?:\x{1F466}\x{200D}\x{1F466}|\x{1F467}\x{200D}[\x{1F466}\x{1F467}])|\x{1F469}(?:\x{200D}(?:\x{2764}(?:\x{FE0F}\x{200D}(?:\x{1F48B}\x{200D}[\x{1F468}\x{1F469}]|[\x{1F468}\x{1F469}])|\x{200D}(?:\x{1F48B}\x{200D}[\x{1F468}\x{1F469}]|[\x{1F468}\x{1F469}]))|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F3FF}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FE}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FD}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FC}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FB}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F9D1}(?:\x{200D}(?:\x{1F91D}\x{200D}\x{1F9D1}|[\x{1F33E}\x{1F373}\x{1F37C}\x{1F384}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F3FF}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F384}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FE}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F384}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FD}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F384}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FC}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F384}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}]|\x{1F3FB}\x{200D}[\x{1F33E}\x{1F373}\x{1F37C}\x{1F384}\x{1F393}\x{1F3A4}\x{1F3A8}\x{1F3EB}\x{1F3ED}\x{1F4BB}\x{1F4BC}\x{1F527}\x{1F52C}\x{1F680}\x{1F692}\x{1F9AF}-\x{1F9B3}\x{1F9BC}\x{1F9BD}])|\x{1F469}\x{200D}\x{1F466}\x{200D}\x{1F466}|\x{1F469}\x{200D}\x{1F469}\x{200D}[\x{1F466}\x{1F467}]|\x{1F469}\x{200D}\x{1F467}\x{200D}[\x{1F466}\x{1F467}]|(?:\x{1F441}\x{FE0F}?\x{200D}\x{1F5E8}|\x{1F9D1}(?:\x{1F3FF}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FE}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FD}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FC}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FB}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{200D}[\x{2695}\x{2696}\x{2708}])|\x{1F469}(?:\x{1F3FF}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FE}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FD}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FC}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FB}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{200D}[\x{2695}\x{2696}\x{2708}])|\x{1F636}\x{200D}\x{1F32B}|\x{1F3F3}\x{FE0F}?\x{200D}\x{26A7}|\x{1F43B}\x{200D}\x{2744}|(?:[\x{1F3C3}\x{1F3C4}\x{1F3CA}\x{1F46E}\x{1F470}\x{1F471}\x{1F473}\x{1F477}\x{1F481}\x{1F482}\x{1F486}\x{1F487}\x{1F645}-\x{1F647}\x{1F64B}\x{1F64D}\x{1F64E}\x{1F6A3}\x{1F6B4}-\x{1F6B6}\x{1F926}\x{1F935}\x{1F937}-\x{1F939}\x{1F93D}\x{1F93E}\x{1F9B8}\x{1F9B9}\x{1F9CD}-\x{1F9CF}\x{1F9D4}\x{1F9D6}-\x{1F9DD}][\x{1F3FB}-\x{1F3FF}]|[\x{1F46F}\x{1F9DE}\x{1F9DF}])\x{200D}[\x{2640}\x{2642}]|[\x{26F9}\x{1F3CB}\x{1F3CC}\x{1F575}](?:[\x{FE0F}\x{1F3FB}-\x{1F3FF}]\x{200D}[\x{2640}\x{2642}]|\x{200D}[\x{2640}\x{2642}])|\x{1F3F4}\x{200D}\x{2620}|[\x{1F3C3}\x{1F3C4}\x{1F3CA}\x{1F46E}\x{1F470}\x{1F471}\x{1F473}\x{1F477}\x{1F481}\x{1F482}\x{1F486}\x{1F487}\x{1F645}-\x{1F647}\x{1F64B}\x{1F64D}\x{1F64E}\x{1F6A3}\x{1F6B4}-\x{1F6B6}\x{1F926}\x{1F935}\x{1F937}-\x{1F939}\x{1F93C}-\x{1F93E}\x{1F9B8}\x{1F9B9}\x{1F9CD}-\x{1F9CF}\x{1F9D4}\x{1F9D6}-\x{1F9DD}]\x{200D}[\x{2640}\x{2642}]|[\xA9\xAE\x{203C}\x{2049}\x{2122}\x{2139}\x{2194}-\x{2199}\x{21A9}\x{21AA}\x{231A}\x{231B}\x{2328}\x{23CF}\x{23ED}-\x{23EF}\x{23F1}\x{23F2}\x{23F8}-\x{23FA}\x{24C2}\x{25AA}\x{25AB}\x{25B6}\x{25C0}\x{25FB}\x{25FC}\x{25FE}\x{2600}-\x{2604}\x{260E}\x{2611}\x{2614}\x{2615}\x{2618}\x{2620}\x{2622}\x{2623}\x{2626}\x{262A}\x{262E}\x{262F}\x{2638}-\x{263A}\x{2640}\x{2642}\x{2648}-\x{2653}\x{265F}\x{2660}\x{2663}\x{2665}\x{2666}\x{2668}\x{267B}\x{267E}\x{267F}\x{2692}\x{2694}-\x{2697}\x{2699}\x{269B}\x{269C}\x{26A0}\x{26A7}\x{26AA}\x{26B0}\x{26B1}\x{26BD}\x{26BE}\x{26C4}\x{26C8}\x{26CF}\x{26D1}\x{26D3}\x{26E9}\x{26F0}-\x{26F5}\x{26F7}\x{26F8}\x{26FA}\x{2702}\x{2708}\x{2709}\x{270F}\x{2712}\x{2714}\x{2716}\x{271D}\x{2721}\x{2733}\x{2734}\x{2744}\x{2747}\x{2763}\x{27A1}\x{2934}\x{2935}\x{2B05}-\x{2B07}\x{2B1B}\x{2B1C}\x{2B55}\x{3030}\x{303D}\x{3297}\x{3299}\x{1F004}\x{1F170}\x{1F171}\x{1F17E}\x{1F17F}\x{1F202}\x{1F237}\x{1F321}\x{1F324}-\x{1F32C}\x{1F336}\x{1F37D}\x{1F396}\x{1F397}\x{1F399}-\x{1F39B}\x{1F39E}\x{1F39F}\x{1F3CD}\x{1F3CE}\x{1F3D4}-\x{1F3DF}\x{1F3F5}\x{1F3F7}\x{1F43F}\x{1F4FD}\x{1F549}\x{1F54A}\x{1F56F}\x{1F570}\x{1F573}\x{1F576}-\x{1F579}\x{1F587}\x{1F58A}-\x{1F58D}\x{1F5A5}\x{1F5A8}\x{1F5B1}\x{1F5B2}\x{1F5BC}\x{1F5C2}-\x{1F5C4}\x{1F5D1}-\x{1F5D3}\x{1F5DC}-\x{1F5DE}\x{1F5E1}\x{1F5E3}\x{1F5E8}\x{1F5EF}\x{1F5F3}\x{1F5FA}\x{1F6CB}\x{1F6CD}-\x{1F6CF}\x{1F6E0}-\x{1F6E5}\x{1F6E9}\x{1F6F0}\x{1F6F3}])\x{FE0F}|\x{1F441}\x{FE0F}?\x{200D}\x{1F5E8}|\x{1F9D1}(?:\x{1F3FF}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FE}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FD}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FC}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FB}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{200D}[\x{2695}\x{2696}\x{2708}])|\x{1F469}(?:\x{1F3FF}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FE}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FD}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FC}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{1F3FB}\x{200D}[\x{2695}\x{2696}\x{2708}]|\x{200D}[\x{2695}\x{2696}\x{2708}])|\x{1F3F3}\x{FE0F}?\x{200D}\x{1F308}|\x{1F469}\x{200D}\x{1F467}|\x{1F469}\x{200D}\x{1F466}|\x{1F636}\x{200D}\x{1F32B}|\x{1F3F3}\x{FE0F}?\x{200D}\x{26A7}|\x{1F635}\x{200D}\x{1F4AB}|\x{1F62E}\x{200D}\x{1F4A8}|\x{1F415}\x{200D}\x{1F9BA}|\x{1FAF1}(?:\x{1F3FF}|\x{1F3FE}|\x{1F3FD}|\x{1F3FC}|\x{1F3FB})?|\x{1F9D1}(?:\x{1F3FF}|\x{1F3FE}|\x{1F3FD}|\x{1F3FC}|\x{1F3FB})?|\x{1F469}(?:\x{1F3FF}|\x{1F3FE}|\x{1F3FD}|\x{1F3FC}|\x{1F3FB})?|\x{1F43B}\x{200D}\x{2744}|(?:[\x{1F3C3}\x{1F3C4}\x{1F3CA}\x{1F46E}\x{1F470}\x{1F471}\x{1F473}\x{1F477}\x{1F481}\x{1F482}\x{1F486}\x{1F487}\x{1F645}-\x{1F647}\x{1F64B}\x{1F64D}\x{1F64E}\x{1F6A3}\x{1F6B4}-\x{1F6B6}\x{1F926}\x{1F935}\x{1F937}-\x{1F939}\x{1F93D}\x{1F93E}\x{1F9B8}\x{1F9B9}\x{1F9CD}-\x{1F9CF}\x{1F9D4}\x{1F9D6}-\x{1F9DD}][\x{1F3FB}-\x{1F3FF}]|[\x{1F46F}\x{1F9DE}\x{1F9DF}])\x{200D}[\x{2640}\x{2642}]|[\x{26F9}\x{1F3CB}\x{1F3CC}\x{1F575}](?:[\x{FE0F}\x{1F3FB}-\x{1F3FF}]\x{200D}[\x{2640}\x{2642}]|\x{200D}[\x{2640}\x{2642}])|\x{1F3F4}\x{200D}\x{2620}|\x{1F1FD}\x{1F1F0}|\x{1F1F6}\x{1F1E6}|\x{1F1F4}\x{1F1F2}|\x{1F408}\x{200D}\x{2B1B}|\x{2764}(?:\x{FE0F}\x{200D}[\x{1F525}\x{1FA79}]|\x{200D}[\x{1F525}\x{1FA79}])|\x{1F441}\x{FE0F}?|\x{1F3F3}\x{FE0F}?|[\x{1F3C3}\x{1F3C4}\x{1F3CA}\x{1F46E}\x{1F470}\x{1F471}\x{1F473}\x{1F477}\x{1F481}\x{1F482}\x{1F486}\x{1F487}\x{1F645}-\x{1F647}\x{1F64B}\x{1F64D}\x{1F64E}\x{1F6A3}\x{1F6B4}-\x{1F6B6}\x{1F926}\x{1F935}\x{1F937}-\x{1F939}\x{1F93C}-\x{1F93E}\x{1F9B8}\x{1F9B9}\x{1F9CD}-\x{1F9CF}\x{1F9D4}\x{1F9D6}-\x{1F9DD}]\x{200D}[\x{2640}\x{2642}]|\x{1F1FF}[\x{1F1E6}\x{1F1F2}\x{1F1FC}]|\x{1F1FE}[\x{1F1EA}\x{1F1F9}]|\x{1F1FC}[\x{1F1EB}\x{1F1F8}]|\x{1F1FB}[\x{1F1E6}\x{1F1E8}\x{1F1EA}\x{1F1EC}\x{1F1EE}\x{1F1F3}\x{1F1FA}]|\x{1F1FA}[\x{1F1E6}\x{1F1EC}\x{1F1F2}\x{1F1F3}\x{1F1F8}\x{1F1FE}\x{1F1FF}]|\x{1F1F9}[\x{1F1E6}\x{1F1E8}\x{1F1E9}\x{1F1EB}-\x{1F1ED}\x{1F1EF}-\x{1F1F4}\x{1F1F7}\x{1F1F9}\x{1F1FB}\x{1F1FC}\x{1F1FF}]|\x{1F1F8}[\x{1F1E6}-\x{1F1EA}\x{1F1EC}-\x{1F1F4}\x{1F1F7}-\x{1F1F9}\x{1F1FB}\x{1F1FD}-\x{1F1FF}]|\x{1F1F7}[\x{1F1EA}\x{1F1F4}\x{1F1F8}\x{1F1FA}\x{1F1FC}]|\x{1F1F5}[\x{1F1E6}\x{1F1EA}-\x{1F1ED}\x{1F1F0}-\x{1F1F3}\x{1F1F7}-\x{1F1F9}\x{1F1FC}\x{1F1FE}]|\x{1F1F3}[\x{1F1E6}\x{1F1E8}\x{1F1EA}-\x{1F1EC}\x{1F1EE}\x{1F1F1}\x{1F1F4}\x{1F1F5}\x{1F1F7}\x{1F1FA}\x{1F1FF}]|\x{1F1F2}[\x{1F1E6}\x{1F1E8}-\x{1F1ED}\x{1F1F0}-\x{1F1FF}]|\x{1F1F1}[\x{1F1E6}-\x{1F1E8}\x{1F1EE}\x{1F1F0}\x{1F1F7}-\x{1F1FB}\x{1F1FE}]|\x{1F1F0}[\x{1F1EA}\x{1F1EC}-\x{1F1EE}\x{1F1F2}\x{1F1F3}\x{1F1F5}\x{1F1F7}\x{1F1FC}\x{1F1FE}\x{1F1FF}]|\x{1F1EF}[\x{1F1EA}\x{1F1F2}\x{1F1F4}\x{1F1F5}]|\x{1F1EE}[\x{1F1E8}-\x{1F1EA}\x{1F1F1}-\x{1F1F4}\x{1F1F6}-\x{1F1F9}]|\x{1F1ED}[\x{1F1F0}\x{1F1F2}\x{1F1F3}\x{1F1F7}\x{1F1F9}\x{1F1FA}]|\x{1F1EC}[\x{1F1E6}\x{1F1E7}\x{1F1E9}-\x{1F1EE}\x{1F1F1}-\x{1F1F3}\x{1F1F5}-\x{1F1FA}\x{1F1FC}\x{1F1FE}]|\x{1F1EB}[\x{1F1EE}-\x{1F1F0}\x{1F1F2}\x{1F1F4}\x{1F1F7}]|\x{1F1EA}[\x{1F1E6}\x{1F1E8}\x{1F1EA}\x{1F1EC}\x{1F1ED}\x{1F1F7}-\x{1F1FA}]|\x{1F1E9}[\x{1F1EA}\x{1F1EC}\x{1F1EF}\x{1F1F0}\x{1F1F2}\x{1F1F4}\x{1F1FF}]|\x{1F1E8}[\x{1F1E6}\x{1F1E8}\x{1F1E9}\x{1F1EB}-\x{1F1EE}\x{1F1F0}-\x{1F1F5}\x{1F1F7}\x{1F1FA}-\x{1F1FF}]|\x{1F1E7}[\x{1F1E6}\x{1F1E7}\x{1F1E9}-\x{1F1EF}\x{1F1F1}-\x{1F1F4}\x{1F1F6}-\x{1F1F9}\x{1F1FB}\x{1F1FC}\x{1F1FE}\x{1F1FF}]|\x{1F1E6}[\x{1F1E8}-\x{1F1EC}\x{1F1EE}\x{1F1F1}\x{1F1F2}\x{1F1F4}\x{1F1F6}-\x{1F1FA}\x{1F1FC}\x{1F1FD}\x{1F1FF}]|[#\*0-9]\x{FE0F}?\x{20E3}|\x{1F93C}[\x{1F3FB}-\x{1F3FF}]|\x{2764}\x{FE0F}?|[\x{1F3C3}\x{1F3C4}\x{1F3CA}\x{1F46E}\x{1F470}\x{1F471}\x{1F473}\x{1F477}\x{1F481}\x{1F482}\x{1F486}\x{1F487}\x{1F645}-\x{1F647}\x{1F64B}\x{1F64D}\x{1F64E}\x{1F6A3}\x{1F6B4}-\x{1F6B6}\x{1F926}\x{1F935}\x{1F937}-\x{1F939}\x{1F93D}\x{1F93E}\x{1F9B8}\x{1F9B9}\x{1F9CD}-\x{1F9CF}\x{1F9D4}\x{1F9D6}-\x{1F9DD}][\x{1F3FB}-\x{1F3FF}]|[\x{26F9}\x{1F3CB}\x{1F3CC}\x{1F575}][\x{FE0F}\x{1F3FB}-\x{1F3FF}]?|\x{1F3F4}|[\x{270A}\x{270B}\x{1F385}\x{1F3C2}\x{1F3C7}\x{1F442}\x{1F443}\x{1F446}-\x{1F450}\x{1F466}\x{1F467}\x{1F46B}-\x{1F46D}\x{1F472}\x{1F474}-\x{1F476}\x{1F478}\x{1F47C}\x{1F483}\x{1F485}\x{1F48F}\x{1F491}\x{1F4AA}\x{1F57A}\x{1F595}\x{1F596}\x{1F64C}\x{1F64F}\x{1F6C0}\x{1F6CC}\x{1F90C}\x{1F90F}\x{1F918}-\x{1F91F}\x{1F930}-\x{1F934}\x{1F936}\x{1F977}\x{1F9B5}\x{1F9B6}\x{1F9BB}\x{1F9D2}\x{1F9D3}\x{1F9D5}\x{1FAC3}-\x{1FAC5}\x{1FAF0}\x{1FAF2}-\x{1FAF6}][\x{1F3FB}-\x{1F3FF}]|[\x{261D}\x{270C}\x{270D}\x{1F574}\x{1F590}][\x{FE0F}\x{1F3FB}-\x{1F3FF}]|[\x{261D}\x{270A}-\x{270D}\x{1F385}\x{1F3C2}\x{1F3C7}\x{1F408}\x{1F415}\x{1F43B}\x{1F442}\x{1F443}\x{1F446}-\x{1F450}\x{1F466}\x{1F467}\x{1F46B}-\x{1F46D}\x{1F472}\x{1F474}-\x{1F476}\x{1F478}\x{1F47C}\x{1F483}\x{1F485}\x{1F48F}\x{1F491}\x{1F4AA}\x{1F574}\x{1F57A}\x{1F590}\x{1F595}\x{1F596}\x{1F62E}\x{1F635}\x{1F636}\x{1F64C}\x{1F64F}\x{1F6C0}\x{1F6CC}\x{1F90C}\x{1F90F}\x{1F918}-\x{1F91F}\x{1F930}-\x{1F934}\x{1F936}\x{1F93C}\x{1F977}\x{1F9B5}\x{1F9B6}\x{1F9BB}\x{1F9D2}\x{1F9D3}\x{1F9D5}\x{1FAC3}-\x{1FAC5}\x{1FAF0}\x{1FAF2}-\x{1FAF6}]|[\x{1F3C3}\x{1F3C4}\x{1F3CA}\x{1F46E}\x{1F470}\x{1F471}\x{1F473}\x{1F477}\x{1F481}\x{1F482}\x{1F486}\x{1F487}\x{1F645}-\x{1F647}\x{1F64B}\x{1F64D}\x{1F64E}\x{1F6A3}\x{1F6B4}-\x{1F6B6}\x{1F926}\x{1F935}\x{1F937}-\x{1F939}\x{1F93D}\x{1F93E}\x{1F9B8}\x{1F9B9}\x{1F9CD}-\x{1F9CF}\x{1F9D4}\x{1F9D6}-\x{1F9DD}]|[\x{1F46F}\x{1F9DE}\x{1F9DF}]|[\xA9\xAE\x{203C}\x{2049}\x{2122}\x{2139}\x{2194}-\x{2199}\x{21A9}\x{21AA}\x{231A}\x{231B}\x{2328}\x{23CF}\x{23ED}-\x{23EF}\x{23F1}\x{23F2}\x{23F8}-\x{23FA}\x{24C2}\x{25AA}\x{25AB}\x{25B6}\x{25C0}\x{25FB}\x{25FC}\x{25FE}\x{2600}-\x{2604}\x{260E}\x{2611}\x{2614}\x{2615}\x{2618}\x{2620}\x{2622}\x{2623}\x{2626}\x{262A}\x{262E}\x{262F}\x{2638}-\x{263A}\x{2640}\x{2642}\x{2648}-\x{2653}\x{265F}\x{2660}\x{2663}\x{2665}\x{2666}\x{2668}\x{267B}\x{267E}\x{267F}\x{2692}\x{2694}-\x{2697}\x{2699}\x{269B}\x{269C}\x{26A0}\x{26A7}\x{26AA}\x{26B0}\x{26B1}\x{26BD}\x{26BE}\x{26C4}\x{26C8}\x{26CF}\x{26D1}\x{26D3}\x{26E9}\x{26F0}-\x{26F5}\x{26F7}\x{26F8}\x{26FA}\x{2702}\x{2708}\x{2709}\x{270F}\x{2712}\x{2714}\x{2716}\x{271D}\x{2721}\x{2733}\x{2734}\x{2744}\x{2747}\x{2763}\x{27A1}\x{2934}\x{2935}\x{2B05}-\x{2B07}\x{2B1B}\x{2B1C}\x{2B55}\x{3030}\x{303D}\x{3297}\x{3299}\x{1F004}\x{1F170}\x{1F171}\x{1F17E}\x{1F17F}\x{1F202}\x{1F237}\x{1F321}\x{1F324}-\x{1F32C}\x{1F336}\x{1F37D}\x{1F396}\x{1F397}\x{1F399}-\x{1F39B}\x{1F39E}\x{1F39F}\x{1F3CD}\x{1F3CE}\x{1F3D4}-\x{1F3DF}\x{1F3F5}\x{1F3F7}\x{1F43F}\x{1F4FD}\x{1F549}\x{1F54A}\x{1F56F}\x{1F570}\x{1F573}\x{1F576}-\x{1F579}\x{1F587}\x{1F58A}-\x{1F58D}\x{1F5A5}\x{1F5A8}\x{1F5B1}\x{1F5B2}\x{1F5BC}\x{1F5C2}-\x{1F5C4}\x{1F5D1}-\x{1F5D3}\x{1F5DC}-\x{1F5DE}\x{1F5E1}\x{1F5E3}\x{1F5E8}\x{1F5EF}\x{1F5F3}\x{1F5FA}\x{1F6CB}\x{1F6CD}-\x{1F6CF}\x{1F6E0}-\x{1F6E5}\x{1F6E9}\x{1F6F0}\x{1F6F3}]|[\x{23E9}-\x{23EC}\x{23F0}\x{23F3}\x{25FD}\x{2693}\x{26A1}\x{26AB}\x{26C5}\x{26CE}\x{26D4}\x{26EA}\x{26FD}\x{2705}\x{2728}\x{274C}\x{274E}\x{2753}-\x{2755}\x{2757}\x{2795}-\x{2797}\x{27B0}\x{27BF}\x{2B50}\x{1F0CF}\x{1F18E}\x{1F191}-\x{1F19A}\x{1F201}\x{1F21A}\x{1F22F}\x{1F232}-\x{1F236}\x{1F238}-\x{1F23A}\x{1F250}\x{1F251}\x{1F300}-\x{1F320}\x{1F32D}-\x{1F335}\x{1F337}-\x{1F37C}\x{1F37E}-\x{1F384}\x{1F386}-\x{1F393}\x{1F3A0}-\x{1F3C1}\x{1F3C5}\x{1F3C6}\x{1F3C8}\x{1F3C9}\x{1F3CF}-\x{1F3D3}\x{1F3E0}-\x{1F3F0}\x{1F3F8}-\x{1F407}\x{1F409}-\x{1F414}\x{1F416}-\x{1F43A}\x{1F43C}-\x{1F43E}\x{1F440}\x{1F444}\x{1F445}\x{1F451}-\x{1F465}\x{1F46A}\x{1F479}-\x{1F47B}\x{1F47D}-\x{1F480}\x{1F484}\x{1F488}-\x{1F48E}\x{1F490}\x{1F492}-\x{1F4A9}\x{1F4AB}-\x{1F4FC}\x{1F4FF}-\x{1F53D}\x{1F54B}-\x{1F54E}\x{1F550}-\x{1F567}\x{1F5A4}\x{1F5FB}-\x{1F62D}\x{1F62F}-\x{1F634}\x{1F637}-\x{1F644}\x{1F648}-\x{1F64A}\x{1F680}-\x{1F6A2}\x{1F6A4}-\x{1F6B3}\x{1F6B7}-\x{1F6BF}\x{1F6C1}-\x{1F6C5}\x{1F6D0}-\x{1F6D2}\x{1F6D5}-\x{1F6D7}\x{1F6DD}-\x{1F6DF}\x{1F6EB}\x{1F6EC}\x{1F6F4}-\x{1F6FC}\x{1F7E0}-\x{1F7EB}\x{1F7F0}\x{1F90D}\x{1F90E}\x{1F910}-\x{1F917}\x{1F920}-\x{1F925}\x{1F927}-\x{1F92F}\x{1F93A}\x{1F93F}-\x{1F945}\x{1F947}-\x{1F976}\x{1F978}-\x{1F9B4}\x{1F9B7}\x{1F9BA}\x{1F9BC}-\x{1F9CC}\x{1F9D0}\x{1F9E0}-\x{1F9FF}\x{1FA70}-\x{1FA74}\x{1FA78}-\x{1FA7C}\x{1FA80}-\x{1FA86}\x{1FA90}-\x{1FAAC}\x{1FAB0}-\x{1FABA}\x{1FAC0}-\x{1FAC2}\x{1FAD0}-\x{1FAD9}\x{1FAE0}-\x{1FAE7}]/u', '', $text);
}

function error($error): void
{
    $obj['error'] = $error;
    json($obj);
    die;
}

function checkField($field, $def = def)
{
    global $PARAMS;
    if (($field == 'users' || $field == 'chats') && isset($PARAMS['exclude_peers'])) {
        return false;
    }
    if (!isset($PARAMS['fields'])) {
        return $def;
    }
    return in_array($field, explode(',', $PARAMS['fields']));
}

function checkCount($count, $def = 100): bool
{
    global $PARAMS;
    if (empty($PARAMS['limit'])) {
        return $count < $def;
    }
    return $count < (int) $PARAMS['limit'];
}

function isParamEmpty($param): bool
{
    global $PARAMS;
    return empty($PARAMS[$param]);
}

function checkParamEmpty($param): void
{
    if (isParamEmpty($param)) {
        error(['message' => "Required parameter '$param' is not set"]);
    }
}

function getParam($param, $def = false)
{
    global $PARAMS;
    if (!isset($PARAMS[$param])) {
        if ($def === false) {
            error(['message' => "Required parameter '$param' is not set"]);
        }
        return $def;
    }

    return $PARAMS[$param];
}

function addParamToArray(&$array, $param, $type = null): void
{
    global $PARAMS;
    if (!isset($PARAMS[$param])) {
        return;
    }
    $value = $PARAMS[$param];
    if ($type) {
        switch ($type) {
        case 'int':
            if (!is_numeric($value)) {
                error(['message' => "Given parameter '$param' is not integer"]);
            }
            $value = intval($value);
            break;
        case 'boolean':
            $value = strtolower($value);
            if ($value == 'true' || $value == '1') {
                $value = true;
            } elseif ($value == 'false' || $value == '0') {
                $value = false;
            } else {
                error(['message' => "Given parameter '$param' is not boolean"]);
            }
            break;
        }
    }
    $array[$param] = $value;
}

function checkAuth(): void
{
    if (!defined('user_checked')) {
        define('user_checked', 1);
    } else return;
    global $PARAMS;
    $user = $_SERVER['HTTP_X_MPGRAM_USER'] ?? $PARAMS['user'] ?? null;

    if (empty($user)
        || strlen($user) < 32 || strlen($user) > 200
        || str_contains($user, '\\')
        || str_contains($user, '/')
        || str_contains($user, '.')
        || str_contains($user, ';')
        || str_contains($user, ':')
        || str_contains($user, ' ')
        || !file_exists(sessionspath . $user . '.madeline')) {
        http_response_code(401);
        error(['message' => 'Invalid authorization']);
    }
}

function setupMadelineProto($user = null): void
{
    global $MP;
    global $PARAMS;
    if ($MP != null) {
        return;
    }
    if (!$user) {
        checkAuth();
        $user = $_SERVER['HTTP_X_MPGRAM_USER'] ?? $PARAMS['user'];
    }
    require_once 'vendor/autoload.php';
    $sets = new \danog\MadelineProto\Settings;
    $app = new \danog\MadelineProto\Settings\AppInfo;
    $app->setApiId(api_id);
    $app->setApiHash(api_hash);
    $app->setShowPrompt(false);

    $app->setAppVersion($_SERVER['HTTP_X_MPGRAM_APP_VERSION'] ?? 'api');
    if (isset($_SERVER['HTTP_X_MPGRAM_DEVICE'])) {
        $app->setDeviceModel($_SERVER['HTTP_X_MPGRAM_DEVICE']);
    }
    if (isset($_SERVER['HTTP_X_MPGRAM_SYSTEM'])) {
        $app->setSystemVersion($_SERVER['HTTP_X_MPGRAM_SYSTEM']);
    }
    $sets->setAppInfo($app);

    $logger = $sets->getLogger();
    $logger->setLevel(\danog\MadelineProto\Logger::LEVEL_NOTICE);

    $files = $sets->getFiles();
    $files->setUploadParallelChunks(8);
    $files->setDownloadParallelChunks(8);

    $peer = $sets->getPeer();
    $peer->setFullFetch(false);
    $peer->setCacheAllPeersOnStartup(false);

    $db = $sets->getDb();
    $db->setEnableMinDb(false);
    $db->setEnableUsernameDb(true);
    $db->setEnableFullPeerDb(false);
    $db->setEnablePeerInfoDb(!defined('ENABLE_PEER_DB') || ENABLE_PEER_DB);

    $c = $sets->getConnection();
    $c->setTimeout(10);
    $c->setRetry(false);
    $c->setMaxMediaSocketCount(3);

    try {
        $MP = new \danog\MadelineProto\API(sessionspath . $user . '.madeline', $sets);
    } catch (Exception $e) {
        http_response_code(401);
        error(['message' => "Failed to load session", 'stack_trace' => strval($e)]);
    }
}

function getId($a)
{
    if (is_int($a)) return $a;
    return $a['user_id'] ?? $a['chat_id'] ?? $a['channel_id'] ?? null;
}

function getAllDialogs($folder_id = -1): array
{
    global $MP;
    $p = ['limit' => 100, 'offset_date' => 0, 'offset_id' => 0, 'offset_peer' => ['_' => 'inputPeerEmpty'], 'count' => 0, 'hash' => 0];
    if ($folder_id != -1) {
        $p['folder_id'] = $folder_id;
    }
    $t = ['dialogs' => [0], 'count' => 1];
    $r = ['dialogs' => [], 'messages' => [], 'users' => [], 'chats' => []];
    $d = [];
    while ($p['count'] < $t['count']) {
        /** @noinspection PhpParamsInspection */
        $t = $MP->messages->getDialogs($p);
        $r['users'] = array_merge($r['users'], $t['users']);
        $r['chats'] = array_merge($r['chats'], $t['chats']);
        $r['messages'] = array_merge($r['messages'], $t['messages']);
        $last_peer = 0;
        $last_date = 0;
        $last_id = 0;
        $t['messages'] = array_reverse($t['messages'] ?? []);
        foreach (array_reverse($t['dialogs'] ?? []) as $dialog) {
            $id = $dialog['peer'];
            if (!isset($d[$id])) {
                $d[$id] = $dialog;
                $r['dialogs'][] = $dialog;
            }
            if (!$last_date) {
                if (!$last_peer) {
                    $last_peer = $id;
                }
                if (!$last_id) {
                    $last_id = $dialog['top_message'];
                }
                foreach ($t['messages'] as $message) {
                    if ($message['_'] !== 'messageEmpty' && $message['peer_id'] === $last_peer && $last_id === $message['id']) {
                        $last_date = $message['date'];
                        break;
                    }
                }
            }
        }
        if ($last_date) {
            $p['offset_date'] = $last_date;
            $p['offset_peer'] = $last_peer;
            $p['offset_id'] = $last_id;
            $p['count'] = count($d);
        } else {
            break;
        }
        if (!isset($t['count'])) {
            break;
        }
    }
    return $r;
}

function utflen($str): int
{
    return mb_strlen($str, 'utf-8');
}

function utfsubstr(string $s, $offset, $length = null): string
{
    $s = mb_convert_encoding($s, 'UTF-16');
    return mb_convert_encoding(substr($s, $offset << 1, $length === null ? null : ($length << 1)), 'UTF-8', 'UTF-16');
}

function findPeer($id, $r)
{
    if ((int) $id < 0) {
        if (!isset($r['chats'])) return null;
        foreach ($r['chats'] as $u) {
            if ($u['id'] != $id) continue;
            return $u;
        }
    } else if (isset($r['users'])) {
        foreach ($r['users'] as $u) {
            if ($u['id'] != $id) continue;
            return $u;
        }
    }
    return null;
}

function parsePeer($peer): string
{
//    global $v;
    $id = getId($peer) ?? error(['message' => 'Peer with null id detected']);
//    if ($v >= 13) {
//        return (int) $id;
//    }
    return strval($id);
}

function parseDialog($rawDialog): array
{
    global $v;
    $dialog = [];
    $dialog['id'] = parsePeer($rawDialog['peer']);
    if (($rawDialog['unread_count'] ?? 0) > 0) {
        $dialog[$v >= 5 ? 'unread' : 'unread_count'] = $rawDialog['unread_count'];
    }
    if ($rawDialog['pinned'] ?? false) {
        $dialog[$v >= 5 ? 'pin' : 'pinned'] = true;
    }
    if ($v >= 5 && ($rawDialog['unread_mentions_count'] ?? 0) > 0) {
        $dialog['mentions'] = $rawDialog['unread_mentions_count'];
    }
    if ($v >= 11) {
        if (($rawDialog['read_outbox_max_id'] ?? 0) > 0) {
            $dialog['read_out'] = $rawDialog['read_outbox_max_id'];
        }
        if (($rawDialog['read_inbox_max_id'] ?? 0) > 0) {
            $dialog['read_in'] = $rawDialog['read_inbox_max_id'];
        }
        if (isset($rawDialog['notify_settings']['mute_until'])) {
            $dialog['silent'] = $rawDialog['notify_settings']['mute_until'] != 0;
        }
    }
    return $dialog;
}

function parseUser($rawUser): array
{
    global $v;
//    if (!$rawUser) {
//        return false;
//    }
    $user = [];
    $user['id'] = strval($rawUser['id']);
    $user[$v < 5 ? 'first_name' : 'fn'] = removeEmoji($rawUser['first_name'] ?? null);
    $user[$v < 5 ? 'last_name' : 'ln'] = removeEmoji($rawUser['last_name'] ?? null);
    if (isset($rawUser['username']) || $v < 5) {
        $user[$v < 5 ? 'username' : 'name'] = $rawUser['username'] ?? null;
    }
    if ($v >= 5) {
        if (isset($rawUser['photo'])) $user['p'] = true;
        if ($rawUser['contact'] ?? false) $user['k'] = true;
        if ($rawUser['bot'] ?? false) $user['b'] = true;
        if (checkField('status') && isset($rawUser['status'])) {
            $user['s'] = $rawUser['status']['_'] == 'userStatusOnline';
            $user['w'] = $rawUser['status']['was_online'] ?? 0;
        }
    }
    return $user;
}

function parseChat($rawChat): array
{
    global $v;
    $chat = [];
    if ($v < 11) $chat['type'] = $rawChat['_'];
    $chat['id'] = strval($rawChat['id']);
    $chat[$v < 5 ? 'title' : 't'] = removeEmoji($rawChat['title'] ?? null);
    if (isset($rawChat['username']) || $v < 5) {
        $chat[$v < 5 ? 'username' : 'name'] = $rawChat['username'] ?? null;
    }
    if ($v >= 5) {
        if (isset($rawChat['photo'])) $chat['p'] = true;
        if ($rawChat['broadcast'] ?? false) $chat['c'] = true;
        if ($rawChat['forum'] ?? false) $chat['f'] = true;
        if ($rawChat['left'] ?? false) $chat['l'] = true;
    }
    return $chat;
}

function getCaptchaText($length): string
{
    $c = '0123456789abcdefghjkmnopqrstuvwxyz.#*';
    $l = strlen($c);
    $s = '';
    for ($i = 0; $i < $length; $i++) {
        $s .= $c[rand(0, $l - 1)];
    }
    return $s;
}

function parsePoll($out, $poll, $results): array
{
    if (isset($results['total_voters'])) {
        $out['voted'] = $results['total_voters'];
    }
    if (!empty($poll)) {
        $out['id'] = strval($poll['id']);
        $out['closed'] = $poll['closed'] ?? false;
        if ($poll['public_votes'] ?? false) {
            $out['public'] = true;
        }
        if ($poll['multiple_choice'] ?? false) {
            $out['multi'] = true;
        }
        if ($poll['quiz'] ?? false) {
            $out['quiz'] = true;
        }
        if (isset($poll['question']['text'])) {
            $out['text'] = $poll['question']['text'];
        } else {
            $out['text'] = $poll['question'] ?? '';
        }
    }
    $out['options'] = [];
    foreach ($results['results'] ?? $poll['answers'] ?? [] as $k => $v) {
        $option = [];
        if (!empty($poll)) {
            $t = $poll['answers'][$k]['text'];
            if (isset($t['text'])) {
                $option['text'] = $t['text'];
            } else {
                $option['text'] = $t;
            }
        }
        if ($v['chosen'] ?? false) {
            $option['chosen'] = true;
        }
        if ($v['correct'] ?? false) {
            $option['correct'] = true;
        }
        if (isset($v['voters'])) {
            $option['voters'] = $v['voters'];
        }
        $option['data'] = base64_encode($v['option']);
        $out['options'][] = $option;
    }
    return $out;
}

function parseMessage($rawMessage, $media = false, $short = false): array
{
    global $v;
    $message = [];
    //$message['raw'] = $rawMessage;
    $message['id'] = $rawMessage['id'] ?? null;
    $message['date'] = $rawMessage['date'] ?? null;
    if (isset($rawMessage['message'])) {
        $t = $rawMessage['message'];
        if ($short) {
            if (utflen($t) > 150) {
                $t = trim(utfsubstr($t, 0, 150)) . '..';
            }
        } else if ($v >= 5 && isset($rawMessage['entities']) && count($rawMessage['entities']) != 0) {
            $message['entities'] = $rawMessage['entities'];
        }
        $message['text'] = $t;
    }
    if (isset($rawMessage['out'])) $message['out'] = $rawMessage['out'];
    if (isset($rawMessage['peer_id'])) {
        $message['peer_id'] = parsePeer($rawMessage['peer_id']);
    }
    if (isset($rawMessage['from_id'])) {
        $message['from_id'] = parsePeer($rawMessage['from_id']);
    }
    if (isset($rawMessage['fwd_from'])) {
        $rawFwd = $rawMessage['fwd_from'];
        $fwd = [];
        if (isset($rawFwd['from_id'])) {
            $fwd['from_id'] = parsePeer($rawFwd['from_id']);
        }
        if (isset($rawFwd['date'])) {
            $fwd['date'] = $rawFwd['date'];
        }
        if (isset($rawFwd['saved_from_msg_id']) || isset($rawFwd['channel_post'])) {
            $fwd['msg'] = $rawFwd['saved_from_msg_id'] ?? $rawFwd['channel_post'];
        }
        if (isset($rawFwd['saved_from_peer'])) {
            $fwd['peer'] = parsePeer($rawFwd['saved_from_peer']);
        }
        if (isset($rawFwd['from_name'])) {
            $fwd['from_name'] = removeEmoji($rawFwd['from_name']);
        }
        if (isset($rawFwd['saved_out'])) {
            $fwd['s'] = true;
        }
        $message['fwd'] = $fwd;
    }
    if (isset($rawMessage['media'])) {
        if (!$media && $v < 9) {
            // media is disabled
            $message['media'] = $v < 5 ? ['_' => 0] : null;
        } else {
            $rawMedia = $rawMessage['media'];
            $typeonly = !$media;
            $media = [];
            if (isset($rawMedia['photo'])) {
                $media['type'] = 'photo';
                if (isset($rawMedia['photo']['id'])) {
                    $media['id'] = strval($rawMedia['photo']['id']);
                }
                $media['date'] = $rawMedia['photo']['date'] ?? null;
                if ($v >= 9 && isset($rawMedia['photo']['sizes'])) {
                    foreach ($rawMedia['photo']['sizes'] as $size) {
                        $media['w'] = max($media['w'] ?? 0, $size['w'] ?? 0);
                        $media['h'] = max($media['h'] ?? 0, $size['h'] ?? 0);
                    }
                }
            } elseif (isset($rawMedia['document'])) {
                $media['type'] = 'document';
                $media['id'] = strval($rawMedia['document']['id']);
                if (isset($rawMedia['document']['date'])) $media['date'] = $rawMedia['document']['date'];
                $media['size'] = $rawMedia['document']['size'] ?? null;
                $media['mime'] = $rawMedia['document']['mime_type'] ?? null;
                $media['thumb'] = isset($rawMedia['document']['thumbs']);
                if (isset($rawMedia['document']['attributes'])) {
                    foreach ($rawMedia['document']['attributes'] as $attr) {
                        if ($attr['_'] == 'documentAttributeFilename') {
                            $media['name'] = $attr['file_name'];
                        }
                        if ($attr['_'] == 'documentAttributeAudio') {
                            $audio = [];
                            $audio['voice'] = $attr['voice'] ?? false;
                            if (isset($attr['waveform']) && $v >= 10) {
                                $audio['wave'] = $attr['waveform'];
                            }
                            $audio['time'] = $attr['duration'] ?? false;
                            if (isset($attr['title'])) {
                                $audio['title'] = $attr['title'];
                                if (isset($attr['performer'])) {
                                    $audio['artist'] = $attr['performer'];
                                }
                            }
                            $media['audio'] = $audio;
                        }
                        if ($v >= 10 && $attr['_'] == 'documentAttributeImageSize') {
                            $media['w'] = max($media['w'] ?? 0, $attr['w'] ?? 0);
                            $media['h'] = max($media['h'] ?? 0, $attr['h'] ?? 0);
                        }
                    }
                }
            } elseif (isset($rawMedia['webpage'])) {
                $media['type'] = 'webpage';
                $media['name'] = $rawMedia['webpage']['site_name'] ?? null;
                $media['url'] = $rawMedia['webpage']['url'] ?? null;
                $media['title'] = $rawMedia['webpage']['title'] ?? null;
            } elseif (isset($rawMedia['geo'])) {
                $media['type'] = 'geo';
                $media['lat'] = str_replace(',', '.', strval($rawMedia['geo']['lat'])) ?? null;
                $media['long'] = str_replace(',', '.', strval($rawMedia['geo']['long'])) ?? null;
            } elseif (isset($rawMedia['poll'])) {
                $media['type'] = 'poll';
                if ($v >= 11) {
                    $media = parsePoll($media, $rawMedia['poll'], $rawMedia['results']);
                }
            } else {
                // TODO
                $media['type'] = 'undefined';
                $media['_'] = $rawMedia['_'];
            }
            if ($typeonly) {
                $message['media'] = ['type' => $media['type'], 'hide' => 1];
            } else {
                $message['media'] = $media;
            }
        }
    }
    if (isset($rawMessage['action'])) {
        $rawAction = $rawMessage['action'];
        $action = ['_' => substr($rawAction['_'], 13)];
        if (isset($rawAction['user_id']) || isset($rawAction['users'])) {
            $action['user'] = $rawAction['user_id'] ?? $rawAction['users'][0] ?? null;
        }
        if (isset($rawAction['title'])) {
            $action['t'] = $rawAction['title'];
        }
        $message['act'] = $action;
    }
    if (isset($rawMessage['reply_to'])) {
        $rawReply = $rawMessage['reply_to'];
        $reply = [];
        $reply[$v < 5 ? 'msg' : 'id'] = $rawReply['reply_to_msg_id'] ?? null;
        if ($v >= 10 && isset($rawReply['reply_to_top_id'])) $reply['top'] = $rawReply['reply_to_msg_id'];
        if (isset($rawReply['reply_to_peer_id'])) $reply['peer'] = parsePeer($rawReply['reply_to_peer_id']);
        if (isset($rawReply['quote_text'])) $reply['quote'] = $rawReply['quote_text'];
        if ($v >= 5 && !$short && isset($reply['id'])) {
            try {
                global $MP;
                $peer = $message['peer_id'];
                $rawReplyMsg = (int) $peer < 0 ?
                    $MP->channels->getMessages(channel: $peer, id: [$reply['id']]) :
                    $MP->messages->getMessages(id: [$reply['id']]);
                if ($rawReplyMsg && isset($rawReplyMsg['messages'][0])) {
                    $reply['msg'] = parseMessage($rawReplyMsg['messages'][0], false, true);
                }
            } catch (Exception) {}
        }
        $message['reply'] = $reply;
    }
    if ($v >= 5) {
        if (isset($rawMessage['grouped_id'])) $message['group'] = $rawMessage['grouped_id'];

        if ($media && isset($rawMessage['reply_markup'])) {
            $rows = $rawMessage['reply_markup']['rows'] ?? [];
            if ($rawMessage['reply_markup']['single_use'] ?? false) {
                $message['once'] = true;
            }
            $markup = [];
            foreach ($rows as $row) {
                $markupRow = [];
                foreach ($row['buttons'] ?? [] as $button) {
                    $r = ['text' => $button['text'] ?? ''];
                    if (isset($button['data'])) {
                        $r['data'] = base64_encode($button['data']);
                    } else if (isset($button['url'])) {
                        $r['url'] = $button['url'];
                    }
                    $markupRow[] = $r;
                }
                $markup[] = $markupRow;
            }

            $message['markup'] = $markup;
        }
    }
    if ($v >= 7 && isset($rawMessage['edit_date']) && !($rawMessage['edit_hide'] ?? false)) {
        $message['edit'] = $rawMessage['edit_date'];
    }
    if ($v >= 8) {
        if ($rawMessage['silent'] ?? false) {
            $message['silent'] = true;
        }
        if ($rawMessage['replies']['comments'] ?? false) {
            $comments = [];
            $comments['count'] = $rawMessage['replies']['replies'] ?? 0;
            $comments['peer'] = $rawMessage['replies']['channel_id'];
            if (isset($rawMessage['replies']['read_max_id'])) {
                $comments['read'] = $rawMessage['replies']['read_max_id'];
            }
            $message['comments'] = $comments;
        }
        if ($rawMessage['mentioned'] ?? false) {
            $message['mention'] = true;
        }
    }
    if ($v >= 10 && isset($rawMessage['reactions'])) {
        if ($v >= 14) {
            $message['reacts'] = [];
            foreach (($rawMessage['reactions']['results'] ?? []) as $react) {
                $r = ['count' => ($react['count'] ?? 0)];
                if ($react['_'] == 'reactionPaid') {
                    $r['paid'] = true;
                } else if (isset($react['document_id'])) {
                    $r['id'] = $react['document_id'];
                } else if (isset($react['emoticon'])) {
                    $r['e'] = $react['emoticon'];
                }
                $message['reacts'][] = $r;
            }
        } else {
            $count = 0;
            foreach (($rawMessage['reactions']['results'] ?? []) as $react) {
                $count += $react['count'] ?? 0;
            }
            $message['reacts']['count'] = $count;
        }
    }
    //$message['raw'] = $rawMessage;
    return $message;
}

try {
    // Sanity checks
    if (!defined('sessionspath')
        || empty(sessionspath) || sessionspath == '/'
        || !defined('api_id')
        || !defined('api_hash')
        || api_id == 0 || api_hash == '') {
        error(['message' => "Bad server configuration"]);
    }

    if (!defined('ENABLE_API') || !ENABLE_API) {
        error(['message' => "API is disabled"]);
    }
    global $MP;
    // Parameters
    $PARAMS = [];
    if (count($_GET) > 0) {
        $PARAMS = array_merge($PARAMS, $_GET);
    }
    if (count($_POST) > 0) {
        $PARAMS = array_merge($PARAMS, $_POST);
    }
    if (count($PARAMS) == 0) {
        error(['message' => "No parameters set"]);
    }
    if (isset($_COOKIE['user'])) {
        $PARAMS['user'] = $_COOKIE['user'];
    }
    if (!isset($PARAMS['method'])) {
        error(['message' => "No method set"]);
    }
    checkParamEmpty('v');
    $v = (int) $PARAMS['v'];
    if ($v < MIN_API_VERSION || $v > API_VERSION) {
        error(['message' => "Unsupported API version"]);
    }
    $METHOD = $PARAMS['method'];
    switch ($METHOD) {
    case 'getCaptchaImg':
        if (!defined('ENABLE_LOGIN_API') || !ENABLE_LOGIN_API) {
            http_response_code(403);
            error(['message' => "Login API is disabled"]);
        }
        checkParamEmpty('captcha_id');
        session_id('API' . $PARAMS['captcha_id']);
        session_start(['use_cookies' => '0']);
        if (empty($_SESSION['captcha_key'])) {
            error(['message' => 'Captcha id expired']);
        }
        $c = getCaptchaText(rand(6, 10));
        $_SESSION['captcha_key'] = $c;
        session_write_close();
        /** @noinspection PhpComposerExtensionStubsInspection */
        $img = imagecreatetruecolor(120, 40);
        /** @noinspection PhpComposerExtensionStubsInspection */
        imagefill($img, 0, 0, -1);
        /** @noinspection PhpComposerExtensionStubsInspection */
        imagestring($img, rand(4, 10), rand(0, 30), rand(0, 20), $c, 0x000000);
        header("Cache-Control: no-store, no-cache, must-revalidate");
        header('Content-type: image/png');
        /** @noinspection PhpComposerExtensionStubsInspection */
        imagepng($img);
        /** @noinspection PhpComposerExtensionStubsInspection */
        break;
        /** @noinspection PhpMissingBreakStatementInspection */
    case 'initLogin':
        if (!isParamEmpty('user')) {
            error(['message' => 'Authorized']);
        }
    case 'phoneLogin':
        if ($v < MIN_LOGIN_API_VERSION) {
            http_response_code(403);
            error(['message' => "Unsupported API version"]);
        }
        if (!defined('ENABLE_LOGIN_API') || !ENABLE_LOGIN_API) {
            http_response_code(403);
            error(['message' => "Login API is disabled"]);
        }
        if (defined('INSTANCE_PASSWORD') && INSTANCE_PASSWORD !== null) {
            $ipass = $_SERVER['HTTP_X_MPGRAM_INSTANCE_PASSWORD'] ?? null;
            if ($ipass != null) {
                if ($ipass != INSTANCE_PASSWORD) {
                    http_response_code(403);
                    error(['message' => "Wrong instance password"]);
                }
            } else {
                http_response_code(403);
                error(['message' => "Instance password is required"]);
            }
        }
        $id = $PARAMS['captcha_id'] ?? md5(random_bytes(200));
        session_id('API' . $id);
        session_start(['use_cookies' => '0']);
        if (!isset($PARAMS['captcha_id']) || !isset($PARAMS['captcha_key'])) {
            $c = getCaptchaText(rand(6, 10));
            $_SESSION['captcha_key'] = $c;
            json(['res' => 'need_captcha', 'captcha_id' => $id]);
            session_write_close();
            die;
        }
        if (isParamEmpty('qr')) checkParamEmpty('phone');
        if (empty($_SESSION['captcha_key'])) {
            unset($_SESSION['captcha_key']);
            $c = getCaptchaText(rand(6, 10));
            $_SESSION['captcha_key'] = $c;
            json(['res' => 'captcha_expired', 'captcha_id' => $id]);
            session_write_close();
            die;
        }
        if (strtolower($PARAMS['captcha_key']) != $_SESSION['captcha_key']) {
            unset($_SESSION['captcha_key']);
            $c = getCaptchaText(rand(6, 10));
            $_SESSION['captcha_key'] = $c;
            json(['res' => 'wrong_captcha', 'captcha_id' => $id]);
            session_write_close();
            die;
        }
        unset($_SESSION['captcha_key']);
        session_write_close();

        if (function_exists('apcu_enabled') && apcu_enabled()) {
            if (defined('LOGIN_REQUESTS_BY_IP')) {
                $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                    $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
                }
                $ip = hash('sha384', $ip);

                /** @noinspection PhpComposerExtensionStubsInspection */
                $a = apcu_fetch($ip);
                if ($a === false) {
                    /** @noinspection PhpComposerExtensionStubsInspection */
                    apcu_store($ip, 1, 86400);
                } else if ($a >= LOGIN_REQUESTS_BY_IP) {
                    error(['message' => "Too many login requests. Try again later."]);
                } else {
                    /** @noinspection PhpComposerExtensionStubsInspection */
                    apcu_inc($ip);
                }
            }
            if (defined('LOGIN_TOTAL_DAILY_LIMIT')) {
                /** @noinspection PhpComposerExtensionStubsInspection */
                $a = apcu_fetch('daily_logins');
                if ($a === false) {
                    /** @noinspection PhpComposerExtensionStubsInspection */
                    apcu_store('daily_logins', 1, 86400);
                } else if ($a >= LOGIN_TOTAL_DAILY_LIMIT) {
                    error(['message' => "Too many login requests today. Try again later."]);
                } else {
                    /** @noinspection PhpComposerExtensionStubsInspection */
                    apcu_inc('daily_logins');
                }
            }
        }

        $phone = getParam('phone', 'qr');
        $user = $_SERVER['HTTP_X_MPGRAM_USER'] ?? $PARAMS['user'] ?? null;
        // generate user id
        if ($user === null) {
            $user = rtrim(strtr(base64_encode(hash('sha384', sha1(md5($phone . rand(0, 1000) . random_bytes(6))) . random_bytes(30), true)), '+/', '-_'), '=');
        }
        setupMadelineProto($user);
        try {
            if ($METHOD == 'initLogin' && !isParamEmpty('qr')) {
                $a = $MP->qrLogin();
                json(['user' => $user, 'res' => 'qr', 'text' => base64_encode($a->{'link'})]);
            } else {
                $a = $MP->phoneLogin($phone);
                json(['user' => $user, 'res' => 'code_sent', 'phone_code_hash' => $a['phone_code_hash'] ?? null]);
            }
        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'PHONE_NUMBER_INVALID')) {
                json(['user' => $user, 'res' => 'phone_number_invalid']);
            } else {
                json(['user' => $user, 'res' => 'exception', 'message' => $e->getMessage()]);
            }
        }
        break;
    case 'resendCode':
        if ($v < MIN_LOGIN_API_VERSION) {
            http_response_code(403);
            error(['message' => "Unsupported API version"]);
        }
        if (!defined('ENABLE_LOGIN_API') || !ENABLE_LOGIN_API) {
            http_response_code(403);
            error(['message' => "Login API is disabled"]);
        }
        checkParamEmpty('phone');
        checkParamEmpty('hash');
        checkAuth();
        setupMadelineProto();

        $MP->auth->resendCode(phone_number: $PARAMS['phone'], phone_code_hash: $PARAMS['hash']);
        json(['res' => 1]);
        break;
    case 'completePhoneLogin':
    case 'qrLogin':
        if ($v < MIN_LOGIN_API_VERSION) {
            http_response_code(403);
            error(['message' => "Unsupported API version"]);
        }
        if (!defined('ENABLE_LOGIN_API') || !ENABLE_LOGIN_API) {
            http_response_code(403);
            error(['message' => "Login API is disabled"]);
        }
        checkAuth();
        setupMadelineProto();
        try {
            $a = null;
            $hash = null;
            if ($METHOD == 'qrLogin') {
                $a = $MP->qrLogin();
                if ($a) {
                    json(['res' => 'qr', 'text' => base64_encode($a->{'link'})]);
                    break;
                } else if ($MP->getAuthorization() === \danog\MadelineProto\API::WAITING_PASSWORD) {
                    $a = ['_' => 'account.password'];
                }
            } else {
                checkParamEmpty('code');
                $a = $MP->completePhoneLogin($PARAMS['code']);
                $hash = $a['phone_code_hash'] ?? null;
            }
            if (isset($a['_']) && $a['_'] === 'account.noPassword') {
                json(['res' => 'no_password', 'phone_code_hash' => $hash]);
            } elseif (isset($a['_']) && $a['_'] === 'account.password') {
                json(['res' => 'password', 'phone_code_hash' => $hash]);
            } elseif (isset($a['_']) && $a['_'] === 'account.needSignup') {
                json(['res' => 'need_signup', 'phone_code_hash' => $hash]);
            } else {
                json(['res' => 1, 'phone_code_hash' => $hash]);
            }
        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'PHONE_CODE_INVALID')) {
                json(['res' => 'phone_code_invalid']);
            } elseif (str_contains($e->getMessage(), 'PHONE_CODE_EXPIRED')) {
                json(['res' => 'phone_code_expired']);
            } elseif (str_contains($e->getMessage(), 'AUTH_RESTART')) {
                json(['res' => 'auth_restart']);
            } else {
                error(['message' => $e->getMessage()]);
            }
        }
        break;
    case 'complete2faLogin':
        // TODO password encryption
        if ($v < MIN_LOGIN_API_VERSION) {
            http_response_code(403);
            error(['message' => "Unsupported API version"]);
        }
        if (!defined('ENABLE_LOGIN_API') || !ENABLE_LOGIN_API) {
            http_response_code(403);
            error(['message' => "Login API is disabled"]);
        }
        checkParamEmpty('password');
        checkAuth();
        setupMadelineProto();
        try {
            $MP->complete2faLogin($PARAMS['password']);
            json(['res' => 1]);
        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'PASSWORD_HASH_INVALID')) {
                json(['res' => 'password_hash_invalid']);
            } else {
                error(['message' => $e->getMessage()]);
            }
        }
        break;
    case 'getServerTimeOffset':
        $dtz = new DateTimeZone(date_default_timezone_get());
        $t = new DateTime('now', $dtz);
        $tof = $dtz->getOffset($t);
        json(['res' => $tof]);
        break;
    // Authorized methods
    case 'completeSignup':
        //checkParamEmpty('first_name');
        //checkParamEmpty('last_name');
        //checkAuth();
        //setupMadelineProto();
        //try {
        //    $MP->completeSignup($PARAMS['first_name'], $PARAMS['last_name']);
        //    json(['result' => 1]);
        //} catch(Exception $e) {
        //    json(['result' => 'exception', 'message' => $e->getMessage()]);
        //}
        json(['res' => 0]);
        break;
    case 'checkAuth':
        checkAuth();
        setupMadelineProto();
        json(['res' => '1']);
        break;
    case 'logout': // v11
        checkAuth();
        $user = $_SERVER['HTTP_X_MPGRAM_USER'] ?? $PARAMS['user'];

        if (!isParamEmpty('s')) {
            try {
                setupMadelineProto();
                $MP->logout();
                $MP->stop();
            } catch (Exception) {}
        }

        $session = sessionspath . $user . '.madeline';
        if (is_dir($session)) {
            $files = scandir($session);
            foreach ($files as $file) {
                if ($file == '.' || $file == '..') continue;
                try {
                    unlink($session.DIRECTORY_SEPARATOR.$file);
                } catch (Exception) {}
            }
            try {
                rmdir($session);
            } catch (Exception) {}
        } else {
            // old madeline sessions
            try {
                unlink($session.'callback.ipc');
            } catch (Exception) {}
            try {
                unlink($session.'.ipcState');
            } catch (Exception) {}
            try {
                unlink($session.'.ipc');
            } catch (Exception) {}
            try {
                unlink($session.'.lightState.php');
            } catch (Exception) {}
            try {
                unlink($session.'.safe.php');
            } catch (Exception) {}
            try {
                unlink($session);
            } catch (Exception) {}
        }

        json(['res' => '1']);
        break;
    case 'getDialogs':
        checkAuth();
        setupMadelineProto();

        function cmp($a, $b): int
        {
            global $rawData;
            $ma = $a['message'] ?? null;
            $mb = $b['message'] ?? null;
            if ($ma == null || $mb == null) {
                foreach ($rawData['messages'] as $m) {
                    if (getId($m['peer_id']) == ($a['id'] ?? $a['peer'])) {
                        $ma = $m;
                    }
                    if (getId($m['peer_id']) == ($b['id'] ?? $b['peer'])) {
                        $mb = $m;
                    }
                    if ($ma !== null && $mb !== null) break;
                }
            }
            if ($ma === null || $mb === null || $ma['date'] == $mb['date']) {
                return 0;
            }
            if (($a['pinned'] ?? false) && !($b['pinned'] ?? false)) {
                return -1;
            }
            return ($ma['date'] > $mb['date']) ? -1 : 1;
        }

        $f = $v < 5 ? null : getParam('f', null);
        $rawData = null;

        $p = [];
        addParamToArray($p, 'offset_id', 'int');
        addParamToArray($p, 'offset_date', 'int');
        addParamToArray($p, 'offset_peer');
        addParamToArray($p, 'limit', 'int');
        $sort = $v < 5 || $f === null;
        if ($f !== null) {
            if ((int) $f == 1) {
                $p['folder_id'] = 1;
                /** @noinspection PhpParamsInspection */
                $rawData = $MP->messages->getDialogs($p);
            } else if ((int) $f > 1) {
                $sort = false;
                $fid = (int) $f;
                unset($f);
                $folders = $MP->messages->getDialogFilters();
                if (($folders['_'] ?? '') == 'messages.dialogFilters')
                    $folders = $folders['filters'];
                $folder = null;
                foreach ($folders as $f) {
                    if (!isset($f['id']) || $f['id'] != $fid) continue;
                    $folder = $f;
                    break;
                }
                if ($folder == null) {
                    error(['message' => 'Folder not found']);
                }
                unset($folders);
                $rawData = getAllDialogs();
                $dialogs = [];
                $all = $rawData['dialogs'];
                foreach ($rawData['messages'] as $m) {
                    foreach ($all as $k => $d) {
                        if ($m['peer_id'] != $d['peer']) continue;
                        $all[$k]['message'] = $m;
                        break;
                    }
                }
                if ($folder['contacts'] || $folder['non_contacts']) {
                    $contacts = $MP->contacts->getContacts()['contacts'];
                    foreach ($all as $d) {
                        if ($d['peer'] < 0) continue;
                        $found = false;
                        foreach ($contacts as $c) {
                            if ($d['peer'] != getId($c)) continue;
                            $found = true;
                            if ($folder['contacts']) $dialogs[] = $d;
                            break;
                        }
                        if ($found || $folder['non_contacts']) continue;
                        if (!in_array($d, $dialogs)) $dialogs[] = $d;
                    }
                    unset($contacts);
                }
                if ($folder['groups']) {
                    foreach ($all as $d) {
                        $peer = $d['peer'];
                        if ($peer > 0) continue;
                        foreach ($rawData['chats'] as $c) {
                            if ($c['id'] != $peer) continue;
                            if (!($c['broadcast'] ?? false) && !in_array($d, $dialogs))
                                $dialogs[] = $d;
                            break;
                        }
                    }
                }
                if ($folder['broadcasts']) {
                    foreach ($all as $d) {
                        $peer = $d['peer'];
                        if ($peer > 0) continue;
                        foreach ($rawData['chats'] as $c) {
                            if ($c['id'] != $peer) continue;
                            if (($c['broadcast'] ?? false) && !in_array($d, $dialogs))
                                $dialogs[] = $d;
                            break;
                        }
                    }
                }
                if ($folder['bots']) {
                    foreach ($all as $d) {
                        $peer = $d['peer'];
                        if ($peer < 0) continue;
                        foreach ($rawData['users'] as $u) {
                            if ($u['id'] != $peer) continue;
                            if (($u['bot'] ?? false) && !in_array($d, $dialogs))
                                $dialogs[] = $d;
                            break;
                        }
                    }
                }
                if (count($folder['exclude_peers']) > 0) {
                    foreach ($folder['exclude_peers'] as $p) {
                        $p = getId($p);
                        foreach ($dialogs as $idx => $d) {
                            if ($d['peer'] != $p) continue;
                            unset($dialogs[$idx]);
                            break;
                        }
                    }
                }
                if ($folder['exclude_archived']) {
                    foreach ($dialogs as $idx => $d) {
                        if (!isset($d['folder_id']) || $d['folder_id'] != 1) continue;
                        unset($dialogs[$idx]);
                    }
                }
                if ($folder['exclude_read']) {
                    foreach ($dialogs as $idx => $d) {
                        if (!isset($d['unread_count']) || $d['unread_count'] > 0) continue;
                        unset($dialogs[$idx]);
                    }
                }
                if (count($folder['include_peers']) > 0) {
                    foreach ($folder['include_peers'] as $p) {
                        $p = getId($p);
                        foreach ($all as $d) {
                            if ($d['peer'] != $p) continue;
                            if (!in_array($d, $dialogs)) $dialogs[] = $d;
                            break;
                        }
                    }
                }
                usort($dialogs, 'cmp');
                if (count($folder['pinned_peers']) > 0) {
                    $pinned = [];
                    foreach ($folder['pinned_peers'] as $p) {
                        $p = getId($p);
                        foreach ($all as $d) {
                            if ($d['peer'] != $p) continue;
                            if (in_array($d, $dialogs)) {
                                unset($dialogs[array_search($d, $dialogs)]);
                            }
                            $pinned[] = $d;
                            break;
                        }
                    }
                    $dialogs = array_merge($pinned, $dialogs);
                    unset($pinned);
                }
                $rawData['dialogs'] = $dialogs;
                unset($all);
            } else {
                $p['folder_id'] = (int) $f;
                /** @noinspection PhpParamsInspection */
                $rawData = $MP->messages->getDialogs($p);
            }
        } else {
            /** @noinspection PhpParamsInspection */
            $rawData = $MP->messages->getDialogs($p);
        }
        $res = [];
        if (checkField('raw') === true) {
            $res['raw'] = $rawData;
        }
        if (isset($rawData['count'])) $res['count'] = $rawData['count'];
        $dialogPeers = [];
        $senderPeers = [];
        $messages = [];
        if (checkField('dialogs', true)) {
            foreach ($rawData['messages'] as $rawMessage) {
                $message = parseMessage($rawMessage, $PARAMS['media'] ?? false, $v < 5 ? false : ($PARAMS['text'] ?? true));
                $messages[strval($message['peer_id'])] = $message;
            }
            $res['dialogs'] = [];
            foreach ($rawData['dialogs'] as $rawDialog) {
                $dialog = parseDialog($rawDialog);
                $res['dialogs'][] = $dialog;
            }
            if ($sort) usort($res['dialogs'], 'cmp');
            for ($i = count($rawData['dialogs']) - 1; $i >= 0; $i--) {
                if (!checkCount($i)) {
                    unset($res['dialogs'][$i]);
                } else {
                    $id = $res['dialogs'][$i]['id'];
                    $dialogPeers[] = $id;
                    if (!isset($messages[$id]) || !isset($messages[$id]['from_id'])) {
                        continue;
                    }
                    $fid = strval($messages[$id]['from_id']);
                    if ($fid == $id) {
                        continue;
                    }
                    $senderPeers[] = $fid;
                }
            }
        }
        if (checkField('users', true)) {
            $res['users'] = [];
            foreach ($rawData['users'] as $rawUser) {
                $id = strval($rawUser['id']);
                if (isset($res['users'][$id])
                    || (count($dialogPeers) != 0 && !in_array($id, $dialogPeers) && !in_array($id, $senderPeers)))
                    continue;
                $res['users'][$id] = parseUser($rawUser);
            }
        }
        if (checkField('chats', true)) {
            $res['chats'] = [];
            foreach ($rawData['chats'] as $rawChat) {
                $id = strval($rawChat['id']);
                if (isset($res['chats'][$id])
                    || (count($dialogPeers) != 0 && !in_array($id, $dialogPeers) && !in_array($id, $senderPeers)))
                    continue;
                $res['chats'][$id] = parseChat($rawChat);
            }
        }
        if (checkField('messages', true)) {
            if ($v < 5) {
                $res['messages'] = [];
                $res['messages']['-1'] = 0;
                foreach ($messages as $message) {
                    $id = $message['peer_id'];
                    if (count($dialogPeers) != 0 && !in_array($id, $dialogPeers)) continue;
                    $res['messages'][$id] = $message;
                }
            } else {
                $l = count($res['dialogs']);
                foreach ($messages as $message) {
                    $id = $message['peer_id'];
                    if (count($dialogPeers) != 0 && !in_array($id, $dialogPeers)) continue;
                    $idx = null;
                    for ($i = 0; $i < $l; $i++) {
                        if ($res['dialogs'][$i]['id'] != strval($id)) continue;
                        $idx = $i;
                        break;
                    }
                    if ($idx === null) continue;
                    unset($message['peer_id']);
                    $res['dialogs'][$idx]['msg'] = $message;
                }
            }
        }

        if (isset($res['users']) && empty($res['users'])) {
            unset($res['users']);
        }
        if (isset($res['chats']) && empty($res['chats'])) {
            unset($res['chats']);
        }
        json($res);
        break;
    case 'getAllDialogs':
        checkAuth();
        setupMadelineProto();
        $rawData = getAllDialogs();
        $res = [];
        if (checkField('raw') === true) {
            $res['raw'] = $rawData;
        }
        $dialogPeers = [];
        $senderPeers = [];
        $messages = [];
        if (checkField('dialogs')) {
            foreach ($rawData['messages'] as $rawMessage) {
                $message = parseMessage($rawMessage);
                $messages[strval($message['peer_id'])] = $message;
            }
            $res['dialogs'] = [];
            foreach ($rawData['dialogs'] as $rawDialog) {
                $dialog = parseDialog($rawDialog);
                $res['dialogs'][] = $dialog;
            }
            function cmp($a, $b): int
            {
                global $rawData;
                $ma = null;
                $mb = null;
                foreach ($rawData['messages'] as $m) {
                    if (getId($m['peer_id']) == $a['id']) {
                        $ma = $m;
                    }
                    if (getId($m['peer_id']) == $b['id']) {
                        $mb = $m;
                    }
                    if ($ma !== null && $mb !== null) break;
                }
                if ($ma === null || $mb === null || $ma['date'] == $mb['date']) {
                    return 0;
                }
                if ($a['pinned'] && !$b['pinned']) {
                    return -1;
                }
                return ($ma['date'] > $mb['date']) ? -1 : 1;
            }

            usort($res['dialogs'], 'cmp');
            for ($i = count($rawData['dialogs']) - 1; $i >= 0; $i--) {
                if (!checkCount($i)) {
                    unset($res['dialogs'][$i]);
                } else {
                    $id = $res['dialogs'][$i]['id'];
                    $dialogPeers[] = $id;
                    if (!isset($messages[$id]) || !isset($messages[$id]['from_id'])) {
                        continue;
                    }
                    $fid = strval($messages[$id]['from_id']);
                    if ($fid == $id) {
                        continue;
                    }
                    $senderPeers[] = $fid;
                }
            }
        }
        if (checkField('users')) {
            $res['users'] = [];
            foreach ($rawData['users'] as $rawUser) {
                $id = strval($rawUser['id']);
                if (isset($res['users'][$id])
                    || (count($dialogPeers) != 0 && !in_array($id, $dialogPeers) && !in_array($id, $senderPeers)))
                    continue;
                $res['users'][$id] = parseUser($rawUser);
            }
        }
        if (checkField('chats')) {
            $res['chats'] = [];
            foreach ($rawData['chats'] as $rawChat) {
                $id = strval($rawChat['id']);
                if (isset($res['chats'][$id])
                    || (count($dialogPeers) != 0 && !in_array($id, $dialogPeers) && !in_array($id, $senderPeers)))
                    continue;
                $res['chats'][$id] = parseChat($rawChat);
            }
        }
        if (checkField('messages', false) && $v < 5) {
            $res['messages'] = [];
            $res['messages']['-1'] = 0;
            foreach ($messages as $message) {
                $id = $message['peer_id'];
                if (count($dialogPeers) != 0 && !in_array($id, $dialogPeers)) continue;
                $res['messages'][$id] = $message;
            }
        }
        if (isset($res['users']) && empty($res['users'])) {
            unset($res['users']);
        }
        if (isset($res['chats']) && empty($res['chats'])) {
            unset($res['chats']);
        }
        json($res);
        break;
    case 'getHistory':
    case 'searchMessages':
    case 'getMessages':
        checkParamEmpty('peer');
        checkAuth();
        setupMadelineProto();
        $p = [];
        addParamToArray($p, 'peer');

        $peer = getParam('peer');
        $thread = getParam('top_msg_id', null);

        if ($METHOD == 'getMessages') {
            $p['id'] = explode(',', getParam('id'));
            $rawData = $MP->messages->getMessages($p);
        } else {
            addParamToArray($p, 'offset_id', 'int');
            addParamToArray($p, 'offset_date', 'int');
            addParamToArray($p, 'add_offset', 'int');
            addParamToArray($p, 'limit', 'int');
            addParamToArray($p, 'max_id', 'int');
            addParamToArray($p, 'min_id', 'int');
            addParamToArray($p, 'q');
            addParamToArray($p, 'top_msg_id');
            if (!isParamEmpty('filter')) {
                $p['filter'] = ['_' => 'inputMessagesFilter' . getParam('filter')];
            }
            $rawData = $METHOD == 'searchMessages' ? $MP->messages->search($p) : $MP->messages->getHistory($p);
        }
        try {
            if (!isParamEmpty('read') && isset($rawData['messages'][0])) {
                $maxid = $rawData['messages'][0]['id'];
                if ((int) $peer < 0 && Magic::ZERO_CHANNEL_ID >= (int) $peer) {
                    if ($thread != null) {
                        $MP->messages->readDiscussion(peer: $peer, msg_id: (int) $thread, read_max_id: $maxid);
                        $MP->messages->readMentions(peer: $peer, top_msg_id: (int) $thread);
                    } else {
                        $MP->messages->readMentions(peer: $peer);
                    }
                    $MP->channels->readHistory(channel: $peer, max_id: $maxid);
                } else {
                    $MP->messages->readHistory(peer: $peer, max_id: $maxid);
                    $MP->messages->readMentions(peer: $peer);
                }
            }
        } catch (Exception) {}
        $res = [];
        if (isset($rawData['count'])) $res['count'] = $rawData['count'];
        if (isset($rawData['offset_id_offset'])) $res['off'] = $rawData['offset_id_offset'];
        if (checkField('messages')) {
            $res['messages'] = [];
            foreach ($rawData['messages'] as $rawMessage) {
                $res['messages'][] = parseMessage($rawMessage, $PARAMS['media'] ?? false);
            }
        }
        if (checkField('users')) {
            $res['users'] = [];
            foreach ($rawData['users'] as $rawUser) {
                $id = strval($rawUser['id']);
                if (isset($res['users'][$id])) continue;
                $res['users'][$id] = parseUser($rawUser);
            }
        }
        if (checkField('chats')) {
            $res['chats'] = [];
            foreach ($rawData['chats'] as $rawChat) {
                $id = strval($rawChat['id']);
                if (isset($res['chats'][$id])) continue;
                $res['chats'][$id] = parseChat($rawChat);
            }
        }
        if (isset($res['users']) && empty($res['users'])) {
            unset($res['users']);
        }
        if (isset($res['chats']) && empty($res['chats'])) {
            unset($res['chats']);
        }
        json($res);
        break;
    case 'getSelf':
    case 'me':
        checkAuth();
        setupMadelineProto();
        $r = $MP->getSelf();
        if (!$r) {
            http_response_code(401);
            error(['message' => 'Could not get user info']);
        }
        if (!isParamEmpty('status')) {
            try {
                $MP->account->updateStatus(offline: false);
            } catch (Exception) {}
        }
        json(parseUser($r));
        break;
    case 'getPeer':
        checkParamEmpty('id');
        checkAuth();
        setupMadelineProto();
        $r = $MP->getInfo(getParam('id'));
        if (isset($r['User']) && (!isset($PARAMS['type']) || $PARAMS['type'] == 'user')) {
            json(parseUser($r['User']));
        } elseif (isset($r['Chat']) && (!isset($PARAMS['type']) || $PARAMS['type'] == 'chat')) {
            json(parseChat($r['Chat']));
        } else {
            error(['message' => '']);
        }
        break;
    case 'getPeers':
        checkParamEmpty('id');
        checkAuth();
        setupMadelineProto();
        $users = ['0' => 0];
        $chats = ['0' => 0];
        foreach (explode(',', getParam('id')) as $id) {
            $id = (int) trim($id);
            if ($id == 0) error(['message' => 'Invalid id']);
            $r = $MP->getInfo($PARAMS['id']);
            if (isset($r['User'])) {
                $users[strval($id)] = parseUser($r['User']);
            } elseif (isset($r['Chat'])) {
                $chats[strval($id)] = parseChat($r['Chat']);
            }
        }
        json(['users' => $users, 'chats' => $chats]);
        break;
    case 'getLastUpdate':
        checkAuth();
        setupMadelineProto();

        $res = null;

        if (isset($PARAMS['peer']) && isset($PARAMS['id'])) {
            $peer = (int) getParam('peer');
            $id = (int) getParam('id');
            $updates = $MP->getUpdates(['timeout' => 1]);
            foreach ($updates as $update) {
                $type = $update['update']['_'];
                if ($type == 'updateNewMessage' || $type == 'updateNewChannelMessage') {
                    $msg = $update['update']['message'];
                    if ($msg['peer_id'] != $peer && ($msg['peer_id'] < 0 || $msg['from_id'] != $peer)) {
                        continue;
                    }
                    if ($msg['id'] < $id) continue;
                    $res = $update;
                    if ($msg['id'] == $id) {
                        $res['exact'] = true;
                        break;
                    }
                }
            }
            if ($res === null) $res = end($updates);
        } else {
            $res = $MP->getUpdates(['offset' => -1]);
            $res = end($res);
        }
        json(['res' => $res]);
        break;
    case 'updates':
        checkAuth();
        setupMadelineProto();
        $timeout = (int) getParam('timeout', '10');
        if ($timeout > 120) $timeout = 120;
        $offset = (int) getParam('offset');
        $peer = (int) getParam('peer', '0');
        $message = (int) getParam('message', '0');
        $types = isParamEmpty('types') ? false : explode(',', getParam('types'));
        $exclude = isParamEmpty('exclude') ? false : explode(',', getParam('exclude'));
        $limit = (int) getParam('limit', '100');
        $userPeer = $peer > 0;
        $chatPeer = $peer < 0;
        $media = !isParamEmpty('media');
        $autoread = !isParamEmpty('read');
        $thread = (int) getParam('top_msg', '0');
        $longpoll = (int) getParam('longpoll', '1');
        $checkmuted = !isParamEmpty('m');
        $delay = (int) getParam('delay', '0');
        $preset = getParam('p', '0');
        if ($preset != '0') {
            $t = [];
            if ($preset == '1') {
                $t = [
                    'updateUserStatus',
                    'updateUserTyping',
                    'updateChatUserTyping',
                    'updateChannelUserTyping',
                    'updateNewMessage',
                    'updateNewChannelMessage',
                    'updateDeleteChannelMessages',
                    'updateDeleteMessages',
                    'updateEditMessage',
                    'updateEditChannelMessage',
                    'updateReadHistoryOutbox',
                    'updateReadChannelOutbox'
                ];
            } else if ($preset == '2') {
                $t = [
                    'updateUserStatus',
                    'updateUserTyping',
                    'updateChatUserTyping',
                    'updateChannelUserTyping',
                    'updateNewMessage',
                    'updateNewChannelMessage',
                    'updateDeleteChannelMessages',
                    'updateDeleteMessages',
                    'updateEditMessage',
                    'updateEditChannelMessage',
                    'updateReadHistoryOutbox',
                    'updateReadChannelOutbox',
                    'updateMessagePoll'
                ];
            }
            if (empty($types)) {
                $types = $t;
            } else {
                $types = array_merge($types, $t);
            }
        }

        $time = microtime(true);
        $so = $offset;
        $i = $message;
        $maxmsg = 0;
        $res = [];
        $selfid = strval($MP->getSelf()['id']);

        http_response_code(200);
        header("X-Accel-Buffering: no");
        set_time_limit(0);
        ob_implicit_flush(true);

        try {
            while (true) {
                echo ' ';
                flush();
                if (connection_aborted()
                    || ($longpoll && (microtime(true) - $time >= $timeout ||
                    ($delay && $res && microtime(true) - $time >= $delay))))
                    break;
                $updates = $MP->getUpdates(['offset' => $offset, 'limit' => $limit, 'timeout' => 1]);
                foreach ($updates as $update) {
                    if ($update['update_id'] == $so) continue;
                    $type = $update['update']['_'];
                    $offset = $update['update_id'] + 1;
                    if ($types && !in_array($type, $types)) continue;
                    if ($exclude && in_array($type, $exclude)) continue;
                    if ($type == 'updateNewMessage' || $type == 'updateNewChannelMessage'
                    || $type == 'updateEditMessage' || $type == 'updateEditChannelMessage') {
                        $msg = $update['update']['message'];
                        $info = null;
                        if ($peer) {
                            if ($userPeer) {
                                if (($peer == $selfid && ($msg['from_id'] ?? $peer) != $peer)
                                    || ($msg['peer_id'] != $peer &&
                                        ($msg['out'] || $msg['peer_id'] != $selfid || $msg['from_id'] != $peer))
                                    || ($type != 'updateNewMessage' && $type != 'updateEditMessage'))
                                    continue;
                            } else {
                                if (($msg['peer_id'] != $peer)
                                    || ($type != 'updateNewChannelMessage' && $type != 'updateEditChannelMessage')) {
                                    continue;
                                }
                                if ($thread) {
                                    if ($thread == 1) {
                                        if ((isset($msg['reply_to']['reply_to_top_id']) && $msg['reply_to']['reply_to_top_id'] != $thread)
                                            || (($msg['reply_to']['forum_topic'] ?? false) && isset($msg['reply_to']['reply_to_msg_id'])
                                                && $msg['reply_to']['reply_to_msg_id'] != $thread)) {
                                            continue;
                                        }
                                    } else if (!isset($msg['reply_to'])
                                            || ($msg['reply_to']['reply_to_top_id'] ?? $msg['reply_to']['reply_to_msg_id'] ?? 1) != $thread) {
                                        continue;
                                    }
                                }

                            }
                            if ($type != 'updateEditMessage' && $type != 'updateEditChannelMessage') {
                                if ($msg['id'] < $i) continue;
                                if ($msg['id'] == $i) continue;
                                $maxmsg = $msg['id'];
                            }
                        } else if ($checkmuted && $type != 'updateEditMessage' && $type != 'updateEditChannelMessage') {
                            $info = $MP->getFullInfo($msg['peer_id']);
                            if ($info['Chat']['left'] ?? false) {
                                $update['update']['left'] = true;
                            } else {
                                $mute = $info['full']['notify_settings']['mute_until'] ?? null;
                                if ($mute) $update['update']['mute_until'] = $mute;
                                if ($info['Chat']['broadcast'] ?? false) $update['update']['broadcast'] = true;
                                else if (isset($info['Chat'])) $update['update']['chat'] = true;
                            }
                        }
                        $update['update']['message'] = parseMessage($msg, $media);
                        if ($checkmuted && $type != 'updateEditMessage' && $type != 'updateEditChannelMessage') {
                            if ($info['Chat']['unread_count'] ?? false) $update['update']['message']['unread'] = $info['Chat']['unread_count'];
                        }
                        $res[] = $update;
                    }
                    if (($userPeer || $peer == 0) && ($type == 'updateUserStatus' || $type == 'updateUserTyping')) {
                        if ($update['update']['user_id'] != $peer && $peer != 0) continue;
                        if (isset($update['update']['from_id'])) {
                            $update['update']['from_id'] = parsePeer($update['update']['from_id']);
                        }
                        $res[] = $update;
                    }
                    if ($chatPeer || $peer == 0) {
                        if ($type == 'updateDeleteChannelMessages' || $type == 'updateChannelUserTyping') {
                            if ($update['update']['channel_id'] != $peer && $peer != 0) continue;
                            if ($thread && isset($update['update']['top_msg_id']) && $update['update']['top_msg_id'] != $thread)
                                continue;
                            if (isset($update['update']['from_id'])) {
                                $update['update']['from_id'] = parsePeer($update['update']['from_id']);
                            }
                            $res[] = $update;
                        }
                        if ($type == 'updateChatUserTyping') {
                            if ($update['update']['chat_id'] != $peer && $peer != 0) continue;
                            if (isset($update['update']['from_id'])) {
                                $update['update']['from_id'] = parsePeer($update['update']['from_id']);
                            }
                            $res[] = $update;
                        }
                    }
                    if ($type == 'updateReadHistoryOutbox' || $type == 'updateReadChannelOutbox') {
                        if (isset($update['update']['peer'])) {
                            $update['update']['peer'] = parsePeer($update['update']['peer']);
                        }
                        if ($peer) {
                            if (isset($update['update']['peer']) && $update['update']['peer'] != $peer) continue;
                            if (isset($update['update']['channel_id']) && $update['update']['channel_id'] != $peer) continue;
                            $res[] = $update;
                        }
                    }
                    if ($type == 'updateMessagePoll') {
                        if (isset($update['update']['peer'])) {
                            $update['update']['peer'] = parsePeer($update['update']['peer']);
                        }
                        $poll = parsePoll([], $update['update']['poll'] ?? null, $update['update']['results']);
                        $poll['id'] = strval($update['update']['poll_id']);
                        $update['update']['poll'] = $poll;
                        unset($update['update']['results']);
                        if ($peer) {
                            if (isset($update['update']['peer']) && $update['update']['peer'] != $peer) continue;
                            if ($thread && isset($update['update']['top_msg_id']) && $update['update']['top_msg_id'] != $thread)
                                continue;
                            $res[] = $update;
                        }
                    }
                    // TODO updateDeleteMessages

                    if ($peer) continue;
                    $res[] = $update;
                }
                if (($res && !$delay) || !$longpoll) break;
            }
            if (!$res) {
                echo '{"res":[]}';
            } else {
                if ($autoread && $maxmsg != 0) {
                    try {
                        if ($chatPeer && Magic::ZERO_CHANNEL_ID >= (int) $peer) {
                            if ($thread) {
                                $MP->messages->readDiscussion(peer: $peer, msg_id: $thread, read_max_id: $maxmsg);
                                $MP->messages->readMentions(peer: $peer, top_msg_id: $thread);
                            } else {
                                $MP->messages->readMentions(peer: $peer);
                            }
                            $MP->channels->readHistory(channel: $peer, max_id: $maxmsg);
                        } else {
                            $MP->messages->readHistory(peer: $peer, max_id: $maxmsg);
                        }
                    } catch (Exception) {}
                }
                json(['res' => $res], false);
            }
        } catch (Exception $e) {
            if ($e->getMessage() == 'cancel') {
                echo '{"cancel":1}';
            } else {
                json(['error' => ['message' => $e->getMessage(), 'stack_trace' => strval($e)]], false);
            }
        }
        break;
    // v5
    case 'getFullInfo':
        checkParamEmpty('id');
        checkAuth();
        setupMadelineProto();
        $r = $MP->getFullInfo(getParam('id')) ?? null;
        if ($r) {
            json($r);
        } else {
            error(['message' => '']);
        }
        break;
    case 'getFolders':
        checkAuth();
        setupMadelineProto();
        $folders = $MP->messages->getDialogFilters();
        if (($folders['_'] ?? '') == 'messages.dialogFilters')
            $folders = $folders['filters'];
        $hasArchiveChats = count($MP->messages->getDialogs(
            exclude_pinned: true,
            folder_id: 1,
            limit: 1
        )['dialogs']) > 0;
        if (count($folders) == 0 && !$hasArchiveChats) {
            json(['res' => null]);
            break;
        }
        $res = ['archive' => $hasArchiveChats];
        if (count($folders) > 0) {
            $res['res'] = [];
            foreach ($folders as $f) {
                if (($f['_'] ?? '') == 'dialogFilterDefault' || !isset($f['id'])) {
                    $res['res'][] = ['id' => 0];
                } else {
                    $res['res'][] = ['id' => $f['id'], 't' => $f['title']['text'] ?? $f['title']];
                }
            }
        }
        json($res);
        break;
    case 'readMessages':
        checkAuth();
        setupMadelineProto();

        $id = getParam('peer');
        $maxid = (int) getParam('max');
        $thread = getParam('thread', null);

        if ((int) $id < 0 && Magic::ZERO_CHANNEL_ID >= (int) $id) {
            if ($thread != null) {
                $MP->messages->readDiscussion(peer: $id, msg_id: (int) $thread, read_max_id: $maxid);
                $MP->messages->readMentions(peer: $id, top_msg_id: (int) $thread);
            } else {
                $MP->messages->readMentions(peer: $id);
            }
            $MP->channels->readHistory(channel: $id, max_id: $maxid);
        } else {
            $MP->messages->readHistory(peer: $id, max_id: $maxid);
            $MP->messages->readMentions(peer: $id);
        }

        json(['res' => 1]);
        break;
    case 'startBot':
        checkAuth();
        setupMadelineProto();

        $id = getParam('id');
        $start = getParam('start', null);
        $random = getParam('random', null);
        $p = ['start_param' => $start, 'bot' => $id, 'random_id' => $random];
        if (!isParamEmpty('peer')) {
            $p['peer'] = getParam('peer');
        }
        $MP->messages->startBot($p);

        json(['res' => 1]);
        break;
    case 'getContacts':
        checkAuth();
        setupMadelineProto();

        $rawData = $MP->contacts->getContacts();
        $res = [];
        foreach ($rawData['contacts'] as $contact) {
            $res[] = parseUser(findPeer(getId($contact), $rawData));
        }
        json(['res' => $res]);
        break;
    case 'joinChannel':
        checkAuth();
        setupMadelineProto();
        $MP->channels->joinChannel(channel: getParam('id'));
        json(['res' => 1]);
        break;
    case 'leaveChannel':
        checkAuth();
        setupMadelineProto();
        $MP->channels->leaveChannel(channel: getParam('id'));
        json(['res' => 1]);
        break;
    case 'checkChatInvite':
        checkAuth();
        setupMadelineProto();
        json(['res' => $MP->messages->checkChatInvite(hash: getParam('id'))]);
        break;
    case 'importChatInvite':
        checkAuth();
        setupMadelineProto();
        $MP->messages->importChatInvite(hash: getParam('id'));
        json(['res' => 1]);
        break;
    case 'deleteMessage':
        checkParamEmpty('peer');
        checkParamEmpty('id');
        checkAuth();
        setupMadelineProto();
        $peer = getParam('peer');
        $ids = explode(',', getParam('id'));
        if (is_numeric($peer) && ((int) $peer > 0 || (int) $peer > Magic::ZERO_CHANNEL_ID)) {
            $MP->messages->deleteMessages(revoke: !isParamEmpty('revoke'), id: $ids);
        } else {
            $MP->channels->deleteMessages(channel: $peer, id: $ids);
        }
        json(['res' => '1']);
        break;
    case 'resolvePhone':
        checkAuth();
        setupMadelineProto();
        json(['res' => $MP->contacts->resolvePhone(phone: getParam('phone'))]);
        break;
    case 'getParticipants':
        checkAuth();
        setupMadelineProto();
        // TODO private chat
        $p = ['channel' => getParam('peer'), 'filter' => ['_' => 'channelParticipants' . getParam('filter', 'Recent')]];
        addParamToArray($p, 'offset', 'int');
        addParamToArray($p, 'limit', 'int');
        $rawData = $MP->channels->getParticipants($p);
        $res = [];
        //$res['raw'] = $rawData;
        $res['res'] = [];
        foreach ($rawData['participants'] as $p) {
            $r = parseUser(findPeer(getId($p), $rawData));
            if ($r && isset($p['admin_rights'])) {
                $r['a'] = true;
            }
            $res['res'][] = $r;
        }
        if (isset($rawData['count'])) $res['count'] = $rawData['count'];
        json($res);
        break;
    case 'setTyping':
        checkAuth();
        setupMadelineProto();

        $MP->messages->setTyping(
            action: ['_' => 'sendMessage' . getParam('action') . 'Action'],
            peer: (int) getParam('peer')
        );

        json(['res' => 1]);
        break;
    case 'updateStatus':
        checkAuth();
        setupMadelineProto();

        $MP->account->updateStatus(offline: !isParamEmpty('off'));
        json(['res' => 1]);
        break;
    case 'sendMessage':
    case 'editMessage':
    case 'sendMedia':
        checkParamEmpty('peer');
        checkAuth();
        setupMadelineProto();
        $peer = (int) getParam('peer');

        if (!isParamEmpty('r')) {
            $r = getParam('r');
            session_id('API' . md5($_SERVER['HTTP_X_MPGRAM_USER'] ?? $PARAMS['user']));
            session_start(['use_cookies' => '0']);
            if (isset($_SESSION['r']) && $_SESSION['r'] == $r) {
                json(['res' => '2']);
            }
            $_SESSION['r'] = $r;
            session_write_close();
        }

        if ($METHOD != 'editMessage' && !isParamEmpty('fwd_from')) {
            $p = [
                'from_peer' => (int) getParam('fwd_from'),
                'to_peer' => $peer,
                'id' => explode(',', getParam('id'))
            ];
            if (!isParamEmpty('top')) {
                $p['top_msg_id'] = getParam('top');
            }
            /** @noinspection PhpParamsInspection */
            $MP->messages->forwardMessages($p);
            if (!isset($_FILES['file']) && isParamEmpty('text')) {
                json(['res' => '1']);
                break;
            }
        }

        $p = [];
        addParamToArray($p, 'peer');
        $p['message'] = getParam('text', '');
        if (!isParamEmpty('id') && isParamEmpty('fwd_from')) addParamToArray($p, 'id');
        if (!isParamEmpty('reply')) {
            $p['reply_to'] = ['_' => 'inputReplyToMessage', 'reply_to_msg_id' => getParam('reply')];
        }
        if (!isParamEmpty('html')) {
            $p['parse_mode'] = 'HTML';
        }

        $voice = false;
        if (!isParamEmpty('voice')) {
            if (!defined('CONVERT_VOICE_MESSAGES') || !CONVERT_VOICE_MESSAGES) {
                error(['message' => 'Voice conversion not supported']);
                break;
            }
            $voice = true;
        }

        if (!isset($_FILES['file'])) {
            if ($METHOD == 'sendMedia' && (isParamEmpty('doc_id') || isParamEmpty('doc_access_hash'))) {
                error(['message' => 'No file: ' . var_export($_FILES, true)]);
                break;
            }
        } else {
            if (($_FILES['file']['error'] ?? false) && $_FILES['file']['error'] != 4) {
                error(['message' => 'File error: ' . $_FILES['file']['error']]);
                break;
            }
        }
        $file = $_FILES['file']['tmp_name'] ?? false;
        try {
            if ($file) {
                if ($_FILES['file']['size'] == 0) {
                    error(['message' => 'Size error']);
                    break;
                }
                $max = 20 * 1024 * 1024;
                if (defined('UPLOAD_SIZE_LIMIT')) $max = UPLOAD_SIZE_LIMIT;
                if ($_FILES['file']['size'] > $max) {
                    error(['message' => 'File is too large']);
                    break;
                }

                $filename = $_FILES['file']['name'];
                $extidx = strrpos($filename, '.');
                if ($extidx === false || !is_uploaded_file($file)) {
                    error(['message' => 'Invalid file']);
                    break;
                }
                $ext = strtolower(substr($filename, $extidx + 1));
                $attr = false;
                $type = null;
                $dur = 0;
                $waveform = false;
                if (!isParamEmpty('uncompressed')) {
                    $type = 'inputMediaUploadedDocument';
                    $attr = true;
                } elseif ($voice) {
                    switch ($ext) {
                    case 'amr':
                    case 'mp3':
                    case 'aac':
                    case 'ogg':
                    case 'm4a':
                    case 'wav':
                        $newfile = $file.'.ogg';
                        $res = shell_exec('"'.FFMPEG_DIR.'ffmpeg" -i '.escapeshellarg($file).' -c:a libopus -ac 1 -ar 48000 -filter:a speechnorm=e=10:p=0.9 -y -map 0:a -map_metadata -1 '.escapeshellarg($newfile).(WINDOWS?'':' 2>&1')) ?? '';
                        unlink($file);
                        if (str_contains($res, 'failed') || !file_exists($newfile)) {
                            $result = 'Conversion failed';
                            break;
                        }
                        $i = strpos($res, 'Duration:');

                        if ($i !== false) {
                            $i = strpos($res, ' ', $i);
                            $s = substr($res, $i, strpos($res, '.', $i));
                            $s = explode(':', $s);
                            $dur = ((int)$s[2])+((int)$s[1])*60+((int)$s[0])*60*60;
                            if ($dur > 3600) {
                                unlink($newfile);
                                error(['message' => 'Duration is too long']);
                                break;
                            }
                        }
                        try {
                            $nsamples = 48000;
                            if ($dur != 0) {
                                $nsamples = max(512, (int)(($dur * 48000) / 100));
                            }
                            $res = shell_exec('"'.FFMPEG_DIR.'ffprobe" -v error -f lavfi -i '.escapeshellarg('amovie='.$newfile.',asetnsamples='.$nsamples.',astats=metadata=1:reset=1').' -show_entries frame_tags=lavfi.astats.Overall.Peak_level -of json'.(WINDOWS?'':' 2>&1')) ?? false;

                            if ($res) {
                                $j = json_decode($res);
                                if ($j) {
                                    $frames = $j->{'frames'};
                                    unset($j);
                                    $waveform = array(100);
                                    $sampleIndex = 0;
                                    $peakSample = 0;
                                    $index = 0;
                                    $sampleRate = max(1, (int) (count($frames) / 100));
                                    $s2 = 100 / count($frames);

                                    foreach ($frames as $frame) {
                                        $sample = $frame->{'tags'}->{'lavfi.astats.Overall.Peak_level'};
                                        $sample = $sample == '-inf' ? -100.0 : floatval($sample);
                                        $sample = max(0, (int) (32768 * (10 ** ($sample / 20.0))));
                                        if ($sample > $peakSample) {
                                            $peakSample = $sample;
                                        }
                                        if ($sampleIndex++ % $sampleRate == 0) {
                                            if ($index < 100) {
                                                if ($sampleRate == 1) {
                                                    $i = 0;
                                                    while ($i++ < $s2) $waveform[$index++] = $peakSample;
                                                } else {
                                                    $waveform[$index++] = $peakSample;
                                                }
                                            }
                                            $peakSample = 0;
                                        }
                                    }
                                    unset($frames);

                                    if (count($waveform) > 100) {
                                        $waveform = array_slice($waveform, 0, 100);
                                    }

                                    $sumSamples = 0;
                                    foreach ($waveform as $sample) {
                                        $sumSamples += $sample;
                                    }

                                    $peak = (int) ($sumSamples * 1.8 / 100);
                                    if ($peak < 2500) $peak = 2500;

                                    for ($i = 0; $i < 100; $i++) {
                                        $sample = $waveform[$i];
                                        if ($sample > $peak) $sample = $peak;
                                        $waveform[$i] = max(0, min(31, (int) ($sample * 31 / $peak)));
                                    }
                                }
                            }
                        } catch (Exception) {
                        }

                        $file = $newfile;
                        $type = 'inputMediaUploadedDocument';
                        break;
                    default:
                        error(['message' => 'Unsupported audio format']);
                        break;
                    }
                } else {
                    switch ($ext) {
                    case 'jpg':
                    case 'jpeg':
                    case 'png':
                        $newfile = $file . '.' . $ext;
                        if (!move_uploaded_file($file, $newfile)) {
                            json(['error' => ['message' => 'Failed to move file']]);
                            break;
                        }
                        $type = 'inputMediaUploadedPhoto';
                        $file = $newfile;
                        break;
                    default:
                        $type = 'inputMediaUploadedDocument';
                        $attr = true;
                        break;
                    }
                }
                $attributes = [];
                if ($voice) {
                    $att = ['_' => 'documentAttributeAudio', 'voice' => true, 'duration' => $dur];
                    if ($waveform !== false) {
                        $att['waveform'] = $waveform;
                    }
                    $attributes[] = $att;
                } elseif ($attr) {
                    $attributes[] = ['_' => 'documentAttributeFilename', 'file_name' => $filename];
                }
                $p['media'] = ['_' => $type, 'file' => $file, 'attributes' => $attributes, 'spoiler' => !isParamEmpty('spoiler')];
            } else if (!isParamEmpty('doc_id')) {
                $p['media'] = ['_' => 'document', 'id' => (int) getParam('doc_id'), 'access_hash' => getParam('doc_access_hash')];
            }

            if ($METHOD == 'editMessage') {
                /** @noinspection PhpParamsInspection */
                $MP->messages->editMessage($p);
            } else if ($METHOD == 'sendMedia') {
                /** @noinspection PhpParamsInspection */
                $MP->messages->sendMedia($p);
            } else {
                /** @noinspection PhpParamsInspection */
                $MP->messages->sendMessage($p);
            }
        } finally {
            if ($file) {
                try {
                    unlink($file);
                } catch (Exception) {}
            }
        }

        json(['res' => '1']);
        break;
    case 'searchChats':
        checkAuth();
        setupMadelineProto();

        $rawData = $MP->contacts->search(q: getParam('q'));
        $res = [];
        foreach ($rawData['my_results'] as $c) {
            $r = findPeer(getId($c), $rawData);
            $res[] = $r['id'] < 0 ? parseChat($r) : parseUser($r);
        }
        foreach ($rawData['results'] as $c) {
            $r = findPeer(getId($c), $rawData);
            $res[] = $r['id'] < 0 ? parseChat($r) : parseUser($r);
        }
        json(['res' => $res]);
        break;
    case 'banMember':
        checkAuth();
        setupMadelineProto();

        $peer = (int) getParam('peer');
        $user = (int) getParam('id');

        $MP->channels->editBanned(banned_rights: [
            '_' => 'chatBannedRights',
            'until_date' => 1,
            'view_messages' => true,
            'send_messages' => true
        ], channel: $peer, participant: $user);

        json(['res' => '1']);
        break;
    case 'getForumTopics':
        checkAuth();
        setupMadelineProto();

        $rawData = $MP->messages->getForumTopics(peer: getParam('peer'), limit: (int) getParam('limit', 30));
        $res = [];
        foreach ($rawData['topics'] as $t) {
            $r = [
                'closed' => $t['closed'] ?? false,
                'pinned' => $t['pinned'] ?? false,
                'id' => $t['id'],
                'date' => $t['date'] ?? 0,
                'top' => $t['top_message'] ?? 0,
                'unread' => $t['unread_count'] ?? 0,
                'read_max_id' => $t['read_inbox_max_id'] ?? 0
            ];
            if (isset($t['title'])) $r['title'] = $t['title'];
            $res[] = $r;
        }
        json(['res' => $res]);
        break;
    case 'botCallback':
    case 'sendBotCallback': // v10
        checkAuth();
        setupMadelineProto();

        $timeout = (float) getParam('timeout', '0.5');

        $rawData = async(
            $MP->messages->getBotCallbackAnswer(...),
            ['peer' => (int) getParam('peer'), 'msg_id' => (int) getParam('id'), 'data' => base64_decode(getParam('data'))]
        )->await(Tools::getTimeoutCancellation($timeout));

        json($rawData);
        break;
    case 'getStickerSets':
        checkAuth();
        setupMadelineProto();

        $rawData = $MP->messages->getAllStickers();

        $res = [];
        foreach ($rawData['sets'] as $set) {
            $r = ['id' => strval($set['id']), 'access_hash' => strval($set['access_hash']), 'title' => $set['title'] ?? ''];
            if (isset($set['short_name'])) $r['short_name'] = $set['short_name'];
            $res[] = $r;
        }

        json(['res' => $res]);
        break;
    case 'getStickerSet':
        checkAuth();
        setupMadelineProto();

        $rawData = $MP->messages->getStickerSet(stickerset:
        (isParamEmpty('slug') ? ['_' => 'inputStickerSetID',
            'id' => (int) getParam('id'),
            'access_hash' => getParam('access_hash')]
        : ['_' => 'inputStickerSetShortName', 'short_name' => getParam('slug')]
        ));

        $res = [];
        $res['res'] = [];
        if (isset($rawData['set']['count'])) $res['count'] = $rawData['set']['count'];
        if (isset($rawData['set']['title'])) $res['title'] = $rawData['set']['title'];
        if (isset($rawData['set']['installed_date'])) $res['installed'] = $rawData['set']['installed_date'];
        if (isset($rawData['set']['short_name'])) $res['short_name'] = $rawData['set']['short_name'];
        $res['id'] = strval($rawData['set']['id']);
        $res['access_hash'] = strval($rawData['set']['access_hash']);
        foreach ($rawData['documents'] as $doc) {
            $r = ['id' => strval($doc['id']), 'access_hash' => strval($doc['access_hash']), 'mime' => $doc['mime_type']];
            $res['res'][] = $r;
        }

        json($res);
        break;
    // v6
    case 'pinMessage':
        checkAuth();
        setupMadelineProto();

        $MP->messages->updatePinnedMessage(
            silent: ((int) getParam('silent', '1')) == 1,
            unpin: !isParamEmpty('unpin'),
            peer: (int) getParam('peer'),
            id: (int) getParam('id')
        );

        json(['res' => '1']);
        break;
    // v7
    case 'installStickerSet':
        checkAuth();
        setupMadelineProto();

        $MP->messages->installStickerSet(archived: false, stickerset:
        (isParamEmpty('slug') ? ['_' => 'inputStickerSetID',
            'id' => (int) getParam('id'),
            'access_hash' => getParam('access_hash')]
        : ['_' => 'inputStickerSetShortName', 'short_name' => getParam('slug')]
        ));

        json(['res' => '1']);
        break;
    // v8
    case 'getNotifySettings':
        checkAuth();
        setupMadelineProto();

        json([
            'users' => $MP->account->getNotifySettings(peer: ['_' => 'inputNotifyUsers'])['mute_until'] ?? 0,
            'chats' => $MP->account->getNotifySettings(peer: ['_' => 'inputNotifyChats'])['mute_until'] ?? 0,
            'broadcasts' => $MP->account->getNotifySettings(peer: ['_' => 'inputNotifyBroadcasts'])['mute_until'] ?? 0
        ]);
        break;
    case 'notifications':
        checkAuth();
        setupMadelineProto();

        $offset = (int) getParam('offset');
        $media = !isParamEmpty('media');
        $peers = isParamEmpty('peers') ? false : explode(',', getParam('peers'));
        $limit = (int) getParam('limit', '1000');
        $includemuted = !isParamEmpty('include_muted');
        $old = !isParamEmpty('mute_users');
        $users = getParam($old ? 'mute_users' : 'mu', '0');
        $chats = getParam($old ? 'mute_chats' : 'mc', '0');
        $broadcasts = getParam($old ? 'mute_broadcasts' : 'mb', '0');

        if (!isParamEmpty('online')) {
            $MP->account->updateStatus(offline: false);
        }

        $so = $offset;
        $res = [];

        $updates = $MP->getUpdates(['offset' => $offset, 'limit' => $limit, 'timeout' => 1]);
        foreach ($updates as $update) {
            if ($update['update_id'] == $so) continue;
            $type = $update['update']['_'];
            $offset = $update['update_id'] + 1;
            if ($type == 'updateNewMessage' || $type == 'updateNewChannelMessage') {
                $msg = $update['update']['message'];
                if ($peers && $type == 'updateNewChannelMessage') {
                    if (!in_array(strval(getId($msg['peer_id'])), $peers))
                        continue;
                } else {
                    $info = $MP->getFullInfo($msg['peer_id']);
                    if ($info['Chat']['left'] ?? false)
                        continue;
                    $mute = !($update['update']['message']['mentioned'] ?? false) && ($info['full']['notify_settings']['mute_until'] ??
                    (($info['Chat']['broadcast'] ?? false) ? $broadcasts : (isset($info['Chat']) ? $chats : $users)));
                    if ($mute != 0 && !$includemuted)
                        continue;
                    if ($mute) $update['update']['mute'] = true;
                }
                $update['update']['message'] = parseMessage($msg, $media, true);
                $res[] = $update['update'];
            }
        }
        json(['res' => $res, 'offset' => $offset]);
        break;
    case 'getDiscussionMessage':
        checkAuth();
        setupMadelineProto();

        $r = $MP->messages->getDiscussionMessage(
            peer: getParam('peer'),
            msg_id: (int) getParam('id')
        );
        $msg = $r['messages'][0];

        json([
            'id' => $msg['id'],
            'peer_id' => parsePeer($msg['peer_id']),
            'unread' => $r['unread_count'] ?? 0,
            'read' => max($r['read_inbox_max_id'] ?? 0, $r['read_outbox_max_id'] ?? 0, $msg['id']),
            'max_id' => $r['max_id'] ?? 0
        ]);
        break;
    case 'getInfo':
        checkParamEmpty('id');
        checkAuth();
        setupMadelineProto();
        $r = $MP->getInfo(getParam('id')) ?? null;
        if ($r) {
            json($r);
        } else {
            error(['message' => '']);
        }
        break;
    // v9
    case 'cancelUpdates':
        checkAuth();
        setupMadelineProto();
        $res = $MP->cancelGetUpdates();
        json(['res' => $v < 11 ? $res : ($res ? 1 : 0)]);
        break;
    case 'getDialog':
        checkParamEmpty('id');
        checkAuth();
        setupMadelineProto();
        $ids = explode(',', getParam('id'));
        try {
            $rawData = $MP->messages->getPeerDialogs(peers: $ids)['dialogs'];
            $r = [];
            foreach ($rawData as $raw) {
                $r[] = parseDialog($raw);
            }
            if (count($ids) == 1) {
                json(['res' => $r[0]]);
                break;
            }
            json(['res' => $r]);
        } catch (Exception $e) {
            error(['message' => $e->getMessage()]);
        }
        break;
    // v11
    case 'uninstallStickerSet':
        checkAuth();
        setupMadelineProto();

        $MP->messages->uninstallStickerSet(stickerset:
            (isParamEmpty('slug') ? ['_' => 'inputStickerSetID',
                'id' => (int) getParam('id'),
                'access_hash' => getParam('access_hash')]
                : ['_' => 'inputStickerSetShortName', 'short_name' => getParam('slug')]
            ));

        json(['res' => '1']);
        break;
    case 'getMessageReadParticipants':
        checkAuth();
        setupMadelineProto();

        $res = [];
        $rawData = $MP->messages->getMessageReadParticipants(
            peer: getParam('peer'),
            msg_id: (int) getParam('id')
        );

        foreach ($rawData as $raw) {
            $r = ['date' => $raw['date'], 'id' => parsePeer($raw['user_id'])];
            try {
                $r = array_merge($r, parseUser($MP->getInfo($raw['user_id'])['User']));
            } catch (Exception) {}
            $res[] = $r;
        }

        json(['res' => $res]);
        break;
    case 'getExportedChatInvites':
        checkAuth();
        setupMadelineProto();

        $res = $MP->messages->getExportedChatInvites(
            peer: getParam('peer'),
            admin_id: 'me'
        )['invites'];

        json(['res' => $res]);
        break;
    case 'exportChatInvite':
        checkAuth();
        setupMadelineProto();

        $res = $MP->messages->exportChatInvite(
            peer: getParam('peer')
        );

        json(['res' => $res]);
        break;
    case 'addChatUser':
        checkAuth();
        setupMadelineProto();

        $peer = getParam('peer');
        $user = getParam('id');

        $MP->messages->addChatUser(
            chat_id: $peer,
            user_id: $user
        );

        json(['res' => 1]);
        break;
    case 'deleteChatUser':
        checkAuth();
        setupMadelineProto();

        $peer = getParam('peer');
        $user = getParam('id');

        $MP->messages->deleteChatUser(
            chat_id: $peer,
            user_id: $user
        );

        json(['res' => 1]);
        break;
    case 'inviteToChannel':
        checkAuth();
        setupMadelineProto();

        $peer = getParam('peer');
        $users = explode(',', getParam('id'));

        $r = $MP->channels->inviteToChannel(
            channel: $peer,
            users: $users
        );

        json(['res' => count($r['missing_invitees'] ?? [])]);
        break;
    case 'sendVote':
        checkAuth();
        setupMadelineProto();

        $options = [];
        if (!isParamEmpty('options')) {
            foreach (explode(',', getParam('options')) as $v) {
                $options[] = base64_decode($v);
            }
        }
        $MP->messages->sendVote(peer: getParam('peer'), msg_id: getParam('id'), options: $options);

        json(['res' => 1]);
        break;
    case 'getPeerInfo':
        checkAuth();
        setupMadelineProto();

        $raw = $MP->getFullInfo(getParam('id')) ?? null;
        $r = [];
        if (isset($raw['User'])) {
            $user = $raw['User'];
            if ($user['bot'] ?? false) {
                $r['bot'] = true;
            }
            if (isset($user['status'])) {
                $r['status'] = $user['status'];
            }
            if (isset($user['phone'])) {
                $r['phone'] = $user['phone'];
            }
            if (isset($user['about'])) {
                $r['about'] = $user['about'];
            }
            if (isset($user['username'])) {
                $r['username'] = $user['username'];
            }
        } else if (isset($raw['Chat'])) {
            $chat = $raw['Chat'];
            if (isset($chat['admin_rights'])) {
                $r['admin_rights'] = $chat['admin_rights'];
            }
            if (($raw['full']['participants_count'] ?? $chat['participants_count'] ?? 0) > 0) {
                $r['count'] = $raw['full']['participants_count'] ?? $chat['participants_count'];
            }
            if ($raw['full']['can_view_participants'] ?? false) {
                $r['can_view_participants'] = true;
            }
            if ($chat['left'] ?? false) {
                $r['left'] = true;
            }
            if (isset($chat['about'])) {
                $r['about'] = $chat['about'];
            }
            if (isset($chat['username'])) {
                $r['username'] = $chat['username'];
            }
        }
        if (($raw['full']['pinned_msg_id'] ?? 0) != 0) {
            $r['pinned'] = $raw['full']['pinned_msg_id'];
        }
        if (empty($r)) {
            $r['_'] = 0;
        }
        json($r);
        break;
    case 'stop':
        checkAuth();
        setupMadelineProto();

        try {
            $MP->stop();
        } catch (Exception) {}

        json(['res' => 1]);
        break;
    default:
        error(['message' => "Method \"$METHOD\" is undefined"]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    error(['message' => 'Unhandled exception: ' . $e->getMessage(), 'stack_trace' => strval($e)]);
}
