<?php

if (!defined('ABSPATH')) {
    exit;
}

function asur_is_reset_command(): bool
{
    return isset($_GET['asur_reset']) || 'reset' === sanitize_key((string) ($_GET['as_utm_relay'] ?? ''));
}

function asur_is_ia_hydrate_command(): bool
{
    return isset($_GET['asur_from_ia']) || 'ia' === sanitize_key((string) ($_GET['as_utm_relay'] ?? ''));
}

function asur_cookie_payload(): array
{
    $raw = isset($_COOKIE[ASUR_COOKIE_NAME]) ? rawurldecode((string) wp_unslash($_COOKIE[ASUR_COOKIE_NAME])) : '';
    $payload = $raw ? json_decode($raw, true) : array();

    if (!is_array($payload)) {
        $payload = array();
    }

    return wp_parse_args($payload, array(
        'version' => 1,
        'updated_at' => '',
        'touches' => array(),
    ));
}

function asur_add_touch(array $payload, array $touch): array
{
    $utm = asur_normalise_utm((array) ($touch['utm'] ?? array()));
    if (empty($utm)) {
        return $payload;
    }

    $now = gmdate('c');
    $touches = is_array($payload['touches'] ?? null) ? $payload['touches'] : array();
    $last_index = count($touches) - 1;

    if ($last_index >= 0 && asur_same_utm((array) ($touches[$last_index]['utm'] ?? array()), $utm)) {
        $touches[$last_index]['last_seen_at'] = $now;
        $touches[$last_index]['seen_count'] = max(1, (int) ($touches[$last_index]['seen_count'] ?? 1)) + 1;
        $touches[$last_index]['url'] = esc_url_raw((string) ($touch['url'] ?? asur_current_url()));
    } else {
        $touches[] = array(
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'seen_count' => 1,
            'source' => sanitize_key((string) ($touch['source'] ?? 'query_string')),
            'url' => esc_url_raw((string) ($touch['url'] ?? asur_current_url())),
            'utm' => $utm,
        );
    }

    $payload = array(
        'version' => 1,
        'updated_at' => $now,
        'touches' => array_slice($touches, -ASUR_MAX_TOUCHES),
    );

    return asur_fit_payload_to_cookie($payload);
}

function asur_same_utm(array $a, array $b): bool
{
    return wp_json_encode(asur_normalise_utm($a)) === wp_json_encode(asur_normalise_utm($b));
}

function asur_normalise_utm(array $utm): array
{
    $normalised = array();

    foreach (asur_utm_keys() as $key) {
        $value = isset($utm[$key]) ? sanitize_text_field((string) $utm[$key]) : '';
        $value = trim($value);
        if ('' !== $value) {
            $normalised[$key] = substr($value, 0, 160);
        }
    }

    return $normalised;
}

function asur_utm_from_query(array $query): array
{
    $utm = array();

    foreach (asur_utm_keys() as $key) {
        if (isset($query[$key]) && !is_array($query[$key])) {
            $utm[$key] = sanitize_text_field((string) wp_unslash($query[$key]));
        }
    }

    return asur_normalise_utm($utm);
}

function asur_utm_from_url(string $url): array
{
    $query = wp_parse_url($url, PHP_URL_QUERY);
    if (!$query) {
        return array();
    }

    parse_str($query, $params);
    return asur_utm_from_query(is_array($params) ? $params : array());
}

function asur_utm_keys(): array
{
    return array('utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id');
}

function asur_write_cookie(array $payload): void
{
    $json = wp_json_encode($payload);
    if (!is_string($json)) {
        return;
    }

    $value = rawurlencode($json);
    setcookie(ASUR_COOKIE_NAME, $value, asur_cookie_options(time() + ASUR_COOKIE_TTL));
    $_COOKIE[ASUR_COOKIE_NAME] = $value;
    $GLOBALS['asur_utm_relay_payload'] = $payload;
}

function asur_delete_cookie(): void
{
    setcookie(ASUR_COOKIE_NAME, '', asur_cookie_options(time() - HOUR_IN_SECONDS));
    unset($_COOKIE[ASUR_COOKIE_NAME]);
    $GLOBALS['asur_utm_relay_payload'] = array('version' => 1, 'updated_at' => '', 'touches' => array());
}

function asur_cookie_options(int $expires): array
{
    $path = defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/';
    $domain = defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '';

    $options = array(
        'expires' => $expires,
        'path' => $path,
        'secure' => is_ssl(),
        'httponly' => false,
        'samesite' => 'Lax',
    );

    if (!empty($domain)) {
        $options['domain'] = $domain;
    }

    return $options;
}

function asur_fit_payload_to_cookie(array $payload): array
{
    while (strlen(rawurlencode((string) wp_json_encode($payload))) > 3500 && count($payload['touches']) > 1) {
        array_shift($payload['touches']);
    }

    return $payload;
}

function asur_current_url(): string
{
    $scheme = is_ssl() ? 'https://' : 'http://';
    $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field((string) wp_unslash($_SERVER['HTTP_HOST'])) : wp_parse_url(home_url(), PHP_URL_HOST);
    $uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field((string) wp_unslash($_SERVER['REQUEST_URI'])) : '/';
    return esc_url_raw($scheme . $host . $uri);
}

function asur_current_payload(): array
{
    if (isset($GLOBALS['asur_utm_relay_payload']) && is_array($GLOBALS['asur_utm_relay_payload'])) {
        return $GLOBALS['asur_utm_relay_payload'];
    }

    return asur_cookie_payload();
}

function asur_ia_table(string $name): string
{
    global $wpdb;
    return $wpdb->prefix . 'independent_analytics_' . $name;
}

function asur_table_exists(string $table): bool
{
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
}

function asur_column_exists(string $table, string $column): bool
{
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$table} LIKE %s", $column));
}

function asur_current_independent_analytics_touch(): array
{
    $session_id = asur_current_independent_analytics_session_id();
    if ($session_id <= 0) {
        return array();
    }

    $utm = asur_independent_analytics_session_utm($session_id);
    if (empty($utm)) {
        return array();
    }

    return array(
        'source' => 'independent_analytics',
        'url' => asur_current_url(),
        'utm' => $utm,
    );
}

function asur_current_independent_analytics_session_id(): int
{
    if (!class_exists('\\IAWP\\Models\\Visitor')) {
        return 0;
    }

    try {
        $visitor = \IAWP\Models\Visitor::fetch_current_visitor();
        return method_exists($visitor, 'most_recent_session_id') ? (int) $visitor->most_recent_session_id() : 0;
    } catch (Throwable $exception) {
        return 0;
    }
}

function asur_independent_analytics_session_utm(int $session_id): array
{
    global $wpdb;

    $sessions = asur_ia_table('sessions');
    $campaigns = asur_ia_table('campaigns');

    if (!asur_table_exists($sessions) || !asur_table_exists($campaigns) || !asur_column_exists($sessions, 'campaign_id')) {
        return asur_independent_analytics_url_fallback($session_id);
    }

    $joins = asur_campaign_joins();
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT
            " . asur_campaign_select('source') . " AS utm_source,
            " . asur_campaign_select('medium') . " AS utm_medium,
            " . asur_campaign_select('campaign') . " AS utm_campaign,
            " . asur_campaign_select('term') . " AS utm_term,
            " . asur_campaign_select('content') . " AS utm_content
        FROM {$sessions} s
        LEFT JOIN {$campaigns} c ON c.campaign_id = s.campaign_id
        {$joins}
        WHERE s.session_id = %d
        LIMIT 1",
        $session_id
    ), ARRAY_A);

    $utm = asur_normalise_utm(is_array($row) ? $row : array());
    return !empty($utm) ? $utm : asur_independent_analytics_url_fallback($session_id);
}

function asur_independent_analytics_url_fallback(int $session_id): array
{
    global $wpdb;

    $views = asur_ia_table('views');
    $resources = asur_ia_table('resources');

    if (!asur_table_exists($views) || !asur_table_exists($resources)) {
        return array();
    }

    $url = (string) $wpdb->get_var($wpdb->prepare(
        "SELECT r.cached_url
        FROM {$views} v
        JOIN {$resources} r ON r.id = v.resource_id
        WHERE v.session_id = %d
        ORDER BY v.viewed_at ASC, v.id ASC
        LIMIT 1",
        $session_id
    ));

    return $url ? asur_utm_from_url($url) : array();
}

function asur_campaign_select(string $field): string
{
    $campaigns = asur_ia_table('campaigns');
    $legacy_column = array(
        'source' => 'utm_source',
        'medium' => 'utm_medium',
        'campaign' => 'utm_campaign',
        'term' => 'utm_term',
        'content' => 'utm_content',
    )[$field];
    $expressions = array();

    if ('source' === $field && asur_table_exists(asur_ia_table('utm_sources')) && asur_column_exists($campaigns, 'utm_source_id')) {
        $expressions[] = 'utm_sources.utm_source';
    }

    if ('medium' === $field && asur_table_exists(asur_ia_table('utm_mediums')) && asur_column_exists($campaigns, 'utm_medium_id')) {
        $expressions[] = 'utm_mediums.utm_medium';
    }

    if ('campaign' === $field && asur_table_exists(asur_ia_table('utm_campaigns')) && asur_column_exists($campaigns, 'utm_campaign_id')) {
        $expressions[] = 'utm_campaigns.utm_campaign';
    }

    if (asur_column_exists($campaigns, $legacy_column)) {
        $expressions[] = 'c.' . $legacy_column;
    }

    if (empty($expressions)) {
        return "''";
    }

    return count($expressions) > 1 ? 'COALESCE(' . implode(', ', $expressions) . ')' : $expressions[0];
}

function asur_campaign_joins(): string
{
    $campaigns = asur_ia_table('campaigns');
    $joins = array();

    if (asur_table_exists(asur_ia_table('utm_sources')) && asur_column_exists($campaigns, 'utm_source_id')) {
        $joins[] = 'LEFT JOIN ' . asur_ia_table('utm_sources') . ' utm_sources ON utm_sources.id = c.utm_source_id';
    }

    if (asur_table_exists(asur_ia_table('utm_mediums')) && asur_column_exists($campaigns, 'utm_medium_id')) {
        $joins[] = 'LEFT JOIN ' . asur_ia_table('utm_mediums') . ' utm_mediums ON utm_mediums.id = c.utm_medium_id';
    }

    if (asur_table_exists(asur_ia_table('utm_campaigns')) && asur_column_exists($campaigns, 'utm_campaign_id')) {
        $joins[] = 'LEFT JOIN ' . asur_ia_table('utm_campaigns') . ' utm_campaigns ON utm_campaigns.id = c.utm_campaign_id';
    }

    return implode("\n", $joins);
}
