<!doctype html>
<html lang="id">
<style>
/* Sidebar styling */
#sidebar {
    background: linear-gradient(180deg, #ffeff7, #ffffff);
    border-right: 1px solid #ffd1e6;
}

.nav-link {
    color: #666;
    padding: 12px 15px;
    margin: 2px 10px;
    border-radius: 10px;
    transition: all 0.3s;
}

.nav-link:hover {
    background: linear-gradient(90deg, #ffebf3, #ffe6f0);
    color: #ff2f92;
}

.nav-link.active {
    background: linear-gradient(90deg, #ff2f92, #ff77c8);
    color: white !important;
    box-shadow: 0 4px 8px rgba(255, 47, 146, 0.2);
}

/* Main content area */
main {
    padding-top: 20px;
    min-height: calc(100vh - 70px);
}

/* Responsive */
@media (max-width: 768px) {
    #sidebar {
        min-height: auto;
        position: static;
    }
}
</style>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sistem Informasi Absensi MAN2 Asahan</title>
    <link href="../assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">

     <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Font Awesome (opsional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS (jika menggunakan tabel) -->
    <!-- <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"> -->
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- jQuery (jika diperlukan) -->
    <!-- <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script> -->

    <style>
        .navbar {
            height: 70px;
        }
    </style>
</head>

<body>