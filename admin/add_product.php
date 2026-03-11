<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $description = trim(mysqli_real_escape_string($conn, $_POST['description']));
    $image_type = isset($_POST['image_type']) ? $_POST['image_type'] : 'upload';

    $image_value = ''; // what gets saved to DB

    // ── Option A: File upload ──────────────────────────────────────────
    if ($image_type === 'upload') {
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $max_size = 5 * 1024 * 1024; // 5 MB
            $file_ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $file_size = $_FILES['product_image']['size'];
            $mime = mime_content_type($_FILES['product_image']['tmp_name']);
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

            if (!in_array($file_ext, $allowed_types)) {
                $error = "Invalid file type. Allowed: JPG, JPEG, PNG, WEBP, GIF.";
            }
            elseif (!in_array($mime, $allowed_mimes)) {
                $error = "Invalid file content. Only real image files are allowed.";
            }
            elseif ($file_size > $max_size) {
                $error = "File too large. Maximum size is 5 MB.";
            }
            else {
                $images_dir = __DIR__ . '/../assets/images/';
                if (!is_dir($images_dir)) {
                    mkdir($images_dir, 0755, true);
                }
                // Unique filename to prevent overwrite
                $image_value = uniqid('prod_', true) . '.' . $file_ext;
                $upload_path = $images_dir . $image_value;

                if (!move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                    $error = "Failed to upload image. Check folder permissions.";
                    $image_value = '';
                }
            }
        }
    // If no file chosen and no error, image stays empty (optional)

    // ── Option B: Image URL ───────────────────────────────────────────
    }
    elseif ($image_type === 'url') {
        $raw_url = trim($_POST['image_url'] ?? '');
        if ($raw_url !== '') {
            // Basic URL validation
            if (filter_var($raw_url, FILTER_VALIDATE_URL) &&
            preg_match('/\.(jpg|jpeg|png|webp|gif|svg)(\?.*)?$/i', $raw_url)) {
                $image_value = htmlspecialchars($raw_url, ENT_QUOTES, 'UTF-8');
            }
            else {
                $error = "Invalid image URL. Please enter a direct link ending in .jpg, .png, .webp etc.";
            }
        }
    }

    // ── Insert into DB ────────────────────────────────────────────────
    if (!$error) {
        if (empty($name) || $category_id <= 0 || $price < 0 || $stock < 0) {
            $error = "Please fill in all required fields correctly.";
        }
        else {
            $sql = "INSERT INTO products (category_id, name, description, price, stock, image)
                     VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "issdis",
                $category_id, $name, $description, $price, $stock, $image_value);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Product <strong>" . htmlspecialchars($name) . "</strong> added successfully!";
            }
            else {
                $error = "Database error: " . mysqli_error($conn);
            }
        }
    }
}

// Categories for dropdown
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card glass-card border-0 shadow-sm mb-5">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-plus-circle me-2"></i>Add New Product</h5>
                    <a href="manage_products.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold">
                        <i class="fas fa-arrow-left me-1"></i>Back
                    </a>
                </div>
                <div class="card-body p-4">

                    <?php if ($error): ?>
                    <div class="alert alert-danger border-0 shadow-sm">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                    <?php
endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success border-0 shadow-sm">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                    <?php
endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data" id="addProductForm">

                        <!-- Product Name & Category -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name"
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                                    <option value="<?php echo $category['id']; ?>"
                                        <?php echo(isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                    <?php
endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Price & Stock -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label fw-semibold">Price (&#8377;) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">&#8377;</span>
                                    <input type="number" class="form-control" id="price" name="price"
                                           value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>"
                                           step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="stock" class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="stock" name="stock"
                                       value="<?php echo isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : '0'; ?>"
                                       min="0" required>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?php
echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '';
?></textarea>
                        </div>

                        <!-- ======= IMAGE SECTION ======= -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Product Image</label>

                            <!-- Radio Toggle -->
                            <div class="d-flex gap-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="image_type"
                                           id="opt_upload" value="upload" checked
                                           onchange="toggleImageInput(this.value)">
                                    <label class="form-check-label" for="opt_upload">
                                        <i class="fas fa-upload me-1 text-primary"></i> Upload Image
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="image_type"
                                           id="opt_url" value="url"
                                           onchange="toggleImageInput(this.value)">
                                    <label class="form-check-label" for="opt_url">
                                        <i class="fas fa-link me-1 text-success"></i> Image URL
                                    </label>
                                </div>
                            </div>

                            <!-- File Upload Panel -->
                            <div id="panel_upload">
                                <div class="border rounded p-3 bg-light">
                                    <input type="file" class="form-control" id="product_image"
                                           name="product_image" accept="image/jpeg,image/png,image/webp,image/gif"
                                           onchange="previewImage(this)">
                                    <div class="form-text mt-1">Allowed: JPG, JPEG, PNG, WEBP, GIF &middot; Max size: 5 MB</div>
                                    <!-- Live preview -->
                                    <div id="upload_preview" class="mt-2" style="display:none;">
                                        <img id="upload_preview_img" src="" alt="Preview"
                                             class="img-thumbnail" style="max-height:160px;">
                                    </div>
                                </div>
                            </div>

                            <!-- URL Input Panel -->
                            <div id="panel_url" style="display:none;">
                                <div class="border rounded p-3 bg-light">
                                    <input type="url" class="form-control" id="image_url" name="image_url"
                                           placeholder="https://example.com/product-image.jpg"
                                           value="<?php echo isset($_POST['image_url']) ? htmlspecialchars($_POST['image_url']) : ''; ?>"
                                           onchange="previewUrl(this.value)" oninput="previewUrl(this.value)">
                                    <div class="form-text mt-1">
                                        Enter a direct URL to the image (must end in .jpg, .png, .webp, etc.)
                                    </div>
                                    <!-- Live preview -->
                                    <div id="url_preview" class="mt-2" style="display:none;">
                                        <img id="url_preview_img" src="" alt="URL Preview"
                                             class="img-thumbnail" style="max-height:160px;"
                                             onerror="this.parentElement.style.display='none'">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- ======= END IMAGE SECTION ======= -->

                        <hr class="my-4">
                        <div class="d-flex gap-3 justify-content-end">
                            <a href="manage_products.php" class="btn btn-light rounded-pill px-4 fw-bold shadow-sm">Cancel</a>
                            <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i>Publish Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleImageInput(type) {
    document.getElementById('panel_upload').style.display = (type === 'upload') ? '' : 'none';
    document.getElementById('panel_url').style.display    = (type === 'url')    ? '' : 'none';
}

function previewImage(input) {
    const preview    = document.getElementById('upload_preview');
    const previewImg = document.getElementById('upload_preview_img');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src    = e.target.result;
            preview.style.display = '';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

function previewUrl(url) {
    const preview    = document.getElementById('url_preview');
    const previewImg = document.getElementById('url_preview_img');
    if (url.trim() !== '') {
        previewImg.src        = url;
        preview.style.display = '';
    } else {
        preview.style.display = 'none';
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
