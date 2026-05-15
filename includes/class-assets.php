<?php
namespace WCDI;

class Assets {
    use Singleton_Trait;

    protected function init() {
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
    }

    public function enqueue($hook) {
        if ('woocommerce_page_wcdi-importer' !== $hook) return;

        wp_enqueue_script('wcdi-admin', WCDI_URL . 'assets/js/admin.js', ['jquery'], '1.0', true);
        wp_enqueue_style('wcdi-admin', WCDI_URL . 'assets/css/admin.css', [], '1.0');
        wp_localize_script('wcdi-admin', 'wcdi', [
            'nonce' => wp_create_nonce('wcdi_nonce'),
            'ajax'  => admin_url('admin-ajax.php')
        ]);
    }
}