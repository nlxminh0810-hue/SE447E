<?php require_once 'View/layout/header-dashboard.php'; ?>
<?php require_once 'View/layout/sidebar.php'; ?>

<div class="dashboard-layout">
    <div class="dashboard-container admin-page">
        <section class="admin-header">
            <div>
                <h1>Quản lý người dùng</h1>
                <p>Thêm, cập nhật trạng thái và theo dõi hoạt động người dùng.</p>
            </div>
            <div class="admin-header-actions">
                <a href="?controller=admin&action=index" class="btn btn-secondary">Dashboard</a>
                <a href="?controller=admin&action=create_user" class="btn btn-primary">+ Thêm người dùng</a>
            </div>
        </section>

        <?php if (($_GET['error'] ?? '') === 'protected_account'): ?>
            <div class="alert alert-error" role="alert">Không thể chỉnh sửa, khóa hoặc xóa tài khoản Admin đang đăng nhập; tài khoản có vai trò Admin cũng không thể bị xóa.</div>
        <?php endif; ?>

        <section class="admin-toolbar">
            <div class="admin-toolbar-title">
                <strong>Danh sách người dùng</strong>
                <span><?php echo count($users); ?> bản ghi</span>
            </div>
            <div class="admin-toolbar-actions">
                <input type="search" placeholder="Tìm theo tên hoặc email..." aria-label="Tìm kiếm người dùng" data-user-search>
                <select aria-label="Lọc vai trò" data-user-roles-filter>
                    <option value="">Tất cả vai trò</option>
                    <option value="admin">admin</option>
                    <option value="teacher">teacher</option>
                    <option value="student">student</option>
                </select>
                <select aria-label="Lọc trạng thái" data-user-status-filter>
                    <option value="">Tất cả trạng thái</option>
                    <option value="active">active</option>
                    <option value="inactive">inactive</option>
                    <option value="suspended">suspended</option>
                </select>
            </div>
        </section>

        <section class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Ngày tham price</th>
                        <th>Lần đăng nhập cuối</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr data-user-row data-name="<?php echo htmlspecialchars(strtolower($user['name']), ENT_QUOTES, 'UTF-8'); ?>" data-email="<?php echo htmlspecialchars(strtolower($user['email']), ENT_QUOTES, 'UTF-8'); ?>" data-roles="<?php echo htmlspecialchars(strtolower($user['roles']), ENT_QUOTES, 'UTF-8'); ?>" data-status="<?php echo htmlspecialchars(strtolower($user['status']), ENT_QUOTES, 'UTF-8'); ?>">
                            <?php $isCurrentUser = (int)$user['id'] === $currentUserId; ?>
                            <?php $isAdminAccount = strtolower($user['roles']) === 'admin'; ?>
                            <td>#<?php echo (int) $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="tag roles-<?php echo htmlspecialchars($user['roles']); ?>"><?php echo htmlspecialchars($user['roles']); ?></span></td>
                            <td><span class="tag status-<?php echo htmlspecialchars($user['status']); ?>"><?php echo htmlspecialchars($user['status']); ?></span></td>
                            <td><?php echo htmlspecialchars($user['joined_at']); ?></td>
                            <td><?php echo htmlspecialchars($user['last_login']); ?></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($isCurrentUser): ?>
                                        <span class="btn-link is-disabled" aria-disabled="true">Sửa</span>
                                        <span class="btn-link is-disabled" aria-disabled="true">Khóa</span>
                                        <span class="btn-link danger is-disabled" aria-disabled="true">Xóa</span>
                                    <?php else: ?>
                                        <a href="?controller=admin&action=edit_user&id=<?php echo (int)$user['id']; ?>" class="btn-link">Sửa</a>
                                        <?php if ($user['status'] === 'active'): ?>
                                            <a href="?controller=admin&action=toggle_user&id=<?php echo (int)$user['id']; ?>&op=lock" class="btn-link danger">Khóa</a>
                                        <?php else: ?>
                                            <a href="?controller=admin&action=toggle_user&id=<?php echo (int)$user['id']; ?>&op=unlock" class="btn-link">Mở khóa</a>
                                        <?php endif; ?>
                                        <?php if (!$isAdminAccount): ?>
                                            <a href="?controller=admin&action=delete_user&id=<?php echo (int)$user['id']; ?>" class="btn-link danger" onclick="return confirm('Xóa người dùng này?');">Xóa</a>
                                        <?php else: ?>
                                            <span class="btn-link danger is-disabled" aria-disabled="true">Xóa</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>
</div>

<?php require_once 'View/layout/footer-dashboard.php'; ?>
