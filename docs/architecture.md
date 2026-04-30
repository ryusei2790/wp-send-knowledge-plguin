# Dify Knowledge Sender - 設計ドキュメント

## 概要

WordPress管理画面からDifyのナレッジベースにテキスト入力またはCSVファイルを送信するプラグイン。

## ターゲット

```
ターゲットユーザー : WordPress管理者（Difyを利用している人）
ターゲットペイン   : DifyのナレッジベースにテキストやCSVデータを手動で投入する手間
解決アプローチ     : WP管理画面からテキスト入力 or CSVファイルアップロードでDifyナレッジに直接送信
```

## 技術スタック

| カテゴリ | 技術 |
|---------|------|
| フロントエンド | PHP + jQuery（WP同梱） |
| バックエンド | PHP（WordPress Plugin API） |
| データベース | WordPress標準（$wpdb / カスタムテーブル） |
| HTTP通信 | WordPress HTTP API（wp_remote_post / wp_remote_get） |
| 開発環境 | docker-compose（wordpress:latest + mysql:8.0） |
| 外部API | Dify Knowledge API v1 |

## ディレクトリ構成

```
wp-send-knowledge-plguin/
├── docker-compose.yml
├── wp-content/
│   └── plugins/
│       └── dify-knowledge-sender/
│           ├── dify-knowledge-sender.php   # エントリポイント
│           ├── includes/
│           │   ├── class-dks-admin.php     # 管理画面ページ・メニュー
│           │   ├── class-dks-settings.php  # 設定管理
│           │   ├── class-dks-api.php       # Dify API通信
│           │   ├── class-dks-history.php   # 送信履歴DB操作
│           │   └── class-dks-ajax.php      # Ajaxハンドラ
│           ├── assets/
│           │   ├── css/admin.css
│           │   └── js/admin.js
│           └── templates/
│               ├── send-page.php
│               ├── history-page.php
│               └── settings-page.php
└── docs/
```

## データフロー

```
【テキスト送信】
ユーザー入力 → admin.js（Ajax） → class-dks-ajax.php
  → class-dks-api.php（POST /datasets/{id}/document/create-by-text）
  → Dify API → 履歴保存 → 結果表示

【CSVファイル送信】
ファイル選択 → admin.js（Ajax FormData） → class-dks-ajax.php
  → class-dks-api.php（POST /datasets/{id}/document/create-by-file multipart）
  → Dify API → 履歴保存 → 結果表示
```

## 送信履歴テーブル（dks_send_history）

| カラム | 型 | 説明 |
|--------|-----|------|
| id | bigint PK | AUTO_INCREMENT |
| send_type | varchar | text / file |
| document_name | varchar | ドキュメント名 |
| dataset_id | varchar | 送信先ナレッジベースID |
| dify_document_id | varchar | Dify側ドキュメントID |
| dify_batch_id | varchar | DifyバッチID |
| status | varchar | success / error |
| error_message | text | エラー時メッセージ |
| created_at | datetime | 送信日時 |

## Dify API仕様

### Create Document by Text
- **POST** `/v1/datasets/{dataset_id}/document/create-by-text`
- **Header**: `Authorization: Bearer {API_KEY}`
- **Body**: JSON `{ name, text, indexing_technique, process_rule: { mode: "automatic" } }`

### Create Document by File
- **POST** `/v1/datasets/{dataset_id}/document/create-by-file`
- **Header**: `Authorization: Bearer {API_KEY}`
- **Body**: multipart/form-data `{ file, data: JSON文字列 }`

## セキュリティ対策

- APIキーはwp_saltベースで暗号化して保存
- Ajax通信はnonceでCSRF対策
- 権限チェック（manage_options）
- ファイルアップロードのサイズ・形式バリデーション
