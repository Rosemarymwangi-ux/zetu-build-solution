<?php
declare(strict_types=1);

final class CookieConsent
{
    public const VERSION = '1';

    /**
     * @return array{essential: bool, analytics: bool, marketing: bool, version: string}|null
     */
    public static function getLatest(PDO $connection, string $visitorHash): ?array
    {
        $statement = $connection->prepare(
            'SELECT preferences, consent_version
             FROM cookie_consents
             WHERE visitor_hash = :visitor_hash
             ORDER BY consented_at DESC, id DESC
             LIMIT 1'
        );
        $statement->execute(['visitor_hash' => $visitorHash]);
        $record = $statement->fetch();
        if (!is_array($record)) {
            return null;
        }

        $preferences = json_decode((string) $record['preferences'], true);
        if (
            !is_array($preferences)
            || !is_bool($preferences['essential'] ?? null)
            || !is_bool($preferences['analytics'] ?? null)
            || !is_bool($preferences['marketing'] ?? null)
        ) {
            return null;
        }

        return [
            'essential' => true,
            'analytics' => $preferences['analytics'],
            'marketing' => $preferences['marketing'],
            'version' => (string) $record['consent_version'],
        ];
    }

    /**
     * @param array{essential: bool, analytics: bool, marketing: bool} $preferences
     */
    public static function save(PDO $connection, string $visitorHash, array $preferences): void
    {
        if (
            !is_bool($preferences['essential'] ?? null)
            || !is_bool($preferences['analytics'] ?? null)
            || !is_bool($preferences['marketing'] ?? null)
        ) {
            throw new InvalidArgumentException('Cookie preferences must contain boolean values.');
        }

        $serializedPreferences = json_encode([
            'essential' => true,
            'analytics' => $preferences['analytics'],
            'marketing' => $preferences['marketing'],
        ]);
        if (!is_string($serializedPreferences)) {
            throw new RuntimeException('Cookie preferences could not be serialized.');
        }

        $statement = $connection->prepare(
            'INSERT INTO cookie_consents (visitor_hash, consent_version, preferences)
             VALUES (:visitor_hash, :consent_version, :preferences)'
        );
        $statement->execute([
            'visitor_hash' => $visitorHash,
            'consent_version' => self::VERSION,
            'preferences' => $serializedPreferences,
        ]);
    }
}
