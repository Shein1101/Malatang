<?php
// includes/plan.php — サブスクリプション (Lite / Standard / Pro) の機能ゲート. Owner: Lin
//   店の今のプランは store_settings.plan に 1 つだけ入っている (database/add-subscription-plan.sql)。
//   「どのプランで 何ができるか」は plan_features() が 1 か所で決める。
//   → API も 管理画面も admin/subscription.php も すべて ここを見る (ルールを散らさない)。

const PLAN_TIERS = ['lite', 'standard', 'pro'];

// 今のプランを読む。列がまだ無い (migration 前) 環境でも落ちないように try で守る。
function current_plan(PDO $pdo): string {
    try {
        $p = $pdo->query('SELECT plan FROM store_settings WHERE id = 1')->fetchColumn();
    } catch (Throwable $e) {
        $p = null;
    }
    return in_array($p, PLAN_TIERS, true) ? $p : 'lite';
}

// プランごとに 何ができるか (ここだけが正)。
//   designs           … 使えるデザイン/色の数 (0 = 既定のチリ赤のまま)
//   reviews_moderate  … レビューを 隠す / 削除 できる
//   reviews_reply     … レビューに 返信 できる  ※UI はまだ未実装
//   menu_removability … メニューの具材ごとに「外せる / 外せない」を編集できる
//   ingredient_photo  … 具材の写真を 変えられる (Lite は 変えられない)
//   recipe_sharing    … Family & Friends（レシピ共有）を 使える (Lite は 使えない)
//   stock_edit        … 在庫・品切れの更新 ができる (Lite は できない)
//   store_page        … 店舗ページの編集（写真・お知らせ）ができる (Lite は できない)
//   multi_store       … 複数店舗の管理 (Pro だけ) ※UI はまだ未実装
function plan_features(string $plan): array {
    $standard_up = in_array($plan, ['standard', 'pro'], true);
    return [
        'designs'           => ['lite' => 0, 'standard' => 1, 'pro' => 2][$plan] ?? 0,
        'reviews_moderate'  => $standard_up,
        'reviews_reply'     => $plan === 'pro',
        'menu_removability' => $standard_up,
        'ingredient_photo'  => $standard_up,
        'recipe_sharing'    => $standard_up,
        'stock_edit'        => $standard_up,
        'store_page'        => $standard_up,
        'multi_store'       => $plan === 'pro',
    ];
}

// API 用: その機能が今のプランで使えなければ 403 で止める。
// （includes/api.php を先に読み込んでいる前提 = send_error が使える）
function require_feature(PDO $pdo, string $feature): void {
    $features = plan_features(current_plan($pdo));
    if (empty($features[$feature])) {
        send_error('この機能は今のプランでは使えません。プランをアップグレードしてください。', 403);
    }
}
