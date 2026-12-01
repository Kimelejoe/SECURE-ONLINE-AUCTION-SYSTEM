<?php
if (!function_exists('audit_log')) {
    function audit_log($conn, $userId, $action, $details = null) {
        if (!$conn || trim($action) === '') {
            return false;
        }

        $userId = intval($userId);
        $action = trim($action);
        if ($action === '') {
            return false;
        }
        if (strlen($action) > 255) {
            $action = substr($action, 0, 255);
        }
        $action = mysqli_real_escape_string($conn, $action);
        
        $details_json = '';
        if ($details !== null) {
            $details_json = mysqli_real_escape_string($conn, json_encode($details));
        }

        // Check if details column exists before using it
        $columnExistsResult = mysqli_query($conn, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                                                   WHERE TABLE_NAME='audit_logs' 
                                                   AND COLUMN_NAME='details' 
                                                   AND TABLE_SCHEMA=DATABASE()");
        
        if ($columnExistsResult && mysqli_num_rows($columnExistsResult) > 0 && !empty($details_json)) {
            // Column exists and we have details - use extended query
            return mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, details) VALUES ('$userId', '$action', '$details_json')");
        } else {
            // Fallback to basic insert without details column
            return mysqli_query($conn, "INSERT INTO audit_logs (user_id, action) VALUES ('$userId', '$action')");
        }
    }
}


if (!function_exists('audit_process_start')) {
    function audit_process_start($conn, $userId, $processType, $relatedId = null, $metadata = null) {
        if (!$conn) return null;
        
        $userId = intval($userId);
        $processType = mysqli_real_escape_string($conn, $processType);
        $relatedId = $relatedId ? intval($relatedId) : null;
        
        $details = [
            'process_type' => $processType,
            'related_id' => $relatedId,
            'started_at' => date('Y-m-d H:i:s'),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 255),
            'metadata' => $metadata
        ];
        
        $details_json = mysqli_real_escape_string($conn, json_encode($details));
        
        // Check if details column exists
        $columnExistsResult = mysqli_query($conn, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                                                   WHERE TABLE_NAME='audit_logs' 
                                                   AND COLUMN_NAME='details' 
                                                   AND TABLE_SCHEMA=DATABASE()");
        
        if ($columnExistsResult && mysqli_num_rows($columnExistsResult) > 0) {
            $result = mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, details) 
                                          VALUES ('$userId', 'PROCESS_START', '$details_json')");
        } else {
            $result = mysqli_query($conn, "INSERT INTO audit_logs (user_id, action) 
                                          VALUES ('$userId', 'PROCESS_START')");
        }
        
        return $result ? mysqli_insert_id($conn) : null;
    }
}


if (!function_exists('audit_process_event')) {
    function audit_process_event($conn, $userId, $eventType, $status, $eventData = null) {
        if (!$conn) return false;
        
        $userId = intval($userId);
        $eventType = mysqli_real_escape_string($conn, $eventType);
        $status = mysqli_real_escape_string($conn, $status);
        
        $details = [
            'event_type' => $eventType,
            'status' => $status,
            'occurred_at' => date('Y-m-d H:i:s'),
            'event_data' => $eventData
        ];
        
        $details_json = mysqli_real_escape_string($conn, json_encode($details));
        
        // Check if details column exists
        $columnExistsResult = mysqli_query($conn, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                                                   WHERE TABLE_NAME='audit_logs' 
                                                   AND COLUMN_NAME='details' 
                                                   AND TABLE_SCHEMA=DATABASE()");
        
        if ($columnExistsResult && mysqli_num_rows($columnExistsResult) > 0) {
            return mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, details) 
                                       VALUES ('$userId', 'PROCESS_EVENT', '$details_json')");
        } else {
            return mysqli_query($conn, "INSERT INTO audit_logs (user_id, action) 
                                       VALUES ('$userId', 'PROCESS_EVENT')");
        }
    }
}


if (!function_exists('audit_transaction')) {
    function audit_transaction($conn, $userId, $transactionId, $status, $amount = null, $details = null) {
        if (!$conn) return false;
        
        $userId = intval($userId);
        $transactionId = intval($transactionId);
        $amount = $amount ? floatval($amount) : null;
        
        $txDetails = [
            'transaction_id' => $transactionId,
            'status' => $status,
            'amount' => $amount,
            'timestamp' => date('Y-m-d H:i:s'),
            'details' => $details
        ];
        
        $details_json = mysqli_real_escape_string($conn, json_encode($txDetails));
        
        // Check if details column exists
        $columnExistsResult = mysqli_query($conn, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                                                   WHERE TABLE_NAME='audit_logs' 
                                                   AND COLUMN_NAME='details' 
                                                   AND TABLE_SCHEMA=DATABASE()");
        
        if ($columnExistsResult && mysqli_num_rows($columnExistsResult) > 0) {
            return mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, details) 
                                       VALUES ('$userId', 'TRANSACTION', '$details_json')");
        } else {
            return mysqli_query($conn, "INSERT INTO audit_logs (user_id, action) 
                                       VALUES ('$userId', 'TRANSACTION')");
        }
    }
}

