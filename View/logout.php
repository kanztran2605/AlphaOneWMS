<?php
// Đăng xuất được xử lý duy nhất qua index.php?page=logout bằng POST + CSRF.
http_response_code(403);
exit;
