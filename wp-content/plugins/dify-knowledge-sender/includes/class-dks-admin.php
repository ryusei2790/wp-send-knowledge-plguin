<?php
/**
 * DKS_Admin - 管理画面クラス
 *
 * WordPress管理画面にメニューを追加し、各ページ（送信・履歴・設定）の
 * ルーティングとアセット読み込みを行う。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DKS_Admin {

    /** @var DKS_Settings 設定管理クラス */
    private $settings;

    /** @var DKS_History 履歴管理クラス */
    private $history;

    /**
     * コンストラクタ
     * 管理画面メニューとアセット読み込みのフックを登録する
     *
     * @param DKS_Settings $settings 設定管理クラス
     * @param DKS_History  $history  履歴管理クラス
     */
    public function __construct( DKS_Settings $settings, DKS_History $history ) {
        $this->settings = $settings;
        $this->history  = $history;

        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * 管理画面メニューを追加する
     * トップレベルメニュー「Dify Knowledge」配下に3つのサブメニューを登録
     */
    public function add_admin_menu() {
        // トップレベルメニュー
        add_menu_page(
            'Dify Knowledge Sender',
            'Dify Knowledge',
            'manage_options',
            'dks-send',
            array( $this, 'render_send_page' ),
            'dashicons-upload',
            80
        );

        // サブメニュー: 送信ページ
        add_submenu_page(
            'dks-send',
            'ナレッジ送信',
            '送信',
            'manage_options',
            'dks-send',
            array( $this, 'render_send_page' )
        );

        // サブメニュー: 送信履歴
        add_submenu_page(
            'dks-send',
            '送信履歴',
            '送信履歴',
            'manage_options',
            'dks-history',
            array( $this, 'render_history_page' )
        );

        // サブメニュー: 設定
        add_submenu_page(
            'dks-send',
            '設定',
            '設定',
            'manage_options',
            'dks-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * プラグイン専用ページでのみCSS/JSを読み込む
     *
     * @param string $hook_suffix 現在の管理画面ページのフックサフィックス
     */
    public function enqueue_assets( $hook_suffix ) {
        // プラグインのページかどうかを判定
        $plugin_pages = array(
            'toplevel_page_dks-send',
            'dify-knowledge_page_dks-history',
            'dify-knowledge_page_dks-settings',
        );

        if ( ! in_array( $hook_suffix, $plugin_pages, true ) ) {
            return;
        }

        wp_enqueue_style(
            'dks-admin-css',
            DKS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            DKS_VERSION
        );

        wp_enqueue_script(
            'dks-admin-js',
            DKS_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            DKS_VERSION,
            true
        );

        // JavaScriptにAjax URLとnonceを渡す
        wp_localize_script( 'dks-admin-js', 'dksAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'dks_ajax_nonce' ),
        ) );
    }

    /**
     * 送信ページを描画する
     */
    public function render_send_page() {
        $settings = $this->settings;
        include DKS_PLUGIN_DIR . 'templates/send-page.php';
    }

    /**
     * 送信履歴ページを描画する
     */
    public function render_history_page() {
        $history  = $this->history;
        $page     = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
        $per_page = 20;
        $items    = $history->get_list( $per_page, $page );
        $total    = $history->get_total_count();
        $pages    = ceil( $total / $per_page );

        include DKS_PLUGIN_DIR . 'templates/history-page.php';
    }

    /**
     * 設定ページを描画する
     */
    public function render_settings_page() {
        $settings = $this->settings;
        include DKS_PLUGIN_DIR . 'templates/settings-page.php';
    }
}
