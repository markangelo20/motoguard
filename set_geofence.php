<?php
session_start();
if(!isset($_SESSION['loggedin'])){
    header("Location: login.php");
    exit();
}

// Default values kung sakaling wala pang laman ang session
if(!isset($_SESSION['geofence'])){
    $_SESSION['geofence'] = ['lat' => 14.5995, 'lng' => 120.9842, 'radius' => 150];
}

$saved = false;
if(isset($_POST['save'])){
    $_SESSION['geofence']['lat'] = $_POST['lat'];
    $_SESSION['geofence']['lng'] = $_POST['lng'];
    $_SESSION['geofence']['radius'] = $_POST['radius'];
    $saved = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotorGuard | Set Geofence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        :root {
            --bg-color: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.8);
            --primary: #38bdf8;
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
            min-height: 100vh;
            padding: 20px; 
            box-sizing: border-box;
        }

        .container { width: 100%; max-width: 420px; }

        h2 { 
            font-size: 1.5rem; 
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }

        #map { 
            width: 100%; 
            height: 350px; 
            border-radius: 18px;
            margin-bottom: 15px;
            background: #1e293b;
            z-index: 1;
        }

        .control-group { margin-bottom: 20px; }
        
        .label-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        #radiusValue { color: var(--primary); font-weight: bold; }

        input[type=range] {
            -webkit-appearance: none;
            width: 100%;
            background: transparent;
        }
        input[type=range]::-webkit-slider-runnable-track {
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }
        input[type=range]::-webkit-slider-thumb {
            -webkit-appearance: none;
            height: 20px;
            width: 20px;
            border-radius: 50%;
            background: var(--primary);
            cursor: pointer;
            margin-top: -7px;
        }

        /* Unified Button Class */
        .btn { 
            width: 100%; 
            padding: 15px; 
            border-radius: 16px; 
            font-size: 15px; 
            font-weight: 700;
            cursor: pointer; 
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            box-sizing: border-box;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 12px;
        }

        .btn-locate { 
            background: rgba(34, 197, 94, 0.1); 
            color: var(--success); 
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        .btn-locate:hover { 
            background: rgba(34, 197, 94, 0.2);
            transform: translateY(-2px);
        }

        .btn-save { 
            background: var(--primary); 
            color: #0f172a; 
            border: none;
        }
        .btn-save:hover { 
            background: #7dd3fc;
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(56, 189, 248, 0.4); 
        }

        .btn-back { 
            background: rgba(255, 255, 255, 0.05); 
            color: var(--text-main); 
            margin-bottom: 0; /* Last element */
        }
        .btn-back:hover { 
            background: rgba(255, 255, 255, 0.1); 
            transform: translateY(-2px);
        }

        .toast {
            background: rgba(34, 197, 94, 0.2);
            color: var(--success);
            padding: 12px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--success);
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<div class="container">
    <h2><i class="fa-solid fa-draw-polygon" style="color: var(--primary);"></i> Set Geofence</h2>

    <?php if($saved): ?>
        <div class="toast"><i class="fa-solid fa-check-circle"></i> Perimeter security updated!</div>
    <?php endif; ?>

    <div class="card">
        <div id="map"></div>
        
        <form method="POST">
            <div class="control-group">
                <div class="label-row">
                    <span>Boundary Radius</span>
                    <span><span id="radiusValue"><?php echo $_SESSION['geofence']['radius']; ?></span> m</span>
                </div>
                <input type="range" id="radius" name="radius" min="10" max="500" value="<?php echo $_SESSION['geofence']['radius']; ?>" oninput="updateRadius(this.value)">
                
                <input type="hidden" name="lat" id="lat" value="<?php echo $_SESSION['geofence']['lat']; ?>">
                <input type="hidden" name="lng" id="lng" value="<?php echo $_SESSION['geofence']['lng']; ?>">
            </div>

            <button type="button" class="btn btn-locate" onclick="useCurrentLocation()">
                <i class="fa-solid fa-location-arrow"></i> Use My Location
            </button>

            <button name="save" class="btn btn-save">
                <i class="fa-solid fa-floppy-disk"></i> Update Security Zone
            </button>
        </form>

        <a href="dashboard.php" class="btn btn-back">
            <i class="fa-solid fa-house"></i> Return to Dashboard
        </a>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
let map, marker, circle;
let currentLat = parseFloat(document.getElementById('lat').value);
let currentLng = parseFloat(document.getElementById('lng').value);
let currentRadius = parseInt(document.getElementById('radius').value);

function initLeaflet() {
    map = L.map('map', { zoomControl: false }).setView([currentLat, currentLng], 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19
    }).addTo(map);

    marker = L.marker([currentLat, currentLng], { draggable: true }).addTo(map);

    circle = L.circle([currentLat, currentLng], {
        color: '#38bdf8',
        fillColor: '#38bdf8',
        fillOpacity: 0.2,
        weight: 2,
        radius: currentRadius
    }).addTo(map);

    marker.on('dragend', function(e) {
        const position = marker.getLatLng();
        updateInputs(position.lat, position.lng);
        circle.setLatLng(position);
    });
}

function updateRadius(val) {
    document.getElementById('radiusValue').innerText = val;
    circle.setRadius(parseInt(val));
}

function updateInputs(lat, lng) {
    document.getElementById('lat').value = lat;
    document.getElementById('lng').value = lng;
}

function useCurrentLocation() {
    if (!navigator.geolocation) {
        alert("Geolocation not supported.");
        return;
    }
    
    const locateBtn = document.querySelector('.btn-locate');
    locateBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Finding you...';

    navigator.geolocation.getCurrentPosition((position) => {
        const lat = position.coords.latitude;
        const lng = position.coords.longitude;
        const newPos = [lat, lng];

        marker.setLatLng(newPos);
        circle.setLatLng(newPos);
        map.flyTo(newPos, 17);
        updateInputs(lat, lng);
        locateBtn.innerHTML = '<i class="fa-solid fa-location-arrow"></i> Use My Location';
    }, (err) => {
        locateBtn.innerHTML = '<i class="fa-solid fa-location-arrow"></i> Use My Location';
        alert("Unable to get location. Make sure GPS is ON.");
    });
}

initLeaflet();
</script>

</body>
</html>