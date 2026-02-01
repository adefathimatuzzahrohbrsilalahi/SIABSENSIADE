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

    <style>
        .navbar {
            height: 70px;
        }
    </style>
</head>

<body>