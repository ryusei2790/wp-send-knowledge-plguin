<?php
/**
 * DKS_Api - Dify Knowledge API通信クラス
 *
 * DifyのKnowledge APIと通信する。
 * テキストによるドキュメント作成（create-by-text）と
 * ファイルアップロードによるドキュメント作成（create-by-file）を提供する。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DKS_Api {

    /** @var DKS_Settings 設定管理クラスのインスタンス */
    private $settings;

    /**
     * コンストラクタ
     *
     * @param DKS_Settings $settings 設定管理クラス
     */
    public function __construct( DKS_Settings $settings ) {
        $this->settings = $settings;
    }

    /**
     * テキストからドキュメントを作成する
     * Dify API: POST /datasets/{dataset_id}/document/create-by-text
     *
     * @param string $name ドキュメント名
     * @param string $text テキスト内容
     * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
     */
    public function send_text( $name, $text ) {
        $base_url   = $this->settings->get_base_url();
        $dataset_id = $this->settings->get_dataset_id();
        $api_key    = $this->settings->get_api_key();

        $url = sprintf( '%s/datasets/%s/document/create-by-text', $base_url, $dataset_id );

        $body = array(
            'name'               => $name,
            'text'               => $text,
            'indexing_technique'  => 'high_quality',
            'process_rule'       => array(
                'mode' => 'automatic',
            ),
        );

        $response = wp_remote_post( $url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 30,
        ) );

        return $this->parse_response( $response, $url );
    }

    /**
     * ファイルからドキュメントを作成する
     * Dify API: POST /datasets/{dataset_id}/document/create-by-file
     *
     * wp_remote_postではmultipart/form-dataのファイルアップロードに制約があるため、
     * cURLを使用してリクエストを送信する。
     *
     * @param string $file_path アップロードするファイルのパス
     * @param string $file_name ファイル名
     * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
     */
    public function send_file( $file_path, $file_name ) {
        $base_url   = $this->settings->get_base_url();
        $dataset_id = $this->settings->get_dataset_id();
        $api_key    = $this->settings->get_api_key();

        $url = sprintf( '%s/datasets/%s/document/create-by-file', $base_url, $dataset_id );

        // multipart/form-dataでファイルとJSON設定を送信
        $data_json = wp_json_encode( array(
            'indexing_technique' => 'high_quality',
            'process_rule'      => array(
                'mode' => 'automatic',
            ),
        ) );

        // cURLでmultipartリクエストを送信
        // wp_remote_postではCURLFile相当の処理が困難なため
        $ch = curl_init();

        curl_setopt_array( $ch, array(
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_HTTPHEADER     => array(
                'Authorization: Bearer ' . $api_key,
            ),
            CURLOPT_POSTFIELDS     => array(
                'file' => new CURLFile( $file_path, mime_content_type( $file_path ), $file_name ),
                'data' => $data_json,
            ),
        ) );

        $response_body = curl_exec( $ch );
        $http_code     = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
        $curl_error    = curl_error( $ch );
        curl_close( $ch );

        // cURLエラーチェック
        if ( $response_body === false ) {
            return array(
                'success' => false,
                'data'    => null,
                'error'   => 'cURL error: ' . $curl_error . ' (URL: ' . $url . ')',
            );
        }

        // レスポンスをパース
        $decoded = json_decode( $response_body, true );

        if ( $http_code >= 200 && $http_code < 300 && isset( $decoded['document'] ) ) {
            return array(
                'success' => true,
                'data'    => $decoded,
                'error'   => null,
            );
        }

        // エラーレスポンス: 切り分けのためURLと生レスポンス（先頭200文字）を含める
        $error_msg = $decoded['message'] ?? $decoded['error'] ?? "HTTP {$http_code}";
        $error_msg .= ' | URL: ' . $url;
        if ( empty( $decoded ) && ! empty( $response_body ) ) {
            $error_msg .= ' | Response: ' . mb_substr( wp_strip_all_tags( $response_body ), 0, 200 );
        }
        return array(
            'success' => false,
            'data'    => $decoded,
            'error'   => $error_msg,
        );
    }

    /**
     * wp_remote_postのレスポンスをパースする
     *
     * @param array|WP_Error $response wp_remote_postのレスポンス
     * @param string         $url      リクエストURL（エラー時に表示するため）
     * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
     */
    private function parse_response( $response, $url = '' ) {
        // WP_Errorチェック（通信失敗）
        if ( is_wp_error( $response ) ) {
            $msg = $response->get_error_message();
            if ( $url ) {
                $msg .= ' | URL: ' . $url;
            }
            return array(
                'success' => false,
                'data'    => null,
                'error'   => $msg,
            );
        }

        $http_code = wp_remote_retrieve_response_code( $response );
        $body      = wp_remote_retrieve_body( $response );
        $decoded   = json_decode( $body, true );

        // 2xx系かつdocumentキーがあれば成功
        if ( $http_code >= 200 && $http_code < 300 && isset( $decoded['document'] ) ) {
            return array(
                'success' => true,
                'data'    => $decoded,
                'error'   => null,
            );
        }

        // エラーレスポンス: 切り分けのためURLと生レスポンス（先頭200文字）を含める
        $error_msg = $decoded['message'] ?? $decoded['error'] ?? "HTTP {$http_code}";
        if ( $url ) {
            $error_msg .= ' | URL: ' . $url;
        }
        if ( empty( $decoded ) && ! empty( $body ) ) {
            $error_msg .= ' | Response: ' . mb_substr( wp_strip_all_tags( $body ), 0, 200 );
        }
        return array(
            'success' => false,
            'data'    => $decoded,
            'error'   => $error_msg,
        );
    }
}
