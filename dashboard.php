<?php
session_start();

if(!isset($_SESSION['loggedin'])){
    header("Location: login.php");
    exit();
}

$engineStatus = isset($_SESSION['engine_status']) ? $_SESSION['engine_status'] : "ENABLED";
$username = $_SESSION['firstname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MotorGuard Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --bg-color: #0f172a;
        --card-bg: rgba(30, 41, 59, 0.7);
        --primary: #38bdf8;
        --danger: #ef4444;
        --success: #22c55e;
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
    }

    body { 
        margin: 0; 
        font-family: 'Segoe UI', Roboto, sans-serif; 
        background: radial-gradient(circle at top left, #1e293b, #0f172a);
        color: var(--text-main);
        display: flex; 
        justify-content: center; 
        align-items: center; 
        min-height: 100vh;
        padding: 20px; 
        box-sizing: border-box;
    }

    .container { 
        width: 100%; 
        max-width: 400px; 
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .header-section { 
        width: 100%;
        text-align: center; 
        margin-bottom: 25px; 
    }

    h2 { 
        font-size: 1.8rem; 
        margin: 0;
        display: flex;
        justify-content: center; 
        align-items: center;
        gap: 12px;
        background: linear-gradient(to right, #fff, var(--primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .welcome-msg { color: var(--text-muted); margin: 5px 0 0 0; font-size: 0.95rem; }

    .card { 
        background: var(--card-bg); 
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        padding: 25px; 
        border-radius: 28px; 
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 25px 50px rgba(0,0,0,0.5);
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center; 
        box-sizing: border-box;
    }

    .status-container {
        width: 100%;
        text-align: center;
        padding: 5px 0 20px 0;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        border-radius: 100px;
        font-size: 0.8rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 12px;
    }

    /* Pulse Animations */
    @keyframes pulse-green {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }

    @keyframes pulse-red {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    .status-safe { 
        background: rgba(34, 197, 94, 0.1); 
        color: var(--success); 
        border: 1px solid var(--success);
        animation: pulse-green 2s infinite;
    }
    
    .status-disabled { 
        background: rgba(239, 68, 68, 0.1); 
        color: var(--danger); 
        border: 1px solid var(--danger);
        animation: pulse-red 2s infinite;
    }

    .engine-desc { font-size: 1.25rem; font-weight: 700; margin-bottom: 5px; }

    .btn-link {
        width: 100%;
        text-decoration: none;
        display: flex;
        justify-content: center;
    }

    .btn { 
        width: 100%; 
        padding: 16px; 
        margin-top: 12px; 
        border: none; 
        border-radius: 18px; 
        font-size: 15px; 
        font-weight: 700;
        cursor: pointer; 
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        box-sizing: border-box;
    }

    .btn-blue { background: linear-gradient(135deg, var(--primary), #0ea5e9); color: #0f172a; }
    .btn-kill-active { background: rgba(239, 68, 68, 0.1); color: var(--danger); border: 2px solid var(--danger); margin-top: 20px; }
    .btn-kill-restore { background: rgba(34, 197, 94, 0.1); color: var(--success); border: 2px solid var(--success); margin-top: 20px; }
    
    .btn-logout {
        background: transparent;
        color: var(--text-muted);
        border: 1px solid rgba(255, 255, 255, 0.1);
        margin-top: 25px;
        max-width: 250px;
    }

    .btn:hover { transform: translateY(-3px); opacity: 0.9; }

</style>
</head>
<body>

<div class="container">
    <div class="header-section">
        <h2><i class="fa-solid fa-motorcycle"></i> MotorGuard</h2>
        <p class="welcome-msg">Good day, <b><?php echo $username; ?></b>. System is active.</p>
    </div>

    <div class="card">
        <div class="status-container">
            <?php if($engineStatus == "DISABLED"): ?>
                <span class="status-badge status-disabled">
                    <i class="fa-solid fa-burst"></i> Engine Killed
                </span>
                <div class="engine-desc">System Locked Down</div>
            <?php else: ?>
                <span class="status-badge status-safe">
                    <i class="fa-solid fa-shield-halved"></i> System Secure
                </span>
                <div class="engine-desc">Engine in Safe Zone</div>
            <?php endif; ?>
        </div>

        <a href="live_tracking.php" class="btn-link">
            <button class="btn btn-blue"><i class="fa-solid fa-location-crosshairs"></i> View Live Tracking</button>
        </a>
        
        <a href="set_geofence.php" class="btn-link">
            <button class="btn btn-blue"><i class="fa-solid fa-draw-polygon"></i> Set Geofence</button>
        </a>
        
        <div style="width: 100%; margin-top: 15px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 5px; display: flex; justify-content: center;">
            <?php if($engineStatus == "DISABLED"): ?>
                <a href="engine_kill.php?action=restore" class="btn-link">
                    <button class="btn btn-kill-restore"><i class="fa-solid fa-plug-circle-check"></i> Restore Power</button>
                </a>
            <?php else: ?>
                <a href="engine_kill.php?action=kill" class="btn-link">
                    <button class="btn btn-kill-active"><i class="fa-solid fa-power-off"></i> Activate Kill Switch</button>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <a href="logout.php" class="btn-link">
        <button class="btn btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout Securely</button>
    </a>
</div>

</body>
</html>