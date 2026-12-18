<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

$form = [
    'roll_no' => '',
    'name' => '',
    'email' => '',
    'mobile' => '',
    'class_id' => ''
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form['roll_no'] = trim($_POST['roll_no'] ?? '');
    $form['name']    = trim($_POST['name'] ?? '');
    $form['email']   = trim($_POST['email'] ?? '');
    $form['mobile']  = trim($_POST['mobile'] ?? '');
    $form['class_id'] = (string)(int)($_POST['class_id'] ?? 0);

    if ($form['roll_no'] === "" || $form['name'] === "" || (int)$form['class_id'] <= 0) {
        $error = "Roll No, Student Name and Class are required.";
    } elseif ($form['email'] !== "" && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($form['mobile'] !== "" && !preg_match('/^[0-9]{10}$/', $form['mobile'])) {
        $error = "Mobile number must be exactly 10 digits.";
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM students WHERE roll_no = ? LIMIT 1");

        if (!$check) {
            $error = "Unable to validate roll number right now.";
        } else {
            mysqli_stmt_bind_param($check, "s", $form['roll_no']);
            mysqli_stmt_execute($check);
            $checkResult = mysqli_stmt_get_result($check);

            if ($checkResult && mysqli_num_rows($checkResult) > 0) {
                $error = "This Roll No already exists. Please use another.";
            } else {
                $classId = (int)$form['class_id'];

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO students (roll_no, name, email, mobile, class_id) VALUES (?, ?, ?, ?, ?)"
                );

                if (!$stmt) {
                    $error = "Unable to save student right now.";
                } else {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssi",
                        $form['roll_no'],
                        $form['name'],
                        $form['email'],
                        $form['mobile'],
                        $classId
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $success = "Student added successfully.";
                        $form = [
                            'roll_no' => '',
                            'name' => '',
                            'email' => '',
                            'mobile' => '',
                            'class_id' => ''
                        ];
                    } else {
                        $error = "Insert failed: " . mysqli_error($conn);
                    }

                    mysqli_stmt_close($stmt);
                }
            }

            mysqli_stmt_close($check);
        }
    }
}

$classesRes = mysqli_query($conn, "SELECT id, class_name FROM classes ORDER BY class_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Student • AttendEase</title>

<style>
:root{
    --bg:#0b1120;
    --bg2:#111827;
    --sidebar:#0f172a;
    --card:#172033;
    --card2:#1e293b;
    --line:rgba(255,255,255,0.08);
    --line2:rgba(255,255,255,0.12);
    --text:#f8fafc;
    --muted:#a5b4c7;
    --blue:#3b82f6;
    --green:#22c55e;
    --green2:#16a34a;
    --red:#ef4444;
    --violet:#8b5cf6;
    --shadow:0 18px 40px rgba(0,0,0,0.30);
}

*{
    box-sizing:border-box;
    margin:0;
    padding:0;
}

body{
    font-family:Arial, Helvetica, sans-serif;
    background:
        radial-gradient(circle at top left, rgba(59,130,246,0.10), transparent 25%),
        linear-gradient(135deg, #0b1120 0%, #111827 100%);
    color:var(--text);
    min-height:100vh;
}

.wrapper{
    display:flex;
    min-height:100vh;
}

/* Sidebar */
.sidebar{
    width:230px;
    background:linear-gradient(180deg, #0b1220 0%, #111827 100%);
    padding:14px 12px;
    position:fixed;
    top:0;
    left:0;
    bottom:0;
    overflow-y:auto;
    border-right:1px solid var(--line);
}

.brand{
    display:flex;
    align-items:center;
    gap:10px;
    margin-bottom:18px;
    padding:8px 8px 14px 8px;
}

.logo{
    width:40px;
    height:40px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg, var(--blue), var(--violet));
    font-weight:bold;
    color:#fff;
    font-size:14px;
    box-shadow:0 10px 22px rgba(59,130,246,0.22);
}

.brand h1{
    font-size:18px;
    color:#fff;
}

.brand p{
    margin-top:2px;
    font-size:11px;
    color:#9fb0c7;
}

.nav{
    display:flex;
    flex-direction:column;
    gap:7px;
}

.nav a{
    text-decoration:none;
    color:#eef4ff;
    padding:11px 12px;
    border-radius:12px;
    transition:0.25s ease;
    font-size:13px;
    border:1px solid transparent;
    font-weight:700;
}

.nav a:hover{
    background:rgba(255,255,255,0.06);
    border-color:var(--line);
    transform:translateX(3px);
}

.nav a.active{
    background:linear-gradient(135deg, rgba(59,130,246,0.22), rgba(139,92,246,0.14));
    border-color:rgba(59,130,246,0.25);
    color:#fff;
}

.divider{
    height:1px;
    background:var(--line);
    margin:8px 3px;
}

/* Main */
.main{
    margin-left:230px;
    width:calc(100% - 230px);
    padding:24px 22px;
    display:flex;
    justify-content:center;
    align-items:flex-start;
}

.page{
    width:100%;
    max-width:920px;
}

/* top header */
.topbar{
    margin-bottom:16px;
}

.welcome-box{
    background:linear-gradient(135deg,#0f172a,#1b2940);
    border:1px solid var(--line);
    border-radius:18px;
    padding:18px 20px;
    box-shadow:var(--shadow);
}

.welcome-box h2{
    font-size:24px;
    color:#fff;
    margin-bottom:6px;
}

.welcome-box p{
    font-size:14px;
    color:var(--muted);
    line-height:1.5;
}

/* form card */
.card{
    background:linear-gradient(180deg, rgba(22,32,50,0.97), rgba(18,27,43,0.97));
    border:1px solid var(--line);
    border-radius:20px;
    padding:22px;
    box-shadow:var(--shadow);
}

.card-header{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:14px;
    margin-bottom:18px;
    flex-wrap:wrap;
}

.title-wrap{
    display:flex;
    align-items:center;
    gap:14px;
}

.icon-box{
    width:50px;
    height:50px;
    border-radius:15px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:rgba(34,197,94,0.14);
    border:1px solid rgba(34,197,94,0.18);
    font-size:22px;
    box-shadow:0 10px 24px rgba(34,197,94,0.10);
}

.card-header h3{
    font-size:26px;
    color:#fff;
    margin-bottom:4px;
}

.card-header p{
    font-size:13px;
    color:var(--muted);
}

.top-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.top-actions a{
    text-decoration:none;
    padding:10px 14px;
    border-radius:12px;
    background:rgba(255,255,255,0.05);
    color:#eef4ff;
    border:1px solid var(--line);
    font-size:13px;
    font-weight:700;
    transition:0.2s ease;
}

.top-actions a:hover{
    transform:translateY(-2px);
    background:rgba(255,255,255,0.08);
}

/* alerts */
.alert{
    padding:12px 14px;
    border-radius:12px;
    font-size:13px;
    font-weight:700;
    margin-bottom:14px;
}

.success{
    background:rgba(34,197,94,0.12);
    color:#86efac;
    border:1px solid rgba(34,197,94,0.18);
}

.error{
    background:rgba(239,68,68,0.12);
    color:#fca5a5;
    border:1px solid rgba(239,68,68,0.18);
}

/* form */
.form-grid{
    display:grid;
    gap:15px;
}

.row-2{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
}

.field{
    display:block;
}

.field label{
    display:block;
    margin-bottom:8px;
    font-size:12px;
    font-weight:700;
    color:#d9e5f6;
}

.field input,
.field select{
    width:100%;
    padding:13px 14px;
    border-radius:13px;
    border:1px solid var(--line2);
    background:rgba(255,255,255,0.04);
    color:#fff;
    outline:none;
    font-size:14px;
    transition:0.2s ease;
}

.field input::placeholder{
    color:#8595a8;
}

.field input:focus,
.field select:focus{
    border-color:rgba(59,130,246,0.45);
    box-shadow:0 0 0 3px rgba(59,130,246,0.15);
    background:rgba(255,255,255,0.06);
}

.field select option{
    color:#000;
}

/* buttons */
.actions{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
    margin-top:4px;
}

.btn{
    border:none;
    border-radius:14px;
    padding:13px 14px;
    font-size:14px;
    font-weight:800;
    cursor:pointer;
    transition:0.2s ease;
}

.btn-primary{
    background:linear-gradient(135deg, var(--green), var(--green2));
    color:#fff;
    box-shadow:0 12px 24px rgba(34,197,94,0.18);
}

.btn-primary:hover{
    transform:translateY(-2px);
}

.btn-secondary{
    background:rgba(255,255,255,0.05);
    color:#eef4ff;
    border:1px solid var(--line);
}

.btn-secondary:hover{
    transform:translateY(-2px);
    background:rgba(255,255,255,0.08);
}

.note{
    margin-top:16px;
    font-size:12px;
    color:var(--muted);
    text-align:center;
}

/* responsive */
@media (max-width: 900px){
    .sidebar{
        position:relative;
        width:100%;
        height:auto;
    }

    .wrapper{
        flex-direction:column;
    }

    .main{
        margin-left:0;
        width:100%;
        padding:16px;
    }

    .page{
        max-width:100%;
    }
}

@media (max-width: 700px){
    .row-2{
        grid-template-columns:1fr;
    }

    .actions{
        grid-template-columns:1fr;
    }

    .card-header{
        flex-direction:column;
        align-items:flex-start;
    }

    .card-header h3{
        font-size:22px;
    }

    .welcome-box h2{
        font-size:20px;
    }
}
</style>
</head>
<body>

<div class="wrapper">

    <aside class="sidebar">
        <div class="brand">
            <div class="logo">AE</div>
            <div>
                <h1>AttendEase</h1>
                <p></p>
            </div>
        </div>

        <nav class="nav">
            <a href="dashboard.php">🏠 Dashboard</a>
            <a href="add_student.php" class="active">➕ Add Student</a>
            <a href="view_students.php">👨‍🎓 View Students</a>
            <a href="mark_attendance.php">📝 Mark Attendance</a>
            <a href="view_attendance.php">📋 Reports</a>
            <a href="settings.php">⚙️ Settings</a>
            <div class="divider"></div>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>

    <main class="main">
        <div class="page">

            <section class="topbar">
                <div class="welcome-box">
                    <h2>Add Student</h2>
                    <p>Fill in the student details carefully and assign the correct class before saving.</p>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div class="title-wrap">
                        <div class="icon-box">➕</div>
                        <div>
                            <h3>Add New Student</h3>
                            <p>Enter valid student information below</p>
                        </div>
                    </div>

                    <div class="top-actions">
                        <a href="dashboard.php">Dashboard</a>
                        <a href="view_students.php">View Students</a>
                    </div>
                </div>

                <?php if($success) { ?>
                    <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
                <?php } ?>

                <?php if($error) { ?>
                    <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
                <?php } ?>

                <form method="POST" autocomplete="off">
                    <div class="form-grid">

                        <div class="row-2">
                            <div class="field">
                                <label>Roll Number *</label>
                                <input
                                    type="text"
                                    name="roll_no"
                                    placeholder="Enter roll number"
                                    value="<?php echo htmlspecialchars($form['roll_no']); ?>"
                                    required
                                >
                            </div>

                            <div class="field">
                                <label>Class *</label>
                                <select name="class_id" required>
                                    <option value="">-- Select Class --</option>
                                    <?php if($classesRes) { while($c = mysqli_fetch_assoc($classesRes)) { ?>
                                        <option value="<?php echo (int)$c['id']; ?>" <?php echo ($form['class_id'] === (string)$c['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($c['class_name']); ?>
                                        </option>
                                    <?php } } ?>
                                </select>
                            </div>
                        </div>

                        <div class="field">
                            <label>Student Name *</label>
                            <input
                                type="text"
                                name="name"
                                placeholder="Enter student name"
                                value="<?php echo htmlspecialchars($form['name']); ?>"
                                required
                            >
                        </div>

                        <div class="row-2">
                            <div class="field">
                                <label>Email (optional)</label>
                                <input
                                    type="email"
                                    name="email"
                                    placeholder="example@gmail.com"
                                    value="<?php echo htmlspecialchars($form['email']); ?>"
                                >
                            </div>

                            <div class="field">
                                <label>Mobile (optional)</label>
                                <input
                                    type="text"
                                    name="mobile"
                                    placeholder="Enter 10-digit mobile number"
                                    maxlength="10"
                                    value="<?php echo htmlspecialchars($form['mobile']); ?>"
                                >
                            </div>
                        </div>

                        <div class="actions">
                            <button class="btn btn-primary" type="submit">Add Student</button>
                            <button class="btn btn-secondary" type="button" onclick="window.location.href='dashboard.php'">Back to Dashboard</button>
                        </div>
                    </div>
                </form>

                <div class="note">AttendEase • Student Management Form</div>
            </section>

        </div>
    </main>
</div>

</body>
</html>