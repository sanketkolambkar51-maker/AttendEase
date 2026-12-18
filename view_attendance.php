<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

/* Filters */
$filter_date    = isset($_GET['attendance_date']) ? trim($_GET['attendance_date']) : '';
$filter_search  = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_subject = isset($_GET['subject_id']) ? trim($_GET['subject_id']) : '';
$filter_status  = isset($_GET['status']) ? trim($_GET['status']) : '';

/* Fetch subjects for dropdown */
$subjects = mysqli_query($conn, "SELECT id, subject_name FROM subjects ORDER BY subject_name ASC");

/* Build WHERE clause */
$where = [];
$params = [];
$types = '';

if ($filter_date !== '') {
    $where[] = "a.attendance_date = ?";
    $params[] = $filter_date;
    $types .= 's';
}

if ($filter_search !== '') {
    $where[] = "(s.name LIKE ? OR s.roll_no LIKE ?)";
    $search_like = "%" . $filter_search . "%";
    $params[] = $search_like;
    $params[] = $search_like;
    $types .= 'ss';
}

if ($filter_subject !== '' && is_numeric($filter_subject)) {
    $where[] = "a.subject_id = ?";
    $params[] = (int)$filter_subject;
    $types .= 'i';
}

if ($filter_status !== '' && in_array($filter_status, ['Present', 'Absent'], true)) {
    $where[] = "a.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$where_sql = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";

/* Export CSV */
if (isset($_GET['export']) && $_GET['export'] == '1') {
    $export_sql = "
        SELECT 
            a.attendance_date,
            s.roll_no,
            s.name,
            sub.subject_name,
            a.status
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN subjects sub ON a.subject_id = sub.id
        $where_sql
        ORDER BY a.attendance_date DESC, s.roll_no ASC
    ";

    $stmt = $conn->prepare($export_sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="attendance_report.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Date', 'Roll No', 'Name', 'Subject', 'Status']);

        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['attendance_date'],
                $row['roll_no'],
                $row['name'],
                $row['subject_name'],
                $row['status']
            ]);
        }

        fclose($output);
        exit();
    }
}

/* Count total records */
$count_sql = "
    SELECT COUNT(*) as total
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    JOIN subjects sub ON a.subject_id = sub.id
    $where_sql
";

$stmt_count = $conn->prepare($count_sql);
if ($stmt_count) {
    if (!empty($params)) {
        $stmt_count->bind_param($types, ...$params);
    }
    $stmt_count->execute();
    $count_result = $stmt_count->get_result();
    $count_row = $count_result ? $count_result->fetch_assoc() : ['total' => 0];
    $total_records = (int)$count_row['total'];
    $stmt_count->close();
} else {
    $total_records = 0;
}

$total_pages = max(1, (int)ceil($total_records / $limit));
if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

/* Fetch paginated records */
$data_sql = "
    SELECT 
        a.attendance_date,
        s.roll_no,
        s.name,
        sub.subject_name,
        a.status
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    JOIN subjects sub ON a.subject_id = sub.id
    $where_sql
    ORDER BY a.attendance_date DESC, s.roll_no ASC
    LIMIT ? OFFSET ?
";

$stmt_data = $conn->prepare($data_sql);
if ($stmt_data) {
    $full_types = $types . 'ii';
    $full_params = $params;
    $full_params[] = $limit;
    $full_params[] = $offset;

    $stmt_data->bind_param($full_types, ...$full_params);
    $stmt_data->execute();
    $result = $stmt_data->get_result();
} else {
    die("Query Error: " . $conn->error);
}

/* Build query string */
$query_params = $_GET;
unset($query_params['page'], $query_params['export']);
$query_string = http_build_query($query_params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Attendance Report • AttendEase</title>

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
}

.page{
    width:100%;
    max-width:1150px;
    margin:0 auto;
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

/* content card */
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

/* filters */
.filters{
    display:grid;
    grid-template-columns: 1.1fr 1fr 1fr 1fr auto auto auto auto;
    gap:12px;
    align-items:end;
    margin-bottom:18px;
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

.btn{
    border:none;
    border-radius:13px;
    padding:13px 16px;
    font-size:14px;
    font-weight:800;
    cursor:pointer;
    transition:0.2s ease;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    white-space:nowrap;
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

.btn-green{
    background:linear-gradient(135deg, #16a34a, #15803d);
    color:#fff;
    box-shadow:0 12px 24px rgba(22,163,74,0.18);
}

.btn-green:hover{
    transform:translateY(-2px);
}

/* table */
.tablewrap{
    overflow:auto;
    border-radius:16px;
    border:1px solid var(--line);
    background:rgba(255,255,255,0.03);
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:820px;
}

th{
    background:rgba(255,255,255,0.06);
    color:#fff;
    padding:14px 12px;
    text-align:left;
    font-size:13px;
    border-bottom:1px solid var(--line);
}

td{
    padding:14px 12px;
    border-bottom:1px solid rgba(255,255,255,0.06);
    font-size:13px;
    color:#e2e8f0;
}

tr:hover td{
    background:rgba(255,255,255,0.03);
}

.name-cell{
    font-weight:700;
    color:#fff;
}

.subject-badge{
    display:inline-block;
    padding:6px 10px;
    border-radius:999px;
    background:rgba(59,130,246,0.14);
    color:#bfdbfe;
    border:1px solid rgba(59,130,246,0.20);
    font-size:12px;
    font-weight:700;
}

.status-badge{
    display:inline-block;
    padding:6px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
}

.status-present{
    background:rgba(34,197,94,0.14);
    color:#86efac;
    border:1px solid rgba(34,197,94,0.20);
}

.status-absent{
    background:rgba(239,68,68,0.14);
    color:#fca5a5;
    border:1px solid rgba(239,68,68,0.20);
}

.empty-text{
    text-align:center;
    color:var(--muted);
    padding:20px !important;
}

/* footer */
.footer-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:16px;
    flex-wrap:wrap;
    gap:12px;
}

.total-box{
    font-size:14px;
    color:var(--muted);
}

.total-box b{
    color:#fff;
}

.pagination{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}

.pagination a,
.pagination span{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:9px 12px;
    border-radius:10px;
    text-decoration:none;
    background:rgba(255,255,255,0.05);
    color:#eef4ff;
    font-weight:800;
    font-size:13px;
    border:1px solid var(--line);
}

.pagination a:hover{
    background:rgba(255,255,255,0.08);
}

.pagination .active{
    background:linear-gradient(135deg, rgba(59,130,246,0.25), rgba(139,92,246,0.18));
    border-color:rgba(59,130,246,0.28);
    color:#fff;
}

/* responsive */
@media (max-width: 1200px){
    .filters{
        grid-template-columns:1fr 1fr 1fr 1fr;
    }
}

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

    .filters{
        grid-template-columns:1fr 1fr;
    }
}

@media (max-width: 700px){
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

    .filters{
        grid-template-columns:1fr;
    }

    .btn{
        width:100%;
    }

    .footer-row{
        flex-direction:column;
        align-items:flex-start;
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
            <a href="mark_attendance.php">📝 Mark Attendance</a>
            <a href="view_attendance.php" class="active">📋 Reports</a>
            <a href="settings.php">⚙️ Settings</a>
            <div class="divider"></div>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>

    <main class="main">
        <div class="page">

            <section class="topbar">
                <div class="welcome-box">
                    <h2>Attendance Report</h2>
                    <p>Filter, search, export, and review attendance records from one place.</p>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div class="title-wrap">
                        <div class="icon-box">📋</div>
                        <div>
                            <h3>Attendance Records</h3>
                            <p>Search attendance by date, student, subject, and status</p>
                        </div>
                    </div>

                    <div class="top-actions">
                        <a href="dashboard.php">Dashboard</a>
                        <a href="mark_attendance.php">Mark Attendance</a>
                    </div>
                </div>

                <form method="GET" class="filters">
                    <div class="field">
                        <label>Date</label>
                        <input type="date" name="attendance_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                    </div>

                    <div class="field">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Name or Roll No" value="<?php echo htmlspecialchars($filter_search); ?>">
                    </div>

                    <div class="field">
                        <label>Subject</label>
                        <select name="subject_id">
                            <option value="">All Subjects</option>
                            <?php if($subjects){ while($sub = mysqli_fetch_assoc($subjects)) { ?>
                                <option value="<?php echo (int)$sub['id']; ?>" <?php echo ($filter_subject == $sub['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sub['subject_name']); ?>
                                </option>
                            <?php } } ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All</option>
                            <option value="Present" <?php echo ($filter_status === 'Present') ? 'selected' : ''; ?>>Present</option>
                            <option value="Absent" <?php echo ($filter_status === 'Absent') ? 'selected' : ''; ?>>Absent</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="view_attendance.php" class="btn btn-secondary">Clear</a>
                    <a href="view_attendance.php?<?php echo $query_string . ($query_string ? '&' : '') . 'export=1'; ?>" class="btn btn-green">Export CSV</a>
                    <a href="dashboard.php" class="btn btn-secondary">Back</a>
                </form>

                <div class="tablewrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Roll No</th>
                                <th>Name</th>
                                <th>Subject</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0) { ?>
                                <?php while($row = $result->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['attendance_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                        <td class="name-cell"><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td>
                                            <span class="subject-badge">
                                                <?php echo htmlspecialchars($row['subject_name']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo strtolower($row['status']) === 'present' ? 'status-present' : 'status-absent'; ?>">
                                                <?php echo htmlspecialchars($row['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="5" class="empty-text">No attendance records found.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="footer-row">
                    <div class="total-box">Total Records: <b><?php echo (int)$total_records; ?></b></div>

                    <div class="pagination">
                        <?php if ($page > 1) { ?>
                            <a href="view_attendance.php?<?php echo $query_string . ($query_string ? '&' : '') . 'page=' . ($page - 1); ?>">Prev</a>
                        <?php } ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                            <?php if ($i == $page) { ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php } else { ?>
                                <a href="view_attendance.php?<?php echo $query_string . ($query_string ? '&' : '') . 'page=' . $i; ?>"><?php echo $i; ?></a>
                            <?php } ?>
                        <?php } ?>

                        <?php if ($page < $total_pages) { ?>
                            <a href="view_attendance.php?<?php echo $query_string . ($query_string ? '&' : '') . 'page=' . ($page + 1); ?>">Next</a>
                        <?php } ?>
                    </div>
                </div>
            </section>

        </div>
    </main>
</div>

<?php
if (isset($stmt_data) && $stmt_data) {
    $stmt_data->close();
}
?>

</body>
</html>