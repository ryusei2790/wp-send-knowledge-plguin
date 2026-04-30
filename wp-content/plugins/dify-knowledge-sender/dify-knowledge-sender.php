<?php
/**
 * Plugin Name: Dify Knowledge Sender
 * Plugin URI:  https://github.com/ryusei/dify-knowledge-sender
 * Description: WordPress管理画面からDifyのナレッジベースにテキスト・CSVファイルを送信するプラグイン
 * Version:     1.0.0
 * Author:      ryusei
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dify-knowledge-sender
 * Domain Path: /languages
 *
 * このファイルはプラグインのエントリポイント。
 * 定数定義、依存クラスの読み込み、有効化・無効化フックの登録を行う。
 */

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * プラグインの定数定義
 * 各クラスから参照するパス・URL・バージョン情報
 */
define( 'DKS_VERSION', '1.0.0' );
define( 'DKS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DKS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'DKS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * クラスファイルの読み込み
 * 各クラスは単一責任で設計されており、ここで一括ロードする
 */
require_once DKS_PLUGIN_DIR . 'includes/class-dks-settings.php';
require_once DKS_PLUGIN_DIR . 'includes/class-dks-api.php';
require_once DKS_PLUGIN_DIR . 'includes/class-dks-history.php';
require_once DKS_PLUGIN_DIR . 'includes/class-dks-admin.php';
require_once DKS_PLUGIN_DIR . 'includes/class-dks-ajax.php';

/**
 * プラグイン有効化時の処理
 * 送信履歴用カスタムテーブルを作成する
 */
function dks_activate() {
    DKS_History::create_table();
}
register_activation_hook( __FILE__, 'dks_activate' );

/**
 * プラグイン初期化
 * 各クラスのインスタンスを生成し、WordPressフックに登録する
 */
function dks_init() {
    $settings = new DKS_Settings();
    $history  = new DKS_History();
    $api      = new DKS_Api( $settings );
    $admin    = new DKS_Admin( $settings, $history );
    $ajax     = new DKS_Ajax( $settings, $api, $history );
}
add_action( 'plugins_loaded', 'dks_init' );
