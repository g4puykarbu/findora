// =========================
// LOGIN
// =========================

const loginForm = document.getElementById("loginForm");
const nimInput = document.getElementById("nim");
const passwordInput = document.getElementById("password");
const nimError = document.getElementById("nimError");
const passwordError = document.getElementById("passwordError");
const captchaInput = document.getElementById("captcha");
const captchaCode = document.getElementById("captchaCode");
const togglePasswordLogin = document.getElementById("togglePassword");

// =========================
// SHOW / HIDE PASSWORD LOGIN
// =========================

if (togglePasswordLogin && passwordInput) {
    togglePasswordLogin.addEventListener("click", function () {
        passwordInput.type =
            passwordInput.type === "password" ? "text" : "password";
    });
}

// =========================
// LOGIN VALIDATION
// =========================

if (loginForm) {
    loginForm.addEventListener("submit", function (event) {
        if (nimError) nimError.textContent = "";
        if (passwordError) passwordError.textContent = "";

        let valid = true;

        // Cek NIM
        if (nimInput && nimInput.value.trim() === "") {
            if (nimError) {
                nimError.textContent = "NIM wajib diisi.";
            }
            valid = false;
        }

        // Cek password
        if (passwordInput && passwordInput.value.trim() === "") {
            if (passwordError) {
                passwordError.textContent = "Password wajib diisi.";
            }
            valid = false;
        }

        // Kalau NIM atau password tidak valid
        if (!valid) {
            event.preventDefault();
            return;
        }

        // Tampilkan modal loading
        const loginLoading = document.getElementById("loginLoading");

        if (loginLoading) {
            loginLoading.classList.add("active");
        }

        // Nonaktifkan tombol login
        const loginButton = loginForm.querySelector(".login-button");

        if (loginButton) {
            loginButton.disabled = true;
            loginButton.textContent = "Memproses...";
        }

        // Kalau semua valid, form dikirim ke PHP
    });
}

// =========================
// KONFIRMASI LOGOUT
// =========================

function konfirmasiLogout(event) {
    event.preventDefault();

    const yakin = confirm("Apakah kamu yakin ingin logout?");

    if (yakin) {
        window.location.href = "logout.php";
    }
}

// =========================
// PREVIEW FOTO PROFIL
// =========================

const fotoInput = document.getElementById("foto");
const fotoPreview = document.querySelector(".photo-preview");

if (fotoInput && fotoPreview) {
    fotoInput.addEventListener("change", function () {
        const file = this.files[0];

        if (!file) return;

        // Cek format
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

        // Cek ukuran maksimal 2 MB
        if (file.size > 2 * 1024 * 1024) {
            alert("Ukuran foto maksimal 2 MB.");
            this.value = "";
            return;
        }

        // Buat URL sementara untuk preview
        const imageUrl = URL.createObjectURL(file);

        fotoPreview.innerHTML = `
            <img
                src="${imageUrl}"
                alt="Preview Foto Profil"
            >
        `;
    });
}

// =========================
// TAMBAH BARANG
// =========================

const formLaporan = document.getElementById("formLaporanTemuan");
const inputFoto = document.getElementById("foto");
const previewContainer = document.getElementById("previewContainer");
const previewFoto = document.getElementById("previewFoto");

const maksimalUkuranFoto = 2 * 1024 * 1024;

// Preview foto barang
if (inputFoto && previewContainer && previewFoto) {

    inputFoto.addEventListener("change", function () {
        const file = this.files[0];

        previewContainer.classList.remove("show");
        previewFoto.src = "";

        if (!file) return;

        const formatDiizinkan = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        // Cek format foto
        if (!formatDiizinkan.includes(file.type)) {
            alert("Format foto harus JPG, PNG, atau WEBP.");
            this.value = "";
            return;
        }

        // Cek ukuran foto
        if (file.size > maksimalUkuranFoto) {
            alert("Ukuran foto maksimal 2 MB.");
            this.value = "";
            return;
        }

        // Preview menggunakan FileReader
        const reader = new FileReader();

        reader.onload = function (event) {
            previewFoto.src = event.target.result;
            previewContainer.classList.add("show");
        };

        reader.readAsDataURL(file);
    });
}

// Validasi form tambah barang
if (formLaporan) {
    formLaporan.addEventListener("submit", function (event) {
        if (!formLaporan.checkValidity()) {
            event.preventDefault();
            formLaporan.reportValidity();
        }
    });
}

// =========================
// FORM KLAIM
// =========================

document.addEventListener("DOMContentLoaded", function () {

    const inputBukti = document.querySelector("#buktiKepemilikan");
    const namaFile = document.querySelector("#namaFile");

    // Validasi bukti kepemilikan
    if (inputBukti) {
        inputBukti.addEventListener("change", function () {
            const file = this.files[0];

            if (!file) {
                if (namaFile) namaFile.textContent = "";
                return;
            }

            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "application/pdf"
            ];

            const maxSize = 5 * 1024 * 1024;

            // Validasi format file
            if (!allowedTypes.includes(file.type)) {
                alert("Format file harus JPG, PNG, atau PDF.");
                this.value = "";

                if (namaFile) namaFile.textContent = "";

                return;
            }

            // Validasi ukuran file
            if (file.size > maxSize) {
                alert("Ukuran file maksimal 5 MB.");
                this.value = "";

                if (namaFile) namaFile.textContent = "";

                return;
            }

            // Tampilkan nama file
            if (namaFile) {
                namaFile.textContent = "File dipilih: " + file.name;
            }
        });
    }

});

// =========================
// PANEL NOTIFIKASI
// =========================

document.addEventListener("DOMContentLoaded", function () {

    const notificationToggle = document.getElementById("notificationToggle");
    const notificationPanel = document.getElementById("notificationPanel");
    const notificationOverlay = document.getElementById("notificationOverlay");
    const notificationClose = document.getElementById("notificationClose");

    const selectAll = document.getElementById("selectAllNotifications");
    const markReadButton = document.getElementById("markSelectedRead");
    const deleteButton = document.getElementById("deleteSelected");

    // Buka notifikasi
    function openNotification() {
        if (notificationPanel) {
            notificationPanel.classList.add("active");
        }

        if (notificationOverlay) {
            notificationOverlay.classList.add("active");
        }
    }

    // Tutup notifikasi
    function closeNotification() {
        if (notificationPanel) {
            notificationPanel.classList.remove("active");
        }

        if (notificationOverlay) {
            notificationOverlay.classList.remove("active");
        }
    }

    // Toggle tombol lonceng: buka dan tutup notifikasi
    if (notificationToggle && notificationPanel) {
        notificationToggle.addEventListener("click", function () {
            const isOpen = notificationPanel.classList.contains("active");

            if (isOpen) {
                closeNotification();
            } else {
                openNotification();
            }
        });
    }

    // Event tombol tutup
    if (notificationClose) {
        notificationClose.addEventListener("click", closeNotification);
    }

    // Klik overlay untuk menutup
    if (notificationOverlay) {
        notificationOverlay.addEventListener("click", closeNotification);
    }

    // Tutup dengan tombol Escape
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeNotification();
        }
    });

    // Pilih notifikasi
    function getSelectedNotifications() {
        return [
            ...document.querySelectorAll(".notification-checkbox:checked")
        ].map(checkbox => checkbox.value);
    }

    // Pilih semua notifikasi
    if (selectAll) {
        selectAll.addEventListener("change", function () {
            document.querySelectorAll(".notification-checkbox").forEach(
                checkbox => {
                    checkbox.checked = this.checked;
                }
            );
        });
    }

    // Sinkronisasi checkbox pilih semua
    document.querySelectorAll(".notification-checkbox").forEach(
        checkbox => {
            checkbox.addEventListener("change", function () {
                const checkboxes = [
                    ...document.querySelectorAll(".notification-checkbox")
                ];

                if (selectAll) {
                    selectAll.checked =
                        checkboxes.length > 0 &&
                        checkboxes.every(item => item.checked);
                }
            });
        }
    );

    // Proses notifikasi
    async function processNotifications(action) {

        const ids = getSelectedNotifications();

        if (ids.length === 0) {
            alert("Pilih notifikasi terlebih dahulu.");
            return;
        }

        // Konfirmasi hapus
        if (
            action === "delete" &&
            !confirm("Hapus notifikasi yang dipilih?")
        ) {
            return;
        }

        const formData = new FormData();

        formData.append("action", action);

        ids.forEach(id => {
            formData.append("ids[]", id);
        });

        try {

            const response = await fetch("notification-action.php", {
                method: "POST",
                body: formData
            });

            if (!response.ok) {
                throw new Error("HTTP Error: " + response.status);
            }

            const result = await response.json();

            if (!result.success) {
                alert("Gagal memproses notifikasi.");
                return;
            }

            // Update tampilan notifikasi
            ids.forEach(id => {

                const checkbox = document.querySelector(
                    `.notification-checkbox[value="${id}"]`
                );

                const item = checkbox
                    ? checkbox.closest(".notification-item")
                    : null;

                if (!item) return;

                if (action === "delete") {

                    item.remove();

                } else if (action === "mark_read") {

                    item.classList.remove("unread");
                    item.classList.add("read");

                    const indicator = item.querySelector(
                        ".unread-indicator"
                    );

                    if (indicator) {
                        indicator.remove();
                    }
                }

            });

            // Update badge notifikasi
            let badge = document.getElementById("notificationBadge");

            if (result.unreadCount > 0) {

                if (!badge && notificationToggle) {
                    badge = document.createElement("span");
                    badge.id = "notificationBadge";
                    badge.className = "notification-badge";

                    notificationToggle.appendChild(badge);
                }

                if (badge) {
                    badge.textContent = result.unreadCount > 99
                        ? "99+"
                        : result.unreadCount;

                    badge.style.display = "flex";
                }

            } else if (badge) {

                badge.remove();

            }

            // Reset pilih semua
            if (selectAll) {
                selectAll.checked = false;
            }

            // Tampilkan empty state
            const remainingItems = document.querySelectorAll(
                ".notification-item"
            );

            if (remainingItems.length === 0) {

                const content = document.getElementById(
                    "notificationContent"
                );

                if (content) {
                    content.innerHTML = `
                        <div class="notification-empty">
                            <div class="empty-icon">♧</div>

                            <h4>Belum Ada Notifikasi</h4>

                            <p>
                                Notifikasi aktivitas akunmu akan muncul di sini.
                            </p>
                        </div>
                    `;
                }
            }

        } catch (error) {

            console.error("Error notifikasi:", error);

            alert(
                "Terjadi kesalahan saat menghubungi server."
            );

        }
    }

    // Tandai dibaca
    if (markReadButton) {
        markReadButton.addEventListener("click", function () {
            processNotifications("mark_read");
        });
    }

    // Hapus notifikasi
    if (deleteButton) {
        deleteButton.addEventListener("click", function () {
            processNotifications("delete");
        });
    }

});

// =========================
// SEARCH BAR
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const formPencarian = document.getElementById("formPencarian");
    const searchTemuan = document.getElementById("searchTemuan");
    const daftarTemuan = document.getElementById("daftarTemuan");
    const temuanKosong = document.getElementById("temuanKosong");
    const kartuTemuan = document.querySelectorAll(".temuan-card");

    if (!formPencarian || !searchTemuan || !daftarTemuan || !temuanKosong) {
        return;
    }

    function cariBarang() {
        const kataKunci = searchTemuan.value.toLowerCase().trim();
        let jumlahDitemukan = 0;

        kartuTemuan.forEach(function (kartu) {
            const dataPencarian = kartu.dataset.search.toLowerCase();

            if (dataPencarian.includes(kataKunci)) {
                kartu.style.display = "";
                jumlahDitemukan++;
            } else {
                kartu.style.display = "none";
            }
        });

        temuanKosong.hidden = jumlahDitemukan > 0;

        if (jumlahDitemukan === 0) {
            document.getElementById("temuanKosongJudul").textContent = "Barang Tidak Ditemukan";
            document.getElementById("temuanKosongPesan").textContent =
                "Coba gunakan kata kunci nama barang, kategori, lokasi, atau deskripsi lainnya.";
        }
    }

    searchTemuan.addEventListener("input", cariBarang);

    formPencarian.addEventListener("submit", function (event) {
        event.preventDefault();
        cariBarang();
    });
});

// =========================
// HAMBURGER MENU TOGGLE
// =========================

const logoToggle = document.querySelector(".sidebar-logo");
const sidebar = document.querySelector(".sidebar");
const overlay = document.getElementById("sidebarOverlay");

if (logoToggle && sidebar && overlay) {
    logoToggle.addEventListener("click", () => {
        sidebar.classList.toggle("active");
        overlay.classList.toggle("active");
    });

    overlay.addEventListener("click", () => {
        sidebar.classList.remove("active");
        overlay.classList.remove("active");
    });
}

// =========================
// HANDLING SEARCH & FILTER
// =========================

document.addEventListener("DOMContentLoaded", () => {

    const searchInput = document.querySelector(".handling-search input");
    const filterForm = document.querySelector(".handling-filter");

    // Pencarian menggunakan tombol Enter
    if (searchInput && filterForm) {
        searchInput.addEventListener("keydown", (event) => {
            if (event.key === "Enter") {
                filterForm.requestSubmit();
            }
        });
    }

    // Mencegah tombol filter diklik berulang kali
    if (filterForm) {
        filterForm.addEventListener("submit", () => {

            const submitButton = filterForm.querySelector('button[type="submit"]');

            if (submitButton) {
                submitButton.disabled = true;

                submitButton.innerHTML = `
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    Memuat...
                `;
            }

        });
    }

});

// =========================
// MODAL KONFIRMASI TAMBAH BARANG
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const formLaporan = document.getElementById("formLaporanTemuan");
    const modalKonfirmasi = document.getElementById("modalKonfirmasi");
    const btnBatal = document.getElementById("btnBatal");
    const btnYakin = document.getElementById("btnYakin");
    const confirmActions = document.getElementById("confirmActions");
    const confirmLoading = document.getElementById("confirmLoading");

    if (
        !formLaporan ||
        !modalKonfirmasi ||
        !btnBatal ||
        !btnYakin ||
        !confirmActions ||
        !confirmLoading
    ) {
        return;
    }

    // Membuka modal ketika form dikirim
    formLaporan.addEventListener("submit", function (event) {
        if (!formLaporan.checkValidity()) {
            return;
        }

        event.preventDefault();
        modalKonfirmasi.classList.add("active");
    });

    // Membatalkan konfirmasi
    btnBatal.addEventListener("click", function () {
        modalKonfirmasi.classList.remove("active");
    });

    // Mengirim form setelah dikonfirmasi
    btnYakin.addEventListener("click", function () {
        btnYakin.disabled = true;
        btnBatal.disabled = true;

        confirmActions.style.display = "none";
        confirmLoading.style.display = "block";

        HTMLFormElement.prototype.submit.call(formLaporan);
    });
});

// =========================
// MODAL KONFIRMASI LAPORAN FASILITAS
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const formLaporanFasilitas = document.getElementById("formLaporan");
    const modalKonfirmasiLaporan = document.getElementById("modalKonfirmasiLaporan");
    const btnBatalLaporan = document.getElementById("btnBatalLaporan");
    const btnYakinLaporan = document.getElementById("btnYakinLaporan");
    const confirmActionsLaporan = document.getElementById("confirmActionsLaporan");
    const confirmLoadingLaporan = document.getElementById("confirmLoadingLaporan");

    if (
        !formLaporanFasilitas ||
        !modalKonfirmasiLaporan ||
        !btnBatalLaporan ||
        !btnYakinLaporan ||
        !confirmActionsLaporan ||
        !confirmLoadingLaporan
    ) {
        return;
    }

    // Membuka modal ketika form dikirim
    formLaporanFasilitas.addEventListener("submit", function (event) {
        if (!formLaporanFasilitas.checkValidity()) {
            return;
        }

        event.preventDefault();
        modalKonfirmasiLaporan.classList.add("active");
    });

    // Membatalkan konfirmasi
    btnBatalLaporan.addEventListener("click", function () {
        modalKonfirmasiLaporan.classList.remove("active");
    });

    // Mengirim laporan setelah dikonfirmasi
    btnYakinLaporan.addEventListener("click", function () {
        btnYakinLaporan.disabled = true;
        btnBatalLaporan.disabled = true;

        confirmActionsLaporan.style.display = "none";
        confirmLoadingLaporan.style.display = "block";

        HTMLFormElement.prototype.submit.call(formLaporanFasilitas);
    });
});

// =========================
// MODAL KONFIRMASI LOGOUT
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const logoutLink = document.getElementById("logoutLink");
    const modalLogout = document.getElementById("modalLogout");
    const btnBatalLogout = document.getElementById("btnBatalLogout");
    const btnYakinLogout = document.getElementById("btnYakinLogout");
    const logoutActions = document.getElementById("logoutActions");
    const logoutLoading = document.getElementById("logoutLoading");

    if (
        !logoutLink ||
        !modalLogout ||
        !btnBatalLogout ||
        !btnYakinLogout ||
        !logoutActions ||
        !logoutLoading
    ) {
        return;
    }

    // Tampilkan modal saat tombol logout diklik
    logoutLink.addEventListener("click", function (event) {
        event.preventDefault();
        modalLogout.classList.add("active");
    });

    // Tutup modal jika batal
    btnBatalLogout.addEventListener("click", function () {
        modalLogout.classList.remove("active");
    });

    // Proses logout
    btnYakinLogout.addEventListener("click", function () {
        btnYakinLogout.disabled = true;
        btnBatalLogout.disabled = true;

        logoutActions.style.display = "none";
        logoutLoading.style.display = "block";

        setTimeout(function () {
            window.location.href = logoutLink.href;
        }, 1000);
    });
});

// =========================
// MODAL KONFIRMASI KLAIM
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const formKlaim = document.getElementById("formKlaim");
    const modal = document.getElementById("modalKonfirmasiKlaim");
    const btnTidak = document.getElementById("btnTidakKlaim");
    const btnYakin = document.getElementById("btnYakinKlaim");
    const actions = document.getElementById("confirmActionsKlaim");
    const loading = document.getElementById("confirmLoadingKlaim");

    if (!formKlaim || !modal || !btnTidak || !btnYakin || !actions || !loading) {
        return;
    }

    formKlaim.addEventListener("submit", function (event) {
        if (!formKlaim.checkValidity()) {
            return;
        }

        event.preventDefault();
        modal.classList.add("active");
    });

    btnTidak.addEventListener("click", function () {
        modal.classList.remove("active");
    });

    btnYakin.addEventListener("click", function () {
        btnYakin.disabled = true;
        btnTidak.disabled = true;

        actions.style.display = "none";
        loading.style.display = "block";

        HTMLFormElement.prototype.submit.call(formKlaim);
    });
});

// =========================
// LOGIN ERROR TOAST
// =========================

const loginToast = document.getElementById("loginToast");
const closeLoginToast = document.getElementById("closeLoginToast");

if (loginToast) {
    const hideToast = () => {
        loginToast.classList.add("hide");

        setTimeout(() => {
            loginToast.remove();
        }, 300);
    };

    if (closeLoginToast) {
        closeLoginToast.addEventListener("click", hideToast);
    }

    // Toast hilang otomatis setelah 4 detik
    setTimeout(hideToast, 4000);
}

// =========================
// REGISTRASI FINDORA
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("registerForm");

    if (!form) return;

    const loading = document.getElementById("registerLoading");
    const button = document.getElementById("registerButton");

    const fields = {
        nama: document.getElementById("nama"),
        nim: document.getElementById("nim"),
        email: document.getElementById("email"),
        password: document.getElementById("password"),
        konfirmasi: document.getElementById("konfirmasi")
    };

    function showToast(message) {
        let toast = document.getElementById("registerToast");

        if (!toast) {
            toast = document.createElement("div");
            toast.id = "registerToast";
            toast.className = "register-toast";
            toast.setAttribute("role", "alert");
            document.querySelector(".auth-form-section").prepend(toast);
        }

        toast.innerHTML = `
            <strong>Registrasi Gagal</strong>
            <p>${message}</p>
        `;

        toast.classList.remove("hide");

        setTimeout(function () {
            toast.classList.add("hide");

            setTimeout(function () {
                toast.remove();
            }, 300);
        }, 4500);
    }

    function validateForm() {
        const nama = fields.nama.value.trim();
        const nim = fields.nim.value.trim();
        const email = fields.email.value.trim();
        const password = fields.password.value;
        const konfirmasi = fields.konfirmasi.value;

        if (!nama || !nim || !email || !password || !konfirmasi) {
            return "Semua data wajib diisi.";
        }

        if (!/^[\p{L} ]+$/u.test(nama)) {
            return "Nama lengkap hanya boleh berisi huruf dan spasi.";
        }

        if (!/^[0-9]+$/.test(nim)) {
            return "NIM hanya boleh berisi angka.";
        }

        if (!fields.email.checkValidity()) {
            return "Format email tidak valid.";
        }

        if (password.length < 6) {
            return "Password minimal 6 karakter.";
        }

        if (password !== konfirmasi) {
            return "Password dan konfirmasi password tidak sama.";
        }

        return "";
    }

    form.addEventListener("submit", function (event) {
        const error = validateForm();

        if (error) {
            event.preventDefault();
            showToast(error);
            return;
        }

        // Tampilkan loading
        if (!loading) {
            console.error("Elemen registerLoading tidak ditemukan.");
            return;
        }

        loading.classList.add("active");

        // Nonaktifkan tombol
        if (button) {
            button.disabled = true;
            button.textContent = "Memproses...";
        }
    });

    // Toast error dari PHP
    const toast = document.getElementById("registerToast");

    if (toast) {
        setTimeout(function () {
            toast.classList.add("hide");

            setTimeout(function () {
                toast.remove();
            }, 300);
        }, 4500);
    }
});

// =========================
// VERIFIKASI OTP
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("otpForm");

    if (!form) return;

    const otpInput = document.getElementById("otp");
    const loading = document.getElementById("otpLoading");
    const button = document.getElementById("otpButton");

    function showOtpToast(message) {
        let toast = document.getElementById("otpToast");

        if (!toast) {
            toast = document.createElement("div");
            toast.id = "otpToast";
            toast.className = "register-toast";
            toast.setAttribute("role", "alert");

            document.querySelector(".auth-form-section").prepend(toast);
        }

        toast.innerHTML = `
            <strong>Verifikasi Gagal</strong>
            <p>${message}</p>
        `;

        toast.classList.remove("hide");

        setTimeout(function () {
            toast.classList.add("hide");

            setTimeout(function () {
                toast.remove();
            }, 300);
        }, 4500);
    }

    // Hanya menerima angka
    otpInput.addEventListener("input", function () {
        this.value = this.value.replace(/[^0-9]/g, "").slice(0, 6);
    });

    // Validasi dan loading
    form.addEventListener("submit", function (event) {
        const otp = otpInput.value.trim();

        if (otp === "") {
            event.preventDefault();
            showOtpToast("Kode OTP wajib diisi.");
            return;
        }

        if (!/^[0-9]{6}$/.test(otp)) {
            event.preventDefault();
            showOtpToast("Kode OTP harus terdiri dari 6 digit angka.");
            return;
        }

        // Tampilkan loading
        if (loading) {
            loading.classList.add("active");
        }

        // Nonaktifkan tombol
        if (button) {
            button.disabled = true;
            button.textContent = "Memverifikasi...";
        }
    });

    // Toast error dari PHP
    const toast = document.getElementById("otpToast");

    if (toast) {
        setTimeout(function () {
            toast.classList.add("hide");

            setTimeout(function () {
                toast.remove();
            }, 300);
        }, 4500);
    }
});

// =========================
// TOAST REGISTRASI BERHASIL
// =========================

document.addEventListener("DOMContentLoaded", function () {
    const toast = document.getElementById("registerSuccessToast");
    const closeButton = document.getElementById("closeRegisterToast");

    if (!toast) return;

    function closeToast() {
        toast.classList.add("hide");

        setTimeout(function () {
            toast.remove();
        }, 300);
    }

    if (closeButton) {
        closeButton.addEventListener("click", closeToast);
    }

    setTimeout(closeToast, 4500);
});

// =========================
// HAMBURGER MENU MOBILE
// =========================

document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("mobileMenuToggle");
    const mobileMenu = document.getElementById("mobileNavMenu");
    const overlay = document.getElementById("mobileNavOverlay");
    const mobileLogout = document.getElementById("mobileLogoutLink");

    if (!menuToggle || !mobileMenu || !overlay) return;

    function bukaMenu() {
        mobileMenu.classList.add("active");
        overlay.classList.add("active");

        menuToggle.classList.add("active");
        menuToggle.innerHTML = '<i class="fa-solid fa-xmark"></i>';

        menuToggle.setAttribute("aria-expanded", "true");
        menuToggle.setAttribute("aria-label", "Tutup menu navigasi");
    }

    function tutupMenu() {
        mobileMenu.classList.remove("active");
        overlay.classList.remove("active");

        menuToggle.classList.remove("active");
        menuToggle.innerHTML = '<i class="fa-solid fa-bars"></i>';

        menuToggle.setAttribute("aria-expanded", "false");
        menuToggle.setAttribute("aria-label", "Buka menu navigasi");
    }

    menuToggle.addEventListener("click", function () {
        const menuTerbuka = mobileMenu.classList.contains("active");

        if (menuTerbuka) {
            tutupMenu();
        } else {
            bukaMenu();
        }
    });

    // Tutup ketika overlay diklik
    overlay.addEventListener("click", tutupMenu);

    // Tutup ketika salah satu menu navigasi diklik
    mobileMenu.querySelectorAll("a").forEach(function (link) {
        link.addEventListener("click", tutupMenu);
    });

    // Tutup ketika tombol Escape ditekan
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            tutupMenu();
        }
    });

    // Gunakan modal logout yang sudah ada di sidebar
    if (mobileLogout) {
        mobileLogout.addEventListener("click", function () {
            tutupMenu();

            const logoutLink = document.getElementById("logoutLink");

            if (logoutLink) {
                logoutLink.click();
            }
        });
    }

});