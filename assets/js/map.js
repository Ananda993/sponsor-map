/**
 * SponsorMap - Map JavaScript
 * Leaflet.js implementation for interactive sponsor mapping
 * 
 * @requires Leaflet.js (https://leafletjs.com/)
 */

// Global map variable
let sponsorMap;
let markers = [];

// Status color mapping
const statusColors = {
    'Belum Dihubungi': '#6c757d',     // Gray
    'Sudah Dihubungi': '#0dcaf0',     // Cyan
    'Menunggu Respon': '#ffc107',    // Yellow
    'Tertarik': '#198754',            // Green
    'Ditolak': '#dc3545',             // Red
    'Deal': '#6f42c1'                 // Purple
};

// Status icon mapping (Bootstrap Icons)
const statusIcons = {
    'Belum Dihubungi': 'person-x',
    'Sudah Dihubungi': 'person-check',
    'Menunggu Respon': 'clock',
    'Tertarik': 'hand-thumbs-up',
    'Ditolak': 'hand-thumbs-down',
    'Deal': 'award'
};

// Default center: Denpasar, Bali
const defaultCenter = [-8.6500, 115.2167];
const defaultZoom = 12;

/**
 * Initialize the map
 * @param {string} mapId - HTML element ID for the map container
 * @param {Array} sponsors - Array of sponsor data
 */
function initMap(mapId, sponsors = []) {
    // Check if map is already initialized
    if (sponsorMap) {
        sponsorMap.remove();
        markers = [];
    }
    
    // Initialize the map
    sponsorMap = L.map(mapId).setView(defaultCenter, defaultZoom);
    
    // Add OpenStreetMap base layer
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 18,
        tileSize: 512,
        zoomOffset: -1
    }).addTo(sponsorMap);
    
    // Add sponsors to map
    addSponsorsToMap(sponsors);
    
    // Fit bounds to all markers if there are sponsors
    if (sponsors.length > 0) {
        fitMapToMarkers();
    }
    
    // Add custom controls
    addMapControls();
}

/**
 * Add sponsors to the map
 * @param {Array} sponsors - Array of sponsor data
 */
function addSponsorsToMap(sponsors) {
    // Clear existing markers
    clearMarkers();
    
    sponsors.forEach(function(sponsor) {
        addMarker(sponsor);
    });
}

/**
 * Add a single sponsor marker to the map
 * @param {Object} sponsor - Sponsor data object
 */
function addMarker(sponsor) {
    // Validate coordinates
    if (!sponsor.latitude || !sponsor.longitude) {
        console.warn('Invalid coordinates for sponsor:', sponsor.nama_perusahaan);
        return;
    }
    
    const lat = parseFloat(sponsor.latitude);
    const lng = parseFloat(sponsor.longitude);
    const status = sponsor.status || 'Belum Dihubungi';
    const color = statusColors[status] || '#6c757d';
    const iconName = statusIcons[status] || 'geo-alt';
    
    // Create custom icon
    const customIcon = L.divIcon({
        html: `<div class="marker-icon" style="background-color: ${color}; border: 2px solid white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-${iconName}" style="color: white; font-size: 14px;"></i>
                </div>`,
        className: 'marker-custom',
        iconSize: [30, 30],
        iconAnchor: [15, 15],
        popupAnchor: [0, -15]
    });
    
    // Create marker
    const marker = L.marker([lat, lng], { icon: customIcon }).addTo(sponsorMap);
    
    // Add popup content
    const popupContent = createPopupContent(sponsor);
    marker.bindPopup(popupContent);
    
    // Add to markers array
    markers.push({
        marker: marker,
        sponsor: sponsor
    });
}

/**
 * Create popup HTML content for a sponsor
 * @param {Object} sponsor - Sponsor data object
 * @returns {string} HTML string for popup
 */
function createPopupContent(sponsor) {
    // Get tier badge class
    const tierClass = getTierBadgeClass(sponsor.tier || 'Bronze');
    const statusClass = getStatusBadgeClass(sponsor.status || 'Belum Dihubungi');
    
    // Format phone number
    const phone = sponsor.nomor_whatsapp ? formatPhoneNumber(sponsor.nomor_whatsapp) : '-';
    const email = sponsor.email || '-';
    
    // Format follow up date
    const followupDate = sponsor.tanggal_followup_berikutnya ? 
        new Date(sponsor.tanggal_followup_berikutnya).toLocaleDateString('id-ID') : '-';
    
    // Check if follow up is needed
    const followupLabel = isFollowUpNeeded(sponsor.tanggal_followup_berikutnya) ? 
        '<span class="badge bg-danger">Perlu Follow Up</span>' : 
        '<span class="badge bg-success">OK</span>';
    
    return `
        <div class="popup-container">
            <h4 class="popup-title mb-2">${escapeHtml(sponsor.nama_perusahaan)}</h4>
            <p class="popup-address mb-2">
                <i class="bi bi-geo-alt me-1"></i> ${escapeHtml(sponsor.alamat)}
            </p>
            <hr class="my-2">
            <table class="popup-table">
                <tr>
                    <td class="popup-label"><i class="bi bi-person me-1"></i> Kontak</td>
                    <td class="popup-value">${escapeHtml(sponsor.nama_kontak)}</td>
                </tr>
                <tr>
                    <td class="popup-label"><i class="bi bi-whatsapp me-1"></i> WhatsApp</td>
                    <td class="popup-value">${escapeHtml(phone)}</td>
                </tr>
                <tr>
                    <td class="popup-label"><i class="bi bi-envelope me-1"></i> Email</td>
                    <td class="popup-value">${escapeHtml(email)}</td>
                </tr>
                <tr>
                    <td class="popup-label"><i class="bi bi-award me-1"></i> Tier</td>
                    <td class="popup-value"><span class="badge ${tierClass}">${escapeHtml(sponsor.tier || 'Bronze')}</span></td>
                </tr>
                <tr>
                    <td class="popup-label"><i class="bi bi-activity me-1"></i> Status</td>
                    <td class="popup-value"><span class="badge ${statusClass}">${escapeHtml(sponsor.status || 'Belum Dihubungi')}</span></td>
                </tr>
                <tr>
                    <td class="popup-label"><i class="bi bi-calendar-check me-1"></i> Follow Up</td>
                    <td class="popup-value">${followupLabel} ${followupDate !== '-' ? followupDate : ''}</td>
                </tr>
                <tr>
                    <td class="popup-label"><i class="bi bi-sticky me-1"></i> Catatan</td>
                    <td class="popup-value">${escapeHtml(sponsor.catatan || '-')}</td>
                </tr>
            </table>
            <div class="popup-footer mt-2 text-center">
                <a href="sponsor_detail.php?id=${sponsor.id}" class="btn btn-sm btn-primary">
                    <i class="bi bi-eye me-1"></i> Lihat Detail
                </a>
            </div>
        </div>
    `;
}

/**
 * Get tier badge CSS class
 * @param {string} tier - Sponsor tier
 * @returns {string} CSS class for badge
 */
function getTierBadgeClass(tier) {
    const tierClasses = {
        'Bronze': 'badge-tier-bronze',
        'Silver': 'badge-tier-silver',
        'Gold': 'badge-tier-gold',
        'Platinum': 'badge-tier-platinum'
    };
    return tierClasses[tier] || 'badge-tier-bronze';
}

/**
 * Get status badge CSS class
 * @param {string} status - Sponsor status
 * @returns {string} CSS class for badge
 */
function getStatusBadgeClass(status) {
    const statusClasses = {
        'Belum Dihubungi': 'badge-status-belum',
        'Sudah Dihubungi': 'badge-status-sudah',
        'Menunggu Respon': 'badge-status-menunggu',
        'Tertarik': 'badge-status-tertarik',
        'Ditolak': 'badge-status-ditolak',
        'Deal': 'badge-status-deal'
    };
    return statusClasses[status] || 'badge-status-belum';
}

/**
 * Check if sponsor needs follow up (date is today or past)
 * @param {string} dateString - Date string in YYYY-MM-DD format
 * @returns {boolean} True if follow up is needed
 */
function isFollowUpNeeded(dateString) {
    if (!dateString) return false;
    
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    const followUpDate = new Date(dateString + 'T00:00:00');
    
    return followUpDate <= today;
}

/**
 * Format phone number
 * @param {string} phone - Phone number
 * @returns {string} Formatted phone number
 */
function formatPhoneNumber(phone) {
    // Simple formatting for Indonesian numbers
    if (!phone) return phone;
    
    // Remove all non-digit characters
    const digits = phone.replace(/\D/g, '');
    
    // Format as +62 if it starts with 0
    if (digits.startsWith('0') && digits.length > 1) {
        return '+62 ' + digits.substring(1);
    }
    
    return phone;
}

/**
 * Escape HTML special characters
 * @param {string} text - Text to escape
 * @returns {string} Escaped text
 */
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Fit map to show all markers
 */
function fitMapToMarkers() {
    if (markers.length === 0) return;
    
    const group = new L.featureGroup(markers.map(m => m.marker));
    sponsorMap.fitBounds(group.getBounds(), { padding: [20, 20] });
}

/**
 * Clear all markers from the map
 */
function clearMarkers() {
    markers.forEach(function(m) {
        if (m.marker) {
            sponsorMap.removeLayer(m.marker);
        }
    });
    markers = [];
}

/**
 * Add custom controls to the map
 */
function addMapControls() {
    // Add locate me button
    L.control.locate({
        position: 'topright',
        strings: {
            title: 'Lokasi Saya'
        },
        locateOptions: {
            maxZoom: 16
        }
    }).addTo(sponsorMap);
    
    // Add fullscreen button
    L.control.fullscreen({
        position: 'topright',
        title: 'Layar Penuh',
        titleCancel: 'Keluar Layar Penuh'
    }).addTo(sponsorMap);
    
    // Add reset view button
    const resetControl = L.control({ position: 'topright' });
    resetControl.onAdd = function(map) {
        const div = L.DomUtil.create('div', 'map-control-reset leaflet-bar leaflet-control');
        div.innerHTML = '<a href="#" title="Reset View"><i class="bi bi-arrow-clockwise"></i></a>';
        div.style.backgroundColor = 'white';
        div.style.boxShadow = '0 1px 5px rgba(0,0,0,0.4)';
        
        div.onclick = function() {
            sponsorMap.setView(defaultCenter, defaultZoom);
            return false;
        };
        
        return div;
    };
    resetControl.addTo(sponsorMap);
}

/**
 * Update markers on the map (for dynamic updates)
 * @param {Array} sponsors - Updated array of sponsor data
 */
function updateMap(sponsors) {
    addSponsorsToMap(sponsors);
    fitMapToMarkers();
}

/**
 * Add a single new sponsor to the map
 * @param {Object} sponsor - New sponsor data
 */
function addSponsorToMap(sponsor) {
    addMarker(sponsor);
    fitMapToMarkers();
}

/**
 * Remove a sponsor marker from the map
 * @param {number} sponsorId - Sponsor ID to remove
 */
function removeSponsorFromMap(sponsorId) {
    markers = markers.filter(m => {
        if (m.sponsor.id == sponsorId) {
            sponsorMap.removeLayer(m.marker);
            return false;
        }
        return true;
    });
}

/**
 * Refresh the map with new data
 * @param {Array} sponsors - New sponsor data array
 */
function refreshMap(sponsors) {
    clearMarkers();
    addSponsorsToMap(sponsors);
    fitMapToMarkers();
}

// Make functions available globally
window.SponsorMap = {
    init: initMap,
    addSponsor: addSponsorToMap,
    removeSponsor: removeSponsorFromMap,
    refresh: refreshMap,
    update: updateMap,
    fitToMarkers: fitMapToMarkers,
    clearMarkers: clearMarkers,
    getStatusColor: function(status) { return statusColors[status] || '#6c757d'; }
};

// Auto-initialize map if element exists
document.addEventListener('DOMContentLoaded', function() {
    const mapElement = document.getElementById('sponsorMap');
    if (mapElement && typeof L !== 'undefined') {
        // If no sponsors data is provided, initialize empty map
        if (!window.sponsorData) {
            window.SponsorMap.init('sponsorMap', []);
        } else {
            window.SponsorMap.init('sponsorMap', window.sponsorData);
        }
    }
});
