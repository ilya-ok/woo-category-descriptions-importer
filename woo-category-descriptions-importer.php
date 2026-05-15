<?php
/**
 * Plugin Name: Woo Category Descriptions Importer
 * Description: Массовая заливка SEO-описаний в категории WooCommerce по slug (CSV + AJAX)
 * Version: 1.0.0
 * Author: Ты
 * Text Domain: wcdi
 */

if (!defined('ABSPATH')) exit;

define('WCDI_PATH', plugin_dir_path(__FILE__));
define('WCDI_URL', plugin_dir_url(__FILE__));

require_once WCDI_PATH . 'includes/class-plugin.php';

WCDI\Plugin::instance();