document.addEventListener("DOMContentLoaded", async function () {
  const calendarEl = document.getElementById("calendar");
  const legend = document.querySelector("#legend .info-card");
  const teamSelect = document.getElementById("team");

  // Tampilkan tanggal hari ini tetap seperti biasa
  const dayNames = [
    "Minggu",
    "Senin",
    "Selasa",
    "Rabu",
    "Kamis",
    "Jumat",
    "Sabtu",
  ];
  const now = new Date();
  document.getElementById("today-day").textContent = dayNames[now.getDay()];
  document.getElementById("today-date").textContent = now.toLocaleDateString("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  });

  // Fungsi ambil data tim dari backend
  async function loadTeams() {
    const res = await fetch("teams/get_teams.php");
    const teams = await res.json();

    // Bersihkan legend dan dropdown dulu
    legend.querySelectorAll(".legend-item").forEach((el) => el.remove());
    teamSelect.innerHTML = '<option value="" disabled selected>Pilih Tim</option>';

    teams.forEach((team) => {
      // Tambah legend item
      const legendItem = document.createElement("div");
      legendItem.classList.add("legend-item");

      const colorBox = document.createElement("div");
      colorBox.classList.add("legend-color");
      colorBox.style.backgroundColor = team.color;
      legendItem.appendChild(colorBox);

      legendItem.insertAdjacentText("beforeend", " " + team.name);
      legend.insertBefore(legendItem, document.getElementById("add-team-btn"));

      // Tambah opsi dropdown
      const option = document.createElement("option");
      option.value = team.id;
      option.textContent = team.name;
      teamSelect.appendChild(option);

      legendItem.dataset.id = team.id;
      legendItem.dataset.name = team.name;
      legendItem.dataset.color = team.color;

      legendItem.style.cursor = "pointer";
      legendItem.addEventListener("click", () => {
        if (window.userRole === "superadmin") {
          // Hanya superadmin yang bisa edit tim
          document.getElementById("edit-team-id").value = team.id;
          document.getElementById("edit-team-name").value = team.name;
          document.getElementById("edit-team-color").value = team.color;
          document.getElementById("edit-team-overlay").style.display = "block";
        } else {
          alert("Anda tidak punya akses untuk mengedit tim.");
        }
      });
    });

    return teams;
  }

  // Fungsi ambil data event dari backend
  async function loadEvents() {
    const res = await fetch("events/get_events.php");
    const events = await res.json();
    return events;
  }

  // Fungsi update agenda hari ini di sidebar
  function updateAgendaForToday(events) {
    const today = new Date().toISOString().split("T")[0];
    const todayAgenda = events.filter((ev) => ev.start.startsWith(today));
    const box = document.getElementById("today-agenda");

    if (todayAgenda.length > 0) {
      box.innerHTML = "<strong>Agenda hari ini:</strong><br>";
      todayAgenda.forEach((ev) => {
        const time = new Date(ev.start).toLocaleTimeString("id-ID", {
          hour: "2-digit",
          minute: "2-digit",
        });
        box.innerHTML += `<span class="dot me-1" style="background-color: ${
          ev.teamColor || ev.team_color || "#3788d8"
        }"></span> <b>${ev.title}</b> – ${time}<br>`;
      });
    } else {
      box.innerHTML = "<em>Tidak ada agenda hari ini.</em>";
    }
  }

  // Mulai inisialisasi setelah data load
  const teams = await loadTeams();
  const events = await loadEvents();

  // Simpan teams dan events global untuk akses lain
  window.teams = teams;
  window.events = events;

  // Inisialisasi calendar FullCalendar
  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: "dayGridMonth",
    locale: "id",
    height: "auto",
    buttonText: {
      today: "Hari ini",
      month: "Bulan",
      week: "Minggu",
      day: "Hari",
      list: "Agenda",
    },
    headerToolbar: {
      left: "prev,next today",
      center: "title",
      right: "dayGridMonth,timeGridWeek,timeGridDay,listWeek",
    },
    selectable: true,
    events: events.map((ev) => ({
      id: ev.id,
      title: ev.title,
      start: ev.start,
      end: ev.end,
      backgroundColor: ev.team_color, // 🔥 ambil warna dari DB
      borderColor: ev.team_color,
      textColor: "#fff",
      extendedProps: {
        description: ev.description,
        team_id: ev.team_id,
      },
    })),
    eventContent: function (arg) {
      // Buat elemen span hanya berisi judul
      return { html: `<div>${arg.event.title}</div>` };
    },
    eventDidMount: function(info) {
  info.el.style.backgroundColor = info.event.backgroundColor;
  info.el.style.padding = "4px 8px";
  info.el.style.color = "#fff";
  info.el.style.borderRadius = "4px";

  const title = info.event.title || "Tidak ada judul";
  const description = info.event.extendedProps.description || "Tidak ada deskripsi";
  const start = info.event.start ? info.event.start.toLocaleString("id-ID", { dateStyle: "medium", timeStyle: "short" }) : "-";
  const end = info.event.end ? info.event.end.toLocaleString("id-ID", { dateStyle: "medium", timeStyle: "short" }) : "-";
  const teamName = window.teams.find(team => team.id == info.event.extendedProps.team_id)?.name || "Tidak diketahui";

  const tooltipContent = `
    <div>
      <em>Penjemputan: ${title}</em><br/>
      <em>Tujuan: ${description}</em><br/>
      <small>Mulai: ${start}</small><br/>
      <small>Selesai: ${end}</small><br/>
      <small>Tim: ${teamName}</small>
    </div>
  `;

  // Set atribut khusus Bootstrap tooltip, hapus title agar tooltip browser tidak muncul
  info.el.setAttribute('data-bs-toggle', 'tooltip');
  info.el.setAttribute('data-bs-html', 'true');
  info.el.setAttribute('data-bs-original-title', tooltipContent);
  info.el.removeAttribute('title');

  // Inisialisasi Bootstrap tooltip dengan styling khusus
  new bootstrap.Tooltip(info.el, {
    customClass: 'custom-tooltip'  // kelas CSS untuk kustomisasi tooltip
  });
},

    select: function (info) {
      if (window.userRole === "admin") {
        alert("Anda hanya bisa melihat event, tidak dapat menambah event.");
        calendar.unselect(); // hilangkan seleksi tanggal supaya tidak ngeblok UI
        return;
      }
      // Untuk superadmin dan lainnya tetap tampilkan form
      document.getElementById("event-form-overlay").classList.add("active");
      const defaultTimeStart = "T08:00";
      const defaultTimeEnd = "T09:00";
      document.getElementById("start").value = info.startStr + defaultTimeStart;
      document.getElementById("end").value = info.startStr + defaultTimeEnd;
      document.getElementById("team").value = "";
    },
    eventClick: async function (info) {
      const eventId = info.event.id;

      try {
        const res = await fetch(`events/get_event_by_id.php?id=${eventId}`);
        const ev = await res.json();

        if (ev.error) {
          alert("Gagal mengambil data event: " + ev.error);
          return;
        }

        if (window.userRole === "admin") {
          // Tampilkan modal read-only (buat modal baru di HTML kamu)
          showReadOnlyEventModal(ev);
        } else if (window.userRole === "superadmin") {
          // Kosongkan dan isi ulang dropdown tim
          const editTeamSelect = document.getElementById("edit-team");
          editTeamSelect.innerHTML = "";
          window.teams.forEach((team) => {
            const option = document.createElement("option");
            option.value = team.id;
            option.textContent = team.name;
            editTeamSelect.appendChild(option);
          });

          // Isi form dengan data dari database
          document.getElementById("edit-id").value = ev.id;
          document.getElementById("edit-title").value = ev.title;
          document.getElementById("edit-description").value = ev.description;
          document.getElementById("edit-start").value = ev.start;
          document.getElementById("edit-end").value = ev.end;
          document.getElementById("edit-team").value = ev.team_id;

          document.getElementById("edit-event-overlay").style.display = "block";
        }
      } catch (err) {
        console.error("Error saat ambil event:", err);
        alert("Terjadi kesalahan saat mengambil data event.");
      }
    },
  });

  calendar.render();
  updateAgendaForToday(events);

  // Event handler tambah tim
  document.getElementById("team-form").onsubmit = async (e) => {
    e.preventDefault();

    const name = document.getElementById("team-name").value.trim();
    const color = document.getElementById("team-color").value.trim();
    const hexColorRegex = /^#([0-9A-Fa-f]{6})$/;

    if (!hexColorRegex.test(color)) {
      alert("Kode warna tidak valid. Gunakan format hex seperti #ff0000.");
      return;
    }
    if (!name) {
      alert("Nama tim wajib diisi");
      return;
    }

    const res = await fetch("teams/add_team.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ name, color }),
    });
    const data = await res.json();
    if (data.success) {
      alert("Tim berhasil ditambahkan");
      await loadTeams(); // refresh legend dan dropdown
      document.getElementById("team-form-overlay").style.display = "none";
      document.getElementById("team-form").reset();
    } else {
      alert("Gagal tambah tim: " + (data.error || "Error tidak diketahui"));
    }
  };

  // Event handler batal tambah tim
  document.getElementById("cancel-team-btn").addEventListener("click", () => {
    document.getElementById("team-form-overlay").style.display = "none";
    document.getElementById("team-form").reset();
  });

  // Event handler batal form event
  document.getElementById("cancel-btn").onclick = () => {
    document.getElementById("event-form-overlay").classList.remove("active");
  };

  // Event handler tambah event
  document.getElementById("event-form").onsubmit = async (e) => {
    e.preventDefault();

    const title = document.getElementById("title").value.trim();
    const description = document.getElementById("description").value.trim();
    const teamId = document.getElementById("team").value;
    const start = document.getElementById("start").value;
    const end = document.getElementById("end").value;

    if (!teamId) {
      alert("Pilih tim terlebih dahulu");
      return;
    }

    const res = await fetch("events/add_event.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ title, description, team_id: teamId, start, end }),
    });
    const data = await res.json();
    if (data.success) {
      alert("Event berhasil ditambahkan");
      // Reload event dari backend agar kalender update akurat
      const updatedEvents = await loadEvents();

      calendar.removeAllEvents();
      updatedEvents.forEach((ev) => {
        calendar.addEvent({
          id: ev.id,
          title: ev.title,
          start: ev.start,
          end: ev.end,
          backgroundColor: ev.team_color,
          borderColor: ev.team_color,
          textColor: "#fff",
          extendedProps: { description: ev.description, team_id: ev.team_id },
        });
      });

      updateAgendaForToday(updatedEvents);
      document.getElementById("event-form-overlay").classList.remove("active");
      document.getElementById("event-form").reset();
    } else {
      alert("Gagal tambah event: " + (data.error || "Error tidak diketahui"));
    }
  };

  // Submit Edit Event
  document.getElementById("edit-event-form").onsubmit = async (e) => {
    e.preventDefault();
    const id = document.getElementById("edit-id").value;
    const title = document.getElementById("edit-title").value;
    const description = document.getElementById("edit-description").value;
    const start = document.getElementById("edit-start").value;
    const end = document.getElementById("edit-end").value;
    const team_id = document.getElementById("edit-team").value;

    const res = await fetch("events/edit_event.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id, title, description, start, end, team_id }),
    });
    const data = await res.json();
    if (data.success) {
      alert("Event berhasil diperbarui");
      location.reload();
    } else {
      alert("Gagal memperbarui: " + data.error);
    }
  };

  // Hapus Event
  document.getElementById("delete-event-btn").onclick = async () => {
    const id = document.getElementById("edit-id").value;
    if (confirm("Yakin ingin menghapus event ini?")) {
      const res = await fetch("events/delete_event.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id }),
      });
      const data = await res.json();
      if (data.success) {
        alert("Event dihapus");
        location.reload();
      } else {
        alert("Gagal hapus: " + data.error);
      }
    }
  };

  // Edit Tim Form Submit
  document.getElementById("edit-team-form").onsubmit = async (e) => {
    e.preventDefault();

    const id = document.getElementById("edit-team-id").value;
    const name = document.getElementById("edit-team-name").value.trim();
    const color = document.getElementById("edit-team-color").value.trim();

    const res = await fetch("teams/edit_team.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id, name, color }),
    });

    const data = await res.json();
    if (data.success) {
      alert("Tim berhasil diperbarui");
      document.getElementById("edit-team-overlay").style.display = "none";
      await loadTeams();
    } else {
      alert("Gagal update tim: " + data.error);
    }
  };

  // Hapus Tim
  document.getElementById("delete-team-btn").onclick = async () => {
    const id = document.getElementById("edit-team-id").value;
    if (!confirm("Yakin ingin menghapus tim ini?")) return;

    const res = await fetch("teams/delete_team.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id }),
    });

    const data = await res.json();
    if (data.success) {
      alert("Tim berhasil dihapus");
      document.getElementById("edit-team-overlay").style.display = "none";
      await loadTeams();
    } else {
      alert("Gagal hapus tim: " + data.error);
    }
  };

  // Tombol tambah tim
  document.getElementById("add-team-btn").addEventListener("click", () => {
    document.getElementById("team-form-overlay").style.display = "block";
  });

  // Tombol batal tambah tim
  document.getElementById("cancel-team-btn").addEventListener("click", () => {
    document.getElementById("team-form-overlay").style.display = "none";
    document.getElementById("team-form").reset();
  });

  // Pembatasan akses userRole admin
  if (userRole === "admin") {
    // Sembunyikan tombol tambah tim
    const addTeamBtn = document.getElementById("add-team-btn");
    if (addTeamBtn) addTeamBtn.style.display = "none";

    // Sembunyikan tombol submit di form event
    const eventForm = document.getElementById("event-form-overlay");
    if (eventForm) {
      const saveBtn = eventForm.querySelector('button[type="submit"]');
      if (saveBtn) saveBtn.style.display = "none";
    }

    // Saat klik event, jangan tampilkan form edit/hapus
    calendar.setOption("eventClick", function () {
      alert("Anda hanya bisa melihat event, tidak dapat mengedit.");
    });
  }

  // Setup modal tambah user khusus superadmin
  const btnAddUser = document.getElementById("btn-add-user");
  if (window.userRole === "superadmin" && btnAddUser) {
    btnAddUser.style.display = "inline-block";

    const modalAddUser = new bootstrap.Modal(document.getElementById("modalAddUser"));
    const formAddUser = document.getElementById("form-add-user");

    btnAddUser.addEventListener("click", () => {
      modalAddUser.show();
    });

    formAddUser.addEventListener("submit", async (e) => {
      e.preventDefault();

      const username = document.getElementById("new-username").value.trim();
      const password = document.getElementById("new-password").value;
      const role = document.getElementById("new-role").value;

      if (!username || !password || !role) {
        alert("Semua field wajib diisi!");
        return;
      }

      try {
        const res = await fetch("users/add_user.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ username, password, role }),
        });
        const data = await res.json();

        if (data.success) {
          alert("User berhasil ditambahkan!");
          modalAddUser.hide();
          formAddUser.reset();
        } else {
          alert("Gagal menambahkan user: " + (data.error || "Error tidak diketahui"));
        }
      } catch (err) {
        alert("Terjadi kesalahan: " + err.message);
      }
    });
  }
});
