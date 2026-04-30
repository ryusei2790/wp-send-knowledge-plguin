<?php
/**
 * DKS_History - 送信履歴管理クラス
 *
 * カスタムテーブル dks_send_history を管理する。
 * 送信結果の保存・一覧取得・件数取得を提供する。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DKS_History {

    /**
     * テーブル名を取得する（WPプレフィックス付き）
     *
     * @return string テーブル名
     */
    public static function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'dks_send_history';
    }

    /**
     * カスタムテーブルを作成する
     * プラグイン有効化時に呼ばれる。dbDeltaで既存テーブルとの差分更新にも対応。
     */
    public static function create_table() {
        global $wpdb;

        $table_name      = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            send_type varchar(20) NOT NULL DEFAULT 'text',
            document_name varchar(255) NOT NULL DEFAULT '',
            dataset_id varchar(255) NOT NULL DEFAULT '',
            dify_document_id varchar(255) DEFAULT '',
            dify_batch_id varchar(255) DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'success',
            error_message text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_created_at (created_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * 送信履歴を1件保存する
     *
     * @param array $data 保存するデータ
     *   - send_type: text / file
     *   - document_name: ドキュメント名
     *   - dataset_id: ナレッジベースID
     *   - dify_document_id: Dify側ドキュメントID
     *   - dify_batch_id: DifyバッチID
     *   - status: success / error
     *   - error_message: エラー時のメッセージ
     * @return int|false 挿入されたレコードのID、失敗時はfalse
     */
    public function insert( $data ) {
        global $wpdb;

        $result = $wpdb->insert(
            self::table_name(),
            array(
                'send_type'        => sanitize_text_field( $data['send_type'] ?? 'text' ),
                'document_name'    => sanitize_text_field( $data['document_name'] ?? '' ),
                'dataset_id'       => sanitize_text_field( $data['dataset_id'] ?? '' ),
                'dify_document_id' => sanitize_text_field( $data['dify_document_id'] ?? '' ),
                'dify_batch_id'    => sanitize_text_field( $data['dify_batch_id'] ?? '' ),
                'status'           => sanitize_text_field( $data['status'] ?? 'success' ),
                'error_message'    => sanitize_textarea_field( $data['error_message'] ?? '' ),
                'created_at'       => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        return $result !== false ? $wpdb->insert_id : false;
    }

    /**
     * 送信履歴の一覧を取得する（ページネーション対応）
     *
     * @param int $per_page 1ページあたりの件数
     * @param int $page ページ番号（1始まり）
     * @return array 履歴レコードの配列
     */
    public function get_list( $per_page = 20, $page = 1 ) {
        global $wpdb;

        $table  = self::table_name();
        $offset = ( $page - 1 ) * $per_page;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
                $per_page,
                $offset
            )
        );
    }

    /**
     * 送信履歴の総件数を取得する
     *
     * @return int 総件数
     */
    public function get_total_count() {
        global $wpdb;
        $table = self::table_name();
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    }
}
