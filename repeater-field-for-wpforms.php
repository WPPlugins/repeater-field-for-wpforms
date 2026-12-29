<?php

/**
 * Plugin Name: Repeater Fields for WPForms
 * Plugin URI: https://add-ons.org/plugin/wpforms-repeater-fields/
 * Description: The repeater field allows you to create one or more sets of fields which can be repeated.
 * Version: 1.6.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: add-ons.org
 * Author URI: https://add-ons.org/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if (!defined('ABSPATH'))
    exit; // Exit if accessed directly
define('WPFORMS_REPEATER_FIELD_VERSION', '1.6.0');
define('WPFORMS_REPEATER_FIELD_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPFORMS_REPEATER_FIELD_PATH', plugin_dir_path(__FILE__));
class Superaddons_WPForms_Repeater_Fields
{
    function __construct()
    {
        add_action('wpforms_loaded', array($this, 'loads'));
    }
    function loads()
    {
        include WPFORMS_REPEATER_FIELD_PATH . "rows.php";
        include WPFORMS_REPEATER_FIELD_PATH . "repeater-field.php";
        include WPFORMS_REPEATER_FIELD_PATH . "repeater-start-field.php";
        include WPFORMS_REPEATER_FIELD_PATH . "settings.php";
        include WPFORMS_REPEATER_FIELD_PATH . "yeekit/document.php";
    }
}
new Superaddons_WPForms_Repeater_Fields;
