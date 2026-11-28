<?php
// Sidebar Navigation
$currentController = isset($_GET['controller']) ? $_GET['controller'] : '';
$currentAction = isset($_GET['action']) ? $_GET['action'] : '';
$learningPathUrl = '?controller=course&action=list';
$learningPathLabel = 'Chọn khóa học';
if (Auth::isLoggedIn()) {
    $sidebarUserId = (int)(Auth::getUser()['id'] ?? 0);
    if ($sidebarUserId > 0) {
        $sidebarDb = $GLOBALS['db'] ?? null;
        if (!($sidebarDb instanceof Database)) {
            $sidebarDb = new Database();
            $sidebarDb->connect();
        }
        $sidebarDb->execute("SELECT course_id FROM course_enrollments WHERE user_id='{$sidebarUserId}' AND status IN ('active','completed') ORDER BY enrolled_at DESC LIMIT 1");
        $sidebarEnrollment = $sidebarDb->getData();
        if (!empty($sidebarEnrollment['course_id'])) {
            $learningPathUrl = '?controller=lesson&action=index&course_id=' . (int)$sidebarEnrollment['course_id'];
            $learningPathLabel = 'Tiếp tục học';
        }
    }
}

$menuItems = [
    ['icon' => '🏠', 'label' => 'Home', 'controller' => 'course', 'action' => ''],
    ['icon' => '📚', 'label' => 'Courses', 'controller' => 'course', 'action' => 'list'],
    ['icon' => '🗺️', 'label' => $learningPathLabel, 'controller' => 'course', 'action' => 'list', 'url' => $learningPathUrl],
    ['icon' => '📈', 'label' => 'Progress', 'controller' => 'progress', 'action' => ''],
    ['icon' => '🤖', 'label' => 'English Tutor', 'controller' => 'chat', 'action' => ''],
];

if (Auth::isAdmin()) {
    $menuItems[] = ['icon' => '🛠️', 'label' => 'Admin', 'controller' => 'admin', 'action' => 'index'];
}
if (Auth::isTeacher()) {
    $menuItems[] = ['icon' => '👩‍🏫', 'label' => 'Giáo viên', 'controller' => 'teacher', 'action' => 'index'];
    $menuItems[] = ['icon' => '💬', 'label' => 'Hỗ trợ học viên', 'controller' => 'teacher', 'action' => 'support'];
}

$userMenuItems = [
    ['icon' => '👤', 'label' => 'Profile', 'controller' => 'profile', 'action' => ''],
    ['icon' => '⚙️', 'label' => 'Setting', 'controller' => 'setting', 'action' => ''],
];
?>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">
            <span class="logo-text">E</span>
        </div>
        <span class="sidebar-title">English AI</span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <ul class="nav-menu">
                <?php foreach ($menuItems as $item): 
                    $isActive = ($item['controller'] === $currentController && (string)$item['action'] === (string)$currentAction) ? 'active' : '';
                    $url = $item['url'] ?? ('?controller=' . $item['controller']);
                    if (!isset($item['url']) && $item['action']) $url .= '&action=' . $item['action'];
                    if (!isset($item['url']) && isset($item['course_id'])) $url .= '&course_id=' . $item['course_id'];
                ?>
                    <li class="nav-item <?php echo $isActive; ?>">
                        <a href="<?php echo $url; ?>" class="nav-link">
                            <span class="nav-icon"><?php echo $item['icon']; ?></span>
                            <span class="nav-label"><?php echo $item['label']; ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="nav-section nav-footer-section">
            <ul class="nav-menu">
                <?php foreach ($userMenuItems as $item): 
                    $isActive = ($item['controller'] === $currentController && (string)$item['action'] === (string)$currentAction) ? 'active' : '';
                    $url = '?controller=' . $item['controller'];
                    if ($item['action']) {
                        $url .= '&action=' . $item['action'];
                    }
                ?>
                    <li class="nav-item <?php echo $isActive; ?>">
                        <a href="<?php echo $url; ?>" class="nav-link">
                            <span class="nav-icon"><?php echo $item['icon']; ?></span>
                            <span class="nav-label"><?php echo $item['label']; ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                
                <?php if (Auth::isLoggedIn()): ?>
                    <li class="nav-item">
                        <a href="?controller=auth&action=logout" class="nav-link logout-link">
                            <span class="nav-icon">🚪</span>
                            <span class="nav-label">Log Out</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</aside>
