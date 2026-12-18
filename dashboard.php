<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

/* =========================
   Helpers
========================= */
function safe_count($conn, $sql){
    $res = mysqli_query($conn, $sql);
    return $res ? mysqli_num_rows($res) : 0;
}

/* =========================
   Detect date column
========================= */
$date_col = 'date';

$check1 = mysqli_query($conn, "SHOW COLUMNS FROM attendance LIKE 'date'");
if(!$check1 || mysqli_num_rows($check1) == 0){
    $check2 = mysqli_query($conn, "SHOW COLUMNS FROM attendance LIKE 'attendance_date'");
    if($check2 && mysqli_num_rows($check2) > 0){
        $date_col = 'attendance_date';
    }
}

$today = date('Y-m-d');

/* =========================
   Dashboard counts
========================= */
$total_students = safe_count($conn, "SELECT id FROM students");
$total_classes  = safe_count($conn, "SELECT id FROM classes");
$total_subjects = safe_count($conn, "SELECT id FROM subjects");

$today_present = safe_count($conn, "
    SELECT DISTINCT student_id
    FROM attendance
    WHERE `$date_col`='$today'
    AND status='Present'
");

$today_absent = safe_count($conn, "
    SELECT DISTINCT student_id
    FROM attendance
    WHERE `$date_col`='$today'
    AND status='Absent'
");

$total_today = $today_present + $today_absent;
$present_percent = ($total_today > 0) ? round(($today_present / $total_today) * 100) : 0;

/* =========================
   Subject-wise present chart (Daily Refresh)
========================= */
$sub_labels = [];
$sub_data   = [];

$subQ = mysqli_query($conn, "
    SELECT 
        s.subject_name,
        SUM(
            CASE 
                WHEN a.status='Present' 
                AND DATE(a.`$date_col`) = '$today'
                THEN 1 
                ELSE 0 
            END
        ) AS present_count
    FROM subjects s
    LEFT JOIN attendance a 
        ON a.subject_id = s.id
    GROUP BY s.id, s.subject_name
    ORDER BY present_count DESC
    LIMIT 6
");

if($subQ){
    while($row = mysqli_fetch_assoc($subQ)){
        $sub_labels[] = $row['subject_name'];
        $sub_data[]   = (int)$row['present_count'];
    }
}

if($subQ){
    while($row = mysqli_fetch_assoc($subQ)){
        $sub_labels[] = $row['subject_name'];
        $sub_data[]   = (int)$row['present_count'];
    }
}

/* =========================
   Recent attendance
========================= */
$recent_attendance = mysqli_query($conn, "
    SELECT 
        s.roll_no,
        s.name,
        sub.subject_name,
        a.status,
        a.`$date_col` AS attendance_date
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    JOIN subjects sub ON a.subject_id = sub.id
    ORDER BY a.`$date_col` DESC, a.id DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard • AttendEase</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root{
    --bg:#0b1120;
    --bg2:#111827;
    --sidebar:#0f172a;
    --card:#172033;
    --card2:#1e293b;
    --line:rgba(255,255,255,0.08);
    --text:#f8fafc;
    --muted:#94a3b8;
    --blue:#3b82f6;
    --blue2:#2563eb;
    --green:#22c55e;
    --red:#ef4444;
    --violet:#8b5cf6;
    --shadow:0 14px 30px rgba(0,0,0,0.28);
    --radius:18px;
}

*{
    box-sizing:border-box;
    margin:0;
    padding:0;
}

body{
    font-family:Arial, Helvetica, sans-serif;
    background:linear-gradient(135deg, #0b1120 0%, #111827 100%);
    color:var(--text);
}

.wrapper{
    display:flex;
    min-height:100vh;
}

/* Sidebar */
.sidebar{
    width:220px;
    background:linear-gradient(180deg, #0f172a 0%, #111827 100%);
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
    padding:6px 8px;
}

.logo{
    width:48px;
    height:48px;
    border-radius:14px;

    display:flex;
    align-items:center;
    justify-content:center;

    font-weight:bold;
    font-size:16px;
    color:#7fa6db;

    /* 🔥 Glass effect */
    background: rgba(45, 66, 205, 0.17);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);

    border:1px solid rgba(255,255,255,0.15);

    box-shadow: 
        0 10px 25px rgba(0,0,0,0.4),
        inset 0 1px 0 rgba(41, 28, 222, 0.15);

    transition:0.3s ease;
}

.brand h1{
    font-size:17px;
    color:#fff;
}

.brand p{
    margin-top:2px;
    font-size:11px;
    color:var(--muted);
}

.nav{
    display:flex;
    flex-direction:column;
    gap:6px;
}

.nav a{
    text-decoration:none;
    color:#dbeafe;
    padding:10px 12px;
    border-radius:12px;
    transition:0.25s ease;
    font-size:13px;
    border:1px solid transparent;
    font-weight:600;
}

.nav a:hover{
    background:rgba(255,255,255,0.05);
    border-color:var(--line);
    transform:translateX(3px);
}

.nav a.active{
    background:linear-gradient(135deg, rgba(59,130,246,0.22), rgba(139,92,246,0.15));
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
    margin-left:220px;
    width:calc(100% - 220px);
    padding:14px;
}

/* Welcome */
.topbar{
    margin-bottom:12px;
}

.welcome-box{
    background:linear-gradient(135deg,#0f172a,#1e293b);
    padding:16px 18px;
    border-radius:16px;
    box-shadow:var(--shadow);
    border:1px solid var(--line);
}

.welcome-box h2{
    font-size:20px;
    color:#fff;
    margin-bottom:6px;
}

.live-time{
    font-size:15px;
    color:#e2e8f0;
    font-weight:700;
    margin-bottom:4px;
}

.live-date{
    font-size:13px;
    color:var(--muted);
    font-weight:600;
}

/* KPI */
.kpi-grid{
    display:grid;
    grid-template-columns:repeat(5, 1fr);
    gap:12px;
    margin-bottom:12px;
}

.card{
    background:linear-gradient(180deg, rgba(30,41,59,0.96), rgba(23,32,51,0.96));
    border:1px solid var(--line);
    border-radius:16px;
    padding:14px;
    box-shadow:var(--shadow);
}

.kpi-card{
    transition:0.25s ease;
}

.kpi-card:hover{
    transform:translateY(-3px);
}

.kpi-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
}

.kpi-title{
    font-size:13px;
    color:#fff;
    font-weight:700;
}

.kpi-icon{
    width:38px;
    height:38px;
    border-radius:12px;
    background:rgba(59,130,246,0.15);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:18px;
    border:1px solid rgba(255,255,255,0.06);
}

.kpi-value{
    font-size:34px;
    font-weight:800;
    color:#fff;
    line-height:1;
    margin-bottom:8px;
}

.kpi-text{
    font-size:12px;
    color:var(--muted);
    line-height:1.35;
}

/* Charts */
.charts{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
    margin-bottom:12px;
}

.panel-title{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
}

.panel-title h3{
    font-size:15px;
    color:#fff;
}

.chart-wrap{
    height:250px;
    position:relative;
}

/* Table */
.table-panel{
    margin-top:2px;
}

.table-wrap{
    overflow-x:auto;
}

.recent-table{
    width:100%;
    border-collapse:collapse;
    min-width:620px;
}

.recent-table th,
.recent-table td{
    padding:11px 10px;
    text-align:left;
    font-size:13px;
}

.recent-table th{
    color:#fff;
    background:rgba(255,255,255,0.05);
    border-bottom:1px solid var(--line);
}

.recent-table td{
    color:#e2e8f0;
    border-bottom:1px solid rgba(255,255,255,0.06);
}

.recent-table tr:hover td{
    background:rgba(255,255,255,0.03);
}

.status-badge{
    display:inline-block;
    padding:5px 9px;
    border-radius:999px;
    font-size:11px;
    font-weight:700;
}

.status-present{
    background:rgba(34,197,94,0.15);
    color:#86efac;
    border:1px solid rgba(34,197,94,0.18);
}

.status-absent{
    background:rgba(239,68,68,0.15);
    color:#fca5a5;
    border:1px solid rgba(239,68,68,0.18);
}

.footer{
    margin-top:12px;
    text-align:center;
    color:var(--muted);
    font-size:11px;
    padding-bottom:8px;
}

/* Responsive */
@media (max-width:1200px){
    .kpi-grid{
        grid-template-columns:repeat(3, 1fr);
    }
}

@media (max-width:900px){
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
    }

    .kpi-grid{
        grid-template-columns:repeat(2, 1fr);
    }

    .charts{
        grid-template-columns:1fr;
    }
}

@media (max-width:600px){
    .kpi-grid{
        grid-template-columns:1fr;
    }

    .welcome-box h2{
        font-size:18px;
    }

    .live-time{
        font-size:14px;
    }

    .live-date{
        font-size:12px;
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
            </div>
        </div>

        <nav class="nav">
            <a href="dashboard.php" class="active">🏠 Dashboard</a>
            <a href="add_student.php">➕ Add Student</a>
            <a href="view_students.php">👨‍🎓 View Students</a>
            <a href="mark_attendance.php">📝 Mark Attendance</a>
            <a href="view_attendance.php">📋 Reports</a>
            <a href="settings.php">⚙️ Settings</a>
            <div class="divider"></div>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>

    <main class="main">

        <section class="topbar">
            <div class="welcome-box">
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION['admin']); ?> 👋</h2>
                <div id="liveClock" class="live-time">00:00:00</div>
                <div id="liveDate" class="live-date">Loading date...</div>
            </div>
        </section>

        <section class="kpi-grid">
            <div class="card kpi-card">
                <div class="kpi-top">
                    <div class="kpi-title">Total Students</div>
                    <div class="kpi-icon">👨‍🎓</div>
                </div>
                <div class="kpi-value count" data-target="<?php echo $total_students; ?>">0</div>
                <div class="kpi-text">Registered students</div>
            </div>

            <div class="card kpi-card">
                <div class="kpi-top">
                    <div class="kpi-title">Total Classes</div>
                    <div class="kpi-icon">🏫</div>
                </div>
                <div class="kpi-value count" data-target="<?php echo $total_classes; ?>">0</div>
                <div class="kpi-text">Available classes</div>
            </div>

            <div class="card kpi-card">
                <div class="kpi-top">
                    <div class="kpi-title">Total Subjects</div>
                    <div class="kpi-icon">📚</div>
                </div>
                <div class="kpi-value count" data-target="<?php echo $total_subjects; ?>">0</div>
                <div class="kpi-text">Subjects</div>
            </div>

            <div class="card kpi-card">
                <div class="kpi-top">
                    <div class="kpi-title">Present Today</div>
                    <div class="kpi-icon">✅</div>
                </div>
                <div class="kpi-value count" data-target="<?php echo $today_present; ?>">0</div>
                <div class="kpi-text">
    <?php echo $today_present; ?> out of <?php echo $total_students; ?> students present
</div>
            </div>

            <div class="card kpi-card">
                <div class="kpi-top">
                    <div class="kpi-title">Absent Today</div>
                    <div class="kpi-icon">❌</div>
                </div>
                <div class="kpi-value count" data-target="<?php echo $today_absent; ?>">0</div>
                <div class="kpi-text">
    <?php echo $today_absent; ?> out of <?php echo $total_students; ?> students absent
</div>
            </div>
        </section>

        <section class="charts">
            <div class="card">
                <div class="panel-title">
                    <h3>🎯 Today Present Percentage</h3>
                </div>
                <div class="chart-wrap">
                    <canvas id="donutChart"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="panel-title">
                    <h3>📚 Subject-wise Present </h3>
                </div>
                <div class="chart-wrap">
                    <canvas id="subjectChart"></canvas>
                </div>
            </div>
        </section>

        <section class="card table-panel">
            <div class="panel-title">
                <h3>🕒 Recent Attendance</h3>
            </div>

            <div class="table-wrap">
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($recent_attendance && mysqli_num_rows($recent_attendance) > 0){ ?>
                            <?php while($row = mysqli_fetch_assoc($recent_attendance)){ ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo ($row['status'] === 'Present') ? 'status-present' : 'status-absent'; ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['attendance_date']); ?></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="5" style="text-align:center; color:#94a3b8;">No recent attendance records found.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="footer">AttendEase Dashboard</div>

    </main>
</div>

<script>
/* Count animation */
document.querySelectorAll('.count').forEach(function(el){
    const target = parseInt(el.dataset.target || "0", 10);
    const duration = 700;
    const start = performance.now();

    function update(now){
        const progress = Math.min((now - start) / duration, 1);
        el.textContent = Math.floor(progress * target);
        if(progress < 1){
            requestAnimationFrame(update);
        } else {
            el.textContent = target;
        }
    }
    requestAnimationFrame(update);
});

/* Real-time date and time */
function updateClockAndDate(){
    const now = new Date();

    const time = now.toLocaleTimeString('en-IN', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
    });

    const date = now.toLocaleDateString('en-IN', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric'
    });

    document.getElementById('liveClock').textContent = time;
    document.getElementById('liveDate').textContent = date;
}

updateClockAndDate();
setInterval(updateClockAndDate, 1000);

/* Chart defaults */
Chart.defaults.color = "#cbd5e1";
Chart.defaults.borderColor = "rgba(255,255,255,0.08)";
Chart.defaults.font.family = "Arial, sans-serif";

/* Donut chart */
new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: {
        labels: ['Present', 'Absent'],
        datasets: [{
            data: [<?php echo (int)$today_present; ?>, <?php echo (int)$today_absent; ?>],
            backgroundColor: ['#67e8f9', '#f87171'],
            borderWidth: 0,
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: '#e2e8f0',
                    padding: 12,
                    boxWidth: 10,
                    font: {
                        size: 11
                    }
                }
            }
        }
    }
});

/* Subject bar chart */
const subjectCanvas = document.getElementById('subjectChart').getContext('2d');
const barGradient = subjectCanvas.createLinearGradient(0, 0, 0, 250);
barGradient.addColorStop(0, 'rgba(34,197,94,0.95)');
barGradient.addColorStop(1, 'rgba(22,163,74,0.45)');

new Chart(subjectCanvas, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($sub_labels); ?>,
        datasets: [{
            label: 'Present Count',
            data: <?php echo json_encode($sub_data); ?>,
            backgroundColor: barGradient,
            borderRadius: 8,
            borderSkipped: false,
            maxBarThickness: 34
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: '#e2e8f0',
                    font: {
                        size: 11
                    }
                }
            }
        },
        scales: {
            x: {
                ticks: {
                    color: '#e2e8f0',
                    font: {
                        size: 10
                    }
                },
                grid: {
                    display: false
                }
            },
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0,
                    color: '#e2e8f0',
                    font: {
                        size: 10
                    }
                },
                grid: {
                    color: 'rgba(255,255,255,0.06)'
                }
            }
        }
    }
});
</script>

</body>
</html>