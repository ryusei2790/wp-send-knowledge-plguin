<?php
/**
 * 送信ページテンプレート
 *
 * テキスト入力 / CSVファイルアップロードのタブ切替UIを提供する。
 * Ajaxでサーバーに送信し、結果をインラインで表示する。
 *
 * @var DKS_Settings $settings 設定管理クラスのインスタンス
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap dks-wrap">
    <h1>Dify Knowledge - ナレッジ送信</h1>

    <?php if ( ! $settings->is_configured() ) : ?>
        <div class="notice notice-warning">
            <p>
                設定が完了していません。
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=dks-settings' ) ); ?>">設定ページ</a>
                でAPIキー・ベースURL・Dataset IDを設定してください。
            </p>
        </div>
    <?php endif; ?>

    <!-- タブナビゲーション -->
    <nav class="nav-tab-wrapper dks-tabs">
        <a href="#dks-tab-text" class="nav-tab nav-tab-active" data-tab="dks-tab-text">テキスト入力</a>
        <a href="#dks-tab-file" class="nav-tab" data-tab="dks-tab-file">CSVアップロード</a>
    </nav>

    <!-- テキスト入力タブ -->
    <div id="dks-tab-text" class="dks-tab-content active">
        <form id="dks-text-form" class="dks-form">
            <table class="form-table">
                <tr>
                    <th><label for="dks-text-name">ドキュメント名 <span class="required">*</span></label></th>
                    <td>
                        <input type="text" id="dks-text-name" name="document_name"
                               class="regular-text" placeholder="例: FAQ集" required>
                    </td>
                </tr>
                <tr>
                    <th><label for="dks-text-content">テキスト内容 <span class="required">*</span></label></th>
                    <td>
                        <textarea id="dks-text-content" name="text"
                                  rows="12" class="large-text" placeholder="ナレッジに登録するテキストを入力..." required></textarea>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary" id="dks-text-submit">
                    テキストを送信
                </button>
                <span class="spinner" id="dks-text-spinner"></span>
            </p>
        </form>
    </div>

    <!-- CSVアップロードタブ -->
    <div id="dks-tab-file" class="dks-tab-content" style="display:none;">
        <form id="dks-file-form" class="dks-form" enctype="multipart/form-data">
            <table class="form-table">
                <tr>
                    <th><label for="dks-csv-file">CSVファイル <span class="required">*</span></label></th>
                    <td>
                        <input type="file" id="dks-csv-file" name="csv_file"
                               accept=".csv" required>
                        <p class="description">
                            CSV形式のファイルのみアップロード可能です（最大15MB）。<br>
                            現在のPHPアップロード上限:
                            <?php echo esc_html( ini_get( 'upload_max_filesize' ) ); ?>
                        </p>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary" id="dks-file-submit">
                    CSVを送信
                </button>
                <span class="spinner" id="dks-file-spinner"></span>
            </p>
        </form>
    </div>

    <!-- 結果表示エリア -->
    <div id="dks-result" class="dks-result" style="display:none;"></div>
</div>
