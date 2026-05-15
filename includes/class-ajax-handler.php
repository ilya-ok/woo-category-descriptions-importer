<?php
namespace WCDI;

class Ajax_Handler {
    use Singleton_Trait;

    protected function init() {
        add_action('wp_ajax_wcdi_upload_csv', [$this, 'handle_upload']);
        add_action('wp_ajax_wcdi_start_import', [$this, 'start_import']);
    }

    public function handle_upload() {
        check_ajax_referer('wcdi_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_die('Нет прав');
        }

        $file = $_FILES['file'];
        $upload = wp_handle_upload($file, ['test_form' => false]);

        if ($upload && !isset($upload['error'])) {
            wp_send_json_success(['path' => $upload['file']]);
        } else {
            wp_send_json_error(['message' => $upload['error']]);
        }
    }

    public function start_import() {
        check_ajax_referer('wcdi_nonce', 'nonce');
        $path = sanitize_text_field($_POST['path']);

        if (!file_exists($path)) {
            wp_send_json_error('Файл не найден');
        }

        $importer = new Importer($path);
        $result = $importer->run();

        wp_send_json_success($result);
    }
}