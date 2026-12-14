<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin — DOKEMAS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.10.5/dist/css/adminlte.min.css">
</head>
<body class="login-page bg-body-secondary">

{{-- Login --}}
<div id="login-view" class="login-box">
    <div class="card card-outline card-primary">
        <div class="card-header text-center">
            <span class="h3 fw-bold"><i class="bi bi-geo-alt-fill me-1"></i>DOKEMAS</span>
            <div class="small text-muted">Admin Panel</div>
        </div>
        <div class="card-body">
            <div id="login-error" class="alert alert-danger d-none py-2 small"></div>
            <form id="login-form" onsubmit="event.preventDefault()">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100" id="login-btn">Masuk</button>
            </form>
        </div>
    </div>
</div>

{{-- App --}}
<div id="app-view" class="app-wrapper d-none">
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i><span id="user-name"></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item text-danger" href="#" id="logout-btn"><i class="bi bi-box-arrow-right me-1"></i>Keluar</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>

    <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="#/dashboard" class="brand-link">
                <span class="brand-text fw-semibold">DOKEMAS Admin</span>
            </a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
                    <li class="nav-item"><a href="#/dashboard" class="nav-link" data-page="dashboard"><i class="nav-icon bi bi-speedometer2"></i><p>Dashboard</p></a></li>
                    <li class="nav-item"><a href="#/destinations" class="nav-link" data-page="destinations"><i class="nav-icon bi bi-map"></i><p>Destinasi</p></a></li>
                    <li class="nav-item"><a href="#/categories" class="nav-link" data-page="categories"><i class="nav-icon bi bi-tags"></i><p>Kategori</p></a></li>
                    <li class="nav-item"><a href="#/facilities" class="nav-link" data-page="facilities"><i class="nav-icon bi bi-cone-striped"></i><p>Fasilitas</p></a></li>
                    <li class="nav-item"><a href="#/reviews" class="nav-link" data-page="reviews"><i class="nav-icon bi bi-chat-square-text"></i><p>Ulasan</p></a></li>
                    <li class="nav-item"><a href="#/users" class="nav-link" data-page="users"><i class="nav-icon bi bi-people"></i><p>Pengguna</p></a></li>
                </ul>
            </nav>
        </div>
    </aside>

    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <h1 class="mb-0 fs-4" id="page-title">Dashboard</h1>
            </div>
        </div>
        <div class="app-content">
            <div class="container-fluid" id="page"></div>
        </div>
    </main>
</div>

{{-- Modal --}}
<div class="modal fade" id="modal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="modal-form">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-title"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modal-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="modal-submit">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toasts"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@4.10.5/dist/js/adminlte.min.js"></script>
<script src="/admin-assets/app.js"></script>
</body>
</html>
