<?php

namespace App;

class Settings
{
    public static function load_settings(string $settingKey): array
    {
        $settings = require dirname(__DIR__, 1) . '/config/settings.php';
        if (!array_key_exists($settingKey, $settings)) {
            throw new \Exception("Setting key $settingKey not found");
        }
        return $settings[$settingKey];
    }

    public static function loadLocale(): array
    {
        $localSettings = self::load_settings('locale');
        $locale = $localSettings['default'] ?? 'en_US';
        if ($locale === 'en_US') {
            return ['langData' => [], 'locale' => $locale];
        }
        $translationsPath = $localSettings['translations_path'] ?? '';
        $file = $translationsPath . '/' . $locale . '.json';
        if (file_exists($file)) {
            $langData =  json_decode(file_get_contents($file), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception("Error loading language file: " . json_last_error_msg());
            }
            return ['langData' => $langData, 'locale' => $locale];
        } else {
            throw new \Exception("File not found: $file");
        }
    }
}
