document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('route-map');
    const destinationsElement = document.getElementById('destinations-map');
    if (!window.L) {
        return;
    }

    function createMap(element, zoom) {
        const map = L.map(element, { scrollWheelZoom: false }).setView([28.1, 84.4], zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        return map;
    }

    if (mapElement) {
        const places = JSON.parse(mapElement.dataset.places || '[]');
        const route = JSON.parse(mapElement.dataset.route || '[]');
        const map = createMap(mapElement, 7);

        places.forEach(function (place) {
            L.marker([place.lat, place.lon]).addTo(map).bindPopup(place.name);
        });

        if (route.length) {
            const points = route.map(function (place) { return [place.lat, place.lon]; });
            const line = L.polyline(points, { color: '#267b68', weight: 4, opacity: 0.85 }).addTo(map);
            map.fitBounds(line.getBounds(), { padding: [40, 40] });
        }
    }

    if (destinationsElement) {
        const places = JSON.parse(destinationsElement.dataset.places || '[]');
        const map = createMap(destinationsElement, 6);
        const bounds = [];

        places.forEach(function (place) {
            const point = [place.lat, place.lon];
            bounds.push(point);
            const link = document.createElement('a');
            link.href = 'destination-details.php?slug=' + encodeURIComponent(place.slug);
            link.textContent = place.name;
            L.marker(point).addTo(map).bindPopup(link);
        });

        if (bounds.length) {
            map.fitBounds(bounds, { padding: [36, 36] });
        }
    }
});
