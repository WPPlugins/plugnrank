<?php

declare(strict_types=1);

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('plugnrank_site_key');
delete_transient('plugnrank_status');
delete_option('plugnrank_last_verdict');
