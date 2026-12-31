/**
 * Davangere Smart Civic System - Leaflet.js Map Helper
 * Center: Davangere, Karnataka (14.4644, 75.9218)
 */

window.DSCSMaps = {
  defaultLat: 14.4644,
  defaultLng: 75.9218,
  defaultZoom: 13,

  initPicker: function (mapId, latInputId, lngInputId, locateBtnId) {
    const mapEl = document.getElementById(mapId);
    if (!mapEl || typeof L === 'undefined') return null;

    const latInput = document.getElementById(latInputId);
    const lngInput = document.getElementById(lngInputId);
    const startLat = latInput && latInput.value ? parseFloat(latInput.value) : this.defaultLat;
    const startLng = lngInput && lngInput.value ? parseFloat(lngInput.value) : this.defaultLng;

    const map = L.map(mapId).setView([startLat, startLng], this.defaultZoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    let marker = null;
    if (latInput && latInput.value && lngInput && lngInput.value) {
      marker = L.marker([startLat, startLng], { draggable: true }).addTo(map);
      marker.on('dragend', () => {
        const pos = marker.getLatLng();
        latInput.value = pos.lat.toFixed(7);
        lngInput.value = pos.lng.toFixed(7);
      });
    }

    function setPoint(lat, lng) {
      if (latInput) latInput.value = Number(lat).toFixed(7);
      if (lngInput) lngInput.value = Number(lng).toFixed(7);
      if (marker) {
        marker.setLatLng([lat, lng]);
      } else {
        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', () => {
          const pos = marker.getLatLng();
          if (latInput) latInput.value = pos.lat.toFixed(7);
          if (lngInput) lngInput.value = pos.lng.toFixed(7);
        });
      }
      map.setView([lat, lng], 16);
    }

    map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng));

    const locateBtn = locateBtnId ? document.getElementById(locateBtnId) : null;
    if (locateBtn && navigator.geolocation) {
      locateBtn.addEventListener('click', () => {
        locateBtn.disabled = true;
        locateBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Detecting...';
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            setPoint(pos.coords.latitude, pos.coords.longitude);
            locateBtn.disabled = false;
            locateBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Use My Location';
          },
          () => {
            locateBtn.disabled = false;
            locateBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Use My Location';
            if (window.showToast) window.showToast('Unable to detect GPS location. Click on the map to pin manually.', 'warning');
          },
          { timeout: 8000 }
        );
      });
    }

    return map;
  },

  initViewer: function (mapId, lat, lng, popupText) {
    const mapEl = document.getElementById(mapId);
    if (!mapEl || typeof L === 'undefined') return null;

    const pLat = parseFloat(lat);
    const pLng = parseFloat(lng);
    if (Number.isNaN(pLat) || Number.isNaN(pLng)) return null;

    const map = L.map(mapId).setView([pLat, pLng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    const marker = L.marker([pLat, pLng]).addTo(map);
    if (popupText) {
      marker.bindPopup(popupText).openPopup();
    }
    return map;
  },
};
