<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/action_messages.php') !== false) {
    http_response_code(404);
    exit;
}
if (!empty($failureMsg)) {
    echo '<div class="alert alert-danger d-flex align-items-center" role="alert">'
       . '<i class="bi bi-exclamation-triangle-fill me-2"></i><div>' . $failureMsg . '</div></div>';
}
if (!empty($successMsg)) {
    echo '<div class="alert alert-success d-flex align-items-center" role="alert">'
       . '<i class="bi bi-check-circle-fill me-2"></i><div>' . $successMsg . '</div></div>';
}
