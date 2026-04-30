<?php
/**
 * 送信履歴ページテンプレート
 *
 * 送信履歴の一覧をテーブル形式で表示する。
 * ページネーション対応。
 *
 * @var DKS_History $history  履歴管理クラスのインスタンス
 * @var array       $items    履歴レコードの配列
 * @var int         $total    総件数
 * @var int         $pages    総ページ数
 * @var int         $page     現在のページ番号
 * @var int         $per_page 1ページあたりの件数
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap dks-wrap">
    <h1>Dify Knowledge - 送信履歴</h1>

    <?php if ( empty( $items ) ) : ?>
        <p>送信履歴はまだありません。</p>
    <?php else : ?>
        <p class="dks-history-count">全 <?php echo esc_html( $total ); ?> 件</p>

        <table class="wp-list-table widefat fixed striped dks-history-table">
            <thead>
                <tr>
                    <th class="column-id">ID</th>
                    <th class="column-type">種別</th>
                    <th class="column-name">ドキュメント名</th>
                    <th class="column-status">ステータス</th>
                    <th class="column-doc-id">Dify Document ID</th>
                    <th class="column-date">送信日時</th>
                    <th class="column-error">エラー</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $items as $item ) : ?>
                    <tr>
                        <td><?php echo esc_html( $item->id ); ?></td>
                        <td>
                            <span class="dks-badge dks-badge-<?php echo esc_attr( $item->send_type ); ?>">
                                <?php echo $item->send_type === 'text' ? 'テキスト' : 'CSV'; ?>
                            </span>
                        </td>
                        <td><?php echo esc_html( $item->document_name ); ?></td>
                        <td>
                            <span class="dks-status dks-status-<?php echo esc_attr( $item->status ); ?>">
                                <?php echo $item->status === 'success' ? '成功' : 'エラー'; ?>
                            </span>
                        </td>
                        <td class="dks-mono"><?php echo esc_html( $item->dify_document_id ?: '-' ); ?></td>
                        <td><?php echo esc_html( $item->created_at ); ?></td>
                        <td><?php echo esc_html( $item->error_message ?: '-' ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ( $pages > 1 ) : ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php echo esc_html( $total ); ?> 件</span>
                    <?php
                    echo paginate_links( array(
                        'base'      => add_query_arg( 'paged', '%#%' ),
                        'format'    => '',
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                        'total'     => $pages,
                        'current'   => $page,
                    ) );
                    ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
