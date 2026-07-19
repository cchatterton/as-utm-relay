<?php

if (!defined('ABSPATH')) {
    exit;
}

function asur_enqueue_assets(): void
{
    wp_enqueue_script(
        'asur-relay',
        ASUR_PLUGIN_URL . 'scripts/as-utm-relay.js',
        array(),
        ASUR_VERSION,
        true
    );

    wp_add_inline_script(
        'asur-relay',
        'window.ASUR_UTM_RELAY = ' . wp_json_encode(asur_current_payload()) . ';',
        'before'
    );
}
