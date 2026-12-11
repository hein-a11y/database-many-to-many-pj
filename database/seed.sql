-- Sample seed data demonstrating Many-to-Many between articles and tags
USE `note_clone`;

INSERT INTO `articles` (`id`, `title`, `body`, `excerpt`, `author_name`, `likes_count`, `status`, `published_at`) VALUES
(1, 'MariaDB と PHP でつくる「多対多」タグ設計の基本',
'Webアプリ開発でよく登場するのが「記事 (articles)」と「タグ (tags)」の多対多 (Many-to-Many) の関係です。\n\n1つの記事には複数のタグが付き、1つのタグは複数の記事に紐づきます。リレーショナルデータベースでは中間テーブル（ここでは article_tags）を挟むことで正規化できます。\n\n## ポイント\n- 複合主キー (article_id, tag_id) で重複登録を防止する\n- 逆引き用のインデックス (tag_id, article_id) を張ってタグ絞り込みを高速化する\n- ON DELETE CASCADE で記事やタグ削除時に中間レコードも整合性を保つ\n\nPDO のトランザクションとプリペアドステートメントを使えば、記事保存とタグ同期を安全に1つの処理単位として実行できます。',
'Webアプリ開発でよく登場するのが「記事 (articles)」と「タグ (tags)」の多対多 (Many-to-Many) の関係です。中間テーブル article_tags を使った正規化と高速な絞り込みの設計ポイントを解説します。',
'高橋 健太', 24, 'published', DATE_SUB(NOW(), INTERVAL 3 DAY)),

(2, 'note.com のような読みやすい記事レイアウトの作り方',
'読者が文章に集中できるメディアサイトでは、余白・行間・フォントサイズの設計がとても重要です。\n\n## エディトリアルデザインのコツ\n- 本文の最大幅は 680px〜720px 前後に抑えて視線移動を減らす\n- 行間 (line-height) は 1.8 前後でゆったりと確保する\n- タグは記事の前後で静かに主張するチップ UI にする\n\nHTML のセマンティック要素（article, header, nav, search）を適切に使うと、アクセシビリティと保守性の両方が高まります。',
'読者が文章に集中できるメディアサイトでは、余白・行間・フォントサイズの設計がとても重要です。HTML セマンティクスとタイポグラフィの実践ポイントをまとめました。',
'佐藤 美咲', 18, 'published', DATE_SUB(NOW(), INTERVAL 2 DAY)),

(3, 'PHP 8 + PDO で安全なデータベース操作を行うチェックリスト',
'PHP から MariaDB へ接続するときは、PDO の設定を最初に固めておくのが安心です。\n\n## 推奨設定\n- ATTR_ERRMODE => ERRMODE_EXCEPTION\n- ATTR_EMULATE_PREPARES => false（ネイティブプリペアドステートメント）\n- DSN に charset=utf8mb4 を明示する\n\nまた、タグの更新のような複数テーブルへの書き込みは必ず beginTransaction() / commit() で囲み、失敗時は rollBack() しましょう。',
'PHP から MariaDB へ接続するときに押さえておきたい PDO 設定、utf8mb4、トランザクション管理のチェックリストです。',
'高橋 健太', 15, 'published', DATE_SUB(NOW(), INTERVAL 1 DAY)),

(4, 'SQL の JOIN と GROUP BY でタグ別記事数を集計する',
'タグ一覧ページでは「各タグに何件の公開記事が紐づいているか」を表示したくなります。\n\nLEFT JOIN で tags と article_tags、さらに公開状態の articles を結合し、COUNT(a.id) で集計することで、記事が0件のタグも含めて正確にカウントできます。\n\n公開記事一覧では IN (...) を使ったバッチ取得を行うと、N+1 問題を防ぎながら各記事のタグ一覧をきれいに組み立てられます。',
'タグ一覧ページで各タグの記事数を集計する SQL と、記事フィードで N+1 クエリを防ぐための実践パターンを紹介します。',
'鈴木 一郎', 11, 'published', DATE_SUB(NOW(), INTERVAL 6 HOUR)),

(5, '公開前のメモ：今後の機能アイデア',
'これは下書き記事のサンプルです。\n\n- Markdown プレビュー対応\n- 下書きからワンクリック公開\n- クリエイター別ページ\n\n下書きの記事にも同じようにタグを複数紐づけられます。',
'これは下書き記事のサンプルです。下書き状態でも多対多のタグ付けが可能です。',
'佐藤 美咲', 0, 'draft', NULL)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `tags` (`id`, `name`, `slug`) VALUES
(1, 'PHP', 'php'),
(2, 'MariaDB', 'mariadb'),
(3, 'データベース設計', 'データベース設計'),
(4, 'SQL', 'sql'),
(5, 'Webデザイン', 'webデザイン'),
(6, 'UI/UX', 'ui-ux'),
(7, '開発メモ', '開発メモ')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT IGNORE INTO `article_tags` (`article_id`, `tag_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4),
(2, 5), (2, 6),
(3, 1), (3, 2), (3, 3),
(4, 2), (4, 3), (4, 4),
(5, 7), (5, 5);
