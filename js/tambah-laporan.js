const inputFoto = document.getElementById("foto");
const previewContainer = document.getElementById("previewContainer");
const previewFoto = document.getElementById("previewFoto");
const hapusFoto = document.getElementById("hapusFoto");
const formLaporan = document.getElementById("formLaporan");

let fotoURL = null;

// Preview foto
inputFoto.addEventListener("change", function () {
    const file = this.files[0];

    if (!file) {
        return;
    }

    const formatValid = ["image/jpeg", "image/png", "image/webp"];

    if (!formatValid.includes(file.type)) {
        alert("Format foto harus JPG, PNG, atau WEBP.");
        this.value = "";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert("Ukuran foto maksimal 5 MB.");
        this.value = "";
        return;
    }

    if (fotoURL) {
        URL.revokeObjectURL(fotoURL);
    }

    fotoURL = URL.createObjectURL(file);

    previewFoto.src = fotoURL;
    previewContainer.hidden = false;
});

// Hapus foto
hapusFoto.addEventListener("click", function () {
    inputFoto.value = "";
    previewFoto.src = "";
    previewContainer.hidden = true;

    if (fotoURL) {
        URL.revokeObjectURL(fotoURL);
        fotoURL = null;
    }
});

// Konfirmasi pengiriman
formLaporan.addEventListener("submit", function (event) {
    const konfirmasi = confirm(
        "Apakah lu yakin ingin mengirim laporan kerusakan fasilitas ini?"
    );

    if (!konfirmasi) {
        event.preventDefault();
    }
});