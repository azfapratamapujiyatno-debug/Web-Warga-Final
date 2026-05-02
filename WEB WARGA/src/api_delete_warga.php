<?php


header('Content-Type: application/json; charset=utf-8');
http_response_code(410); // Gone
echo json_encode(['error' => 'Endpoint deprecated. Delete now routed via module logic.']);
exit;
