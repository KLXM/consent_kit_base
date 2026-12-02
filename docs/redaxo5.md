# consent_kit für REDAXO 5 auf consent_kit_base – Plan

Stand 2026-11-29 · Entwurf, noch nichts umgesetzt.

Ausgangslage:

- **R5-AddOn** `FriendsOfREDAXO/consent_kit` 1.6.0 (PHP ≥ 8.2, REDAXO ^5.18), Namespace `FriendsOfRedaxo\ConsentKit`, acht eigene Tabellen, Konfiguration flach in `rex_config`.
- **Kern** `klxm/consent_kit_base` (PHP ≥ 8.4), Namespace `Klxm\ConsentKitBase`, Ports, fünf feste Gruppen, ein Dienst = eine Zeile mit JSON-Spalten. Genutzt von KLXM Studio und `klxm/consent_kit` (REDAXO 6).
- **Ziel:** consent_kit 2.0.0 für REDAXO 5 ist eine Hülle um den Kern wie das R6-AddOn, verlangt PHP ≥ 8.4 und übernimmt bestehende Installationen per Update. Wer PHP < 8.4 hat, bleibt auf 1.6.x (der R5-Installer bietet das Update dann gar nicht erst an).

Leitlinie: **Was allen drei Systemen nützt, gehört in den Kern** (Studio und R6 bekommen es mit); in die Hülle kommt nur, was an REDAXO 5 hängt (rex_sql, rex_clang, Artikel, YRewrite, Backend-Seiten, writeassist).

Hinweis zum Auftrag: Das R5-AddOn hat keinen Ordner `fragments/`; es nutzt nur das Core-Fragment `core/page/section.php`.

---

## 1. Funktionsabgleich R5 ↔ Kern

Folge: **Kern** = in den Kern übernehmen · **Hülle** = im R5-AddOn umsetzen · **entfällt** · **Bruch** = Verhalten ändert sich für bestehende Projekte.

### Ausgabe und Besucher

| Funktion | R5 1.6 | Kern | Folge |
|---|---|---|---|
| Einbindung | `OUTPUT_FILTER` LATE, Inline-Boot-Script (GCM-Default, `js_default`) direkt nach `<meta charset>` + Modul-Script vor `</head>`, Nonce | `Consent::filterHtml()`: JSON-Block + `consent.js` (defer) vor dem ersten Script/Stylesheet, **kein Inline-Code** | Hülle ruft `filterHtml()`. **Bruch:** `js_default` und der GCM-Default laufen nicht mehr synchron im `<head>`, sondern aus `consent.js` (defer) bzw. `/consent/js/_.d.js`. Fest im Template eingebautes GTM/gtag (nicht als Dienst) läuft damit *vor* dem Default → im Update-Bericht warnen. |
| Nonce am Script | `rex_response::getNonce()` | fehlt | **Kern** (klein): `ctx['nonce']` in `filterHtml()` an beide Tags hängen – sonst scheitern Sites mit Nonce-CSP. |
| `auto_inject` aus + `REX_CONSENT_KIT[]` / `Consent::head()` | ja, mit Marker gegen Doppel-Einbindung | Tags nur innerhalb von `filterHtml()` | **Kern:** Erzeugung der Tags als `Consent::headTags(array $ctx): string` herauslösen, `filterHtml()` erkennt `id="cms-consent-config"` und fügt nicht doppelt ein. Schalter `auto_inject` bleibt **Hülle**. |
| Web Component | `consent-kit.js` (1 117 Zeilen, ES-Modul, alles in einer Datei) | `consent.js` (≈ 5 KB) + `consent-ui.mjs` bei Bedarf | entfällt in der Hülle (Kern-Assets werden veröffentlicht). |
| JS-API `window.ConsentKit` | has, accepted, accept, open, onChange, withdraw, reset | `window.cmsConsent`, Alias `window.ConsentKit` mit derselben Schnittstelle (+ embed, allowEmbed) | übernommen, kein Bruch. |
| Ereignisse | `consentkit:ready`, `consentkit:change` (`detail: {accepted, rejected, action}`), dataLayer `consentkit_*` | identisch, zusätzlich `cms:consent` | kein Bruch. |
| `<script type="text/plain" data-consent="key">` | inline **und** `data-src` | nur `data-src` (inline wird wegen CSP verworfen, Warnung in der Konsole) | **Bruch** für Projekte mit Inline-Blocks. Entscheidung E5: Kern-Schalter `inline_scripts` (Standard aus; Update setzt ihn an). |
| Öffner der Einstellungen | `[data-consent-kit-open]`, `.consent-kit-open`, `.consent_manager-show-box`, `a[href="#consent-kit"]` | alle außer `.consent_manager-show-box`, dazu `#cookie-einstellungen`, `[data-consent-open]` | **Kern** (eine Zeile): `.consent_manager-show-box` ergänzen. |
| `<consent-kit>`-Attribute | `layout`, `position`, `theme`; `open()`, `close()` | gleich | kein Bruch. |
| `<consent-embed>` | `service`, `label`, `name`, `theme`, `style="--ck-embed-ratio"`, Attribut `loaded` | `service`, `label`, `name`, `ratio`, `loaded`, `<noscript>`-Link | kein Bruch (`--ck-embed-ratio` wirkt weiter). |
| Cookie | `consent_kit`, JSON `{id, e, rev, ts, a, r}`, Pfad `/`, SameSite=Lax, per Set-Cookie | `cms_consent`, **gleiches Format**, ID nur bei `consent_id` | **Kern:** Cookie-Name einstellbar (Abschnitt 3). Hülle setzt `consent_kit` und Pfad `/`. |
| Fingerabdruck je Dienst | `sha1([group key, required, key, provider, items(type,name,host)])[0..6]` | identische Formel | übernommen – Grundlage für die Übernahme der Einwilligungen. |
| Epoche („alle erneut fragen“) | Config `revision_bump` | Store-Wert `epoch` | Migration kopiert den Wert. |
| Sitzungsspeicher „geschlossen ohne Entscheidung“ | `consent_kit_dismissed` | `cms_consent_dismissed` (`cfg.dismissKey`) | Kern: zusammen mit dem Cookie-Namen einstellbar; unkritisch. |
| Speichern | `rex-api-call=consent_kit` (`Api\Save`), Sec-Fetch-Site `same-origin`/`none` | `Http::save()` (same-origin oder Origin), `embed_once` nur protokolliert | Hülle: `rex_api_function` `consent_kit` (Name bleibt). |
| Aktion `gpc` | GPC-Ablehnung wird gespeichert + protokolliert (`decide([], 'gpc')`) | GPC lehnt still ab, kein Eintrag, kein Cookie | **Kern:** `gpc` als Bezeichnung für Alt-Einträge in `Log::ACTIONS` (Anzeige/CSV). Verhalten neu: keine `gpc`-Einträge mehr → Changelog. |
| Dienst-Code | inline im Boot-Script bzw. per `new Function`/Script-Tag | Code als Datei `/consent/js/{key}.{teil}.js`, CSP-Hosts je Dienst | Hülle: `rex_api_function` `consent_kit_js` (+ `consent_kit_style`), siehe Abschnitt 4. |
| Rechtstext-Links, „quiet“ auf Datenschutz/Impressum | je Domain (`consent_kit_domain.privacy_article_id/imprint_article_id`, Fallback `*`) | eine Einstellung `privacy`/`imprint` + `Port\Links::legal()` | **Hülle:** `R5Links` liest die Artikel der aktuellen Domain, Einstellung ist Fallback. |
| Hinweis für Redakteure am Platzhalter | `rex_backend_login::createUser()` + `consent_kit[]` | `ctx['loggedIn']` + `Context::canManage()` | Hülle liefert beides. |
| Hinweis nur, wenn nötig / `open_mode` / `banner_groups` | ja | ja (portiert) | übernommen. |
| Erste Ebene: Zwecke, Anbieterzahl, Drittland; „Widerruf wirkt für die Zukunft“; Warnung „Notwendig lädt fremd“; Nachreichen gescheiterter Speicherungen | nein | ja | **neu für R5-Nutzer** (Gewinn, Changelog). |
| CSP-Quellen je Dienst | nein | `Consent::cspSources()` | Hülle: optional EP `CONSENT_KIT_CSP` für Projekte mit eigener CSP. |

### Inhalte und Einbettungen

| Funktion | R5 1.6 | Kern | Folge |
|---|---|---|---|
| `<oembed>` (CKEditor 5/TinyMCE) | `Oembed`: YouTube (nocookie, `start`), Vimeo (`dnt`, private Hash), andere Anbieter, wenn ein Dienst den Host kennt, sonst Link | `Basic\Embeds::rewrite()` nur YouTube/Vimeo ohne Start/Hash, **niemand ruft `rewrite()` auf** | **Kern:** `Basic\Embeds` um die R5-Fälle erweitern und `Consent::filterEmbeds(string $html): string` (oembed → iframe → `<consent-embed>`) bereitstellen; nützt TipTap/Studio genauso. Schalter `oembed` bleibt Hülle. |
| `block_embeds` (iframes bekannter Hosts im fertigen HTML verpacken) | `Embed::filter()` | fehlt | **Kern**, Teil von `filterEmbeds()` (bestehende `<consent-embed>` aussparen). |
| `Consent::embed($key, $html, $options)` | ja (`title`, `ratio`, `poster`) | ja (+ `link`, `<noscript>`, `poster` ab beta.5) | Fassade. Vorschaubild-Proxy für YouTube/Vimeo ab beta.6 im Kern (`Thumbnail`, optionaler Port `Thumbnails`, `Http::thumbnail()`; Einstellung `video_poster`). |
| Dienste-Übersicht für die Datenschutzerklärung | `Consent::overview($level)`, `REX_CONSENT_KIT[output=overview]` | fehlt | **Kern:** `Consent::overview(int $level = 3)` portieren (Klasse `consent-kit-overview` beibehalten); nützt allen. |
| REX_VAR | `REX_CONSENT_KIT[]`, `[output=overview level=3]` | – | Hülle, unverändert. |

### Daten und Verwaltung

| Funktion | R5 1.6 | Kern | Folge |
|---|---|---|---|
| Gruppen | eigene Tabelle, frei anlegbar, Reihenfolge, Name/Beschreibung je Sprache, `required` | fest: necessary, functional, statistics, marketing, media; Texte aus `I18n` | **Bruch** für eigene Gruppen (Zuordnung in Abschnitt 2). Eigene Gruppen-*Texte* bleiben über die Text-Überschreibungen (nächste Zeile). |
| Texte je Sprache | Config `texts[code][key]`, ~50 Schlüssel, Standards de/en/nl/it/fr/es | nur `intro` je Sprache; übrige Texte fest (de + en/es/fr/it/nl) | **Kern:** Einstellung `texts` = `[lang => [key => text]]` über alle Schlüssel von `Consent::texts()` plus `group.<key>.name`/`group.<key>.description`; `intro` geht darin auf (bleibt lesbar). Revision speichert sie bereits mit (Nachweis). |
| Zweck je Speichereintrag | JSON je Sprachcode | nur `purpose_de`, `purpose_en` | **Kern:** `items[].purpose` als Sprach-Map (`pick()`), `purpose_de/_en` weiter lesbar. Ohne das verlieren mehrsprachige R5-Sites (nl, fr …) Texte. |
| Beschreibung je Sprache | JSON | JSON (`pick`) | übernommen. |
| Domains | Tabelle `consent_kit_domain` (Host, Datenschutz-/Impressum-Artikel), `*` als Fallback, YRewrite-Abgleich | `Context::domains()`/`domainId()`/`hostOf()` – Domain-IDs als Strings | **Hülle:** Tabelle bleibt (Schema unverändert), `R5Context` bildet sie ab (`main` = `*`, `domain:<id>`). |
| Dienst je Domain an/aus | `domain_ids` (CSV, leer = alle) | `hosts` (Liste Domain-IDs, leer = alle) | Migration. |
| Varianten je Domain/Sprache | Tabelle `consent_kit_variant`, genaueste gewinnt | `variants` (JSON) mit `domain`, `lang`, `params`, Code-Feldern – gleiche Regel | Migration, kein Bruch. |
| Platzhalter `{{param}}`, `{{lang}}`, `{{domain}}` | ja; `{{domain}}` leer auf `*` | ja; `{{domain}}` = Host der Hauptdomain | kleiner Unterschied, Selbsttest der Hülle prüft „unvollständig“ vor/nach. |
| Conversion-Ereignisse | `Events` | `Events` (portiert, gleiches Format) | übernommen. |
| Nur Einbettung mit Platzhalter | `EmbedOnly` | `Compiler::embedOnlyIssues()` | entfällt in der Hülle. |
| Vorlagen | `presets/*.json` + `data/addons/consent_kit/presets` | gleiche Dateien + `third_country`, `csp`, `_csp.json`; `Context::presetsDir()` | Hülle zeigt `presetsDir()` auf denselben Datenordner – eigene Vorlagen bleiben. `PresetRepository`/`PresetIo` entfallen (Kern `Presets`). |
| Drittland, Quellen, Prüfdatum, Notiz, CSP je Dienst | nein (Quellen nur in der Vorlage) | Spalten `third_country`, `sources`, `verified`, `note`, `csp` | Migration füllt sie aus der Vorlage (Bericht: prüfen). |
| Protokoll | `consent_kit_log`, CSV-Listen, `clang`, Statistik | gleiche Felder, JSON-Listen, `lang`, CSV-Export im Kern | Migration (Abschnitt 2). |
| Revisionen | je Domain-ID, Hash nur über Dienste + Epoche, Schnappschuss ohne Texte | je Domain-ID, Hash über Dienste **und** gezeigte Texte/Darstellung | Alte Revisionen bleiben mit gleicher ID; nach dem Update entsteht je Domain/Sprache eine neue (erwartet). |
| Aufbewahrung | `log_days` (1095) | `retention` (1095) | Mapping. |
| Cronjob | `FriendsOfRedaxo\ConsentKit\Cronjob\LogPurge` | `Log::purge()` | **Hülle:** Klassenname muss bleiben (steht in `rex_cronjob.type`). |
| Konsole | `consent_kit:log-purge [--days]` | – | Hülle, Name bleibt; dazu `consent_kit:status`, `consent_kit:selftest` wie R6. |
| Rechte | `consent_kit[]`, `consent_kit[settings]`, `consent_kit[log]`, Werkzeuge nur Admin | `Context::canManage()` | Hülle, unverändert. |
| EP `CONSENT_KIT_CONFIG` | Konfiguration vor dem Cachen ändern (`domain`, `clang`) | kein Haken | **Kern:** `Config::filter(callable)` auf das Ergebnis von `Consent::config()`; Hülle reicht es als EP durch. **Bruch:** die Form des Subjects ist neu (siehe Abschnitt 5). |
| EP `CONSENT_KIT_SAVED` | nach jedem Protokolleintrag (`action`, `accepted`, `rejected`, `revision`, `gpc`, `host`) | kein Haken | **Kern:** `Log::listen(callable)` in `Log::add()`; Hülle → EP mit gleichen Parametern (Subject = Einwilligungs-ID, ggf. leer bei `consent_id` aus). |
| Cookie-Scanner (Backend) | `Api\Lookup` + `backend.js`: Seite im iframe laden, Cookies/Storage lesen, mit Einträgen der Dienste und dem Katalog abgleichen, Laufzeit vergleichen | fehlt | **Kern:** reine Funktion `Scanner::lookup(array $entries): array` (Abgleich mit `Config::services()` + Katalog) und das Scanner-Skript als Kern-Asset. **Hülle:** Backend-Endpunkt + Seite. |
| Open Cookie Database | Tabelle `consent_kit_catalog`, Import per `rex_socket` | fehlt | **Kern:** `Catalog::parse(string $csv)` + Ablage als Datei im Datenordner (kein DB-Port nötig), `Catalog::lookup()`. Download (HTTP) macht die Hülle (`rex_socket`). Tabelle entfällt. Lizenzhinweis Apache-2.0 in THIRD-PARTY-NOTICES. |
| Import aus consent_manager | `LegacyImporter` (Tabellen oder JSON-Export) | fehlt | **Kern:** `Import\ConsentManager::fromArray(array $data, array $clangCodes): array{services, notes}` ohne DB; **Hülle** liest die `rex_consent_manager_*`-Tabellen. Alte Gruppen → feste Gruppen (`required`→necessary, `external`→media, `services`→functional, sonst functional + Notiz). |
| Export/Import eigener Vorlagen (JSON) | `PresetIo` | `Presets::fromService()/import()` | entfällt in der Hülle. |
| BulkTranslator / WriteAssist | writeassist-AddOn (DeepL/KI), Sprachfelder und Frontend-Texte | – | **Hülle** (hängt am R5-AddOn writeassist); auf neue Felder umstellen (Beschreibung, Item-Zweck-Map, `texts`). |
| Gestaltung | ~45 Variablen `--ck-*`/`--ck-dark-*` (Config `css_vars`), eigenes Stylesheet `css_url`, Keks-Schaltfläche (`trigger_style`, `trigger_icon` aus Medienpool, `trigger_position`) | `Design`: 9 Farben (hell/dunkel) + 4 Maße, Kontrastprüfung, `/consent/style.css`; Basis-CSS kennt weitere `--ck-*` mit Standardwerten | **Kern (klein):** `Design` nimmt zusätzliche, geprüfte `--ck-*`-Rohwerte an (`extra`), die das Basis-CSS schon liest; `css_url` als zusätzliches Stylesheet im Shadow DOM. **Bruch:** Keks-Symbol, eigenes Trigger-Icon und eigene Trigger-Position entfallen (Trigger folgt `position`); MEDIA_IS_IN_USE-Schutz entfällt mit. |
| Theme-Wert | light, dark, auto | site, light, dark, auto | Migration übernimmt den Wert; ohne Design-System ist `site` = light. |
| GCM `auto`/`off` | ja | an, sobald ein Dienst Signale hat | **Kern** (klein): Einstellung `gcm` (`auto`/`off`). |
| Status/Checkliste in der Übersicht | ja | `Consent::statusLines()`, `health()`, `necessaryIssues()` | Hülle zeigt die Kern-Ergebnisse. |
| Konfiguration im Code | – (nur `Repository::saveService()` in install.php) | `Config::service()/settings()/design()`, Vorrang Code > DB > Vorlage | **Hülle:** R5 hat keine ClassDiscovery → Aufrufe in `boot.php` eines Projekt-AddOns, Fassade `ConsentKit::service()` o. Ä. Read-only-Anzeige im Backend. |
| Selbsttest | – | `bin/selftest` (71 Prüfungen) | Hülle: `consent_kit:selftest` (Kern + R5-Ports). |

---

## 2. Datenmigration

### Zieltabellen (rex_-Präfix über `rex::getTable()`)

Wie `consent_kit/src/Schema.php` (R6), mit `rex_sql_table`/`rex_sql_column`:

| Tabelle | Spalten |
|---|---|
| `consent_kit_service` | id, skey varchar(64)¹, grp varchar(20), active, embed_only, prio, name, description, provider, privacy_url, third_country, params, param_defs, html_head, html_body, js_default, js_accept, js_revoke, gcm, embed_hosts, csp, items, events, variants, hosts, preset, sources, verified, note, createdate, updatedate (+ createuser, updateuser wie bisher, schadet nicht) |
| `consent_kit_revision` | id, host varchar(190) (= Domain-ID), hash varchar(64), snapshot, createdate |
| `consent_kit_log` | id, consent_id varchar(40), createdate, host (= Domain-ID), revision_id, action, accepted (JSON), rejected (JSON), gpc, lang |
| `consent_kit_domain` | **unverändert** (Hülle): id, host, privacy_article_id, imprint_article_id |

¹ R5 erlaubt Schlüssel bis 64 Zeichen, der Kern bis 60 (`Http::code()`-Muster `{1,60}`, R6 `varchar(60)`). **Kern** auf 64 anheben, sonst Schlüssel kürzen = neuer Fingerabdruck.

Die Tabellennamen `service`, `revision`, `log` sind **dieselben wie in 1.6** bei anderem Aufbau. Deshalb: alte Tabellen umbenennen (`consent_kit_v1_*`), neue anlegen, Daten kopieren. Die umbenannten Tabellen sind zugleich die Sicherung (Abschnitt 5).

### Domain-IDs

| R5 | Kern-ID | Bezeichnung |
|---|---|---|
| Domain `host = '*'` | `main` | Host der Website (`rex::getServer()`) |
| Domain `id = 3, host = 'shop.example.org'` | `domain:3` | `shop.example.org` |

Stabil über die numerische ID (Host umbenennen bricht nichts), Muster wie Studio (`landing:3`). Verwendet in `service.hosts`, `variants[].domain`, `revision.host`, `log.host`.

### Dienste: Spalte für Spalte

Quelle `consent_kit_v1_service` (+ `item`, `variant`, `group`, `domain`), Ziel über `Schema::encodeService()`:

| Ziel | Quelle / Regel |
|---|---|
| skey | `key` |
| grp | Gruppe des Dienstes: Standardschlüssel 1:1; eigene Gruppe → siehe unten |
| active | `status` |
| embed_only | `embed_only` |
| prio | `prio` (Kern sortiert erst nach fester Gruppenfolge, dann prio) |
| name, provider, privacy_url | 1:1 |
| description | `description` (JSON je Sprache, Schlüssel = R5-Sprachcode) |
| params | `params` (JSON-Objekt) |
| param_defs | aus der Vorlage `preset` (`Presets::get()['params']`), sonst `[]` (Kern liest Platzhalter dann aus dem Code) |
| html_head … js_revoke | 1:1 |
| gcm | `gcm_signals` CSV → Liste (geschnitten mit `Schema::GCM_SIGNALS`) |
| embed_hosts | CSV → Liste |
| events | JSON 1:1 (`Events::normalize()`) |
| items | `consent_kit_v1_item` nach `prio, id`: `{type, name, host, value: duration_value, unit: duration_unit, purpose: {lang: text}, purpose_de, purpose_en}` – **Reihenfolge und type/name/host unverändert** (Fingerabdruck) |
| variants | `consent_kit_v1_variant` nach id: `{domain: '' \| 'domain:<id>', lang: clang, params, html_head …}` (`domain_id = 0` → `''`; Domain `*` ebenfalls `''`) |
| hosts | `domain_ids` CSV → `['domain:3', …]`; Domain `*` → `main`; leer bleibt leer (= alle) |
| preset | 1:1 |
| third_country, csp, sources, verified, note | aus der Vorlage, wenn `preset` gesetzt; sonst leer – im Bericht als „aus Vorlage ergänzt, prüfen“ |
| createdate, updatedate (createuser, updateuser) | 1:1 |

**Entfällt:** der eigene Dienst `consent_kit` (Vorlage `consent_kit`, Gruppe necessary) – der Kern bringt den Eintrag `_consent` selbst mit. Wurde er geändert (eigene Items), kommt das in den Bericht.

### Eigene Gruppen

Der Kern kennt nur necessary, functional, statistics, marketing, media. Regel je Dienst einer Nicht-Standard-Gruppe, erste passende gewinnt:

1. Gruppe `required = 1` → `necessary` (der Kern warnt, wenn dort fremde Hosts/GCM/Tracker-Vorlagen liegen).
2. Dienst hat eine Vorlage → deren `group`.
3. Gruppenschlüssel ähnelt einem Standard (Aliasse aus `LegacyImporter`: `required`, `external` → media, `services` → functional, `analytics`/`stats` → statistics, `ads`/`advertising` → marketing).
4. sonst `functional`.

Folgen, im Bericht je Dienst genannt:

- Neuer Fingerabdruck für diese Dienste (`grp` steckt darin) → Besucher werden **nur zu diesen Diensten** erneut gefragt. Das ist richtig: Der Zweck, unter dem eingewilligt wurde, hat sich geändert.
- Name/Beschreibung der eigenen Gruppe gehen verloren; Name/Beschreibung **geänderter Standardgruppen** werden als Text-Überschreibung (`texts[lang]['group.<key>.name']`) übernommen.
- Eigene Gruppenreihenfolge entfällt (feste Folge).
- Dienste ohne Gruppe (R5 „Ohne Gruppe“) werden nach 2.–4. zugeordnet, aber **inaktiv** gesetzt.

### Einstellungen (rex_config `consent_kit`)

Neu: Schlüssel `settings` (Kern-Einstellungen), `kv_*` (Store-Werte), `design` als `kv_design`. Alte flache Schlüssel bleiben bis 2.1 stehen (Rückweg), zusätzlich Kopie als `v1_config`.

| R5 | Kern / Hülle |
|---|---|
| layout, position, open_mode, only_needed, banner_groups, gpc | gleich |
| theme | gleich (light/dark/auto) |
| dismissible | dismiss |
| trigger | trigger (R5-Standard **true** bleibt erhalten; Kern-Standard wäre false) |
| consent_days | days (Kern begrenzt auf 400) |
| log_days | retention |
| reload_on_revoke | reload |
| gcm | gcm (neue Kern-Einstellung) |
| gcm_ads_data_redaction / gcm_url_passthrough / gcm_wait_for_update | gcm_redaction / gcm_passthrough / gcm_wait |
| revision_bump | kv `epoch` |
| texts | settings `texts` (bekannte Schlüssel), `intro` zusätzlich nach `settings.intro`; R5-Schlüssel ohne Gegenstück (`type_*`, `duration_*`, `consent_info`) in den Bericht |
| css_vars | kv `design`: `--ck-bg`→`bg`, `--ck-dark-bg`→`bg@dark`, `button-bg`→`button_bg` usw., `radius`/`button-radius` px → Zahl, `width` rem → Zahl, `font-size` rem → `font_size`; übrige geprüfte Werte → `design.extra`; Rest in den Bericht |
| css_url | Hülle/Kern `css_url` (zusätzliches Stylesheet) |
| auto_inject, oembed, block_embeds | Hülle (Schlüssel bleiben) |
| trigger_position, trigger_style, trigger_icon | entfallen (Bericht) |
| Domain `*`: privacy_article_id / imprint_article_id | settings `privacy`/`imprint` = `page:<id>` (Fallback); je Domain liest `R5Links` die Tabelle |
| – | `consent_id` = **true** für aktualisierte Installationen (Verhalten wie bisher, Entscheidung E3), neue Installationen Kern-Standard false |

### Revisionen

`INSERT INTO consent_kit_revision (id, host, hash, snapshot, createdate) SELECT id, <Domain-ID>, hash, JSON_OBJECT('format','r5','groups', snapshot), createdate FROM consent_kit_v1_revision` – **IDs bleiben**, damit `log.revision_id` und `rev` in alten Cookies weiter auf den richtigen Stand zeigen. `AUTO_INCREMENT` läuft danach weiter. Die Protokollansicht erkennt `format = r5` und zeigt den alten Schnappschuss (Gruppen/Dienste ohne Texte). Der erste Seitenaufruf nach dem Update legt je Domain/Sprache einen neuen Stand an, weil der Kern-Hash auch Texte und Darstellung enthält.

Domain-ID über `LEFT JOIN consent_kit_domain`: `host = '*'` → `main`, sonst `CONCAT('domain:', id)`; unbekannte domain_id → `main` + Bericht.

### Protokoll

Ein Statement, serverseitig (auch bei 3 Jahren Protokoll schnell genug, kein PHP-Speicher):

```sql
-- runs after RENAME consent_kit_log TO consent_kit_v1_log and creating the new table
INSERT INTO rex_consent_kit_log (id, consent_id, createdate, host, revision_id, action, accepted, rejected, gpc, lang)
SELECT l.id, l.consent_id, l.createdate,
       CASE WHEN l.host = '*' THEN 'main' WHEN d.id IS NOT NULL THEN CONCAT('domain:', d.id) ELSE l.host END,
       l.revision_id, l.action,
       IF(l.accepted = '', '[]', CONCAT('["', REPLACE(l.accepted, ',', '","'), '"]')),  -- keys are [a-z0-9_], no escaping needed
       IF(l.rejected = '', '[]', CONCAT('["', REPLACE(l.rejected, ',', '","'), '"]')),
       l.gpc, l.clang
FROM rex_consent_kit_v1_log l
LEFT JOIN rex_consent_kit_domain d ON d.host = l.host;
```

IDs und Aktionen bleiben unverändert (`gpc` wird nur noch angezeigt, siehe Kern-Änderung). Einträge mit `action = 'gpc'` zählen in der Statistik wie bisher.

### Katalog

`consent_kit_catalog` wird nicht übernommen; Werkzeuge → „Open Cookie Database laden“ lädt neu in die Kern-Datei. Die alte Tabelle bleibt als `consent_kit_v1_catalog` bis zur Bereinigung.

---

## 3. Besucher-Einwilligungen

**Befund:** Das Cookie-Format ist im Kern identisch (`{id, e, rev, ts, a: {key: fp}, r: {key: fp}}`, URL-kodiertes JSON, Pfad `/`), und der Fingerabdruck je Dienst wird mit **derselben Formel** berechnet. Unterschiedlich sind nur der Name (`consent_kit` ↔ `cms_consent`) und die Herkunft der Epoche.

**Möglichkeiten:**

| | Weg | Folge |
|---|---|---|
| A | Neuer Name `cms_consent`, alle einmal neu fragen | einfach, rechtlich immer sauber; Einwilligungsquote sinkt, alle Besucher sehen den Hinweis erneut, alter Cookie bleibt als Leiche bis Ablauf |
| B | Alten Cookie beim ersten Aufruf serverseitig umschreiben | zusätzliche Logik, zwei Cookies im Übergang, kein Mehrwert gegenüber C |
| **C** | **Kern macht den Cookie-Namen einstellbar, die R5-Hülle behält `consent_kit`** | alte Cookies gelten unverändert weiter; je Dienst entscheidet der Fingerabdruck |

**Empfehlung: C.**

```php
// Core (new, small): name of the decision cookie and the session key, set by the host before the first request
Config::cookie('consent_kit', 'consent_kit_dismissed');
// Consent::COOKIE stays as default; Consent::cookieName() replaces direct uses in Consent, Http, Compiler::own()
```

Begründung:

- **Inhaltlich deckt die alte Einwilligung dasselbe ab.** Eine Einwilligung gilt für bestimmte Zwecke und Verarbeitungen (Art. 4 Nr. 11, Art. 6 Abs. 1 lit. a DSGVO; § 25 Abs. 1 TDDDG). Ein Wechsel der Software oder der Gestaltung des Hinweises ändert weder Zweck noch Anbieter noch die Speichereinträge. Neu gefragt werden muss, wenn sich diese ändern (EDSA-Leitlinien 05/2020) – genau das bildet der Fingerabdruck ab: Ändern sich Gruppe, Anbieter oder Cookies eines Dienstes (z. B. durch die Zuordnung eigener Gruppen), gilt die Entscheidung für **diesen** Dienst nicht mehr.
- **Der Nachweis (Art. 7 Abs. 1, Art. 5 Abs. 2 DSGVO) bleibt geschlossen:** Alte Cookies tragen immer eine Einwilligungs-ID (R5 hatte keine Option ohne). Protokoll und Revisionen werden mit **unveränderten IDs** übernommen, also führt `id` → Protokolleintrag → `revision_id` → Schnappschuss wie vor dem Update. Ein neuer Cookie-Name würde diese Kette nicht verbessern, nur die bestehenden gültigen Entscheidungen verwerfen.
- **Epoche:** `revision_bump` wird zu `kv_epoch`; alte Cookies mit `e = revision_bump` bestehen die Prüfung in `Consent::state()` und `readCookie()`.
- **Wer einen klaren Schnitt will** (z. B. weil eigene Gruppen zusammengelegt oder Texte deutlich geändert wurden), nutzt nach dem Update „Alle Besucher erneut fragen“ (Epoche +1). Der Update-Bericht empfiehlt das ausdrücklich, wenn eigene Gruppen umgehängt wurden.
- Ohne die Kern-Änderung fällt die Umstellung auf A zurück – das ist kein Rechtsrisiko, nur ein Komfortverlust. Für die Hülle bleibt der Cookie-Name ohnehin dauerhaft `consent_kit` (kein späterer zweiter Wechsel).

Details, die mitlaufen müssen:

- Der Kern-Eintrag `_consent` in „Notwendig“ nennt dann den eingestellten Namen.
- Cookie-Pfad in der Hülle **immer `/`** (wie 1.6 und wie `consent-ui.mjs`), sonst entstehen zwei Cookies gleichen Namens.
- Mit `consent_id = true` (Update) bekommt auch jede neue Entscheidung eine ID wie bisher. Schaltet der Betreiber die ID ab (Kern-Empfehlung nach DSK OH Digitale Dienste Rn. 84), behalten alte Cookies ihre ID bis zur nächsten Entscheidung; danach ist sie leer.

---

## 4. Ports, Endpunkte, Ausgabe, Fassaden

### Aufbau des AddOns 2.0

```
consent_kit/
  package.yml            # version 2.0.0, php >=8.4, redaxo ^5.18
  boot.php               # perms, Ports::register(), api functions, cronjob, OUTPUT_FILTER, EPs
  install.php            # fresh install or migration (detects 1.x schema), see section 5
  update.php             # migration 1.x -> 2.0
  uninstall.php
  lib/                   # FriendsOfRedaxo\ConsentKit\… (hull + facades)
    Port/R5Store.php  Port/R5Texts.php  Port/R5Links.php  Port/R5Context.php  Port/R5Theme.php
    Api/Save.php  Api/Js.php  Api/Style.php  Api/Lookup.php
    Migration/V1.php     # migration + report + rollback
    Backend/…            # pages: services, settings, design, texts, log, tools, help
  autoload.php           # own PSR-4 loader for the core (no Composer at install time), see section 5a
  vendor/klxm/consent_kit_base/   # core, committed in the addon (src, lang, presets, assets, LICENSE, VERSION)
  tools/base-update.php  # fetches a tag/ref of KLXM/consent_kit_base into vendor/ and assets/
  assets/                # core website files (consent.js, consent-ui.mjs, consent.css) + backend.*
```

Der Kern liegt fertig im AddOn (`vendor/klxm/consent_kit_base`, eingecheckt), Composer läuft bei der Installation nicht; Laden und Aktualisieren beschreibt Abschnitt 5a. Die Website-Dateien des Kerns liegen zusätzlich in `assets/`, damit der R5-Installer sie wie gewohnt veröffentlicht; `R5Context::assetPath()` zeigt auf `rex_path::addonAssets()`.

### Ports

```php
// boot.php
use Klxm\ConsentKitBase\Basic\Embeds;
use Klxm\ConsentKitBase\Basic\Sanitizer;
use Klxm\ConsentKitBase\Config;
use Klxm\ConsentKitBase\Ports;

Ports::register(new R5Store(), new R5Texts(), new R5Links(), new R5Context(), new R5Theme(), new Sanitizer(), new Embeds());
Config::cookie('consent_kit', 'consent_kit_dismissed'); // keep visitors' decisions (section 3)
```

| Port | R5-Umsetzung |
|---|---|
| `R5Store` | wie `RexStore` (R6) mit `rex_sql::factory()` und `rex::getTable('consent_kit_service')` usw.; Einstellungen in `rex_config` (`settings`, `kv_*`); Cache der Dienste je Request; nach jeder Änderung `Consent::flush()` und `rex_path::addonCache('consent_kit')` leeren. `ready()` = neue Tabellen vorhanden **und** keine offene Migration. |
| `R5Texts` | `rex_clang::getAll()` → Codes klein, Schreibweise wie in den R5-Daten (`de`, `de_at`; Unterstrich beibehalten, damit JSON-Schlüssel passen); `defaultLanguage()` = `rex_clang::getStartId()`; `currentLanguage()` = `rex_clang::getCurrent()`; `adminLanguage()` = erste zwei Zeichen von `rex_i18n::getLanguage()`. |
| `R5Links` | Artikel der aktuellen Domain (`consent_kit_domain`), sonst Einstellung `privacy`/`imprint` (`page:ID`, `redaxo://ID`, URL); `rex_article::get($id, $clangId)` online prüfen, URL mit `rex_getUrl()` – mit YRewrite absolut zur richtigen Domain. `currentPageId()` = `rex_article::getCurrentId()`. |
| `R5Context` | `enabled()` = Config-Schalter; `domains()` aus `consent_kit_domain` (`main` zuerst, YRewrite-Abgleich wie `Repository::syncYrewriteDomains()` nur im Backend); `domainId()` = normalisierter `HTTP_HOST` gegen die Tabelle; `hostOf()`; `ownHosts()` inkl. YRewrite-Domains und www-Varianten; `url()` → API-Funktionen (unten); `asset()` **absolut** (siehe Fallstrick); `presetsDir()` = `rex_path::addonData('consent_kit', 'presets')`; `isAdmin()` = `rex::isBackend()`; `canManage()` = Backend-User bzw. im Frontend `rex_backend_login::createUser()` mit `consent_kit[]`. |
| `R5Theme` | ohne Design-System: `available()` false. Optional EP `CONSENT_KIT_THEME` (Subject: Token-Array), damit Projekte ihre Farben liefern; `version()` = Hash davon. |

**Fallstrick URLs:** `rex_url::frontendController()` und `rex_url::addonAssets()` liefern im Frontend relative Pfade, die auf `/de/seite/` ins Leere zeigen. Die Hülle baut absolute Pfade wie `Frontend::absolute()` in 1.6 (Basis aus dem Controller-Pfad, Installationen im Unterverzeichnis berücksichtigen; mit YRewrite `rex_yrewrite::getCurrentDomain()->getPath()`).

### Endpunkte ohne Rewriter

Alle über `rex_api_function` (`published = true`, keine CSRF-Prüfung), Antwort aus dem Kern-Tupel `[status, headers, body]` wie `Endpoints::send()` (R6): Puffer leeren, Status, Header (`Set-Cookie` nicht ersetzen), Body, `exit`.

| Kern-Pfad | R5-Adresse | Klasse |
|---|---|---|
| `/consent/save` | `/index.php?rex-api-call=consent_kit` (Name wie 1.6) | `Api\Save` → `Http::save($post, $_SERVER, $host, rex_request::isHttps(), '/')` |
| `/consent/js/` | `/index.php?rex-api-call=consent_kit_js&file=` (Kern hängt `matomo.a.js&l=de&v=…` an, Muster aus `RexContext::url()`) | `Api\Js` → `Http::code($_GET['file'], $_GET)` |
| `/consent/style.css` | `/index.php?rex-api-call=consent_kit_style` | `Api\Style` → `Http::style($_GET)` |
| Scanner | `rex-api-call=consent_kit_lookup` (nur Backend/Admin) | `Api\Lookup` → `Scanner::lookup()` |

Ratenbegrenzung für `save` wie `RateLimit` (R6) mit HMAC der IP in `rex_path::addonCache()` – die IP wird nicht gespeichert. Hinweis: Jede Code-Datei ist ein voller REDAXO-Aufruf; durch `v=` sind sie ein Jahr cachebar, das reicht.

### Ausgabe

```php
// boot.php (frontend)
if (rex::isFrontend()) {
    rex_extension::register('OUTPUT_FILTER', static function (rex_extension_point $ep): string {
        $html = (string) $ep->getSubject();
        if (rex_get('rex-api-call', 'string', '') !== '') {
            return $html; // endpoints answer themselves
        }
        $addon = rex_addon::get('consent_kit');
        if ($addon->getConfig('oembed', true) || $addon->getConfig('block_embeds', false)) {
            $html = Consent::filterEmbeds($html); // core (new): <oembed> and iframes of known hosts -> <consent-embed>
        }
        if (!$addon->getConfig('auto_inject', true)) {
            return $html; // REX_CONSENT_KIT[] / Consent::head() in the template
        }
        $user = rex_backend_login::createUser();
        return Consent::filterHtml($html, [
            'page' => ['id' => rex_article::getCurrentId()],
            'loggedIn' => null !== $user,
            'nonce' => rex_response::getNonce(), // core (new)
        ]);
    }, rex_extension::LATE);
}
```

### Fassaden (bleiben dünn, Namespace `FriendsOfRedaxo\ConsentKit`)

| Fassade | Bleibt | Grund |
|---|---|---|
| `Consent::head()`, `has()`, `embed()`, `oembed()`, `overview()`, `state()`, `domain()` | ja, delegiert an den Kern; `domain()` liefert die alte Form `{id, host, privacy_article_id, imprint_article_id}` | in Templates/Modulen verbreitet, dokumentiert in `docs/07_api.md` |
| `Consent::config()` | ja, **@deprecated**, liefert die neue Kern-Konfiguration | Form ändert sich (Bruch), Aufruf soll nicht fatal enden |
| `rex_var_consent_kit` | ja, unverändert | REX_VAR in Templates |
| `Cronjob\LogPurge`, `Command\LogPurge` | ja | Klassenname in `rex_cronjob`, Konsolenname in Skripten |
| `Log::purge()`, `Log::stats()` | ja, delegiert | dokumentiert |
| `Cache::clear()` | ja (`Consent::flush()` + Cache-Ordner) | wird in Projekten nach eigenen DB-Änderungen aufgerufen |
| `Repository::serviceKeyExists()`, `Repository::saveService($id, $data, $items, $variants)` | ja, **@deprecated**, alte Form → Kern-Zeile (group_id/domain_id → grp/Domain-ID) | dokumentiertes Muster für install.php von Projekt-AddOns |
| `PresetRepository::all()`, `get()`, `toService()` | ja, **@deprecated**; `toService()` liefert weiter `[$data, $items]` | gehört zum selben Muster |
| `Repository::groups()` | ja, liefert die fünf festen Gruppen in alter Form | lesender Code bricht nicht |
| neu: `ConsentKit::service()/settings()/design()` | Aufruf von `Config::*` in `boot.php` eines Projekt-AddOns | Ersatz für Repository-Code, Vorrang Code > DB > Vorlage |
| `Embed`, `Oembed`, `Events`, `EmbedOnly`, `Frontend`, `Texts`, `I18n`, `Installer`, `LegacyImporter`, `PresetIo`, `Catalog`, `Repository` (Rest) | **entfallen** | intern; Changelog nennt den Ersatz |
| API `rex-api-call=consent_kit` | ja | gespeicherte/gecachte Seiten, eigene Formulare |
| EPs `CONSENT_KIT_CONFIG`, `CONSENT_KIT_SAVED` | ja, Namen und Parameter bleiben, Subject von `CONFIG` neu | siehe Abschnitt 5 |

Die Fassaden kommen mit 2.0 und werden frühestens in 3.0 entfernt (`@deprecated` + `trigger_error(E_USER_DEPRECATED)` nur im Debug-Modus).

---

## 5. Brüche und Updateweg

### Brüche für bestehende Projekte

1. **PHP ≥ 8.4.** Ältere Server bleiben auf 1.6.x.
2. **Feste Gruppen:** eigene Gruppen werden umgehängt (Abschnitt 2), Gruppenreihenfolge fest; betroffene Dienste werden neu abgefragt.
3. **Zeitpunkt von `js_default` und GCM-Default:** nicht mehr inline im `<head>`, sondern nach dem Laden von `consent.js` (defer). Über Dienste eingebundenes GTM/gtag ist unkritisch (lädt ohnehin erst danach); **fest im Template eingebautes GTM muss als Dienst angelegt werden.** Bericht + Selbsttest suchen `googletagmanager.com`/`gtag(` im Template-Code.
4. **Inline `<script type="text/plain" data-consent>`** laufen nur mit `inline_scripts` (E5).
5. **Gestaltung:** nur Kern-Farben/-Maße + geprüfte Extra-Variablen; Keks-Symbol, eigenes Trigger-Icon, eigene Trigger-Position entfallen. Der Hinweis sieht nach dem Update etwas anders aus (Kern-CSS).
6. **Texte:** neue Standardtexte des Kerns (u. a. erste Ebene mit Zwecken/Anbietern, Widerrufshinweis). Eigene Überschreibungen werden übernommen, soweit der Schlüssel existiert.
7. **`CONSENT_KIT_CONFIG`:** Subject hat die Kern-Form (`v`, `rev`, `epoch`, `cookie`, `endpoint`, `code`, `ui`, `css`, `layout` …, `groups[].services[]` mit `head`/`body` als Schritte statt HTML, kein `jsAccept`/`jsRevoke`/`jsDefault`, kein `embedOnlyBlockers`). Läuft jetzt bei jedem Aufbau (kein JSON-Cache mehr), Subscriber müssen günstig sein.
8. **`Consent::config()`** und alle internen Klassen (Repository-Rest, Cache::build, Frontend, Embed, Oembed …) ändern sich bzw. entfallen.
9. **Protokoll:** keine neuen `gpc`-Einträge mehr, neu `embed_once`; nach dem Update neue Revisionsnummern.
10. **Open Cookie Database** muss einmal neu geladen werden.
11. Neue Endpunkte `consent_kit_js`/`consent_kit_style`: Sites mit eigener CSP brauchen nichts Neues (`'self'`), Sites mit Nonce-CSP profitieren vom Nonce am Script.

### Updateweg 1.6 → 2.0.0

`update.php` läuft im neuen Ordner, **bevor** der alte ersetzt wird; die alten Klassen `FriendsOfRedaxo\ConsentKit\*` können schon geladen sein. Deshalb nutzt die Migration nur `rex_sql`/`rex_sql_table` und Kern-Klassen (`Klxm\ConsentKitBase\*`, vorher nie geladen; `require __DIR__ . '/autoload.php'` des neuen Ordners, Abschnitt 5a), keine gleichnamigen neuen Hüllen-Klassen – oder lädt `lib/Migration/V1.php` unter einem Namen, den 1.6 nicht kennt.

Schritte (`Migration\V1::run()`, idempotent, Marker `schema_version` in `rex_config`):

1. **Vorprüfung:** alte Tabelle `consent_kit_service` mit Spalte `group_id` vorhanden? Marker < 2? Sonst nichts tun. Hinweis im Installer: vorher Datenbank sichern (backup-AddOn).
2. **Config sichern:** alle Schlüssel nach `v1_config`.
3. **Umbenennen** in einem Statement: `RENAME TABLE …service TO …v1_service, …group TO …v1_group, …item TO …v1_item, …variant TO …v1_variant, …revision TO …v1_revision, …log TO …v1_log, …catalog TO …v1_catalog` (atomar). `consent_kit_domain` bleibt, Kopie nach `…v1_domain`.
4. **Neue Tabellen** anlegen (Abschnitt 2).
5. **Dienste** migrieren (PHP-Schleife, Kern `Schema::encodeService()`, Vorlagen über `Presets`).
6. **Revisionen** und **Protokoll** per `INSERT … SELECT` (IDs bleiben).
7. **Einstellungen**, Epoche, Design, Texte schreiben.
8. **Bericht** als `migration_report` in `rex_config` (eigene Gruppen, entfallene Design-Werte/Texte, gekürzte Schlüssel, ergänzte Vorlagenfelder, Template-GTM, Inline-Blocks) – erscheint im Backend, bis er bestätigt wird.
9. Cache-Ordner leeren, Kern-Assets liegen schon in `assets/`.
10. Marker `schema_version = 2`.

**Fehler:** Jeder Schritt ab 3 in `try`; bei Ausnahme neue Tabellen löschen, `v1_*` zurückbenennen, Config aus `v1_config` zurückschreiben und das Update abbrechen (Meldung über die R5-Installer-Konvention `updatemsg` bzw. Ausnahme – am R5-Installer prüfen). Weil der alte Ordner dann noch nicht ersetzt ist, läuft 1.6 weiter.

**Ohne update.php:** Wer 2.0 per FTP über 1.6 kopiert und neu installiert, landet in `install.php`. Darum erkennt `install.php` das 1.x-Schema ebenfalls und ruft dieselbe Migration; zusätzlich meldet `boot.php` im Backend „Migration ausstehend“, solange `v1`-Tabellen ohne Marker existieren, und das Frontend bleibt so lange still (`R5Store::ready()` false = kein Hinweis, keine Dienste – sicherer als halb migriert).

**Rückweg:**

- `v1_*`-Tabellen und `v1_config` bleiben bis zur Bereinigung (Werkzeuge → „Sicherung von 1.x löschen“, frühestens nach Bestätigung; spätestens 2.1 fragt danach).
- Konsole `consent_kit:rollback-v1`: Protokolleinträge seit dem Update zurück ins 1.x-Format (`JSON → CSV`, `domain:3` → Host) in `v1_log`, neue Tabellen umbenennen (`…v2_*`), `v1_*` zurückbenennen, Config zurückschreiben. Danach 1.6.0 installieren (ZIP oder Installer, Ordner ersetzen ohne Reinstall).
- `uninstall.php` von 2.0 löscht neue **und** `v1_*`-Tabellen – deshalb im Rückweg ausdrücklich nicht deinstallieren.
- Einwilligungen der Besucher überstehen beide Richtungen (gleicher Cookie, gleiche Fingerabdrücke).

Begleitend: Branch `1.x` für Sicherheitskorrekturen (PHP 8.2/8.3), mindestens bis Ende der aktiven Unterstützung von PHP 8.3.

---

## 5a. Kern mitliefern und aktualisieren

Vorgabe: R5-AddOns auf GitHub bringen ihre Abhängigkeiten selbst mit; bei der Installation (Installer, ZIP, FTP) läuft **kein Composer**. consent_kit_base wird deshalb unverändert ins AddOn kopiert und eingecheckt – dasselbe Verfahren wie KLXM Studio (`extensions/consent_kit/tools/base-update.php`).

### Ablage

```
consent_kit/
  vendor/klxm/consent_kit_base/
    src/  lang/  presets/  assets/      # assets also here: Design::css() reads assets/css/consent.css next to src/
    LICENSE  THIRD-PARTY-NOTICES.md
    VERSION                             # written by tools/base-update.php
  assets/js/consent.js  assets/js/consent-ui.mjs  assets/css/consent.css   # published by the R5 installer
  autoload.php
  tools/base-update.php
```

Nicht übernommen: `bin/`, `docs/`, `composer.json`, `CHANGELOG.md` des Kerns (CHANGELOG nur verlinkt in VERSION). Im Kern wird **nichts** von Hand geändert; Korrekturen gehen als Commit nach KLXM/consent_kit_base und kommen per Skript zurück.

### Aktualisieren: `tools/base-update.php`

Wie das Studio-Skript (Ordner vollständig ersetzen, im Kern entfernte Dateien hier löschen, Probelauf), erweitert um GitHub als Quelle:

```bash
# from a local working copy (git archive of a ref)
php tools/base-update.php --from=/path/to/consent_kit_base --ref=v2.0.0-beta.3 [--dry-run]
# from GitHub (tag or commit): shallow clone into a temp dir, then the same copy step
php tools/base-update.php --tag=v2.0.0-beta.3 [--dry-run]
```

- Quelle GitHub: `git clone --depth 1 --branch <tag> https://github.com/KLXM/consent_kit_base.git <tmp>` (ohne git: Tarball `https://codeload.github.com/KLXM/consent_kit_base/tar.gz/refs/tags/<tag>` über `PharData` entpacken). Nur Tags oder volle Commit-Hashes, keine Branches – der Stand muss reproduzierbar sein.
- Prüft vor dem Kopieren: `composer.json` des Kerns verlangt höchstens die PHP-Version aus `package.yml`; Kern-Hauptversion passt zur Hülle (`KERNEL_COMPAT` in der Hülle, z. B. `2.`).
- Schreibt `vendor/klxm/consent_kit_base/VERSION`:

```
consent_kit_base v2.0.0-beta.3 (a1b2c3d, 2026-12-04) – https://github.com/KLXM/consent_kit_base
source: github | /path/to/consent_kit_base
copied with tools/base-update.php on 2026-12-05 – unchanged
```

- Gibt am Ende aus, was zu tun ist: `php redaxo/bin/console consent_kit:selftest`, CHANGELOG des AddOns ergänzen („Kern auf v2.0.0-beta.3“), committen.
- `tools/` kommt nicht ins Installer-Paket (Ausschluss im Workflow `publish-to-redaxo.yml` bzw. `.gitattributes export-ignore`).

**CI:** Ein Job liest den Stand aus VERSION, führt `base-update.php --tag=<stand> --dry-run` aus und schlägt fehl, wenn sich etwas ändern würde (= jemand hat im mitgelieferten Kern editiert oder VERSION passt nicht); danach Kern-Selbsttest (`php vendor/klxm/consent_kit_base/…` über eine Kopie von `bin/selftest` im Job) und PHP-Lint gegen 8.4.

### Laden ohne Composer: `autoload.php`

Eigener PSR-4-Lader, eingebunden aus `boot.php` **und** aus `install.php`/`update.php` (dort ist `lib/` noch nicht im Autoloader). Er liegt bewusst außerhalb von `lib/`, damit der R5-Klassenindex ihn nicht mit einsammelt; auf eine automatische Erfassung von `vendor/` durch REDAXO 5 verlässt sich die Hülle nicht.

```php
<?php
// autoload.php – PSR-4 loader for the bundled core klxm/consent_kit_base (no Composer at install time)

if (!class_exists(Klxm\ConsentKitBase\Ports::class)) { // a Composer-installed core (project vendor/) wins
    spl_autoload_register(static function (string $class): void {
        $prefix = 'Klxm\\ConsentKitBase\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $file = __DIR__ . '/vendor/klxm/consent_kit_base/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}
```

`class_exists()` mit Autoload prüft zuerst, ob schon ein anderer Lader den Kern liefert; nur sonst registriert sich der eigene. Die Hüllen-Klassen (`FriendsOfRedaxo\ConsentKit\*`) bleiben in `lib/` und werden wie gewohnt von REDAXO geladen.

### Projekte mit Composer

- **Normalfall:** nichts tun – das AddOn bringt den Kern mit, Projekt-Composer bleibt unberührt.
- **Projekt hat `klxm/consent_kit_base` selbst per Composer** (z. B. eigenes Projekt-AddOn, ydeploy mit Root-`vendor/autoload.php`): Ist dieser Lader vor dem Boot von consent_kit registriert, gewinnt der Projekt-Stand (siehe `class_exists`-Prüfung). Die Hülle prüft dann die Verträglichkeit: Hauptversion des geladenen Kerns (Kern-Ergänzung: Konstante `Klxm\ConsentKitBase\Ports::VERSION`, gepflegt beim Taggen) gegen `KERNEL_COMPAT`; passt sie nicht, Hinweis im Backend und `consent_kit:selftest` schlägt fehl. Empfehlung in der Doku: im Projekt **nicht** zusätzlich per Composer verlangen, oder exakt den Stand aus `VERSION` pinnen.
- Wird der Projekt-Lader erst **nach** consent_kit registriert, lädt der mitgelieferte Kern; der spätere Composer-Lader findet die Klassen bereits geladen – kein Konflikt, nur zwei Kopien auf der Platte.
- **REDAXO 6/Studio** sind davon nicht betroffen (R6 per Composer, Studio mit eigenem `base-update.php`); alle drei nutzen dieselben Tags von KLXM/consent_kit_base.

---

## 6. Arbeitspakete

Größe grob: S ≤ 1 Tag, M 2–3 Tage, L 4–7 Tage.

| # | Paket | Ort | Größe |
|---|---|---|---|
| 1 | **Kern-Ergänzungen, Teil A (Voraussetzung):** `Config::cookie()`/`Consent::cookieName()`; `texts`-Überschreibungen inkl. Gruppen-Texte; Item-Zweck als Sprach-Map; `skey` bis 64; `gcm` auto/off; `Log::ACTIONS` + `gpc`-Bezeichnung; `.consent_manager-show-box`; Nonce; `headTags()` + Marker; `Config::filter()`, `Log::listen()`; `Ports::VERSION`; Selbsttest-Fälle (Fingerabdruck R5 = Kern, Cookie aus 1.6 gültig) | Kern | M |
| 2 | **Kern-Ergänzungen, Teil B:** `Consent::overview()`; `Consent::filterEmbeds()` + `Basic\Embeds` mit R5-Fällen; `Design.extra` + `css_url`; `inline_scripts`-Schalter (E5) | Kern | M |
| 3 | **Kern-Werkzeuge:** `Scanner::lookup()` + Scanner-Skript, `Catalog` (OCD-Parser, Datei-Ablage), `Import\ConsentManager` | Kern | M |
| 4 | **Hülle Grundgerüst:** package.yml 2.0.0, Kern mitliefern (`autoload.php`, `tools/base-update.php`, VERSION, CI-Prüfung – Abschnitt 5a), Ports, API-Funktionen, RateLimit, OUTPUT_FILTER, REX_VAR, Rechte, Cronjob, Konsole (purge, status, selftest) | Hülle | M |
| 5 | **Migration:** `Migration\V1` (update.php + install.php + Backend-Hinweis), Bericht, Rollback-Befehl; Testläufe gegen Kopien echter 1.6-Installationen (mehrere Domains mit YRewrite, Varianten, eigene Gruppen, mehrsprachig, großes Protokoll) | Hülle | L |
| 6 | **Fassaden** (Consent, Repository, PresetRepository, Cache, Log, `ConsentKit::service()`) | Hülle | S |
| 7 | **Backend neu auf dem Kern:** Dienste (Liste mit Domain-Matrix, Formular mit Items/Varianten/Ereignissen/Erweitert, Vorlagen-Auswahl, Code-Dienste read-only), Einstellungen, Gestaltung (Kern-Design + Kontrastprüfung + Vorschau), Texte, Protokoll (Filter, Schnappschuss alt/neu, CSV aus dem Kern, Statistik), Werkzeuge (Scanner, OCD, consent_manager-Import, Vorlagen-Import/-Export, Sicherung 1.x), Hilfe. Nur Core-Styles. | Hülle | L (größter Brocken; `ServiceController` 931 Zeilen) |
| 8 | **writeassist** (BulkTranslator/WriteAssist) auf neue Felder | Hülle | S |
| 9 | **Doku:** docs/*.md (API, Cookie, Tabellen, EPs), Kapitel „Umstieg 1.x → 2.0“, CHANGELOG 2.0.0 mit allen Brüchen, README (PHP 8.4, gemeinsamer Kern) | Hülle | M |
| 10 | **Erprobung:** Beta auf 2–3 echten Sites, Prüfung Cookie-Übernahme, GCM-Zeitpunkt (Tag Assistant), CSP, YRewrite-Mehrdomain; Kern-Selbsttest + R5-Selbsttest in CI | beide | M |
| 11 | **Release:** PR an FriendsOfREDAXO (Muster wie Core-PRs: Anlass/Problem/Lösung/Tests), 2.0.0-beta.1, Branch `1.x` | Hülle | S |

Reihenfolge: 1 → 4 → 5 → 6 → 7 → 8 → 9 → 10 → 11; 2 und 3 laufen parallel zu 4/5 und müssen vor 7 (Werkzeuge, Gestaltung) fertig sein. Pakete 1–3 kommen sofort auch Studio und R6 zugute (Arbeitsliste R6: „R5-Extras im Kern“).

Gesamt grob 5–7 Wochen bei einer Person, davon etwa ein Drittel Backend.

---

## Entscheidungen

| # | Frage | Empfehlung |
|---|---|---|
| E1 | Cookie-Name einstellbar im Kern (Besucher behalten ihre Entscheidung) oder alle neu fragen? | einstellbar, R5 bleibt bei `consent_kit` |
| E2 | Domain-IDs `main`/`domain:<id>` oder Host als ID? | `domain:<id>` (stabil bei Host-Änderung) |
| E3 | `consent_id` nach dem Update an lassen (wie 1.6) oder Kern-Standard aus? | an lassen, im Bericht Abschalten empfehlen |
| E4 | Eigene Gruppen: automatische Zuordnung nach Regel oder Migration anhalten, bis der Admin zuordnet? | automatisch + Bericht + Empfehlung „Alle erneut fragen“ |
| E5 | Inline-`data-consent`-Scripts: Kern-Schalter `inline_scripts` (verletzt CSP-Grundsatz, nur opt-in) oder Bruch? | Schalter, Update setzt ihn an, neue Installationen aus |
| E6 | Trigger-Gestaltung (Keks, Icon, Position) in den Kern holen oder streichen? | streichen (Kern-Trigger folgt `position`) |
| E7 | OCD als Datei im Kern statt Tabelle? | Datei (kein neuer Store-Port) |
| E9 | Kern mitliefern: Tag-Pflicht in `base-update.php`, Projekt-Composer-Kern hat Vorrang (mit Versionsprüfung)? | ja, Tags only; Projekt-Kern gewinnt, Hülle warnt bei falscher Hauptversion |
| E8 | 1.x-Pflegezweig für PHP 8.2/8.3 – wie lange? | Sicherheitskorrekturen bis Ende 2027 |
