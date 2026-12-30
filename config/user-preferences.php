<?php
/**
 * Role-specific preferences stored per user without requiring settings-table schema changes.
 */
function getUserPreferences(PDO $pdo, $userId)
{
    $preferences = [];
    try {
        $layout = getSettingsTableLayout($pdo);
        $keyPrefix = 'user_' . (int)$userId . '_pref_';
        if ($layout === 'legacy') {
            $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_group = ? AND setting_key LIKE ?");
            $stmt->execute(['user:' . (int)$userId, $keyPrefix . '%']);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $preferences[substr($row['setting_key'], strlen($keyPrefix))] = $row['setting_value'];
            }
        } elseif ($layout === 'canonical') {
            $stmt = $pdo->prepare("SELECT `key`, `value` FROM settings WHERE `key` LIKE ?");
            $stmt->execute([$keyPrefix . '%']);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $preferences[substr($row['key'], strlen($keyPrefix))] = $row['value'];
            }
        }
    } catch (Throwable $e) {
        error_log('User preferences lookup failed: ' . $e->getMessage());
    }
    return $preferences;
}

function saveUserPreferences(PDO $pdo, $userId, array $preferences)
{
    $layout = getSettingsTableLayout($pdo);
    $group = 'user:' . (int)$userId;
    if ($layout === 'legacy') {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)");
        foreach ($preferences as $key => $value) {
            $stmt->execute(['user_' . (int)$userId . '_pref_' . $key, (string)$value, $group]);
        }
    } elseif ($layout === 'canonical') {
        $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`, `type`) VALUES (?, ?, 'string') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        foreach ($preferences as $key => $value) {
            $stmt->execute(['user_' . (int)$userId . '_pref_' . $key, (string)$value]);
        }
    } else {
        throw new RuntimeException('The settings table has an unsupported layout.');
    }
}

function getUserThemePreference(PDO $pdo, $userId)
{
    try {
        $key = 'user_' . (int)$userId . '_theme_preference';
        $layout = getSettingsTableLayout($pdo);
        if ($layout === 'legacy') {
            $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? AND setting_group = ? LIMIT 1");
            $stmt->execute([$key, 'user:' . (int)$userId]);
            $theme = $stmt->fetchColumn();
        } elseif ($layout === 'canonical') {
            $stmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1");
            $stmt->execute([$key]);
            $theme = $stmt->fetchColumn();
        } else {
            return 'system';
        }
        return in_array($theme, ['light', 'dark', 'system'], true) ? $theme : 'system';
    } catch (Throwable $e) {
        error_log('Theme preference lookup failed: ' . $e->getMessage());
        return 'system';
    }
}

function saveUserThemePreference(PDO $pdo, $userId, $theme)
{
    if (!in_array($theme, ['light', 'dark', 'system'], true)) {
        throw new InvalidArgumentException('Unsupported theme preference.');
    }

    $key = 'user_' . (int)$userId . '_theme_preference';
    $layout = getSettingsTableLayout($pdo);
    if ($layout === 'legacy') {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)");
        $stmt->execute([$key, $theme, 'user:' . (int)$userId]);
    } elseif ($layout === 'canonical') {
        $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`, `type`) VALUES (?, ?, 'string') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        $stmt->execute([$key, $theme]);
    } else {
        throw new RuntimeException('The settings table has an unsupported layout.');
    }
}

function getSettingsTableLayout(PDO $pdo)
{
    static $layout = null;
    if ($layout !== null) {
        return $layout;
    }

    $columns = $pdo->query('SHOW COLUMNS FROM settings')->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('setting_key', $columns, true) && in_array('setting_value', $columns, true)) {
        $layout = 'legacy';
    } elseif (in_array('key', $columns, true) && in_array('value', $columns, true)) {
        $layout = 'canonical';
    } else {
        $layout = 'unsupported';
    }
    return $layout;
}
