-- database/add-order-accept.sql  [Myat] (2026-12-04)
-- お店が 新しい注文を「受付」/「キャンセル」する + 出来上がり時間 (Uber Eats のように)。
--   ready_eta     … 受付のときに お店が決めた「出来上がり予定」の時間 (+5分 などで のばせる)
--   cancel_reason … お店が キャンセルした理由 (お客さんの 注文履歴に 出す)
-- phpMyAdmin で「Malatang」DB を選んで、1回だけ実行する。何回実行しても同じ結果になります。
SET @c1 := (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'ready_eta');
SET @s1 := IF(@c1 = 0, 'ALTER TABLE orders ADD COLUMN ready_eta DATETIME NULL AFTER status', 'SELECT 1');
PREPARE s FROM @s1; EXECUTE s; DEALLOCATE PREPARE s;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'cancel_reason');
SET @s2 := IF(@c2 = 0, 'ALTER TABLE orders ADD COLUMN cancel_reason VARCHAR(100) NULL AFTER ready_eta', 'SELECT 1');
PREPARE s FROM @s2; EXECUTE s; DEALLOCATE PREPARE s;
