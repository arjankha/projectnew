<?php
/**
 * Dashboard CSS Include
 * Custom styles for the dashboard
 */
?>
<style>
    .stats-card {
        border-radius: 15px;
        border: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
        overflow: hidden;
    }
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    .welcome-card {
        background: linear-gradient(135deg, #1f8ef1 0%, #1572e8 100%);
        color: white;
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 6px 20px rgba(31,142,241,0.3);
    }
    .icon-big {
        font-size: 2.5rem;
        width: 70px;
        height: 70px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: rgba(255,255,255,0.1);
        backdrop-filter: blur(10px);
    }
    .card-stats .card-body {
        padding: 1.5rem;
    }
    .numbers h4 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0;
        background: linear-gradient(45deg, #333, #666);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .card-category {
        font-size: 0.9rem;
        color: #6c757d;
        margin-bottom: 0.5rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .card-round {
        border-radius: 15px;
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
    }
    .card-round:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.12);
    }
    .table-head-bg-info th {
        background: linear-gradient(90deg, #17a2b8, #138496);
        color: white;
        border: none;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
    }
    .avatar {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }
    .avatar-xs {
        width: 24px;
        height: 24px;
        font-size: 0.7rem;
    }
    .avatar-sm {
        width: 32px;
        height: 32px;
        font-size: 0.8rem;
    }
    .avatar-title {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        font-weight: 600;
        text-transform: uppercase;
    }
    .avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .badge {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.375rem 0.75rem;
        border-radius: 50px;
    }
    @media (max-width: 768px) {
        .welcome-card {
            text-align: center;
            padding: 1.5rem;
        }
        .numbers h4 {
            font-size: 1.5rem;
        }
        .icon-big {
            width: 60px;
            height: 60px;
            font-size: 2rem;
        }
        .stats-card .card-body {
            padding: 1rem;
        }
    }
    .page-inner {
        padding-top: 1rem;
    }
    .card-title {
        font-weight: 600;
        color: #333;
    }
    .text-muted {
        color: #6c757d !important;
    }
    
    /* Sidebar menu improvements */
    .sidebar .nav-collapse {
        transition: all 0.3s ease;
    }
    .sidebar .nav-collapse .nav li a {
        padding: 10px 20px 10px 45px;
        color: #ccc;
        transition: all 0.3s;
        cursor: pointer;
    }
    .sidebar .nav-collapse .nav li a:hover {
        color: #fff;
        background: rgba(255,255,255,0.1);
    }
    .sidebar .nav-collapse .nav li a.active {
        color: #fff;
        background: rgba(255,255,255,0.15);
    }
    .sidebar .nav-item.submenu-open > a {
        color: #fff;
        background: rgba(255,255,255,0.1);
    }
    .sidebar .nav-item > a[data-bs-toggle="collapse"] {
        cursor: pointer;
        position: relative;
    }
    .sidebar .nav-item > a[data-bs-toggle="collapse"] .caret {
        transition: transform 0.3s ease;
    }
    .sidebar .nav-item.submenu-open > a .caret {
        transform: rotate(180deg);
    }
</style>