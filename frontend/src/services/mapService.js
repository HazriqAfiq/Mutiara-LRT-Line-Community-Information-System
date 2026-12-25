/**
 * services/mapService.js
 *
 * Geographic data service for stations, construction zones, closure markers,
 * and the gazetted LRT Mutiara Line polyline.
 */
import api from './api';
import { getRoadClosures } from './roadClosureService';

/**
 * Fetch all planned and gazetted stations along the LRT Mutiara Line.
 * @returns {Promise<{ data: Array }>}
 */
export async function getStations() {
  const response = await api.get('/stations');
  const rows = Array.isArray(response.data) ? response.data : [];
  return {
    data: rows.map((station) => ({
      ...station,
      latitude: Number(station.latitude),
      longitude: Number(station.longitude),
      type: 'station',
    })),
  };
}

/**
 * Fetch active and scheduled construction zones along the rail alignment.
 * @returns {Promise<{ data: Array }>}
 */
export async function getConstructionZones() {
  const response = await api.get('/construction-zones');
  const rows = Array.isArray(response.data) ? response.data : [];
  return {
    data: rows.map((zone) => ({
      ...zone,
      latitude: Number(zone.latitude),
      longitude: Number(zone.longitude),
      type: 'construction_zone',
    })),
  };
}

/**
 * Fetch road closure markers derived directly from road_closures records.
 * Keeps closures without valid numeric coordinates off the map.
 *
 * @returns {Promise<{ data: Array }>}
 */
export async function getRoadClosureMarkers() {
  const response = await getRoadClosures();
  const rawList = response?.data || [];

  const validClosures = rawList
    .filter((closure) => {
      const lat = Number(closure.latitude);
      const lng = Number(closure.longitude);
      return (
        closure.latitude !== null &&
        closure.longitude !== null &&
        closure.latitude !== undefined &&
        closure.longitude !== undefined &&
        closure.latitude !== '' &&
        closure.longitude !== '' &&
        !Number.isNaN(lat) &&
        !Number.isNaN(lng) &&
        lat !== 0 &&
        lng !== 0
      );
    })
    .map((closure) => ({
      id: `rc-${closure.id}`,
      road_closure_id: closure.id,
      type: 'road_closure',
      name: closure.title || closure.road_name,
      road_name: closure.road_name,
      location: closure.location,
      latitude: Number(closure.latitude),
      longitude: Number(closure.longitude),
      description: closure.description,
      start_date: closure.start_date,
      end_date: closure.end_date,
      status: closure.status,
      alternative_route: closure.alternative_route,
      pedestrian_access: closure.pedestrian_access,
    }));

  return { data: validClosures };
}

/**
 * Fetch all combined map locations across Stations, Construction Zones, and Road Closures.
 * @returns {Promise<{ data: Array }>}
 */
export async function getMapLocations() {
  const response = await api.get('/map/locations');
  const rows = Array.isArray(response.data) ? response.data : [];
  return {
    data: rows.map((item) => ({
      ...item,
      latitude: Number(item.latitude),
      longitude: Number(item.longitude),
    })),
  };
}

/**
 * Fetch the gazetted LRT Mutiara Line polyline path coordinates.
 * @returns {Promise<{ data: Array<[number, number]> }>}
 */
export async function getRoutePolyline() {
  const response = await api.get('/map/polyline');
  return {
    data: Array.isArray(response.data) ? response.data : [],
  };
}
