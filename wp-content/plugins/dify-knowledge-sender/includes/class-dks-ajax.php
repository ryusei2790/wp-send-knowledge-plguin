<?php
/**
 * DKS_Ajax - Ajaxリクエスト処理クラス
 *
 * フロントエンド（admin.js）から送られるAjaxリクエストを受け取り、
 * バリデーション → API送信 → 履歴保存 → レスポンス返却を行う。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DKS_Ajax {

    /** @var DKS_Settings 設定管理クラス */
    private $settings;

    /** @var DKS_Api API通信クラス */
    private $api;

    /** @var DKS_History 履歴管理クラス */
    private $history;

    /**
     * コンストラクタ
     * wp_ajax_フックを登録する
     *
     * @param DKS_Settings $settings 設定管理クラス
     * @param DKS_Api      $api      API通信クラス
     * @param DKS_History  $history  履歴管理クラス
     */
    public function __construct( DKS_Settings $settings, DKS_Api $api, DKS_History $history ) {
        $this->settings = $settings;
        $this->api      = $api;
        $this->history  = $history;

        add_action( 'wp_ajax_dks_send_text', array( $this, 'handle_send_text' ) );
        add_action( 'wp_ajax_dks_send_file', array( $this, 'handle_send_file' ) );
    }

    /**
     * テキスト送信のAjaxハンドラ
     *
     * フロントからの入力:
     *   - nonce: CSRFトークン
     *   - document_name: ドキュメント名
     *   - text: テキスト内容
     */
    public function handle_send_text() {
        // セキュリティチェック
        $this->verify_request();

        // 設定チェック
        if ( ! $this->settings->is_configured() ) {
            wp_send_json_error( array( 'message' => '設定が完了していません。設定ページでAPIキー・ベースURL・Dataset IDを設定してください。' ) );
        }

        // バリデーション
        $document_name = sanitize_text_field( $_POST['document_name'] ?? '' );
        $text          = sanitize_textarea_field( $_POST['text'] ?? '' );

        if ( empty( $document_name ) ) {
            wp_send_json_error( array( 'message' => 'ドキュメント名を入力してください。' ) );
        }

        if ( empty( $text ) ) {
            wp_send_json_error( array( 'message' => 'テキストを入力してください。' ) );
        }

        // API送信
        $result = $this->api->send_text( $document_name, $text );

        // 履歴保存
        $this->history->insert( array(
            'send_type'        => 'text',
            'document_name'    => $document_name,
            'dataset_id'       => $this->settings->get_dataset_id(),
            'dify_document_id' => $result['data']['document']['id'] ?? '',
            'dify_batch_id'    => $result['data']['batch'] ?? '',
            'status'           => $result['success'] ? 'success' : 'error',
            'error_message'    => $result['error'] ?? '',
        ) );

        // レスポンス返却
        if ( $result['success'] ) {
            wp_send_json_success( array(
                'message'     => 'テキストの送信に成功しました。',
                'document_id' => $result['data']['document']['id'] ?? '',
                'batch_id'    => $result['data']['batch'] ?? '',
            ) );
        } else {
            wp_send_json_error( array( 'message' => '送信に失敗しました: ' . $result['error'] ) );
        }
    }

    /**
     * ファイル送信のAjaxハンドラ
     *
     * フロントからの入力:
     *   - nonce: CSRFトークン
     *   - csv_file: アップロードされたCSVファイル
     */
    public function handle_send_file() {
        // セキュリティチェック
        $this->verify_request();

        // 設定チェック
        if ( ! $this->settings->is_configured() ) {
            wp_send_json_error( array( 'message' => '設定が完了していません。設定ページでAPIキー・ベースURL・Dataset IDを設定してください。' ) );
        }

        // ファイルバリデーション
        if ( empty( $_FILES['csv_file'] ) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK ) {
            $error_msg = 'ファイルのアップロードに失敗しました。';
            if ( ! empty( $_FILES['csv_file']['error'] ) ) {
                $error_msg .= ' (エラーコード: ' . $_FILES['csv_file']['error'] . ')';
            }
            wp_send_json_error( array( 'message' => $error_msg ) );
        }

        $file      = $_FILES['csv_file'];
        $file_name = sanitize_file_name( $file['name'] );
        $file_path = $file['tmp_name'];
        $file_ext  = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

        // CSV形式チェック
        if ( $file_ext !== 'csv' ) {
            wp_send_json_error( array( 'message' => 'CSVファイルのみアップロード可能です。' ) );
        }

        // ファイルサイズチェック（15MB上限）
        $max_size = 15 * 1024 * 1024;
        if ( $file['size'] > $max_size ) {
            wp_send_json_error( array( 'message' => 'ファイルサイズが15MBを超えています。' ) );
        }

        // API送信
        $result = $this->api->send_file( $file_path, $file_name );

        // 履歴保存
        $this->history->insert( array(
            'send_type'        => 'file',
            'document_name'    => $file_name,
            'dataset_id'       => $this->settings->get_dataset_id(),
            'dify_document_id' => $result['data']['document']['id'] ?? '',
            'dify_batch_id'    => $result['data']['batch'] ?? '',
            'status'           => $result['success'] ? 'success' : 'error',
            'error_message'    => $result['error'] ?? '',
        ) );

        // レスポンス返却
        if ( $result['success'] ) {
            wp_send_json_success( array(
                'message'     => 'CSVファイルの送信に成功しました。',
                'document_id' => $result['data']['document']['id'] ?? '',
                'batch_id'    => $result['data']['batch'] ?? '',
            ) );
        } else {
            wp_send_json_error( array( 'message' => '送信に失敗しました: ' . $result['error'] ) );
        }
    }

    /**
     * リクエストのセキュリティ検証
     * nonce検証と権限チェックを行う
     */
    private function verify_request() {
        // nonce検証
        if ( ! check_ajax_referer( 'dks_ajax_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'セキュリティ検証に失敗しました。ページを再読み込みしてください。' ) );
        }

        // 権限チェック（管理者のみ）
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'この操作を実行する権限がありません。' ) );
        }
    }
}
