<?php
include '../includes/koneksi.php';
include '../includes/header.php';

// hanya admin yang boleh akses
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../pages/dashboard.php");
    exit();
}

// proses mengubah role user menjadi admin atau sebaliknya
if (isset($_GET['action']) && $_GET['action'] === 'change_role' && isset($_GET['id']) && isset($_GET['to'])) {
    $id_ubah = intval($_GET['id']);
    $role_baru = mysqli_real_escape_string($conn, $_GET['to']);

    // validasi input parameter role demi keamanan database
    if ($role_baru === 'admin' || $role_baru === 'user') {
        // proteksi agar admin tidak menurunkan pangkat dirinya sendiri
        if ($id_ubah === $_SESSION['user_id'] && $role_baru === 'user') {
            echo "<script>alert('Gagal! Anda tidak bisa mengubah role Anda sendiri menjadi user biasa.'); window.location='manage_users.php';</script>";
        } else {
            $query_update = "UPDATE users SET role = '$role_baru' WHERE id = $id_ubah";
            if (mysqli_query($conn, $query_update)) {
                echo "<script>alert('Role pengguna berhasil diperbarui!'); window.location='manage_users.php';</script>";
            } else {
                echo "<script>alert('Gagal memperbarui role!'); window.location='manage_users.php';</script>";
            }
        }
    }
}

// proses menghapus user (tetap utuh)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_hapus = intval($_GET['id']);
    
    // proteksi agar admin tidak menghapus dirinya sendiri
    if ($id_hapus === $_SESSION['user_id']) {
        echo "<script>alert('Gagal! Anda tidak bisa menghapus akun Admin yang sedang Anda gunakan.'); window.location='manage_users.php';</script>";
    } else {
        // eksekusi query delete data user murni
        $query_delete = "DELETE FROM users WHERE id = $id_hapus";
        if (mysqli_query($conn, $query_delete)) {
            echo "<script>alert('User berhasil dihapus!'); window.location='manage_users.php';</script>";
        } else {
            echo "<script>alert('Gagal menghapus user! Kemungkinan data user masih terikat dengan log aktivitas.'); window.location='manage_users.php';</script>";
        }
    }
}

// proses tambah user (tetap utuh)
if (isset($_POST['tambah_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = mysqli_real_escape_string($conn, $_POST['role']);

    $sql = "INSERT INTO users (username, nama, password, role) VALUES ('$username', '$nama', '$password', '$role')";
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('User berhasil ditambahkan!'); window.location='manage_users.php';</script>";
    }
}

// menangkap parameter kata kunci pencarian nama jika ada
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// membuat klausa sql tambahan jika admin sedang mencari nama tertentu
$where_clause = "";
if ($search !== '') {
    $where_clause = " WHERE nama LIKE '%$search%' ";
}

// konfigurasi pagination data user
$limit = 10; // jumlah data user yang tampil per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// hitung total baris data user sesuai dengan klausa pencarian untuk menentukan total halaman
$total_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users" . $where_clause);
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);
?>

<style>
    /* --- color palette --- */
    :root {
        --bg-main: #0B0F17;
        --bg-panel: #161B22;
        --text-main: #F0F6FC;
        --text-muted: #8B949E;
        --border-clean: #30363D;
        --accent-simple: #4CAF50; 
        --accent-admin: #EAB308;  
        --accent-delete: #EF4444; 
    }

    /* --- page header --- */
    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 24px;
        color: var(--text-main);
        text-transform: uppercase;
    }

    /* --- flat panel --- */
    .panel-flat {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 32px;
        margin-bottom: 32px;
        border-radius: 0px;
    }

    .panel-flat h3 {
        font-size: 1.1rem;
        color: var(--text-muted);
        margin-bottom: 20px;
        letter-spacing: 1px;
        font-weight: normal;
        border-bottom: 1px solid var(--border-clean);
        padding-bottom: 12px;
    }

    /* --- form elements --- */
    .form-group {
        margin-bottom: 16px;
    }

    .input-flat {
        width: 100%;
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        border-radius: 0px;
        padding: 12px 16px;
        color: var(--text-main);
        font-family: inherit;
        font-size: 0.95rem;
        transition: border-color 0.2s;
    }

    .input-flat:focus {
        outline: none;
        border-color: var(--accent-simple);
    }

    select.input-flat {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
    }

    .btn-submit {
        background-color: var(--accent-simple);
        color: #000000;
        padding: 12px 24px;
        border: none;
        border-radius: 0px;
        font-weight: bold;
        font-family: inherit;
        font-size: 0.95rem;
        cursor: pointer;
        letter-spacing: 1px;
        transition: background-color 0.2s;
    }

    .btn-submit:hover {
        background-color: #43A047;
    }

    /* --- gaya area pencarian terminal --- */
    .search-box-terminal {
        display: flex;
        gap: 8px;
        margin-bottom: 24px;
        max-width: 400px;
    }

    .search-box-terminal .input-flat {
        padding: 10px 14px;
        font-size: 0.9rem;
    }

    .btn-search {
        background-color: transparent;
        color: var(--accent-simple);
        border: 1px solid var(--accent-simple);
        padding: 0 20px;
        font-family: inherit;
        font-size: 0.85rem;
        font-weight: bold;
        cursor: pointer;
        letter-spacing: 1px;
        transition: all 0.2s;
    }

    .btn-search:hover {
        background-color: var(--accent-simple);
        color: #000000;
    }

    .btn-clear-search {
        color: var(--text-muted);
        text-decoration: none;
        font-size: 0.85rem;
        align-self: center;
        margin-left: 8px;
    }

    .btn-clear-search:hover {
        color: var(--accent-delete);
    }

    /* --- clean table --- */
    .table-clean {
        width: 100%;
        border-collapse: collapse;
    }

    .table-clean th {
        text-align: left;
        padding: 16px 12px;
        color: var(--text-muted);
        font-size: 0.85rem;
        font-weight: bold;
        border-bottom: 1px solid var(--border-clean);
        text-transform: uppercase;
    }

    .table-clean td {
        padding: 16px 12px;
        font-size: 0.95rem;
        color: var(--text-main);
        border-bottom: 1px solid var(--border-clean);
    }

    .table-clean tbody tr:hover {
        background-color: #1C212B;
    }

    .role-user {
        color: var(--text-muted);
    }
    .role-admin {
        color: var(--accent-admin);
        font-weight: bold;
    }

    /* tombol aksi flat terminal */
    .btn-action-link {
        font-weight: bold;
        text-decoration: none;
        font-size: 0.85rem;
        margin-right: 12px;
    }

    .btn-delete-link {
        color: var(--accent-delete);
        font-weight: bold;
        text-decoration: none;
        font-size: 0.85rem;
    }
    
    .btn-delete-link:hover {
        color: #ff6b6b;
    }

    .empty-state {
        text-align: center;
        padding: 40px;
        color: var(--text-muted);
        font-style: italic;
    }

    /* gaya navigasi pagination terminal */
    .pagination-terminal {
        margin-top: 24px;
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
    }

    .pagination-link {
        color: var(--accent-simple);
        text-decoration: none;
        padding: 6px 12px;
        border: 1px solid var(--border-clean);
        font-size: 0.85rem;
        font-weight: bold;
    }

    .pagination-link:hover {
        background-color: #1C212B;
        color: #0dd694;
    }

    .pagination-current {
        color: var(--text-main);
        font-size: 0.85rem;
        padding: 6px 12px;
    }
</style>

<h2 class="page-title">MANAGE USERS (ACCESS CONTROL)</h2>

<div class="panel-flat">
    <h3>[+] Tambah User Baru</h3>
    <form method="POST">
        <div class="form-group">
            <input type="text" name="username" class="input-flat" placeholder="Username" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <input type="text" name="nama" class="input-flat" placeholder="Nama Lengkap" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <input type="password" name="password" class="input-flat" placeholder="Password" required>
        </div>
        
        <div class="form-group">
            <select name="role" class="input-flat" required>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        
        <button type="submit" name="tambah_user" class="btn-submit">TAMBAH USER</button>
    </form>
</div>

<div class="panel-flat">
    <h3>Daftar Semua User</h3>

    <form method="GET" class="search-box-terminal">
        <input type="text" name="search" class="input-flat" placeholder="Cari nama user..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn-search">CARI</button>
        <?php if ($search !== ''): ?>
            <a href="manage_users.php" class="btn-clear-search">[ RESET ]</a>
        <?php endif; ?>
    </form>

    <table class="table-clean">
        <thead>
            <tr>
                <th>Username</th>
                <th>Nama Lengkap</th>
                <th>Role</th>
                <th>Tanggal Registrasi</th>
                <th>Aksi</th> 
            </tr>
        </thead>
        <tbody>
            <?php
            // query data user dengan menggabungkan filter pencarian, limit, dan offset pagination
            $users = mysqli_query($conn, "SELECT * FROM users" . $where_clause . " ORDER BY id DESC LIMIT $limit OFFSET $offset");
            
            while($u = mysqli_fetch_assoc($users)):
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                <td><?= htmlspecialchars($u['nama']) ?></td>
                <td>
                    <?php if ($u['role'] === 'admin'): ?>
                        <span class="role-admin">[ ADMIN ]</span>
                    <?php else: ?>
                        <span class="role-user">user</span>
                    <?php endif; ?>
                </td>
                <td style="color: #8B949E;"><?= $u['created_at'] ?></td>
                <td>
                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                        
                        <?php if ($u['role'] === 'admin'): ?>
                            <a href="manage_users.php?action=change_role&id=<?= $u['id'] ?>&to=user" 
                               class="btn-action-link" style="color: var(--text-muted);">
                               [ JADIKAN USER ]
                            </a>
                        <?php else: ?>
                            <a href="manage_users.php?action=change_role&id=<?= $u['id'] ?>&to=admin" 
                               class="btn-action-link" style="color: var(--accent-admin);">
                               [ JADIKAN ADMIN ]
                            </a>
                        <?php endif; ?>

                        <a href="manage_users.php?action=delete&id=<?= $u['id'] ?>" 
                           class="btn-delete-link" 
                           onclick="return confirm('Apakah Anda yakin ingin menghapus user [<?= htmlspecialchars($u['username']) ?>]?');">
                           [ HAPUS ]
                        </a>

                    <?php else: ?>
                        <span style="color: var(--text-muted); font-size: 0.85rem;">[ CURRENT ]</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>

            <?php if (mysqli_num_rows($users) == 0): ?>
            <tr>
                <td colspan="5" class="empty-state">Data user yang kamu cari tidak ditemukan.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-terminal">
        <?php if ($page > 1): ?>
            <a href="manage_users.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ PREV ]</a>
        <?php endif; ?>

        <span class="pagination-current">PAGE <?= $page ?> OF <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a href="manage_users.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ NEXT ]</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>