# 📤 Dify Knowledge Sender

[![WordPress](https://img.shields.io/badge/WordPress-6.x-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: GPL v2](https://img.shields.io/badge/License-GPLv2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)](https://docs.docker.com/compose/)
[![Dify](https://img.shields.io/badge/Dify-Knowledge_API-1C64F2)](https://docs.dify.ai/)

> **WordPress管理画面からDifyのナレッジベースにテキスト・CSVファイルを送信するプラグイン**

| 送信ページ（テキスト入力） | 送信ページ（CSVアップロード） |
|:--|:--|
| ![テキスト入力](docs/screenshots/send-text.png) | ![CSVアップロード](docs/screenshots/send-csv.png) |

| 設定ページ | 送信履歴ページ |
|:--|:--|
| ![設定](docs/screenshots/settings.png) | ![送信履歴](docs/screenshots/history.png) |

## 📖 概要

Dify Knowledge Senderは、WordPress管理画面に専用ページを追加し、DifyのKnowledge APIを通じてナレッジベースにドキュメントを登録するWordPressプラグインです。テキスト入力とCSVファイルアップロードの2つの送信方式に対応し、送信履歴の管理も行えます。

### なぜ作ったのか

- Difyのナレッジベースにデータを手動でコピー＆ペーストする作業が煩雑
- 大量のCSVデータを一括でナレッジに投入する効率的な手段がなかった
- DifyのAPIを直接叩く技術的ハードルを解消したかった

## ✨ 主な機能

- **テキスト送信**: 管理画面のフォームからテキストを直接Difyナレッジベースに登録
- **CSVアップロード**: CSVファイルをそのままDifyナレッジベースにアップロード（最大15MB）
- **設定管理**: APIキー（暗号化保存）・ベースURL・ナレッジベースIDを管理画面で設定
- **送信履歴**: 送信日時・種別・ステータス・Dify Document IDをテーブル形式で確認（ページネーション付き）
- **Dify Cloud / セルフホスト対応**: ベースURLを自由に設定可能

## 🛠 技術スタック

| カテゴリ | 技術 |
|:--|:--|
| バックエンド | PHP 8.x / WordPress Plugin API |
| フロントエンド | jQuery（WordPress同梱）/ WordPress Admin UI |
| データベース | MySQL 8.0（WordPress `$wpdb` / カスタムテーブル） |
| HTTP通信 | WordPress HTTP API（`wp_remote_post`）/ cURL（ファイルアップロード） |
| セキュリティ | AES-256-CBC暗号化（APIキー）/ nonce（CSRF対策）/ 権限チェック |
| 外部API | [Dify Knowledge API v1](https://docs.dify.ai/) |
| 開発環境 | Docker Compose（WordPress + MySQL） |

## 🏗 アーキテクチャ

```mermaid
graph TB
    User[WordPress管理者] --> Admin[管理画面]
    Admin --> |テキスト入力| TextForm[テキストフォーム]
    Admin --> |CSVアップロード| FileForm[CSVファイル選択]
    TextForm --> JS[admin.js / Ajax]
    FileForm --> JS
    JS --> Ajax[class-dks-ajax.php]
    Ajax --> |nonce検証 / 権限チェック| API[class-dks-api.php]
    API --> |POST create-by-text| Dify[Dify Knowledge API]
    API --> |POST create-by-file| Dify
    Dify --> |レスポンス| Ajax
    Ajax --> History[class-dks-history.php]
    History --> DB[(MySQL / カスタムテーブル)]
    Ajax --> |JSON| JS
    JS --> |結果表示| User
```

詳細は [docs/architecture.md](docs/architecture.md) を参照してください。

## 🚀 はじめ方

### 前提条件

- Docker & Docker Compose
- Git

### セットアップ（開発環境）

```bash
# リポジトリをクローン
git clone https://github.com/ryusei/wp-send-knowledge-plguin.git
cd wp-send-knowledge-plguin

# Docker環境を起動
docker compose up -d

# WordPress初期セットアップ
# http://localhost:8082 にアクセスして画面の指示に従う
```

http://localhost:8082/wp-admin/ でWordPress管理画面にアクセスできます。

### プラグインの有効化

1. WordPress管理画面 → **プラグイン** → **Dify Knowledge Sender** を **有効化**
2. 左メニューに **Dify Knowledge** が表示される

### プラグインの設定

1. **Dify Knowledge > 設定** を開く
2. 以下を入力して「設定を保存」:

| 項目 | 値 | 取得方法 |
|:--|:--|:--|
| Dify APIキー | `dataset-xxxx...` | Dify管理画面 → Knowledge → API |
| ベースURL | `https://api.dify.ai/v1` | Dify Cloudの場合。セルフホストなら独自URL |
| ナレッジベースID | `xxxxxxxx-xxxx-...` | Dify管理画面のナレッジベースURLから |

### 本番環境へのインストール

```bash
# プラグインディレクトリをコピー
cp -r wp-content/plugins/dify-knowledge-sender /path/to/wordpress/wp-content/plugins/

# WordPress管理画面でプラグインを有効化
```

## 📁 ディレクトリ構成

```
wp-send-knowledge-plguin/
├── docker-compose.yml                 # 開発環境
├── README.md
├── docs/
│   └── architecture.md                # 設計ドキュメント
└── wp-content/plugins/dify-knowledge-sender/
    ├── dify-knowledge-sender.php      # エントリポイント
    ├── includes/
    │   ├── class-dks-admin.php        # 管理画面・メニュー
    │   ├── class-dks-settings.php     # 設定管理（APIキー暗号化）
    │   ├── class-dks-api.php          # Dify API通信
    │   ├── class-dks-history.php      # 送信履歴DB操作
    │   └── class-dks-ajax.php         # Ajaxハンドラ
    ├── templates/
    │   ├── send-page.php              # 送信ページ
    │   ├── history-page.php           # 送信履歴ページ
    │   └── settings-page.php          # 設定ページ
    └── assets/
        ├── css/admin.css              # 管理画面スタイル
        └── js/admin.js                # タブ切替・Ajax送信
```

## 🔒 セキュリティ

- **APIキー暗号化**: `wp_salt()` ベースのAES-256-CBCで暗号化してデータベースに保存
- **CSRF対策**: WordPress nonceトークンによるリクエスト検証
- **権限チェック**: `manage_options` 権限（管理者のみ）を要求
- **入力サニタイズ**: 全ての入力値をWordPress標準関数でサニタイズ
- **ファイルバリデーション**: CSV形式・サイズ上限（15MB）チェック

## 🔌 Dify API対応エンドポイント

| 機能 | エンドポイント | メソッド |
|:--|:--|:--|
| テキスト送信 | `/v1/datasets/{id}/document/create-by-text` | POST (JSON) |
| ファイル送信 | `/v1/datasets/{id}/document/create-by-file` | POST (multipart/form-data) |

## 📄 ライセンス

このプロジェクトは [GPL v2 License](https://www.gnu.org/licenses/gpl-2.0.html) の下で公開されています。
