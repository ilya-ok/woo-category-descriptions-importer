<?php
namespace WCDI;

class Admin_Page {
    use Singleton_Trait;

    protected function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
    }

    public function add_menu() {
        add_submenu_page(
            'woocommerce',
            'Импорт описаний категорий',
            'Импорт описаний',
            'manage_woocommerce',
            'wcdi-importer',
            [$this, 'render_page']
        );
    }

    public function render_page() {
        ?>
        <div class="wrap">
            <h1>Импорт SEO-описаний в категории WooCommerce</h1>
            <div class="card" style="max-width:900px;">
                <h2>Загрузите CSV-файл</h2>
                <p>Формат: <code>slug;description</code> (точка с запятой, UTF-8)</p>

                <div id="wcdi-dropzone" class="dropzone">
                    <div class="dz-message">
                        Перетащите CSV сюда или кликните для выбора
                    </div>
                </div>

                <div id="wcdi-progress" style="margin:20px 0;display:none;">
                    <progress id="wcdi-bar" value="0" max="100" style="width:100%;height:30px;"></progress>
                    <p id="wcdi-status">Готов к загрузке...</p>
                </div>

                <div id="wcdi-log" style="background:#f1f1f1;padding:15px;max-height:400px;overflow:auto;font-family:monospace;font-size:13px;"></div>
            </div>
        </div>
        <?php
    }
}

trait Singleton_Trait {
    protected static $instance;
    public static function instance() {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }
    protected function __construct() { $this->init(); }
    protected function init() {}
}