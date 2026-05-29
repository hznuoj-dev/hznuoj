<?php require("admin-header.php");

if (!HAS_PRI("set_more_settings")) {
    echo "Permission denied!";
    exit(1);
}
?>

<?php
// ===== Token Quota Update (only root/admin: order < 2) =====
if (isset($_POST['update_token_quota']) && can_manage_token_settings()) {
    $new_quota = intval($_POST['token_quota']);
    if ($new_quota > 0) {
        $sql = "UPDATE more_settings SET token_quota = $new_quota";
        $mysqli->query($sql);
        echo "<div class='alert alert-success'>Token 配额已更新为 $new_quota</div>";
    }
}

// ===== Reset Token Usage =====
if (isset($_POST['reset_token_usage']) && can_manage_token_settings()) {
    $mysqli->query("UPDATE more_settings SET token_used = 0, token_reset_date = NULL");
    echo "<div class='alert alert-success'>Token 使用量已重置</div>";
}

// ===== Add to Whitelist =====
if (isset($_POST['add_whitelist']) && can_manage_token_settings()) {
    $wl_user = $mysqli->real_escape_string($_POST['whitelist_user_id']);
    $added_by = $mysqli->real_escape_string($_SESSION['user_id']);
    $check = $mysqli->query("SELECT 1 FROM users WHERE user_id='$wl_user'");
    if ($check->num_rows > 0) {
        $mysqli->query("INSERT IGNORE INTO token_whitelist (user_id, added_by) VALUES ('$wl_user', '$added_by')");
        echo "<div class='alert alert-success'>用户 $wl_user 已加入白名单</div>";
    } else {
        echo "<div class='alert alert-danger'>用户 $wl_user 不存在</div>";
    }
}

// ===== Remove from Whitelist =====
if (isset($_GET['remove_wl']) && can_manage_token_settings()) {
    $wl_user = $mysqli->real_escape_string($_GET['remove_wl']);
    $mysqli->query("DELETE FROM token_whitelist WHERE user_id='$wl_user'");
    echo "<div class='alert alert-success'>用户 $wl_user 已从白名单移除</div>";
}

// ===== Original settings: daily details =====
if (isset($_POST['update_daily_details'])) {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    if (strtotime($start_date) > strtotime($end_date)) {
        echo "时间不合法";
        exit(1);
    }
    $sql = "UPDATE more_settings SET start_time = '$start_date', end_time = '$end_date'";
    $mysqli->query($sql);
}

// ===== Original settings: AI module =====
if (isset($_POST['update_ai_module'])) {
    $ai_module = isset($_POST['ai_module']) ? 1 : 0;
    $sql = "UPDATE more_settings SET ai_model = $ai_module";
    $mysqli->query($sql);
}
?>

<?php
$sql = "SELECT * FROM more_settings";
$res = $mysqli->query($sql);
$row = $res->fetch_assoc();

$start_date = date("Y-m-d", strtotime($row['start_time']));
$end_date = date("Y-m-d", strtotime($row['end_time']));
$ai_module = $row['ai_model'];
$token_quota = intval($row['token_quota']);
$token_used = intval($row['token_used']);
$token_remaining = max(0, $token_quota - $token_used);
$token_pct = $token_quota > 0 ? round($token_used / $token_quota * 100, 1) : 0;

// Get whitelist
$wl_res = $mysqli->query("SELECT * FROM token_whitelist ORDER BY added_time DESC");
$whitelist_users = [];
while ($wl_row = $wl_res->fetch_assoc()) {
    $whitelist_users[] = $wl_row;
}
$wl_res->free();

// ===== 筛选条件 =====
$filter_user = isset($_GET['filter_user']) ? $mysqli->real_escape_string(trim($_GET['filter_user'])) : '';
$date_from = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $mysqli->real_escape_string($_GET['date_from']) : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? $mysqli->real_escape_string($_GET['date_to']) : date('Y-m-d');

// 分页参数
$page_user = isset($_GET['pu']) ? max(1, intval($_GET['pu'])) : 1;
$page_log = isset($_GET['pl']) ? max(1, intval($_GET['pl'])) : 1;
$per_page = 30;

// 构建 WHERE 条件
$date_where = "l.created_at >= '$date_from 00:00:00' AND l.created_at <= '$date_to 23:59:59'";
$user_where = $filter_user !== '' ? "AND l.user_id = '$filter_user'" : '';

// 按用户统计（带筛选 + 分页）
$count_sql = "SELECT COUNT(DISTINCT l.user_id) FROM token_usage_log l WHERE $date_where $user_where";
$total_users = $mysqli->query($count_sql)->fetch_array()[0];
$total_user_pages = max(1, ceil($total_users / $per_page));
$user_offset = ($page_user - 1) * $per_page;

$by_user_sql = "SELECT l.user_id, SUM(l.tokens_used) AS total_tokens, COUNT(l.id) AS call_count,
                MAX(l.created_at) AS last_used
         FROM token_usage_log l
         WHERE $date_where $user_where
         GROUP BY l.user_id
         ORDER BY total_tokens DESC
         LIMIT $user_offset, $per_page";
$by_user_res = $mysqli->query($by_user_sql);
$by_user = [];
while ($row = $by_user_res->fetch_assoc()) {
    $by_user[] = $row;
}
$by_user_res->free();

// 按日期统计 token 用量
$by_date_res = $mysqli->query(
    "SELECT DATE(l.created_at) AS date, SUM(l.tokens_used) AS daily_tokens, COUNT(l.id) AS call_count
     FROM token_usage_log l
     WHERE $date_where $user_where
     GROUP BY DATE(l.created_at)
     ORDER BY date DESC"
);
$by_date = [];
while ($row = $by_date_res->fetch_assoc()) {
    $by_date[] = $row;
}
$by_date_res->free();

// 筛选时段内的总统计
$filtered_stats = $mysqli->query(
    "SELECT COALESCE(SUM(tokens_used), 0) AS total, COUNT(id) AS cnt
     FROM token_usage_log l WHERE $date_where $user_where"
)->fetch_assoc();
$filtered_total = intval($filtered_stats['total']);
$filtered_count = intval($filtered_stats['cnt']);

// 最近使用记录（带筛选 + 分页）
$log_count_sql = "SELECT COUNT(id) FROM token_usage_log l WHERE $date_where $user_where";
$total_logs = $mysqli->query($log_count_sql)->fetch_array()[0];
$total_log_pages = max(1, ceil($total_logs / $per_page));
$log_offset = ($page_log - 1) * $per_page;

$recent_res = $mysqli->query(
    "SELECT user_id, tokens_used, api_endpoint, created_at
     FROM token_usage_log l
     WHERE $date_where $user_where
     ORDER BY created_at DESC
     LIMIT $log_offset, $per_page"
);
$recent_logs = [];
while ($row = $recent_res->fetch_assoc()) {
    $recent_logs[] = $row;
}
$recent_res->free();

// 分页链接生成函数
function page_links($current, $total, $param) {
    if ($total <= 1) return '';
    $links = '<ul class="pagination pagination-sm" style="margin:5px 0;">';
    for ($i = 1; $i <= $total; $i++) {
        $active = $i == $current ? 'active' : '';
        $links .= "<li class='$active'><a href='?pu=" . (isset($GLOBALS['page_user']) ? $i : $GLOBALS['page_user'])
               . "&pl=" . (isset($GLOBALS['page_log']) ? $i : $GLOBALS['page_log'])
               . "&filter_user=" . urlencode($GLOBALS['filter_user'])
               . "&date_from=" . urlencode($GLOBALS['date_from'])
               . "&date_to=" . urlencode($GLOBALS['date_to']) . "'>$i</a></li>";
    }
    $links .= '</ul>';
    return $links;
}
?>
<style>
    .form-group-warp {
        margin: 20px;
        padding: 20px;
        background-color: #f5f5f5;
        border-radius: 6px;
        border: 1px solid #ddd;
    }
    .form-group-warp h3 {
        margin-top: 0;
        border-bottom: 2px solid #337ab7;
        padding-bottom: 10px;
    }
    .am-form-group {
        display: flex !important;
        flex-direction: row;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .am-form-group label {
        font-size: 16px;
        line-height: 16px;
        margin: 0;
    }
    .token-progress {
        height: 30px;
        margin: 10px 0;
    }
    .token-stats {
        display: flex;
        gap: 30px;
        margin: 15px 0;
    }
    .token-stat-item {
        text-align: center;
        padding: 10px 20px;
        background: #fff;
        border-radius: 4px;
        border: 1px solid #e0e0e0;
        flex: 1;
    }
    .token-stat-item .number {
        font-size: 24px;
        font-weight: bold;
        color: #337ab7;
    }
    .token-stat-item .label-text {
        font-size: 12px;
        color: #888;
    }
    .whitelist-table {
        width: 100%;
        margin-top: 10px;
    }
</style>

<!-- ===== Token 配额统计（所有人可见） ===== -->
<div class="form-group-warp">
    <h3>Token 使用统计</h3>
    <p style="color:#888;">全局 AI Token 配额使用情况 — teacher 及以下用户受限，root/admin 及白名单用户不受限</p>

    <div class="token-stats">
        <div class="token-stat-item">
            <div class="number"><?php echo number_format($token_quota); ?></div>
            <div class="label-text">Token 总配额</div>
        </div>
        <div class="token-stat-item">
            <div class="number"><?php echo number_format($token_used); ?></div>
            <div class="label-text">已使用</div>
        </div>
        <div class="token-stat-item">
            <div class="number" style="color: <?php echo $token_pct > 80 ? '#d9534f' : '#5cb85c'; ?>"><?php echo number_format($token_remaining); ?></div>
            <div class="label-text">剩余可用</div>
        </div>
    </div>

    <div class="progress token-progress">
        <div class="progress-bar progress-bar-<?php echo $token_pct > 80 ? 'danger' : ($token_pct > 50 ? 'warning' : 'success'); ?>"
             role="progressbar" style="width: <?php echo min($token_pct, 100); ?>%;">
            <?php echo $token_pct; ?>%
        </div>
    </div>

    <?php if (can_manage_token_settings()): ?>
    <hr>
    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 20px; align-items: center;">
        <div class="am-form-group">
            <label for="token_quota">修改全局配额:</label>
            <input type="number" name="token_quota" value="<?php echo $token_quota; ?>"
                   style="width: 200px;" min="1000" step="10000" class="form-control">
        </div>
        <button type="submit" name="update_token_quota" class="btn btn-primary">更新配额</button>
        <button type="submit" name="reset_token_usage" class="btn btn-warning"
                onclick="return confirm('确认重置 token 使用量？')">重置使用量</button>
    </form>
    <?php endif; ?>
</div>

<!-- ===== Token 白名单管理（仅 root/admin 可见） ===== -->
<?php if (can_manage_token_settings()): ?>
<div class="form-group-warp">
    <h3>Token 白名单管理</h3>
    <p style="color:#888;">白名单中的用户不受全局 Token 配额限制</p>

    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 10px; align-items: center; margin-bottom: 15px;">
        <div class="am-form-group">
            <label for="whitelist_user_id">添加用户到白名单:</label>
            <input type="text" name="whitelist_user_id" placeholder="输入 user_id"
                   style="width: 200px;" class="form-control" required>
        </div>
        <button type="submit" name="add_whitelist" class="btn btn-success">添加</button>
    </form>

    <table class="table table-bordered table-striped whitelist-table">
        <thead>
            <tr>
                <th>用户名</th>
                <th>添加者</th>
                <th>添加时间</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($whitelist_users) > 0): ?>
                <?php foreach ($whitelist_users as $wlu): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($wlu['user_id']); ?></strong></td>
                    <td><?php echo htmlspecialchars($wlu['added_by']); ?></td>
                    <td><?php echo $wlu['added_time']; ?></td>
                    <td>
                        <a href="more_settings.php?remove_wl=<?php echo urlencode($wlu['user_id']); ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('确认将 <?php echo htmlspecialchars($wlu['user_id']); ?> 移出白名单？')">
                           移除
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center; color:#999;">暂无白名单用户</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ===== 筛选工具栏 ===== -->
<div class="form-group-warp" style="padding:15px 20px;">
    <form class="form-inline" method="GET" action="more_settings.php" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <div class="form-group">
            <label for="date_from" style="margin-right:4px;">从:</label>
            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="form-control input-sm" style="width:140px;">
        </div>
        <div class="form-group">
            <label for="date_to" style="margin-right:4px;">到:</label>
            <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="form-control input-sm" style="width:140px;">
        </div>
        <div class="form-group">
            <label for="filter_user" style="margin-right:4px;">用户:</label>
            <input type="text" name="filter_user" value="<?php echo htmlspecialchars($filter_user); ?>" placeholder="留空=全部用户" class="form-control input-sm" style="width:150px;">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">筛选</button>
        <a href="more_settings.php" class="btn btn-default btn-sm">清除筛选</a>
        <span style="color:#888;margin-left:10px;">
            筛选结果：<strong><?php echo number_format($filtered_total); ?></strong> Token / <strong><?php echo $filtered_count; ?></strong> 次调用 / <strong><?php echo $total_users; ?></strong> 个用户
        </span>
    </form>
</div>

<!-- ===== 按用户统计 ===== -->
<div class="form-group-warp">
    <h3>按用户 Token 用量统计
        <?php if ($total_users > $per_page): ?>
        <small style="margin-left:10px;">第 <?php echo $page_user; ?>/<?php echo $total_user_pages; ?> 页，共 <?php echo $total_users; ?> 个用户</small>
        <?php endif; ?>
    </h3>

    <?php if (count($by_user) > 0): ?>
    <table class="table table-bordered table-striped whitelist-table">
        <thead>
            <tr>
                <th>#</th>
                <th>用户</th>
                <th>累计 Token</th>
                <th>调用次数</th>
                <th>最近使用</th>
                <th>占比</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $rank = ($page_user - 1) * $per_page + 1;
            foreach ($by_user as $u):
                $user_pct = $filtered_total > 0 ? round($u['total_tokens'] / $filtered_total * 100, 1) : 0;
            ?>
            <tr>
                <td><?php echo $rank++; ?></td>
                <td><strong><?php echo htmlspecialchars($u['user_id']); ?></strong></td>
                <td><?php echo number_format($u['total_tokens']); ?></td>
                <td><?php echo $u['call_count']; ?> 次</td>
                <td style="font-size:12px;"><?php echo $u['last_used']; ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <div class="progress" style="margin:0;flex:1;max-width:100px;">
                            <div class="progress-bar progress-bar-info" style="width:<?php echo min($user_pct, 100); ?>%"></div>
                        </div>
                        <span style="font-size:12px;"><?php echo $user_pct; ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($total_user_pages > 1): ?>
    <div style="text-align:center;">
        <ul class="pagination pagination-sm">
            <?php
            $base_url = "more_settings.php?pl=$page_log&filter_user=" . urlencode($filter_user) . "&date_from=" . urlencode($date_from) . "&date_to=" . urlencode($date_to) . "&pu=";
            for ($i = 1; $i <= $total_user_pages; $i++) {
                $active = $i == $page_user ? 'active' : '';
                echo "<li class='$active'><a href='{$base_url}{$i}'>$i</a></li>";
            }
            ?>
        </ul>
    </div>
    <?php endif; ?>
    <?php else: ?>
        <p style="color:#999;text-align:center;">暂无数据</p>
    <?php endif; ?>
</div>

<!-- ===== 按日期统计 ===== -->
<div class="form-group-warp">
    <h3>按日期 Token 用量统计</h3>

    <?php if (count($by_date) > 0): ?>
    <table class="table table-bordered table-striped whitelist-table">
        <thead>
            <tr>
                <th>日期</th>
                <th>当日 Token</th>
                <th>调用次数</th>
                <th>占比</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($by_date as $d):
                $day_pct = $filtered_total > 0 ? round($d['daily_tokens'] / $filtered_total * 100, 1) : 0;
            ?>
            <tr>
                <td><strong><?php echo $d['date']; ?></strong></td>
                <td><?php echo number_format($d['daily_tokens']); ?></td>
                <td><?php echo $d['call_count']; ?> 次</td>
                <td>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <div class="progress" style="margin:0;flex:1;max-width:100px;">
                            <div class="progress-bar progress-bar-info" style="width:<?php echo min($day_pct, 100); ?>%"></div>
                        </div>
                        <span style="font-size:12px;"><?php echo $day_pct; ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="color:#999;text-align:center;">暂无数据</p>
    <?php endif; ?>
</div>

<!-- ===== 最近使用记录 ===== -->
<div class="form-group-warp">
    <h3>最近 Token 使用记录
        <?php if ($total_logs > $per_page): ?>
        <small style="margin-left:10px;">第 <?php echo $page_log; ?>/<?php echo $total_log_pages; ?> 页，共 <?php echo $total_logs; ?> 条</small>
        <?php endif; ?>
    </h3>

    <?php if (count($recent_logs) > 0): ?>
    <table class="table table-bordered table-striped whitelist-table">
        <thead>
            <tr>
                <th>用户</th>
                <th>Token 数</th>
                <th>API</th>
                <th>时间</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_logs as $r): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($r['user_id']); ?></strong></td>
                <td><?php echo number_format($r['tokens_used']); ?></td>
                <td><?php echo htmlspecialchars($r['api_endpoint']); ?></td>
                <td><?php echo $r['created_at']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($total_log_pages > 1): ?>
    <div style="text-align:center;">
        <ul class="pagination pagination-sm">
            <?php
            $base_url = "more_settings.php?pu=$page_user&filter_user=" . urlencode($filter_user) . "&date_from=" . urlencode($date_from) . "&date_to=" . urlencode($date_to) . "&pl=";
            for ($i = 1; $i <= $total_log_pages; $i++) {
                $active = $i == $page_log ? 'active' : '';
                echo "<li class='$active'><a href='{$base_url}{$i}'>$i</a></li>";
            }
            ?>
        </ul>
    </div>
    <?php endif; ?>
    <?php else: ?>
        <p style="color:#999;text-align:center;">暂无数据</p>
    <?php endif; ?>
</div>

<!-- ===== Original Settings ===== -->
<div class="form-group-warp">
    <h3>学期时间设置</h3>
    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 20px;margin: 0;">
        <div class="am-form-group">
            <label for="start_date">开始日期:</label>
            <input type="date" style="width: 150px;" name="start_date" value="<?php echo $start_date; ?>">
        </div>
        <div class="am-form-group">
            <label for="end_date">结束日期:</label>
            <input type="date" style="width: 150px;" name="end_date" value="<?php echo $end_date; ?>">
        </div>
        <button type="submit" name="update_daily_details" class="btn btn-primary">更新</button>
    </form>
</div>

<div class="form-group-warp">
    <h3>AI 模块开关</h3>
    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 20px;margin: 0;">
        <div class="am-form-group">
            <label for="ai_module">是否开放AI模块:</label>
            <input type="checkbox" name="ai_module" style="width: 16px; height: 16px;" <?php echo $ai_module ? 'checked' : ''; ?>>
        </div>
        <button type="submit" name="update_ai_module" class="btn btn-primary">更新</button>
    </form>
</div>

<?php
require_once("admin-footer.php")
?>
