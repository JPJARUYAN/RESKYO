<?php header("Content-Type: application/json"); echo json_encode(["raw" => file_get_contents("php://input"), "parsed" => json_decode(file_get_contents("php://input"), true)]);
