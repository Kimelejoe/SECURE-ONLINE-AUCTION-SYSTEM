<?php
include 'db_connector.php';
include 'audit_helper.php';
session_start();

// Hakikisha user ameingia kwanza na ni Admin pekee anaweza kuona reports
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?return_to=" . urlencode('audit_report.php'));
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get filter parameters
$filterUser = $_GET['user_id'] ?? '';
$filterDateFrom = $_GET['date_from'] ?? '';
$filterDateTo = $_GET['date_to'] ?? '';
$reportType = $_GET['report_type'] ?? 'statement'; // statement, narrative, table
$exportPdf = $_GET['export_pdf'] ?? '';

// Build query with filters
$sql = "SELECT audit_logs.*, users.name, users.email, users.role FROM audit_logs 
        LEFT JOIN users ON audit_logs.user_id = users.id 
        WHERE 1=1";

if (!empty($filterUser)) {
    $filterUser = intval($filterUser);
    $sql .= " AND audit_logs.user_id = '$filterUser'";
}

if (!empty($filterDateFrom)) {
    $filterDateFrom = mysqli_real_escape_string($conn, $filterDateFrom);
    $sql .= " AND DATE(audit_logs.timestamp) >= '$filterDateFrom'";
}

if (!empty($filterDateTo)) {
    $filterDateTo = mysqli_real_escape_string($conn, $filterDateTo);
    $sql .= " AND DATE(audit_logs.timestamp) <= '$filterDateTo'";
}

$sql .= " ORDER BY audit_logs.timestamp ASC";
$result = mysqli_query($conn, $sql);
$hasLogs = $result && mysqli_num_rows($result) > 0;

// Get unique users for filter dropdown
$usersResult = mysqli_query($conn, "SELECT id, name, email FROM users ORDER BY name");

// Process data
$reportData = [];
$userData = [];
if ($hasLogs) {
    while($row = mysqli_fetch_assoc($result)) {
        $reportData[] = $row;
        if (empty($userData)) {
            $userData = [
                'id' => $row['user_id'],
                'name' => $row['name'] ?? 'System',
                'email' => $row['email'] ?? 'N/A',
                'role' => $row['role'] ?? 'N/A'
            ];
        }
    }
}

// Function to generate narrative text
function generateNarrative($logs) {
    $narrative = "";
    $dateGroups = [];
    
    foreach ($logs as $log) {
        $date = date('Y-m-d', strtotime($log['timestamp']));
        if (!isset($dateGroups[$date])) {
            $dateGroups[$date] = [];
        }
        $dateGroups[$date][] = $log;
    }
    
    foreach ($dateGroups as $date => $dayLogs) {
        $narrative .= "\n📅 " . date('l, F d, Y', strtotime($date)) . "\n";
        $narrative .= str_repeat("-", 50) . "\n";
        
        foreach ($dayLogs as $idx => $log) {
            $time = date('H:i:s', strtotime($log['timestamp']));
            $action = $log['action'];
            $details = !empty($log['details']) ? json_decode($log['details'], true) : [];
            
            // Create descriptive text
            $description = "";
            if (isset($details['event_type'])) {
                $description = "Event: " . htmlspecialchars($details['event_type']);
            } elseif (isset($details['process_type'])) {
                $description = "Process: " . htmlspecialchars($details['process_type']);
            } elseif (isset($details['transaction_id'])) {
                $description = "Transaction #" . $details['transaction_id'] . " - " . htmlspecialchars($details['status'] ?? 'N/A');
            } else {
                $description = "Action: " . $action;
            }
            
            $narrative .= sprintf("[%s] %-20s → %s\n", $time, $action, $description);
        }
    }
    
    return $narrative;
}

// Function to generate statement
function generateStatement($userData, $logs) {
    $statement = "AUDIT ACTIVITY STATEMENT\n";
    $statement .= "=" . str_repeat("=", 68) . "\n\n";
    
    if (!empty($userData)) {
        $statement .= "SUBJECT: " . $userData['name'] . "\n";
        $statement .= "EMAIL: " . $userData['email'] . "\n";
        $statement .= "ROLE: " . $userData['role'] . "\n";
        $statement .= "RECORD DATE: " . date('Y-m-d H:i:s') . "\n";
    }
    
    $statement .= "\n" . str_repeat("-", 70) . "\n";
    $statement .= "COMPLETE ACTIVITY LOG\n";
    $statement .= str_repeat("-", 70) . "\n\n";
    
    $totalActions = count($logs);
    $actionCounts = [];
    
    foreach ($logs as $log) {
        $action = $log['action'];
        $actionCounts[$action] = ($actionCounts[$action] ?? 0) + 1;
    }
    
    $statement .= "SUMMARY:\n";
    $statement .= "Total Actions: " . $totalActions . "\n";
    $statement .= "Period: " . (count($logs) > 0 ? date('Y-m-d', strtotime($logs[0]['timestamp'])) . " to " . date('Y-m-d', strtotime($logs[count($logs)-1]['timestamp'])) : "N/A") . "\n\n";
    
    $statement .= "Action Breakdown:\n";
    foreach ($actionCounts as $action => $count) {
        $statement .= "  • " . str_pad($action, 20) . ": " . $count . "\n";
    }
    
    $statement .= "\n" . str_repeat("-", 70) . "\n";
    $statement .= "DETAILED ACTIVITY\n";
    $statement .= str_repeat("-", 70) . "\n\n";
    
    foreach ($logs as $idx => $log) {
        $entryNum = $idx + 1;
        $statement .= "Entry " . $entryNum . ":\n";
        $statement .= "  Time: " . $log['timestamp'] . "\n";
        $statement .= "  Action: " . $log['action'] . "\n";
        
        $details = !empty($log['details']) ? json_decode($log['details'], true) : [];
        if (!empty($details)) {
            $statement .= "  Details:\n";
            foreach ($details as $key => $value) {
                if (is_array($value)) {
                    $statement .= "    - " . $key . ": " . json_encode($value) . "\n";
                } else {
                    $statement .= "    - " . $key . ": " . $value . "\n";
                }
            }
        }
        $statement .= "\n";
    }
    
    $statement .= "\n" . str_repeat("=", 70) . "\n";
    $statement .= "Report Generated: " . date('Y-m-d H:i:s') . "\n";
    $statement .= "Generated By: Admin Panel\n";
    
    return $statement;
}

// Handle PDF export
if ($exportPdf && $hasLogs) {
    $reportContent = '';
    
    if ($reportType === 'statement') {
        $reportContent = generateStatement($userData, $reportData);
    } else {
        $reportContent = generateNarrative($reportData);
    }
    
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="audit_report_' . date('Ymd_His') . '.txt"');
    echo $reportContent;
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Audit Reports - User Activity Statement</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      background: #e9eef7;
      margin: 0;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      padding: 30px 20px 40px;
      font-family: Arial, sans-serif;
    }
    .report-container {
      background: #f5f5f5;
      padding: 24px;
      border-radius: 16px;
      max-width: 1200px;
      width: 100%;
      box-shadow: 0 18px 40px rgba(51, 66, 86, 0.12);
      margin: 0 auto;
    }
    .report-header {
      background: white;
      padding: 24px;
      margin-bottom: 20px;
      border-radius: 16px;
      border-left: 5px solid #007bff;
    }
    .filter-section {
      background: white;
      padding: 22px;
      margin-bottom: 20px;
      border-radius: 16px;
      border-left: 4px solid #28a745;
    }
    .filter-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 10px;
      margin-bottom: 10px;
    }
    .filter-input {
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 14px;
    }
    .filter-btn, .clear-btn, .export-btn {
      padding: 12px 18px;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      font-weight: 700;
      transition: transform 0.18s ease, box-shadow 0.18s ease;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .filter-btn {
      background: #28a745;
      color: white;
      box-shadow: 0 12px 22px rgba(40,167,69,0.16);
    }
    .filter-btn:hover {
      background: #218838;
      transform: translateY(-1px);
    }
    .clear-btn {
      background: #6c757d;
      color: white;
      box-shadow: 0 12px 22px rgba(108,117,125,0.14);
    }
    .clear-btn:hover {
      background: #5a6268;
      transform: translateY(-1px);
    }
    .export-btn {
      background: #dc3545;
      color: white;
      box-shadow: 0 12px 22px rgba(220,53,69,0.16);
    }
    .export-btn:hover {
      background: #c82333;
      transform: translateY(-1px);
    }
    .tab-container {
      margin-bottom: 20px;
    }
    .tabs {
      display: flex;
      gap: 10px;
      background: white;
      padding: 10px;
      border-radius: 8px;
      border-bottom: 2px solid #ddd;
    }
    .tab-btn {
      background: #f0f0f0;
      border: none;
      padding: 10px 15px;
      cursor: pointer;
      border-radius: 4px;
      font-weight: 500;
    }
    .tab-btn.active {
      background: #007bff;
      color: white;
    }
    .tab-content {
      display: none;
      background: white;
      padding: 20px;
      border-radius: 8px;
      margin-top: 10px;
    }
    .tab-content.active {
      display: block;
    }
    .statement-box {
      background: #f9f9f9;
      padding: 20px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-family: 'Courier New', monospace;
      font-size: 13px;
      line-height: 1.6;
      white-space: pre-wrap;
      word-wrap: break-word;
      max-height: 600px;
      overflow-y: auto;
      margin-bottom: 20px;
    }
    .narrative-box {
      background: #f9f9f9;
      padding: 20px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-family: 'Courier New', monospace;
      font-size: 13px;
      line-height: 1.8;
      white-space: pre-wrap;
      word-wrap: break-word;
      max-height: 600px;
      overflow-y: auto;
      margin-bottom: 20px;
    }
    .report-table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    .report-table thead {
      background: #2c3e50;
      color: white;
    }
    .no-data {
      text-align: center;
      padding: 40px;
      color: #666;
      background: white;
      border-radius: 16px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    }
    .report-table th, .report-table td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    .report-table tbody tr:hover {
      background: #f9f9f9;
    }
    .report-table tbody tr:nth-child(even) {
      background: #fafafa;
    }
    .no-data {
      text-align: center;
      padding: 40px;
      color: #666;
    }
    .user-info {
      background: #e7f3ff;
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      border-left: 4px solid #007bff;
    }
    .user-info-row {
      display: flex;
      justify-content: space-between;
      margin: 5px 0;
    }
    .action-summary {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 10px;
      margin-bottom: 20px;
    }
    .summary-card {
      background: white;
      padding: 15px;
      border-radius: 8px;
      text-align: center;
      border-top: 3px solid #007bff;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .summary-number {
      font-size: 24px;
      font-weight: bold;
      color: #007bff;
    }
    .summary-label {
      font-size: 12px;
      color: #666;
      margin-top: 5px;
    }
    @media print {
      .filter-section, .tabs, .filter-btn, .export-btn, body > *:not(.report-container) {
        display: none;
      }
      .statement-box, .narrative-box {
        max-height: none;
        overflow: visible;
      }
    }
  </style>
</head>
<body>
  <div class="container report-container">
    <div class="report-header">
      <h2>📋 User Activity Report & Statement</h2>
      <p>Generate complete audit statements showing user activity journey</p>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
      <h3>🔍 Generate Report</h3>
      <form method="GET" action="">
        <div class="filter-row">
          <select name="user_id" class="filter-input" required>
            <option value="">-- Select User --</option>
            <?php while($user = mysqli_fetch_assoc($usersResult)): ?>
              <option value="<?php echo $user['id']; ?>" 
                <?php echo $filterUser == $user['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
              </option>
            <?php endwhile; ?>
          </select>
          
          <input type="date" name="date_from" class="filter-input" 
            placeholder="From Date" value="<?php echo htmlspecialchars($filterDateFrom); ?>">
          
          <input type="date" name="date_to" class="filter-input" 
            placeholder="To Date" value="<?php echo htmlspecialchars($filterDateTo); ?>">
          
          <select name="report_type" class="filter-input">
            <option value="statement" <?php echo $reportType == 'statement' ? 'selected' : ''; ?>>Statement Format</option>
            <option value="narrative" <?php echo $reportType == 'narrative' ? 'selected' : ''; ?>>Narrative Format</option>
            <option value="table" <?php echo $reportType == 'table' ? 'selected' : ''; ?>>Table Format</option>
          </select>

          <button type="submit" class="filter-btn">Generate Report</button>
          <a href="audit_report.php" class="filter-btn clear-btn">Clear</a>
        </div>
      </form>
    </div>

    <!-- Report Display Section -->
    <?php if ($hasLogs && !empty($filterUser)): ?>
      <!-- User Info -->
      <div class="user-info">
        <div class="user-info-row">
          <strong>User:</strong> <span><?php echo htmlspecialchars($userData['name']); ?></span>
        </div>
        <div class="user-info-row">
          <strong>Email:</strong> <span><?php echo htmlspecialchars($userData['email']); ?></span>
        </div>
        <div class="user-info-row">
          <strong>Role:</strong> <span><?php echo htmlspecialchars($userData['role']); ?></span>
        </div>
        <div class="user-info-row">
          <strong>Total Actions:</strong> <span><?php echo count($reportData); ?></span>
        </div>
        <div class="user-info-row">
          <strong>Period:</strong> 
          <span>
            <?php 
              if (count($reportData) > 0) {
                echo date('Y-m-d', strtotime($reportData[0]['timestamp'])) . ' to ' . 
                     date('Y-m-d', strtotime($reportData[count($reportData)-1]['timestamp']));
              }
            ?>
          </span>
        </div>
      </div>

      <!-- Action Summary -->
      <div class="action-summary">
        <?php 
          $actionCounts = [];
          foreach ($reportData as $log) {
            $action = $log['action'];
            $actionCounts[$action] = ($actionCounts[$action] ?? 0) + 1;
          }
          foreach ($actionCounts as $action => $count):
        ?>
          <div class="summary-card">
            <div class="summary-number"><?php echo $count; ?></div>
            <div class="summary-label"><?php echo htmlspecialchars($action); ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Tab Container for Different Views -->
      <div class="tab-container">
        <div class="tabs">
          <button class="tab-btn <?php echo $reportType == 'statement' ? 'active' : ''; ?>" 
            onclick="switchTab('statement')">📄 Statement Format</button>
          <button class="tab-btn <?php echo $reportType == 'narrative' ? 'active' : ''; ?>" 
            onclick="switchTab('narrative')">📖 Narrative Format</button>
          <button class="tab-btn <?php echo $reportType == 'table' ? 'active' : ''; ?>" 
            onclick="switchTab('table')">📊 Table Format</button>
          <button class="tab-btn export-btn" onclick="exportPdf()">⬇️ Download as File</button>
        </div>

        <!-- Statement View -->
        <div id="statement" class="tab-content <?php echo $reportType == 'statement' ? 'active' : ''; ?>">
          <h3>Complete Activity Statement</h3>
          <div class="statement-box"><?php echo htmlspecialchars(generateStatement($userData, $reportData)); ?></div>
        </div>

        <!-- Narrative View -->
        <div id="narrative" class="tab-content <?php echo $reportType == 'narrative' ? 'active' : ''; ?>">
          <h3>Activity Narrative</h3>
          <div class="narrative-box"><?php echo htmlspecialchars(generateNarrative($reportData)); ?></div>
        </div>

        <!-- Table View -->
        <div id="table" class="tab-content <?php echo $reportType == 'table' ? 'active' : ''; ?>">
          <h3>Detailed Activity Log</h3>
          <table class="report-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Timestamp</th>
                <th>Action</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php $idx = 1; foreach ($reportData as $log): ?>
                <tr>
                  <td><?php echo $idx++; ?></td>
                  <td><?php echo htmlspecialchars($log['timestamp']); ?></td>
                  <td><strong><?php echo htmlspecialchars($log['action']); ?></strong></td>
                  <td>
                    <?php 
                      $details = !empty($log['details']) ? json_decode($log['details'], true) : [];
                      if (!empty($details)) {
                        echo '<small>' . htmlspecialchars(json_encode($details, JSON_PRETTY_PRINT)) . '</small>';
                      } else {
                        echo '<em>No details</em>';
                      }
                    ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Print Section -->
      <div style="text-align: center; margin-top: 20px;">
        <button class="filter-btn" onclick="window.print()">🖨️ Print Report</button>
      </div>

    <?php elseif (!empty($filterUser)): ?>
      <div class="no-data">
        📭 No audit records found for this user in the selected date range.
      </div>
    <?php else: ?>
      <div class="no-data">
        👉 Select a user above to generate their activity report.
      </div>
    <?php endif; ?>
  </div>

  <script>
    function switchTab(tabName) {
      // Hide all tabs
      document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
      });
      document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
      });

      // Show selected tab
      document.getElementById(tabName).classList.add('active');
      event.target.classList.add('active');

      // Update URL
      const userId = new URLSearchParams(window.location.search).get('user_id') || '';
      const dateFrom = new URLSearchParams(window.location.search).get('date_from') || '';
      const dateTo = new URLSearchParams(window.location.search).get('date_to') || '';
      
      let url = 'audit_report.php?report_type=' + tabName;
      if (userId) url += '&user_id=' + userId;
      if (dateFrom) url += '&date_from=' + dateFrom;
      if (dateTo) url += '&date_to=' + dateTo;
      
      window.history.pushState({}, '', url);
    }

    function exportPdf() {
      const userId = new URLSearchParams(window.location.search).get('user_id') || '';
      const dateFrom = new URLSearchParams(window.location.search).get('date_from') || '';
      const dateTo = new URLSearchParams(window.location.search).get('date_to') || '';
      const reportType = new URLSearchParams(window.location.search).get('report_type') || 'statement';
      
      let url = 'audit_report.php?export_pdf=1&report_type=' + reportType;
      if (userId) url += '&user_id=' + userId;
      if (dateFrom) url += '&date_from=' + dateFrom;
      if (dateTo) url += '&date_to=' + dateTo;
      
      window.location.href = url;
    }
  </script>
</body>
</html>