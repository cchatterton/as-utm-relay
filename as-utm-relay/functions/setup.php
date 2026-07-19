<?php

if (!defined('ABSPATH')) {
    exit;
}

function asur_boot(): void
{
    add_action('init', 'asur_process_request', 1);
    add_action('wp_enqueue_scripts', 'asur_enqueue_assets');
    asur_register_github_updater();
}

function asur_process_request(): void
{
    if (headers_sent()) {
        return;
    }

    if (asur_is_reset_command()) {
        asur_delete_cookie();
        return;
    }

    $payload = asur_cookie_payload();

    if (asur_is_ia_hydrate_command()) {
        $ia_touch = asur_current_independent_analytics_touch();
        if (!empty($ia_touch)) {
            asur_write_cookie(asur_add_touch($payload, $ia_touch));
        }
        return;
    }

    $utm = asur_utm_from_query($_GET);
    if (empty($utm)) {
        return;
    }

    asur_write_cookie(asur_add_touch($payload, array(
        'source' => 'query_string',
        'url' => asur_current_url(),
        'utm' => $utm,
    )));
}
