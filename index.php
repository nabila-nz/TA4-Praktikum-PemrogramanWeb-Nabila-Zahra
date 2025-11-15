<?php
// 1. Session Management
session_start();

// Inisialisasi array kontak di sesi jika belum ada
if (!isset($_SESSION['contacts'])) {
    $_SESSION['contacts'] = [];
}

// Variabel untuk menangani pesan dan mode edit
$message = '';
$errors = [];
$edit_mode = false;
$edit_index = null;
$edit_data = ['name' => '', 'phone' => '', 'email' => ''];

// Fungsi Validasi dan Sanitasi (TETAP SAMA)
function validate_and_sanitize($input) {
    global $errors;
    $validated_data = [];

    // Validasi Nama
    if (empty($input["name"])) {
        $errors[] = "Nama harus diisi.";
    } else {
        $validated_data['name'] = htmlspecialchars(trim($input["name"]));
        if (!preg_match("/^[a-zA-Z\s]+$/", $validated_data['name'])) {
            $errors[] = "Nama hanya boleh mengandung huruf dan spasi.";
        }
    }

    // Validasi Email
    if (empty($input["email"])) {
        $errors[] = "Email harus diisi.";
    } else {
        $email_sanitized = htmlspecialchars(trim($input["email"]));
        if (!filter_var($email_sanitized, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Format email tidak valid.";
        } else {
            $validated_data['email'] = $email_sanitized;
        }
    }

    // Validasi Telepon
    if (empty($input["phone"])) {
        $errors[] = "Nomor telepon harus diisi.";
    } else {
        $validated_data['phone'] = htmlspecialchars(trim($input["phone"]));
    }
    
    return $validated_data;
}

// 2. Form Handling (Tambah/Edit)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $validated_data = validate_and_sanitize($_POST);

    if (empty($errors)) {
        
        $id = $_POST['contact_id'] ?? null;
        
        if ($id !== null && isset($_SESSION['contacts'][$id])) {
            // Logika EDIT
            $_SESSION['contacts'][$id] = $validated_data;
            $message = "Kontak berhasil diperbarui!";
        } else {
            // Logika TAMBAH BARU
            $_SESSION['contacts'][] = $validated_data;
            $message = "Kontak baru berhasil ditambahkan!";
        }
        
        // Redirect setelah sukses (Post/Redirect/Get pattern)
        header("Location: index.php?msg=" . urlencode($message));
        exit();
        
    } else {
        // Jika Validasi Gagal, isi ulang form
        $edit_data = $_POST;
        if (isset($_POST['contact_id']) && isset($_SESSION['contacts'][$_POST['contact_id']])) {
            $edit_mode = true;
            $edit_index = $_POST['contact_id'];
        }
    }
}

// 3. Logika Hapus Data (Aksi GET)
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = (int)$_GET['id'];
    if (isset($_SESSION['contacts'][$id])) {
        unset($_SESSION['contacts'][$id]); 
        $_SESSION['contacts'] = array_values($_SESSION['contacts']); 
        header("Location: index.php?msg=" . urlencode("Kontak berhasil dihapus!"));
        exit();
    }
}

// 4. Logika Persiapan Edit Data (Aksi GET)
if (isset($_GET['action']) && $_GET['action'] == 'edit') {
    $id = (int)$_GET['id'];
    if (isset($_SESSION['contacts'][$id])) {
        $edit_mode = true;
        $edit_index = $id;
        $edit_data = $_SESSION['contacts'][$id];
    }
}

// Tampilkan pesan sukses dari redirect
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Kontak Sederhana Modern</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        :root {
            --primary-pink: #ff69b4; /* Hot Pink */
            --secondary-purple: #8a2be2; /* Blue Violet */
            --light-purple: #e0b0ff; /* Light purple for accents */
            --light-bg: #fff0f5; /* Lavender Blush */
            --text-color: #333;
            --white: #ffffff;
            --border-color: #f0e6fa; /* Lighter purple for borders */
        }

        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background-color: var(--light-bg); 
            color: var(--text-color); 
            padding: 20px; 
            line-height: 1.6;
        }
        .container { 
            max-width: 900px; 
            margin: 0 auto; 
            background: var(--white); 
            padding: 30px; 
            border-radius: 12px; 
            box-shadow: 0 8px 16px rgba(0,0,0,0.15); 
        }
        h1, h2 { 
            color: var(--secondary-purple); 
            border-bottom: 2px solid var(--border-color); 
            padding-bottom: 12px; 
            margin-top: 25px; 
            font-weight: 600;
        }
        h1 { text-align: center; font-size: 2.5em; }

        /* Pesan */
        .success, .error { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: bold; border: 1px solid transparent; }
        .success { color: #5a2046; background-color: #f7e6f0; border-color: #e6b3d4; } /* Darker pink-purple text on light pink-purple background */
        .error { color: #8b0000; background-color: #ffe0e0; border-color: #ffb3b3; } /* Dark red for errors */

        /* Form */
        .form-container { 
            border: 1px solid var(--border-color); 
            padding: 25px; 
            margin-bottom: 25px; 
            border-radius: 8px; 
            background-color: var(--white); 
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        label { display: block; margin-bottom: 5px; font-weight: 500; color: var(--secondary-purple); }
        input[type="text"], input[type="email"] { 
            width: calc(100% - 22px); /* Adjust for padding and border */
            padding: 12px; 
            margin: 8px 0 15px 0; 
            border: 1px solid var(--light-purple); 
            border-radius: 6px; 
            box-sizing: border-box; 
            font-size: 1em;
            transition: border-color 0.3s ease;
        }
        input[type="text"]:focus, input[type="email"]:focus {
            border-color: var(--primary-pink);
            outline: none;
        }
        input[type="submit"], .btn-cancel { 
            padding: 12px 20px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-size: 1em;
            transition: background-color 0.3s ease;
        }
        input[type="submit"] { background-color: var(--primary-pink); color: var(--white); margin-right: 15px; }
        input[type="submit"]:hover { background-color: #e04a9a; } /* Slightly darker pink */
        .btn-cancel { background-color: var(--light-purple); color: var(--text-color); margin-left: 0; }
        .btn-cancel:hover { background-color: #c98eff; } /* Slightly darker light-purple */

        /* Tabel */
        .contact-table { width: 100%; border-collapse: collapse; margin-top: 25px; }
        .contact-table th, .contact-table td { border: 1px solid var(--border-color); padding: 15px; text-align: left; }
        .contact-table th { background-color: var(--secondary-purple); color: var(--white); font-weight: 600; }
        .contact-table tr:nth-child(even) { background-color: #fcf8ff; } /* Very light purple tint */
        .contact-table tr:hover { background-color: #f0e6fa; } /* Lighter purple on hover */
        
        /* Icon Aksi (Font Awesome) */
        .action-link { 
            margin-right: 10px; 
            font-size: 1.1em; 
            text-decoration: none; 
            padding: 5px 8px;
            border-radius: 4px;
            transition: background-color 0.2s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .action-link:hover { transform: translateY(-2px); }
        .edit-icon { color: var(--primary-pink); background-color: #ffe4f0; } /* Light pink background */
        .edit-icon:hover { background-color: #ffd1e4; }
        .delete-icon { color: #dc3545; background-color: #ffe0e0; } /* Light red background */
        .delete-icon:hover { background-color: #ffc7c7; }
    </style>
</head>
<body>

    <div class="container">
        <h1>𐙚˖˚ Pengelola Kontak Cantik ❀</h1>

        <?php if (!empty($message)): ?>
            <div class="success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="error">
                <h3>⚠️ Ada Kesalahan Input:</h3>
                <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?php echo $edit_mode ? '✏️ Ubah Detail Kontak' : '📞 Tambahkan Kontak Baru'; ?></h2>
            <form method="POST" action="index.php">
                
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="contact_id" value="<?php echo $edit_index; ?>">
                <?php endif; ?>
                
                <label for="name">Nama Lengkap:</label>
                <input type="text" id="name" name="name" placeholder="contoh:nabila zahra" required 
                       value="<?php echo htmlspecialchars($edit_data['name']); ?>"><br>

                <label for="email">Alamat Email:</label>
                <input type="email" id="email" name="email" placeholder="example@email.com" required 
                       value="<?php echo htmlspecialchars($edit_data['email']); ?>"><br>

                <label for="phone">Nomor Telepon:</label>
                <input type="text" id="phone" name="phone" placeholder="ex: 0812-3456-7890" required 
                       value="<?php echo htmlspecialchars($edit_data['phone']); ?>"><br>

                <input type="submit" value="<?php echo $edit_mode ? '💾 Simpan Perubahan' : '➕ Tambah Kontak'; ?>">
                <?php if ($edit_mode): ?>
                    <a href="index.php" class="btn-cancel">❌ Batalkan Edit</a>
                <?php endif; ?>
            </form>
        </div>
        
        <hr style="border-top: 1px solid var(--border-color); margin: 30px 0;">

        <h2>📚 Daftar Kontak Tersimpan (Total: <?php echo count($_SESSION['contacts']); ?>)</h2>
        
        <?php if (empty($_SESSION['contacts'])): ?>
            <p style="text-align: center; padding: 20px; background-color: #fdf8ff; border-radius: 8px;">
                Belum ada kontak yang ditambahkan. Yuk, isi formulir di atas!
            </p>
        <?php else: ?>
            <table class="contact-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $i = 0;
                    foreach ($_SESSION['contacts'] as $key => $contact): 
                    ?>
                    <tr>
                        <td><?php echo ++$i; ?></td>
                        <td><?php echo $contact['name']; ?></td>
                        <td><?php echo $contact['email']; ?></td>
                        <td><?php echo $contact['phone']; ?></td>
                        <td>
                            <a href="index.php?action=edit&id=<?php echo $key; ?>" title="Edit Kontak" class="action-link edit-icon">
                                <i class="fas fa-edit"></i>
                            </a> 
                            <a href="index.php?action=delete&id=<?php echo $key; ?>" 
                               onclick="return confirm('Yakin ingin menghapus kontak: <?php echo $contact['name']; ?>?');"
                               title="Hapus Kontak" class="action-link delete-icon">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
</body>
</html>