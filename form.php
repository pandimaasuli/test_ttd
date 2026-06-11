<?php
session_start();

if (
    !isset($_SESSION['login']) ||
    !isset($_SESSION['role'])
) {
    header("Location: ../form.php");
    exit;
}

if (
    $_SESSION['role'] !== 'pegawai' &&
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../form.php");
    exit;
}
?>
<?php include '../layouts/header.php'; ?>
<?php include '../layouts/sidebar.php'; ?>

<?php
include '../config/koneksi.php';
include 'pengambilan_form.php';


/**@var mysqli $conn */
$option_barang = '';

$query_barang = mysqli_query(
    $conn,
    "SELECT id_barang, nama_barang FROM table_barang"
);

if(!$query_barang){
    die("Query error: " . mysqli_error($conn));
}

while($barang = mysqli_fetch_assoc($query_barang)){
    $option_barang .= '<option value="'.$barang['nama_barang'].'">'
                    .$barang['nama_barang'].
                    '</option>';
}
?>

<style>
/* =======================
   LAYOUT FIX
======================= */
.page-wrapper{
    margin-left:260px;
    margin-top:90px;
    padding:20px;
}

/* RESPONSIVE SIDEBAR */
@media(max-width:768px){
    .page-wrapper{
        margin-left:0;
        margin-top:80px;
        padding:12px;
    }
}

/* =======================
   FORM CARD
======================= */
.form-card{
    max-width:900px;
    margin:auto;
    background:#fff;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 8px 25px rgba(0,0,0,.08);
}

.form-header{
    background:#0d6efd;
    color:#fff;
    padding:20px;
}

.form-body{
    padding:20px;
}

/* =======================
   ITEM BARANG
======================= */
.item-row{
    border:1px solid #ddd;
    border-radius:12px;
    padding:12px;
    margin-bottom:12px;
    background:#fafafa;
}

.qty-box{
    display:flex;
    align-items:center;
    gap:8px;
}

.qty-btn{
    width:36px;
    height:36px;
    border:none;
    border-radius:8px;
    background:#0d6efd;
    color:#fff;
}

.qty-number{
    min-width:25px;
    text-align:center;
    font-weight:600;
}

/* =======================
   CAMERA & SIGNATURE
======================= */
.camera-box{
    border:2px dashed #ccc;
    padding:20px;
    border-radius:12px;
    text-align:center;
    background:#fafafa;
}

.preview-img{
    width:100px;
    margin-top:10px;
    border-radius:8px;
}

.signature-box{
    border:2px dashed #ccc;
    border-radius:12px;
    height:180px;
    width:100%;
    touch-action:none;
    background:#fff;
}

/* =======================
   BUTTON
======================= */
.btn-add{
    margin-top:10px;
}
</style>


<main class="main">
<div class="container">
    <div class="form-card">

        <!-- HEADER -->
        <div class="form-header">
            <p class="mb-1">Bapas Kelas II Gorontalo</p>
            <h2>Form Pengambilan barang BMN</h2>
        </div>

        <!-- BODY -->
        <div class="form-body">

            <form method="POST" enctype="multipart/form-data">

            <!-- NAMA -->
            <div class="mb-4">
                <label class="form-label">Nama Pegawai</label>
                <input type="text" name="nama" class="form-control" placeholder="Masukkan nama pegawai" required>
            </div>

            <!-- BARANG -->
            <div class="mb-4">

                <label class="form-label">Barang yang diambil</label>

                <div id="barangContainer"></div>

                <button type="button"
                        class="btn btn-outline-primary btn-add"
                        onclick="tambahBarang()">
                    + Tambah barang lain
                </button>

            </div>

            <!-- KETERANGAN -->
            <div class="mb-4">
                <label class="form-label">Keperluan / Keterangan</label>
                <textarea name="keterangan" class="form-control" rows="5"></textarea>
            </div>

            <!-- FOTO -->
            <div class="mb-4">
                <label class="form-label">Foto barang</label>

                <div class="camera-box">
                    <input type="file" accept="image/*" capture="environment" id="fotoInput" name="foto" class="form-control">
                    <img id="preview" class="preview-img d-none">
                </div>
            </div>

            <!-- TTD -->
            <div class="mb-4">
                <label class="form-label">Tanda tangan digital</label>

                <canvas id="signature-pad" class="signature-box w-100"></canvas>

                <input type="hidden" name="signature" id="signature">

                <button type="button" class="btn btn-outline-secondary mt-2" id="clear-signature">
                    Hapus
                </button>
            </div>

            <div class="alert alert-info">
                ⏰ Tanggal & waktu otomatis:
                <strong id="tanggal"></strong>
            </div>

            <button type="submit" name="submit" class="btn btn-primary w-100">
                Submit pengambilan
            </button>

            </form>

        </div>

    </div>

</div>

<script>

let optionBarang = `<?php echo $option_barang; ?>`;
let itemIndex = 0;

// AUTO TANGGAL
document.getElementById("tanggal").innerText =
    new Date().toLocaleString("id-ID");

// TAMBAH BARANG
function tambahBarang(){

    itemIndex++;

    const html = `
    <div class="item-row" id="item-${itemIndex}">

        <div class="row g-2 align-items-center">

            <div class="col-md-6">

                <select class="form-select barang"
                        name="barang[]"
                        required>

                    <option value="">
                        Pilih barang...
                    </option>

                    ${optionBarang}

                </select>

            </div>

            <div class="col-md-4">

                <div class="qty-box">

                    <button type="button"
                            class="qty-btn"
                            onclick="kurangQty(${itemIndex})">-</button>

                    <div class="qty-number" id="qty-${itemIndex}">1</div>

                    <button type="button"
                            class="qty-btn"
                            onclick="tambahQty(${itemIndex})">+</button>

                </div>

                <input type="hidden" name="qty[]" value="1" id="input-qty-${itemIndex}">

            </div>

            <div class="col-md-2">

                <button type="button"
                        class="btn btn-danger w-100"
                        onclick="hapusBarang(${itemIndex})">
                    Hapus
                </button>

            </div>

        </div>

    </div>
    `;

    document.getElementById("barangContainer").insertAdjacentHTML("beforeend", html);
}

// INIT ITEM PERTAMA
tambahBarang();

// QTY
function tambahQty(id){
    let qty = document.getElementById(`qty-${id}`);
    let input = document.getElementById(`input-qty-${id}`);
    let value = parseInt(qty.innerText) + 1;
    qty.innerText = value;
    input.value = value;
}

function kurangQty(id){
    let qty = document.getElementById(`qty-${id}`);
    let input = document.getElementById(`input-qty-${id}`);
    let value = parseInt(qty.innerText);

    if(value > 1){
        value--;
        qty.innerText = value;
        input.value = value;
    }
}

// HAPUS ITEM
function hapusBarang(id){
    document.getElementById(`item-${id}`).remove();
}

// FOTO PREVIEW
document.getElementById('fotoInput').addEventListener('change', function(e){
    const file = e.target.files[0];

    if(file){
        const reader = new FileReader();

        reader.onload = function(event){
            const preview = document.getElementById('preview');
            preview.src = event.target.result;
            preview.classList.remove('d-none');
        }

        reader.readAsDataURL(file);
    }
});

// SIGNATURE
const canvas = document.getElementById('signature-pad');
const ctx = canvas.getContext('2d');

function resizeCanvas(){
    const ratio = window.devicePixelRatio || 1;

    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = canvas.offsetHeight * ratio;

    ctx.scale(ratio, ratio);

    ctx.lineWidth = 2;
    ctx.lineCap = 'round';
    ctx.strokeStyle = '#000';
}

resizeCanvas();

let drawing = false;

function getPosition(e){

    const rect = canvas.getBoundingClientRect();

    if(e.touches && e.touches.length > 0){
        return {
            x: e.touches[0].clientX - rect.left,
            y: e.touches[0].clientY - rect.top
        };
    }

    return {
        x: e.clientX - rect.left,
        y: e.clientY - rect.top
    };
}

function start(e){

    e.preventDefault();

    drawing = true;

    const pos = getPosition(e);

    ctx.beginPath();
    ctx.moveTo(pos.x, pos.y);
}

function draw(e){

    if(!drawing) return;

    e.preventDefault();

    const pos = getPosition(e);

    ctx.lineTo(pos.x, pos.y);
    ctx.stroke();
}

function stop(){

    if(!drawing) return;

    drawing = false;

    document.getElementById('signature').value =
        canvas.toDataURL('image/png');
}

// Desktop
canvas.addEventListener('mousedown', start);
canvas.addEventListener('mousemove', draw);
canvas.addEventListener('mouseup', stop);
canvas.addEventListener('mouseleave', stop);

// Mobile
canvas.addEventListener('touchstart', start, {passive:false});
canvas.addEventListener('touchmove', draw, {passive:false});
canvas.addEventListener('touchend', stop);
canvas.addEventListener('touchcancel', stop);

document.getElementById('clear-signature').addEventListener('click', function(){

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    document.getElementById('signature').value = '';
});

window.addEventListener('resize', resizeCanvas);

</script>


<?php include '../layouts/footer.php'; ?>