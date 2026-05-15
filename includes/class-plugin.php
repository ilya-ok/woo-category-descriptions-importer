<?php
namespace WCDI;

final class Plugin {
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'plugins_loaded', [ $this, 'check_dependencies' ] );
    }

    public function check_dependencies() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-error"><p>Плагин "Woo Category Descriptions Importer" требует активный WooCommerce.</p></div>';
            } );
            return;
        }

        $this->includes();
        add_action( 'init', [ $this, 'init' ] );
    }

    private function includes() {
        require_once WCDI_PATH . 'includes/class-admin-page.php';
        require_once WCDI_PATH . 'includes/class-importer.php';
        require_once WCDI_PATH . 'includes/class-ajax-handler.php';
        require_once WCDI_PATH . 'includes/class-assets.php';
    }

    public function init() {
        Admin_Page::instance();
        Ajax_Handler::instance();
        Assets::instance();

        // Главное — разрешаем HTML + отключаем wpautop
        $this->enable_full_html_in_product_cat();
    }

    /**
     * Полностью разрешает HTML в описаниях категорий + отключает wpautop
     */
    public function enable_full_html_in_product_cat() {
        // 1. Отключаем wp_kses (фильтрацию HTML)
        remove_filter( 'pre_term_description', 'wp_filter_kses' );
        remove_filter( 'term_description', 'wp_kses_data' );

        // 2. Отключаем wpautop (автоматические <p> и <br>) только для product_cat
        add_filter( 'term_description', function( $description, $term ) {
            if ( is_a( $term, 'WP_Term' ) && $term->taxonomy === 'product_cat' ) {
                remove_filter( 'term_description', 'wpautop' );
            }
            return $description;
        }, 9, 2 );

        // 3. На всякий случай — разрешаем все нужные теги (безопасно)
        add_filter( 'wp_kses_allowed_html', function( $allowed, $context ) {
            if ( 'post' === $context || 'data' === $context ) {
                $allowed['h1'] = $allowed['h2'] = $allowed['h3'] = $allowed['h4'] = $allowed['h5'] = $allowed['h6'] = [];
                $allowed['ul'] = $allowed['ol'] = $allowed['li'] = $allowed['p'] = $allowed['div'] = $allowed['span'] = true;
                $allowed['strong'] = $allowed['b'] = $allowed['em'] = $allowed['i'] = true;
                if ( isset( $allowed['div'] ) && is_array( $allowed['div'] ) ) {
                    $allowed['div']['class'] = true;
                    $allowed['div']['style'] = true;
                } else {
                    $allowed['div'] = [ 'class' => true, 'style' => true ];
                }
            }
            return $allowed;
        }, 999, 2 );
    }
}