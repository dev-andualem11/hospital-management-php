<?php
require 'includes/app.php';

auth(['admin']);

$departments = rows('SELECT id, name FROM departments ORDER BY name');
$blank = ['id' => 0, 'full_name' => '', 'gender' => '', 'phone' => '', 'email' => '', 'department_id' => 0, 'status' => 'Active'];
$form = $blank;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    foreach (array_keys($blank) as $key) {
        $form[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $id = (int)$form['id'];

    try {
        if ($action === 'delete') {
            $used = rows('SELECT 1 FROM appointments WHERE doctor_id = ? LIMIT 1', [$id])
                || rows('SELECT 1 FROM doctors WHERE id = ? AND user_id IS NOT NULL', [$id]);

            if ($used) {
                done('doctors.php', 'This doctor has appointments or a login account. Set the status to Inactive instead.');
            }
            $pdo->prepare('DELETE FROM doctors WHERE id = ?')->execute([$id]);
            done('doctors.php', 'Doctor deleted.');
        }

        if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 150) {
            $error = 'Enter a name of up to 150 characters.';
        } elseif (!in_array($form['gender'], ['Male', 'Female'], true)) {
            $error = 'Choose a gender.';
        } elseif (!preg_match('/^\+?[0-9 ]{7,15}$/', $form['phone']) || strlen($form['phone']) > 15) {
            $error = 'Enter a phone number of 7 to 15 characters, using digits, spaces or a leading +.';
        } elseif ($form['email'] !== '' && (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 100)) {
            $error = 'Enter a valid email address or leave it empty.';
        } elseif (!in_array((int)$form['department_id'], array_map('intval', array_column($departments, 'id')), true)) {
            $error = 'Choose a department.';
        } elseif (!in_array($form['status'], ['Active', 'Inactive'], true)) {
            $error = 'Choose a status.';
        } else {
            $values = [
                $form['full_name'], $form['gender'], $form['phone'],
                $form['email'] === '' ? null : $form['email'],
                (int)$form['department_id'], $form['status']
            ];

            if ($id) {
                $values[] = $id;
                $pdo->prepare(
                    'UPDATE doctors SET full_name = ?, gender = ?, phone = ?, email = ?, department_id = ?, status = ?
                     WHERE id = ?'
                )->execute($values);
                done('doctors.php', 'Doctor updated.');
            }

            $pdo->prepare(
                'INSERT INTO doctors (full_name, gender, phone, email, department_id, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute($values);
            done('doctors.php', 'Doctor added.');
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'The database could not save that change. Check the Apache error log.';
    }

} elseif (isset($_GET['edit'])) {
    $found = rows('SELECT * FROM doctors WHERE id = ?', [(int)$_GET['edit']]);
    $form = $found[0] ?? $blank;
}

$doctors = rows(
    'SELECT d.*, dp.name AS department
     FROM doctors d
     JOIN departments dp ON dp.id = d.department_id
     ORDER BY d.full_name'
);

top('Doctors', 'doctors');
?>

<p><a class="back" href="admin/dashboard.php">Back to dashboard</a></p>

<?php if ($error): ?>
    <p class="flash error" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<section class="panel">
    <h2><?= $form['id'] ? 'Edit doctor' : 'Add a doctor' ?></h2>

    <?php if (!$departments): ?>
        <p><a href="departments.php">Add a department</a> first.</p>
    <?php else: ?>
        <form method="post" action="doctors.php" class="fields">
            <?= token() ?>
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <label>Full name
                <input type="text" name="full_name" value="<?= e($form['full_name']) ?>" maxlength="150" required>
            </label>
            <label>Gender
                <select name="gender" required>
                    <option value="">Choose</option>
                    <?php foreach (['Male', 'Female'] as $option): ?>
                        <option <?= $form['gender'] === $option ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Phone
                <input type="tel" name="phone" value="<?= e($form['phone']) ?>" maxlength="15" required>
            </label>
            <label>Email (optional)
                <input type="email" name="email" value="<?= e($form['email']) ?>" maxlength="100">
            </label>
            <label>Department
                <select name="department_id" required>
                    <option value="">Choose</option>
                    <?php foreach ($departments as $dp): ?>
                        <option value="<?= (int)$dp['id'] ?>" <?= (int)$form['department_id'] === (int)$dp['id'] ? 'selected' : '' ?>><?= e($dp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Status
                <select name="status">
                    <?php foreach (['Active', 'Inactive'] as $option): ?>
                        <option <?= $form['status'] === $option ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div>
                <button name="action" value="save"><?= $form['id'] ? 'Save changes' : 'Add doctor' ?></button>
                <?php if ($form['id']): ?> <a class="back" href="doctors.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>All doctors (<?= count($doctors) ?>)</h2>

    <?php foreach ($doctors as $d): ?>
        <div class="item">
            <div class="who">
                <strong><?= e($d['full_name']) ?></strong>
                <small><?= e($d['department']) ?>, <?= e($d['phone']) ?>, <?= e($d['status']) ?><?= $d['user_id'] ? ', has login' : '' ?></small>
            </div>
            <a class="back" href="doctors.php?edit=<?= (int)$d['id'] ?>">Edit</a>
            <form method="post" action="doctors.php" data-confirm="Delete this doctor?">
                <?= token() ?>
                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                <button class="danger" name="action" value="delete">Delete</button>
            </form>
        </div>
    <?php endforeach; ?>
</section>

<?php bottom('departments'); ?>
