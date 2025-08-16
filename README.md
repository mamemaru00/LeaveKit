# LeaveKit - 従業員有給管理システム

## 概要

LeaveKit は Laravel + Next.js で構築された従業員有給管理システムです。従業員の有給申請から管理者による承認まで、一連の有給管理業務をデジタル化します。
DDDアーキテクチャを採用し、保守性と拡張性を重視した設計となっています。

## 技術スタック

- **バックエンド**: Laravel 10.x (PHP 8.2)
- **フロントエンド**: Next.js 15.x (TypeScript, Tailwind CSS)
- **データベース**: MySQL 8.0
- **認証**: Laravel Sanctum
- **アーキテクチャ**: DDD (Domain-Driven Design)
- **開発環境**: Docker, Docker Compose
- **AI アシスタント**: Serena MCP

## 機能

### 必須機能（MVP）
- ✅ ユーザー認証と権限管理
- ✅ 有給休暇申請機能
- ✅ 承認ワークフロー機能
- ✅ 有給残高管理機能
- ✅ 申請履歴閲覧機能
- ✅ CSVエクスポート機能

### 主要な画面
- ログイン画面
- 社員ホーム画面（ダッシュボード）
- 有給申請画面
- 申請履歴画面
- 管理者ダッシュボード
- 申請承認一覧画面
- 従業員一覧画面
- 従業員詳細画面
- レポート出力画面

## セットアップ手順

### 必要な環境
- Docker & Docker Compose
- Git

### 1. リポジトリのクローン
```bash
git clone <repository-url>
cd LeaveKit
```

### 2. Dockerでの起動（推奨）

#### 全サービス一括起動
```bash
docker-compose up -d
```

これにより以下のサービスが起動します：
- MySQL（ポート 3306）
- Laravel API（ポート 8000）
- Next.js フロントエンド（ポート 3000）
- phpMyAdmin（ポート 8081）
- Serena MCP（ポート 8080）

#### データベース初期化
```bash
# Laravelコンテナ内でマイグレーション実行
docker-compose exec laravel php artisan migrate:fresh --seed
```

### 3. ローカル開発環境でのセットアップ（オプション）

#### バックエンド設定
```bash
cd backend
composer install
cp .env.example .env  # 必要に応じて設定を調整
php artisan key:generate
php artisan migrate:fresh --seed  # データベース初期化とテストデータ投入
php artisan serve --host=0.0.0.0 --port=8000
```

#### フロントエンド設定
```bash
cd frontend
npm install
npm run dev
```

### 4. アクセス
- **フロントエンド**: http://localhost:3000
- **バックエンドAPI**: http://localhost:8000/api
- **phpMyAdmin**: http://localhost:8081
- **Serena MCP**: http://localhost:8080（開発用）

## Docker操作手順

### 基本的なDocker操作

#### 全サービスの起動
```bash
# バックグラウンドで全サービス起動
docker-compose up -d

# フォアグラウンドで起動（ログをリアルタイム表示）
docker-compose up
```

#### 特定サービスのみ起動
```bash
# MySQLのみ起動
docker-compose up -d mysql

# LaravelとMySQLのみ起動
docker-compose up -d mysql laravel

# フロントエンドのみ起動
docker-compose up -d nextjs
```

#### サービスの停止
```bash
# 全サービスを停止
docker-compose down

# 全サービスを停止（ボリュームも削除）
docker-compose down -v

# 特定サービスのみ停止
docker-compose stop laravel
```

#### サービスの再起動
```bash
# 全サービス再起動
docker-compose restart

# 特定サービスのみ再起動
docker-compose restart laravel
docker-compose restart nextjs
```

### コンテナの状態確認

#### 起動中のコンテナ確認
```bash
# 全コンテナの状態確認
docker-compose ps

# 詳細情報表示
docker-compose ps -a
```

#### ログの確認
```bash
# 全サービスのログを表示
docker-compose logs

# 特定サービスのログを表示
docker-compose logs laravel
docker-compose logs mysql

# リアルタイムでログを追跡
docker-compose logs -f laravel

# 最新の100行のみ表示
docker-compose logs --tail=100 laravel
```

### コンテナへのアクセス

#### Laravelコンテナ（バックエンド）
```bash
# コンテナ内のbashシェルにアクセス
docker-compose exec laravel bash

# Artisanコマンドの実行
docker-compose exec laravel php artisan migrate
docker-compose exec laravel php artisan cache:clear
docker-compose exec laravel php artisan config:clear

# Composerコマンドの実行
docker-compose exec laravel composer install
docker-compose exec laravel composer update
```

#### MySQLコンテナ
```bash
# MySQLクライアントで接続
docker-compose exec mysql mysql -u leavekit -p leavekit
# パスワード: password

# rootユーザーで接続
docker-compose exec mysql mysql -u root -p
# パスワード: password

# コンテナ内のbashシェルにアクセス
docker-compose exec mysql bash
```

#### Next.jsコンテナ（フロントエンド）
```bash
# コンテナ内のbashシェルにアクセス
docker-compose exec nextjs sh

# npm コマンドの実行
docker-compose exec nextjs npm install
docker-compose exec nextjs npm run build
```

### よく使うコマンド組み合わせ

#### 開発開始時
```bash
# 1. 全サービス起動
docker-compose up -d

# 2. データベース初期化（初回のみ）
docker-compose exec laravel php artisan migrate:fresh --seed

# 3. 状態確認
docker-compose ps
```

#### 開発終了時
```bash
# サービス停止
docker-compose down
```

#### トラブル時の完全リセット
```bash
# 1. 全コンテナ・ボリューム削除
docker-compose down -v

# 2. イメージも削除（完全リセット）
docker-compose down -v --rmi all

# 3. 再構築して起動
docker-compose up -d --build

# 4. データベース再初期化
docker-compose exec laravel php artisan migrate:fresh --seed
```

### データベース操作

#### マイグレーション関連
```bash
# マイグレーション実行
docker-compose exec laravel php artisan migrate

# マイグレーション状態確認
docker-compose exec laravel php artisan migrate:status

# データベースリセット＋シーダー実行
docker-compose exec laravel php artisan migrate:fresh --seed

# 新しいマイグレーション作成
docker-compose exec laravel php artisan make:migration create_example_table
```

#### データベース直接操作
```bash
# MySQLコンソールで直接操作
docker-compose exec mysql mysql -u leavekit -p leavekit

# SQLファイルの実行
docker-compose exec mysql mysql -u leavekit -p leavekit < backup.sql
```

### パフォーマンス最適化

#### キャッシュクリア
```bash
# Laravelキャッシュクリア
docker-compose exec laravel php artisan cache:clear
docker-compose exec laravel php artisan config:clear
docker-compose exec laravel php artisan route:clear
docker-compose exec laravel php artisan view:clear
```

#### ビルド最適化
```bash
# イメージ再ビルド
docker-compose build

# キャッシュを使わずに再ビルド
docker-compose build --no-cache

# 特定サービスのみ再ビルド
docker-compose build laravel
```

## テストアカウント

| 役割 | メールアドレス | パスワード |
|------|---------------|------------|
| 管理者 | admin@example.com | password |
| 従業員 | yamada@example.com | password |
| 従業員 | sato@example.com | password |
| 従業員 | tanaka@example.com | password |

## 画面操作手順

### 初回起動・ログイン

1. **アプリケーションへのアクセス**
   - ブラウザで http://localhost:3000 にアクセス
   - ログイン画面が表示されます

2. **ログイン**
   - 上記のテストアカウントを使用してログイン
   - 例：admin@example.com / password

### 従業員での操作手順

#### 有給申請の流れ

1. **ダッシュボード確認**
   - ログイン後、自動的にダッシュボードが表示されます
   - 有給残日数、年間付与日数、承認待ち申請数を確認

2. **有給申請**
   - ダッシュボードの「有給申請」をクリック、または `/apply` にアクセス
   - 開始日、終了日を選択
   - 理由を入力（任意）
   - 「申請する」ボタンをクリック

3. **申請履歴確認**
   - ダッシュボードの「申請履歴」をクリック、または `/history` にアクセス
   - 過去の申請一覧とそのステータスを確認

#### 画面遷移
- **ダッシュボード**: `/` - ホーム画面
- **有給申請**: `/apply` - 新規申請フォーム
- **申請履歴**: `/history` - 自分の申請履歴一覧

### 管理者での操作手順

#### 申請管理の流れ

1. **管理者ダッシュボード**
   - 管理者アカウントでログインすると管理者用ダッシュボードが表示されます
   - システム全体の申請状況を確認

2. **申請承認・却下**
   - 「申請管理」をクリック、または `/admin/requests` にアクセス
   - 承認待ちの申請一覧を確認
   - 各申請の「承認」または「却下」ボタンをクリック
   - ステータスフィルターで表示する申請を絞り込み可能

3. **従業員管理**
   - 「従業員管理」をクリック、または `/admin/users` にアクセス
   - 全従業員の有給残日数、付与日数を確認
   - 各従業員の有給取得状況を把握

4. **レポート出力**
   - 「レポート」をクリック、または `/admin/reports` にアクセス
   - 期間やステータスを指定してCSVエクスポート
   - 年度指定または期間指定でデータを抽出可能

#### 管理者画面遷移
- **申請管理**: `/admin/requests` - 全社の申請一覧と承認操作
- **従業員管理**: `/admin/users` - 従業員一覧と有給残日数確認
- **レポート**: `/admin/reports` - CSVエクスポート機能

### 共通機能

#### ナビゲーション
- 上部のナビゲーションバーから各画面に遷移可能
- ユーザー名をクリックでログアウト

#### データの更新
- 申請作成、承認・却下後は自動的に関連画面のデータが更新されます
- ダッシュボードの数値も即座に反映されます

### 画面表示例

#### ダッシュボード表示内容
- **従業員用**: 有給残日数、年間付与日数、承認待ち申請数、最近の申請履歴
- **管理者用**: システム全体の申請状況、クイックアクション

#### 申請一覧表示項目
- 申請期間（開始日〜終了日）
- 申請日数
- 申請理由
- 承認状況（承認待ち/承認済み/却下/キャンセル）
- 申請日
- 承認者名（承認済みの場合）

## データベース管理（phpMyAdmin）

### phpMyAdminへのアクセス

1. **phpMyAdminを開く**
   - ブラウザで http://localhost:8081 にアクセス

2. **ログイン**
   - **サーバー**: mysql（既に設定済み）
   - **ユーザー名**: leavekit
   - **パスワード**: password
   
   または root ユーザーでのアクセス：
   - **ユーザー名**: root
   - **パスワード**: password

### 主な使用方法

#### データベース操作
- **データベース選択**: 左サイドバーから `leavekit` データベースを選択
- **テーブル確認**: `users`, `leave_requests` などのテーブルを確認
- **データ確認**: 各テーブルをクリックして「表示」タブでデータを確認

#### よく使う機能
1. **データの確認**
   - テーブル → 「表示」タブ → データ一覧表示
   
2. **テストデータの確認**
   - `users` テーブル：テストユーザーの一覧
   - `leave_requests` テーブル：サンプル申請データ

3. **SQL実行**
   - 「SQL」タブで直接SQLクエリを実行可能
   
4. **データのエクスポート/インポート**
   - 「エクスポート」「インポート」タブでデータのバックアップ・復元

#### 開発時の活用例
- **デバッグ時のデータ確認**
- **申請データの直接編集**（テスト用）
- **データベーススキーマの確認**
- **パフォーマンス分析用のクエリ実行**

### セキュリティ注意事項
- phpMyAdminは開発環境でのみ使用してください
- 本番環境では適切なアクセス制限を設定してください

## API仕様

### 認証エンドポイント
- `POST /api/login` - ログイン
- `POST /api/logout` - ログアウト
- `GET /api/me` - ユーザー情報取得

### ユーザー管理API
- `GET /api/users` - ユーザー一覧取得（管理者のみ）
- `POST /api/users` - ユーザー作成（管理者のみ）
- `GET /api/users/{id}` - ユーザー詳細取得
- `PUT /api/users/{id}` - ユーザー情報更新
- `DELETE /api/users/{id}` - ユーザー削除（管理者のみ）

### 有給申請API
- `GET /api/leave-requests` - 申請一覧取得
- `POST /api/leave-requests` - 申請作成
- `GET /api/leave-requests/{id}` - 申請詳細取得
- `PUT /api/leave-requests/{id}` - 申請更新
- `POST /api/leave-requests/{id}/approve` - 申請承認（管理者のみ）
- `POST /api/leave-requests/{id}/reject` - 申請却下（管理者のみ）

### レポートAPI
- `GET /api/leave-requests-export` - CSVエクスポート（管理者のみ）

## Serena MCP 設定

Serena は Claude Code のプロジェクト理解能力を向上させる AI アシスタントです。

### Serena の設定確認と初期化

#### MCP サーバーの状態確認（Claude Code内で実行）
```bash
/mcp
```

#### Serena の初期設定実行（Claude Code内で実行）
```bash
/mcp__serena__initial_instructions
```

#### Serena の利用方法
1. プロジェクトディレクトリで Claude Code を起動
2. `/mcp` でSerena MCPサーバーの接続を確認
3. `/mcp__serena__initial_instructions` でプロジェクトの初期化
4. Serenaがプロジェクト構造を解析し、コンテキスト理解を向上

#### 利用可能なSerenaツール
- **プロジェクト管理**: `activate_project`, `onboarding`
- **ファイル操作**: `list_dir`, `find_file`, `search_for_pattern`
- **コード分析**: `get_symbols_overview`, `find_symbol`, `find_referencing_symbols`
- **メモリ管理**: `write_memory`, `read_memory`, `list_memories`
- **思考支援**: `think_about_collected_information`, `think_about_task_adherence`

### Serena 設定ファイル

#### グローバル設定: `~/.serena/serena_config.yml`
プロジェクト タイプの定義と基本的な設定

#### プロジェクト固有設定: `.serena/project.yml`
LeaveKit プロジェクト専用の設定

## プロジェクト構成（DDDアーキテクチャ）

```
LeaveKit/
├── backend/                 # Laravel API（DDDアーキテクチャ）
│   ├── app/
│   │   ├── Domain/              # ドメイン層
│   │   │   ├── User/
│   │   │   │   ├── Entities/         # ユーザーエンティティ
│   │   │   │   ├── ValueObjects/     # 値オブジェクト
│   │   │   │   ├── Repositories/     # リポジトリインターフェース
│   │   │   │   └── Services/         # ドメインサービス
│   │   │   └── LeaveRequest/
│   │   │       ├── Entities/         # 有給申請エンティティ
│   │   │       ├── ValueObjects/     # 値オブジェクト
│   │   │       ├── Repositories/     # リポジトリインターフェース
│   │   │       └── Services/         # ドメインサービス
│   │   ├── Application/         # アプリケーション層
│   │   │   └── Services/            # ユースケース実装
│   │   ├── Infrastructure/      # インフラストラクチャ層
│   │   │   └── Repositories/        # リポジトリ実装
│   │   ├── Http/Controllers/Api/    # プレゼンテーション層
│   │   └── Models/                  # Eloquent モデル（データ層）
│   ├── database/
│   │   ├── migrations/              # データベースマイグレーション
│   │   └── seeders/                # シーダー
│   └── routes/api.php              # API ルート定義
├── frontend/               # Next.js フロントエンド
│   ├── src/
│   │   ├── app/                    # App Router
│   │   │   ├── admin/              # 管理者画面
│   │   │   ├── apply/              # 有給申請画面
│   │   │   ├── history/            # 申請履歴画面
│   │   │   └── login/              # ログイン画面
│   │   ├── components/             # React コンポーネント
│   │   ├── contexts/              # React Context
│   │   └── lib/                   # ユーティリティ
├── .serena/               # Serena 設定
├── docker-compose.yml     # Docker 設定（データ永続化対応）
└── README.md
```

### DDDアーキテクチャの概要

- **ドメイン層**: ビジネスロジックの核心を実装
- **アプリケーション層**: ユースケースを調整・実装
- **インフラストラクチャ層**: データアクセスなど技術的な実装
- **プレゼンテーション層**: HTTPリクエストの処理

## データベース設計

### users テーブル
- ユーザー基本情報（氏名、メール、役割）
- 有給情報（年間付与日数、繰越日数）

### leave_requests テーブル
- 有給申請情報（期間、日数、理由、ステータス）
- 承認情報（承認者、承認日時）

## 開発・デバッグ

### ログ確認
```bash
# Laravel ログ（ホスト側）
tail -f backend/storage/logs/laravel.log

# Docker コンテナログ
docker-compose logs -f mysql
docker-compose logs -f laravel
docker-compose logs -f nextjs

# 全サービスのログを一括表示
docker-compose logs -f
```

### データベース接続
```bash
# MySQLコンテナに接続（推奨）
docker-compose exec mysql mysql -u leavekit -p leavekit

# または phpMyAdmin を使用
# http://localhost:8081 にアクセス
```

### コード品質
- **Laravel**: PSR-4, PSR-12 準拠
- **Next.js**: TypeScript strict mode
- **CSS**: Tailwind CSS によるユーティリティファースト

## トラブルシューティング

### よくある問題

1. **Docker起動時の問題**
   ```bash
   # コンテナの状態確認
   docker-compose ps
   
   # 詳細な状態確認
   docker-compose ps -a
   
   # ログ確認
   docker-compose logs laravel
   docker-compose logs nextjs
   docker-compose logs mysql
   docker-compose logs phpmyadmin
   
   # リアルタイムログ監視
   docker-compose logs -f laravel
   
   # 再起動
   docker-compose restart
   
   # 完全リセット（問題が解決しない場合）
   docker-compose down -v
   docker-compose up -d --build
   ```

2. **データベース接続エラー**
   - MySQLコンテナが起動しているか確認: `docker-compose ps mysql`
   - .envファイルのDB設定を確認
   - データベース初期化: `docker-compose exec laravel php artisan migrate:fresh --seed`

3. **認証トークンエラー**
   - ブラウザのローカルストレージをクリア
   - APIサーバーが起動しているか確認: `curl http://localhost:8000/api/health`

4. **フロントエンドビルドエラー**
   - node_modules を削除して npm install し直し
   - Next.js のバージョン互換性を確認
   - Docker使用時: `docker-compose restart nextjs`

5. **404エラーが発生する場合**
   - すべてのページコンポーネントが作成されているか確認
   - ルーティング設定を確認

6. **データが永続化されない場合**
   - Dockerボリュームが正しく設定されているか確認
   - `docker volume ls` でボリューム一覧確認
   - 必要に応じてボリューム再作成: `docker-compose down -v && docker-compose up -d`

7. **phpMyAdminにアクセスできない場合**
   - phpMyAdminコンテナが起動しているか確認: `docker-compose ps phpmyadmin`
   - http://localhost:8081 でアクセス
   - MySQL接続エラーの場合、MySQLコンテナの起動を確認
   - ログイン情報: ユーザー名 `leavekit`、パスワード `password`

## ライセンス

このプロジェクトは MIT ライセンスの下で公開されています。

## 貢献

1. Fork the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request