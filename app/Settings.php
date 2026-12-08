<?php
declare(strict_types=1);

class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $rows = Database::fetchAll('SELECT setting_key, setting_value FROM site_settings');
            self::$cache = [];
            foreach ($rows as $row) {
                self::$cache[$row['setting_key']] = $row['setting_value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, ?string $default = ''): string
    {
        $all = self::all();
        if (!array_key_exists($key, $all) || $all[$key] === null) {
            return (string)$default;
        }
        return (string)$all[$key];
    }

    public static function set(string $key, ?string $value, string $group = 'general', int $isSecret = 0): void
    {
        Database::query(
            'INSERT INTO site_settings (setting_key, setting_group, setting_value, is_secret)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)',
            [$key, $group, $value, $isSecret]
        );
        if (self::$cache !== null) {
            self::$cache[$key] = $value;
        }
    }

    public static function setMany(array $pairs, string $group = 'general'): void
    {
        foreach ($pairs as $k => $v) {
            self::set($k, $v === null ? null : (string)$v, $group);
        }
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    public static function seo(string $pageKey): array
    {
        $row = Database::fetch('SELECT * FROM seo_metadata WHERE page_key = ?', [$pageKey]);
        $hotelName = self::get('hotel_name', 'Brentford Retro Apartments');
        if (!$row) {
            return [
                'page_key'         => $pageKey,
                'meta_title'       => $hotelName . ' | Kaduna',
                'meta_description' => self::get('footer_about', ''),
                'canonical_path'   => '/' . ($pageKey === 'home' ? '' : $pageKey),
                'og_title'         => $hotelName,
                'og_description'   => self::get('hotel_tagline', ''),
                'og_media_id'      => 1,
                'robots_directive' => 'index, follow',
                'schema_type'      => 'Hotel',
            ];
        }
        return $row;
    }

    public static function page(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM website_pages WHERE slug = ?', [$slug]);
    }

    public static function verificationAlerts(): array
    {
        $alerts = [];
        $unverifiedAmenities = Database::fetchAll('SELECT id, name FROM amenities WHERE is_verified = 0 AND is_active = 1');
        foreach ($unverifiedAmenities as $a) {
            $alerts[] = [
                'type' => 'amenity',
                'label' => 'Verify amenity before launch: ' . $a['name'],
                'url' => '/admin?module=amenities',
            ];
        }
        $roomNotes = Database::fetchAll("SELECT id, name, verification_notes FROM room_categories WHERE verification_notes IS NOT NULL AND verification_notes != ''");
        foreach ($roomNotes as $r) {
            $alerts[] = [
                'type' => 'room',
                'label' => $r['name'] . ' - ' . $r['verification_notes'],
                'url' => '/admin?module=rooms',
            ];
        }
        if (self::get('bank_account_number') === '') {
            $alerts[] = [
                'type' => 'payments',
                'label' => 'Configure official bank account details for transfer instructions.',
                'url' => '/admin?module=settings',
            ];
        }
        $unitCount = (int)Database::fetchColumn('SELECT COUNT(*) FROM physical_rooms', [], 0);
        $alerts[] = [
            'type' => 'inventory',
            'label' => "Confirm actual physical room inventory before live launch (currently {$unitCount} starter physical room unit(s) configured across 4 categories).",
            'url' => '/admin?module=rooms',
        ];
        return $alerts;
    }
}
