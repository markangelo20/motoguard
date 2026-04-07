<?php
session_start();

if(!isset($_SESSION['loggedin'])){
    header("Location: login.php");
    exit();
}

// FIX: Check kung existing ang geofence key, kung wala, gumamit ng default values
if (isset($_SESSION['geofence'])) {
    $geofence = $_SESSION['geofence'];
} else {
    // Default values (Halimbawa: Manila coordinates) para hindi mag-error ang JS
    $geofence = [
        'lat' => 14.5995, 
        'lng' => 120.9842, 
        'radius' => 100 // default 100 meters
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotorGuard | Live Tracking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        :root {
            --bg-color: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.8);
            --primary: #38bdf8;
            --secondary: #22c55e;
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
            min-height: 100vh;
            padding: 20px; 
            box-sizing: border-box;
        }

        .container { width: 100%; max-width: 420px; }

        h2 { 
            font-size: 1.5rem; 
            letter-spacing: -0.5px; 
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .map-card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            margin-bottom: 15px;
            overflow: hidden;
        }

        #map { 
            width: 100%; 
            height: 400px; 
            border-radius: 18px;
            background: #1e293b;
            z-index: 1;
        }

        .info-bar {
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .status-dot {
            height: 8px; width: 8px;
            background-color: var(--secondary);
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
            box-shadow: 0 0 10px var(--secondary);
        }

        .btn { 
            width: 100%; 
            padding: 15px; 
            border-radius: 16px; 
            font-size: 15px; 
            font-weight: 600;
            cursor: pointer; 
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 10px;
            text-decoration: none;
            box-sizing: border-box;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-locate { background: var(--primary); color: #0f172a; border: none; }
        .btn-locate:hover { background: #7dd3fc; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(56, 189, 248, 0.4); }
        .btn-back { background: rgba(255, 255, 255, 0.05); color: var(--text-main); }
        .btn-back:hover { background: rgba(255, 255, 255, 0.1); transform: translateY(-2px); }

        .user-location-dot {
            background: #fff;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 3px solid var(--secondary);
            box-shadow: 0 0 15px var(--secondary);
        }
    </style>
</head>
<body>

<div class="container">
    <h2><i class="fa-solid fa-satellite-dish" style="color: var(--primary);"></i> Live Tracking</h2>

    <div class="map-card">
        <div id="map"></div>
        <div class="info-bar">
            <span><span class="status-dot"></span> GPS Signal: Strong</span>
            <span>Radius: <?php echo htmlspecialchars($geofence['radius']); ?>m</span>
        </div>
    </div>

    <button class="btn btn-locate" onclick="findMyLocation()">
        <i class="fa-solid fa-location-crosshairs"></i> Locate My Position
    </button>

    <a href="dashboard.php" class="btn btn-back">
        <i class="fa-solid fa-house"></i> Return to Dashboard
    </a>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
let map, motorMarker, userMarker, circle;
// Pinapasa natin ang PHP values sa JS na may fallback values
let lat = <?php echo json_encode($geofence['lat']); ?>;
let lng = <?php echo json_encode($geofence['lng']); ?>;
let radius = <?php echo json_encode($geofence['radius']); ?>;

function initLeaflet() {
    map = L.map('map', {
        zoomControl: false,
        attributionControl: true
    }).setView([lat, lng], 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const motorIcon = L.divIcon({
        className: 'motor-icon',
        html: `<div style="background-color: var(--primary); width: 14px; height: 14px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 10px var(--primary);"></div>`,
        iconSize: [14, 14],
        iconAnchor: [7, 7]
    });

    motorMarker = L.marker([lat, lng], { icon: motorIcon }).addTo(map).bindPopup("Motorcycle Location");

    circle = L.circle([lat, lng], {
        color: 'var(--primary)',
        fillColor: 'var(--primary)',
        fillOpacity: 0.15,
        weight: 1,
        radius: radius
    }).addTo(map);
}

function findMyLocation() {
    if (!navigator.geolocation) {
        alert("Geolocation is not supported by your browser.");
        return;
    }

    const btn = document.querySelector('.btn-locate');
    const originalContent = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Locating...';

    navigator.geolocation.getCurrentPosition((position) => {
        const uLat = position.coords.latitude;
        const uLng = position.coords.longitude;

        if (userMarker) {
            userMarker.setLatLng([uLat, uLng]);
        } else {
            const userIcon = L.divIcon({
                className: 'user-location-icon',
                html: '<div class="user-location-dot"></div>',
                iconSize: [12, 12],
                iconAnchor: [6, 6]
            });
            userMarker = L.marker([uLat, uLng], { icon: userIcon }).addTo(map).bindPopup("You are here");
        }

        const group = new L.featureGroup([motorMarker, userMarker]);
        map.fitBounds(group.getBounds().pad(0.5));
        
        btn.innerHTML = originalContent;
    }, (error) => {
        btn.innerHTML = originalContent;
        alert("GPS Error: Pakisiguro na naka-ON ang Location at gumagamit ka ng HTTPS.");
    }, { enableHighAccuracy: true });
}

initLeaflet();
</script>

</body>
</html>