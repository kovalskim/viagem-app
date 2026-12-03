import 'maplibre-gl/dist/maplibre-gl.css';
import './main.css';
import { Map } from 'maplibre-gl';

const container = document.getElementById('map');

if (container) {
	const apiKey = container.dataset.apiKey;

	const map = new Map({
		container,
		style: {
			version: 8,
			sources: {
				basemap: {
					type: 'raster',
					url: `https://api.mapy.com/v1/maptiles/basic/tiles.json?lang=cs&apikey=${apiKey}`,
					tileSize: 256,
				},
			},
			layers: [
				{ id: 'basemap', type: 'raster', source: 'basemap' },
			],
		},
		center: [15.3503, 50.4358], // Jičín
		zoom: 13,
	});

	map.on('load', () => {
		map.addSource('parcels', { type: 'geojson', data: '/api/parcels' });

		map.addLayer({
			id: 'parcels-fill',
			type: 'fill',
			source: 'parcels',
			paint: {
				'fill-color': '#3388ff',
				'fill-opacity': 0.15,
			},
			minzoom: 14
		});

		map.addLayer({
			id: 'parcels-line',
			type: 'line',
			source: 'parcels',
			paint: {
				'line-color': '#3388ff',
				'line-width': 1,
			},
			minzoom: 14
		});

		map.addLayer({
			id: 'parcels-label',
			type: 'symbol',
			source: 'parcels',
			minzoom: 17, // parcel numbers are only legible at close zoom; avoids label clutter
			layout: {
				'text-field': ['get', 'label'],
				'text-size': 12,
			},
			paint: {
				'text-color': '#1a1a1a',
				'text-halo-color': '#ffffff',
				'text-halo-width': 1,
			},
		});

		map.on('mouseenter', 'parcels-fill', () => {
			map.getCanvas().style.cursor = 'pointer';
		});

		map.on('mouseleave', 'parcels-fill', () => {
			map.getCanvas().style.cursor = '';
		});

		map.on('click', 'parcels-fill', (e) => {
			const feature = e.features?.[0];
			if (feature) {
				openParcelModal(feature.properties);
			}
		});
	});
}

const modal = document.getElementById('parcel-modal');

function openParcelModal(properties) {
	document.getElementById('parcel-modal-label').textContent = `Parcela ${properties.label}`;

	const location =
		properties.municipality && properties.municipality !== properties.zoningLabel
			? `${properties.zoningLabel} · obec ${properties.municipality}`
			: properties.zoningLabel ?? '—';
	document.getElementById('parcel-modal-location').textContent = location;

	document.getElementById('parcel-modal-land-type').textContent = properties.landTypeLabel ?? properties.landType ?? '—';
	document.getElementById('parcel-modal-land-use').textContent = properties.landUseLabel ?? properties.landUse ?? '—';
	document.getElementById('parcel-modal-area').textContent = `${properties.areaValue.toLocaleString('cs-CZ')} m²`;
	document.getElementById('parcel-modal-registry-updated-at').textContent = new Date(properties.registryUpdatedAt).toLocaleString('cs-CZ');
	document.getElementById('parcel-modal-synchronized-at').textContent = new Date(properties.synchronizedAt).toLocaleString('cs-CZ');
	modal.hidden = false;
}

if (modal) {
	modal.querySelector('.modal-close').addEventListener('click', () => {
		modal.hidden = true;
	});

	modal.addEventListener('click', (e) => {
		if (e.target === modal) {
			modal.hidden = true;
		}
	});
}
