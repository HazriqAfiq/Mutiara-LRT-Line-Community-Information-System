/**
 * services/mapService.js
 *
 * Geographic data for the Penang LRT Mutiara Line interactive construction and
 * traffic information map, through the Laravel API.
 *
 *   GET /api/stations
 *   GET /api/construction-zones
 *   GET /api/map/route
 *   GET /api/road-closures (through roadClosureService)
 */
import api from './api';
import { getRoadClosures } from './roadClosureService';

/**
 * Fetch all planned and gazetted stations along the LRT Mutiara Line.
 * @returns {Promise<{ data: Array }>}
 */
export async function getStations() {
  const response = await api.get('/stations');
  return {
    data: response.data.data.map((station) => ({
      ...station,
      id: `st-${station.id}`,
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
  return {
    data: response.data.data.map((zone) => ({
      ...zone,
      id: `cz-${zone.id}`,
      type: 'construction_zone',
      safetyNotice: zone.safety_notice,
    })),
  };
}

/**
 * Fetch road closure markers directly from the existing roadClosureService.
 * Excludes records without valid coordinates to preserve backward compatibility.
 *
 * @returns {Promise<{ data: Array }>}
 */
export async function getRoadClosureMarkers() {
  const response = await getRoadClosures();
  const rawList = response?.data || [];

  // Filter only records that have valid numeric geographic coordinates
  const validClosures = rawList
    .filter((closure) => {
      const lat = Number(closure.latitude);
      const lng = Number(closure.longitude);
      return (
        closure.latitude !== undefined &&
        closure.longitude !== undefined &&
        !isNaN(lat) &&
        !isNaN(lng) &&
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
  const [stationsRes, constructionRes, closuresRes] = await Promise.all([
    getStations(),
    getConstructionZones(),
    getRoadClosureMarkers(),
  ]);

  return {
    data: [
      ...stationsRes.data,
      ...constructionRes.data,
      ...closuresRes.data,
    ],
  };
}

/**
 * Fetch the gazetted LRT Mutiara Line polyline path coordinates.
 * @returns {Promise<{ data: Array<[number, number]> }>}
 */
export async function getRoutePolyline() {
  const response = await api.get('/map/route');
  return response.data;
}
