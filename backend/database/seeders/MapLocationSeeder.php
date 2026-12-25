<?php

namespace Database\Seeders;

use App\Models\ConstructionZone;
use App\Models\RoutePoint;
use App\Models\Station;
use Illuminate\Database\Seeder;

class MapLocationSeeder extends Seeder
{
    public function run(): void
    {
        $stations = [
            ['code' => 'ST01', 'name' => 'Silicon Island Depot & Terminal', 'latitude' => 5.275, 'longitude' => 100.278, 'zone' => 'Zone 1: Southern Gateway & Airport', 'location' => 'Silicon Island, Southern Reclamation', 'description' => 'Southern terminal hub with primary maintenance depot and stabling yards.', 'status' => 'Gazetted Alignment', 'interchange' => 'Primary LRT Depot & Bus Feeder Terminal', 'sort_order' => 1],
            ['code' => 'ST02', 'name' => 'Permatang Damar Laut', 'latitude' => 5.2865, 'longitude' => 100.2755, 'zone' => 'Zone 1: Southern Gateway & Airport', 'location' => 'Jalan Permatang Damar Laut, Bayan Lepas', 'description' => 'Elevated station serving local residential communities and southern coastal fisheries.', 'status' => 'Gazetted Alignment', 'interchange' => null, 'sort_order' => 2],
            ['code' => 'ST03', 'name' => 'Penang International Airport (PIA)', 'latitude' => 5.2972, 'longitude' => 100.277, 'zone' => 'Zone 1: Southern Gateway & Airport', 'location' => 'Penang International Airport, Bayan Lepas', 'description' => 'Direct pedestrian linkway into PIA departure and arrival concourses.', 'status' => 'Gazetted Alignment', 'interchange' => 'Direct Airport Terminal Link & Park-and-Ride', 'sort_order' => 3],
            ['code' => 'ST04', 'name' => 'Sungai Tiram', 'latitude' => 5.309, 'longitude' => 100.283, 'zone' => 'Zone 1: Southern Gateway & Airport', 'location' => 'Jalan Sultan Azlan Shah, Sungai Tiram', 'description' => 'Elevated island platform serving commercial zones and airport transit traffic.', 'status' => 'Gazetted Alignment', 'interchange' => null, 'sort_order' => 4],
            ['code' => 'ST05', 'name' => 'Bayan Lepas Free Industrial Zone', 'latitude' => 5.318, 'longitude' => 100.2885, 'zone' => 'Zone 2: Industrial & University Corridor', 'location' => 'Phase 1-4 Free Industrial Zone, Bayan Lepas', 'description' => 'High-capacity station serving multinational semiconductor facilities and over 60,000 workers.', 'status' => 'Gazetted Alignment', 'interchange' => 'Corporate Shuttle Hub & Last-Mile Feeder', 'sort_order' => 5],
            ['code' => 'ST06', 'name' => 'Bayan Baru Central', 'latitude' => 5.3285, 'longitude' => 100.2865, 'zone' => 'Zone 2: Industrial & University Corridor', 'location' => 'Jalan Mahsuri / Jalan Mayang Pasir, Bayan Baru', 'description' => 'Central suburban township station serving Sunshine Square and Bayan Baru business centre.', 'status' => 'Gazetted Alignment', 'interchange' => null, 'sort_order' => 6],
            ['code' => 'ST07', 'name' => 'SPICE Arena / Bukit Jambul', 'latitude' => 5.334, 'longitude' => 100.2825, 'zone' => 'Zone 2: Industrial & University Corridor', 'location' => 'Setia SPICE Arena, Jalan Tun Dr Awang', 'description' => 'Direct access to Subterranean Penang International Convention and Exhibition Centre.', 'status' => 'Gazetted Alignment', 'interchange' => 'Convention Centre Skywalk', 'sort_order' => 7],
            ['code' => 'ST08', 'name' => 'Sungai Nibong Interstate Terminal', 'latitude' => 5.344, 'longitude' => 100.2975, 'zone' => 'Zone 2: Industrial & University Corridor', 'location' => 'Sungai Nibong Express Bus Terminal', 'description' => 'Multimodal transfer connecting island LRT passengers to Peninsular interstate express coaches.', 'status' => 'Gazetted Alignment', 'interchange' => 'Interstate Express Bus Hub & Park-and-Ride', 'sort_order' => 8],
            ['code' => 'ST09', 'name' => 'Universiti Sains Malaysia (USM)', 'latitude' => 5.3585, 'longitude' => 100.3015, 'zone' => 'Zone 2: Industrial & University Corridor', 'location' => 'Jalan Sungai Dua / USM Gelugor Campus Gate', 'description' => 'Dedicated student and staff terminal serving over 30,000 campus population.', 'status' => 'Gazetted Alignment', 'interchange' => 'USM Campus Shuttle Connection', 'sort_order' => 9],
            ['code' => 'ST10', 'name' => 'Gelugor Gateway', 'latitude' => 5.373, 'longitude' => 100.308, 'zone' => 'Zone 3: Heritage & George Town Core', 'location' => 'Jalan Sultan Azlan Shah / Gelugor Roundabout', 'description' => 'Serves the mature Gelugor township and connections to Penang Bridge toll plaza.', 'status' => 'Gazetted Alignment', 'interchange' => null, 'sort_order' => 10],
            ['code' => 'ST11', 'name' => 'Bandar Sri Pinang', 'latitude' => 5.395, 'longitude' => 100.324, 'zone' => 'Zone 3: Heritage & George Town Core', 'location' => 'Lebuh Sungai Pinang, Jelutong Coastal Belt', 'description' => 'Waterfront station serving coastal high-density residential developments.', 'status' => 'Gazetted Alignment', 'interchange' => null, 'sort_order' => 11],
            ['code' => 'ST12', 'name' => 'Sungai Pinang', 'latitude' => 5.4045, 'longitude' => 100.327, 'zone' => 'Zone 3: Heritage & George Town Core', 'location' => 'Jalan Sungai Pinang / Jalan Patani', 'description' => 'Urban gateway station connecting heritage communities and local municipal offices.', 'status' => 'Gazetted Alignment', 'interchange' => null, 'sort_order' => 12],
            ['code' => 'ST13', 'name' => 'KOMTAR Central Interchange', 'latitude' => 5.4145, 'longitude' => 100.3305, 'zone' => 'Zone 3: Heritage & George Town Core', 'location' => 'Jalan Dr Lim Chwee Leong / KOMTAR, George Town', 'description' => 'The primary central island transit hub with seamless connection to Rapid Penang main terminal and civic centre.', 'status' => 'Gazetted Alignment', 'interchange' => 'Island Primary Transit Interchange (Rapid Penang, Pedestrian Malls)', 'sort_order' => 13],
            ['code' => 'ST14', 'name' => 'Macallum Urban Gateway', 'latitude' => 5.408, 'longitude' => 100.334, 'zone' => 'Zone 3: Heritage & George Town Core', 'location' => 'Gat Lebuh Macallum, George Town', 'description' => 'High-density urban neighbourhood station prior to the sea-crossing viaduct transition.', 'status' => 'Gazetted Alignment', 'interchange' => null, 'sort_order' => 14],
            ['code' => 'ST15', 'name' => 'Penang Strait Cross-Channel Viaduct', 'latitude' => 5.403, 'longitude' => 100.349, 'zone' => 'Zone 4: Sea-Crossing & Mainland Gateway', 'location' => 'Penang Strait (Channel Midpoint Alignment)', 'description' => 'Scenic elevated cross-channel sea viaduct connecting Penang Island to Seberang Perai.', 'status' => 'Proposed Sea Viaduct Link', 'interchange' => 'Cross-Strait Fixed Rail Link', 'sort_order' => 15],
            ['code' => 'ST16', 'name' => 'Penang Sentral (Butterworth)', 'latitude' => 5.397, 'longitude' => 100.3665, 'zone' => 'Zone 4: Sea-Crossing & Mainland Gateway', 'location' => 'Penang Sentral Transportation Hub, Butterworth', 'description' => 'Mainland intermodal terminal connecting to KTMB ETS, Komuter Northern Sector, and ferry docks.', 'status' => 'Gazetted Alignment', 'interchange' => 'KTM ETS, KTM Komuter, Penang Ferry, Mainland Bus Terminal', 'sort_order' => 16],
        ];

        foreach ($stations as $station) {
            Station::firstOrCreate(['code' => $station['code']], $station);
        }

        foreach ($stations as $station) {
            RoutePoint::firstOrCreate(['sequence_order' => $station['sort_order']], [
                'latitude' => $station['latitude'],
                'longitude' => $station['longitude'],
                'label' => $station['name'],
            ]);
        }

        $zones = [
            [
                'code' => 'CZ-01',
                'name' => 'Bayan Lepas Viaduct Piling Works',
                'zone' => 'Zone 1: Southern Gateway',
                'location' => 'Jalan Sultan Azlan Shah (near Airport Junction)',
                'latitude' => 5.311,
                'longitude' => 100.2845,
                'description' => 'Deep foundation bore piling and underground utility diversion for elevated guideway piers.',
                'period' => 'Jan 2025 – Dec 2026',
                'status' => 'Active Piling & Utility Diversion',
                'contractor' => 'Gamuda – MMC Consortium',
                'safety_notice' => 'Lane narrowing in effect. Speed limit reduced to 40 km/h.',
            ],
            [
                'code' => 'CZ-02',
                'name' => 'SPICE / Bukit Jambul Pier Foundation',
                'zone' => 'Zone 2: Industrial Corridor',
                'location' => 'Jalan Tun Dr Awang (SPICE Arena Frontage)',
                'latitude' => 5.3315,
                'longitude' => 100.285,
                'description' => 'Substructure pier cap installation and launching gantry assembly for crosshead erection.',
                'period' => 'Mar 2025 – Jun 2027',
                'status' => 'Scheduled Substructure Works',
                'contractor' => 'IJM Construction Sdn Bhd',
                'safety_notice' => 'Night works scheduled between 11:00 PM and 5:00 AM.',
            ],
            [
                'code' => 'CZ-03',
                'name' => 'USM – Gelugor Guideway Demarcation',
                'zone' => 'Zone 2: Industrial Corridor',
                'location' => 'Jalan Bukit Gambir (USM East Gate)',
                'latitude' => 5.362,
                'longitude' => 100.303,
                'description' => 'Median strip clearance, tree relocation, and geotechnical soil investigation for pier shafts.',
                'period' => 'Feb 2025 – Aug 2026',
                'status' => 'Active Soil Investigation & Utility Relocation',
                'contractor' => 'Penang Infrastructure Corporation',
                'safety_notice' => 'Temporary pedestrian hoarding along sidewalk. Security marshals deployed.',
            ],
            [
                'code' => 'CZ-04',
                'name' => 'KOMTAR Central Terminal Excavation',
                'zone' => 'Zone 3: George Town Core',
                'location' => 'Jalan Dr Lim Chwee Leong / Jalan Magazine',
                'latitude' => 5.413,
                'longitude' => 100.329,
                'description' => 'Station box excavation, diaphragm wall installation, and structural underpinning near KOMTAR mall.',
                'period' => 'Jan 2025 – Nov 2028',
                'status' => 'Active Excavation & Foundation Hoarding',
                'contractor' => 'MRT Corp Project Management Office',
                'safety_notice' => 'Heavy machinery movements. Pedestrians must use sheltered covered walkway.',
            ],
        ];

        foreach ($zones as $zone) {
            ConstructionZone::firstOrCreate(['code' => $zone['code']], $zone);
        }
    }
}
