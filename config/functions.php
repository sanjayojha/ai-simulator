<?php

function __(string $key, $default = ''): string
{
    global $langData;
    global $locale;
    if ($locale === 'en-US') {
        return htmlspecialchars($default);
    }
    return htmlspecialchars($langData[$key] ?? $default);
}

function fileLink($storage, string $file): string
{
    if (empty($file)) {
        return '';
    }
    //first check if file exists
    if (file_exists($storage['path'] . 'files/' . $file)) {
        return '<a href="' . $storage['url'] . 'files/' . $file . '" target="_blank" class="link-offset-2 link-offset-3-hover link-underline link-underline-opacity-0 link-underline-opacity-75-hover">' . $file . '</a>';
    }
    return $file;
}

function dateFormat(string $date, string $format, string $toTimeZone, string $fromTimeZone = 'UTC'): string
{
    $dt = new DateTime($date, new DateTimeZone($fromTimeZone));
    $dt->setTimezone(new DateTimeZone($toTimeZone));
    return $dt->format($format);
}
