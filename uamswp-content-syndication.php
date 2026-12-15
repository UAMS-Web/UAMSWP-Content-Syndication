<?php

declare(strict_types=1);
/*
Plugin Name: UAMSWP Content Syndication
Plugin URI: -
Description: Content Syndication plugin for uams.edu & uamshealth.com
Author: UAMS Web Services
Author URI: https://communications.uams.edu/web/
Version: 1.4.5.5
Requires at least: 6.8
Requires PHP: 8.2
*/

// If this file is called directly, abort.
if (! defined('WPINC')) {
    exit;
}

// This plugin uses namespaces and requires PHP 5.3 or greater.
// The notice inside is unreachable on the supported PHP 8.2 floor, so no test can run it. The
// marker sits on the `if` because the plugin still mutates the statement a marker is attached
// to; the version predicate stays mutable, as none of the names below applies to it.
// @pest-mutate-ignore: RemoveFunctionCall, EmptyStringToNotEmpty, ConcatRemoveLeft, ConcatRemoveRight, ConcatSwitchSides
if (version_compare(PHP_VERSION, '5.3', '<')) {
    add_action('admin_notices', create_function('', // phpcs:ignore WordPress.PHP.RestrictedPHPFunctions.create_function_create_function
        "echo '<div class=\"error\"><p>".__('UAMSWP Content Syndicate requires PHP 5.3 to function properly. Please upgrade PHP or deactivate the plugin.', 'wsuwp-content-syndicate')."</p></div>';"));

    return;
}

include_once __DIR__.'/includes/content-syndicate.php';
