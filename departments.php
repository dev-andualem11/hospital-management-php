<?php
require 'includes/app.php';

auth(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $message = 'Nothing was changed.';

    try {
        if ($action === 'delete' && $id) {
            $used = rows('SELECT 1 FROM doctors WHERE department_id = ? LIMIT 1', [$id])
                || rows('SELECT 1 FROM queue_entries WHERE department_id = ? LIMIT 1', [$id]);

            if ($used) {
                $message = 'This department has doctors or queue records, so it cannot be deleted.';
            } else {
                $pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
                $message = 'Department deleted.';
            }

        } elseif ($name === '' || strlen($name) > 100) {
            $message = 'Enter a department name of up to 100 characters.';

        } elseif (rows('SELECT 1 FROM departments WHERE name = ? AND id <> ?', [$name, $id])) {
            $message = 'A department with that name already exists.';

        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO departments (name) VALUES (?)')->execute([$name]);
            $message = 'Department added.';

        } elseif ($action === 'rename' && $id) {
            $pdo->prepare('UPDATE departments SET name = ? WHERE id = ?')->execute([$name, $id]);
            $message = 'Department renamed.';
        }
    } catch (PDOException $error) {
        error_log($error->getMessage());
        $message = 'The database could not save that change. Check the Apache error log.';
    }

    done('departments.php', $message);
}

$departments = rows(
    'SELECT dp.id, dp.name, COUNT(d.id) AS doctors
     FROM departments dp
     LEFT JOIN doctors d ON d.department_id = dp.id
     GROUP BY dp.id, dp.name
     ORDER BY dp.name'
);

top('Departments', 'departments');
?>

<p><a class="back" href="admin/dashboard.php">Back to dashboard</a></p>

<section class="panel">
    <h2>Add a department</h2>
    <form method="post" class="line">
        <?= token() ?>
        <input type="text" name="name" maxlength="100" placeholder="Department name" aria-label="Department name" required>
        <button name="action" value="add">Add department</button>
    </form>
</section>

<section class="panel">
    <h2>All departments (<?= count($departments) ?>)</h2>

    <?php if (!$departments): ?>
        <p>No departments yet. Add the first one above.</p>
    <?php endif; ?>

    <?php foreach ($departments as $dp): ?>
        <div class="item">
            <form method="post" class="line">
                <?= token() ?>
                <input type="hidden" name="id" value="<?= (int)$dp['id'] ?>">
                <input type="text" name="name" value="<?= e($dp['name']) ?>" maxlength="100" aria-label="Department name" required>
                <button name="action" value="rename">Save name</button>
            </form>

            <span><?= (int)$dp['doctors'] ?> doctor(s)</span>

            <form method="post" data-confirm="Delete this department?">
                <?= token() ?>
                <input type="hidden" name="id" value="<?= (int)$dp['id'] ?>">
                <button class="danger" name="action" value="delete">Delete</button>
            </form>
        </div>
    <?php endforeach; ?>
</section>

<?php bottom('departments'); ?>
