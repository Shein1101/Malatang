-- =====================================================================
--  database/add-subscription-plan.sql — Owner: Lin
--  サブスクリプションのプラン (Lite / Standard / Pro) を 1 つだけ お店に持たせる。
--  admin/subscription.php で切り替える。どのプランで何ができるかは
--  includes/plan.php の plan_features() が決める（API も画面も そこを見る）。
--    lite     … 既定（チリ赤のまま・レビューは隠せない・具材固定）
--    standard … 色/デザイン 1つ・レビュー 隠す/削除・具材の外せる可否を編集
--    pro      … 色/デザイン 2つ・レビュー 返信まで・具材の外せる可否を編集
--  何回実行しても安全。チーム (Myat / Zan) も一度だけ実行してください。
-- =====================================================================
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'store_settings'
               AND COLUMN_NAME = 'plan');
SET @sql := IF(@col = 0,
    "ALTER TABLE store_settings ADD COLUMN plan ENUM('lite','standard','pro') NOT NULL DEFAULT 'lite' AFTER banner_url",
    'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
