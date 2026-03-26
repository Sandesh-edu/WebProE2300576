<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('provider');

$provider_id   = (int)$_SESSION['provider_id'];
$provider_name = $_SESSION['provider_name'] ?? 'Provider';

$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$where  = ['c.provider_id = ?'];
$params = [$provider_id];
if (!empty($search))        { $where[] = 'c.title LIKE ?'; $params[] = '%'.$search.'%'; }
if (!empty($status_filter)) { $where[] = 'c.status = ?';  $params[] = $status_filter; }
$wsql = 'WHERE '.implode(' AND ',$where);

// Handle DELETE via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['course_action'] ?? '') === 'delete') {
    $cid = (int)($_POST['course_id'] ?? 0);
    if ($cid > 0) {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id=? AND provider_id=?");
        $stmt->execute([$cid, $provider_id]);
    }
    header('Location: managecourses.php?msg=Course+deleted+successfully');
    exit;
}

// Handle CREATE via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['course_action'] ?? '') === 'create') {
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = trim($_POST['category']    ?? '');
    $duration    = (int)($_POST['duration_hrs'] ?? 0);
    $price       = (float)($_POST['price']    ?? 0);
    $mode        = $_POST['mode']             ?? 'online';
    $status_val  = $_POST['status']           ?? 'draft';
    if (!empty($title)) {
        $stmt = $pdo->prepare("INSERT INTO courses (provider_id,title,description,category,duration_hrs,price,mode,status) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$provider_id,$title,$description,$category,$duration,$price,$mode,$status_val]);
        header('Location: managecourses.php?msg='.urlencode("Course \"$title\" created!"));
        exit;
    }
}

// Handle EDIT via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['course_action'] ?? '') === 'edit') {
    $cid         = (int)($_POST['course_id'] ?? 0);
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = trim($_POST['category']    ?? '');
    $duration    = (int)($_POST['duration_hrs'] ?? 0);
    $price       = (float)($_POST['price']    ?? 0);
    $mode        = $_POST['mode']             ?? 'online';
    $status_val  = $_POST['status']           ?? 'draft';
    if (!empty($title) && $cid > 0) {
        $stmt = $pdo->prepare("UPDATE courses SET title=?,description=?,category=?,duration_hrs=?,price=?,mode=?,status=? WHERE course_id=? AND provider_id=?");
        $stmt->execute([$title,$description,$category,$duration,$price,$mode,$status_val,$cid,$provider_id]);
        header('Location: managecourses.php?msg='.urlencode("Course \"$title\" updated!"));
        exit;
    }
}

// Fetch courses
$stmt = $pdo->prepare("
    SELECT c.course_id, c.title, c.category, c.price, c.status, c.mode,
           c.duration_hrs, c.description, c.created_at,
           COUNT(e.enrolment_id) AS enrolment_count
    FROM courses c
    LEFT JOIN enrolments e ON e.course_id=c.course_id AND e.status='confirmed'
    $wsql
    GROUP BY c.course_id
    ORDER BY c.created_at DESC
");
$stmt->execute($params);
$courses = $stmt->fetchAll();
$total_courses = count($courses);

$flash = $_GET['msg'] ?? '';
$categories = ['Development','Data Science','Design','Business','Marketing','Finance','Language','Agriculture','Technology','Vocational','Healthcare'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Courses - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
  <style>
    .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center}
    .modal-overlay.open{display:flex}
    .modal-box{background:white;border-radius:20px;padding:32px;width:100%;max-width:540px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.2)}
  </style>
</head>
<body>
<aside class="sidebar" id="mainSidebar">
  <div class="sidebar-brand">
    <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-9 h-9 rounded-lg object-cover flex-shrink-0">
    <div>
      <p class="text-white text-sm font-bold mb-0 leading-tight">EduSkill EMS</p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Provider Portal</p>
    </div>
  </div>
  <nav class="py-3 flex-1">
    <a href="providerdashboard.php"   class="nav-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
    <a href="managecourses.php"       class="nav-item active"><i class="fas fa-book-open"></i><span>Manage Courses</span></a>
    <a href="../action/settings.php"  class="nav-item"><i class="fas fa-cog"></i><span>Settings</span></a>
    <a href="../validation/logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
  </nav>
  <div class="sidebar-user">
    <img src="../assets/images/profile1.png" alt="P" style="width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0">
    <div>
      <p class="text-white text-sm font-semibold mb-0"><?= htmlspecialchars($provider_name) ?></p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Training Provider</p>
    </div>
  </div>
</aside>

<main class="main-content">
  <!-- Top bar -->
  <header style="background:white;border-bottom:1px solid #e2e8f0;height:64px;display:flex;align-items:center;padding:0 2rem;position:sticky;top:0;z-index:100">
    <button onclick="document.getElementById('mainSidebar').classList.toggle('show')" class="lg:hidden mr-4 p-2 rounded-lg text-gray-500 hover:bg-gray-100">
      <i class="fas fa-bars"></i>
    </button>
    <nav style="font-size:13px;color:#94a3b8">
      <a href="providerdashboard.php" style="color:#94a3b8;text-decoration:none">Dashboard</a>
      <span class="mx-2">/</span>
      <span style="color:#134e4a;font-weight:600">Manage Courses</span>
    </nav>
    <div class="ml-auto">
      <img src="../assets/images/profile1.png" alt="P" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
    </div>
  </header>

  <div class="container-fluid px-4 py-4">

    <!-- Flash -->
    <?php if ($flash): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4" style="background:#f0fdfa;border:1px solid #99f6e4;color:#0f766e;border-radius:12px;padding:12px 16px">
      <i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <!-- Page header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
      <div>
        <h1 class="h4 fw-bold mb-0" style="color:#134e4a">Manage Courses</h1>
        <p class="text-muted mb-0 small"><?= $total_courses ?> course<?= $total_courses!=1?'s':'' ?> total</p>
      </div>
      <button onclick="openCreateModal()" class="btn text-white fw-semibold d-flex align-items-center gap-2" style="background:#0f766e;border-radius:12px;padding:10px 20px">
        <i class="fas fa-plus"></i> Create New Course
      </button>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
      <div class="card-body py-3">
        <form method="GET" action="managecourses.php" class="row g-3">
          <div class="col-md-7">
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
              <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                class="form-control border-start-0 bg-light" placeholder="Search by course title...">
            </div>
          </div>
          <div class="col-md-3">
            <select name="status" class="form-select bg-light" onchange="this.form.submit()">
              <option value=""           <?= $status_filter===''          ?'selected':''?>>All Status</option>
              <option value="published"  <?= $status_filter==='published' ?'selected':''?>>Published</option>
              <option value="draft"      <?= $status_filter==='draft'     ?'selected':''?>>Draft</option>
              <option value="archived"   <?= $status_filter==='archived'  ?'selected':''?>>Archived</option>
            </select>
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn w-100 text-white" style="background:#0f766e;border-radius:10px">Search</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Courses table -->
    <div class="card border-0 shadow-sm" style="border-radius:12px;overflow:hidden">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0" style="min-width:700px">
            <thead style="background:#f8fafc">
              <tr>
                <th class="px-4 py-3 text-xs text-uppercase text-muted fw-semibold" style="letter-spacing:.5px">Course</th>
                <th class="px-4 py-3 text-xs text-uppercase text-muted fw-semibold">Category</th>
                <th class="px-4 py-3 text-xs text-uppercase text-muted fw-semibold">Price</th>
                <th class="px-4 py-3 text-xs text-uppercase text-muted fw-semibold">Enrolments</th>
                <th class="px-4 py-3 text-xs text-uppercase text-muted fw-semibold">Status</th>
                <th class="px-4 py-3 text-xs text-uppercase text-muted fw-semibold">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($courses)): ?>
              <tr><td colspan="6" class="text-center py-5 text-muted">
                <i class="fas fa-book-open fa-2x mb-3 d-block" style="color:#e2e8f0"></i>
                <?= $search ? 'No courses match your search.' : 'No courses yet. Create your first course!' ?>
              </td></tr>
              <?php else: ?>
              <?php foreach ($courses as $c):
                $sc = ['published'=>['#dcfce7','#16a34a','Published'],'draft'=>['#fef3c7','#d97706','Draft'],'archived'=>['#f1f5f9','#64748b','Archived']];
                [$sbg,$sfg,$slbl] = $sc[$c['status']] ?? ['#f1f5f9','#64748b',ucfirst($c['status'])];
              ?>
              <tr>
                <td class="px-4 py-3">
                  <p class="fw-semibold mb-0 small" style="color:#134e4a"><?= htmlspecialchars($c['title']) ?></p>
                  <p class="text-muted mb-0" style="font-size:11px">
                    <?= $c['duration_hrs'] ? $c['duration_hrs'].'h · ' : '' ?><?= ucfirst($c['mode']) ?>
                  </p>
                </td>
                <td class="px-4 py-3">
                  <span class="badge" style="background:#f0fdfa;color:#0f766e;border-radius:20px;font-size:11px">
                    <?= htmlspecialchars($c['category'] ?: '—') ?>
                  </span>
                </td>
                <td class="px-4 py-3 fw-semibold small" style="color:#134e4a">
                  <?= $c['price']>0 ? 'RM '.number_format($c['price'],2) : 'Free' ?>
                </td>
                <td class="px-4 py-3">
                  <span class="badge bg-light text-dark"><?= $c['enrolment_count'] ?></span>
                </td>
                <td class="px-4 py-3">
                  <span class="badge" style="background:<?= $sbg ?>;color:<?= $sfg ?>;border-radius:20px;padding:4px 12px;font-size:11px">
                    <?= $slbl ?>
                  </span>
                </td>
                <td class="px-4 py-3">
                  <button onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)"
                    class="btn btn-sm me-1" style="border:1px solid #e2e8f0;border-radius:8px;font-size:12px">
                    <i class="fas fa-edit me-1"></i>Edit
                  </button>
                  <button onclick="confirmDelete(<?= $c['course_id'] ?>, '<?= addslashes(htmlspecialchars($c['title'])) ?>')"
                    class="btn btn-sm" style="border:1px solid #fee2e2;color:#dc2626;border-radius:8px;font-size:12px">
                    <i class="fas fa-trash me-1"></i>Delete
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</main>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="createModal" onclick="if(event.target===this)closeModal('createModal')">
  <div class="modal-box">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h5 class="fw-bold mb-0" style="color:#134e4a">Create New Course</h5>
      <button onclick="closeModal('createModal')" class="btn btn-sm btn-light rounded-circle" style="width:32px;height:32px;padding:0">×</button>
    </div>
    <form method="POST" action="managecourses.php">
      <input type="hidden" name="course_action" value="create">
      <?= courseFormFields($categories) ?>
      <div class="d-flex gap-2 mt-4">
        <button type="button" onclick="closeModal('createModal')" class="btn flex-1 border">Cancel</button>
        <button type="submit" class="btn text-white flex-1" style="background:#0f766e;border-radius:10px"><i class="fas fa-plus me-1"></i>Create Course</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal" onclick="if(event.target===this)closeModal('editModal')">
  <div class="modal-box">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h5 class="fw-bold mb-0" style="color:#134e4a">Edit Course</h5>
      <button onclick="closeModal('editModal')" class="btn btn-sm btn-light rounded-circle" style="width:32px;height:32px;padding:0">×</button>
    </div>
    <form method="POST" action="managecourses.php" id="editForm">
      <input type="hidden" name="course_action" value="edit">
      <input type="hidden" name="course_id"     id="edit_course_id">
      <?= courseFormFields($categories, true) ?>
      <div class="d-flex gap-2 mt-4">
        <button type="button" onclick="closeModal('editModal')" class="btn flex-1 border">Cancel</button>
        <button type="submit" class="btn text-white flex-1" style="background:#0f766e;border-radius:10px"><i class="fas fa-save me-1"></i>Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- DELETE FORM (hidden) -->
<form method="POST" action="managecourses.php" id="deleteForm">
  <input type="hidden" name="course_action" value="delete">
  <input type="hidden" name="course_id"     id="delete_course_id">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openCreateModal() { document.getElementById('createModal').classList.add('open'); document.body.style.overflow='hidden'; }
function closeModal(id)    { document.getElementById(id).classList.remove('open');         document.body.style.overflow=''; }
document.addEventListener('keydown', e => { if(e.key==='Escape'){closeModal('createModal');closeModal('editModal');} });

function openEditModal(course) {
  document.getElementById('edit_course_id').value         = course.course_id;
  document.getElementById('edit_title').value             = course.title        || '';
  document.getElementById('edit_description').value       = course.description  || '';
  document.getElementById('edit_category').value          = course.category     || '';
  document.getElementById('edit_duration_hrs').value      = course.duration_hrs || '';
  document.getElementById('edit_price').value             = course.price        || '0';
  document.getElementById('edit_mode').value              = course.mode         || 'online';
  document.getElementById('edit_status').value            = course.status       || 'draft';
  document.getElementById('editModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function confirmDelete(id, title) {
  if (confirm('Delete "' + title + '"?\nThis cannot be undone.')) {
    document.getElementById('delete_course_id').value = id;
    document.getElementById('deleteForm').submit();
  }
}
</script>
</body>
</html>
<?php
function courseFormFields(array $cats, bool $edit = false): string {
    $p = $edit ? 'edit_' : '';
    $modes = ['online'=>'Online','physical'=>'Physical','hybrid'=>'Hybrid'];
    $statuses = ['draft'=>'Draft','published'=>'Published','archived'=>'Archived'];
    $cat_opts = '<option value="">-- Select --</option>';
    foreach ($cats as $c) $cat_opts .= '<option value="'.htmlspecialchars($c).'" '.($edit?'':'').'>'.htmlspecialchars($c).'</option>';
    $mode_opts = '';
    foreach ($modes as $v=>$l) $mode_opts .= '<option value="'.$v.'">'.$l.'</option>';
    $status_opts = '';
    foreach ($statuses as $v=>$l) $status_opts .= '<option value="'.$v.'">'.$l.'</option>';

    return <<<HTML
<div class="mb-3">
  <label class="form-label fw-semibold small">Course Title <span class="text-danger">*</span></label>
  <input type="text" name="title" id="{$p}title" required placeholder="e.g. Introduction to Python" class="form-control">
</div>
<div class="mb-3">
  <label class="form-label fw-semibold small">Description</label>
  <textarea name="description" id="{$p}description" rows="3" class="form-control" placeholder="What will learners gain from this course?"></textarea>
</div>
<div class="row g-3 mb-3">
  <div class="col-6">
    <label class="form-label fw-semibold small">Category</label>
    <select name="category" id="{$p}category" class="form-select">$cat_opts</select>
  </div>
  <div class="col-6">
    <label class="form-label fw-semibold small">Mode</label>
    <select name="mode" id="{$p}mode" class="form-select">$mode_opts</select>
  </div>
</div>
<div class="row g-3 mb-3">
  <div class="col-6">
    <label class="form-label fw-semibold small">Duration (hours)</label>
    <input type="number" name="duration_hrs" id="{$p}duration_hrs" min="1" placeholder="e.g. 20" class="form-control">
  </div>
  <div class="col-6">
    <label class="form-label fw-semibold small">Price (RM)</label>
    <input type="number" name="price" id="{$p}price" min="0" step="0.01" placeholder="0.00 for free" class="form-control">
  </div>
</div>
<div class="mb-0">
  <label class="form-label fw-semibold small">Status</label>
  <select name="status" id="{$p}status" class="form-select">$status_opts</select>
</div>
HTML;
}
?>