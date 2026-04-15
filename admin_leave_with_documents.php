<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = '';

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_leave'])) {
        $leave_id = intval($_POST['leave_id']);
        
        $stmt = $connection->prepare("UPDATE leave_applications SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $leave_id);
        
        if ($stmt->execute()) {
            $message = "Leave application approved successfully!";
            $message_type = "success";
        } else {
            $message = "Error approving leave application.";
            $message_type = "error";
        }
        $stmt->close();
    }
    
    if (isset($_POST['reject_leave'])) {
        $leave_id = intval($_POST['leave_id']);
        
        $stmt = $connection->prepare("UPDATE leave_applications SET status = 'rejected', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $leave_id);
        
        if ($stmt->execute()) {
            $message = "Leave application rejected successfully!";
            $message_type = "success";
        } else {
            $message = "Error rejecting leave application.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Get all leave applications with user info and document paths
$leave_query = "SELECT la.*, u.full_name, u.username, u.position 
                FROM leave_applications la 
                JOIN users u ON la.user_id = u.id 
                ORDER BY la.applied_at DESC";
$leave_result = $connection->query($leave_query);
$leaves = [];
while ($row = $leave_result->fetch_assoc()) {
    $leaves[] = $row;
}

// Get statistics
$total_leaves = count($leaves);
$pending_count = count(array_filter($leaves, function($l) { return $l['status'] === 'pending'; }));
$approved_count = count(array_filter($leaves, function($l) { return $l['status'] === 'approved'; }));
$rejected_count = count(array_filter($leaves, function($l) { return $l['status'] === 'rejected'; }));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Applications with Documents - Admin Panel</title>
    <link rel="stylesheet" href="assets/styles/admin-styles.css">
    <style>
        .leave-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        
        .leave-card.approved {
            border-left-color: #28a745;
        }
        
        .leave-card.rejected {
            border-left-color: #dc3545;
        }
        
        .leave-card.pending {
            border-left-color: #ffc107;
        }
        
        .leave-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .leave-info {
            flex: 1;
        }
        
        .leave-actions {
            display: flex;
            gap: 10px;
        }
        
        .document-preview {
            margin: 15px 0;
            text-align: center;
        }
        
        .document-preview img, .document-preview iframe {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        
        .document-download {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 15px;
            background: #17a2b8;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .document-download:hover {
            background: #138496;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 90%;
            max-height: 90%;
            text-align: center;
        }
        
        .modal-content img {
            max-width: 100%;
            max-height: 80vh;
        }
        
        .close-modal {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 24px;
            cursor: pointer;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 Leave Applications with Documents</h1>
            <p>Admin can review, approve/reject leave applications and view uploaded documents</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_leaves; ?></div>
                <div class="stat-label">Total Applications</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_count; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $approved_count; ?></div>
                <div class="stat-label">Approved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $rejected_count; ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
        
        <div class="section">
            <h2>All Leave Applications</h2>
            <?php if (count($leaves) > 0): ?>
                <?php foreach ($leaves as $leave): ?>
                    <div class="leave-card <?php echo $leave['status']; ?>">
                        <div class="leave-header">
                            <div class="leave-info">
                                <h3><?php echo htmlspecialchars($leave['full_name']); ?> (<?php echo htmlspecialchars($leave['username']); ?>)</h3>
                                <p><strong>Position:</strong> <?php echo htmlspecialchars($leave['position']); ?></p>
                                <p><strong>Leave Type:</strong> <?php echo htmlspecialchars($leave['leave_type']); ?></p>
                                <p><strong>Dates:</strong> <?php echo $leave['start_date']; ?> to <?php echo $leave['end_date']; ?></p>
                                <p><strong>Applied:</strong> <?php echo date('M j, Y g:i A', strtotime($leave['applied_at'])); ?></p>
                                <p><strong>Status:</strong> 
                                    <span class="status-badge status-<?php echo $leave['status']; ?>">
                                        <?php echo ucfirst($leave['status']); ?>
                                        <?php if ($leave['approved_at']): ?>
                                            on <?php echo date('M j, Y', strtotime($leave['approved_at'])); ?>
                                        <?php endif; ?>
                                    </span>
                                </p>
                            </div>
                            <div class="leave-actions">
                                <?php if ($leave['status'] === 'pending'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to approve this leave?')">
                                        <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                        <button type="submit" name="approve_leave" class="btn approve-btn">Approve</button>
                                    </form>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to reject this leave?')">
                                        <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                        <button type="submit" name="reject_leave" class="btn reject-btn">Reject</button>
                                    </form>
                                <?php else: ?>
                                    <span>Processed</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div>
                            <p><strong>Reason:</strong></p>
                            <p><?php echo htmlspecialchars($leave['reason']); ?></p>
                            
                            <?php if (isset($leave['leave_document']) && $leave['leave_document']): ?>
                                <div class="document-preview">
                                    <p><strong>Leave Document:</strong></p>
                                    <?php 
                                    $document_path = $leave['leave_document'];
                                    $ext = strtolower(pathinfo($document_path, PATHINFO_EXTENSION));
                                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                        <img src="<?php echo htmlspecialchars($document_path); ?>" 
                                             alt="Leave Document" 
                                             onclick="openDocumentModal('<?php echo htmlspecialchars($document_path); ?>')"
                                             style="cursor: pointer; border: 1px solid #ddd; border-radius: 8px;">
                                    <?php elseif ($ext === 'pdf'): ?>
                                        <iframe src="<?php echo htmlspecialchars($document_path); ?>" 
                                                width="100%" height="300px"></iframe>
                                    <?php else: ?>
                                        <p>Document available for download</p>
                                    <?php endif; ?>
                                    
                                    <a href="<?php echo htmlspecialchars($document_path); ?>" 
                                       class="document-download" 
                                       target="_blank">Download Document</a>
                                </div>
                            <?php else: ?>
                                <p><em>No document uploaded</em></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No leave applications found.</p>
            <?php endif; ?>
        </div>
        
        <div class="nav-links">
            <a href="index.php">Back to Dashboard</a>
            <a href="admin_leave_approval.php">Standard Leave Approval</a>
            <a href="admin_punch_photo_verification.php">Punch Photo Verification</a>
            <a href="admin_avatar_management.php">Avatar Management</a>
        </div>
    </div>
    
    <!-- Document Modal -->
    <div id="documentModal" class="modal">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div class="modal-content">
            <img id="modalDocument" src="" alt="Enlarged Document">
        </div>
    </div>
    
    <script>
        // Function to open document in modal
        function openDocumentModal(src) {
            document.getElementById('modalDocument').src = src;
            document.getElementById('documentModal').style.display = 'flex';
        }
        
        // Function to close modal
        function closeModal() {
            document.getElementById('documentModal').style.display = 'none';
        }
        
        // Close modal when clicking outside the image
        document.getElementById('documentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>