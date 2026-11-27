<?php

return [
    /*
    | Digos City geographic reference.
    |
    | `boundary` is the official-shape Digos City boundary polygon (simplified
    | approximation digitized from the supplied map image - see
    | docs/geo/digos-city-boundary.geojson), stored as [lat, lng] rings.
    | `bounds` is that polygon's axis-aligned bounding box, used to lock the
    | admin Live Map and filter incidents to Digos only.
    */
    'center' => [
        'lat' => 6.822,
        'lng' => 125.3245,
    ],

    'bounds' => [
        'min_lat' => 6.724,
        'max_lat' => 6.92,
        'min_lng' => 125.258,
        'max_lng' => 125.391,
    ],

    'boundary' => [
        [6.724, 125.300], [6.724, 125.385], [6.742, 125.391], [6.758, 125.384],
        [6.775, 125.389], [6.795, 125.382], [6.815, 125.370], [6.835, 125.365],
        [6.855, 125.360], [6.875, 125.356], [6.895, 125.350], [6.910, 125.330],
        [6.920, 125.300], [6.914, 125.280], [6.898, 125.268], [6.875, 125.265],
        [6.850, 125.258], [6.825, 125.265], [6.800, 125.275], [6.780, 125.280],
        [6.760, 125.270], [6.742, 125.282], [6.730, 125.295], [6.724, 125.300],
    ],
];
