<?php
/**
 * 設定ページテンプレート
 *
 * Dify APIキー、ベースURL、ナレッジベースIDの設定フォーム。
 * WordPress Settings APIを使用して保存する。
 *
 * @var DKS_Settings $settings 設定管理クラスのインスタンス
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$options = $settings->get_all();
$api_key = $settings->get_api_key();
?>
<div class="wrap dks-wrap">
    <h1>Dify Knowledge - 設定</h1>

    <form method="post" action="options.php">
        <?php settings_fields( 'dks_settings_group' ); ?>

        <table class="form-table">
            <tr>
                <th><label for="dks-api-key">Dify APIキー <span class="required">*</span></label></th>
                <td>
                    <input type="password" id="dks-api-key" name="<?php echo DKS_Settings::OPTION_KEY; ?>[api_key]"
                           class="regular-text" placeholder="dataset-xxxxxxxxxxxxxxxx"
                           value="<?php echo esc_attr( $api_key ); ?>"
                           autocomplete="off">
                    <p class="description">
                        DifyのナレッジベースAPIキーを入力してください。
                        Dify管理画面の「Knowledge > API」から取得できます。
                    </p>
                </td>
            </tr>
            <tr>
                <th><label for="dks-base-url">ベースURL <span class="required">*</span></label></th>
                <td>
                    <input type="url" id="dks-base-url" name="<?php echo DKS_Settings::OPTION_KEY; ?>[base_url]"
                           class="regular-text" placeholder="https://api.dify.ai/v1"
                           value="<?php echo esc_attr( $options['base_url'] ); ?>">
                    <p class="description">
                        Dify Cloudなら <code>https://api.dify.ai/v1</code>、
                        セルフホストなら <code>https://your-domain.com/v1</code> を指定してください。<br>
                        <strong>末尾の <code>/v1</code> を付け忘れた場合は保存時に自動補完されます。</strong>
                    </p>
                </td>
            </tr>
            <tr>
                <th><label for="dks-dataset-id">ナレッジベースID <span class="required">*</span></label></th>
                <td>
                    <input type="text" id="dks-dataset-id" name="<?php echo DKS_Settings::OPTION_KEY; ?>[dataset_id]"
                           class="regular-text" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
                           value="<?php echo esc_attr( $options['dataset_id'] ); ?>">
                    <p class="description">
                        送信先のナレッジベースIDを入力してください。
                        Dify管理画面のナレッジベースURLから確認できます。
                    </p>
                </td>
            </tr>
        </table>

        <?php submit_button( '設定を保存' ); ?>
    </form>
</div>
