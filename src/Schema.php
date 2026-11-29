<?php
// SPDX-License-Identifier: MIT
// Portions ported from FriendsOfREDAXO/consent_kit (MIT, © KLXM Crossmedia GmbH)
declare(strict_types=1);

namespace Klxm\ConsentKitBase;

/**
 * Data model shared by all hosts: groups, code fields, storage item types, units, Google Consent Mode signals and
 * the default settings. Labels are German source texts, translated with {@see I18n}.
 */
final class Schema
{
    public const GROUPS = [
        'necessary' => ['Notwendig', 'Diese Dienste sind für den Betrieb der Website erforderlich und können nicht deaktiviert werden.', true],
        'functional' => ['Funktional', 'Diese Dienste stellen Zusatzfunktionen bereit, etwa Spamschutz, Terminbuchung oder Chat.', false],
        'statistics' => ['Statistik', 'Diese Dienste erfassen, wie die Website genutzt wird, um sie verbessern zu können.', false],
        'marketing' => ['Marketing', 'Diese Dienste werden eingesetzt, um Werbung auszuspielen und deren Erfolg zu messen.', false],
        'media' => ['Externe Medien', 'Inhalte von Video-, Karten- und Social-Media-Plattformen werden erst nach Einwilligung geladen.', false],
    ];
    public const CODE_FIELDS = ['html_head', 'html_body', 'js_default', 'js_accept', 'js_revoke'];
    public const ITEM_TYPES = ['cookie' => 'Cookie', 'local_storage' => 'Local Storage', 'session_storage' => 'Session Storage', 'indexed_db' => 'IndexedDB'];
    public const UNITS = ['session' => 'Sitzung', 'minutes' => 'Minuten', 'hours' => 'Stunden', 'days' => 'Tage', 'months' => 'Monate', 'years' => 'Jahre', 'persistent' => 'Unbegrenzt'];
    public const GCM_SIGNALS = ['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage', 'functionality_storage', 'personalization_storage', 'security_storage'];
    public const SETTING_DEFAULTS = [
        'layout' => 'box',            // box | bar | modal | offcanvas
        'position' => 'bottom-left',  // bottom-left | bottom-right | top-left | top-right
        'theme' => 'site',            // site (folgt dem Dunkelmodus der Website) | light | dark | auto
        'dismiss' => true,            // Schließen-Schaltfläche (×) ohne Entscheidung
        'open_mode' => 'always',      // Hinweis beim Seitenaufruf: always | on_demand (nur bei gesperrtem Inhalt) | never (nur auf Zuruf)
        'only_needed' => true,        // „Hinweis nur, wenn nötig“: kein Hinweis, solange nur Einbettungen mit Platzhalter aktiv sind (Consent::bannerRequired)
        'trigger' => false,           // schwebende Schaltfläche (Standard aus: „Datenschutz-Einstellungen“ steht im Fußbereich)
        'footer_link' => true,        // „Datenschutz-Einstellungen“ automatisch in der Rechtliches-Zeile der Kits
        'banner_groups' => false,     // Gruppen im Hinweis (nur Dialog/Off-Canvas)
        'days' => 365,                // Gültigkeit der Entscheidung
        'reload' => true,             // nach Widerruf neu laden
        'gpc' => 'reject',            // reject | ask | ignore
        'gcm_redaction' => true,
        'gcm_passthrough' => false,
        'gcm_wait' => 500,
        'retention' => 1095,          // Tage, 0 = nie löschen
        'privacy' => '',              // Link (page:ID, /pfad, https://…); leer = Einstellung des Kits
        'imprint' => '',
    ];

    /** Columns holding JSON in a service row */
    public const JSON_COLUMNS = ['description', 'params', 'param_defs', 'gcm', 'embed_hosts', 'csp', 'items', 'events', 'variants', 'hosts', 'sources', 'note'];

    /** Stored settings merged with the defaults */
    public static function settings(array $stored): array
    {
        return array_replace(self::SETTING_DEFAULTS, array_intersect_key($stored, self::SETTING_DEFAULTS));
    }
}
