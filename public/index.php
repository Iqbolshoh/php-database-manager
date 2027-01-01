<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

$db = new Database();

/** Escape a value for HTML output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Send a JSON response and stop. */
function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';

if ($action === 'add' || $action === 'delete') {
    if (!$db->verify_csrf_token($_POST['csrf_token'] ?? null)) {
        json_response(['status' => 'error', 'title' => 'CSRF Error', 'message' => 'Invalid CSRF token! Reload the page and try again.'], 403);
    }

    try {
        if ($action === 'add') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));

            if ($name === '' || $email === '') {
                json_response(['status' => 'error', 'title' => 'Validation Error', 'message' => 'Name and Email are required!'], 422);
            }
            if (mb_strlen($name) > 100 || mb_strlen($email) > 100) {
                json_response(['status' => 'error', 'title' => 'Validation Error', 'message' => 'Name and Email must be at most 100 characters.'], 422);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_response(['status' => 'error', 'title' => 'Validation Error', 'message' => 'Please enter a valid email address.'], 422);
            }

            // Values are stored as typed; they are escaped when shown.
            $user_id = $db->insert('users', ['name' => $name, 'email' => $email]);

            json_response([
                'status' => 'success',
                'title' => 'Success',
                'message' => 'User added successfully!',
                'user' => ['id' => (int) $user_id, 'name' => $name, 'email' => $email]
            ]);
        }

        $user_id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $deleted = $user_id ? $db->delete('users', 'id = ?', [$user_id]) : 0;

        if ($deleted) {
            json_response(['status' => 'success', 'title' => 'Deleted', 'message' => 'User deleted successfully!']);
        }
        json_response(['status' => 'error', 'title' => 'Error', 'message' => 'User not found or already deleted.'], 404);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        json_response(['status' => 'error', 'title' => 'Database Error', 'message' => 'Something went wrong. Please try again.'], 500);
    }
}

if (empty($_SESSION['csrf_token'])) {
    $db->generate_csrf_token();
}
$users = $db->select('users');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management · PHP Database Manager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <div class="container mt-5">
        <h1 class="text-center mb-4">User Management</h1>

        <!-- Add User Form -->
        <div class="card mb-4">
            <div class="card-header">Add New User</div>
            <div class="card-body">
                <form id="addUserForm" method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="100" required>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                    <button type="submit" class="btn btn-primary">Add User</button>
                </form>
            </div>
        </div>

        <!-- Users List -->
        <div class="card">
            <div class="card-header">Users List</div>
            <div class="card-body table-responsive">
                <table class="table table-striped" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr id="user-<?= (int) $user['id']; ?>">
                                <td><?= (int) $user['id']; ?></td>
                                <td><?= e($user['name']); ?></td>
                                <td><?= e($user['email']); ?></td>
                                <td>
                                    <button class="btn btn-danger btn-sm delete-user"
                                        data-id="<?= (int) $user['id']; ?>">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const csrfToken = document.querySelector('#addUserForm input[name="csrf_token"]').value;

        function showError(data) {
            Swal.fire({
                icon: 'error',
                title: data.title || 'Error',
                text: data.message || 'Something went wrong.',
                confirmButtonText: 'OK'
            });
        }

        // Build a table row with textContent so user input is never parsed as HTML.
        function userRow(user) {
            const row = document.createElement('tr');
            row.id = `user-${user.id}`;
            [user.id, user.name, user.email].forEach(value => {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            });
            const actions = document.createElement('td');
            const button = document.createElement('button');
            button.className = 'btn btn-danger btn-sm delete-user';
            button.dataset.id = user.id;
            button.textContent = 'Delete';
            actions.appendChild(button);
            row.appendChild(actions);
            return row;
        }

        document.getElementById('addUserForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: data.title,
                            text: data.message,
                            confirmButtonText: 'OK'
                        });

                        document.querySelector('#usersTable tbody').appendChild(userRow(data.user));
                        document.getElementById('addUserForm').reset();
                    } else {
                        showError(data);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError({});
                });
        });

        document.addEventListener('click', function (e) {
            if (e.target.classList.contains('delete-user')) {
                const userId = e.target.dataset.id;

                fetch('', {
                    method: 'POST',
                    body: new URLSearchParams({ action: 'delete', id: userId, csrf_token: csrfToken })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            document.getElementById(`user-${userId}`).remove();
                        } else {
                            showError(data);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showError({});
                    });
            }
        });
    </script>
</body>

</html>
