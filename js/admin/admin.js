// ================================
// TANGGAL DAN WAKTU
// ================================

function updateDateTime() {
    const dateElement = document.getElementById('current-date');
    const timeElement = document.getElementById('current-time');

    const now = new Date();

    if (dateElement) {
        dateElement.textContent = now.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }

    if (timeElement) {
        timeElement.textContent = now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        });
    }
}

updateDateTime();

setInterval(updateDateTime, 1000);


document.addEventListener("DOMContentLoaded", function () {

    // ================================
    // TAB BARANG
    // ================================

    const tabButtons = document.querySelectorAll(".tab-button");
    const tabContents = document.querySelectorAll(".tab-content");

    tabButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const targetTab = button.dataset.tab;

            tabButtons.forEach(function (item) {
                item.classList.remove("active");
            });

            tabContents.forEach(function (content) {
                content.classList.remove("active");
            });

            button.classList.add("active");

            const targetContent = document.getElementById(targetTab);

            if (targetContent) {
                targetContent.classList.add("active");
            }

        });

    });


    // ================================
    // MODAL BARANG
    // ================================

    const detailModal = document.getElementById("detailModal");
    const editModal = document.getElementById("editModal");

    const closeButtons = document.querySelectorAll(".modal-close");

    function openModal(modal) {
        if (modal) {
            modal.classList.add("show");
        }
    }

    function closeModal(modal) {
        if (modal) {
            modal.classList.remove("show");
        }
    }

    closeButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            closeModal(detailModal);
            closeModal(editModal);

        });

    });

    [detailModal, editModal].forEach(function (modal) {

        if (!modal) return;

        modal.addEventListener("click", function (event) {

            if (event.target === modal) {
                closeModal(modal);
            }

        });

    });


    // ================================
    // DETAIL BARANG
    // ================================

    const detailButtons = document.querySelectorAll(
        "#tab-barang .detail-btn, #tab-request .detail-btn"
    );

    detailButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const barang = JSON.parse(button.dataset.detail);

            document.getElementById("detailNama").textContent =
                barang.nama_barang || "-";

            document.getElementById("detailKategori").textContent =
                barang.kategori || "-";

            document.getElementById("detailLokasi").textContent =
                barang.lokasi || "-";

            document.getElementById("detailTanggalDitemukan").textContent =
                barang.tanggal_ditemukan || "-";

            document.getElementById("detailTanggalUpload").textContent =
                barang.created_at || "-";

            document.getElementById("detailDeskripsi").textContent =
                barang.deskripsi || "Tidak ada deskripsi.";

            // Foto barang
            const detailImage = document.getElementById("detailImage");

            if (detailImage) {

                detailImage.innerHTML = "";

                if (barang.foto) {

                    const namaFoto = barang.foto.split(/[\\/]/).pop();

                    const image = document.createElement("img");

                    image.src = "../uploads/barang/" +
                        encodeURIComponent(namaFoto);

                    image.alt = barang.nama_barang || "Foto barang";

                    image.onerror = function () {
                        detailImage.innerHTML =
                            '<i class="fa-solid fa-image"></i>';
                    };

                    detailImage.appendChild(image);

                } else {

                    detailImage.innerHTML =
                        '<i class="fa-solid fa-image"></i>';

                }

            }

            // Informasi pengunggah
            const uploader = document.getElementById("detailUploader");

            if (barang.nama_pengunggah) {

                uploader.style.display = "block";

                document.getElementById("uploaderNama").textContent =
                    barang.nama_pengunggah;

                const fotoUploader = document.getElementById("uploaderFoto");

                if (barang.foto_pengunggah) {

                    fotoUploader.src = "../" + barang.foto_pengunggah;

                } else {

                    fotoUploader.removeAttribute("src");

                }

            } else {

                uploader.style.display = "none";

            }

            openModal(detailModal);

        });

    });


    // ================================
    // EDIT BARANG
    // ================================

    const editButtons = document.querySelectorAll(".edit-btn");

    editButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const barang = JSON.parse(button.dataset.edit);

            document.getElementById("editId").value =
                barang.id || "";

            document.getElementById("editNama").value =
                barang.nama_barang || "";

            document.getElementById("editKategori").value =
                barang.kategori || "";

            document.getElementById("editLokasi").value =
                barang.lokasi || "";

            document.getElementById("editTanggal").value =
                barang.tanggal_ditemukan || "";

            document.getElementById("editDeskripsi").value =
                barang.deskripsi || "";

            openModal(editModal);

        });

    });


    // ================================
    // TUTUP MODAL DENGAN ESCAPE
    // ================================

    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {

            closeModal(detailModal);
            closeModal(editModal);

        }

    });

});


// ================================
// MENJAGA TAB AKTIF
// ================================

document.addEventListener("DOMContentLoaded", function () {

    const tabButtons = document.querySelectorAll(".tab-button");
    const tabContents = document.querySelectorAll(".tab-content");

    const url = new URL(window.location.href);
    const savedTab = url.searchParams.get("tab");

    if (savedTab) {

        const savedButton = document.querySelector(
            `.tab-button[data-tab="${savedTab}"]`
        );

        const savedContent = document.getElementById(savedTab);

        if (savedButton && savedContent) {

            tabButtons.forEach(function (item) {
                item.classList.remove("active");
            });

            tabContents.forEach(function (item) {
                item.classList.remove("active");
            });

            savedButton.classList.add("active");
            savedContent.classList.add("active");

        }

    }

    tabButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const targetTab = this.dataset.tab;

            tabButtons.forEach(function (item) {
                item.classList.remove("active");
            });

            tabContents.forEach(function (item) {
                item.classList.remove("active");
            });

            this.classList.add("active");

            const targetContent = document.getElementById(targetTab);

            if (targetContent) {
                targetContent.classList.add("active");
            }

            const currentUrl = new URL(window.location.href);

            currentUrl.searchParams.set("tab", targetTab);

            window.history.replaceState({}, "", currentUrl);

        });

    });

});


// ================================
// VALIDASI PROFILE
// ================================

document.addEventListener("DOMContentLoaded", function () {

    const profileForm = document.getElementById("profileForm");

    if (!profileForm) {
        return;
    }

    profileForm.addEventListener("submit", function (event) {

        const namaInput = profileForm.querySelector('input[name="nama"]');
        const nama = namaInput.value.trim();

        if (nama === "") {

            event.preventDefault();

            alert("Nama tidak boleh kosong.");

            namaInput.focus();

        }

    });

});


// ================================
// KONFIRMASI CLAIM
// ================================

document.addEventListener("DOMContentLoaded", function () {

    const forms = document.querySelectorAll(".claim-action-form");

    forms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const pesan = form.dataset.confirm;

            if (!confirm(pesan)) {
                event.preventDefault();
            }

        });

    });

});


// ================================
// ALASAN PENOLAKAN
// ================================

document.addEventListener("DOMContentLoaded", function () {

    const alasanPenolakanModal = document.getElementById("alasanPenolakanModal");
    const idRequestDitolak = document.getElementById("idRequestDitolak");
    const alasanPenolakan = document.getElementById("alasanPenolakan");

    const closeButton = document.getElementById("closeAlasanPenolakan");
    const cancelButton = document.getElementById("batalAlasanPenolakan");
    const formAlasanPenolakan = document.getElementById("formAlasanPenolakan");

    if (
        !alasanPenolakanModal ||
        !idRequestDitolak ||
        !alasanPenolakan
    ) {
        return;
    }

    document.querySelectorAll(".btn-tolak-request").forEach(function (button) {

        button.addEventListener("click", function () {

            idRequestDitolak.value = this.dataset.id;

            alasanPenolakan.value = "";

            alasanPenolakanModal.classList.add("active");

            alasanPenolakan.focus();

        });

    });


    function tutupModalAlasan() {

        alasanPenolakanModal.classList.remove("active");

    }


    if (closeButton) {
        closeButton.addEventListener("click", tutupModalAlasan);
    }


    if (cancelButton) {
        cancelButton.addEventListener("click", tutupModalAlasan);
    }


    alasanPenolakanModal.addEventListener("click", function (event) {

        if (event.target === alasanPenolakanModal) {
            tutupModalAlasan();
        }

    });


    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            alasanPenolakanModal.classList.contains("active")
        ) {
            tutupModalAlasan();
        }

    });


    // Validasi alasan penolakan
    if (formAlasanPenolakan) {

        formAlasanPenolakan.addEventListener("submit", function (event) {

            const alasan = alasanPenolakan.value.trim();

            if (alasan === "") {

                event.preventDefault();

                alert("Alasan penolakan wajib diisi.");

                alasanPenolakan.focus();

            }

        });

    }

});


// ================================
// MODAL LAPORAN FASILITAS
// ================================

document.addEventListener("DOMContentLoaded", function () {

    // Jalankan hanya pada halaman laporan fasilitas
    if (!document.getElementById("detailKerusakan")) {
        return;
    }

    const detailModal = document.getElementById("detailModal");
    const statusModal = document.getElementById("statusModal");

    // Membuka modal detail
    document.querySelectorAll(".detail-btn").forEach(button => {

        button.addEventListener("click", function () {

            const data = JSON.parse(this.dataset.detail);

            const detailNama = document.getElementById("detailNama");
            const detailLokasi = document.getElementById("detailLokasi");
            const detailKerusakan = document.getElementById("detailKerusakan");
            const detailPelapor = document.getElementById("detailPelapor");
            const detailTanggal = document.getElementById("detailTanggal");
            const detailStatus = document.getElementById("detailStatus");
            const detailDeskripsi = document.getElementById("detailDeskripsi");

            if (detailNama) {
                detailNama.textContent = data.nama_fasilitas || "-";
            }

            if (detailLokasi) {
                detailLokasi.textContent = data.lokasi || "-";
            }

            if (detailKerusakan) {
                detailKerusakan.textContent = data.tingkat_kerusakan || "-";
            }

            if (detailPelapor) {
                detailPelapor.textContent = data.nama_pelapor || "Pengguna";
            }

            if (detailTanggal) {
                detailTanggal.textContent = data.created_at || "-";
            }

            if (detailStatus) {
                detailStatus.textContent = data.status || "-";
            }

            if (detailDeskripsi) {
                detailDeskripsi.textContent = data.deskripsi || "-";
            }

            const detailImage = document.getElementById("detailImage");

            if (detailImage) {

                detailImage.innerHTML = "";

                if (data.foto) {

                    const image = document.createElement("img");

                    image.src = "../uploads/laporan-fasilitas/" +
                        encodeURIComponent(data.foto.split(/[\\/]/).pop());

                    image.alt = "Foto fasilitas";

                    detailImage.appendChild(image);

                } else {

                    const icon = document.createElement("i");

                    icon.className = "fa-solid fa-image";

                    detailImage.appendChild(icon);

                }

            }

            if (detailModal) {
                detailModal.classList.add("active");
            }

        });

    });


    // Membuka modal update status
    document.querySelectorAll(".status-btn").forEach(button => {

        button.addEventListener("click", function () {

            document.getElementById("statusId").value =
                this.dataset.id;

            document.getElementById("statusNama").value =
                this.dataset.nama;

            document.getElementById("statusSelect").value =
                this.dataset.status;

            // Perbarui tampilan alasan penolakan
            const statusSelect = document.getElementById("statusSelect");
            const alasanGroup = document.getElementById("alasanPenolakanGroup");
            const alasanInput = document.getElementById("alasanPenolakan");

            if (statusSelect && alasanGroup && alasanInput) {

                const ditolak = statusSelect.value === "ditolak";

                alasanGroup.style.display = ditolak ? "block" : "none";
                alasanInput.required = ditolak;

                if (!ditolak) {
                    alasanInput.value = "";
                }

            }

            if (statusModal) {
                statusModal.classList.add("active");
            }

        });

    });


    // Menampilkan atau menyembunyikan alasan penolakan
    const statusSelect = document.getElementById("statusSelect");
    const alasanGroup = document.getElementById("alasanPenolakanGroup");
    const alasanInput = document.getElementById("alasanPenolakan");

    if (statusSelect && alasanGroup && alasanInput) {

        function aturAlasanPenolakan() {

            const ditolak = statusSelect.value === "ditolak";

            alasanGroup.style.display = ditolak ? "block" : "none";
            alasanInput.required = ditolak;

            if (!ditolak) {
                alasanInput.value = "";
            }

        }

        statusSelect.addEventListener("change", aturAlasanPenolakan);

        aturAlasanPenolakan();

    }


    // Menutup modal
    document.querySelectorAll(".modal-close").forEach(button => {

        button.addEventListener("click", function () {

            if (detailModal) {
                detailModal.classList.remove("active");
                detailModal.classList.remove("show");
            }

            if (statusModal) {
                statusModal.classList.remove("active");
                statusModal.classList.remove("show");
            }

        });

    });


    // Menutup modal ketika klik area luar
    [detailModal, statusModal].forEach(modal => {

        if (!modal) return;

        modal.addEventListener("click", function (event) {

            if (event.target === modal) {
                modal.classList.remove("active");
                modal.classList.remove("show");
            }

        });

    });

});


// ================================
// STATISTIK DASHBOARD
// ================================

document.addEventListener("DOMContentLoaded", async function () {

    try {

        const response = await fetch("api/statistik.php");
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Gagal mengambil data statistik.");
        }

        if (typeof Chart === "undefined") {
            return;
        }

        Chart.defaults.font.family = "Inter, sans-serif";
        Chart.defaults.color = "#64748b";

        const warnaBarang = [
            "#f59e0b",
            "#0f766e",
            "#3b82f6",
            "#8b5cf6"
        ];

        const warnaFasilitas = [
            "#f59e0b",
            "#0f766e",
            "#3b82f6",
            "#8b5cf6",
            "#ef4444"
        ];

        function buatGrafik(id, data, warna) {

            const canvas = document.getElementById(id);

            if (!canvas) {
                return;
            }

            new Chart(canvas, {

                type: "doughnut",

                data: {

                    labels: data.labels,

                    datasets: [{
                        data: data.data,
                        backgroundColor: warna,
                        borderWidth: 0,
                        hoverOffset: 8
                    }]

                },

                options: {

                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: "65%",

                    plugins: {

                        legend: {

                            display: true,
                            position: "bottom",

                            labels: {
                                usePointStyle: true,
                                pointStyle: "circle",
                                boxWidth: 9,
                                boxHeight: 9,
                                padding: 15
                            }

                        }

                    }

                }

            });

        }

        buatGrafik(
            "grafikStatusBarang",
            result.status_barang,
            warnaBarang
        );

        buatGrafik(
            "grafikStatusFasilitas",
            result.status_fasilitas,
            warnaFasilitas
        );

    } catch (error) {

        console.error("Dashboard Statistik:", error);

    }

});


// ================================
// PENANGANAN BARANG
// ================================

document.addEventListener('DOMContentLoaded', function () {

    const forms = document.querySelectorAll('.handling-admin-form');

    forms.forEach(function (form) {

        const jenisSelect = form.querySelector('[name="jenis_penanganan"]');
        const statusSelect = form.querySelector('[name="status"]');
        const submitButton = form.querySelector('button[type="submit"]');

        form.addEventListener('submit', function (event) {

            const jenis = jenisSelect.value;
            const status = statusSelect.value;

            if (!jenis) {

                event.preventDefault();

                alert('Silakan pilih jenis penanganan terlebih dahulu.');

                jenisSelect.focus();

                return;

            }

            let pesan = 'Apakah kamu yakin ingin menyimpan perubahan penanganan barang ini?';

            if (status === 'selesai') {
                pesan = 'Apakah kamu yakin ingin menyelesaikan proses penanganan barang ini?';
            }

            if (!confirm(pesan)) {

                event.preventDefault();

                return;

            }

            if (submitButton) {

                submitButton.disabled = true;

                submitButton.innerHTML =
                    '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

            }

        });

    });

});


// ================================
// NOTIFIKASI
// ================================

document.addEventListener("DOMContentLoaded", function () {

    const notificationForm = document.getElementById("notificationForm");

    if (!notificationForm) {
        return;
    }

    const selectAll = document.getElementById("selectAll");
    const selectedCount = document.getElementById("selectedCount");

    const checkboxes = notificationForm.querySelectorAll(
        ".notification-checkbox"
    );

    const readButton = notificationForm.querySelector(
        'button[value="baca_terpilih"]'
    );


    function updateSelectedCount() {

        const checkedBoxes = notificationForm.querySelectorAll(
            ".notification-checkbox:checked"
        );

        const totalSelected = checkedBoxes.length;

        if (selectedCount) {
            selectedCount.textContent = totalSelected + " dipilih";
        }

        if (selectAll) {

            selectAll.checked =
                checkboxes.length > 0 &&
                totalSelected === checkboxes.length;

            selectAll.indeterminate =
                totalSelected > 0 &&
                totalSelected < checkboxes.length;

        }

        if (readButton) {
            readButton.disabled = totalSelected === 0;
        }

    }


    // Pilih semua notifikasi
    if (selectAll) {

        selectAll.addEventListener("change", function () {

            checkboxes.forEach(function (checkbox) {
                checkbox.checked = selectAll.checked;
            });

            updateSelectedCount();

        });

    }


    // Perubahan checkbox satu per satu
    checkboxes.forEach(function (checkbox) {

        checkbox.addEventListener("change", function () {
            updateSelectedCount();
        });

    });


    // Validasi tombol Tandai Dibaca
    notificationForm.addEventListener("submit", function (event) {

        const submitter = event.submitter;

        if (!submitter || submitter.value !== "baca_terpilih") {
            return;
        }

        const checkedBoxes = notificationForm.querySelectorAll(
            ".notification-checkbox:checked"
        );

        if (checkedBoxes.length === 0) {

            event.preventDefault();

            alert("Pilih minimal satu notifikasi terlebih dahulu.");

            return;

        }

        // Tidak menggunakan confirm().
        // Notifikasi langsung diproses oleh PHP.

    });


    updateSelectedCount();

});


// ================================
// REALTIME NOTIFICATION BADGE
// ================================

document.addEventListener("DOMContentLoaded", function () {

    const badge = document.getElementById("notificationBadge");

    if (!badge) return;

    async function updateNotificationBadge() {

        try {

            const response = await fetch("/admin/api/notifikasi-count.php", {
                cache: "no-store"
            });

            if (!response.ok) return;

            const result = await response.json();

            if (!result.success) return;

            const count = Number(result.count) || 0;

            badge.textContent = count > 99 ? "99+" : count;

            badge.hidden = count === 0;

        } catch (error) {

            console.error("Notifikasi:", error);

        }

    }

    updateNotificationBadge();

    setInterval(updateNotificationBadge, 10000);

});


// ================================
// PREVIEW FOTO PROFILE
// ================================

document.addEventListener("DOMContentLoaded", function () {

    const fotoInput = document.getElementById("foto");
    const fotoPreview = document.getElementById("profilePreview");

    if (!fotoInput || !fotoPreview) return;

    let previewURL = null;

    fotoInput.addEventListener("change", function () {

        const file = this.files[0];

        if (!file) return;

        // Validasi ukuran maksimal 2 MB
        if (file.size > 2 * 1024 * 1024) {
            alert("Ukuran foto maksimal 2 MB.");
            this.value = "";
            return;
        }

        // Validasi format
        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type)) {
            alert("Format foto harus JPG, PNG, atau WEBP.");
            this.value = "";
            return;
        }

        // Hapus preview sebelumnya
        if (previewURL) {
            URL.revokeObjectURL(previewURL);
        }

        // Tampilkan preview foto baru
        previewURL = URL.createObjectURL(file);
        fotoPreview.src = previewURL;

    });

});


// ================================
// MODAL KONFIRMASI HAPUS PENGGUNA
// ================================

const deleteModal = document.getElementById('deleteConfirmModal');
const deleteNama = document.getElementById('deleteNama');
const cancelDelete = document.getElementById('cancelDelete');
const confirmDelete = document.getElementById('confirmDelete');

let formDelete = null;


// Tampilkan modal saat tombol hapus diklik
document.querySelectorAll('.delete-form').forEach(function (form) {

    form.addEventListener('submit', function (event) {

        event.preventDefault();

        formDelete = this;
        deleteNama.textContent = this.dataset.nama;

        deleteModal.classList.add('show');

    });

});


// Tutup modal
cancelDelete.addEventListener('click', function () {

    deleteModal.classList.remove('show');

    formDelete = null;

});


// Jalankan penghapusan setelah dikonfirmasi
confirmDelete.addEventListener('click', function () {

    if (formDelete) {
        formDelete.submit();
    }

});