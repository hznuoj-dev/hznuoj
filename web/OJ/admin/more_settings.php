<?php require("admin-header.php");

if (!HAS_PRI("set_more_settings")) {
    echo "Permission denied!";
    exit(1);
}
require_once $_SERVER['DOCUMENT_ROOT'] . "/OJ/include/prompt_judge.inc.php";
?>

<?php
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
if (isset($_POST['update_ai_module'])) {
    $ai_module = isset($_POST['ai_module']) ? 1 : 0;
    $sql = "UPDATE more_settings SET ai_model = $ai_module";
    $mysqli->query($sql);
}
if (isset($_POST['update_prompt_max_token'])) {
    $prompt_max_token = intval($_POST['prompt_max_token']);
    $sql = "UPDATE more_settings SET prompt_max_token = $prompt_max_token";
    $mysqli->query($sql);
}
if (isset($_POST['update_total_token_quota'])) {
    $total_token_quota = intval($_POST['prompt_total_token_quota']);
    $sql = "UPDATE more_settings SET prompt_total_token_quota = $total_token_quota";
    $mysqli->query($sql);
}
if (isset($_POST['update_forbidden_patterns'])) {
    $forbidden_patterns = $mysqli->real_escape_string($_POST['prompt_forbidden_patterns']);
    $sql = "UPDATE more_settings SET prompt_forbidden_patterns = '$forbidden_patterns'";
    $mysqli->query($sql);
}
if (isset($_POST['update_sensitive_words'])) {
    $sensitive_words = $mysqli->real_escape_string($_POST['output_sensitive_words']);
    $sql = "UPDATE more_settings SET output_sensitive_words = '$sensitive_words'";
    $mysqli->query($sql);
}

// Stats filter
$filter_since = isset($_GET['since']) ? $_GET['since'] : date('Y-m-d', strtotime('-30 days'));
$filter_user = isset($_GET['filter_user']) ? trim($_GET['filter_user']) : '';
?>

<?php
$sql = "SELECT * FROM more_settings";
$res = $mysqli->query($sql);
$row = $res->fetch_assoc();

$start_date = date("Y-m-d", strtotime($row['start_time']));
$end_date = date("Y-m-d", strtotime($row['end_time']));
$ai_module = $row['ai_model'];
$prompt_max_token = isset($row['prompt_max_token']) ? intval($row['prompt_max_token']) : 0;
$prompt_total_token_quota = isset($row['prompt_total_token_quota']) ? intval($row['prompt_total_token_quota']) : 0;
$prompt_forbidden_patterns = isset($row['prompt_forbidden_patterns']) ? $row['prompt_forbidden_patterns'] : '';
$output_sensitive_words = isset($row['output_sensitive_words']) ? $row['output_sensitive_words'] : '';

$total_usage = get_total_token_usage($filter_since . ' 00:00:00');
$usage_by_user = get_token_usage_by_user($filter_since . ' 00:00:00');
$usage_by_date = get_token_usage_by_date($filter_since . ' 00:00:00');

if ($filter_user !== '') {
    $total_usage = get_total_token_usage($filter_since . ' 00:00:00', $filter_user);
}
?>
<style>
    .form-group-warp {
        margin: 20px;
        padding: 20px;
        background-color: rgb(223, 223, 223);
    }

    .am-form-group {
        display: flex !important;
        flex-direction: row;
        align-items: center;
        justify-content: center;
        gap: 10px;

        label {
            font-size: 16px;
            line-height: 16px;
            margin: 0;
        }
    }

    .stats-panel {
        margin: 20px;
        padding: 20px;
        background-color: #f9f9f9;
        border: 1px solid #ddd;
    }

    .stats-panel h3 {
        margin-top: 0;
    }

    .stats-summary {
        display: flex;
        gap: 30px;
        margin-bottom: 20px;
    }

    .stats-card {
        flex: 1;
        padding: 15px;
        background: #fff;
        border: 1px solid #e0e0e0;
        text-align: center;
    }

    .stats-card .number {
        font-size: 28px;
        font-weight: bold;
        color: #337ab7;
    }

    .stats-card .label {
        color: #666;
        margin-top: 5px;
    }

    .stats-card.warning .number {
        color: #f0ad4e;
    }

    .stats-card.danger .number {
        color: #d9534f;
    }

    .stats-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    .stats-table th, .stats-table td {
        border: 1px solid #ddd;
        padding: 8px 12px;
        text-align: left;
    }

    .stats-table th {
        background-color: #f0f0f0;
    }

    .stats-table tbody tr:hover {
        background-color: #f5f5f5;
    }
</style>

<div class="form-group-warp">
    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 20px;margin: 0;">
        <div class="am-form-group">
            <label for="start_date">开始日期:</label>
            <input type="date" style="width: 150px;" name="start_date" value="<?php echo $start_date; ?>">
        </div>
        <div class="am-form-group">
            <label for="end_date">结束日期:</label>
            <input type="date" style="width: 150px;" name="end_date" value="<?php echo $end_date; ?>">
        </div>
        <button type="submit" name="update_daily_details" class="am-btn am-btn-primary">更新</button>
    </form>
</div>
<div class="form-group-warp">
    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 20px;margin: 0;">
        <div class="am-form-group">
            <label for="start_date">是否开放AI模块:</label>
            <input type="checkbox" name="ai_module" style="width: 16px; height: 16px;" <?php echo $ai_module ? 'checked' : ''; ?>>
        </div>
        <button type="submit" name="update_ai_module" class="am-btn am-btn-primary">更新</button>
    </form>
</div>
<div class="form-group-warp">
    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 20px;margin: 0;">
        <div class="am-form-group">
            <label for="prompt_max_token">全局 Prompt 单次最大 Token 限制:</label>
            <input type="number" style="width: 150px;" name="prompt_max_token" value="<?php echo $prompt_max_token; ?>" min="0">
            <small>(0 = 不限制)</small>
        </div>
        <button type="submit" name="update_prompt_max_token" class="am-btn am-btn-primary">更新</button>
    </form>
</div>
<div class="form-group-warp">
    <form class="am-form am-form-inline" action='more_settings.php' method="POST" style="display: flex; gap: 20px;margin: 0;">
        <div class="am-form-group">
            <label for="prompt_total_token_quota">全局 Token 总用量上限:</label>
            <input type="number" style="width: 200px;" name="prompt_total_token_quota" value="<?php echo $prompt_total_token_quota; ?>" min="0">
            <small>(0 = 不限制，达到上限后普通用户无法提交)</small>
        </div>
        <button type="submit" name="update_total_token_quota" class="am-btn am-btn-primary">更新</button>
    </form>
</div>

<div class="form-group-warp">
    <form class="am-form" action='more_settings.php' method="POST" style="margin: 0;">
        <div class="am-form-group" style="display:block;text-align:left;">
            <label for="prompt_forbidden_patterns" style="font-size:16px;font-weight:bold;">提示词禁用模式（Prompt Forbidden Patterns）</label>
            <textarea class="form-control" name="prompt_forbidden_patterns" rows="6"
                placeholder="每行一个正则表达式，以 # 开头的行为注释。&#10;匹配到的 Prompt 将被拒绝提交。&#10;&#10;例：&#10;# 屏蔽 QQ 号&#10;\d{5,11}&#10;# 屏蔽手机号&#10;1[3-9]\d{9}"
                style="width:100%;font-family:monospace;font-size:13px;"
            ><?php echo htmlentities($prompt_forbidden_patterns); ?></textarea>
            <small style="color:#666;">
                每行一个正则（自动添加 <code>iu</code> 修饰符）。以 <code>#</code> 开头的行为注释。留空表示不启用自定义规则。<br/>
                内置规则已覆盖：URL、代码模式、过短内容、重复字符。
            </small>
        </div>
        <button type="submit" name="update_forbidden_patterns" class="am-btn am-btn-primary">更新禁用模式</button>
    </form>
</div>

<div class="form-group-warp">
    <form class="am-form" action='more_settings.php' method="POST" style="margin: 0;">
        <div class="am-form-group" style="display:block;text-align:left;">
            <label for="output_sensitive_words" style="font-size:16px;font-weight:bold;">AI 输出敏感词（Output Sensitive Words）</label>
            <textarea class="form-control" name="output_sensitive_words" rows="6"
                placeholder="每行一个敏感词（不区分大小写），以 # 开头的行为注释。&#10;AI 生成的代码如果包含任何词，将被拒绝。&#10;&#10;例：&#10;password&#10;secret_key&#10;token"
                style="width:100%;font-family:monospace;font-size:13px;"
            ><?php echo htmlentities($output_sensitive_words); ?></textarea>
            <small style="color:#666;">
                每行一个词（大小写不敏感匹配）。以 <code>#</code> 开头的行为注释。留空表示不启用自定义敏感词。<br/>
                内置规则已覆盖：<code>os.system</code>、<code>subprocess</code>、<code>eval/exec</code>、网络库、文件删除等危险操作。
            </small>
        </div>
        <button type="submit" name="update_sensitive_words" class="am-btn am-btn-primary">更新敏感词</button>
    </form>
</div>

<!-- Token Usage Statistics -->
<div class="stats-panel">
    <h3>Token 用量统计</h3>

    <form method="GET" action="more_settings.php" style="margin-bottom: 20px;">
        <label>起始日期:</label>
        <input type="date" name="since" value="<?php echo htmlentities($filter_since); ?>">
        <label style="margin-left: 15px;">筛选用户:</label>
        <input type="text" name="filter_user" value="<?php echo htmlentities($filter_user); ?>" placeholder="留空=所有用户">
        <button type="submit" class="am-btn am-btn-primary" style="margin-left: 10px;">查询</button>
        <a href="more_settings.php" class="am-btn am-btn-default" style="margin-left: 5px;">重置</a>
    </form>

    <div class="stats-summary">
        <div class="stats-card <?php echo ($prompt_total_token_quota > 0 && $total_usage >= $prompt_total_token_quota) ? 'danger' : (($prompt_total_token_quota > 0 && $total_usage >= $prompt_total_token_quota * 0.8) ? 'warning' : ''); ?>">
            <div class="number"><?php echo number_format($total_usage); ?></div>
            <div class="label">已用 Token 总数（筛选范围内）</div>
        </div>
        <div class="stats-card">
            <div class="number"><?php echo $prompt_total_token_quota > 0 ? number_format($prompt_total_token_quota) : '∞'; ?></div>
            <div class="label">总配额</div>
        </div>
        <div class="stats-card">
            <div class="number"><?php echo $prompt_total_token_quota > 0 ? round($total_usage / max(1, $prompt_total_token_quota) * 100, 1) . '%' : '—'; ?></div>
            <div class="label">使用比例</div>
        </div>
    </div>

    <h4>按日期统计</h4>
    <table class="stats-table">
        <thead>
            <tr>
                <th>日期</th>
                <th>Token 用量</th>
                <th>提交次数</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($usage_by_date)): ?>
                <tr><td colspan="3" style="text-align:center; color:#999;">暂无数据</td></tr>
            <?php else: foreach ($usage_by_date as $row): ?>
                <tr>
                    <td><?php echo htmlentities($row['date']); ?></td>
                    <td><?php echo number_format(intval($row['total_tokens'])); ?></td>
                    <td><?php echo intval($row['submit_count']); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h4 style="margin-top: 20px;">按用户统计</h4>
    <table class="stats-table">
        <thead>
            <tr>
                <th>用户</th>
                <th>Token 用量</th>
                <th>提交次数</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($usage_by_user)): ?>
                <tr><td colspan="3" style="text-align:center; color:#999;">暂无数据</td></tr>
            <?php else: foreach ($usage_by_user as $row): ?>
                <tr>
                    <td><?php echo htmlentities($row['user_id']); ?></td>
                    <td><?php echo number_format(intval($row['total_tokens'])); ?></td>
                    <td><?php echo intval($row['submit_count']); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php
require_once("admin-footer.php")
?>
