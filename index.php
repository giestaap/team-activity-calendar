<?php
session_start();

// Cek apakah user sudah login (contoh cek session 'user_id')
if (!isset($_SESSION['user_id'])) {
    // Jika belum login, redirect ke halaman login
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Kalender dengan Form & Agenda Hari Ini</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- FullCalendar -->
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.4/index.global.min.css" rel="stylesheet" />
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v5.10.0/css/all.css" crossorigin="anonymous" />

  <!-- Custom CSS -->
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="d-flex justify-content-end align-items-center p-3" style="background:#f8f9fa; border-bottom:1px solid #ddd;">
    <span class="me-3 align-self-center">Halo, <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
    <button id="btn-add-user" class="btn btn-sm btn-outline-success me-3 align-self-center" style="display:none;">Tambah User</button>
    <form action="logout.php" method="POST" style="display:inline;">
      <button type="submit" class="btn btn-sm btn-outline-danger align-self-center">Logout</button>
    </form>
  </div>
  <!-- Modal Tambah User -->
  <div class="modal fade" id="modalAddUser" tabindex="-1" aria-labelledby="modalAddUserLabel" aria-hidden="true">
    <div class="modal-dialog">
      <form id="form-add-user" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalAddUserLabel">Tambah User Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="new-username" class="form-label">Username</label>
            <input type="text" id="new-username" class="form-control" required />
          </div>
          <div class="mb-3">
            <label for="new-password" class="form-label">Password</label>
            <input type="password" id="new-password" class="form-control" required />
          </div>
          <div class="mb-3">
            <label for="new-role" class="form-label">Role</label>
            <select id="new-role" class="form-select" required>
              <option value="" disabled selected>Pilih Role</option>
              <option value="superadmin">Superadmin</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan User</button>
        </div>
      </form>
    </div>
  </div>
  <div id="page-container">
    <!-- Kalender utama -->
    <div id="calendar"></div>

    <!-- Sidebar 1 card: Hari, Tanggal, Agenda Hari Ini, Legend -->
    <div id="legend">
      <div class="info-card">
        <h3 id="today-day">Hari</h3>
        <p id="today-date">Tanggal</p>
        <div class="description" id="today-agenda">Memuat agenda hari ini...</div>
        <hr class="my-4">
        <div class="legend-title fw-bold mb-2">Warna Tim</div>
        <div class="legend-item">
          <div class="legend-color color-team1"></div> Tim 1 (Merah)
        </div>
        <div class="legend-item">
          <div class="legend-color color-team2"></div> Tim 2 (Kuning)
        </div>
        <button id="add-team-btn" class="btn btn-sm btn-outline-primary mt-3">+ Tambah Tim</button>
      </div>
    </div>
  </div>
  <div id="event-form-overlay">
    <form id="event-form">
      <h6 class="fw-bold mb-2">Info Event</h6>
      <div class="mb-2">
        <label for="title" class="form-label">Judul Event</label>
        <input type="text" id="title" class="form-control" required />
      </div>
      <div class="mb-2">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea id="description" class="form-control" rows="3" required></textarea>
      </div>
      <div class="mb-3">
        <label for="team" class="form-label">Pilih Tim</label>
        <select id="team" class="form-select" required>
          <option value="" disabled selected>Pilih Tim</option>
          <option value="team1">Tim 1 (Merah)</option>
          <option value="team2">Tim 2 (Kuning)</option>
        </select>
      </div>

      <h6 class="fw-bold mt-4 mb-2">Waktu Event</h6>
      <div class="mb-2">
        <label for="start" class="form-label">Tanggal & Waktu Mulai</label>
        <input type="datetime-local" id="start" class="form-control" required />
      </div>
      <div class="mb-3">
        <label for="end" class="form-label">Tanggal & Waktu Selesai</label>
        <input type="datetime-local" id="end" class="form-control" required />
      </div>

      <div class="d-flex justify-content-between">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <button type="button" id="cancel-btn" class="btn btn-secondary">Batal</button>
      </div>
    </form>
  </div>
  <div id="edit-event-overlay" style="display:none; position: fixed; top:50%; left:50%; 
    transform: translate(-50%, -50%); background: white; padding: 1.5rem 2rem; 
    border-radius: 8px; box-shadow: 0 6px 24px rgba(0,0,0,0.3); z-index: 10000; max-width: 400px; width: 90vw;">
    <form id="edit-event-form">
      <h6 class="fw-bold mb-3">Edit Agenda</h6>
      <input type="hidden" id="edit-id">
      <div class="mb-2">
        <label for="edit-title" class="form-label">Judul Event</label>
        <input type="text" id="edit-title" class="form-control" required />
      </div>
      <div class="mb-2">
        <label for="edit-description" class="form-label">Deskripsi</label>
        <textarea id="edit-description" class="form-control" rows="3" required></textarea>
      </div>
      <div class="mb-2">
        <label for="edit-team" class="form-label">Pilih Tim</label>
        <select id="edit-team" class="form-select" required></select>
      </div>
      <div class="mb-2">
        <label for="edit-start" class="form-label">Mulai</label>
        <input type="datetime-local" id="edit-start" class="form-control" required />
      </div>
      <div class="mb-3">
        <label for="edit-end" class="form-label">Selesai</label>
        <input type="datetime-local" id="edit-end" class="form-control" required />
      </div>
      <div class="d-flex justify-content-between">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <button type="button" id="delete-event-btn" class="btn btn-danger">Hapus</button>
      </div>
    </form>
  </div>
  <div id="team-form-overlay" style="display:none; position: fixed; top:50%; left:50%; 
    transform: translate(-50%, -50%); background: white; padding: 1.5rem 2rem; 
    border-radius: 8px; box-shadow: 0 6px 24px rgba(0,0,0,0.3); z-index: 10000; max-width: 400px; width: 90vw;">
  <form id="team-form">
    <h6 class="fw-bold mb-3">Tambah Tim Baru</h6>
    <div class="mb-3">
      <label for="team-name" class="form-label">Nama Tim</label>
      <input type="text" id="team-name" class="form-control" placeholder="Contoh: Tim 3" required />
    </div>
    <div class="mb-3">
      <label for="team-color" class="form-label">Warna Tim</label>
      <input 
  type="text" 
  id="team-color" 
  class="form-control" 
  placeholder="#RRGGBB" 
  required 
  pattern="^#([0-9A-Fa-f]{6})$" 
  title="Masukkan kode warna hex, misal #ff0000"
/>
    </div>
    <div class="d-flex justify-content-between">
      <button type="submit" class="btn btn-primary">Simpan</button>
      <button type="button" id="cancel-team-btn" class="btn btn-secondary">Batal</button>
    </div>
  </form>
</div>
<div id="edit-team-overlay" style="display:none; position: fixed; top:50%; left:50%; 
  transform: translate(-50%, -50%); background: white; padding: 1.5rem 2rem; 
  border-radius: 8px; box-shadow: 0 6px 24px rgba(0,0,0,0.3); z-index: 10000; max-width: 400px; width: 90vw;">
  <form id="edit-team-form">
    <h6 class="fw-bold mb-3">Edit Tim</h6>
    <input type="hidden" id="edit-team-id" />
    <div class="mb-3">
      <label for="edit-team-name" class="form-label">Nama Tim</label>
      <input type="text" id="edit-team-name" class="form-control" required />
    </div>
    <div class="mb-3">
      <label for="edit-team-color" class="form-label">Warna Tim</label>
      <input 
        type="text" 
        id="edit-team-color" 
        class="form-control" 
        placeholder="#RRGGBB" 
        required 
        pattern="^#([0-9A-Fa-f]{6})$" />
    </div>
    <div class="d-flex justify-content-between">
      <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      <button type="button" id="delete-team-btn" class="btn btn-danger">Hapus</button>
    </div>
  </form>
</div>

  <!-- Script Library -->
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.4/index.global.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.4/locales/id.global.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  
  <script src="app.js"></script>
  <script>
    window.userRole = "<?php echo $_SESSION['role'] ?? ''; ?>";
  </script>
</body>
</html>
