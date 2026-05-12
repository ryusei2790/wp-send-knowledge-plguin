<?php
/**
 * DKS_Settings - 設定管理クラス
 *
 * DifyのAPIキー、ベースURL、ナレッジベースIDをwp_optionsに保存・取得する。
 * APIキーはwp_saltを使って暗号化して保存し、DB漏洩時のリスクを軽減する。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DKS_Settings {

    /** @var string wp_optionsのキー名 */
    const OPTION_KEY = 'dks_settings';

    /** @var array デフォルト設定値 */
    private $defaults = array(
        'api_key'    => '',
        'base_url'   => 'https://api.dify.ai/v1',
        'dataset_id' => '',
    );

    /**
     * コンストラクタ
     * WordPress Settings APIへの登録を行う
     */
    public function __construct() {
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * WordPress Settings APIに設定を登録する
     * sanitize_callbackで保存前にバリデーション・暗号化を行う
     */
    public function register_settings() {
        register_setting(
            'dks_settings_group',
            self::OPTION_KEY,
            array(
                'type'              => 'array',
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => $this->defaults,
            )
        );
    }

    /**
     * 設定値のサニタイズ・暗号化処理
     *
     * @param array $input フォームからの入力値
     * @return array サニタイズ済みの設定値
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        // APIキー: 空でなければ暗号化して保存、空なら既存値を維持
        if ( ! empty( $input['api_key'] ) ) {
            $sanitized['api_key'] = self::encrypt( sanitize_text_field( $input['api_key'] ) );
        } else {
            $current = get_option( self::OPTION_KEY, $this->defaults );
            $sanitized['api_key'] = $current['api_key'];
        }

        // ベースURL: 末尾スラッシュを除去してサニタイズ
        // 末尾に /v{数字} のバージョンパスが無ければ /v1 を自動付与する
        // （ユーザーが https://example.com だけ入力して 404 を起こす事故の対策）
        $base_url = untrailingslashit(
            esc_url_raw( $input['base_url'] ?? $this->defaults['base_url'] )
        );
        if ( ! empty( $base_url ) && ! preg_match( '#/v\d+$#', $base_url ) ) {
            $base_url .= '/v1';
        }
        $sanitized['base_url'] = $base_url;

        // Dataset ID: テキストとしてサニタイズ
        $sanitized['dataset_id'] = sanitize_text_field( $input['dataset_id'] ?? '' );

        return $sanitized;
    }

    /**
     * 全設定値を取得する
     *
     * @return array 設定値（APIキーは復号済み）
     */
    public function get_all() {
        $options = get_option( self::OPTION_KEY, $this->defaults );
        return wp_parse_args( $options, $this->defaults );
    }

    /**
     * 復号済みのAPIキーを取得する
     *
     * @return string APIキー（平文）
     */
    public function get_api_key() {
        $options = $this->get_all();
        if ( empty( $options['api_key'] ) ) {
            return '';
        }
        return self::decrypt( $options['api_key'] );
    }

    /**
     * ベースURLを取得する
     *
     * @return string ベースURL
     */
    public function get_base_url() {
        $options = $this->get_all();
        return $options['base_url'];
    }

    /**
     * ナレッジベースIDを取得する
     *
     * @return string Dataset ID
     */
    public function get_dataset_id() {
        $options = $this->get_all();
        return $options['dataset_id'];
    }

    /**
     * 設定が完了しているか（APIキー・ベースURL・Dataset IDが全て設定済み）
     *
     * @return bool
     */
    public function is_configured() {
        return ! empty( $this->get_api_key() )
            && ! empty( $this->get_base_url() )
            && ! empty( $this->get_dataset_id() );
    }

    /**
     * 文字列をwp_saltベースで暗号化する
     * openssl_encryptを使用し、AES-256-CBCで暗号化
     *
     * @param string $value 平文
     * @return string base64エンコードされた暗号文
     */
    public static function encrypt( $value ) {
        if ( empty( $value ) ) {
            return '';
        }

        $key    = substr( hash( 'sha256', wp_salt( 'auth' ) ), 0, 32 );
        $iv     = substr( hash( 'sha256', wp_salt( 'secure_auth' ) ), 0, 16 );
        $encrypted = openssl_encrypt( $value, 'AES-256-CBC', $key, 0, $iv );

        return base64_encode( $encrypted );
    }

    /**
     * wp_saltベースで復号する
     *
     * @param string $value base64エンコードされた暗号文
     * @return string 平文
     */
    public static function decrypt( $value ) {
        if ( empty( $value ) ) {
            return '';
        }

        $key    = substr( hash( 'sha256', wp_salt( 'auth' ) ), 0, 32 );
        $iv     = substr( hash( 'sha256', wp_salt( 'secure_auth' ) ), 0, 16 );
        $decrypted = openssl_decrypt( base64_decode( $value ), 'AES-256-CBC', $key, 0, $iv );

        return $decrypted !== false ? $decrypted : '';
    }
}
