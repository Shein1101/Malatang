-- database/add-broth-options.sql  [Myat] (2026-12-04)
-- 「スープあり / スープなし（汁なし）」を お店が ON / OFF できるようにする (admin/options.php)。
-- OFF にした方は お客さんの画面で グレー (売り切れ) になり、注文できない。はじめは 両方 ON。
-- phpMyAdmin で「Malatang」DB を選んで、1回だけ実行する。何回実行しても同じ結果になります。
SET @c1 := (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'store_settings' AND COLUMN_NAME = 'broth_with_on');
SET @s1 := IF(@c1 = 0, 'ALTER TABLE store_settings ADD COLUMN broth_with_on BOOLEAN NOT NULL DEFAULT TRUE', 'SELECT 1');
PREPARE s FROM @s1; EXECUTE s; DEALLOCATE PREPARE s;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'store_settings' AND COLUMN_NAME = 'broth_without_on');
SET @s2 := IF(@c2 = 0, 'ALTER TABLE store_settings ADD COLUMN broth_without_on BOOLEAN NOT NULL DEFAULT TRUE', 'SELECT 1');
PREPARE s FROM @s2; EXECUTE s; DEALLOCATE PREPARE s;
