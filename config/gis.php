<?php

return [
    'max_upload_size_mb' => (int) env('GIS_MAX_UPLOAD_SIZE_MB', 50),
    'max_zip_expanded_size_mb' => (int) env('GIS_MAX_ZIP_EXPANDED_SIZE_MB', 500),
];
