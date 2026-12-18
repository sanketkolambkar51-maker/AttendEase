<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

$form = [
    'student_id' => '',
    'subject_id' => '',
    'attendance_date' => date('Y-m-d'),
    'status' => ''
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form['student_id'] = (string)(int)($_POST['student_id'] ?? 0);
    $form['subject_id'] = (string)(int)($_POST['subject_id'] ?? 0);
    $form['attendance_date'] = trim($_POST['attendance_date'] ?? '');
    $form['status'] = trim($_POST['status'] ?? '');

    $studentId = (int)$form['student_id'];
    $subjectId = (int)$form['subject_id'];
    $attendanceDate = $form['attendance_date'];
    $status = $form['status'];

    if ($studentId <= 0 || $subjectId <= 0 || $attendanceDate === '' || $status === '') {
        $message = "Please fill all fields.";
        $messageType = "error";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
        $message = "Please select a valid date.";
        $messageType = "error";
    } elseif (!in_array($status, ['Present', 'Absent'], true)) {
        $message = "Please select a valid attendance status.";
        $messageType = "error";
    } else {
        $check = $conn->prepare(
            "SELECT id FROM attendance WHERE student_id = ? AND subject_id = ? AND attendance_date = ?"
        );

        if (!$check) {
            $message = "Unable to validate the attendance record.";
            $messageType = "error";
        } else {
            $check->bind_param("iis", $studentId, $subjectId, $attendanceDate);
            $check->execute();
            $result = $check->get_result();

            if ($result && $result->num_rows > 0) {
                $message = "Attendance is already marked for this student, subject and date.";
                $messageType = "error";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO attendance (student_id, subject_id, attendance_date, status) VALUES (?, ?, ?, ?)"
                );

                if (!$stmt) {
                    $message = "Unable to save attendance right now.";
                    $messageType = "error";
                } else {
                    $stmt->bind_param("iiss", $studentId, $subjectId, $attendanceDate, $status);

                    if ($stmt->execute()) {
                        $message = "Attendance saved successfully.";
                        $messageType = "success";
                        $form = [
                            'student_id' => '',
                            'subject_id' => '',
                            'attendance_date' => date('Y-m-d'),
                            'status' => ''
                        ];
                    } else {
                        $message = "Error: " . $stmt->error;
                        $messageType = "error";
                    }

                    $stmt->close();
                }
            }

            $check->close();
        }
    }
}

$students = mysqli_query($conn, "SELECT id, roll_no, name FROM students ORDER BY roll_no ASC");
$subjects = mysqli_query($conn, "SELECT id, subject_name FROM subjects ORDER BY subject_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mark Attendance • AttendEase</title>

<style>
:root{
    --bg:#0b1120;
    --bg2:#111827;
    --sidebar:#0f172a;
    --card:#172033;
    --line:rgba(255,255,255,0.08);
    --line2:rgba(255,255,255,0.12);
    --text:#f8fafc;
    --muted:#a5b4c7;
    --blue:#3b82f6;
    --blue2:#2563eb;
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
    background:rgba(59,130,246,0.14);
    border:1px solid rgba(59,130,246,0.18);
    font-size:20px;
    box-shadow:0 10px 24px rgba(59,130,246,0.10);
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

.field label{
    display:block;
    margin-bottom:8px;
    font-size:12px;
    font-weight:700;
    color:#d9e5f6;
}

.field select,
.field input{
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

.field input:focus,
.field select:focus{
    border-color:rgba(59,130,246,0.45);
    box-shadow:0 0 0 3px rgba(59,130,246,0.15);
    background:rgba(255,255,255,0.06);
}

.field select option{
    color:#000;
}

/* status cards */
.status-cards{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
}

.status-option{
    position:relative;
}

.status-option input[type="radio"]{
    position:absolute;
    opacity:0;
    pointer-events:none;
}

.status-label{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:14px;
    border-radius:14px;
    border:1px solid var(--line2);
    background:rgba(255,255,255,0.04);
    color:#e2e8f0;
    font-size:14px;
    font-weight:800;
    cursor:pointer;
    transition:0.2s ease;
}

.status-option input[type="radio"]:checked + .status-label.present{
    background:rgba(34,197,94,0.14);
    border-color:rgba(34,197,94,0.30);
    color:#86efac;
}

.status-option input[type="radio"]:checked + .status-label.absent{
    background:rgba(239,68,68,0.14);
    border-color:rgba(239,68,68,0.30);
    color:#fca5a5;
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
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
}

.btn-primary{
    background:linear-gradient(135deg, var(--blue), var(--blue2));
    color:#fff;
    box-shadow:0 12px 24px rgba(59,130,246,0.18);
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
    .row-2,
    .status-cards,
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
            <a href="add_student.php">➕ Add Student</a>
            <a href="view_students.php">👨‍🎓 View Students</a>
            <a href="mark_attendance.php" class="active">📝 Mark Attendance</a>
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
                    <h2>Mark Attendance</h2>
                    <p>Select student, subject, date, and attendance status to save the record.</p>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div class="title-wrap">
                        <div class="icon-box">📝</div>
                        <div>
                            <h3>Attendance Entry</h3>
                            <p>Save daily attendance records in a clean and quick way</p>
                        </div>
                    </div>

                    <div class="top-actions">
                        <a href="dashboard.php">Dashboard</a>
                        <a href="view_attendance.php">Reports</a>
                    </div>
                </div>

                <?php if ($message !== "") { ?>
                    <div class="alert <?php echo htmlspecialchars($messageType); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php } ?>

                <form method="POST" autocomplete="off">
                    <div class="form-grid">

                        <div class="row-2">
                            <div class="field">
                                <label>Select Student *</label>
                                <select name="student_id" required>
                                    <option value="">-- Select Student --</option>
                                    <?php if ($students) { while ($row = mysqli_fetch_assoc($students)) { ?>
                                        <option value="<?php echo (int)$row['id']; ?>" <?php echo ($form['student_id'] === (string)$row['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($row['roll_no'] . ' - ' . $row['name']); ?>
                                        </option>
                                    <?php } } ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>Select Subject *</label>
                                <select name="subject_id" required>
                                    <option value="">-- Select Subject --</option>
                                    <?php if ($subjects) { while ($row = mysqli_fetch_assoc($subjects)) { ?>
                                        <option value="<?php echo (int)$row['id']; ?>" <?php echo ($form['subject_id'] === (string)$row['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($row['subject_name']); ?>
                                        </option>
                                    <?php } } ?>
                                </select>
                            </div>
                        </div>

                        <div class="row-2">
                            <div class="field">
                                <label>Select Date *</label>
                                <input
                                    type="date"
                                    name="attendance_date"
                                    value="<?php echo htmlspecialchars($form['attendance_date']); ?>"
                                    required
                                >
                            </div>

                            <div class="field">
                                <label>Status *</label>
                                <div class="status-cards">
                                    <div class="status-option">
                                        <input type="radio" id="present" name="status" value="Present" <?php echo ($form['status'] === 'Present') ? 'checked' : ''; ?>>
                                        <label class="status-label present" for="present">✅ Present</label>
                                    </div>

                                    <div class="status-option">
                                        <input type="radio" id="absent" name="status" value="Absent" <?php echo ($form['status'] === 'Absent') ? 'checked' : ''; ?>>
                                        <label class="status-label absent" for="absent">❌ Absent</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="actions">
                            <button class="btn btn-primary" type="submit">Save Attendance</button>
                            <a class="btn btn-secondary" href="dashboard.php">Back to Dashboard</a>
                        </div>
                    </div>
                </form>

                <div class="note">AttendEase • Attendance Management Form</div>
            </section>

        </div>
    </main>
</div>

</body>
</html>