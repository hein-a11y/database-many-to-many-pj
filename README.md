# note-mini (PHP + MariaDB 多対多リレーション サンプル)

note.com のような記事メディアサイトを **PHP 8** と **MariaDB** で実装したサンプルプロジェクトです。  
`articles`（記事）と `tags`（タグ）を中間テーブル `article_tags` による **多対多 (Many-to-Many)** リレーションで接続しています。

## テーブル設計（MariaDB）

- **`articles`**: 記事本体（`id`, `title`, `body`, `excerpt`, `author_name`, `likes_count`, `status`, `published_at`, `created_at`, `updated_at`）
- **`tags`**: タグマスタ（`id`, `name` [UNIQUE], `slug` [UNIQUE], `created_at`）
- **`article_tags`**: 中間テーブル
  - 複合主キー: `PRIMARY KEY (article_id, tag_id)`（重複紐づけを防止）
  - 逆引きインデックス: `INDEX idx_article_tags_tag_article (tag_id, article_id)`（タグからの記事絞り込みを高速化）
  - 外部キー: `article_id → articles.id`、`tag_id → tags.id`（ともに `ON DELETE CASCADE ON UPDATE CASCADE`）

定義ファイル: [`database/schema.sql`](database/schema.sql) / サンプルデータ: [`database/seed.sql`](database/seed.sql)

## 主な機能

- **記事フィード (`public/index.php`)**: 公開中/下書きタブ、タグチップによる絞り込み、キーワード検索
- **記事詳細 (`public/article.php`)**: 記事表示、関連タグリンク、「スキ (♥)」カウント、`<dialog>` による削除確認
- **記事作成・編集 (`public/editor.php`)**: 既存タグのワンクリック選択や複数タグ入力（トランザクション内で `articles` と `article_tags` を同期）
- **タグ一覧・管理 (`public/tags.php`)**: タグ別記事件数の集計表示、新規タグ登録、タグ削除

## セットアップ手順（Windows / XAMPP 例）

1. **XAMPP Control Panel** から **MySQL (MariaDB)** を起動します。
2. データベースとテーブルを作成し、サンプルデータを投入します:

```powershell
C:\xampp\php\php.exe scripts\setup.php --seed
```

接続設定を変更したい場合は環境変数 `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` または `config/database.php` を編集してください（デフォルトは `127.0.0.1:3306`, DB名 `note_clone`, ユーザー `root`, パスワード空）。

3. PHP ビルトインサーバーを起動します:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

4. ブラウザで `http://127.0.0.1:8000` を開きます。

## テスト実行

```powershell
C:\xampp\php\php.exe tests\test_many_to_many.php
```
